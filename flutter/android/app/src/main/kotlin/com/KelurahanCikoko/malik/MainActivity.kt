package com.KelurahanCikoko.malik

import android.app.Activity
import android.content.ClipData
import android.content.ContentValues
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.Environment
import android.provider.MediaStore
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File

class MainActivity : FlutterActivity() {
    private val pdfChannel = "cikoko/pdf_downloads"

    private val newsPhotoSaveRequest = 2635
    private var pendingNewsPhoto: Pair<ByteArray, MethodChannel.Result>? = null

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        configureChatPhotoSharing(flutterEngine)
        configureNewsPhotoDownloads(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, pdfChannel).setMethodCallHandler { call, result ->
            if (call.method != "savePdfToDownloads") {
                result.notImplemented()
                return@setMethodCallHandler
            }
            try {
                if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) {
                    result.error("UNSUPPORTED_ANDROID", "Penyimpanan otomatis memerlukan Android 10 atau lebih baru", null)
                    return@setMethodCallHandler
                }
                val bytes = call.argument<ByteArray>("bytes")
                    ?: throw IllegalArgumentException("Data PDF tidak tersedia")
                val requestedName = call.argument<String>("name") ?: "Kinerja-PPPK.pdf"
                val safeName = requestedName.replace(Regex("[^a-zA-Z0-9._-]"), "_")
                    .let { if (it.endsWith(".pdf", true)) it else "$it.pdf" }
                val values = ContentValues().apply {
                    put(MediaStore.Downloads.DISPLAY_NAME, safeName)
                    put(MediaStore.Downloads.MIME_TYPE, "application/pdf")
                    put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS + "/")
                    put(MediaStore.Downloads.IS_PENDING, 1)
                }
                val resolver = contentResolver
                val uri = resolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
                    ?: throw IllegalStateException("Tidak dapat membuat berkas di folder Download")
                try {
                    resolver.openOutputStream(uri)?.use { stream ->
                        stream.write(bytes)
                        stream.flush()
                    } ?: throw IllegalStateException("Tidak dapat menulis PDF")
                    val completed = ContentValues().apply {
                        put(MediaStore.Downloads.IS_PENDING, 0)
                    }
                    resolver.update(uri, completed, null, null)
                    result.success(uri.toString())
                } catch (error: Exception) {
                    resolver.delete(uri, null, null)
                    throw error
                }
            } catch (error: Exception) {
                result.error("SAVE_PDF_FAILED", error.message ?: "Gagal menyimpan PDF", null)
            }
        }
    }

    private fun configureNewsPhotoDownloads(flutterEngine: FlutterEngine) {
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "cikoko/news_photo")
            .setMethodCallHandler { call, result ->
                if (call.method != "saveJpg") {
                    result.notImplemented()
                    return@setMethodCallHandler
                }
                val bytes = call.argument<ByteArray>("bytes")
                if (bytes == null || bytes.size < 3 || bytes[0] != 0xff.toByte() ||
                    bytes[1] != 0xd8.toByte() || bytes[2] != 0xff.toByte()) {
                    result.error("INVALID_JPG", "Data JPG tidak valid.", null)
                    return@setMethodCallHandler
                }
                val name = (call.argument<String>("name") ?: "Foto-Berita.jpg")
                    .removeSuffix(".jpg").take(100)
                    .replace(Regex("[^a-zA-Z0-9_-]"), "_") + ".jpg"
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                    writeNewsPhoto(bytes, result) { saveNewsPhotoToDownloads(name, it) }
                } else if (pendingNewsPhoto != null) {
                    result.error("SAVE_IN_PROGRESS", "Penyimpanan sedang berjalan.", null)
                } else {
                    pendingNewsPhoto = bytes to result
                    val intent = Intent(Intent.ACTION_CREATE_DOCUMENT).apply {
                        addCategory(Intent.CATEGORY_OPENABLE)
                        type = "image/jpeg"
                        putExtra(Intent.EXTRA_TITLE, name)
                    }
                    try {
                        startActivityForResult(intent, newsPhotoSaveRequest)
                    } catch (error: Exception) {
                        pendingNewsPhoto = null
                        result.error("SAVE_JPG_FAILED", "Pemilih lokasi tidak tersedia.", null)
                    }
                }
            }
    }

    private fun writeNewsPhoto(
        bytes: ByteArray,
        result: MethodChannel.Result,
        save: (ByteArray) -> String
    ) {
        Thread {
            try {
                val location = save(bytes)
                runOnUiThread { result.success(location) }
            } catch (error: Exception) {
                runOnUiThread {
                    result.error("SAVE_JPG_FAILED", "JPG tidak dapat disimpan.", null)
                }
            }
        }.start()
    }

    @android.annotation.TargetApi(Build.VERSION_CODES.Q)
    private fun saveNewsPhotoToDownloads(name: String, bytes: ByteArray): String {
        val values = ContentValues().apply {
            put(MediaStore.Downloads.DISPLAY_NAME, name)
            put(MediaStore.Downloads.MIME_TYPE, "image/jpeg")
            put(MediaStore.Downloads.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
            put(MediaStore.Downloads.IS_PENDING, 1)
        }
        val uri = checkNotNull(contentResolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values))
        try {
            writeJpg(uri, bytes)
            val completed = ContentValues().apply { put(MediaStore.Downloads.IS_PENDING, 0) }
            check(contentResolver.update(uri, completed, null, null) == 1)
        } catch (error: Exception) {
            contentResolver.delete(uri, null, null)
            throw error
        }
        return "downloads"
    }

    private fun writeJpg(uri: Uri, bytes: ByteArray) {
        checkNotNull(contentResolver.openOutputStream(uri, "w")).use { it.write(bytes) }
    }

    @Deprecated("Uses the legacy Android document picker result callback")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode != newsPhotoSaveRequest) return
        val (bytes, result) = pendingNewsPhoto ?: return
        pendingNewsPhoto = null
        val uri = data?.data
        if (resultCode != Activity.RESULT_OK || uri == null) {
            result.success(null)
            return
        }
        writeNewsPhoto(bytes, result) {
            writeJpg(uri, it)
            "document"
        }
    }

    private fun configureChatPhotoSharing(flutterEngine: FlutterEngine) {
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "cikoko/chat_photo")
            .setMethodCallHandler { call, result ->
                if (call.method != "shareImage") {
                    result.notImplemented()
                    return@setMethodCallHandler
                }
                var file: File? = null
                try {
                    val bytes = requireNotNull(call.argument<ByteArray>("bytes"))
                    require(bytes.isNotEmpty() && bytes.size <= 4 * 1024 * 1024)
                    val mime = requireNotNull(call.argument<String>("mime"))
                    val extension = when (mime) {
                        "image/jpeg" -> "jpg"
                        "image/png" -> "png"
                        "image/webp" -> "webp"
                        else -> throw IllegalArgumentException("Format foto tidak didukung")
                    }
                    val directory = File(cacheDir, "shared-chat-photos")
                    check(directory.isDirectory || directory.mkdir())
                    val cutoff = System.currentTimeMillis() - 24 * 60 * 60 * 1000L
                    directory.listFiles()?.filter { it.isFile && it.lastModified() < cutoff }
                        ?.forEach { it.delete() }
                    val attachment = File.createTempFile("Foto-Cikoko-", ".$extension", directory)
                    file = attachment
                    attachment.writeBytes(bytes)
                    val uri = FileProvider.getUriForFile(this, "$packageName.chatphotos", attachment)
                    val share = Intent(Intent.ACTION_SEND).apply {
                        type = mime
                        putExtra(Intent.EXTRA_STREAM, uri)
                        clipData = ClipData.newRawUri("Foto chat Cikoko", uri)
                        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                    }
                    startActivity(Intent.createChooser(share, "Bagikan foto chat"))
                    result.success(null)
                } catch (error: Exception) {
                    file?.delete()
                    result.error("SHARE_IMAGE_FAILED", "Foto tidak dapat dibagikan.", null)
                }
            }
    }
}

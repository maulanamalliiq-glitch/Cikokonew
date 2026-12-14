import 'dart:typed_data' show BytesBuilder;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:image/image.dart' as image;

// Keep original JPEG bytes. Convert other formats at the original dimensions.
Uint8List newsPhotoJpeg(Uint8List bytes) {
  final decoder = image.findDecoderForData(bytes);
  final info = decoder?.startDecode(bytes);
  if (decoder == null || info == null || info.width * info.height > 50000000) {
    throw const FormatException('Format atau ukuran foto tidak didukung.');
  }
  final photo = decoder.decodeFrame(0);
  if (photo == null) throw const FormatException('Foto tidak dapat dibaca.');
  if (decoder is image.JpegDecoder) return bytes;
  final flattened = image.Image(width: photo.width, height: photo.height);
  image.fill(flattened, color: image.ColorRgb8(255, 255, 255));
  image.compositeImage(flattened, photo);
  return image.encodeJpg(flattened, quality: 95);
}

class CikokoNewsPhoto extends StatefulWidget {
  const CikokoNewsPhoto({
    super.key,
    required this.photos,
    required this.initialIndex,
    required this.articleId,
  });

  final List<String> photos;
  final int initialIndex;
  final String articleId;

  @override
  State<CikokoNewsPhoto> createState() => _CikokoNewsPhotoState();
}

class _CikokoNewsPhotoState extends State<CikokoNewsPhoto> {
  static const _channel = MethodChannel('cikoko/news_photo');
  late int _index = widget.initialIndex;
  late Future<Uint8List> _photo = _load(_index);
  bool _saving = false;
  String? _message;

  Future<Uint8List> _load(int index) async {
    const maxBytes = 25 * 1024 * 1024;
    final client = http.Client();
    try {
      return await (() async {
        final response = await client.send(
          http.Request('GET', Uri.parse(widget.photos[index])),
        );
        if (response.statusCode != 200 ||
            (response.contentLength ?? 0) > maxBytes) {
          throw const FormatException('Foto tidak tersedia.');
        }
        final bytes = BytesBuilder(copy: false);
        await for (final chunk in response.stream) {
          if (bytes.length + chunk.length > maxBytes) {
            throw const FormatException('Berkas foto terlalu besar.');
          }
          bytes.add(chunk);
        }
        if (bytes.isEmpty) throw const FormatException('Foto kosong.');
        return bytes.takeBytes();
      })().timeout(const Duration(seconds: 30));
    } finally {
      client.close();
    }
  }

  void _select(int index) {
    setState(() {
      _index = index;
      _photo = _load(index);
      _message = null;
    });
  }

  Future<void> _save(Uint8List bytes) async {
    setState(() {
      _saving = true;
      _message = null;
    });
    try {
      final jpg = await compute(newsPhotoJpeg, bytes);
      if (!mounted) return;
      final location = await _channel.invokeMethod<String>('saveJpg', {
        'bytes': jpg,
        'name': 'Cikoko-Berita-${widget.articleId}-${_index + 1}.jpg',
      });
      if (mounted && location != null) {
        setState(() => _message = location == 'downloads'
            ? 'JPG tersimpan di folder Download.'
            : 'JPG tersimpan di lokasi pilihan Anda.');
      }
    } catch (_) {
      if (mounted) setState(() => _message = 'JPG gagal disimpan. Coba lagi.');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: const Color(0xff101318),
    appBar: AppBar(
      backgroundColor: const Color(0xff101318),
      foregroundColor: Colors.white,
      leading: IconButton(
        tooltip: 'Tutup foto',
        onPressed: () => Navigator.pop(context),
        icon: const Icon(Icons.close),
      ),
      title: Text('Foto berita ${_index + 1} / ${widget.photos.length}'),
    ),
    body: SafeArea(
      child: FutureBuilder(
        key: ValueKey(_photo),
        future: _photo,
        builder: (context, snapshot) {
          final bytes = snapshot.data;
          return Column(
            children: [
              Expanded(
                child: bytes != null
                    ? InteractiveViewer(
                        maxScale: 5,
                        child: Center(
                          child: Image.memory(
                            bytes,
                            fit: BoxFit.contain,
                            errorBuilder: (context, error, stackTrace) => const Text(
                              'Foto tidak dapat ditampilkan.',
                              style: TextStyle(color: Colors.white),
                            ),
                          ),
                        ),
                      )
                    : Center(
                        child: snapshot.hasError
                            ? TextButton(
                                onPressed: () => _select(_index),
                                child: const Text('Muat ulang foto'),
                              )
                            : const CircularProgressIndicator(),
                      ),
              ),
              if (_message != null)
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                  child: Semantics(
                    liveRegion: true,
                    child: Text(_message!, style: const TextStyle(color: Colors.white)),
                  ),
                ),
              Padding(
                padding: const EdgeInsets.all(12),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    if (widget.photos.length > 1)
                      IconButton.filledTonal(
                        tooltip: 'Foto sebelumnya',
                        onPressed: _saving || _index == 0
                            ? null
                            : () => _select(_index - 1),
                        icon: const Icon(Icons.chevron_left),
                      ),
                    Flexible(
                      child: FilledButton.icon(
                        onPressed: _saving || bytes == null ? null : () => _save(bytes),
                        icon: const Icon(Icons.download_outlined),
                        label: Text(_saving ? 'Menyimpan…' : 'Unduh JPG'),
                      ),
                    ),
                    if (widget.photos.length > 1)
                      IconButton.filledTonal(
                        tooltip: 'Foto berikutnya',
                        onPressed: _saving || _index == widget.photos.length - 1
                            ? null
                            : () => _select(_index + 1),
                        icon: const Icon(Icons.chevron_right),
                      ),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    ),
  );
}

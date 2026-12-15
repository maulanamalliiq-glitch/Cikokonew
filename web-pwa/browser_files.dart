// Web-only adapter, copied into a disposable Flutter web build.
// Native Android source is not modified. No files or image bytes are stored persistently.
import 'dart:async';
import 'dart:html' as html;
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';
import 'package:image_picker/image_picker.dart';
import 'package:image/image.dart' as img;
import 'package:flutter_image_compress/flutter_image_compress.dart' show CompressFormat;

final Map<String, Uint8List> _temporaryFiles = {};
const int _maxTemporaryBytes = 48 * 1024 * 1024;
const int _maxFileBytes = 16 * 1024 * 1024;
class File {
  final String path;
  File(this.path);
  Future<Uint8List> readAsBytes() async {
    final cached = _temporaryFiles[path];
    if (cached != null) return cached;
    if (!path.startsWith('blob:')) throw StateError('Foto tidak tersedia. Pilih ulang foto.');
    final file = XFile(path);
    if (await file.length() > _maxFileBytes) throw StateError('Foto terlalu besar.');
    return file.readAsBytes();
  }
  Future<int> length() async => (await readAsBytes()).length;
  Future<bool> exists() async {
    try { return (await length()) > 0; } catch (_) { return false; }
  }
  Future<File> writeAsBytes(List<int> bytes, {bool flush = false}) async {
    if (!path.startsWith('/cikoko-web-tmp/')) throw StateError('Lokasi foto sementara tidak valid.');
    final current = _temporaryFiles.values.fold<int>(0, (n, b) => n+b.length) - (_temporaryFiles[path]?.length ?? 0);
    if (bytes.length > _maxFileBytes || current + bytes.length > _maxTemporaryBytes) {
      throw StateError('Memori foto penuh. Muat ulang dan pilih foto yang lebih kecil.');
    }
    _temporaryFiles[path] = Uint8List.fromList(bytes);
    return this;
  }
  Future<File> delete() async { _temporaryFiles.remove(path); return this; }
}
class Directory {
  final String path;
  Directory(this.path);
  // Browser equivalent of dart:io Directory.systemTemp, backed only by bounded memory.
  static Directory get systemTemp => Directory('/cikoko-web-tmp');
  Future<bool> exists() async => true;
  Future<Directory> create({bool recursive = false}) async => this;
}
Future<Directory> browserTemporaryDirectory() async => Directory('/cikoko-web-tmp');
void clearBrowserTemporaryFiles() => _temporaryFiles.clear();

Widget browserFileImage(File file, {Key? key, double? width, double? height, BoxFit? fit, ImageErrorWidgetBuilder? errorBuilder}) =>
  FutureBuilder<Uint8List>(
    key: key ?? ValueKey(file.path),
    future: file.readAsBytes(),
    builder: (context, snapshot) {
      if(snapshot.hasError) return errorBuilder?.call(context,snapshot.error!,snapshot.stackTrace)
        ?? SizedBox(width:width,height:height,child:const Icon(Icons.broken_image_outlined));
      if(!snapshot.hasData)return SizedBox(width:width,height:height,child:const Center(child:CircularProgressIndicator(strokeWidth:2)));
      return Image.memory(snapshot.data!,width:width,height:height,fit:fit,errorBuilder:errorBuilder);
    },
  );

Future<Uint8List?> browserCompressWithFile(String path, {int minWidth=1600,int minHeight=1600,int quality=80,CompressFormat format=CompressFormat.jpeg,bool keepExif=false}) async {
  final bytes=await File(path).readAsBytes();
  final original=img.decodeImage(bytes);
  if(original==null || original.width*original.height>24000000) return null;
  final maxEdge=minWidth>minHeight?minWidth:minHeight;
  final upright=img.bakeOrientation(original);
  final resized=(upright.width>maxEdge||upright.height>maxEdge)?
    img.copyResize(upright,width:upright.width>=upright.height?maxEdge:null,height:upright.height>upright.width?maxEdge:null):upright;
  // Reconstruct pixels to remove source EXIF and metadata.
  final clean=img.Image(width:resized.width,height:resized.height,numChannels:format==CompressFormat.png?4:3);
  img.compositeImage(clean,resized);
  return format==CompressFormat.png?img.encodePng(clean):img.encodeJpg(clean,quality:quality);
}
Future<http.MultipartFile> browserMultipartFromPath(String field,String path) async {
  final bytes=await File(path).readAsBytes();
  final jpg=bytes.length>=3&&bytes[0]==255&&bytes[1]==216;
  final png=bytes.length>=8&&bytes[0]==137&&bytes[1]==80&&bytes[2]==78&&bytes[3]==71;
  final webp=bytes.length>=12&&String.fromCharCodes(bytes.sublist(8,12))=='WEBP';
  if(!jpg&&!png&&!webp)throw StateError('Pilih foto JPG, PNG atau WebP.');
  final subtype=jpg?'jpeg':png?'png':'webp';
  return http.MultipartFile.fromBytes(field,bytes,filename:'foto.'+(jpg?'jpg':subtype),contentType:MediaType('image',subtype));
}

String browserDownloadJpg(Uint8List bytes, String name) {
  final url = html.Url.createObjectUrlFromBlob(html.Blob([bytes], 'image/jpeg'));
  final anchor = html.AnchorElement(href: url)..download = name;
  html.document.body?.append(anchor);
  anchor.click();
  anchor.remove();
  Timer(const Duration(minutes: 1), () => html.Url.revokeObjectUrl(url));
  return 'browser';
}

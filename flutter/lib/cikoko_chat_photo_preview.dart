import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

class CikokoChatPhotoPreview extends StatefulWidget {
  const CikokoChatPhotoPreview({
    super.key,
    required this.url,
    required this.headers,
    required this.messageId,
  });

  final Uri url;
  final Map<String, String> headers;
  final int messageId;

  @override
  State<CikokoChatPhotoPreview> createState() => _CikokoChatPhotoPreviewState();
}

class _CikokoChatPhotoPreviewState extends State<CikokoChatPhotoPreview> {
  static const _maxBytes = 4 * 1024 * 1024;
  static const _supported = {'image/jpeg', 'image/png', 'image/webp'};
  static const _channel = MethodChannel('cikoko/chat_photo');

  late Future<({Uint8List bytes, String mime})> _photo = _load();
  bool _sharing = false;
  String? _shareError;

  Future<({Uint8List bytes, String mime})> _load() async {
    final client = http.Client();
    try {
      return await (() async {
        final request = http.Request('GET', widget.url)
          ..followRedirects = false
          ..headers.addAll(widget.headers);
        final response = await client.send(request);
        final mime = response.headers['content-type']?.split(';').first ?? '';
        if (response.statusCode != 200 || !_supported.contains(mime)) {
          throw const FormatException('Foto tidak tersedia.');
        }
        final bytes = BytesBuilder(copy: false);
        await for (final chunk in response.stream) {
          if (bytes.length + chunk.length > _maxBytes) {
            throw const FormatException('Ukuran foto melebihi batas.');
          }
          bytes.add(chunk);
        }
        if (bytes.isEmpty) {
          throw const FormatException('Foto kosong.');
        }
        return (bytes: bytes.takeBytes(), mime: mime);
      })().timeout(const Duration(seconds: 20));
    } finally {
      client.close();
    }
  }

  Future<void> _share(Uint8List bytes, String mime) async {
    setState(() {
      _sharing = true;
      _shareError = null;
    });
    try {
      await _channel.invokeMethod<void>('shareImage', {
        'bytes': bytes,
        'mime': mime,
      });
    } on PlatformException {
      if (mounted) setState(() => _shareError = 'Foto gagal dibagikan.');
    } on MissingPluginException {
      if (mounted) setState(() => _shareError = 'Menu berbagi belum tersedia.');
    } finally {
      if (mounted) setState(() => _sharing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder(
      future: _photo,
      builder: (context, snapshot) {
        final photo = snapshot.data;
        return AlertDialog(
          key: ValueKey('chat-photo-${widget.messageId}'),
          title: const Text('Foto Chat'),
          scrollable: true,
          content: photo != null
              ? SizedBox(
                  width: 580,
                  height: MediaQuery.sizeOf(context).height * .42,
                  child: InteractiveViewer(
                    child: Image.memory(photo.bytes, fit: BoxFit.contain),
                  ),
                )
              : snapshot.hasError
                  ? const Text('Foto belum dapat dimuat.')
                  : const Center(child: CircularProgressIndicator()),
          actions: [
            if (_shareError != null) Text(_shareError!),
            if (snapshot.hasError)
              TextButton(
                onPressed: () => setState(() => _photo = _load()),
                child: const Text('Coba lagi'),
              ),
            if (photo != null)
              FilledButton.icon(
                onPressed: _sharing ? null : () => _share(photo.bytes, photo.mime),
                icon: const Icon(Icons.share_outlined),
                label: const Text('Bagikan ke WhatsApp'),
              ),
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        );
      },
    );
  }
}

import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:image/image.dart' as image;

class CikokoJumantikSignature extends StatefulWidget {
  const CikokoJumantikSignature({super.key});

  @override
  State<CikokoJumantikSignature> createState() => _CikokoJumantikSignatureState();
}

class _CikokoJumantikSignatureState extends State<CikokoJumantikSignature> {
  final _strokes = <List<Offset>>[];
  bool _saving = false;

  Future<void> _save(Size size) async {
    setState(() => _saving = true);
    try {
      final width = size.width.ceil();
      final height = size.height.ceil();
      final recorder = ui.PictureRecorder();
      final canvas = Canvas(recorder);
      canvas.drawColor(Colors.white, BlendMode.src);
      _SignaturePainter(_strokes).paint(canvas, size);
      final picture = recorder.endRecording();
      final rendered = await picture.toImage(width, height);
      final pixels = await rendered.toByteData(format: ui.ImageByteFormat.rawRgba);
      rendered.dispose();
      picture.dispose();
      if (!mounted || pixels == null) return;
      final buffer = image.Image.fromBytes(width: width, height: height,
        bytes: pixels.buffer, bytesOffset: pixels.offsetInBytes, numChannels: 4);
      Navigator.pop<Uint8List>(context, image.encodeJpg(buffer, quality: 85));
    } catch (_) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Tanda tangan gagal disiapkan. Coba lagi.')));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Buat Tanda Tangan')),
    body: Padding(padding: const EdgeInsets.all(16), child: Center(
      child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 640),
        child: LayoutBuilder(builder: (context, constraints) {
          final size = Size(constraints.maxWidth, 210);
          return Column(mainAxisSize: MainAxisSize.min, children: [
            const Text('Bubuhkan tanda tangan pada kotak di bawah.'),
            const SizedBox(height: 12),
            DecoratedBox(decoration: BoxDecoration(color: Colors.white,
              border: Border.all(color: Colors.black54), borderRadius: BorderRadius.circular(8)),
              child: ClipRect(child: GestureDetector(behavior: HitTestBehavior.opaque,
                onPanStart: _saving ? null : (d) => setState(() => _strokes.add([d.localPosition])),
                onPanUpdate: _saving ? null : (d) => setState(() => _strokes.last.add(d.localPosition)),
                child: CustomPaint(size: size, painter: _SignaturePainter(_strokes))))),
            const SizedBox(height: 12),
            Wrap(spacing: 8, children: [
              OutlinedButton(onPressed: _saving ? null : () => setState(_strokes.clear),
                child: const Text('Ulangi')),
              FilledButton(onPressed: _saving || !_strokes.any((s) => s.length > 1)
                ? null : () => _save(size), child: const Text('Simpan tanda tangan')),
            ]),
          ]);
        })),
    )),
  );
}

class _SignaturePainter extends CustomPainter {
  const _SignaturePainter(this.strokes);

  final List<List<Offset>> strokes;

  @override
  void paint(Canvas canvas, Size size) {
    final ink = Paint()..color = const Color(0xff17295a)..strokeWidth = 2.4..strokeCap = StrokeCap.round;
    for (final stroke in strokes) {
      for (var i = 1; i < stroke.length; i++) {
        canvas.drawLine(stroke[i - 1], stroke[i], ink);
      }
    }
  }

  @override
  bool shouldRepaint(_SignaturePainter oldDelegate) => true;
}

import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:printing/printing.dart';

class CikokoJumantikRecapView extends StatefulWidget {
  const CikokoJumantikRecapView({super.key, required this.data, this.loadPdf});

  final Map<String, dynamic> data;
  final Future<Uint8List> Function()? loadPdf;

  @override
  State<CikokoJumantikRecapView> createState() => _CikokoJumantikRecapViewState();
}

class _CikokoJumantikRecapViewState extends State<CikokoJumantikRecapView> {
  final _transform = TransformationController();
  Future<Uint8List>? _pdf;
  Future<List<Uint8List>>? _pages;

  @override
  void initState() {
    super.initState();
    _pdf = widget.loadPdf?.call();
    if (_pdf != null) _pages = _render(_pdf!);
  }

  Future<List<Uint8List>> _render(Future<Uint8List> pdf) async =>
    [await for (final page in Printing.raster(await pdf, dpi: 130)) await page.toPng()];

  @override
  void dispose() {
    _transform.dispose();
    super.dispose();
  }

  void _zoom(double delta) {
    final current = _transform.value.getMaxScaleOnAxis();
    final next = (current + delta).clamp(1.0, 5.0).toDouble();
    _transform.value = Matrix4.diagonal3Values(next, next, 1);
  }

  Widget _table() {
    final data = widget.data;
    final settings = (data['settings'] as List).cast<String>();
    final rows = data['rows'] as List;
    final sums = List<int>.filled(settings.length * 2, 0);
    final lines = <TableRow>[];
    TableRow line(List<String> cells, {bool heading = false}) => TableRow(
      decoration: heading ? const BoxDecoration(color: Color(0xffe7f7f2)) : null,
      children: [for (final value in cells) Padding(padding: const EdgeInsets.all(5),
        child: Text(value, textAlign: TextAlign.center,
          style: TextStyle(fontSize: 10, fontWeight: heading ? FontWeight.w700 : FontWeight.normal)))],
    );
    List<String> summary(List<int> nums) {
      var inspected = 0;
      var positive = 0;
      for (var i = 0; i < nums.length; i += 2) {
        inspected += nums[i];
        positive += nums[i + 1];
      }
      return ['$inspected', '$positive', '${inspected - positive}',
        inspected == 0 ? '—' : '${(100 * (inspected - positive) / inspected).toStringAsFixed(2)}%'];
    }
    lines.add(line(['RT', 'Nama Jumantik', for (final name in settings) ...[name, 'Jentik (+)'],
      'Diperiksa', 'Jentik (+)', 'Jentik (−)', 'ABJ'], heading: true));
    for (final row in rows) {
      final numbers = (row['counts'] as List).expand((pair) => (pair as List).cast<int>()).toList();
      for (var i = 0; i < numbers.length; i++) {
        sums[i] += numbers[i];
      }
      lines.add(line(['${row['rt']}', '${row['officer']}', ...numbers.map((n) => '$n'), ...summary(numbers)]));
    }
    lines.add(line(['', 'Jumlah', ...sums.map((n) => '$n'), ...summary(sums)], heading: true));
    return ColoredBox(color: Colors.white, child: DefaultTextStyle.merge(style: const TextStyle(color: Colors.black),
      child: Padding(padding: const EdgeInsets.all(14), child: Column(mainAxisSize: MainAxisSize.min, children: [
        const Text('Rekapitulasi Kegiatan Pemantauan Jentik di 7 Tatanan',
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        Text('Kelurahan Cikoko · Kecamatan Pancoran · RW ${data['rw']}'),
        Text('${data['monday']} – ${data['sunday']}'),
        const SizedBox(height: 8),
        Table(border: TableBorder.all(color: Colors.black38), children: lines),
        const SizedBox(height: 8),
        Text('Koordinator: ${data['coordinator'] ?? 'Belum ditetapkan'}'),
      ])),
    ));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Rekap Jumantik'), actions: [
      IconButton(onPressed: () => _zoom(-0.5), icon: const Icon(Icons.zoom_out), tooltip: 'Perkecil'),
      IconButton(onPressed: () => _zoom(0.5), icon: const Icon(Icons.zoom_in), tooltip: 'Perbesar'),
      if (_pdf != null) IconButton(onPressed: () async {
        try {
          await Printing.sharePdf(bytes: await _pdf!, filename: 'Rekap-Jumantik-RW${widget.data['rw']}.pdf');
        } catch (_) {
          if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('PDF belum dapat dibagikan.')));
        }
      }, icon: const Icon(Icons.file_download_outlined), tooltip: 'Unduh atau bagikan PDF'),
    ]),
    body: Column(children: [
      if (_pdf == null) const Padding(padding: EdgeInsets.all(8), child: Text('Pratinjau · menunggu verifikasi Kasikesra')),
      Expanded(child: LayoutBuilder(builder: (context, constraints) => InteractiveViewer(
        transformationController: _transform, constrained: false, maxScale: 5,
        boundaryMargin: const EdgeInsets.all(24),
        child: SizedBox(width: constraints.maxWidth, child: FittedBox(fit: BoxFit.fitWidth,
          child: SizedBox(width: 1050, child: _pages == null ? _table() :
          FutureBuilder<List<Uint8List>>(future: _pages, builder: (context, snapshot) {
            if (snapshot.hasError) return _table();
            if (!snapshot.hasData) return const Center(child: CircularProgressIndicator());
            return Column(children: [for (final page in snapshot.data!) Image.memory(page, width: 1050)]);
          })))),
      ))),
    ]),
  );
}

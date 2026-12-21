import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'api.dart';

class CikokoJumantikMonitor extends StatefulWidget {
  const CikokoJumantikMonitor({super.key, required this.api});
  final CikokoApi api;

  @override
  State<CikokoJumantikMonitor> createState() => _CikokoJumantikMonitorState();
}

class _CikokoJumantikMonitorState extends State<CikokoJumantikMonitor> {
  bool _mandiri = false;
  int _rw = 1;
  DateTime _date = DateTime.now().toUtc().add(const Duration(hours: 7));
  int _offset = 0;
  String? _before;
  final _mandiriPages = <String?>[];
  late Future<Map<String, dynamic>> _data = _load();

  String get _dateText => _date.toIso8601String().substring(0, 10);
  Map<String, String> get _area => {'rw': '$_rw', 'tanggal': _dateText};

  Uri _uri(bool mandiri, String action, Map<String, String> fields) =>
      Uri.parse(CikokoApi.root)
          .resolve(mandiri ? 'jumantik_mandiri_2607.php' : 'jumantik-monitor-rt.php')
          .replace(queryParameters: {'action': action, ...fields});

  Future<Map<String, dynamic>> _get(Uri uri) async {
    final session = widget.api.token;
    final response = await http.get(uri, headers: widget.api.authHeaders())
        .timeout(const Duration(seconds: 25));
    if (session != widget.api.token) throw ApiError('Sesi berubah. Masuk kembali.');
    final decoded = jsonDecode(utf8.decode(response.bodyBytes));
    if (decoded is! Map<String, dynamic> || response.statusCode != 200 ||
        decoded['ok'] != true) {
      throw ApiError(decoded is Map
          ? (decoded['error'] ?? 'Laporan belum dapat dibuka.').toString()
          : 'Laporan belum dapat dibuka.');
    }
    return decoded;
  }

  Future<Map<String, dynamic>> _load() => _get(_uri(
      _mandiri, _mandiri ? 'monitor_list' : 'list', _mandiri
          ? {if (_before != null) 'before': _before!}
          : {..._area, 'offset': '$_offset'}));

  void _reset() {
    _offset = 0;
    _before = null;
    _mandiriPages.clear();
    _data = _load();
  }

  bool _yes(dynamic value) => value == true || value.toString() == '1';

  Uri? _photo(bool mandiri, Map row) {
    final id = mandiri
        ? (_yes(row['has_photo']) ? row['id'] : null)
        : row['photo_id'];
    return id == null ? null : _uri(mandiri, 'photo', {'id': '$id'});
  }

  Widget _image(Uri? uri, {required bool large}) {
    final placeholder = Icon(large ? Icons.hide_image_outlined : Icons.image_outlined);
    if (uri == null) return placeholder;
    return Image.network(uri.toString(), headers: widget.api.authHeaders(),
        width: large ? double.infinity : 56,
        height: large ? 240 : 56,
        fit: large ? BoxFit.contain : BoxFit.cover,
        errorBuilder: (context, error, stackTrace) => placeholder);
  }

  String _areaLabel(Map row) =>
      'RT ${row['rt'] ?? '–'} / RW ${row['rw'] ?? '–'}';

  Future<void> _showDetail(Map row) async {
    final mandiri = _mandiri;
    final uri = _uri(mandiri, mandiri ? 'monitor_detail' : 'detail', {
      if (!mandiri) ..._area,
      if (!mandiri) 'rt': '${row['rt']}',
      'id': '${row['id']}',
    });
    final detail = _get(uri);
    await showDialog<void>(context: context, builder: (dialog) => Dialog(
      child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 680),
        child: Padding(padding: const EdgeInsets.all(20),
          child: FutureBuilder<Map<String, dynamic>>(future: detail, builder: (_, snap) {
            final item = snap.data?['item'] as Map?;
            final checks = item?['checks'] as Map?;
            return SingleChildScrollView(child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('Detail laporan Jumantik', style: Theme.of(dialog).textTheme.titleLarge),
                const SizedBox(height: 12),
                if (snap.hasError) const Text('Detail belum bisa dibuka. Tutup dan coba lagi.')
                else if (item == null) const LinearProgressIndicator()
                else ...[
                  Text('${item['officer'] ?? item['nama_pengirim'] ?? row['officer'] ?? 'Petugas Jumantik'} · ${_areaLabel(row)}'),
                  Text('${item['inspected_on'] ?? item['waktu'] ?? ''}'),
                  if (mandiri) ...[
                    Text('Kepala keluarga: ${item['nama_kepala_keluarga'] ?? '–'}'),
                    Text('Alamat: ${item['alamat'] ?? '–'}'),
                    Text('Kegiatan: ${_label(item['kegiatan'])}'),
                    Text('Status: ${_label(item['status'])}'),
                    if ('${item['reject_reason'] ?? ''}'.isNotEmpty)
                      Text('Alasan: ${item['reject_reason']}'),
                  ] else ...[
                    Text('Bangunan: ${item['building']}'),
                    Text('Tatanan: ${item['tatanan']}'),
                    Text(!_yes(item['inspected']) ? 'Pemeriksaan dilewati'
                      : _yes(item['positive']) ? 'Ditemukan jentik' : 'Tidak ada jentik'),
                  ],
                  if (_photo(mandiri, item) != null)
                    InteractiveViewer(child: _image(_photo(mandiri, item), large: true)),
                  if (checks != null)
                    for (final result in checks.entries)
                      ListTile(dense: true, title: Text(_label(result.key)),
                        trailing: Text(_label(result.value))),
                ],
                Align(alignment: Alignment.centerRight, child: TextButton(
                  onPressed: () => Navigator.pop(dialog), child: const Text('Tutup'))),
              ],
            ));
          }),
        ),
      ),
    ));
  }

  String _label(dynamic value) {
    final text = (value ?? '–').toString();
    return switch (text) {
      'pending' => 'Menunggu verifikasi',
      'published' => 'Diterbitkan',
      'rejected' => 'Ditolak',
      _ => text.replaceAll('_', ' '),
    };
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: _data,
    builder: (context, snap) {
      final rows = snap.data?['items'] as List? ?? const [];
      return ListView(padding: const EdgeInsets.fromLTRB(14, 14, 14, 72), children: [
        Text('Pemantauan Laporan Jumantik', style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 12),
        Wrap(spacing: 8, children: [
          ChoiceChip(label: const Text('Jumantik RT/RW'), selected: !_mandiri,
            onSelected: (_) => setState(() { _mandiri = false; _reset(); })),
          ChoiceChip(label: const Text('Jumantik Mandiri'), selected: _mandiri,
            onSelected: (_) => setState(() { _mandiri = true; _reset(); })),
        ]),
        if (!_mandiri) ...[
          DropdownButtonFormField<int>(initialValue: _rw,
            decoration: const InputDecoration(labelText: 'Wilayah RW'),
            items: [for (var i = 1; i <= 5; i++) DropdownMenuItem(value: i, child: Text('RW 0$i'))],
            onChanged: (rw) { if (rw != null) setState(() { _rw = rw; _reset(); }); }),
          OutlinedButton.icon(icon: const Icon(Icons.date_range),
            label: Text(snap.data?['monday'] == null ? _dateText
              : '${snap.data!['monday']} – ${snap.data!['sunday']}'),
            onPressed: () async {
              final date = await showDatePicker(context: context, initialDate: _date,
                firstDate: DateTime(2000), lastDate: DateTime(2100));
              if (date != null && mounted) setState(() { _date = date; _reset(); });
            }),
        ],
        Align(alignment: Alignment.centerRight, child: TextButton.icon(
          onPressed: () => setState(_reset), icon: const Icon(Icons.refresh),
          label: const Text('Muat ulang'))),
        if (snap.connectionState != ConnectionState.done) const LinearProgressIndicator()
        else if (snap.hasError) Text(cikokoFormalMessage(snap.error))
        else if (rows.isEmpty) const Text('Tidak ada laporan pada halaman ini.')
        else for (final raw in rows) Card(child: ListTile(
          leading: SizedBox(width: 56, height: 56, child: _image(_photo(_mandiri, raw as Map), large: false)),
          title: Text('${raw['officer'] ?? 'Petugas Jumantik'}'),
          subtitle: Text('${_areaLabel(raw)}\n${raw['reported_on'] ?? ''}'),
          isThreeLine: true,
          trailing: const Icon(Icons.chevron_right, semanticLabel: 'Lihat detail'),
          onTap: () => _showDetail(raw),
        )),
        if (snap.connectionState == ConnectionState.done && !snap.hasError)
          Wrap(spacing: 8, children: [
            if (_offset > 0 || _mandiriPages.isNotEmpty) OutlinedButton(
              onPressed: () => setState(() {
                if (_mandiri) { _before = _mandiriPages.removeLast(); }
                else { _offset -= 40; }
                _data = _load();
              }), child: const Text('Sebelumnya')),
            if (rows.length == 40) OutlinedButton(onPressed: () => setState(() {
              if (_mandiri) {
                _mandiriPages.add(_before);
                _before = '${(rows.last as Map)['id']}';
              } else { _offset += 40; }
              _data = _load();
            }), child: const Text('Berikutnya')),
          ]),
      ]);
    },
  );
}

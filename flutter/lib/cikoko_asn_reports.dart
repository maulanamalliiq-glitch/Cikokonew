import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'api.dart';

class CikokoAsnReports extends StatefulWidget {
  const CikokoAsnReports({super.key, required this.api});

  final CikokoApi api;

  @override
  State<CikokoAsnReports> createState() => _CikokoAsnReportsState();
}

class _CikokoAsnReportsState extends State<CikokoAsnReports> {
  static const labels = {
    'kegiatan': 'Kegiatan petugas', 'kerja_bakti': 'Kerja Bakti',
    'fkdm': 'FKDM', 'lmk': 'LMK', 'jumantik': 'Jumantik',
    'posyandu': 'Posyandu', 'pkk': 'PKK', 'ppsu': 'PPSU',
  };
  String _kind = '';
  List<String> _kinds = const [];
  late Future<Map<String, dynamic>> _data = _load();

  Future<Map<String, dynamic>> _load() async {
    final url = Uri.parse(CikokoApi.root).resolve('asn-unit-reports.php')
      .replace(queryParameters: {'jenis': _kind});
    final response = await http.get(url, headers: widget.api.authHeaders())
      .timeout(const Duration(seconds: 18));
    final payload = jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
    if (response.statusCode != 200 || payload['ok'] != true) {
      throw ApiError('${payload['error'] ?? 'Laporan bidang belum tersedia.'}');
    }
    _kinds = (payload['kinds'] as List).cast<String>();
    return payload;
  }

  void _reload() => setState(() => _data = _load());

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
    future: _data,
    builder: (context, snapshot) {
      final items = snapshot.data?['items'] as List? ?? const [];
      return ListView(padding: const EdgeInsets.all(16), children: [
        Text('Laporan bidang', style: Theme.of(context).textTheme.titleLarge),
        if (snapshot.data?['label'] case final String label) Text(label),
        const SizedBox(height: 12),
        if (_kinds.isNotEmpty) DropdownButtonFormField<String>(
          initialValue: _kind,
          decoration: const InputDecoration(labelText: 'Jenis laporan'),
          items: [
            const DropdownMenuItem(value: '', child: Text('Semua laporan bidang')),
            for (final kind in _kinds) DropdownMenuItem(value: kind, child: Text(labels[kind] ?? kind)),
          ],
          onChanged: (value) { _kind = value ?? ''; _reload(); },
        ),
        if (snapshot.connectionState != ConnectionState.done) const LinearProgressIndicator()
        else if (snapshot.hasError) ...[
          Text('${snapshot.error}'),
          OutlinedButton(onPressed: _reload, child: const Text('Muat ulang')),
        ] else if (items.isEmpty) const Text('Belum ada laporan.')
        else for (final item in items) Card(child: ListTile(
          title: Text('${labels[item['kind']] ?? item['kind']} #${item['id']}'),
          subtitle: Text('${item['created_at']}'),
          trailing: Text('${item['status']}'),
        )),
      ]);
    },
  );
}

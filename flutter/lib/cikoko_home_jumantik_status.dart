import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'api.dart';

class CikokoHomeJumantikStatus extends StatefulWidget {
  const CikokoHomeJumantikStatus({super.key, required this.onNews});

  final VoidCallback onNews;

  @override
  State<CikokoHomeJumantikStatus> createState() => _CikokoHomeJumantikStatusState();
}

class _CikokoHomeJumantikStatusState extends State<CikokoHomeJumantikStatus> {
  static const _labels = [
    ('jumantik', 'Pemeriksaan Jumantik', Color(0xff087e72)),
    ('dbd', 'Laporan kasus DBD', Color(0xffbd494e)),
    ('other', 'Laporan lainnya', Color(0xff3e68a4)),
  ];
  DateTime _month = DateTime.now().toUtc().add(const Duration(hours: 7));
  late Future<Map<String, dynamic>> _data = _loadSummary();
  late final Future<List<dynamic>> _news = _loadNews();

  Future<Map<String, dynamic>> _load(String path, Map<String, String> params) async {
    final url = Uri.parse(CikokoApi.root).resolve(path).replace(queryParameters: params);
    final response = await http.get(url).timeout(const Duration(seconds: 12));
    if (response.statusCode != 200) throw const FormatException('Ringkasan belum tersedia.');
    return jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> _loadSummary() async {
    final period = '${_month.year}-${_month.month.toString().padLeft(2, '0')}';
    return (await _load('jumantik-summary.php', {'bulan': period}))['summary']
        as Map<String, dynamic>;
  }

  Future<List<dynamic>> _loadNews() async =>
      (await _load('jumantik-2605.php', {'action': 'news'}))['items'] as List<dynamic>;

  Future<void> _selectMonth() async {
    final now = DateTime.now().toUtc().add(const Duration(hours: 7));
    final picked = await showDatePicker(
      context: context, initialDate: DateTime(_month.year, _month.month),
      firstDate: DateTime(2020), lastDate: DateTime(now.year, now.month, now.day),
      helpText: 'Pilih tanggal pada bulan laporan',
    );
    if (picked == null || !mounted) return;
    setState(() {
      _month = picked;
      _data = _loadSummary();
    });
  }

  String _percent(num value) => '${value.toStringAsFixed(1).replaceAll('.', ',')}%';

  Widget _chart(Map<String, dynamic> data) {
    final total = data['total'] as int;
    final abj = data['abj'] as num?;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      const Text('Persentase dari seluruh laporan masuk',
        style: TextStyle(fontWeight: FontWeight.w700)),
      const SizedBox(height: 8),
      Text('$total total laporan', style: Theme.of(context).textTheme.headlineSmall),
      if (total > 0) ...[
        const SizedBox(height: 8),
        ClipRRect(borderRadius: BorderRadius.circular(8), child: Row(children: [
          for (final (key, _, color) in _labels)
            if (data[key] as int > 0)
              Expanded(flex: data[key] as int, child: SizedBox(height: 17, child: ColoredBox(color: color))),
        ])),
        const SizedBox(height: 8),
        for (final (key, label, color) in _labels)
          Padding(padding: const EdgeInsets.symmetric(vertical: 4), child: Row(children: [
            Icon(Icons.square_rounded, size: 12, color: color),
            const SizedBox(width: 6),
            Expanded(child: Text(label)),
            Text('${data[key]} · ${_percent(100 * (data[key] as int) / total)}'),
          ])),
      ] else const Text('Belum ada laporan pada periode ini.'),
      const Divider(height: 24),
      Wrap(spacing: 18, runSpacing: 8, children: [
        Text('Bangunan diperiksa · ${data['checked']}'),
        Text('Angka Bebas Jentik · ${abj == null ? '—' : _percent(abj)}'),
      ]),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final month = MaterialLocalizations.of(context).formatMonthYear(_month);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Card(color: Theme.of(context).colorScheme.secondaryContainer, child: Padding(
        padding: const EdgeInsets.all(16), child: Column(
          crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('Status DBD & Jumantik', style: Theme.of(context).textTheme.titleLarge),
            OutlinedButton.icon(onPressed: _selectMonth, icon: const Icon(Icons.calendar_month),
              label: Text(month)),
            FutureBuilder<Map<String, dynamic>>(
              future: _data, builder: (context, snapshot) {
                if (snapshot.connectionState != ConnectionState.done) return const LinearProgressIndicator();
                if (!snapshot.hasData) {
                  return TextButton(onPressed: () => setState(() => _data = _loadSummary()),
                    child: const Text('Ringkasan belum tersedia. Coba lagi'));
                }
                return _chart(snapshot.data!);
              }),
          ],
        ),
      )),
      Row(children: [
        const Expanded(child: Text('Berita Jumantik RT/RW', style: TextStyle(fontWeight: FontWeight.bold))),
        TextButton(onPressed: widget.onNews, child: const Text('Lihat semua')),
      ]),
      FutureBuilder<List<dynamic>>(future: _news, builder: (context, snapshot) {
        final articles = snapshot.data ?? const [];
        if (snapshot.connectionState != ConnectionState.done) return const LinearProgressIndicator();
        if (snapshot.hasError) return const Text('Berita belum tersedia.');
        if (articles.isEmpty) return const Text('Belum ada berita yang diterbitkan.');
        return Column(children: [
          for (final article in articles.take(2)) Card(clipBehavior: Clip.antiAlias, child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (article['photo_url'] is String &&
                  (article['photo_url'] as String).startsWith('/mobile-api/jumantik-2605.php?action=photo&id='))
                Image.network(Uri.parse(CikokoApi.root).resolve(article['photo_url'] as String).toString(),
                  height: 142, fit: BoxFit.cover, errorBuilder: (context, error, stackTrace) => const SizedBox.shrink()),
              ListTile(onTap: widget.onNews, title: const Text('Pemeriksaan Jumantik'),
                subtitle: Text('RT ${article['rt']} / RW ${article['rw']} · ${article['tanggal']}')),
            ],
          )),
        ]);
      }),
    ]);
  }
}

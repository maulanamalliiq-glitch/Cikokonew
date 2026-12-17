import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'api.dart';

Uri _endpoint([String? id]) => Uri.parse(CikokoApi.root).resolve('jumantik-weekly-news.php')
    .replace(queryParameters: id == null ? null : {'foto': id});

Future<List<dynamic>> cikokoWeeklyJumantikNews() async {
  final response = await http.get(_endpoint()).timeout(const Duration(seconds: 12));
  if (response.statusCode != 200) throw const FormatException('Berita mingguan belum tersedia.');
  return (jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>)['items'] as List<dynamic>;
}

class CikokoWeeklyJumantikCards extends StatefulWidget {
  const CikokoWeeklyJumantikCards({super.key, this.limit = 60});

  final int limit;

  @override
  State<CikokoWeeklyJumantikCards> createState() => _CikokoWeeklyJumantikCardsState();
}

class _CikokoWeeklyJumantikCardsState extends State<CikokoWeeklyJumantikCards> {
  late final _future = cikokoWeeklyJumantikNews();

  @override
  Widget build(BuildContext context) => FutureBuilder<List<dynamic>>(future: _future,
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) return const LinearProgressIndicator();
      if (snapshot.hasError) return const Text('Berita mingguan belum tersedia.');
      final rows = snapshot.data ?? const [];
      if (rows.isEmpty) return const Text('Belum ada rekap mingguan yang diterbitkan.');
      return Column(children: [
        for (final row in rows.take(widget.limit)) _WeeklyCard(row: row as Map<String, dynamic>),
      ]);
    });
}

class _WeeklyCard extends StatelessWidget {
  const _WeeklyCard({required this.row});

  final Map<String, dynamic> row;

  @override
  Widget build(BuildContext context) {
    final rt = '${row['rt']}'.padLeft(2, '0');
    final rw = '${row['rw']}'.padLeft(2, '0');
    final photos = (row['photos'] as List).whereType<String>().toList();
    final abj = row['abj'] as num?;
    return Card(clipBehavior: Clip.antiAlias, child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        if (photos.isNotEmpty) ...[
          SizedBox(height: 180, child: PageView.builder(itemCount: photos.length,
            itemBuilder: (context, index) => Stack(fit: StackFit.expand, children: [
              Image.network(_endpoint(photos[index]).toString(), fit: BoxFit.cover,
                errorBuilder: (context, error, stackTrace) => const Center(child: Text('Foto belum tersedia'))),
              Positioned(right: 8, bottom: 8, child: Chip(label: Text('${index + 1}/${photos.length}'))),
            ]))),
          if (photos.length > 1) const Padding(padding: EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            child: Text('Geser untuk melihat foto lain')),
        ],
        ListTile(title: Text('Pemeriksaan Jumantik RT $rt/RW $rw'),
          subtitle: Text('${row['monday']} – ${row['sunday']}\n'
            '${row['checked']} bangunan · ${row['positive']} positif · ABJ '
            '${abj == null ? '—' : '${abj.toStringAsFixed(2).replaceAll('.', ',')}%'}')),
      ],
    ));
  }
}

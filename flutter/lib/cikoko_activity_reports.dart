import 'package:flutter/material.dart';

import 'api.dart';
import 'cikoko_v6_showcase.dart';

const activityCategories = <String, String>{
  'jumantik': 'Pemantauan Jumantik',
  'kerja_bakti': 'Kerja Bakti',
  'kegiatan': 'Kegiatan Wilayah',
  'fkdm': 'FKDM',
  'lmk': 'LMK',
  'posyandu': 'Posyandu',
  'pkk': 'PKK dan Dasawisma',
  'ppsu': 'PPSU',
};

class CikokoActivityModule extends StatelessWidget {
  const CikokoActivityModule({
    super.key, required this.api, required this.category, required this.form,
  });

  final CikokoApi api;
  final String category;
  final Widget form;

  @override
  Widget build(BuildContext context) => DefaultTabController(
    key: ValueKey(category),
    length: 3,
    child: Column(children: [
      const TabBar(isScrollable: true, tabs: [
        Tab(text: 'Buat laporan'),
        Tab(text: 'Laporan saya'),
        Tab(text: 'Publikasi'),
      ]),
      Expanded(child: TabBarView(children: [
        form,
        CikokoActivityReports(api: api, category: category, mode: ActivityMode.mine),
        CikokoActivityReports(api: api, category: category),
      ])),
    ]),
  );
}

enum ActivityMode { public, mine, admin }

class CikokoActivityReports extends StatefulWidget {
  const CikokoActivityReports({
    super.key,
    required this.api,
    this.category,
    this.mode = ActivityMode.public,
    this.onJumantikRoute,
  });

  final CikokoApi api;
  final String? category;
  final ActivityMode mode;
  final ValueChanged<String>? onJumantikRoute;

  @override
  State<CikokoActivityReports> createState() => _CikokoActivityReportsState();
}

class _CikokoActivityReportsState extends State<CikokoActivityReports> {
  int offset = 0;
  late String category = widget.category ?? '';
  late Future<Map<String, dynamic>> result = load();

  bool get admin => widget.mode == ActivityMode.admin;
  bool get public => widget.mode == ActivityMode.public;

  Future<Map<String, dynamic>> load() => widget.api.callWithQuery(
    switch (widget.mode) {
      ActivityMode.public => 'activity_public',
      ActivityMode.mine => 'activity_mine',
      ActivityMode.admin => 'activity_admin',
    },
    {'category': category, 'offset': offset.toString()},
  );

  Future<void> refresh() async {
    setState(() => result = load());
    try {
      await result;
    } catch (_) {
      // The list renders the load error.
    }
  }

  String status(Map<String, dynamic> row) {
    if (row['published_at'] != null) return 'Terbit';
    return switch (row['status']) {
      'ditolak' => 'Ditolak',
      'revisi' => 'Perlu perbaikan',
      'selesai' => 'Selesai · Belum terbit',
      'proses' => 'Dalam pemeriksaan',
      _ => 'Menunggu konfirmasi',
    };
  }

  Future<void> decide(Map<String, dynamic> row, String decision) async {
    final formKey = GlobalKey<FormState>();
    var title = row['title']?.toString() ?? '';
    var summary = row['summary']?.toString() ?? '';
    var reason = '';
    final approved = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(switch (decision) {
          'publish' => 'Konfirmasi dan terbitkan',
          'reject' => 'Tolak laporan',
          _ => 'Tarik publikasi',
        }),
        scrollable: true,
        content: Form(
          key: formKey,
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            if (decision == 'publish') ...[
              const Text('Tulis ringkasan untuk publik. Hindari nama pribadi, alamat lengkap, nomor HP, dan data sensitif.'),
              const SizedBox(height: 12),
              TextFormField(
                initialValue: title, maxLength: 140,
                decoration: const InputDecoration(labelText: 'Judul publik'),
                onSaved: (value) => title = value?.trim() ?? '',
                validator: (value) => value?.trim().isNotEmpty == true ? null : 'Isi judul',
              ),
              TextFormField(
                initialValue: summary, maxLength: 1500, maxLines: 4,
                decoration: const InputDecoration(labelText: 'Ringkasan publik'),
                onSaved: (value) => summary = value?.trim() ?? '',
                validator: (value) => value?.trim().isNotEmpty == true ? null : 'Isi ringkasan',
              ),
            ] else if (decision == 'reject')
              TextFormField(
                maxLength: 800, maxLines: 3,
                decoration: const InputDecoration(labelText: 'Catatan untuk pengirim'),
                onSaved: (value) => reason = value?.trim() ?? '',
                validator: (value) => value?.trim().isNotEmpty == true ? null : 'Isi alasan',
              )
            else
              const Text('Ringkasan akan ditarik dari daftar publik. Laporan kembali dalam pemeriksaan.'),
          ]),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          FilledButton(onPressed: () {
            if (!formKey.currentState!.validate()) return;
            formKey.currentState!.save();
            Navigator.pop(dialog, true);
          }, child: const Text('Konfirmasi')),
        ],
      ),
    );
    if (approved != true || !mounted) return;
    try {
      final response = await widget.api.call('activity_decide', body: {
        'source': row['source'], 'id': row['id'], 'decision': decision,
        'title': title, 'summary': summary, 'reason': reason,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(response['message'].toString())),
      );
      await refresh();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.toString())),
      );
    }
  }

  Widget reportCard(Map<String, dynamic> row) {
    final label = activityCategories[row['category']] ?? 'Laporan kegiatan';
    final state = public ? 'Terbit' : status(row);
    final (wash, ink) = switch (state) {
      'Terbit' => (const Color(0xFFE7F6EF), const Color(0xFF00675D)),
      'Ditolak' => (const Color(0xFFFFE9E6), const Color(0xFF962D27)),
      _ => (const Color(0xFFFFF0D2), const Color(0xFF684404)),
    };
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Wrap(spacing: 8, runSpacing: 4, crossAxisAlignment: WrapCrossAlignment.center, children: [
            const Icon(Icons.fact_check_outlined, color: V6.blue, size: 18),
            Text(label, style: Theme.of(context).textTheme.titleMedium),
            DecoratedBox(
              decoration: BoxDecoration(color: wash, borderRadius: V6.radius(30)),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                child: Text(state, style: TextStyle(color: ink, fontWeight: FontWeight.w700, fontSize: 11)),
              ),
            ),
          ]),
          const SizedBox(height: 4),
          Text(public ? '${row['published_at'] ?? ''}' : '#${row['id']} · ${row['created_at'] ?? ''}',
            style: Theme.of(context).textTheme.bodySmall),
          if (public) ...[
            const SizedBox(height: 8),
            Text(row['title'].toString(), style: Theme.of(context).textTheme.titleMedium),
            Text(row['summary'].toString()),
          ],
          if (admin) ...[
            if (row['report_text'] != null)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(row['report_text'].toString()),
              ),
            Wrap(spacing: 6, children: [
              TextButton(onPressed: () => decide(row, 'publish'),
                child: const Text('Konfirmasi & terbitkan')),
              TextButton(onPressed: () => decide(row, 'reject'), child: const Text('Tolak')),
              if (row['published_at'] != null)
                TextButton(onPressed: () => decide(row, 'withdraw'),
                  child: const Text('Tarik publikasi')),
            ]),
          ],
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Column(children: [
    if (widget.category == null)
      Padding(
        padding: const EdgeInsets.all(12),
        child: DropdownButtonFormField<String>(
          initialValue: category,
          isExpanded: true,
          decoration: const InputDecoration(labelText: 'Jenis laporan'),
          items: [
            const DropdownMenuItem(value: '', child: Text('Semua modul')),
            for (final item in activityCategories.entries)
              DropdownMenuItem(value: item.key, child: Text(item.value)),
          ],
          onChanged: (value) {
            if (value == null) return;
            category = value;
            offset = 0;
            refresh();
          },
        ),
      ),
    Expanded(child: FutureBuilder<Map<String, dynamic>>(
      future: result,
      builder: (context, snapshot) {
        final raw = snapshot.data?['items'];
        final rows = raw is List ? raw.whereType<Map<String, dynamic>>() : const <Map<String, dynamic>>[];
        return RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 64),
            children: [
              if (widget.onJumantikRoute != null && (category.isEmpty || category == 'jumantik')) ...[
                ListTile(
                  leading: const Icon(Icons.fact_check_outlined),
                  title: Text(admin ? 'Verifikasi Jumantik RT/RW' : 'Publikasi Jumantik RT/RW'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => widget.onJumantikRoute!(
                    admin ? 'Verifikasi Jumantik' : 'Berita Jumantik Cikoko'),
                ),
                ListTile(
                  leading: const Icon(Icons.fact_check_outlined),
                  title: Text(admin ? 'Verifikasi Jumantik Mandiri' : 'Publikasi Jumantik Mandiri'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => widget.onJumantikRoute!(
                    admin ? 'Verifikasi Jumantik Mandiri' : 'Berita Jumantik Mandiri Warga'),
                ),
              ],
              if (snapshot.connectionState != ConnectionState.done) const LinearProgressIndicator()
              else if (snapshot.hasError)
                ListTile(title: const Text('Daftar laporan belum dapat dimuat'),
                  trailing: IconButton(tooltip: 'Coba lagi', onPressed: refresh, icon: const Icon(Icons.refresh)))
              else if (rows.isEmpty)
                const ListTile(title: Text('Belum ada catatan pada modul ini.'))
              else
                for (final row in rows) reportCard(row),
              if (snapshot.connectionState == ConnectionState.done &&
                  !snapshot.hasError && (offset > 0 || snapshot.data?['next_offset'] is int))
                Wrap(spacing: 8, children: [
                  if (offset > 0) TextButton(onPressed: () {
                    offset = offset >= 50 ? offset - 50 : 0;
                    refresh();
                  }, child: const Text('Sebelumnya')),
                  if (snapshot.data?['next_offset'] case final int next)
                    TextButton(onPressed: () {
                      offset = next;
                      refresh();
                    }, child: const Text('Berikutnya')),
                ]),

            ],
          ),
        );
      },
    )),
  ]);
}

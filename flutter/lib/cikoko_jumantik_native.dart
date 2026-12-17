import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';

import 'api.dart';
import 'cikoko_jumantik_signature.dart';
import 'cikoko_jumantik_recap_view.dart';

class CikokoJumantikNative extends StatefulWidget {
  const CikokoJumantikNative({
    super.key, required this.api, required this.role, this.cases = false,
  });
  final CikokoApi api;
  final String role;
  final bool cases;

  @override
  State<CikokoJumantikNative> createState() => _CikokoJumantikNativeState();
}

class _CikokoJumantikNativeState extends State<CikokoJumantikNative> {
  final _form = GlobalKey<FormState>();
  final _buildingSection = GlobalKey();
  final _patient = TextEditingController();
  final _address = TextEditingController();
  final _age = TextEditingController();
  final _rt = TextEditingController();
  final _building = TextEditingController();
  int _setting = 0;
  final _pointResults = List<String>.filled(7, 'skip');
  XFile? _inspectionPhoto;
  late DateTime _date = DateTime.now();
  int _rw = 1;
  bool _busy = false;
  XFile? _letter;
  late Future<Map<String, dynamic>> _data = _load();
  bool get _monitor => const {'lurah', 'asn', 'pejabat', 'admin'}.contains(widget.role);

  String get _dateText => '${_date.year}-${_date.month.toString().padLeft(2, '0')}-${_date.day.toString().padLeft(2, '0')}';

  Uri _url({bool pdf = false}) => Uri.parse(CikokoApi.root).resolve('jumantik-weekly.php').replace(
    queryParameters: {'tanggal': _dateText, 'rw': '$_rw', if (pdf) 'pdf': '1'},
  );

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final json = jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
      if (json['ok'] != true || response.statusCode >= 400) {
        throw ApiError('${json['error'] ?? 'Permintaan belum berhasil.'}');
      }
      return json;
    } on FormatException {
      throw ApiError('Layanan Jumantik belum memberikan respons. Periksa patch cPanel.');
    }
  }

  Future<Map<String, dynamic>> _load() async {
    final url = _url();
    final token = widget.api.token;
    final data = _decode(await http.get(url, headers: widget.api.authHeaders())
      .timeout(const Duration(seconds: 25)));
    if (token != widget.api.token) throw ApiError('Sesi berubah. Masuk kembali.');
    return data;
  }

  void _reload() => setState(() => _data = _load());

  Future<void> _submit(String action, Map<String,String> fields, {XFile? file, String upload = 'letter'}) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final request = http.MultipartRequest('POST', _url())
        ..headers.addAll(widget.api.authHeaders())
        ..fields.addAll({'action': action, ...fields});
      if (file != null) {
        if (await file.length() > 2 * 1024 * 1024) {
          throw ApiError('Ukuran foto melebihi batas.');
        }
        request.files.add(http.MultipartFile.fromBytes(upload, await file.readAsBytes(), filename: file.name));
      }
      _decode(await (() async => http.Response.fromStream(await request.send()))()
        .timeout(const Duration(seconds: 35)));
      if (!mounted) return;
      if (action == 'inspection') {
        _building.clear();
        _pointResults.fillRange(0, _pointResults.length, 'skip');
        _inspectionPhoto = null;
      }
      if (action == 'dbd') {
        _patient.clear(); _address.clear(); _age.clear(); _rt.clear(); _letter = null;
      }
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(
        action == 'signature' ? 'Tanda tangan berhasil disimpan.' : 'Perubahan tersimpan.')));
      _reload();
    } catch (error) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$error')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _chooseDate() async {
    final date = await showDatePicker(context: context, initialDate: _date,
      firstDate: DateTime(2020), lastDate: DateTime.now());
    if (mounted && date != null) {
      _date = date;
      _reload();
    }
  }

  Future<void> _pdf(Map<String, dynamic> data) async {
    final url = _url(pdf: true);
    final headers = widget.api.authHeaders();
    final token = widget.api.token;
    await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) =>
      CikokoJumantikRecapView(data: data, loadPdf: data['status'] != 'verified' ? null : () async {
        if (token != widget.api.token) throw ApiError('Sesi berubah. Masuk kembali.');
        final result = await http.get(url, headers: headers).timeout(const Duration(seconds: 25));
        if (result.statusCode != 200 || !(result.headers['content-type'] ?? '').contains('application/pdf')) {
          throw ApiError('PDF belum dapat dibuka.');
        }
        return result.bodyBytes;
      })));
  }

  Future<void> _drawSignature() async {
    final bytes = await Navigator.of(context).push<Uint8List>(MaterialPageRoute(
      builder: (_) => const CikokoJumantikSignature()));
    if (!mounted || bytes == null) return;
    if (bytes.length > 512 * 1024) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Tanda tangan melebihi batas 512 KB.')));
      return;
    }
    await _submit('signature', {'signature_drawn': base64Encode(bytes)});
  }

  Future<void> _pick({bool inspection = false}) async {
    try {
      final file = await ImagePicker().pickImage(source: ImageSource.gallery);
      if (!mounted || file == null) return;
      setState(() {
        if (inspection) {
          _inspectionPhoto = file;
        } else {
          _letter = file;
        }
      });
    } catch (_) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Foto belum dapat dipilih.')));
    }
  }

  Future<void> _approve(List<dynamic> candidates) async {
    final chosen = <String>{};
    final confirmed = await showDialog<bool>(context: context, builder: (dialog) =>
      StatefulBuilder(builder: (context, change) => AlertDialog(
        title: const Text('Sahkan rekap dan terbitkan berita?'),
        content: SizedBox(width: 460, child: SingleChildScrollView(child: Column(
          mainAxisSize: MainAxisSize.min, children: [
            const Text('Centang foto yang boleh tampil ke publik. Ringkasan terbit meski tanpa foto.'),
            for (final candidate in candidates)
              if (candidate['photo_id'] case final String id) ...[
                Image.network(_url().replace(queryParameters: {
                  ..._url().queryParameters, 'foto_pratinjau': id,
                }).toString(), headers: widget.api.authHeaders(), height: 135, fit: BoxFit.contain,
                  errorBuilder: (context, error, stackTrace) => const Text('Foto gagal dibuka')),
                CheckboxListTile(value: chosen.contains(id),
                  title: Text('Terbitkan foto RT ${candidate['rt']}'),
                  onChanged: (value) => change(() {
                    if (value == true) {
                      chosen.add(id);
                    } else {
                      chosen.remove(id);
                    }
                  })),
              ],
          ],
        ))),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(dialog, true), child: const Text('Sahkan dan terbitkan')),
        ],
      )));
    if (!mounted || confirmed != true) return;
    final ids = chosen.toList();
    await _submit('approve', {for (var i = 0; i < ids.length; i++) 'publish_photos[$i]': ids[i]});
  }

  @override
  void dispose() {
    for (final controller in [_patient, _address, _age, _rt, _building]) {
      controller.dispose();
    }
    super.dispose();
  }

  Widget _field(TextEditingController controller, String label, {bool number = false}) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: TextFormField(controller: controller, enabled: !_busy,
      decoration: InputDecoration(labelText: label),
      keyboardType: number ? TextInputType.number : TextInputType.text,
      validator: (value) => (value??'').trim().isEmpty ? 'Wajib diisi' : null),
  );

  Widget _caseForm() => Form(key: _form, child: Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      if (widget.role == 'jumantik_rw') _field(_rt, 'RT pasien', number: true),
      _field(_patient, 'Nama pasien'), _field(_address, 'Alamat lengkap'), _field(_age, 'Usia (tahun)', number: true),
      OutlinedButton.icon(onPressed: _busy ? null : () => _pick(),
        icon: const Icon(Icons.attach_file), label: Text(_letter?.name ?? 'Pilih foto surat rumah sakit')),
      const SizedBox(height: 8),
      FilledButton(onPressed: _busy || _letter == null ? null : () {
        if (!_form.currentState!.validate()) return;
        _submit('dbd', {
          'patient': _patient.text, 'address': _address.text, 'age': _age.text,
          if (widget.role == 'jumantik_rw') 'case_rt': _rt.text,
        }, file: _letter);
      }, child: const Text('Kirim laporan DBD')),
    ],
  ));

  Widget _inspectionCard(String title, IconData icon, List<Widget> children, {Key? key}) {
    final theme = Theme.of(context);
    return Card(key: key, margin: const EdgeInsets.only(bottom: 12),
      child: Padding(padding: const EdgeInsets.all(16), child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Row(children: [
            Icon(icon, color: theme.colorScheme.primary),
            const SizedBox(width: 8),
            Expanded(child: Text(title, style: theme.textTheme.titleMedium)),
          ]),
          const SizedBox(height: 12),
          ...children,
        ],
      )));
  }

  Widget _rtProgress(Map<String, dynamic> data, List<dynamic> rows) {
    final checked = rows.fold<int>(0, (sum, row) => sum + (row['counts'] as List)
      .fold<int>(0, (count, pair) => count + (pair[0] as num).toInt()));
    final theme = Theme.of(context);
    return Card(color: theme.colorScheme.primaryContainer, child: Padding(
      padding: const EdgeInsets.all(16), child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text('RT ${data['rt']} / RW ${data['rw']}', style: theme.textTheme.titleLarge),
          const SizedBox(height: 10),
          Text('$checked dari 50 bangunan diperiksa', style: theme.textTheme.titleMedium),
          const SizedBox(height: 7),
          ClipRRect(borderRadius: BorderRadius.circular(6), child: LinearProgressIndicator(
            value: (checked / 50).clamp(0.0, 1.0).toDouble(), minHeight: 7)),
          const SizedBox(height: 10),
          Wrap(spacing: 8, runSpacing: 6, children: [
            OutlinedButton.icon(onPressed: _busy ? null : _chooseDate,
              icon: const Icon(Icons.calendar_month_outlined), label: Text('${data['monday']} – ${data['sunday']}')),
            OutlinedButton.icon(onPressed: () => _pdf({...data, 'status': 'rt_preview'}),
              icon: const Icon(Icons.summarize_outlined), label: const Text('Lihat rekap RT')),
          ]),
        ],
      ),
    ));
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String,dynamic>>(
    future: _data,
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
      if (!snapshot.hasData) return Center(child: Padding(padding: const EdgeInsets.all(18), child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [Text('${snapshot.error}', textAlign: TextAlign.center),
          OutlinedButton(onPressed: _reload, child: const Text('Coba lagi'))],
      )));
      final data = snapshot.data!;
      final settings = data['settings'] as List;
      final rows = data['rows'] as List;
      final points = data['points'] as List?;
      final locked = data['locked'] == true;
      final status = data['status'];
      final waiting = status == 'pending';
      final isRt = widget.role == 'jumantik_rt' && !widget.cases;
      final pointCount = _pointResults.where((point) => point != 'skip').length;
      final hasPositive = _pointResults.contains('positive');
      return ListView(padding: const EdgeInsets.fromLTRB(14, 14, 14, 72), children: [
        if (!isRt) Text(widget.cases ? 'Laporan Kasus DBD' : 'Rekap Jumantik Mingguan',
          style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 8),
        if (!isRt) Text('RW ${data['rw']}'),
        const SizedBox(height: 10),
        if (widget.cases) _caseForm() else ...[
          if (_monitor) DropdownButtonFormField<int>(
            initialValue: _rw, decoration: const InputDecoration(labelText: 'Wilayah RW'),
            items: [for (var i=1;i<=5;i++) DropdownMenuItem(value:i, child:Text('RW 0$i'))],
            onChanged: (rw) { if (rw != null) { _rw = rw; _reload(); } },
          ),
          if (!isRt) OutlinedButton.icon(onPressed: _busy ? null : _chooseDate,
            icon: const Icon(Icons.date_range), label: Text('${data['monday']} – ${data['sunday']}')),
          if (status == 'verified') const ListTile(leading: Icon(Icons.verified_outlined), title: Text('Rekap terverifikasi'))
          else if (waiting) const ListTile(title: Text('Menunggu verifikasi ASN Kasikesra'))
          else if (status == 'returned') const ListTile(title: Text('Dikembalikan untuk revisi'))
          else if (locked) const ListTile(title: Text('Arsip ditandatangani')),
          if (data['can_recap'] == true) ...[
            Text('${rows.length} RT mengirim laporan · ${data['dbd_count']} laporan DBD'),
            for (final r in rows) Card(child: ListTile(
              title: Text('RT ${r['rt']} · ${r['officer']}'),
              subtitle: Text((r['counts'] as List).fold<int>(0, (n, p) => n + (p[0] as num).toInt()).toString() + ' bangunan diperiksa'),
            )),
            OutlinedButton.icon(onPressed: _busy ? null : () => _pdf(data),
              icon: const Icon(Icons.picture_as_pdf), label: Text(status == 'verified' ? 'Buka PDF rekap' : 'Pratinjau rekap')),
            if (data['can_verify'] == true) FilledButton(
              onPressed: _busy ? null : () => _approve(data['photo_candidates'] as List? ?? const []),
              child: const Text('Sahkan rekap sebagai Kasikesra')),
            if (waiting && (data['can_verify'] == true || widget.role == 'jumantik_rw'))
              OutlinedButton(onPressed: _busy ? null : () => _submit('return', {}),
                child: const Text('Kembalikan untuk revisi')),
            if (widget.role == 'jumantik_rw') ...[
              OutlinedButton(onPressed: _busy ? null : _drawSignature,
                child: const Text('Buat tanda tangan di layar')),
              if (!locked && !waiting) FilledButton(onPressed: _busy ? null : () async {
                final confirm = await showDialog<bool>(context: context, builder: (dialog) => AlertDialog(
                  title: const Text('Ajukan rekap ke Kasikesra?'),
                  content: const Text('Pemeriksaan terhenti sementara sampai Kasikesra mengesahkan atau mengembalikan rekap.'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Batal')),
                    FilledButton(onPressed: () => Navigator.pop(dialog, true), child: const Text('Ajukan')),
                  ],
                ));
                if (confirm == true && mounted) await _submit('finalize', {});
              }, child: const Text('Ajukan ke ASN Kasikesra')),
            ],
          ],
          if (isRt) ...[
            _rtProgress(data, rows),
            const SizedBox(height: 10),
            if (!locked && !waiting)
              if (points == null || points.length != _pointResults.length)
                _inspectionCard('Formulir belum tersedia', Icons.info_outline, [
                  const Text('Server belum mengirim pilihan pemeriksaan. Muat ulang setelah patch cPanel aktif.'),
                  OutlinedButton(onPressed: _reload, child: const Text('Muat ulang')),
                ])
              else Form(key: _form, child: Column(children: [
                _inspectionCard('Bangunan yang diperiksa', Icons.location_on_outlined, [
                  _field(_building, 'Kode atau alamat bangunan'),
                  DropdownButtonFormField<int>(
                    key: ValueKey(_setting),
                    initialValue: _setting,
                    decoration: const InputDecoration(labelText: 'Tatanan', border: OutlineInputBorder()),
                    items: [for (var i = 0; i < settings.length; i++) DropdownMenuItem(value: i, child: Text('${settings[i]}'))],
                    onChanged: _busy ? null : (value) => setState(() => _setting = value ?? 0),
                  ),
                ], key: _buildingSection),
                _inspectionCard('Pemeriksaan titik air', Icons.fact_check_outlined, [
                  for (var i = 0; i < points.length; i++) ...[
                    if (i > 0) const Divider(height: 14),
                    Text('${points[i]}', style: Theme.of(context).textTheme.titleSmall),
                    Wrap(spacing: 6, children: [
                      for (final option in const [('skip', 'Lewati'), ('negative', 'Bebas jentik'), ('positive', 'Ada jentik')])
                        ChoiceChip(label: Text(option.$2), selected: _pointResults[i] == option.$1,
                          onSelected: _busy ? null : (_) => setState(() => _pointResults[i] = option.$1)),
                    ]),
                  ],
                  const SizedBox(height: 10),
                  Text(pointCount == 0 ? 'Belum ada titik diperiksa' :
                    '$pointCount titik diperiksa · ${hasPositive ? 'Jentik positif' : 'Jentik negatif'}'),
                ]),
                _inspectionCard('Foto dokumentasi', Icons.camera_alt_outlined, [
                  OutlinedButton.icon(onPressed: _busy || pointCount == 0 ? null : () => _pick(inspection: true),
                    icon: const Icon(Icons.add_a_photo_outlined),
                    label: Text(_inspectionPhoto?.name ?? 'Tambah foto opsional', overflow: TextOverflow.ellipsis)),
                  if (_inspectionPhoto != null)
                    TextButton(onPressed: _busy ? null : () => setState(() => _inspectionPhoto = null),
                      child: const Text('Hapus foto terpilih')),
                  const Text('Pilih foto tanpa identitas warga. Kasikesra memilih foto yang akan diterbitkan.'),
                  const SizedBox(height: 12),
                  FilledButton.icon(onPressed: _busy ? null : () {
                    if (!_form.currentState!.validate()) return;
                    _submit('inspection', {'building': _building.text, 'setting_id': '$_setting',
                      for (var i = 0; i < _pointResults.length; i++) 'points[$i]': _pointResults[i]},
                      file: _inspectionPhoto, upload: 'photo');
                  }, icon: const Icon(Icons.save_outlined), label: const Text('Simpan laporan bangunan')),
                ]),
              ])),
            const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: Text('Riwayat minggu ini')),
            for (final item in data['inspections'] as List? ?? const [])
              Card(child: ListTile(
                leading: Icon(item['positive'] == 1 ? Icons.warning_amber_rounded : Icons.location_city_outlined),
                onTap: _busy || locked || waiting || points == null ? null : () {
                  setState(() {
                  _building.text = '${item['building']}';
                  _setting = (item['setting_id'] as num).toInt();
                  _inspectionPhoto = null;
                  final saved = item['points'];
                  final decoded = saved is String ? jsonDecode(saved) as List : const [];
                  for (var i = 0; i < _pointResults.length; i++) {
                    _pointResults[i] = decoded.length == _pointResults.length ? '${decoded[i]}' : 'skip';
                  }
                  });
                  final form = _buildingSection.currentContext;
                  if (form != null) Scrollable.ensureVisible(form, duration: const Duration(milliseconds: 250));
                },
                title: Text('${item['building']}'),
                subtitle: Text('${settings[(item['setting_id'] as num).toInt()]} · ${item['inspected'] == 0 ? 'Tidak diperiksa' : (item['positive'] == 1 ? 'Jentik positif' : 'Jentik negatif')}'))),
          ],
        ],
        if (_busy) const LinearProgressIndicator(),
      ]);
    },
  );
}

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
  final _patient = TextEditingController();
  final _address = TextEditingController();
  final _age = TextEditingController();
  final _rt = TextEditingController();
  final _building = TextEditingController();
  int _setting = 0;
  bool _inspected = true;
  bool _positive = false;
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
        if (await file.length() > (upload == 'signature' ? 512 : 2048) * 1024) {
          throw ApiError('Ukuran foto melebihi batas.');
        }
        request.files.add(http.MultipartFile.fromBytes(upload, await file.readAsBytes(), filename: file.name));
      }
      _decode(await (() async => http.Response.fromStream(await request.send()))()
        .timeout(const Duration(seconds: 35)));
      if (!mounted) return;
      if (action == 'inspection') _building.clear();
      if (action == 'dbd') {
        _patient.clear(); _address.clear(); _age.clear(); _rt.clear(); _letter = null;
      }
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Perubahan tersimpan.')));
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
    await _submit('signature', {}, file: XFile.fromData(bytes, name: 'tanda-tangan.jpg',
      mimeType: 'image/jpeg'), upload: 'signature');
  }

  Future<void> _pick() async {
    try {
      final file = await ImagePicker().pickImage(source: ImageSource.gallery);
      if (!mounted || file == null) return;
      setState(() => _letter = file);
    } catch (_) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Foto belum dapat dipilih.')));
    }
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
      final locked = data['locked'] == true;
      final status = data['status'];
      final waiting = status == 'pending';
      return ListView(padding: const EdgeInsets.fromLTRB(14, 14, 14, 72), children: [
        Text(widget.cases ? 'Laporan Kasus DBD' : 'Rekap Jumantik Mingguan',
          style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 8),
        Text('RW ${data['rw']}${widget.role == 'jumantik_rt' ? ' · RT ${data['rt']}' : ''}'),
        const SizedBox(height: 10),
        if (widget.cases) _caseForm() else ...[
          if (_monitor) DropdownButtonFormField<int>(
            initialValue: _rw, decoration: const InputDecoration(labelText: 'Wilayah RW'),
            items: [for (var i=1;i<=5;i++) DropdownMenuItem(value:i, child:Text('RW 0$i'))],
            onChanged: (rw) { if (rw != null) { _rw = rw; _reload(); } },
          ),
          OutlinedButton.icon(onPressed: _busy ? null : _chooseDate,
            icon: const Icon(Icons.date_range), label: Text('${data['monday']} – ${data['sunday']}')),
          if (status == 'verified') const ListTile(leading: Icon(Icons.verified_outlined), title: Text('Terverifikasi Kasipem'))
          else if (waiting) const ListTile(title: Text('Menunggu verifikasi ASN Kasipem'))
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
              onPressed: _busy ? null : () => _submit('approve', {}),
              child: const Text('Sahkan rekap sebagai Kasipem')),
            if (waiting && (data['can_verify'] == true || widget.role == 'jumantik_rw'))
              OutlinedButton(onPressed: _busy ? null : () => _submit('return', {}),
                child: const Text('Kembalikan untuk revisi')),
            if (widget.role == 'jumantik_rw') ...[
              OutlinedButton(onPressed: _busy ? null : _drawSignature,
                child: const Text('Buat tanda tangan di layar')),
              if (!locked && !waiting) FilledButton(onPressed: _busy ? null : () async {
                final confirm = await showDialog<bool>(context: context, builder: (dialog) => AlertDialog(
                  title: const Text('Ajukan rekap ke Kasipem?'),
                  content: const Text('Pemeriksaan terhenti sementara sampai Kasipem mengesahkan atau mengembalikan rekap.'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Batal')),
                    FilledButton(onPressed: () => Navigator.pop(dialog, true), child: const Text('Ajukan')),
                  ],
                ));
                if (confirm == true && mounted) await _submit('finalize', {});
              }, child: const Text('Ajukan ke ASN Kasipem')),
            ],
          ],
          if (widget.role == 'jumantik_rt') ...[
            OutlinedButton(onPressed: () => _pdf({...data, 'status': 'rt_preview'}), child: const Text('Lihat rekap RT')),
            for (final row in rows)
              Text('${(row['counts'] as List).fold<int>(0, (n, p) => n + (p[0] as num).toInt())} diperiksa · target 50'),
            if (!locked && !waiting) Form(key: _form, child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('Tatanan Diperiksa', style: Theme.of(context).textTheme.titleMedium),
                _field(_building, 'Kode atau alamat bangunan'),
                DropdownButtonFormField<int>(
                  initialValue: _setting,
                  decoration: const InputDecoration(labelText: 'Tatanan'),
                  items: [for (var i = 0; i < settings.length; i++) DropdownMenuItem(value: i, child: Text('${settings[i]}'))],
                  onChanged: _busy ? null : (value) => setState(() => _setting = value ?? 0),
                ),
                SwitchListTile(title: const Text('Diperiksa'), subtitle: Text(_inspected ? 'Ya' : 'Tidak'),
                  value: _inspected, onChanged: _busy ? null : (value) => setState(() {
                    _inspected = value;
                    if (!value) _positive = false;
                  })),
                SwitchListTile(title: const Text('Jentik (+)'), subtitle: Text(_positive ? 'Ya' : 'Tidak'),
                  value: _positive, onChanged: _busy || !_inspected ? null : (value) => setState(() => _positive = value)),
                FilledButton(onPressed: _busy ? null : () {
                  if (!_form.currentState!.validate()) return;
                  _submit('inspection', {'building': _building.text, 'setting_id': '$_setting',
                    'inspected': _inspected ? '1' : '0', 'positive': _positive ? '1' : '0'});
                }, child: const Text('Simpan pemeriksaan')),
              ],
            )),
            for (final item in data['inspections'] as List? ?? const [])
              ListTile(title: Text('${item['building']}'),
                subtitle: Text('${settings[(item['setting_id'] as num).toInt()]} · ${item['inspected'] == 0 ? 'Tidak diperiksa' : (item['positive'] == 1 ? 'Jentik positif' : 'Jentik negatif')}')),
          ],
        ],
        if (_busy) const LinearProgressIndicator(),
      ]);
    },
  );
}

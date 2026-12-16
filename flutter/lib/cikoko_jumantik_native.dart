import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:printing/printing.dart';

import 'api.dart';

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
  final _counts = List.generate(7, (_) => List.generate(2, (_) => TextEditingController(text: '0')));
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
    if (mounted && url == _url() && !widget.cases && widget.role == 'jumantik_rt') {
      final rows = data['rows'] as List? ?? [];
      final counts = rows.isEmpty ? null : rows.first['counts'] as List?;
      for (var i = 0; i < _counts.length; i++) {
        for (var col = 0; col < 2; col++) {
          _counts[i][col].text = counts == null ? '0' : '${counts[i][col]}';
        }
      }
    }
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

  Future<void> _pdf() async {
    final url = _url(pdf: true);
    final headers = widget.api.authHeaders();
    final token = widget.api.token;
    await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => Scaffold(
      appBar: AppBar(title: const Text('PDF Rekap Jumantik')),
      body: PdfPreview(
        canChangePageFormat: false, canChangeOrientation: false, canDebug: false,
        build: (_) async {
          if (token != widget.api.token) throw ApiError('Sesi berubah. Masuk kembali.');
          final result = await http.get(url, headers: headers).timeout(const Duration(seconds: 25));
          if (result.statusCode != 200 || !(result.headers['content-type'] ?? '').contains('application/pdf')) {
            throw ApiError('PDF belum dapat dibuka.');
          }
          return Uint8List.fromList(result.bodyBytes);
        },
      ),
    )));
  }

  Future<void> _pick({bool signature = false}) async {
    try {
      final file = await ImagePicker().pickImage(source: ImageSource.gallery);
      if (!mounted || file == null) return;
      if (signature) {
        await _submit('signature', {}, file: file, upload: 'signature');
      } else {
        setState(() => _letter = file);
      }
    } catch (_) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Foto belum dapat dipilih.')));
    }
  }

  @override
  void dispose() {
    for (final controller in [_patient, _address, _age, _rt, ..._counts.expand((pair) => pair)]) {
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
          if (locked) const ListTile(leading: Icon(Icons.lock_outline), title: Text('Rekap sudah ditandatangani')),
          if (data['can_recap'] == true) ...[
            Text('${rows.length} RT mengirim laporan · ${data['dbd_count']} laporan DBD'),
            for (final r in rows) Card(child: ListTile(
              title: Text('RT ${r['rt']} · ${r['officer']}'),
              subtitle: Text((r['counts'] as List).fold<int>(0, (n, p) => n + (p[0] as num).toInt()).toString() + ' bangunan diperiksa'),
            )),
            OutlinedButton.icon(onPressed: _busy ? null : _pdf,
              icon: const Icon(Icons.picture_as_pdf), label: const Text('Buka PDF rekap')),
            if (widget.role == 'jumantik_rw') ...[
              OutlinedButton(onPressed: _busy ? null : () => _pick(signature: true),
                child: const Text('Unggah tanda tangan JPG')),
              if (!locked) FilledButton(onPressed: _busy ? null : () async {
                final confirm = await showDialog<bool>(context: context, builder: (dialog) => AlertDialog(
                  title: const Text('Tandatangani rekap?'),
                  content: const Text('Rekap minggu ini akan dikunci setelah ditandatangani.'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Batal')),
                    FilledButton(onPressed: () => Navigator.pop(dialog, true), child: const Text('Tandatangani')),
                  ],
                ));
                if (confirm == true && mounted) await _submit('finalize', {});
              }, child: const Text('Tandatangani dan kunci rekap')),
            ],
          ],
          if (widget.role == 'jumantik_rt' && !locked) ...[
            const Text('Isi total tujuh tatanan. Minimal 50 bangunan per minggu.'),
            Form(key: _form, child: Column(children: [
              for (var i = 0; i < settings.length; i++) ...[
                ListTile(title: Text('${settings[i]}')),
                Row(children: [
                  Expanded(child: _field(_counts[i][0], 'Diperiksa', number: true)),
                  const SizedBox(width: 8),
                  Expanded(child: _field(_counts[i][1], 'Jentik (+)', number: true)),
                ]),
              ],
              FilledButton(onPressed: _busy ? null : () {
                if (!_form.currentState!.validate()) return;
                _submit('report', {for (var i = 0; i < 7; i++)
                  for (var j = 0; j < 2; j++) 'counts[$i][$j]':_counts[i][j].text});
              }, child: const Text('Simpan laporan RT')),
            ])),
          ],
        ],
        if (_busy) const LinearProgressIndicator(),
      ]);
    },
  );
}

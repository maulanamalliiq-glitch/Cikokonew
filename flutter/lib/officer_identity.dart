import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';

import 'api.dart';

class CikokoOfficerIdentity extends StatefulWidget {
  const CikokoOfficerIdentity({super.key, required this.api, this.onIdentityStatus});
  final CikokoApi api;
  final void Function(bool required, Uint8List? photo)? onIdentityStatus;

  @override
  State<CikokoOfficerIdentity> createState() => _CikokoOfficerIdentityState();
}

class _CikokoOfficerIdentityState extends State<CikokoOfficerIdentity> {
  Map<String, dynamic>? status;
  List<dynamic> pending = [];
  Uint8List? profilePhoto;
  XFile? ktp, selfie;
  String? error;
  bool busy = false;
  final picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    refresh();
  }

  Uri endpoint(String action, [Map<String, String> parameters = const {}]) =>
      Uri.parse(CikokoApi.root).replace(queryParameters: {
        'action': action,
        ...parameters,
      });

  Future<Uint8List> photo(String kind, [String? uid, String? revision]) async {
    final r = await http.get(endpoint('identity_photo', {
      'photo': kind,
      if (uid != null) 'user_id': uid,
      if (revision != null) 'revision': revision,
    }), headers: widget.api.authHeaders()).timeout(const Duration(seconds: 25));
    if (r.statusCode != 200 || !(r.headers['content-type'] ?? '').startsWith('image/')) {
      throw ApiError('Foto tidak dapat dimuat.');
    }
    return r.bodyBytes;
  }

  Future<void> refresh() async {
    try {
      final next = await widget.api.call('identity_status');
      final queue = next['reviewer'] == true
          ? (await widget.api.call('identity_queue'))['items'] as List<dynamic>
          : <dynamic>[];
      if (!mounted) return;
      setState(() { status = next; pending = queue; error = null; });
      final image = next['has_profile'] == true ? await photo('profile') : null;
      if (!mounted) return;
      setState(() => profilePhoto = image);
      widget.onIdentityStatus?.call(next['required'] == true, image);
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    }
  }

  Future<void> pick(bool identityCard) async {
    try {
      final file = await picker.pickImage(
        source: ImageSource.gallery, maxWidth: 2200, imageQuality: 85, requestFullMetadata: false);
      if (file != null && mounted) setState(() {
        if (identityCard) { ktp = file; } else { selfie = file; }
      });
    } catch (_) {
      if (mounted) setState(() => error = 'Foto gagal dipilih.');
    }
  }

  Future<void> upload() async {
    final tokenAtStart = widget.api.token;
    setState(() { busy = true; error = null; });
    try {
      final request = http.MultipartRequest('POST', endpoint('identity_upload'));
      request.headers.addAll(widget.api.authHeaders());
      request.fields['revision'] = '${status?['revision'] ?? 0}';
      for (final file in {'ktp': ktp, 'selfie': selfie}.entries) {
        final image = file.value;
        if (image == null) continue;
        if (await image.length() > 2 * 1024 * 1024) {
          throw ApiError('Ukuran foto maksimal 2 MB.');
        }
        request.files.add(http.MultipartFile.fromBytes(file.key,
          await image.readAsBytes(), filename: image.name));
      }
      if (!mounted || widget.api.token != tokenAtStart) return;
      final response = await request.send().then(http.Response.fromStream)
          .timeout(const Duration(seconds: 45));
      final result = jsonDecode(response.body) as Map<String, dynamic>;
      if (result['ok'] != true) throw ApiError('${result['error'] ?? 'Unggah gagal.'}');
      if (!mounted || widget.api.token != tokenAtStart) return;
      setState(() { ktp = null; selfie = null; });
      await refresh();
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> inspect(Map item) async {
    final uid = '${item['user_id']}';
    final revision = '${item['revision']}';
    setState(() { busy = true; error = null; });
    try {
      final images = await Future.wait([
        photo('ktp', uid, revision), photo('selfie', uid, revision)
      ]);
      if (!mounted) return;
      final review = await showDialog<({String decision, String note})>(
        context: context,
        builder: (context) => _IdentityReviewDialog(
          name: '${item['name']}', ktp: images[0], selfie: images[1]),
      );
      if (review == null || !mounted) return;
      await widget.api.call('identity_review', body: {
        'user_id': uid, 'revision': item['revision'],
        'decision': review.decision, 'note': review.note,
      });
      await refresh();
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final current = status;
    final required = current?['required'] == true;
    final reviewer = current?['reviewer'] == true;
    final both = current?['revision'] == 0;
    final canUpload = both ? ktp != null && selfie != null : ktp != null || selfie != null;
    const labels = {'incomplete': 'Lengkapi kedua foto', 'pending': 'Menunggu verifikasi',
      'approved': 'Terverifikasi', 'rejected': 'Verifikasi ditolak'};
    if (!required && !reviewer && error == null) return const SizedBox.shrink();
    return Card(child: Padding(padding: const EdgeInsets.all(16), child:
      Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          Expanded(child: Text('Verifikasi Petugas', style: Theme.of(context).textTheme.titleMedium)),
          IconButton(onPressed: busy ? null : refresh, tooltip: 'Perbarui', icon: const Icon(Icons.refresh)),
        ]),
        if (profilePhoto != null && widget.onIdentityStatus == null) Center(child: CircleAvatar(radius: 32,
          backgroundImage: MemoryImage(profilePhoto!))),
        if (required) ...[
          Text(labels[current?['status']] ?? 'Memuat status'),
          if ('${current?['note'] ?? ''}'.isNotEmpty) Text('${current?['note']}'),
          TextButton(onPressed: busy ? null : () => pick(true),
            child: Text(ktp == null ? 'Pilih foto KTP' : 'Ganti foto KTP terpilih')),
          TextButton(onPressed: busy ? null : () => pick(false),
            child: Text(selfie == null ? 'Pilih selfie' : 'Ganti selfie terpilih')),
          FilledButton(onPressed: busy || !canUpload ? null : upload,
            child: const Text('Ajukan verifikasi')),
        ],
        if (reviewer) ...[
          const Text('Pengajuan menunggu persetujuan'),
          if (pending.isEmpty) const Text('Belum ada pengajuan.'),
          for (final item in pending) ListTile(
            contentPadding: EdgeInsets.zero,
            title: Text('${item['name']}'), subtitle: Text('${item['role']}'),
            trailing: const Icon(Icons.chevron_right),
            onTap: busy ? null : () => inspect(item as Map)),
        ],
        if (error != null) Text(error!),
      ]),
    ));
  }
}

class _IdentityReviewDialog extends StatefulWidget {
  const _IdentityReviewDialog({required this.name, required this.ktp, required this.selfie});
  final String name;
  final Uint8List ktp, selfie;

  @override
  State<_IdentityReviewDialog> createState() => _IdentityReviewDialogState();
}

class _IdentityReviewDialogState extends State<_IdentityReviewDialog> {
  final note = TextEditingController();

  @override
  void dispose() {
    note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(widget.name),
    content: SizedBox(width: 500, child: SingleChildScrollView(child:
      Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Text('Foto KTP'), Image.memory(widget.ktp),
        const SizedBox(height: 12),
        const Text('Selfie'), Image.memory(widget.selfie, height: 160),
        TextField(controller: note, maxLength: 500, onChanged: (_) => setState(() {}),
          decoration: const InputDecoration(labelText: 'Alasan jika ditolak')),
      ]),
    )),
    actions: [
      TextButton(onPressed: () => Navigator.pop(context), child: const Text('Tutup')),
      TextButton(onPressed: note.text.trim().isEmpty ? null : () => Navigator.pop(context,
        (decision: 'rejected', note: note.text.trim())), child: const Text('Tolak')),
      FilledButton(onPressed: () => Navigator.pop(context,
        (decision: 'approved', note: '')), child: const Text('Setujui')),
    ],
  );
}

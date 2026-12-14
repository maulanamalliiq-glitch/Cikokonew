import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'photo_upload.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;


String cikokoFormalMessage(Object? error){
  final msg='${error??''}'.trim();
  if(msg.isEmpty||msg.length>240||RegExp(r'(SQLSTATE|PDO|database|fatal error|exception|stacktrace|unknown column|localhost|/var/|/home/|\\.php|config|server API|backend)',caseSensitive:false).hasMatch(msg)){
    return 'Layanan sedang mengalami kendala. Silakan mencoba kembali atau hubungi petugas.';
  }
  return msg;
}

// Tampilkan tanggal format Indonesia (09 Agu 2026), tanpa jam.
String cikokoDateOnly(dynamic raw){
  final s='$raw';
  if(s.length>=10 && RegExp(r'^\d{4}-\d{2}-\d{2}').hasMatch(s)){
    final y=s.substring(0,4); final m=int.tryParse(s.substring(5,7))??0; final d=s.substring(8,10);
    const months=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    if(m>=1&&m<=12) return '$d ${months[m-1]} $y';
    return s.substring(0,10);
  }
  return s;
}
class CikokoRequestProgress {
  static final ValueNotifier<double?> value=ValueNotifier<double?>(null);
  static int _current=0;
  static int begin(){final id=++_current;value.value=0;return id;}
  static void update(int id,double progress){if(id==_current)value.value=progress.clamp(0.0,0.95).toDouble();}
  static void finish(int id,{required bool success}){
    if(id!=_current)return;
    value.value=success?1:null;
    if(success)Future<void>.delayed(const Duration(milliseconds:900),(){
      if(id==_current)value.value=null;
    });
  }
}
class ApiError implements Exception {
  final String message;
  final int? statusCode;
  ApiError(this.message,{this.statusCode});
  @override String toString() => cikokoFormalMessage(message);
}
/// Reject malformed/ambiguous responses without treating an HTTP 200 error page
/// as a successful write. GET retains compatibility with legacy JSON maps.
Map<String,dynamic> cikokoDecodeResponse(List<int> bytes,int status,{required bool write}){
  final dynamic data=jsonDecode(utf8.decode(bytes));
  if(data is! Map<String,dynamic>)throw ApiError('Balasan server tidak valid');
  if(status>=200&&status<300&&write&&data['ok']!=true&&data['ok']!=false){
    throw ApiError('Server belum mengonfirmasi penyimpanan. Periksa riwayat sebelum mengirim ulang.');
  }
  return data;
}
class CikokoApi {
  static const root = 'https://datawebs.my.id/mobile-api/index.php';
  final _storage = const FlutterSecureStorage();
  String? token;
  Map<String,dynamic>? profile;
  Future<void> restore() async { token = await _storage.read(key:'cikoko_token'); if(token!=null) {try {profile = (await call('me'))['user'] as Map<String,dynamic>?;}on ApiError catch(e){if(e.statusCode==401||e.statusCode==403){token=null;profile=null;await _storage.delete(key:'cikoko_token');}}catch(_) {/* Gangguan sementara tidak mencabut sesi. */}} }
  Future<Map<String,dynamic>> call(String action, {Map<String,dynamic>? body, bool authorized = false}) async {
    final target=action.startsWith('google_')?root.replaceFirst('index.php','google_login_2608.php'):
      (action.startsWith('chat_v2548_')?root.replaceFirst('index.php','chat_v2548.php')
      :(action.startsWith('admin_push_')?root.replaceFirst('index.php','admin_push.php')
      :(action.startsWith('v211_')?root.replaceFirst('index.php','v211.php')
      :action.startsWith('activity_')?root.replaceFirst('index.php','activity_reports.php'):root)));
    final u=Uri.parse('$target?action=$action');
    final sessionAtStart=token;
    final progressId=body!=null?CikokoRequestProgress.begin():null;
    var successful=false;
    try {
      final headers={'Accept':'application/json','Content-Type':'application/json'};
      if(token!=null)headers['Authorization']='Bearer $token';
      final http.Response r= body==null ? await http.get(u,headers:headers).timeout(const Duration(seconds:25)) : await http.post(u, headers:headers,body:jsonEncode(body)).timeout(const Duration(seconds:40));
      if(sessionAtStart!=token)throw ApiError('Sesi akun berubah. Muat ulang halaman.');
      final d=cikokoDecodeResponse(r.bodyBytes,r.statusCode,write:body!=null);
      if(r.statusCode<200 || r.statusCode>=300 || d['ok']==false){
        final msg='${d['error']??'Layanan belum tersedia.'}';
        final lower=msg.toLowerCase();
        final feature=action.startsWith('chat_v2548_')?'chat':
          action.startsWith('review_')?'ulasan':
          action.startsWith('pppk_staff_')?'modul PPPK':'';
        if(feature.isNotEmpty&&(r.statusCode==404||
          lower.contains('endpoint tidak tersedia')||lower.contains('aksi tidak tersedia'))){
          throw ApiError('Layanan '+feature+' belum tersedia pada server (HTTP '+
            r.statusCode.toString()+'). Admin perlu memperbarui mobile-api.');
        }
        if(feature=='chat'&&r.statusCode>=500){
          throw ApiError('Server chat mengalami kendala (HTTP '+
            r.statusCode.toString()+'). Gunakan Cek Server untuk memeriksa layanan.');
        }
        throw ApiError(RegExp(r'SQLSTATE|database|INSERT INTO|PDO|Fatal error',
          caseSensitive:false).hasMatch(msg)
          ?'Layanan Cikoko sedang mengalami kendala. Silakan mencoba kembali.':msg,statusCode:r.statusCode);
       }
      successful=true;
      return d;
    } on SocketException {throw ApiError('Tidak ada koneksi internet');}
    on TimeoutException {throw ApiError(body==null?'Waktu koneksi habis. Coba muat ulang.':'Waktu koneksi habis. Periksa riwayat sebelum mengirim ulang.');}
    on http.ClientException {throw ApiError(body==null?'Koneksi ke layanan terputus. Coba muat ulang.':'Koneksi terputus. Periksa riwayat sebelum mengirim ulang.');}
    on FormatException {throw ApiError('Layanan Cikoko sedang mengalami kendala. Silakan mencoba kembali.');}
    finally {if(progressId!=null)CikokoRequestProgress.finish(progressId,success:successful);}
  }
  Future<Map<String,dynamic>> callWithQuery(String action,Map<String,String> query) async => call('$action&${Uri(queryParameters:query).query}');
  String photoUrl(String action,Map<String,String> params) => '${root.replaceFirst('index.php','v211.php')}?action=$action&${Uri(queryParameters:params).query}';
  Map<String,String> authHeaders() => token==null ? {} : {'Authorization':'Bearer $token'};
  Future<Map<String,dynamic>> callWithParams(String action,Map<String,String> params)=>callWithQuery(action,params);
  Future<void> login(String username,String password) async {
    final v=await call('login',body:{'username':username,'password':password});
    token = v['token'] as String;
    profile=Map<String,dynamic>.from(v['user'] as Map);
    await _storage.write(key:'cikoko_token',value:token);
  }
  Future<void> googleLogin(String idToken) async {
    final result = await call('google_login',body:{'id_token':idToken});
    token = result['token'] as String;
    profile = Map<String,dynamic>.from(result['user'] as Map);
    await _storage.write(key:'cikoko_token',value:token);
  }
  Future<void> googleLink(String idToken) async {
    if(token==null||token!.isEmpty)throw ApiError('Login Cikoko dahulu.');
    await call('google_link',body:{'id_token':idToken});
  }
  Future<void> register(Map<String,dynamic> fields) async { await call('register',body:fields); }
  Future<void> logout() async {
    if(token!=null){
      // Detach this physical device before destroying this account session.
      // Avoid delivering a former user's private chat push to the next user.
      try{
        final fcm=await FirebaseMessaging.instance.getToken()
            .timeout(const Duration(seconds:4));
        if(fcm!=null&&fcm.length>=40){
          await call('device_unregister',body:{'fcm_token':fcm})
            .timeout(const Duration(seconds:6));
        }
      }catch(_){}
      try{await call('logout',body:{});}catch(_){}
    }
    token=null;profile=null;await _storage.delete(key:'cikoko_token');
  }
  String media(String? path) {
    final p=path??'';
    if(p.isEmpty)return '';
    final u=Uri.tryParse(p);
    if(u!=null&&u.scheme=='https'&&u.host=='datawebs.my.id')return p;
    if(p.startsWith('assets/') && !p.contains('..'))return 'https://datawebs.my.id/$p';
    return '';
  }
  Future<Map<String,dynamic>> upload(String action,Map<String,String> fields,
      Map<String,List<String>> files,{void Function(double)? progress}) async {
    final sessionAtStart=token;
    final req=http.MultipartRequest('POST',Uri.parse(
      "${action.startsWith('chat_v2548_') ? root.replaceFirst('index.php','chat_v2548.php') : (action.startsWith('v211_') ? root.replaceFirst('index.php','v211.php') : root)}?action=$action"));
    req.headers['Accept']='application/json';
    if(token!=null)req.headers['Authorization']='Bearer $token';
    req.fields.addAll(fields);

    final progressId=CikokoRequestProgress.begin();
    var uploadSuccess=false;
    final temp=<File>[];
    final count=files.values.fold<int>(0,(sum,paths)=>sum+paths.length);
    var prepared=0;
    try {
      for(final entry in files.entries){
        for(final path in entry.value){
          String ready;
          try {
            ready=await CikokoPhotoUpload.prepare(entry.key,path);
          } on FileSystemException catch(e){
            throw ApiError(e.message);
          }
          if(ready!=path)temp.add(File(ready));
          req.files.add(await http.MultipartFile.fromPath(entry.key,ready));
          prepared++;
          final fraction=count==0?0.0:0.12*prepared/count;
          progress?.call(fraction);
          CikokoRequestProgress.update(progressId,fraction);
        }
      }
      final total=req.contentLength;
      final original=req.finalize();
      final streamed=http.StreamedRequest('POST',req.url);
      streamed.headers.addAll(req.headers);
      streamed.contentLength=total;
      final client=http.Client();
      try {
        final pending=client.send(streamed).timeout(const Duration(seconds:180));
        var sent=0;
        await streamed.sink.addStream(original.map((chunk){
          sent+=chunk.length;
          final fraction=total==0?0.12:0.12+0.82*sent/total;
          progress?.call(fraction);
          CikokoRequestProgress.update(progressId,fraction);
          return chunk;
        }));
        await streamed.sink.close();
        final response=await pending;
        final str=await response.stream.toBytes().timeout(const Duration(seconds:45));
        if(sessionAtStart!=token)throw ApiError('Sesi akun berubah. Muat ulang halaman.');
        final data=cikokoDecodeResponse(str,response.statusCode,write:true);
        if(response.statusCode<200 || response.statusCode>=300 || data['ok']!=true){
          throw ApiError("${data['error']??'Upload gagal'}");
        }
        uploadSuccess=true;
        progress?.call(1);
        return data;
      }finally{
        client.close();
      }
    } on TimeoutException {throw ApiError('Unggah melewati batas waktu. Periksa riwayat sebelum mengirim ulang.');}
    on http.ClientException {throw ApiError('Koneksi unggah terputus. Periksa riwayat sebelum mengirim ulang.');}
    on FormatException {throw ApiError('Respons unggah tidak valid. Periksa riwayat sebelum mengirim ulang.');}
    finally{
      CikokoRequestProgress.finish(progressId,success:uploadSuccess);
      for(final file in temp){
        try{if(await file.exists())await file.delete();}catch(_){}
      }
    }
  }
}

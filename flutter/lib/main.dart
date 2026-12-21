import 'cikoko_jumantik_monitor.dart';
import 'cikoko_dynamic_modules_2552.dart';
import 'profile_editor.dart';
import 'cikoko_unified_theme.dart';
import 'cikoko_v4_public_pages.dart';
import 'cikoko_v5_shell.dart';
import 'cikoko_v6_showcase.dart';
import 'cikoko_sdui_2620.dart';
import 'cikoko_v6_content.dart';
import 'cikoko_home_extra.dart';
import 'cikoko_admin_content_hub.dart';
import 'cikoko_admin_push_page.dart';
import 'cikoko_chat_v2548.dart';
import 'dart:async';
import 'dart:io';
import 'dart:math';
import 'package:path_provider/path_provider.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'cikoko_forgot_password.dart';


import 'push.dart';
import 'role_catalog.dart';
import 'cikoko_staff_guides.dart';
import 'structured_drawer.dart';
import 'integrated_services.dart';
import 'service_requirements.dart';
import 'cikoko_jumantik_2605.dart';
import 'cikoko_jumantik_native.dart';
import 'cikoko_asn_reports.dart';
import 'cikoko_weekly_jumantik_news.dart';
import 'app_update_2606.dart';
import 'jumantik_review_2606.dart';
import 'cikoko_jumantik_mandiri_2607.dart';
import 'cikoko_google_auth_2608.dart';
import 'cikoko_bank_sampah_2610.dart';
import 'cikoko_activity_reports.dart';
import 'cikoko_reports_workspace_2611.dart';
import 'waris_requirements.dart';
import 'admin_accounts.dart';
import 'mobile_editor.dart';
import 'permission_editor.dart';
import 'document_detail.dart';
import 'surat_identifier.dart';
import 'home_widgets.dart';
import 'public_letters.dart';
import 'v211_features.dart';
import 'rt_rw_letters.dart';
import 'rt_rw_signer_page.dart';
import 'boarding_houses_page.dart';
import 'lpj_pages.dart';
import 'cikoko_ppsu_leave.dart' show CikokoPpsuLeaveHub;
import 'cikoko_pppk_performance.dart';
import 'cikoko_pppk_staff.dart';
import 'cikoko_reviews.dart';
import 'cikoko_pjlp_2557_page.dart';

const navy=V6.ink, blue=V6.blue, pale=V6.background;
const sky=Color(0xffdceeff), ink=Color(0xff18334f);
final api=CikokoApi();
void main(){WidgetsFlutterBinding.ensureInitialized();runApp(const CikokoApp());}
class CikokoApp extends StatelessWidget {
 const CikokoApp({super.key});
 @override Widget build(BuildContext c)=>MaterialApp(title:'Cikoko',debugShowCheckedModeBanner:false,
 builder:(ctx,child)=>Stack(children:[
   if(child!=null)child,
   ValueListenableBuilder<double?>(valueListenable:CikokoRequestProgress.value,
     builder:(context,value,_)=>value==null?const SizedBox.shrink():Align(
       alignment:Alignment.topCenter,
       child:Padding(
         padding:EdgeInsets.fromLTRB(18,MediaQuery.paddingOf(context).top+6,18,0),
         child:Material(elevation:5,borderRadius:BorderRadius.circular(12),
         color:Colors.white,child:Padding(padding:const EdgeInsets.symmetric(horizontal:13,vertical:10),
           child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
             Row(children:[
               Icon(value==1?Icons.check_circle:Icons.sync,
                 color:value==1?Colors.green:blue,size:17),
               const SizedBox(width:8),
               Expanded(child:Text(value==1?'Proses berhasil diselesaikan':value>0?'Sedang mengirim data':'Permintaan sedang diproses',
                 style:const TextStyle(fontSize:12,fontWeight:FontWeight.w600))),
               if(value>0)Text('${(100*value).round()}%',style:const TextStyle(fontSize:12,fontWeight:FontWeight.w700)),
             ]),
             const SizedBox(height:7),
             LinearProgressIndicator(value:value>0?value:null,minHeight:4,
                 borderRadius:BorderRadius.circular(5)),
           ]))))),
     ),
 ]),theme:cikokoUnifiedTheme(),home:const CikokoUpdateGate2606(child: Entry()));
}
class Entry extends StatefulWidget{const Entry({super.key});@override State<Entry> createState()=>_EntryState();}
class _EntryState extends State<Entry>{
 bool loading=true;
 @override void initState(){
  super.initState();
  api.restore().whenComplete((){if(mounted)setState(()=>loading=false);});
 }
 @override Widget build(BuildContext context)=>loading
   ?Scaffold(backgroundColor:Colors.white,body:SafeArea(
     child:Stack(children:[
       const Positioned(left:0,right:0,bottom:0,child:V6Skyline(height:170)),
       Center(child:Column(mainAxisSize:MainAxisSize.min,children:[
        Container(width:125,height:125,alignment:Alignment.center,
         decoration:BoxDecoration(color:const Color(0xFFF0F7FF),
          borderRadius:V6.radius(28)),
         child:const Logo(size:96)),
        const SizedBox(height:23),
        const Text('Cikoko Smart',style:TextStyle(
         fontSize:28,fontWeight:FontWeight.w900,color:V6.ink)),
        const SizedBox(height:7),
        const Text('Kelurahan Cikoko',style:TextStyle(fontSize:13,
          fontWeight:FontWeight.w800,color:V6.ink)),
        const Text('Kecamatan Pancoran · Jakarta Selatan',
          style:TextStyle(fontSize:11,color:V6.secondary)),
        const SizedBox(height:32),
        const SizedBox(width:92,child:LinearProgressIndicator(
          minHeight:4,backgroundColor:V6.pale,color:V6.blue)),
        const SizedBox(height:10),
        const Text('Memuat aplikasi…',
          style:TextStyle(fontSize:10.5,color:V6.secondary)),
       ])),
     ])))
   :HomePage(key:ValueKey(api.token??'guest'),
      onAuthenticated:()=>setState((){}),onLogout:()=>setState((){}));
}
class Logo extends StatelessWidget{final double size;const Logo({super.key,this.size=58});@override Widget build(BuildContext c)=>ClipOval(child:Image.asset('assets/logo.png',width:size,height:size,fit:BoxFit.cover));}
class LoginPage extends StatefulWidget{final VoidCallback onLogin;const LoginPage({super.key,required this.onLogin});@override State<LoginPage> createState()=>_LoginState();}
class _LoginState extends State<LoginPage>{final user=TextEditingController(),pass=TextEditingController();bool busy=false,signup=false;bool hideLoginPassword=true,hideSignupPassword=true,hideConfirmPassword=true;final fields=<String,TextEditingController>{};
 @override void dispose(){user.dispose();pass.dispose();for(final c in fields.values){c.dispose();}super.dispose();}
 TextEditingController ctrl(String key)=>fields.putIfAbsent(key,()=>TextEditingController());
 Future<void> submit() async{setState(()=>busy=true);try{if(signup){if(ctrl('password').text!=ctrl('confirm').text)throw ApiError('Konfirmasi password tidak sama');await api.register({for(final k in ['name','username','password','confirm','address','rt','rw','phone','email']) k:ctrl(k).text.trim()});if(mounted){setState(()=>signup=false);notify(context,'Akun warga aktif. Silakan login.');}}else{await api.login(user.text.trim(),pass.text);widget.onLogin();}}catch(e){if(mounted)notify(context,'$e',error:true);}finally{if(mounted)setState(()=>busy=false);}}
 Future<void> signInGoogle() async {
   if(busy)return;
   setState(()=>busy=true);
   try {
     final idToken=await CikokoGoogleAuth2608.askForIdToken();
     await api.googleLogin(idToken);
     if(mounted)widget.onLogin();
   }catch(e){
     if(mounted){
       // A Credential Manager OAuth error can appear as "canceled" AFTER
       // the person picked an account. Do not silently hide that failure.
       notify(context,'Login Google gagal: '
         '${CikokoGoogleAuth2608.loginFailureMessage(e)}',error:true);
     }
   }finally{
     if(mounted)setState(()=>busy=false);
   }
 }
 @override
 Widget build(BuildContext context) {
  final title=signup?'Registrasi Warga':'Masuk ke Cikoko Smart';
  return Scaffold(
   appBar:AppBar(title:const Text('Cikoko Smart')),
   body:SafeArea(child:Center(child:SingleChildScrollView(
    padding:const EdgeInsets.fromLTRB(19,18,19,25),
    child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:420),
     child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      V6PageHeader(
       title:title,
       description:'Kelurahan Cikoko · Jakarta Selatan',
       icon:signup?Icons.person_add_alt_1_outlined:Icons.lock_outline,
      ),
      const SizedBox(height:6),
      if(signup)...[
       for(final e in const {
        'name':'Nama Lengkap','username':'Username',
        'password':'Kata Sandi','confirm':'Ulangi Kata Sandi',
        'address':'Alamat Lengkap','rt':'RT','rw':'RW',
        'phone':'Nomor Telepon','email':'Email',
       }.entries)Padding(padding:const EdgeInsets.only(bottom:12),
        child:TextField(controller:ctrl(e.key),
         obscureText:e.key=='password'?hideSignupPassword:
           e.key=='confirm'?hideConfirmPassword:false,
         keyboardType:e.key=='email'?TextInputType.emailAddress:
           (e.key=='phone'||e.key=='rt'||e.key=='rw')?TextInputType.number:TextInputType.text,
         decoration:InputDecoration(labelText:e.value,
           suffixIcon:e.key=='password'||e.key=='confirm'
            ?IconButton(
              key:Key('toggle_${e.key}_visibility'),
              tooltip:(e.key=='password'?hideSignupPassword:hideConfirmPassword)
                ?'Lihat kata sandi':'Sembunyikan kata sandi',
              icon:Icon((e.key=='password'?hideSignupPassword:hideConfirmPassword)
                ?Icons.visibility_outlined:Icons.visibility_off_outlined),
              onPressed:()=>setState((){
                if(e.key=='password')hideSignupPassword=!hideSignupPassword;
                else hideConfirmPassword=!hideConfirmPassword;
              }),
            ):null))),
      ] else ...[
       TextField(controller:user,textInputAction:TextInputAction.next,
        decoration:const InputDecoration(
         prefixIcon:Icon(Icons.person_outline,color:V6.secondary),
         labelText:'Username / NIK / Email')),
       const SizedBox(height:13),
       TextField(controller:pass,obscureText:hideLoginPassword,
        key:const Key('login_password_field'),
        onSubmitted:(_){if(!busy)submit();},
        decoration:InputDecoration(
         prefixIcon:const Icon(Icons.lock_outline,color:V6.secondary),
         labelText:'Kata Sandi',
         suffixIcon:IconButton(
           key:const Key('toggle_login_password_visibility'),
           tooltip:hideLoginPassword?'Lihat kata sandi':'Sembunyikan kata sandi',
           icon:Icon(hideLoginPassword
             ?Icons.visibility_outlined:Icons.visibility_off_outlined),
           onPressed:()=>setState(()=>hideLoginPassword=!hideLoginPassword),
         ))),
      ],
      if(!signup)Align(alignment:Alignment.centerRight,child:TextButton.icon(
       icon:const Icon(Icons.mark_email_unread_outlined,size:18),
       label:const Text('Lupa Kata Sandi? Kirim OTP Email'),
       onPressed:busy?null:()async{
        final changed=await Navigator.push<bool>(context,MaterialPageRoute<bool>(
         builder:(_)=>CikokoForgotPasswordPage(api:api,initialUsername:user.text.trim())));
        if(changed==true&&mounted)notify(context,'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
       },
      )),
      const SizedBox(height:20),
      SizedBox(height:46,child:FilledButton(
       onPressed:busy?null:submit,
       child:busy?const SizedBox(width:18,height:18,child:CircularProgressIndicator(strokeWidth:2)):
          Text(signup?'Daftar Sekarang':'Masuk',style:const TextStyle(fontWeight:FontWeight.w800)))),
      const SizedBox(height:8),
      TextButton(onPressed:busy?null:()=>setState(()=>signup=!signup),
       child:Text(signup?'Sudah punya akun? Masuk':'Belum punya akun? Registrasi',
         style:const TextStyle(color:V6.blue,fontSize:12,fontWeight:FontWeight.w700))),
      if(!signup)...[
        const SizedBox(height:12),
        OutlinedButton.icon(
          key:const Key('cikoko_google_login_2608'),
          onPressed:busy?null:signInGoogle,
          icon:const Icon(Icons.account_circle_outlined),
          label:const Text('Masuk dengan Google'),
        ),
        const SizedBox(height:6),
        const Text('Akun warga Google baru dibuat sebagai Warga. Akun lama harus dihubungkan melalui Profil setelah login biasa.',
          textAlign:TextAlign.center,
          style:TextStyle(fontSize:11,color:V6.secondary)),
      ],
      const SizedBox(height:15),
      OutlinedButton.icon(
       onPressed:()=>Navigator.push(context,MaterialPageRoute<void>(
         builder:(_)=>const V6Onboarding())),
       icon:const Icon(Icons.info_outline,size:17),
       label:const Text('Mengenal Cikoko Smart')),
      const SizedBox(height:19),
      const V6Skyline(height:57),
      const Center(child:Text('Layanan Digital Kelurahan Cikoko',
       style:TextStyle(color:V6.secondary,fontSize:10.5))),
     ])),
   ))),
  );
 }


}
void notify(BuildContext c,String text,{bool error=false}){ScaffoldMessenger.of(c).hideCurrentSnackBar();ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(error?cikokoFormalMessage(text):text),backgroundColor:error?Colors.red.shade700:navy));}
class HomePage extends StatefulWidget{final VoidCallback onLogout,onAuthenticated;const HomePage({super.key,required this.onLogout,required this.onAuthenticated});@override State<HomePage> createState()=>_HomeState();}
class _HomeState extends State<HomePage> {
  String section='Dashboard';
  String? notificationChatOwner;
  int nav=2;
  List<dynamic> items=[],events=[];
  List<Map<String,dynamic>> activeServices=cikokoDefaultIntegratedServices();
  String? websiteHeroUrl;
  BoxFit websiteHeroFit=BoxFit.cover;
  Alignment websiteHeroAlignment=Alignment.center;
  int get unreadCount=>events.where((e)=>e is Map && !cikokoNotificationIsRead(e['is_read'])).length;
  Map<String,int>? letterCounts;
  Map<String,bool> capabilities={};
  bool loading=true,permissionsOk=false,_refreshingEvents=false;
  Timer? timer;
  PushService? push;
  String get role => api.token==null?'guest':'${api.profile?['role']??'warga'}';
  String? asnProfile;
  String? asnLabel;
  bool get ekbangReviewer=>const {'kasiekbang','staf_ekbang'}.contains(asnProfile);
  String get roleLabel=>asnLabel??publicRoleLabel;
  String get publicRoleLabel=>role=='guest'?'Portal Publik':(roleNames[role]??role.toUpperCase());
  bool get isStaff=>role!='warga'&&role!='guest';
  bool get isAdmin=>capabilities['reports:view']==true;
  List<RoleFeature> get modules {
    final assigned=asnProfile;
    if(assigned!=null) return asnModules(assigned,capabilities);
    return role=='guest'?[roleFeatures['activity_public']!,roleFeatures['services']!,roleFeatures['waris']!,roleFeatures['waris_requirements']!,roleFeatures['jumantik']!,roleFeatures['jumantik_mandiri_news']!,roleFeatures['news']!,roleFeatures['announcements']!,roleFeatures['gallery']!]:modulesForRole(role,capabilities);
  }
  @override void initState(){super.initState();load();if(api.token!=null){push=PushService(api);push!.start((){ refresh(); refreshPublishedContent(); },onLocalOpen:(id){
      Map<String,dynamic>? entry;
      for(final candidate in events){
        if(candidate is Map && (candidate['id']??'').toString()==id.toString()){
          entry=Map<String,dynamic>.from(candidate);
          break;
        }
      }
      if(entry!=null){openNotification(entry);}
      else{resolveLocalNotification(id);}
    },onOpen:(message){
      WidgetsBinding.instance.addPostFrameCallback((_){
        if(!mounted)return;
        final pushId=int.tryParse('${message.data['event_id']??''}')??0;
        // Resolve the original inbox event before marking read, so FCM
        // and in-app taps open the same document/conversation.
        if(pushId>0){resolveLocalNotification(pushId);return;}
        if((message.data['category']??'')=='chat'){
          navigateChatEvent(pushId);
        }else{
          switchTo(destinationForPushCategory('${message.data['category']??''}',isStaff:isStaff));
        }
      });
    });timer=Timer.periodic(const Duration(seconds:15),(_)=>refresh());}}
  @override void dispose(){timer?.cancel();push?.dispose();super.dispose();}
  Future<void> refresh() async {
    if(api.token==null||_refreshingEvents)return;
    _refreshingEvents=true;
    try {
      // Recheck server permissions periodically. Revocations must hide the
      // menu automatically, while the API checks every protected request.
      try {
        final latest=await api.call('permissions');
        final raw=Map<String,dynamic>.from(latest['capabilities'] as Map);
        if(mounted)setState((){
          capabilities=raw.map((key,value)=>MapEntry(key,value==true));
          asnProfile=latest['asn_profile'] as String?;
          asnLabel=latest['asn_label'] as String?;
          permissionsOk=true;
          if(capabilities['chat:reply']!=true &&
             (section=='Pesan Masuk'||section=='Percakapan Chat')){
            section='Dashboard';
            nav=2;
            notificationChatOwner=null;
          }
        });
      } catch (e) {
        if(e is ApiError&&(e.statusCode==401||e.statusCode==403)){
          if(mounted){notify(context,'Sesi akun berubah. Masuk kembali untuk memuat menu baru.');await api.logout();if(mounted)widget.onLogout();}return;
        }
        if(mounted)setState((){
          capabilities={};
          permissionsOk=false;
          if(section=='Pesan Masuk'||section=='Percakapan Chat'){
            section='Dashboard';nav=2;notificationChatOwner=null;
          }
        });
      }
      // Delivery acknowledgement is not a read receipt. A visible app inbox
      // acknowledges that the receiving device fetched the relevant chat.
      try{
        if(role=='warga')await api.call('chat_inbox');
        else if(capabilities['chat:reply']==true)await api.call('chat_threads');
      }catch(_){}
      final v=await api.call('events');
      final incoming=List<dynamic>.from(v['events']??[]);
      final oldIds=events.map((e)=>'${e['id']??''}').toSet();
      final updatedPublications=incoming.any((e)=>
        !oldIds.contains('${e['id']??''}')&&
        ['berita','pengumuman','inovasi'].contains('${e['category']??''}'));
      await push?.onEvents(incoming);
      if(mounted)setState(()=>events=incoming);
      if(updatedPublications)await refreshPublishedContent();
    }catch(_){}
    finally{_refreshingEvents=false;}
  }
  // Read the header photo managed in the website admin, without changing app identity.
  Future<void> refreshWebsiteHeader()async{
    // First use the original public slideshow API already used by the website.
    // Works before additional appearance endpoints have been deployed.
    try{
      final data=await api.call('home_slides');
      final list=data['slides'] as List<dynamic>? ?? [];
      for(final entry in list){
        if(entry is! Map)continue;
        final filename=(entry['name']??'').toString();
        if(!RegExp(r'^[a-f0-9]{40}\.(jpg|png|webp)$').hasMatch(filename))continue;
        final url=Uri.https('datawebs.my.id','/mobile-api/index.php',
          {'action':'home_slide_photo','name':filename}).toString();
        if(mounted)setState((){
          websiteHeroUrl=url;
          websiteHeroFit=BoxFit.cover;
          websiteHeroAlignment=Alignment.center;
        });
        return;
      }
    }catch(_){/* Older backend or temporary network outage. */}
    // Fallback supports the website appearance slot when no slides exist.
    try{
      final result=await api.call('appearance_public');
      final hero=Map<String,dynamic>.from(result['hero'] as Map? ?? {});
      final source=(hero['image_url']??'').toString().trim();
      final uri=Uri.tryParse(source);
      final valid=uri!=null&&uri.scheme=='https'&&
        uri.host=='datawebs.my.id'&&uri.port==443&&
        !uri.path.contains('..')&&uri.fragment.isEmpty&&(
          (RegExp(r'^/assets/images/[A-Za-z0-9._-]+\.(jpg|jpeg|png|webp)$',
            caseSensitive:false).hasMatch(uri.path)&&uri.query.isEmpty)
          || (uri.path=='/mobile-api/index.php'&&
              uri.queryParameters.length==2&&
              uri.queryParameters['action']=='home_slide_photo'&&
              RegExp(r'^[a-f0-9]{40}\.(jpg|png|webp)$').hasMatch(
                uri.queryParameters['name']??'')));
      final horizontal=(int.tryParse('${hero['x']??50}')??50).clamp(0,100);
      final vertical=(int.tryParse('${hero['y']??50}')??50).clamp(0,100);
      if(mounted)setState((){
        websiteHeroUrl=valid?source:null;
        websiteHeroFit=hero['fit']=='contain'?BoxFit.contain:BoxFit.cover;
        websiteHeroAlignment=Alignment(
          (horizontal.toDouble()-50)/50,
          (vertical.toDouble()-50)/50,
        );
      });
    }catch(_){/* Keep built-in office image if backend is not yet deployed. */}
  }
  // Update website-published data without requiring a new APK or a manual restart.
  Future<void> refreshPublishedContent()async{
    await refreshWebsiteHeader();
    try{
      final v=await api.call('content');
      if(mounted)setState(()=>items=List<dynamic>.from(v['items']??[]));
    }catch(_){}
  }
  Future<void> load() async {
    if(mounted)setState(()=>loading=true);
    try {
      if(api.token==null){if(mounted)setState(()=>permissionsOk=true);}else{
      final permissionResult=await api.call('permissions');
      final raw=Map<String,dynamic>.from(permissionResult['capabilities'] as Map);
      if(mounted)setState((){capabilities=raw.map((key,value)=>MapEntry(key,value==true));
        asnProfile=permissionResult['asn_profile'] as String?;
        asnLabel=permissionResult['asn_label'] as String?;permissionsOk=true;});}
    } catch(e){if(mounted){setState(()=>permissionsOk=false);notify(context,'Hak akses belum tersambung: $e',error:true);}}
    try {
      await refresh();
      await refreshWebsiteHeader();
      final result=await api.call('content');
      if(mounted)setState(()=>items=List<dynamic>.from(result['items']??[]));
      // Katalog aktif dan logo yang sama untuk pengunjung, warga, dan pegawai.
      // Fallback endpoint lama dipakai hanya saat patch API publik belum dipasang.
      try{
        Map<String,dynamic> data;
        try{
          data=await api.call('integrated_services_public');
        }catch(_){
          if(api.token==null)rethrow;
          data=await api.call('integrated_services');
        }
        final all=List<dynamic>.from(data['items']??[]);
        final combined=all.map((e)=>Map<String,dynamic>.from(e as Map)).toList();
        try {
          final published=await cikokoFetchPublishedServiceData();
          combined.addAll(cikokoPublishedCmsServices(published));
        } catch (_) { /* Katalog layanan lama tetap dapat digunakan. */ }
        if(mounted)setState(()=>activeServices=combined);
      }catch(_){/* Tampilkan katalog bawaan saat server belum diperbarui. */}
      // This is public letter service-wide data, not the user's private history.
      try {
        final summary=await api.call('public_letter_status');
        final raw=Map<String,dynamic>.from(summary['counts'] as Map);
        if(mounted)setState(()=>letterCounts={
          for(final key in ['masuk','proses','selesai'])
            key:(raw[key] as num?)?.toInt()??0,
        });
      }catch(_){if(mounted)setState(()=>letterCounts=null);}
    }catch(e){if(mounted)notify(context,'$e',error:true);}
    finally {if(mounted)setState(()=>loading=false);}
  }
  bool get guest=>api.token==null;
  bool _needsLogin(String route)=>route=='Surat Ahli Waris'||route=='Surat Pengantar RT/RW'||route.startsWith('Laporan ')||route=='Jumantik Warga'||route=='Jumantik Mandiri'||route=='Laporan Jumantik RT/RW'||route=='Riwayat'||route=='Verifikasi Laporan'||route=='Verifikasi Ahli Waris'||route=='Laporan Kegiatan Admin'||route=='Hubungi Kami'||route=='Edit Profil';
  Future<void> openLogin() async {
    if(!mounted)return;
    final loggedIn=await Navigator.of(context).push<bool>(MaterialPageRoute<bool>(
      builder:(pageContext)=>LoginPage(onLogin:()=>Navigator.of(pageContext).pop(true)),
    ));
    if(loggedIn==true&&mounted){widget.onAuthenticated();}
  }
  void switchTo(String route) {
    if(route=='Persyaratan Ahli Waris'){
      showCikokoWarisRequirements(context,
        onApply:(){if(mounted)switchTo('Surat Ahli Waris');});
      return;
    }
    if(guest&&_needsLogin(route)){openLogin();return;}
    setState((){
      section=route;
      if(route=='Laporan Terpadu')nav=3;
      else if(route=='Kelola Semua Halaman'||route=='Push Notifikasi')nav=0;
      else if(route=='Kelola Layanan Terpadu')nav=1;
      else if(route=='Verifikasi Laporan')nav=3;
      else if(route=='Layanan Online')nav=0;
      else if(route=='Inovasi')nav=1;
      else if(route=='Dashboard')nav=2;
      else if(route=='Profil')nav=4;
    });
  }
  void selectNav(int index){
    switch(index){
      case 0: switchTo('Layanan Online');break;
      case 1: switchTo('Inovasi');break;
      case 2: switchTo('Dashboard');break;
      case 3: switchTo('Laporan Terpadu');break;
      case 4: switchTo('Profil');break;
    }
  }
  IconData iconFor(String s)=>switch(s){
    'Pendataan Rumah Kos'=>Icons.apartment_outlined,'Dashboard'=>Icons.home_outlined,'Laporan Terpadu'=>Icons.assignment_outlined,'Tentang Kami'=>Icons.info_outline,'Menu Cikoko'=>Icons.grid_view_rounded,
    'Berita & Kegiatan'=>Icons.newspaper_outlined,'Pengumuman'=>Icons.campaign_outlined,
    'Layanan Online'=>Icons.widgets_outlined,'Galeri'=>Icons.photo_library_outlined,
    'Surat Ahli Waris'=>Icons.description_outlined,'Persyaratan Ahli Waris'=>Icons.fact_check_outlined,'Surat Pengantar RT/RW'=>Icons.markunread_mailbox_outlined,
    'Surat Wilayah'=>Icons.fact_check_outlined,'Wilayah Ketua RT/RW'=>Icons.location_city_outlined,'Laporan Jumantik'=>Icons.bug_report_outlined,'Laporan Jumantik RT/RW'=>Icons.bug_report_outlined,'Jumantik Mandiri'=>Icons.health_and_safety_outlined,'Berita Jumantik Cikoko'=>Icons.newspaper_outlined,
    'Jumantik Warga'=>Icons.bug_report_outlined,'Laporan Kegiatan'=>Icons.assignment_outlined,'Laporan Kegiatan Admin'=>Icons.assignment_turned_in_outlined,'Verifikasi Ahli Waris'=>Icons.verified_user_outlined,
    'Rekap Keuangan LPJ'=>Icons.bar_chart_outlined,'Laporan LPJ RT'=>Icons.receipt_long_outlined,'Laporan LPJ RW'=>Icons.receipt_long_outlined,'Laporan LPJ LMK'=>Icons.receipt_long_outlined,
    'Laporan FKDM'=>Icons.shield_outlined,'Laporan LMK'=>Icons.groups_outlined,
    'Laporan Posyandu'=>Icons.medical_services_outlined,'Laporan Dasawisma'=>Icons.family_restroom_outlined,
    'Laporan PPSU'=>Icons.cleaning_services_outlined,'Laporan Kerja Bakti'=>Icons.volunteer_activism_outlined,
    'Tambah Berita'=>Icons.post_add_outlined,'Tambah Pengumuman'=>Icons.add_alert_outlined,
    'Tambah Arsip Ahli Waris'=>Icons.create_new_folder_outlined,'Arsip Ahli Waris'=>Icons.folder_copy_outlined,
    'Hak Akses Role'=>Icons.admin_panel_settings_outlined,'Kelola Akun Petugas'=>Icons.manage_accounts_outlined,'Manajemen Bendahara RT/RW'=>Icons.account_balance_wallet_outlined,'Riwayat'=>Icons.history,
    'Pesan Masuk'=>Icons.forum_outlined,'Hubungi Kami'=>Icons.chat_bubble_outline,
    'Push Notifikasi'=>Icons.notifications_active_outlined,
    'Notifikasi'=>Icons.notifications_none,'Inovasi'=>Icons.auto_awesome_outlined,'Profil'=>Icons.person_outline,
    'Agenda'=>Icons.calendar_month_outlined,'Profil Wilayah'=>Icons.place_outlined,'Katalog DKI'=>Icons.account_balance_outlined,
    _=>Icons.category_outlined};
  Future<void> confirmExit() async {
    final leave=await showDialog<bool>(context:context,builder:(dialog)=>AlertDialog(
      title:const Text('Konfirmasi Keluar'),
      content:const Text('Apakah Anda ingin keluar dari aplikasi Cikoko?'),
      actions:[TextButton(onPressed:()=>Navigator.pop(dialog,false),child:const Text('Tidak')),
        FilledButton(onPressed:()=>Navigator.pop(dialog,true),child:const Text('Ya'))],
    ));
    if(leave==true&&mounted){SystemNavigator.pop();}
  }
  @override Widget build(BuildContext c){
    final colors=cikokoColorsForRole(role);
    return Theme(data:cikokoUnifiedTheme(colors),child:PopScope(canPop:false,onPopInvokedWithResult:(didPop,result){if(!didPop)confirmExit();},child:Scaffold(
    appBar:AppBar(
      backgroundColor:colors.end,foregroundColor:Colors.white,
      iconTheme:const IconThemeData(color:Colors.white),
      toolbarHeight:56 + (MediaQuery.textScalerOf(c).scale(28) - 28)
          .clamp(0.0, double.infinity).toDouble(),
      titleSpacing:0,elevation:0,
      systemOverlayStyle:SystemUiOverlayStyle.light,
      title:Row(children:[
       Container(width:35,height:35,padding:const EdgeInsets.all(2),
        decoration:BoxDecoration(color:colors.wash,borderRadius:V6.radius(9)),
        child:const Logo(size:30)),
       const SizedBox(width:9),
       Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text(section=='Dashboard'?'Cikoko Smart':section,maxLines:1,overflow:TextOverflow.ellipsis,
          style:const TextStyle(fontSize:17,fontWeight:FontWeight.w900,color:Colors.white)),
        Text(section=='Dashboard'?'Kelurahan Cikoko · '+roleLabel:'Cikoko Smart · '+roleLabel,
          maxLines:1,overflow:TextOverflow.ellipsis,
          style:const TextStyle(fontSize:10.4,color:Colors.white)),
       ])),
      ]),
      actions:[
       IconButton(tooltip:'Notifikasi',onPressed:()=>switchTo('Notifikasi'),
         icon:Badge(isLabelVisible:unreadCount>0,label:Text(unreadCount>99?'99+':'$unreadCount'),
           child:const Icon(Icons.notifications_none_outlined,color:Colors.white))),
       IconButton(tooltip:'Edit Profil Pengguna',
         onPressed:guest?openLogin:()=>switchTo('Edit Profil'),
         icon:const Icon(Icons.account_circle_outlined,color:Colors.white)),
      ],
    ),
    drawer:Drawer(child:CikokoStructuredDrawer(
      avatar:const Logo(size:52),
      accountName:'${api.profile?['name']??'Warga Cikoko'}',
      roleLabel:roleLabel,
      guest:guest,
      allowedFeatures:modules,
      currentRoute:section,
      iconFor:iconFor,
      onClose:()=>Navigator.pop(context),
      onNavigate:(route){Navigator.pop(context);switchTo(route);},
      onLogin:(){Navigator.pop(context);openLogin();},
      onLogout:()async{
        Navigator.pop(context);
        await api.logout();
        widget.onLogout();
      },
    )),
    body:loading?const Center(child:CircularProgressIndicator()):LayoutBuilder(
      builder:(context,constraints)=>Padding(
        padding:EdgeInsets.symmetric(horizontal:constraints.maxWidth>=720?24:0),
        child:_page(),
      ),
    ),
    bottomNavigationBar:V6BottomNavigation(selected:nav,onSelected:selectNav),
    floatingActionButton:section!='Hubungi Kami'&&section!='Pesan Masuk'&&section!='Percakapan Chat'
      ?FloatingActionButton.small(
        heroTag:'cikoko-quick-report-chat',
        tooltip:role=='admin'||role=='admin_kelurahan'?'Chat Admin':'Chat Cikoko',
        onPressed:()=>switchTo(role=='admin'||role=='admin_kelurahan'?'Pesan Masuk':'Hubungi Kami'),
        backgroundColor:colors.accent,
        foregroundColor:Colors.white,
        child:const Icon(Icons.chat_bubble_outline_rounded))
      :null,
  )));
  }
  // Wrap every route with allowlisted, published presentation components.
  // Native access rules and page widgets remain unchanged.
  Widget _page()=>Align(
    alignment:Alignment.topCenter,
    child:ConstrainedBox(
      constraints:const BoxConstraints(maxWidth:960),
      child:CikokoUiPageFrame2620(
        key:ValueKey('sdui-page-$section'),pageId:section,
        child:_pageForRoute(section),
      ),
    ),
  );
  Widget _pageForRoute(String section){switch(section){
    case 'Dashboard':return home();
     case 'Modul Dinamis':return CikokoDynamicModulesPage(api:api,role:role);
    case 'Kehadiran PPPK':
      return role=='pppk'?CikokoPppkAttendancePage(api:api):
        const Center(child:Text('Menu ini hanya untuk akun PPPK.'));
    case 'Cuti PPPK':
      return role=='pppk'?CikokoPppkLeavePage(api:api):
        const Center(child:Text('Menu ini hanya untuk akun PPPK.'));
    case 'Kelola Cuti PPPK':
      return ['admin','admin_kelurahan','asn','lurah'].contains(role)
        ?CikokoPppkLeaveApprovalPage(api:api,role:role)
        :const Center(child:Text('Hanya pejabat berwenang.'));
    case 'Absensi dan Kinerja PJLP':
      return CikokoPjlp2557Page(api:api,role:role,fieldReviewer:ekbangReviewer);
    case 'Bank Sampah Cikoko':
      return CikokoBankSampahApi2610.supportedRoles.contains(role)
        ?BankSampahPage2610(api:api)
        :const Center(child:Text('Akun ini tidak memiliki akses ke Bank Sampah.'));
    case 'Kinerja PPPK':
      return role=='pppk' || role=='admin' || role=='admin_kelurahan' || ekbangReviewer
        ? CikokoPppkPerformancePage(api:api,role:role,fieldReviewer:ekbangReviewer)
        : const Center(child:Text('Modul khusus PPPK dan Admin.'));
    case 'Cuti PPSU':
    case 'Kelola Cuti PPSU':
    case 'Persetujuan Cuti PPSU':
      return CikokoPpsuLeaveHub(api:api,role:role);
    case 'Kelola Semua Halaman':
      return role=='admin'||role=='admin_kelurahan'
        ?CikokoAdminContentHub(api:api,role:role,openInApp:switchTo,
         onPublished:(){refreshWebsiteHeader();refreshPublishedContent();})
        :const Center(child:Text('Hanya admin yang dapat mengelola konten.'));
    case 'Push Notifikasi':
      return role=='admin'||role=='admin_kelurahan'
        ?CikokoAdminPushPage(api:api,onSent:refresh)
        :const Center(child:Text('Menu ini hanya untuk administrator.'));
    case 'Publikasi Kegiatan':return CikokoActivityReports(
      api:api,onJumantikRoute:switchTo);
    case 'Konfirmasi Publikasi Laporan':
      return role=='admin'
        ?CikokoActivityReports(api:api,mode:ActivityMode.admin,onJumantikRoute:switchTo)
        :const Center(child:Text('Khusus Admin Utama.'));
    case 'Laporan Terpadu':return CikokoReportsWorkspace2611(
      role:role,guest:guest,modules:modules,letterCounts:letterCounts,
      navigate:switchTo,buildReport:_pageForRoute);
    case 'Tentang Kami':return V6AboutPage(api:api,navigate:switchTo);
    case 'Menu Cikoko':return menuPage();
    case 'Berita & Kegiatan':return V6NewsPage(api:api,content:items,onOpen:_openV5Article);
    case 'Agenda':return V6AgendaPage(content:items);
    case 'Profil Wilayah':return V6RegionPage(api:api,navigate:switchTo);
    case 'Pengumuman':return feed('pengumuman');
    case 'Layanan Online':return V6ServicesPage(
      guest:guest,onOpen:_openV6Service,
      integratedServices:activeServices,
      onIntegratedOpen:_openIntegratedService);
    case 'Katalog DKI':return CikokoIntegratedServices(api:api);
     case 'Kelola Layanan Terpadu':return role=='admin' ? CikokoIntegratedServices(api:api,admin:true) : const Center(child:Text('Menu ini hanya tersedia untuk Admin Utama.'));
    case 'Galeri':return V6GalleryPage(api:api,content:items);
    case 'Surat Ahli Waris':return _v6Form('Pengajuan Ahli Waris','Lengkapi formulir dan dokumen yang diminta.',const WarisForm());
    case 'Surat Pengantar RT/RW':return _v6Form('Pengantar RT/RW','Lengkapi data pengantar wilayah.',RtRwLettersPage(api:api));
    case 'Data Rumah Kos':return V6BoardingHouseDirectoryPage(api:api);
    case 'Pendataan Rumah Kos':return BoardingHousesPage(api:api,role:role);
    case 'Surat Wilayah':return RtRwLettersPage(api:api);
    case 'TTD & Stempel':return RtRwSignerPage(api:api);
    case 'Wilayah Ketua RT/RW':return RtRwOfficerManager(api:api);
    case 'Laporan Jumantik':
      return Jumantik2605Api.isStaff(role)
        ?CikokoJumantikNative(api:api,role:role)
        :(!guest && CikokoJumantikMandiri2607.eligible(role)
          ?JumantikMandiriWarga2607(api:api)
          :const Center(child:Text('Silakan masuk untuk Jumantik Mandiri.')));
    case 'Laporan Jumantik RT/RW':
      return Jumantik2605Api.isStaff(role)
        ?CikokoJumantikNative(api:api,role:role)
        :const Center(child:Text('Form khusus akun Jumantik RT/RW.'));
    case 'Laporan Bidang ASN':return CikokoAsnReports(api:api);
    case 'Pemantauan Laporan Jumantik':
      return const {'admin','admin_kelurahan','asn','lurah','pejabat'}.contains(role)
        ? CikokoJumantikMonitor(api:api) : featureUnavailable(section);
    case 'Monitoring Wilayah':
      return const {'jumantik_rw','lurah','asn','pejabat','admin'}.contains(role)
        ?CikokoJumantikNative(api:api,role:role):featureUnavailable(section);
    case 'Laporan Kasus DBD':
      return Jumantik2605Api.isStaff(role)
        ?CikokoJumantikNative(api:api,role:role,cases:true):featureUnavailable(section);
    case 'Jumantik Mandiri':
      return !guest&&CikokoJumantikMandiri2607.eligible(role)
        ?JumantikMandiriWarga2607(api:api)
        :const Center(child:Text('Jumantik Mandiri untuk akun selain Admin.'));
    case 'Berita Jumantik Cikoko':
      return DefaultTabController(length: 2, child: Column(children: [
        const TabBar(tabs: [Tab(text: 'Berita mingguan'), Tab(text: 'Arsip berita')]),
        Expanded(child: TabBarView(children: [
          ListView(padding: const EdgeInsets.all(12), children: const [CikokoWeeklyJumantikCards()]),
          const JumantikNews2605(),
        ])),
      ]));
    case 'Berita Jumantik Mandiri Warga':
      return const JumantikMandiriNews2607();
    case 'Verifikasi Jumantik Mandiri':
      return role=='admin'
        ?JumantikMandiriAdmin2607(api:api)
        :const Center(child:Text('Verifikasi hanya untuk Super Admin.'));
    case 'Verifikasi Jumantik':
      return role=='admin'
        ?CikokoJumantikReview2606(api:api)
        :const Center(child:Text('Khusus Super Admin.'));
    case 'Alur PTSP':return role=='ptsp'
        ? const CikokoStaffGuidePage(role:'ptsp')
        : const Center(child:Text('Khusus petugas PTSP.'));
    case 'Alur Sosial':return role=='sosial'
        ? const CikokoStaffGuidePage(role:'sosial')
        : const Center(child:Text('Khusus petugas Sosial.'));
    case 'Alur Kerja ASN':return role=='asn'
        ? const CikokoStaffGuidePage(role:'asn')
        : const Center(child:Text('Khusus petugas ASN.'));
    case 'Laporan Kegiatan':return _v6Form('Laporan Kegiatan','Pelaporan kegiatan wilayah.',const ReportForm(kind:'kegiatan'));
    case 'Rekap Keuangan LPJ':return LpjRecapPage(api:api);
    case 'Laporan LPJ RT':return _v6Form('LPJ RT','Pertanggungjawaban kegiatan dan keuangan RT.',LpjPage(api:api,kind:'lpj_rt'));
    case 'Laporan LPJ RW':return _v6Form('LPJ RW','Pertanggungjawaban kegiatan dan keuangan RW.',LpjPage(api:api,kind:'lpj_rw'));
    case 'Laporan LPJ LMK':return LpjLmkMenu(onOpen:switchTo);
    case 'Laporan LPJ LMK A':return _v6Form('LPJ LMK A','Laporan pertanggungjawaban LMK modul A.',LpjPage(api:api,kind:'lpj_lmk_a'));
    case 'Laporan LPJ LMK B':return _v6Form('LPJ LMK B','Laporan pertanggungjawaban LMK modul B.',LpjPage(api:api,kind:'lpj_lmk_b'));
    case 'Laporan FKDM':return _v6Form('Laporan FKDM','Pelaporan kegiatan FKDM.',const ReportForm(kind:'fkdm'));
    case 'Laporan LMK':return _v6Form('Laporan LMK','Pelaporan kegiatan LMK.',const ReportForm(kind:'lmk'));
    case 'Laporan Posyandu':return _v6Form('Laporan Posyandu','Pelaporan kegiatan Posyandu.',const ReportForm(kind:'posyandu'));
    case 'Laporan Dasawisma':return _v6Form('Laporan Dasawisma','Pelaporan kegiatan Dasawisma.',const ReportForm(kind:'pkk'));
    case 'Laporan Kerja Bakti':return _v6Form('Laporan Kerja Bakti','Pelaporan kegiatan kerja bakti.',const ReportForm(kind:'kerja_bakti'));
    case 'Laporan PPSU':return _v6Form('Laporan PPSU','Dokumentasi kegiatan PPSU.',PpsuReportPage(api:api));
    case 'Riwayat':return V6HistoryPage(api:api,onOpen:_openV6History);
    case 'Hubungi Kami':return const ChatPage();
    case 'Pesan Masuk':return const AdminChatPage();
    case 'Percakapan Chat':return role=='warga'||notificationChatOwner==null
      ?const ChatPage():CikokoLiveChat(api:api,userId:notificationChatOwner,title:'Percakapan Warga');
    case 'Notifikasi':return V6NotificationPage(guest:guest,events:events,onOpen:openNotification,login:openLogin,onRefresh:refresh,onReadAll:markAllNotificationsRead);
    case 'Inovasi':return InnovationPage(api:api);
     case 'Ulasan Aplikasi':return CikokoReviewPage(api:api);
     case 'Rekap Ulasan':return (role=='admin'||role=='admin_kelurahan')?CikokoAdminReviewReport(api:api):const Center(child:Text('Hanya admin yang dapat membuka rekap ulasan.'));
    case 'Profil':return guest?profilePage():CivicProfilePage(
      key:const ValueKey('cikoko-profile-view'),api:api,onNavigate:switchTo,
      onLogout:()async{await api.logout();widget.onLogout();});
    case 'Edit Profil':return guest?profilePage():CivicProfilePage(
      key:const ValueKey('cikoko-profile-edit'),api:api,startEditing:true,
      onNavigate:switchTo,
      onLogout:()async{await api.logout();widget.onLogout();});
    case 'Verifikasi Laporan':return const AdminReports();
    case 'Verifikasi Ahli Waris':return (capabilities['waris:verify']==true&&capabilities['reports:view']==true) ? AdminReports(onlyKind:'waris',allowWarisDate:role=='admin') : const Center(child:Text('Hak akses verifikasi belum diberikan.'));
    case 'Laporan Kegiatan Admin':return role=='admin' ? const AdminReports(onlyKind:'report') : const Center(child:Text('Khusus Admin Utama.'));
    case 'Tambah Berita':return MobileEditor(api:api,mode:'berita');
    case 'Tambah Pengumuman':return MobileEditor(api:api,mode:'pengumuman');
    case 'Tambah Arsip Ahli Waris':return ArchiveEditorPage(api:api);
    case 'Arsip Ahli Waris':return ArchiveList(api:api);
    case 'Hak Akses Role':return RolePermissionPage(api:api);
    case 'Kelola Akun Petugas':return AdminAccountsPage(api:api);
    case 'Manajemen Bendahara RT/RW':
      // UI tidak membuka menu sensitif untuk role lain; server tetap
      // mewajibkan autentikasi Admin Utama di setiap request.
      return role == 'admin' && capabilities['role:manage'] == true
          ? AdminAccountsPage(api:api, bendaharaOnly:true)
          : const Center(child:Text('Hanya Admin Utama yang dapat mengelola Bendahara.'));
    default: return featureUnavailable(section);
  }}
  Widget _v6Form(String title,String description,Widget content)=>Column(children:[
    V6FormHeading(title:title,description:description),
    Expanded(child:content is ReportForm
      ?CikokoActivityModule(api:api,category:content.kind,form:content)
      :content is PpsuReportPage
        ?CikokoActivityModule(api:api,category:'ppsu',form:content)
        :content),
  ]);
  Widget featureUnavailable(String name) => Center(child:Padding(padding:const EdgeInsets.all(22),child:Card(child:Padding(padding:const EdgeInsets.all(24),child:Column(mainAxisSize:MainAxisSize.min,children:[const Icon(Icons.construction_outlined,size:44,color:blue),const SizedBox(height:16),Text(name,style:Theme.of(context).textTheme.titleLarge),const SizedBox(height:10),const Text('Halaman ini tercantum dalam rancangan role, tetapi modul data dan API belum tersedia. Tidak ada perubahan data yang dilakukan.',textAlign:TextAlign.center),const SizedBox(height:18),FilledButton(onPressed:()=>switchTo('Dashboard'),child:const Text('Kembali ke Beranda'))])))));
  Widget menuPage()=>ListView(padding:const EdgeInsets.all(14),children:[
    Text('Menu $roleLabel',style:Theme.of(context).textTheme.titleLarge),const SizedBox(height:6),
    const Text('Pilih layanan sesuai kewenangan akun.',style:TextStyle(color:Colors.blueGrey)),
    if(!permissionsOk)const Card(child:ListTile(leading:Icon(Icons.warning_amber_rounded,color:Colors.orange),title:Text('Izin server belum berhasil dimuat'),subtitle:Text('Menu khusus disembunyikan sampai koneksi pulih.'))),
    const SizedBox(height:12),if(!guest)Card(child:ListTile(onTap:()=>switchTo('Modul Dinamis'),leading:const CircleAvatar(child:Icon(Icons.widgets_outlined)),title:const Text('Modul Dinamis'),subtitle:const Text('Layanan native yang ditambahkan melalui admin'),trailing:const Icon(Icons.chevron_right))),for(final f in modules)Card(child:ListTile(onTap:()=>switchTo(f.route),leading:CircleAvatar(backgroundColor:sky,child:Icon(iconFor(f.route),color:blue)),title:Text(f.title,style:const TextStyle(fontWeight:FontWeight.w600,fontSize:13.5)),subtitle:Text(f.connected?f.description:'${f.description} • Modul belum terintegrasi',style:const TextStyle(fontSize:11.5)),trailing:const Icon(Icons.chevron_right))),
  ]);
  Future<void> showOfficeProfile() async {
    await showModalBottomSheet<void>(context:context,isScrollControlled:true,
      showDragHandle:true,builder:(sheetContext)=>SafeArea(child:Padding(
        padding:const EdgeInsets.fromLTRB(20,0,20,24),child:Column(mainAxisSize:MainAxisSize.min,
          crossAxisAlignment:CrossAxisAlignment.start,children:[
            const Text('Profil Kelurahan Cikoko',style:TextStyle(fontSize:19,color:navy,fontWeight:FontWeight.w800)),
            const SizedBox(height:8),
            const Text('Kecamatan Pancoran, Kota Administrasi Jakarta Selatan. Pelayanan publik, informasi, dan pengajuan surat tersedia melalui Cikoko.'),
            const SizedBox(height:14),
            FilledButton.icon(onPressed:(){Navigator.pop(sheetContext);switchTo('Layanan Online');},
              icon:const Icon(Icons.widgets_outlined),label:const Text('Lihat Layanan')),
          ]))));
  }
  List<RoleFeature> get homeShortcuts {
    if(role=='warga'||guest){
      final wanted=['Layanan Online','Surat Pengantar RT/RW','Surat Ahli Waris','Laporan Jumantik','Riwayat','Berita & Kegiatan','Pengumuman'];
      return wanted.map((route)=>roleFeatures.values.firstWhere((f)=>f.route==route)).toList();
    }
    return modules.take(6).toList();
  }

  Widget home(){
    if(role=='admin'||role=='admin_kelurahan'){
      return V6AdminHome(modules:modules,roleName:roleLabel,
        counts:letterCounts,unread:unreadCount,events:events,api:api,items:items,integratedServices:activeServices,integratedTap:_openIntegratedService,articleTap:_openV5Article,navigate:_openV6Service);
    }
    return V6Home(role:role,guest:guest,modules:modules,
      api:api,items:items,letterCounts:letterCounts,
      unreadCount:unreadCount,
      integratedServices:activeServices,integratedTap:_openIntegratedService,
      websiteHeroUrl:websiteHeroUrl,websiteHeroFit:websiteHeroFit,
      websiteHeroAlignment:websiteHeroAlignment,
      navigate:_openV6Service,reload:load,
      letterStatus:(value)=>showPublicLetterStatus(context,api,category:value),
      articleTap:_openV5Article);
  }

  Future<void> _openIntegratedService(Map<String,dynamic> entry) async {
    await cikokoShowServiceRequirements(context, entry);
  }

  void _openV6Service(String route){
    if(route=='Surat Ahli Waris'||route=='Surat Pengantar RT/RW'){
      final isWaris=route=='Surat Ahli Waris';
      Navigator.of(context).push(MaterialPageRoute<void>(
        builder:(screen)=>V6ServiceDetail(
          title:route,
          description:isWaris
             ?'Pelayanan pengajuan dokumen ahli waris Kelurahan Cikoko.'
             :'Pengajuan surat pengantar melalui RT dan RW.',
          icon:isWaris?Icons.description_outlined:Icons.home_work_outlined,
          onApply:(){
            Navigator.of(screen).pop();
            switchTo(route);
          },
          onRequirements:isWaris?(){
            showCikokoWarisRequirements(screen,onApply:(){
              Navigator.of(screen).pop();
              switchTo(route);
            });
          }:null,
        )));
      return;
    }
    switchTo(route);
  }

  void _openV6History(Map<String,dynamic> row){
    final id=cikokoPositiveId(row);
    final reference=cikokoWarisReference(row);
    if(id==null&&reference==null){
      notify(context,'Nomor pengajuan tidak ditemukan. Coba memuat ulang data.',error:true);
      return;
    }
    showCikokoDocument(context,api,id:id??0,reference:reference??'',
      kind:cikokoDocumentKind(row));
  }

  Future<void> _openV5Article(Map<String,dynamic> item)async{
    if(item['type']=='berita'){
      await Navigator.of(context).push(MaterialPageRoute<void>(
        builder:(_)=>CivicNewsDetail(api:api,preview:item)));
      return;
    }
    if(!mounted)return;
    await showModalBottomSheet<void>(context:context,isScrollControlled:true,
      showDragHandle:true,builder:(sheet)=>SafeArea(
        child:Padding(padding:const EdgeInsets.all(18),
          child:SingleChildScrollView(child:Column(
            mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
              Text((item['title']??'Informasi').toString(),
                style:Theme.of(sheet).textTheme.titleLarge),
              const SizedBox(height:12),
              Text((item['body']??'').toString()),
              const SizedBox(height:15),
            ])))));
  }
 Widget feed(String type)=>ListView(padding:const EdgeInsets.all(14),children:[
    CivicV4Header(title:type=='berita'?'Berita & Informasi':'Pengumuman',subtitle:'Informasi resmi Kelurahan Cikoko',icon:type=='berita'?Icons.newspaper_outlined:Icons.campaign_outlined),
    const SizedBox(height:12),
    for(final v in items.where((e)=>e['type']==type))contentCard(Map<String,dynamic>.from(v)),
    if(!items.any((e)=>e['type']==type))const CivicV4Empty(message:'Belum ada konten yang diterbitkan.'),
  ]);
 Widget contentCard(Map<String, dynamic> item) {
   final image = api.media('${item['image']??''}');
   final title = '${item['title']??''}';
   final description = '${item['body']??''}';
   Widget photo() => image.isEmpty ? const SizedBox.shrink() : Image.network(
     image, height: 150, width: double.infinity, fit: BoxFit.cover,
     errorBuilder: (c, e, stack) => const SizedBox.shrink(),
   );
   Future<void> detail() async {
     if(item['type']=='berita'){
       await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>CivicNewsDetail(api:api,preview:item)));
     }else{
       await showModalBottomSheet<void>(context:context,isScrollControlled:true,showDragHandle:true,
         builder:(sheet)=>SafeArea(child:Padding(padding:const EdgeInsets.all(18),child:SingleChildScrollView(
         child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
           Text(title,style:Theme.of(context).textTheme.titleLarge),const SizedBox(height:12),photo(),const SizedBox(height:12),Text(description)
         ])))));
     }
   }
   return Card(
     margin: const EdgeInsets.only(bottom:9),
     elevation:0,
     clipBehavior:Clip.antiAlias,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(13),side:const BorderSide(color:Color(0xffe0e8f1))),
     child:InkWell(onTap:detail,child:Padding(
       padding:const EdgeInsets.all(9),
       child:Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
         ClipRRect(borderRadius:BorderRadius.circular(9),
           child:image.isEmpty?Container(width:104,height:91,color:const Color(0xffeaf2fc),child:const Icon(Icons.newspaper_outlined,color:blue,size:27)):
             Image.network(image,width:104,height:91,fit:BoxFit.cover,
               errorBuilder:(_,__,___)=>Container(width:104,height:91,color:const Color(0xffeaf2fc),child:const Icon(Icons.image_not_supported_outlined,color:blue)))),
         const SizedBox(width:11),
         Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
           Text('${item['type']??''}'.toUpperCase(),style:const TextStyle(fontSize:9.5,letterSpacing:.65,color:blue,fontWeight:FontWeight.w700)),
           const SizedBox(height:4),
           Text(title,maxLines:2,overflow:TextOverflow.ellipsis,style:const TextStyle(fontSize:13.5,height:1.23,fontWeight:FontWeight.w800,color:navy)),
           const SizedBox(height:5),
           Text(description,maxLines:2,overflow:TextOverflow.ellipsis,style:const TextStyle(fontSize:10.8,height:1.22,color:Color(0xff647992))),
           const SizedBox(height:7),
           const Text('Baca selengkapnya →',style:TextStyle(fontSize:10.4,fontWeight:FontWeight.w700,color:blue)),
         ])),
       ]),
     )),
   );
 }

 Future<void> share(String link) async {final u=Uri.parse(link);await launchUrl(u,mode:LaunchMode.externalApplication);}
 Future<void> markAllNotificationsRead()async{
   if(guest)return;
   try{
     await api.call('event_read_all',body:{});
     if(!mounted)return;
     setState(()=>events=events.map((e){
       if(e is! Map)return e;
       return {...Map<String,dynamic>.from(e),'is_read':1};
     }).toList());
     await refresh();
   }catch(e){
     if(mounted)notify(context,'Gagal menandai notifikasi dibaca. Silakan coba lagi.',error:true);
   }
 }
 Future<void> resolveLocalNotification(int eventId)async{
   try{
     final response=await api.call('events');
     for(final row in List<dynamic>.from(response['events']??[])){
       if(row is Map&&(row['id']??'').toString()==eventId.toString()){
         await openNotification(Map<String,dynamic>.from(row));
         return;
       }
     }
   }catch(_){}
   if(mounted)switchTo('Notifikasi');
 }
 Future<void> navigateChatEvent(int id)async{
   if(id>0){
     try{
       final result=await api.callWithParams('chat_v2548_target',{'event_id':id.toString()});
       final owner=(result['thread_user_id']??'').toString();
       if(isStaff && owner.isNotEmpty && mounted){
         setState(()=>notificationChatOwner=owner);
         switchTo('Percakapan Chat');
         return;
       }
     }catch(_){/* Notification from previous API uses the legacy inbox. */}
   }
   if(mounted)switchTo(isStaff?'Pesan Masuk':'Hubungi Kami');
 }
 Future<void> openNotification(Map<String,dynamic> event)async{
     final eventId=int.tryParse('${event['id']??''}')??0;
     if(eventId>0 && !cikokoNotificationIsRead(event['is_read'])){
       try{
         await api.call('event_read',body:{'id':eventId});
         if(mounted)setState((){
           events=events.map((e)=>'${e['id']??''}'=='$eventId'?{...Map<String,dynamic>.from(e as Map),'is_read':1}:e).toList();
         });
       }catch(_){if(mounted)notify(context,'Belum berhasil menandai notifikasi sebagai dibaca.',error:true);}
     }
    final objectType='${event['object_type']??''}';
    final id=int.tryParse('${event['object_id']??''}')??0;
    if(id>0&&(objectType=='waris'||objectType=='report')){
      await showCikokoDocument(context,api,id:id,kind:objectType,onChanged:refresh);
      if(mounted)await refresh();return;
    }
    if(!mounted)return;
    final category='${event['category']??''}';
    if(category=='chat'){await navigateChatEvent(eventId);return;}
    if(category=='pppk_leave'){
      if(role=='pppk')switchTo('Cuti PPPK');
      else if(['admin','admin_kelurahan','asn','lurah'].contains(role))
        switchTo('Kelola Cuti PPPK');
      else switchTo('Notifikasi');
      return;
    }
    if(category=='pppk_performance'){
      switchTo(['pppk','admin','admin_kelurahan'].contains(role)?'Kinerja PPPK':'Notifikasi');
      return;
    }
    if(category=='leave'){
      if(role=='pjlp'||role=='ppsu')switchTo('Cuti PPSU');
      else if(role=='admin'||role=='admin_kelurahan')switchTo('Kelola Cuti PPSU');
      else if(role=='asn'||role=='lurah')switchTo('Persetujuan Cuti PPSU');
      else switchTo('Notifikasi');
      return;
    }

    if(category=='lpj_rt'||category=='lpj_rw'){switchTo(category=='lpj_rt'?'Laporan LPJ RT':'Laporan LPJ RW');return;}
    if(category=='lpj_lmk_a'||category=='lpj_lmk_b'){switchTo(category=='lpj_lmk_a'?'Laporan LPJ LMK A':'Laporan LPJ LMK B');return;}
    if(category=='rt_rw_surat'||category=='rt_rw_status'){switchTo(isStaff?'Surat Wilayah':'Surat Pengantar RT/RW');return;}
    if(category=='surat'||category=='progres_surat'||category=='laporan_masuk'){
      switchTo(isStaff?'Verifikasi Laporan':'Riwayat');return;
    }
    if(category=='jumantik_mandiri_terbaru'||category=='jumantik_rt_rw_terbaru'){
       switchTo(category=='jumantik_mandiri_terbaru'
         ?'Berita Jumantik Mandiri Warga':'Berita Jumantik Cikoko');return;
     }
     if(category=='jumantik_mandiri_review'){
       switchTo(role=='admin'?'Verifikasi Jumantik Mandiri':'Jumantik Mandiri');return;
     }
     if(category=='jumantik_mandiri_status'){
       switchTo('Jumantik Mandiri');return;
     }
     if(category=='jumantik_rt_rw_review'){
       switchTo(role=='admin'?'Verifikasi Jumantik':'Laporan Jumantik RT/RW');return;
     }
     if(category=='jumantik_rt_rw_status'){
       switchTo('Laporan Jumantik RT/RW');return;
     }
     if(category=='berita'||category=='pengumuman'){
      await refreshPublishedContent();
      if(mounted)switchTo('Berita & Kegiatan');
      return;
    }
    if(category=='inovasi'){
      switchTo('Inovasi');return;
    }
    await showDialog<void>(context:context,builder:(c)=>AlertDialog(
      title:Text('${event['title']??'Notifikasi'}'),content:Text('${event['message']??''}'),
      actions:[TextButton(onPressed:()=>Navigator.pop(c),child:const Text('Tutup'))],
    ));
  }
  Widget eventList()=>guest?Center(child:Card(child:Padding(padding:const EdgeInsets.all(22),child:Column(mainAxisSize:MainAxisSize.min,children:[const Icon(Icons.notifications_outlined,size:40,color:blue),const Text('Notifikasi surat dan laporan memerlukan login.'),const SizedBox(height:12),FilledButton(onPressed:openLogin,child:const Text('Login'))])))):ListView(padding:const EdgeInsets.all(12),children:[
    for(final e in events)Card(child:ListTile(
      leading:CircleAvatar(backgroundColor:const Color(0xffeaf3ff),child:Icon('${e['is_read']??0}'=='1'?Icons.notifications_none:Icons.notifications_active_outlined,color:blue)),
      title:Text('${e['title']??''}',style:TextStyle(fontWeight:'${e['is_read']??0}'=='1'?FontWeight.w400:FontWeight.w700,fontSize:13)),
      subtitle:Text('${e['message']??''}\n${e['created_at']??''}',maxLines:3,overflow:TextOverflow.ellipsis,style:const TextStyle(fontSize:11)),
      trailing:const Icon(Icons.chevron_right),onTap:()=>openNotification(Map<String,dynamic>.from(e)),
    )),if(events.isEmpty)const ListTile(title:Text('Belum ada notifikasi.'))]);
 Widget profilePage()=>guest
    ?Center(child:Card(child:Padding(padding:const EdgeInsets.all(20),
      child:Column(mainAxisSize:MainAxisSize.min,children:[
        const Icon(Icons.person_outline,size:42,color:blue),
        const Text('Silakan masuk untuk mengelola profil.'),
        FilledButton(onPressed:openLogin,child:const Text('Masuk'))]))))
    :Column(children:[
      if(role!='admin'&&role!='admin_kelurahan')
        CikokoLinkGoogle2608(api:api),
      Expanded(child:CikokoProfileEditor(api:api)),
    ]);
}
class Field extends StatelessWidget {
  final String label;
  final TextEditingController ctrl;
  final int lines;
  final TextInputType keyboard;
  final bool date;
  const Field(this.label,this.ctrl,{super.key,this.lines=1,
    this.keyboard=TextInputType.text,this.date=false});

  Future<void> chooseDate(BuildContext context) async {
    final today=DateTime.now();
    final parsed=DateTime.tryParse(ctrl.text);
    final initial=parsed!=null && !parsed.isAfter(today) && parsed.year>=1850
      ? parsed : DateTime(today.year-25);
    final picked=await showDatePicker(context:context,initialDate:initial,
      firstDate:DateTime(1850),lastDate:today,helpText:label);
    if(picked!=null)ctrl.text=picked.year.toString().padLeft(4,'0')+'-'
      +picked.month.toString().padLeft(2,'0')+'-'
      +picked.day.toString().padLeft(2,'0');
  }

  @override Widget build(BuildContext c)=>Padding(
    padding:const EdgeInsets.only(bottom:12),
    child:TextField(
      controller:ctrl,maxLines:lines,
      keyboardType:date?TextInputType.datetime:keyboard,
      readOnly:date,
      onTap:date?()=>chooseDate(c):null,
      inputFormatters:!date && keyboard==TextInputType.number
        ?[FilteringTextInputFormatter.digitsOnly]:null,
      decoration:InputDecoration(
        labelText:label,alignLabelWithHint:lines>1,
        suffixIcon:date?IconButton(
          icon:const Icon(Icons.calendar_month_outlined),
          tooltip:'Pilih tanggal',
          onPressed:()=>chooseDate(c),
        ):null,
      ),
    ),
  );
}
class PhotoInput extends StatefulWidget {
  final String label;
  final void Function(String path) onChanged;
  final String? currentPath;
  const PhotoInput({super.key,required this.label,required this.onChanged,this.currentPath});
  @override State<PhotoInput> createState()=>_PhotoState();
}
class _PhotoState extends State<PhotoInput> {
  String? selectedPath, selectedName;
  bool selecting=false;
  @override void initState(){
    super.initState();
    selectedPath=widget.currentPath;
  }
  @override void didUpdateWidget(PhotoInput oldWidget){
    super.didUpdateWidget(oldWidget);
    if(oldWidget.currentPath!=widget.currentPath){
      selectedPath=widget.currentPath;
    }
  }
  Future<void> pick(ImageSource source) async {
    if(selecting)return;
    setState(()=>selecting=true);
    try{
      final file=await ImagePicker().pickImage(source:source,
        maxWidth:1900,maxHeight:2400,imageQuality:82,requestFullMetadata:false);
      if(file==null)return;

      // Picker paths can be recycled or deleted after subsequent camera picks.
      // Always make a unique app-owned copy BEFORE returning to the form.
      final root=await getTemporaryDirectory();
      final folder=Directory(root.path+'/cikoko_waris_photos');
      if(!await folder.exists())await folder.create(recursive:true);
      final unique=DateTime.now().microsecondsSinceEpoch.toString()+'_'
        +Random.secure().nextInt(0x7fffffff).toRadixString(16);
      final lower=file.name.toLowerCase();
      var bytes=await File(file.path).readAsBytes();
      // Convert unsupported camera formats and large files to JPEG.
      if(bytes.length>1550000 ||
          !(lower.endsWith('.png')||lower.endsWith('.webp')||
            lower.endsWith('.jpg')||lower.endsWith('.jpeg'))){
        for(final quality in [80,68,55]){
          final compressed=await FlutterImageCompress.compressWithFile(
            file.path,quality:quality,format:CompressFormat.jpeg,keepExif:false);
          if(compressed==null)break;
          bytes=compressed;
          if(bytes.length<=1550000)break;
        }
      }
      final isJpeg=bytes.length>=3&&bytes[0]==0xff&&bytes[1]==0xd8;
      final isPng=bytes.length>=4&&bytes[0]==0x89&&bytes[1]==0x50;
      final isWebp=bytes.length>=12 &&
        String.fromCharCodes(bytes.sublist(8,12))=='WEBP';
      if(!isJpeg&&!isPng&&!isWebp)throw const FormatException(
        'Foto harus JPG, PNG atau WebP.');
      final savedExt=isJpeg?'.jpg':isPng?'.png':'.webp';
      final out=File(folder.path+'/'+unique+savedExt);
      await out.writeAsBytes(bytes,flush:true);
      if(!await out.exists()||await out.length()<100){
        throw const FileSystemException('Foto belum berhasil disimpan.');
      }
      if(!mounted)return;
      final previous=selectedPath;
      setState((){
        selectedPath=out.path;
        selectedName=source==ImageSource.camera
          ?'Foto Kamera - '+DateTime.now().day.toString()+'-'
            +DateTime.now().month.toString()+'-'+DateTime.now().year.toString()+savedExt
          :file.name;
      });
      widget.onChanged(out.path);
      // Do not remove other documents; only replace this field's old copy.
      if(previous!=null&&previous!=out.path) {
        final f=File(previous);
        if(await f.exists())await f.delete();
      }
    }catch(e){
      if(mounted)notify(context,'Foto '+widget.label+' tidak dapat disimpan: '+e.toString(),
        error:true);
    }finally{
      if(mounted)setState(()=>selecting=false);
    }
  }
  @override Widget build(BuildContext c)=>Card(
    child:Padding(padding:const EdgeInsets.all(10),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text(widget.label,style:const TextStyle(fontWeight:FontWeight.w700,fontSize:12)),
      const SizedBox(height:8),
      Row(crossAxisAlignment:CrossAxisAlignment.center,children:[
        if(selectedPath!=null)...[
          ClipRRect(borderRadius:BorderRadius.circular(10),child:Image.file(File(selectedPath!),width:57,height:62,fit:BoxFit.cover,errorBuilder:(_,__,___)=>const SizedBox(width:57,height:62,child:Icon(Icons.broken_image_outlined)))),
          const SizedBox(width:10),
        ],
        Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Wrap(spacing:6,runSpacing:5,children:[
            OutlinedButton.icon(onPressed:selecting?null:()=>pick(ImageSource.camera),icon:const Icon(Icons.camera_alt_outlined,size:16),label:const Text('Kamera',style:TextStyle(fontSize:12))),
            OutlinedButton.icon(onPressed:selecting?null:()=>pick(ImageSource.gallery),icon:const Icon(Icons.photo_library_outlined,size:16),label:const Text('Galeri',style:TextStyle(fontSize:12))),
          ]),
          Text(selectedName??(selectedPath==null?'Belum ada foto':'Foto sudah dipilih'),maxLines:2,overflow:TextOverflow.ellipsis,style:const TextStyle(fontSize:11,color:Colors.blueGrey)),
        ]))
      ]),
    ])));
}
class WarisForm extends StatefulWidget{const WarisForm({super.key});@override State<WarisForm> createState()=>_WarisState();}
class _WarisState extends State<WarisForm>{final inputs=<String,TextEditingController>{};final files=<String,List<String>>{};int children=0;bool sending=false;double progress=0;bool agree=false;String? savedReference;bool completed=false;
 TextEditingController v(String id)=>inputs.putIfAbsent(id,()=>TextEditingController());
 String? photoFor(String id)=>files[id]?.isNotEmpty==true?files[id]!.first:null;
 @override void dispose(){for(final x in inputs.values){x.dispose();}super.dispose();}
 static const names=<String,String>{'name':'Nama pemohon','nik':'NIK pemohon (16 digit)','phone':'Nomor HP','address':'Alamat lengkap','relation':'Hubungan dengan pewaris','deceased_name':'Nama almarhum / almarhumah','birthplace':'Tempat lahir pewaris','birthdate':'Tanggal lahir (YYYY-MM-DD)','marriage_date':'Tanggal menikah (YYYY-MM-DD)','deathdate':'Tanggal meninggal (YYYY-MM-DD)','marital_status':'Status perkawinan','heirs':'Daftar ahli waris'};
 static const requiredPhotos=<String,String>{'r1':'Surat pengantar RT/RW','r2':'Surat permohonan','r3':'Surat pernyataan keabsahan','r4_ktp':'KTP Ahli Waris','r4_kk':'KK Ahli Waris','r4_akta':'Akta Lahir Ahli Waris','r5':'Surat kematian','r6':'Surat nikah'};
 static const witnessPhotos=<String,String>{'saksi_1':'KTP Saksi Pertama','saksi_2':'KTP Saksi Kedua'};
 static const optionalPhotos=<String,String>{'r7':'Akta cerai (jika bercerai)','r8':'Surat kematian ahli waris (jika ada)'};
 static const childPhotos=<String,String>{'ktp':'KTP','kk':'KK','akta':'Akta Lahir'};
 Future<void> showIncomplete(List<String> problems)async{
   if(!mounted)return;
   await showDialog<void>(context:context,builder:(dialog)=>AlertDialog(
     title:const Text('Pengajuan Ahli Waris Belum Lengkap'),
     content:ConstrainedBox(constraints:const BoxConstraints(maxHeight:370),
       child:SingleChildScrollView(child:Column(
         mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,
         children:[
           const Text('Mohon lengkapi atau perbaiki bagian berikut sebelum mengirim:'),
           const SizedBox(height:12),
           for(var i=0;i<problems.length;i++)Padding(
             padding:const EdgeInsets.only(bottom:8),
             child:Text((i+1).toString()+'. '+problems[i],
               style:const TextStyle(fontSize:13))),
         ],
       ))),
     actions:[FilledButton(onPressed:()=>Navigator.pop(dialog),
       child:const Text('Perbaiki Isian'))],
   ));
 }
 bool validDate(String value){
   if(!RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(value))return false;
   final parts=value.split('-').map(int.tryParse).toList();
   if(parts.any((part)=>part==null))return false;
   final date=DateTime(parts[0]!,parts[1]!,parts[2]!);
   return date.year==parts[0]&&date.month==parts[1]&&date.day==parts[2] &&
     !date.isAfter(DateTime.now())&&date.year>=1850;
 }
 Future<void> uploadWitnessDocuments(String reference)async{
    final witnessFiles=<String,List<String>>{};
    for(final e in witnessPhotos.entries){
      final path=photoFor(e.key);
      if(path!=null)witnessFiles[e.key]=[path];
    }
    if(witnessFiles.length!=witnessPhotos.length)throw ApiError('Mohon lengkapi kedua foto KTP saksi.');
    await api.upload('waris_add_witnesses',{'reference':reference},witnessFiles,
      progress:(p){if(mounted)setState(()=>progress=p);});
  }
  Future<void> send()async{
    if(sending||completed)return;
    if(savedReference!=null){
      setState((){sending=true;progress=0;});
      try{
        await uploadWitnessDocuments(savedReference!);
        if(mounted){setState(()=>completed=true);notify(context,'KTP kedua saksi berhasil melengkapi pengajuan '+savedReference!);}
      }catch(_){
        await showIncomplete(['Pengajuan '+savedReference!+' sudah tersimpan. KTP saksi belum dapat ditambahkan. Coba lagi, atau lengkapi melalui Riwayat Pengajuan.']);
      }finally{if(mounted)setState(()=>sending=false);}
      return;
    }
   final missing=<String>[];
   for(final key in const ['name','nik','phone','address','relation',
       'deceased_name','heirs']){
     if(v(key).text.trim().isEmpty)missing.add('Isian '+(names[key]??key)+' masih kosong.');
   }
   final nik=v('nik').text.trim();
   if(nik.isNotEmpty&&!RegExp(r'^\d{16}$').hasMatch(nik)){
     missing.add('NIK pemohon harus tepat 16 digit angka.');
   }
   final phone=v('phone').text.trim();
   if(phone.isNotEmpty&&!RegExp(r'^\+?[0-9]{8,16}$').hasMatch(phone)){
     missing.add('Nomor HP harus 8–16 digit angka, boleh diawali tanda +.');
   }
   for(final key in const ['birthdate','marriage_date','deathdate']){
     final date=v(key).text.trim();
     if(date.isNotEmpty&&!validDate(date)){
       missing.add((names[key]??key)+' harus dipilih dari kalender dan tidak boleh melewati hari ini.');
     }
   }
   for(final entry in {...requiredPhotos,...witnessPhotos}.entries){
      final path=photoFor(entry.key);
     if(path==null)missing.add('Foto '+entry.value+' belum dipilih (Kamera atau Galeri).');
     else if(!await File(path).exists())missing.add('Foto '+entry.value+' tidak ditemukan; pilih ulang fotonya.');
   }
   for(var i=1;i<=children;i++){
     if(v('child_name_'+i.toString()).text.trim().isEmpty){
       missing.add('Nama anak ke-'+i.toString()+' belum diisi.');
     }
     for(final entry in childPhotos.entries){
       final key='child_'+i.toString()+'_'+entry.key;
       final path=photoFor(key);
       if(path==null)missing.add('Foto '+entry.value+' anak ke-'+i.toString()+' belum dipilih.');
       else if(!await File(path).exists())missing.add('Foto '+entry.value+' anak ke-'+i.toString()+' hilang; pilih ulang.');
     }
   }
   for(final entry in optionalPhotos.entries){
     final path=photoFor(entry.key);
     if(path!=null&&!await File(path).exists()){
       missing.add('Foto '+entry.value+' tidak ditemukan; pilih ulang atau kosongkan.');
     }
   }
   if(!agree)missing.add('Centang pernyataan kebenaran data dan foto dokumen.');
   if(missing.isNotEmpty){await showIncomplete(missing);return;}

   setState((){sending=true;progress=0;});
   try{
     // Reject an outdated cPanel before sending potentially sensitive documents.
     final capability=await api.call('waris_format');
     if(capability['upload_format']!='split_v1'){
        throw ApiError('Layanan Ahli Waris perlu diperbarui sebelum pengajuan dikirim.');
      }
      final witnessCapability=await api.call('waris_witness_capabilities');
      if(witnessCapability['supported']!=true)throw ApiError('Fitur dua KTP saksi belum tersedia. Hubungi pengelola layanan.');
     final count=requiredPhotos.length+children*childPhotos.length+
       optionalPhotos.keys.where((key)=>photoFor(key)!=null).length;
     final maxFiles=(capability['max_file_uploads'] as num?)?.toInt()??0;
     final staged=capability['staged_uploads']==true;
     final mainPhotos=<String,List<String>>{
        for(final e in files.entries)
          if(!witnessPhotos.containsKey(e.key))e.key:e.value,
      };
      final data=<String,String>{for(final e in inputs.entries)e.key:e.value.text.trim(),
       'declaration':'1','child_count':children.toString(),
       'document_format':'split_v1'};
     late final Map<String,dynamic> response;
     if(staged){
       // Shared hosting may limit each POST to 20 files. Send 8 per request.
       final random=Random.secure();
       final draftKey=List.generate(16,
         (_)=>random.nextInt(256).toRadixString(16).padLeft(2,'0')).join();
       final photos=<MapEntry<String,String>>[
         for(final entry in mainPhotos.entries)
            for(final path in entry.value)MapEntry(entry.key,path),
       ];
       const batchSize=8;
       final steps=(photos.length+batchSize-1)~/batchSize;
       for(var i=0;i<photos.length;i+=batchSize){
         final chunk=photos.skip(i).take(batchSize);
         final subset=<String,List<String>>{
           for(final photo in chunk)photo.key:[photo.value],
         };
         final batch=i~/batchSize;
         await api.upload('waris_stage',{'draft_key':draftKey},subset,
           progress:(value){
             if(mounted)setState(()=>progress=(batch+value)/steps*0.95);
           });
       }
       data['draft_key']=draftKey;
       response=await api.upload('waris',data,{},progress:(value){
         if(mounted)setState(()=>progress=0.95+0.05*value);
       });
     }else{
       if(maxFiles>0&&count>maxFiles){
         throw ApiError('Server hanya menerima '+maxFiles.toString()+
           ' foto per permintaan. Perbarui API cPanel agar mendukung unggah bertahap tanpa perubahan hosting.');
       }
       response=await api.upload('waris',data,mainPhotos,
         progress:(value){if(mounted)setState(()=>progress=value);});
     }
           savedReference='${response['reference']??''}'.trim();
      if(savedReference!.isEmpty)throw ApiError('Nomor pengajuan belum tersedia. Periksa Riwayat Pengajuan.');
      await uploadWitnessDocuments(savedReference!);
      if(mounted){setState(()=>completed=true);notify(context,'Permohonan dan KTP saksi berhasil disimpan. Nomor: '+savedReference!);}
   }catch(e){
     final raw=e.toString();
     final text=raw.contains('Endpoint tidak tersedia')||
        raw.contains('Persyaratan foto belum lengkap: r4')
       ?'Server cPanel masih menggunakan format dokumen Ahli Waris lama (r4). '
        'Formulir HP sudah terpisah, tetapi server perlu Patch Ahli Waris terbaru. '
        'Foto yang sudah dipilih tetap berada dalam formulir.'
       :raw;
     await showIncomplete([savedReference!=null
        ?'Pengajuan '+savedReference!+' sudah tersimpan. KTP saksi belum berhasil ditambahkan. Jangan mengirim pengajuan baru. Gunakan Coba Lengkapi KTP Saksi atau buka Riwayat.'
        :text]);
   }finally{if(mounted)setState(()=>sending=false);}
 }
 @override Widget build(BuildContext c)=>ListView(padding:const EdgeInsets.all(12),children:[const Card(child:Padding(padding:EdgeInsets.all(16),child:Text('Permohonan Pencatatan Ahli Waris\nSemua data dan foto dokumen akan diperiksa petugas. Pastikan foto terbaca.',style:TextStyle(color:navy,fontWeight:FontWeight.w600)))),Card(child:Padding(padding:const EdgeInsets.all(14),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[Text('Identitas Pemohon dan Pewaris',style:Theme.of(c).textTheme.titleMedium),const SizedBox(height:14),for(final e in names.entries)Field(e.value,v(e.key),lines:e.key=='heirs'||e.key=='address'?3:1,date:const ['birthdate','marriage_date','deathdate'].contains(e.key),keyboard:e.key=='nik'?TextInputType.number:e.key=='phone'?TextInputType.phone:TextInputType.text)]))),const SizedBox(height:12),Text('Foto Persyaratan Wajib',style:Theme.of(c).textTheme.titleMedium),for(final e in requiredPhotos.entries)PhotoInput(key:ValueKey(e.key),label:e.value,currentPath:photoFor(e.key),onChanged:(f)=>setState(()=>files[e.key]=[f])),
const SizedBox(height:12),
Text('Dua Orang Saksi',style:Theme.of(c).textTheme.titleMedium),
for(final e in witnessPhotos.entries)PhotoInput(key:ValueKey(e.key),label:e.value,currentPath:photoFor(e.key),onChanged:(f)=>setState(()=>files[e.key]=[f])),
const SizedBox(height:12),Text('Dokumen Kondisional',style:Theme.of(c).textTheme.titleMedium),for(final e in optionalPhotos.entries)PhotoInput(key:ValueKey(e.key),label:e.value,currentPath:photoFor(e.key),onChanged:(f)=>setState(()=>files[e.key]=[f])),const SizedBox(height:14),Row(children:[Expanded(child:Text('Data Anak (maksimal 10)',style:Theme.of(c).textTheme.titleMedium)),OutlinedButton(onPressed:children>=10?null:()=>setState(()=>children++),child:const Text('+ Tambah Anak'))]),for(var i=1;i<=children;i++)Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(children:[Field('Nama anak ke-$i',v('child_name_$i')),for(final e in childPhotos.entries)PhotoInput(key:ValueKey('child_${i}_${e.key}'),label:'${e.value} anak ke-$i',currentPath:photoFor('child_${i}_${e.key}'),onChanged:(f)=>setState(()=>files['child_${i}_${e.key}']=[f]))]))),CheckboxListTile(value:agree,onChanged:(v)=>setState(()=>agree=v??false),title:const Text('Saya menyatakan seluruh data dan foto dokumen sesuai keadaan sebenarnya.',style:TextStyle(fontSize:12))),if(sending)...[LinearProgressIndicator(value:progress),Padding(padding:const EdgeInsets.all(8),child:Text('Mengirim ${(progress*100).toStringAsFixed(0)}%'))],FilledButton.icon(onPressed:sending||completed?null:send,
 icon:Icon(completed?Icons.check_circle:savedReference!=null?Icons.cloud_upload_outlined:Icons.send),
 label:Padding(padding:const EdgeInsets.all(12),child:Text(completed?'Pengajuan dan KTP Saksi Tersimpan':savedReference!=null?'Coba Lengkapi KTP Saksi':'Kirim Permohonan Ahli Waris'))),const SizedBox(height:24)]);
}
class ReportForm extends StatefulWidget{final String kind;const ReportForm({super.key,required this.kind});@override State<ReportForm> createState()=>_ReportState();}
class _ReportState extends State<ReportForm>{final address=TextEditingController(),phone=TextEditingController(),notes=TextEditingController();String? photo;bool sending=false;double progress=0;
 @override void dispose(){address.dispose();phone.dispose();notes.dispose();super.dispose();}
 Future<void> send()async{if(address.text.trim().isEmpty||notes.text.trim().isEmpty||photo==null){notify(context,'Lengkapi alamat, keterangan dan foto',error:true);return;}setState(()=>sending=true);try{await api.upload('report',{'kind':widget.kind,'address':address.text,'phone':phone.text,'notes':notes.text},{'photo':[photo!]},progress:(p){if(mounted)setState(()=>progress=p);});if(mounted)notify(context,'Laporan dikirim dan menunggu konfirmasi Admin Utama.');}catch(e){if(mounted)notify(context,'$e',error:true);}finally{if(mounted)setState(()=>sending=false);}}
 @override Widget build(BuildContext c) => ListView(
  padding: const EdgeInsets.fromLTRB(12, 10, 12, 72),
  children: [
   const V6Section(title: 'Lokasi dan kegiatan'),
   V6Panel(child: Column(children: [
    Field('Alamat / Lokasi', address),
    Field('Nomor telepon', phone),
    Field('Uraian kegiatan', notes, lines: 4),
   ])),
   const SizedBox(height: 12),
   const V6Section(title: 'Dokumentasi'),
   V6Panel(child: PhotoInput(label: 'Foto bukti kegiatan', onChanged: (f) => photo = f)),
   const SizedBox(height: 12),
   if (sending) ...[
    LinearProgressIndicator(value: progress),
    Text('${(progress * 100).round()}%'),
    const SizedBox(height: 8),
   ],
   FilledButton.icon(
    onPressed: sending ? null : send,
    icon: const Icon(Icons.send_outlined),
    label: Text(sending ? 'Mengirim…' : 'Kirim laporan'),
   ),
  ],
 );

}
class HistoryPage extends StatefulWidget{const HistoryPage({super.key});@override State<HistoryPage> createState()=>_HistoryState();}
class _HistoryState extends State<HistoryPage>{Future<Map<String,dynamic>>? future;
 @override void initState(){super.initState();reload();}
 void reload(){setState((){future=api.call('history');});}
 @override Widget build(BuildContext c)=>FutureBuilder<Map<String,dynamic>>(future:future,builder:(c,s){
 if(s.hasError)return const Center(child:Padding(padding:EdgeInsets.all(18),child:Text('Riwayat pengajuan belum dapat ditampilkan. Silakan coba kembali.',textAlign:TextAlign.center)));
 if(!s.hasData)return const Center(child:CircularProgressIndicator());
 final rows=List<dynamic>.from(s.data!['items']??[]);
 return RefreshIndicator(onRefresh:()async{reload();try{await future;}catch(_){/* Ditampilkan oleh FutureBuilder. */}},child:ListView(padding:const EdgeInsets.all(12),children:[
  for(final r in rows)Card(child:ListTile(
    leading:const CircleAvatar(child:Icon(Icons.description_outlined)),
    title:Text('${r['title']??r['reference']??'Pengajuan'}',style:const TextStyle(fontSize:13,fontWeight:FontWeight.w700)),
    subtitle:Text('${r['reference']??''} • ${r['status']??''}\n${r['created_at']??''}',style:const TextStyle(fontSize:11)),
    trailing:const Icon(Icons.chevron_right),
    onTap:(){
      final row=Map<String,dynamic>.from(r);
      final id=cikokoPositiveId(row);
      final ref=cikokoWarisReference(row);
      if(id==null && ref==null){notify(context,'Nomor pengajuan tidak diterima dari server. Pastikan API V2525 aktif.',error:true);reload();return;}
      showCikokoDocument(context,api,id:id??0,reference:ref??'',
        kind:cikokoDocumentKind(row),onChanged:reload);
    },
  )),if(rows.isEmpty)const ListTile(title:Text('Belum ada riwayat pengajuan.'))]));});
}
class ChatPage extends StatelessWidget{
 const ChatPage({super.key});
 @override Widget build(BuildContext context)=>CikokoLiveChat(api:api);
}
class AdminChatPage extends StatelessWidget{
 const AdminChatPage({super.key});
 @override Widget build(BuildContext context)=>CikokoLiveChatInbox(api:api);
}
class AdminReports extends StatefulWidget{
 final String? onlyKind;
 final bool allowWarisDate;
 const AdminReports({super.key,this.onlyKind,this.allowWarisDate=false});
 @override State<AdminReports> createState()=>_AdminReportsState();
}
class _AdminReportsState extends State<AdminReports>{List<dynamic> rows=[];bool busy=false;
 @override void initState(){super.initState();load();}
 Future<void> load()async{try{
 final d=await api.call('admin_reports');
 final list=List<dynamic>.from(d['items']??[]);
 if(mounted)setState(()=>rows=list.where((item)=>widget.onlyKind==null||
  cikokoDocumentKind(Map<String,dynamic>.from(item as Map))==widget.onlyKind).toList());
 }catch(e){if(mounted)notify(context,'$e',error:true);}}
 Future<void> update(Map<String,dynamic> r,String status)async{
  final kind=cikokoDocumentKind(r);
  final id=cikokoPositiveId(r);
  final ref=cikokoWarisReference(r);
  if(id==null && ref==null){
    if(mounted)notify(context,'Server belum mengirim ID pengajuan. Pastikan API V2525 aktif lalu muat ulang.',error:true);
    await load();return;
  }
  try{
    await api.call('status',body:{
      'kind':kind,'id':id??ref,'status':status,
      if(ref!=null)'reference_no':ref,
    });
    await load();
  }catch(e){if(mounted)notify(context,'$e',error:true);}
 }

 Future<void> editWarisDate(Map<String,dynamic> row)async{
  if(!widget.allowWarisDate||api.profile?['role']!='admin'||cikokoDocumentKind(row)!='waris')return;
  final id=cikokoPositiveId(row);
  if(id==null){notify(context,'ID Ahli Waris tidak tersedia.',error:true);return;}
  final raw=(row['created_at']??'').toString();
  final oldDate=raw.length>=10?raw.substring(0,10):'';
  final today=DateTime.now();
  final old=DateTime.tryParse(oldDate)??today;
  final selected=await showDatePicker(
   context:context,firstDate:DateTime(2000),
   lastDate:DateTime(today.year,today.month,today.day),
   initialDate:old.year<2000?DateTime(2000):old.isAfter(today)?today:old,
   helpText:'Tanggal Pengajuan Ahli Waris');
  if(selected==null||!mounted)return;
  final date=selected.year.toString().padLeft(4,'0')+'-'+
   selected.month.toString().padLeft(2,'0')+'-'+selected.day.toString().padLeft(2,'0');
  if(date==oldDate){notify(context,'Tanggal tidak berubah.');return;}
  final yes=await showDialog<bool>(context:context,builder:(dialog)=>AlertDialog(
   title:const Text('Ubah Tanggal Pengajuan'),
   content:Text('Nomor: '+(row['reference']??'-').toString()+
    '\nTanggal sebelumnya: '+oldDate+'\nTanggal baru: '+date+
    '\n\nTanggal pengajuan surat ini akan diubah. SELURUH tanggal di Riwayat Progres (progres) digeser otomatis mengikuti tanggal pengajuan baru. Status surat tetap dipertahankan.'),
   actions:[
    TextButton(onPressed:()=>Navigator.pop(dialog,false),child:const Text('Batal')),
    FilledButton(onPressed:()=>Navigator.pop(dialog,true),child:const Text('Simpan')),
   ],
  ));
  if(yes!=true||!mounted)return;
  setState(()=>busy=true);
  try{
   final result=await api.call('admin_waris_date',body:{'id':id,'date':date});
   await load();
   if(mounted)notify(context,(result['message']??'Tanggal diperbarui').toString());
  }catch(e){if(mounted)notify(context,'Gagal mengubah tanggal: $e',error:true);}
  finally{if(mounted)setState(()=>busy=false);}
 }
 @override Widget build(BuildContext c)=>RefreshIndicator(onRefresh:load,child:ListView(padding:const EdgeInsets.all(12),children:[
  Padding(padding:const EdgeInsets.all(8),child:Text(
   widget.onlyKind=='waris'?'Verifikasi Ahli Waris':
   widget.onlyKind=='report'?'Laporan Kegiatan':'Verifikasi Laporan',
   style:const TextStyle(fontSize:20,color:navy,fontWeight:FontWeight.bold))),
  if(widget.onlyKind=='waris')const Padding(
   padding:EdgeInsets.symmetric(horizontal:8,vertical:4),
   child:Text('Khusus Ahli Waris. Admin Utama dapat mengatur progres dan tanggal pengajuan.')),
  if(widget.onlyKind=='report')const Padding(
   padding:EdgeInsets.symmetric(horizontal:8,vertical:4),
   child:Text('Laporan kegiatan selain Ahli Waris.')),
  const Padding(padding:EdgeInsets.all(8),child:Text('Ketuk surat untuk membuka data, progres, dan meminta kelengkapan dokumen.',style:TextStyle(fontSize:12,color:Colors.blueGrey))),
  for(final r in rows)Card(child:ListTile(
    leading:const Icon(Icons.fact_check_outlined,color:blue),
    title:Text('${r['title']??r['reference']??'Pengajuan'}',style:const TextStyle(fontWeight:FontWeight.w700,fontSize:13)),
    subtitle:Text('${r['status']} • ${r['name']??''}'+'\nTanggal: '+cikokoDateOnly(r['created_at']??'-'),style:const TextStyle(fontSize:11)),
    onTap:(){
      final row=Map<String,dynamic>.from(r);
      final id=cikokoPositiveId(row);
      final ref=cikokoWarisReference(row);
      if(id==null && ref==null){notify(context,'Server belum mengirim ID surat. Pastikan API V2525 aktif.',error:true);load();return;}
      showCikokoDocument(context,api,id:id??0,reference:ref??'',kind:cikokoDocumentKind(row),onChanged:load);
    },
    trailing:PopupMenuButton<String>(tooltip:'Tindakan Admin',enabled:!busy,
      onSelected:(value)=>value=='edit_date'
       ? editWarisDate(Map<String,dynamic>.from(r))
       : update(Map<String,dynamic>.from(r),value),
      itemBuilder:(_)=>[
       if(widget.allowWarisDate&&api.profile?['role']=='admin'&&cikokoDocumentKind(Map<String,dynamic>.from(r))=='waris')
        const PopupMenuItem<String>(value:'edit_date',child:Text('Ubah Tanggal Pengajuan')),
       for(final status in ['masuk','proses','revisi','selesai','ditolak'])
        PopupMenuItem<String>(value:status,child:Text('Status: '+status)),
      ]),
  )),if(rows.isEmpty)const ListTile(title:Text('Belum ada permohonan.'))]));
}

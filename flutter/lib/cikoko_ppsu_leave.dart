import 'dart:convert';
import 'package:flutter/material.dart' hide Text;
import 'package:flutter/material.dart' as materialText show Text;
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:printing/printing.dart' show Printing, PdfPreview;
import 'package:qr_flutter/qr_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'api.dart';
import 'cikoko_pjlp_sick_2624.dart';

class CikokoPpsuLeaveHub extends StatefulWidget {
 final CikokoApi api;
 final String role;
 const CikokoPpsuLeaveHub({super.key,required this.api,required this.role});
 @override State<CikokoPpsuLeaveHub> createState()=>_LeaveState();
}
class _LeaveState extends State<CikokoPpsuLeaveHub> {
 bool loading=true;
 String? error;
 Map<String,dynamic> profile={},adminData={};
 List<dynamic> requests=[],officials=[];
 String reviewer='';
 bool get ekbang=>reviewer=='supervisor';
 bool get routeReady=>leaveRouteReady;
 bool leaveRouteReady=false;
 bool canDecide(Map<String,dynamic> r)=>routeReady&&((ekbang&&r['review_stage']=='supervisor')||(lurah&&reviewer=='lurah'&&r['review_stage']=='lurah'));
 bool get admin=>widget.role=='admin'||widget.role=='admin_kelurahan';
 bool get ppsu=>widget.role=='ppsu'||widget.role=='pjlp';
 bool get lurah=>widget.role=='lurah';
 String get userId=>(widget.api.profile?['id']??'').toString();
 @override void initState(){super.initState();reload();}
 Future<void> reload()async{
  if(!mounted)return;
  setState((){loading=true;error=null;});
  try{
   if(ppsu)profile=await widget.api.call('pjlp_me');
   if(admin){
    adminData=await widget.api.call('pjlp_admin_accounts');
    officials=(await widget.api.call('pjlp_officials'))['items'] as List<dynamic>? ?? [];
   }
   final inbox=await widget.api.call('pjlp_list');
   requests=inbox['items'] as List<dynamic>? ?? [];
   reviewer=(inbox['reviewer']??'').toString();leaveRouteReady=inbox['route_ready']==true;
  }catch(e){error=cikokoFormalMessage(e);}
  if(mounted)setState(()=>loading=false);
 }
 void toast(Object message){
  if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:materialText.Text(cikokoFormalMessage(message))));
 }
 Future<void> post(BuildContext ctx,String action,Map<String,dynamic> values)async{
  try{
   await widget.api.call(action,body:values);
   if(ctx.mounted)Navigator.of(ctx).pop();
   toast('Data berhasil disimpan');await reload();
  }catch(e){toast(e);}
 }
 String date(DateTime x)=>x.year.toString().padLeft(4,'0')+'-'+x.month.toString().padLeft(2,'0')+'-'+x.day.toString().padLeft(2,'0');
 Future<void> apply()async{
  final reason=TextEditingController(),addr=TextEditingController(),phone=TextEditingController();
  DateTimeRange? picked;
  String? calendarWarning;
  await showDialog<void>(context:context,builder:(dialog)=>StatefulBuilder(builder:(ctx,update)=>AlertDialog(
   title:const materialText.Text('Ajukan Cuti PJLP'),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
    TextField(controller:reason,maxLength:145,maxLines:2,decoration:const InputDecoration(labelText:'II. Alasan cuti')),
    ListTile(leading:const Icon(Icons.date_range),
     title:materialText.Text(picked==null?'Pilih tanggal':'Dari '+date(picked!.start)+' sampai '+date(picked!.end)),
     onTap:()async{
      final year=DateTime.now().year;
      final r=await showDateRangePicker(context:ctx,firstDate:DateTime(year-1),lastDate:DateTime(year+3));
      if(r!=null){
       update(()=>calendarWarning='Memeriksa ketersediaan tanggal...');
       try{
        final data=await widget.api.callWithQuery('pjlp_calendar',{'from':date(r.start),'to':date(r.end)});
        final blocked=(data['blocked_dates'] as List<dynamic>? ?? []).isNotEmpty;
        update((){picked=blocked?null:r;calendarWarning=blocked?'Tanggal tersebut sudah digunakan pegawai lain. Pilih tanggal berbeda.':null;});
       }catch(e){update((){picked=null;calendarWarning='Gagal memeriksa kalender cuti. Silakan coba lagi.';});}
      }
     }),
    if(calendarWarning!=null)Padding(padding:const EdgeInsets.symmetric(vertical:6),child:materialText.Text(calendarWarning!,style:const TextStyle(color:Colors.deepOrange,fontSize:12))),
    const materialText.Text('Satu tanggal hanya untuk satu pegawai. Pengajuan menunggu Kasi Ekbang atau Lurah juga memblokir tanggal.',style:TextStyle(fontSize:11)),
    TextField(controller:addr,maxLength:155,maxLines:2,decoration:const InputDecoration(labelText:'V. Alamat selama cuti')),
    TextField(controller:phone,keyboardType:TextInputType.phone,decoration:const InputDecoration(labelText:'Nomor telepon')),
    const materialText.Text('Jumlah hari kerja dihitung server; hari libur diatur admin.',style:TextStyle(fontSize:11)),
   ])),
   actions:[
    TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:(){
     if(picked==null||reason.text.trim().isEmpty||addr.text.trim().isEmpty||phone.text.trim().isEmpty){toast('Lengkapi semua kolom');return;}
     post(dialog,'pjlp_apply',{'reason':reason.text,'leave_address':addr.text,
      'phone':phone.text,'start_date':date(picked!.start),'end_date':date(picked!.end)});
    },child:const materialText.Text('Kirim Pengajuan'))
   ],
  )));
  reason.dispose();addr.dispose();phone.dispose();
 }
 Future<void> employeeEditor([Map<String,dynamic>? old])async{
  final people=(adminData['accounts'] as List<dynamic>? ?? []);
  final leaders=(adminData['supervisors'] as List<dynamic>? ?? []);
  String? selected=old?['user_id']?.toString(),supervisor=old?['supervisor_user_id']?.toString();
  final phl=TextEditingController(text:(old?['id_phl']??'').toString());
  final hired=TextEditingController(text:(old?['hired_on']??'').toString());
  final position=TextEditingController(text:(old?['position_name']??'PJLP PPSU').toString());
  final unit=TextEditingController(text:(old?['work_unit']??'Kantor Kelurahan Cikoko').toString());
  await showDialog<void>(context:context,builder:(dialog)=>StatefulBuilder(builder:(ctx,update)=>AlertDialog(
   title:const materialText.Text('Data Pegawai PJLP'),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
    DropdownButtonFormField<String>(isExpanded:true,
     value:people.any((e)=>e['user_id'].toString()==selected)?selected:null,
     decoration:const InputDecoration(labelText:'Pilih akun PJLP'),
     items:people.map((e)=>DropdownMenuItem<String>(value:e['user_id'].toString(),child:materialText.Text(e['name'].toString()))).toList(),
     onChanged:old==null?(v)=>update(()=>selected=v):null),
    TextField(controller:phl,decoration:const InputDecoration(labelText:'ID PHL')),
    TextField(controller:hired,decoration:const InputDecoration(labelText:'Tanggal mulai kerja YYYY-MM-DD')),
    TextField(controller:position,decoration:const InputDecoration(labelText:'Jabatan')),
    TextField(controller:unit,decoration:const InputDecoration(labelText:'Unit kerja')),
    DropdownButtonFormField<String>(isExpanded:true,
     value:leaders.any((e)=>e['user_id'].toString()==supervisor)?supervisor:null,
     decoration:const InputDecoration(labelText:'Atasan langsung'),
     items:leaders.map((e)=>DropdownMenuItem<String>(value:e['user_id'].toString(),child:materialText.Text(e['name'].toString()))).toList(),
     onChanged:(v)=>update(()=>supervisor=v))
   ])),
   actions:[
    TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()=>post(dialog,'pjlp_employee_save',{
     'user_id':selected,'id_phl':phl.text,'hired_on':hired.text,
     'position_name':position.text,'work_unit':unit.text,'supervisor_user_id':supervisor
    }),child:const materialText.Text('Simpan'))
   ],
  )));
  phl.dispose();hired.dispose();position.dispose();unit.dispose();
 }
 Future<void> balanceEditor(Map<String,dynamic> e)async{
  final year=TextEditingController(text:DateTime.now().year.toString());
  final allowance=TextEditingController(text:(e['allowance_days']??0).toString());
  await showDialog<void>(context:context,builder:(ctx)=>AlertDialog(
   title:materialText.Text('Jatah Cuti '+e['full_name'].toString()),
   content:Column(mainAxisSize:MainAxisSize.min,children:[
    TextField(controller:year,keyboardType:TextInputType.number,decoration:const InputDecoration(labelText:'Tahun')),
    TextField(controller:allowance,keyboardType:TextInputType.number,decoration:const InputDecoration(labelText:'Jatah hari')),
   ]),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()=>post(ctx,'pjlp_balance_set',{
     'employee_id':e['id'],'year':int.tryParse(year.text),'allowance_days':int.tryParse(allowance.text)
    }),child:const materialText.Text('Simpan'))],
  ));
  year.dispose();allowance.dispose();
 }
 Future<void> officialEditor([Map<String,dynamic>? existing])async{
  final people=[...(adminData['supervisors'] as List<dynamic>? ?? []),...(adminData['lurah'] as List<dynamic>? ?? [])];
  String? person=existing?['user_id']?.toString();XFile? photo;XFile? signature;
  final name=TextEditingController(text:existing?['full_name']?.toString()??''),title=TextEditingController(text:existing?['title']?.toString()??''),nip=TextEditingController(text:existing?['nip']?.toString()??''),unit=TextEditingController(text:existing?['work_unit']?.toString()??'Kelurahan Cikoko');
  await showDialog<void>(context:context,builder:(dialog)=>StatefulBuilder(builder:(ctx,update)=>AlertDialog(
   title:const materialText.Text('Profil Pimpinan & QR Unik'),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
    DropdownButtonFormField<String>(value:person,isExpanded:true,decoration:const InputDecoration(labelText:'Akun pejabat'),
     items:people.map((e)=>DropdownMenuItem<String>(value:e['user_id'].toString(),
      child:materialText.Text(e['name'].toString()+' ('+e['role'].toString()+')'))).toList(),
     onChanged:(v)=>update(()=>person=v)),
    TextField(controller:name,decoration:const InputDecoration(labelText:'Nama pejabat')),
    TextField(controller:title,decoration:const InputDecoration(labelText:'Jabatan pada surat')),
    TextField(controller:nip,decoration:const InputDecoration(labelText:'NIP')),
    TextField(controller:unit,decoration:const InputDecoration(labelText:'Unit kerja')),
    OutlinedButton.icon(icon:const Icon(Icons.photo_camera),
     label:materialText.Text(photo==null?'Pilih Foto Pimpinan':photo!.name),
     onPressed:()async{
      final f=await ImagePicker().pickImage(source:ImageSource.gallery,maxWidth:1500,maxHeight:1500);
      if(f!=null)update(()=>photo=f);
     }),
    const SizedBox(height:8),
    OutlinedButton.icon(icon:const Icon(Icons.draw),
     label:materialText.Text(signature==null?'Pilih Foto Tanda Tangan':signature!.name),
     onPressed:()async{
      final f=await ImagePicker().pickImage(source:ImageSource.gallery,maxWidth:1500,maxHeight:1500);
      if(f!=null)update(()=>signature=f);
     }),
    const materialText.Text('Gunakan gambar tanda tangan yang telah disetujui pimpinan.',style:TextStyle(fontSize:12)),
    const materialText.Text('QR unik dibuat otomatis oleh server saat profil disimpan.',style:TextStyle(fontSize:12)),

   ])),
   actions:[
    TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()async{
     if(person==null||name.text.isEmpty||title.text.isEmpty||nip.text.isEmpty){toast('Lengkapi data pejabat');return;}
     String encoded='';
     if(photo!=null){
      final bytes=await photo!.readAsBytes();
      if(bytes.length>2097152){toast('Foto maksimal 2 MB');return;}
      encoded=base64Encode(bytes);
     }
     String signatureEncoded='';
     if(signature!=null){
      final bytes=await signature!.readAsBytes();
      if(bytes.length>2097152){toast('Tanda tangan maksimal 2 MB');return;}
      signatureEncoded=base64Encode(bytes);
     }
     await post(dialog,'pjlp_official_save',{
      'user_id':person,'previous_user_id':existing?['user_id'],'full_name':name.text,'title':title.text,'nip':nip.text,'work_unit':unit.text,'photo_base64':encoded,'signature_base64':signatureEncoded,'is_public':true
     });
    },child:const materialText.Text('Simpan'))],
  )));
  name.dispose();title.dispose();nip.dispose();unit.dispose();
 }
 Future<void> holidayEditor()async{
  final day=TextEditingController(),desc=TextEditingController();
  await showDialog<void>(context:context,builder:(ctx)=>AlertDialog(
   title:const materialText.Text('Hari Libur'),
   content:Column(mainAxisSize:MainAxisSize.min,children:[
    TextField(controller:day,decoration:const InputDecoration(labelText:'Tanggal YYYY-MM-DD')),
    TextField(controller:desc,decoration:const InputDecoration(labelText:'Keterangan')),
   ]),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()=>post(ctx,'pjlp_holiday_set',{'date':day.text,'description':desc.text}),child:const materialText.Text('Simpan'))],
  ));
  day.dispose();desc.dispose();
 }
 Future<void> numberEditor(Map<String,dynamic> r)async{
  final field=TextEditingController(text:(r['official_number']??'').toString());
  await showDialog<void>(context:context,builder:(ctx)=>AlertDialog(
   title:const materialText.Text('Nomor Surat Resmi'),
   content:TextField(controller:field,decoration:const InputDecoration(labelText:'Nomor sesuai tata naskah dinas')),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()=>post(ctx,'pjlp_number_set',{
     'request_id':r['id'],'official_number':field.text}),child:const materialText.Text('Simpan'))],
  ));
  field.dispose();
 }
 Future<void> decide(Map<String,dynamic> r)async{
  if(!canDecide(r))return;
  final stage=ekbang?'Kasi Ekbang':'Lurah';
  String decision='approve';
  final reason=TextEditingController();
  await showDialog<void>(context:context,builder:(dialog)=>StatefulBuilder(builder:(ctx,update)=>AlertDialog(
   title:materialText.Text('Keputusan '+stage+' - Cuti #'+r['id'].toString()),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
    materialText.Text(ekbang?'Periksa draf PDF. Jika disetujui, pengajuan diteruskan kepada Lurah.':'Periksa draf PDF. Persetujuan Lurah menerbitkan nomor dan PDF final.'),
    TextButton.icon(onPressed:()=>previewLetter(r),icon:const Icon(Icons.picture_as_pdf),label:const materialText.Text('Lihat PDF layar penuh')),
    DropdownButtonFormField<String>(isExpanded:true,value:decision,decoration:InputDecoration(labelText:'Keputusan '+stage),
     items:const [
      DropdownMenuItem(value:'approve',child:materialText.Text('Setujui')),
      DropdownMenuItem(value:'revision',child:materialText.Text('Minta revisi')),
      DropdownMenuItem(value:'defer',child:materialText.Text('Tangguhkan')),
      DropdownMenuItem(value:'reject',child:materialText.Text('Tolak')),
     ],onChanged:(v)=>update(()=>decision=v??'approve')),
    if(decision!='approve')TextField(controller:reason,maxLines:3,
     decoration:const InputDecoration(labelText:'Alasan wajib diisi')),
   ])),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx),child:const materialText.Text('Batal')),
    FilledButton(onPressed:()async{
     if(decision!='approve'&&reason.text.trim().isEmpty){toast('Alasan keputusan wajib diisi');return;}
     await post(dialog,'pjlp_review',{'request_id':r['id'],'decision':decision,'reason':reason.text.trim()});
    },child:materialText.Text(decision=='approve'?(ekbang?'Setujui dan Teruskan ke Lurah':'Setujui dan Terbitkan Surat'):'Simpan Keputusan'))],
  )));
  reason.dispose();
 }
 Future<void> previewLetter(Map<String,dynamic> r)async{
  try{
   final uri=Uri.parse(CikokoApi.root+'?action=pjlp_preview&id='+r['id'].toString());
   final response=await http.get(uri,headers:{
    'Authorization':'Bearer '+(widget.api.token??''),'Accept':'application/pdf'
   }).timeout(const Duration(seconds:40));
   if(response.statusCode!=200||!response.headers['content-type'].toString().contains('application/pdf'))
    throw ApiError('Pratinjau PDF belum tersedia. Pastikan patch backend terpasang.');
   if(!mounted)return;
   await Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>Scaffold(
    appBar:AppBar(title:materialText.Text('Pratinjau Cuti #'+r['id'].toString())),
    body:InteractiveViewer(
     minScale:1,maxScale:5,boundaryMargin:const EdgeInsets.all(120),
     child:PdfPreview(
     build:(_)=>response.bodyBytes,
     allowPrinting:false,allowSharing:false,
     canChangePageFormat:false,canChangeOrientation:false,
     pdfFileName:'Pratinjau-Cuti-PJLP-'+r['id'].toString()+'.pdf',
    )),
   )));
  }catch(e){toast(e);}
 }
 Future<void> printLetter(Map<String,dynamic> r)async{
  try{
   final uri=Uri.parse(CikokoApi.root+'?action=pjlp_pdf&id='+r['id'].toString());
   final response=await http.get(uri,headers:{
    'Authorization':'Bearer '+(widget.api.token??''),'Accept':'application/pdf'
   }).timeout(const Duration(seconds:40));
   if(response.statusCode!=200||!response.headers['content-type'].toString().contains('application/pdf'))throw ApiError('Surat PDF belum tersedia.');
   await Printing.layoutPdf(name:'Cuti-PPSU-'+r['id'].toString()+'.pdf',onLayout:(_)=>response.bodyBytes);
  }catch(e){toast(e);}
 }
 Future<void> deleteOfficial(Map<String,dynamic> item)async{
  final person=item['user_id']?.toString()??'';
  if(person.isEmpty)return;
  final confirmed=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(
   title:const materialText.Text('Hapus Profil Pejabat?'),
   content:materialText.Text('Profil '+(item['full_name']?.toString()??'')+' akan dihapus dari database jika belum digunakan oleh surat resmi. Akun login tidak akan dihapus.'),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const materialText.Text('Batal')),
    TextButton(onPressed:()=>Navigator.pop(ctx,true),child:const materialText.Text('Hapus Profil'))],
  ));
  if(confirmed!=true||!mounted)return;
  try{
   await widget.api.call('pjlp_official_delete',body:{'user_id':person,'confirm':'HAPUS'});
   toast('Profil pejabat dihapus');await reload();
  }catch(e){toast(e);}
 }
 Widget employeePanel(){
  final e=profile['employee'] as Map<String,dynamic>?;
  final b=profile['balance'] as Map<String,dynamic>?;
  if(e==null)return const Card(child:ListTile(
   title:materialText.Text('Akun PJLP belum didaftarkan admin'),subtitle:materialText.Text('Minta admin mengisi ID PHL, masa kerja dan atasan langsung.')));
  int num(dynamic v)=>int.tryParse(v?.toString()??'')??0;
  final remaining=num(b?['allowance_days'])+num(b?['adjustment_days'])-num(b?['used_days'])-num(b?['held_days']);
  return Card(child:Padding(padding:const EdgeInsets.all(16),child:Column(
   crossAxisAlignment:CrossAxisAlignment.start,children:[
    materialText.Text(e['full_name'].toString(),style:const TextStyle(fontSize:17,fontWeight:FontWeight.bold)),
    materialText.Text('ID PHL: '+e['id_phl'].toString()),
    materialText.Text('Jatah: '+(b?['allowance_days']?.toString()??'Belum diatur')+' hari'),
    materialText.Text('Terpakai: '+num(b?['used_days']).toString()+' hari; proses: '+num(b?['held_days']).toString()+' hari'),
    if(num(b?['adjustment_days'])!=0)materialText.Text('Penyesuaian saldo (termasuk surat sakit): '+num(b?['adjustment_days']).toString()+' hari'),
    materialText.Text('Sisa tersedia: '+(b==null?'-':remaining.toString())+' hari'),
    const SizedBox(height:10),
    FilledButton.icon(onPressed:b==null?null:apply,icon:const Icon(Icons.add),label:const materialText.Text('Ajukan Cuti')),
   ])));
 }
 Future<void> cancelUnused(Map<String,dynamic> r)async{
  if(!admin||r['can_cancel']!=true)return;
  final reason=TextEditingController();
  final days=int.tryParse(r['requested_days'].toString())??0;
  if(days<1){reason.dispose();return;}
  final confirmed=await showDialog<String>(context:context,builder:(dialog){
   bool checked=false;
   return StatefulBuilder(builder:(context,setLocal)=>AlertDialog(
    title:const materialText.Text('Batalkan Cuti & Kembalikan Saldo'),
    content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
     materialText.Text(r['full_name'].toString()+' · Cuti #'+r['id'].toString(),style:const TextStyle(fontWeight:FontWeight.bold)),
     materialText.Text(r['start_date'].toString()+' - '+r['end_date'].toString()),
     materialText.Text('Saldo yang dikembalikan: $days hari (tahun '+r['leave_year'].toString()+')',style:const TextStyle(fontWeight:FontWeight.bold,color:Colors.green)),
     const materialText.Text('Surat yang telah diterbitkan menjadi tidak berlaku. Riwayat dan arsip asli tetap tersimpan.'),
     TextField(controller:reason,maxLines:3,maxLength:1000,onChanged:(_)=>setLocal((){}),decoration:const InputDecoration(labelText:'Alasan pembatalan (wajib)')),
     CheckboxListTile(contentPadding:EdgeInsets.zero,value:checked,onChanged:(v)=>setLocal(()=>checked=v==true),title:const materialText.Text('Saya memastikan seluruh cuti ini tidak digunakan oleh pegawai.')),
    ])),
    actions:[
     TextButton(onPressed:()=>Navigator.pop(dialog),child:const materialText.Text('Kembali')),
     FilledButton(onPressed:checked&&reason.text.trim().isNotEmpty?()=>Navigator.pop(dialog,reason.text.trim()):null,child:const materialText.Text('Batalkan & Kembalikan')),
    ],
   ));
  });
  reason.dispose();
  if(confirmed==null||!mounted)return;
  setState(()=>loading=true);
  try{
   final result=await widget.api.call('pjlp_cancel',body:{'request_id':r['id'],'reason':confirmed,'expected_days':days,'confirm':'TIDAK_CUTI'});
   toast('Cuti dibatalkan. Saldo '+result['returned_days'].toString()+' hari dikembalikan.');
  }catch(e){toast(e);}
  if(mounted)await reload();
 }
 String adminBalance(Map<String,dynamic> r){
  int n(dynamic x)=>int.tryParse(x?.toString()??'')??0;
  if(r['allowance_days']==null)return 'Jatah belum diatur';
  return 'Jatah: '+r['allowance_days'].toString()+' · Terpakai: '+n(r['used_days']).toString()+' · Proses: '+n(r['held_days']).toString()+' · Sisa: '+(n(r['allowance_days'])+n(r['adjustment_days'])-n(r['used_days'])-n(r['held_days'])).toString()+' hari';
 }
 Widget adminPanel(){
  final employees=adminData['employees'] as List<dynamic>? ?? [];
  return Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   Wrap(spacing:8,runSpacing:8,children:[
    FilledButton.icon(onPressed:()=>employeeEditor(),icon:const Icon(Icons.person_add),label:const materialText.Text('Daftar PJLP')),
    OutlinedButton.icon(onPressed:officialEditor,icon:const Icon(Icons.qr_code),label:const materialText.Text('QR Pejabat')),
    OutlinedButton.icon(onPressed:holidayEditor,icon:const Icon(Icons.event),label:const materialText.Text('Hari Libur')),
   ]),
   const SizedBox(height:8),
   materialText.Text('Pegawai terdaftar: '+employees.length.toString(),style:const TextStyle(fontWeight:FontWeight.bold)),
   for(final raw in employees)
    Card(child:ListTile(
     title:materialText.Text(raw['full_name'].toString()),
     subtitle:materialText.Text('ID PHL: '+raw['id_phl'].toString()+'\n'+adminBalance(Map<String,dynamic>.from(raw as Map))),
     trailing:PopupMenuButton<String>(
      itemBuilder:(_)=>const [
       PopupMenuItem(value:'edit',child:materialText.Text('Edit Pegawai')),
       PopupMenuItem(value:'balance',child:materialText.Text('Atur Jatah Cuti')),
      ],
      onSelected:(choice){
       final r=Map<String,dynamic>.from(raw as Map);
       if(choice=='edit')employeeEditor(r);
       if(choice=='balance')balanceEditor(r);
      },
     ),
    )),
   const SizedBox(height:12),
   const materialText.Text('Direktori Profil Pimpinan & QR Unik',style:TextStyle(fontWeight:FontWeight.bold)),
   for(final raw in officials)
    Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(
     crossAxisAlignment:CrossAxisAlignment.start,children:[
      materialText.Text(raw['full_name'].toString(),style:const TextStyle(fontWeight:FontWeight.bold)),
      materialText.Text(raw['title'].toString()+' · '+raw['nip'].toString()),
      Row(children:[
       TextButton.icon(onPressed:()=>officialEditor(Map<String,dynamic>.from(raw as Map)),icon:const Icon(Icons.edit),label:const materialText.Text('Edit')),
       TextButton.icon(onPressed:()=>deleteOfficial(Map<String,dynamic>.from(raw as Map)),icon:const Icon(Icons.delete_outline),label:const materialText.Text('Hapus')),
      ]),
      if(raw['public_token']!=null&&raw['public_token'].toString().isNotEmpty)...[
       Center(child:QrImageView(
        data:'https://datawebs.my.id/mobile-api/pjlp_profile.php?id='+raw['public_token'].toString(),
        version:QrVersions.auto,size:148)),
       TextButton.icon(icon:const Icon(Icons.open_in_browser),label:const materialText.Text('Lihat Halaman Hasil Scan'),
        onPressed:()async{
         final url=Uri.parse('https://datawebs.my.id/mobile-api/pjlp_profile.php?id='+raw['public_token'].toString());
         if(!await launchUrl(url,mode:LaunchMode.externalApplication))toast('Tidak dapat membuka profil');
        }),
      ],
     ]))),

  ]);
 }
 String statusText(String s)=>switch(s){
  'pending_admin'=>'Menunggu Kasi Ekbang','pending_supervisor'=>'Menunggu Kasi Ekbang',
  'pending_lurah'=>'Disetujui Kasi Ekbang · Menunggu Lurah','approved'=>'Disetujui Lurah · Siap cetak',
  'revision'=>'Perubahan','deferred'=>'Ditangguhkan','rejected'=>'Ditolak','cancelled'=>'Dibatalkan Admin · Saldo dikembalikan',_=>s
 };
 Widget requestItem(Map<String,dynamic> r){
  final status=r['status'].toString();
  final pending=status=='pending_admin'||status=='pending_supervisor'||status=='pending_lurah';
  final permitted=canDecide(r);
  return Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(
   crossAxisAlignment:CrossAxisAlignment.start,children:[
    materialText.Text('#'+r['id'].toString()+' · '+(r['full_name']??profile['employee']?['full_name']??'PPSU').toString(),
     style:const TextStyle(fontWeight:FontWeight.bold)),
    materialText.Text(r['start_date'].toString()+' - '+r['end_date'].toString()+' · '+r['requested_days'].toString()+' hari'),
    materialText.Text(r['reason'].toString(),maxLines:2,overflow:TextOverflow.ellipsis),
    materialText.Text(statusText(status),style:const TextStyle(color:Colors.blue,fontWeight:FontWeight.bold)),
    if(status=='cancelled')...[
     materialText.Text('Saldo dikembalikan: '+r['returned_days'].toString()+' hari',style:const TextStyle(color:Colors.green,fontWeight:FontWeight.bold)),
     materialText.Text('Alasan pembatalan: '+(r['cancellation_reason']??'').toString()),
    ],
    Wrap(spacing:8,children:[
     if(admin&&r['can_cancel']==true&&status=='approved')TextButton.icon(onPressed:()=>cancelUnused(r),icon:const Icon(Icons.settings_backup_restore),label:const materialText.Text('Batalkan & Kembalikan Saldo')),
     if((admin||lurah||ekbang)&&pending)TextButton.icon(onPressed:()=>previewLetter(r),icon:const Icon(Icons.picture_as_pdf),label:const materialText.Text('Lihat Draf PDF')),
     if(permitted)TextButton.icon(onPressed:()=>decide(r),icon:const Icon(Icons.fact_check),label:materialText.Text(ekbang?'Keputusan Kasi Ekbang':'Keputusan Lurah')),
     if(status=='approved')TextButton.icon(onPressed:()=>printLetter(r),icon:const Icon(Icons.print),label:const materialText.Text('Cetak PDF')),
    ])
   ])));
 }
 @override Widget build(BuildContext context)=>RefreshIndicator(onRefresh:reload,child:ListView(
  padding:const EdgeInsets.all(14),children:[
   const materialText.Text('CUTI PJLP / PPSU',style:TextStyle(fontWeight:FontWeight.bold,fontSize:21,color:Color(0xFF155997))),
   const materialText.Text('Kelurahan Cikoko · Kecamatan Pancoran'),
   const SizedBox(height:12),
   if(widget.role=='pjlp'||admin)Card(child:ListTile(
    leading:const Icon(Icons.medical_information_outlined),
    title:materialText.Text(admin?'Verifikasi Surat Sakit PJLP':'Surat Sakit'),
    trailing:const Icon(Icons.chevron_right),
    onTap:()async{await Navigator.of(context).push(MaterialPageRoute(builder:(_)=>
      CikokoPjlpSickPage(api:widget.api,role:widget.role)));if(mounted)await reload();},
   )),
   if(loading)const Center(child:CircularProgressIndicator()),
   if(error!=null)Card(child:ListTile(title:materialText.Text(error!),subtitle:const materialText.Text('Pastikan backend PHP dan database telah dipasang'),
    trailing:IconButton(onPressed:reload,icon:const Icon(Icons.refresh)))),
   if(!loading&&error==null)...[
    if(ppsu)employeePanel(),
    if(admin)adminPanel(),
    if(admin)const Card(child:ListTile(leading:Icon(Icons.inbox_outlined),title:materialText.Text('Surat masuk untuk Admin'),subtitle:materialText.Text('Admin mengatur jatah dan profil pejabat. Persetujuan: Kasi Ekbang lalu Lurah.'))),
    if(!routeReady)const Card(child:ListTile(leading:Icon(Icons.warning_amber),title:materialText.Text('Alur persetujuan belum siap'),subtitle:materialText.Text('Admin perlu menghubungkan satu akun aktif Kasi Ekbang dan satu akun Lurah di QR Pejabat.'))),
    if(ekbang)const Card(child:ListTile(leading:Icon(Icons.verified_user_outlined),title:materialText.Text('Persetujuan tahap 1 · Kasi Ekbang'),subtitle:materialText.Text('Setujui untuk meneruskan pengajuan kepada Lurah. PDF final belum diterbitkan.'))),
    if(lurah)const Card(child:ListTile(leading:Icon(Icons.verified_user_outlined),title:materialText.Text('Persetujuan tahap 2 · Lurah'),subtitle:materialText.Text('Hanya pengajuan yang sudah disetujui Kasi Ekbang dapat diterbitkan.'))),
    materialText.Text('Riwayat / Pengajuan ('+requests.length.toString()+')',
     style:const TextStyle(fontWeight:FontWeight.bold,fontSize:16)),
    if(requests.isEmpty)const Card(child:ListTile(title:materialText.Text('Belum ada pengajuan'))),
    for(final r in requests)requestItem(Map<String,dynamic>.from(r as Map)),
   ],
   const SizedBox(height:25),
   const materialText.Text('QR tetap dari admin bukan TTE tersertifikasi.',
    style:TextStyle(color:Colors.blueGrey,fontSize:11)),
  ],
 ));
}

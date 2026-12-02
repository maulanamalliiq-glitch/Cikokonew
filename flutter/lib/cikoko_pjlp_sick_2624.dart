import 'dart:io';
import 'dart:math';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'api.dart';

class CikokoPjlpSickPage extends StatefulWidget {
  final CikokoApi api;
  final String role;
  const CikokoPjlpSickPage({super.key,required this.api,required this.role});
  @override
  State<CikokoPjlpSickPage> createState()=>_CikokoPjlpSickPageState();
}
class _CikokoPjlpSickPageState extends State<CikokoPjlpSickPage> {
  bool busy=false;
  String? error;
  XFile? photo;
  DateTime from=DateTime.now().toUtc().add(const Duration(hours:7));
  DateTime to=DateTime.now().toUtc().add(const Duration(hours:7));
  String? requestKey;
  List<Map<String,dynamic>> items=[];
  bool get owner=>widget.role=='pjlp';
  String day(DateTime d)=>d.toIso8601String().substring(0,10);
  @override
  void initState(){super.initState();reload();}
  Future<void> reload() async {
    if(busy||!mounted)return;
    setState((){busy=true;error=null;});
    try{
      final r=await widget.api.call('pjlp_sick_list');
      if(mounted)setState(()=>items=(r['items'] as List? ?? []).map((x)=>Map<String,dynamic>.from(x as Map)).toList());
    }catch(e){if(mounted)setState(()=>error=cikokoFormalMessage(e));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  void message(Object value){
    if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(cikokoFormalMessage(value))));
  }
  Future<void> pick(ImageSource source) async {
    if(busy)return;
    setState(()=>busy=true);
    try{
      final chosen=await ImagePicker().pickImage(source:source,maxWidth:2400,maxHeight:2400,imageQuality:92,requestFullMetadata:false);
      if(mounted&&chosen!=null)setState((){photo=chosen;requestKey=null;});
    }catch(e){message(e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> chooseDate(bool start) async {
    final now=DateTime.now();
    final value=await showDatePicker(context:context,initialDate:start?from:to,firstDate:DateTime(now.year-2),lastDate:DateTime(now.year+1,12,31));
    if(value!=null&&mounted)setState((){
      if(start){from=value;if(day(to).compareTo(day(from))<0)to=from;}else{to=value;}
      requestKey=null;
    });
  }
  Future<void> submit() async {
    if(busy||photo==null)return;
    if(day(to).compareTo(day(from))<0){message('Tanggal selesai tidak boleh sebelum tanggal mulai.');return;}
    final selected=photo!;
    final rng=Random.secure();
    requestKey??=List.generate(16,(_)=>rng.nextInt(256).toRadixString(16).padLeft(2,'0')).join();
    setState(()=>busy=true);
    var sent=false;
    try{
      await widget.api.upload('pjlp_sick_submit',{'start_date':day(from),'end_date':day(to),'client_key':requestKey!},{'photo':[selected.path]});
      sent=true;
      if(mounted){setState((){photo=null;requestKey=null;});message('Surat sakit berhasil dikirim.');}
    }catch(e){message(e);}
    finally{if(mounted)setState(()=>busy=false);}
    if(sent)await reload();
  }
  Future<void> viewPhoto(Map<String,dynamic> item) async {
    if(busy)return;
    setState(()=>busy=true);
    try{
      final uri=Uri.parse(CikokoApi.root).replace(queryParameters:{'action':'pjlp_sick_photo','id':'${item['id']}'});
      final r=await http.get(uri,headers:widget.api.authHeaders()).timeout(const Duration(seconds:30));
      if(r.statusCode!=200||!(r.headers['content-type']??'').startsWith('image/jpeg'))throw ApiError('Foto surat sakit tidak dapat dibuka.');
      if(!mounted)return;
      await showDialog<void>(context:context,builder:(ctx)=>Dialog(child:Column(mainAxisSize:MainAxisSize.min,children:[
        Flexible(child:InteractiveViewer(child:Image.memory(r.bodyBytes,fit:BoxFit.contain))),
        TextButton(onPressed:()=>Navigator.pop(ctx),child:const Text('Tutup')),
      ])));
    }catch(e){message(e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> review(Map<String,dynamic> item,bool approve) async {
    if(busy)return;
    String note='';
    final ok=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(
      title:Text(approve?'Verifikasi dan potong cuti?':'Tolak surat sakit?'),
      content:Column(mainAxisSize:MainAxisSize.min,children:[if(approve)const Text('Hari kerja pada surat ini akan mengurangi sisa cuti pegawai. Pastikan foto dan tanggal benar.'),TextField(maxLength:500,onChanged:(v)=>note=v,decoration:InputDecoration(labelText:approve?'Catatan (opsional)':'Alasan penolakan'))]),
      actions:[TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const Text('Batal')),
      FilledButton(onPressed:()=>Navigator.pop(ctx,true),child:const Text('Simpan'))]));
    if(ok!=true||!mounted)return;
    if(!approve&&note.trim().isEmpty){message('Alasan penolakan wajib diisi.');return;}
    setState(()=>busy=true);
    var saved=false;
    try{
      final result=await widget.api.call('pjlp_sick_review',body:{'id':item['id'],'decision':approve?'verified':'rejected','note':note.trim()});
      saved=true;message(approve?'Terverifikasi. Cuti berkurang ${result['deducted_days']} hari.':'Surat ditolak. Saldo cuti tetap.');
    }catch(e){message(e);}
    finally{if(mounted)setState(()=>busy=false);}
    if(saved)await reload();
  }
  @override
  Widget build(BuildContext context)=>Scaffold(
    appBar:AppBar(title:const Text('Surat Sakit PJLP'),actions:[IconButton(onPressed:busy?null:reload,icon:const Icon(Icons.refresh))]),
    body:RefreshIndicator(onRefresh:reload,child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
      if(owner) Card(child:Padding(padding:const EdgeInsets.all(16),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text('Unggah Surat Sakit',style:Theme.of(context).textTheme.titleLarge),
        Text('Nama: ${widget.api.profile?['name']??'PJLP'}'),
        const Text('Pilih tanggal sakit dan foto surat dokter. Dokumen hanya dapat dilihat oleh Anda dan admin berwenang.'),
        Wrap(spacing:8,children:[
          OutlinedButton.icon(onPressed:busy?null:()=>chooseDate(true),icon:const Icon(Icons.calendar_today),label:Text('Mulai ${day(from)}')),
          OutlinedButton.icon(onPressed:busy?null:()=>chooseDate(false),icon:const Icon(Icons.event),label:Text('Selesai ${day(to)}')),
        ]),
        if(photo!=null)SizedBox(height:200,child:Image.file(File(photo!.path),fit:BoxFit.contain)),
        Wrap(spacing:8,children:[
          OutlinedButton.icon(onPressed:busy?null:()=>pick(ImageSource.camera),icon:const Icon(Icons.camera_alt),label:const Text('Kamera')),
          OutlinedButton.icon(onPressed:busy?null:()=>pick(ImageSource.gallery),icon:const Icon(Icons.photo_library),label:const Text('Galeri')),
        ]),
        FilledButton.icon(onPressed:busy||photo==null?null:submit,icon:const Icon(Icons.upload_file),label:const Text('Kirim Surat Sakit')),
        const Text('Setelah admin memverifikasi, saldo cuti berkurang sesuai hari kerja. Absensi tidak berubah otomatis.'),
      ]))),
      if(busy)const LinearProgressIndicator(),
      if(error!=null)Text(error!,style:TextStyle(color:Theme.of(context).colorScheme.error)),
      const SizedBox(height:12),
      Text(owner?'Riwayat Surat Sakit':'Verifikasi Surat Sakit',style:Theme.of(context).textTheme.titleLarge),
      if(!busy&&error==null&&items.isEmpty)const ListTile(title:Text('Belum ada surat sakit.')),
      for(final item in items)Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text('${item['employee_name']??'PJLP'}',style:Theme.of(context).textTheme.titleMedium),
        Text('${cikokoDateOnly(item['start_date'])} – ${cikokoDateOnly(item['end_date'])}'),
        Text(switch(item['status']){'verified'=>'Terverifikasi','rejected'=>'Ditolak',_=>'Menunggu verifikasi'}),
        if(item['deducted_days']!=null)Text('Potongan cuti: ${item['deducted_days']} hari kerja'),
        if(item['status']=='verified'&&item['deducted_days']==null)const Text('Verifikasi lama — tidak dipotong otomatis.'),
        if('${item['review_note']??''}'.isNotEmpty)Text('Catatan: ${item['review_note']}'),
        Wrap(spacing:8,children:[
          OutlinedButton.icon(onPressed:busy?null:()=>viewPhoto(item),icon:const Icon(Icons.image),label:const Text('Lihat surat')),
          if(!owner&&item['status']=='pending')...[
            FilledButton(onPressed:busy?null:()=>review(item,true),child:const Text('Verifikasi')),
            TextButton(onPressed:busy?null:()=>review(item,false),child:const Text('Tolak')),
          ]
        ])
      ]))),
    ])));
}

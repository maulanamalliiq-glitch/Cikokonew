import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'cikoko_section_band.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:printing/printing.dart';
import 'api.dart';

/// LPJ uses civic_* endpoints: do not submit LPJ through the legacy photo report API.
const lpjLabels = <String,String>{
  'lpj_rt': 'Laporan LPJ RT',
  'lpj_rw': 'Laporan LPJ RW',
  'lpj_lmk_a': 'LPJ LMK • Modul A',
  'lpj_lmk_b': 'LPJ LMK • Modul B',
};
const lpjDuties = <String,String>{
  'lpj_rt': 'bendahara_rt',
  'lpj_rw': 'bendahara_rw',
  'lpj_lmk_a': 'lmk',
  'lpj_lmk_b': 'lmk',
};
const lpjReferenceAmount = <String,int>{
  'lpj_rt': 2500000,
  'lpj_rw': 3125000,
  'lpj_lmk_a': 1000000,
  'lpj_lmk_b': 1500000,
};
const lpjReferenceLabel = <String,String>{
  'lpj_rt': 'RT: Rp 2.500.000',
  'lpj_rw': 'RW: Rp 3.125.000',
  'lpj_lmk_a': 'LMK Modul A: Rp 1.000.000',
  'lpj_lmk_b': 'LMK Modul B: Rp 1.500.000',
};

class LpjLmkMenu extends StatelessWidget {
  final void Function(String route) onOpen;
  const LpjLmkMenu({super.key,required this.onOpen});
  @override Widget build(BuildContext context)=>ListView(padding:const EdgeInsets.all(16),children:[
    Text('Laporan LPJ LMK',style:Theme.of(context).textTheme.titleLarge),
    const SizedBox(height:8),
    const Text('Pilih format laporan sesuai dokumen pertanggungjawaban LMK. Setiap modul memiliki riwayat terpisah.'),
    const SizedBox(height:16),
    for(final mod in const [('Modul A','Laporan LPJ LMK A'),('Modul B','Laporan LPJ LMK B')])
      Card(child:ListTile(
        leading:const Icon(Icons.description_outlined,color:Color(0xff226fda)),
        title:Text('LPJ LMK '+mod.$1),
        subtitle:const Text('Isi keuangan, kirim, periksa status dan cetak LPJ'),
        trailing:const Icon(Icons.chevron_right),
        onTap:()=>onOpen(mod.$2),
      )),
  ]);
}

String lpjStage(dynamic value,String kind) {
  return switch(value){
    'menunggu_ketua'=>'Menunggu ketua',
    'menunggu_bendahara'=>'Menunggu bendahara',
    'menunggu_kelurahan'=>kind.startsWith('lpj_lmk')?'Menunggu Lurah':'Menunggu Kasipem',
    'dikembalikan'=>'Perlu revisi',
    'selesai'=>'Selesai',
    _=>value.toString().replaceAll('_',' '),
  };
}
class _Expense {
 final activity=TextEditingController(),amount=TextEditingController(),notes=TextEditingController();
 void dispose(){activity.dispose();amount.dispose();notes.dispose();}
}

class LpjPage extends StatefulWidget {
 final CikokoApi api;
 final String kind;
 const LpjPage({super.key,required this.api,required this.kind});
 @override State<LpjPage> createState()=>_LpjPageState();
}
class _LpjPageState extends State<LpjPage> {
 Map<String,dynamic>? scope;
 List<Map<String,dynamic>> records=[];
 String? error;
 bool loading=true,creating=false,sending=false;
 int? editingId;String? editingVersion;int? nextBefore;
 final period=TextEditingController(),opening=TextEditingController(text:'0'),income=TextEditingController(text:'0');
 final _vault=const FlutterSecureStorage();
 String? _account;
 int _serial=0;
 bool _looking=false,_fixed=false;
 String _balanceNote='';
 String? get _slot {
   final p=period.text.trim();
   if(_account==null||!RegExp(r'^20[0-9]{2}-(0[1-9]|1[0-2])$').hasMatch(p))return null;
   return 'lpj2654_${_account}_${widget.kind}_${editingId??0}_$p';
 }
 Future<void> _balance()async{
   final n=++_serial,p=period.text.trim();
   if(_fixed)opening.text='0';
   setState((){_fixed=false;_looking=false;_balanceNote='';});
   if(!RegExp(r'^20[0-9]{2}-(0[1-9]|1[0-2])$').hasMatch(p)||widget.kind.startsWith('lpj_lmk'))return;
   setState(()=>_looking=true);
   try{
     final res=await widget.api.callWithQuery('civic_catalog',{'period':p});
     if(!mounted||n!=_serial||period.text.trim()!=p)return;
     final amount=res['previous_closing'];
     setState((){
       _fixed=amount is int;
       if(_fixed)opening.text=amount.toString();
       _balanceNote=_fixed?'Saldo dari LPJ final bulan sebelumnya.':'Isi saldo awal sesuai pembukuan.';
     });
   }catch(e){if(mounted&&n==_serial)setState(()=>_balanceNote='Saldo belum terkonfirmasi. $e');}
   finally{if(mounted&&n==_serial)setState(()=>_looking=false);}
 }
 Future<void> _draft(bool save)async{
   final key=_slot;
   if(key==null){showError('Periksa periode dan koneksi ke server LPJ 2654.');return;}
   try{
     if(save){
       await _vault.write(key:key,value:jsonEncode({'version':editingVersion,'opening':opening.text,'income':income.text,
         'entries':[for(final e in expenses){'activity':e.activity.text,'amount':e.amount.text,'notes':e.notes.text}]}));
       if(mounted)ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content:Text('Draf tersimpan di perangkat ini. Belum dikirim.')));
       return;
     }
     final raw=await _vault.read(key:key);
     if(!mounted||key!=_slot)return;
     if(raw==null){showError('Belum ada draf untuk bulan ini.');return;}
     final d=jsonDecode(raw) as Map;
     if(d['version']!=editingVersion){showError('Versi laporan telah berubah. Buka laporan terbaru.');return;}
     final ok=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(title:const Text('Ganti isian dengan draf?'),actions:[
       TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const Text('Batal')),FilledButton(onPressed:()=>Navigator.pop(ctx,true),child:const Text('Buka'))]));
     if(ok!=true||!mounted||key!=_slot||sending)return;
     final rows=(d['entries'] as List).take(60).map((r){
       final line=_Expense();line.activity.text=r['activity'];line.amount.text=r['amount'];line.notes.text=r['notes'];return line;
     }).toList();
     setState((){
       if(!_fixed)opening.text=d['opening'];
       income.text=d['income'];
       for(final e in expenses){e.dispose();}
       expenses..clear()..addAll(rows);
     });
   }catch(_){showError('Penyimpanan draf di perangkat ini tidak tersedia.');}
 }
 final expenses=<_Expense>[];
 @override void initState(){super.initState();final now=DateTime.now();period.text=now.year.toString()+'-'+now.month.toString().padLeft(2,'0');reload();}
 @override void dispose(){period.dispose();opening.dispose();income.dispose();for(final e in expenses){e.dispose();}super.dispose();}
 Future<void> reload()async{
  if(mounted)setState((){loading=true;error=null;});
  try{
   final catalog=await widget.api.call('civic_catalog');
   final listing=await widget.api.call('civic_list');
   _account=catalog['draft_key'] as String?;
   final rawScope=catalog['scope'];
   final raw=List<dynamic>.from(listing['items']??[]);
   if(mounted)setState((){
    scope=rawScope is Map?Map<String,dynamic>.from(rawScope):null;
    nextBefore=int.tryParse((listing['next_before_id']??'').toString());
    records=raw.whereType<Map>().map((x)=>Map<String,dynamic>.from(x)).where((x)=>x['kind']==widget.kind).toList();
   });
  }catch(e){if(mounted)setState(()=>error=e.toString());}
  finally{if(mounted)setState(()=>loading=false);}
 }
 bool get canCreate=>scope?['duty']==lpjDuties[widget.kind]||(widget.kind=='lpj_rt'&&scope?['duty']=='rt')||(widget.kind=='lpj_rw'&&scope?['duty']=='rw');
 Future<void> loadMore()async{
  final cursor=nextBefore;if(cursor==null||loading)return;
  try{
   final result=await widget.api.call('civic_list&before_id='+cursor.toString());
   if(mounted)setState((){
    records.addAll((result['items'] as List).whereType<Map>().map((x)=>Map<String,dynamic>.from(x)).where((x)=>x['kind']==widget.kind));
    nextBefore=int.tryParse((result['next_before_id']??'').toString());
   });
  }catch(e){showError(e.toString());}
 }
 void startNew(){
  for(final e in expenses){e.dispose();}expenses.clear();
  final now=DateTime.now();period.text=now.year.toString()+'-'+now.month.toString().padLeft(2,'0');
  opening.text='0';income.text='0';editingId=null;editingVersion=null;
  _fixed=false;setState(()=>creating=true);_balance();
 }
 Future<void> editRecord(Map<String,dynamic> row)async{
  try{
   final res=await widget.api.call('civic_detail&id='+row['id'].toString());
   final doc=Map<String,dynamic>.from(res['item'] as Map);
   if(doc['can_edit']!=true)throw ApiError('LPJ tidak dapat diedit.');
   final p=Map<String,dynamic>.from(doc['payload'] as Map);
   if(!mounted)return;
   for(final e in expenses){e.dispose();}expenses.clear();
   for(final raw in (p['entries'] as List? ?? [])){
    if(raw is! Map)continue;
    final e=_Expense();e.activity.text=(raw['activity']??'').toString();e.amount.text=(raw['amount']??0).toString();e.notes.text=(raw['notes']??'').toString();expenses.add(e);
   }
   period.text=doc['period'].toString();opening.text=(p['opening']??0).toString();income.text=(p['income']??0).toString();
   editingId=int.tryParse(doc['id'].toString());editingVersion=doc['version'].toString();
   if(editingId==null)throw ApiError('ID LPJ tidak valid.');
   _fixed=false;setState(()=>creating=true);_balance();
  }catch(e){showError(e.toString());}
 }
 String get region {
  if(scope==null)return 'Jabatan LPJ belum terdaftar di server';
  if(['admin','admin_kelurahan','asn','lurah'].contains(scope?['duty']))return 'Pemantauan seluruh wilayah Kelurahan Cikoko';
  final rw=(scope?['rw']??'-').toString();
  final rt=(scope?['rt']??'').toString();
  return (rt.isEmpty?'RW '+rw:'RT '+rt+' / RW '+rw);
 }
 void addExpense(){if(expenses.length>=60)return;setState(()=>expenses.add(_Expense()));}
 void removeExpense(int index){setState((){final e=expenses.removeAt(index);e.dispose();});}
 int? amountValue(String s)=>RegExp(r'^[0-9]{1,12}$').hasMatch(s.trim())?int.tryParse(s.trim()):null;
 String rupiah(int v){
  final str=v.toString(),b=StringBuffer();
  for(var i=0;i<str.length;i++){if(i>0&&(str.length-i)%3==0)b.write('.');b.write(str[i]);}
  return 'Rp '+b.toString();
 }
 int get spentPreview=>expenses.fold<int>(0,(sum,e)=>sum+(amountValue(e.amount.text)??0));
 Widget financialSummary(){
  final total=(amountValue(opening.text)??0)+(amountValue(income.text)??0),spent=spentPreview;
  return Card(child:Padding(padding:const EdgeInsets.all(16),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   const Text('REKAPITULASI LPJ',style:TextStyle(fontWeight:FontWeight.bold,fontSize:16)),
   const SizedBox(height:10),
   Text('JUMLAH PENERIMAAN (saldo + penerimaan): '+rupiah(total)),
   const SizedBox(height:6),Text('JUMLAH PENGELUARAN: '+rupiah(spent)),
   const Divider(),
   Text('SISA UANG PENYELENGGARAAN (saldo bulan berikutnya): '+rupiah(total-spent),
    style:TextStyle(fontWeight:FontWeight.bold,color:spent>total?Colors.red:null)),
   if(spent>total)const Padding(padding:EdgeInsets.only(top:8),child:Text('Pengeluaran melebihi jumlah penerimaan. Periksa rincian!',style:TextStyle(color:Colors.red))),
  ])));
 }
 Future<void> submit()async{
  final p=period.text.trim(),o=amountValue(opening.text),i=amountValue(income.text);
  if(!RegExp(r'^20[0-9]{2}-(0[1-9]|1[0-2])$').hasMatch(p)||o==null||i==null){
   showError('Isi periode YYYY-MM dan angka rupiah bulat tanpa tanda baca.');return;
  }
  final entries=<Map<String,dynamic>>[];
  var spent=0;
  for(final e in expenses){
   final a=amountValue(e.amount.text),label=e.activity.text.trim(),note=e.notes.text.trim();
   if(a==null||label.length<3||note.length>500){showError('Lengkapi nama kegiatan (min. 3 huruf) dan nominal pengeluaran.');return;}
   spent+=a;entries.add({'activity':label,'amount':a,'notes':note});
  }
  if(spent>o+i){showError('Jumlah pengeluaran melebihi saldo awal dan penerimaan.');return;}
  final confirm=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(
   title:const Text('Kirim LPJ untuk diperiksa?'),
   content:const Text('Setelah dikirim, LPJ masuk ke alur persetujuan yang berwenang. Tidak otomatis disahkan.'),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const Text('Batal')),FilledButton(onPressed:()=>Navigator.pop(ctx,true),child:const Text('Kirim LPJ'))],
  ));
  if(confirm!=true||!mounted)return;
  final draftKey=_slot;setState(()=>sending=true);
  try{
   await widget.api.call(editingId==null?'civic_submit':'civic_edit',body:{
    if(editingId!=null)...{'id':editingId,'version':editingVersion},
    'kind':widget.kind,'period':p,
    'fields':{'opening':o,'income':i,'entries':entries},
   });
   if(draftKey!=null){try{await _vault.delete(key:draftKey);}catch(_){}}
   if(!mounted)return;
   ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content:Text('LPJ berhasil dikirim untuk persetujuan.')));
   setState((){creating=false;editingId=null;editingVersion=null;});await reload();
  }catch(e){showError(e.toString());}
  finally{if(mounted)setState(()=>sending=false);}
 }
 void showError(String message){if(!mounted)return;ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(message),backgroundColor:Colors.red.shade700));}
 Widget moneyInput(String label,TextEditingController controller)=>Padding(padding:const EdgeInsets.only(bottom:12),child:TextField(
  controller:controller,readOnly:controller==opening&&(_fixed||_looking),keyboardType:TextInputType.number,
  inputFormatters:[FilteringTextInputFormatter.digitsOnly],
  onChanged:(_)=>setState((){}),
  decoration:InputDecoration(labelText:label,prefixText:'Rp ',border:const OutlineInputBorder()),
 ));
 Widget form()=>ListView(padding:const EdgeInsets.all(14),children:[
  Text((editingId==null?'':'Edit #'+editingId.toString()+' · ')+(lpjLabels[widget.kind]??'LPJ'),style:Theme.of(context).textTheme.titleLarge),
  if(editingId!=null)const Text('Perubahan akan mengulang persetujuan dari Ketua RT/RW.'),
  const SizedBox(height:4),Text('Wilayah dari akun: '+region),
  const SizedBox(height:16),
  Text(widget.kind.startsWith('lpj_lmk')?'Sesuai format LPJ LMK Kelurahan Cikoko • A4 potret':'Sesuai format LPJ RT/RW Kelurahan Cikoko • A4 potret',style:const TextStyle(fontWeight:FontWeight.w600)),
  const SizedBox(height:12),
  TextField(enabled:!sending,controller:period,onChanged:(_)=>_balance(),decoration:const InputDecoration(labelText:'BULAN & TAHUN (YYYY-MM)',helperText:'Contoh: 2026-01 = JANUARI 2026',border:OutlineInputBorder())),
  const SizedBox(height:12),
  const Text('I. SALDO BULAN LALU',style:TextStyle(fontWeight:FontWeight.bold)),
  const SizedBox(height:8),
  if(_looking)const LinearProgressIndicator(),
  if(_balanceNote.isNotEmpty)Text(_balanceNote),
  moneyInput('Saldo bulan sebelumnya',opening),
  const Text('II. PENERIMAAN UANG PENYELENGGARAAN BULAN INI',style:TextStyle(fontWeight:FontWeight.bold)),
  const SizedBox(height:8),
  moneyInput('Penerimaan bulan ini',income),
  Text('Nominal dalam contoh format '+(lpjReferenceLabel[widget.kind]??'sesuai ketentuan wilayah')+'. Pastikan sesuai penerimaan sebenarnya.',style:Theme.of(context).textTheme.bodySmall),
  Align(alignment:Alignment.centerLeft,child:TextButton.icon(
   onPressed:()=>setState(()=>income.text=lpjReferenceAmount[widget.kind]?.toString()??income.text),
   icon:const Icon(Icons.edit_note_outlined),label:const Text('Isi nominal acuan (dapat diubah)'))),
  const SizedBox(height:12),
  financialSummary(),
  const SizedBox(height:12),
  const CikokoSectionBand('III. Pengeluaran', icon: Icons.payments_outlined),
  const SizedBox(height:6),
  Row(children:[const Expanded(child:Text('Rincian pengeluaran',style:TextStyle(fontWeight:FontWeight.w700))),
   TextButton.icon(onPressed:expenses.length>=60?null:addExpense,icon:const Icon(Icons.add),label:const Text('Tambah'))]),
  for(var n=0;n<expenses.length;n++)
   Card(key:ObjectKey(expenses[n]),child:Padding(padding:const EdgeInsets.all(12),child:Column(children:[
    Row(children:[Expanded(child:Text('Pengeluaran '+(n+1).toString())),IconButton(onPressed:()=>removeExpense(n),icon:const Icon(Icons.delete_outline),tooltip:'Hapus pengeluaran')]),
    TextField(controller:expenses[n].activity,decoration:const InputDecoration(labelText:'Nama kegiatan / pengeluaran')),
    const SizedBox(height:10),moneyInput('Nominal',expenses[n].amount),
    TextField(controller:expenses[n].notes,maxLines:2,decoration:const InputDecoration(labelText:'Keterangan / bukti pengeluaran (opsional)')),
   ]))),
  const SizedBox(height:16),
  financialSummary(),
  const SizedBox(height:10),
  Text(widget.kind.startsWith('lpj_lmk')?'PDF cetak memuat kolom tanda tangan Anggota LMK. Pengesahan tetap melalui PIN petugas berwenang.':'Ketua → Bendahara → Kasipem. TTD dan stempel Ketua diambil dari akun saat persetujuan dengan PIN.'),
  const SizedBox(height:12),
  Wrap(spacing:10,runSpacing:6,children:[
   OutlinedButton.icon(onPressed:sending||_looking?null:()=>_draft(true),icon:const Icon(Icons.save_outlined),label:const Text('Simpan draf')),
   TextButton(onPressed:sending||_looking?null:()=>_draft(false),child:const Text('Buka draf bulan ini'))]),
  const SizedBox(height:8),
  FilledButton.icon(onPressed:sending||_looking?null:submit,icon:const Icon(Icons.send_outlined),label:Text(sending?'Mengirim...':'Kirim LPJ')),
  const SizedBox(height:6),
  OutlinedButton(onPressed:sending?null:()=>setState(()=>creating=false),child:const Text('Kembali ke daftar')),
  const SizedBox(height:24),
 ]);
 @override Widget build(BuildContext context){
  if(loading)return const Center(child:CircularProgressIndicator());
  if(error!=null)return Center(child:Padding(padding:const EdgeInsets.all(22),child:Column(mainAxisSize:MainAxisSize.min,children:[
   const Icon(Icons.warning_amber_outlined,size:42,color:Colors.orange),
   const SizedBox(height:12),Text('Layanan LPJ belum tersambung:\n'+error!,textAlign:TextAlign.center),
   const SizedBox(height:15),FilledButton(onPressed:reload,child:const Text('Coba lagi')),
  ])));
  if(creating)return form();
  return RefreshIndicator(onRefresh:reload,child:ListView(padding:const EdgeInsets.all(14),children:[
   CikokoSectionBand(lpjLabels[widget.kind]??'LPJ', icon: Icons.receipt_long_outlined),
   const SizedBox(height:8),Text(region),
   const SizedBox(height:12),
   if(canCreate)FilledButton.icon(onPressed:startNew,icon:const Icon(Icons.add_circle_outline),label:const Text('Buat LPJ baru'))
   else if(['admin','admin_kelurahan','asn','lurah'].contains(scope?['duty']))
     Card(child:ListTile(leading:const Icon(Icons.visibility_outlined),title:Text(scope?['duty']=='admin'?'Pemantauan LPJ':'Verifikasi LPJ Kelurahan'),subtitle:Text(widget.kind.startsWith('lpj_lmk')?'Verifikasi Lurah setelah pemeriksaan anggota LMK.':'Periksa dokumen seluruh wilayah. Verifikasi kelurahan setelah Ketua dan Bendahara menyetujui.')))
   else Card(child:ListTile(leading:const Icon(Icons.verified_user_outlined),title:const Text('LPJ disusun oleh Bendahara'),subtitle:Text(widget.kind.startsWith('lpj_lmk')?'Anggota LMK memeriksa dan menandatangani LPJ yang masuk sesuai ketentuan.':'Ketua RT/RW memeriksa dan menandatangani LPJ yang masuk sesuai wilayah.'))),
   const SizedBox(height:16),const CikokoSectionBand('Daftar dan status LPJ', icon: Icons.folder_open_outlined),
   if(records.isEmpty)const Card(child:ListTile(title:Text('Belum ada LPJ'),subtitle:Text('LPJ yang dikirim petugas berwenang akan tampil di sini.'))),
   for(final doc in records)
    Card(child:Column(children:[ListTile(
     leading:const Icon(Icons.receipt_long_outlined),
     title:Text('Periode '+(doc['period']??'-').toString()),
     subtitle:Text(((doc['rt']??'').toString().isEmpty?'':'RT '+doc['rt'].toString()+' / ')+'RW '+(doc['rw']??'-').toString()+'\nStatus: '+lpjStage(doc['status'],widget.kind)+' • '+(doc['owner_name']??'').toString()),
     trailing:const Icon(Icons.chevron_right),
     onTap:()=>Navigator.of(context).push(MaterialPageRoute<void>(builder:(_)=>LpjDetailPage(api:widget.api,docId:int.tryParse(doc['id'].toString())??0,kind:widget.kind))).then((_)=>reload()),
    ),if(doc['can_edit']==true)TextButton.icon(onPressed:()=>editRecord(doc),icon:const Icon(Icons.edit_outlined),label:const Text('Edit LPJ'))])),
   if(nextBefore!=null)OutlinedButton(onPressed:loadMore,child:const Text('Muat laporan lebih lama')),
   const SizedBox(height:32),
  ]));
 }
}

class LpjDetailPage extends StatefulWidget {
 final CikokoApi api;
 final int docId;
 final String kind;
 const LpjDetailPage({super.key,required this.api,required this.docId,required this.kind});
 @override State<LpjDetailPage> createState()=>_LpjDetailPageState();
}
class _LpjDetailPageState extends State<LpjDetailPage>{
 Map<String,dynamic>? doc,scope;
 bool loading=true,busy=false;
 String? error;
 @override void initState(){super.initState();reload();}
 Future<void> reload()async{
  setState(()=>loading=true);
  try{
   final a=await widget.api.call('civic_detail&id='+widget.docId.toString());
   final b=await widget.api.call('civic_catalog');
   if(mounted)setState((){
    doc=Map<String,dynamic>.from(a['item'] as Map);
    scope=b['scope'] is Map?Map<String,dynamic>.from(b['scope'] as Map):null;
    error=null;
   });
  }catch(e){if(mounted)setState(()=>error=e.toString());}
  finally{if(mounted)setState(()=>loading=false);}
 }
 String get expectedSigner=>switch((doc?['status']??'').toString()){
  'menunggu_ketua'=>widget.kind=='lpj_rt'?'rt':widget.kind=='lpj_rw'?'rw':'lmk',
  'menunggu_bendahara'=>widget.kind=='lpj_rt'?'bendahara_rt':widget.kind=='lpj_rw'?'bendahara_rw':'lmk',
  'menunggu_lmk'=>'lmk',
  _=>'',
 };
 Future<void> setupPin()async{
  final password=TextEditingController(),pin=TextEditingController(),confirmPin=TextEditingController();
  final ok=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(
   title:const Text('Atur PIN persetujuan LPJ'),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
    const Text('PIN 6 angka disimpan sebagai hash di server. Konfirmasi password akun untuk mengaktifkan atau mengganti PIN.'),
    const SizedBox(height:12),
    TextField(controller:password,obscureText:true,decoration:const InputDecoration(labelText:'Password akun')),
    TextField(controller:pin,obscureText:true,keyboardType:TextInputType.number,maxLength:6,inputFormatters:[FilteringTextInputFormatter.digitsOnly],decoration:const InputDecoration(labelText:'PIN baru (6 angka)')),
    TextField(controller:confirmPin,obscureText:true,keyboardType:TextInputType.number,maxLength:6,inputFormatters:[FilteringTextInputFormatter.digitsOnly],decoration:const InputDecoration(labelText:'Ulangi PIN')),
   ])),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const Text('Batal')),FilledButton(onPressed:()=>Navigator.pop(ctx,true),child:const Text('Simpan PIN'))],
  ));
  final pw=password.text,code=pin.text,confirm=confirmPin.text;
  password.dispose();pin.dispose();confirmPin.dispose();
  if(ok!=true||!mounted)return;
  if(pw.isEmpty||!RegExp(r'^[0-9]{6}$').hasMatch(code)||code!=confirm){showMessage('Password wajib diisi dan PIN 6 angka harus sama.');return;}
  setState(()=>busy=true);
  try{
   await widget.api.call('civic_pin_set',body:{'current_password':pw,'pin':code});
   showMessage('PIN LPJ berhasil disimpan. Gunakan saat persetujuan.');
  }catch(e){showMessage(e.toString());}
  finally{if(mounted)setState(()=>busy=false);}
 }
 Future<void> decide(String decision)async{
  final pin=TextEditingController(),reason=TextEditingController();
  final ok=await showDialog<bool>(context:context,builder:(ctx)=>AlertDialog(
   scrollable:true,title:Text(decision=='approve'?'Setujui LPJ':'Kembalikan LPJ'),
   content:Column(mainAxisSize:MainAxisSize.min,children:[
    Text(decision=='approve'?(const {'rt','rw'}.contains(expectedSigner)?'PIN 6 digit membubuhkan TTD dan stempel yang tersimpan di akun Ketua.':'Masukkan PIN 6 digit untuk menyetujui dokumen.'):'Tuliskan alasan perbaikan (minimal 5 karakter).'),
    const SizedBox(height:10),
    if(decision=='approve')TextField(controller:pin,obscureText:true,keyboardType:TextInputType.number,maxLength:6,inputFormatters:[FilteringTextInputFormatter.digitsOnly],decoration:const InputDecoration(labelText:'PIN petugas')),
    if(decision!='approve')TextField(controller:reason,maxLines:3,decoration:const InputDecoration(labelText:'Alasan pengembalian')),
   ]),
   actions:[TextButton(onPressed:()=>Navigator.pop(ctx,false),child:const Text('Batal')),FilledButton(onPressed:()=>Navigator.pop(ctx,true),child:const Text('Konfirmasi'))],
  ));
  if(ok!=true||!mounted){pin.dispose();reason.dispose();return;}
  final submittedPin=pin.text,submittedReason=reason.text.trim();
  pin.dispose();reason.dispose();
  if(decision=='approve'&& !RegExp(r'^[0-9]{6}$').hasMatch(submittedPin)){showMessage('PIN harus 6 digit');return;}
  if(decision=='return'&&submittedReason.length<5){showMessage('Alasan pengembalian minimal 5 karakter');return;}
  final version=doc?['version'];
  setState(()=>busy=true);
  try{
   await widget.api.call('civic_review',body:{'id':widget.docId,'decision':decision,'pin':submittedPin,'notes':submittedReason,'version':version});
   if(mounted){showMessage('Status LPJ berhasil diperbarui');await reload();}
  }catch(e){showMessage(e.toString());}
  finally{if(mounted)setState(()=>busy=false);}
 }
 void showMessage(String message){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(message)));}
 Future<void> printPdf({bool download=false})async{
  setState(()=>busy=true);
  try{
   final response=await http.get(Uri.parse(CikokoApi.root+'?action=civic_pdf&id='+widget.docId.toString()),headers:widget.api.authHeaders()).timeout(const Duration(seconds:45));
   final data=response.bodyBytes;
   if(response.statusCode!=200||data.length<4||String.fromCharCodes(data.take(4))!='%PDF')throw ApiError('PDF belum tersedia atau belum dapat dicetak.');
   if(download){await Printing.sharePdf(bytes:data,filename:'Cikoko-LPJ-'+widget.docId.toString()+'.pdf');}
   else{await Printing.layoutPdf(onLayout:(_)=>data,name:'Cikoko-LPJ-'+widget.docId.toString());}
  }catch(e){showMessage(e.toString());}
  finally{if(mounted)setState(()=>busy=false);}
 }
 @override Widget build(BuildContext context){
  final payload=doc?['payload'] is Map?Map<String,dynamic>.from(doc!['payload'] as Map):<String,dynamic>{};
  final approvals=doc?['approvals'] is List?List<dynamic>.from(doc!['approvals'] as List):<dynamic>[];
  final canReview=doc?['can_review']==true;
  return Scaffold(appBar:AppBar(title:const Text('Detail LPJ')),body:loading?const Center(child:CircularProgressIndicator()):error!=null?Center(child:Text(error!)):ListView(padding:const EdgeInsets.all(16),children:[
   CikokoSectionBand(lpjLabels[widget.kind]??'LPJ', icon: Icons.receipt_long_outlined),
   const SizedBox(height:8),
   Text('Periode: '+(doc?['period']??'-').toString()),
   Text('Wilayah: RT '+(doc?['rt']??'-').toString()+' / RW '+(doc?['rw']??'-').toString()),
   Text('Status: '+lpjStage(doc?['status'],widget.kind)),
   const Divider(height:28),
   Text('Saldo awal: Rp '+(payload['opening']??0).toString()),
   Text('Penerimaan: Rp '+(payload['income']??0).toString()),
   Text('Total pengeluaran: Rp '+(payload['total_expenses']??0).toString()),
   Text('Saldo akhir: Rp '+(payload['closing']??0).toString(),style:const TextStyle(fontWeight:FontWeight.bold)),
   const SizedBox(height:15),const Text('Rincian pengeluaran',style:TextStyle(fontWeight:FontWeight.bold)),
   for(final row in (payload['entries'] is List?(payload['entries'] as List):<dynamic>[]))
    if(row is Map)ListTile(title:Text((row['activity']??'').toString()),subtitle:Text((row['notes']??'').toString()),trailing:Text('Rp '+(row['amount']??0).toString())),
   const Divider(),
   const Text('Riwayat persetujuan',style:TextStyle(fontWeight:FontWeight.bold)),
   for(final a in approvals)if(a is Map)ListTile(leading:const Icon(Icons.verified_outlined),title:Text((a['duty']??'').toString()+' • '+(a['action']??'').toString()),subtitle:Text((a['created_at']??'').toString()+'\n'+(a['notes']??'').toString())),
   const SizedBox(height:14),
   if(canReview)OutlinedButton.icon(onPressed:busy?null:setupPin,icon:const Icon(Icons.lock_outline),label:const Text('Atur / Ganti PIN Persetujuan')),
   if(canReview)Row(children:[
    Expanded(child:FilledButton(onPressed:busy?null:()=>decide('approve'),child:Text(const {'rt','rw'}.contains(expectedSigner)?'Setujui & bubuhkan TTD':'Setujui dengan PIN'))),
    const SizedBox(width:8),Expanded(child:OutlinedButton(onPressed:busy?null:()=>decide('return'),child:const Text('Kembalikan'))),
   ]),
   const SizedBox(height:9),
   OutlinedButton.icon(onPressed:busy?null:()=>printPdf(),icon:const Icon(Icons.print_outlined),label:const Text('Lihat / Cetak PDF')),
   OutlinedButton.icon(onPressed:busy?null:()=>printPdf(download:true),icon:const Icon(Icons.download_outlined),label:const Text('Simpan / Bagikan PDF')),
   const SizedBox(height:26),
  ]));
 }
}

class LpjRecapPage extends StatefulWidget{
 final CikokoApi api;
 const LpjRecapPage({super.key,required this.api});
 @override State<LpjRecapPage> createState()=>_LpjRecapPageState();
}
class _LpjRecapPageState extends State<LpjRecapPage>{
 final period=TextEditingController();
 List<Map<String,dynamic>> rows=[];
 bool loading=true;
 String? error;
 @override void initState(){super.initState();final now=DateTime.now();period.text='${now.year}-${now.month.toString().padLeft(2,'0')}';load();}
 @override void dispose(){period.dispose();super.dispose();}
 Future<void> load()async{
  if(!RegExp(r'^20[0-9]{2}-(0[1-9]|1[0-2])$').hasMatch(period.text.trim())){setState(()=>error='Periode harus YYYY-MM.');return;}
  setState((){loading=true;error=null;rows=[];});
  try{
   final data=await widget.api.callWithQuery('civic_recap',{'period':period.text.trim()});
   if(mounted)setState(()=>rows=(data['items'] as List).whereType<Map>().map((x)=>Map<String,dynamic>.from(x)).toList());
  }catch(e){if(mounted)setState(()=>error=e.toString());}
  finally{if(mounted)setState(()=>loading=false);}
 }
 String money(dynamic n)=>'Rp '+(n??0).toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'),(m)=>'${m[1]}.');
 @override Widget build(BuildContext context)=>RefreshIndicator(onRefresh:load,child:ListView(padding:const EdgeInsets.all(16),children:[
  Text('Rekap Keuangan LPJ',style:Theme.of(context).textTheme.titleLarge),
  const Text('Seluruh wilayah • per jenis LPJ dan RW. Nominal hanya dari laporan selesai dengan data valid. Jenis LPJ tidak dijumlahkan silang untuk mencegah penghitungan ganda.'),
  const SizedBox(height:12),
  Row(children:[Expanded(child:TextField(controller:period,enabled:!loading,decoration:const InputDecoration(labelText:'Periode YYYY-MM'))),const SizedBox(width:8),FilledButton(onPressed:loading?null:load,child:const Text('Tampilkan'))]),
  const SizedBox(height:12),
  if(loading)const Center(child:CircularProgressIndicator()),
  if(error!=null)Text(error!,style:const TextStyle(color:Colors.red)),
  if(!loading&&error==null&&rows.isEmpty)const Text('Belum ada LPJ periode ini.'),
  for(final r in rows)Card(child:Padding(padding:const EdgeInsets.all(14),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   Text((lpjLabels[r['kind']]??r['kind'].toString())+' • RW '+r['rw'].toString(),style:const TextStyle(fontWeight:FontWeight.bold)),
   Text('Total ${r['count']} • Selesai ${r['verified']} • Proses ${r['pending']} • Revisi ${r['returned']}'),
   const Divider(),
   Text('Saldo awal: '+money(r['opening'])),Text('Penerimaan: '+money(r['income'])),Text('Pengeluaran: '+money(r['expenses'])),
   Text('Saldo akhir: '+money(r['closing']),style:const TextStyle(fontWeight:FontWeight.bold)),
   if(r['invalid_finance']!=0)Text('${r['invalid_finance']} laporan perlu pemeriksaan nominal; tidak dihitung.',style:const TextStyle(color:Colors.orange)),
  ]))),
 ]));
}

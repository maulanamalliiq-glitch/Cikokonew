import 'dart:js_interop';
import 'package:flutter/material.dart';
@JS('ckWpPrepare') external JSPromise<JSString> _prepare(JSString token);
@JS('ckWpEnable') external JSPromise<JSString> _enable(JSString token);
@JS('ckWpDisable') external JSPromise<JSString> _disable(JSString token);
@JS('ckWpBadge') external void _badge(JSNumber count);
@JS('ckWpTake') external JSNumber _take();
Future<void> webPushLogout(String? token)async{
 if(token==null)return;
 try{await _disable(token.toJS).toDart.timeout(const Duration(seconds:12));}catch(_){}
}
void webPushBadge(int count){try{_badge(count.toJS);}catch(_){}}
int webPushTake(){try{return _take().toDartInt;}catch(_){return 0;}}
class CikokoWebPushPanel extends StatefulWidget {
 final String token;
 const CikokoWebPushPanel({super.key,required this.token});
 @override State<CikokoWebPushPanel> createState()=>_CikokoWebPushPanelState();
}
class _CikokoWebPushPanelState extends State<CikokoWebPushPanel>{
 String status='Memeriksa dukungan notifikasi…';bool ready=false,busy=true;
 @override void initState(){super.initState();prepare();}
 Future<void> prepare()async{
  if(mounted)setState(()=>busy=true);
  try{final msg=(await _prepare(widget.token.toJS).toDart).toDart;
   if(mounted)setState((){status=msg;ready=msg=='Siap mengaktifkan notifikasi.';});
  }catch(_){if(mounted)setState(()=>status='Web Push belum tersedia.');}
  finally{if(mounted)setState(()=>busy=false);}
 }
 Future<void> change(bool enable)async{
  if(busy)return;
  setState(()=>busy=true);
  try{final result=enable?_enable(widget.token.toJS):_disable(widget.token.toJS);
   final msg=(await result.toDart).toDart;
   if(mounted)setState((){status=msg;if(!enable)ready=false;});
  }catch(_){if(mounted)setState(()=>status='Notifikasi belum berhasil diubah.');}
  finally{if(mounted)setState(()=>busy=false);}
 }
 @override Widget build(BuildContext context)=>Card(child:Padding(
  padding:const EdgeInsets.all(10),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   const Text('Notifikasi perangkat iPhone',style:TextStyle(fontWeight:FontWeight.w800)),
   Text(status,style:Theme.of(context).textTheme.bodySmall),
   Wrap(spacing:8,children:[
    FilledButton(onPressed:busy?null:ready?()=>change(true):prepare,child:Text(ready?'Aktifkan notifikasi':'Periksa kesiapan')),
    OutlinedButton(onPressed:busy?null:()=>change(false),child:const Text('Nonaktifkan')),
   ]),
  ])));
}

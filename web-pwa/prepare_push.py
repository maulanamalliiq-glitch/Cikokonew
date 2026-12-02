from pathlib import Path
import shutil
root=Path(__file__).resolve().parent.parent
lib=root/'flutter/lib'
web=root/'flutter/web'
src=root/'web-pwa'
shutil.copyfile(src/'push_bridge.dart',lib/'push_bridge.dart')
shutil.copyfile(src/'push-client.js',web/'push-client.js')
shutil.copyfile(src/'push-worker.js',web/'sw.js')
def edit(p, old, new):
 s=p.read_text()
 assert s.count(old)==1,(p,old)
 p.write_text(s.replace(old,new))
edit(web/'index.html','  <script src="flutter_bootstrap.js" async></script>','  <script src="push-client.js"></script>\n  <script src="flutter_bootstrap.js" async></script>')
main=lib/'main.dart'
main.write_text("import 'push_bridge.dart';\nimport 'cikoko_pjlp_sick_2624.dart';\n"+main.read_text())
edit(main,'  Timer? timer;\n  PushService? push;', '  Timer? timer;\n  Timer? webPushTimer;\n  PushService? push;')
edit(main,'});timer=Timer.periodic(const Duration(seconds:15),(_)=>refresh());}}','});timer=Timer.periodic(const Duration(seconds:15),(_)=>refresh());webPushTimer=Timer.periodic(const Duration(seconds:2),(_){if(!mounted||loading||api.token==null)return;final id=webPushTake();if(id>0)resolveLocalNotification(id);});}}')
edit(main,'timer?.cancel();push?.dispose();super.dispose();','timer?.cancel();webPushTimer?.cancel();push?.dispose();super.dispose();')
edit(main,'if(mounted)setState(()=>events=incoming);','if(mounted){setState(()=>events=incoming);webPushBadge(unreadCount);}')
edit(main,"case 'Notifikasi':return V6NotificationPage(guest:guest,events:events,onOpen:openNotification,login:openLogin,onRefresh:refresh,onReadAll:markAllNotificationsRead);", "case 'Notifikasi':return Column(children:[if(!guest&&api.token!=null)CikokoWebPushPanel(token:api.token!),Expanded(child:V6NotificationPage(guest:guest,events:events,onOpen:openNotification,login:openLogin,onRefresh:refresh,onReadAll:markAllNotificationsRead))]);")
edit(main,"if(category=='leave'){","if(category=='pjlp_sick'){\n      if(['pjlp','admin','admin_kelurahan'].contains(role)&&mounted){await Navigator.of(context).push(MaterialPageRoute(builder:(_)=>Scaffold(appBar:AppBar(title:const Text('Surat Sakit PJLP')),body:CikokoPjlpSickPage(api:api,role:role))));}else{switchTo('Notifikasi');}return;\n    }\n    if(category=='leave'){")
api=lib/'api.dart'
api.write_text("import 'push_bridge.dart';\n"+api.read_text())
edit(api,'      try{await call(\'logout\',body:{});}', '      await webPushLogout(token);\n      try{await call(\'logout\',body:{});}')
print('Web Push browser bridge and original inbox routing prepared.')

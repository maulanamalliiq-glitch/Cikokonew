(() => {
  'use strict';
  const root='/mobile-api/webpush2625/api.php';
  let config=null, pending=0, activeAccount=null;
  const timeout=async (url, options={})=>{
    const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),10000);
    try {const response=await fetch(url,{...options,signal:controller.signal,cache:'no-store',credentials:'omit',redirect:'error'});
      const body=await response.json();if(!response.ok||body.ok!==true)throw new Error('Web Push belum siap. Hubungi admin.');return body;
    }finally{clearTimeout(timer);}
  };
  const api=(action,token,body)=>timeout(root+'?action='+action,{method:body?'POST':'GET',headers:{Authorization:'Bearer '+token,'Accept':'application/json',...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});
  const supported=()=>window.isSecureContext&&'serviceWorker' in navigator&&'PushManager' in window&&'Notification' in window;
  const standalone=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
  const decode=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')+'='.repeat((4-s.length%4)%4)),x=>x.charCodeAt(0));
  const reg=()=>navigator.serviceWorker.getRegistration('/app/');
  window.ckWpPrepare=async token=>{
    config=null;
    if(!supported())return 'Perangkat belum mendukung Web Push. Gunakan iOS 16.4 atau lebih baru.';
    if(!standalone())return 'Tambahkan Cikoko Smart ke layar utama dan buka dari ikon aplikasi.';
    try{
      const r=await reg();if(!r||!r.active)return 'Notifikasi belum siap. Tutup dan buka kembali aplikasi.';
      const k=await api('key',token);config={token,registration:r,key:decode(k.publicKey)};
      return 'Siap mengaktifkan notifikasi.';
    }catch(_){return 'Server Web Push belum siap. Hubungi admin.';}
  };
  window.ckWpEnable=async token=>{
    if(!config||config.token!==token)return 'Siapkan ulang notifikasi dahulu.';
    try{
      // Permission is requested immediately on the explicit button tap.
      const permission=Notification.permission==='granted'?'granted':await Notification.requestPermission();
      if(permission!=='granted')return 'Izin notifikasi tidak diberikan. Periksa Pengaturan iPhone.';
      const r=config.registration;let sub=await r.pushManager.getSubscription();
      if(sub&&sub.options.applicationServerKey){
        const old=new Uint8Array(sub.options.applicationServerKey);
        if(old.length!==config.key.length||old.some((v,i)=>v!==config.key[i])){await sub.unsubscribe();sub=null;}
      }
      if(!sub)sub=await r.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:config.key});
      await api('enable',token,sub.toJSON());
      activeAccount=token;
      return 'Notifikasi aktif untuk akun ini.';
    }catch(_){return 'Gagal mengaktifkan. Coba tekan Aktifkan lagi atau periksa pengaturan.';}
  };
  window.ckWpDisable=async token=>{
    config=null;activeAccount=null;pending=0;
    try{if(navigator.clearAppBadge)await navigator.clearAppBadge();}catch(_){}
    try{
      const r=await reg();if(!r)return 'Notifikasi dinonaktifkan pada perangkat.';
      const sub=await r.pushManager.getSubscription();
      if(sub){
        const result=await Promise.allSettled([api('disable',token,{endpoint:sub.endpoint}),sub.unsubscribe()]);
        if(result[1].status!=='fulfilled')return 'Gagal menonaktifkan perangkat. Matikan izin di Pengaturan iPhone.';
      }
      for(const n of await r.getNotifications())n.close();
      return 'Notifikasi dinonaktifkan pada perangkat.';
    }catch(_){return 'Periksa izin notifikasi di Pengaturan iPhone.';}
  };
  window.ckWpBadge=(count)=>{
    if(!supported()||Notification.permission!=='granted')return;
    const n=Math.min(99,Math.max(0,Number(count)||0));
    try{const p=n?navigator.setAppBadge?.(n):navigator.clearAppBadge?.();p?.catch(()=>{});}catch(_){}
  };
  const valid=id=>Number.isSafeInteger(id)&&id>0;
  try{
    const url=new URL(location.href), id=Number(url.searchParams.get('event'));
    if(valid(id)){pending=id;url.searchParams.delete('event');history.replaceState(history.state,'',url);}
  }catch(_){}
  navigator.serviceWorker?.addEventListener('message',e=>{
    if(e.source?.scriptURL&&new URL(e.source.scriptURL).origin===location.origin&&e.data?.type==='cikoko-event'&&valid(e.data.id))pending=e.data.id;
  });
  window.ckWpTake=()=>{const id=pending;pending=0;return id;};
})();
// No cached API, photos, credentials, or document content.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
self.addEventListener('push',event=>{
 let data={};try{data=event.data?.json()||{};}catch(_){}
 const id=Number(data.eventId), valid=Number.isSafeInteger(id)&&id>0;
 const n=Math.min(99,Math.max(0,Number(data.badge)||0));
 event.waitUntil(Promise.allSettled([
  self.registration.showNotification('Cikoko Smart',{
   body:'Ada pemberitahuan baru. Buka aplikasi untuk melihat rincian.',
   icon:'/app/icons/Icon-192.png',badge:'/app/icons/Icon-192.png',
   tag:valid?'cikoko-event-'+id:'cikoko-update',data:{id:valid?id:0}
  }),
  n&&self.navigator.setAppBadge?self.navigator.setAppBadge(n):self.navigator.clearAppBadge?.()
 ]));
});
self.addEventListener('notificationclick',event=>{
 event.notification.close();const id=Number(event.notification.data?.id)||0;
 event.waitUntil((async()=>{
  const clients=await self.clients.matchAll({type:'window',includeUncontrolled:true});
  for(const client of clients){
   const u=new URL(client.url);
   if(u.origin===self.location.origin&&u.pathname.startsWith('/app/')){
    client.postMessage({type:'cikoko-event',id});await client.focus();return;
   }
  }
  await self.clients.openWindow('/app/'+(id>0?'?event='+encodeURIComponent(id):''));
 })());
});
const vm=require('vm'),fs=require('fs'),assert=require('assert');
const listeners={},shown=[],opened=[],badges=[];
const self={location:{origin:'https://datawebs.my.id'},addEventListener:(n,f)=>listeners[n]=f,skipWaiting:()=>{},clients:{claim:()=>{},matchAll:async()=>[],openWindow:async x=>opened.push(x)},registration:{showNotification:async(t,o)=>shown.push({t,o})},navigator:{setAppBadge:async n=>badges.push(n),clearAppBadge:async()=>badges.push(0)}};
vm.runInNewContext(fs.readFileSync(__dirname+'/push-worker.js','utf8'),{self,URL,Number,Math,Promise,encodeURIComponent});
(async()=>{
 let p;
 listeners.push({data:{json:()=>({eventId:42,badge:3,name:'secret',message:'secret'})},waitUntil:x=>p=x});await p;
 assert.equal(shown.length,1);assert.equal(shown[0].o.data.id,42);assert(!JSON.stringify(shown).includes('secret'));assert.equal(badges[0],3);
 listeners.notificationclick({notification:{data:{id:42},close:()=>{}},waitUntil:x=>p=x});await p;
 assert.equal(opened[0],'/app/?event=42');console.log('Worker notification and scoped click passed (mock).');
})().catch(e=>{console.error(e);process.exit(1);});

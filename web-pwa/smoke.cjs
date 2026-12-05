const {chromium,webkit,devices}=require('playwright');
const engine=process.env.CK_BROWSER==='webkit'?'webkit':'chromium';
(async()=>{
 const browser=await (engine==='webkit'?webkit.launch({headless:true}):chromium.launch({headless:true,args:['--no-sandbox']}));
 try{
  const ctx=await browser.newContext({...devices[engine==='webkit'?'iPhone 13':'Pixel 7'],viewport:{width:390,height:844},serviceWorkers:'block'});
  await ctx.route('**/*',async route=>{
   const u=new URL(route.request().url());
   if(u.hostname==='127.0.0.1')return route.continue();
   if(u.hostname==='datawebs.my.id'){
    const headers={'access-control-allow-origin':'*','access-control-allow-methods':'GET,POST,OPTIONS','access-control-allow-headers':'authorization,content-type,cache-control'};
    if(route.request().method()==='OPTIONS')return route.fulfill({status:204,headers});
    // No production reads or writes; only synthetic public home responses.
    if(!u.pathname.includes('/mobile-api/'))return route.fulfill({status:404,headers,body:''});
    return route.fulfill({status:200,headers,contentType:'application/json',body:JSON.stringify({ok:true,items:[],entries:[],slides:[],services:[],hero:{},counts:{masuk:0,proses:0,selesai:0},user:null,capabilities:{}})});
   }
   return route.abort();
  });
  const page=await ctx.newPage();
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const iconResponses=[];page.on('response',r=>{if(new URL(r.url()).pathname.endsWith('/fonts/MaterialIcons-2631-iconfix.otf'))iconResponses.push(r.status());});
  await page.goto('http://127.0.0.1:8765/app/',{waitUntil:'domcontentloaded'});
  await page.waitForFunction(()=>window.__cikokoReady===true,{timeout:90000});
  await page.waitForFunction(()=>performance.getEntriesByType('resource').some(r=>r.name.includes('MaterialIcons-2631-iconfix.otf')),{timeout:20000});
  if(!iconResponses.includes(200)||iconResponses.some(s=>s>=400))throw new Error('MaterialIcons font not served: '+iconResponses.join(','));
  await page.screenshot({path:engine==='webkit'?'preview-webkit.png':'preview.png'});
  if(errors.length)throw new Error(errors.join('\n').slice(0,1000));
  console.log(engine+' guest startup and MaterialIcons request passed. No live API calls performed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});

const {chromium}=require('playwright');
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try{
  const ctx=await browser.newContext({viewport:{width:390,height:844},deviceScaleFactor:2,isMobile:true,hasTouch:true,serviceWorkers:'block'});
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
  await page.goto('http://127.0.0.1:8765/app/',{waitUntil:'domcontentloaded'});
  await page.waitForFunction(()=>window.__cikokoReady===true,{timeout:90000});
  await page.screenshot({path:'preview.png'});
  if(errors.length)throw new Error(errors.join('\n').slice(0,1000));
  console.log('Browser guest startup passed. No live API calls performed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});

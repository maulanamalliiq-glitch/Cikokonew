const {chromium,webkit}=require('playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const html=fs.readFileSync(process.env.CK_PORTAL_HTML,'utf8');
const js=fs.readFileSync(process.env.CK_PORTAL_JS,'utf8');
const origin='http://127.0.0.1:8789';
assert.match(html,/cikoko-portal\.js\?v=2629-hotfix-[a-f0-9]{16}/);
async function run(engine){
 const browser=await engine.launch({headless:true});
 try{
  const page=await browser.newPage();
  let permissions=0,blocked=false,badApi=false,errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',async r=>{
   const u=new URL(r.request().url());if(u.origin!==origin)return r.abort();
   if(u.pathname==='/admin')return r.fulfill({contentType:'text/html',body:html});
   if(u.pathname==='/assets/js/cikoko-portal.js')return blocked?r.fulfill({status:404,body:''}):r.fulfill({contentType:'application/javascript',body:js});
   if(u.pathname==='/kantor-api'){
    const a=u.searchParams.get('action');
    if(a==='permissions'){permissions++;if(badApi)return r.fulfill({status:503,contentType:'application/json',body:JSON.stringify({ok:false,error:'Fixture API unavailable'})});}
    return r.fulfill({contentType:'application/json',body:JSON.stringify(a==='permissions'?{ok:true,capabilities:{'reports:view':true}}:{ok:true,items:[]})});
   }
   return r.fulfill({status:404,body:''});
  });
  await page.goto(origin+'/admin?section=laporan');
  await page.locator('.ckp-shell[data-ckp-state=ready]').waitFor();
  await page.locator('#ckp-quick-module option[value=foundation]').waitFor({state:'attached'});
  assert.equal(permissions,1,'Duplicate script must not duplicate permission requests');
  await page.locator('#ckp-quick-module').selectOption('foundation');
  await page.waitForFunction(()=>document.querySelector('#ckp-title').textContent==='Pemeriksaan fondasi 2629');
  // Simulate wrapper replacing embedded panel without executing inserted scripts.
  await page.evaluate(h=>{const doc=new DOMParser().parseFromString(h,'text/html');document.querySelector('#fixture-wrapper').innerHTML=doc.querySelector('#fixture-wrapper').innerHTML;},html);
  await page.locator('.ckp-shell[data-ckp-state=ready]').waitFor();
  assert.equal(permissions,2,'Mutation observer initializes new embedded panel once');
  badApi=true;await page.reload();
  await page.locator('.ckp-shell[data-ckp-state=error]').waitFor();
  await page.getByText(/Fixture API unavailable/).waitFor();
  badApi=false;await page.locator('#ckp-refresh').click();
  await page.locator('.ckp-shell[data-ckp-state=ready]').waitFor();
  blocked=true;await page.reload();
  await page.getByText('Skrip portal belum berhasil dimuat. Data tidak diubah.',{exact:true}).waitFor();
  assert.deepEqual(errors,[]);
  console.log(engine.name()+' embedded PHP startup, duplicate script, AJAX remount, API retry and missing asset passed');
 }finally{await browser.close();}
}
(async()=>{await run(chromium);await run(webkit);})().catch(e=>{console.error(e);process.exit(1);});

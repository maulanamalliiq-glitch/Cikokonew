const { chromium, webkit } = require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const js=fs.readFileSync(process.env.CK_PORTAL_JS,'utf8');
const root='http://127.0.0.1:8789';
const html=(role,modules)=>'<!doctype html><html><body><main class="ckp-shell" data-portal-api="/api" data-role="'+role+'" data-csrf="fixture-csrf"><div data-group="Fixture">'+modules.map(([name,action])=>'<button data-module="'+name+'" data-action="'+action+'" data-description="Fixture">'+name+'</button>').join('')+'</div>'+['ckp-title','ckp-description','ckp-alert','ckp-refresh','ckp-export','ckp-permissions-count','ckp-modules-count','ckp-api-status','ckp-breadcrumb','ckp-workspace'].map(id=>'<div id="'+id+'"></div>').join('')+'<input id="ckp-search"></main><script src="/portal.js"></script></body></html>';
async function run(engine){
 const browser=await engine.launch({headless:true});
 try{
  const ctx=await browser.newContext({serviceWorkers:'block'});
  const page=await ctx.newPage();
  let role='admin',modules=[['history','history'],['events','events'],['pjlp-leave-admin','pjlp_list']],writes=[],failWrite=false,errors=[];
  const leave={id:71,status:'approved',requested_days:3,can_cancel:true,review_stage:'',full_name:'Fixture staff'};
  page.on('pageerror',e=>errors.push(e.message));
  page.on('dialog',d=>d.accept(d.type()==='prompt'?'Fixture unused leave':undefined));
  await page.route('**/*',async r=>{
   const u=new URL(r.request().url());
   if(u.origin!==root)return r.abort();
   if(u.pathname==='/portal.js')return r.fulfill({contentType:'application/javascript',body:js});
   if(u.pathname==='/portal')return r.fulfill({contentType:'text/html',body:html(role,modules)});
   if(u.pathname!=='/api')return r.fulfill({status:404,body:''});
   const a=u.searchParams.get('action');
   let data={ok:true,items:[]};
   if(a==='permissions')data={ok:true,capabilities:{'reports:view':true}};
   if(a==='history'){await new Promise(resolve=>setTimeout(resolve,800));data={ok:true,items:[{id:1,title:'OLD-REQUEST-RESULT'}]};}
   if(a==='events')data={ok:true,items:[{id:2,title:'NEW-REQUEST-RESULT'}]};
   if(a==='pjlp_list')data={ok:true,items:[leave]};
   if(a==='pjlp_cancel'){
    const payload=r.request().postDataJSON();writes.push({a,payload});
    assert.equal(r.request().headers()['x-cikoko-csrf'],'fixture-csrf');
    if(failWrite)data={id:71};else{data={ok:true,returned_days:3};leave.status='cancelled';leave.can_cancel=false;leave.returned_days=3;}
   }
   return r.fulfill({contentType:'application/json',body:JSON.stringify(data)});
  });
  await page.goto(root+'/portal?module=history');
  await page.waitForFunction(()=>document.querySelector('[data-module=history]').classList.contains('active'));
  await page.locator('[data-module=events]').click();
  await page.getByText('NEW-REQUEST-RESULT',{exact:true}).waitFor();
  await page.waitForTimeout(1050);
  assert.equal(await page.getByText('OLD-REQUEST-RESULT',{exact:true}).count(),0,'Stale response cannot replace current module');
  await page.locator('[data-module=pjlp-leave-admin]').click();
  const cancel=page.getByRole('button',{name:'Batalkan & kembalikan saldo 3 hari'}).first();
  await cancel.waitFor();failWrite=true;await cancel.click();
  await page.waitForFunction(()=>document.querySelector('#ckp-alert').textContent.includes('Respons API tidak valid'));
  assert.equal(leave.status,'approved','Ambiguous response does not show success');
  failWrite=false;await cancel.click();
  await page.getByText(/saldo kembali 3 hari/).waitFor();
  assert.equal(writes.length,2);assert.deepEqual(writes[1].payload,{request_id:71,expected_days:3,reason:'Fixture unused leave',confirm:'TIDAK_CUTI'});
  assert.equal(await page.getByRole('button',{name:/Batalkan & kembalikan/}).count(),0);
  assert.deepEqual(errors,[]);
  console.log(engine.name()+' portal: navigation race, rejected ambiguous write, refund confirmation and refreshed status passed');
  await ctx.close();
 }finally{await browser.close();}
}
(async()=>{await run(chromium);await run(webkit);})().catch(e=>{console.error(e);process.exit(1);});

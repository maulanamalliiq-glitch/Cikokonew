const {chromium,webkit}=require('playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const html=fs.readFileSync(process.env.CK_PORTAL_HTML,'utf8'),js=fs.readFileSync(process.env.CK_PORTAL_JS,'utf8');
async function run(engine){
 const browser=await engine.launch({headless:true});
 try{
 const page=await browser.newPage(),origin='http://127.0.0.1:8789';
 const account={id:'fixture-warga',name:'Fixture citizen',username:'fixture',role:'warga',active:true,rt:'01',rw:'02'};
 let writes=0;const errors=[];
 page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
 await page.route('**/*',async r=>{
  const u=new URL(r.request().url());if(u.origin!==origin)return r.abort();
  if(u.pathname==='/admin')return r.fulfill({contentType:'text/html',body:html});
  if(u.pathname==='/assets/js/cikoko-portal.js')return r.fulfill({contentType:'application/javascript',body:js});
  if(u.pathname!=='/kantor-api')return r.fulfill({status:404,body:''});
  const a=u.searchParams.get('action');let data={ok:true,items:[]};
  if(a==='permissions')data={ok:true,capabilities:{'role:manage':true}};
  if(a==='accounts_list')data={ok:true,roles:{warga:'Warga',rt:'RT',bendahara_rt:'Bendahara RT',admin:'Admin Utama'},items:[account]};
  if(a==='accounts_role_update'){
    assert.equal(r.request().method(),'POST');assert.equal(r.request().headers()['x-cikoko-csrf'],'fixture-csrf');
    assert.deepEqual(r.request().postDataJSON(),{id:account.id,expected_role:'warga',role:'bendahara_rt',rt:'01',rw:'02',jumantik_coordinator:''});
    writes++;account.role='bendahara_rt';data={ok:true,login_required:true,role:account.role};
  }
  return r.fulfill({contentType:'application/json',body:JSON.stringify(data)});
 });
 await page.goto(origin+'/admin?section=laporan&module=account-admin');
 const panel=page.locator('.ckp-form-card').filter({has:page.getByRole('heading',{name:'Ubah Role Akun Warga / Petugas',exact:true})});
 await panel.waitFor();
 assert.equal(await panel.locator('select[name=role] option[value=admin]').count(),0);
 assert.equal(await panel.locator('select[name=id]').inputValue(),account.id);
 await panel.locator('select[name=role]').selectOption('bendahara_rt');
 await panel.getByRole('button',{name:'Simpan perubahan role'}).click();
 await page.getByText('Role berhasil diubah. Akun dapat login kembali dengan menu baru.',{exact:true}).waitFor();
 assert.equal(writes,1);assert.deepEqual(errors,[]);
 console.log(engine.name()+' real embedded role chooser and save flow passed');
 }finally{await browser.close();}
}
(async()=>{await run(chromium);await run(webkit);})().catch(e=>{console.error(e);process.exit(1);});

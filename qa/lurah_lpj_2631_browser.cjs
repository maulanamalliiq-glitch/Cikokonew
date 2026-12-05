const {chromium,webkit}=require('playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const html=fs.readFileSync(process.env.CK_LURAH_HTML,'utf8'),js=fs.readFileSync(process.env.CK_PORTAL_JS,'utf8');
const origin='http://127.0.0.1:8789';
async function run(engine){
 const browser=await engine.launch({headless:true});
 try{
 const page=await browser.newPage();const errors=[],periods=[],writes=[];
 let status='menunggu_kelurahan';
 page.on('dialog',d=>d.accept());
 page.on('pageerror',e=>errors.push(e.message));
 await page.route('**/*',async r=>{
  const u=new URL(r.request().url());if(u.origin!==origin)return r.abort();
  if(u.pathname==='/kantor')return r.fulfill({contentType:'text/html',body:html});
  if(u.pathname==='/assets/js/cikoko-portal.js')return r.fulfill({contentType:'application/javascript',body:js});
  if(u.pathname!=='/kantor-api')return r.fulfill({status:404,body:''});
  const a=u.searchParams.get('action');let data={ok:true,items:[]};
  if(r.request().method()==='POST')writes.push({action:a,body:r.request().postDataJSON()});
  if(a==='permissions')data={ok:true,capabilities:{'reports:view':true}};
  if(a==='civic_recap'){
   const p=u.searchParams.get('period')||'2031-01';periods.push(p);
   data={ok:true,period:p,items:[{kind:'lpj_rt',rw:'01',count:2,verified:1,pending:1,returned:0,invalid_finance:0,opening:100,income:500,expenses:250,closing:350}]};
  }
  if(a==='civic_list')data={ok:true,items:[{id:11,kind:'lpj_lmk_a',period:'2031-01',rw:'02',status,can_review:status==='menunggu_kelurahan',can_edit:false}]};
  if(a==='civic_detail')data={ok:true,item:{id:11,kind:'lpj_lmk_a',period:'2031-01',rw:'02',status,can_review:status==='menunggu_kelurahan',can_edit:false,version:'fixture-version',payload:{opening:100,income:500,total_expenses:250,closing:350,entries:[{activity:'Fixture expense',amount:250,notes:'Fixture receipt'}]},approvals:[{duty:'lmk',action:'approve',created_at:'2031-01-01',notes:'Fixture review'}]}};
  if(a==='civic_review'){assert.deepEqual(r.request().postDataJSON(),{id:11,decision:'approve',pin:'654321',notes:'',version:'fixture-version'});status='selesai';data={ok:true,status};}
  if(a==='rt_rw_detail')data={ok:true,item:{id:12,subject:'Fixture letter',rt:'01',rw:'02',status:'menunggu_rw',pdf_ready:false,form:{nama:'Fixture citizen'}}};
  if(a==='rt_rw_list')data={ok:true,items:[{id:12,subject:'Fixture letter',rt:'01',rw:'02',status:'menunggu_rw',pdf_ready:false}]};
  return r.fulfill({contentType:'application/json',body:JSON.stringify(data)});
 });
 await page.goto(origin+'/kantor?module=lpj-recap');
 await page.locator('.ckp-shell[data-ckp-state=ready]').waitFor();
 await page.getByRole('heading',{name:'Rekap Keuangan LPJ Seluruh Wilayah'}).waitFor();
 await page.getByText('Rp 350',{exact:true}).waitFor();
 await page.locator('input[name=period]').fill('2031-02');
 await page.getByRole('button',{name:'Tampilkan rekap'}).click();
 await page.waitForFunction(()=>document.querySelector('input[name=period]')?.value==='2031-02'&&document.querySelector('#ckp-workspace')?.textContent.includes('Rp 350'));
 assert.equal(periods.at(-1),'2031-02');
 // Deep link must expand the authorized group; then use a real visible click.
 assert.equal(await page.locator('details[data-group="Wilayah & Surat"]').getAttribute('open'),'');
 await page.locator('[data-module=lpj]').click();
 await page.getByRole('button',{name:'Periksa & verifikasi',exact:true}).waitFor();
 assert.equal(await page.getByRole('heading',{name:'PIN persetujuan LPJ'}).count(),1);
 assert.equal(await page.getByRole('button',{name:'Kirim LPJ',exact:true}).count(),0);
 await page.getByRole('button',{name:'Periksa & verifikasi',exact:true}).click();
 await page.getByRole('heading',{name:'Keputusan sesuai aplikasi'}).waitFor();
 await page.getByText('Fixture expense',{exact:true}).waitFor();
 await page.getByLabel('PIN pejabat (6 digit untuk persetujuan)').fill('654321');
 await page.getByRole('button',{name:'Simpan keputusan',exact:true}).click();
 await page.getByText('Keputusan dokumen #11 berhasil disimpan di server.',{exact:true}).waitFor();
 assert.equal(await page.getByRole('button',{name:'Periksa & verifikasi',exact:true}).count(),0);
 await page.locator('[data-module=rt-rw]').click();
 await page.getByText('Fixture letter',{exact:true}).first().waitFor();
 assert.equal(await page.getByRole('button',{name:/Setujui|Simpan TTD/}).count(),0);
 assert.equal(await page.locator('[data-module=account-admin]').count(),0);
 assert.deepEqual(writes,[{action:'civic_review',body:{id:11,decision:'approve',pin:'654321',notes:'',version:'fixture-version'}}]);assert.deepEqual(errors,[]);
 console.log(engine.name()+' Lurah recap, LPJ review access, read-only RT/RW and admin exclusion passed');
 }finally{await browser.close();}
}
(async()=>{await run(chromium);await run(webkit);})().catch(e=>{console.error(e);process.exit(1);});

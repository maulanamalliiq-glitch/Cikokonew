/* Cikoko 2582 - Website / Android share one authoritative API and identity. */
(()=>{'use strict';
// Prevent duplicate listeners when the embedded page emits this script twice.
if(window.__ckPortalBoot2629){window.__ckPortalBoot2629();return;}
window.__ckPortalLoader2624=true;
function initCikokoPortal(){
const root=[...document.querySelectorAll('.ckp-shell')].at(-1);if(!root||root.dataset.ckpInitialized==='1')return;
if(!['ckp-workspace','ckp-title','ckp-description','ckp-alert','ckp-refresh','ckp-export','ckp-search','ckp-permissions-count','ckp-modules-count','ckp-api-status','ckp-breadcrumb'].every(id=>root.querySelector('#'+id)))return;
root.dataset.ckpInitialized='1';root.dataset.ckpState='starting';
const api=root.dataset.portalApi,csrf=root.dataset.csrf,role=root.dataset.role;
// Unified 2598: one verification queue for authorized offices, using the
// existing Mobile API and its server-side stage/role validation.
const reviewRoles=['admin','admin_kelurahan','asn','lurah','rt','rw','lmk','bendahara_rt','bendahara_rw'];
if(role!=='warga'){
 const reportGroup=root.querySelector('[data-group="Laporan"]');
 if(reportGroup&&!root.querySelector('[data-module="verification-center"]')){
  const option=document.createElement('button');option.type='button';option.hidden=true;
  option.className='ckp-nav-item';option.dataset.module='verification-center';
  option.dataset.action='';option.dataset.description='Satu antrean untuk memantau dan memutuskan laporan sesuai tahapan resmi aplikasi';
  option.textContent='Pusat Verifikasi Semua Laporan';reportGroup.append(option);
 }
}
const nav=[...root.querySelectorAll('[data-module]')],workspace=root.querySelector('#ckp-workspace');
const title=root.querySelector('#ckp-title'),desc=root.querySelector('#ckp-description');
const alertBox=root.querySelector('#ckp-alert'),refresh=root.querySelector('#ckp-refresh'),exportButton=root.querySelector('#ckp-export');
// The compact chooser is only shown inside the existing Super Admin sidebar layout.
// Original permission-filtered module buttons stay authoritative for routing/actions.
const quickSearch=root.querySelector('#ckp-quick-search');
const quickMenu=root.querySelector('#ckp-quick-module');
let permissions={},selected=null,exportRows=[],lastResponse=null,initializing=false,loadGeneration=0;
function quickItems(search=''){
 const term=String(search).trim().toLocaleLowerCase('id-ID');
 return nav.filter(item=>!item.hidden&&(!term||item.textContent.toLocaleLowerCase('id-ID').includes(term)||String(item.dataset.description||'').toLocaleLowerCase('id-ID').includes(term)));
}
function syncQuickMenu(){
 if(!quickMenu||!selected)return;
 const id=selected.dataset.module;
 quickMenu.value=[...quickMenu.options].some(option=>option.value===id)?id:'';
}
function populateQuickMenu(){
 if(!quickMenu)return;
 const entries=quickItems(quickSearch?.value||'');
 quickMenu.replaceChildren();
 const placeholder=document.createElement('option');placeholder.value='';
 placeholder.textContent=entries.length?'Pilih menu untuk membuka…':'Tidak ada menu yang cocok';
 quickMenu.append(placeholder);
 for(const group of root.querySelectorAll('[data-group]')){
  const items=entries.filter(item=>item.closest('[data-group]')===group);
  if(!items.length)continue;
  const optgroup=document.createElement('optgroup');optgroup.label=group.dataset.group||'Lainnya';
  for(const item of items){
   const option=document.createElement('option');
   option.value=item.dataset.module;option.textContent=item.textContent.trim();
   optgroup.append(option);
  }
  quickMenu.append(optgroup);
 }
 quickMenu.disabled=entries.length===0;
 syncQuickMenu();
}

const node=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined&&text!==null)e.textContent=String(text);if(cls)e.className=cls;return e;};
const clear=element=>element.replaceChildren();
const show=(message,error=false)=>{alertBox.hidden=false;alertBox.textContent=message;alertBox.className='ckp-alert '+(error?'ckp-alert-error':'ckp-alert-success');};
const hideMessage=()=>{alertBox.hidden=true;alertBox.textContent='';};
const b=(label,click,cls='ckp-btn')=>{const el=node('button',label,cls);el.type='button';el.addEventListener('click',click);return el;};
const safeDate=()=>{const d=new Date();return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}`;};
function request(action,method='GET',payload=null,params={}){
 const url=new URL(api,location.origin);url.searchParams.set('action',action);
 for(const [k,v] of Object.entries(params))if(v!==undefined&&v!==null&&v!=='')url.searchParams.set(k,String(v));
 const opts={method,credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}};
 if(method==='POST'){
   opts.headers['X-Cikoko-Csrf']=csrf;
   if(payload instanceof FormData){opts.body=payload;}
   else {opts.headers['Content-Type']='application/json';opts.body=JSON.stringify(payload||{});}
 }
 const controller=new AbortController();opts.signal=controller.signal;
 const timer=setTimeout(()=>controller.abort(),50000);
 return fetch(url,opts).then(async response=>{
   const contentType=response.headers.get('content-type')||'';
   if(!contentType.includes('application/json'))throw new Error('Server tidak mengirim JSON. Periksa konfigurasi API.');
   const data=await response.json();
   if(!response.ok||!data||typeof data!=='object'||Array.isArray(data)||data.ok===false||(method==='POST'&&data.ok!==true))throw new Error(data?.error||`Respons API tidak valid (HTTP ${response.status})`);
   return data;
 }).catch(error=>{if(error.name==='AbortError')throw new Error('Waktu koneksi API habis. Tekan Perbarui untuk mencoba lagi.');throw error;}).finally(()=>clearTimeout(timer));
}
function labelField(key){const names={id:'ID',user_id:'ID Akun',employee_name:'Nama Pegawai',full_name:'Nama Pegawai',name:'Nama',kind:'Jenis',status:'Status',created_at:'Tanggal Dibuat',report_month:'Periode',work_date:'Tanggal',start_date:'Mulai',end_date:'Selesai',username:'Username',role:'Role',message:'Pesan',title:'Judul',active:'Aktif',requested_days:'Hari',reference_no:'Nomor Surat',attendance:'Absensi'};return names[key]||key.replaceAll('_',' ');}
function valueText(value){if(value===null||value===undefined)return '—';if(typeof value==='boolean')return value?'Ya':'Tidak';if(typeof value==='object')return JSON.stringify(value);return String(value).slice(0,240);}
function extractRows(data){for(const key of ['items','events','threads','requests','rows','reports','accounts','attendance','history','employees','jobs','daily'])if(Array.isArray(data[key]))return data[key];return null;}
/* Portal 2591: detail aplikasi ditampilkan dalam lightbox, bukan JSON mentah. */
const portalDetailLabels={
 applicant_name:'Nama pemohon',applicant_address:'Alamat pemohon',subject:'Keperluan surat',
 rt:'RT',rw:'RW',status:'Status permohonan',created_at:'Tanggal pengajuan',
 updated_at:'Terakhir diperbarui',notes:'Catatan',name:'Nama rumah kos',
 address:'Alamat rumah kos',manager_name:'Nama pengelola',manager_phone:'Telepon pengelola',
 total_rooms:'Jumlah kamar',available_rooms:'Kamar tersedia',occupied_rooms:'Kamar terisi',
 verified:'Status verifikasi',verification_note:'Catatan verifikasi',
 building_type:'Jenis bangunan',number_of_floors:'Jumlah lantai',owner_name:'Nama pemilik',
 owner_phone:'Telepon pemilik',report_type:'Jenis laporan',shift_name:'Shift',
 checkin_at:'Jam masuk',checkout_at:'Jam pulang',description:'Keterangan',
 work_date:'Tanggal kerja',employee_name:'Nama pegawai',start_date:'Tanggal mulai',
 end_date:'Tanggal selesai',requested_days:'Lama cuti',approval_status:'Status persetujuan',
 document_number:'Nomor dokumen',reference_no:'Nomor surat',email:'Email'
};
const portalPrivateKey=/password|passcode|secret|token|hash|private|payload|photo_base64|image_base64|qr_file|api_key|fcm_|session_|auth_|otp|signature_base64|verification_code/i;
const portalInternalKey=/^(?:applicant_id|user_id|rt_officer_id|rw_officer_id|officer_id|actor_id|device_id|internal_id|reference_id)$/i;
const portalLabel=k=>portalDetailLabels[k]||labelField(k);
const portalAllowedKey=k=>!k.startsWith('_')&&!portalPrivateKey.test(k)&&!portalInternalKey.test(k);
const portalStatus=v=>{
 const s=String(v===null||v===undefined?'':v).trim();
 const labels={terverifikasi:'Terverifikasi',verified:'Terverifikasi',approved:'Disetujui',
  rejected:'Ditolak',pending:'Menunggu proses',pending_rt:'Menunggu RT',pending_rw:'Menunggu RW',
  pending_admin:'Menunggu Admin',submitted:'Diajukan',draft:'Draf',revision:'Perlu revisi',
  '0':'Belum terverifikasi','1':'Terverifikasi'};
 return labels[s.toLowerCase()]||s.replaceAll('_',' ');
};
const portalDate=v=>{
 const raw=String(v||'');const match=raw.match(/^(\d{4})-(\d\d)-(\d\d)(?:[ T](\d\d:\d\d)(?::\d\d)?)?/);
 if(!match)return raw;
 const months=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
 const m=Number(match[2]);if(m<1||m>12)return raw;
 return Number(match[3])+' '+months[m-1]+' '+match[1]+(match[4]?', '+match[4]:'');
};
const portalValue=(key,v)=>{
 if(v===null||v===undefined||v==='')return '—';
 if(typeof v==='boolean')return v?'Ya':'Tidak';
 if(['status','approval_status','verified'].includes(key))return portalStatus(v);
 if(/(?:_at|_date|^date|^work_date|^start_date|^end_date)$/.test(key))return portalDate(v);
 if(Array.isArray(v))return v.map(x=>typeof x==='object'?'[data terstruktur]':String(x)).join(', ')||'—';
 if(typeof v==='object')return '[data terstruktur]';
 return String(v).slice(0,900);
};
let portalLightbox=null,portalFocusBefore=null,portalOverflowBefore='',portalEscapeHandler=null;
function closePortalLightbox(){
 if(!portalLightbox)return;
 const overlay=portalLightbox;portalLightbox=null;
 overlay.remove();document.body.style.overflow=portalOverflowBefore;
 if(portalEscapeHandler)document.removeEventListener('keydown',portalEscapeHandler);
 portalEscapeHandler=null;
 if(portalFocusBefore?.isConnected)portalFocusBefore.focus();portalFocusBefore=null;
}
function stylePortalLightbox(){
 if(root.querySelector('#ckp-lightbox-2591-style'))return;
 const sheet=document.createElement('style');sheet.id='ckp-lightbox-2591-style';
 sheet.textContent=`
 .ckp-detail-open{appearance:none;border:1px solid #bfd5f4;border-radius:9px;background:#eef5ff;
   color:#1454a2;padding:7px 12px;font-size:12px;font-weight:750;cursor:pointer;white-space:nowrap}
 .ckp-detail-open:hover,.ckp-detail-open:focus-visible{background:#dcecff;outline:2px solid #78aef0;outline-offset:2px}
 .ckp-lightbox-backdrop{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;
   padding:18px;background:rgba(7,23,49,.68);overflow-y:auto}
 .ckp-lightbox{width:min(790px,100%);max-height:min(91dvh,920px);overflow:hidden;display:flex;flex-direction:column;
   background:#fff;border-radius:18px;border:1px solid #d7e4f4;box-shadow:0 24px 70px rgba(2,14,39,.32);color:#14365a}
 .ckp-lightbox-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
   padding:22px 24px 17px;border-bottom:1px solid #e2eaf4;background:#f9fbff}
 .ckp-lightbox-head small{display:block;color:#3576c6;letter-spacing:.08em;font-size:11px;font-weight:850;
   text-transform:uppercase;margin-bottom:8px}
 .ckp-lightbox-head h2{font-size:22px;line-height:1.3;margin:0;color:#103763;overflow-wrap:anywhere}
 .ckp-lightbox-close{appearance:none;border:1px solid #d4e2f2;border-radius:10px;background:#fff;
   color:#14365a;min-width:39px;height:39px;cursor:pointer;font-size:22px;line-height:1}
 .ckp-lightbox-scroll{padding:20px 24px 26px;overflow-y:auto;overscroll-behavior:contain}
 .ckp-lightbox-note{font-size:12px;color:#68809e;line-height:1.5;margin:0 0 15px}
 .ckp-lightbox-section{margin-top:16px;padding:17px 18px;background:#f8fbff;border:1px solid #e1ebf6;
   border-radius:12px}
 .ckp-lightbox-section h3{font-size:14px;font-weight:850;color:#144375;margin:0 0 13px}
 .ckp-lightbox-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 22px}
 .ckp-lightbox-field{min-width:0;display:grid;gap:5px}
 .ckp-lightbox-field small{color:#6b81a0;font-size:11px;font-weight:650}
 .ckp-lightbox-field strong{white-space:pre-line;overflow-wrap:anywhere;color:#163b61;font-size:13px;
   font-weight:750;line-height:1.55}
 .ckp-lightbox-tag{display:inline-flex;width:max-content;max-width:100%;align-items:center;
   background:#e2f5ed;color:#166e4c;border-radius:100px;padding:6px 12px;font-size:12px;font-weight:800;
   margin:0 0 3px}
 .ckp-lightbox-tag.is-pending{background:#fff3dc;color:#8e5d05}
 .ckp-lightbox-tag.is-rejected{background:#ffe9e9;color:#a73136}
 .ckp-lightbox-verify{border:1px solid #bcd7f7;background:#eff6ff;border-radius:12px;padding:15px 17px;margin-top:16px}
 .ckp-lightbox-verify h3{margin:0 0 7px;font-size:15px;color:#113e72}
 .ckp-lightbox-verify p{margin:0 0 12px;font-size:12px;color:#4b6381;line-height:1.55}
 .ckp-lightbox-verify label{display:block;margin-top:10px;font-size:12px;font-weight:700;color:#28496d}
 .ckp-lightbox-verify select,.ckp-lightbox-verify textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #bfd3ea;background:#fff;border-radius:8px;font:inherit;font-size:13px;margin-top:5px;color:#173e68}
 .ckp-lightbox-verify button{margin-top:12px;padding:10px 15px;border:0;border-radius:9px;background:#075dc9;color:#fff;font-weight:800;cursor:pointer}
 .ckp-lightbox-verify button:disabled{opacity:.6;cursor:not-allowed}
 .ckp-lightbox-verify [role=status]{font-size:12px;margin:8px 0 0;color:#a52c30}
 .ckp-verify-evidence{border-top:1px solid #dce8f5;padding:12px 0;min-width:0;overflow-wrap:anywhere}
 .ckp-verify-evidence p{white-space:pre-wrap;margin:5px 0;color:#314d6c;font-size:12px;line-height:1.6}
 .ckp-verify-photo{max-width:100%;max-height:200px;object-fit:contain;margin:8px 0;border-radius:8px;border:1px solid #dbe6f4}
 @media(max-width:600px){.ckp-lightbox-backdrop{padding:9px;align-items:center}.ckp-lightbox{max-height:93dvh;border-radius:14px}
   .ckp-lightbox-head{padding:16px}.ckp-lightbox-head h2{font-size:18px}.ckp-lightbox-scroll{padding:13px 15px 19px}
   .ckp-lightbox-section{padding:13px}.ckp-lightbox-grid{grid-template-columns:1fr;gap:13px}}
 `;
 document.head.append(sheet);
}
function portalField(key,val){
 const wrap=node('div',null,'ckp-lightbox-field');
 const label=node('small',portalLabel(key));wrap.append(label);
 if(val&&typeof val==='object'){
  const nested=Array.isArray(val)?val:Object.entries(val).filter(([k])=>portalAllowedKey(k));
  const text=Array.isArray(val)?nested.map(x=>typeof x==='object'?'Data terlampir':String(x)).join(', '):
   nested.map(([k,v])=>portalLabel(k)+': '+portalValue(k,v)).join('\n');
  wrap.append(node('strong',text||'—'));
 }else wrap.append(node('strong',portalValue(key,val)));
 return wrap;
}
/* 2597: Decisions follow the existing API contracts; read-only details never grant rights. */
function portalReviewAction(row,module,body){
 const id=Number(row.id);
 if(!Number.isSafeInteger(id)||id<1)return;
 const isPppk=module==='pppk-performance' && ['admin','admin_kelurahan'].includes(role);
 const canReview=permissions['reports:view']===true && permissions['reports:verify']===true;
 const isGeneral=canReview && (
  (module==='report-monitor' && row.kind==='report') ||
  (module==='officer-reports' && ['report','ppsu','fkdm'].includes(row.source)));
 // Cuti, Surat RT/RW, LPJ and Waris have dedicated, role-bound stages.
 if(!isPppk&&!isGeneral){
  if(['lpj','rt-rw','waris','pppk-leave-admin'].includes(module) ||
     (module==='officer-reports'&&row.source==='lpj') ||
     (module==='report-monitor'&&row.kind==='waris')){
   const hint=node('p','Verifikasi dokumen ini mengikuti pejabat dan tahapan khusus. Buka menu persetujuan yang sesuai; detail ini hanya untuk melihat data.','ckp-lightbox-note');
   body.append(hint);
  }
  return;
 }
 const status=String(row.status||'').toLowerCase();
 if(isPppk && status!=='pending_admin'){
  body.append(node('p','Keputusan PPPK hanya tersedia untuk laporan berstatus Menunggu Admin.','ckp-lightbox-note'));
  return;
 }
 if(isGeneral && ['selesai','ditolak','disahkan','approved'].includes(status)){
  body.append(node('p','Laporan sudah memiliki status akhir. Untuk koreksi, gunakan prosedur peninjauan khusus.','ckp-lightbox-note'));
  return;
 }
 const section=node('section',null,'ckp-lightbox-verify');
 section.append(node('h3',isPppk?'Verifikasi kinerja PPPK':'Pemeriksaan laporan petugas'));
 section.append(node('p',isPppk?
  'Keputusan ini menjadi persetujuan Admin yang tercatat di Mobile API, dan dapat membuka PDF terverifikasi sesuai aturan yang berlaku.':
  'Ini pembaruan status administratif laporan, bukan pengganti tanda tangan atau persetujuan khusus LPJ, cuti, dan surat.'));
 const form=node('form');
 const decisionLabel=node('label','Keputusan');
 const decision=node('select');decision.name='decision';decision.required=true;
 const choices=isPppk?[
  ['approved','Setujui kinerja'],['rejected','Tolak / minta perbaikan']
 ]:[
  ['proses','Sedang diproses'],['revisi','Minta revisi'],
  ['selesai','Tandai selesai'],['ditolak','Tolak laporan']
 ];
 for(const [value,label] of choices){const option=node('option',label);option.value=value;decision.append(option);}
 decisionLabel.append(decision);form.append(decisionLabel);
 const noteLabel=node('label','Catatan keputusan');
 const note=node('textarea');note.name='note';note.rows=3;note.maxLength=1000;
 note.placeholder='Catatan untuk pegawai, terutama jika laporan ditolak atau diminta revisi';
 noteLabel.append(note);form.append(noteLabel);
 const error=node('p','');error.setAttribute('role','status');error.hidden=true;form.append(error);
 const submit=node('button',isPppk?'Simpan keputusan kinerja':'Simpan hasil pemeriksaan');
 submit.type='submit';form.append(submit);
 form.addEventListener('submit',async event=>{
  event.preventDefault();
  const value=decision.value;const notes=note.value.trim();
  if((isPppk&&value==='rejected'||isGeneral&&['revisi','ditolak'].includes(value))&&!notes){
   error.hidden=false;error.textContent='Catatan wajib diisi untuk penolakan atau permintaan revisi.';note.focus();return;
  }
  const description=isPppk?(value==='approved'?'menyetujui':'menolak'):'mengubah status';
  if(!confirm('Yakin '+description+' laporan #'+id+'? Keputusan akan disimpan di API dan tercatat untuk pegawai.'))return;
  error.hidden=true;submit.disabled=true;
  try{
   if(isPppk){
    await request('pppk_review','POST',{id,decision:value,note:notes});
   }else{
    const source=module==='report-monitor'?'report':String(row.source||'');
    if(!['report','ppsu','fkdm'].includes(source))throw new Error('Jenis laporan tidak dapat diverifikasi melalui menu ini.');
    await request('officer_report_decide','POST',{id,source,status:value,notes});
   }
   closePortalLightbox();
   await openSelected();
   show('Keputusan laporan #'+id+' berhasil disimpan oleh server.');
  }catch(err){error.hidden=false;error.textContent='Belum tersimpan: '+err.message;}
  finally{submit.disabled=false;}
 });
 section.append(form);body.append(section);
}
/* Always load the authoritative report body before offering approval actions. */
function portalReviewWithEvidence(row,module,body){
 const id=Number(row.id);
 if(!Number.isSafeInteger(id)||id<1)return;
 if(['pjlp-leave-admin','pppk-leave-admin','lpj','rt-rw','waris'].includes(module)){
  portalSpecialReviewWithEvidence(row,module,body);return;
 }
 const isPppk=module==='pppk-performance'&&['admin','admin_kelurahan'].includes(role);
 const isGeneral=Boolean(permissions['reports:view']&&permissions['reports:verify'])&&
  ((module==='report-monitor'&&row.kind==='report')||
    (module==='officer-reports'&&['report','ppsu','fkdm'].includes(row.source)));
 if(!isPppk&&!isGeneral){portalReviewAction(row,module,body);return;}
 const progress=node('p','Memuat isi laporan dan dokumentasi sebelum verifikasi…','ckp-lightbox-note');
 body.append(progress);
 const source=module==='report-monitor'?'report':String(row.source||'');
 const action=isPppk?'pppk_detail':'officer_report_detail';
 const params=isPppk?{id}:{source,id};
 request(action,'GET',null,params).then(result=>{
  if(!body.isConnected)return;
  progress.remove();
  const documentData=isPppk?result.report:result.detail;
  if(!documentData||typeof documentData!=='object'||Number(documentData.id)!==id){
   body.append(node('p','Detail dari server tidak cocok dengan laporan yang dipilih. Keputusan dinonaktifkan.','ckp-lightbox-note'));
   return;
  }
  const section=node('section',null,'ckp-lightbox-section');
  section.append(node('h3','Isi laporan untuk diperiksa'));
  if(isPppk){
   const entries=Array.isArray(documentData.payload)?documentData.payload:[];
   if(!entries.length)section.append(node('p','Belum tersedia uraian kegiatan pada laporan ini.','ckp-lightbox-note'));
   entries.forEach((entry,index)=>{
    const wrap=node('div',null,'ckp-verify-evidence');
    wrap.append(node('b','Kegiatan '+(index+1)));
    wrap.append(node('p','Periode 1: '+String(entry?.period1||'—').slice(0,1100)));
    wrap.append(node('p','Periode 2: '+String(entry?.period2||'—').slice(0,1100)));
    section.append(wrap);
   });
   const photos=Array.isArray(documentData.photos)?documentData.photos:[];
   if(!photos.length)section.append(node('p','Tidak ada dokumentasi foto dalam daftar server. Periksa sebelum memberi keputusan.','ckp-lightbox-note'));
   for(const rowPhoto of photos.slice(0,20)){
    const n=Number(rowPhoto.section_no),period=Number(rowPhoto.period_no);
    if(!Number.isInteger(n)||n<1||!Number.isInteger(period)||period<1||period>2)continue;
    const imageUrl=new URL(api,location.origin);
    imageUrl.searchParams.set('action','pppk_photo');imageUrl.searchParams.set('id',String(id));
    imageUrl.searchParams.set('section',String(n));imageUrl.searchParams.set('period',String(period));
    const image=document.createElement('img');image.src=imageUrl.toString();
    image.alt='Foto kegiatan '+n+' periode '+period;image.loading='lazy';
    image.referrerPolicy='no-referrer';image.className='ckp-verify-photo';
    const wrap=node('div',null,'ckp-verify-evidence');
    wrap.append(node('b','Bukti kegiatan '+n+' — Periode '+period),image);
    image.addEventListener('error',()=>{image.replaceWith(node('p','Foto belum dapat dimuat. Periksa akses dan server.','ckp-lightbox-note'));},{once:true});
    section.append(wrap);
   }
  }else{
   const allowed=['name','category','address','activity','team','work_date','period','workflow_status'];
   for(const key of allowed)if(documentData[key]!==null&&documentData[key]!==undefined&&documentData[key]!==''){
    section.append(portalField(key,documentData[key]));
   }
   const count=Math.min(12,Math.max(0,Number(documentData.photo_count)||0));
   if(!count)section.append(node('p','Tidak ada foto yang tercantum pada laporan ini.','ckp-lightbox-note'));
   for(let index=0;index<count;index++){
    const imageUrl=new URL(api,location.origin);
    imageUrl.searchParams.set('action','officer_report_photo');
    imageUrl.searchParams.set('source',source);imageUrl.searchParams.set('id',String(id));
    imageUrl.searchParams.set('index',String(index));
    const image=document.createElement('img');image.src=imageUrl.toString();
    image.alt='Dokumentasi laporan '+(index+1);image.loading='lazy';
    image.referrerPolicy='no-referrer';image.className='ckp-verify-photo';
    image.addEventListener('error',()=>{image.replaceWith(node('p','Foto belum dapat dimuat.','ckp-lightbox-note'));},{once:true});
    section.append(image);
   }
  }
  body.append(section);
  const fresh={...row,status:String(documentData.status||row.status)};
  portalReviewAction(fresh,module,body);
 }).catch(err=>{
  if(!body.isConnected)return;
  progress.textContent='Tidak dapat memuat rincian lengkap ('+err.message+'). Verifikasi dinonaktifkan sampai detail tersedia.';
 });
}
/** Match every decision to its Android action. No cross-role bypasses. */
function portalSpecialReviewWithEvidence(row,module,body){
 const id=Number(row.id);
 if(!Number.isSafeInteger(id)||id<1)return;
 const apiAction={lpj:'civic_detail','rt-rw':'rt_rw_detail',waris:'document_detail'}[module];
 const progress=node('p',apiAction?'Memuat dokumen resmi untuk pemeriksaan…':'Memeriksa tahap keputusan saat ini…','ckp-lightbox-note');
 body.append(progress);
 const params=module==='waris'?{id,kind:'waris'}:{id};
 (apiAction?request(apiAction,'GET',null,params):Promise.resolve({item:row,detail:row})).then(data=>{
  if(!body.isConnected)return;
  progress.remove();
  const detail=module==='lpj'?(data.item||null):(data.detail||data.item||row);
  if(!detail||Number(detail.id)!==id){
   body.append(node('p','Dokumen server tidak cocok. Keputusan dinonaktifkan.','ckp-lightbox-note'));return;
  }
  const status=String(detail.status||row.status||'').toLowerCase();
  const s=node('section',null,'ckp-lightbox-section');s.append(node('h3','Bukti & alur persetujuan'));
  if(module==='lpj'){
   s.append(node('p','Persetujuan LPJ sesuai jabatan Ketua/Bendahara/LMK. Tanda tangan menggunakan PIN resmi akun pejabat.','ckp-lightbox-note'));
   for(const k of ['owner_name','kind','period','rt','rw','document_no','revision'])if(detail[k]!==undefined)s.append(portalField(k,detail[k]));
   if(Array.isArray(detail.approvals)&&detail.approvals.length)s.append(node('p',String(detail.approvals.length)+' riwayat keputusan tercatat.','ckp-lightbox-note'));
   const p=detail.payload||{};
   for(const k of ['opening','income','total_expenses','closing'])s.append(portalField(({opening:'Saldo awal',income:'Penerimaan',total_expenses:'Total pengeluaran',closing:'Saldo akhir'})[k],'Rp '+Number(p[k]??0).toLocaleString('id-ID')));
   for(const e of (Array.isArray(p.entries)?p.entries:[]))s.append(portalField(e.activity||'Kegiatan','Rp '+Number(e.amount||0).toLocaleString('id-ID')+' · '+(e.notes||'')));
   for(const a of (detail.approvals||[]))s.append(portalField(a.duty+' · '+a.action,a.created_at+' · '+(a.notes||'')));
   s.append(docLink('civic_pdf',id,'Pratinjau PDF LPJ'));
   if(detail.can_edit===true)s.append(b('Edit LPJ',()=>{closePortalLightbox();civicEditor(detail);},'ckp-btn'));
  }
  if(module==='rt-rw'){
   for(const k of ['subject','applicant_name','applicant_address','rt','rw','created_at'])if(detail[k]!==undefined)s.append(portalField(k,detail[k]));
   if(detail.form&&typeof detail.form==='object')for(const [key,val] of Object.entries(detail.form))s.append(portalField(key,val));
   if(detail.pdf_ready===true)s.append(docLink('rt_rw_pdf',id,'Lihat / unduh PDF surat'));
   else if(status==='terverifikasi')s.append(node('p','Surat lama tercatat terverifikasi. Arsip TTD/stempel belum lengkap.','ckp-lightbox-note'));
   if(Array.isArray(data.history))s.append(node('p',String(data.history.length)+' riwayat keputusan pejabat.','ckp-lightbox-note'));
  }
  if(module==='waris'){
   for(const k of ['reference_no','applicant_name','applicant_address','deceased_name','staff_notes'])if(detail[k]!==undefined)s.append(portalField(k,detail[k]));
   const attachments=Array.isArray(data.documents)?data.documents:[];
   if(attachments.length){s.append(node('h3','Dokumen pemohon'));
    for(const photo of attachments.slice(0,40)){
     const fileId=Number(photo.id);if(!Number.isSafeInteger(fileId)||fileId<1)continue;
     const wrap=node('div',null,'ckp-verify-evidence');wrap.append(node('b',String(data.labels?.[photo.requirement_code]||photo.requirement_code||'Dokumen')));
     const url=new URL(api,location.origin);url.searchParams.set('action','waris_attachment');url.searchParams.set('id',String(fileId));
     const image=document.createElement('img');image.src=url.toString();image.className='ckp-verify-photo';image.loading='lazy';image.alt='Dokumen persyaratan';
     image.addEventListener('error',()=>image.replaceWith(node('p','Foto tidak dapat ditampilkan.','ckp-lightbox-note')),{once:true});wrap.append(image);s.append(wrap);
    }
   }
  }
  if(module==='pppk-leave-admin'||module==='pjlp-leave-admin'){
   for(const k of ['employee_name','full_name','start_date','end_date','requested_days','reason','leave_address','official_number'])
    if(detail[k]!==undefined&&detail[k]!==null)s.append(portalField(k,detail[k]));
  }
  body.append(s);
  // Render ONLY decisions that can be attempted in this role and stage.
  let action='',choices=[],explanation='';
  if(module==='lpj'){
   const kind=String(detail.kind||row.kind||'');
   const requiredDuty={menunggu_rt:'rt',menunggu_rw:'rw',menunggu_ketua:kind==='lpj_rt'?'rt':'rw',
    menunggu_bendahara:kind==='lpj_rt'?'bendahara_rt':'bendahara_rw',menunggu_lmk:'lmk'}[status];
   if(detail.can_review===true){action='civic_review';choices=[['approve','Setujui tahap ini'],['return','Kembalikan untuk revisi']];explanation='Wajib PIN 6 digit untuk persetujuan; wilayah dan penandatangan diverifikasi server.';}
  } else if(module==='rt-rw'){
   if(role==='rt'&&detail.requires_reaffirm===true){
    action='rt_rw_reaffirm';choices=[['approve','Tegaskan ulang persetujuan RT']];
    explanation='Khusus surat lama yang belum disetujui RW. Gunakan password dan TTD/stempel Ketua RT asal.';
   } else if((role==='rt'&&status==='menunggu_rt')||(role==='rw'&&status==='menunggu_rw')){
    action='rt_rw_decide';choices=[['approve','Setujui surat'],['reject','Tolak surat']];
    explanation='Wajib kata sandi akun pejabat, tanda tangan dan stempel yang sudah terdaftar.';
   }
  } else if(module==='pjlp-leave-admin'){
   if(detail.can_cancel===true&&status==='approved')body.append(pjlpCancelButton(detail));
   if((detail.review_stage==='supervisor'&&['asn','admin_kelurahan'].includes(role))||(detail.review_stage==='lurah'&&role==='lurah')){
    action='pjlp_review';choices=[['approve','Setujui cuti'],['revision','Minta revisi'],['defer','Tangguhkan'],['reject','Tolak']];
    explanation='API akan memeriksa jatah, penomoran surat, data pejabat, serta QR sebelum persetujuan.';
   }
  } else if(module==='pppk-leave-admin'){
   const stageOk=(status==='pending_admin'&&['admin','admin_kelurahan'].includes(role))||
     (status==='pending_supervisor'&&['asn','admin_kelurahan'].includes(role))||
     (status==='pending_lurah'&&role==='lurah');
   if(stageOk){action='pppk_staff_leave_review';choices=[['approve','Setujui tahap saya'],['reject','Tolak cuti']];
    explanation='Persetujuan bertahap Admin → Atasan langsung → Lurah. Tahap dan identitas pejabat diverifikasi server.';}
  } else if(module==='waris'){
   if(data.can_review===true&&permissions['reports:verify']===true&&permissions['waris:verify']===true&&
       !['selesai','ditolak'].includes(status)){
    action='status';choices=[['proses','Proses berkas'],['revisi','Perlu revisi'],['selesai','Tandai selesai'],['ditolak','Tolak']];
    explanation='Pembaruan status administratif Ahli Waris sesuai izin. Gunakan menu khusus untuk meminta koreksi foto dokumen.';
   }
  }
  if(!action){body.append(node('p','Dokumen dapat dipantau. Persetujuan saat ini hanya dapat dilakukan oleh pejabat yang memiliki tahap tersebut pada aplikasi.','ckp-lightbox-note'));return;}
  const area=node('section',null,'ckp-lightbox-verify');area.append(node('h3','Keputusan sesuai aplikasi'),node('p',explanation));
  const form=node('form');const label=node('label','Pilih keputusan');const decision=node('select');decision.name='decision';
  for(const [value,title] of choices){const opt=node('option',title);opt.value=value;decision.append(opt);}label.append(decision);form.append(label);
  const noteLabel=node('label','Catatan / alasan');const notes=node('textarea');notes.rows=3;notes.maxLength=1000;
  notes.placeholder='Tuliskan alasan jika menolak, menangguhkan, atau meminta revisi';noteLabel.append(notes);form.append(noteLabel);
  let password=null,pin=null,number=null;
  if(action==='rt_rw_decide'||action==='rt_rw_reaffirm'){
   const p=node('label','Konfirmasi kata sandi akun');password=node('input');password.type='password';password.autocomplete='off';password.required=true;p.append(password);form.append(p);
  }
  if(action==='civic_review'){
   const p=node('label','PIN pejabat (6 digit untuk persetujuan)');pin=node('input');pin.type='password';pin.inputMode='numeric';pin.maxLength=6;pin.autocomplete='off';p.append(pin);form.append(p);
  }
  if(action==='pjlp_review')area.append(node('p',detail.review_stage==='lurah'?'Nomor dan PDF diterbitkan otomatis setelah persetujuan Lurah.':'Persetujuan Kasi Ekbang meneruskan cuti kepada Lurah.','ckp-hint'));
  if(action==='civic_review'&&status==='menunggu_ketua'&&['rt','rw'].includes(role)){
   const msg=node('p','Dengan menyetujui LPJ ini, Anda membubuhkan TTD dan stempel yang terdaftar pada akun Anda.','ckp-hint');
   form.append(msg);
   decision.addEventListener('change',()=>{msg.hidden=decision.value!=='approve';});
  }
  let correctionBox=null;
  if(action==='status'&&module==='waris'){
   correctionBox=node('fieldset');correctionBox.hidden=true;
   correctionBox.append(node('legend','Dokumen yang harus diperbaiki'));
   const labels=(data.labels&&typeof data.labels==='object')?data.labels:{};
   for(const [code,labelText] of Object.entries(labels)){
    if(!/^[a-zA-Z0-9_]{1,40}$/.test(code))continue;
    const label=document.createElement('label');const tick=document.createElement('input');
    tick.type='checkbox';tick.value=code;tick.name='correction_code';
    label.append(tick,document.createTextNode(' '+String(labelText).slice(0,140)));
    correctionBox.append(label);
   }
   form.append(correctionBox);
   const updateWaris=()=>{
    const revisi=decision.value==='revisi';correctionBox.hidden=!revisi;noteLabel.hidden=!revisi;
    notes.required=revisi;
   };
   decision.addEventListener('change',updateWaris);updateWaris();
   area.append(node('p','Keputusan selain revisi mencatat status sesuai API. Alasan rinci hanya tersimpan pada proses permintaan perbaikan dokumen.','ckp-lightbox-note'));
  }
  const error=node('p','');error.hidden=true;error.setAttribute('role','status');form.append(error);
  const submit=node('button','Simpan keputusan');submit.type='submit';form.append(submit);area.append(form);body.append(area);
  form.addEventListener('submit',async event=>{
   event.preventDefault();if(!form.reportValidity())return;
   const choice=decision.value,note=notes.value.trim();
   const mustNote=(action==='civic_review'&&choice==='return')||
    (action==='pjlp_review'&&choice!=='approve')||
    (action==='pppk_staff_leave_review'&&choice==='reject')||
    (action==='rt_rw_decide'&&choice==='reject')||
    (action==='status'&&choice==='revisi');
   if(mustNote&&note.length<(['pppk_staff_leave_review','rt_rw_decide','civic_review'].includes(action)?5:1)){
    error.hidden=false;error.textContent='Catatan alasan wajib diisi sebelum melanjutkan.';notes.focus();return;
   }
   if(action==='civic_review'&&choice==='approve'&&!/^[0-9]{6}$/.test(pin?.value||'')){
    error.hidden=false;error.textContent='PIN persetujuan harus 6 angka.';pin.focus();return;
   }
   if(!confirm('Simpan keputusan '+choice+' pada '+module+' #'+id+'? API akan mencatat petugas dan tahap persetujuan.'))return;
   const effectiveAction=action==='status'&&choice==='revisi'?'waris_request_correction':action;
   const codes=correctionBox?[...correctionBox.querySelectorAll('[name=correction_code]:checked')].map(x=>x.value):[];
   if(effectiveAction==='waris_request_correction'&&!codes.length){
    error.hidden=false;error.textContent='Pilih minimal satu dokumen yang harus diperbaiki.';return;
   }
   const payload=effectiveAction==='waris_request_correction'?{id,codes,notes:note}:
    action==='civic_review'?{id,decision:choice,pin:pin?.value||'',notes:note,version:detail.version}:
    ['rt_rw_decide','rt_rw_reaffirm'].includes(action)?{id,decision:choice,note,current_password:password?.value||''}:
    action==='pjlp_review'?{request_id:id,decision:choice,reason:note,...(number?.value.trim()?{official_number:number.value.trim()}:{})}:
    action==='pppk_staff_leave_review'?{id,decision:choice,note}:{id,kind:'waris',status:choice};
   submit.disabled=true;error.hidden=true;
   try{await request(effectiveAction,'POST',payload);closePortalLightbox();await openSelected();show('Keputusan dokumen #'+id+' berhasil disimpan di server.');}
   catch(e){error.hidden=false;error.textContent='Keputusan belum tersimpan: '+e.message;}
   finally{submit.disabled=false;}
  });
 }).catch(error=>{if(!body.isConnected)return;progress.textContent='Rincian dokumen tidak dapat dimuat ('+error.message+'). Keputusan dinonaktifkan.';});
}

function openPortalLightbox(row){
 if(!row||typeof row!=='object')return;
 closePortalLightbox();stylePortalLightbox();
 const module=row._reviewModule||selected?.dataset.module||'';
 portalFocusBefore=document.activeElement;portalOverflowBefore=document.body.style.overflow;
 const backdrop=node('div',null,'ckp-lightbox-backdrop');
 const dialog=node('section',null,'ckp-lightbox');dialog.setAttribute('role','dialog');
 dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-labelledby','ckp-lightbox-title');
 const header=node('header',null,'ckp-lightbox-head');const heading=node('div');
 const moduleLabel=module==='boarding'?'PENDATAAN RUMAH KOS':module==='rt-rw'?'LAYANAN SURAT RT/RW':'DETAIL DATA PORTAL';
 const headline=module==='boarding'?(row.name||'Rumah Kos'):
  module==='rt-rw'?(row.subject||'Permohonan Surat'):
  (row.title||row.name||row.employee_name||'Rincian Data');
 heading.append(node('small',moduleLabel));const h2=node('h2',String(headline).slice(0,160));
 h2.id='ckp-lightbox-title';heading.append(h2);
 const close=node('button','×','ckp-lightbox-close');close.type='button';
 close.setAttribute('aria-label','Tutup detail');close.addEventListener('click',closePortalLightbox);
 header.append(heading,close);dialog.append(header);
 const body=node('div',null,'ckp-lightbox-scroll');
 body.append(node('p','Detail data dari layanan Cikoko Smart, tanpa menampilkan kode JSON.','ckp-lightbox-note'));
 const statusValue=row.status??(row.verified===true?'Terverifikasi':null);
 if(statusValue!==null&&statusValue!==undefined){
  const tag=node('span',portalStatus(statusValue),'ckp-lightbox-tag');
  if(/pending|menunggu|diajukan|draft|belum/i.test(String(statusValue)))tag.classList.add('is-pending');
  if(/rejected|ditolak/i.test(String(statusValue)))tag.classList.add('is-rejected');
  body.append(tag);
 }
 const fields=Object.entries(row).filter(([key,val])=>portalAllowedKey(key)&&
  val!==undefined&&val!==null&&val!==''&&key!=='status'&&key!=='verified');
 const used=new Set();
 const addSection=(heading,keys)=>{
  const present=keys.filter(key=>fields.some(([field])=>field===key));
  if(!present.length)return;
  const section=node('section',null,'ckp-lightbox-section');
  section.append(node('h3',heading));const grid=node('div',null,'ckp-lightbox-grid');
  present.forEach(key=>{used.add(key);grid.append(portalField(key,row[key]));});
  section.append(grid);body.append(section);
 };
 if(module==='rt-rw'){
  addSection('Informasi permohonan',['id','subject','created_at','updated_at']);
  addSection('Data pemohon',['applicant_name','applicant_address','rt','rw']);
  addSection('Proses surat dan catatan',['rt_status','rw_status','approval_status','notes']);
 }else if(module==='boarding'){
  addSection('Informasi rumah kos',['id','name','address','rt','rw']);
  addSection('Data pengelola',['manager_name','manager_phone','owner_name','owner_phone']);
  addSection('Kapasitas dan pemeriksaan',['total_rooms','available_rooms','occupied_rooms','building_type','number_of_floors','verification_note','notes']);
 }
 const extras=fields.map(([key])=>key).filter(key=>!used.has(key));
 addSection(module==='rt-rw'||module==='boarding'?'Informasi tambahan':'Rincian lengkap',extras);
 if(!fields.length)body.append(node('p','Tidak ada detail tambahan untuk data ini.','ckp-lightbox-note'));
 portalReviewWithEvidence(row,module,body);
 dialog.append(body);backdrop.append(dialog);
 backdrop.addEventListener('click',event=>{if(event.target===backdrop)closePortalLightbox();});
 portalEscapeHandler=event=>{
  if(event.key==='Escape'){event.preventDefault();closePortalLightbox();}
  if(event.key==='Tab'&&portalLightbox){
   const all=[...portalLightbox.querySelectorAll('button:not([disabled]),input:not([disabled]),textarea:not([disabled]),select:not([disabled]),a[href]')];
   const first=all[0],last=all[all.length-1];
   if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
   else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
  }
 };
 document.addEventListener('keydown',portalEscapeHandler);
 document.body.append(backdrop);document.body.style.overflow='hidden';portalLightbox=backdrop;
 close.focus();
}

function makeTable(rows,limit=150){
 const scroll=node('div',null,'ckp-table-scroll'),table=node('table',null,'ckp-table');
 if(!rows.length){scroll.append(node('p','Tidak ada data untuk ditampilkan.','ckp-empty'));return scroll;}
 const objectRows=rows.filter(r=>r&&typeof r==='object'&&!Array.isArray(r));
 if(!objectRows.length){const list=node('ul');rows.forEach(r=>list.append(node('li',valueText(r))));scroll.append(list);return scroll;}
 const preferred=['id','name','employee_name','full_name','username','role','kind','title','user_name','owner_name','period','report_month','start_date','end_date','requested_days','work_date','status','active','reference_no','created_at'];
 const keys=[...new Set(objectRows.flatMap(r=>Object.keys(r)))].filter(key=>!/(password|hash|token|private|payload_json|photo_file|photo_base64|qr_file)/i.test(key));
 keys.sort((a,z)=>{const x=preferred.indexOf(a),y=preferred.indexOf(z);return (x<0?100:x)-(y<0?100:y);});
 const module=selected?.dataset.module||'';
 const preferredColumns=module==='rt-rw'
   ? ['id','applicant_name','subject','rt','rw','status','created_at']
   : module==='activity-history'
     ? ['id','category','status','created_at','published_at']
     : module==='boarding'
     ? ['name','address','rt','rw','manager_name','manager_phone','verified']
     : [];
 const columns=preferredColumns.length
   ? preferredColumns.filter(key=>keys.includes(key))
   : keys.slice(0,7);
 const tr=node('tr');for(const col of columns)tr.append(node('th',labelField(col)));
 tr.append(node('th','Detail'));
 table.append(node('thead'));table.tHead.append(tr);
 const body=node('tbody');
 objectRows.slice(0,limit).forEach(row=>{
   const line=node('tr');for(const key of columns){
     const activityStatus={masuk:'Menunggu konfirmasi',proses:'Dalam pemeriksaan',selesai:'Selesai',ditolak:'Ditolak',revisi:'Perlu perbaikan'};
     const value=module==='activity-history'&&key==='status'
       ? (row.published_at?'Terbit':activityStatus[row.status]??valueText(row.status))
       : valueText(row[key]);
     line.append(node('td',value));
   }
   const cell=node('td');const trigger=b('Lihat detail',()=>openPortalLightbox(row),'ckp-detail-open');
   trigger.setAttribute('aria-label','Lihat detail '+String(row.name||row.applicant_name||row.title||row.id||'data'));
   cell.append(trigger);line.append(cell);body.append(line);
 });table.append(body);scroll.append(table);
 if(rows.length>limit)scroll.append(node('p',`Menampilkan ${limit} dari ${rows.length} data yang diterima.`, 'ckp-hint'));
 return scroll;
}
function showActivityHistory(data){
 clear(workspace);
 exportRows=Array.isArray(data.items)?data.items:[];
 exportButton.hidden=!exportRows.length;
 workspace.append(makeTable(exportRows));
 const category=selected;
 let offset=0;
 const buttons=node('div',null,'ckp-inline-actions');
 function addPageControls(response){
   clear(buttons);
   const move=async newOffset=>{
     try{
       const page=await request('activity_mine','GET',null,{offset:String(newOffset)});
       if(selected!==category||!buttons.isConnected)return;
       offset=newOffset;
       exportRows=Array.isArray(page.items)?page.items:[];
       exportButton.hidden=!exportRows.length;
       workspace.replaceChild(makeTable(exportRows),workspace.firstChild);
       addPageControls(page);
     }catch(error){show(error.message,true);}
   };
   if(offset>0)buttons.append(b('Sebelumnya',()=>move(Math.max(0,offset-50))));
   if(Number.isInteger(response.next_offset))buttons.append(b('Berikutnya',()=>move(response.next_offset)));
 }
 workspace.append(buttons);
 addPageControls(data);
}
function showData(data){
 lastResponse=data;clear(workspace);exportRows=extractRows(data)||[];exportButton.hidden=!exportRows.length;
 if(selected?.dataset.module==='lpj'){
  const rows=exportRows; civicForm(rows);
  if(data.next_before_id)workspace.append(b('Muat laporan lebih lama',async()=>{try{const more=await request('civic_list','GET',null,{before_id:data.next_before_id});showData({...more,items:[...(rows||[]),...(more.items||[])]});}catch(e){show(e.message,true);}}));
  return;
 }
 const scalar=Object.entries(data).filter(([k,v])=>!['ok','message','error','role','roles','keys','defaults','overrides'].includes(k)&&v!==null&&['string','number','boolean'].includes(typeof v));
 if(scalar.length){const info=node('div',null,'ckp-metrics');for(const [key,value] of scalar.slice(0,8)){
   const box=node('div',null,'ckp-metric');box.append(node('small',labelField(key)),node('b',valueText(value)));info.append(box);
 }workspace.append(info);}
 const rows=extractRows(data);
 const arrayKeys=Object.keys(data).filter(key=>Array.isArray(data[key]) && !['roles','keys','defaults','overrides'].includes(key));
 if(arrayKeys.length){for(const key of arrayKeys){const group=data[key];workspace.append(node('h3',`${labelField(key)} (${group.length})`));workspace.append(makeTable(group));}}
 else if(data.user||data.employee||data.balance||data.summary){
   const summary={user:data.user,employee:data.employee,balance:data.balance,summary:data.summary};
   for(const [key,value] of Object.entries(summary))if(value){workspace.append(node('h3',labelField(key)));const pre=node('pre',JSON.stringify(value,null,2),'ckp-pre');workspace.append(pre);}
 }
 else workspace.append(node('p','Data modul berhasil dimuat. Tidak ada baris daftar pada respons ini.','ckp-hint'));
 for(const key of ['employee','balance','summary','config','scope','active_shift'])if(data[key] && typeof data[key]==='object'){
   const panel=node('details',null,'ckp-form-card');panel.append(node('summary',labelField(key)));panel.append(node('pre',JSON.stringify(data[key],null,2),'ckp-pre'));workspace.append(panel);
 }
 if(selected?.dataset.module==='report-ppsu')ppsuReportForm(rows);
 if(selected?.dataset.module==='report-monitor'&&permissions['reports:verify'])reviewActions(rows);
 if(selected?.dataset.module==='chat-staff')staffChatActions(rows);
 if(selected?.dataset.module==='chat-user')selfChatActions();
 if(selected?.dataset.module==='rt-rw'){
  rtRwForm(rows);
  if(data.next_before_id)workspace.append(b('Muat surat lebih lama',async()=>{try{const more=await request('rt_rw_list','GET',null,{before_id:data.next_before_id});showData({...more,items:[...(rows||[]),...(more.items||[])]});}catch(e){show(e.message,true);}}));
 }
 if(selected?.dataset.module==='pjlp-monitor')pjlpMonitorForm(data);
 if(selected?.dataset.module==='pjlp-leave-admin'||selected?.dataset.module==='pjlp-leave')pjlpPdfLinks(rows);
 if(selected?.dataset.module==='pjlp-attendance')pjlpAttendanceForm();
 if(selected?.dataset.module==='pppk-attendance'||selected?.dataset.module==='pppk-daily')pppkAttendanceForm();
 if(selected?.dataset.module==='pppk-performance')pppkPerformanceForm(rows);
 if(selected?.dataset.module==='pjlp-leave'){const generation=loadGeneration;leaveForm('pjlp');request('pjlp_list').then(x=>{if(generation===loadGeneration&&selected?.dataset.module==='pjlp-leave')pjlpPdfLinks(x.items||[]);}).catch(e=>{if(generation===loadGeneration)show(e.message,true);});}
 if(selected?.dataset.module==='pppk-leave')leaveForm('pppk');
 if(selected?.dataset.module==='pppk-leave-admin')pppkLeaveReview(rows);
 if(selected?.dataset.module==='pjlp-leave-admin'&&role==='admin'){
   const p=node('p','Gunakan Verifikasi Cuti untuk pemeriksaan resmi dan dokumen PDF.','ckp-hint');
   const link=node('a','Buka Verifikasi Cuti','ckp-btn');link.href=root.dataset.adminUrl+'?section=cuti';workspace.prepend(p,link);
 }
}
function goModule(id){
 const target=nav.find(n=>n.dataset.module===id&&!n.hidden);
 if(!target)return;
 const group=target.closest('[data-group]');
 if(group)group.open=true;
 selected=target;
 openSelected();
}
async function overviewPanel(){
 clear(workspace);
 const intro=node('div',null,'ckp-overview-intro');
 intro.append(node('h3',role==='admin'?'Pusat kendali Super Admin':'Dashboard layanan saya'));
 intro.append(node('p',role==='admin'?'Pilih pengelolaan akun, laporan, dan verifikasi. Tindakan tersimpan melalui API yang sama dengan aplikasi Android.':'Semua modul yang tersedia mengikuti peran dan hak akses akun Anda.','ckp-hint'));
 workspace.append(intro);
 const list=node('div',null,'ckp-overview-grid');
 const featured=role==='admin'
   ?[['account-admin','Kelola semua akun','Tambah, aktifkan, dan atur akun pegawai'],
     ['report-monitor','Pantau laporan','Laporan masuk dari website dan Android'],
     ['pjlp-monitor','Rekap PJLP','Absensi dan laporan harian pegawai'],
     ['pppk-performance','Kinerja PPPK','Laporan dan verifikasi bulanan'],
     ['chat-staff','Pesan warga','Inbox petugas yang ditunjuk'],
     ['role-access','Hak akses unit','Aktifkan fitur berdasarkan role']]
   :[['history','Riwayat saya','Pantau permohonan yang telah diajukan'],
     ['send-report','Buat laporan','Kirim laporan beserta dokumentasi'],
     ['pjlp-attendance','Absensi & tugas PJLP','Lihat jadwal dan laporan harian'],
     ['pppk-attendance','Absensi PPPK','Kehadiran dan shift pegawai'],
     ['pppk-performance','Kinerja bulanan','Laporan bulanan PPPK'],
     ['rt-rw','Surat RT/RW','Pengajuan dan status surat'],
     ['lpj','LPJ wilayah','Kelola LPJ sesuai jabatan'],
     ['events','Notifikasi','Informasi terbaru untuk akun Anda']];
 if(role!=='admin')featured.splice(2,0,...nav.filter(item=>item.dataset.module.startsWith('report-')&&!item.hidden).slice(0,3).map(item=>[item.dataset.module,item.textContent,'Form laporan sesuai akun dan hak akses']));
 for(const [id,label,detail] of featured){
   const item=nav.find(n=>n.dataset.module===id&&!n.hidden);
   if(!item)continue;
   const card=node('button',null,'ckp-overview-card');card.type='button';
   card.append(node('b',label),node('span',detail),node('small','Buka menu →'));
   card.addEventListener('click',()=>goModule(id));list.append(card);
 }
 if(role==='admin'){
   const leave=node('a',null,'ckp-overview-card');leave.href=root.dataset.adminUrl+'?section=cuti';
   leave.append(node('b','Verifikasi cuti'),node('span','Keputusan PJLP dan tahapan cuti PPPK'),node('small','Buka menu →'));list.append(leave);
 }
 if(!list.children.length){const p=node('p','Belum ada modul yang diaktifkan untuk akun ini.','ckp-hint');workspace.append(p);}
 else workspace.append(list);
 if(role==='admin'){
   const panel=node('section',null,'ckp-form-card');panel.append(node('h3','Laporan terbaru'));
   panel.append(node('p','Menampilkan entri terbaru dari layanan API, bukan seluruh histori tanpa batas.','ckp-hint'));
   workspace.append(panel);
   try{
     const data=await request('admin_reports');
     if(selected?.dataset.module!=='overview')return;
     const rows=extractRows(data)||[];
     panel.append(makeTable(rows.slice(0,6),6));
   }catch(e){panel.append(node('p','Pratinjau belum tersedia: '+e.message,'ckp-hint'));}
 }
}
function section(titleText){const s=node('section',null,'ckp-form-card');s.append(node('h3',titleText));workspace.append(s);return s;}
function field(form,label,type,name,props={}){
 const wrap=node('label',label,'ckp-field'),input=node(props.multiline?'textarea':'input');
 if(!props.multiline)input.type=type;input.name=name;
 for(const [key,value] of Object.entries(props))if(key!=='multiline'&&key!=='value')input.setAttribute(key,String(value));
 if(props.value!==undefined)input.value=props.value;
 wrap.append(input);form.append(wrap);return input;
}
function reportForm(forcedKind=''){clear(workspace);const allowed=['jumantik','kegiatan','fkdm','lmk','posyandu','pkk','kerja_bakti','ppsu'].filter(k=>permissions['report:'+k]&&!(role==='ppsu'&&k==='ppsu'));
 if(!allowed.length){workspace.append(node('p','Akun ini belum diberi izin membuat laporan. Hubungi Super Admin.','ckp-hint'));return;}
 const names={jumantik:'Jumantik',kegiatan:'Kegiatan',fkdm:'FKDM',lmk:'LMK',posyandu:'Posyandu',pkk:'Dasawisma / PKK',kerja_bakti:'Kerja Bakti',ppsu:'PPSU'};
 const requested=allowed.includes(forcedKind)?forcedKind:'';
 const s=section('Kirim laporan '+(requested?(names[requested]||requested):'baru'));s.append(node('p','Kolom dan foto mengikuti formulir Android serta disimpan melalui Mobile API yang sama.','ckp-hint'));
 const form=node('form',null,'ckp-form');const select=node('select');select.name='kind';for(const kind of allowed){const option=node('option',labelField(kind));option.value=kind;select.append(option);}
 if(requested){select.value=requested;select.disabled=true;}
 const identity=node('fieldset',null,'report-fieldset');
 identity.append(node('legend','Jenis dan lokasi'));
 const w=node('label','Jenis laporan','ckp-field');w.append(select);identity.append(w);
 field(identity,'Alamat / lokasi','text','address',{required:'',maxlength:'500'});
 field(identity,'Nomor kontak','tel','phone',{maxlength:'40'});
 const evidence=node('fieldset',null,'report-fieldset');
 evidence.append(node('legend','Uraian dan dokumentasi'));
 field(evidence,'Keterangan kegiatan','text','notes',{required:'',maxlength:'4000',multiline:true,rows:'4'});
 field(evidence,'Foto dokumentasi (JPG/PNG/WebP, maks. 4 MB)','file','photo',{required:'',accept:'image/jpeg,image/png,image/webp'});
 form.append(identity,evidence);
 const submit=node('button','Kirim laporan','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async event=>{event.preventDefault();if(!form.reportValidity())return;submit.disabled=true;hideMessage();try{const payload=new FormData(form);if(requested)payload.set('kind',requested);payload.set('photo',await cameraJpeg(payload.get('photo')));const data=await request('report','POST',payload);form.reset();if(requested)select.value=requested;show(`Laporan #${data.id??''} berhasil dikirim.`);}catch(e){show(e.message,true);}finally{submit.disabled=false;}});
 s.append(form);
}
function ppsuReportForm(rows){
 if(role!=='ppsu')return;
 const s=section('Form laporan kegiatan PPSU');
 s.append(node('p','Sesuai aplikasi Android: tanggal, nama dari akun, tim PPSU, uraian kegiatan, dan tiga foto wajib. Data disimpan pada tabel PPSU yang sama.','ckp-hint'));
 const f=node('form',null,'ckp-form');
 const current=new Date();const today=[current.getFullYear(),String(current.getMonth()+1).padStart(2,'0'),String(current.getDate()).padStart(2,'0')].join('-');
 field(f,'Hari dan tanggal kegiatan','date','work_date',{required:'',value:today,max:today,min:'2020-01-01'});
 const name=field(f,'Nama lengkap (sesuai akun)','text','employee_name',{value:root.dataset.userName||''});name.readOnly=true;
 choose(f,'Tim PPSU','team',[['Jalur','Jalur'],['Hilux','Hilux'],['Penataan','Penataan'],['Taman','Taman']]);
 field(f,'Uraian kegiatan','text','activity',{required:'',minlength:'5',maxlength:'3500',multiline:true,rows:'4'});
 const photos=[];
 for(let index=1;index<=3;index++){
  const pick=field(f,'Foto kegiatan '+index+' (wajib)','file','photo'+index,{required:'',accept:'image/jpeg,image/png,image/webp',capture:'environment'});
  const preview=node('small','Belum ada foto '+index+'.','ckp-hint');
  pick.parentElement.append(preview);
  pick.addEventListener('change',()=>{
    const file=pick.files?.[0];preview.textContent=file?'Dipilih: '+file.name.slice(0,90):'Belum ada foto '+index+'.';
  });photos.push(pick);
 }
 const submit=node('button','Kirim Laporan PPSU','ckp-btn ckp-btn-primary');submit.type='submit';f.append(submit);
 f.addEventListener('submit',async event=>{
  event.preventDefault();if(!f.reportValidity())return;
  if(!confirm('Kirim laporan PPSU beserta tiga foto ke sistem yang sama dengan aplikasi?'))return;
  submit.disabled=true;hideMessage();
  try{
   const values=new FormData(f);values.delete('employee_name');
   for(let i=0;i<3;i++)values.set('photo'+(i+1),await cameraJpeg(photos[i].files[0]));
   const result=await request('v211_ppsu_submit','POST',values);
   show('Laporan PPSU #'+String(result.id||'baru')+' berhasil dikirim.');
   f.reset();
   // Muat ulang data terbaru tanpa mengirim ulang POST.
   setTimeout(()=>{if(selected?.dataset.module==='report-ppsu')openSelected();},150);
  }catch(error){show('Laporan PPSU belum terkirim: '+error.message,true);}
  finally{submit.disabled=false;}
 });s.append(f);
 if(!Array.isArray(rows)||!rows.length)return;
 const gallery=section('Lihat kembali tiga foto laporan PPSU');
 gallery.append(node('p','Foto hanya dapat dibuka oleh pemilik laporan atau petugas yang berhak.','ckp-hint'));
 const actions=node('div',null,'ckp-tools');
 for(const report of rows.slice(0,15)){
  if(!Number.isInteger(Number(report.id))||Number(report.id)<1)continue;
  const group=node('div',null,'ckp-form-card');
  group.append(node('b','Laporan #'+report.id+' · '+String(report.team||'')+' · '+String(report.work_date||'')));
  const urls=node('div',null,'ckp-tools');
  for(let i=0;i<3;i++){
   const url=new URL(api,location.origin);url.searchParams.set('action','v211_ppsu_photo');
   url.searchParams.set('id',String(report.id));url.searchParams.set('index',String(i));
   const link=node('a','Foto '+(i+1),'ckp-btn');link.href=url.toString();link.target='_blank';link.rel='noopener';urls.append(link);
  }
  group.append(urls);actions.append(group);
 }
 gallery.append(actions);
}

function leaveForm(kind){
 const s=section(kind==='pjlp'?'Ajukan cuti PJLP':'Ajukan cuti PPPK');
 s.append(node('p','Pengajuan mengikuti saldo, kalender, dan tahapan persetujuan resmi pada server.','ckp-hint'));
 const form=node('form',null,'ckp-form');
 field(form,'Tanggal mulai','date','start_date',{required:''});field(form,'Tanggal selesai','date','end_date',{required:''});
 field(form,'Alasan cuti','text','reason',{required:'',maxlength:'1000',multiline:true,rows:'3'});
 if(true){field(form,'Alamat selama cuti','text','leave_address',{required:'',maxlength:'500'});field(form,'Telepon selama cuti','tel','phone',{required:'',maxlength:'40'});}
 const submit=node('button','Ajukan cuti','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async event=>{event.preventDefault();if(!confirm('Ajukan cuti sesuai tanggal dan data yang diisi?'))return;
   const values=Object.fromEntries(new FormData(form).entries());submit.disabled=true;
   try{const data=await request(kind==='pjlp'?'pjlp_apply':'pppk_staff_leave_apply','POST',values);show(`Pengajuan cuti diterima (ID ${data.id??'baru'}).`);await openSelected();}catch(e){show(e.message,true);}finally{submit.disabled=false;}
 });s.append(form);
}
function pppkLeaveReview(rows){if(!Array.isArray(rows)||!rows.length)return;
 const s=section('Tindakan pada pengajuan sesuai tahap pejabat');
 s.append(node('p','API memeriksa tahap persetujuan Admin → Atasan → Lurah. Menyetujui sebagai Admin bukan persetujuan akhir.','ckp-hint'));
 const form=node('form',null,'ckp-form');const sel=node('select');sel.name='id';
 rows.filter(x=>String(x.status||'').startsWith('pending_')).forEach(x=>{const opt=node('option',`#${x.id} · ${x.employee_name||x.user_id} · ${x.status}`);opt.value=x.id;sel.append(opt);});
 if(!sel.options.length){s.append(node('p','Tidak ada pengajuan yang menunggu.','ckp-hint'));return;}
 const label=node('label','Pengajuan','ckp-field');label.append(sel);form.append(label);
 const dec=node('select');dec.name='decision';[['approve','Setujui tahap saya'],['reject','Tolak']].forEach(([v,t])=>{const opt=node('option',t);opt.value=v;dec.append(opt);});
 const l=node('label','Keputusan','ckp-field');l.append(dec);form.append(l);
 field(form,'Catatan keputusan','text','note',{maxlength:'1000',multiline:true,rows:'2'});
 const button=node('button','Konfirmasi keputusan','ckp-btn ckp-btn-primary');button.type='submit';form.append(button);
 form.addEventListener('submit',async e=>{e.preventDefault();const v=Object.fromEntries(new FormData(form));if(!confirm(`Yakin ${v.decision==='approve'?'menyetujui':'menolak'} pengajuan #${v.id} pada tahap Anda?`))return;
   button.disabled=true;try{await request('pppk_staff_leave_review','POST',{id:Number(v.id),decision:v.decision,note:v.note});show('Keputusan tercatat.');await openSelected();}catch(err){show(err.message,true);}finally{button.disabled=false;}});s.append(form);
}
function reviewActions(rows){if(!Array.isArray(rows)||!rows.length)return;
 const s=section('Ubah status laporan / permohonan');
 const form=node('form',null,'ckp-form');const select=node('select');select.name='entry';
 rows.filter(r=>r.id&&['report','waris'].includes(r.kind)).forEach(r=>{const opt=node('option',`#${r.id} · ${r.title||r.name||''} · ${r.status||''}`);opt.value=`${r.kind}:${r.id}`;select.append(opt);});
 if(!select.options.length){s.remove();return;}
 const l=node('label','Pilih laporan','ckp-field');l.append(select);form.append(l);
 const status=node('select');status.name='status';for(const v of ['proses','revisi','selesai','ditolak']){const op=node('option',v);op.value=v;status.append(op);}
 const sl=node('label','Status baru','ckp-field');sl.append(status);form.append(sl);
 const submit=node('button','Simpan status','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();const [kind,id]=select.value.split(':');if(!confirm(`Ubah status ${kind} #${id} menjadi ${status.value}?`))return;
   submit.disabled=true;try{await request('status','POST',{kind,id:Number(id),status:status.value});show('Status diperbarui.');await openSelected();}catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
}
function staffChatActions(rows){if(!Array.isArray(rows)||!rows.length)return;
 const s=section('Balas chat warga');const form=node('form',null,'ckp-form');const sel=node('select');sel.name='user_id';
 rows.forEach(r=>{if(!r.user_id)return;const opt=node('option',`${r.name||r.user_id} · ${String(r.message||'').slice(0,70)}`);opt.value=r.user_id;sel.append(opt);});
 const l=node('label','Percakapan','ckp-field');l.append(sel);form.append(l);
 field(form,'Pesan balasan','text','message',{required:'',maxlength:'2500',multiline:true,rows:'3'});
 const submit=node('button','Kirim balasan','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();submit.disabled=true;try{await request('chat_reply','POST',Object.fromEntries(new FormData(form)));show('Balasan terkirim.');await openSelected();}catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
 if(role==='admin'){const l=node('a','Buka tampilan chat Super Admin','ckp-link');l.href=root.dataset.adminUrl+'?section=chat';s.append(l);}
}
function selfChatActions(){const s=section('Kirim pesan');const form=node('form',null,'ckp-form');field(form,'Pesan untuk petugas','text','message',{required:'',maxlength:'2500',multiline:true,rows:'3'});
 const submit=node('button','Kirim pesan','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();submit.disabled=true;try{await request('chat_send','POST',Object.fromEntries(new FormData(form)));show('Pesan terkirim.');await openSelected();}catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
}
function accountManager(data){
 showData(data);const s=section('Tambah akun baru · Semua Role');
 s.append(node('p','Akun baru langsung dapat digunakan pada website dan aplikasi. Tidak membuat tabel akun baru.','ckp-hint'));
 const form=node('form',null,'ckp-form ckp-form-grid');field(form,'Nama lengkap','text','name',{required:'',minlength:'3',maxlength:'120'});
 field(form,'Username unik (4–40 karakter)','text','username',{required:'',minlength:'4',maxlength:'40',pattern:'[A-Za-z0-9_.-]+'});
 field(form,'Password awal','password','password',{required:'',minlength:'5',maxlength:'128'});
 field(form,'Email petugas','email','email',{maxlength:'160'});
 field(form,'Nomor telepon','tel','phone',{maxlength:'40'});field(form,'RT','text','rt',{maxlength:'12'});field(form,'RW','text','rw',{maxlength:'12'});
 const sel=node('select');sel.name='role';sel.required=true;
 Object.entries(data.roles||{}).filter(([key])=>!['admin','warga'].includes(key)).forEach(([key,label])=>{const opt=node('option',label);opt.value=key;sel.append(opt);});
 const l=node('label','Role / jenis akun','ckp-field');l.append(sel);form.append(l);
 const submit=node('button','+ Tambah akun','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();if(!confirm('Buat akun baru menggunakan identitas dan role ini?'))return;
   submit.disabled=true;try{await request('accounts_create','POST',Object.fromEntries(new FormData(form)));show('Akun berhasil dibuat. Gunakan password awal hanya melalui saluran aman.');form.reset();await openSelected();}catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
 const allAccounts=(data.items||[]).filter(x=>x.role!=='admin');const rows=allAccounts.filter(x=>x.role!=='warga');const citizens=allAccounts.filter(x=>x.role==='warga');
 if(citizens.length){const citizen=section('Akun warga terdaftar ('+citizens.length+')');citizen.append(node('p','Akun warga dapat diubah menjadi petugas melalui formulir Ubah Role di bawah. Username, password dan riwayat tetap sama.','ckp-hint'));citizen.append(makeTable(citizens));}
 const rolePanel=section('Ubah Role Akun Warga / Petugas');
 rolePanel.append(node('p','Pilih akun yang sudah ada. Sesi lama dicabut; menu mengikuti role baru setelah login ulang.','ckp-hint'));
 const rf=node('form',null,'ckp-form ckp-form-grid');
 const accountSelect=choose(rf,'Akun yang akan diubah','id',allAccounts.map(a=>[a.id,a.name+' · @'+a.username+' · '+a.role]));
 const roleSelect=choose(rf,'Role baru','role',Object.entries(data.roles||{}).filter(([k])=>k!=='admin'));
 const rtInput=field(rf,'RT (sesuai wilayah)','text','rt',{maxlength:'3'});
 const rwInput=field(rf,'RW (sesuai wilayah)','text','rw',{maxlength:'3'});
 const coordInput=field(rf,'Koordinator Jumantik (khusus Jumantik)','text','jumantik_coordinator',{maxlength:'120'});
 const picked=()=>allAccounts.find(a=>String(a.id)===String(accountSelect.value));
 const sync=()=>{const a=picked();if(!a)return;roleSelect.value=a.role;rtInput.value=a.rt||'';rwInput.value=a.rw||'';coordInput.value=a.jumantik_coordinator||'';};
 accountSelect.addEventListener('change',sync);sync();
 const saveRole=node('button','Simpan perubahan role','ckp-btn ckp-btn-primary');saveRole.type='submit';saveRole.disabled=!allAccounts.length;rf.append(saveRole);
 rf.addEventListener('submit',async e=>{e.preventDefault();const a=picked();if(!a||roleSelect.value===a.role){show('Pilih role baru yang berbeda.',true);return;}
  const roleNew=roleSelect.value;
  if(!confirm('Ubah role '+a.name+' dari '+a.role+' menjadi '+roleNew+'? Sesi lama akan dicabut.'))return;
  saveRole.disabled=true;try{await request('accounts_role_update','POST',{id:a.id,expected_role:a.role,role:roleNew,rt:rtInput.value.trim(),rw:rwInput.value.trim(),jumantik_coordinator:coordInput.value.trim()});await openSelected();show('Role berhasil diubah. Akun dapat login kembali dengan menu baru.');}catch(err){show(err.message,true);}finally{saveRole.disabled=false;}
 });rolePanel.append(rf);
 const manage=section('Kelola akun petugas yang sudah terdaftar');
 if(!rows.length){manage.append(node('p','Belum ada akun.'));return;}
 const picker=node('select');rows.forEach(item=>{const op=node('option',`${item.name} · @${item.username} · ${item.role} · ${item.active?'Aktif':'Nonaktif'}`);op.value=item.id;picker.append(op);});
 const wrapper=node('label','Pilih akun','ckp-field');wrapper.append(picker);manage.append(wrapper);
 const tools=node('div',null,'ckp-tools');
 tools.append(b('Aktifkan / nonaktifkan',async()=>{const account=rows.find(x=>x.id===picker.value);if(!account||!confirm(`${account.active?'Nonaktifkan':'Aktifkan'} ${account.name}?`))return;
  try{await request('accounts_status_update','POST',{id:account.id,active:!account.active});show('Status akun berhasil diperbarui.');await openSelected();}catch(err){show(err.message,true);}}));
 tools.append(b('Reset password',async()=>{const account=rows.find(x=>x.id===picker.value);if(!account)return;const pass=prompt(`Password baru ${account.name} (minimal 5 karakter):`);
  if(!pass)return;if(pass.length<5){show('Minimal 5 karakter.',true);return;}if(!confirm('Reset password dan cabut sesi perangkat akun ini?'))return;
  try{await request('accounts_password_reset','POST',{id:account.id,new_password:pass});show('Password berhasil direset.');}catch(err){show(err.message,true);}}));
 tools.append(b('Atur email',async()=>{const account=rows.find(x=>x.id===picker.value);if(!account)return;const email=prompt('Alamat email baru:',account.email||'');
  if(!email||!confirm(`Ubah email ${account.name}?`))return;try{await request('accounts_email_update','POST',{id:account.id,email});show('Email berhasil diperbarui.');await openSelected();}catch(err){show(err.message,true);}}));
 tools.append(b('Hapus akun petugas permanen',async()=>{const account=rows.find(x=>x.id===picker.value);if(!account)return;
  const entered=prompt('Tindakan ini permanen dan akan memutus akses akun. Untuk konfirmasi, ketik username persis: '+account.username);
  if(entered!==account.username){show('Konfirmasi username tidak cocok. Akun tidak dihapus.',true);return;}
  if(!confirm('Hapus permanen akun '+account.name+'? Riwayat laporan tetap tersimpan.'))return;
  try{await request('accounts_delete','POST',{id:account.id,confirm_username:entered});await openSelected();show('Akun petugas dihapus. Riwayat laporan tidak dihapus.');}
  catch(err){show(err.message,true);}
 },'ckp-btn ckp-btn-danger'));
 manage.append(tools);
}
function rolesManager(data){showData(data);const link=node('a','Buka panel Hak Akses Super Admin','ckp-btn ckp-btn-primary');link.href=root.dataset.adminUrl+'?section=akses';workspace.prepend(link);
 workspace.append(node('p','Perubahan izin disimpan di mobile_role_permissions dan langsung berlaku untuk API website dan Android.','ckp-hint'));
}
function choose(form,label,name,choices){const wrap=node('label',label,'ckp-field');const select=node('select');select.name=name;for(const [value,text] of choices){const opt=node('option',text);opt.value=value;select.append(opt);}wrap.append(select);form.append(wrap);return select;}
function gps(){return new Promise((resolve,reject)=>{
 if(!navigator.geolocation){reject(new Error('Browser ini tidak mendukung lokasi GPS.'));return;}
 navigator.geolocation.getCurrentPosition(p=>{if(p.coords.accuracy>100){reject(new Error('Akurasi lokasi lebih dari 100 meter. Aktifkan GPS presisi.'));return;}
 resolve({latitude:p.coords.latitude,longitude:p.coords.longitude,accuracy_m:p.coords.accuracy});},
 e=>reject(new Error('GPS tidak dapat dibaca: '+e.message)),{enableHighAccuracy:true,timeout:18000,maximumAge:0});
});}
async function cameraJpeg(file){if(!file||!file.type.startsWith('image/'))throw new Error('Pilih foto dari kamera atau galeri.');
 const url=URL.createObjectURL(file);
 try {const img=await new Promise((resolve,reject)=>{const i=new Image();i.onload=()=>resolve(i);i.onerror=()=>reject(new Error('Foto tidak dapat dibaca.'));i.src=url;});
 const scale=Math.min(1,1280/Math.max(img.naturalWidth,img.naturalHeight));const canvas=document.createElement('canvas');
 canvas.width=Math.max(1,Math.round(img.naturalWidth*scale));canvas.height=Math.max(1,Math.round(img.naturalHeight*scale));
 const ctx=canvas.getContext('2d');ctx.drawImage(img,0,0,canvas.width,canvas.height);
 const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.73));if(!blob||blob.size>1500000)throw new Error('Ukuran foto terlalu besar, pilih foto lebih kecil.');
 return new File([blob],'bukti-cikoko.jpg',{type:'image/jpeg'});
 }finally{URL.revokeObjectURL(url);}}
async function photoBase64(file){const image=await cameraJpeg(file);const bytes=new Uint8Array(await image.arrayBuffer());let binary='';for(let pos=0;pos<bytes.length;pos+=32768)binary+=String.fromCharCode(...bytes.subarray(pos,pos+32768));return btoa(binary);}
function photoInput(form){const file=field(form,'Foto kegiatan / selfie baru','file','photo',{required:'',accept:'image/jpeg,image/png,image/webp',capture:'environment'});return file;}
function pjlpAttendanceForm(){
 const s=section('Absen PJLP · GPS dan foto');s.append(node('p','Gunakan HTTPS dan izinkan lokasi presisi. Validasi kantor, shift, dan foto dilakukan server.','ckp-hint'));
 const form=node('form',null,'ckp-form');choose(form,'Aksi','type',[['checkin','Masuk'],['checkout','Pulang']]);choose(form,'Shift (saat masuk)','shift',[['pagi','Pagi'],['siang','Siang'],['malam','Malam']]);const file=photoInput(form);
 const submit=node('button','Catat absensi','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();submit.disabled=true;try{const loc=await gps(),img=await cameraJpeg(file.files[0]);const data=new FormData(form);
 data.set('latitude',loc.latitude);data.set('longitude',loc.longitude);data.set('accuracy_m',loc.accuracy_m);data.set('photo',img);
 await request('pjlp_attendance_submit','POST',data);show('Absensi PJLP berhasil tersimpan.');await openSelected();}catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
 const r=section('Foto laporan harian PJLP · 0%, 50%, 100%');
 r.append(node('p','Formulir laporan dibuka di server sebelum foto dikirim. Urutan tahap dikunci oleh server.','ckp-hint'));
 const f=node('form',null,'ckp-form');choose(f,'Jenis kegiatan','report_type',[['rutin','Tugas rutin'],['dinas_luar','Dinas luar']]);
 choose(f,'Tahap foto','progress',[['0','0% (sebelum)'],['50','50% (proses)'],['100','100% (selesai)']]);
 field(f,'Keterangan tugas','text','description',{required:'',maxlength:'1600',multiline:true,rows:'3'});
 const evidence=photoInput(f),send=node('button','Simpan bukti pekerjaan','ckp-btn ckp-btn-primary');send.type='submit';f.append(send);
 f.addEventListener('submit',async e=>{e.preventDefault();send.disabled=true;try{
 const values=Object.fromEntries(new FormData(f)),loc=await gps(),img=await cameraJpeg(evidence.files[0]);
 const opened=await request('pjlp_daily_report_open','POST',{report_type:values.report_type,progress:Number(values.progress)});
 const date=opened.report?.work_date;if(!date)throw new Error('Tanggal shift tidak tersedia dari server.');
 const data=new FormData();for(const [k,v] of Object.entries(values))if(k!=='photo')data.set(k,v);
 data.set('date',date);data.set('latitude',loc.latitude);data.set('longitude',loc.longitude);data.set('accuracy_m',loc.accuracy_m);data.set('photo',img);
 await request('pjlp_daily_report_submit','POST',data);show('Foto tahap pekerjaan berhasil tersimpan.');await openSelected();
 }catch(err){show(err.message,true);}finally{send.disabled=false;}});r.append(f);
}
function pppkAttendanceForm(){
 const s=section('Absensi PPPK · GPS dan kamera');
 s.append(node('p','Kehadiran PPPK disimpan di tabel terpisah dari PJLP. Lokasi dan foto diverifikasi oleh API.','ckp-hint'));
 const form=node('form',null,'ckp-form');choose(form,'Jenis absen','type',[['checkin','Absen masuk'],['checkout','Absen pulang']]);
 choose(form,'Shift','shift',[['pagi','Pagi'],['siang','Siang'],['malam','Malam']]);
 choose(form,'Tipe pekerjaan','report_type',[['rutin','Rutin / kantor'],['dinas_luar','Dinas luar']]);
 field(form,'Keterangan (wajib untuk dinas luar)','text','notes',{maxlength:'1000',multiline:true,rows:'2'});const file=photoInput(form);
 const submit=node('button','Kirim kehadiran','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);
 form.addEventListener('submit',async e=>{e.preventDefault();submit.disabled=true;try{const v=Object.fromEntries(new FormData(form));delete v.photo;
 Object.assign(v,await gps());v.photo_base64=await photoBase64(file.files[0]);await request('pppk_staff_punch','POST',v);show('Kehadiran PPPK tersimpan.');await openSelected();
 }catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
 const r=section('Laporan harian PPPK · 0%, 50%, 100%');const f=node('form',null,'ckp-form');
 choose(f,'Tahap','stage',[['0','0%'],['50','50%'],['100','100%']]);field(f,'Deskripsi pekerjaan','text','description',{required:'',minlength:'5',maxlength:'1200',multiline:true,rows:'3'});
 const photo=photoInput(f),send=node('button','Kirim foto dan laporan','ckp-btn ckp-btn-primary');send.type='submit';f.append(send);
 f.addEventListener('submit',async e=>{e.preventDefault();send.disabled=true;try{const v=Object.fromEntries(new FormData(f));v.stage=Number(v.stage);delete v.photo;
 v.photo_base64=await photoBase64(photo.files[0]);await request('pppk_staff_report','POST',v);show('Tahap laporan PPPK berhasil dikirim.');await openSelected();
 }catch(err){show(err.message,true);}finally{send.disabled=false;}});r.append(f);
}
const pppkIndicatorLabels={
 'Operator Layanan Administrasi':[
  'Laporan hasil peninjauan lapangan terkait laporan/pengaduan masyarakat dalam mendukung pekerjaan yang perlu segera ditindaklanjuti karena mengganggu kepentingan publik/masyarakat',
  'Dokumen administrasi aktivitas/pekerjaan PPSU di tingkat Kelurahan',
  'Dokumen basis data yang diperlukan dalam percepatan proses pengelolaan administrasi kelurahan yang berorientasi pada pelayanan masyarakat',
  'Laporan pelaksanaan tugas-tugas kedinasan lainnya yang diberikan oleh pimpinan'
 ],
 'Operator Layanan Umum':[
  'Laporan penanganan prasarana dan sarana jalan/gang',
  'Laporan penanganan prasarana dan sarana saluran',
  'Laporan penanganan prasarana dan sarana taman',
  'Laporan penanganan prasarana dan sarana kebersihan',
  'Laporan pelaksanaan tugas-tugas kedinasan lainnya yang diberikan oleh pimpinan'
 ]
};
function pppkPerformanceForm(rows){
 const s=section(role==='pppk'?'Isi kinerja bulanan PPPK':'Verifikasi laporan kinerja PPPK');
 if(role!=='pppk'){
   const pending=(rows||[]).filter(r=>r.status==='pending_admin');if(!pending.length){s.append(node('p','Tidak ada laporan menunggu Admin.','ckp-hint'));return;}
   const form=node('form',null,'ckp-form');choose(form,'Laporan','id',pending.map(r=>[String(r.id),`#${r.id} · ${r.employee_name} · ${r.report_month}`]));
   choose(form,'Keputusan','decision',[['approved','Setujui'],['rejected','Tolak']]);field(form,'Catatan keputusan','text','note',{maxlength:'1000',multiline:true,rows:'2'});
   const btn=node('button','Konfirmasi hasil pemeriksaan','ckp-btn ckp-btn-primary');btn.type='submit';form.append(btn);
   form.addEventListener('submit',async e=>{e.preventDefault();const v=Object.fromEntries(new FormData(form));if(!confirm(`Putuskan laporan #${v.id} sebagai ${v.decision}?`))return;
      btn.disabled=true;try{await request('pppk_review','POST',{id:Number(v.id),decision:v.decision,note:v.note});show('Keputusan kinerja disimpan.');await openSelected();}catch(err){show(err.message,true);}finally{btn.disabled=false;}});s.append(form);return;
 }
 s.append(node('p','Simpan draft terlebih dahulu, unggah bukti foto periode 1/2, kemudian kirim untuk verifikasi Admin.','ckp-hint'));
 const form=node('form',null,'ckp-form');field(form,'Periode bulan','month','month',{required:'',value:safeDate()});field(form,'Nama pegawai','text','name',{required:'',maxlength:'160',value:root.dataset.userName||''});
 field(form,'NIP PPPK','text','nip',{maxlength:'50'});
 const jabatan=choose(form,'Jabatan','jabatan',[['Operator Layanan Administrasi','Operator Layanan Administrasi (4 indikator)'],['Operator Layanan Umum','Operator Layanan Umum (5 indikator)']]);
 const indicators=node('div',null,'ckp-indicators');form.append(indicators);
 function indicatorInputs(){clear(indicators);const count=jabatan.value==='Operator Layanan Umum'?5:4;
 for(let i=1;i<=count;i++){const area=node('div',null,'ckp-indicator');area.append(node('b',`Kegiatan ${i} / ${count}`),node('p',pppkIndicatorLabels[jabatan.value]?.[i-1]||'Indikator '+i,'ckp-hint'));field(area,'Keterangan / hasil kegiatan periode 1','text',`i${i}p1`,{required:'',multiline:true,rows:'2',maxlength:'700'});const p1=field(area,'Foto periode 1 (opsional saat simpan draf)','file',`photo_i${i}p1`,{accept:'image/jpeg,image/png,image/webp'});p1.dataset.pppkSection=String(i);p1.dataset.pppkPeriod='1';field(area,'Keterangan / hasil kegiatan periode 2','text',`i${i}p2`,{required:'',multiline:true,rows:'2',maxlength:'700'});const p2=field(area,'Foto periode 2 (opsional saat simpan draf)','file',`photo_i${i}p2`,{accept:'image/jpeg,image/png,image/webp'});p2.dataset.pppkSection=String(i);p2.dataset.pppkPeriod='2';indicators.append(area);}}
 jabatan.addEventListener('change',indicatorInputs);indicatorInputs();
 const submit=node('button','Simpan draft kinerja','ckp-btn ckp-btn-primary');submit.type='submit';form.append(submit);let draftId=null;
 form.addEventListener('submit',async e=>{e.preventDefault();submit.disabled=true;try{const values=Object.fromEntries(new FormData(form)),count=jabatan.value==='Operator Layanan Umum'?5:4;
 const sections=Array.from({length:count},(_,i)=>({period1:values[`i${i+1}p1`],period2:values[`i${i+1}p2`]}));
 const result=await request('pppk_save','POST',{month:values.month,name:values.name,nip:values.nip,jabatan:values.jabatan,sections});
 draftId=result.id;
 // Auto-fill both follow-up forms to prevent attaching photos to an older report.
 const photoId=photoForm.querySelector('[name=id]');if(photoId)photoId.value=String(draftId);
 const sendId=sendForm.querySelector('[name=id]');if(sendId){
  if(sendId.tagName==='SELECT'){const option=node('option','Draft baru #'+draftId);option.value=String(draftId);sendId.append(option);}
  sendId.value=String(draftId);
 }
 let uploaded=0;
 for(const photo of form.querySelectorAll('input[type=file][data-pppk-section]')){
  if(!photo.files?.[0])continue;
  try{await request('pppk_upload','POST',{id:Number(draftId),section:Number(photo.dataset.pppkSection),period:Number(photo.dataset.pppkPeriod),image_base64:await photoBase64(photo.files[0])});uploaded++;}
  catch(photoError){throw new Error('Draf #'+draftId+' sudah tersimpan, tetapi foto kegiatan '+photo.dataset.pppkSection+' periode '+photo.dataset.pppkPeriod+' gagal: '+photoError.message+'. Anda dapat mengunggah ulang pada formulir di bawah.');}
 }
 show('Draft kinerja #'+draftId+' berhasil disimpan. '+uploaded+' foto berhasil diunggah. Periksa sebelum dikirim.');
 }catch(err){show(err.message,true);}finally{submit.disabled=false;}});s.append(form);
 const photoForm=node('form',null,'ckp-form');photoForm.append(node('h3','Unggah foto untuk draft kinerja'));
 field(photoForm,'ID draft yang sudah disimpan','number','id',{required:'',min:'1'});
 choose(photoForm,'Indikator','section',Array.from({length:5},(_,i)=>[String(i+1),'Indikator '+(i+1)]));
 choose(photoForm,'Periode','period',[['1','Periode 1'],['2','Periode 2']]);const f=photoInput(photoForm);
 const up=node('button','Unggah foto indikator','ckp-btn');up.type='submit';photoForm.append(up);
 photoForm.addEventListener('submit',async e=>{e.preventDefault();up.disabled=true;try{const v=Object.fromEntries(new FormData(photoForm));
 await request('pppk_upload','POST',{id:Number(v.id||draftId),section:Number(v.section),period:Number(v.period),image_base64:await photoBase64(f.files[0])});show('Foto indikator berhasil disimpan.');}catch(err){show(err.message,true);}finally{up.disabled=false;}});s.append(photoForm);
 const sendForm=node('form',null,'ckp-form');sendForm.append(node('h3','Kirim laporan untuk persetujuan Admin'));
 const options=(rows||[]).filter(r=>['draft','rejected'].includes(r.status)).map(r=>[String(r.id),`#${r.id} · ${r.report_month} · ${r.status}`]);
 if(options.length)choose(sendForm,'Pilih draft','id',options);else field(sendForm,'ID draft','number','id',{required:'',min:'1'});
 const send=node('button','Kirim laporan bulanan','ckp-btn ckp-btn-primary');send.type='submit';sendForm.append(send);
 sendForm.addEventListener('submit',async e=>{e.preventDefault();const v=Object.fromEntries(new FormData(sendForm));const id=Number(v.id||draftId);
 if(!Number.isInteger(id)||id<1||!confirm('Kirim laporan kinerja ini untuk verifikasi Admin? Draft akan terkunci.'))return;
 send.disabled=true;try{await request('pppk_submit','POST',{id});show('Laporan kinerja terkirim ke Admin.');await openSelected();}catch(err){show(err.message,true);}finally{send.disabled=false;}});s.append(sendForm);
}

function docLink(action,id,titleText){const url=new URL(api,location.origin);url.searchParams.set('action',action);url.searchParams.set('id',String(id));const a=node('a',titleText,'ckp-btn');a.href=url;a.target='_blank';a.rel='noopener';return a;}
function rtRwForm(rows){
 if(role==='warga'){
  const s=section('Ajukan Surat Pengantar RT/RW');s.append(node('p','Data RT/RW berasal dari akun warga. Formulir diteruskan ke workflow resmi RT → RW.','ckp-hint'));
  const f=node('form',null,'ckp-form ckp-form-grid');const columns=[['nama','Nama lengkap','text'],['tempat_lahir','Tempat lahir','text'],['tanggal_lahir','Tanggal lahir','date'],['no_ktp_kk','No KTP/KK','text'],['agama','Agama','text'],['kewarganegaraan','Kewarganegaraan','text'],['pendidikan','Pendidikan','text'],['jenis_kelamin','Jenis kelamin','text'],['status','Status perkawinan','text'],['pekerjaan','Pekerjaan','text'],['alamat','Alamat','text'],['maksud_keperluan','Maksud/keperluan','text']];
  for(const [key,titleText,type] of columns)field(f,titleText,type,key,{required:'',maxlength:'900'});
  const btn=node('button','Ajukan Surat Pengantar','ckp-btn ckp-btn-primary');btn.type='submit';f.append(btn);
  f.addEventListener('submit',async e=>{e.preventDefault();const data=Object.fromEntries(new FormData(f));if(!confirm('Kirim surat pengantar ke ketua RT?'))return;
   btn.disabled=true;try{await request('rt_rw_submit','POST',{form:data});show('Permohonan surat dikirim ke RT.');await openSelected();}catch(err){show(err.message,true);}finally{btn.disabled=false;}});s.append(f);
 }
 if(role==='rt'||role==='rw'){
  const panel=section('TTD dan stempel petugas RT/RW');const sf=node('form',null,'ckp-form');
  field(sf,'Password akun','password','password',{required:''});
  for(const [key,label] of [['signature','Foto tanda tangan'],['stamp','Foto stempel']]){
   const l=node('label',label),input=node('input');input.type='file';input.name=key;input.accept='image/jpeg,image/png';input.required=true;l.append(input);sf.append(l);
  }
  const signerInfo=node('p','Memeriksa status TTD dan stempel…','ckp-hint');panel.append(signerInfo);
  const checkSigner=async()=>{try{const x=await request('rt_rw_signer_status');
   signerInfo.textContent=x.ready?'TTD dan stempel sudah tersimpan untuk persetujuan LPJ. Unggah lagi hanya untuk mengganti.':'TTD atau stempel belum lengkap. Lengkapi keduanya sebelum menyetujui LPJ.';
  }catch(e){signerInfo.textContent='Status belum terbaca. '+e.message;}};
  checkSigner();
  const save=node('button','Simpan TTD & stempel','ckp-btn');save.type='submit';sf.append(save);panel.append(sf);
  sf.addEventListener('submit',async e=>{e.preventDefault();save.disabled=true;try{await request('rt_rw_signer_upload','POST',new FormData(sf));sf.reset();await checkSigner();show('TTD dan stempel tersimpan.');}catch(err){show(err.message,true);}finally{save.disabled=false;}});
  const review=(rows||[]).filter(x=>x.status===(role==='rt'?'menunggu_rt':'menunggu_rw'));
  if(!review.length)return;const s=section('Keputusan surat pada wilayah dan tahap Anda');const f=node('form',null,'ckp-form');
  choose(f,'Pilih surat','id',review.map(x=>[String(x.id),`#${x.id} · ${x.applicant_name||x.name||'Pemohon'}`]));
  choose(f,'Keputusan','decision',[['approve','Setujui'],['reject','Tolak']]);
  field(f,'Password akun untuk konfirmasi','password','current_password',{required:''});field(f,'Catatan','text','note',{maxlength:'1000',multiline:true,rows:'2'});
  const btn=node('button','Konfirmasi keputusan','ckp-btn ckp-btn-primary');btn.type='submit';f.append(btn);
  f.addEventListener('submit',async e=>{e.preventDefault();const v=Object.fromEntries(new FormData(f));if(!confirm('Tetapkan keputusan resmi untuk surat #'+v.id+'?'))return;
   btn.disabled=true;try{await request('rt_rw_decide','POST',{...v,id:Number(v.id)});show('Keputusan surat tercatat.');await openSelected();}catch(err){show(err.message,true);}finally{btn.disabled=false;}});s.append(f);
 }
}
function lpjSummary(opening,income,entries){
 const spent=entries.reduce((n,e)=>n+Number(e.amount),0);
 return {spent,closing:Number(opening)+Number(income)-spent};
}
function lpjTitle(r){
 const names={lpj_rt:'LPJ RT '+r.rt,lpj_rw:'LPJ RW',lpj_lmk_a:'LMK A',lpj_lmk_b:'LMK B'};
 const stages={menunggu_ketua:'Menunggu ketua',menunggu_bendahara:'Menunggu bendahara',menunggu_kelurahan:r.kind.startsWith('lpj_lmk')?'Menunggu Lurah':'Menunggu Kasipem',menunggu_lmk:'Menunggu LMK',dikembalikan:'Perlu revisi',selesai:'Selesai'};
 return [names[r.kind]||r.kind,'RW '+r.rw,r.period,stages[r.status]||r.status].join(' · ');
}
function civicEditor(doc=null){
 const kind=doc?.kind||({rt:'lpj_rt',rw:'lpj_rw',bendahara_rt:'lpj_rt',bendahara_rw:'lpj_rw',lmk:'lpj_lmk_a'})[role];
 if(!kind||doc&&doc.can_edit!==true)return;
 const old=workspace.querySelector('[data-lpj-edit]');
 if(doc&&old){if(!confirm('Tutup formulir revisi sebelumnya? Simpan draf dahulu jika masih diperlukan.'))return;old.remove();}
 const panel=section(doc?'Revisi LPJ #'+doc.id:'LPJ '+(role==='lmk'?'LMK':kind==='lpj_rt'?'RT':'RW'));
 if(doc)panel.dataset.lpjEdit='1';
 const hint=t=>node('p',t,'ckp-hint');
 panel.append(hint(doc?'Revisi mengulang persetujuan. Riwayat sebelumnya tetap tersimpan.':role==='lmk'?'LMK → Lurah':'Ketua → Bendahara → Kasipem'));
 const f=node('form',null,'ckp-form'), p=doc?.payload||{};
 panel.append(f);
 const variant=role==='lmk'&&!doc?choose(f,'Format','kind',[['lpj_lmk_a','LMK A'],['lpj_lmk_b','LMK B']]):null;
 const period=field(f,'Bulan laporan','month','period',{required:'',min:'2000-01',max:'2099-12',value:doc?.period||safeDate()});
 const note=hint('Memeriksa wilayah…');f.append(note);
 const cash=(parent,title,key,value)=>field(parent,title,'number',key,{required:'',min:'0',max:'999999999999',step:'1',inputmode:'numeric',value:String(value??0)});
 const opening=cash(f,'Saldo awal (Rp)','opening',p.opening);
 const income=cash(f,'Penerimaan bulan ini (Rp)','income',p.income);
 const container=node('div'),summary=node('div',null,'ckp-metrics'),feedback=hint('');
 summary.setAttribute('aria-live','polite');
 const money=n=>'Rp '+n.toLocaleString('id-ID');
 const entries=()=>[...container.children].map(w=>({activity:w.querySelector('[name=activity]').value.trim(),amount:Number(w.querySelector('[name=amount]').value),notes:w.querySelector('[name=notes]').value.trim()}));
 const btn=node('button',doc?'Kirim ulang revisi':'Kirim LPJ','ckp-btn ckp-btn-primary');btn.type='submit';
 function render(){
  const {spent,closing}=lpjSummary(opening.value,income.value,entries());summary.replaceChildren();
  for(const [label,val] of [['Dana tersedia',spent+closing],['Pengeluaran',spent],['Saldo akhir',closing]]){
   const box=node('div',null,'ckp-metric');box.append(node('small',label),node('b',money(val)));if(val<0)box.style.color='#ad182b';summary.append(box);
  }
  feedback.textContent=closing<0?'Pengeluaran melebihi dana sebesar '+money(-closing):container.children.length+' dari 60 rincian';
  return closing;
 }
 function add(e={}){
  if(container.children.length>=60)return show('Maksimal 60 rincian.',true);
  const w=node('div');w.style.cssText='display:grid;gap:10px;padding:14px;margin:10px 0;background:#f1f8f6;border-radius:14px;min-width:0';
  field(w,'Nama kegiatan','text','activity',{required:'',minlength:3,maxlength:180,value:e.activity||''});
  cash(w,'Pengeluaran (Rp)','amount',e.amount);
  field(w,'Keterangan','text','notes',{maxlength:500,value:e.notes||''});
  w.append(b('Hapus rincian',()=>{if(confirm('Hapus baris ini?')){w.remove();render();}}));container.append(w);render();
 }
 f.append(container,b('+ Tambah pengeluaran',()=>add()),summary,feedback);
 for(const e of p.entries||[])add(e);
 f.addEventListener('input',render);render();
 let seq=0,key='',prior=null,filled=null,busy=false;
 const info=hint('Draf hanya tersimpan pada tab ini sampai tab ditutup. PIN dan tanda tangan tidak disimpan dalam draf.');
 const save=b('Simpan draf',()=>{try{
  sessionStorage.setItem(key,JSON.stringify({opening:opening.value,income:income.value,entries:entries(),period:period.value,kind:variant?.value||kind,version:doc?.version}));
  info.textContent='Draf tersimpan di tab ini. Belum dikirim ke kelurahan.';restore.disabled=false;
 }catch{info.textContent='Browser tidak dapat menyimpan draf.'}});
 const restore=b('Buka draf',()=>{try{
  const v=JSON.parse(sessionStorage.getItem(key));
  if(!v||v.period!==period.value||v.version!==doc?.version||v.kind!==(variant?.value||kind))return show('Draf berbeda periode atau versi.',true);
  if(!confirm('Ganti isian dengan draf yang disimpan?'))return;
  opening.value=prior??v.opening;income.value=v.income;container.replaceChildren();v.entries.forEach(add);render();
 }catch{show('Draf tidak terbaca.',true);}});
 const tools=node('div',null,'ckp-tools');tools.append(save,restore);
 if(doc)tools.append(b('Tutup revisi',()=>panel.remove()));
 f.append(info,tools,btn);
 async function lookup(){
  const id=++seq;key='';btn.disabled=save.disabled=restore.disabled=true;
  if(filled!==null&&opening.value===String(filled))opening.value=String(p.opening??0);
  prior=filled=null;opening.readOnly=false;render();note.textContent='Memeriksa periode…';
  if(!period.value){note.textContent='Pilih bulan laporan.';return;}
  try{
   const x=await request('civic_catalog','GET',null,{period:period.value});
   if(id!==seq)return;btn.disabled=busy;
   const area=(kind==='lpj_rt'?'RT '+(x.scope.rt||'—')+' · ':'')+'RW '+(x.scope.rw||'—');
   prior=Number.isSafeInteger(x.previous_closing)?x.previous_closing:null;
   note.textContent=area+(role==='lmk'?'':prior===null?' · Isi saldo awal sesuai pembukuan.':' · Saldo awal dari LPJ final bulan sebelumnya.');
   if(prior!==null){opening.value=filled=prior;opening.readOnly=true;render();}
   if(x.draft_key){
    key=['lpj2653',x.draft_key,variant?.value||kind,period.value,doc?.id||'baru'].join('/');
    save.disabled=false;
    try{restore.disabled=!sessionStorage.getItem(key);}catch{save.disabled=true;}
   }
  }catch(e){if(id===seq){note.textContent='Saldo belum dapat diperiksa. '+e.message;btn.disabled=busy;}}
 }
 period.addEventListener('input',lookup);variant?.addEventListener('change',lookup);lookup();
 f.addEventListener('submit',async e=>{
  e.preventDefault();if(busy||btn.disabled)return;
  const fields={opening:Number(opening.value),income:Number(income.value),entries:entries()};
  if(render()<0||fields.entries.some(e=>e.activity.length<3))return show('Periksa saldo dan nama kegiatan minimal tiga karakter.',true);
  if(!confirm('Kirim LPJ '+period.value+' dengan saldo akhir '+money(render())+'?'+(doc?' Persetujuan akan diulang.':'')))return;
  busy=btn.disabled=true;const sentKey=key;
  try{await request(doc?'civic_edit':'civic_submit','POST',{kind:variant?.value||kind,period:period.value,fields,...(doc?{id:doc.id,version:doc.version}:{})});}
  catch(err){busy=btn.disabled=false;show(err.message,true);return;}
  try{if(sentKey)sessionStorage.removeItem(sentKey);}catch{}
  panel.remove();show('LPJ sudah dikirim.');await openSelected();
 });
 if(doc)panel.scrollIntoView({behavior:'smooth'});
}
function civicRecap(data){
 clear(workspace);lastResponse=data;exportRows=Array.isArray(data.items)?data.items:[];exportButton.hidden=!exportRows.length;
 const s=section('Rekap Keuangan LPJ Seluruh Wilayah');
 s.append(node('p','Nominal hanya dari LPJ selesai dengan data keuangan valid. Per jenis dan RW, tanpa penjumlahan silang RT/RW/LMK untuk menghindari hitung ganda.','ckp-hint'));
 const f=node('form',null,'ckp-form ckp-form-grid');
 const period=field(f,'Periode laporan','month','period',{required:'',value:data.period||safeDate().slice(0,7)});
 const btn=node('button','Tampilkan rekap','ckp-btn ckp-btn-primary');btn.type='submit';f.append(btn);s.append(f);
 const money=v=>'Rp '+Number(v||0).toLocaleString('id-ID');
 const labels={lpj_rt:'LPJ RT',lpj_rw:'LPJ RW',lpj_lmk_a:'LPJ LMK Modul A',lpj_lmk_b:'LPJ LMK Modul B'};
 if(!exportRows.length)s.append(node('p','Belum ada LPJ periode ini.','ckp-hint'));
 for(const r of exportRows){
  const group=section((labels[r.kind]||r.kind)+' · RW '+r.rw);
  group.append(node('p','Total '+r.count+' · Selesai '+r.verified+' · Proses '+r.pending+' · Revisi '+r.returned));
  const metrics=node('div',null,'ckp-metrics');
  for(const [k,label] of [['opening','Saldo awal'],['income','Penerimaan'],['expenses','Pengeluaran'],['closing','Saldo akhir']]){
   const box=node('div',null,'ckp-metric');box.append(node('small',label),node('b',money(r[k])));metrics.append(box);
  }group.append(metrics);
  if(r.invalid_finance)group.append(node('p',r.invalid_finance+' laporan perlu pemeriksaan nominal dan tidak dihitung.','ckp-hint'));
 }
 f.addEventListener('submit',async e=>{e.preventDefault();btn.disabled=true;const generation=loadGeneration;
  try{const result=await request('civic_recap','GET',null,{period:period.value});if(generation===loadGeneration&&selected?.dataset.module==='lpj-recap')civicRecap(result);}catch(err){show(err.message,true);}finally{btn.disabled=false;}
 });
}
function civicForm(rows){
 civicEditor();
 if(['rt','rw','bendahara_rt','bendahara_rw','lmk','admin_kelurahan','asn','lurah'].includes(role)){
  const s=node('details',null,'ckp-form-card');s.append(node('summary','Atur atau ganti PIN persetujuan'));workspace.append(s);
  const f=node('form',null,'ckp-form');
  field(f,'Password akun','password','current_password',{required:''});
  field(f,'PIN baru (6 angka)','password','pin',{required:'',minlength:'6',maxlength:'6',pattern:'[0-9]{6}'});
  const btn=node('button','Atur / Ganti PIN','ckp-btn ckp-btn-primary');btn.type='submit';f.append(btn);
  f.addEventListener('submit',async e=>{e.preventDefault();btn.disabled=true;try{await request('civic_pin_set','POST',Object.fromEntries(new FormData(f)));f.reset();show('PIN berhasil disimpan.');}catch(err){show(err.message,true);}finally{btn.disabled=false;}});s.append(f);
 }
 if(rows?.length){
  const s=section('Daftar LPJ');
  const tools=node('div',null,'ckp-tools'),cards=node('div');
  const month=field(tools,'Bulan','month','filter_month');
  const filter=choose(tools,'Tampilkan','filter_status',[['all','Semua'],['me','Perlu keputusan saya'],['review','Dalam proses'],['back','Perlu revisi'],['done','Selesai']]);
  tools.append(b('Atur ulang',()=>{month.value='';filter.value='all';refresh();}));
  const hint=node('p',null,'ckp-hint');
  s.append(tools,hint,cards);
  function refresh(){
   cards.replaceChildren();
   const list=rows.filter(r=>(!month.value||month.value===r.period)&&
    ({all:true,me:r.can_review,review:r.status.startsWith('menunggu_'),back:r.status==='dikembalikan',done:r.status==='selesai'})[filter.value]);
   hint.textContent=list.length+' dari '+rows.length+' laporan yang sudah dimuat';
   for(const r of list){
    const line=node('article',null,'ckp-tools');
    line.style.cssText='display:flex;flex-wrap:wrap;align-items:center;gap:9px;padding:14px 8px;border-bottom:1px solid #dce7e3';
    const tag=node('strong',lpjTitle(r));tag.style.cssText='flex:1 1 100%;overflow-wrap:anywhere;color:'+(r.status==='dikembalikan'?'#992f17':'#08504a');
    line.append(tag,node('span',r.owner_name||''));

   line.append(b(r.can_review?'Periksa & verifikasi':'Lihat detail',()=>openPortalLightbox({...r,_reviewModule:'lpj'})));
   if(r.can_edit)line.append(b('Edit LPJ',async()=>{try{const x=await request('civic_detail','GET',null,{id:r.id});civicEditor(x.item);}catch(e){show(e.message,true);}}));
   line.append(docLink('civic_pdf',r.id,r.status==='selesai'?'PDF final':'PDF draf'));cards.append(line);
   }
  }
  month.addEventListener('input',refresh);filter.addEventListener('change',refresh);refresh();
 }else{workspace.append(node('p','Belum ada LPJ untuk wilayah akun ini.','ckp-hint'));}
}
function pjlpMonitorForm(data){if(!Array.isArray(data.staff)||!data.staff.length)return;
 const s=section('Buka rekap pegawai PJLP');const f=node('form',null,'ckp-form');
 choose(f,'Pilih pegawai','user_id',data.staff.map(x=>[String(x.user_id),`${x.full_name} · ${x.work_unit||''}`]));
 field(f,'Bulan rekap','month','month',{required:'',value:safeDate()});
 const btn=node('button','Lihat rekap individu','ckp-btn ckp-btn-primary');btn.type='submit';f.append(btn);
 f.addEventListener('submit',async e=>{e.preventDefault();btn.disabled=true;try{const params=Object.fromEntries(new FormData(f));const data=await request('pjlp_monitor_dashboard','GET',null,params);showData(data);
  const anchor=docLink('pjlp_month_pdf',params.user_id,'Pratinjau PDF');const href=new URL(anchor.href);href.searchParams.delete('id');href.searchParams.set('user_id',params.user_id);href.searchParams.set('month',params.month);anchor.href=href;workspace.prepend(anchor);
 }catch(err){show(err.message,true);}finally{btn.disabled=false;}});s.append(f);
}
function pjlpCancelButton(r){
 const btn=b('Batalkan & kembalikan saldo '+Number(r.requested_days)+' hari',async()=>{
  if(r.can_cancel!==true||!['admin','admin_kelurahan'].includes(role))return;
  const days=Number(r.requested_days),id=Number(r.id);
  if(!Number.isSafeInteger(id)||!Number.isSafeInteger(days)||days<1)return;
  const reason=prompt('Alasan pembatalan cuti (wajib):','');if(!reason?.trim())return;
  if(!confirm('Pastikan seluruh cuti tidak digunakan. Batalkan surat #'+id+' dan kembalikan '+days+' hari?'))return;
  btn.disabled=true;try{const result=await request('pjlp_cancel','POST',{request_id:id,expected_days:days,reason:reason.trim(),confirm:'TIDAK_CUTI'});await openSelected();show('Saldo '+result.returned_days+' hari dikembalikan.');}catch(err){show(err.message,true);}finally{btn.disabled=false;}
 });return btn;
}
function pjlpPdfLinks(rows){if(!Array.isArray(rows))return;
 const approved=rows.filter(r=>r.status==='approved'&&r.id);
 const cancelled=rows.filter(r=>r.status==='cancelled');
 const pending=rows.filter(r=>r.review_stage&&String(r.status).startsWith('pending_'));
 if(!approved.length&&!cancelled.length&&!pending.length)return;
 const s=section('Surat cuti PJLP & status persetujuan');
 for(const r of approved){const line=node('div',null,'ckp-tools');line.append(docLink('pjlp_pdf',r.id,'Surat #'+r.id));if(r.can_cancel===true)line.append(pjlpCancelButton(r));s.append(line);}
 for(const r of pending){const line=node('div',null,'ckp-tools');line.append(docLink('pjlp_preview',r.id,'Pratinjau #'+r.id),b('Periksa pengajuan',()=>openPortalLightbox({...r,_reviewModule:'pjlp-leave-admin'})));s.append(line);}
 for(const r of cancelled)s.append(node('p','#'+r.id+' dibatalkan · saldo kembali '+r.returned_days+' hari · '+(r.cancellation_reason||''),'ckp-hint'));
}

/* 2598: One unified queue, multiple authoritative workflows, unchanged server rules. */
async function unifiedReviewCenter(){
 clear(workspace);exportRows=[];exportButton.hidden=true;
 const titleArea=section('Pusat Verifikasi Semua Laporan');
 titleArea.append(node('p','Laporan dari website dan Android. Pilih jenis dan status, kemudian periksa bukti sebelum mengambil keputusan. Tombol hanya tersedia pada tahap jabatan Anda.','ckp-hint'));
 const control=node('div',null,'ckp-form');control.style.cssText='display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:12px 0 4px';
 const typeSelect=node('select');typeSelect.setAttribute('aria-label','Filter jenis laporan');
 const statusSelect=node('select');statusSelect.setAttribute('aria-label','Filter status laporan');
 const search=node('input');search.type='search';search.placeholder='Cari nama, ID, periode atau status…';search.style.cssText='flex:1;min-width:190px';
 const summary=node('p','Memuat antrean laporan…','ckp-hint');
 const list=node('div',null,'ckp-review-list');
 const retry=b('Muat ulang antrean',()=>unifiedReviewCenter(),'ckp-btn');retry.style.marginLeft='auto';
 control.append(typeSelect,statusSelect,search,retry);titleArea.append(control,summary,list);workspace.append(titleArea);
 const dataSources=[];
 const office=role==='admin'||role==='admin_kelurahan';
 const withReportView=permissions['reports:view']===true;
 const types={officer:'Laporan kegiatan / PPSU / FKDM',pppk:'Kinerja bulanan PPPK',pjlp:'Cuti PJLP',
  pppkLeave:'Cuti PPPK',civic:'LPJ / Surat Wilayah',letters:'Surat RT/RW',waris:'Ahli Waris'};
 const add=(kind,action)=>dataSources.push({kind,action});
 if(withReportView)add('officer','officer_reports');
 if(office)add('pppk','pppk_list');
 if(['admin','admin_kelurahan','asn','lurah'].includes(role)){
  add('pjlp','pjlp_list');add('pppkLeave','pppk_staff_leave_admin');
 }
 if(['admin','admin_kelurahan','asn','lurah','rt','rw','lmk','bendahara_rt','bendahara_rw'].includes(role))add('civic','civic_list');
 if(office||['asn','lurah','rt','rw'].includes(role))add('letters','rt_rw_list');
 if(permissions['waris:view']===true)add('waris','officer_waris');
 // API enforces role, area, approval stage and credentials for every operation.
 const results=await Promise.all(dataSources.map(async spec=>{
  try{
   if(spec.kind!=='officer'){
    const data=await request(spec.action);
    return {...spec,items:Array.isArray(data.items)?data.items:[],error:''};
   }
   const collected=[];let offset=0;
   for(let page=0;page<6;page++){
    const data=await request('officer_reports','GET',null,{offset});
    if(Array.isArray(data.items))collected.push(...data.items);
    if(!Number.isInteger(Number(data.next_offset))||data.next_offset===null)break;
    if(Number(data.next_offset)<=offset)break;
    offset=Number(data.next_offset);
   }
   return {...spec,items:collected,error:'',limited:offset>0&&collected.length>=300};
  }catch(error){return {...spec,items:[],error:error.message};}
 }));
 if(!workspace.contains(titleArea))return;
 const records=[],issues=[];
 const addRecord=(kind,row,reviewModule,name)=>{
  const id=Number(row?.id);if(!Number.isSafeInteger(id)||id<1)return;
  records.push({...row,_reviewModule:reviewModule,_reviewKind:kind,
   _reviewLabel:types[kind]||kind,_reviewName:String(name||'Pegawai / Pemohon'),
   _reviewKey:kind+':'+(row.source||'')+':'+id});
 };
 for(const result of results){
  if(result.error){issues.push(types[result.kind]+' — '+result.error);continue;}
  if(result.limited)issues.push('Laporan kegiatan: daftar dibatasi 300 data terbaru. Gunakan menu Monitoring laporan untuk data lain.');
  for(const item of result.items){
   if(!item||typeof item!=='object')continue;
   switch(result.kind){
    case 'officer':
     if(!['report','ppsu','fkdm'].includes(String(item.source||'')))continue;
     addRecord('officer',item,'officer-reports',item.name||item.user_name);break;
    case 'pppk':addRecord('pppk',item,'pppk-performance',item.employee_name);break;
    case 'pjlp':addRecord('pjlp',item,'pjlp-leave-admin',item.full_name);break;
    case 'pppkLeave':addRecord('pppkLeave',item,'pppk-leave-admin',item.employee_name);break;
    case 'civic':addRecord('civic',item,'lpj',item.owner_name);break;
    case 'letters':addRecord('letters',item,'rt-rw',item.applicant_name);break;
    case 'waris':addRecord('waris',item,'waris',item.name||item.applicant_name);break;
   }
  }
 }
 const unique=[...new Map(records.map(item=>[item._reviewKey,item])).values()];
 const pending=record=>{
  const state=String(record.status||'').toLowerCase();
  if(record._reviewKind==='pppk')return state==='pending_admin';
  if(['pjlp','pppkLeave'].includes(record._reviewKind))return state.startsWith('pending_');
  if(record._reviewKind==='civic')return state.startsWith('menunggu_');
  if(record._reviewKind==='letters')return state==='menunggu_rt'||state==='menunggu_rw';
  return !['selesai','approved','rejected','ditolak','terverifikasi'].includes(state);
 };
 const canAttempt=r=>{
  const state=String(r.status||'').toLowerCase();
  switch(r._reviewKind){
   case 'officer':return Boolean(permissions['reports:view']&&permissions['reports:verify'])&&
     ['report','ppsu','fkdm'].includes(String(r.source||''))&&!['selesai','ditolak'].includes(state);
   case 'pppk':return ['admin','admin_kelurahan'].includes(role)&&state==='pending_admin';
   case 'pjlp':return (r.review_stage==='supervisor'&&['asn','admin_kelurahan'].includes(role))||(r.review_stage==='lurah'&&role==='lurah');
   case 'pppkLeave':return (state==='pending_admin'&&['admin','admin_kelurahan'].includes(role))||
     (state==='pending_supervisor'&&['asn','admin_kelurahan'].includes(role))||
     (state==='pending_lurah'&&role==='lurah');
   case 'civic':{
    return r.can_review===true;
   }
   case 'letters':return (role==='rt'&&(state==='menunggu_rt'||r.requires_reaffirm===true))||(role==='rw'&&state==='menunggu_rw');
   case 'waris':return Boolean(permissions['reports:verify']&&permissions['waris:verify'])&&!['selesai','ditolak'].includes(state);
   default:return false;
  }
 };
 const typeOptions=[['','Semua jenis laporan'],...dataSources.map(s=>[s.kind,types[s.kind]])];
 for(const [value,label] of typeOptions){const o=node('option',label);o.value=value;typeSelect.append(o);}
 for(const [value,label] of [['','Semua status'],['pending','Menunggu tindak lanjut'],['done','Sudah selesai/ditutup']]){
  const o=node('option',label);o.value=value;statusSelect.append(o);
 }
 const styleId='ckp-review-center-2598';
 if(!document.getElementById(styleId)){
  const css=document.createElement('style');css.id=styleId;css.textContent=`
  .ckp-review-list{display:grid;gap:8px;margin-top:12px}
  .ckp-review-item{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr) auto;gap:10px;align-items:center;background:#f8fbff;border:1px solid #dce8f5;border-radius:11px;padding:12px 14px}
  .ckp-review-item strong{font-size:13px;color:#153e6b}.ckp-review-item small{display:block;font-size:11px;color:#7288a4;margin-top:3px;overflow-wrap:anywhere}
  .ckp-review-item .ckp-review-status{font-size:12px;color:#254c73}
  @media(max-width:650px){.ckp-review-item{grid-template-columns:minmax(0,1fr) auto}.ckp-review-status{grid-column:1/-1;grid-row:2}}
  `;document.head.append(css);
 }
 function render(){
  const text=search.value.trim().toLocaleLowerCase('id-ID');const choice=typeSelect.value,filter=statusSelect.value;
  const matched=unique.filter(r=>(!choice||r._reviewKind===choice)&&(!filter||(filter==='pending'?pending(r):!pending(r)))&&
   (!text||[r._reviewLabel,r._reviewName,r.id,r.report_month,r.work_date,r.start_date,r.status,r.subject,r.kind].some(v=>String(v||'').toLocaleLowerCase('id-ID').includes(text))));
  matched.sort((a,z)=>Number(pending(z))-Number(pending(a))||String(z.submitted_at||z.created_at||z.start_date||'').localeCompare(String(a.submitted_at||a.created_at||a.start_date||'')));
  summary.textContent=unique.length+' data berhasil dibaca dari '+results.filter(x=>!x.error).length+'/'+results.length+' jenis layanan. '+matched.length+' data ditampilkan.';
  clear(list);
  if(issues.length){const details=node('details');details.append(node('summary',issues.length+' layanan belum bisa dibaca / data terbatas'));
   for(const issue of issues)details.append(node('p',issue,'ckp-hint'));list.append(details);}
  if(!matched.length){list.append(node('p','Belum ada laporan yang sesuai dengan filter.','ckp-hint'));return;}
  for(const item of matched.slice(0,180)){
   const card=node('article',null,'ckp-review-item');const a=node('div');
   a.append(node('strong',item._reviewName),node('small',item._reviewLabel+' · #'+item.id+' · '+String(item.report_month||item.work_date||item.start_date||item.created_at||'')));
   const state=node('span',portalStatus(item.status||'—'),'ckp-review-status');
   const button=b(canAttempt(item)?'Periksa & putuskan':'Lihat rincian',()=>openPortalLightbox(item),'ckp-detail-open');
   card.append(a,state,button);list.append(card);
  }
  if(matched.length>180)list.append(node('p','Menampilkan 180 data pertama. Persempit pencarian untuk menemukan laporan lainnya.','ckp-hint'));
 }
 typeSelect.addEventListener('change',render);statusSelect.addEventListener('change',render);search.addEventListener('input',render);render();
 // Monthly PJLP approval is a distinct official Android action and must not
 // be confused with attendance or individual daily evidence.
 if(['admin','asn'].includes(role)){
  const monthly=section('Rekap bulanan PJLP — persetujuan sesuai aplikasi');
  monthly.append(node('p','Pilih pegawai dan bulan yang sudah selesai. Tinjau rekap sebelum pengesahan Admin Utama.','ckp-hint'));
  const holder=node('div',null,'ckp-form');const staff=document.createElement('select');staff.setAttribute('aria-label','Pilih pegawai PJLP');
  const month=document.createElement('input');month.type='month';month.setAttribute('aria-label','Pilih bulan rekap PJLP');
  const prior=new Date();prior.setDate(1);prior.setMonth(prior.getMonth()-1);
  month.value=prior.getFullYear()+'-'+String(prior.getMonth()+1).padStart(2,'0');
  const load=b('Periksa rekap bulanan',async()=>{
   const employeeId=staff.value;
   if(!employeeId){show('Pilih pegawai PJLP terlebih dahulu.',true);return;}
   if(!/^20[2-9][0-9]-(0[1-9]|1[0-2])$/.test(month.value)){show('Pilih bulan rekap yang valid.',true);return;}
   load.disabled=true;clear(recapDetail);recapDetail.append(node('p','Memeriksa rekap bulanan…','ckp-hint'));
   try{
    const data=await request('pjlp_monitor_dashboard','GET',null,{user_id:employeeId,month:month.value});
    clear(recapDetail);const summary=data.summary||{};
    recapDetail.append(node('h3','Ringkasan '+staff.selectedOptions[0]?.textContent+' · '+month.value));
    for(const key of ['monthly_score','total_work_minutes','completed_jobs','assigned_jobs'])if(summary[key]!==undefined)recapDetail.append(portalField(key,summary[key]));
    recapDetail.append(node('p',data.approved===true?'Rekap sudah disahkan.':'Rekap belum disahkan.','ckp-hint'));
    recapDetail.append(node('p','Catatan kehadiran: '+String(Array.isArray(data.attendance)?data.attendance.length:0)+
     ' · Hari laporan: '+String(Array.isArray(data.daily)?data.daily.length:0)+
     ' · Bukti tugas: '+String(Array.isArray(data.jobs)?data.jobs.length:0),'ckp-hint'));
    if(data.approved===true){
     const link=docLink('pjlp_month_pdf',employeeId,'Lihat PDF rekap disahkan');
     const url=new URL(link.href);url.searchParams.delete('id');url.searchParams.set('user_id',employeeId);url.searchParams.set('month',month.value);
     link.href=url.toString();recapDetail.append(link);
    }else if(role==='admin'){
     const score=summary.monthly_score;
     const validScore=score!==null&&score!==undefined&&score!=='';
     const currentMonth=safeDate();
     if(month.value<currentMonth&&validScore){
      const approve=b('Sahkan rekap bulanan',async()=>{
       if(!confirm('Yakin mengesahkan rekap '+staff.selectedOptions[0]?.textContent+' bulan '+month.value+'? Keputusan ini tercatat pada Mobile API.'))return;
       approve.disabled=true;
       try{
        await request('pjlp_month_approve','POST',{user_id:employeeId,month:month.value});
        show('Rekap PJLP berhasil disahkan.');
        approve.replaceWith(node('p','Rekap telah disahkan oleh Admin Utama.','ckp-hint'));
        const link=docLink('pjlp_month_pdf',employeeId,'Lihat PDF rekap disahkan');
        const url=new URL(link.href);url.searchParams.delete('id');
        url.searchParams.set('user_id',employeeId);url.searchParams.set('month',month.value);
        link.href=url.toString();recapDetail.append(link);
       }catch(error){show('Rekap belum disahkan: '+error.message,true);approve.disabled=false;}
      },'ckp-btn ckp-btn-primary');recapDetail.append(approve);
     }else recapDetail.append(node('p','Belum memenuhi syarat pengesahan: bulan masih berjalan atau bobot/skor belum lengkap.','ckp-hint'));
    }
   }catch(error){clear(recapDetail);recapDetail.append(node('p','Rekap tidak dapat dibaca: '+error.message,'ckp-error'));}
   finally{load.disabled=false;}
  },'ckp-btn');
  const recapDetail=node('div',null,'ckp-review-recap-detail');
  holder.append(staff,month,load);monthly.append(holder,recapDetail);workspace.append(monthly);
  request('pjlp_monitor_dashboard').then(data=>{
   if(!staff.isConnected)return;staff.replaceChildren();
   const hint=node('option','Pilih pegawai PJLP');hint.value='';staff.append(hint);
   for(const employee of Array.isArray(data.staff)?data.staff:[]){
    const id=String(employee.user_id||'').trim();if(!id)continue;
    const option=node('option',String(employee.full_name||'Pegawai PJLP'));option.value=id;staff.append(option);
   }
  }).catch(error=>{if(staff.isConnected){staff.replaceChildren();staff.append(node('option','Daftar pegawai belum tersedia: '+error.message));}});
 }
 if(office){const link=document.createElement('a');link.href=root.dataset.adminUrl+'?section=monitoring';link.textContent='Lihat monitoring absensi PPPK / PJLP';link.className='ckp-btn';link.style.marginTop='12px';titleArea.append(link);}
 const hint=node('p','Catatan: absensi harian dan laporan progres 0/50/100% adalah data monitoring. Tidak dibuat persetujuan baru bila Mobile API tidak mensyaratkannya.','ckp-hint');titleArea.append(hint);
}

function sickAdminPanel(data){
 clear(workspace);exportRows=[];exportButton.hidden=true;
 const panel=node('section',null,'ckp-form-card');panel.append(node('h3','Verifikasi Surat Sakit PJLP'),node('p','Periksa foto surat dokter dan tanggal. Persetujuan memotong saldo cuti sesuai hari kerja; penolakan tidak mengurangi saldo.','ckp-hint'));
 const rows=Array.isArray(data.items)?data.items:[];
 if(!rows.length)panel.append(node('p','Belum ada surat sakit.'));
 for(const row of rows){
  const id=Number(row.id);if(!Number.isSafeInteger(id)||id<1)continue;
  const card=node('div',null,'ckp-form-card');
  card.append(node('h4',String(row.employee_name||'PJLP')),node('p',portalDate(row.start_date)+' – '+portalDate(row.end_date)),node('p','Status: '+portalStatus(row.status)));
  if(row.deducted_days!=null)card.append(node('p','Potongan cuti: '+String(row.deducted_days)+' hari kerja'));
  if(row.status==='verified'&&row.deducted_days==null)card.append(node('p','Verifikasi lama: tidak dipotong otomatis.','ckp-hint'));
  if(row.review_note)card.append(node('p','Catatan: '+String(row.review_note)));
  const photoUrl=new URL(api,location.origin);photoUrl.searchParams.set('action','pjlp_sick_photo');photoUrl.searchParams.set('id',String(id));
  let viewed=false;const preview=b('Buka foto surat sakit',()=>{
    if(card.querySelector('img'))return;
    const img=node('img');img.alt='Foto surat sakit';img.className='ckp-verify-photo';img.referrerPolicy='no-referrer';
    img.addEventListener('load',()=>{viewed=true;approve.disabled=false;});
    img.addEventListener('error',()=>{img.remove();viewed=false;approve.disabled=true;show('Foto surat sakit tidak dapat dibuka.',true);});
    img.src=photoUrl.toString();card.append(img);
  });card.append(preview);
  const approve=b('Verifikasi & potong cuti',()=>decide('verified'),'ckp-btn ckp-btn-primary');approve.disabled=true;
  const reject=b('Tolak',()=>decide('rejected'));
  const decide=async decision=>{
    if(decision==='verified'&&!viewed)return;
    const note=prompt(decision==='rejected'?'Alasan penolakan (wajib)':'Catatan verifikasi (opsional)','');
    if(note===null||(decision==='rejected'&&!note.trim()))return;
    if(!confirm(decision==='verified'?'Verifikasi surat dan potong saldo cuti pegawai ini?':'Tolak surat ini tanpa memotong saldo cuti?'))return;
    approve.disabled=true;reject.disabled=true;
    try{const result=await request('pjlp_sick_review','POST',{id,decision,note:note.trim()});await openSelected();show(decision==='verified'?'Terverifikasi. Saldo cuti berkurang '+result.deducted_days+' hari.':'Surat ditolak. Saldo tetap.');}
    catch(err){show(err.message,true);approve.disabled=!viewed;reject.disabled=false;}
  };
  if(row.status==='pending')card.append(approve,reject);
  panel.append(card);
 }
 workspace.append(panel);
}
async function openSelected(){if(!selected||selected.hidden)return;const generation=++loadGeneration,target=selected;
 // Open the selected accordion on direct links and menu transitions. The
 // standalone staff portal uses closed <details> groups by default.
 const group=target.closest('details[data-group]');if(group)group.open=true;
 syncQuickMenu();closePortalLightbox();hideMessage();const action=target.dataset.action;
 title.textContent=selected.textContent;desc.textContent=selected.dataset.description||'';root.querySelector('#ckp-breadcrumb').textContent='Portal / '+selected.closest('[data-group]').dataset.group;
 nav.forEach(n=>n.classList.toggle('active',n===selected));clear(workspace);workspace.append(node('p','Memuat data bersama…','ckp-loading'));
 exportRows=[];exportButton.hidden=true;if(selected.dataset.module==='overview'){await overviewPanel();return;} if(selected.dataset.module==='verification-center'){await unifiedReviewCenter();return;} if(!action){const id=selected.dataset.module;reportForm(id.startsWith('report-')?id.slice(7):'');return;}
 try{const params={};if(['pjlp_self_dashboard','pjlp_monitor_dashboard','pppk_staff_attendance_me'].includes(action))params.month=safeDate();
   const data=await request(action,'GET',null,params);if(generation!==loadGeneration||selected!==target||!workspace.isConnected)return;if(selected.dataset.module==='account-admin')accountManager(data);
   else if(selected.dataset.module==='role-access')rolesManager(data);else if(selected.dataset.module==='pjlp-sick-admin')sickAdminPanel(data);else if(selected.dataset.module==='lpj-recap')civicRecap(data);else if(selected.dataset.module==='activity-history')showActivityHistory(data);else showData(data);
   root.querySelector('#ckp-api-status').textContent='Izin berhasil dimuat';
 }catch(err){if(generation!==loadGeneration||selected!==target||!workspace.isConnected)return;clear(workspace);workspace.append(node('p','Data tidak dapat dimuat: '+err.message,'ckp-error'));root.querySelector('#ckp-api-status').textContent='Perlu pemeriksaan';}
}
function exportCsv(){if(!exportRows.length)return;const columns=[...new Set(exportRows.filter(x=>x&&typeof x==='object').flatMap(x=>Object.keys(x)))].filter(k=>!/(password|hash|token|photo_base64|nik|private|qr_file)/i.test(k));
 const cell=v=>{let txt=String(v===null||v===undefined?'':typeof v==='object'?JSON.stringify(v):v);if(/^[\s]*[=+@\-]/.test(txt))txt="'"+txt;return '"'+txt.replaceAll('"','""')+'"';};
 const csv='\ufeff'+[columns.map(cell).join(','),...exportRows.map(r=>columns.map(k=>cell(r[k])).join(','))].join('\r\n');
 const blob=new Blob([csv],{type:'text/csv;charset=utf-8'});const a=node('a');a.href=URL.createObjectURL(blob);a.download=`cikoko-${selected?.dataset.module||'laporan'}-${safeDate()}.csv`;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
}
async function init(){if(initializing||!root.isConnected)return;initializing=true;root.dataset.ckpState='checking';root.querySelector('#ckp-api-status').textContent='Memeriksa API…';try{const data=await request('permissions');if(!data.capabilities||typeof data.capabilities!=='object'||Array.isArray(data.capabilities))throw new Error('Respons izin akun tidak valid.');permissions=data.capabilities;
   const chatEnabled=Boolean(permissions['chat:reply']);let count=0;
   nav.forEach(item=>{const permission=item.dataset.permission;
     const allowed=(!permission||permissions[permission])&&
       (item.dataset.module!=='verification-center'||reviewRoles.includes(role)||Boolean(permissions['reports:view'])||Boolean(permissions['waris:view']))&&
       (item.dataset.module!=='officer-reports'||Boolean(permissions['reports:view']))&&
       !(item.dataset.hideChat==='1'&&chatEnabled)
       &&!(item.dataset.module==='send-report'&&!['jumantik','kegiatan','fkdm','lmk','posyandu','pkk','kerja_bakti','ppsu'].some(k=>permissions['report:'+k]&&!(role==='ppsu'&&k==='ppsu')));
     item.hidden=!allowed;if(allowed)count++;
   });root.querySelectorAll('[data-group]').forEach(g=>{g.hidden=![...g.querySelectorAll('[data-module]')].some(x=>!x.hidden);});
   populateQuickMenu();
   root.querySelector('#ckp-permissions-count').textContent=Object.values(permissions).filter(Boolean).length+' izin';
   root.querySelector('#ckp-modules-count').textContent=count+' modul';
   root.querySelector('#ckp-api-status').textContent='Izin berhasil dimuat';
   root.dataset.ckpState='ready';
   const requested=new URL(location.href).searchParams.get('module');
   selected=nav.find(i=>i.dataset.module===requested&&!i.hidden)||nav.find(i=>i.dataset.module==='overview'&&!i.hidden)||nav.find(i=>!i.hidden)||null;if(selected)await openSelected();else workspace.textContent='Belum ada fitur yang diberikan kepada akun ini.';
 }catch(e){root.dataset.ckpState='error';root.querySelector('#ckp-api-status').textContent='Terputus';
   workspace.textContent='Tidak dapat memeriksa izin akun: '+e.message+' Jangan lanjutkan tindakan administrasi hingga API tersedia.';
   root.querySelector('#ckp-permissions-count').textContent='—';root.querySelector('#ckp-modules-count').textContent='—';
   selected=null;nav.forEach(item=>item.hidden=true);populateQuickMenu();
 }finally{initializing=false;}
}
nav.forEach(n=>n.addEventListener('click',()=>{if(n.hidden)return;selected=n;openSelected();}));
if(quickMenu)quickMenu.addEventListener('change',()=>{
 const target=nav.find(item=>item.dataset.module===quickMenu.value&&!item.hidden);
 if(target){selected=target;openSelected();}
});
if(quickSearch){
 quickSearch.addEventListener('input',populateQuickMenu);
 quickSearch.addEventListener('keydown',event=>{
  if(event.key!=='Enter')return;
  const matches=quickItems(quickSearch.value);
  if(matches.length===1){event.preventDefault();selected=matches[0];openSelected();}
 });
}
refresh.addEventListener('click',()=>selected?openSelected():init());exportButton.addEventListener('click',exportCsv);
root.querySelector('#ckp-search').addEventListener('input',e=>{
 const q=e.target.value.toLocaleLowerCase('id').trim();
 nav.forEach(n=>{
   const matched=!q||n.textContent.toLocaleLowerCase('id').includes(q)||n.dataset.description.toLocaleLowerCase('id').includes(q);
   n.style.display=!n.hidden&&matched?'':'none';
 });
 if(q)root.querySelectorAll('[data-group]').forEach(g=>{
   if([...g.querySelectorAll('[data-module]')].some(n=>!n.hidden&&n.style.display!=='none'))g.open=true;
 });
});
init();
}
// Admin uses AJAX to swap its central panel. Reinitialize against the new
// DOM without reloading the page; opening unrelated sections does nothing.
function bootPortal(){try{initCikokoPortal();}catch(error){const root=[...document.querySelectorAll('.ckp-shell')].at(-1);if(!root)return;root.dataset.ckpInitialized='1';root.dataset.ckpState='error';const w=root.querySelector('#ckp-workspace');if(w)w.textContent='Portal gagal dimulai. Muat ulang halaman (Ctrl+F5).';const status=root.querySelector('#ckp-api-status');if(status)status.textContent='Perlu pemeriksaan';console.error('Cikoko portal initialization',error);}}
window.__ckPortalBoot2629=bootPortal;
document.addEventListener('cikoko:admin-panel-loaded',bootPortal);
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bootPortal,{once:true});
const observer=new MutationObserver(()=>{const root=[...document.querySelectorAll('.ckp-shell')].at(-1);if(root&&root.dataset.ckpInitialized!=='1')bootPortal();});
observer.observe(document.documentElement,{childList:true,subtree:true});
bootPortal();
})();

(() => {
  const page = document.querySelector('#ck-identity');
  if (!page) return;
  const message = page.querySelector('#ck-identity-message');
  const upload = page.querySelector('#ck-identity-upload');
  const queue = page.querySelector('#ck-identity-queue');
  const items = page.querySelector('#ck-identity-items');
  const profile = page.querySelector('#ck-identity-profile-photo');
  const link = (action, parameters = {}) => {
    const endpoint = new URL(page.dataset.endpoint, location.href);
    endpoint.search = new URLSearchParams({ action, ...parameters });
    return endpoint.href;
  };
  async function request(action, body) {
    const headers = { Accept: 'application/json' };
    const options = { cache: 'no-store', headers };
    if (body) {
      options.method = 'POST';
      headers['X-Cikoko-CSRF'] = page.dataset.csrf;
      if (!(body instanceof FormData)) headers['Content-Type'] = 'application/json';
      options.body = body instanceof FormData ? body : JSON.stringify(body);
    }
    const response = await fetch(link(action), options);
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.error || 'Permintaan gagal.');
    return result;
  }
  const add = (parent, tag, value) => {
    const node = document.createElement(tag);
    node.textContent = value;
    parent.append(node);
    return node;
  };
  const labels = {incomplete:'Lengkapi kedua foto.',pending:'Menunggu verifikasi.',approved:'Terverifikasi.',rejected:'Verifikasi ditolak.'};
  let revision;
  async function load() {
    const status = await request('identity_status');
    revision = status.revision ?? 0;
    message.textContent = status.required ? [labels[status.status],status.note].filter(Boolean).join(' ') : 'Akun Anda dikecualikan dari kewajiban unggah.';
    upload.hidden = !status.required;
    upload.elements.ktp.required = revision === 0;
    upload.elements.selfie.required = revision === 0;
    profile.hidden = !status.has_profile;
    if (status.has_profile) profile.src = link('identity_photo',{photo:'profile',version:revision});
    queue.hidden = !status.reviewer;
    if (!status.reviewer) return;
    const result = await request('identity_queue');
    items.replaceChildren();
    if (!result.items.length) add(items,'p','Belum ada pengajuan yang menunggu.');
    result.items.forEach((item) => {
      const row = add(items,'section','');
      add(row,'h3',item.name);
      add(row,'p',item.role);
      for (const [photo, label] of [['ktp','Lihat KTP'],['selfie','Lihat selfie']]) {
        const anchor = add(row,'a',label);
        anchor.href = link('identity_photo',{photo,user_id:item.user_id,revision:item.revision});
        anchor.target = '_blank';
        anchor.rel = 'noopener noreferrer';
        add(row,'span',' · ');
      }
      const note = add(row,'textarea','');
      note.placeholder = 'Alasan jika ditolak';
      note.setAttribute('aria-label','Alasan jika ditolak');
      note.maxLength = 500;
      const approve = add(row,'button','Setujui');
      const reject = add(row,'button','Tolak');
      const decide = async (decision) => {
        approve.disabled = reject.disabled = true;
        try {
          await request('identity_review',{user_id:item.user_id,revision:item.revision,decision,note:note.value});
          await load();
        } catch (error) {
          message.textContent = error.message;
          approve.disabled = reject.disabled = false;
        }
      };
      approve.onclick = () => decide('approved');
      reject.onclick = () => decide('rejected');
    });
  }
  upload.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = upload.querySelector('button');
    button.disabled = true;
    try {
      const form = new FormData(upload);
      form.set('revision', revision);
      await request('identity_upload',form);
      upload.reset();
      await load();
    } catch (error) { message.textContent = error.message; }
    finally { button.disabled = false; }
  });
  load().catch((error) => { message.textContent = error.message; });
})();

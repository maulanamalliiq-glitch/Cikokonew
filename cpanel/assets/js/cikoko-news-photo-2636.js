(() => {
  const gallery = document.querySelector('[data-civic-gallery]');
  const dialog = document.querySelector('[data-civic-photo]');
  if (!gallery || !dialog || typeof dialog.showModal !== 'function') return;
  const links = [...gallery.querySelectorAll('a')];
  const img = dialog.querySelector('img');
  const zoom = dialog.querySelector('[data-photo-zoom]');
  const previous = dialog.querySelector('[data-photo-prev]');
  const next = dialog.querySelector('[data-photo-next]');
  const save = dialog.querySelector('[data-photo-download]');
  const share = dialog.querySelector('[data-photo-share]');
  const status = dialog.querySelector('[role=status]');
  let index = 0;
  let opener;
  let prepared;

  function showPhoto(position) {
    index = position;
    prepared = null;
    previous.disabled = index === 0;
    next.disabled = index === links.length - 1;
    zoom.setAttribute('aria-pressed', 'false');
    img.classList.remove('is-zoomed');
    img.src = links[index].href;
    img.alt = `Foto berita ${index + 1} dari ${links.length}`;
    dialog.querySelector('strong').textContent = img.alt;
    save.disabled = true;
    share.hidden = true;
    status.textContent = 'Memuat JPG untuk diunduh…';
    const job = prepareJpg(links[index].href, index);
    job.then(file => {
      if (img.src !== links[position].href || !dialog.open) return;
      prepared = file;
      save.disabled = false;
      share.hidden = !navigator.canShare?.({files:[file]});
      status.textContent = '';
    }).catch(() => {
      if (img.src === links[position].href && dialog.open) status.textContent = 'JPG belum dapat disiapkan. Tutup dan buka kembali foto untuk mencoba lagi.';
    });
  }

  async function prepareJpg(url, position) {
    const response = await fetch(url, {mode:'same-origin'});
    if (!response.ok) throw Error('Foto tidak tersedia');
    let blob = await response.blob();
    const bytes = new Uint8Array(await blob.slice(0,3).arrayBuffer());
    if (!(bytes[0] === 255 && bytes[1] === 216 && bytes[2] === 255)) {
      const source = URL.createObjectURL(blob);
      try {
        const picture = new Image();
        picture.src = source;
        await picture.decode();
        if (picture.naturalWidth * picture.naturalHeight > 16000000) throw Error('Foto terlalu besar');
        const canvas = document.createElement('canvas');
        canvas.width = picture.naturalWidth;
        canvas.height = picture.naturalHeight;
        const context = canvas.getContext('2d', {alpha:false});
        context.fillStyle = '#fff';
        context.fillRect(0,0,canvas.width,canvas.height);
        context.drawImage(picture,0,0);
        blob = await new Promise(resolve => canvas.toBlob(resolve,'image/jpeg',.95));
        if (!blob || blob.type !== 'image/jpeg') throw Error('Konversi gagal');
      } finally {
        URL.revokeObjectURL(source);
      }
    }
    return new File([blob],`Cikoko-Berita-${position + 1}.jpg`,{type:'image/jpeg'});
  }

  links.forEach((link, position) => link.addEventListener('click', event => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    opener = link;
    dialog.showModal();
    showPhoto(position);
  }));
  dialog.querySelector('[data-photo-close]').onclick = () => dialog.close();
  dialog.addEventListener('close', () => { prepared = null; opener?.focus(); });
  previous.onclick = () => showPhoto(index - 1);
  next.onclick = () => showPhoto(index + 1);
  zoom.onclick = () => zoom.setAttribute('aria-pressed',String(img.classList.toggle('is-zoomed')));
  save.onclick = () => {
    if (!prepared) return;
    const url = URL.createObjectURL(prepared);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = prepared.name;
    document.body.append(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url),60000);
  };
  share.onclick = async () => {
    if (!prepared) return;
    try { await navigator.share({files:[prepared]}); }
    catch(error) { if (error.name !== 'AbortError') status.textContent = 'Foto belum bisa dibagikan. Gunakan Unduh JPG.'; }
  };
})();

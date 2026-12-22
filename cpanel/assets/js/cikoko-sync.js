/* Cikoko Smart website companion for the existing Mobile API.
 * Read-only public modules, privacy-safe rendering, scoped web-chat.
 * No mobile tokens, passwords, credentials or user IDs are placed in JS.
 */
(() => {
  'use strict';
  const body = document.body;
  if (!body || !body.classList.contains('ck-sync')) return;
  const apiRoot = new URL(body.dataset.api || '/mobile-api/index.php', location.href);
  if (apiRoot.origin !== location.origin) return;
  const q = (selector, root = document) => root.querySelector(selector);
  const qa = (selector, root = document) => [...root.querySelectorAll(selector)];
  const node = (tag, classes, text) => {
    const el = document.createElement(tag);
    if (classes) el.className = classes;
    if (text != null) el.textContent = String(text);
    return el;
  };
  const append = (parent, ...parts) => { parent.append(...parts.filter(Boolean)); return parent; };
  const caption = (label, value) => append(node('span', 'ck-data-pair'), node('small', '', label), node('b', '', value));
  const fmt = n => Number(n || 0).toLocaleString('id-ID');
  const publicUrl = raw => {
    if (!raw || typeof raw !== 'string') return null;
    try {
      const url = new URL(raw, location.href);
      if (url.protocol !== 'https:' && url.origin !== location.origin) return null;
      return url.toString();
    } catch (_) { return null; }
  };
  async function fetchPublic(action, limitMs = 15000, relativeEndpoint = '') {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), limitMs);
    const url = relativeEndpoint
      ? new URL(relativeEndpoint, apiRoot)
      : new URL(apiRoot.toString());
    if (url.origin !== location.origin) throw new Error('Endpoint tidak diizinkan');
    url.searchParams.set('action', action);
    try {
      const response = await fetch(url, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: { Accept: 'application/json' }, signal: controller.signal
      });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const data = await response.json();
      if (!data || data.ok !== true) throw new Error('Respons API belum siap');
      return data;
    } finally { clearTimeout(timer); }
  }
  const safeError = (type, detail) => `${type} belum tersedia dari Mobile API (${detail || 'koneksi gagal'}). Silakan coba kembali.`;
  const status = (id, message, error = false) => {
    const area = q(`#${id}`);
    if (!area) return;
    area.textContent = message;
    area.classList.toggle('ck-api-error', error);
    area.hidden = !message;
  };
  const emptyMessage = text => node('div', 'ck-empty-panel', text);

  function setupMenu() {
    const toggle = q('[data-menu-toggle]');
    if (!toggle) return;
    toggle.addEventListener('click', () => {
      const open = body.classList.toggle('menu-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
    qa('.site-nav a').forEach(a => a.addEventListener('click', () => {
      body.classList.remove('menu-open');
      toggle.setAttribute('aria-expanded', 'false');
    }));
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        body.classList.remove('menu-open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
  // Beda tujuan Admin Utama dan Dashboard Saya. Akses tetap diputuskan PHP.
  // Ketika Admin membuka Seluruh Laporan, pertahankan tab Super Admin.
  function setupAdminNavigation() {
    const topAccount = q('.site-nav .nav-login');
    const bottomAccount = q('.ck-bottom-nav a:last-child');
    if (topAccount && bottomAccount) bottomAccount.href = topAccount.href;

    const adminWorkspace = q('main.admin-workspace');
    if (!adminWorkspace) return;
    const destination = new URL('kantor', new URL(body.dataset.siteRoot || '/', location.href));
    const targetPath = destination.pathname.replace(/\/+$/, '');
    qa('a[href]', adminWorkspace).forEach(link => {
      const url = new URL(link.href, location.href);
      if (url.origin !== location.origin || url.pathname.replace(/\/+$/, '') !== targetPath) return;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.title = 'Buka Portal Terpadu di tab baru, panel Super Admin tetap terbuka';
    });
  }

  function setupAnnouncements() {
    const panel = q('[data-announcements]');
    if (!panel) return;
    const slides = qa('[data-announcement-slide]', panel);
    const display = q('[data-announcement-position]', panel);
    if (slides.length < 2) {
      qa('[data-announcement-prev],[data-announcement-next]', panel).forEach(b => { b.disabled = true; });
      return;
    }
    let active = 0;
    let paused = false;
    const update = next => {
      active = (next + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        const selected = i === active;
        slide.classList.toggle('is-active', selected);
        slide.toggleAttribute('inert', !selected);
        slide.setAttribute('aria-hidden', String(!selected));
      });
      if (display) display.textContent = `${active + 1} / ${slides.length}`;
    };
    q('[data-announcement-prev]', panel)?.addEventListener('click', () => update(active - 1));
    q('[data-announcement-next]', panel)?.addEventListener('click', () => update(active + 1));
    panel.addEventListener('mouseenter', () => { paused = true; });
    panel.addEventListener('mouseleave', () => { paused = false; });
    panel.addEventListener('focusin', () => { paused = true; });
    panel.addEventListener('focusout', () => { paused = false; });
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion) setInterval(() => {
      if (!paused && !document.hidden) update(active + 1);
    }, Math.max(3000, Number(panel.dataset.interval) || 5000));
  }

  function makeService(entry) {
    const url = publicUrl(entry.url);
    const a = node('a', 'ck-app-service');
    if (/^[a-zA-Z0-9_-]{1,45}$/.test(String(entry.id || ''))) a.dataset.ckServiceId = 'api:' + entry.id;
    a.href = url || new URL('login', new URL(body.dataset.siteRoot || '/', location.href)).toString();
    if (url && new URL(url).origin !== location.origin) {
      a.target = '_blank'; a.rel = 'noopener noreferrer';
    }
    const icon = node('span', 'ck-app-service-logo');
    const fallback = node('span', 'ck-app-service-fallback', '▦');
    let logo = publicUrl(entry.logo_url);
    // Existing Android app resolves uploaded admin logos through the same
    // public route because direct access to service-logos can be blocked.
    if (logo) {
      const source = new URL(logo);
      if (source.origin === location.origin &&
          source.pathname.includes('/mobile-api/service-logos/') &&
          /^[a-zA-Z0-9_-]{1,45}$/.test(String(entry.id || ''))) {
        const proxied = new URL(apiRoot.toString());
        proxied.searchParams.set('action', 'integrated_services_logo');
        proxied.searchParams.set('id', String(entry.id));
        logo = proxied.toString();
      }
    }
    if (logo) {
      const img = document.createElement('img');
      img.src = logo;
      img.loading = 'lazy';
      img.alt = '';
      img.referrerPolicy = 'no-referrer';
      img.addEventListener('error', () => img.replaceWith(fallback), { once: true });
      icon.append(img);
    } else icon.append(fallback);
    const title = node('b', '', String(entry.title || 'Layanan Cikoko').slice(0, 100));
    const description = node('small', '', String(entry.description || 'Buka layanan untuk mengetahui informasi.').slice(0, 145));
    return append(a, icon, title, description, node('span', 'ck-app-service-arrow', '↗'));
  }
  async function loadServices() {
    const target = q('[data-api-services]');
    if (!target) return;
    try {
      const data = await fetchPublic('integrated_services_public');
      const items = Array.isArray(data.items) ? data.items.filter(e => e && e.active !== false) : [];
      target.replaceChildren(...items.slice(0, 16).map(makeService));
      status('ck-services-status', items.length ? '' : 'Belum ada layanan terpadu yang dipublikasikan admin.');
    } catch (e) { status('ck-services-status', safeError('Katalog layanan', e.message), true); }
  }

  let cachedKos = [];
  function makeKos(item) {
    const article = node('article', 'ck-kos-card');
    const top = node('div', 'ck-kos-cover');
    const photo = publicUrl(item.photo_url);
    if (photo) {
      const img = document.createElement('img');
      img.src = photo; img.alt = `Dokumentasi ${String(item.name || 'rumah kos').slice(0, 90)}`;
      img.loading = 'lazy'; img.referrerPolicy = 'no-referrer';
      img.addEventListener('error', () => img.replaceWith(node('div', 'ck-kos-no-image', '⌂')), { once: true });
      top.append(img);
    } else top.append(node('div', 'ck-kos-no-image', '⌂'));
    const bodyEl = node('div', 'ck-kos-body');
    const heading = node('div', 'ck-kos-title');
    const name = node('h3', '', String(item.name || 'Rumah kos').slice(0, 120));
    heading.append(name);
    // Never show a verified badge unless the backend explicitly confirms it.
    if (item.verified === true) {
      const verified = node('span', 'ck-verified', '✓');
      verified.title = 'Terverifikasi oleh petugas Kelurahan Cikoko';
      verified.setAttribute('aria-label', 'Terverifikasi');
      heading.append(verified);
    }
    append(bodyEl, heading, node('p', '', `RT ${String(item.rt || '—').slice(0, 5)} / RW ${String(item.rw || '—').slice(0, 5)} · Kelurahan Cikoko`));
    if (item.address) bodyEl.append(node('small', 'ck-kos-address', String(item.address).slice(0, 180)));
    const rooms = node('div', 'ck-kos-rooms');
    append(rooms, caption('Jumlah kamar', fmt(item.total_rooms)), caption('Tersedia', fmt(item.available_rooms)));
    append(bodyEl, rooms, node('p', 'ck-contact-note', 'Kontak pengelola tidak ditampilkan kepada publik.'));
    return append(article, top, bodyEl);
  }
  function renderKos(items) {
    const search = q('#ck-kos-search');
    const query = String(search?.value || '').trim().toLocaleLowerCase('id-ID');
    const filtered = items.filter(x => [x.name, x.rt, x.rw, x.address]
      .some(v => String(v || '').toLocaleLowerCase('id-ID').includes(query)));
    qa('[data-kos-list]').forEach(container => {
      const limit = Math.min(300, Math.max(1, Number(container.dataset.limit) || 4));
      const shown = filtered.slice(0, limit);
      const elements = shown.length ? shown.map(makeKos) : [emptyMessage('Belum ada rumah kos yang cocok dengan pencarian.')];
      container.replaceChildren(...elements);
    });
  }
  async function loadKos() {
    if (!q('[data-kos-list]')) return;
    try {
      const data = await fetchPublic('boarding_public');
      cachedKos = Array.isArray(data.items) ? data.items.filter(item => item && item.verified === true) : [];
      renderKos(cachedKos);
      const sum = q('#ck-kos-statistics');
      if (sum) {
        const summary = data.summary || {};
        sum.replaceChildren(...[
          caption('Kos terverifikasi', fmt(summary.houses)),
          caption('Total kamar', fmt(summary.rooms)),
          caption('Kamar tersedia', fmt(summary.available_rooms))
        ]);
      }
      status('ck-kos-status', cachedKos.length ? '' : 'Belum ada rumah kos yang diverifikasi dan dipublikasikan untuk umum.');
    } catch (e) { status('ck-kos-status', safeError('Data rumah kos', e.message), true); }
  }

  function makeReview(item) {
    const stars = Math.min(5, Math.max(0, Number(item.stars) || 0));
    const card = node('article', 'ck-review-card');
    const head = node('div', 'ck-review-card-head');
    append(head, node('span', 'ck-review-avatar', String(item.display_name || 'P').trim().slice(0, 1).toUpperCase()),
      append(node('div', ''), node('b', '', String(item.display_name || 'Pengguna').slice(0, 60)),
        node('span', 'ck-stars', '★'.repeat(stars) + '☆'.repeat(5 - stars))));
    return append(card, head, node('p', '', String(item.review_text || '').slice(0, 1200)));
  }
  async function loadReviews() {
    if (!q('[data-reviews-list]')) return;
    const summary = q('#ck-review-summary');
    try {
      const data = await fetchPublic('review_public');
      const items = Array.isArray(data.items) ? data.items : [];
      const count = Math.max(0, Number(data.review_count) || 0);
      const average = Math.min(5, Math.max(0, Number(data.average_stars) || 0));
      if (summary) {
        summary.replaceChildren(
          node('span', 'ck-review-icon', '★'),
          node('strong', '', `${average.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} / 5`),
          node('span', 'ck-review-count', `${fmt(count)} ulasan pengguna`),
          node('small', '', 'Penilaian asli yang tersimpan dari akun pengguna aplikasi.')
        );
      }
      qa('[data-reviews-list]').forEach(el => {
        const limit = Math.min(30, Math.max(1, Number(el.dataset.limit) || 3));
        el.replaceChildren(...(items.length ? items.slice(0, limit).map(makeReview) : [emptyMessage('Belum ada ulasan yang tersimpan.') ]));
      });
    } catch (e) {
      if (summary) summary.replaceChildren(node('p', 'ck-api-error', safeError('Data ulasan', e.message)));
      qa('[data-reviews-list]').forEach(el => el.replaceChildren());
    }
  }

  function setupChat() {
    const overlay = q('#ck-chat-overlay');
    const dialog = q('.ck-chat-dialog', overlay || document);
    const form = q('#ck-chat-form');
    const history = q('#ck-chat-messages');
    const info = q('#ck-chat-status');
    if (!overlay || !dialog || !form || !history || !info) return;
    const api = new URL(dialog.dataset.chatApi || '', location.href);
    if (api.origin !== location.origin) return;
    let token = '';
    let busy = false;
    const setInfo = (message, error = false) => {
      info.textContent = message;
      info.classList.toggle('ck-api-error', error);
    };
    async function jsonRequest(method, value) {
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 16000);
      try {
        const request = await fetch(api.toString(), {
          method, credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
          headers: { Accept: 'application/json', ...(method === 'POST' ? { 'Content-Type': 'application/json' } : {}) },
          ...(method === 'POST' ? { body: JSON.stringify(value) } : {})
        });
        const d = await request.json().catch(() => null);
        if (!request.ok || !d || d.ok !== true) throw new Error(d?.error || `HTTP ${request.status}`);
        return d;
      } finally { clearTimeout(timeout); }
    }
    async function refreshChat() {
      if (overlay.hidden || busy) return;
      busy = true;
      try {
        const data = await jsonRequest('GET');
        token = String(data.csrf || '');
        const rows = Array.isArray(data.messages) ? data.messages : [];
        const nearBottom = history.scrollHeight - history.scrollTop - history.clientHeight < 100;
        history.replaceChildren(...(rows.length ? rows.map(m => {
          const mine = m.sender !== 'admin';
          const bubble = node('div', `ck-chat-bubble ${mine ? 'is-own' : 'is-admin'}`);
          append(bubble, node('small', '', mine ? 'Anda' : 'Petugas Cikoko'),
            node('p', '', String(m.message || '').slice(0, 2500)), renderPhoto(m));
          return bubble;
        }) : [node('p', 'ck-muted', 'Belum ada percakapan. Anda bisa mengirim pertanyaan melalui formulir.') ]));
        if (nearBottom) history.scrollTop = history.scrollHeight;
      } catch (e) { setInfo('Chat server belum dapat dihubungi: ' + e.message, true); }
      finally { busy = false; }
    }
    // Foto chat dibuka lewat web_chat.php dengan cookie sesi yang sama.
    // Berkas tidak pernah diubah menjadi tautan publik.
    function photoUrl(messageId) {
      const id = Number(messageId);
      if (!Number.isSafeInteger(id) || id < 1) return null;
      const url = new URL(api.toString());
      url.searchParams.set('photo', String(id));
      return url.href;
    }
    function openChatPhoto(url) {
      const dialog = document.createElement('dialog');
      dialog.setAttribute('aria-label', 'Foto percakapan Cikoko');
      dialog.style.cssText = 'border:0;border-radius:14px;padding:12px;background:#fff;max-width:min(96vw,820px);max-height:94vh;box-shadow:0 25px 85px #071b36aa;';
      const closeButton = node('button', '', '✕ Tutup');
      closeButton.type = 'button';
      closeButton.style.cssText = 'display:block;margin:0 0 10px auto;border:0;border-radius:8px;background:#0b5ec7;color:#fff;padding:8px 14px;cursor:pointer';
      const photo = document.createElement('img');
      photo.src = url;
      photo.alt = 'Foto lampiran percakapan';
      photo.style.cssText = 'display:block;max-width:100%;max-height:77vh;object-fit:contain;margin:auto';
      closeButton.addEventListener('click', () => dialog.close());
      dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
      dialog.addEventListener('close', () => dialog.remove(), { once: true });
      dialog.append(closeButton, photo);
      document.body.append(dialog);
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else { dialog.remove(); window.open(url, '_blank', 'noopener'); }
    }
    function renderPhoto(message) {
      if (message.has_photo !== true) return null;
      const url = photoUrl(message.id);
      if (!url) return null;
      const button = document.createElement('button');
      button.type = 'button';
      button.setAttribute('aria-label', 'Perbesar foto percakapan');
      button.style.cssText = 'display:block;max-width:100%;margin:7px 0 0;padding:0;border:0;border-radius:10px;overflow:hidden;background:transparent;cursor:zoom-in';
      const img = document.createElement('img');
      img.alt = 'Foto percakapan';
      img.src = url;
      img.loading = 'lazy';
      img.referrerPolicy = 'same-origin';
      img.style.cssText = 'display:block;max-width:100%;width:min(230px,100%);height:auto;max-height:275px;object-fit:contain;border-radius:10px';
      img.addEventListener('error', () => {
        button.replaceChildren(node('small', 'ck-muted', 'Foto tidak dapat dibuka. Periksa sesi atau berkas.'));
        button.disabled = true;
      }, { once: true });
      button.append(img);
      button.addEventListener('click', () => openChatPhoto(url));
      return button;
    }

    const open = () => {
      overlay.hidden = false; body.classList.add('ck-chat-open');
      setInfo(''); refreshChat();
      q('[name="message"]', form)?.focus();
    };
    const close = () => { overlay.hidden = true; body.classList.remove('ck-chat-open'); };
    qa('[data-open-chat]').forEach(b => b.addEventListener('click', open));
    q('[data-close-chat]', overlay)?.addEventListener('click', close);
    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', e => { if (!overlay.hidden && e.key === 'Escape') close(); });
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (!form.reportValidity() || busy) return;
      const submit = q('[type="submit"]', form);
      if (!token) { setInfo('Sesi chat belum tersedia. Periksa koneksi server.', true); return; }
      const data = Object.fromEntries(new FormData(form).entries());
      data.csrf = token;
      submit.disabled = true;
      setInfo('Mengirim pesan…');
      try {
        const result = await jsonRequest('POST', data);
        if (result.ok !== true) throw new Error('Pesan belum terkonfirmasi');
        q('[name="message"]', form).value = '';
        setInfo('Pesan telah disimpan di server. Balasan petugas akan tampil pada riwayat chat.');
        await refreshChat();
      } catch (error) { setInfo(`Pesan gagal terkirim: ${error.message}. Teks Anda tidak dihapus.`, true); }
      finally { submit.disabled = false; }
    });
    setInterval(() => { if (!overlay.hidden && !document.hidden) refreshChat(); }, 12000);
  }
  async function checkIntegration() {
    const root = q('[data-integration-status]');
    if (!root) return;
    const cases = [
      ['deployment_status', 'Versi API terpasang'],
      ['health', 'Kesehatan API'],
      ['integrated_services_public', 'Katalog layanan'],
      ['boarding_public', 'Rumah kos terverifikasi'],
      ['review_public', 'Ulasan pengguna'],
      ['chat_v2548_status', 'Layanan chat aplikasi', 'chat_v2548.php'],
    ];
    root.replaceChildren(node('p', '', 'Sedang memeriksa endpoint publik…'));
    const results = await Promise.all(cases.map(async ([key, name, relativeEndpoint]) => {
      try {
        const data = await fetchPublic(key, 11000, relativeEndpoint || '');
        // API dan APK tidak harus memakai nomor versi yang sama.
        // Respons wajib berhasil; untuk deployment_status nomor rilis harus tersedia.
        const release = String(data.api_release ?? '').trim();
        const isReleaseCheck = key === 'deployment_status';
        const detail = isReleaseCheck
          ? `Rilis API ${release || 'tidak diketahui'}`
          : 'HTTP 200 · respons valid';
        return { name, detail, ok: !isReleaseCheck || release.length > 0 };
      } catch (error) { return { name, detail: String(error.message).slice(0, 100), ok: false }; }
    }));
    root.replaceChildren(...results.map(result => {
      const box = node('article', `ck-integrity-item ${result.ok ? 'is-good' : 'is-bad'}`);
      return append(box, node('b', '', result.name), node('span', '', result.ok ? '✓ Terhubung' : '! Perlu pemeriksaan'),
        node('small', '', result.detail));
    }));
  }

  document.addEventListener('cikoko:admin-panel-loaded', () => {
    if (q('[data-integration-status]')) {
      checkIntegration();
      q('[data-check-integration]')?.addEventListener('click', checkIntegration);
    }
    if (q('[data-reviews-list]')) loadReviews();
  });
  setupMenu();
  setupAdminNavigation();
  setupAnnouncements();
  setupChat();
  q('#ck-kos-search')?.addEventListener('input', () => renderKos(cachedKos));
  q('[data-check-integration]')?.addEventListener('click', checkIntegration);
  if (q('[data-api-services]')) loadServices();
  if (q('[data-kos-list]')) loadKos();
  if (q('[data-reviews-list]')) loadReviews();
  if (q('[data-integration-status]')) checkIntegration();
})();
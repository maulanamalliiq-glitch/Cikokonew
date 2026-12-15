const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {chromium, webkit} = require('playwright');

const root = process.cwd();
const css = readFileSync(root + '/cpanel/assets/cikoko-public-layout-2636.css', 'utf8');
const legacy = 'body.v3-site.ck-sync .ck-hero h1{color:#0c1a48} body.v3-site.ck-sync .ck-hero-copy>p{color:#526f92} .ck-sync .ck-all-kos{grid-template-columns:repeat(4,minmax(0,1fr))} .ck-sync .ck-kos-card{min-height:286px}';
const body = `
<section class="civic-spotlight"><div class="civic-spotlight-copy">
<span class="civic-kicker">Kelurahan Cikoko</span><h1>Layanan warga dalam satu tempat</h1><p>Ajukan layanan dan kirim laporan.</p>
<div class="civic-actions"><a class="civic-action civic-action-gold" href="#">Kirim laporan</a><a class="civic-action civic-action-outline" href="#">Cek status</a></div>
</div><figure class="civic-spotlight-photo"></figure></section>
<main class="civic-directory civic-kos"><header class="civic-directory-head"><div><h1>Rumah Kos Terverifikasi</h1><p>Cari rumah kos</p></div></header>
<div class="civic-directory-tools"><div class="civic-search"><label for="ck-kos-search">Cari nama kos</label><input id="ck-kos-search" type="search"></div></div>
<div class="ck-all-kos civic-results"><article class="ck-kos-card"><div class="ck-kos-cover"></div><div class="ck-kos-body"><div class="ck-kos-title"><h3>Contoh rumah kos dengan nama panjang</h3></div></div></article></div></main>
<section class="civic-directory civic-jumantik"><header class="civic-directory-head"><div><h1>Berita Jumantik Cikoko</h1></div></header>
<div class="civic-results"><article class="civic-result"><div class="civic-result-body"><span class="civic-status">Jentik tidak ditemukan</span><h3>Pemeriksaan Jumantik</h3></div></article></div></section>`;

(async () => {
  for (const engine of [chromium, webkit]) {
    const browser = await engine.launch();
    try {
      for (const width of [360, 768, 1440]) {
        const page = await browser.newPage({viewport:{width,height:900}});
        await page.setContent(`<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1"><style>${legacy}\n${css}</style><body class="v3-site ck-sync civic-layout">${body}</body>`);
        const measured = await page.evaluate(() => {
          const results = [...document.querySelectorAll('.civic-results')];
          return {
            titles: [...document.querySelectorAll('h1')].map(h => getComputedStyle(h).color),
            overflow: document.documentElement.scrollWidth - innerWidth,
            widthRatios: results.map(el => el.firstElementChild.offsetWidth / el.clientWidth),
          };
        });
        assert.deepEqual(measured.titles, Array(3).fill('rgb(255, 255, 255)'));
        assert(measured.overflow <= 0, `Horizontal overflow at ${width}px`);
        assert(measured.widthRatios.every(r => r > .95), 'Single card must fill its result area');
        await page.close();
      }
      console.log(engine.name() + ': titles, one-result layouts and responsive widths passed');
    } finally {
      await browser.close();
    }
  }
})().catch(error => { console.error(error); process.exitCode = 1; });

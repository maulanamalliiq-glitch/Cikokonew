const {chromium}=require('playwright');
(async()=>{
  const browser=await chromium.launch();
  try {
    const desktop=await browser.newPage({viewport:{width:1366,height:900}});
    await desktop.goto('http://127.0.0.1:8137/');
    await desktop.locator('.ck-web-more summary').click();
    await desktop.getByRole('link',{name:'Profil Kelurahan',exact:true}).click();
    await desktop.waitForFunction(()=>document.querySelector('#profil').closest('details').open);
    await desktop.goto('http://127.0.0.1:8137/');
    await desktop.screenshot({path:'dist/Pratinjau-Cikoko-Web-Desktop.png'});
    const mobile=await browser.newPage({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
    await mobile.goto('http://127.0.0.1:8137/');
    await mobile.locator('[data-menu-toggle]').click();
    if(await mobile.locator('[data-menu-toggle]').getAttribute('aria-expanded')!=='true')throw Error('Menu tidak terbuka');
    await mobile.locator('.ck-web-more summary').click();
    await mobile.getByRole('link',{name:'Informasi publik',exact:true}).first().click();
    await mobile.waitForFunction(()=>document.querySelector('#ppid').closest('details').open);
    await mobile.goto('http://127.0.0.1:8137/');
    if(await mobile.evaluate(()=>document.documentElement.scrollWidth > innerWidth))throw Error('Halaman meluber pada 390px');
    await mobile.screenshot({path:'dist/Pratinjau-Cikoko-Web-Ponsel.png'});
  }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});

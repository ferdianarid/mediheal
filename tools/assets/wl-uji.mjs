import p from 'puppeteer-core'; import fs from 'fs'; const k=JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-wl.json')),U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const page=async(w=1440)=>{const g=await (await b.createBrowserContext()).newPage(); g.on('pageerror',e=>errs.push(e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url())); await g.setViewport({width:w,height:900,isMobile:w<700,hasTouch:w<700}); return g;};
const T=(g,s)=>g.$eval(s,e=>e.innerText.replace(/\s+/g,' ').trim()).catch(()=>'-'), L=g=>g.evaluate(()=>localStorage.getItem('mh_wishlist')), go=async(g,u='wishlist/')=>{await g.goto(U+u,{waitUntil:'networkidle2'}); await ms(600);};
const ready=g=>g.waitForSelector('[data-mh-wishlist][aria-busy=false]',{timeout:20000});
// Tamu
let g=await page(); await go(g); await ready(g); console.log('kosong:',await T(g,'.mh-empty h2'),'| catatan:',await T(g,'.mh-wl__note'),'| saran:',await g.$$eval('.mh-wl__more .mh-card',e=>e.length));
await g.evaluate(ids=>localStorage.setItem('mh_wishlist',JSON.stringify(ids)),[k.gone,...k.ids.slice(0,6),999999]); await go(g); await ready(g);
console.log('isi:',await T(g,'.mh-wl__sum'),'| tombol:',await T(g,'.mh-wl__act'),'| kartu terakhir habis:',await g.$eval('[data-mh-wishlist] .mh-grid .mh-card:last-child',e=>e.classList.contains('is-gone')),'| id hilang dibuang:',!(await L(g)).includes('999999'));
await g.screenshot({path:D+'wl1-1440-isi.png',fullPage:true});
await g.click('[data-mh-wish-all]'); await ms(3500); console.log('setelah semua ke keranjang: keranjang',await T(g,'.mh-cart-count'),'| tombol:',await T(g,'.mh-wl__act'),'| toast:',await T(g,'.mh-toast'));
const n0=await g.$$eval('[data-mh-wishlist] .mh-grid .mh-card',e=>e.length); await g.click('[data-mh-wishlist] .mh-grid .mh-card:first-child .mh-wish'); await ms(2000); console.log('hapus satu:',n0,'->',await g.$$eval('[data-mh-wishlist] .mh-grid .mh-card',e=>e.length),'| toast:',await T(g,'.mh-toast'));
await g.screenshot({path:D+'wl1-1440-toast.png'}); await g.click('.mh-toast button'); await ms(2000); console.log('batalkan:',await g.$$eval('[data-mh-wishlist] .mh-grid .mh-card',e=>e.length));
await g.click('[data-mh-wish-clear]'); await ms(2000); console.log('kosongkan:',await T(g,'.mh-empty h2'),'| toast:',await T(g,'.mh-toast')); await g.click('.mh-toast button'); await ms(2000); console.log('batalkan kosongkan:',await g.$$eval('[data-mh-wishlist] .mh-grid .mh-card',e=>e.length));
// Akun: isi tamu digabung saat masuk
const local=JSON.parse(await L(g)); await go(g,'my-account/'); await g.type('#username','buyer@example.test'); await g.type('#password',k.pw); await Promise.all([g.waitForNavigation(),g.click('[name=login]')]);
await go(g); await ready(g); console.log('setelah masuk:',await T(g,'.mh-wl__sum'),'| catatan masuk hilang:',!(await g.$('.mh-wl__note')));
const h=await page(390); await go(h,'my-account/'); await h.type('#username','buyer@example.test'); await h.type('#password',k.pw); await Promise.all([h.waitForNavigation(),h.click('[name=login]')]);
await go(h); await ready(h); console.log('perangkat lain:',await h.$$eval('[data-mh-wishlist] .mh-grid .mh-card',e=>e.length),'kartu dari',local.length,'| sama urutan:',JSON.stringify(JSON.parse(await L(h)))===JSON.stringify(local));
await h.click('[data-mh-wishlist] .mh-grid .mh-card:first-child .mh-wish'); await ms(2500); await go(g,'shop/'); console.log('hapus di HP, tampil di laptop:',JSON.parse(await L(g)).length,'| hati di toko:',await g.$$eval('.mh-wish[aria-pressed=true]',e=>e.length));
await go(h,'my-account/customer-logout/'); const out=await h.$('a[href*="customer-logout"]'); if(out) await Promise.all([h.waitForNavigation().catch(()=>{}),out.click()]); await go(h); await ready(h); console.log('setelah keluar:',await T(h,'.mh-empty h2'),'| browser:',await L(h));
// Lebar
for(const w of [1440,1024,768,390,320]){const x=await page(w); await go(x); await x.evaluate(ids=>localStorage.setItem('mh_wishlist',JSON.stringify(ids)),[k.gone,...k.ids.slice(0,5)]); await go(x); await ready(x); await ms(500); await x.screenshot({path:`${D}wl1-${w}.png`,fullPage:true}); console.log(w,'lebar',await x.evaluate(()=>document.documentElement.scrollWidth),'| target kecil:',await x.$$eval('.mh-wl :is(a,button)',e=>e.filter(y=>y.offsetParent&&y.getBoundingClientRect().height<40).map(y=>y.innerText||y.className).join(', ')||'-'));
 if(w===390||w===1024){await x.evaluate(()=>localStorage.removeItem('mh_wishlist')); await go(x); await ready(x); await x.screenshot({path:`${D}wl1-${w}-kosong.png`,fullPage:true});}}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

// Uji halaman Pengembalian: node rt-uji.mjs (butuh .local/uji-rt.json)
import p from 'puppeteer-core'; import fs from 'fs'; const k=JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-rt.json')),U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const page=async(w=1440)=>{const g=await (await b.createBrowserContext()).newPage(); g.on('pageerror',e=>errs.push(e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url())); await g.setViewport({width:w,height:900,isMobile:w<700,hasTouch:w<700}); return g;};
const T=(g,s)=>g.$eval(s,e=>e.innerText.replace(/\s+/g,' ').trim()).catch(()=>'-');
let g=await page(); await g.goto(U+'pengembalian/',{waitUntil:'networkidle2'});
console.log('tamu ringkasan:',await T(g,'.mh-ret__facts')); console.log('   pesanan tampil:',!!(await g.$('.mh-ret__orders')),'| tombol:',await g.$eval('.mh-ret__go .mh-btn',a=>a.innerText+' -> '+a.getAttribute('href').replace(location.origin,'')));
console.log('   119:',await g.$eval('a[href="tel:119"]',a=>a.closest('p').className),'| daftar isi:',await g.$$eval('.mh-legal__toc a',e=>e.length));
await g.click('.mh-ret__how'); await ms(1200); console.log('   Lihat caranya -> atas judul',await g.$eval('#cara-melapor',e=>Math.round(e.getBoundingClientRect().top)));
const h=await page(390); await h.goto(U+'my-account/',{waitUntil:'networkidle2'}); await h.type('#username','buyer@example.test'); await h.type('#password',k.pw); await Promise.all([h.waitForNavigation(),h.click('[name=login]')]);
await h.goto(U+'pengembalian/',{waitUntil:'networkidle2'}); console.log('pembeli:',await T(h,'.mh-ret__orders'));
console.log('   hanya pesanan selesai baru:',await h.$$eval('.mh-ret__pick',e=>e.map(a=>new URL(a.href).searchParams.get('pesanan')).join(',')),'(harus',k.orders[0]+')');
await h.screenshot({path:D+'rt2-390-pembeli.png',fullPage:true});
await Promise.all([h.waitForNavigation(),h.click('.mh-ret__pick')]); await ms(500); console.log('   ke kontak: topik',await h.$eval('[name=msg_topic]:checked',e=>e.value),'| pesanan',await h.$eval('#msg_order',e=>e.value),'| saran',await T(h,'[data-mh-msg-hint]'));
for(const w of [1440,1024,768,390,320]){const x=await page(w); await x.goto(U+'pengembalian/',{waitUntil:'networkidle2'}); await x.screenshot({path:`${D}rt2-${w}.png`,fullPage:true}); console.log(w,'lebar',await x.evaluate(()=>document.documentElement.scrollWidth),'| target kecil:',await x.$$eval('.mh-ret a, .mh-ret-note a',e=>e.filter(y=>y.getBoundingClientRect().height<24).map(y=>y.innerText.slice(0,18)).join(', ')||'-'));}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

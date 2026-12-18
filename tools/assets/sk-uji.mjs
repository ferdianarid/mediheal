// Uji halaman Syarat dan halaman kebijakan lain: node sk-uji.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const page=async(w=1440)=>{const g=await (await b.createBrowserContext()).newPage(); g.on('pageerror',e=>errs.push(e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url())); await g.setViewport({width:w,height:900,isMobile:w<700,hasTouch:w<700}); return g;};
const T=(g,s)=>g.$eval(s,e=>e.innerText.replace(/\s+/g,' ').trim()).catch(()=>'-');
let g=await page(); await g.goto(U+'syarat-ketentuan/',{waitUntil:'networkidle2'});
console.log('ringkasan:',await g.$$eval('.mh-doc-sum li',e=>e.map(l=>l.querySelector('strong').innerText+' -> '+(l.querySelector('a')?.getAttribute('href').replace(location.origin,'')||'-')).join(' | ')));
console.log('nomor judul:',await g.$$eval('.mh-legal__body > h2',e=>e.slice(0,3).map(h=>getComputedStyle(h,'::before').content).join(',')),'| larangan:',await g.$$eval('.mh-doc-no li',e=>e.length),'item | darurat:',await g.$eval('.mh-doc-note--urgent a',a=>a.getAttribute('href')).catch(()=>'-'));
console.log('hubungi:',await g.$eval('.mh-contact__ask a',a=>a.innerText+' -> '+a.getAttribute('href').replace(location.origin,'')),'| tulisan lama:',(await g.content()).includes('belum tersedia'));
console.log('terkait:',await g.$$eval('.mh-doc-rel strong',e=>e.map(x=>x.innerText).join(', ')));
await g.click('.mh-doc-sum li:nth-child(3) a'); await ms(1300); console.log('klik ringkasan resep -> aktif',await g.$eval('.mh-legal__toc a[aria-current]',a=>a.innerText).catch(()=>'-'),'| tombol HP di laptop tampil:',await g.$eval('[data-mh-toc-jump]',e=>getComputedStyle(e).display!=='none'));
const h=await page(390); await h.goto(U+'syarat-ketentuan/',{waitUntil:'networkidle2'}); console.log('HP awal: tombol',await h.$eval('[data-mh-toc-jump]',e=>e.hidden?'sembunyi':'tampil'));
await h.evaluate(()=>{const y=document.getElementById('kupon-dan-promo').getBoundingClientRect().top+scrollY-120;scrollTo(0,y)}); await ms(600); console.log('   setelah gulir: tombol',await h.$eval('[data-mh-toc-jump]',e=>e.hidden?'sembunyi':'tampil: '+e.innerText));
await h.screenshot({path:D+'sk2-hp-tombol.png'});
await h.click('[data-mh-toc-jump]'); await ms(1200); console.log('   klik tombol: daftar isi terbuka',await h.$eval('.mh-legal__toc details',d=>d.open),'| atas',await h.$eval('.mh-legal__toc',e=>Math.round(e.getBoundingClientRect().top)),'| fokus',await h.evaluate(()=>document.activeElement.innerText));
await h.screenshot({path:D+'sk2-hp-toc.png'});
for(const s of ['kebijakan-privasi','pengembalian']){const x=await page(); await x.goto(U+s+'/',{waitUntil:'networkidle2'}); console.log(s+': nomor',await x.$eval('.mh-legal',e=>e.classList.contains('mh-legal--numbered')),'| ringkasan syarat',!!(await x.$('.mh-doc-sum')),'| catatan',await x.$$eval('.mh-doc-note',e=>e.map(n=>n.className.replace('mh-doc-note','').trim()||'biasa').join(',')||'-'),'| terkait',await x.$$eval('.mh-doc-rel strong',e=>e.map(y=>y.innerText).join(', ')));}
for(const w of [1440,1024,768,390,320]){const x=await page(w); await x.goto(U+'syarat-ketentuan/',{waitUntil:'networkidle2'}); await x.screenshot({path:`${D}sk2-${w}.png`,fullPage:true}); console.log(w,'lebar',await x.evaluate(()=>document.documentElement.scrollWidth),'| target kecil:',await x.$$eval('.mh-doc-sum a, .mh-doc-rel a, .mh-contact__ask a',e=>e.filter(y=>y.getBoundingClientRect().height<44).map(y=>y.innerText.slice(0,18)).join(', ')||'-'));}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

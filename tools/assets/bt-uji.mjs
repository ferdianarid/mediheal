// Uji halaman Bantuan: node bt-uji.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/bantuan/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const page=async(w=1440,js=true)=>{const g=await (await b.createBrowserContext()).newPage(); await g.setJavaScriptEnabled(js); g.on('pageerror',e=>errs.push(e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url())); await g.setViewport({width:w,height:900,isMobile:w<700,hasTouch:w<700}); return g;};
const T=(g,s)=>g.$eval(s,e=>e.innerText.replace(/\s+/g,' ').trim()).catch(()=>'-');
const shown=g=>g.$$eval('[data-mh-faq-q-item]:not([hidden])',e=>e.map(d=>(d.open?'[buka] ':'')+d.querySelector('summary').innerText).join(' | '));
let g=await page(); await g.goto(U,{waitUntil:'networkidle2'});
console.log('topik:',await g.$$eval('[data-mh-faq-topic]',e=>e.map(a=>a.innerText.replace(/\s+/g,' ')+' '+a.querySelector('svg path,svg rect,svg circle').outerHTML.slice(0,18)).join(' / ')));
await g.type('[data-mh-faq-q]','ongkir'); await ms(400); console.log('cari "ongkir":',await T(g,'[data-mh-faq-status]'),'|',await shown(g),'| sorot:',await g.$$eval('.mh-faq__q mark',e=>e.map(m=>m.textContent).join(',')),'| populer tersembunyi:',await g.$eval('[data-mh-faq-popular]',e=>e.hidden));
await g.screenshot({path:D+'bt2-cari.png'});
await g.$eval('[data-mh-faq-q]',e=>e.value=''); await g.type('[data-mh-faq-q]','resep'); await ms(400); console.log('cari "resep":',await T(g,'[data-mh-faq-status]'),'| bagian tampil:',await g.$$eval('[data-mh-faq-sec]:not([hidden]) h2',e=>e.map(h=>h.innerText).join(',')));
await g.$eval('[data-mh-faq-q]',e=>e.value=''); await g.type('[data-mh-faq-q]','bayar gagal'); await ms(400); console.log('cari dua kata:',await shown(g));
await g.$eval('[data-mh-faq-q]',e=>e.value=''); await g.type('[data-mh-faq-q]','asuransi bpjs'); await ms(400); console.log('tidak ketemu:',await T(g,'[data-mh-faq-none] h2'),'| tombol:',await g.$eval('[data-mh-faq-ask]',a=>a.getAttribute('href').replace('http://localhost:8090','')));
await g.screenshot({path:D+'bt2-kosong.png'});
await g.keyboard.press('Escape'); await ms(300); console.log('Esc: kotak',JSON.stringify(await g.$eval('[data-mh-faq-q]',e=>e.value)),'| tampil',await g.$$eval('[data-mh-faq-q-item]:not([hidden])',e=>e.length),'| terbuka',await g.$$eval('[data-mh-faq-q-item][open]',e=>e.length));
// Buka-tutup halus
await g.click('#apakah-harus-punya-akun summary'); const h=[]; for(let i=0;i<6;i++){h.push(await g.$eval('#apakah-harus-punya-akun',e=>Math.round(e.getBoundingClientRect().height))); await ms(50);} console.log('tinggi saat membuka:',h.join('→'),'| alamat',await g.evaluate(()=>location.hash));
await g.click('#apakah-harus-punya-akun summary'); await ms(400); console.log('ditutup:',await g.$eval('#apakah-harus-punya-akun',e=>e.open),'| alamat',JSON.stringify(await g.evaluate(()=>location.hash)));
// Populer
await g.click('[data-mh-faq-popular] a:nth-child(1)'); await ms(1200); console.log('populer ongkir: terbuka',await g.$eval('#berapa-ongkirnya',e=>e.open),'| di layar',await g.$eval('#berapa-ongkirnya',e=>{const r=e.getBoundingClientRect();return Math.round(r.top)+'px'}),'| jawab:',(await T(g,'#berapa-ongkirnya .mh-faq__a')).slice(0,70));
// Topik aktif
await g.click('[data-mh-faq-topic][href="#akun"]'); await ms(1500); console.log('topik aktif setelah klik Akun:',await g.$eval('[data-mh-faq-topic][aria-current]',a=>a.innerText.replace(/\s+/g,' ')).catch(()=>'-'));
// Tautan langsung dan ?q=
const d=await page(390); await d.goto(U+'#saya-lupa-kata-sandi',{waitUntil:'networkidle2'}); await ms(800); console.log('tautan langsung HP: terbuka',await d.$eval('#saya-lupa-kata-sandi',e=>e.open),'| atas',await d.$eval('#saya-lupa-kata-sandi',e=>Math.round(e.getBoundingClientRect().top)),'| bar topik bawah',await d.$eval('.mh-faq__nav',e=>Math.round(e.getBoundingClientRect().bottom)));
await d.screenshot({path:D+'bt2-hp-tautan.png'});
await d.goto(U+'?q=kupon',{waitUntil:'networkidle2'}); await ms(400); console.log('?q=kupon:',await shown(d));
const n=await page(390,false); await n.goto(U,{waitUntil:'networkidle2'}); console.log('tanpa JS: kotak cari tersembunyi',await n.$eval('[data-mh-faq-search]',f=>getComputedStyle(f).display==='none'),'| pertanyaan',await n.$$eval('[data-mh-faq-q-item]',e=>e.length)); await n.click('#apakah-harus-punya-akun summary'); console.log('   tetap bisa dibuka',await n.$eval('#apakah-harus-punya-akun',e=>e.open));
for(const w of [1440,1024,768,390,320]){const x=await page(w); await x.goto(U,{waitUntil:'networkidle2'}); await x.click('#bagaimana-cara-memesan summary'); await ms(500); await x.screenshot({path:`${D}bt2-${w}.png`,fullPage:true}); console.log(w,'lebar',await x.evaluate(()=>document.documentElement.scrollWidth),'| target kecil:',await x.$$eval('.mh-faq :is(a,button,summary,input)',e=>e.filter(y=>y.offsetParent&&y.getBoundingClientRect().height<44&&!y.closest('.mh-faq__a')).map(y=>(y.innerText||y.className).slice(0,18)).join(', ')||'-'));}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

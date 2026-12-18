// Uji menu urutan di halaman belanja: node urut-uji.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const page=async(w=1440)=>{const g=await (await b.createBrowserContext()).newPage(); g.on('pageerror',e=>errs.push(e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url())); await g.setViewport({width:w,height:900,isMobile:w<700,hasTouch:w<700}); return g;};
const names=g=>g.$$eval('.mh-products, ul.products li.product h2, ul.products li.product .woocommerce-loop-product__title',e=>e.slice(0,3).map(x=>x.innerText.slice(0,22)).join(' / '));
let g=await page(); await g.goto(U+'shop/',{waitUntil:'networkidle2'});
console.log('select lama ada:',!!(await g.$('select.orderby')),'| tombol:',await g.$eval('.mh-sort summary',e=>e.innerText.trim()));
await g.click('.mh-sort summary'); await ms(300); await g.screenshot({path:D+'urut-1440.png',clip:{x:700,y:0,width:740,height:700}});
console.log('pilihan:',await g.$$eval('.mh-sort li a',e=>e.map(a=>a.innerText.trim()+(a.hasAttribute('aria-current')?'*':'')).join(' | ')));
await g.click('.mh-range:not(.mh-sort) summary'); await ms(200); console.log('buka Harga -> urutan tertutup:',!(await g.$eval('.mh-sort',d=>d.open)));
await g.mouse.click(30,600); await ms(200); console.log('klik di luar -> Harga tertutup:',!(await g.$eval('.mh-range',d=>d.open)));
await Promise.all([g.waitForNavigation({waitUntil:'networkidle2'}),(async()=>{await g.click('.mh-sort summary');await ms(200);await g.click('.mh-sort li:nth-child(4) a');})()]);
console.log('pilih ke-4 ->',g.url().replace(U,''),'| tombol:',await g.$eval('.mh-sort summary',e=>e.innerText.trim()),'| hijau:',await g.$eval('.mh-sort summary',e=>e.hasAttribute('aria-current')));
// gabung dengan filter
await g.goto(U+'shop/?orderby=price&promo=1',{waitUntil:'networkidle2'}); console.log('promo+harga:',await g.$$eval('.mh-sort li a',e=>e.map(a=>a.getAttribute('href').replace(location.origin,'')).join('  ')));
console.log('promo tetap pakai urutan:',await g.$eval('.mh-range:not(.mh-sort) li a',a=>a.getAttribute('href')).then(h=>h.includes('orderby=price')));
// keyboard
await g.goto(U+'shop/',{waitUntil:'networkidle2'}); await g.focus('.mh-sort summary'); await g.keyboard.press('ArrowDown'); await ms(100); const f1=await g.evaluate(()=>document.activeElement.innerText); await g.keyboard.press('ArrowDown'); const f2=await g.evaluate(()=>document.activeElement.innerText); await g.keyboard.press('Escape'); console.log('keyboard:',f1,'->',f2,'| esc tutup:',!(await g.$eval('.mh-sort',d=>d.open)),'fokus balik:',await g.evaluate(()=>document.activeElement.tagName));
// kategori dan pencarian
await g.goto(U+'?s=vitamin&post_type=product',{waitUntil:'networkidle2'}); console.log('pencarian:',await g.$eval('.mh-sort summary',e=>e.innerText.trim()).catch(()=>'-'),'|',await g.$$eval('.mh-sort li a',e=>e.map(a=>a.innerText.trim()+(a.hasAttribute('aria-current')?'*':'')).join(', ')));
for(const w of [1024,768,390,320]){const h=await page(w); await h.goto(U+'shop/?orderby=price-desc',{waitUntil:'networkidle2'}); await h.click('.mh-sort summary'); await ms(300); const r=await h.$eval('.mh-sort .mh-range__box',e=>{const b=e.getBoundingClientRect();return Math.round(b.left)+'-'+Math.round(b.right)}); console.log(w,'lebar',await h.evaluate(()=>document.documentElement.scrollWidth),'| kotak',r,'| alat satu baris:',await h.$$eval('.mh-tools > *',e=>new Set(e.map(x=>Math.round(x.getBoundingClientRect().top))).size===1)); if(w===390||w===768) await h.screenshot({path:`${D}urut-${w}.png`,clip:{x:0,y:0,width:w,height:760}});}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

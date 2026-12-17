// Bagian "Sering dibeli" di keranjang berisi: tambah, kosongkan, tampilan HP dan 1200: node krj4.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
for(const [w,h] of [[390,812],[768,1000],[1200,760]]){const g=await (await b.createBrowserContext()).newPage(); const errs=[]; g.on('pageerror',e=>errs.push(e.message)); await g.setViewport({width:w,height:h,isMobile:w<900,hasTouch:w<900}); await g.goto(U+'shop/',{waitUntil:'load'}); await g.$$eval('.mh-card .ajax_add_to_cart',e=>e[0].click()); await ms(2000); await g.goto(U+'cart/',{waitUntil:'load'}); await ms(500); await g.screenshot({path:D+'kb-'+w+'.png',fullPage:true});
const st=()=>g.evaluate(()=>document.querySelectorAll('.mh-cart-list .cart_item').length+' baris, ikon '+document.querySelector('.mh-cart-count').innerText+', total '+(document.querySelector('.order-total td')?.innerText||'-')+', terlaris '+document.querySelectorAll('.mh-cart-best').length);
console.log(w,'lebar',await g.evaluate(()=>document.documentElement.scrollWidth),'| tombol patah',await g.$$eval('.mh-cart-best .ajax_add_to_cart',e=>e.filter(x=>x.offsetParent&&x.offsetHeight>54).length),'|',await st());
await g.$eval('.mh-cart-best .ajax_add_to_cart',e=>e.click()); await ms(4000); console.log('  tambah:',await st());
await g.click('[data-mh-step="1"]'); await ms(3000); console.log('  +1:',await st());
while(await g.$('.mh-cart-list .product-remove a')){await g.$eval('.mh-cart-list .product-remove a',e=>e.click()); await ms(3000);} console.log('  kosong:',await g.$eval('.mh-empty h2',e=>e.innerText),'|',await st()); await g.screenshot({path:D+'kbk-'+w+'.png',fullPage:true}); console.log('  ',errs.join()||'tanpa galat');}
await b.close();

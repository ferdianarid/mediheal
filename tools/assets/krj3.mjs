// Ringkasan keranjang menempel saat digulir: node krj3.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
for(const [w,h] of [[1440,800],[1024,700]]){const g=await (await b.createBrowserContext()).newPage(); await g.setViewport({width:w,height:h}); let have=0;
for(const n of [1,3,7]){await g.goto(U+'shop/',{waitUntil:'load'}); for(;have<n;have++){await g.$$eval('.mh-card .ajax_add_to_cart',(e,i)=>e[i].click(),have); await ms(1800);} await g.goto(U+'cart/',{waitUntil:'load'}); await ms(500);
const r=await g.evaluate(async()=>{const s=document.querySelector('.cart-collaterals'),H=document.querySelector('.mh-header'),f=document.querySelector('.woocommerce-cart-form'),o=[]; for(const y of [0,100,200,300,400,600]){scrollTo({top:y,behavior:'instant'}); await new Promise(r=>setTimeout(r,380)); o.push(Math.round(scrollY)+':'+Math.round(s.getBoundingClientRect().top-H.getBoundingClientRect().bottom));} const bad=[]; for(let e=s.parentElement;e;e=e.parentElement){const c=getComputedStyle(e);if(!/^(visible|clip)/.test(c.overflowX+c.overflowY))bad.push(e.className+' '+c.overflow);} return {posisi:getComputedStyle(s).position,daftar:f.offsetHeight,ringkasan:s.offsetHeight,area:s.parentElement.offsetHeight,jarak:o.join('  '),overflow:bad};});
console.log(w,n+' barang',JSON.stringify(r)); await g.screenshot({path:D+'ks-'+w+'-'+n+'.png'});}}
await b.close();

// Uji tampilan dan isian checkout: node co.mjs <lebar> <awalan>
import p from 'puppeteer-core'; import {randomBytes} from 'crypto';
const [,,w,pre]=process.argv,U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t)),E='buyer@example.test',PW='Uji-'+randomBytes(9).toString('base64url');
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const g=await (await b.createBrowserContext()).newPage(); g.on('pageerror',e=>errs.push(e.message));
await g.setViewport({width:+w,height:+w<700?812:900,isMobile:+w<700,hasTouch:+w<700});
const shot=(n,full=true)=>g.screenshot({path:D+pre+'co-'+n+'.png',fullPage:full});
await g.goto(U+'shop/',{waitUntil:'load'}); for(const i of [0,0,1]){await g.$$eval('.mh-card .ajax_add_to_cart',(e,i)=>e[i].click(),i); await ms(2200);}
// kota dipilih di header -> provinsi ikut
await g.goto(U+'checkout/',{waitUntil:'load'}); await ms(2500); await shot('0');
const vis=s=>g.$eval(s,e=>!!e.offsetParent).catch(()=>'tidak ada');
console.log('lebar',await g.evaluate(()=>document.documentElement.scrollWidth),'/',w,'| tinggi',await g.evaluate(()=>document.documentElement.scrollHeight),'| ringkasan terbuka',await g.$eval('.mh-co__sum',e=>e.open));
console.log('kolom terlihat:',await g.$$eval('.mh-co :is(input,select,textarea)',e=>e.filter(x=>x.offsetParent||x.classList.contains('select2-hidden-accessible')&&x.parentElement.offsetParent).map(x=>(x.id||x.name)+'['+(x.labels?.[0]?.innerText||'').replace(/\s+/g,' ').trim()+']').join(', ')));
console.log('tombol:',await g.$eval('#place_order',e=>e.innerText));
await g.evaluate(()=>{document.querySelector('.mh-co__sum').open=true;});
const coupon=async c=>{await g.$eval('#mh_coupon',e=>{e.value='';}); await g.type('#mh_coupon',c); await g.click('[data-mh-coupon]'); await ms(5000); return (await g.$eval('#mh-coupon-msg',e=>(e.classList.contains('is-bad')?'SALAH ':'OK ')+e.innerText))+' | total '+await g.$eval('.mh-co__total',e=>e.textContent)+' | tombol '+await g.$eval('#place_order',e=>e.innerText);};
console.log('kupon ngawur:',await coupon('ABCXYZ')); console.log('kupon SEHAT10:',await coupon('SEHAT10')); await shot('1');
await g.click('.woocommerce-remove-coupon').catch(e=>console.log('hapus kupon:',e.message)); await ms(5000); console.log('setelah hapus:',await g.$eval('.mh-co__total',e=>e.textContent),'| pesan',await g.$$eval('.woocommerce-message,.woocommerce-info',e=>e.map(x=>x.innerText.trim()).join('/')));
// kosong semua
await g.$eval('#billing_city',e=>{e.value='';}); await g.$eval('#place_order',e=>e.click()); await ms(5000);
console.log('kosong:',await g.$$eval('.woocommerce-NoticeGroup-checkout li',e=>e.map(x=>x.innerText.trim()).join(' | '))); console.log('di kolom:',await g.$$eval('.checkout-inline-error-message',e=>e.map(x=>x.innerText.trim()).join(' | '))); await shot('2');
// penerima lain, nomor dan kode pos salah
const set=async o=>{await g.evaluate(o=>{for(const[k,v]of Object.entries(o)){const x=document.getElementById(k);if(!x){console.log(k);continue;}x.value=v;x.dispatchEvent(new Event('change',{bubbles:true}));}},o); await ms(3000);};
await set({billing_first_name:'Budi Santoso Putra',billing_address_1:'Jl. Uji No. 1',billing_city:'Jakarta',billing_postcode:'101',billing_phone:'12',billing_email:E,account_password:PW});
await g.click('#ship-to-different-address-checkbox'); await ms(1500); await shot('3');
await set({shipping_first_name:'Siti Aminah',shipping_phone:'',shipping_address_1:'Jl. Dua No. 2',shipping_city:'Bandung',shipping_postcode:'40111'});
const order=()=>g.$eval('#place_order',e=>{const t=document.querySelector('#terms');if(t)t.checked=true;e.click();});
await order(); await ms(5000); console.log('salah:',await g.$$eval('.woocommerce-NoticeGroup-checkout li',e=>e.map(x=>x.innerText.trim()).join(' | ')));
await set({billing_postcode:'10110',billing_phone:'0812-0000-0000',shipping_phone:'0813 1111 2222'});
await g.$eval('#payment_method_cod',e=>e.click()); await ms(600); console.log('tombol COD:',await g.$eval('#place_order',e=>e.innerText));
await Promise.all([g.waitForNavigation({timeout:60000}).catch(async e=>console.log('TIDAK PINDAH',await g.$$eval('.woocommerce-NoticeGroup-checkout li',e=>e.map(x=>x.innerText).join('|')))),order()]); await ms(800);
console.log('selesai:',await g.$eval('h1',e=>e.innerText),'|',await g.$$eval('address',e=>e.map(x=>x.innerText.replace(/\s+/g,' ')).join(' || ')));
// pembeli lama
await g.goto(U+'shop/',{waitUntil:'load'}); await g.$eval('.mh-card .ajax_add_to_cart',e=>e.click()); await ms(2200); await g.goto(U+'checkout/',{waitUntil:'load'}); await ms(2500); await shot('4');
console.log('kembali: nama',await g.$eval('#billing_first_name',e=>e.value),'| penerima',await g.$eval('#shipping_first_name',e=>e.value),'| sandi',await vis('#account_password'),'| login',await vis('.showlogin'));
console.log(errs.join('\n')||'tanpa galat'); await b.close();

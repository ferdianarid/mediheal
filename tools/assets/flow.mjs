// Uji alur belanja lengkap: node flow.mjs <lebar> <awalan>
import p from 'puppeteer-core'; const [,,w,pre]=process.argv, U='http://localhost:8090/', D='D:/pharamacy/tools/shots/';
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const g=await b.newPage(); const errs=[];
g.on('pageerror',e=>errs.push('JS '+e.message)); g.on('response',r=>r.status()>=400&&errs.push(r.status()+' '+r.url()));
await g.setViewport({width:+w,height:+w<700?844:1000,isMobile:+w<700,hasTouch:+w<700}); const ms=t=>new Promise(r=>setTimeout(r,t));
const go=async u=>{await g.goto(U+u,{waitUntil:'load',timeout:60000});await ms(700);}; 
const shot=async n=>{await g.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=500){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,60));}scrollTo({top:0,behavior:'instant'});});await ms(900);await g.screenshot({path:D+pre+n+'.png',fullPage:true});const o=await g.evaluate(()=>document.documentElement.scrollWidth-innerWidth);console.log(n,g.url().replace(U,'/'),'overflowX',o);};
const txt=s=>g.$eval(s,e=>e.innerText.trim().replace(/\s+/g,' ')).catch(()=>'(tidak ada)');
await go('shop/'); await shot('shop');
const card='.mh-card'; await g.$eval(card+' .ajax_add_to_cart',e=>e.click()); await ms(2500); console.log('badge setelah AJAX:',await txt('.mh-cart-count'),'| toast:',await txt('.mh-toast'));
await g.$eval(card+' .mh-wish',e=>e.click()); await ms(300);
await go('product/curalet-loratadine-allergy-relief-tablets-10-mg/'); await shot('product');
await g.$eval('form.cart .qty',e=>e.value=2); await g.$eval('.single_add_to_cart_button',e=>e.click()); await ms(2500); console.log('badge setelah halaman produk:',await txt('.mh-cart-count'));
await go('wishlist/'); await g.waitForSelector('.mh-wishlist .mh-grid, .mh-wishlist .mh-empty',{timeout:20000}); console.log('wishlist:',await g.$$eval('.mh-wishlist .mh-card',e=>e.length),'kartu');
await go('cart/'); await shot('cart'); console.log('total:',await txt('.order-total td'));
await go('checkout/');
const f={billing_first_name:'Test',billing_last_name:'Buyer',billing_address_1:'Jl. Uji No. 1',billing_city:'Jakarta',billing_postcode:'10110',billing_phone:'081200000000',billing_email:'buyer@example.test',account_password:'Uji-'+Math.random().toString(36).slice(2)+'-Aa9'};
for(const[k,v]of Object.entries(f)){const e=await g.$('#'+k);if(e){await g.$eval('#'+k,(x,v)=>{x.value=v;x.dispatchEvent(new Event('change',{bubbles:true}));},v).catch(()=>{});}else console.log('kolom tidak ada:',k);}
await ms(2500); await shot('checkout'); console.log('negara',await g.$eval('#billing_country',e=>e.value).catch(()=>'-'),'| bayar:',await txt('.payment_methods'));
await Promise.all([g.waitForNavigation({timeout:60000}).catch(e=>console.log('TIDAK PINDAH:',e.message)),g.evaluate(()=>{const t=document.querySelector('#terms');if(t)t.checked=true;document.querySelector('#place_order').click();})]); await ms(800); await shot('thanks'); console.log(await txt('h1'),'|',await txt('.woocommerce-error'),'| badge',await txt('.mh-cart-count'));
for(const[u,n]of[['my-account/','account'],['upload-prescription/','rx'],['?s=omega&post_type=product','search'],['nope','404']]){await go(u);await shot(n);}
console.log(errs.join('\n')||'tanpa galat'); await b.close();

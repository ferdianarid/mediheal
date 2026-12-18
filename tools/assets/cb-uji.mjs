// Uji alur cashback: keranjang -> checkout -> pesanan selesai -> voucher -> batal.
// Jalankan dulu: tools/php.sh tools/account-fixtures.php 0   (hapus sesudahnya dengan tools/clean-tests.php)
import p from 'puppeteer-core'; import fs from 'fs'; import { execSync } from 'child_process';
const U='http://localhost:8090/', ms=t=>new Promise(r=>setTimeout(r,t)), php=s=>{fs.writeFileSync('D:/pharamacy/.local/cb.php','<?php require "D:/pharamacy/tools/boot.php"; '+s);const o=execSync('bash D:/pharamacy/tools/php.sh D:/pharamacy/.local/cb.php').toString().trim();fs.unlinkSync('D:/pharamacy/.local/cb.php');return o;};
const kuki=JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-kuki.json','utf8'));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const g=await b.newPage(); const errs=[];
g.on('pageerror',e=>errs.push('JS '+e.message)); await g.setViewport({width:1280,height:900});
await g.setCookie({name:kuki.name,value:kuki.value,domain:'localhost',path:'/'});
const txt=s=>g.$eval(s,e=>e.innerText.trim().replace(/\s+/g,' ')).catch(()=>'(tidak ada)');
for (const id of [222,197]) await g.goto(U+'?add-to-cart='+id,{waitUntil:'load',timeout:60000});
await g.goto(U+'cart/',{waitUntil:'load'}); console.log('keranjang:',await txt('.mh-cb-row'));
await g.goto(U+'checkout/',{waitUntil:'networkidle2',timeout:60000}); await ms(1500); console.log('checkout:',await txt('#order_review .mh-cb-row'));
await Promise.all([g.waitForNavigation({timeout:60000}).catch(e=>console.log('tidak pindah',e.message)),g.evaluate(()=>{const t=document.querySelector('#terms');if(t)t.checked=true;document.querySelector('#place_order').click();})]); await ms(1500);
const oid=(g.url().match(/order-received\/(\d+)/)||g.url().match(/order(?:-pay)?\/(\d+)/)||[])[1]; console.log('pesanan:',oid,'|',g.url().replace(U,'/').split('?')[0],'|',await txt('.woocommerce-error'));
if(!oid){console.log(errs);await b.close();process.exit(1);}
console.log('catatan di halaman terima kasih:',await txt('.mh-cb-note'));
console.log('data pesanan:',php(`$o=wc_get_order(${oid}); echo $o->get_meta('_mh_cashback_total'),' | baris: ',implode(',',array_map(fn($i)=>$i->get_meta('_mh_cashback'),array_values($o->get_items())));`));
console.log('selesaikan:',php(`add_filter('pre_wp_mail','__return_true'); $o=wc_get_order(${oid}); $o->update_status('completed'); $o=wc_get_order(${oid}); $c=new WC_Coupon((int)$o->get_meta('_mh_cashback_coupon')); echo strtoupper($c->get_code()),' ',$c->get_amount(),' batas ',$c->get_date_expires()->date('Y-m-d'),' email ',implode('/',$c->get_email_restrictions()),' pemakaian ',$c->get_usage_limit();`));
await g.goto(U+'voucher/',{waitUntil:'load'}); console.log('voucher:',await g.$$eval('.mh-coupon',e=>e.map(c=>(c.querySelector('.mh-coupon__tag')?.innerText||'')+' '+c.querySelector('code').innerText).filter(x=>x.trim()).slice(0,2).join(' | ')));
await g.goto(U+'my-account/view-order/'+oid+'/',{waitUntil:'load'}); console.log('detail pesanan:',await txt('.mh-cb-note'));
console.log('kirim ulang tidak dobel:',php(`do_action('woocommerce_order_status_completed',${oid}); echo count(get_posts(['post_type'=>'shop_coupon','meta_key'=>'_mh_cashback_order','meta_value'=>${oid},'numberposts'=>-1]));`));
console.log('batalkan:',php(`$o=wc_get_order(${oid}); $id=(int)$o->get_meta('_mh_cashback_coupon'); $o->update_status('cancelled'); echo get_post_status($id),' | ',implode(' / ',array_map(fn($n)=>$n->content,array_slice(wc_get_order_notes(['order_id'=>${oid}]),0,2)));`));
await g.goto(U+'voucher/',{waitUntil:'load'}); console.log('voucher setelah batal:',await g.$$eval('.mh-coupon__tag',e=>e.map(x=>x.innerText).join(',')||'-'));
console.log(errs.join('\n')||'tanpa galat'); await b.close();

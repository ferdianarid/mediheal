// Uji penanda aktif daftar isi halaman kebijakan: node toc-uji.mjs
import p from 'puppeteer-core'; const U='http://localhost:8090/',D='D:/pharamacy/tools/shots/',ms=t=>new Promise(r=>setTimeout(r,t));
const b=await p.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const errs=[];
const act=g=>g.$$eval('.mh-legal__toc a[aria-current]',e=>e.map(a=>a.innerText).join(',')||'-');
for(const s of ['pengembalian','syarat-ketentuan','kebijakan-privasi']){
	const g=await b.newPage(); g.on('pageerror',e=>errs.push(s+': '+e.message)); await g.setViewport({width:1440,height:900}); await g.goto(U+s+'/',{waitUntil:'networkidle2'});
	const out=['awal '+await act(g)];
	const n=await g.$$eval('.mh-legal__toc a',e=>e.length);
	for(const i of [2,Math.ceil(n/2),n]){ await g.click(`.mh-legal__toc li:nth-child(${i}) a`); await ms(1500); out.push(`klik ${i} -> `+await act(g)); }
	await g.evaluate(()=>scrollTo(0,0)); await ms(400); out.push('atas '+await act(g));
	await g.evaluate(()=>scrollTo(0,document.documentElement.scrollHeight)); await ms(400); out.push('bawah '+await act(g));
	console.log(s+' ('+n+' bagian):',out.join(' | '));
	if(s==='syarat-ketentuan'){ await g.click('.mh-legal__toc li:nth-child(3) a'); await ms(1500); await g.screenshot({path:D+'toc-1440.png'}); }
	await g.close();
}
const h=await b.newPage(); await h.setViewport({width:390,height:844,isMobile:true,hasTouch:true}); await h.goto(U+'pengembalian/',{waitUntil:'networkidle2'}); await h.click('.mh-legal__toc summary'); await h.evaluate(()=>document.getElementById('cara-melapor').scrollIntoView()); await ms(500); await h.evaluate(()=>scrollTo(0,0)); await ms(300); await h.evaluate(()=>{const y=document.getElementById('pengembalian-dana').getBoundingClientRect().top+scrollY-150;scrollTo(0,y)}); await ms(400); console.log('HP aktif:',await act(h),'| lebar',await h.evaluate(()=>document.documentElement.scrollWidth));
console.log(errs.join('\n')||'tanpa galat'); await b.close();

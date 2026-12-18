// Gambar pratinjau README: node readme-shots.mjs  (hasil di docs/preview, diambil sebagai pengunjung tanpa akun)
import p from 'puppeteer-core'; import fs from 'fs';
const U = 'http://localhost:8090/', OUT = 'D:/pharamacy/docs/preview/', TMP = 'D:/pharamacy/tools/shots/', ms = t => new Promise(r => setTimeout(r, t));
fs.mkdirSync(OUT, { recursive: true });
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const open = async (w, h, url) => {
	const g = await b.newPage();
	await g.setViewport({ width: w, height: h, isMobile: w < 700, hasTouch: w < 700, deviceScaleFactor: w < 700 ? 2 : 1 });
	await g.goto(U + url, { waitUntil: 'networkidle2', timeout: 90000 });
	await g.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(r => setTimeout(r, 50)); } scrollTo(0, 0); });
	await ms(1500); return g;
};
const at = async (g, sel, off = 0) => { await g.evaluate((s, o) => { const e = document.querySelector(s); scrollTo(0, e.getBoundingClientRect().top + scrollY - o); }, sel, off); await ms(900); };

// Bahan mentah
let g = await open(1440, 860, ''); await g.screenshot({ path: TMP + 'rd-hero.png' });
await at(g, '.mh-dl-home', 0); await g.screenshot({ path: OUT + 'diskon-hari-ini.jpg', type: 'jpeg', quality: 84 });
g = await open(390, 844, ''); await g.screenshot({ path: TMP + 'rd-hero-hp.png' });
g = await open(1440, 900, 'promo/'); await at(g, 'h1', 170); await g.screenshot({ path: OUT + 'promo.jpg', type: 'jpeg', quality: 84 });
g = await open(1440, 900, 'shop/'); await at(g, 'h1', 170); await g.screenshot({ path: OUT + 'belanja.jpg', type: 'jpeg', quality: 84 });
g = await open(1440, 900, 'voucher/'); await at(g, 'h1', 170); await g.screenshot({ path: OUT + 'voucher.jpg', type: 'jpeg', quality: 84 });
g = await open(390, 844, 'promo/'); await at(g, 'h1', 90); await g.screenshot({ path: TMP + 'rd-promo-hp.png' });
g = await open(390, 844, 'bantuan/'); await at(g, 'h1', 90); await g.screenshot({ path: TMP + 'rd-bantuan-hp.png' });

// Gabungan hero: laptop dan HP di satu bingkai
const img = f => 'data:image/png;base64,' + fs.readFileSync(TMP + f).toString('base64');
const frame = await b.newPage(); await frame.setViewport({ width: 1600, height: 900, deviceScaleFactor: 1 });
await frame.setContent(`<html><body style="margin:0;width:1600px;height:900px;overflow:hidden;background:radial-gradient(120% 90% at 0% 0%,#0f7a5a 0%,#065a43 55%,#04402f 100%);font-family:system-ui">
<div style="position:absolute;inset:0;background:radial-gradient(40% 40% at 92% 92%,rgba(212,245,40,.35),transparent 70%)"></div>
<div style="position:absolute;left:70px;top:70px;width:1220px;border-radius:18px;overflow:hidden;background:#fff;box-shadow:0 40px 90px rgba(0,0,0,.45)">
 <div style="height:34px;background:#eef1ec;display:flex;align-items:center;gap:8px;padding:0 16px"><i style="width:12px;height:12px;border-radius:50%;background:#ff5f57"></i><i style="width:12px;height:12px;border-radius:50%;background:#febc2e"></i><i style="width:12px;height:12px;border-radius:50%;background:#28c840"></i><span style="margin-left:18px;padding:4px 14px;border-radius:8px;background:#fff;color:#55615a;font-size:13px">mediheal · apotek online</span></div>
 <img src="${img('rd-hero.png')}" style="display:block;width:1220px">
</div>
<div style="position:absolute;right:70px;top:150px;width:300px;padding:12px;border-radius:46px;background:#0d1512;box-shadow:0 40px 90px rgba(0,0,0,.5)">
 <img src="${img('rd-hero-hp.png')}" style="display:block;width:300px;border-radius:36px">
</div></body></html>`);
await ms(600); await frame.screenshot({ path: OUT + 'hero.jpg', type: 'jpeg', quality: 88 });

// HP berjejer
const hp = await b.newPage(); await hp.setViewport({ width: 1600, height: 900, deviceScaleFactor: 1 });
const phone = f => `<div style="width:330px;padding:12px;border-radius:48px;background:#0d1512;box-shadow:0 30px 70px rgba(0,40,30,.35)"><img src="${img(f)}" style="display:block;width:330px;border-radius:38px"></div>`;
await hp.setContent(`<html><body style="margin:0;width:1600px;height:900px;background:#eef3ec;display:flex;align-items:center;justify-content:center;gap:56px">${phone('rd-hero-hp.png')}${phone('rd-promo-hp.png')}${phone('rd-bantuan-hp.png')}</body></html>`);
await ms(600); await hp.screenshot({ path: OUT + 'hp.jpg', type: 'jpeg', quality: 86 });
await b.close();
console.log(fs.readdirSync(OUT).map(f => f + ' ' + Math.round(fs.statSync(OUT + f).size / 1024) + ' KB').join('\n'));

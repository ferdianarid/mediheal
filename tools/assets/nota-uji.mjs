// Uji nota pesanan. Perlu: tools/account-fixtures.php 2, tools/admin-kuki.php, dan .local/uji-nota.json (pesanan lunas dan belum dibayar).
import p from 'puppeteer-core'; import fs from 'fs';
const U = 'http://localhost:8090/', S = 'D:/pharamacy/tools/shots/', ms = t => new Promise(r => setTimeout(r, t));
const buyer = JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-kuki.json', 'utf8'));
const admin = JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-admin.json', 'utf8'));
const ids = JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-nota.json', 'utf8'));
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const errs = [], ok = (c, m) => console.log((c ? 'LULUS ' : 'GAGAL ') + m);
const page = async (w, cookies = []) => {
	const ctx = await b.createBrowserContext(); const g = await ctx.newPage();
	g.on('pageerror', e => errs.push(e.message));
	await g.setViewport({ width: w, height: 900, isMobile: w < 700, hasTouch: w < 700 });
	for (const c of cookies) await g.setCookie({ domain: 'localhost', ...c });
	return g;
};
let g = await page(1440, [buyer]);
// Tombol di daftar pesanan dan detail pesanan
await g.goto(U + 'my-account/orders/', { waitUntil: 'networkidle2', timeout: 90000 });
const listBtn = await g.$$eval('.mh-ord', li => li.map(l => [l.innerText.match(/#\d+/)?.[0], !!l.querySelector('a.nota')]));
ok(listBtn.some(x => x[0] === '#' + ids.paid && x[1]) && listBtn.some(x => x[0] === '#' + ids.unpaid && !x[1]), 'daftar pesanan: tombol Nota hanya di pesanan lunas ' + JSON.stringify(listBtn));
await g.goto(U + 'my-account/view-order/' + ids.paid + '/', { waitUntil: 'networkidle2' });
ok(await g.$eval('.mh-od__act a.nota', a => a.textContent.trim() === 'Nota' && a.classList.contains('mh-btn--line')), 'detail pesanan: tombol Nota bergaris');
// Nota lunas
let r = await g.goto(U + 'nota/' + ids.paid + '/', { waitUntil: 'networkidle2' });
const n = await g.evaluate(() => ({ h1: document.querySelector('h1').textContent, stamp: document.querySelector('.stamp').textContent, no: document.querySelector('.doc b').textContent, rows: document.querySelectorAll('.items tbody tr').length, sum: [...document.querySelectorAll('.sum tr')].map(t => t.innerText.replace(/\s+/g, ' ')), meta: document.querySelector('.meta').innerText.replace(/\s+/g, ' '), font: document.fonts.check('16px Inter'), over: document.documentElement.scrollWidth - innerWidth, robots: document.querySelector('meta[name=robots]').content }));
ok(r.status() === 200 && n.h1 === 'Nota pembayaran' && n.stamp === 'Lunas' && /^INV-\d{8}-\d+$/.test(n.no), `nota lunas: ${n.h1}, cap ${n.stamp}, ${n.no}`);
ok(n.rows >= 1 && n.sum.at(-1).startsWith('Total'), 'barang ' + n.rows + ', ringkasan: ' + n.sum.join(' | '));
ok(n.meta.toLowerCase().includes('dibayar pada') && n.meta.includes('JNE1234567890') && n.meta.includes('Pembayaran online (demo)'), 'info: ' + n.meta);
ok(n.font && n.over <= 0 && n.robots.includes('noindex'), 'fon Inter, tidak meluber, tidak diindeks');
ok(r.headers()['cache-control']?.includes('no-store') || r.headers()['cache-control']?.includes('no-cache'), 'tidak disimpan di cache: ' + r.headers()['cache-control']);
await g.screenshot({ path: S + 'nota-1440.png', fullPage: true });
await g.pdf({ path: S + 'nota.pdf', format: 'A4', printBackground: true });
await g.emulateMediaType('print');
ok(await g.$eval('.bar', e => getComputedStyle(e).display === 'none'), 'saat dicetak, tombol atas disembunyikan');
await g.emulateMediaType('screen');
// Tagihan untuk pesanan belum dibayar
await g.goto(U + 'nota/' + ids.unpaid + '/', { waitUntil: 'networkidle2' });
ok(await g.evaluate(() => document.querySelector('h1').textContent === 'Tagihan' && document.querySelector('.stamp').textContent === 'Menunggu pembayaran'), 'pesanan belum dibayar menjadi Tagihan');
// Pesanan akun lain
r = await g.goto(U + 'nota/' + ids.other + '/', { waitUntil: 'networkidle2' });
ok(r.status() === 403, 'nota akun lain ditolak (' + r.status() + ')');
r = await g.goto(U + 'nota/999999/', { waitUntil: 'networkidle2' });
ok(r.status() === 404, 'nota tidak ada: 404');
await g.close();
// Tamu diarahkan ke halaman masuk
g = await page(1440);
await g.goto(U + 'nota/' + ids.paid + '/', { waitUntil: 'networkidle2' });
ok(g.url().includes('/my-account/') && decodeURIComponent(g.url()).includes('/nota/' + ids.paid), 'tamu diarahkan masuk lalu kembali ke nota');
await g.close();
// Admin bisa membuka nota siapa pun dan punya tombol di halaman pesanan
g = await page(1440, admin.c);
r = await g.goto(U + 'nota/' + ids.other + '/', { waitUntil: 'networkidle2' });
ok(r.status() === 200, 'admin membuka nota pesanan lain');
await g.goto(U + 'wp-admin/admin.php?page=wc-orders&action=edit&id=' + ids.paid, { waitUntil: 'networkidle2' });
ok(await g.$$eval('a.button', a => a.some(x => x.textContent.trim() === 'Cetak nota' && x.href.includes('/nota/'))), 'tombol Cetak nota di halaman pesanan admin');
await g.close();
// HP
g = await page(390, [buyer]);
await g.goto(U + 'nota/' + ids.paid + '/', { waitUntil: 'networkidle2' });
ok(await g.evaluate(() => document.documentElement.scrollWidth) <= 390, '390: tidak meluber');
await g.screenshot({ path: S + 'nota-390.png', fullPage: true });
await g.close();
console.log(errs.length ? 'GALAT:\n' + [...new Set(errs)].join('\n') : 'tanpa galat');
await b.close();

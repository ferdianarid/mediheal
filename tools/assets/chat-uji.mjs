// Uji chat apoteker. Perlu: tools/php.sh tools/account-fixtures.php 2 dan tools/admin-kuki.php (kuki admin sementara; hapus lagi dengan argumen hapus).
import p from 'puppeteer-core'; import fs from 'fs';
const U = 'http://localhost:8090/', S = 'D:/pharamacy/tools/shots/', ms = t => new Promise(r => setTimeout(r, t));
const buyer = JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-kuki.json', 'utf8'));
const admin = JSON.parse(fs.readFileSync('D:/pharamacy/.local/uji-admin.json', 'utf8'));
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const errs = [], ok = (c, m) => console.log((c ? 'LULUS ' : 'GAGAL ') + m);
const page = async (w, h, cookies = []) => {
	const ctx = await b.createBrowserContext(); const g = await ctx.newPage();
	g.on('pageerror', e => errs.push(e.message)); g.on('console', m => m.type() === 'error' && errs.push(m.text()));
	g.on('response', r => r.status() >= 400 && !r.url().includes('favicon') && errs.push(r.status() + ' ' + r.url()));
	await g.setViewport({ width: w, height: h, isMobile: w < 700, hasTouch: w < 700 });
	for (const c of cookies) await g.setCookie({ domain: 'localhost', ...c });
	return g;
};
const prod = await (await fetch(U + 'wp-json/wc/store/v1/products?per_page=1')).json();

// 1. Tamu
let g = await page(1440, 900);
await g.goto(U, { waitUntil: 'networkidle2', timeout: 90000 });
ok(await g.$eval('.mh-chat__fab', e => getComputedStyle(e).position === 'fixed' && e.innerText.trim() === 'Chat apoteker'), 'tombol chat mengambang untuk tamu');
await g.click('.mh-chat__fab'); await ms(400);
ok(await g.$eval('.mh-chat__guest', e => e.innerText.includes('Masuk untuk chat')), 'tamu diminta masuk');
const login = await g.$eval('.mh-chat__guest .mh-btn', e => e.href);
ok(login.includes('redirect_to=') && decodeURIComponent(login).includes('#chat'), 'tautan masuk kembali ke halaman dengan chat terbuka');
await g.$eval('.mh-chat', e => e.scrollIntoView()); await g.screenshot({ path: S + 'chat-tamu-1440.png' });
await g.keyboard.press('Escape'); await ms(200);
ok(await g.$eval('.mh-chat__panel', e => e.hidden), 'Escape menutup jendela');
await g.goto(login, { waitUntil: 'networkidle2' });
ok(await g.$('form.woocommerce-form-login input[name="redirect"]') !== null, 'formulir masuk membawa alamat kembali');
await g.close();

// 2. Pembeli di halaman produk
g = await page(1440, 900, [buyer]);
await g.goto(prod[0].permalink, { waitUntil: 'networkidle2', timeout: 90000 });
await g.click('.mh-chat__fab'); await ms(600);
const chips = await g.$$eval('[data-mh-chat-quick] button', e => e.map(x => x.textContent));
ok(chips[0].includes(prod[0].name), 'pilihan cepat menyebut produk: ' + chips[0]);
ok(await g.evaluate(() => document.activeElement.id === 'mh-chat-text'), 'kotak pesan langsung aktif');
await g.click('[data-mh-chat-quick] button'); await g.keyboard.type('apakah aman untuk ibu hamil?');
await g.keyboard.press('Enter'); await ms(1500);
let mine = await g.$$eval('.mh-chat__msg--me[data-id]', e => e.map(x => x.innerText));
ok(mine.length === 1 && mine[0].includes('ibu hamil') && mine[0].includes('Terkirim'), 'pesan terkirim: ' + JSON.stringify(mine));
ok(await g.$eval('.mh-chat__quick', e => getComputedStyle(e).display === 'none'), 'pilihan cepat hilang setelah ada pesan');
// Lampirkan pesanan
const opt = await g.$$eval('.mh-chat__pick option', e => e.map(o => o.value).filter(Boolean));
ok(opt.length === 2, 'pilihan pesanan: ' + opt.length);
await g.select('.mh-chat__pick select', opt[0]); await ms(200);
ok(await g.$eval('.mh-chat__att', e => !e.hidden && e.innerText.startsWith('#')), 'lampiran pesanan tampil');
await g.type('#mh-chat-text', 'Kapan dikirim?'); await g.click('.mh-chat__send'); await ms(1500);
const card = await g.$eval('.mh-chat__msg--me[data-id]:last-of-type .mh-chat__order', e => [e.innerText, e.getAttribute('href')]).catch(() => null);
ok(card && card[0].includes('Pesanan #') && card[1].includes('view-order'), 'kartu pesanan di pesan: ' + JSON.stringify(card));
// Pesanan milik orang lain ditolak diam-diam
const foreign = await g.evaluate(async () => { const f = new FormData(); f.append('action', 'mh_chat'); f.append('nonce', mhChat.nonce); f.append('op', 'send'); f.append('text', 'x'); f.append('order', '497'); const j = await (await fetch(mhChat.ajax, { method: 'POST', body: f })).json(); return j.data.items.at(-1); });
ok(!foreign.order, 'pesanan orang lain tidak bisa dilampirkan');
// Teks berisi HTML ditampilkan sebagai teks
await g.type('#mh-chat-text', '<b>tebal</b> https://example.com'); await g.keyboard.press('Enter'); await ms(1500);
ok(await g.$eval('.mh-chat__msg--me[data-id]:last-of-type .mh-chat__bubble', e => !e.querySelector('b') && e.querySelector('a[href="https://example.com"]') !== null), 'HTML tidak dijalankan, tautan jadi tautan');
await g.screenshot({ path: S + 'chat-pembeli-1440.png' });
const buyerPage = g;

// 3. Admin membalas
const a = await page(1440, 900, admin.c);
await a.goto(U + 'wp-admin/admin.php?page=mh-chat', { waitUntil: 'networkidle2', timeout: 90000 });
ok(await a.$eval('#adminmenu', e => /Chat\s*\d/.test(e.innerText)), "menu Chat menunjukkan jumlah percakapan baru");
await a.waitForSelector('.mh-ac__th');
ok(await a.$eval('.mh-ac__th', e => e.innerText.includes('Budi Santoso') && e.classList.contains('is-new')), 'percakapan Budi di daftar, ditandai baru');
await a.click('.mh-ac__th'); await a.waitForSelector('.mh-ac__msg'); await ms(500);
ok((await a.$$('.mh-ac__msg')).length === 4, 'admin melihat 4 pesan');
ok(await a.$eval('.mh-ac__order', e => e.getAttribute('href').includes('wc-orders') || e.getAttribute('href').includes('post.php')), 'kartu pesanan di admin membuka pesanan');
await a.type('#mh-ac-text', 'Halo Budi, produk ini aman. Pesanan Anda dikirim hari ini.'); await a.keyboard.press('Enter'); await ms(1500);
ok(await a.$eval('.mh-ac__msg.is-me', e => e.innerText.includes('dikirim hari ini')), 'balasan admin tampil');
await a.screenshot({ path: S + 'chat-admin-1440.png' });

// 4. Pembeli menerima balasan tanpa muat ulang, dan pesannya ditandai dibaca
await buyerPage.waitForFunction(() => [...document.querySelectorAll('.mh-chat__msg--them[data-id]')].some(e => e.innerText.includes('dikirim hari ini')), { timeout: 9000 }).then(() => ok(true, 'balasan muncul di jendela pembeli dalam beberapa detik')).catch(() => ok(false, 'balasan tidak muncul'));
ok(await buyerPage.$$eval('.mh-chat__msg--me.is-read', e => e.length) >= 3, 'pesan pembeli ditandai Dibaca');
await buyerPage.screenshot({ path: S + 'chat-balas-1440.png' });
await ms(5500);
ok(await a.$$eval('.mh-ac__msg.is-me.is-read', e => e.length) === 1, 'admin melihat balasannya dibaca pembeli');

// 5. Lencana belum dibaca saat jendela tertutup
await a.type('#mh-ac-text', 'Ada lagi yang bisa kami bantu?'); await a.keyboard.press('Enter'); await ms(1200);
g = await page(1440, 900, [buyer]);
await g.goto(U + 'shop/', { waitUntil: 'networkidle2' });
ok(await g.$eval('.mh-chat__badge', e => !e.hidden && e.textContent === '1'), 'lencana 1 pesan baru saat halaman dibuka');
await g.click('.mh-chat__fab'); await ms(1500);
ok(await g.$eval('.mh-chat__log', e => e.scrollTop + e.clientHeight >= e.scrollHeight - 4), 'jendela langsung ke pesan terakhir');
await g.click('.mh-chat__x'); await ms(300);
ok(await g.$eval('.mh-chat__badge', e => e.hidden), 'lencana hilang setelah dibaca');
await g.close();

// 6. Detail pesanan dan halaman kontak
g = await page(1440, 900, [buyer]);
await g.goto(U + 'my-account/view-order/' + opt[1] + '/', { waitUntil: 'networkidle2' });
await g.click('.mh-chat-ask'); await ms(600);
ok(await g.$eval('.mh-chat__att', e => !e.hidden), 'tombol "Chat soal pesanan ini" membuka chat dengan pesanan terlampir');
await g.goto(U + 'kontak/', { waitUntil: 'networkidle2' });
await g.click('.mh-cx__chat .mh-btn'); await ms(500);
ok(await g.$eval('.mh-chat__panel', e => !e.hidden), 'tombol Mulai chat di Kontak membuka jendela');
await g.close();

// 7. HP
for (const w of [390, 320]) {
	g = await page(w, 760, [buyer]);
	await g.goto(U, { waitUntil: 'networkidle2' });
	const f = await g.$eval('.mh-chat__fab', e => { const r = e.getBoundingClientRect(); return [Math.round(r.width), Math.round(innerWidth - r.right), Math.round(innerHeight - r.bottom)]; });
	ok(f[0] === 56, w + ': tombol bulat 56px, jarak kanan/bawah ' + f.slice(1));
	await g.click('.mh-chat__fab'); await ms(500);
	const pnl = await g.$eval('.mh-chat__panel', e => { const r = e.getBoundingClientRect(); return [r.left, r.top, Math.round(r.width), Math.round(r.height)]; });
	ok(pnl[0] === 0 && pnl[1] === 0 && pnl[2] === w, w + ': jendela memenuhi layar ' + pnl);
	ok(await g.evaluate(() => document.documentElement.scrollWidth) === w, w + ': tidak meluber');
	ok(await g.$eval('#mh-chat-text', e => parseFloat(getComputedStyle(e).fontSize) >= 16), w + ': kotak pesan 16px (tidak memperbesar layar iPhone)');
	if (w === 390) await g.screenshot({ path: S + 'chat-hp-390.png' });
	await g.click('.mh-chat__x'); await ms(300);
	ok(await g.evaluate(() => !document.documentElement.classList.contains('mh-chat-lock')), w + ': gulir halaman kembali normal');
	await g.close();
}
// Keranjang HP: tombol di atas bilah total
g = await page(390, 760, [buyer]);
await g.goto(U + '?add-to-cart=' + prod[0].id, { waitUntil: 'networkidle2' });
await g.goto(U + 'cart/', { waitUntil: 'networkidle2' }); await ms(500);
const lift = await g.evaluate(() => { const f = document.querySelector('.mh-chat__fab').getBoundingClientRect(), bar = document.querySelector('.mh-cart__bar'); return bar && !bar.classList.contains('is-off') ? f.bottom <= bar.getBoundingClientRect().top : 'bilah tidak tampil'; });
ok(lift === true || lift === 'bilah tidak tampil', 'keranjang HP: tombol chat tidak menutupi bilah total (' + lift + ')');
await g.screenshot({ path: S + 'chat-keranjang-390.png' });
await g.goto(U + 'checkout/', { waitUntil: 'networkidle2' });
ok(await g.$('.mh-chat') === null, 'checkout tanpa tombol chat');

console.log(errs.length ? 'GALAT:\n' + [...new Set(errs)].join('\n') : 'tanpa galat');
await b.close();

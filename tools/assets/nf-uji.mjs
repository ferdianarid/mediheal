// Uji halaman 404 dan pencarian kosong.
import p from 'puppeteer-core';
const U = 'http://localhost:8090/', S = 'D:/pharamacy/tools/shots/';
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const errs = [], ok = (c, m) => console.log((c ? 'LULUS ' : 'GAGAL ') + m);
const open = async (w, u) => {
	const ctx = await b.createBrowserContext(); const g = await ctx.newPage();
	g.on('pageerror', e => errs.push(e.message));
	g.on('console', m => m.type() === 'error' && !/404/.test(m.text()) && errs.push(m.text()));
	await g.setViewport({ width: w, height: 900, isMobile: w < 700, hasTouch: w < 700 });
	const r = await g.goto(U + u, { waitUntil: 'networkidle2', timeout: 90000 });
	return [g, r];
};
// 404 dengan tebakan dari alamat
let [g, r] = await open(1440, 'kolagen/');
let d = await g.evaluate(() => ({ h1: document.querySelector('h1')?.textContent, q: document.querySelector('#mh-nf-q')?.value, first: document.querySelector('.mh-nf .mh-grid > * h3, .mh-nf .mh-grid > * .mh-card__title')?.textContent || document.querySelector('.mh-nf .mh-grid > *')?.innerText, head: document.querySelector('#mh-nf-prod')?.textContent, cards: document.querySelectorAll('.mh-nf .mh-grid > *').length, cats: document.querySelectorAll('.mh-nf .mh-cat').length, help: document.querySelectorAll('.mh-nf__card').length, title: document.title }));
ok(r.status() === 404, 'status 404 tetap (' + r.status() + ')');
ok(d.h1 === 'Halaman ini tidak ditemukan' && d.q === 'collagen' && /Collagen/.test(d.first), `tebakan /kolagen/ → kolom cari "${d.q}", produk pertama Collagen`);
ok(d.head === 'Mungkin ini yang Anda cari' && d.cards === 4, `produk cocok dilengkapi produk sekategori: ${d.cards}`);
ok(d.cats >= 4 && d.help === 3, `kategori ${d.cats}, kartu bantuan ${d.help}`);
await g.screenshot({ path: S + 'nf-1440.png', fullPage: true });
// Cari dari 404
await g.$eval('#mh-nf-q', i => { i.value = ''; i.focus(); }); await g.type('#mh-nf-q', 'vitamin'); await Promise.all([g.waitForNavigation({ waitUntil: 'networkidle2' }), g.keyboard.press('Enter')]);
ok(/s=vitamin/.test(g.url()) && /post_type=product/.test(g.url()), 'kolom cari membuka hasil produk: ' + g.url().replace(U, '/'));
// Tanya apoteker membuka chat
await g.goBack({ waitUntil: 'networkidle2' });
await g.click('.mh-nf__card[data-mh-chat-open]'); await new Promise(r => setTimeout(r, 700));
ok(await g.evaluate(() => !!document.querySelector('.mh-chat.is-open, .mh-chat[open], [data-mh-chat].is-open, .mh-chat__panel:not([hidden])')), 'Tanya apoteker membuka chat');
await g.close();
// 404 tanpa kecocokan
[g, r] = await open(1440, 'xyzqwe-abc/');
d = await g.evaluate(() => ({ head: document.querySelector('#mh-nf-prod')?.textContent, q: document.querySelector('#mh-nf-q')?.value, guess: !!document.querySelector('.mh-nf__guess') }));
ok(d.head === 'Sering dibeli' && d.q === '' && !d.guess, 'tanpa kecocokan: Sering dibeli, kolom cari kosong');
await g.close();
// Ukuran layar
for (const w of [1024, 768, 390, 320]) {
	[g] = await open(w, 'loratadin/');
	const m = await g.evaluate(() => ({ over: document.documentElement.scrollWidth - innerWidth, btn: Math.round(document.querySelector('.mh-nf__search .mh-btn').getBoundingClientRect().right), form: Math.round(document.querySelector('.mh-nf__search').getBoundingClientRect().right) }));
	ok(m.over <= 0 && m.btn <= m.form, `${w}: tidak meluber, tombol cari di dalam kolom`);
	if (w === 390) await g.screenshot({ path: S + 'nf-390.png', fullPage: true });
	await g.close();
}
// Pencarian kosong
[g, r] = await open(1440, '?s=loratadinn&post_type=product');
d = await g.evaluate(() => ({ guess: document.querySelector('.mh-empty__guess a')?.textContent, ask: !!document.querySelector('.mh-empty__cta [data-mh-chat-open]'), chips: document.querySelectorAll('.mh-empty__cats a').length }));
ok(d.guess === 'loratadine' && d.ask && d.chips >= 4, `cari "loratadinn": Maksud Anda ${d.guess}, tombol apoteker, ${d.chips} kategori`);
await g.screenshot({ path: S + 'cari-kosong.png', fullPage: true });
await g.close();
[g] = await open(1440, '?s=paracetmol&post_type=product');
ok(await g.evaluate(() => !document.querySelector('.mh-empty__guess')), 'cari "paracetmol": tidak ada tebakan palsu');
await g.close();
[g] = await open(390, '?s=loratadinn&post_type=product');
ok(await g.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '390: pencarian kosong tidak meluber');
await g.screenshot({ path: S + 'cari-kosong-390.png', fullPage: true });
await g.close();
console.log(errs.length ? 'GALAT:\n' + [...new Set(errs)].join('\n') : 'tanpa galat');
await b.close();

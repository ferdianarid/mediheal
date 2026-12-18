// Uji halaman Blog dan artikel di beberapa lebar layar.
import p from 'puppeteer-core';
const U = 'http://localhost:8090/', S = 'D:/pharamacy/tools/shots/', ms = t => new Promise(r => setTimeout(r, t));
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const errs = [], ok = (c, m) => console.log((c ? 'LULUS ' : 'GAGAL ') + m);
const open = async (w, url, h = 900) => {
	const g = await b.newPage();
	g.on('pageerror', e => errs.push(e.message)); g.on('console', m => m.type() === 'error' && errs.push(m.text()));
	g.on('response', r => r.status() >= 400 && !r.url().includes('favicon') && errs.push(r.status() + ' ' + r.url()));
	await g.setViewport({ width: w, height: h, isMobile: w < 700, hasTouch: w < 700 });
	await g.goto(U + url, { waitUntil: 'networkidle2', timeout: 90000 });
	await g.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } scrollTo(0, 0); });
	await ms(500); return g;
};
for (const w of [1440, 1024, 768, 390, 320]) {
	let g = await open(w, 'blog/');
	const s = await g.evaluate(() => ({
		over: document.documentElement.scrollWidth - innerWidth,
		h1: document.querySelector('.mh-blog h1')?.textContent,
		big: document.querySelectorAll('.mh-pc--big').length, cards: document.querySelectorAll('.mh-blog__grid .mh-pc').length,
		cols: getComputedStyle(document.querySelector('.mh-blog__grid')).gridTemplateColumns.split(' ').length,
		chips: [...document.querySelectorAll('.mh-blog__chips a')].map(a => a.textContent.trim()),
		nav: document.querySelector('.mh-nav a[aria-current], nav a[aria-current="page"]')?.textContent.trim(),
		imgs: [...document.querySelectorAll('.mh-pc img')].every(i => i.complete && i.naturalWidth > 0),
	}));
	ok(s.over <= 0 && s.big === 1 && s.cards === 2 && s.imgs, `${w} blog: ${s.h1} | utama ${s.big}, kartu ${s.cards}, kolom ${s.cols}, gambar ok ${s.imgs}, meluber ${s.over}`);
	if (w === 1440) { ok(s.chips.join('|') === 'Semua artikel|Perawatan kulit 1|Tips obat 2', 'chip topik: ' + s.chips.join(' | ')); ok(s.nav === 'Blog', 'menu Blog aktif: ' + s.nav); }
	await g.screenshot({ path: S + `blog-${w}.png`, fullPage: w >= 768 ? false : false });
	if (w === 1440 || w === 390) await g.screenshot({ path: S + `blog-full-${w}.png`, fullPage: true });
	await g.close();

	g = await open(w, 'cara-membaca-label-obat/');
	const a = await g.evaluate(() => ({
		over: document.documentElement.scrollWidth - innerWidth,
		toc: document.querySelectorAll('.mh-legal__toc a').length, ids: [...document.querySelectorAll('.mh-art__body h2')].every(h => h.id),
		note: !!document.querySelector('.mh-art__note [data-mh-chat-open]'),
		prods: document.querySelectorAll('.mh-art__shop .mh-card').length, more: document.querySelectorAll('.mh-art__more .mh-pc').length,
		crumbs: document.querySelector('.mh-art__crumbs')?.innerText.replace(/\s+/g, ' '),
		cover: (() => { const i = document.querySelector('.mh-art__cover img'); return i && i.naturalWidth; })(),
	}));
	ok(a.over <= 0 && a.toc === 7 && a.ids && a.note && a.prods === 2 && a.more === 2 && a.cover > 0, `${w} artikel: isi ${a.toc}, produk ${a.prods}, artikel lain ${a.more}, sampul ${a.cover}px, ${a.crumbs}, meluber ${a.over}`);
	await g.screenshot({ path: S + `art-${w}.png` });
	if (w === 1440 || w === 390) {
		await g.screenshot({ path: S + `art-full-${w}.png`, fullPage: true });
		// Daftar isi menandai bagian yang sedang dibaca
		await g.evaluate(() => document.querySelectorAll('.mh-art__body h2')[3].scrollIntoView({ behavior: 'instant' })); await ms(1500);
		const cur = await g.$eval('.mh-legal__toc a[aria-current]', e => e.textContent).catch(() => null);
		ok(cur === 'Gunakan takaran yang benar', w + ' daftar isi aktif: ' + cur);
		if (w === 390) ok(await g.$eval('.mh-legal__jump', e => !e.hidden && e.innerText.includes('takaran')), '390 tombol daftar isi mengambang menyebut bagian aktif');
		// Tombol tanya apoteker membuka chat
		await g.evaluate(() => document.querySelector('.mh-art__note button').click()); await ms(400);
		ok(await g.$eval('.mh-chat__panel', e => !e.hidden), w + ' tombol Tanya apoteker membuka chat');
	}
	await g.close();
}
// Kategori
const g = await open(1440, 'category/tips-obat/');
ok(await g.evaluate(() => document.querySelector('.mh-blog h1').textContent === 'Tips obat' && document.querySelectorAll('.mh-blog .mh-pc').length === 2 && document.querySelector('.mh-blog__chips a[aria-current]').textContent.startsWith('Tips obat')), 'halaman kategori Tips obat');
// HP: laci berisi tautan Blog
const m = await open(390, '');
await m.click('[data-mh-open], .mh-burger, button[aria-controls="mh-drawer"]').catch(() => {}); await ms(500);
ok(await m.$$eval('.mh-drawer__info a', e => e.map(x => x.textContent.trim()).join('|')) === 'Lacak pesanan|Blog|Hubungi kami', 'laci HP: Lacak pesanan, Blog, Hubungi kami');
await m.screenshot({ path: S + 'blog-laci-390.png' });
// Menu atas muat satu baris di 1024
const n = await open(1024, '');
ok(await n.evaluate(() => { const a = [...document.querySelectorAll('.mh-nav a, .mh-sub a')].filter(x => x.offsetParent); const t = a.map(x => x.getBoundingClientRect().top); return a.length && Math.max(...t) - Math.min(...t) < 4; }), '1024: menu atas tetap satu baris');
console.log(errs.length ? 'GALAT:\n' + [...new Set(errs)].join('\n') : 'tanpa galat');
await b.close();

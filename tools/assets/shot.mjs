// node shot.mjs <nama> <lebar> <tinggi> <path> [full]
import p from 'puppeteer-core';
const [,, name, w, h, url, full] = process.argv;
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const g = await b.newPage(); const errs = []; g.on('pageerror', e => errs.push(e.message)); g.on('console', m => m.type() === 'error' && errs.push(m.text())); g.on('response', r => r.status() >= 400 && errs.push(r.status() + ' ' + r.url()));
await g.setViewport({ width: +w, height: +h, isMobile: +w < 700, hasTouch: +w < 700, deviceScaleFactor: +w < 700 ? 2 : 1 });
await g.goto('http://localhost:8090/' + (url === '-' ? '' : url), { waitUntil: 'load', timeout: 60000 });
await g.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo({ top: y, behavior: 'instant' }); await new Promise(r => setTimeout(r, 250)); } scrollTo({ top: 0, behavior: 'instant' }); await new Promise(r => setTimeout(r, 1500)); await Promise.all([...document.images].map(i => (i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })))); await document.fonts.ready; });
await g.screenshot({ path: `D:/pharamacy/tools/shots/${name}.png`, fullPage: !!full });
console.log(name, JSON.stringify(await g.evaluate(() => ({ h: document.documentElement.scrollHeight, img: [document.images.length, [...document.images].filter(i => !i.naturalWidth).map(i => i.currentSrc || i.src)], overflowX: document.documentElement.scrollWidth - innerWidth }))), errs.join(' | ') || 'tanpa galat');
await b.close();

// Sampul artikel blog dalam warna MediHeal, dari foto produk toko sendiri.
// node blog-covers.mjs  → tools/assets/out/blog-*.jpg (lalu dipasang oleh tools/blog-setup.php)
import p from 'puppeteer-core'; import fs from 'fs';
const U = 'http://localhost:8090/wp-content/', OUT = 'D:/pharamacy/tools/assets/out/';
fs.mkdirSync(OUT, { recursive: true });
const img = n => U + 'uploads/2026/12/mediheal-p-' + n + '.webp';
const base = `<style>
@font-face { font-family: Inter; src: url(${U}themes/mediheal/assets/fonts/inter-latin-wght-normal.woff2) format("woff2"); font-weight: 100 900; }
* { box-sizing: border-box; } body { margin: 0; width: 1600px; height: 1000px; overflow: hidden; font-family: Inter, sans-serif; position: relative; }
.card { position: absolute; display: grid; place-items: center; border-radius: 40px; background: #fff; box-shadow: 0 40px 80px -30px rgba(0,30,20,.55); overflow: hidden; }
.card img { width: 88%; height: 88%; object-fit: contain; }
.chip { position: absolute; display: inline-flex; align-items: center; gap: 14px; padding: 18px 28px; border-radius: 99px; font-weight: 650; font-size: 34px; letter-spacing: -.01em; box-shadow: 0 20px 40px -20px rgba(0,0,0,.35); }
.dot { width: 18px; height: 18px; border-radius: 50%; }
</style>`;
const covers = {
	// Menyimpan obat di rumah
	'simpan-obat': `${base}<body style="background: radial-gradient(90% 90% at 85% 10%, #0c8a6c 0%, #006953 45%, #004a3a 100%)">
	<div style="position:absolute;left:-120px;bottom:-260px;width:900px;height:900px;border-radius:50%;background:rgba(228,255,61,.10)"></div>
	<div style="position:absolute;left:250px;top:610px;width:1100px;height:46px;border-radius:24px;background:#e4ff3d"></div>
	<div class="card" style="left:300px;top:250px;width:330px;height:370px;transform:rotate(-6deg)"><img src="${img('syrup')}"></div>
	<div class="card" style="left:640px;top:170px;width:360px;height:450px"><img src="${img('saline')}"></div>
	<div class="card" style="left:1010px;top:250px;width:330px;height:370px;transform:rotate(6deg)"><img src="${img('allergy')}"></div>
	<div class="chip" style="left:180px;top:120px;background:#e4ff3d;color:#14180c"><span class="dot" style="background:#006953"></span>Sejuk dan kering</div>
	<div class="chip" style="right:150px;top:720px;background:#fff;color:#006953"><span class="dot" style="background:#e4ff3d;outline:3px solid #006953"></span>Kemasan asli</div>
	<div class="chip" style="left:330px;top:730px;background:#14180c;color:#fff"><span class="dot" style="background:#e4ff3d"></span>Jauh dari anak</div>
	</body>`,
	// Membaca label obat
	'label-obat': `${base}<body style="background:#e4ff3d">
	<div style="position:absolute;right:-180px;top:-200px;width:760px;height:760px;border-radius:50%;background:#d2f01f"></div>
	<div style="position:absolute;left:150px;top:150px;width:820px;height:700px;border-radius:44px;background:#fff;box-shadow:0 40px 90px -30px rgba(20,24,12,.45);padding:64px 70px;color:#14180c">
		<div style="display:flex;gap:22px;margin-bottom:46px">
			<span style="width:86px;height:86px;border-radius:50%;background:#1d9a45;border:8px solid #14180c"></span>
			<span style="width:86px;height:86px;border-radius:50%;background:#1f6fd1;border:8px solid #14180c"></span>
			<span style="display:grid;place-items:center;width:86px;height:86px;border-radius:50%;background:#d8272d;border:8px solid #14180c;color:#14180c;font-weight:900;font-size:44px">K</span>
		</div>
		<div style="font-size:30px;color:#6f756d;font-weight:500;margin-bottom:8px">Aturan pakai</div>
		<div style="font-size:64px;font-weight:700;letter-spacing:-.02em;line-height:1.1;margin-bottom:34px">1 × sehari 1 tablet</div>
		<div style="display:flex;gap:16px;margin-bottom:46px"><span style="padding:14px 26px;border-radius:99px;background:#006953;color:#fff;font-size:30px;font-weight:600">Jam yang sama</span><span style="padding:14px 26px;border-radius:99px;background:#eef3ea;color:#006953;font-size:30px;font-weight:600">Tiap 24 jam</span></div>
		<div style="height:16px;width:88%;border-radius:8px;background:#eef1ec;margin-bottom:18px"></div>
		<div style="height:16px;width:64%;border-radius:8px;background:#eef1ec"></div>
	</div>
	<div class="card" style="left:1010px;top:300px;width:420px;height:470px;transform:rotate(7deg)"><img src="${img('allergy')}"></div>
	</body>`,
	// Tabir surya
	'tabir-surya': `${base}<body style="background:linear-gradient(160deg,#00805f 0%,#006953 45%,#00402f 100%)">
	<div style="position:absolute;left:170px;top:140px;width:560px;height:560px;border-radius:50%;background:#e4ff3d;box-shadow:0 0 0 70px rgba(228,255,61,.18),0 0 0 150px rgba(228,255,61,.08)"></div>
	<div class="card" style="left:820px;top:170px;width:520px;height:660px;transform:rotate(5deg)"><img src="${img('sun')}"></div>
	<div class="chip" style="left:200px;top:770px;background:#fff;color:#006953"><span class="dot" style="background:#e4ff3d;outline:3px solid #006953"></span>SPF 30 ke atas</div>
	<div class="chip" style="left:590px;top:770px;background:#14180c;color:#fff"><span class="dot" style="background:#e4ff3d"></span>Ulangi tiap 2 jam</div>
	</body>`,
};
const b = await p.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const g = await b.newPage(); await g.setViewport({ width: 1600, height: 1000 });
// Buka dari alamat situs supaya fon Inter boleh dimuat.
await g.goto(U + 'themes/mediheal/style.css', { waitUntil: 'load', timeout: 120000 });
for (const [k, html] of Object.entries(covers)) {
	await g.setContent('<!doctype html><html>' + html + '</html>', { waitUntil: 'load', timeout: 120000 });
	await g.evaluate(async () => { await document.fonts.ready; await Promise.all([...document.images].map(i => i.decode().catch(() => {}))); });
	await g.screenshot({ path: OUT + 'blog-' + k + '.jpg', type: 'jpeg', quality: 86 });
	console.log(k, Math.round(fs.statSync(OUT + 'blog-' + k + '.jpg').size / 1024) + ' KB');
}
await b.close();

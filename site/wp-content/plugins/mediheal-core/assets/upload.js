/* Unggah resep: kamera, pratinjau, beberapa halaman, foto diperkecil di perangkat, dan kirim tanpa kehilangan isian. */
(function () {
	const form = document.querySelector('[data-mh-upload]');
	if (!form || !window.DataTransfer || !window.FormData) return;
	const t = JSON.parse(form.dataset.mhUpload), $ = s => form.querySelector(`[data-mh-up-${s}]`);
	const input = form.querySelector('[type=file]'), drop = $('drop'), list = $('list'), title = $('title'), pick = $('pick'), send = $('send'), btn = send.closest('button'), top = $('alert');
	const calm = matchMedia('(prefers-reduced-motion: reduce)').matches, sendText = send.textContent, titleText = title.textContent, OK = /^(image\/(jpeg|png|webp)|application\/pdf)$/;
	let files = [], busy = 0, sending = false;
	form.noValidate = true; input.required = false;

	/* Pesan di bawah kolom */
	const box = k => form.querySelector(`[data-mh-up-field="${k}"]`);
	const err = (k, text) => {
		const b = box(k); if (!b) return;
		let p = b.querySelector('.mh-up__err'); const i = b.querySelector('input');
		if (!text) { if (p) p.remove(); b.classList.remove('is-bad'); i.removeAttribute('aria-invalid'); return; }
		if (!p) { p = document.createElement('p'); p.className = 'mh-up__err'; p.setAttribute('role', 'alert'); (k === 'prescription' ? b.querySelector('.mh-up__note') : b.lastElementChild).after(p); }
		p.textContent = text; b.classList.add('is-bad'); i.setAttribute('aria-invalid', 'true');
	};
	const first = () => { const b = form.querySelector('.is-bad'); if (!b) return; b.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }); (b.querySelector('input:not([type=file])') || (pick.hidden ? input : pick.querySelector('button'))).focus({ preventScroll: true }); };
	const say = text => { top.textContent = text; top.hidden = !text; if (text) top.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }); };

	/* Foto besar dari HP diperkecil dulu: lebih cepat terkirim, tidak lewat batas ukuran, dan data lokasinya ikut terbuang. */
	const shrink = async f => {
		if (f.type === 'application/pdf' || (OK.test(f.type) && f.size < 1.5e6)) return f;
		try {
			const b = await createImageBitmap(f), k = Math.min(1, 2600 / Math.max(b.width, b.height)), c = document.createElement('canvas');
			c.width = Math.round(b.width * k); c.height = Math.round(b.height * k);
			const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(b, 0, 0, c.width, c.height); b.close();
			const out = await new Promise(r => c.toBlob(r, 'image/jpeg', .86));
			return out && (out.size < f.size || !OK.test(f.type)) ? new File([out], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : f;
		} catch (e) { return f; }
	};

	const size = n => n > 1e6 ? (n / 1e6).toLocaleString('id', { maximumFractionDigits: 1 }) + ' MB' : Math.max(1, Math.round(n / 1e3)) + ' KB';
	const paint = () => {
		list.replaceChildren(...files.map((f, i) => {
			const li = document.createElement('li'), a = document.createElement('a'), n = t.page.replace('%d', i + 1);
			a.href = f.url; a.target = '_blank'; a.setAttribute('aria-label', `${t.open}: ${n}`);
			if (f.file.type === 'application/pdf') { a.className = 'is-pdf'; a.textContent = 'PDF'; } else { const m = new Image(); m.src = f.url; m.alt = ''; a.append(m); }
			const d = document.createElement('div'), b = document.createElement('b'), s = document.createElement('small'), x = document.createElement('button');
			b.textContent = n; s.textContent = `${f.file.name} · ${size(f.file.size)}`; d.append(b, s);
			x.type = 'button'; x.textContent = t.remove; x.setAttribute('aria-label', `${t.remove}: ${n}`);
			x.addEventListener('click', () => { if (sending) return; URL.revokeObjectURL(f.url); files.splice(i, 1); paint(); (list.querySelectorAll('button')[Math.min(i, files.length - 1)] || (pick.hidden ? input : pick.querySelector('button'))).focus(); });
			li.append(a, d, x); return li;
		}));
		list.hidden = !files.length; form.classList.toggle('has-files', !!files.length);
		title.textContent = busy ? t.prep : files.length ? t.more : titleText;
		form.classList.toggle('is-full', files.length >= t.files);
	};
	const add = async l => {
		if (sending || !l.length) return;
		err('prescription'); say(''); busy++; paint();
		let bad = '';
		for (const raw of l) {
			if (files.length >= t.files) { bad = t.many; break; }
			const f = await shrink(raw);
			if (!OK.test(f.type)) bad = t.type.replace('%s', raw.name);
			else if (f.size > t.max) bad = t.size.replace('%s', raw.name);
			else if (files.length < t.files) files.push({ file: f, url: URL.createObjectURL(f) });
			paint();
		}
		busy--; paint(); if (bad) err('prescription', bad);
	};
	input.addEventListener('change', () => { const l = [...input.files]; input.value = ''; add(l); });
	['dragenter', 'dragover'].forEach(n => drop.addEventListener(n, e => { e.preventDefault(); drop.classList.add('is-over'); }));
	['dragleave', 'drop'].forEach(n => drop.addEventListener(n, () => drop.classList.remove('is-over')));
	drop.addEventListener('drop', e => { e.preventDefault(); add([...e.dataTransfer.files]); });
	/* Meleset sedikit saat menyeret jangan sampai membuka berkas dan meninggalkan halaman. */
	['dragover', 'drop'].forEach(n => addEventListener(n, e => { if ([...(e.dataTransfer?.types || [])].includes('Files')) e.preventDefault(); }));

	/* Layar sentuh: dua tombol, kamera langsung atau pilih berkas. */
	if (matchMedia('(pointer: coarse)').matches) {
		const cam = document.createElement('input'); cam.type = 'file'; cam.accept = 'image/*'; cam.capture = 'environment'; cam.hidden = true; form.append(cam);
		cam.addEventListener('change', () => { const l = [...cam.files]; cam.value = ''; add(l); });
		$('cam').addEventListener('click', () => cam.click()); $('file').addEventListener('click', () => input.click());
		pick.hidden = false; form.classList.add('is-touch');
	}

	form.addEventListener('input', e => { const b = e.target.closest('[data-mh-up-field]'); if (b && b.dataset.mhUpField !== 'prescription') err(b.dataset.mhUpField); });
	const idle = () => { sending = false; btn.removeAttribute('aria-disabled'); btn.style.removeProperty('--mh-done'); form.removeAttribute('aria-busy'); send.textContent = sendText; };
	form.addEventListener('submit', e => {
		e.preventDefault(); if (sending || busy) return;
		say('');
		err('prescription', files.length ? '' : t.prescription);
		err('rx_name', form.rx_name.value.trim() ? '' : t.rx_name);
		err('rx_phone', /^\+?\d{8,15}$/.test(form.rx_phone.value.replace(/[\s().-]/g, '')) ? '' : t.rx_phone);
		err('rx_consent', form.rx_consent.checked ? '' : t.rx_consent);
		if (form.querySelector('.is-bad')) { first(); return; }
		const d = new FormData(form); d.delete('prescription[]'); files.forEach(f => d.append('prescription[]', f.file, f.file.name)); d.append('rx_js', '1');
		sending = true; btn.setAttribute('aria-disabled', 'true'); form.setAttribute('aria-busy', 'true'); send.textContent = t.sending.replace('%d', 0);
		const x = new XMLHttpRequest(); x.open('POST', form.getAttribute('action')); x.timeout = 180000;
		x.upload.addEventListener('progress', p => { if (!p.lengthComputable) return; const n = Math.round(p.loaded / p.total * 100); btn.style.setProperty('--mh-done', n + '%'); send.textContent = n < 100 ? t.sending.replace('%d', n) : t.saving; });
		x.addEventListener('load', () => {
			let r = null; try { r = JSON.parse(x.responseText); } catch (e) { /* bukan JSON */ }
			if (r && r.url) { location.href = r.url; return; }
			idle();
			const er = r && r.errors || { '': t.error };
			Object.entries(er).forEach(([k, v]) => { if (box(k)) err(k, v); else say(v); });
			if (!er['']) first();
		});
		['error', 'timeout', 'abort'].forEach(n => x.addEventListener(n, () => { idle(); say(t.offline); }));
		x.send(d);
	});
	// Kembali dengan tombol Back setelah terkirim: formulirnya bisa dipakai lagi.
	addEventListener('pageshow', e => { if (e.persisted) idle(); });
})();

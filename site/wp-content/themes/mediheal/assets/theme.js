/* Menu turun dan laci menu seluler. */
(function () {
	const menus = [...document.querySelectorAll('[data-mh-menu]')];
	const set = (m, on) => { const b = m.querySelector('button'), p = m.querySelector('.mh-pop'); b.setAttribute('aria-expanded', on); p.hidden = !on; };
	const closeAll = x => menus.forEach(m => m !== x && set(m, false));
	menus.forEach(m => m.querySelector('button').addEventListener('click', () => { const on = m.querySelector('.mh-pop').hidden; closeAll(m); set(m, on); }));
	document.addEventListener('click', e => { if (!e.target.closest('[data-mh-menu]')) closeAll(); });
	document.addEventListener('keydown', e => { if (e.key === 'Escape') { const o = menus.find(m => !m.querySelector('.mh-pop').hidden); closeAll(); if (o) o.querySelector('button').focus(); } });
	/* Layar kecil: kolom cari terbuka lewat ikon. */
	const find = document.querySelector('[data-mh-find]'), box = document.getElementById('mh-search');
	if (find && box) {
		const show = on => { box.classList.toggle('is-open', on); find.setAttribute('aria-expanded', on); };
		find.addEventListener('click', () => { const on = !box.classList.contains('is-open'); show(on); if (on) box.querySelector('input[type="search"]').focus(); });
		box.addEventListener('keydown', e => { if (e.key === 'Escape' && find.offsetParent) { show(false); find.focus(); } });
	}
	/* Kolom cari kosong: jangan buka halaman hasil, arahkan ke kolomnya. */
	if (box) box.addEventListener('submit', e => { const i = box.querySelector('input[type="search"]'); i.value = i.value.trim(); if (!i.value) { e.preventDefault(); i.focus(); } });
	const d = document.getElementById('mh-drawer');
	if (d) {
		document.querySelectorAll('[data-mh-open="mh-drawer"]').forEach(b => b.addEventListener('click', () => d.showModal()));
		d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-mh-close]')) d.close(); });
	}
	document.addEventListener('mh:close', () => { closeAll(); if (d && d.open) d.close(); });
	/* Header memendek begitu halaman digulir. Dua ambang supaya tidak berkedip di batasnya. */
	const head = document.querySelector('.mh-header');
	if (head) {
		const stick = () => { const y = window.scrollY; if (y > 24) head.classList.add('is-stuck'); else if (y < 6) head.classList.remove('is-stuck'); };
		addEventListener('scroll', stick, { passive: true }); stick();
	}
	/* Menu akun di HP: geser supaya menu yang aktif terlihat. */
	const on = document.querySelector('.woocommerce-MyAccount-navigation .is-active');
	if (on) on.parentElement.scrollLeft = on.offsetLeft - (on.parentElement.clientWidth - on.offsetWidth) / 2;
})();

/* Gulir halus untuk roda mouse dan touchpad, cara kerjanya seperti Lenis. Layar sentuh memakai gulir bawaan yang sudah halus.
   Halaman tetap digulir sungguhan, jadi header yang menempel, pencarian di halaman, dan keyboard tetap normal. */
(function () {
	if (matchMedia('(prefers-reduced-motion: reduce)').matches || document.body.classList.contains('elementor-editor-active')) return;
	const SPEED = 7; // makin besar makin cepat berhenti
	const root = document.documentElement, max = () => root.scrollHeight - innerHeight;
	let goal = 0, pos = 0, last = 0, raf = 0;
	const stop = () => { cancelAnimationFrame(raf); raf = 0; };
	const tick = t => {
		// Digeser pihak lain (keyboard, batang gulir, tautan): serahkan kendali.
		if (Math.abs(scrollY - pos) > 2) { raf = 0; return; }
		const dt = Math.max(0, Math.min(.05, (t - last) / 1000)); last = Math.max(t, last); // waktu frame bisa sedikit lebih awal dari waktu roda diputar
		goal = Math.min(goal, max()); pos += (goal - pos) * (1 - Math.exp(-SPEED * dt));
		const end = Math.abs(goal - pos) < .5; if (end) pos = goal;
		scrollTo({ top: pos, behavior: 'instant' });
		raf = end ? 0 : requestAnimationFrame(tick);
	};
	// Panel, menu, atau kotak teks yang punya gulir sendiri tetap digulir lebih dulu.
	const inner = (el, dy) => {
		for (; el && el !== document.body && el !== root; el = el.parentElement) {
			if (el.matches('select, dialog, [data-lenis-prevent]')) return true;
			if (el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY) && (dy > 0 ? el.scrollTop + el.clientHeight < el.scrollHeight - 1 : el.scrollTop > 0)) return true;
		}
		return false;
	};
	addEventListener('wheel', e => {
		if (e.defaultPrevented || !e.cancelable || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || Math.abs(e.deltaX) >= Math.abs(e.deltaY)) return;
		if (getComputedStyle(root).overflowY === 'hidden' || getComputedStyle(document.body).overflowY === 'hidden' || inner(e.target, e.deltaY)) { stop(); return; }
		e.preventDefault();
		if (!raf) { pos = goal = scrollY; }
		goal = Math.max(0, Math.min(max(), goal + e.deltaY * (e.deltaMode === 1 ? 32 : e.deltaMode === 2 ? innerHeight : 1)));
		if (!raf && goal !== pos) { last = performance.now(); raf = requestAnimationFrame(tick); }
	}, { passive: false });
	addEventListener('pointerdown', stop); addEventListener('keydown', stop);

	/* Tautan ke bagian di halaman yang sama ikut meluncur halus. */
	document.addEventListener('click', e => {
		const a = e.target.closest('a[href*="#"]');
		if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target === '_blank' || a.getAttribute('role') === 'button' || a.pathname !== location.pathname || a.search !== location.search || a.hash.length < 2) return;
		const to = document.getElementById(decodeURIComponent(a.hash.slice(1))); if (!to) return;
		e.preventDefault(); stop(); history.pushState(null, '', a.hash);
		to.scrollIntoView({ behavior: 'smooth' });
		if (to.tabIndex < 0) to.tabIndex = -1;
		to.focus({ preventScroll: true });
	});
})();

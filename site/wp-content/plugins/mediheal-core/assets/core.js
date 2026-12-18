/* Wishlist, notifikasi, geser testimoni, pilih lokasi, dan unggah resep. */
(function ($) {
	'use strict';
	const cfg = window.mediheal || {}, KEY = 'mh_wishlist';
	const read = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } };
	const write = ids => { try { localStorage.setItem(KEY, JSON.stringify(ids)); } catch (e) { /* penyimpanan diblokir */ } };
	const post = data => fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ nonce: cfg.nonce, ...data }) }).then(r => r.json()).then(r => { if (!r.success) throw new Error('gagal'); return r.data; });
	const user = +cfg.user || 0, OWNER = 'mh_wishlist_owner';
	const owner = v => { try { if (v === undefined) return +localStorage.getItem(OWNER) || 0; v ? localStorage.setItem(OWNER, v) : localStorage.removeItem(OWNER); } catch (e) { return 0; } };
	/* Simpan di browser, dan di akun bila pembeli sudah masuk. */
	const store = ids => { write(ids); if (user) post({ action: 'mh_wish_save', ids: ids.join(',') }).catch(() => {}); };
	/* Wishlist akun yang jadi acuan. Isi browser sebelum masuk digabungkan sekali; setelah keluar, isi milik akun dihapus dari browser. */
	(function sync() {
		if (!user) { if (owner()) { write([]); owner(0); } return; }
		const server = Array.isArray(cfg.wish) ? cfg.wish : [];
		if (owner() === user) { write(server); return; }
		const all = [...new Set([...read(), ...server])].slice(0, 100);
		write(all); owner(user);
		if (all.length !== server.length) store(all);
	})();

	let toast, timer;
	function say(text, link) {
		if (!toast) { toast = document.createElement('div'); toast.className = 'mh-toast'; toast.setAttribute('role', 'status'); document.body.append(toast); toast.offsetWidth; }
		toast.textContent = text;
		if (link && link.undo) {
			const b = document.createElement('button'); b.type = 'button'; b.textContent = cfg.i18n.undo;
			b.addEventListener('click', () => { link.undo(); toast.classList.remove('is-on'); }); toast.append(b);
		} else if (link) { const a = document.createElement('a'); a.href = link.url; a.textContent = link.text; toast.append(a); }
		toast.classList.add('is-on'); clearTimeout(timer); timer = setTimeout(() => toast.classList.remove('is-on'), link && link.undo ? 6000 : 3600);
	}

	function paint(root) {
		const ids = read();
		(root || document).querySelectorAll('[data-mh-wish]').forEach(b => b.setAttribute('aria-pressed', ids.includes(+b.dataset.mhWish)));
		document.querySelectorAll('[data-mh-wish-count]').forEach(e => { e.textContent = ids.length; e.hidden = !ids.length; });
	}
	function loadWishlist() {
		const box = document.querySelector('[data-mh-wishlist]');
		if (!box) return;
		const ids = read();
		post({ action: 'mh_wishlist', ids: ids.join(',') }).then(d => {
			// Produk yang sudah dihapus dari toko ikut dibuang dari wishlist.
			if (d.ids.length < ids.length) store(ids.filter(i => d.ids.includes(i)));
			box.innerHTML = d.html; box.setAttribute('aria-busy', 'false'); paint(box); document.dispatchEvent(new CustomEvent('mh:cards'));
		}).catch(() => { box.setAttribute('aria-busy', 'false'); box.textContent = cfg.i18n.failed; });
	}
	const restore = prev => () => { store(prev); paint(); loadWishlist(); };
	document.addEventListener('click', e => {
		const wish = e.target.closest('[data-mh-wish]');
		if (wish) {
			const id = +wish.dataset.mhWish, ids = read(), had = ids.includes(id), here = had && wish.closest('[data-mh-wishlist]');
			store(had ? ids.filter(i => i !== id) : [id, ...ids]); paint(); say(had ? cfg.i18n.removed : cfg.i18n.saved, here ? { undo: restore(ids) } : null);
			if (here) { wish.closest('.mh-card').classList.add('is-leaving'); loadWishlist(); }
			return;
		}
		if (e.target.closest('[data-mh-wish-clear]')) {
			const ids = read(); store([]); paint(); loadWishlist(); say(cfg.i18n.cleared, { undo: restore(ids) });
			return;
		}
		const all = e.target.closest('[data-mh-wish-all]');
		if (all) {
			all.disabled = true; all.lastChild.textContent = cfg.i18n.adding;
			post({ action: 'mh_wish_cart', ids: all.dataset.mhWishAll }).then(d => {
				if ($) $(document.body).trigger('added_to_cart', [d.fragments, d.cart_hash, $(all)]);
				loadWishlist();
			}).catch(() => { all.disabled = false; say(cfg.i18n.failed); loadWishlist(); });
			return;
		}
		const ask = e.target.closest('[data-mh-confirm], .woocommerce-orders-table .button.cancel');
		if (ask && !confirm(ask.dataset.mhConfirm || cfg.i18n.cancel)) { e.preventDefault(); return; }
		const copy = e.target.closest('[data-mh-copy]');
		if (copy) { navigator.clipboard?.writeText(copy.dataset.mhCopy).then(() => say(cfg.i18n.copied)).catch(() => say(cfg.i18n.failed)); return; }
		const next = e.target.closest('[data-mh-next]');
		if (next) {
			const t = next.closest('section').querySelector('[data-mh-track]'), end = t.scrollLeft + t.clientWidth >= t.scrollWidth - 8;
			const left = [...t.children].map(c => c.offsetLeft - t.offsetLeft).find(x => x > t.scrollLeft + 8);
			t.scrollTo({ left: end ? 0 : left, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
			return;
		}
		const city = e.target.closest('[data-mh-city]');
		if (city) {
			post({ action: 'mh_city', city: city.dataset.mhCity }).then(({ city: c, state }) => {
				document.querySelectorAll('[data-mh-city-name]').forEach(n => { n.textContent = c; });
				document.querySelectorAll('[data-mh-city]').forEach(b => b.setAttribute('aria-current', b.dataset.mhCity === c));
				document.dispatchEvent(new CustomEvent('mh:close'));
				const f = document.getElementById('billing_city'); if (f) { f.value = c; if (state) $('#billing_state').val(state).trigger('change'); $(document.body).trigger('update_checkout'); }
			}).catch(() => say(cfg.i18n.failed));
		}
	});

	/* Keranjang dan checkout: kupon di ringkasan, dan formulir masuk yang muncul di atas dibawa ke layar. */
	const coupon = document.getElementById('mh_coupon');
	if (coupon && $) {
		const btn = document.querySelector('[data-mh-coupon]'), msg = document.getElementById('mh-coupon-msg');
		const tell = (text, bad) => { msg.textContent = text; msg.hidden = !text; msg.classList.toggle('is-bad', !!bad); };
		const apply = () => {
			const code = coupon.value.trim(), wp = window.wc_checkout_params || window.wc_cart_params;
			if (!code || !wp) { coupon.focus(); return; }
			btn.disabled = true; tell('');
			fetch(wp.wc_ajax_url.replace('%%endpoint%%', 'apply_coupon'), { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ security: wp.apply_coupon_nonce, coupon_code: code, billing_email: document.getElementById('billing_email')?.value || '' }) })
				.then(r => r.text()).then(h => {
					const d = new DOMParser().parseFromString(h, 'text/html'), bad = !d.querySelector('.woocommerce-message, .is-success');
					tell(d.body.textContent.replace(/\s+/g, ' ').trim(), bad);
					if (!bad) { coupon.value = ''; if (!window.wc_checkout_params) $(document).trigger('wc_update_cart'); else { $(document.body).trigger('applied_coupon_in_checkout', [code]); $(document.body).trigger('update_checkout', { update_shipping_method: false }); } }
				}).catch(() => tell(cfg.i18n.failed, true)).finally(() => { btn.disabled = false; });
		};
		btn.addEventListener('click', e => { e.preventDefault(); apply(); });
		coupon.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
		$(document.body).on('removed_coupon_in_checkout removed_coupon', () => tell(''));
	}

	/* Tombol kurang dan tambah, dipakai di keranjang dan halaman produk. */
	let onQty = () => {};
	const paintStep = (box, q) => { const max = +q.max || Infinity; box.querySelector('[data-mh-step="-1"]').disabled = +q.value <= 1; box.querySelector('[data-mh-step="1"]').disabled = +q.value >= max; };
	document.addEventListener('click', e => {
		const s = e.target.closest('[data-mh-step]'); if (!s) return;
		const box = s.closest('.mh-step'), q = box.querySelector('.qty');
		q.value = Math.min(+q.max || Infinity, Math.max(1, (+q.value || 0) + +s.dataset.mhStep));
		paintStep(box, q); onQty(q, s.dataset.mhStep);
	});
	if ($) {
		$(document).on('focus', '.mh-step .qty', function () { setTimeout(() => this.select(), 0); });
		$(document).on('change', '.mh-step .qty', function () {
			const max = +this.max || 0, n = Math.floor(+this.value);
			if (this.value === '' || !(n >= (+this.min || 0))) this.value = this.defaultValue;
			else if (max && n > max) { this.value = max; say(cfg.i18n.stock.replace('%d', max)); }
			else this.value = n;
			paintStep(this.closest('.mh-step'), this); onQty(this);
		});
	}

	/* Kartu produk: begitu masuk keranjang, tombolnya berubah menjadi pengatur jumlah. */
	if ($ && document.querySelector('.mh-header, .mh-card')) {
		const want = {}, wait = {}, seq = {};
		const items = () => { try { return JSON.parse(document.querySelector('.mh-cart-count')?.dataset.items || '{}'); } catch (e) { return {}; } };
		const paintCards = () => {
			const has = items();
			document.querySelectorAll('.mh-card__qty').forEach(box => {
				const id = box.closest('.mh-card').dataset.product, n = want[id] ?? has[id] ?? 0, add = box.parentElement.querySelector('.ajax_add_to_cart'), focus = document.activeElement;
				const move = n ? focus === add : box.contains(focus);
				box.hidden = !n; add.hidden = !!n; box.classList.toggle('is-one', n === 1); box.querySelector('output').textContent = n;
				box.querySelector('[data-mh-card="1"]').disabled = !!box.dataset.max && n >= +box.dataset.max;
				if (move) (n ? box.querySelector('[data-mh-card="1"]') : add).focus({ preventScroll: true });
			});
		};
		document.addEventListener('click', e => {
			const b = e.target.closest('[data-mh-card]'); if (!b) return;
			const box = b.closest('.mh-card__qty'), id = box.closest('.mh-card').dataset.product, n = Math.max(0, (want[id] ?? items()[id] ?? 0) + +b.dataset.mhCard);
			want[id] = n; paintCards(); if (box.dataset.max && n >= +box.dataset.max && +b.dataset.mhCard > 0) say(cfg.i18n.stock.replace('%d', box.dataset.max));
			clearTimeout(wait[id]); const my = seq[id] = (seq[id] || 0) + 1;
			wait[id] = setTimeout(() => post({ action: 'mh_qty', product_id: id, qty: n }).then(d => {
				if (seq[id] !== my) return;
				delete want[id]; $(document.body).trigger('removed_from_cart', [d.fragments, d.hash]);
				if (document.querySelector('.woocommerce-cart-form')) $(document).trigger('wc_update_cart');
			}).catch(() => { if (seq[id] === my) { delete want[id]; paintCards(); say(cfg.i18n.failed); } }), n ? 450 : 0);
		});
		$(document.body).on('added_to_cart removed_from_cart wc_fragments_loaded wc_fragments_refreshed updated_wc_div wc_cart_emptied', () => setTimeout(paintCards, 0));
		document.addEventListener('mh:cards', paintCards); paintCards();
	}

	/* Halaman belanja: menu harga tertutup saat mengeklik di luar, dan kategori yang dipilih terlihat di HP. */
	const pops = [...document.querySelectorAll('.mh-range')];
	document.addEventListener('click', e => pops.forEach(p => { if (p.open && !p.contains(e.target)) p.open = false; }));
	pops.forEach(pop => {
		pop.addEventListener('keydown', e => {
			if (e.key === 'Escape' && pop.open) { pop.open = false; pop.querySelector('summary').focus(); return; }
			// Panah atas/bawah berpindah antar pilihan, seperti daftar pilihan biasa.
			if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
			const links = [...pop.querySelectorAll('li a')]; if (!links.length) return;
			e.preventDefault(); pop.open = true;
			const i = links.indexOf(document.activeElement), down = e.key === 'ArrowDown';
			const at = i < 0 ? Math.max(0, links.findIndex(a => a.hasAttribute('aria-current'))) : (i + (down ? 1 : -1) + links.length) % links.length;
			links[at].focus();
		});
		pop.addEventListener('toggle', () => {
			if (!pop.open) return;
			pops.forEach(p => { if (p !== pop) p.open = false; });
			pop.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest' });
		});
	});
	const chip = document.querySelector('.mh-chips [aria-current]');
	if (chip) chip.parentElement.scrollLeft = chip.offsetLeft - (chip.parentElement.clientWidth - chip.offsetWidth) / 2;

	/* Halaman produk: masuk keranjang tanpa memuat ulang. Produk bervariasi tetap lewat formulir biasa. */
	const buy = $ && document.querySelector('.single-product .product-type-simple form.cart'), atc = window.wc_add_to_cart_params;
	if (buy && atc) {
		const btn = buy.querySelector('.single_add_to_cart_button'), q = buy.querySelector('.qty'), bar = document.querySelector('.mh-buybar');
		const left = () => {
			const v = document.querySelector('.mh-incart')?.dataset.left; if (!v) return;
			q.max = Math.max(1, +v); btn.disabled = v === '0'; if (bar) bar.querySelector('button').disabled = btn.disabled;
			const box = q.closest('.mh-step'); if (box) { if (+q.value > +q.max) q.value = q.max; paintStep(box, q); if (v === '0') q.disabled = true; }
		};
		left();
		buy.addEventListener('submit', e => {
			e.preventDefault(); if (btn.classList.contains('loading') || btn.disabled) return;
			btn.classList.add('loading');
			fetch(atc.wc_ajax_url.replace('%%endpoint%%', 'add_to_cart'), { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ product_id: btn.value, quantity: q.value || 1 }) }).then(r => r.json()).then(d => {
				if (d.error) { location = d.product_url || location.href; return; }
				if (atc.cart_redirect_after_add === 'yes') { location = atc.cart_url; return; }
				q.value = 1; $(document.body).trigger('added_to_cart', [d.fragments, d.cart_hash, $(btn)]);
			}).catch(() => say(cfg.i18n.failed)).finally(() => btn.classList.remove('loading'));
		});
		$(document.body).on('added_to_cart wc_fragments_loaded wc_fragments_refreshed', () => setTimeout(left, 0));
		if (bar) {
			bar.querySelector('button').addEventListener('click', () => buy.requestSubmit(btn));
			const seen = new Set(), eye = new IntersectionObserver(x => { x.forEach(i => i.isIntersecting ? seen.add(i.target) : seen.delete(i.target)); bar.classList.toggle('is-off', seen.size > 0); });
			[btn, document.getElementById('respond'), document.querySelector('.mh-footer')].forEach(el => el && eye.observe(el));
		}
	}

	/* Keranjang: jumlah tersimpan sendiri setelah diubah. */
	if ($ && document.querySelector('.woocommerce-cart-form')) {
		let wait, back;
		const save = ms => { clearTimeout(wait); wait = setTimeout(() => { const b = document.querySelector('.mh-cart__update'); if (b) { b.disabled = false; $(b).trigger('click'); } }, ms); };
		onQty = (q, step) => { if (step || q.value !== q.defaultValue) { back = [q.name, step]; save(step ? 550 : 60); } };
		let eye;
		const bar = () => {
			eye?.disconnect();
			const b = document.querySelector('.mh-cart__bar'), btn = document.querySelector('.wc-proceed-to-checkout .checkout-button'); if (!b || !btn) return;
			// Hanya tampil selama tombol asli masih di bawah layar, jadi tidak pernah menutupi footer.
			eye = new IntersectionObserver(([x]) => b.classList.toggle('is-off', x.isIntersecting || x.boundingClientRect.top < innerHeight));
			eye.observe(btn);
		};
		bar();
		$(document.body).on('updated_cart_totals', () => {
			bar();
			const live = document.getElementById('mh-cart-live'), t = document.querySelector('.mh-cart__bar b'); if (live && t) live.textContent = cfg.i18n.total + ' ' + t.textContent;
		}).on('updated_wc_div', () => {
			if (!back) return;
			const q = document.getElementsByName(back[0])[0], s = back[1] && q?.closest('.mh-step')?.querySelector('[data-mh-step="' + back[1] + '"]'); back = null;
			(s && !s.disabled ? s : q)?.focus({ preventScroll: true });
		});
	}
	/* WooCommerce menggulir ke pemberitahuan tanpa tahu ada header yang menempel. */
	if ($) $(window).on('load', () => { if ($.scroll_to_notices) $.scroll_to_notices = el => { if (el.length) el[0].scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }; });
	/* Galat yang sudah tertulis di kolomnya tidak diulang di atas; pembeli langsung dibawa ke kolom pertama yang salah. */
	if ($) $(document.body).on('checkout_error', () => setTimeout(() => {
		const list = document.querySelector('.woocommerce-NoticeGroup-checkout ul');
		if (!list) return;
		const all = [...list.querySelectorAll('li')], here = all.filter(li => li.dataset.id && document.getElementById(li.dataset.id + '_description'));
		if (!here.length) return;
		here.forEach(li => { li.hidden = true; document.getElementById(li.dataset.id).closest('.form-row')?.classList.add('woocommerce-invalid'); });
		const sum = document.createElement('li'); sum.textContent = cfg.i18n.fix.replace('%d', here.length); list.prepend(sum);
		if (here.length < all.length) return;
		const first = here.map(li => document.getElementById(li.dataset.id)).sort((a, b) => a.compareDocumentPosition(b) & 4 ? -1 : 1)[0];
		$('html, body').stop();
		first.closest('.form-row').scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
		first.focus({ preventScroll: true });
	}, 60));
	/* Halaman akun: pesan salah ditaruh di bawah kolomnya, lalu pembeli dibawa ke kolom pertama yang salah. */
	const form = document.querySelector('.mh-form'), bad = form ? [...document.querySelectorAll('.woocommerce-error li[data-id]')].filter(li => document.getElementById(li.dataset.id)) : [];
	if (bad.length) {
		bad.forEach(li => {
			const i = document.getElementById(li.dataset.id), row = i.closest('.form-row'), p = document.createElement('span');
			p.className = 'mh-form__err'; p.id = i.id + '_err'; p.textContent = li.textContent.trim();
			row.append(p); row.classList.add('woocommerce-invalid'); i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', p.id);
			li.hidden = true;
			i.addEventListener('input', () => { p.remove(); row.classList.remove('woocommerce-invalid'); i.removeAttribute('aria-invalid'); }, { once: true });
		});
		const sum = document.createElement('li'); sum.textContent = cfg.i18n.fix.replace('%d', bad.length); bad[0].parentElement.prepend(sum);
		bad[0].closest('[role="alert"]')?.removeAttribute('role'); // WooCommerce memindahkan fokus ke kotak ini; fokusnya milik kolom yang salah.
		const first = form.querySelector('[aria-invalid]');
		addEventListener('load', () => setTimeout(() => { first.focus({ preventScroll: true }); first.closest('.form-row').scrollIntoView({ block: 'center' }); }, 80));
	}
	/* Formulir biasa: kolom kosong atau salah dijelaskan di bawah kolomnya, bukan dengan balon bawaan peramban. */
	document.querySelectorAll('form[data-mh-check]').forEach(f => {
		f.noValidate = true;
		const inputs = [...f.querySelectorAll('[data-mh-err]')], clear = i => { const p = document.getElementById(i.id + '_err'); if (!p) return; p.remove(); i.closest('.form-row').classList.remove('woocommerce-invalid'); i.removeAttribute('aria-invalid'); i.setAttribute('aria-describedby', i.dataset.mhNote || ''); };
		inputs.forEach(i => { i.dataset.mhNote = i.getAttribute('aria-describedby') || ''; i.addEventListener('input', () => clear(i)); });
		f.addEventListener('submit', e => {
			inputs.forEach(i => {
				clear(i); i.value = i.value.trim(); if (i.checkValidity()) return;
				const p = document.createElement('span'), row = i.closest('.form-row'); p.className = 'mh-form__err'; p.id = i.id + '_err'; p.textContent = i.dataset.mhErr;
				row.append(p); row.classList.add('woocommerce-invalid'); i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', (p.id + ' ' + i.dataset.mhNote).trim());
			});
			const first = f.querySelector('[aria-invalid]'); if (first) { e.preventDefault(); first.focus(); }
		});
	});
	if ($) $(document.body).on('click', 'a.showlogin', () => setTimeout(() => {
		const u = document.querySelector('form.woocommerce-form-login #username');
		if (u && u.offsetParent) { u.closest('form').scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); u.focus({ preventScroll: true }); }
	}, 450));

	/* Halaman kontak: saran sesuai topik, dan pesan terkirim tanpa memuat ulang halaman. */
	const msgForm = document.querySelector('form[data-mh-msg]');
	if (msgForm) {
		const t = JSON.parse(msgForm.dataset.mhMsg), box = msgForm.querySelector('[data-mh-msg-alert]'), hint = msgForm.querySelector('[data-mh-msg-hint]');
		const done = document.querySelector('[data-mh-msg-done]'), send = msgForm.querySelector('.mh-cx__send'), still = matchMedia('(prefers-reduced-motion: reduce)').matches;
		const field = n => msgForm.querySelector(`[data-mh-msg-field="${n}"]`);
		msgForm.querySelectorAll('input, textarea, select').forEach(i => { i.dataset.note = i.getAttribute('aria-describedby') || ''; });
		const clear = n => {
			const f = field(n); if (!f) return;
			f.querySelector('.mh-cx__err')?.remove();
			f.querySelectorAll('[aria-invalid]').forEach(i => { i.removeAttribute('aria-invalid'); i.dataset.note ? i.setAttribute('aria-describedby', i.dataset.note) : i.removeAttribute('aria-describedby'); });
		};
		const mark = (n, text) => {
			const f = field(n); if (!f) return;
			clear(n); const p = document.createElement('p'); p.className = 'mh-cx__err'; p.id = n + '_err'; p.textContent = text; f.append(p);
			f.querySelectorAll('input, textarea, select').forEach(i => { i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', (p.id + ' ' + i.dataset.note).trim()); });
		};
		const tell = text => { box.textContent = text || ''; box.hidden = !text; };
		const showHint = () => {
			const r = msgForm.querySelector('[name=msg_topic]:checked'), s = hint.querySelector('span');
			hint.hidden = !(r && r.dataset.hint); if (hint.hidden) return;
			s.textContent = r.dataset.hint + ' ';
			if (r.dataset.link) { const a = document.createElement('a'); a.href = r.dataset.link; a.textContent = r.dataset.linkText; s.append(a); }
		};
		msgForm.addEventListener('change', e => { if (e.target.name === 'msg_topic') showHint(); if (e.target.name) clear(e.target.name); });
		msgForm.addEventListener('input', e => { if (e.target.name) clear(e.target.name); });
		showHint();
		msgForm.addEventListener('submit', e => {
			e.preventDefault(); if (send.disabled) return;
			const label = send.querySelector('span'), idle = label.textContent, data = new FormData(msgForm);
			data.append('js', '1'); send.disabled = true; label.textContent = t.sending; tell('');
			fetch(msgForm.getAttribute('action'), { method: 'POST', credentials: 'same-origin', body: data }).then(r => r.json()).then(r => {
				msgForm.querySelectorAll('[data-mh-msg-field]').forEach(f => clear(f.dataset.mhMsgField));
				if (r.success) {
					done.querySelector('[data-mh-msg-no]').textContent = '#' + r.data.id;
					msgForm.reset(); showHint(); msgForm.hidden = true; done.hidden = false;
					done.scrollIntoView({ block: 'center', behavior: still ? 'auto' : 'smooth' }); done.focus({ preventScroll: true });
					return;
				}
				const d = r.data || {}; tell(t[d.state] || t.error);
				Object.entries(d.fields || {}).forEach(([n, text]) => mark(n, text));
				const first = msgForm.querySelector('[aria-invalid]');
				if (first) first.focus(); else box.scrollIntoView({ block: 'center', behavior: still ? 'auto' : 'smooth' });
			}).catch(() => { tell(navigator.onLine === false ? t.offline : t.error); box.scrollIntoView({ block: 'center' }); })
				.finally(() => { send.disabled = false; label.textContent = idle; });
		});
		done.querySelector('[data-mh-msg-again]').addEventListener('click', e => { e.preventDefault(); done.hidden = true; msgForm.hidden = false; msgForm.querySelector('#msg_text').focus(); });
	}

	/* Daftar isi halaman kebijakan: tandai bagian yang sedang dibaca. */
	const toc = document.querySelector('.mh-legal__toc');
	if (toc) {
		const links = [...toc.querySelectorAll('a[href^="#"]')];
		const heads = links.map(a => document.getElementById(decodeURIComponent(a.hash.slice(1)))).filter(Boolean);
		const jump = document.querySelector('[data-mh-toc-jump]'), label = jump && jump.querySelector('span'), base = label && label.textContent;
		let busy = 0, now = null;
		const spy = () => {
			busy = 0;
			// Bagian aktif: judul terakhir yang sudah sampai di bawah menu atas; di dasar halaman, bagian terakhir.
			const line = (parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 100) + 48;
			let on = null;
			heads.forEach(h => { if (h.getBoundingClientRect().top <= line) on = h; });
			if (innerHeight + scrollY >= document.documentElement.scrollHeight - 4 && heads.length) on = heads[heads.length - 1];
			if (on === now) return;
			now = on;
			links.forEach(a => { if (on && a.hash === '#' + on.id) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
			if (label) label.textContent = on ? on.textContent.trim() : base;
		};
		const later = () => { if (!busy) busy = requestAnimationFrame(spy); };
		addEventListener('scroll', later, { passive: true }); addEventListener('resize', later);
		spy();

		/* Di HP daftar isi ada di atas; tombol ini membawa kembali ke sana dan membukanya. */
		if (jump && 'IntersectionObserver' in window) {
			const wide = matchMedia('(min-width: 1000px)'), det = toc.querySelector('details');
			let away = false;
			const show = () => { jump.hidden = !away || wide.matches; };
			new IntersectionObserver(([e]) => { away = !e.isIntersecting && e.boundingClientRect.top < 0; show(); }).observe(toc);
			wide.addEventListener('change', show);
			jump.addEventListener('click', () => {
				if (det) det.open = true;
				toc.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
				const a = toc.querySelector('a[aria-current]') || toc.querySelector('a');
				if (a) a.focus({ preventScroll: true });
			});
		}
	}

	/* Halaman Bantuan: cari jawaban, buka-tutup halus, tautan ke tiap pertanyaan, dan penanda topik. */
	const faq = document.querySelector('[data-mh-faq]');
	if (faq) {
		const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
		const items = [...faq.querySelectorAll('[data-mh-faq-q-item]')], secs = [...faq.querySelectorAll('[data-mh-faq-sec]')];
		const form = faq.querySelector('[data-mh-faq-search]'), input = faq.querySelector('[data-mh-faq-q]'), status = faq.querySelector('[data-mh-faq-status]');
		const none = faq.querySelector('[data-mh-faq-none]'), popular = faq.querySelector('[data-mh-faq-popular]'), x = faq.querySelector('.mh-faq__clear');
		const fold = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
		const hay = new Map(items.map(d => [d, fold(d.closest('section').querySelector('h2').textContent + ' ' + d.textContent)]));
		const label = new Map(items.map(d => [d, d.querySelector('summary span').innerHTML]));
		const auto = new Set();
		const i18n = (cfg.i18n && cfg.i18n.faq) || {};

		/* Buka atau tutup satu pertanyaan dengan tinggi yang bergerak halus. */
		const toggle = (d, open, still) => {
			if (d.mhAnim) { d.mhAnim.cancel(); d.mhAnim = null; }
			if (open === d.open && !d.mhClosing) return;
			if (still || calm() || !d.animate) { d.open = open; d.mhClosing = false; return; }
			const from = d.offsetHeight;
			d.open = true;
			const to = open ? d.scrollHeight : d.querySelector('summary').offsetHeight + (d.offsetHeight - d.clientHeight);
			d.mhClosing = !open; d.style.overflow = 'hidden';
			const a = d.animate({ height: [from + 'px', to + 'px'] }, { duration: open ? 280 : 220, easing: 'cubic-bezier(.2,.7,.2,1)' });
			d.mhAnim = a;
			a.onfinish = () => { d.mhAnim = null; d.mhClosing = false; d.style.overflow = ''; if (!open) d.open = false; };
		};
		items.forEach(d => d.querySelector('summary').addEventListener('click', e => {
			e.preventDefault();
			const open = !d.open || d.mhClosing;
			toggle(d, open); auto.delete(d);
			history.replaceState(null, '', open ? '#' + d.id : location.pathname + location.search);
		}));

		/* Tautan ke sebuah pertanyaan (dari "Sering ditanyakan", tautan lain, atau alamat). */
		const reveal = (id, still) => {
			const d = id && document.getElementById(id);
			if (!d || !items.includes(d)) return null;
			if (d.hidden) clear();
			toggle(d, true, still);
			return d;
		};
		document.addEventListener('click', e => {
			const a = e.target.closest('a[href*="#"]');
			if (!a || a.pathname !== location.pathname || a.hash.length < 2) return;
			reveal(decodeURIComponent(a.hash.slice(1)));
		}, true);
		const fromHash = () => { const d = reveal(decodeURIComponent(location.hash.slice(1)), true); if (d) requestAnimationFrame(() => d.scrollIntoView({ block: 'start' })); };
		addEventListener('hashchange', fromHash); addEventListener('popstate', fromHash);

		/* Cari: semua kata harus ada di pertanyaan, jawaban, atau nama topiknya. */
		const mark = (d, words) => {
			const span = d.querySelector('summary span');
			span.innerHTML = label.get(d);
			if (!words.length) return;
			const walk = document.createTreeWalker(span, NodeFilter.SHOW_TEXT), nodes = [];
			while (walk.nextNode()) nodes.push(walk.currentNode);
			const re = new RegExp('(' + words.map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')', 'gi');
			nodes.forEach(n => {
				if (!re.test(n.data)) return; re.lastIndex = 0;
				const f = document.createDocumentFragment();
				n.data.split(re).forEach((t, i) => { if (!t) return; if (i % 2) { const m = document.createElement('mark'); m.textContent = t; f.append(m); } else f.append(t); });
				n.replaceWith(f);
			});
		};
		const run = () => {
			const q = fold(input.value), words = q ? q.split(' ') : [];
			let hits = 0;
			items.forEach(d => {
				const ok = words.every(w => hay.get(d).includes(w));
				d.hidden = !ok; if (ok) hits++;
				mark(d, ok ? words : []);
			});
			secs.forEach(s => { s.hidden = !s.querySelector('[data-mh-faq-q-item]:not([hidden])') && !!words.length; });
			// Sedikit hasil: langsung dibuka supaya jawabannya terbaca tanpa klik lagi.
			auto.forEach(d => { if (d.hidden || !words.length || hits > 3) { toggle(d, false, true); auto.delete(d); } });
			if (words.length && hits <= 3) items.forEach(d => { if (!d.hidden && !d.open) { toggle(d, true, true); auto.add(d); } });
			x.hidden = !input.value;
			if (popular) popular.hidden = !!words.length;
			none.hidden = !words.length || hits > 0;
			if (!none.hidden) none.querySelector('[data-mh-faq-word]').textContent = input.value.trim();
			status.textContent = !words.length ? '' : hits ? (hits === 1 ? i18n.one : (i18n.many || '%d').replace('%d', hits)) : '';
		};
		let wait = 0;
		const clear = () => { input.value = ''; run(); };
		form.hidden = false;
		form.addEventListener('submit', e => { e.preventDefault(); input.blur(); });
		input.addEventListener('input', () => { clearTimeout(wait); wait = setTimeout(run, 120); });
		input.addEventListener('keydown', e => { if (e.key === 'Escape' && input.value) { e.preventDefault(); clear(); } });
		faq.querySelectorAll('[data-mh-faq-clear]').forEach(b => b.addEventListener('click', () => { clear(); input.focus(); }));
		const start = new URLSearchParams(location.search).get('q');
		if (start) { input.value = start; run(); }
		fromHash();

		/* Penanda topik yang sedang dibaca; di HP barisnya ikut bergeser. */
		const links = new Map([...faq.querySelectorAll('[data-mh-faq-topic]')].map(a => [a.hash.slice(1), a]));
		const bar = faq.querySelector('.mh-faq__nav ul');
		const seen = new Map();
		const pick = () => {
			const on = secs.find(s => seen.get(s) && !s.hidden);
			links.forEach((a, id) => {
				const now = !!on && on.id === id;
				if (now) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
				if (now && bar.scrollWidth > bar.clientWidth) bar.scrollTo({ left: a.offsetLeft - 16, behavior: calm() ? 'auto' : 'smooth' });
			});
		};
		if ('IntersectionObserver' in window) {
			const io = new IntersectionObserver(es => { es.forEach(e => seen.set(e.target, e.isIntersecting)); pick(); }, { rootMargin: '-35% 0px -55% 0px' });
			secs.forEach(s => io.observe(s));
		}
	}

	/* Hitung mundur promo. Selisih jam perangkat dengan server dikoreksi, jadi semua pembeli melihat waktu yang sama. */
	document.querySelectorAll('[data-mh-until]').forEach(cd => {
		const end = +cd.dataset.mhUntil, skew = +cd.dataset.mhNow - Date.now() / 1000, part = k => cd.querySelector('[data-u="' + k + '"]');
		const pad = n => String(n).padStart(2, '0');
		let timer;
		const tick = () => {
			const left = Math.max(0, Math.floor(end - (Date.now() / 1000 + skew)));
			if (!left) {
				clearInterval(timer); cd.classList.add('is-over'); cd.textContent = cd.dataset.mhOver;
				const sec = cd.closest('[data-mh-deal]'); if (sec) sec.querySelector('.mh-dl__over').hidden = false;
				return;
			}
			const d = Math.floor(left / 86400);
			part('d').hidden = !d; part('d').querySelector('b').textContent = d;
			part('h').querySelector('b').textContent = pad(Math.floor(left % 86400 / 3600));
			part('m').querySelector('b').textContent = pad(Math.floor(left % 3600 / 60));
			part('s').querySelector('b').textContent = pad(left % 60);
		};
		tick(); timer = setInterval(tick, 1000);
	});

	/* Halaman Voucher: hitungan kupon mengikuti isi keranjang, tanpa menggeser produk yang sedang dilihat. */
	const deals = document.querySelector('[data-mh-deals]');
	if (deals && $) {
		let turn = 0;
		$(document.body).on('added_to_cart removed_from_cart', () => {
			const n = ++turn;
			fetch(location.pathname, { credentials: 'same-origin' }).then(r => r.text()).then(h => {
				const fresh = new DOMParser().parseFromString(h, 'text/html').querySelector('[data-mh-deals]');
				if (!fresh || n !== turn) return;
				const mark = document.querySelector('.mh-deals__sale'), y = mark ? mark.getBoundingClientRect().top : 0;
				deals.innerHTML = fresh.innerHTML;
				if (mark) scrollBy({ top: mark.getBoundingClientRect().top - y, behavior: 'instant' });
			}).catch(() => {});
		});
	}
	if ($) $(document.body).on('added_to_cart', () => say(cfg.i18n.added, { url: cfg.cart, text: cfg.i18n.viewCart }));
	paint(); loadWishlist();
})(window.jQuery);

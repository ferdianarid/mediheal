/* Chat pembeli dengan apoteker: tombol mengambang, jendela chat, dan ambil pesan baru berkala. */
( function () {
	var root = document.querySelector( '[data-mh-chat-root]' );
	if ( ! root || ! window.mhChat ) {
		return;
	}
	var C = window.mhChat, T = C.i18n;
	var fab = root.querySelector( '.mh-chat__fab' );
	var panel = root.querySelector( '.mh-chat__panel' );
	var badge = root.querySelector( '.mh-chat__badge' );
	var log = root.querySelector( '.mh-chat__log' );
	var form = root.querySelector( '[data-mh-chat-form]' );
	var user = root.hasAttribute( 'data-user' );
	var lang = document.documentElement.lang || 'id-ID';
	var last = 0, seen = 0, timer = 0, busy = false, loaded = false, att = null, lastDay = '';
	var phone = window.matchMedia( '(max-width: 640px)' );
	var fine = window.matchMedia( '(pointer: fine)' );

	function isOpen() {
		return ! panel.hidden;
	}

	function open( focus ) {
		if ( isOpen() ) {
			return;
		}
		panel.hidden = false;
		root.classList.add( 'is-open' );
		fab.setAttribute( 'aria-expanded', 'true' );
		document.documentElement.classList.toggle( 'mh-chat-lock', phone.matches );
		requestAnimationFrame( function () {
			root.classList.add( 'is-shown' );
		} );
		if ( user ) {
			poll( true );
		}
		var f = form && form.text;
		if ( focus !== false && f && fine.matches ) {
			f.focus();
		} else {
			panel.querySelector( '.mh-chat__x' ).focus( { preventScroll: true } );
		}
	}

	function close() {
		if ( ! isOpen() ) {
			return;
		}
		root.classList.remove( 'is-shown', 'is-open' );
		panel.hidden = true;
		fab.setAttribute( 'aria-expanded', 'false' );
		document.documentElement.classList.remove( 'mh-chat-lock' );
		fab.focus( { preventScroll: true } );
		schedule();
	}

	root.querySelectorAll( '[data-mh-chat-toggle]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			isOpen() ? close() : open();
		} );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && isOpen() && ! e.defaultPrevented ) {
			close();
		}
	} );
	// Tombol lain di halaman, misalnya "Tanya soal pesanan ini".
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-mh-chat-open]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		if ( b.dataset.order && form ) {
			var o = form.order && form.order.querySelector( 'option[value="' + b.dataset.order + '"]' );
			attach( b.dataset.order, o ? o.textContent : '#' + b.dataset.order );
		}
		open();
	} );
	phone.addEventListener( 'change', function () {
		document.documentElement.classList.toggle( 'mh-chat-lock', phone.matches && isOpen() );
	} );

	function setBadge( n ) {
		var was = +badge.textContent || 0;
		badge.textContent = n;
		badge.hidden = ! n;
		fab.classList.toggle( 'has-new', n > 0 );
		if ( n > was && ! isOpen() ) {
			fab.classList.remove( 'is-ping' );
			void fab.offsetWidth;
			fab.classList.add( 'is-ping' );
			fab.setAttribute( 'aria-label', T.unread + ' (' + n + ')' );
		}
		if ( ! n ) {
			fab.removeAttribute( 'aria-label' );
		}
	}

	if ( ! user ) {
		if ( '#chat' === location.hash ) {
			open();
		}
		return;
	}

	/* ---------- Tampilan pesan ---------- */
	function dayLabel( d ) {
		var t = new Date(), y = new Date();
		y.setDate( t.getDate() - 1 );
		if ( d.toDateString() === t.toDateString() ) {
			return T.today;
		}
		if ( d.toDateString() === y.toDateString() ) {
			return T.yesterday;
		}
		return d.toLocaleDateString( lang, { day: 'numeric', month: 'long', year: d.getFullYear() === t.getFullYear() ? undefined : 'numeric' } );
	}

	// Teks biasa, tautan http(s) dijadikan tautan.
	function fill( el, text ) {
		text.split( /(https?:\/\/[^\s<]+)/ ).forEach( function ( part, i ) {
			if ( i % 2 ) {
				var a = document.createElement( 'a' );
				a.href = part;
				a.textContent = part;
				a.target = '_blank';
				a.rel = 'noopener nofollow';
				el.appendChild( a );
			} else if ( part ) {
				el.appendChild( document.createTextNode( part ) );
			}
		} );
	}

	function render( m, pending ) {
		var d = new Date( m.ts * 1000 ), key = d.toDateString(), sep = null, prev = lastDay;
		if ( key !== lastDay ) {
			lastDay = key;
			sep = document.createElement( 'p' );
			sep.className = 'mh-chat__day';
			sep.textContent = dayLabel( d );
			log.appendChild( sep );
		}
		var row = document.createElement( 'div' );
		row.className = 'mh-chat__msg mh-chat__msg--' + ( m.admin ? 'them' : 'me' );
		if ( m.id ) {
			row.dataset.id = m.id;
		}
		var b = document.createElement( 'div' );
		b.className = 'mh-chat__bubble';
		if ( m.order ) {
			var o = document.createElement( 'a' );
			o.className = 'mh-chat__order';
			o.href = m.order.url;
			o.innerHTML = '<strong></strong><span></span>';
			o.firstChild.textContent = m.order.no;
			o.lastChild.textContent = m.order.status + ' · ' + m.order.total;
			b.appendChild( o );
		}
		if ( m.text ) {
			var p = document.createElement( 'p' );
			fill( p, m.text );
			b.appendChild( p );
		}
		row.appendChild( b );
		var meta = document.createElement( 'span' );
		meta.className = 'mh-chat__meta';
		meta.textContent = ( m.admin ? T.pharm + ' · ' : '' ) + d.toLocaleTimeString( lang, { hour: '2-digit', minute: '2-digit' } ) + ( m.admin ? '' : ' · ' + ( pending ? '…' : ( m.seen ? T.read : T.sent ) ) );
		row.appendChild( meta );
		if ( pending ) {
			row.classList.add( 'is-pending' );
		}
		log.appendChild( row );
		// Pesan yang sedang dikirim bisa ditarik lagi beserta pemisah harinya.
		row.undo = function () {
			row.remove();
			if ( sep ) {
				sep.remove();
				lastDay = prev;
			}
		};
		return row;
	}

	function markSeen() {
		log.querySelectorAll( '.mh-chat__msg--me[data-id]:not(.is-read)' ).forEach( function ( r ) {
			if ( +r.dataset.id <= seen ) {
				r.classList.add( 'is-read' );
				var meta = r.querySelector( '.mh-chat__meta' );
				meta.textContent = meta.textContent.replace( T.sent, T.read );
			}
		} );
	}

	function nearBottom() {
		return log.scrollHeight - log.scrollTop - log.clientHeight < 80;
	}
	function toBottom() {
		log.scrollTop = log.scrollHeight;
	}

	function take( data ) {
		var stick = ! loaded || nearBottom();
		( data.items || [] ).forEach( function ( m ) {
			if ( m.id > last && ! log.querySelector( '[data-id="' + m.id + '"]' ) ) {
				render( m );
				last = m.id;
			}
		} );
		if ( last ) {
			root.classList.add( 'has-log' );
		}
		seen = Math.max( seen, data.seen || 0 );
		markSeen();
		setBadge( isOpen() ? 0 : data.unread || 0 );
		if ( stick ) {
			toBottom();
		}
		loaded = true;
	}

	/* ---------- Jaringan ---------- */
	function send( fields ) {
		var body = new FormData();
		body.append( 'action', 'mh_chat' );
		body.append( 'nonce', C.nonce );
		body.append( 'after', last );
		Object.keys( fields ).forEach( function ( k ) {
			body.append( k, fields[ k ] );
		} );
		return fetch( C.ajax, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json().then( function ( j ) {
				if ( ! r.ok || ! j.success ) {
					throw ( j && j.data ) || {};
				}
				return j.data;
			} );
		} );
	}

	function schedule() {
		clearTimeout( timer );
		if ( document.hidden ) {
			return;
		}
		timer = setTimeout( function () {
			poll( isOpen() );
		}, isOpen() ? 4000 : 30000 );
	}

	function poll( opened ) {
		if ( busy ) {
			return schedule();
		}
		busy = true;
		send( { op: 'get', open: opened ? 1 : '' } ).then( take ).catch( function () {} ).then( function () {
			busy = false;
			schedule();
		} );
	}

	document.addEventListener( 'visibilitychange', function () {
		document.hidden ? clearTimeout( timer ) : poll( isOpen() );
	} );
	schedule();
	if ( '#chat' === location.hash ) {
		history.replaceState( null, '', location.pathname + location.search );
		open();
	}

	/* ---------- Menulis ---------- */
	var text = form.text, err = form.querySelector( '.mh-chat__err' ), chip = form.querySelector( '.mh-chat__att' );

	function grow() {
		text.style.height = 'auto';
		text.style.height = Math.min( text.scrollHeight, 132 ) + 'px';
	}
	text.addEventListener( 'input', function () {
		grow();
		err.hidden = true;
	} );
	text.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && ! e.shiftKey && ! e.isComposing && fine.matches ) {
			e.preventDefault();
			form.requestSubmit ? form.requestSubmit() : form.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
		}
	} );

	function attach( id, label ) {
		att = id ? { id: id, label: label } : null;
		chip.hidden = ! att;
		chip.querySelector( 'span' ).textContent = att ? label : '';
	}
	chip.querySelector( 'button' ).addEventListener( 'click', function () {
		attach( null );
		text.focus();
	} );
	if ( form.order ) {
		form.order.addEventListener( 'change', function () {
			var o = form.order.selectedOptions[ 0 ];
			if ( form.order.value ) {
				attach( form.order.value, o.textContent );
			}
			form.order.value = '';
			text.focus();
		} );
	}
	root.querySelectorAll( '[data-mh-chat-quick] button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			text.value = b.textContent + ' ';
			grow();
			text.focus();
			text.setSelectionRange( text.value.length, text.value.length );
		} );
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var msg = text.value.trim();
		if ( ! msg && ! att ) {
			text.focus();
			return;
		}
		var sentAtt = att;
		var row = render( { admin: false, text: msg, ts: Date.now() / 1000, order: sentAtt ? { no: sentAtt.label, status: '', total: '', url: '#' } : null }, true );
		root.classList.add( 'has-log' );
		toBottom();
		text.value = '';
		grow();
		attach( null );
		err.hidden = true;
		send( { op: 'send', open: 1, text: msg, order: sentAtt ? sentAtt.id : '' } ).then( function ( data ) {
			row.undo();
			take( data );
			toBottom();
		} ).catch( function ( x ) {
			row.undo();
			text.value = msg;
			grow();
			if ( sentAtt ) {
				attach( sentAtt.id, sentAtt.label );
			}
			err.textContent = ( x && x.msg ) || T.failed;
			err.hidden = false;
		} );
	} );

} )();

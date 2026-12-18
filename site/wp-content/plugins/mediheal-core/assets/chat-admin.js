/* Menu Chat di admin: daftar percakapan dan balasan apoteker. */
( function () {
	var root = document.querySelector( '[data-mh-admin-chat]' );
	if ( ! root || ! window.mhChat ) {
		return;
	}
	var C = window.mhChat, T = C.i18n, lang = document.documentElement.lang || 'id-ID';
	var list = root.querySelector( '.mh-ac__list' ), none = root.querySelector( '.mh-ac__none' ), q = root.querySelector( '#mh-ac-q' );
	var empty = root.querySelector( '.mh-ac__empty' ), head = root.querySelector( '.mh-ac__head' ), log = root.querySelector( '.mh-ac__log' ), form = root.querySelector( '.mh-ac__form' );
	var text = form.querySelector( 'textarea' );
	var user = +root.dataset.user || 0, last = 0, seen = 0, lastDay = '', threads = [], timer = 0, busy = false;

	function call( fields ) {
		var body = new FormData();
		body.append( 'action', 'mh_chat_admin' );
		body.append( 'nonce', C.nonce );
		body.append( 'user', user );
		body.append( 'after', last );
		Object.keys( fields || {} ).forEach( function ( k ) {
			body.append( k, fields[ k ] );
		} );
		return fetch( C.ajax, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} ).then( function ( j ) {
			if ( ! j || ! j.success ) {
				throw new Error( 'fail' );
			}
			return j.data;
		} );
	}

	function when( ts ) {
		var d = new Date( ts * 1000 ), t = new Date();
		return d.toDateString() === t.toDateString() ? d.toLocaleTimeString( lang, { hour: '2-digit', minute: '2-digit' } ) : d.toLocaleDateString( lang, { day: 'numeric', month: 'short' } );
	}
	function dayLabel( d ) {
		var t = new Date(), y = new Date();
		y.setDate( t.getDate() - 1 );
		return d.toDateString() === t.toDateString() ? T.today : d.toDateString() === y.toDateString() ? T.yesterday : d.toLocaleDateString( lang, { day: 'numeric', month: 'long', year: 'numeric' } );
	}

	function drawThreads() {
		var term = q.value.trim().toLowerCase();
		list.textContent = '';
		threads.filter( function ( t ) {
			return ! term || ( t.name + ' ' + t.email ).toLowerCase().indexOf( term ) > -1;
		} ).forEach( function ( t ) {
			var li = document.createElement( 'li' ), b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'mh-ac__th' + ( t.id === user ? ' is-on' : '' ) + ( t.unread ? ' is-new' : '' );
			b.innerHTML = '<span class="mh-ac__th-top"><strong></strong><time></time></span><span class="mh-ac__th-txt"></span>';
			b.querySelector( 'strong' ).textContent = t.name;
			b.querySelector( 'time' ).textContent = when( t.ts );
			b.querySelector( '.mh-ac__th-txt' ).textContent = ( t.admin ? T.you + ': ' : '' ) + t.text;
			if ( t.unread ) {
				var n = document.createElement( 'span' );
				n.className = 'mh-ac__n';
				n.textContent = t.unread;
				b.querySelector( '.mh-ac__th-top' ).appendChild( n );
			}
			if ( t.id === user ) {
				b.setAttribute( 'aria-current', 'true' );
			}
			b.addEventListener( 'click', function () {
				pick( t.id );
			} );
			li.appendChild( b );
			list.appendChild( li );
		} );
		none.hidden = threads.length > 0;
	}
	q.addEventListener( 'input', drawThreads );

	function fill( el, s ) {
		s.split( /(https?:\/\/[^\s<]+)/ ).forEach( function ( part, i ) {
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

	function render( m ) {
		var d = new Date( m.ts * 1000 );
		if ( d.toDateString() !== lastDay ) {
			lastDay = d.toDateString();
			var sep = document.createElement( 'p' );
			sep.className = 'mh-ac__day';
			sep.textContent = dayLabel( d );
			log.appendChild( sep );
		}
		var row = document.createElement( 'div' );
		row.className = 'mh-ac__msg' + ( m.admin ? ' is-me' : '' );
		row.dataset.id = m.id;
		var b = document.createElement( 'div' );
		b.className = 'mh-ac__bubble';
		if ( m.order ) {
			var o = document.createElement( 'a' );
			o.className = 'mh-ac__order';
			o.href = m.order.url;
			o.target = '_blank';
			o.innerHTML = '<small></small><strong></strong><span></span>';
			o.children[ 0 ].textContent = T.order;
			o.children[ 1 ].textContent = m.order.no;
			o.children[ 2 ].textContent = m.order.status + ' · ' + m.order.total;
			b.appendChild( o );
		}
		if ( m.text ) {
			var p = document.createElement( 'p' );
			fill( p, m.text );
			b.appendChild( p );
		}
		var meta = document.createElement( 'span' );
		meta.className = 'mh-ac__meta';
		meta.textContent = d.toLocaleTimeString( lang, { hour: '2-digit', minute: '2-digit' } );
		row.appendChild( b );
		row.appendChild( meta );
		log.appendChild( row );
	}

	function take( data ) {
		threads = data.threads || [];
		drawThreads();
		if ( ! user || ! data.user ) {
			return;
		}
		var stick = log.scrollHeight - log.scrollTop - log.clientHeight < 80 || ! last;
		head.querySelector( 'strong' ).textContent = data.user.name;
		head.querySelector( 'span' ).textContent = data.user.email;
		head.querySelector( 'a' ).href = C.orders + data.user.id;
		( data.items || [] ).forEach( function ( m ) {
			if ( m.id > last ) {
				render( m );
				last = m.id;
			}
		} );
		seen = Math.max( seen, data.seen || 0 );
		log.querySelectorAll( '.mh-ac__msg.is-me:not(.is-read)' ).forEach( function ( r ) {
			if ( +r.dataset.id <= seen ) {
				r.classList.add( 'is-read' );
				r.querySelector( '.mh-ac__meta' ).textContent += ' · ' + T.read;
			}
		} );
		if ( stick ) {
			log.scrollTop = log.scrollHeight;
		}
	}

	function pick( id ) {
		user = id;
		last = 0;
		seen = 0;
		lastDay = '';
		log.textContent = '';
		empty.hidden = true;
		head.hidden = log.hidden = form.hidden = false;
		var u = new URL( location.href );
		u.searchParams.set( 'user', id );
		history.replaceState( null, '', u );
		poll();
		text.focus();
	}

	function poll() {
		clearTimeout( timer );
		if ( busy ) {
			timer = setTimeout( poll, 1000 );
			return;
		}
		busy = true;
		call().then( take ).catch( function () {} ).then( function () {
			busy = false;
			if ( ! document.hidden ) {
				timer = setTimeout( poll, 5000 );
			}
		} );
	}
	document.addEventListener( 'visibilitychange', function () {
		document.hidden ? clearTimeout( timer ) : poll();
	} );

	text.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && ! e.shiftKey && ! e.isComposing ) {
			e.preventDefault();
			form.requestSubmit();
		}
	} );
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var msg = text.value.trim(), btn = form.querySelector( 'button' );
		if ( ! msg || ! user ) {
			return;
		}
		btn.disabled = true;
		text.value = '';
		call( { op: 'send', text: msg } ).then( function ( data ) {
			take( data );
			log.scrollTop = log.scrollHeight;
		} ).catch( function () {
			text.value = msg;
			window.alert( T.failed );
		} ).then( function () {
			btn.disabled = false;
			text.focus();
		} );
	} );

	if ( user ) {
		pick( user );
	} else {
		poll();
	}
} )();

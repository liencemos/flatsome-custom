/* Tonehaus storefront behaviour: card scrollers, mega-menu hover tabs, header contact menu, newsletter. */
( function ( $ ) {
	'use strict';

	var i18n = ( window.thStore && window.thStore.i18n ) || {};

	// Horizontal card rows (`.th-scroller` on a UX Builder row) get prev/next buttons.
	function initScroller( row ) {
		if ( row.dataset.thScroller ) {
			return;
		}
		row.dataset.thScroller = '1';
		var wrap = document.createElement( 'div' );
		wrap.className = 'th-scroller-wrap';
		row.parentNode.insertBefore( wrap, row );
		wrap.appendChild( row );
		[ 'prev', 'next' ].forEach( function ( dir ) {
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'th-scroller__btn th-scroller__btn--' + dir;
			btn.setAttribute( 'aria-label', i18n[ dir ] || dir );
			btn.addEventListener( 'click', function () {
				var step = Math.max( 240, row.clientWidth * 0.8 );
				row.scrollBy( { left: 'prev' === dir ? -step : step, behavior: 'smooth' } );
			} );
			wrap.appendChild( btn );
		} );
		function update() {
			var max = row.scrollWidth - row.clientWidth - 2;
			wrap.classList.toggle( 'is-start', row.scrollLeft <= 2 );
			wrap.classList.toggle( 'is-end', row.scrollLeft >= max );
		}
		row.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	}

	function initScrollers( root ) {
		( root || document ).querySelectorAll( '.th-scroller' ).forEach( initScroller );
	}

	// Mega menu category list: open a tab on hover like a desktop flyout.
	$( document ).on( 'mouseenter', '.th-mega .tabbed-content.tabs-vertical > .nav > li > a', function () {
		if ( window.matchMedia( '(hover: hover)' ).matches && ! $( this ).parent().hasClass( 'active' ) ) {
			$( this ).trigger( 'click' );
		}
	} );

	// Header contact dropdown (click for touch screens, hover handled in CSS).
	$( document ).on( 'click', '.th-hcontact__toggle', function ( e ) {
		e.preventDefault();
		var menu = $( this ).closest( '.th-hcontact__menu' );
		var open = ! menu.hasClass( 'is-open' );
		$( '.th-hcontact__menu' ).removeClass( 'is-open' ).find( '.th-hcontact__toggle' ).attr( 'aria-expanded', 'false' );
		menu.toggleClass( 'is-open', open );
		$( this ).attr( 'aria-expanded', open ? 'true' : 'false' );
	} );
	$( document ).on( 'click', function ( e ) {
		if ( ! $( e.target ).closest( '.th-hcontact__menu' ).length ) {
			$( '.th-hcontact__menu' ).removeClass( 'is-open' ).find( '.th-hcontact__toggle' ).attr( 'aria-expanded', 'false' );
		}
	} );

	$( document ).on( 'submit', '.th-newsletter', function ( e ) {
		e.preventDefault();
		var form = $( this );
		var msg = form.find( '.th-newsletter__message' );
		var btn = form.find( 'button[type=submit]' ).prop( 'disabled', true );
		$.post( window.thStore.ajaxUrl, {
			action: 'th_newsletter',
			nonce: window.thStore.nonce,
			email: form.find( 'input[name=email]' ).val(),
			company: form.find( 'input[name=company]' ).val()
		} )
			.done( function ( res ) {
				form.addClass( 'is-done' );
				msg.text( res.data.message );
			} )
			.fail( function ( xhr ) {
				msg.text( ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || i18n.error );
			} )
			.always( function () {
				btn.prop( 'disabled', false );
			} );
	} );

	$( function () {
		initScrollers();
	} );
	$( document ).on( 'flatsome-infiniteScroll-append', function () {
		initScrollers();
	} );

	// Elements pinned under the sticky header (product section nav, anchor targets) read its height from --th-header-h.
	var headerWrap = document.querySelector( '#header .header-wrapper' );
	if ( headerWrap ) {
		var syncHeader = function () {
			var height = headerWrap.classList.contains( 'stuck' ) ? Math.max( 0, headerWrap.getBoundingClientRect().bottom ) : headerWrap.offsetHeight;
			document.documentElement.style.setProperty( '--th-header-h', Math.round( height ) + 'px' );
		};
		// The stuck header slides in, so measure again once its animation has settled.
		var settle;
		var onScroll = function () {
			syncHeader();
			clearTimeout( settle );
			settle = setTimeout( function () {
				syncHeader();
				window.dispatchEvent( new Event( 'th:header' ) );
			}, 450 );
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', syncHeader );
		syncHeader();
	}
	// Product page: share link, sticky product bar, active section tab, and the "Complete Your Order" total.
	$( document ).on( 'click', '[data-th-share]', function () {
		var btn = this;
		if ( navigator.share ) {
			navigator.share( { title: document.title, url: location.href } ).catch( function () {} );
		} else if ( navigator.clipboard ) {
			navigator.clipboard.writeText( location.href ).then( function () {
				btn.textContent = btn.getAttribute( 'data-copied' );
			} );
		}
	} );
	$( document ).on( 'click', '[data-th-buy]', function () {
		var main = document.querySelector( '.product-info form.cart .single_add_to_cart_button' );
		if ( ! main ) {
			return;
		}
		if ( main.classList.contains( 'disabled' ) || main.form.classList.contains( 'variations_form' ) ) {
			main.form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			var field = main.form.querySelector( 'select, input:not([type=hidden])' ) || main;
			field.focus( { preventScroll: true } );
		} else {
			main.click();
		}
	} );
	var sticky = document.querySelector( '.th-pdp-sticky' );
	if ( sticky ) {
		var navLinks = [].slice.call( sticky.querySelectorAll( '.th-pdp-nav a' ) );
		var updateSticky = function () {
			var top = sticky.getBoundingClientRect().top;
			var offset = parseFloat( getComputedStyle( sticky ).top ) || 0;
			sticky.classList.toggle( 'is-stuck', top <= offset + 1 && window.scrollY > 200 );
			var line = offset + sticky.offsetHeight + 20;
			var current = null;
			navLinks.forEach( function ( link ) {
				var target = document.querySelector( link.getAttribute( 'href' ) );
				if ( target && target.getBoundingClientRect().top <= line ) {
					current = link;
				}
			} );
			navLinks.forEach( function ( link ) {
				link.classList.toggle( 'is-active', link === current );
			} );
		};
		window.addEventListener( 'scroll', updateSticky, { passive: true } );
		window.addEventListener( 'resize', updateSticky );
		window.addEventListener( 'th:header', updateSticky );
		updateSticky();
	}
	$( document ).on( 'change', '.th-bundle__check', function () {
		var form = $( this ).closest( '.th-bundle__form' );
		var main = form.find( '.th-bundle__item' ).first().find( '.th-bundle__price .amount' ).text().replace( /[^0-9.]/g, '' );
		var total = parseFloat( main ) || 0;
		var count = 1;
		form.find( '.th-bundle__check:checked' ).each( function () {
			total += parseFloat( this.getAttribute( 'data-price' ) ) || 0;
			count++;
		} );
		$( this ).closest( '.th-bundle__item' ).toggleClass( 'is-off', ! this.checked );
		var money = new Intl.NumberFormat( document.documentElement.lang || 'en-US', { style: 'currency', currency: form.data( 'currency' ) || 'USD' } ).format( total );
		form.find( '.th-bundle__total' ).text( money );
		form.find( '.th-bundle__count' ).text( form.find( '.th-bundle__count' ).data( 'label' ).replace( '%d', count ) );
		var submit = form.find( '.th-bundle__submit' );
		submit.text( submit.data( 'label' ).replace( '%d', count ) );
	} );
}( jQuery ) );

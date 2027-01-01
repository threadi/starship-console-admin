/**
 * Starship Console Admin – sounds in the dashboard.
 *
 * Plays short signal tones on clicks on controls, generated in the browser with
 * the Web Audio API (no audio files). Loaded only for users who use the color
 * scheme "Starship Console" and did not switch off the sounds in their profile.
 *
 * The tones are the same as in the theme Starship Console.
 *
 * @package starship-console-admin
 */

( function () {
	'use strict';

	/**
	 * Settings from PHP, see Sound::enqueue_script().
	 */
	const config = Object.assign(
		{
			volume: 40,
			delay: 110,
		},
		window.starshipConsoleAdminSound || {}
	);

	let audioCtx = null;

	/**
	 * Play a sequence of short tones.
	 *
	 * @param {Array<Array<number>>} notes Pairs of frequency (Hz) and duration (ms).
	 * @param {string}               wave  Waveform of the oscillator.
	 */
	function play( notes, wave ) {
		try {
			audioCtx = audioCtx || new ( window.AudioContext || window.webkitAudioContext )();
			if ( 'suspended' === audioCtx.state ) {
				audioCtx.resume();
			}
			let t = audioCtx.currentTime;
			const peak = 0.0001 + 0.22 * ( config.volume / 100 );
			notes.forEach( function ( note ) {
				const dur = note[ 1 ] / 1000;
				const osc = audioCtx.createOscillator();
				const gain = audioCtx.createGain();
				osc.type = wave || 'sine';
				osc.frequency.setValueAtTime( note[ 0 ], t );
				gain.gain.setValueAtTime( 0.0001, t );
				gain.gain.exponentialRampToValueAtTime( peak, t + 0.006 );
				gain.gain.exponentialRampToValueAtTime( 0.0001, t + dur );
				osc.connect( gain ).connect( audioCtx.destination );
				osc.start( t );
				osc.stop( t + dur + 0.02 );
				t += dur * 0.85;
			} );
		} catch ( e ) {
			// No audio available – carry on silently.
		}
	}

	const tones = {
		nav: function () {
			play( [ [ 1318, 55 ], [ 1760, 70 ] ] );
		},
		button: function () {
			play( [ [ 1046, 80 ] ], 'triangle' );
		},
		link: function () {
			play( [ [ 1568, 45 ] ] );
		},
		toggle: function () {
			play( [ [ 660, 60 ], [ 990, 90 ] ], 'square' );
		},
	};

	const controlSelector =
		'a[href], button, input[type="submit"], input[type="button"], input[type="reset"], input[type="checkbox"], input[type="radio"], select, summary, [role="button"], [role="menuitem"], [role="tab"]';

	/**
	 * Return the tone for a control.
	 *
	 * @param {Element} el The clicked control.
	 * @return {Function} The tone.
	 */
	function toneFor( el ) {
		// Admin menu and toolbar: like the navigation of the theme.
		if ( el.closest( '#adminmenu, #wpadminbar' ) ) {
			return tones.nav;
		}
		if ( el.matches( 'input[type="checkbox"], input[type="radio"], [role="tab"]' ) ) {
			return tones.toggle;
		}
		if ( el.matches( 'a[href]' ) && ! el.matches( '.button, .page-title-action' ) ) {
			return tones.link;
		}
		return tones.button;
	}

	/**
	 * Check whether a link click leads to another page in this tab.
	 *
	 * @param {MouseEvent}        event Click event.
	 * @param {HTMLAnchorElement} link  Clicked link.
	 * @return {boolean} Whether the navigation should be delayed briefly.
	 */
	function isSameTabNavigation( event, link ) {
		if ( event.defaultPrevented || 0 !== event.button ) {
			return false;
		}
		if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
			return false;
		}
		if ( link.target && '_self' !== link.target ) {
			return false;
		}
		if ( link.hasAttribute( 'download' ) ) {
			return false;
		}
		const url = new URL( link.href, window.location.href );
		if ( ! /^https?:$/.test( url.protocol ) ) {
			return false;
		}
		const samePage =
			url.origin === window.location.origin &&
			url.pathname === window.location.pathname &&
			url.search === window.location.search;
		return ! ( samePage && url.hash );
	}

	// On window, so that the handler runs after the handlers of WordPress on document
	// (e.g. confirmations): links they cancel are not followed.
	window.addEventListener( 'click', function ( event ) {
		if ( ! event.target || ! event.target.closest ) {
			return;
		}
		const el = event.target.closest( controlSelector );
		if ( ! el || el.matches( ':disabled, [aria-disabled="true"]' ) ) {
			return;
		}
		toneFor( el )();

		// Delay the page change a little, so that the tone is not cut off.
		if ( el.matches( 'a[href]' ) && config.delay > 0 && isSameTabNavigation( event, el ) ) {
			event.preventDefault();
			window.setTimeout( function () {
				window.location.href = el.href;
			}, config.delay );
		}
	} );
}() );

/**
 * ShapeLMS front-end script.
 *
 * Vanilla JS, no dependencies. Configuration is read from data attributes on
 * the nearest [data-rest-url] root; nothing is inlined in the page.
 *
 * @package ShapeLMS
 */
( function () {
	'use strict';

	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( s ) {
		return s;
	};
	var sprintf = window.wp && window.wp.i18n ? window.wp.i18n.sprintf : function ( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return s.replace( /%%|%(\d+)\$?[sd]|%[sd]/g, function ( match, pos ) {
			if ( match === '%%' ) {
				return '%';
			}
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	};
	var _n = window.wp && window.wp.i18n ? window.wp.i18n._n : function ( single, plural, n ) {
		return n === 1 ? single : plural;
	};

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	/*
	 * Question type registry for add-ons:
	 * window.shapelmsQuestionTypes[ typeId ] = {
	 *   render( { question, answer, setAnswer, el, __ } ) => Element,   // the input UI
	 *   format( question, value ) => string,                           // value shown in the review
	 * }
	 * setAnswer( value ) stores the answer and saves it to the server.
	 */
	window.shapelmsQuestionTypes = window.shapelmsQuestionTypes || {};

	/*
	 * Built-in image question types. Text from the server always goes in with textContent.
	 */
	function textNode( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text !== undefined && text !== null ) {
			n.textContent = String( text );
		}
		return n;
	}

	window.shapelmsQuestionTypes.image_choice = {
		render: function ( ctx ) {
			var data = ctx.question.data || {};
			var multi = !! data.multiple;
			var wrap = textNode( 'div', 'shapelms-image-choice' );

			( data.options || [] ).forEach( function ( opt, i ) {
				var label = textNode( 'label', 'shapelms-image-card' );
				var input = document.createElement( 'input' );
				var caption = String( opt.text || '' ) || sprintf( /* translators: %d: image number */ __( 'Image %d', 'shapelms' ), i + 1 );

				input.type = multi ? 'checkbox' : 'radio';
				input.name = 'q_' + ctx.question.id;
				input.value = opt.id;
				input.checked = multi ? Array.isArray( ctx.answer ) && ctx.answer.indexOf( opt.id ) !== -1 : ctx.answer === opt.id;
				input.addEventListener( 'change', function () {
					ctx.setAnswer( multi ? Array.prototype.map.call( wrap.querySelectorAll( 'input:checked' ), function ( box ) {
						return box.value;
					} ) : opt.id );
				} );

				label.appendChild( input );
				if ( opt.image ) {
					var img = document.createElement( 'img' );
					img.src = opt.image;
					img.alt = caption;
					img.loading = 'lazy';
					label.appendChild( img );
				}
				label.appendChild( textNode( 'span', 'shapelms-image-card__caption', caption ) );
				wrap.appendChild( label );
			} );

			if ( multi ) {
				wrap.appendChild( textNode( 'p', 'shapelms-image-choice__hint shapelms-muted', __( 'Select all that apply.', 'shapelms' ) ) );
			}
			return wrap;
		},
		format: function ( q, value ) {
			var names = {};
			( ( q.data && q.data.options ) || [] ).forEach( function ( o, i ) {
				names[ o.id ] = String( o.text || '' ) || sprintf( /* translators: %d: image number */ __( 'Image %d', 'shapelms' ), i + 1 );
			} );
			return ( Array.isArray( value ) ? value : [ value ] ).map( function ( id ) {
				return names[ id ] || id;
			} ).join( ', ' );
		},
	};

	window.shapelmsQuestionTypes.image_matching = {
		render: function ( ctx ) {
			var data = ctx.question.data || {};
			var current = ctx.answer && typeof ctx.answer === 'object' ? Object.assign( {}, ctx.answer ) : {};
			var wrap = textNode( 'div', 'shapelms-image-matching' );

			( data.prompts || [] ).forEach( function ( prompt, i ) {
				var row = textNode( 'div', 'shapelms-image-matching__row' );
				var id = 'shapelms-match-' + ctx.question.id + '-' + i;
				var label = textNode( 'label', 'shapelms-image-matching__prompt' );
				var select = textNode( 'select', 'shapelms-input' );
				var empty = textNode( 'option', '', __( 'Choose a label…', 'shapelms' ) );

				if ( prompt.image ) {
					var img = document.createElement( 'img' );
					img.src = prompt.image;
					img.alt = String( prompt.text || '' );
					img.loading = 'lazy';
					label.appendChild( img );
				}
				label.setAttribute( 'for', id );
				select.id = id;
				empty.value = '';
				select.appendChild( empty );
				( data.choices || [] ).forEach( function ( choice ) {
					var opt = textNode( 'option', '', choice );
					opt.value = choice;
					opt.selected = current[ prompt.id ] === choice;
					select.appendChild( opt );
				} );
				select.addEventListener( 'change', function () {
					if ( select.value ) {
						current[ prompt.id ] = select.value;
					} else {
						delete current[ prompt.id ];
					}
					ctx.setAnswer( Object.keys( current ).length ? Object.assign( {}, current ) : null );
				} );

				row.appendChild( label );
				row.appendChild( select );
				wrap.appendChild( row );
			} );

			return wrap;
		},
		format: function ( q, value ) {
			var names = {};
			( ( q.data && q.data.prompts ) || [] ).forEach( function ( p, i ) {
				names[ p.id ] = String( p.text || '' ) || sprintf( /* translators: %d: image number */ __( 'Image %d', 'shapelms' ), i + 1 );
			} );
			return Object.keys( value || {} ).map( function ( id ) {
				return ( names[ id ] || id ) + ' → ' + value[ id ];
			} ).join( '; ' );
		},
	};

	function config( el ) {
		var root = el && el.closest ? el.closest( '[data-rest-url]' ) : null;
		root = root || document.querySelector( '[data-rest-url]' );
		if ( ! root ) {
			return {};
		}
		var data = {};
		Array.prototype.forEach.call( root.attributes, function ( attr ) {
			if ( attr.name.indexOf( 'data-' ) === 0 ) {
				data[ attr.name.slice( 5 ).replace( /-([a-z])/g, function ( m, c ) {
					return c.toUpperCase();
				} ) ] = attr.value;
			}
		} );
		return data;
	}

	function api( el, path, options ) {
		var cfg = config( el );
		options = options || {};
		var headers = { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.restNonce || '' };
		var init = { method: options.method || 'GET', headers: headers, credentials: 'same-origin' };
		if ( options.body ) {
			init.body = JSON.stringify( options.body );
		}
		return fetch( ( cfg.restUrl || '' ) + path, init ).then( function ( response ) {
			return response.json().then( function ( json ) {
				if ( ! response.ok ) {
					var err = new Error( json && json.message ? json.message : __( 'Something went wrong.', 'shapelms' ) );
					err.code = json && json.code;
					err.status = response.status;
					throw err;
				}
				return json;
			} );
		} );
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( key === 'class' ) {
				node.className = attrs[ key ];
			} else if ( key === 'text' ) {
				node.textContent = attrs[ key ];
			} else if ( key === 'html' ) {
				node.innerHTML = attrs[ key ];
			} else if ( key.indexOf( 'on' ) === 0 ) {
				node.addEventListener( key.slice( 2 ), attrs[ key ] );
			} else if ( attrs[ key ] !== null && attrs[ key ] !== false ) {
				node.setAttribute( key, attrs[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
			}
		} );
		return node;
	}

	function message( node, text, type ) {
		if ( ! node ) {
			return;
		}
		node.textContent = text || '';
		node.className = node.className.replace( /\bis-(error|success)\b/g, '' ).trim();
		if ( type ) {
			node.classList.add( 'is-' + type );
		}
	}

	function formatTime( seconds ) {
		var m = Math.floor( seconds / 60 );
		var s = seconds % 60;
		return ( m < 10 ? '0' : '' ) + m + ':' + ( s < 10 ? '0' : '' ) + s;
	}

	/* ------------------------------------------------------------------ */
	/* Progress bars                                                       */
	/* ------------------------------------------------------------------ */

	function initProgress( scope ) {
		( scope || document ).querySelectorAll( '.shapelms-progress__bar[data-percent]' ).forEach( function ( bar ) {
			bar.style.width = Math.max( 0, Math.min( 100, parseInt( bar.getAttribute( 'data-percent' ), 10 ) || 0 ) ) + '%';
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Enroll (free)                                                       */
	/* ------------------------------------------------------------------ */

	function initEnroll() {
		document.querySelectorAll( '[data-shapelms-enroll]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var courseId = parseInt( button.getAttribute( 'data-shapelms-enroll' ), 10 );
				var box = button.closest( '.shapelms-enroll-box' ) || button.parentNode;
				var msg = box.querySelector( '.shapelms-enroll-box__message' );
				var cfg = config( button );

				if ( cfg.loggedIn !== '1' ) {
					window.location.href = cfg.loginUrl;
					return;
				}

				button.disabled = true;
				button.classList.add( 'is-loading' );
				message( msg, '' );

				api( button, 'enrollments', { method: 'POST', body: { course_id: courseId } } )
					.then( function ( res ) {
						message( msg, __( 'You are enrolled! Redirecting…', 'shapelms' ), 'success' );
						window.location.href = res.redirect || window.location.href;
					} )
					.catch( function ( err ) {
						button.disabled = false;
						button.classList.remove( 'is-loading' );
						message( msg, err.message, 'error' );
					} );
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Cart                                                                */
	/* ------------------------------------------------------------------ */

	function initCart() {
		document.querySelectorAll( '[data-shapelms-add-to-cart]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				// Added once: from then on the link simply opens the cart.
				if ( ! link.hasAttribute( 'data-shapelms-add-to-cart' ) ) {
					return;
				}
				event.preventDefault();

				var box = link.closest( '.shapelms-enroll-box' ) || link.parentNode;
				var msg = box.querySelector( '.shapelms-enroll-box__message' );

				link.classList.add( 'is-loading' );
				message( msg, '' );

				api( link, 'cart', { method: 'POST', body: { course_id: parseInt( link.getAttribute( 'data-shapelms-add-to-cart' ), 10 ) } } )
					.then( function ( res ) {
						link.classList.remove( 'is-loading' );
						link.removeAttribute( 'data-shapelms-add-to-cart' );
						link.textContent = res.label;
					} )
					.catch( function ( err ) {
						link.classList.remove( 'is-loading' );
						message( msg, err.message, 'error' );
					} );
			} );
		} );

		document.querySelectorAll( '[data-shapelms-cart-remove]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				button.disabled = true;

				api( button, 'cart/' + parseInt( button.getAttribute( 'data-shapelms-cart-remove' ), 10 ), { method: 'DELETE' } )
					.then( function () {
						window.location.reload();
					} )
					.catch( function ( err ) {
						button.disabled = false;
						message( document.querySelector( '[data-shapelms-cart-message]' ), err.message, 'error' );
					} );
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Learn page                                                          */
	/* ------------------------------------------------------------------ */

	function initLearn() {
		var root = document.getElementById( 'shapelms-learn' );
		if ( ! root ) {
			return;
		}

		var toggle = root.querySelector( '[data-shapelms-toggle-sidebar]' );
		if ( toggle ) {
			var stored = null;
			try {
				stored = window.localStorage.getItem( 'shapelms-sidebar' );
			} catch ( e ) {
				stored = null;
			}
			if ( stored === 'closed' || ( stored === null && window.innerWidth < 960 ) ) {
				root.classList.add( 'is-sidebar-closed' );
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
			toggle.addEventListener( 'click', function () {
				var closed = root.classList.toggle( 'is-sidebar-closed' );
				toggle.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
				try {
					window.localStorage.setItem( 'shapelms-sidebar', closed ? 'closed' : 'open' );
				} catch ( e ) {
					// Ignore.
				}
			} );
		}

		var current = root.querySelector( '.shapelms-learn__item.is-current' );
		if ( current && current.scrollIntoView ) {
			current.scrollIntoView( { block: 'center' } );
		}

		root.querySelectorAll( '[data-shapelms-complete]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var lessonId = parseInt( button.getAttribute( 'data-shapelms-complete' ), 10 );
				button.disabled = true;
				button.classList.add( 'is-loading' );

				api( root, 'progress/complete', { method: 'POST', body: { lesson_id: lessonId } } )
					.then( function ( res ) {
						button.classList.remove( 'is-loading' );
						button.classList.add( 'is-done' );
						button.textContent = __( 'Completed', 'shapelms' );
						updateProgressUi( root, res, lessonId );
						unlockNext( root, res );

						if ( res.completed ) {
							window.location.href = res.course_url;
							return;
						}
						if ( root.getAttribute( 'data-autoplay' ) === '1' && res.next_url ) {
							window.location.href = res.next_url;
						}
					} )
					.catch( function ( err ) {
						button.disabled = false;
						button.classList.remove( 'is-loading' );
						window.alert( err.message );
					} );
			} );
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( e.target && ( e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.isContentEditable ) ) {
				return;
			}
			var nextLink = root.querySelector( '.shapelms-learn__footer a[href]:last-child' );
			var prevLink = root.querySelector( '.shapelms-learn__footer a[href]:first-child' );
			if ( e.key === 'n' && nextLink ) {
				nextLink.click();
			} else if ( e.key === 'p' && prevLink ) {
				prevLink.click();
			}
		} );
	}

	function unlockNext( root, summary ) {
		var next = root.querySelector( '[data-shapelms-next-locked]' );
		if ( ! next ) {
			return;
		}
		next.classList.remove( 'is-disabled' );
		next.removeAttribute( 'aria-disabled' );
		next.removeAttribute( 'title' );
		next.removeAttribute( 'data-shapelms-next-locked' );
		root.querySelectorAll( '.shapelms-learn__item.is-locked' ).forEach( function ( item ) {
			var id = parseInt( item.getAttribute( 'data-item-id' ), 10 );
			if ( ( summary.locked || [] ).indexOf( id ) === -1 ) {
				item.classList.remove( 'is-locked' );
				var locked = item.querySelector( '.shapelms-learn__locked' );
				var link = item.querySelector( 'a' );
				if ( locked && ! link && item.getAttribute( 'data-item-url' ) ) {
					var a = document.createElement( 'a' );
					a.href = item.getAttribute( 'data-item-url' );
					a.innerHTML = '<span class="shapelms-learn__check" aria-hidden="true"></span>';
					a.appendChild( locked.querySelector( '.shapelms-learn__item-title' ) );
					locked.parentNode.replaceChild( a, locked );
				}
			}
		} );
	}

	function updateProgressUi( root, summary, itemId ) {
		var bar = root.querySelector( '.shapelms-progress__bar' );
		var text = root.querySelector( '[data-shapelms-progress-text]' );
		if ( bar ) {
			bar.style.width = summary.percent + '%';
			var pb = bar.parentNode;
			if ( pb ) {
				pb.setAttribute( 'aria-valuenow', summary.percent );
			}
		}
		if ( text ) {
			text.textContent = sprintf( /* translators: %d: percent */ __( '%d%% complete', 'shapelms' ), summary.percent );
		}
		var item = root.querySelector( '.shapelms-learn__item[data-item-id="' + itemId + '"]' );
		if ( item ) {
			item.classList.add( 'is-done' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Quiz player                                                         */
	/* ------------------------------------------------------------------ */

	function initQuiz() {
		var quiz = document.getElementById( 'shapelms-quiz' );
		if ( ! quiz ) {
			return;
		}

		var learn = document.getElementById( 'shapelms-learn' ) || quiz;
		var quizId = parseInt( quiz.getAttribute( 'data-quiz-id' ), 10 );
		var intro = quiz.querySelector( '[data-shapelms-quiz-intro]' );
		var player = quiz.querySelector( '[data-shapelms-quiz-player]' );
		var result = quiz.querySelector( '[data-shapelms-quiz-result]' );
		var form = quiz.querySelector( '[data-shapelms-quiz-form]' );
		var counter = quiz.querySelector( '[data-shapelms-quiz-counter]' );
		var timer = quiz.querySelector( '[data-shapelms-quiz-timer]' );
		var msg = quiz.querySelector( '[data-shapelms-quiz-message]' );
		var prevBtn = quiz.querySelector( '[data-shapelms-quiz-prev]' );
		var nextBtn = quiz.querySelector( '[data-shapelms-quiz-next]' );
		var submitBtn = quiz.querySelector( '[data-shapelms-quiz-submit]' );
		var startBtn = quiz.querySelector( '[data-shapelms-quiz-start]' );
		var history = quiz.querySelector( '[data-shapelms-quiz-history]' );

		var state = { attempt: null, questions: [], settings: {}, page: 0, perPage: 1, answers: {}, checked: {}, timerId: null };

		function loadOverview() {
			api( learn, 'quizzes/' + quizId ).then( function ( data ) {
				var left = quiz.querySelector( '[data-shapelms-quiz-attempts]' );
				if ( left && data.attempts_left >= 0 ) {
					left.textContent = sprintf( /* translators: 1: attempts left, 2: attempts allowed */ __( '%1$d of %2$d left', 'shapelms' ), data.attempts_left, data.settings.attempts_allowed );
				}
				if ( startBtn && data.attempts_left === 0 ) {
					startBtn.disabled = true;
					startBtn.textContent = __( 'No attempts left', 'shapelms' );
				}
				renderHistory( data.history || [] );
			} ).catch( function () {
				// Guests or non-enrolled: overview is not available.
			} );
		}

		function renderHistory( rows ) {
			if ( ! history || ! rows.length ) {
				return;
			}
			var tbody = history.querySelector( 'tbody' );
			tbody.innerHTML = '';
			rows.forEach( function ( row ) {
				var view = el( 'button', { type: 'button', class: 'shapelms-link', text: __( 'Review', 'shapelms' ), onclick: function () {
					showResult( row.id );
				} } );
				tbody.appendChild( el( 'tr', {}, [
					el( 'td', { text: '#' + row.attempt_number } ),
					el( 'td', { text: sprintf( /* translators: %d: percent */ __( '%d%%', 'shapelms' ), row.percentage ) } ),
					el( 'td', {}, [ el( 'span', { class: 'shapelms-tag ' + ( row.status === 'pending_review' ? '' : ( row.passed ? 'shapelms-tag--success' : 'shapelms-tag--danger' ) ), text: row.status === 'pending_review' ? __( 'Waiting for review', 'shapelms' ) : ( row.passed ? __( 'Passed', 'shapelms' ) : __( 'Failed', 'shapelms' ) ) } ) ] ),
					el( 'td', { text: row.finished_at ? new Date( row.finished_at.replace( ' ', 'T' ) + 'Z' ).toLocaleDateString() : '' } ),
					el( 'td', {}, [ view ] )
				] ) );
			} );
			history.hidden = false;
		}

		// Answers stay in this browser until the quiz is submitted; the draft survives a page reload.
		function draftKey() {
			return 'shapelms-quiz-' + state.attempt.id;
		}

		function saveDraft() {
			try {
				window.localStorage.setItem( draftKey(), JSON.stringify( state.answers ) );
			} catch ( e ) {
				// Storage is off: the answers are still sent on submit.
			}
		}

		function readDraft() {
			try {
				return JSON.parse( window.localStorage.getItem( draftKey() ) ) || {};
			} catch ( e ) {
				return {};
			}
		}

		function clearDraft() {
			try {
				window.localStorage.removeItem( draftKey() );
			} catch ( e ) {
				// Nothing to clear.
			}
		}

		function start() {
			if ( startBtn ) {
				startBtn.disabled = true;
			}
			message( msg, '' );
			api( learn, 'quizzes/' + quizId + '/start', { method: 'POST' } ).then( function ( data ) {
				state.attempt = data.attempt;
				state.questions = data.questions;
				state.settings = data.settings;
				// 0 means "all questions on one page" (as the quiz settings say).
				state.perPage = data.settings.questions_per_page > 0 ? data.settings.questions_per_page : Math.max( 1, data.questions.length );
				state.page = 0;
				state.answers = readDraft();
				state.checked = {};
				// What the server holds wins over the draft.
				data.questions.forEach( function ( q ) {
					if ( q.answer !== null && q.answer !== undefined ) {
						state.answers[ q.id ] = q.answer;
					}
					if ( q.checked ) {
						state.checked[ q.id ] = q.checked;
					}
				} );
				intro.hidden = true;
				result.hidden = true;
				player.hidden = false;
				startTimer( data );
				renderPage();
				player.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} ).catch( function ( err ) {
				if ( startBtn ) {
					startBtn.disabled = false;
				}
				intro.hidden = false;
				message( msg, err.message, 'error' );
			} );
		}

		function startTimer( data ) {
			stopTimer();
			if ( ! data.attempt.expires_at ) {
				timer.hidden = true;
				return;
			}
			var expires = Date.parse( data.attempt.expires_at.replace( ' ', 'T' ) + 'Z' );
			var offset = Date.now() - ( data.server_time * 1000 );
			timer.hidden = false;
			function tick() {
				var remaining = Math.max( 0, Math.round( ( expires - ( Date.now() - offset ) ) / 1000 ) );
				timer.textContent = formatTime( remaining );
				timer.classList.toggle( 'is-warning', remaining <= 60 );
				if ( remaining <= 0 ) {
					stopTimer();
					submit( true );
				}
			}
			tick();
			state.timerId = window.setInterval( tick, 1000 );
		}

		function stopTimer() {
			if ( state.timerId ) {
				window.clearInterval( state.timerId );
				state.timerId = null;
			}
		}

		function pageCount() {
			return Math.ceil( state.questions.length / state.perPage );
		}

		function renderPage() {
			form.innerHTML = '';
			var startIndex = state.page * state.perPage;
			var slice = state.questions.slice( startIndex, startIndex + state.perPage );

			slice.forEach( function ( q, i ) {
				form.appendChild( renderQuestion( q, startIndex + i ) );
			} );

			// Lets add-ons react to the questions now on screen (for example per-question timers).
			// render( q ) swaps in fresh data for one question on this page and returns its new fieldset.
			document.dispatchEvent( new window.CustomEvent( 'shapelms:quiz-page', { detail: { attemptId: state.attempt.id, form: form, questions: slice, render: rerender } } ) );

			counter.textContent = state.perPage === 1
				? sprintf( /* translators: 1: question number, 2: total questions */ __( 'Question %1$d of %2$d', 'shapelms' ), state.page + 1, state.questions.length )
				: sprintf( /* translators: 1: current page, 2: total pages */ __( 'Page %1$d of %2$d', 'shapelms' ), state.page + 1, pageCount() );

			prevBtn.hidden = state.page === 0;
			nextBtn.hidden = state.page >= pageCount() - 1;
			submitBtn.hidden = state.page < pageCount() - 1;
		}

		function rerender( q ) {
			for ( var i = 0; i < state.questions.length; i++ ) {
				if ( state.questions[ i ].id === q.id ) {
					var current = form.querySelector( '[data-question-id="' + q.id + '"]' );
					state.questions[ i ] = q;
					if ( ! current ) {
						return null;
					}
					var fresh = renderQuestion( q, i );
					current.parentNode.replaceChild( fresh, current );
					return fresh;
				}
			}
			return null;
		}

		function renderQuestion( q, index ) {
			var fieldset = el( 'fieldset', { class: 'shapelms-question shapelms-question--' + q.type, 'data-question-id': q.id } );
			fieldset.appendChild( el( 'legend', { class: 'shapelms-question__title' }, [
				el( 'span', { class: 'shapelms-question__number', text: ( index + 1 ) + '.' } ),
				' ' + q.title,
				el( 'span', { class: 'shapelms-question__points', text: ' ' + sprintf( /* translators: %s: points */ __( '(%s pts)', 'shapelms' ), q.points ) } )
			] ) );
			if ( q.description ) {
				fieldset.appendChild( el( 'div', { class: 'shapelms-question__description shapelms-prose', html: q.description } ) );
			}

			var answer = state.answers[ q.id ];
			var name = 'q_' + q.id;
			var custom = window.shapelmsQuestionTypes[ q.type ];

			if ( custom && typeof custom.render === 'function' ) {
				fieldset.appendChild( custom.render( {
					question: q,
					answer: answer,
					el: el,
					__: __,
					setAnswer: function ( value ) {
						state.answers[ q.id ] = value;
						saveAnswer( q );
					},
				} ) );
			} else if ( q.type === 'single_choice' || q.type === 'true_false' || q.type === 'multiple_choice' ) {
				var multi = q.type === 'multiple_choice';
				( q.data.options || [] ).forEach( function ( opt ) {
					var checked = multi ? Array.isArray( answer ) && answer.indexOf( opt.id ) !== -1 : answer === opt.id;
					var input = el( 'input', { type: multi ? 'checkbox' : 'radio', name: name, value: opt.id } );
					input.checked = checked;
					input.addEventListener( 'change', function () {
						if ( multi ) {
							state.answers[ q.id ] = Array.prototype.map.call( fieldset.querySelectorAll( 'input:checked' ), function ( i ) {
								return i.value;
							} );
						} else {
							state.answers[ q.id ] = opt.id;
						}
						saveAnswer( q );
					} );
					var label = el( 'label', { class: 'shapelms-option' }, [ input, el( 'span', { class: 'shapelms-option__text', text: opt.text } ) ] );
					if ( opt.image ) {
						label.appendChild( el( 'img', { src: opt.image, alt: '', class: 'shapelms-option__image' } ) );
					}
					fieldset.appendChild( label );
				} );
			} else if ( q.type === 'short_answer' ) {
				var input = el( 'input', { type: 'text', class: 'shapelms-input', name: name, maxlength: q.data.max_length || 200, value: answer || '' } );
				input.addEventListener( 'change', function () {
					state.answers[ q.id ] = input.value;
					saveAnswer( q );
				} );
				fieldset.appendChild( input );
			} else if ( q.type === 'fill_blank' ) {
				var wrap = el( 'div', { class: 'shapelms-blanks' } );
				var values = Array.isArray( answer ) ? answer : [];
				( q.data.parts || [] ).forEach( function ( part, i ) {
					wrap.appendChild( el( 'span', { html: part } ) );
					if ( i < q.data.blanks ) {
						var blank = el( 'input', { type: 'text', class: 'shapelms-input shapelms-input--blank', name: name + '_' + i, value: values[ i ] || '', 'aria-label': sprintf( /* translators: %d: blank number */ __( 'Blank %d', 'shapelms' ), i + 1 ) } );
						blank.addEventListener( 'change', function () {
							var list = Array.prototype.map.call( wrap.querySelectorAll( 'input' ), function ( b ) {
								return b.value;
							} );
							state.answers[ q.id ] = list;
							saveAnswer( q );
						} );
						wrap.appendChild( blank );
					}
				} );
				fieldset.appendChild( wrap );
			}

			fieldset.appendChild( renderFeedback( q, fieldset ) );
			if ( q.checkable && ! state.checked[ q.id ] ) {
				fieldset.appendChild( el( 'button', { type: 'button', class: 'shapelms-btn shapelms-btn--secondary shapelms-question__check', text: __( 'Check answer', 'shapelms' ), onclick: function () {
					checkAnswer( q );
				} } ) );
			}
			return fieldset;
		}

		function renderFeedback( q, fieldset ) {
			var box = el( 'div', { class: 'shapelms-question__feedback', 'aria-live': 'polite' } );
			var checked = state.checked[ q.id ];
			if ( checked ) {
				// A checked answer is final.
				fieldset.disabled = true;
				if ( checked.is_correct !== null ) {
					box.classList.add( checked.is_correct ? 'is-correct' : 'is-incorrect' );
					box.appendChild( el( 'strong', { text: checked.is_correct ? __( 'Correct!', 'shapelms' ) : __( 'Not quite.', 'shapelms' ) } ) );
				}
				if ( checked.explanation ) {
					box.appendChild( el( 'div', { html: checked.explanation } ) );
				}
			}
			return box;
		}

		function sendAnswer( q ) {
			return api( learn, 'quizzes/attempts/' + state.attempt.id + '/answer', { method: 'POST', body: { question_id: q.id, answer: state.answers[ q.id ] } } );
		}

		function answerFailed( err ) {
			message( msg, err.message, 'error' );
			if ( err.code === 'shapelms_attempt_expired' || err.code === 'shapelms_attempt_closed' ) {
				showResult( state.attempt.id );
			}
		}

		function saveAnswer( q ) {
			saveDraft();
			// Only questions whose rules depend on when the answer arrives go to the server now.
			if ( q.save_now ) {
				sendAnswer( q ).catch( answerFailed );
			}
		}

		function checkAnswer( q ) {
			var answer = state.answers[ q.id ];
			if ( answer === undefined || answer === null || answer === '' || ( Array.isArray( answer ) && ! answer.length ) ) {
				message( msg, __( 'Choose an answer first.', 'shapelms' ), 'error' );
				return;
			}
			message( msg, '' );
			sendAnswer( q ).then( function ( res ) {
				state.checked[ q.id ] = res;
				rerender( q );
			} ).catch( answerFailed );
		}

		function submit( auto ) {
			if ( ! auto ) {
				var unanswered = state.questions.filter( function ( q ) {
					var a = state.answers[ q.id ];
					return a === undefined || a === null || a === '' || ( Array.isArray( a ) && ! a.length );
				} ).length;
				if ( unanswered > 0 && ! window.confirm( sprintf( /* translators: %d: number of unanswered questions */ _n( 'You have %d unanswered question. Submit anyway?', 'You have %d unanswered questions. Submit anyway?', unanswered, 'shapelms' ), unanswered ) ) ) {
					return;
				}
			}
			stopTimer();
			submitBtn.disabled = true;
			api( learn, 'quizzes/attempts/' + state.attempt.id + '/submit', { method: 'POST', body: { answers: state.answers } } )
				.then( function ( data ) {
					submitBtn.disabled = false;
					renderResult( data );
				} )
				.catch( function ( err ) {
					submitBtn.disabled = false;
					message( msg, err.message, 'error' );
				} );
		}

		function showResult( attemptId ) {
			api( learn, 'quizzes/attempts/' + attemptId ).then( renderResult ).catch( function ( err ) {
				message( msg, err.message, 'error' );
			} );
		}

		function renderResult( data ) {
			if ( state.attempt ) {
				clearDraft();
			}
			player.hidden = true;
			intro.hidden = true;
			result.hidden = false;
			result.innerHTML = '';

			var passed = data.passed;
			if ( data.status === 'pending_review' ) {
				result.appendChild( el( 'div', { class: 'shapelms-result is-pending' }, [
					el( 'div', { class: 'shapelms-result__score', text: '…' } ),
					el( 'h2', { text: __( 'Submitted. Waiting for review.', 'shapelms' ) } ),
					el( 'p', { class: 'shapelms-muted', text: __( 'Some answers are graded by your instructor. Your final score appears here once they are reviewed.', 'shapelms' ) } )
				] ) );
			} else {
				result.appendChild( el( 'div', { class: 'shapelms-result ' + ( passed ? 'is-passed' : 'is-failed' ) }, [
					el( 'div', { class: 'shapelms-result__score', text: sprintf( /* translators: %d: percent */ __( '%d%%', 'shapelms' ), data.percentage ) } ),
					el( 'h2', { text: passed ? __( 'Congratulations, you passed!', 'shapelms' ) : __( 'You did not pass this time.', 'shapelms' ) } ),
					el( 'p', { class: 'shapelms-muted', text: sprintf( /* translators: 1: score, 2: maximum score, 3: pass mark percent */ __( 'Score: %1$s of %2$s points. Pass mark: %3$d%%.', 'shapelms' ), data.score, data.max_score, data.settings.pass_mark ) } )
				] ) );
			}
			if ( data.penalty > 0 ) {
				result.appendChild( el( 'p', { class: 'shapelms-result__note shapelms-muted', text: sprintf( /* translators: %s: points */ __( 'Negative marking: %s points were taken off for wrong answers.', 'shapelms' ), data.penalty ) } ) );
			}
			var grade = data.grade;
			if ( grade && grade.percentage !== null && ( grade.attempts > 1 || grade.method !== 'highest' ) ) {
				var methods = {
					highest: __( 'your highest grade', 'shapelms' ),
					average: __( 'average of your attempts', 'shapelms' ),
					first: __( 'your first attempt', 'shapelms' ),
					last: __( 'your last attempt', 'shapelms' ),
				};
				result.appendChild( el( 'p', { class: 'shapelms-result__note', text: sprintf( /* translators: 1: grade percent, 2: how the grade is worked out, 3: passed or not passed */ __( 'Quiz grade: %1$s%% (%2$s), %3$s.', 'shapelms' ), grade.percentage, methods[ grade.method ] || grade.method, grade.passed ? __( 'passed', 'shapelms' ) : __( 'not passed', 'shapelms' ) ) } ) );
			}

			if ( data.questions && data.questions.length ) {
				var list = el( 'div', { class: 'shapelms-review' } );
				data.questions.forEach( function ( q, i ) {
					var item = el( 'div', { class: 'shapelms-review__item is-' + ( q.is_correct === null ? 'pending' : ( q.is_correct ? 'correct' : 'incorrect' ) ) } );
					item.appendChild( el( 'h3', { text: ( i + 1 ) + '. ' + q.title } ) );
					item.appendChild( el( 'p', { class: 'shapelms-muted', text: sprintf( /* translators: %s: the student's answer */ __( 'Your answer: %s', 'shapelms' ), formatAnswer( q, q.answer ) ) } ) );
					if ( q.correct ) {
						item.appendChild( el( 'p', { text: sprintf( /* translators: %s: the correct answer */ __( 'Correct answer: %s', 'shapelms' ), formatAnswer( q, q.correct ) ) } ) );
					}
					item.appendChild( el( 'p', { class: 'shapelms-review__points', text: q.is_correct === null ? __( 'Waiting for review', 'shapelms' ) : sprintf( /* translators: 1: points earned, 2: maximum points */ __( '%1$s / %2$s points', 'shapelms' ), q.points, q.max_points ) } ) );
					if ( q.feedback ) {
						item.appendChild( el( 'div', { class: 'shapelms-review__feedback' }, [ el( 'strong', { text: __( 'Feedback: ', 'shapelms' ) } ), el( 'span', { text: q.feedback } ) ] ) );
					}
					if ( q.explanation ) {
						item.appendChild( el( 'div', { class: 'shapelms-review__explanation shapelms-prose', html: q.explanation } ) );
					}
					list.appendChild( item );
				} );
				result.appendChild( list );
			}

			var actions = el( 'div', { class: 'shapelms-result__actions' } );
			actions.appendChild( el( 'button', { type: 'button', class: 'shapelms-btn shapelms-btn--secondary', text: __( 'Back to quiz', 'shapelms' ), onclick: function () {
				result.hidden = true;
				intro.hidden = false;
				if ( startBtn ) {
					startBtn.disabled = false;
				}
				loadOverview();
			} } ) );
			var nextUrl = learn.getAttribute( 'data-next-url' );
			if ( nextUrl ) {
				actions.appendChild( el( 'a', { class: 'shapelms-btn shapelms-btn--primary', href: nextUrl, text: __( 'Next lesson', 'shapelms' ) } ) );
			}
			result.appendChild( actions );

			if ( learn !== quiz ) {
				api( learn, 'courses/' + learn.getAttribute( 'data-course-id' ) + '/progress' ).then( function ( summary ) {
					updateProgressUi( learn, summary, quizId );
				} ).catch( function () {} );
			}

			result.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}

		function formatAnswer( q, value ) {
			if ( value === null || value === undefined || value === '' ) {
				return __( '(no answer)', 'shapelms' );
			}
			var custom = window.shapelmsQuestionTypes[ q.type ];
			if ( custom && typeof custom.format === 'function' ) {
				return String( custom.format( q, value ) );
			}
			var options = ( q.data && q.data.options ) || [];
			var list = Array.isArray( value ) ? value : [ value ];
			return list.map( function ( v ) {
				var opt = options.filter( function ( o ) {
					return o.id === v;
				} )[ 0 ];
				if ( opt ) {
					// Option text is plain text (it may be literal markup such as "<h1>").
					return String( opt.text );
				}
				return String( v );
			} ).join( ', ' );
		}

		if ( startBtn ) {
			startBtn.addEventListener( 'click', start );
		}
		prevBtn.addEventListener( 'click', function () {
			state.page = Math.max( 0, state.page - 1 );
			renderPage();
		} );
		nextBtn.addEventListener( 'click', function () {
			state.page = Math.min( pageCount() - 1, state.page + 1 );
			renderPage();
		} );
		submitBtn.addEventListener( 'click', function () {
			submit( false );
		} );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
		} );

		// A quiz in progress reopens by itself; the intro and history wait until it is submitted.
		if ( quiz.getAttribute( 'data-running' ) === '1' ) {
			start();
		} else if ( config( learn ).loggedIn === '1' ) {
			loadOverview();
			openLinkedResult();
		}

		// The dashboard's Review link (?shapelms_review=<attempt id>) opens that result once.
		function openLinkedResult() {
			var url = new URL( window.location.href );
			var id = parseInt( url.searchParams.get( 'shapelms_review' ) || '', 10 );
			if ( ! id ) {
				return;
			}
			url.searchParams.delete( 'shapelms_review' );
			if ( window.history.replaceState ) {
				window.history.replaceState( null, '', url.toString() );
			}
			showResult( id );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Generic REST forms (reviews, Q&A, instructor application, profile) */
	/* ------------------------------------------------------------------ */

	function initForms() {
		document.querySelectorAll( 'form[data-shapelms-form]' ).forEach( function ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var path = form.getAttribute( 'data-shapelms-form' );
				var method = form.getAttribute( 'data-method' ) || 'POST';
				var msg = form.querySelector( '[data-shapelms-form-message]' );
				var button = form.querySelector( '[type="submit"]' );
				var body = {};

				Array.prototype.forEach.call( form.elements, function ( field ) {
					if ( ! field.name || field.disabled ) {
						return;
					}
					if ( ( field.type === 'checkbox' || field.type === 'radio' ) && ! field.checked ) {
						return;
					}
					var nested = field.name.match( /^([^\[\]]+)\[([^\[\]]+)\]$/ );
					if ( field.name.slice( -2 ) === '[]' ) {
						var key = field.name.slice( 0, -2 );
						body[ key ] = body[ key ] || [];
						body[ key ].push( field.value );
					} else if ( nested ) {
						// name="social[website]" becomes { social: { website: ... } }.
						body[ nested[ 1 ] ] = body[ nested[ 1 ] ] || {};
						body[ nested[ 1 ] ][ nested[ 2 ] ] = field.value;
					} else {
						body[ field.name ] = field.type === 'checkbox' ? true : field.value;
					}
				} );

				if ( button ) {
					button.disabled = true;
				}
				message( msg, '' );

				api( form, path, { method: method, body: body } )
					.then( function ( res ) {
						message( msg, form.getAttribute( 'data-success' ) || __( 'Saved.', 'shapelms' ), 'success' );
						if ( form.getAttribute( 'data-reload' ) === '1' ) {
							window.location.reload();
							return;
						}
						if ( res && res.redirect ) {
							window.location.href = res.redirect;
							return;
						}
						if ( form.getAttribute( 'data-reset' ) === '1' ) {
							form.reset();
						}
						form.dispatchEvent( new CustomEvent( 'shapelms:submitted', { detail: res } ) );
					} )
					.catch( function ( err ) {
						message( msg, err.message, 'error' );
					} )
					.then( function () {
						if ( button ) {
							button.disabled = false;
						}
					} );
			} );
		} );

		document.querySelectorAll( '.shapelms-stars' ).forEach( function ( stars ) {
			var inputs = stars.querySelectorAll( 'input' );
			function paint() {
				var value = 0;
				inputs.forEach( function ( input ) {
					if ( input.checked ) {
						value = parseInt( input.value, 10 );
					}
				} );
				stars.querySelectorAll( 'label' ).forEach( function ( label ) {
					label.classList.toggle( 'is-on', parseInt( label.getAttribute( 'data-value' ), 10 ) <= value );
				} );
			}
			inputs.forEach( function ( input ) {
				input.addEventListener( 'change', paint );
			} );
			paint();
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Action buttons (wishlist, delete, etc.): data-shapelms-action       */
	/* ------------------------------------------------------------------ */

	function initActions() {
		document.addEventListener( 'click', function ( e ) {
			var button = e.target.closest ? e.target.closest( '[data-shapelms-action]' ) : null;
			if ( ! button ) {
				return;
			}
			e.preventDefault();

			var cfg = config( button );
			if ( cfg.loggedIn !== '1' && button.getAttribute( 'data-public' ) !== '1' ) {
				window.location.href = cfg.loginUrl;
				return;
			}
			if ( button.getAttribute( 'data-confirm' ) && ! window.confirm( button.getAttribute( 'data-confirm' ) ) ) {
				return;
			}

			var body = {};
			try {
				body = JSON.parse( button.getAttribute( 'data-body' ) || '{}' );
			} catch ( err ) {
				body = {};
			}

			button.disabled = true;
			api( button, button.getAttribute( 'data-shapelms-action' ), { method: button.getAttribute( 'data-method' ) || 'POST', body: body } )
				.then( function ( res ) {
					button.disabled = false;
					if ( button.getAttribute( 'data-toggle-class' ) ) {
						button.classList.toggle( button.getAttribute( 'data-toggle-class' ), !! ( res && res.active ) );
						var onText = button.getAttribute( 'data-on-text' );
						var offText = button.getAttribute( 'data-off-text' );
						var label = button.querySelector( '.shapelms-action__label' ) || button;
						if ( onText && offText ) {
							label.textContent = res && res.active ? onText : offText;
						}
						button.setAttribute( 'aria-pressed', res && res.active ? 'true' : 'false' );
					}
					if ( button.getAttribute( 'data-reload' ) === '1' ) {
						window.location.reload();
					}
					if ( button.getAttribute( 'data-remove' ) ) {
						var target = button.closest( button.getAttribute( 'data-remove' ) );
						if ( target ) {
							target.remove();
						}
					}
				} )
				.catch( function ( err ) {
					button.disabled = false;
					window.alert( err.message );
				} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard tabs                                                      */
	/* ------------------------------------------------------------------ */

	/* ------------------------------------------------------------------ */
	/* Video preview modal: [data-shapelms-video="<template id>"]          */
	/* ------------------------------------------------------------------ */

	function initVideoModal() {
		var modal = null;
		var lastTrigger = null;

		function build() {
			modal = document.createElement( 'div' );
			modal.className = 'shapelms-modal';
			modal.hidden = true;
			modal.innerHTML =
				'<div class="shapelms-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="shapelms-modal-title">' +
					'<div class="shapelms-modal__header">' +
						'<h2 class="shapelms-modal__title" id="shapelms-modal-title"></h2>' +
						'<button type="button" class="shapelms-modal__close" data-shapelms-modal-close><span class="screen-reader-text"></span><svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M1.5 1.5l11 11m0-11l-11 11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>' +
					'</div>' +
					'<div class="shapelms-modal__body shapelms-video"></div>' +
					'<div class="shapelms-modal__footer" hidden><a class="shapelms-btn shapelms-btn--secondary" href="#"></a></div>' +
				'</div>';
			modal.querySelector( '.shapelms-modal__close .screen-reader-text' ).textContent = __( 'Close', 'shapelms' );
			document.body.appendChild( modal );

			modal.addEventListener( 'click', function ( e ) {
				if ( e.target === modal || e.target.closest( '[data-shapelms-modal-close]' ) ) {
					close();
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' && ! modal.hidden ) {
					close();
				}
			} );
		}

		function open( trigger ) {
			var tpl = document.getElementById( trigger.getAttribute( 'data-shapelms-video' ) );
			if ( ! tpl ) {
				return;
			}
			if ( ! modal ) {
				build();
			}
			lastTrigger = trigger;
			modal.querySelector( '.shapelms-modal__title' ).textContent = trigger.getAttribute( 'data-shapelms-video-title' ) || '';
			var body = modal.querySelector( '.shapelms-modal__body' );
			body.innerHTML = '';
			body.appendChild( tpl.content.cloneNode( true ) );

			var footer = modal.querySelector( '.shapelms-modal__footer' );
			var link = trigger.getAttribute( 'data-shapelms-video-link' );
			footer.hidden = ! link;
			if ( link ) {
				var a = footer.querySelector( 'a' );
				a.href = link;
				a.textContent = __( 'Open lesson', 'shapelms' );
			}

			modal.hidden = false;
			document.body.classList.add( 'shapelms-modal-open' );
			modal.querySelector( '[data-shapelms-modal-close]' ).focus();
		}

		function close() {
			if ( ! modal ) {
				return;
			}
			modal.hidden = true;
			modal.querySelector( '.shapelms-modal__body' ).innerHTML = '';
			document.body.classList.remove( 'shapelms-modal-open' );
			if ( lastTrigger && lastTrigger.focus ) {
				lastTrigger.focus();
			}
		}

		document.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest ? e.target.closest( '[data-shapelms-video]' ) : null;
			if ( trigger ) {
				e.preventDefault();
				open( trigger );
			}
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Archive filters: auto-apply and mobile toggle                        */
	/* ------------------------------------------------------------------ */

	function initFilters() {
		document.querySelectorAll( 'form[data-shapelms-filters]' ).forEach( function ( form ) {
			form.classList.add( 'has-js' );
			form.addEventListener( 'change', function ( e ) {
				if ( e.target && ( e.target.tagName === 'SELECT' || e.target.type === 'radio' ) ) {
					form.submit();
				}
			} );
		} );

		var toggle = document.querySelector( '[data-shapelms-filters-toggle]' );
		var panel = toggle ? document.getElementById( toggle.getAttribute( 'aria-controls' ) ) : null;
		if ( toggle && panel ) {
			toggle.addEventListener( 'click', function () {
				var open = ! panel.classList.contains( 'is-open' );
				panel.classList.toggle( 'is-open', open );
				toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				document.body.classList.toggle( 'shapelms-filters-open', open );
			} );
			panel.addEventListener( 'click', function ( e ) {
				if ( e.target === panel ) {
					toggle.click();
				}
			} );
		}
	}

	function initTabs() {
		document.querySelectorAll( '[data-shapelms-tabs]' ).forEach( function ( tabs ) {
			var links = tabs.querySelectorAll( '[data-tab]' );
			var panels = tabs.querySelectorAll( '[data-panel]' );
			function activate( id, push ) {
				links.forEach( function ( link ) {
					var on = link.getAttribute( 'data-tab' ) === id;
					link.classList.toggle( 'is-active', on );
					link.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				} );
				panels.forEach( function ( panel ) {
					panel.hidden = panel.getAttribute( 'data-panel' ) !== id;
				} );
				if ( push && window.history.replaceState ) {
					var url = new URL( window.location.href );
					url.searchParams.set( 'tab', id );
					window.history.replaceState( null, '', url.toString() );
				}
			}
			links.forEach( function ( link ) {
				link.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					activate( link.getAttribute( 'data-tab' ), true );
				} );
			} );
			var initial = new URL( window.location.href ).searchParams.get( 'tab' );
			var exists = initial && tabs.querySelector( '[data-tab="' + initial + '"]' );
			activate( exists ? initial : ( links[ 0 ] ? links[ 0 ].getAttribute( 'data-tab' ) : '' ), false );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Dropdown menus: [data-shapelms-menu]                                */
	/* ------------------------------------------------------------------ */

	function initMenus() {
		var open = null;

		function close( restoreFocus ) {
			if ( ! open ) {
				return;
			}
			var toggle = open.querySelector( '[data-shapelms-menu-toggle]' );
			var list = open.querySelector( '.shapelms-menu__list' );
			list.hidden = true;
			list.classList.remove( 'is-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
			if ( restoreFocus ) {
				toggle.focus();
			}
			open = null;
		}

		// The list is position: fixed so a scrolling table does not clip it.
		function place( menu ) {
			var toggle = menu.querySelector( '[data-shapelms-menu-toggle]' );
			var list = menu.querySelector( '.shapelms-menu__list' );
			var rect = toggle.getBoundingClientRect();
			var rtl = document.documentElement.dir === 'rtl';
			list.style.top = '0px';
			list.style.left = '0px';
			var width = list.offsetWidth;
			var height = list.offsetHeight;
			var left = rtl || menu.closest( '.shapelms-table__actions' ) ? rect.right - width : rect.left;
			left = Math.max( 8, Math.min( left, window.innerWidth - width - 8 ) );
			var top = rect.bottom + 6;
			if ( top + height > window.innerHeight - 8 && rect.top - height - 6 > 8 ) {
				top = rect.top - height - 6;
			}
			list.style.left = left + 'px';
			list.style.top = top + 'px';
		}

		document.addEventListener( 'click', function ( e ) {
			var toggle = e.target.closest ? e.target.closest( '[data-shapelms-menu-toggle]' ) : null;
			if ( toggle ) {
				e.preventDefault();
				var menu = toggle.closest( '[data-shapelms-menu]' );
				if ( open === menu ) {
					close( false );
					return;
				}
				close( false );
				var list = menu.querySelector( '.shapelms-menu__list' );
				list.hidden = false;
				place( menu );
				list.classList.add( 'is-open' );
				toggle.setAttribute( 'aria-expanded', 'true' );
				open = menu;
				var first = list.querySelector( 'button:not([disabled]), a' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
				return;
			}
			if ( open && ( ! open.contains( e.target ) || ( e.target.closest && e.target.closest( '.shapelms-menu__item' ) ) ) ) {
				close( false );
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( ! open ) {
				return;
			}
			if ( e.key === 'Escape' ) {
				close( true );
				return;
			}
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				var items = Array.prototype.slice.call( open.querySelectorAll( '.shapelms-menu__list button, .shapelms-menu__list a' ) );
				if ( ! items.length ) {
					return;
				}
				e.preventDefault();
				var i = items.indexOf( document.activeElement );
				i = e.key === 'ArrowDown' ? ( i + 1 ) % items.length : ( i <= 0 ? items.length - 1 : i - 1 );
				items[ i ].focus();
			}
		} );

		window.addEventListener( 'resize', function () {
			close( false );
		} );
		window.addEventListener( 'scroll', function () {
			close( false );
		}, true );
	}

	/* ------------------------------------------------------------------ */
	/* Table search: [data-shapelms-table-search] filters rows by data-search */
	/* ------------------------------------------------------------------ */

	function initTableSearch() {
		document.querySelectorAll( '[data-shapelms-table-search]' ).forEach( function ( input ) {
			var root = input.closest( '[data-shapelms-bulk]' ) || document;
			input.addEventListener( 'input', function () {
				var q = input.value.trim().toLowerCase();
				var shown = 0;
				root.querySelectorAll( 'tbody tr[data-search]' ).forEach( function ( row ) {
					var hit = ! q || row.getAttribute( 'data-search' ).toLowerCase().indexOf( q ) !== -1;
					row.hidden = ! hit;
					if ( hit ) {
						shown++;
					} else {
						var box = row.querySelector( '[data-shapelms-bulk-item]' );
						if ( box && box.checked ) {
							box.checked = false;
							box.dispatchEvent( new Event( 'change' ) );
						}
					}
				} );
				var empty = root.querySelector( '[data-shapelms-table-empty]' );
				if ( empty ) {
					empty.hidden = shown > 0;
				}
				root.dispatchEvent( new CustomEvent( 'shapelms:bulk-refresh' ) );
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Bulk actions: [data-shapelms-bulk] with checkbox rows               */
	/* ------------------------------------------------------------------ */

	function initBulk() {
		document.querySelectorAll( '[data-shapelms-bulk]' ).forEach( function ( root ) {
			var all = root.querySelector( '[data-shapelms-bulk-all]' );
			var bar = root.querySelector( '[data-shapelms-bulk-bar]' );
			var count = root.querySelector( '[data-shapelms-bulk-count]' );
			var items = Array.prototype.slice.call( root.querySelectorAll( '[data-shapelms-bulk-item]' ) );
			if ( ! bar || ! items.length ) {
				return;
			}

			function visible() {
				return items.filter( function ( item ) {
					var row = item.closest( 'tr' );
					return ! row || ! row.hidden;
				} );
			}

			function checked() {
				return items.filter( function ( item ) {
					return item.checked;
				} );
			}

			function refresh() {
				var n = checked().length;
				var pool = visible().length;
				bar.hidden = n === 0;
				root.classList.toggle( 'has-selection', n > 0 );
				if ( all ) {
					all.checked = n > 0 && n === pool;
					all.indeterminate = n > 0 && n < pool;
				}
				if ( count ) {
					count.textContent = n === 1 ? count.getAttribute( 'data-one' ) : sprintf( count.getAttribute( 'data-many' ) || '%d', n );
				}
				items.forEach( function ( item ) {
					var row = item.closest( 'tr' );
					if ( row ) {
						row.classList.toggle( 'is-selected', item.checked );
					}
				} );
			}

			if ( all ) {
				all.addEventListener( 'change', function () {
					var on = all.checked;
					visible().forEach( function ( item ) {
						item.checked = on;
					} );
					refresh();
				} );
			}
			items.forEach( function ( item ) {
				item.addEventListener( 'change', refresh );
			} );
			root.addEventListener( 'shapelms:bulk-refresh', refresh );

			var clear = root.querySelector( '[data-shapelms-bulk-clear]' );
			if ( clear ) {
				clear.addEventListener( 'click', function () {
					items.forEach( function ( item ) {
						item.checked = false;
					} );
					refresh();
					if ( all ) {
						all.focus();
					}
				} );
			}

			root.querySelectorAll( '[data-shapelms-bulk-run]' ).forEach( function ( run ) {
				run.addEventListener( 'click', function () {
					var need = run.getAttribute( 'data-need' );
					var selected = checked().filter( function ( item ) {
						return ! need || item.getAttribute( 'data-can-' + need ) === '1';
					} );
					var skipped = checked().length - selected.length;
					if ( ! selected.length ) {
						window.alert( __( 'You are not allowed to do this with the selected courses.', 'shapelms' ) );
						return;
					}
					var question = selected.length === 1 ? run.getAttribute( 'data-confirm-one' ) : run.getAttribute( 'data-confirm-many' );
					if ( question && ! window.confirm( sprintf( question, selected.length ) ) ) {
						return;
					}

					var fixedBody = null;
					try {
						fixedBody = JSON.parse( run.getAttribute( 'data-body' ) || 'null' );
					} catch ( err ) {
						fixedBody = null;
					}
					var itemBody = run.getAttribute( 'data-item-body' );
					var failed = [];
					root.classList.add( 'is-busy' );
					root.setAttribute( 'aria-busy', 'true' );

					// One request at a time keeps the server load flat and the error list in order.
					selected
						.reduce( function ( chain, item ) {
							return chain.then( function () {
								var body = fixedBody;
								if ( itemBody ) {
									try {
										body = JSON.parse( item.getAttribute( 'data-' + itemBody ) || 'null' );
									} catch ( err ) {
										body = null;
									}
								}
								return api( item, item.getAttribute( 'data-shapelms-bulk-item' ), { method: run.getAttribute( 'data-method' ) || 'POST', body: body } ).catch( function ( err ) {
									failed.push( ( item.getAttribute( 'data-title' ) || '' ) + ': ' + err.message );
								} );
							} );
						}, Promise.resolve() )
						.then( function () {
							if ( skipped > 0 ) {
								failed.push( sprintf( _n( '%d course was skipped: you may not change it.', '%d courses were skipped: you may not change them.', skipped, 'shapelms' ), skipped ) );
							}
							if ( failed.length ) {
								window.alert( failed.join( '\n' ) );
							}
							window.location.reload();
						} );
				} );
			} );

			refresh();
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard quiz attempt filters                                      */
	/* ------------------------------------------------------------------ */

	function initAttemptFilters() {
		document.querySelectorAll( 'form[data-shapelms-attempt-filters], form[data-shapelms-list-filters]' ).forEach( function ( form ) {
			form.querySelectorAll( 'select[data-shapelms-autosubmit]' ).forEach( function ( select ) {
				select.addEventListener( 'change', function () {
					// A quiz of the old course would match nothing in the new one.
					var quiz = form.querySelector( 'select[name="quiz_id"]' );
					if ( select.name === 'course_id' && quiz ) {
						quiz.value = '';
					}
					form.querySelectorAll( 'select[data-shapelms-depends="' + select.name + '"]' ).forEach( function ( child ) {
						child.value = '';
					} );
					// A new filter starts from the first page.
					var paged = form.querySelector( 'input[name="paged"]' );
					if ( paged ) {
						paged.value = '';
					}
					if ( form.requestSubmit ) {
						form.requestSubmit();
					} else {
						form.submit();
					}
				} );
			} );
			// Empty fields stay out of the URL, so shared links stay short.
			form.addEventListener( 'submit', function () {
				Array.prototype.forEach.call( form.elements, function ( field ) {
					if ( field.name && field.value === '' && field.tagName !== 'BUTTON' ) {
						field.disabled = true;
					}
				} );
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard profile: photos and display name choices                  */
	/* ------------------------------------------------------------------ */

	function initProfile() {
		var box = document.querySelector( '[data-shapelms-profile-photos]' );

		if ( box ) {
			var msg = box.querySelector( '[data-photo-message]' );

			var apply = function ( type, res ) {
				var removeBtn = box.querySelector( '[data-photo-remove="' + type + '"]' );
				var preview = box.querySelector( '[data-photo-preview="' + type + '"]' );
				if ( type === 'avatar' ) {
					preview.src = res.avatar;
					// Keep the dashboard sidebar picture in step.
					var side = document.querySelector( '.shapelms-dashboard__user img' );
					if ( side ) {
						side.src = res.avatar;
					}
					removeBtn.hidden = ! res.avatar_id;
				} else {
					preview.style.backgroundImage = res.cover ? 'url("' + res.cover + '")' : '';
					preview.classList.toggle( 'has-photo', !! res.cover );
					removeBtn.hidden = ! res.cover_id;
				}
			};

			box.querySelectorAll( '[data-photo-upload]' ).forEach( function ( input ) {
				input.addEventListener( 'change', function () {
					var type = input.getAttribute( 'data-photo-upload' );
					var file = input.files && input.files[ 0 ];
					if ( ! file ) {
						return;
					}
					var cfg = config( box );
					var data = new FormData();
					data.append( 'type', type );
					data.append( 'file', file );
					message( msg, __( 'Uploading…', 'shapelms' ) );
					box.classList.add( 'is-busy' );
					fetch( ( cfg.restUrl || '' ) + 'instructors/me/photo', {
						method: 'POST',
						headers: { 'X-WP-Nonce': cfg.restNonce || '' },
						credentials: 'same-origin',
						body: data,
					} )
						.then( function ( response ) {
							return response.json().then( function ( json ) {
								if ( ! response.ok ) {
									throw new Error( json && json.message ? json.message : __( 'Something went wrong.', 'shapelms' ) );
								}
								return json;
							} );
						} )
						.then( function ( res ) {
							apply( type, res );
							message( msg, __( 'Photo saved.', 'shapelms' ), 'success' );
						} )
						.catch( function ( err ) {
							message( msg, err.message, 'error' );
						} )
						.then( function () {
							input.value = '';
							box.classList.remove( 'is-busy' );
						} );
				} );
			} );

			box.querySelectorAll( '[data-photo-remove]' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					var type = button.getAttribute( 'data-photo-remove' );
					box.classList.add( 'is-busy' );
					api( box, 'instructors/me/photo', { method: 'DELETE', body: { type: type } } )
						.then( function ( res ) {
							apply( type, res );
							message( msg, __( 'Photo removed.', 'shapelms' ), 'success' );
						} )
						.catch( function ( err ) {
							message( msg, err.message, 'error' );
						} )
						.then( function () {
							box.classList.remove( 'is-busy' );
						} );
				} );
			} );
		}

		// Rebuild the "display name" choices as the first and last name change.
		var select = document.querySelector( 'select[data-display-name]' );
		if ( select && select.form ) {
			var base = [];
			try {
				base = JSON.parse( select.getAttribute( 'data-display-name' ) ) || [];
			} catch ( e ) {
				base = [];
			}
			var first = select.form.querySelector( '[name="first_name"]' );
			var last = select.form.querySelector( '[name="last_name"]' );
			var rebuild = function () {
				var f = first ? first.value.trim() : '';
				var l = last ? last.value.trim() : '';
				var current = select.value;
				var options = base.slice();
				if ( f ) {
					options.push( f );
				}
				if ( l ) {
					options.push( l );
				}
				if ( f && l ) {
					options.push( f + ' ' + l, l + ' ' + f );
				}
				options = options.filter( function ( value, index ) {
					return value && options.indexOf( value ) === index;
				} );
				select.innerHTML = '';
				options.forEach( function ( value ) {
					var option = document.createElement( 'option' );
					option.value = value;
					option.textContent = value;
					option.selected = value === current;
					select.appendChild( option );
				} );
			};
			[ first, last ].forEach( function ( input ) {
				if ( input ) {
					input.addEventListener( 'input', rebuild );
				}
			} );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Boot                                                                */
	/* ------------------------------------------------------------------ */

	function boot() {
		initProgress();
		initEnroll();
		initCart();
		initLearn();
		initQuiz();
		initForms();
		initProfile();
		initActions();
		initMenus();
		initTableSearch();
		initBulk();
		initFilters();
		initVideoModal();
		initTabs();
		initAttemptFilters();
		document.dispatchEvent( new CustomEvent( 'shapelms:ready', { detail: { api: api, config: config, el: el, message: message } } ) );
	}

	window.shapelms = { api: api, config: config, el: el, message: message, initProgress: initProgress };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );

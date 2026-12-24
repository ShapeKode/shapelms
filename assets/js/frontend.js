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
	 * Question type registry, for types without a quiz/questions/{type}.php template:
	 * window.shapelmsQuestionTypes[ typeId ] = {
	 *   render( { question, answer, setAnswer, el, __ } ) => Element,   // the input UI
	 *   format( question, value ) => string,                           // value shown in the review
	 * }
	 * setAnswer( value ) stores the answer and saves it to the server. A type with a template
	 * (all built-in types) is drawn by the server; its renderer here is not used.
	 */
	window.shapelmsQuestionTypes = window.shapelmsQuestionTypes || {};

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

	// Header cart buttons show the new number of courses after an add or a remove.
	function setCartCount( count ) {
		if ( 'number' !== typeof count ) {
			return;
		}
		document.querySelectorAll( '[data-shapelms-cart-count]' ).forEach( function ( badge ) {
			badge.textContent = String( count );
			badge.hidden = 'if_has_items' === badge.getAttribute( 'data-show-count' ) && 0 === count;
		} );
	}

	function initCart() {
		document.querySelectorAll( '[data-shapelms-add-to-cart]' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( event ) {
				// Added once: from then on the link simply opens the cart.
				if ( ! link.hasAttribute( 'data-shapelms-add-to-cart' ) ) {
					return;
				}
				event.preventDefault();

				var box = link.closest( '.shapelms-enroll-box' ) || link.parentNode;
				var msg = box.querySelector( '.shapelms-enroll-box__message, .shapelms-card__message' );

				link.classList.add( 'is-loading' );
				message( msg, '' );

				api( link, 'cart', { method: 'POST', body: { course_id: parseInt( link.getAttribute( 'data-shapelms-add-to-cart' ), 10 ) } } )
					.then( function ( res ) {
						link.classList.remove( 'is-loading' );
						link.removeAttribute( 'data-shapelms-add-to-cart' );
						link.textContent = res.label;
						if ( res.url ) {
							link.setAttribute( 'href', res.url );
						}
						setCartCount( res.count );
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
				renderHistory( data.history_html || '' );
			} ).catch( function () {
				// Guests or non-enrolled: overview is not available.
			} );
		}

		// The attempt list is quiz/history.php, rendered by the server.
		function renderHistory( html ) {
			if ( ! history ) {
				return;
			}
			history.innerHTML = html;
			history.hidden = ! html.trim();
			history.querySelectorAll( '[data-shapelms-quiz-review]' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					showResult( parseInt( button.getAttribute( 'data-shapelms-quiz-review' ), 10 ) );
				} );
			} );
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
					// Fresh data without its card (from an older add-on) keeps the card it had.
					if ( ! q.html ) {
						q.html = state.questions[ i ].html;
					}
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

		/*
		 * Answer controls from quiz/questions/{type}.php: the wrapper's data-shapelms-answer says
		 * how the fields marked data-shapelms-answer-field hold the answer.
		 */
		function readAnswer( wrap ) {
			var fields = Array.prototype.slice.call( wrap.querySelectorAll( '[data-shapelms-answer-field]' ) );
			switch ( wrap.getAttribute( 'data-shapelms-answer' ) ) {
				case 'single':
					var picked = fields.filter( function ( f ) {
						return f.checked;
					} )[ 0 ];
					return picked ? picked.value : null;
				case 'multiple':
					return fields.filter( function ( f ) {
						return f.checked;
					} ).map( function ( f ) {
						return f.value;
					} );
				case 'list':
					return fields.map( function ( f ) {
						return f.value;
					} );
				case 'map':
					var map = {};
					fields.forEach( function ( f ) {
						if ( f.value ) {
							map[ f.getAttribute( 'data-key' ) ] = f.value;
						}
					} );
					return Object.keys( map ).length ? map : null;
				default:
					return fields.length ? fields[ 0 ].value : null;
			}
		}

		function writeAnswer( wrap, value ) {
			var shape = wrap.getAttribute( 'data-shapelms-answer' );
			var list = Array.isArray( value ) ? value.map( String ) : [];
			wrap.querySelectorAll( '[data-shapelms-answer-field]' ).forEach( function ( f, i ) {
				if ( shape === 'single' ) {
					f.checked = value !== null && value !== undefined && f.value === String( value );
				} else if ( shape === 'multiple' ) {
					f.checked = list.indexOf( f.value ) !== -1;
				} else if ( shape === 'list' ) {
					f.value = list[ i ] !== undefined ? list[ i ] : '';
				} else if ( shape === 'map' ) {
					var key = f.getAttribute( 'data-key' );
					f.value = value && typeof value === 'object' && value[ key ] !== undefined ? value[ key ] : '';
				} else if ( i === 0 ) {
					f.value = value === null || value === undefined ? '' : value;
				}
			} );
		}

		// The card is quiz/question.php, rendered by the server; this adds the answer and behaviour.
		function renderQuestion( q, index ) {
			var box = document.createElement( 'div' );
			box.innerHTML = String( q.html || '' ).trim();
			var fieldset = box.firstElementChild || el( 'fieldset', { class: 'shapelms-question shapelms-question--' + q.type, 'data-question-id': q.id } );
			// Add-ons count on the legend being the first child.
			Array.prototype.slice.call( fieldset.childNodes ).forEach( function ( node ) {
				if ( node.nodeType === 3 && ! node.textContent.trim() ) {
					fieldset.removeChild( node );
				}
			} );

			var number = fieldset.querySelector( '[data-shapelms-question-number]' );
			if ( number ) {
				number.textContent = ( index + 1 ) + '.';
			}

			var answer = state.answers[ q.id ];
			var wrap = fieldset.querySelector( '[data-shapelms-answer]' );
			var custom = window.shapelmsQuestionTypes[ q.type ];

			if ( wrap && wrap.getAttribute( 'data-shapelms-answer' ) === 'js' ) {
				if ( custom && typeof custom.render === 'function' ) {
					wrap.appendChild( custom.render( {
						question: q,
						answer: answer,
						el: el,
						__: __,
						setAnswer: function ( value ) {
							state.answers[ q.id ] = value;
							saveAnswer( q );
						},
					} ) );
				}
			} else if ( wrap ) {
				if ( answer !== undefined ) {
					writeAnswer( wrap, answer );
				}
				wrap.addEventListener( 'change', function ( e ) {
					if ( e.target && e.target.hasAttribute( 'data-shapelms-answer-field' ) ) {
						state.answers[ q.id ] = readAnswer( wrap );
						saveAnswer( q );
					}
				} );
				// Text fields only fire "change" on blur: keep each keystroke too, so a timer
				// auto-submit or a reload does not lose what is being typed. The server still
				// gets it on "change" (or with the submit).
				wrap.addEventListener( 'input', function ( e ) {
					if ( e.target && e.target.hasAttribute( 'data-shapelms-answer-field' ) ) {
						state.answers[ q.id ] = readAnswer( wrap );
						saveDraft();
					}
				} );
			}

			var check = fieldset.querySelector( '[data-shapelms-question-check]' );
			if ( check ) {
				if ( state.checked[ q.id ] ) {
					check.parentNode.removeChild( check );
				} else {
					check.addEventListener( 'click', function () {
						checkAnswer( q );
					} );
				}
			}

			renderFeedback( q, fieldset );
			return fieldset;
		}

		function renderFeedback( q, fieldset ) {
			var box = fieldset.querySelector( '[data-shapelms-question-feedback]' );
			var checked = state.checked[ q.id ];
			if ( ! checked || ! box ) {
				return;
			}
			// A checked answer is final.
			fieldset.disabled = true;
			if ( checked.is_correct !== null ) {
				box.classList.add( checked.is_correct ? 'is-correct' : 'is-incorrect' );
				var shown = box.querySelector( checked.is_correct ? '[data-shapelms-feedback-correct]' : '[data-shapelms-feedback-incorrect]' );
				if ( shown ) {
					shown.hidden = false;
				}
			}
			var explanation = box.querySelector( '[data-shapelms-feedback-explanation]' );
			if ( explanation && checked.explanation ) {
				explanation.innerHTML = checked.explanation;
			}
		}

		function sendAnswer( q ) {
			return api( learn, 'quizzes/attempts/' + state.attempt.id + '/answer', { method: 'POST', body: { question_id: q.id, answer: state.answers[ q.id ] } } );
		}

		function answerFailed( err ) {
			message( msg, err.message, 'error' );
			if ( err.code === 'shapelms_attempt_time_up' ) {
				// The server keeps the attempt open a little longer for the answers in this browser.
				submit( true );
			} else if ( err.code === 'shapelms_attempt_expired' || err.code === 'shapelms_attempt_closed' ) {
				showResult( state.attempt.id );
			}
		}

		// No answer yet: nothing chosen, or only empty text (fill in the blanks gives one per blank).
		function isBlank( value ) {
			if ( value === undefined || value === null ) {
				return true;
			}
			if ( Array.isArray( value ) ) {
				return value.every( isBlank );
			}
			if ( typeof value === 'object' ) {
				return Object.keys( value ).every( function ( key ) {
					return isBlank( value[ key ] );
				} );
			}
			return String( value ).trim() === '';
		}

		function saveAnswer( q ) {
			saveDraft();
			// Only questions whose rules depend on when the answer arrives go to the server now.
			if ( q.save_now ) {
				sendAnswer( q ).catch( answerFailed );
			}
		}

		function checkAnswer( q ) {
			if ( isBlank( state.answers[ q.id ] ) ) {
				message( msg, __( 'Choose an answer first.', 'shapelms' ), 'error' );
				return;
			}
			message( msg, '' );
			sendAnswer( q ).then( function ( res ) {
				state.checked[ q.id ] = res;
				rerender( q );
			} ).catch( answerFailed );
		}

		function submit( auto, retries ) {
			// The timer, a refused answer and the button can all ask at once: send it once.
			if ( state.submitting ) {
				return;
			}
			if ( ! auto ) {
				var unanswered = state.questions.filter( function ( q ) {
					return isBlank( state.answers[ q.id ] );
				} ).length;
				if ( unanswered > 0 && ! window.confirm( sprintf( /* translators: %d: number of unanswered questions */ _n( 'You have %d unanswered question. Submit anyway?', 'You have %d unanswered questions. Submit anyway?', unanswered, 'shapelms' ), unanswered ) ) ) {
					return;
				}
			}
			stopTimer();
			state.submitting = true;
			submitBtn.disabled = true;
			api( learn, 'quizzes/attempts/' + state.attempt.id + '/submit', { method: 'POST', body: { answers: state.answers } } )
				.then( function ( data ) {
					state.submitting = false;
					submitBtn.disabled = false;
					renderResult( data );
				} )
				.catch( function ( err ) {
					state.submitting = false;
					submitBtn.disabled = false;
					message( msg, err.message, 'error' );
					if ( err.code === 'shapelms_attempt_expired' || err.code === 'shapelms_attempt_closed' ) {
						// Already closed on the server: show what it holds.
						showResult( state.attempt.id );
					} else if ( auto && ( retries || 0 ) < 3 && ( ! err.status || err.code === 'shapelms_busy' ) ) {
						// Time is up and the answers live only in this browser: try again soon.
						window.setTimeout( function () {
							submit( true, ( retries || 0 ) + 1 );
						}, 5000 );
					}
				} );
		}

		function showResult( attemptId ) {
			api( learn, 'quizzes/attempts/' + attemptId ).then( renderResult ).catch( function ( err ) {
				message( msg, err.message, 'error' );
			} );
		}

		// The result is quiz/result.php, rendered by the server; this wires its buttons.
		function renderResult( data ) {
			if ( state.attempt ) {
				clearDraft();
			}
			player.hidden = true;
			intro.hidden = true;
			result.hidden = false;
			result.innerHTML = data.html || '';

			// Answers of add-on types without server text: the type's format() writes them.
			result.querySelectorAll( '[data-shapelms-answer-format]' ).forEach( function ( node ) {
				try {
					var q = JSON.parse( node.getAttribute( 'data-question' ) || '{}' );
					var value = JSON.parse( node.getAttribute( 'data-value' ) || 'null' );
					var custom = window.shapelmsQuestionTypes[ q.type ];
					if ( custom && typeof custom.format === 'function' ) {
						node.textContent = String( custom.format( q, value ) );
					}
				} catch ( e ) {
					// Keep the server text.
				}
			} );

			var back = result.querySelector( '[data-shapelms-quiz-back]' );
			if ( back ) {
				back.addEventListener( 'click', function () {
					result.hidden = true;
					intro.hidden = false;
					if ( startBtn ) {
						startBtn.disabled = false;
					}
					loadOverview();
				} );
			}
			var next = result.querySelector( '[data-shapelms-quiz-next-link]' );
			var nextUrl = learn.getAttribute( 'data-next-url' );
			if ( next && nextUrl ) {
				next.setAttribute( 'href', nextUrl );
				next.hidden = false;
			} else if ( next ) {
				next.parentNode.removeChild( next );
			}

			if ( learn !== quiz ) {
				api( learn, 'courses/' + learn.getAttribute( 'data-course-id' ) + '/progress' ).then( function ( summary ) {
					updateProgressUi( learn, summary, quizId );
				} ).catch( function () {} );
			}

			result.scrollIntoView( { behavior: 'smooth', block: 'start' } );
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
	/* Learning page announcements panel: [data-shapelms-news-open]        */
	/* ------------------------------------------------------------------ */

	function newsItem( item, seenAt, userId ) {
		var isNew = item.time > seenAt && item.author_id !== userId;
		var meta = item.edited
			/* translators: 1: author, 2: date */
			? sprintf( __( '%1$s · %2$s · edited', 'shapelms' ), item.author, item.date )
			/* translators: 1: author, 2: date */
			: sprintf( __( '%1$s · %2$s', 'shapelms' ), item.author, item.date );

		return el( 'li', { class: 'shapelms-news__item' + ( isNew ? ' is-new' : '' ) }, [
			el( 'p', { class: 'shapelms-news__meta' }, [
				isNew ? el( 'span', { class: 'shapelms-news__new', text: __( 'New', 'shapelms' ) } ) : null,
				meta,
			] ),
			el( 'h3', { class: 'shapelms-news__item-title', text: item.title } ),
			// Content comes from the server already passed through wp_kses_post.
			el( 'div', { class: 'shapelms-prose', html: item.content } ),
		] );
	}

	function initNews() {
		var button = document.querySelector( '[data-shapelms-news-open]' );
		var dialog = document.getElementById( 'shapelms-news' );
		if ( ! button || ! dialog || typeof dialog.showModal !== 'function' ) {
			return;
		}
		var list = dialog.querySelector( '[data-shapelms-news-list]' );
		var more = dialog.querySelector( '[data-shapelms-news-more]' );
		var msg = dialog.querySelector( '[data-shapelms-news-message]' );
		var courseId = button.getAttribute( 'data-course-id' );
		var seenAt = parseInt( list.getAttribute( 'data-seen-at' ), 10 ) || 0;

		button.addEventListener( 'click', function () {
			dialog.showModal();
			if ( button.getAttribute( 'data-unread' ) !== '1' ) {
				return;
			}
			// Opening the panel reads everything; the "New" marks stay until the page reloads.
			button.removeAttribute( 'data-unread' );
			button.setAttribute( 'aria-label', __( 'Announcements', 'shapelms' ) );
			var count = button.querySelector( '.shapelms-learn__news-count' );
			if ( count ) {
				count.remove();
			}
			api( button, 'announcements/seen', { method: 'POST', body: { course_id: courseId } } ).catch( function () {} );
		} );

		dialog.querySelectorAll( '[data-shapelms-news-close]' ).forEach( function ( close ) {
			close.addEventListener( 'click', function () {
				dialog.close();
			} );
		} );
		// A click on the backdrop (outside the panel box) closes it too.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );

		if ( ! more ) {
			return;
		}
		more.addEventListener( 'click', function () {
			var page = ( parseInt( list.getAttribute( 'data-page' ), 10 ) || 1 ) + 1;
			more.disabled = true;
			message( msg, '' );
			api( button, 'announcements/feed?course_id=' + encodeURIComponent( courseId ) + '&page=' + page )
				.then( function ( res ) {
					var userId = parseInt( button.getAttribute( 'data-user-id' ), 10 ) || 0;
					( res.items || [] ).forEach( function ( item ) {
						list.appendChild( newsItem( item, seenAt, userId ) );
					} );
					list.setAttribute( 'data-page', String( res.page ) );
					if ( res.page >= res.pages ) {
						more.parentNode.remove();
					}
				} )
				.catch( function ( err ) {
					message( msg, err.message, 'error' );
				} )
				.then( function () {
					more.disabled = false;
				} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard: edit an announcement in place                            */
	/* ------------------------------------------------------------------ */

	function initAnnouncementEdit() {
		document.addEventListener( 'click', function ( e ) {
			var toggle = e.target.closest ? e.target.closest( '[data-shapelms-edit-toggle]' ) : null;
			if ( ! toggle ) {
				return;
			}
			var card = toggle.closest( '.shapelms-announcement' );
			var form = card && card.querySelector( '.shapelms-announcement__edit' );
			if ( ! form ) {
				return;
			}
			var editing = form.hidden;
			form.hidden = ! editing;
			card.classList.toggle( 'is-editing', editing );
			card.querySelectorAll( '[data-shapelms-edit-toggle]' ).forEach( function ( btn ) {
				btn.setAttribute( 'aria-expanded', editing ? 'true' : 'false' );
			} );
			if ( editing ) {
				var first = form.querySelector( 'input[name="title"]' );
				if ( first ) {
					first.focus();
				}
			} else {
				form.reset();
				card.querySelector( '[data-shapelms-edit-open]' ).focus();
			}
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
	/* Copy link (share box): [data-shapelms-copy="<url>"]                 */
	/* ------------------------------------------------------------------ */

	function initCopyLink() {
		document.addEventListener( 'click', function ( e ) {
			var button = e.target.closest ? e.target.closest( '[data-shapelms-copy]' ) : null;
			if ( ! button ) {
				return;
			}
			e.preventDefault();

			var url = button.getAttribute( 'data-shapelms-copy' );
			var label = button.querySelector( '.shapelms-share__label' ) || button;
			var original = label.getAttribute( 'data-original' ) || label.textContent;
			label.setAttribute( 'data-original', original );

			var done = function () {
				label.textContent = button.getAttribute( 'data-copied-text' ) || original;
				button.classList.add( 'is-copied' );
				window.setTimeout( function () {
					label.textContent = original;
					button.classList.remove( 'is-copied' );
				}, 2000 );
			};

			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( done, function () {
					window.prompt( original, url );
				} );
				return;
			}

			// Plain http or an old browser: copy from a hidden field.
			var field = document.createElement( 'textarea' );
			field.value = url;
			field.setAttribute( 'readonly', '' );
			field.style.position = 'fixed';
			field.style.opacity = '0';
			document.body.appendChild( field );
			field.select();
			var copied = false;
			try {
				copied = document.execCommand( 'copy' );
			} catch ( err ) {
				copied = false;
			}
			field.remove();
			if ( copied ) {
				done();
			} else {
				window.prompt( original, url );
			}
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Show more: [data-shapelms-show-more] folds a long block             */
	/* ------------------------------------------------------------------ */

	function initShowMore() {
		document.querySelectorAll( '[data-shapelms-show-more]' ).forEach( function ( wrap ) {
			var body = wrap.querySelector( '[data-shapelms-show-more-body]' );
			var toggle = wrap.querySelector( '.shapelms-show-more__toggle' );
			if ( ! body || ! toggle ) {
				return;
			}

			var limit = parseInt( wrap.getAttribute( 'data-height' ) || '320', 10 );
			// Images still loading make the text look short, so measure again once the page loads.
			if ( ! foldShowMore( wrap, body, toggle, limit ) && document.readyState !== 'complete' ) {
				window.addEventListener( 'load', function () {
					foldShowMore( wrap, body, toggle, limit );
				}, { once: true } );
			}
		} );
	}

	function foldShowMore( wrap, body, toggle, limit ) {
		// Fold only when the hidden part is worth a click (more than a third of the limit).
		if ( wrap.classList.contains( 'is-ready' ) || body.scrollHeight <= limit * 1.35 ) {
			return false;
		}

		var moreText = toggle.textContent;
		var lessText = toggle.getAttribute( 'data-show-less-text' ) || moreText;

		wrap.classList.add( 'is-ready', 'is-folded' );
		body.style.maxHeight = limit + 'px';
		toggle.hidden = false;

		toggle.addEventListener( 'click', function () {
			var folded = wrap.classList.toggle( 'is-folded' );
			body.style.maxHeight = folded ? limit + 'px' : 'none';
			toggle.textContent = folded ? moreText : lessText;
			toggle.setAttribute( 'aria-expanded', folded ? 'false' : 'true' );
			if ( folded && wrap.getBoundingClientRect().top < 0 ) {
				wrap.scrollIntoView( { block: 'start' } );
			}
		} );

		return true;
	}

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

	/**
	 * "Show passwords" switch: flips every password field of its form between hidden and plain text.
	 */
	function initPasswordToggle() {
		document.querySelectorAll( '[data-shapelms-show-passwords]' ).forEach( function ( toggle ) {
			var form = toggle.closest( 'form' );
			if ( ! form ) {
				return;
			}
			var fields = form.querySelectorAll( 'input[type="password"]' );
			toggle.addEventListener( 'change', function () {
				fields.forEach( function ( field ) {
					field.type = toggle.checked ? 'text' : 'password';
				} );
			} );
			// Hide them again after a successful change, as the form is cleared.
			form.addEventListener( 'shapelms:submitted', function () {
				toggle.checked = false;
				fields.forEach( function ( field ) {
					field.type = 'password';
				} );
			} );
		} );
	}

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
		initPasswordToggle();
		initActions();
		initCopyLink();
		initShowMore();
		initMenus();
		initTableSearch();
		initBulk();
		initFilters();
		initVideoModal();
		initTabs();
		initAttemptFilters();
		initNews();
		initAnnouncementEdit();
		document.dispatchEvent( new CustomEvent( 'shapelms:ready', { detail: { api: api, config: config, el: el, message: message } } ) );
	}

	window.shapelms = { api: api, config: config, el: el, message: message, initProgress: initProgress };

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );

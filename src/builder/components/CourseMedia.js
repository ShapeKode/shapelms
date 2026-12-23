/**
 * Builder: course media (featured image + intro video with its cover).
 *
 * Both cards take a click (media library) or a dropped file (uploaded straight away),
 * preview the result the way the course page shows it and check it before it goes live.
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { Button, Spinner, TextControl } from '@wordpress/components';
import { Icon, cloudUpload, video as videoIcon, check, caution, info, trash } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';
import apiFetch from '@wordpress/api-fetch';
import { post, errorMessage } from '../../shared/api';
import { openMedia } from './MediaPicker';

const RECOMMENDED = { width: 1280, height: 800 };
const MIN_WIDTH = 800;
const IMAGE_TYPES = [ 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ];
const VIDEO_TYPES = [ 'video/mp4', 'video/webm', 'video/ogg', 'video/x-m4v' ];

const YOUTUBE = [ /youtu\.be\/([A-Za-z0-9_-]{6,})/, /youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/)([A-Za-z0-9_-]{6,})/ ];
const VIMEO = /vimeo\.com\/(?:video\/|channels\/[^/]+\/|groups\/[^/]+\/videos\/)?(\d+)/;
const VIDEO_FILE = /\.(mp4|m4v|webm|ogv|flv)(?:[?#]|$)/i;

/** Same rules as VideoEmbed::provider() on the server. */
export function detectProvider( url ) {
	const value = String( url || '' ).trim();
	if ( ! value ) {
		return '';
	}
	if ( YOUTUBE.some( ( re ) => re.test( value ) ) ) {
		return 'youtube';
	}
	if ( VIMEO.test( value ) ) {
		return 'vimeo';
	}
	return VIDEO_FILE.test( value ) ? 'file' : 'oembed';
}

function youtubeId( url ) {
	for ( const re of YOUTUBE ) {
		const match = String( url ).match( re );
		if ( match ) {
			return match[ 1 ];
		}
	}
	return '';
}

function vimeoId( url ) {
	const match = String( url ).match( VIMEO );
	return match ? match[ 1 ] : '';
}

const SOURCES = [
	{ value: 'youtube', label: __( 'YouTube', 'shapelms' ), placeholder: 'https://www.youtube.com/watch?v=…' },
	{ value: 'vimeo', label: __( 'Vimeo', 'shapelms' ), placeholder: 'https://vimeo.com/…' },
	{ value: 'file', label: __( 'Video file', 'shapelms' ), placeholder: 'https://…/intro.mp4' },
	{ value: 'oembed', label: __( 'Other link', 'shapelms' ), placeholder: 'Loom, Wistia, Dailymotion, TED…' },
];

/** Normalises a wp.media attachment or a /wp/v2/media response to what the cards show. */
function toMediaItem( att ) {
	if ( att.source_url ) {
		const details = att.media_details || {};
		return {
			id: att.id,
			url: details.sizes?.large?.source_url || att.source_url,
			width: details.width || 0,
			height: details.height || 0,
			filename: String( details.file || att.source_url ).split( '/' ).pop(),
		};
	}
	return {
		id: att.id,
		url: att.sizes?.large?.url || att.url,
		width: att.width || 0,
		height: att.height || 0,
		filename: att.filename || '',
	};
}

function uploadFile( file, courseId ) {
	const body = new window.FormData();
	body.append( 'file', file, file.name );
	if ( courseId ) {
		body.append( 'post', String( courseId ) );
	}
	return apiFetch( { path: '/wp/v2/media', method: 'POST', body } );
}

/**
 * The left-hand stage: a drop zone while empty, a preview once filled.
 */
function Stage( { accept, onFile, onBrowse, busy, filled, children, emptyIcon, emptyText } ) {
	const [ over, setOver ] = useState( false );
	const depth = useRef( 0 );

	const drop = ( e ) => {
		e.preventDefault();
		depth.current = 0;
		setOver( false );
		const file = e.dataTransfer?.files?.[ 0 ];
		if ( file ) {
			onFile( file );
		}
	};

	const handlers = {
		onDragEnter: ( e ) => {
			e.preventDefault();
			depth.current += 1;
			setOver( true );
		},
		onDragOver: ( e ) => e.preventDefault(),
		onDragLeave: () => {
			depth.current -= 1;
			if ( depth.current <= 0 ) {
				setOver( false );
			}
		},
		onDrop: drop,
	};

	const className = [ 'shapelms-media-card__stage', filled ? 'is-filled' : 'is-empty', over ? 'is-over' : '' ].filter( Boolean ).join( ' ' );

	return (
		<div className={ className } { ...handlers } data-accept={ accept }>
			{ filled ? children : (
				<button type="button" className="shapelms-media-card__drop" onClick={ onBrowse } disabled={ busy }>
					<span className="shapelms-media-card__drop-icon"><Icon icon={ emptyIcon } size={ 26 } /></span>
					<span>{ emptyText }</span>
					<span className="shapelms-media-card__drop-hint">{ __( 'Click to choose, or drop a file here', 'shapelms' ) }</span>
				</button>
			) }
			{ over && <div className="shapelms-media-card__overlay">{ __( 'Drop to upload', 'shapelms' ) }</div> }
			{ busy && <div className="shapelms-media-card__overlay"><Spinner />{ __( 'Uploading…', 'shapelms' ) }</div> }
		</div>
	);
}

function Check( { status, children } ) {
	const icon = { ok: check, warn: caution, info }[ status ];
	return (
		<li className={ `shapelms-media-card__check is-${ status }` }>
			<Icon icon={ icon } size={ 18 } />
			<span>{ children }</span>
		</li>
	);
}

/** Size and shape checks for the featured image. */
function imageChecks( item ) {
	if ( ! item || ! item.width || ! item.height ) {
		return [];
	}
	const checks = [];
	const ratio = item.width / item.height;
	const target = RECOMMENDED.width / RECOMMENDED.height;

	if ( item.width < MIN_WIDTH ) {
		checks.push( { status: 'warn', text: sprintf( /* translators: %d: minimum width in pixels */ __( 'Small image: it can look blurry on large screens. Use at least %d px wide.', 'shapelms' ), MIN_WIDTH ) } );
	}
	if ( Math.abs( ratio - target ) / target > 0.08 ) {
		checks.push( { status: 'info', text: __( 'Not 16:10, so course cards crop the edges. The preview shows the crop.', 'shapelms' ) } );
	}
	if ( ! checks.length ) {
		checks.push( { status: 'ok', text: __( 'Good size and shape for cards and the course page.', 'shapelms' ) } );
	}
	return checks;
}

function useUploader( courseId, types, onDone ) {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );

	const upload = ( file ) => {
		if ( ! types.includes( file.type ) ) {
			setError( __( 'This file type is not supported here.', 'shapelms' ) );
			return;
		}
		setError( '' );
		setBusy( true );
		uploadFile( file, courseId )
			.then( ( media ) => onDone( media ) )
			.catch( ( err ) => setError( errorMessage( err, __( 'The upload failed.', 'shapelms' ) ) ) )
			.finally( () => setBusy( false ) );
	};

	return { busy, error, setError, upload };
}

function ImageCard( { course, update, video } ) {
	const imageId = Number( course.image_id ) || 0;
	const item = imageId ? ( Number( course.image_meta?.id ) === imageId ? course.image_meta : { id: imageId, url: course.image } ) : null;
	const setImage = ( media ) => update( { image_id: media ? media.id : 0, image: media ? media.url : '', image_meta: media } );
	const { busy, error, setError, upload } = useUploader( course.id, IMAGE_TYPES, ( media ) => setImage( toMediaItem( media ) ) );
	const [ importing, setImporting ] = useState( false );

	const browse = () => openMedia( { title: __( 'Featured image', 'shapelms' ), type: 'image', onSelect: ( att ) => setImage( toMediaItem( att ) ) } );

	const importFromVideo = () => {
		setImporting( true );
		setError( '' );
		post( `courses/${ course.id }/video-thumbnail`, { url: video } )
			.then( ( media ) => setImage( media ) )
			.catch( ( err ) => setError( errorMessage( err ) ) )
			.finally( () => setImporting( false ) );
	};

	const canImport = ! item && video && [ 'youtube', 'vimeo', 'oembed' ].includes( detectProvider( video ) );

	return (
		<div className="shapelms-media-card">
			<Stage accept="image/*" onFile={ upload } onBrowse={ browse } busy={ busy } filled={ !! item } emptyIcon={ cloudUpload } emptyText={ __( 'Add a featured image', 'shapelms' ) }>
				{ item && <img src={ item.url } alt="" /> }
			</Stage>

			<div className="shapelms-media-card__body">
				<h4 className="shapelms-media-card__title">{ __( 'Featured image', 'shapelms' ) }</h4>
				<p className="shapelms-media-card__text">
					<strong>{ __( 'Formats:', 'shapelms' ) }</strong> JPG, PNG, WebP, GIF
					<br />
					<strong>{ __( 'Best size:', 'shapelms' ) }</strong> { sprintf( /* translators: 1: width, 2: height */ __( '%1$d × %2$d px (16:10)', 'shapelms' ), RECOMMENDED.width, RECOMMENDED.height ) }
				</p>
				<p className="shapelms-media-card__text shapelms-muted">{ __( 'Shown on course cards, in search results and on the course page when there is no intro video.', 'shapelms' ) }</p>

				{ item && item.width > 0 && (
					<p className="shapelms-media-card__file">
						{ item.filename } · { item.width } × { item.height } px
					</p>
				) }
				{ item && <ul className="shapelms-media-card__checks">{ imageChecks( item ).map( ( c, i ) => <Check key={ i } status={ c.status }>{ c.text }</Check> ) }</ul> }

				<div className="shapelms-media-card__actions">
					<Button variant="secondary" icon={ cloudUpload } onClick={ browse } disabled={ busy }>{ item ? __( 'Replace image', 'shapelms' ) : __( 'Upload image', 'shapelms' ) }</Button>
					{ canImport && <Button variant="tertiary" onClick={ importFromVideo } isBusy={ importing } disabled={ importing }>{ __( 'Use the intro video thumbnail', 'shapelms' ) }</Button> }
					{ item && <Button variant="tertiary" isDestructive icon={ trash } onClick={ () => setImage( null ) }>{ __( 'Remove', 'shapelms' ) }</Button> }
				</div>
				{ error && <p className="shapelms-media-card__error" role="alert">{ error }</p> }
			</div>
		</div>
	);
}

/** Asks WordPress (oEmbed proxy) whether it can embed a link, so typos show before the course goes live. */
function useOembedCheck( url, enabled ) {
	const [ state, setState ] = useState( { status: 'idle' } );

	useEffect( () => {
		if ( ! enabled || ! url ) {
			setState( { status: 'idle' } );
			return undefined;
		}
		let cancelled = false;
		setState( { status: 'checking' } );
		const timer = setTimeout( () => {
			apiFetch( { path: addQueryArgs( '/oembed/1.0/proxy', { url } ) } )
				.then( ( data ) => ! cancelled && setState( { status: 'ok', provider: data.provider_name || '', title: data.title || '', thumbnail: data.thumbnail_url || '' } ) )
				.catch( ( err ) => {
					if ( cancelled ) {
						return;
					}
					// Users without the core edit_posts cap cannot use the proxy: say nothing rather than guess.
					setState( { status: err?.data?.status === 403 || err?.code === 'rest_forbidden' ? 'idle' : 'bad' } );
				} );
		}, 600 );

		return () => {
			cancelled = true;
			clearTimeout( timer );
		};
	}, [ url, enabled ] );

	return state;
}

function VideoPreview( { url, provider, poster, oembed } ) {
	if ( provider === 'youtube' && youtubeId( url ) ) {
		return <iframe src={ `https://www.youtube-nocookie.com/embed/${ encodeURIComponent( youtubeId( url ) ) }?rel=0` } title={ __( 'Intro video preview', 'shapelms' ) } allow="encrypted-media; picture-in-picture; fullscreen" allowFullScreen />;
	}
	if ( provider === 'vimeo' && vimeoId( url ) ) {
		return <iframe src={ `https://player.vimeo.com/video/${ encodeURIComponent( vimeoId( url ) ) }?dnt=1` } title={ __( 'Intro video preview', 'shapelms' ) } allow="picture-in-picture; fullscreen" allowFullScreen />;
	}
	if ( provider === 'file' ) {
		return <video src={ url } poster={ poster || undefined } controls preload="metadata" />;
	}
	if ( oembed.thumbnail ) {
		return (
			<div className="shapelms-media-card__oembed">
				<img src={ oembed.thumbnail } alt="" />
				<span className="shapelms-media-card__badge">{ oembed.provider }</span>
			</div>
		);
	}
	return (
		<div className="shapelms-media-card__placeholder">
			<Icon icon={ videoIcon } size={ 32 } />
			<span>{ __( 'The player shows on the course page.', 'shapelms' ) }</span>
		</div>
	);
}

function VideoCard( { course, update } ) {
	const url = course.meta.intro_video || '';
	const detected = detectProvider( url );
	const [ source, setSource ] = useState( detected || 'youtube' );
	const [ notice, setNotice ] = useState( '' );
	const oembed = useOembedCheck( url, detected === 'oembed' );

	const setUrl = ( value ) => {
		const found = detectProvider( value );
		// Pasting a YouTube, Vimeo or file link on another tab switches to it instead of failing.
		if ( found && found !== 'oembed' && found !== source ) {
			setSource( found );
			setNotice( SOURCES.find( ( s ) => s.value === found )?.label || '' );
		} else {
			setNotice( '' );
		}
		update( { meta: { intro_video: value } } );
	};

	const setFile = ( media ) => {
		setSource( 'file' );
		setNotice( '' );
		update( { meta: { intro_video: media.source_url || media.url } } );
	};
	const { busy, error, setError, upload } = useUploader( course.id, VIDEO_TYPES, setFile );
	const browse = () => openMedia( { title: __( 'Intro video', 'shapelms' ), type: 'video', onSelect: setFile } );

	// Saved meta comes back from the server as a string.
	const posterId = Number( course.meta.intro_poster ) || 0;
	const poster = posterId && Number( course.poster_meta?.id ) === posterId ? course.poster_meta : null;
	const setPoster = ( media ) => update( { meta: { intro_poster: media ? media.id : 0 }, poster_meta: media } );
	const [ importing, setImporting ] = useState( false );
	const importPoster = () => {
		setImporting( true );
		setError( '' );
		post( `courses/${ course.id }/video-thumbnail`, { url } )
			.then( setPoster )
			.catch( ( err ) => setError( errorMessage( err ) ) )
			.finally( () => setImporting( false ) );
	};

	let problem = '';
	if ( url && source === 'youtube' && ! youtubeId( url ) ) {
		problem = __( 'This does not look like a YouTube video link.', 'shapelms' );
	} else if ( url && source === 'vimeo' && ! vimeoId( url ) ) {
		problem = __( 'This does not look like a Vimeo video link.', 'shapelms' );
	} else if ( url && source === 'file' && detected !== 'file' ) {
		problem = __( 'Link straight to an MP4, WebM or OGV file.', 'shapelms' );
	} else if ( detected === 'oembed' && oembed.status === 'bad' ) {
		problem = __( 'WordPress cannot embed this link. Check it, or use YouTube, Vimeo or a video file.', 'shapelms' );
	}

	const current = SOURCES.find( ( s ) => s.value === source );
	const cover = poster ? poster.url : course.image;

	return (
		<div className="shapelms-media-card">
			<Stage accept="video/*" onFile={ upload } onBrowse={ source === 'file' ? browse : () => document.getElementById( 'shapelms-intro-video-url' )?.focus() } busy={ busy } filled={ !! url && ! problem } emptyIcon={ videoIcon } emptyText={ __( 'Add an intro video', 'shapelms' ) }>
				<VideoPreview url={ url } provider={ detected } poster={ cover } oembed={ oembed } />
			</Stage>

			<div className="shapelms-media-card__body">
				<h4 className="shapelms-media-card__title">{ __( 'Intro video', 'shapelms' ) }</h4>
				<p className="shapelms-media-card__text shapelms-muted">{ __( 'Plays when visitors click “Preview this course”. Without a video, the featured image shows instead.', 'shapelms' ) }</p>

				<div className="shapelms-media-card__sources" role="radiogroup" aria-label={ __( 'Video source', 'shapelms' ) }>
					{ SOURCES.map( ( s ) => (
						<button key={ s.value } type="button" role="radio" aria-checked={ source === s.value } className={ source === s.value ? 'is-active' : '' } onClick={ () => {
							setSource( s.value );
							setNotice( '' );
						} }>
							{ s.label }
						</button>
					) ) }
				</div>

				<div className="shapelms-media-card__url">
					<TextControl id="shapelms-intro-video-url" label={ __( 'Video link', 'shapelms' ) } hideLabelFromVision type="url" value={ url } placeholder={ current?.placeholder } onChange={ setUrl } __nextHasNoMarginBottom />
					{ source === 'file' && <Button variant="secondary" onClick={ browse } disabled={ busy }>{ __( 'Media library', 'shapelms' ) }</Button> }
					{ url && <Button variant="tertiary" isDestructive icon={ trash } label={ __( 'Remove video', 'shapelms' ) } onClick={ () => setUrl( '' ) } /> }
				</div>

				<ul className="shapelms-media-card__checks">
					{ notice && <Check status="info">{ sprintf( /* translators: %s: video source, e.g. YouTube */ __( 'Switched to %s to match the link.', 'shapelms' ), notice ) }</Check> }
					{ problem && <Check status="warn">{ problem }</Check> }
					{ ! problem && detected === 'oembed' && oembed.status === 'checking' && <Check status="info">{ __( 'Checking the link…', 'shapelms' ) }</Check> }
					{ ! problem && detected === 'oembed' && oembed.status === 'ok' && <Check status="ok">{ sprintf( /* translators: %s: provider name */ __( 'Embeds from %s.', 'shapelms' ), oembed.provider || __( 'this site', 'shapelms' ) ) }</Check> }
					{ ! problem && [ 'youtube', 'vimeo' ].includes( detected ) && <Check status="ok">{ __( 'Plays in privacy mode: no tracking cookies until the visitor presses play.', 'shapelms' ) }</Check> }
				</ul>

				{ url && ! problem && (
					<div className="shapelms-media-card__cover">
						<span className="shapelms-media-card__cover-thumb">{ cover ? <img src={ cover } alt="" /> : <Icon icon={ videoIcon } /> }</span>
						<div>
							<strong>{ __( 'Video cover', 'shapelms' ) }</strong>
							<span className="shapelms-muted">{ poster ? poster.filename : __( 'Uses the featured image.', 'shapelms' ) }</span>
							<div className="shapelms-media-card__actions">
								<Button variant="link" onClick={ () => openMedia( { title: __( 'Video cover', 'shapelms' ), type: 'image', onSelect: ( att ) => setPoster( toMediaItem( att ) ) } ) }>{ __( 'Choose image', 'shapelms' ) }</Button>
								{ detected !== 'file' && <Button variant="link" onClick={ importPoster } isBusy={ importing } disabled={ importing }>{ __( 'Use the video thumbnail', 'shapelms' ) }</Button> }
								{ poster && <Button variant="link" isDestructive onClick={ () => setPoster( null ) }>{ __( 'Reset', 'shapelms' ) }</Button> }
							</div>
						</div>
					</div>
				) }
				{ error && <p className="shapelms-media-card__error" role="alert">{ error }</p> }
			</div>
		</div>
	);
}

export default function CourseMedia( { course, update } ) {
	return (
		<section className="shapelms-course-media">
			<h3 className="shapelms-course-media__heading">{ __( 'Course media', 'shapelms' ) }</h3>
			<ImageCard course={ course } update={ update } video={ course.meta.intro_video || '' } />
			<VideoCard course={ course } update={ update } />
		</section>
	);
}

/**
 * Media Folders Lite: folder selector.
 *
 * One current folder per page, shared by every folder selector:
 * - Media > Add New and the "Upload files" tab of the media modal (HTML printed by PHP).
 * - The media blocks of the block editor (Image, Gallery, Video, Audio, File, Cover...).
 *
 * The current folder is sent as the "mediafolders_folder" field with each upload, and it is
 * saved as a preference of the user, so the next time every selector shows it again.
 */
( function () {
	'use strict';

	const data = window.MediaFoldersSelectData;

	if ( ! data || ! Array.isArray( data.folders ) ) {
		return;
	}

	const FIELD = 'mediafolders_folder';
	const SELECT = 'select.mediafolders-select-js';
	const listeners = [];
	let current = isValid( data.current ) ? data.current : '';

	function isValid( folder ) {
		return '' === folder || data.folders.indexOf( folder ) !== -1;
	}

	function syncSelects( root ) {
		( root || document ).querySelectorAll( SELECT ).forEach( function ( select ) {
			if ( select.value !== current ) {
				select.value = current;
			}
		} );
	}

	function setFolder( folder ) {
		if ( ! isValid( folder ) || folder === current ) {
			return;
		}

		current = folder;
		syncSelects();
		listeners.forEach( function ( listener ) {
			listener( current );
		} );

		// Remember it for the next time (user preference, any device).
		if ( window.wp && wp.apiFetch ) {
			wp.apiFetch( {
				path: '/wp/v2/users/me',
				method: 'POST',
				data: { meta: { mediafolders_last_folder: folder } },
			} ).catch( function () {} );
		}
	}

	function subscribe( listener ) {
		listeners.push( listener );

		return function () {
			const index = listeners.indexOf( listener );
			if ( index !== -1 ) {
				listeners.splice( index, 1 );
			}
		};
	}

	/*
	 * 1. Selectors printed by PHP (Media > Add New and the media modal).
	 */
	document.addEventListener( 'change', function ( event ) {
		if ( event.target && event.target.matches && event.target.matches( SELECT ) ) {
			setFolder( event.target.value );
		}
	} );

	// The media modal renders its "Upload files" tab when it is opened: show the current folder there too.
	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			mutations.forEach( function ( mutation ) {
				mutation.addedNodes.forEach( function ( node ) {
					if ( 1 === node.nodeType && ( node.matches( SELECT ) || node.querySelector( SELECT ) ) ) {
						syncSelects( node.parentNode || node );
					}
				} );
			} );
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}

	/*
	 * 2. Send the folder with each upload.
	 */
	function addFolderToPlupload( uploader ) {
		if ( ! uploader || ! uploader.bind || uploader.mediafoldersBound ) {
			return;
		}

		uploader.mediafoldersBound = true;
		uploader.bind( 'BeforeUpload', function ( up ) {
			up.settings.multipart_params = up.settings.multipart_params || {};
			up.settings.multipart_params[ FIELD ] = current;
		} );
	}

	// Media modal and Media Library grid (wp.Uploader calls init() once its uploader is ready).
	function patchMediaUploader() {
		if ( ! window.wp || ! wp.Uploader || wp.Uploader.prototype.mediafoldersPatched ) {
			return;
		}

		const init = wp.Uploader.prototype.init;

		wp.Uploader.prototype.init = function () {
			addFolderToPlupload( this.uploader );

			return init.apply( this, arguments );
		};
		wp.Uploader.prototype.mediafoldersPatched = true;
	}

	patchMediaUploader();

	// Block editor: every upload goes through wp.apiFetch to POST /wp/v2/media.
	if ( window.wp && wp.apiFetch && wp.apiFetch.use ) {
		wp.apiFetch.use( function ( options, next ) {
			const target = String( options.path || options.url || '' );
			const isUpload = 'POST' === String( options.method || '' ).toUpperCase() &&
				/\/wp\/v2\/media\/?(\?|$)/.test( target ) &&
				window.FormData && options.body instanceof window.FormData;

			if ( isUpload && current && ! options.body.has( FIELD ) ) {
				options.body.append( FIELD, current );
			}

			return next( options );
		} );
	}

	function onReady() {
		patchMediaUploader();
		syncSelects();

		// Media > Add New: plupload-handlers.js creates a global "uploader" in its jQuery ready handler.
		addFolderToPlupload( window.uploader );
	}

	if ( window.jQuery ) {
		window.jQuery( onReady );
	} else {
		document.addEventListener( 'DOMContentLoaded', onReady );
	}
	window.addEventListener( 'load', onReady );

	/*
	 * 3. Folder selector inside the media blocks of the block editor, below "Upload" and "Media Library".
	 */
	if ( ! window.wp || ! wp.hooks || ! wp.element || ! data.folders.length ) {
		return;
	}

	const el = wp.element.createElement;

	function FolderSelect() {
		const state = wp.element.useState( current );
		const folder = state[ 0 ];
		const setState = state[ 1 ];

		wp.element.useEffect( function () {
			setState( current );

			return subscribe( setState );
		}, [] );

		const options = [ el( 'option', { key: '', value: '' }, data.labels.default ) ].concat(
			data.folders.map( function ( name ) {
				return el( 'option', { key: name, value: name }, name );
			} )
		);

		return el(
			'div',
			{
				className: 'mediafolders-placeholder-folder',
				style: { flexBasis: '100%', width: '100%', marginTop: '12px' },
			},
			// Inline styles: the editor canvas is an iframe without the admin styles. They follow the
			// look of the WordPress controls next to it (buttons of 40px, 13px text, gray border).
			el(
				'label',
				{ style: { display: 'inline-flex', alignItems: 'center', gap: '8px', maxWidth: '100%', fontSize: '13px' } },
				el( 'span', null, data.labels.folder ),
				el(
					'select',
					{
						className: 'mediafolders-placeholder-select',
						value: folder,
						style: {
							minWidth: '180px',
							maxWidth: '100%',
							height: '40px',
							padding: '0 8px',
							border: '1px solid #949494',
							borderRadius: '2px',
							background: '#fff',
							color: '#1e1e1e',
							fontSize: '13px',
							fontFamily: 'inherit',
						},
						onChange: function ( event ) {
							setFolder( event.target.value );
						},
					},
					options
				)
			)
		);
	}

	wp.hooks.addFilter( 'editor.MediaPlaceholder', 'media-folders-lite/folder-select', function ( MediaPlaceholder ) {
		return function ( props ) {
			if ( props.disableMediaButtons ) {
				return el( MediaPlaceholder, props );
			}

			// Image, Video, Featured Image and Site Logo draw their own placeholder (and ignore children).
			if ( 'function' === typeof props.placeholder ) {
				const render = props.placeholder;

				return el(
					MediaPlaceholder,
					Object.assign( {}, props, {
						placeholder: function ( content ) {
							return render( el( wp.element.Fragment, null, content, el( FolderSelect ) ) );
						},
					} )
				);
			}

			return el(
				MediaPlaceholder,
				Object.assign( {}, props, {
					children: el( wp.element.Fragment, null, props.children, el( FolderSelect ) ),
				} )
			);
		};
	} );
}() );

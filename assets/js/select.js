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
		notify();

		// Remember it for the next time (user preference, any device).
		if ( window.wp && wp.apiFetch ) {
			wp.apiFetch( {
				path: '/wp/v2/users/me',
				method: 'POST',
				data: { meta: { mediafolders_last_folder: folder } },
			} ).catch( function () {} );
		}
	}

	function notify() {
		listeners.slice().forEach( function ( listener ) {
			listener( current );
		} );
	}

	// Options of a select printed by PHP, from the current list (it grows when a folder is created).
	function fillSelect( select ) {
		const doc = select.ownerDocument;
		select.textContent = '';
		[ '' ].concat( data.folders ).forEach( function ( folder ) {
			const option = doc.createElement( 'option' );
			option.value = folder;
			option.textContent = '' === folder ? data.labels.default : folder;
			select.appendChild( option );
		} );
		select.value = current;
	}

	// A folder was created: every selector of the page gets the new list.
	function updateFolders( folders ) {
		if ( ! Array.isArray( folders ) ) {
			return;
		}
		data.folders = folders.slice();
		document.querySelectorAll( SELECT ).forEach( fillSelect );
		notify();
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
						enhanceSelects( node.parentNode || node );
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

	/*
	 * 3. Folder picker: a tree of the folders, with search, shown in place of the plain select.
	 *
	 * The plain select stays in the page and keeps working: the picker only changes the current
	 * folder, like the select does. The select is hidden only once the picker is in the page with
	 * its styles applied; if anything fails, the plain select is still there.
	 */
	const labels = data.labels || {};
	const SEPARATOR = ' \u203A ';
	const ICON_FOLDER = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4.5 6.5h5l1.8 2h8.2v9h-15z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
	const ICON_CHEVRON = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M8 10l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
	const ICON_CHECK = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 12.5l4 4 8-9" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
	const ICON_PLUS = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12 5.5v13M5.5 12h13" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
	const SEARCH_FROM = 8;
	let pickerCount = 0;

	function folderLabel( folder ) {
		return '' === folder ? labels.default : folder.split( '/' ).join( SEPARATOR );
	}

	// Lowercase and without accents, to search "cafe" and find "Café".
	function searchable( text ) {
		return String( text ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
	}

	/*
	 * Turns the list of paths into a tree. The list already holds every parent folder
	 * (mediafolders_get_upload_folders() in PHP), so every node can be chosen.
	 */
	function buildTree( folders ) {
		const root = { children: [], byName: new Map() };

		folders.forEach( function ( folder ) {
			let parent = root;
			let path = '';

			folder.split( '/' ).forEach( function ( name ) {
				path = path ? path + '/' + name : name;

				if ( ! parent.byName.has( name ) ) {
					const node = {
						name: name,
						path: path,
						parent: parent === root ? null : parent,
						children: [],
						byName: new Map(),
					};
					parent.byName.set( name, node );
					parent.children.push( node );
				}

				parent = parent.byName.get( name );
			} );
		} );

		return root.children;
	}

	function findNode( nodes, path ) {
		for ( let i = 0; i < nodes.length; i++ ) {
			if ( nodes[ i ].path === path ) {
				return nodes[ i ];
			}
			const found = findNode( nodes[ i ].children, path );
			if ( found ) {
				return found;
			}
		}

		return null;
	}

	/**
	 * Builds a folder picker inside a container and calls onReady once it can replace the select.
	 *
	 * @param {Element}  host    Empty element that receives the picker.
	 * @param {Function} onReady Called once the picker is shown.
	 * @return {Object|null} Picker with a destroy() method, or null when there is nothing to show.
	 */
	function createPicker( host, onReady ) {
		if ( ! host || ( ! data.folders.length && ! data.canCreate ) ) {
			return null;
		}

		// The editor canvas is an iframe: build and listen in the document of the host.
		const doc = host.ownerDocument;
		const win = doc.defaultView;
		const id = 'mediafolders-picker-' + ( ++pickerCount );
		let tree = buildTree( data.folders );
		let treeFolders = data.folders;
		const defaultNode = { name: labels.default, path: '', parent: null, children: [] };
		const expanded = new Set();
		let open = false;
		let query = '';
		let active = current;
		let destroyed = false;
		let readyTimer = null;

		function make( tag, className, attributes ) {
			const node = doc.createElement( tag );
			if ( className ) {
				node.className = className;
			}
			Object.keys( attributes || {} ).forEach( function ( name ) {
				node.setAttribute( name, attributes[ name ] );
			} );
			return node;
		}

		const root = make( 'div', 'mediafolders-picker' );
		root.hidden = true;

		const toggle = make( 'button', 'mediafolders-picker__toggle', { type: 'button', 'aria-expanded': 'false', 'aria-controls': id + '-panel' } );
		const toggleHint = make( 'span', 'mediafolders-picker__sr' );
		toggleHint.textContent = ( labels.folder || 'Folder' ) + ': ';
		const toggleIcon = make( 'span', 'mediafolders-picker__icon' );
		toggleIcon.innerHTML = ICON_FOLDER;
		const toggleText = make( 'span', 'mediafolders-picker__current' );
		const toggleChevron = make( 'span', 'mediafolders-picker__chevron' );
		toggleChevron.innerHTML = ICON_CHEVRON;
		toggle.append( toggleHint, toggleIcon, toggleText, toggleChevron );

		const panel = make( 'div', 'mediafolders-picker__panel', { id: id + '-panel' } );
		panel.hidden = true;

		let search = null;
		if ( data.folders.length >= SEARCH_FROM ) {
			search = make( 'input', 'mediafolders-picker__search', {
				type: 'search',
				placeholder: labels.search || '',
				'aria-label': labels.search || '',
				'aria-controls': id + '-tree',
				autocomplete: 'off',
				spellcheck: 'false',
			} );
			panel.appendChild( search );
		}

		const list = make( 'ul', 'mediafolders-picker__tree', { id: id + '-tree', role: 'tree', 'aria-label': labels.folders || '' } );
		const empty = make( 'p', 'mediafolders-picker__empty', { role: 'status' } );
		panel.append( list, empty );

		// "New folder": a button at the bottom of the panel that opens a short form in its place.
		let creator = null;
		if ( data.canCreate ) {
			creator = { busy: false };
			creator.footer = make( 'div', 'mediafolders-picker__footer' );
			creator.button = make( 'button', 'mediafolders-picker__new', { type: 'button' } );
			creator.button.innerHTML = ICON_PLUS;
			const newText = make( 'span' );
			newText.textContent = labels.newFolder || '';
			creator.button.appendChild( newText );
			creator.status = make( 'p', 'mediafolders-picker__status', { role: 'status' } );
			creator.footer.append( creator.button, creator.status );

			creator.form = make( 'div', 'mediafolders-picker__form', { role: 'group', 'aria-label': labels.newFolder || '' } );
			creator.form.hidden = true;
			const parentLabel = make( 'label', 'mediafolders-picker__label', { for: id + '-parent' } );
			parentLabel.textContent = labels.inside || '';
			creator.parent = make( 'select', 'mediafolders-picker__field', { id: id + '-parent' } );
			const nameLabel = make( 'label', 'mediafolders-picker__label', { for: id + '-name' } );
			nameLabel.textContent = labels.name || '';
			creator.name = make( 'input', 'mediafolders-picker__field', {
				id: id + '-name',
				type: 'text',
				autocomplete: 'off',
				spellcheck: 'false',
				maxlength: '100',
				'aria-describedby': id + '-preview ' + id + '-error',
			} );
			creator.preview = make( 'p', 'mediafolders-picker__preview', { id: id + '-preview' } );
			creator.error = make( 'p', 'mediafolders-picker__error', { id: id + '-error', role: 'alert' } );
			creator.error.hidden = true;
			const actions = make( 'div', 'mediafolders-picker__actions' );
			creator.cancel = make( 'button', 'mediafolders-picker__button', { type: 'button' } );
			creator.cancel.textContent = labels.cancel || '';
			creator.submit = make( 'button', 'mediafolders-picker__button is-primary', { type: 'button' } );
			creator.submit.textContent = labels.create || '';
			actions.append( creator.cancel, creator.submit );
			creator.form.append( parentLabel, creator.parent, nameLabel, creator.name, creator.preview, creator.error, actions );
			panel.append( creator.footer, creator.form );
		}

		root.append( toggle, panel );

		// The list grows when a folder is created (here or in another selector of the page).
		function refreshTree() {
			if ( treeFolders !== data.folders ) {
				tree = buildTree( data.folders );
				treeFolders = data.folders;
			}
		}

		// Items shown, in order. With a search: the matching folders and their parents, opened.
		function visibleItems() {
			const items = [];
			const q = searchable( query.trim() );
			// "rojas" looks at folder names; "flores/rojas" at the whole path.
			const byPath = q.indexOf( '/' ) !== -1;

			function isMatch( node ) {
				return searchable( byPath ? node.path : node.name ).indexOf( q ) !== -1;
			}

			function matches( node ) {
				return isMatch( node ) || node.children.some( matches );
			}

			function walk( nodes, level ) {
				const shown = q ? nodes.filter( matches ) : nodes;
				shown.forEach( function ( node, index ) {
					const children = q ? node.children.filter( matches ) : node.children;
					const isOpen = !! children.length && ( !! q || expanded.has( node.path ) );
					items.push( { node: node, level: level, position: index + 1, size: shown.length, open: isOpen, match: ! q || isMatch( node ) } );
					if ( isOpen ) {
						walk( children, level + 1 );
					}
				} );
			}

			walk( [ defaultNode ].concat( tree ), 1 );

			return items;
		}

		function render() {
			refreshTree();
			const items = visibleItems();

			if ( ! items.some( function ( item ) {
				return item.node.path === active;
			} ) ) {
				const first = items.find( function ( item ) {
					return item.node.path === current;
				} ) || items[ 0 ];
				active = first ? first.node.path : '';
			}

			list.textContent = '';
			items.forEach( function ( item ) {
				const node = item.node;
				const li = make( 'li', 'mediafolders-picker__item', {
					role: 'treeitem',
					'aria-level': String( item.level ),
					'aria-setsize': String( item.size ),
					'aria-posinset': String( item.position ),
					'aria-selected': node.path === current ? 'true' : 'false',
					tabindex: node.path === active ? '0' : '-1',
					title: node === defaultNode ? node.name : node.path,
				} );
				li.dataset.path = node.path;
				li.style.setProperty( '--mediafolders-level', String( item.level - 1 ) );

				if ( node.children.length ) {
					li.setAttribute( 'aria-expanded', item.open ? 'true' : 'false' );
				}
				if ( node === defaultNode ) {
					li.classList.add( 'is-default' );
				}
				// While searching, a parent shown only to place a match.
				if ( ! item.match ) {
					li.classList.add( 'is-context' );
				}

				const twisty = make( 'span', 'mediafolders-picker__twisty' );
				if ( node.children.length ) {
					twisty.innerHTML = ICON_CHEVRON;
				}
				const icon = make( 'span', 'mediafolders-picker__icon' );
				icon.innerHTML = ICON_FOLDER;
				const name = make( 'span', 'mediafolders-picker__name' );
				name.textContent = node.name;
				li.append( twisty, icon, name );


				const check = make( 'span', 'mediafolders-picker__check' );
				if ( node.path === current ) {
					check.innerHTML = ICON_CHECK;
				}
				li.appendChild( check );
				list.appendChild( li );
			} );

			empty.textContent = items.length ? '' : labels.noResults || '';
			empty.hidden = !! items.length;
		}

		function updateToggle() {
			toggleText.textContent = folderLabel( current );
			toggle.title = folderLabel( current );
		}

		function itemsInList() {
			return Array.prototype.slice.call( list.querySelectorAll( '.mediafolders-picker__item' ) );
		}

		function focusItem( path ) {
			active = path;
			itemsInList().forEach( function ( li ) {
				const isActive = li.dataset.path === path;
				li.tabIndex = isActive ? 0 : -1;
				if ( isActive ) {
					li.focus( { preventScroll: true } );
					scrollIntoList( li );
				}
			} );
		}

		// Scrolls only the list, never the page or the media window around it.
		function scrollIntoList( li ) {
			const top = li.offsetTop - list.offsetTop;
			if ( top < list.scrollTop ) {
				list.scrollTop = top;
			} else if ( top + li.offsetHeight > list.scrollTop + list.clientHeight ) {
				list.scrollTop = top + li.offsetHeight - list.clientHeight;
			}
		}

		function openPanel() {
			if ( open ) {
				return;
			}
			open = true;
			query = '';
			if ( search ) {
				search.value = '';
			}
			refreshTree();
			closeCreator( false );
			if ( creator ) {
				creator.status.textContent = '';
			}
			// Open the branch of the current folder.
			let node = findNode( tree, current );
			for ( node = node && node.parent; node; node = node.parent ) {
				expanded.add( node.path );
			}
			active = current;
			render();
			panel.hidden = false;
			toggle.setAttribute( 'aria-expanded', 'true' );
			root.classList.add( 'is-open' );
			doc.addEventListener( 'mousedown', onOutside, true );
			doc.addEventListener( 'touchstart', onOutside, true );
			win.addEventListener( 'blur', onWindowBlur );

			if ( search ) {
				search.focus( { preventScroll: true } );
				const selected = list.querySelector( '[aria-selected="true"]' );
				if ( selected ) {
					scrollIntoList( selected );
				}
			} else {
				focusItem( active );
			}
		}

		function closePanel( focusToggle ) {
			if ( ! open ) {
				return;
			}
			open = false;
			closeCreator( false );
			panel.hidden = true;
			toggle.setAttribute( 'aria-expanded', 'false' );
			root.classList.remove( 'is-open' );
			doc.removeEventListener( 'mousedown', onOutside, true );
			doc.removeEventListener( 'touchstart', onOutside, true );
			win.removeEventListener( 'blur', onWindowBlur );
			if ( focusToggle ) {
				toggle.focus( { preventScroll: true } );
			}
		}

		function onOutside( event ) {
			if ( ! root.isConnected ) {
				destroy();
			} else if ( ! root.contains( event.target ) ) {
				closePanel( false );
			}
		}

		// A click in the page around the editor canvas (another document) also closes it.
		function onWindowBlur() {
			closePanel( false );
		}

		function choose( node ) {
			setFolder( node.path );
			closePanel( true );
		}

		function nodeOf( li ) {
			return li ? ( '' === li.dataset.path ? defaultNode : findNode( tree, li.dataset.path ) ) : null;
		}

		function setExpanded( node, value ) {
			if ( ! node.children.length || query.trim() ) {
				return;
			}
			if ( value ) {
				expanded.add( node.path );
			} else {
				expanded.delete( node.path );
			}
			render();
			focusItem( node.path );
		}

		function showError( message ) {
			creator.error.textContent = message || '';
			creator.error.hidden = ! message;
		}

		// Preview of the path, and the button enabled only for a name it can create.
		// keepError: leave the message of the server visible.
		function updateCreator( keepError ) {
			const value = creator.name.value;
			const slash = /[\/\\]/.test( value );
			const name = value.trim();
			const parent = creator.parent.value;
			creator.preview.textContent = ( data.uploads || 'uploads' ) + '/' + ( parent ? parent + '/' : '' ) + ( name || '\u2026' );
			if ( slash || true !== keepError ) {
				showError( slash ? labels.noSlash : '' );
			}
			creator.submit.disabled = creator.busy || slash || ! name;
		}

		function openCreator() {
			creator.parent.textContent = '';
			[ '' ].concat( data.folders ).forEach( function ( folder ) {
				const option = make( 'option' );
				option.value = folder;
				option.textContent = '' === folder ? labels.uploadsRoot || '' : folderLabel( folder );
				creator.parent.appendChild( option );
			} );
			// Inside the current folder: creating several levels is "Create" again and again.
			creator.parent.value = current;
			creator.name.value = '';
			creator.status.textContent = '';
			creator.footer.hidden = true;
			creator.form.hidden = false;
			updateCreator();
			creator.name.focus( { preventScroll: true } );
		}

		function closeCreator( focusButton ) {
			if ( ! creator || creator.form.hidden ) {
				return;
			}
			creator.form.hidden = true;
			creator.footer.hidden = false;
			showError( '' );
			if ( focusButton ) {
				creator.button.focus( { preventScroll: true } );
			}
		}

		function submitCreator() {
			updateCreator();
			if ( creator.submit.disabled ) {
				return;
			}
			if ( ! window.wp || ! wp.apiFetch ) {
				showError( labels.createError );
				return;
			}
			creator.busy = true;
			creator.submit.disabled = true;
			creator.submit.textContent = labels.creating || '';

			wp.apiFetch( {
				path: '/media-folders-lite/v1/folders',
				method: 'POST',
				data: { parent: creator.parent.value, name: creator.name.value },
			} ).then( function ( response ) {
				updateFolders( response.folders );
				setFolder( response.folder );
				refreshTree();
				let node = findNode( tree, response.folder );
				for ( node = node && node.parent; node; node = node.parent ) {
					expanded.add( node.path );
				}
				query = '';
				if ( search ) {
					search.value = '';
				}
				active = response.folder;
				closeCreator( false );
				render();
				creator.status.textContent = response.existed ? labels.existed : labels.created;
				creator.button.focus( { preventScroll: true } );
				const selected = list.querySelector( '[aria-selected="true"]' );
				if ( selected ) {
					scrollIntoList( selected );
				}
			} ).catch( function ( error ) {
				showError( ( error && error.message ) || labels.createError );
			} ).then( function () {
				creator.busy = false;
				creator.submit.textContent = labels.create || '';
				if ( ! creator.form.hidden ) {
					updateCreator( true );
				}
			} );
		}

		if ( creator ) {
			creator.button.addEventListener( 'click', openCreator );
			creator.cancel.addEventListener( 'click', function () {
				closeCreator( true );
			} );
			creator.submit.addEventListener( 'click', submitCreator );
			creator.name.addEventListener( 'input', function () {
				updateCreator();
			} );
			creator.parent.addEventListener( 'change', function () {
				updateCreator();
			} );
		}

		toggle.addEventListener( 'click', function () {
			if ( open ) {
				closePanel( true );
			} else {
				openPanel();
			}
		} );

		list.addEventListener( 'click', function ( event ) {
			const li = event.target.closest( '.mediafolders-picker__item' );
			const node = nodeOf( li );
			if ( ! node ) {
				return;
			}
			if ( node.children.length && event.target.closest( '.mediafolders-picker__twisty' ) ) {
				setExpanded( node, ! expanded.has( node.path ) );
				return;
			}
			choose( node );
		} );

		if ( search ) {
			search.addEventListener( 'input', function () {
				query = search.value;
				render();
			} );
		}

		root.addEventListener( 'keydown', function ( event ) {
			if ( 'Tab' === event.key || ! open ) {
				return;
			}

			const rtl = 'rtl' === win.getComputedStyle( root ).direction;
			const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
			const back = rtl ? 'ArrowRight' : 'ArrowLeft';
			const lis = itemsInList();
			const li = event.target.closest && event.target.closest( '.mediafolders-picker__item' );
			const index = lis.indexOf( li );
			const node = nodeOf( li );
			let handled = true;

			if ( 'Escape' === event.key ) {
				if ( creator && ! creator.form.hidden ) {
					closeCreator( true );
				} else if ( event.target === search && search.value ) {
					search.value = '';
					query = '';
					render();
				} else {
					closePanel( true );
				}
			} else if ( creator && event.target === creator.name ) {
				if ( 'Enter' === event.key ) {
					submitCreator();
				} else {
					handled = false;
				}
			} else if ( event.target === search ) {
				if ( 'ArrowDown' === event.key && lis.length ) {
					focusItem( ( lis.find( function ( item ) {
						return item.dataset.path === active;
					} ) || lis[ 0 ] ).dataset.path );
				} else if ( 'Enter' === event.key ) {
					// The first folder that matches the search, not a parent shown around it.
					const first = lis.filter( function ( item ) {
						return ! item.classList.contains( 'is-context' );
					} ).map( nodeOf ).find( Boolean );
					if ( first ) {
						choose( first );
					}
				} else {
					handled = false;
				}
			} else if ( node ) {
				if ( 'ArrowDown' === event.key ) {
					focusItem( lis[ Math.min( index + 1, lis.length - 1 ) ].dataset.path );
				} else if ( 'ArrowUp' === event.key ) {
					if ( 0 === index && search ) {
						search.focus();
					} else {
						focusItem( lis[ Math.max( index - 1, 0 ) ].dataset.path );
					}
				} else if ( 'Home' === event.key ) {
					focusItem( lis[ 0 ].dataset.path );
				} else if ( 'End' === event.key ) {
					focusItem( lis[ lis.length - 1 ].dataset.path );
				} else if ( forward === event.key ) {
					// Closed: open it. Open: go to its first subfolder.
					if ( 'false' === li.getAttribute( 'aria-expanded' ) ) {
						setExpanded( node, true );
					} else if ( 'true' === li.getAttribute( 'aria-expanded' ) && lis[ index + 1 ] ) {
						focusItem( lis[ index + 1 ].dataset.path );
					}
				} else if ( back === event.key ) {
					// Open: close it. Closed: go to its parent folder.
					const level = Number( li.getAttribute( 'aria-level' ) );
					if ( 'true' === li.getAttribute( 'aria-expanded' ) && ! query.trim() ) {
						setExpanded( node, false );
					} else if ( level > 1 ) {
						for ( let i = index - 1; i >= 0; i-- ) {
							if ( Number( lis[ i ].getAttribute( 'aria-level' ) ) < level ) {
								focusItem( lis[ i ].dataset.path );
								break;
							}
						}
					}
				} else if ( 'Enter' === event.key || ' ' === event.key ) {
					choose( node );
				} else {
					handled = false;
				}
			} else {
				handled = false;
			}

			if ( handled ) {
				event.preventDefault();
			}
			// Keys used inside the picker must not reach the block editor (moving between blocks)
			// or the media window (Escape closes it).
			event.stopPropagation();
		} );

		// Leaving the picker with the keyboard closes it.
		root.addEventListener( 'focusout', function ( event ) {
			if ( event.relatedTarget && ! root.contains( event.relatedTarget ) ) {
				closePanel( false );
			}
		} );

		const unsubscribe = subscribe( function () {
			if ( ! root.isConnected && ! root.hidden ) {
				destroy();
				return;
			}
			updateToggle();
			if ( open ) {
				render();
			}
		} );

		function destroy() {
			if ( destroyed ) {
				return;
			}
			destroyed = true;
			closePanel( false );
			unsubscribe();
			win.clearInterval( readyTimer );
			if ( root.parentNode ) {
				root.parentNode.removeChild( root );
			}
		}

		updateToggle();
		host.appendChild( root );

		// Show the picker only once its styles are applied (inside the editor canvas they may arrive later).
		let tries = 0;
		function styled() {
			return '1' === win.getComputedStyle( root ).getPropertyValue( '--mediafolders-picker' ).trim();
		}
		function reveal() {
			if ( destroyed ) {
				return true;
			}
			if ( styled() ) {
				win.clearInterval( readyTimer );
				root.hidden = false;
				onReady();
				return true;
			}
			if ( ++tries > 100 ) {
				// No styles after 10 seconds: keep the plain select.
				destroy();
				return true;
			}
			return false;
		}
		if ( ! reveal() ) {
			readyTimer = win.setInterval( reveal, 100 );
		}

		return { destroy: destroy };
	}

	// Selectors printed by PHP: a picker after each one; the select is hidden once the picker is shown.
	function enhanceSelects( root ) {
		( root || document ).querySelectorAll( SELECT ).forEach( function ( select ) {
			if ( select.dataset.mediafoldersPicker ) {
				return;
			}
			select.dataset.mediafoldersPicker = '1';
			// A select drawn later by the media window comes from the list of page load.
			fillSelect( select );
			const host = select.ownerDocument.createElement( 'div' );
			host.className = 'mediafolders-picker-host';
			select.parentNode.insertBefore( host, select.nextSibling );
			createPicker( host, function () {
				select.hidden = true;
			} );
		} );
	}

	function onReady() {
		patchMediaUploader();
		syncSelects();
		enhanceSelects();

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
	 * 4. Folder selector inside the media blocks of the block editor, below "Upload" and "Media Library".
	 */
	if ( ! window.wp || ! wp.hooks || ! wp.element || ( ! data.folders.length && ! data.canCreate ) ) {
		return;
	}

	const el = wp.element.createElement;

	function FolderSelect() {
		const state = wp.element.useState( current );
		const folder = state[ 0 ];
		const setState = state[ 1 ];
		const pickerState = wp.element.useState( false );
		const hasPicker = pickerState[ 0 ];
		const setHasPicker = pickerState[ 1 ];
		const host = wp.element.useRef( null );
		// Draws the plain select again when the list grows (a folder was created).
		const versionState = wp.element.useState( 0 );
		const setVersion = versionState[ 1 ];

		wp.element.useEffect( function () {
			setState( current );

			return subscribe( function ( value ) {
				setState( value );
				setVersion( function ( version ) {
					return version + 1;
				} );
			} );
		}, [] );

		// The picker lives in its own element, which React leaves empty.
		wp.element.useEffect( function () {
			const picker = createPicker( host.current, function () {
				setHasPicker( true );
			} );

			return function () {
				if ( picker ) {
					picker.destroy();
				}
			};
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
				'div',
				{ style: { display: 'inline-flex', alignItems: 'flex-start', gap: '8px', maxWidth: '100%', fontSize: '13px' } },
				el( 'span', { 'aria-hidden': 'true', style: { lineHeight: '40px', whiteSpace: 'nowrap' } }, data.labels.folder ),
				// Plain select: shown until the picker is ready, and kept if the picker cannot load.
				el(
					'select',
					{
						className: 'mediafolders-placeholder-select',
						value: folder,
						hidden: hasPicker,
						'aria-label': data.labels.folder,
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
				),
				el( 'div', { ref: host, className: 'mediafolders-picker-host' } )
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

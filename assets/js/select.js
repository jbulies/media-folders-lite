window.addEventListener( 'load', function() {
	var popup = document.querySelector( '.mediafolders-popup' );

	// The pop up is only printed in the post editor (not in the site or widgets editor).
	if ( ! popup || ! window.wp || ! wp.plugins ) {
		return;
	}

	var registerPlugin = wp.plugins.registerPlugin;
	// wp.editor since WordPress 6.6; wp.editPost for older versions.
	var PluginDocumentSettingPanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var Button = wp.components.Button;
	var el = wp.element.createElement;

	if ( ! PluginDocumentSettingPanel ) {
		return;
	}

	var MediaFolders = Object.assign( {
		textContent: 'Select the folder where you want to save the images or files that you upload to this post.',
		textButton: 'Select Folder',
	}, window.MediaFolders );

	function onButtonClick() {
		popup.classList.add( 'open' );
	}

	function closePopup() {
		popup.classList.remove( 'open' );
	}

	// Create elements for panel on sidebar
	function MediaFoldersDocumentSetting() {
		return el(
			PluginDocumentSettingPanel,
			{
				name: 'media-folders-lite',
				title: 'Media Folders Lite',
				icon: 'open-folder',
				initialOpen: true,
			},
			MediaFolders.textContent,
			el(
				Button,
				{
					variant: 'secondary',
					className: 'mediafolders-panel-button',
					onClick: onButtonClick,
				},
				MediaFolders.textButton
			)
		);
	}

	registerPlugin( 'media-folders-lite', {
		render: MediaFoldersDocumentSetting,
	} );

	// Close the pop up by clicking on the X or Done!
	var btnClosePopup1 = popup.querySelector( '.mediafolders-popup-close' );
	var btnClosePopup2 = popup.querySelector( '.mediafolders-popup-button > button' );
	if ( btnClosePopup1 ) {
		btnClosePopup1.addEventListener( 'click', closePopup );
	}
	if ( btnClosePopup2 ) {
		btnClosePopup2.addEventListener( 'click', closePopup );
	}
} );

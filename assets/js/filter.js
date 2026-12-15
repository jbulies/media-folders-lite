/* global MediaLibraryTaxonomyFilterData, _ */
( function () {
	const filter = {
		initialize: function () {
			this.setupFilter();
		},
		createFilter: function ( item, slug ) {
			return wp.media.view.AttachmentFilters.extend( {
				id: 'media-attachment-taxonomy-filter-' + slug,

				createFilters: function () {
					let filters = {};
					// The options from wp_localize_script(), already in tree order with their indent.
					_.each( item.data || [], function ( option, index ) {
						filters[index] = {
							// Inserted as HTML by WordPress: filter.php sends it escaped.
							text: option.text,
							props: {
								// Key needs to be the WP_Query var for the taxonomy.
								[slug]: option.value
							},
							priority: 20 + index
						};
					} );
					filters.all = {
						text: item.label,
						props: {
							// Key needs to be the WP_Query var for the taxonomy.
							[slug]: ''
						},
						priority: 10
					};
					this.filters = filters;
				}
			} );
		},
		setupFilter: function () {
			/**
			 * Create a new instance of array we later will instantiate
			 */
			const filterList = {};
			for ( const slug in MediaLibraryTaxonomyFilterData.filter ) {
				const key = slug.charAt( 0 ).toUpperCase() + slug.slice( 1 );
				const Filter = this.createFilter( MediaLibraryTaxonomyFilterData.filter[slug], slug );
				Filter.filterLabel = MediaLibraryTaxonomyFilterData.filter[slug].filterLabel;
				Filter.selectId = 'media-attachment-taxonomy-filter-' + slug;
				filterList[`MediaLibraryFilter${key}`] = Filter;
			}
			/**
			 * Extend and override wp.media.view.AttachmentsBrowser to include our new filter
			 */
			let AttachmentsBrowser = wp.media.view.AttachmentsBrowser;
			wp.media.view.AttachmentsBrowser = wp.media.view.AttachmentsBrowser.extend( {
				createToolbar: function () {
					// Make sure to load the original toolbar.
					AttachmentsBrowser.prototype.createToolbar.call( this );
					// style.css places the folder filter according to the filter bar of this WordPress version.
					this.$el.addClass( MediaLibraryTaxonomyFilterData.legacyToolbar ? 'mediafolders-legacy-toolbar' : 'mediafolders-has-filter' );
					// Setup our filters from array.
					for ( const key in filterList ) {
						// A <select> needs a label, like the WordPress filters (visible since WordPress 7.0).
						this.toolbar.set( key + 'Label', new wp.media.view.Label( {
							value: filterList[key].filterLabel,
							attributes: {
								for: filterList[key].selectId
							},
							priority: -74
						} ).render() );
						this.toolbar.set( key, new filterList[key]( {
							controller: this.controller,
							model: this.collection.props,
							priority: -73
						} ).render() );
					}
				}
			} );
		}
	};

	filter.initialize();
} )();
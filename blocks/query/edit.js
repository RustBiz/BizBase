/**
 * Editor UI for the Query block.
 */
( function ( wp, bb ) {
	'use strict';

	var h = bb.h;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	var c = wp.components;

	var TEMPLATE = [
		[ 'bizbase/image', { src: '{{featured_image}}', url: '{{post_permalink}}', styles: { base: { marginBottom: '16' } }, imageStyles: { base: { aspectRatio: '3/2', objectFit: 'cover', width: '100%' } } } ],
		[ 'bizbase/headline', { tagName: 'h3', content: '{{post_title}}', url: '{{post_permalink}}' } ],
		[ 'bizbase/text', { content: '{{post_excerpt trim:24}}' } ],
	];

	/**
	 * Which posts to list.
	 */
	function PostFields( props ) {
		var a = props.attributes;
		var set = bb.setter( props );

		return h( wp.element.Fragment, null,
			h( bb.SettingsPanel, { title: __( 'Which posts', 'bizbase' ), initialOpen: false },
				h( bb.Select, { label: __( 'Content type', 'bizbase' ), value: a.postType, options: bb.data.postTypes.concat( [ { value: 'any', label: __( 'Any', 'bizbase' ) } ] ), onChange: set( 'postType' ) } ),
				h( bb.RemotePicker, { label: __( 'With these terms', 'bizbase' ), kind: 'term', value: a.terms, onChange: set( 'terms' ) } ),
				h( bb.RemotePicker, { label: __( 'Without these terms', 'bizbase' ), kind: 'term', value: a.excludeTerms, onChange: set( 'excludeTerms' ) } ),
				h( bb.RemotePicker, { label: __( 'Only these posts', 'bizbase' ), kind: 'post', value: a.include, onChange: set( 'include' ) } ),
				h( bb.RemotePicker, { label: __( 'Leave out these posts', 'bizbase' ), kind: 'post', value: a.exclude, onChange: set( 'exclude' ) } ),
				h( bb.Toggle, { label: __( 'Leave out the post being viewed', 'bizbase' ), checked: a.excludeCurrent, onChange: set( 'excludeCurrent' ) } ),
				h( bb.Select, { label: __( 'Related: shares terms with the post being viewed', 'bizbase' ), value: a.relatedTaxonomy, options: bb.data.taxonomies, empty: __( 'Off', 'bizbase' ), onChange: set( 'relatedTaxonomy' ) } ),
				h( bb.Select, {
					label: __( 'Sticky posts', 'bizbase' ),
					value: a.sticky,
					options: [
						{ value: 'ignore', label: __( 'Treat like other posts', 'bizbase' ) },
						{ value: 'first', label: __( 'Show first', 'bizbase' ) },
						{ value: 'only', label: __( 'Only sticky posts', 'bizbase' ) },
						{ value: 'exclude', label: __( 'Leave out', 'bizbase' ) },
					],
					onChange: set( 'sticky' ),
				} ),
				h( bb.Text, { label: __( 'Author', 'bizbase' ), help: __( 'Author IDs, or "current" for the author of the post being viewed.', 'bizbase' ), value: a.author, onChange: set( 'author' ) } ),
				h( bb.Text, { label: __( 'Pages under', 'bizbase' ), help: __( 'A page ID, or "current" for the page being viewed.', 'bizbase' ), value: a.childrenOf, onChange: set( 'childrenOf' ) } )
			),
			h( MetaRules, props )
		);
	}

	/**
	 * Filter by custom field.
	 */
	function MetaRules( props ) {
		var rows = props.attributes.metaRules || [];
		var set = bb.setter( props )( 'metaRules' );

		function change( index, changes ) {
			set( rows.map( function ( row, i ) {
				return i === index ? Object.assign( {}, row, changes ) : row;
			} ) );
		}

		return h( bb.SettingsPanel, { title: __( 'Filter by custom field', 'bizbase' ) + ( rows.length ? ' \u2022' : '' ), initialOpen: false },
			rows.map( function ( row, index ) {
				function on( key ) {
					return function ( value ) {
						var next = {};
						next[ key ] = value;
						change( index, next );
					};
				}

				return h( 'div', { key: index, className: 'bizbase-rule' },
					h( bb.Text, { label: __( 'Field name', 'bizbase' ), value: row.key, onChange: on( 'key' ) } ),
					h( bb.Select, { label: __( 'Comparison', 'bizbase' ), value: row.compare, options: [ '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'EXISTS', 'NOT EXISTS' ], onChange: on( 'compare' ) } ),
					( row.compare || '' ).indexOf( 'EXISTS' ) === -1 && h( bb.DynamicText, { label: __( 'Value', 'bizbase' ), value: row.value, onChange: on( 'value' ) } ),
					h( bb.Select, { label: __( 'Compare as', 'bizbase' ), value: row.type, options: [ { value: 'CHAR', label: __( 'Text', 'bizbase' ) }, { value: 'NUMERIC', label: __( 'Number', 'bizbase' ) }, { value: 'DATE', label: __( 'Date', 'bizbase' ) }, { value: 'DATETIME', label: __( 'Date and time', 'bizbase' ) } ], onChange: on( 'type' ) } ),
					h( c.Button, {
						variant: 'link',
						isDestructive: true,
						onClick: function () {
							set( rows.filter( function ( item, i ) {
								return i !== index;
							} ) );
						},
					}, __( 'Remove filter', 'bizbase' ) )
				);
			} ),
			h( c.Button, {
				variant: 'secondary',
				onClick: function () {
					set( rows.concat( [ { key: '', compare: '=', value: '', type: 'CHAR' } ] ) );
				},
			}, __( 'Add filter', 'bizbase' ) )
		);
	}

	function QueryPanels( props ) {
		var a = props.attributes;
		var set = bb.setter( props );
		var orderOptions = a.source === 'terms' ? [
			{ value: 'name', label: __( 'Name', 'bizbase' ) },
			{ value: 'count', label: __( 'Number of posts', 'bizbase' ) },
		] : [
			{ value: 'date', label: __( 'Published date', 'bizbase' ) },
			{ value: 'modified', label: __( 'Updated date', 'bizbase' ) },
			{ value: 'title', label: __( 'Title', 'bizbase' ) },
			{ value: 'menu_order', label: __( 'Page order', 'bizbase' ) },
			{ value: 'rand', label: __( 'Random', 'bizbase' ) },
			{ value: 'comment_count', label: __( 'Number of comments', 'bizbase' ) },
			{ value: 'post__in', label: __( 'Order of "Only these posts"', 'bizbase' ) },
			{ value: 'meta_value', label: __( 'Custom field, as text', 'bizbase' ) },
			{ value: 'meta_value_num', label: __( 'Custom field, as a number', 'bizbase' ) },
		];

		return h( wp.element.Fragment, null,
			h( bb.SettingsPanel, { title: __( 'Query', 'bizbase' ) },
				h( bb.Select, {
					label: __( 'Repeat for', 'bizbase' ),
					value: a.source,
					options: [
						{ value: 'posts', label: __( 'Posts', 'bizbase' ) },
						{ value: 'current', label: __( 'Current page (blog, archive or search)', 'bizbase' ) },
						{ value: 'terms', label: __( 'Terms, such as categories', 'bizbase' ) },
						{ value: 'repeater', label: __( 'ACF repeater rows', 'bizbase' ) },
					],
					onChange: set( 'source' ),
				} ),
				a.source === 'terms' && h( bb.Select, { label: __( 'Taxonomy', 'bizbase' ), value: a.taxonomy, options: bb.data.taxonomies, onChange: set( 'taxonomy' ) } ),
				a.source === 'terms' && h( bb.Toggle, { label: __( 'Only terms of the post being viewed', 'bizbase' ), checked: a.termsOfPost, onChange: set( 'termsOfPost' ) } ),
				a.source === 'terms' && h( bb.Toggle, { label: __( 'Leave out empty terms', 'bizbase' ), checked: a.hideEmpty, onChange: set( 'hideEmpty' ) } ),
				a.source === 'repeater' && h( bb.Text, { label: __( 'Repeater field name', 'bizbase' ), help: __( 'Also works with gallery, relationship and flexible content fields. Show sub-fields with {{loop_item key:name}}.', 'bizbase' ), value: a.repeaterKey, onChange: set( 'repeaterKey' ) } ),
				a.source === 'repeater' && h( bb.Select, {
					label: __( 'Field is on', 'bizbase' ),
					value: a.repeaterFrom,
					options: [
						{ value: 'post', label: __( 'The post, or the row around this one', 'bizbase' ) },
						{ value: 'option', label: __( 'An options page', 'bizbase' ) },
						{ value: 'term', label: __( 'The term', 'bizbase' ) },
						{ value: 'author', label: __( 'The author', 'bizbase' ) },
						{ value: 'user', label: __( 'The logged-in visitor', 'bizbase' ) },
					],
					onChange: set( 'repeaterFrom' ),
				} ),
				a.source === 'repeater' && ! bb.data.hasAcf && h( c.Notice, { status: 'info', isDismissible: false }, __( 'ACF is not active. Only lists saved in plain post meta will work.', 'bizbase' ) ),
				a.source !== 'current' && h( bb.NumberInput, { label: __( 'How many (0 for all)', 'bizbase' ), min: 0, value: a.perPage, onChange: function ( value ) {
					props.setAttributes( { perPage: value || 0 } );
				} } ),
				a.source !== 'current' && h( bb.NumberInput, { label: __( 'Skip the first', 'bizbase' ), min: 0, value: a.offset, onChange: function ( value ) {
					props.setAttributes( { offset: value || 0 } );
				} } ),
				( a.source === 'posts' || a.source === 'terms' ) && h( bb.Select, { label: __( 'Order by', 'bizbase' ), value: a.orderby, options: orderOptions, onChange: set( 'orderby' ) } ),
				a.source === 'posts' && a.orderby.indexOf( 'meta_value' ) === 0 && h( bb.Text, { label: __( 'Field to order by', 'bizbase' ), value: a.metaKey, onChange: set( 'metaKey' ) } ),
				( a.source === 'posts' || a.source === 'terms' ) && h( bb.Select, { label: __( 'Order', 'bizbase' ), value: a.order, options: [ { value: 'desc', label: __( 'Newest, highest or Z first', 'bizbase' ) }, { value: 'asc', label: __( 'Oldest, lowest or A first', 'bizbase' ) } ], onChange: set( 'order' ) } )
			),
			a.source === 'posts' && h( PostFields, props ),
			h( bb.SettingsPanel, { title: __( 'Layout', 'bizbase' ), initialOpen: false },
				h( bb.ColumnFields, props ),
				h( bb.Toggle, { label: __( 'Masonry', 'bizbase' ), checked: a.masonry, onChange: set( 'masonry' ) } ),
				h( bb.Select, { label: __( 'HTML tag of each item', 'bizbase' ), value: a.itemTag, options: [ 'div', 'article', 'li', 'section' ], onChange: set( 'itemTag' ) } )
			),
			h( bb.SettingsPanel, { title: __( 'More items', 'bizbase' ), initialOpen: false },
				h( bb.Select, {
					label: __( 'Pages', 'bizbase' ),
					value: a.pagination,
					options: [
						{ value: 'none', label: __( 'None', 'bizbase' ) },
						{ value: 'numbers', label: __( 'Page numbers', 'bizbase' ) },
						{ value: 'button', label: __( 'Load more button', 'bizbase' ) },
						{ value: 'infinite', label: __( 'Infinite scroll', 'bizbase' ) },
					],
					onChange: set( 'pagination' ),
				} ),
				a.pagination === 'button' && h( bb.Text, { label: __( 'Button text', 'bizbase' ), placeholder: __( 'Load more', 'bizbase' ), value: a.moreLabel, onChange: set( 'moreLabel' ) } ),
				h( bb.Text, { label: __( 'Text when nothing is found', 'bizbase' ), help: __( 'Leave empty to hide the block.', 'bizbase' ), value: a.emptyText, onChange: set( 'emptyText' ) } )
			)
		);
	}

	bb.registerBlock( 'bizbase/query', {
		icon: 'update',
		edit: function ( props ) {
			var inner = be.useInnerBlocksProps( { className: 'bb-query__item' }, { template: TEMPLATE } );

			return h( wp.element.Fragment, null,
				h( QueryPanels, props ),
				h( 'div', be.useBlockProps( { className: 'bb-query' } ),
					h( 'p', { className: 'bb-query__note' }, __( 'Query: this layout repeats for each result on the site.', 'bizbase' ) ),
					h( 'div', { className: 'bb-query__items', style: bb.columnStyle( props.attributes ) }, h( 'div', inner ) )
				)
			);
		},
		save: function () {
			return h( be.InnerBlocks.Content );
		},
	} );
}( window.wp, window.bizbase ) );

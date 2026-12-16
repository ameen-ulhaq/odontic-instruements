/**
 * Editor-only placeholders for the theme's server-rendered blocks.
 * The blocks are registered in PHP (block.json + render.php). Without a client-side
 * registration the editor says "Your site doesn't include support for this block".
 * save() returns null, so saved markup is the unchanged self-closing comment and
 * there is no "attempt recovery" prompt. The front end output is not touched.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var blocks = {
		'odontic/mega-menu': [ 'Category mega menu', 'Built from the product categories (Products > Categories). Shown on desktop.' ],
		'odontic/mobile-menu': [ 'Mobile category menu', 'Hamburger and category drawer. Shown on mobile.' ],
		'odontic/on-sale-filter': [ 'On Sale filter', 'Toggle that limits the shop to products on sale.' ],
		'odontic/category-tree': [ 'Category tree filter', 'Shop category filter, built from the product categories.' ],
		'odontic/category-directory': [ 'Category directory', 'All categories and subcategories.' ],
		'odontic/rating-summary': [ 'Rating summary', 'Average rating and review count.' ],
		'odontic/policy-toc': [ 'Table of contents', 'Built from the headings of this page.' ],
		'odontic/product-page': [ 'Product page', 'Gallery, buy box, tabs, reviews and related products. Edit the product itself under Products.' ]
	};
	Object.keys( blocks ).forEach( function ( name ) {
		var info = blocks[ name ];
		wp.blocks.registerBlockType( name, {
			edit: function () {
				return el( 'div', useBlockProps( { className: 'odt-ed-ph' } ),
					el( 'strong', null, info[ 0 ] ),
					el( 'span', null, info[ 1 ] )
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
} )( window.wp );

<?php
/**
 * Title: Shop archive
 * Slug: odontic/shop
 * Inserter: no
 */
?>
<!-- wp:group {"className":"odt-sec odt-shop__head","layout":{"type":"default"}} -->
<div class="wp-block-group odt-sec odt-shop__head"><!-- wp:woocommerce/breadcrumbs /-->

<!-- wp:query-title {"type":"archive","showPrefix":false,"className":"odt-shop__title","fontSize":"xx-large"} /-->

<?php if ( is_shop() || is_search() ) : ?>
<!-- wp:paragraph {"className":"odt-shop__sub"} -->
<p class="odt-shop__sub">Dental, surgical, veterinary, medical and beauty instruments.</p>
<!-- /wp:paragraph -->

<?php else : ?>
<!-- wp:term-description {"className":"odt-shop__sub"} /-->
<?php endif; ?></div>
<!-- /wp:group -->

<!-- wp:group {"className":"odt-sec odt-shop__layout","layout":{"type":"default"}} -->
<div class="wp-block-group odt-sec odt-shop__layout"><!-- wp:group {"className":"odt-shop__side","layout":{"type":"default"}} -->
<div class="wp-block-group odt-shop__side"><!-- wp:woocommerce/product-filters {"overlayMode":"mobile"} -->
<div class="wp-block-woocommerce-product-filters wc-block-product-filters"><!-- wp:odontic/on-sale-filter /-->

<!-- wp:odontic/category-tree /-->

<!-- wp:woocommerce/product-filter-price {"className":"odt-filter odt-filter\u002d\u002dprice"} -->
<div class="wp-block-woocommerce-product-filter-price odt-filter odt-filter--price"><!-- wp:heading {"level":3,"className":"odt-filter__h"} -->
<h3 class="wp-block-heading odt-filter__h">Price</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-price-slider -->
<div class="wp-block-woocommerce-product-filter-price-slider wc-block-product-filter-price-slider"></div>
<!-- /wp:woocommerce/product-filter-price-slider --></div>
<!-- /wp:woocommerce/product-filter-price -->

<!-- wp:woocommerce/product-filter-taxonomy {"taxonomy":"odt_type","showCounts":true,"sortOrder":"name-asc","className":"odt-filter odt-filter\u002d\u002dtype"} -->
<div class="wp-block-woocommerce-product-filter-taxonomy odt-filter odt-filter--type"><!-- wp:heading {"level":3,"className":"odt-filter__h"} -->
<h3 class="wp-block-heading odt-filter__h">Product Type</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-taxonomy -->

<!-- wp:woocommerce/product-filter-taxonomy {"taxonomy":"odt_highlight","showCounts":true,"sortOrder":"name-asc","className":"odt-filter odt-filter\u002d\u002dhl"} -->
<div class="wp-block-woocommerce-product-filter-taxonomy odt-filter odt-filter--hl"><!-- wp:heading {"level":3,"className":"odt-filter__h"} -->
<h3 class="wp-block-heading odt-filter__h">Product Highlights</h3>
<!-- /wp:heading -->

<!-- wp:woocommerce/product-filter-checkbox-list -->
<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
<!-- /wp:woocommerce/product-filter-checkbox-list --></div>
<!-- /wp:woocommerce/product-filter-taxonomy -->

<!-- wp:woocommerce/product-filter-active {"className":"odt-filter odt-filter\u002d\u002dclear"} -->
<div class="wp-block-woocommerce-product-filter-active odt-filter odt-filter--clear"><!-- wp:woocommerce/product-filter-clear-button {"lock":{"remove":true},"className":"wp-block-woocommerce-product-filter-clear-button wc-block-product-filter-clear-button is-style-outline"} -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button">Clear all filters</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:woocommerce/product-filter-clear-button --></div>
<!-- /wp:woocommerce/product-filter-active --></div>
<!-- /wp:woocommerce/product-filters --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"odt-shop__main","layout":{"type":"default"}} -->
<div class="wp-block-group odt-shop__main"><!-- wp:woocommerce/product-collection {"queryId":21,"query":{"perPage":12,"pages":0,"offset":0,"postType":"product","order":"desc","orderBy":"date","search":"","exclude":[],"inherit":true,"taxQuery":{},"isProductCollectionBlock":true,"woocommerceOnSale":false,"woocommerceStockStatus":["instock","outofstock","onbackorder"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":true,"relatedBy":{"categories":true,"tags":true}},"tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"dimensions":{"widthType":"fill"},"queryContextIncludes":["collection"],"className":"odt-shopgrid"} -->
<div class="wp-block-woocommerce-product-collection odt-shopgrid"><!-- wp:woocommerce/product-results-count /-->

<!-- wp:woocommerce/catalog-sorting /-->

<!-- wp:woocommerce/product-template -->
<?php echo odontic_card_markup(); // phpcs:ignore ?>
<!-- /wp:woocommerce/product-template -->

<!-- wp:woocommerce/product-collection-no-results -->
<!-- wp:group {"className":"odt-empty","layout":{"type":"default"}} -->
<div class="wp-block-group odt-empty"><!-- wp:heading {"textAlign":"center","level":2,"className":"odt-empty__title"} -->
<h2 class="wp-block-heading has-text-align-center odt-empty__title">No products found</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","className":"odt-empty__text"} -->
<p class="has-text-align-center odt-empty__text">Try removing a filter or browse all products.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"odt-empty__btns","layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons odt-empty__btns"><!-- wp:button {"className":"is-style-outline odt-empty__clear"} -->
<div class="wp-block-button is-style-outline odt-empty__clear"><a class="wp-block-button__link wp-element-button" href="/shop/">Clear all filters</a></div>
<!-- /wp:button -->

<!-- wp:button {"backgroundColor":"green","textColor":"white","className":"odt-empty__all"} -->
<div class="wp-block-button odt-empty__all"><a class="wp-block-button__link has-white-color has-green-background-color has-text-color has-background wp-element-button" href="/shop/">All products</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- /wp:woocommerce/product-collection-no-results -->

<!-- wp:query-pagination {"className":"odt-pager","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:query-pagination-previous {"label":"Prev"} /-->

<!-- wp:query-pagination-numbers /-->

<!-- wp:query-pagination-next {"label":"Next"} /-->
<!-- /wp:query-pagination --></div>
<!-- /wp:woocommerce/product-collection --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"anchor":"wholesale","className":"odt-sec odt-wholesale-wrap","layout":{"type":"default"}} -->
<div id="wholesale" class="wp-block-group odt-sec odt-wholesale-wrap"><!-- wp:group {"className":"odt-wholesale","layout":{"type":"default"}} -->
<div class="wp-block-group odt-wholesale"><!-- wp:group {"className":"odt-wholesale__intro","layout":{"type":"default"}} -->
<div class="wp-block-group odt-wholesale__intro"><!-- wp:paragraph {"className":"odt-wholesale__eyebrow"} -->
<p class="odt-wholesale__eyebrow">Wholesale</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"odt-wholesale__title"} -->
<h2 class="wp-block-heading odt-wholesale__title">Buying in bulk? Wholesale enquiries</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"odt-wholesale__text"} -->
<p class="odt-wholesale__text">Clinics, hospitals, salons and distributors can send us their requirements and we will get back with wholesale options.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"odt-wholesale__list"} -->
<ul class="wp-block-list odt-wholesale__list"><!-- wp:list-item -->
<li>Volume pricing on bulk orders</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Mixed-category orders accepted</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Worldwide shipping</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->

<!-- wp:details {"summary":"Send an enquiry","className":"odt-wholesale__form"} -->
<details class="wp-block-details odt-wholesale__form"><summary>Send an enquiry</summary><!-- wp:fluentfom/guten-block {"formId":"3"} /-->

<!-- wp:paragraph {"className":"odt-wholesale__note"} -->
<p class="odt-wholesale__note">We usually reply within one business day.</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
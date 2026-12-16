# Page map: design board → WordPress template

| Board (desktop / mobile) | Template | Native blocks | Custom / notes |
|---|---|---|---|
| Home / HomeMobile | `front-page.html` + patterns | Cover, Columns, Group, Query Loop / Product Collection, Button, Image | Category circles (term image + name), subcategory text line under each row heading (term meta or menu), horizontal snap rows on mobile (CSS) |
| Header / MenuMobile, MenuMobileDental | `parts/header.html` | Site Logo, Search, Navigation, Mini-Cart, Account link | **Mega menu** (image tiles per subcategory) and mobile drill-down menu, currency switcher |
| Footer | `parts/footer.html` | Group, Navigation, Image, Newsletter signup (Fluent Forms block, form ID 7) | Payment icon row (static pattern) |
| Shop / ShopMobile, FiltersMobile | `archive-product.html` (+ taxonomy) | Product Collection, Product Filters (On Sale, Category, Price), Product Filter: Attribute, Sort, Pagination, Breadcrumbs | Filters must be exactly: **On Sale toggle, Category, Price, Product Type (Single Piece / Set / Wholesale Available), Product Highlights (Best Sellers / New Arrivals)**. Product Type + Highlights = product tags or a taxonomy; Wholesale Available = custom field. Wholesale enquiry panel = form plugin or custom block. Mobile filters open as a full-screen sheet |
| Categories / CategoriesMobile | page template `page-categories.html` | Query Loop over `product_cat` terms, Heading, Image, Group | Parent → child term listing with thumbnails and short descriptions (term description) |
| Product / ProductMobile | `single-product.html` | Product Image Gallery, Title, Rating, Price, Short Description, Add to Cart, Stock, Product Details (tabs), Reviews, Related Products, Breadcrumbs | Option pills (swatches plugin or small block), "Save %" pill, rating-bars summary, wholesale quote box, trust cards + payment icons (static pattern), mobile sticky Add to cart bar |
| About / AboutMobile | `page-about.html` | Cover, Columns, Group, Image, Button | Stats row (Group); all copy is editable placeholder |
| Contact / ContactMobile | `page-contact.html` | Group, Columns, Heading, Paragraph | Contact form (form plugin styled to match), map embed |
| Privacy, Terms, ShippingReturns / *Mobile | `page.html` with sidebar-TOC variant | Heading, Paragraph, Table, Group | Sticky contents list (anchor links), shipping rates table, 4-step returns pattern |
| Cart / CartMobile | `page-cart.html` | WooCommerce Cart block | Style to match; wholesale note pattern |
| Checkout / CheckoutMobile | `page-checkout.html` | WooCommerce Checkout block (Stripe + PayPal) | Style to match; collapsible order summary on mobile is native |
| Account, AccountLogin / *Mobile | `page-my-account.html` | My Account (WooCommerce) | Account nav styled as pills on mobile |

## Custom parts (the only custom code)
1. Mega menu + mobile drill-down menu
2. Category thumbnail / term image support
3. Subcategory line under Home row headings
4. Currency switcher in the top bar (plugin + styling)
5. Wholesale: enquiry form, product quote box, "Wholesale Available" product field
6. Product page: option pills, rating bars, Save % pill
7. Mobile sticky Add to cart bar

## Not designed (use WooCommerce defaults, restyle with tokens)
Order received (thank you) page, order detail inside My Account, password reset, 404, search results.


## Batch C additions
- **Product card (all grids):** `inc/card.php` + `/* card v2 */` in `style.css`. Used by Shop, Home (5 rows), product category archives, search. Related products on the Product page share the class.
- **Categories (`/categories/`):** board is a directory (chips + subcategory tiles), not a product grid. Built with `odontic/category-directory`.
- **Shop sidebar:** `odontic/on-sale-filter`, `odontic/category-tree`, WooCommerce price / Product Type / Product Highlights, Clear all.
- **Data fields:** `_odt_multibuy_max_pct`, `_odt_best_seller_force`, terms `odt_highlight: new-arrival, best-seller`, `odt_type: single-piece, set, wholesale-available`.

## Product (single product)
Template `single-product.html` -> block `odontic/product-page`: breadcrumb, gallery + buy box (instrument listbox, multi-buy rows, qty, AJAX add to cart, trust, quote box), About this item (mobile), tabs (Description, Specifications, Shipping and returns; accordions on mobile), Reviews, Related (4, 2 on mobile), mobile sticky add bar. Custom code approved by the user for this page.

### Product (tightening pass)
Template `single-product.html` renders only `odontic/product-page`. Section order and metrics match Product.dc.html / ProductMobile.dc.html within 60px (desktop) and 100px (mobile). Reviews sort row is desktop-only.

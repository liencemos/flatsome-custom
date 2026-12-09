# Inkfrog — print-on-demand demo (WooCommerce + Flatsome)

A Threadless-style artist apparel store built on Flatsome + WooCommerce, with generated demo artwork. It is structured so a Printful or Printify account can take over fulfillment later.

## What's included

- **Catalog**: 12 designs by 6 artists (`setup/catalog.json`) as variable products: **Fit** (Classic / Extra Soft / Premium), **Color**, **Size** (S–5XL). Each fit has its own regular/sale price. Variations are fit × color with "any size".
- **Mockups**: `setup/make-mockups.py` (Pillow) renders tee, long-sleeve and hoodie mockups for every color, plus artwork sheets and artist avatars into `build/images/` (gitignored). The two lifestyle photos in `setup/assets/` (hero, artist banner) are AI-generated originals.
- **Child theme** `child-theme/inkfrog-child`:
  - Product page: artist byline + Follow, star rating, fit price with % OFF badge and "You save", fit price inside each fit swatch, color swatch swaps the mockup without choosing a size, size buttons, guarantee box, *Fit & Fabric* / *Size Guide* accordion items, gallery % OFF badge that follows the selected fit, "More from {artist}" related products, `?color=Yellow+Haze&fit=premium` deep links.
  - Product cards: artist name, color swatches (Flatsome swatches), "from" price with strike-through.
  - Artists: `pa_artist` attribute with archives (`/artist/<slug>/`), artist shop header, `[if_artists]` directory shortcode.
  - Header: scrolling announcement bar (`if_promo_text` theme mod, items separated by `|`), search left, text logo centered, Login / Wishlist / basket count right, uppercase nav.
  - Mega menu: Shop All, T-Shirts, Long Sleeves, Hoodies and Artists open full-width panels (Flatsome menu items linked to UX Blocks `mega-*`, rendered by `[if_mega type="shop|category|artists"]` in `inc/mega-menu.php`).
  - Basket drawer (`woocommerce/cart/mini-cart.php`, `inc/basket.php`): free-shipping progress, quantity stepper, remove, "People also loved" quick add, yellow checkout button; opens after add to cart.
  - Wishlist: heart buttons on cards and product pages, `/wishlist/` page; saved in the browser (localStorage).
  - Look & feel inspired by stackedstore.com's UX/UI (no code, fonts or images copied): cream `#F5F0E4` background, `#EDE2CC` product backgrounds, orange `#FC6B38` accents, yellow `#FFFD78` badges, square corners and 1px rules. Fonts are free Google substitutes: **Outfit** (body/titles) and **Saira Semi Condensed** (uppercase labels). Product details use a collapsed accordion next to the gallery; homepage blocks use `[if_heading]`, `[if_tiles]`, `[if_trust]`, `[if_reviews]`, `[if_newsletter]` (`inc/sections.php`).
- **Compact product page (optional)**: the UX Block **PDP: Compact** (`ux-builder/blocks/pdp-compact.txt`, shortcodes in `inc/pdp-compact.php`) is a tighter layout modelled on the Walcial "Sunrise Trail" page: detail accordion under the gallery, single-row sizes, full-width Add to cart, promise + "Printed on demand" box, full-width reviews. It is not assigned by default. Use it for one product via *Edit product → Product data → Custom product layout → PDP: Compact*, or for the whole shop via *Appearance → Customize → WooCommerce → Product Page → Product layout: Custom* and pick the block. Edit it in UX Builder (*UX Blocks → PDP: Compact*).
- **Content**: homepage (`ux-builder/homepage.txt`, UX Builder shortcodes), Artists, Wishlist, help pages (Shipping, Returns, Size Guide, Privacy Policy, Terms, Contact; content in `ux-builder/pages/`, shared `[if_policy_nav]` sidebar), footer block, menus, US flat-rate/free-over-$75 shipping (free shipping auto-selected once it qualifies), classic cart/checkout, demo "cash on delivery" payment. The Contact form (`[if_contact_form]`, `inc/pages.php`) saves messages under **Messages** in wp-admin and emails the admin address.

## Local setup

Requires the `~/wp-local` Docker stack (`docker compose up -d`, site at http://localhost:8080, `~/wp-local/wp.sh` WP-CLI wrapper), Python 3 with Pillow, and the Flatsome ZIP (paid theme, never committed).

```bash
./inkfrog/setup/setup.sh /path/to/flatsome.zip
```

The script is idempotent: rerun it after editing the catalog, theme or content.

## Connecting a real POD provider

Mockups and products here are placeholders. To fulfill real orders the site must be public over HTTPS with "Post name" permalinks.

**Printful**
1. Install *Printful Integration for WooCommerce* and click **Connect** (WooCommerce → Printful).
2. In Printful, create products from your artwork and **Push to store**, or sync existing WooCommerce products by mapping each variation to a Printful variant.
3. Optional: enable Printful live shipping rates and size guides in the plugin settings.

**Printify**
1. Printify → *My stores* → *Add store* → **WooCommerce**, enter the store URL and approve REST API access.
2. Create products in Printify and **Publish**; Printify creates the WooCommerce products and receives paid orders automatically.

**Keeping the Inkfrog UX for synced products**: providers create products with their own attribute names. To keep the fit pricing, color mockup swap and artist pages, map them to the global `pa_fit`, `pa_color`, `pa_size` attributes, assign a `pa_artist` term, and set the `_if_apparel_type` (`tee`, `long-sleeve`, `hoodie`) and `_if_color_images` (color slug → attachment ID) product meta. A multi-artist marketplace (artist uploads and payouts) additionally needs Dokan/WCFM plus custom code pushing each artist's design through the provider API.

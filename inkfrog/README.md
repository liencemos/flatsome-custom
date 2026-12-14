# Inkfrog — print-on-demand demo (WooCommerce + Flatsome)

A Threadless-style single-seller apparel store built on Flatsome + WooCommerce, with generated demo artwork. It is structured so a Printful or Printify account can take over fulfillment later.

## What's included

- **Catalog**: 12 original designs (`setup/catalog.json`) as variable products: **Fit** (Classic / Extra Soft / Premium), **Color**, **Size** (S–5XL). Each fit has its own regular/sale price. Variations are fit × color with "any size".
- **Mockups**: `setup/make-mockups.py` (Pillow) renders tee, long-sleeve and hoodie mockups for every color, plus artwork sheets into `build/images/` (gitignored). The two lifestyle photos in `setup/assets/` (hero, studio banner) are AI-generated originals.
- **Child theme** `child-theme/inkfrog-child`:
  - Product page: garment eyebrow, star rating, fit price with % OFF badge and "You save", fit price inside each fit swatch, color swatch swaps the mockup without choosing a size, size buttons on one row, full-width Add to cart, guarantee box, *Design Details* / *Fit & Fabric* / *Size Guide* accordion items, full-width Reviews section below the product, gallery % OFF badge that follows the selected fit, related products, `?color=Yellow+Haze&fit=premium` deep links.
  - Product cards: garment type, color swatches (Flatsome swatches), "from" price with strike-through.
  - Header: scrolling announcement bar (`if_promo_text` theme mod, items separated by `|`), search left, text logo centered, Login / Wishlist / basket count right, uppercase nav.
  - Mega menu: Shop All, T-Shirts, Long Sleeves, and Hoodies open full-width panels (Flatsome menu items linked to UX Blocks `mega-*`, rendered by `[if_mega type="shop|category"]` in `inc/mega-menu.php`).
  - Basket drawer (`woocommerce/cart/mini-cart.php`, `inc/basket.php`): free-shipping progress, quantity stepper, remove, "People also loved" quick add, yellow checkout button; opens after add to cart.
  - Wishlist: heart buttons on cards and product pages, `/wishlist/` page; saved in the browser (localStorage).
  - Look & feel inspired by stackedstore.com's UX/UI (no code, fonts or images copied): cream `#F5F0E4` background, `#EDE2CC` product backgrounds, orange `#FC6B38` accents, yellow `#FFFD78` badges, square corners and 1px rules. Fonts are free Google substitutes: **Outfit** (body/titles) and **Saira Semi Condensed** (uppercase labels). Product details use a collapsed accordion next to the gallery; homepage blocks use `[if_heading]`, `[if_tiles]`, `[if_trust]`, `[if_reviews]`, `[if_newsletter]` (`inc/sections.php`).
- **Compact product page (optional)**: the UX Block **PDP: Compact** (`ux-builder/blocks/pdp-compact.txt`, shortcodes in `inc/pdp-compact.php`) is a tighter layout modelled on the Walcial "Sunrise Trail" page: detail accordion under the gallery, single-row sizes, full-width Add to cart, promise + "Printed on demand" box, full-width reviews. It is not assigned by default. Use it for one product via *Edit product → Product data → Custom product layout → PDP: Compact*, or for the whole shop via *Appearance → Customize → WooCommerce → Product Page → Product layout: Custom* and pick the block. Edit it in UX Builder (*UX Blocks → PDP: Compact*).
- **Content**: homepage (`ux-builder/homepage.txt`, UX Builder shortcodes), Wishlist, help pages (Shipping, Returns, Size Guide, Privacy Policy, Terms, Contact; content in `ux-builder/pages/`, shared `[if_policy_nav]` sidebar), footer block, menus, US flat-rate/free-over-$75 shipping (free shipping auto-selected once it qualifies), classic cart/checkout, demo "cash on delivery" payment. The Contact form (`[if_contact_form]`, `inc/pages.php`) saves messages under **Messages** in wp-admin and emails the admin address.

## Stacked-style extras

- **Shop the look** (`inc/look.php`): `[if_look image=".." title=".."][if_look_pin product="ID" color="black" x="33" y="55"][/if_look]`, also available in UX Builder as *Shop the Look* / *Look pin*. Pins open a product card with size buttons; Add to basket uses the cheapest fit and the pin's color.
- **PDP**: Add to basket button shows the live total (`Add to basket — $13.00`) for the chosen fit/variation and quantity; estimated delivery date (3–5 business days, filters `if_delivery_min_days` / `if_delivery_max_days`).
- **Search**: typing placeholder (theme mod `if_search_hints`) and popular-search chips (`if_popular_searches`) on Flatsome's live search.
- **FAQ**: `[if_faq]` (all topics + FAQPage schema) on `/faq/`, `[if_faq limit="6"]` on the homepage; questions in `if_faq_items()` (`inc/pages.php`).
- **Newsletter**: footer form saves emails under **Subscribers** in wp-admin and shows the `WELCOME10` code (10% off first order, created by setup).
- **Announcement bar** close button (remembered for the browser session) and back-to-top button on desktop and mobile.
- **Currency switcher** (`inc/currency.php`, `[if_currency]` in the header): USD / EUR / GBP / VND at fixed demo rates (`if_currency_rates` filter). Display only: cart, checkout, account pages and order e-mails stay in the store currency.

## Local setup

Requires the `~/wp-local` Docker stack (`docker compose up -d`, site at http://localhost:8080, `~/wp-local/wp.sh` WP-CLI wrapper), Python 3 with Pillow, and the Flatsome ZIP (paid theme, never committed).

```bash
./inkfrog/setup/setup.sh /path/to/flatsome.zip
```

The script is idempotent: rerun it after editing the catalog, theme or content.

## Importing designs from thegoodshirts.com

`bash setup/import-goodshirts.sh` (after `setup.sh`) imports the designs listed in `setup/goodshirts.json` from the owner's Shopify store, using its public product JSON (`/products/<handle>.json`). Each design becomes a T-Shirt with one **Classic** fit at the Shopify price, the Shopify colors (swatch colors in `goodshirts.json`) and sizes, the Shopify mockup for each color, and other photos (e.g. back prints) in the gallery. Images are downloaded into the Media Library at import time and are not stored in this repo. Rerunning updates the products in place; add or remove handles in `goodshirts.json` to change the selection.

## Connecting a real POD provider

Mockups and products here are placeholders. To fulfill real orders the site must be public over HTTPS with "Post name" permalinks.

**Printful**
1. Install *Printful Integration for WooCommerce* and click **Connect** (WooCommerce → Printful).
2. In Printful, create products from your artwork and **Push to store**, or sync existing WooCommerce products by mapping each variation to a Printful variant.
3. Optional: enable Printful live shipping rates and size guides in the plugin settings.

**Printify**
1. Printify → *My stores* → *Add store* → **WooCommerce**, enter the store URL and approve REST API access.
2. Create products in Printify and **Publish**; Printify creates the WooCommerce products and receives paid orders automatically.

**Keeping the Inkfrog UX for synced products**: providers create products with their own attribute names. To keep the fit pricing and color mockup swap, map them to the global `pa_fit`, `pa_color`, `pa_size` attributes and set the `_if_apparel_type` (`tee`, `long-sleeve`, `hoodie`) and `_if_color_images` (color slug → attachment ID) product meta.

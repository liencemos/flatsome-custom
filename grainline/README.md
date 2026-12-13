# Grainline

Grainline is an English-language WooCommerce demo for original apparel, accessories, art and home decor, priced in USD. The licensed Flatsome parent theme is not bundled.

## Install locally

Start the WordPress Docker stack at `~/wp-local`, install Flatsome 3.20.13, and activate WooCommerce. Use a disposable local database: the installer changes the active child theme, store settings, navigation, and front page.

```sh
bash grainline/setup/setup.sh
```

The installer copies the theme, mockups and UX Builder exports, seeds the content, then runs `check-demo.php`. Re-running updates seeded catalog data by SKU and keeps published page and block edits. It is not a production migration. The demo uses US shipping only, $6 flat rate, free shipping from $75, `HELLO10`, and cash on delivery. There are no live payment integrations or marketing email provider.

Edit the illustrated ticker and trust badges in UX Builder using **Illustrated Ticker** (up to four image/slogan pairs) and **Footer Trust Badges**. The seeded footer places the badge row just above its link sections. A setup rerun refreshes unedited Home, Footer, and Product Story records; if you have edited those records, add the new elements in UX Builder instead. Adjust delivery and store claims to your actual policies.

To use a different brand on a fresh demo, set `GRAINLINE_BRAND` for the site title, text wordmark, seeded storefront copy, and WooCommerce email sender name. Set `GRAINLINE_CONTACT_DOMAIN` to replace the placeholder domain in the seeded contact and policy links. This does not create those mailboxes or configure email delivery; verify the addresses and replace the legal placeholders before a launch.

```bash
GRAINLINE_BRAND=Merchzine.com GRAINLINE_CONTACT_DOMAIN=merchzine.com bash grainline/setup/setup.sh
```

## Deploy to an existing site (CloudPanel)

Test on staging first. SSH in as the CloudPanel **site user** (not root), confirm the WordPress path and active theme, and make a private backup outside the public document root. Use a maintenance window for the live cutover so orders do not arrive during backup or rollback.

```bash
SITE="/home/<site-user>/htdocs/<domain>"
BACKUP="$HOME/grainline-backup-$(date +%Y%m%d-%H%M%S)"
umask 077
mkdir -p "$BACKUP"
wp --path="$SITE" option get stylesheet > "$BACKUP/old-theme.txt"
wp --path="$SITE" db export "$BACKUP/database.sql"
THEMES="$(wp --path="$SITE" eval 'echo get_theme_root();')"
tar -C "$THEMES" -czf "$BACKUP/themes.tar.gz" .
```

Upload or clone the reviewed Grainline package outside the document root. Keep WooCommerce active and use an installed, licensed Flatsome parent. From the package root:

```bash
WP=wp WP_PATH="$SITE" GRAINLINE_SAMPLE_PRODUCTS=0 bash grainline/setup/setup.sh
```

`WP` is an executable name or path; pass the WordPress directory separately in `WP_PATH`. This mode activates the child theme and selects the new Grainline home page, footer, and primary menus. It uses existing nonempty top-level product categories (including existing Grainline departments, if present); if there are none, the menu still links to the configured Shop page. It does not install a sample catalog, assign the new product layout, or replace existing pricing, currencies, tax, shipping, payment, coupons, WooCommerce pages, or permalink settings. Existing page and menu records remain available. Review Grainline branding/imagery, support content, navigation, checkout, and payment behavior on staging before switching traffic.

For an existing **seeded** Grainline storefront, use the content-only updater instead of running setup again. After backing up and updating the active child theme, make any missing artwork referenced by Home and the updated UX Blocks available under `wp-content/uploads/grainline-demo/`. From the reviewed release package:

```bash
wp --path="$SITE" eval-file grainline/setup/seed.php update-only 'Merchzine.com' merchzine.com
wp --path="$SITE" cache flush
```

Pass the site's existing brand and contact domain. The updater keeps edited or untracked content, uses the existing front page and catalog, and can create the Marketplace UX Block if it is absent. It skips Home when the theme-card tag archives are missing. It only adds demo descriptions/specifications and a missing layout to matching, existing Marketplace examples. It does not install products, assign taxonomy terms, seed demo reviews, or change commerce settings. Review all skips before treating the release as complete.

**Optional: reset old Flatsome settings.** After backing up and activating Grainline, review the dry-run output before applying. This drops the *specified inactive stylesheet’s* Theme Options and menu-location assignments, not menu objects or menu items. It unassigns legacy non-Grainline per-product Flatsome layouts without deleting the UX Blocks, products, or other product fields. It does not clear category-level layout assignments. Skip this step if you may still rely on the old settings.

```bash
OLD_THEME="$(cat "$BACKUP/old-theme.txt")"
wp --path="$SITE" eval-file grainline/setup/reset-old-theme.php "$OLD_THEME"
wp --path="$SITE" eval-file grainline/setup/reset-old-theme.php "$OLD_THEME" -- --apply
```

**Rollback:** If switching themes is enough, reactivate the previous theme, restore the old homepage and verify navigation. To also undo database changes, put the site in maintenance mode and restore the theme archive and database backup, then clear caches. A database restore also discards orders, accounts, and edits made since export; do not import an old backup over new orders without a recovery plan.

```bash
tar -C "$THEMES" -xzf "$BACKUP/themes.tar.gz"
wp --path="$SITE" db import "$BACKUP/database.sql"
wp --path="$SITE" cache flush
```

## Import a Shopify collection into Headwear

Run WP-CLI on staging as the WordPress site user. The target name or slug selects a category directly under the existing `Headwear` term; the importer creates it if needed. Import only a catalog you have permission to use.

```sh
wp --path="$SITE" eval-file grainline/setup/import-shopify-collection.php https://thegoodshirts.com/collections/hats Hats -- --limit=3
# Omit `-- --limit=3` for the full collection.
```

The importer downloads the public Shopify JSON and media via WordPress, retains Shopify IDs for updates, and preserves the source's availability and numeric prices (no currency conversion). A Shopify product with only the placeholder “Default Title” becomes a simple WooCommerce product. A conflicting SKU is kept in source metadata, not assigned twice. Unrecognized color shades remain selectable as labels. The importer doesn't change store settings or menus. A fetch failure stops before any writes; if individual media or product errors occur, resolve them and rerun. Large collections can take time to download and generate thumbnails.

## Generate responsive catalog WebP thumbnails

After updating the active child theme, back up the database and run with a WebP-capable WordPress image editor:

```sh
wp --path="$SITE" eval-file grainline/setup/regenerate-catalog-webp.php
```

Optionally pass product IDs for a pilot. The command adds WebP siblings of the existing WooCommerce crop and reuses existing derivatives on reruns. It does not replace originals, product gallery images, or regular WooCommerce thumbnail files. If a product has no generated WooCommerce thumbnail, generate that size with the core media tooling first; the storefront uses the existing image until WebP derivatives are available. Run again after importing products or regenerating the WooCommerce thumbnails.

On a local demo with GD and a WebP-capable image editor, run `wp eval-file grainline/setup/check-catalog-webp.php` to check that two photos with the same stem but different source formats retain separate WebP derivatives.

## Edit the storefront

- **Pages → Home → Edit with UX Builder**: storefront sections and product rails.
- **UX Blocks**: Footer, Apparel and Wall Art mega menus, Product Story, Empty Bag and 404 Page.
- **Appearance → Menus**: Grainline Main and its two mega menu assignments.
- **Products → Attributes**: Style (image), Color (color) and Size (label).
- **WooCommerce → Settings**: shipping and demo payment.

The seed catalog contains 13 variable products across all five departments. The catalog includes taxonomy placeholders for some unstocked sample collections. Review legal copy, store contacts, social destinations, actual product measurements and shipping/return terms before using this outside the demo.

**Marketplace Product Layout** is an optional UX Block. Assign it from the product's Flatsome **Custom product layout** setting. The demo installer assigns it to Market Loop Tote and, if available, the first previously imported Hats product. It preserves later merchant choices. The **Storewide Product Reviews** UX Builder element uses genuine, approved WooCommerce product reviews. It is also added automatically on product pages where the layout doesn't render it. Demo-only sample reviews are labeled separately, never marked as verified purchases, and excluded from the genuine counts, averages, and histograms. Existing-store mode does not seed or display sample reviews.

Original mockups are included. To regenerate them with Pillow and the DejaVu fonts installed:

```sh
python3 grainline/setup/make-images.py
```

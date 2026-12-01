# Grainline

Grainline is an English-language WooCommerce demo for original apparel, accessories, art and home decor, priced in USD. The licensed Flatsome parent theme is not bundled.

## Install locally

Start the WordPress Docker stack at `~/wp-local`, install Flatsome 3.20.13, and activate WooCommerce. Use a disposable local database: the installer changes the active child theme, store settings, navigation, and front page.

```sh
bash grainline/setup/setup.sh
```

The installer copies the theme, mockups and UX Builder exports, seeds the content, then runs `check-demo.php`. Re-running updates seeded catalog data by SKU and keeps published page and block edits. It is not a production migration. The demo uses US shipping only, $6 flat rate, free shipping from $75, `HELLO10`, and cash on delivery. There are no live payment integrations or marketing email provider.

## Edit the storefront

- **Pages → Home → Edit with UX Builder**: storefront sections and product rails.
- **UX Blocks**: Footer, Apparel and Wall Art mega menus, Product Story, Empty Bag and 404 Page.
- **Appearance → Menus**: Grainline Main and its two mega menu assignments.
- **Products → Attributes**: Style (image), Color (color) and Size (label).
- **WooCommerce → Settings**: shipping and demo payment.

The seed catalog contains 13 variable products across all five departments. The catalog includes taxonomy placeholders for some unstocked sample collections. Review legal copy, store contacts, social destinations, actual product measurements and shipping/return terms before using this outside the demo. No fabricated reviews are seeded.

Original mockups are included. To regenerate them with Pillow and the DejaVu fonts installed:

```sh
python3 grainline/setup/make-images.py
```

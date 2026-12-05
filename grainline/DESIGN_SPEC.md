# Grainline design specification

## Grainline Product Layout

- Opt-in Flatsome UX Block. Assign it under **Product data → Product layout → Custom product layout**; edit or rearrange elements with UX Builder. The demo assigns it to Switchback Tee and High Desert Fine Art Print without changing Quick View.
- Woodid reference at 1440/390: cream stage, square gallery, thumbnails on the right, 24px product heading, 14px body and 10px rounded panels. Grainline uses its native Flatsome slider/lightbox, product badge and 15px mobile gutters. Mobile puts the gallery above the summary.
- Buy box: breadcrumb, title, review link, current price (sale strike-through and savings when applicable), excerpt, promises, and native Style/Color/Size selectors. Quantity sits next to the 50px blue purchase button, whose price reflects the selected variation and quantity. A fixed mobile link jumps to the selectors.
- Immediately after the purchase button: editable pale-blue promo strip, three reassurance icons, two editable tinted delivery notices, and the supported payment indicator. The demo promo is display-only; confirm fulfillment and seasonal copy before publishing.
- Details use native single-open accordions. The rest of the page provides the order steps, WooCommerce reviews, FAQ, related products and the reusable Grainline story block.

## Tokens

| Role | Value |
| --- | --- |
| Canvas and header | `#FFFFFF` |
| Text / footer and top bar | `#13161D` / `#192C7C` |
| Primary action and ticker | `#2945B8`, with white text (7.96:1) |
| Accent surfaces | `#E8F4FF` ice blue, `#FFEDC2` gold, `#FFE9D6` sale peach |
| Heading and UI type | Lora, Red Hat Text, and Red Hat Display (SIL OFL 1.1, self-hosted) |
| Body | 14 px / 1.4 |
| Heading sizes | 30 px home and department, 24 px product, 20 px cart |
| Control, card, hero radius | 5 px, 10 px, 12 px respectively |
| CTA heights | 40 px standard, 50 px product |
| Outer canvas and gutters | 1680 px maximum; 45 px desktop, 15 px mobile on editorial sections |
| Product cards | 14:15 media, centered details, pill badges, Quick View |

The shop uses a dark announcement bar, desktop wordmark centered between navigation and account/search/cart controls, and a mobile wordmark placed to the left. The editable home starts with two graphic hero panels, the blue ticker and seasonal offer, then department discovery, editorial, product picks, numbered how-to, shopping tiles, benefits, customer review state, studio gallery, FAQ and studio story. The footer is an assigned UX Block, with reassurance, ticker, five link groups, signup, socials, legal and demo payment.

On an existing preview, sync the child theme and use `wp eval-file grainline/setup/seed.php appearance-only` to apply only the color and typography theme mods. No catalog, page, branding, or commerce settings are seeded by that mode. The warm appearance is preserved at commit `11c6c778195b889b31f4693803376f6e42989ef8`. To roll back, revert the palette commit and restore the previous appearance theme mods from a Theme Options export or the old seed's color and typography values, without running the full demo seed on an existing store.

## Commerce

Style, color and size use WooCommerce global attributes and Flatsome swatches. Only valid combinations are seeded; print products without a color choice omit that picker. Frames, art and home goods use size-dependent prices. Reference matrices are used where measured; unverified categories use original demo defaults. Product media is original flat artwork, not third-party photography. Reviews are intentionally empty until real customers leave them.

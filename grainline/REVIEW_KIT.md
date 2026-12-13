# Merchzine Review Kit

To reuse this component in a new session, ask: **“Dựng bộ review Merchzine cho trang sản phẩm WooCommerce/Flatsome, dùng `grainline/REVIEW_KIT.md` trong `liencemos/flatsome-custom`.”** The corresponding Devin skill is `merchzine-review-kit`. Use the current PR #7 branch, `devin/1796158102-grainline-woodid`, if these files are not yet on the default branch.

## Source and integration

Use the source in [`child-theme/grainline-child/`](child-theme/grainline-child/):

| File | Purpose |
| --- | --- |
| [`inc/product-reviews.php`](child-theme/grainline-child/inc/product-reviews.php) | Shared product renderer, rating summary and distribution, recommendation ratio, top favorable/critical reviews, form fields, Helpful AJAX |
| [`inc/reviews.php`](child-theme/grainline-child/inc/reviews.php) | Rating totals and the separate storewide block |
| [`assets/js/product-reviews.js`](child-theme/grainline-child/assets/js/product-reviews.js) | Native-list filtering, review expansion, star preselection and Helpful interactions |
| [`assets/css/product-reviews.css`](child-theme/grainline-child/assets/css/product-reviews.css) | Responsive layout, cards and star preview |

Load the PHP modules in the child theme bootstrap and map `GL_DIR` / `GL_URL` and the storefront tokens. Use one renderer per product: `gl_product_reviews()` on the default PDP and the same renderer via `[gl_pdp_reviews]`, `[gl_market_reviews]` or `[gl_tee_reviews]` in the custom UX Builder layouts. Suppress the duplicate WooCommerce review tab, but retain its native list and form. Respect WooCommerce availability, review settings and WordPress password access.

Keep the current star interaction: hover or keyboard focus on star N turns boxes 1–N solid blue (`#2945B8`) with white stars; the remaining boxes stay outlined. Tab order is 1–5. Enter opens and preselects the native form without submitting.

Use WooCommerce comments as the source of truth. The optional title and recommendation are comment metadata; Helpful votes are checked on the server with a nonce and a per-account or guest guard. Seed sample reviews only on loopback sites and mark them with `_gl_tee_demo_review` so they appear on the product but not in the storewide block. Never insert samples on live.

## Demo checks

At 1440 and 390 px, check the rating filter and clear action, expandable cards, keyboard and hover previews, the form, and the empty state. Verify Helpful repeat protection, password access and the WooCommerce-disabled path when porting the kit. Run PHP lint for changed PHP files and [`setup/check-demo.php`](setup/check-demo.php) through WP-CLI. Clean up any temporary reviews and votes. Verify on a demo before requesting a live deployment.

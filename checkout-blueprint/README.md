# Modern Split-Screen Multi-Step Checkout Blueprint (WooCommerce)

Reusable checkout architecture modeled after Shopify / Elessi Modern Checkout, designed to be implemented **inside any WordPress/WooCommerce child theme** (Shoptimizer, Flatsome, Storefront, Astra, Hello Elementor, etc.) using that theme's own design tokens.

## 1. Layout & UX Structure

- **Distraction-free shell**: On active checkout (`is_checkout()` excluding `order-received` and `order-pay`), hide the site header, announcement bar, sidebar, and main footer via body class (`*-modern-checkout`). Keep the Thank You (`order-received`) page on the normal theme chrome.
- **Full-bleed Split-Screen (2 columns)**:
  - **Left column (~56%, primary background)**:
    1. Back arrow + Store Logo
    2. Breadcrumb steps: `Cart › Information › Shipping › Payment`
    3. Mobile-only collapsible `"Show order summary"` bar showing live total
    4. Notices container (`aria-live="polite"`)
    5. `<form name="checkout" class="checkout woocommerce-checkout">`:
       - **Summary Card** (visible on Steps 2 & 3): `Contact` (`Change` → Step 1), `Ship to` (`Change` → Step 1), `Method` (visible on Step 3, `Change` → Step 2)
       - **Step 1 — Information**: Contact email first (`billing_email` priority `5`) + Billing/Shipping fields + `‹ Return to cart` + `Continue to shipping` button
       - **Step 2 — Shipping**: Live WooCommerce Shipping Methods radio list (`.co-shipping-wrap`) + `‹ Return to information` + `Continue to payment` button
       - **Step 3 — Payment**: Heading + *"All transactions are secure and encrypted."* + `woocommerce_checkout_payment()` + `‹ Return to shipping` + `#place_order`
    6. Minimal policy links footer (Refund, Shipping, Privacy, Terms)
  - **Right column (~44%, tinted surface background, sticky)**:
    - `Your Order` heading + `#order_review`
    - Product rows: 64×64 thumbnail with circular quantity pill badge, product title + variation meta, line subtotal
    - Inline collapsible coupon row (`Have a coupon code?` + `Add` toggle → input + `Apply` via `wc_checkout_params.wc_ajax_url` `apply_coupon`)
    - Subtotal, Applied Coupons, Shipping, Fees, Tax, bold **Total**

## 2. Required Child-Theme Files

| File | Purpose |
| --- | --- |
| `inc/checkout.php` | Body class, hook rewiring, email-first field priority, `woocommerce_update_order_review_fragments` sync, and server-side AJAX step validator (`WC_Checkout` subclass) |
| `woocommerce/checkout/form-checkout.php` | Split-screen 2-column HTML + 3-step panes + mobile toggle + summary card |
| `woocommerce/checkout/review-order.php` | Thumbnail + qty badge rows + inline coupon row + totals |
| `assets/js/checkout.js` | Step controller, AJAX validation before advancing from Step 1, live summary sync, shipping radio sync, coupon apply, mobile summary toggle |
| `assets/css/*` | Split-screen grid, step breadcrumb, summary card, radio cards, mobile breakpoint (`<= 960px`) |

## 3. Critical WooCommerce Hooks & Mechanics

1. **Move Payment out of right sidebar into Step 3**:
   ```php
   remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
   remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
   ```
   Then call `woocommerce_checkout_payment()` inside the Step 3 pane in `form-checkout.php`.
2. **Email field first**:
   Set `$fields['billing']['billing_email']['priority'] = 5;` on `woocommerce_checkout_fields`.
3. **Live Fragments (`woocommerce_update_order_review_fragments`)**:
   Return updated HTML for:
   - Mobile total pill (`.co-mobile-total`)
   - Formatted destination address (`.co-summary-addr`)
   - Step 2 shipping methods table (`.co-shipping-wrap`)
4. **Server-side Step Validation (no payment charged)**:
   Subclass `WC_Checkout` and run `update_session()`, `validate_posted_data()`, `check_cart_items()`, and shipping-country check inside an AJAX handler (`wp_ajax_*` / `wp_ajax_nopriv_*`). Only advance Step 1 → Step 2 when `result === 'success'`; otherwise render `wc_print_notices( true )` in the notices container.

## 4. Reference Implementation in This Repo

See the complete working implementation in `inkfrog-shoptimizer/child-theme/inkfrog-shoptimizer-child/`:
- `inc/checkout.php`
- `woocommerce/checkout/form-checkout.php`
- `woocommerce/checkout/review-order.php`
- `assets/js/checkout.js`
- `assets/css/inkfrog.css` (section `/* Modern Split-Screen Multi-Step Checkout */`)

To adapt to a new storefront theme, copy these 4 files + the CSS section and remap the theme's CSS custom properties (background, tinted surface, ink, muted, border, accent CTA, body/label fonts, border-radius).

Flatsome implementation: `inkfrog/child-theme/inkfrog-child/` (same 4 files, CSS section `Modern Split-Screen Multi-Step Checkout` in `assets/css/inkfrog.css`, which also hides Flatsome's `#header`, `#footer` and `.checkout-page-title`).

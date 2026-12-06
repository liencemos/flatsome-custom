#!/usr/bin/env bash
# Install the Tonehaus child theme and demo content into a WordPress site.
#
# Requirements: WordPress with WooCommerce active and the Flatsome parent theme
# installed in wp-content/themes/flatsome (Flatsome is a paid theme and is not
# part of this repository).
#
# Usage:
#   WP_PATH=/var/www/html ./setup.sh             # wp-cli on this machine
#   ./setup.sh                                   # local Docker stack (~/wp-local/wp.sh)
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(dirname "$HERE")"
CONTAINER="${WP_CONTAINER:-wp-local-wordpress-1}"

if [[ -n "${WP_PATH:-}" ]]; then
  wp() { command wp --path="$WP_PATH" "$@"; }
  copy() { mkdir -p "$(dirname "$WP_PATH/$2")"; rm -rf "${WP_PATH:?}/$2"; cp -r "$1" "$WP_PATH/$2"; }
  # Merges into an existing directory so WordPress' generated image sizes survive a re-run.
  merge() { mkdir -p "$WP_PATH/$2"; cp -r "$1/." "$WP_PATH/$2/"; }
else
  wp() { "$HOME/wp-local/wp.sh" "$@"; }
  copy() {
    docker exec "$CONTAINER" rm -rf "/var/www/html/$2"
    docker exec "$CONTAINER" mkdir -p "$(dirname "/var/www/html/$2")"
    docker cp "$1" "$CONTAINER:/var/www/html/$2"
    docker exec "$CONTAINER" chown -R www-data:www-data "/var/www/html/$2"
  }
  merge() {
    docker exec "$CONTAINER" mkdir -p "/var/www/html/$2"
    docker cp "$1/." "$CONTAINER:/var/www/html/$2/"
    docker exec "$CONTAINER" chown -R www-data:www-data "/var/www/html/$2"
  }
fi

wp theme is-installed flatsome || { echo "Flatsome parent theme is missing (wp-content/themes/flatsome)." >&2; exit 1; }
wp plugin is-active woocommerce || wp plugin install woocommerce --activate
wp plugin is-active contact-form-7 || wp plugin install contact-form-7 --activate

copy "$ROOT/child-theme/tonehaus-child" wp-content/themes/tonehaus-child
merge "$ROOT/demo-images" wp-content/uploads/tonehaus-demo
copy "$ROOT/ux-builder" wp-content/uploads/tonehaus-demo/ux-builder
copy "$HERE" wp-content/uploads/tonehaus-demo/setup

wp theme activate tonehaus-child
wp option update permalink_structure '/%postname%/'
wp eval-file "${WP_PATH:+$WP_PATH/}wp-content/uploads/tonehaus-demo/setup/seed.php"
# Writes the server rewrite rules (.htaccess on Apache) for the pretty permalinks set above.
wp rewrite flush --hard
wp media regenerate --only-missing --yes

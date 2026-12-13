#!/usr/bin/env bash
# Install the Grainline child theme and storefront.
# Local demo: bash grainline/setup/setup.sh
# Existing site: WP=wp WP_PATH=/path/to/wordpress GRAINLINE_SAMPLE_PRODUCTS=0 bash grainline/setup/setup.sh
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONTAINER="${WP_CONTAINER:-wp-local-wordpress-1}"
DEFAULT_MODE=1
if [[ -n "${WP:-}" || -n "${WP_PATH:-}" ]]; then DEFAULT_MODE=0; fi
MODE="${GRAINLINE_SAMPLE_PRODUCTS:-$DEFAULT_MODE}"
[[ "$MODE" == 0 || "$MODE" == 1 ]] || { echo "GRAINLINE_SAMPLE_PRODUCTS must be 0 or 1." >&2; exit 1; }
if [[ -n "${WP:-}" || -n "${WP_PATH:-}" ]]; then
	WP_COMMAND=("${WP:-wp}")
	[[ -z "${WP_PATH:-}" ]] || WP_COMMAND+=("--path=$WP_PATH")
	wp_cli() { "${WP_COMMAND[@]}" "$@"; }
	copy_to_wp() { mkdir -p "$2" && cp -R "$1/." "$2/"; }
	SEED_DIR="$ROOT_DIR/setup"
else
	WP_CLI="${WP_LOCAL_DIR:-$HOME/wp-local}/wp.sh"
	if [[ ! -x "$WP_CLI" ]] || ! docker inspect "$CONTAINER" >/dev/null 2>&1; then
		echo "Local stack not found. Start the local WordPress Docker stack first." >&2
		exit 1
	fi
	wp_cli() { "$WP_CLI" "$@"; }
	copy_to_wp() {
		docker exec "$CONTAINER" mkdir -p "$2"
		docker cp "$1"/. "$CONTAINER:$2/"
		docker exec "$CONTAINER" chown -R www-data:www-data "$2"
	}
fi

wp_cli theme is-installed flatsome || { echo "Install the Flatsome parent theme first." >&2; exit 1; }
wp_cli plugin is-active woocommerce || { echo "Install and activate WooCommerce first." >&2; exit 1; }

THEMES_DIR="$(wp_cli eval 'echo get_theme_root();')"
DEMO_DIR="$(wp_cli eval 'echo wp_upload_dir()["basedir"];')/grainline-demo"
copy_to_wp "$ROOT_DIR/child-theme/grainline-child" "$THEMES_DIR/grainline-child"
copy_to_wp "$ROOT_DIR/demo-images" "$DEMO_DIR"
copy_to_wp "$ROOT_DIR/ux-builder" "$DEMO_DIR/ux-builder"
if [[ -z "${SEED_DIR:-}" ]]; then
	SEED_DIR="$DEMO_DIR/seed"
	SEED_TMP="$(mktemp -d)"
	trap 'rm -rf "$SEED_TMP"' EXIT
	cp "$ROOT_DIR/setup/"{seed.php,seed-existing.php,check-demo.php,catalog.json} "$SEED_TMP/"
	copy_to_wp "$SEED_TMP" "$SEED_DIR"
fi

wp_cli theme activate grainline-child
if [[ "$MODE" == 1 ]]; then
	# WP-Optimize ends this command from its permalink hook before the option is saved.
	wp_cli --skip-plugins --skip-themes eval "update_option( 'permalink_structure', '/%postname%/' );"
	[[ "$(wp_cli option get permalink_structure)" == "/%postname%/" ]] || { echo "Could not switch permalinks to /%postname%/." >&2; exit 1; }
fi
wp_cli eval-file "$SEED_DIR/seed.php" "$MODE" "${GRAINLINE_BRAND:-}" "${GRAINLINE_CONTACT_DOMAIN:-}"
wp_cli rewrite flush
wp_cli eval-file "$SEED_DIR/check-demo.php" "$MODE"
echo "Grainline storefront installed."

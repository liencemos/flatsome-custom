#!/usr/bin/env bash
# Installs the Inkfrog print-on-demand demo into the local Docker WordPress stack (~/wp-local).
set -euo pipefail

if [[ $# -lt 1 || ! -f "$1" ]]; then
	echo "Usage: $0 /path/to/flatsome.zip" >&2
	exit 2
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SETUP_DIR="$ROOT_DIR/setup"
CHILD_DIR="$ROOT_DIR/child-theme/inkfrog-child"
BUILD_DIR="$ROOT_DIR/build/images"
FLATSOME_ZIP="$(realpath "$1")"
WP_DIR="${WP_LOCAL_DIR:-$HOME/wp-local}"
WP_CLI="$WP_DIR/wp.sh"
CONTAINER="${WP_CONTAINER:-wp-local-wordpress-1}"
WP_ROOT="/var/www/html"

[[ -x "$WP_CLI" ]] || { echo "WP-CLI wrapper not found or not executable: $WP_CLI" >&2; exit 1; }
docker inspect "$CONTAINER" >/dev/null 2>&1 || { echo "WordPress container is not running: $CONTAINER" >&2; exit 1; }
wp_cli() { "$WP_CLI" "$@"; }

python3 "$SETUP_DIR/make-mockups.py" "$BUILD_DIR"

wp_cli core is-installed >/dev/null 2>&1 || { echo "WordPress core is not installed. Run wp core install first." >&2; exit 1; }
if ! wp_cli plugin is-installed woocommerce >/dev/null 2>&1; then
	wp_cli plugin install woocommerce --activate
elif ! wp_cli plugin is-active woocommerce >/dev/null 2>&1; then
	wp_cli plugin activate woocommerce
fi

if ! wp_cli theme is-installed flatsome >/dev/null 2>&1; then
	docker cp "$FLATSOME_ZIP" "$CONTAINER:/tmp/flatsome.zip"
	wp_cli theme install /tmp/flatsome.zip
fi

docker exec "$CONTAINER" mkdir -p "$WP_ROOT/wp-content/themes/inkfrog-child" "$WP_ROOT/wp-content/uploads/inkfrog" "$WP_ROOT/wp-content/uploads/inkfrog-seed/setup" "$WP_ROOT/wp-content/uploads/inkfrog-seed/ux-builder"
docker cp "$CHILD_DIR"/. "$CONTAINER:$WP_ROOT/wp-content/themes/inkfrog-child/"
docker cp "$BUILD_DIR"/. "$CONTAINER:$WP_ROOT/wp-content/uploads/inkfrog/"
docker cp "$SETUP_DIR/seed.php" "$CONTAINER:$WP_ROOT/wp-content/uploads/inkfrog-seed/setup/seed.php"
docker cp "$SETUP_DIR/catalog.json" "$CONTAINER:$WP_ROOT/wp-content/uploads/inkfrog-seed/setup/catalog.json"
docker cp "$ROOT_DIR/ux-builder"/. "$CONTAINER:$WP_ROOT/wp-content/uploads/inkfrog-seed/ux-builder/"
docker exec "$CONTAINER" chown -R www-data:www-data "$WP_ROOT/wp-content/themes/inkfrog-child" "$WP_ROOT/wp-content/uploads"

wp_cli theme activate inkfrog-child
wp_cli eval-file "$WP_ROOT/wp-content/uploads/inkfrog-seed/setup/seed.php"
# Set via PHP so Git Bash on Windows does not rewrite the leading "/" into a filesystem path.
wp_cli eval "update_option( 'permalink_structure', '/%postname%/' ); flush_rewrite_rules( true );"
wp_cli rewrite flush --hard
wp_cli cache flush >/dev/null
wp_cli transient delete --all >/dev/null

echo "Inkfrog demo ready at $(wp_cli option get home)"

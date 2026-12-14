#!/usr/bin/env bash
# Imports the designs listed in goodshirts.json from thegoodshirts.com into the local Inkfrog store. Run setup.sh first.
set -euo pipefail

SETUP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WP_CLI="${WP_LOCAL_DIR:-$HOME/wp-local}/wp.sh"
CONTAINER="${WP_CONTAINER:-wp-local-wordpress-1}"
SEED_DIR="/var/www/html/wp-content/uploads/inkfrog-seed/setup"

docker exec "$CONTAINER" mkdir -p "$SEED_DIR"
docker cp "$SETUP_DIR/import-goodshirts.php" "$CONTAINER:$SEED_DIR/import-goodshirts.php"
docker cp "$SETUP_DIR/goodshirts.json" "$CONTAINER:$SEED_DIR/goodshirts.json"
"$WP_CLI" eval-file "$SEED_DIR/import-goodshirts.php"
"$WP_CLI" transient delete --all >/dev/null

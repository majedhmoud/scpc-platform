#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 1 ]]; then
  printf 'Usage: %s /absolute/path/to/wordpress\n' "$0" >&2
  exit 2
fi

root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
site="$(cd -- "$1" && pwd)"
studio_cli="${STUDIO_CLI:-/Applications/Studio.app/Contents/Resources/bin/studio-cli.sh}"

if [[ ! -x "$studio_cli" ]]; then
  printf 'WordPress Studio CLI not found. Set STUDIO_CLI to its executable path.\n' >&2
  exit 2
fi

wp_local() {
  "$studio_cli" wp "$@" --path "$site"
}

wp_local core is-installed
for item in plugins/scpc-events themes/ipsum themes/scpc-platform; do
  mkdir -p "$site/wp-content/$item"
  cp -R "$root/wp-content/$item/." "$site/wp-content/$item/"
done

wp_local plugin activate scpc-events
wp_local theme activate scpc-platform
wp_local language core install ar --activate
wp_local option update blogname 'SCPC Platform'
wp_local option update blogdescription 'دليل الفعاليات والمسابقات البرمجية'
wp_local option update timezone_string Asia/Damascus
wp_local option update show_on_front posts
wp_local rewrite structure '/%year%/%monthnum%/%day%/%postname%/'
wp_local eval-file "$root/demo/seed.php"
wp_local option get home

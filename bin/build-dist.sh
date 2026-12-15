#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
slug=emag-marketplace-woocommerce
version=$(awk '/^ \* Version:/ {print $3; exit}' emag-woocommerce.php)
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ && "${1:-$version}" == "$version" ]] || exit 1
mkdir -p dist
stage=$(mktemp -d "$PWD/dist/package.XXXXXXXX")
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/$slug"
cp -R src languages emag-woocommerce.php uninstall.php readme.txt LICENSE wpml-config.xml "$stage/$slug/"
# WordPress.org accepts the tested WordPress version only in readme.txt.
sed '/^ \* Tested up to:/d' emag-woocommerce.php > "$stage/$slug/emag-woocommerce.php"
cd "$stage"
rm -f "../$slug-$version.zip"
zip -q -r "../$slug-$version.zip" "$slug" -x '*/.DS_Store'
echo "Built dist/$slug-$version.zip"

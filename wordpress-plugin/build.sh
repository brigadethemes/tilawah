#!/usr/bin/env bash
# Builds the installable plugin zip: copies the web app into tilawah/app and zips the plugin.
# Usage: ./build.sh            -> dist/tilawah.zip
set -euo pipefail
cd "$(dirname "$0")"
rm -rf tilawah/app && mkdir -p tilawah/app
cp -R ../web/css ../web/js ../web/icons ../web/index.html tilawah/app/
mkdir -p dist && rm -f dist/tilawah.zip
zip -qr dist/tilawah.zip tilawah -x '*.DS_Store'
echo "Built $(pwd)/dist/tilawah.zip"

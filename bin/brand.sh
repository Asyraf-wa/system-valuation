#!/usr/bin/env bash
# Rebuild the logo files, app icons and the link-preview image in public/assets (Docker, nothing to install).
# Adapted from CTP-Theme bin/brand.sh (MIT); the builder is tools/brand/build.mjs.
#
#   bin/brand.sh
#   bin/brand.sh "COSTRA" "#2DD4BF" "#0F766E" "Headline" "Second line"
#
# Arguments: wordmark, mark colour on dark, mark colour on light / icon tile, preview headline,
# preview second line. The mark is the <polyline> in public/assets/brand/mark.svg (the CTP-Theme mark).
set -euo pipefail
cd "$(dirname "$0")/.."

cfg() { sed -n "s/^const $1 = '\(.*\)';.*/\1/p" public/includes/config.php | sed "s/\\\\'/'/g"; }
wordmark="${1:-$(cfg APP_WORDMARK)}"
light="${2:-#2DD4BF}"
deep="${3:-#0F766E}"
tagline="${4:-Kos, nilai dan harga sistem perisian, dengan bukti di sebalik setiap angka.}"
subline="${5:-$(cfg APP_NAME) · cost strategy}"

# public/ is mounted as /project (the layout build.mjs expects); the builder and its node_modules stay in tools/brand.
docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp \
    -v "$PWD/public":/project -v "$PWD/tools/brand":/project/bin/brand -w /project/bin/brand \
    mcr.microsoft.com/playwright:v1.49.0-noble \
    sh -c '[ -d node_modules/opentype.js ] || npm install --silent --no-audit --no-fund; node build.mjs "$@"' _ \
    "$wordmark" "$light" "$deep" "$tagline" "$subline" "$(cfg APP_NAME)"
echo "Done: public/assets/brand and public/assets/img."

#!/usr/bin/env bash
# Browser tests for the web UI in Docker (no Node needed). Adapted from CTP-Theme tests/run.sh (MIT).
#   bin/ui-test.sh            accessibility (axe-core, WCAG 2.2 AA) for every page, theme, accent and width
#   bin/ui-test.sh quick      same, default accent only
#   bin/ui-test.sh lighthouse performance, accessibility, best practices, SEO (budget: mobile ≥ 90, desktop ≥ 95)
#   bin/ui-test.sh print      report print layout (F9); PDFs in tests/ui/out/
set -euo pipefail
cd "$(dirname "$0")/.."

PORT="${TEST_PORT:-8161}"
NAME="costra-ui-test-$$"
PHP_IMAGE="php:8.3-cli"
PW_IMAGE="mcr.microsoft.com/playwright:v1.49.0-noble"
what="${1:-all}"
tmp="$(mktemp -d)"

# The test server saves contributions to a temporary folder, never data/private.
docker run -d --rm --name "$NAME" -p "$PORT:8000" -e SV_CONTRIBUTIONS_DIR=/tmp/contrib -v "$PWD":/app -w /app/public "$PHP_IMAGE" php -S 0.0.0.0:8000 router.php >/dev/null
trap 'docker stop "$NAME" >/dev/null 2>&1 || true; rm -rf "$tmp"' EXIT
sleep 1

browser() {
    docker run --rm --network host --ipc=host --user "$(id -u):$(id -g)" -e HOME=/tmp -e BASE_URL="http://localhost:$PORT" \
        -v "$PWD/tests/ui":/tests -w /tests "$PW_IMAGE" \
        sh -c "[ -d node_modules/axe-core ] || npm install --silent --no-audit --no-fund; ${3:-true}; node $1 ${2:-}"
}

case "$what" in
  all)        browser a11y.mjs ;;
  quick)      browser a11y.mjs --quick ;;
  lighthouse) browser lighthouse.mjs "" "[ -d node_modules/lighthouse ] || npm install --silent --no-audit --no-fund --no-save lighthouse@12.2.1" ;;
  print)      browser print.mjs ;;
  *) echo "Usage: bin/ui-test.sh [all|quick|lighthouse|print]"; exit 1 ;;
esac

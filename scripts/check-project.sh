#!/usr/bin/env bash
set -euo pipefail

echo "=== Project Configuration, Security, URL & Asset Checks ==="
php scripts/verify-ci.php

if command -v node >/dev/null 2>&1; then
  echo "=== JavaScript Syntax Validation ==="
  JS_COUNT=0
  while IFS= read -r -d '' jsfile; do
    JS_COUNT=$((JS_COUNT + 1))
    node --check "$jsfile"
  done < <(find admin/assets/js assets/js -type f -name '*.js' -print0)
  echo "Validated ${JS_COUNT} JavaScript files with node --check."
else
  echo "Note: Node.js not available; skipping JS syntax check."
fi

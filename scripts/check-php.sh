#!/usr/bin/env bash
set -euo pipefail

echo "=== PHP Runtime & Syntax Validation ==="
php -v

REQUIRED_EXTS=("curl" "fileinfo" "gd" "json" "mbstring" "openssl" "session" "zlib")
LOADED_EXTS=$(php -m | tr '[:upper:]' '[:lower:]')
for ext in "${REQUIRED_EXTS[@]}"; do
  if ! echo "${LOADED_EXTS}" | grep -qx "${ext}"; then
    echo "ERROR: Required PHP extension missing: ${ext}" >&2
    exit 1
  fi
done
echo "Verified PHP extensions: ${REQUIRED_EXTS[*]}"

ERRORS=0
COUNT=0
while IFS= read -r -d '' file; do
  COUNT=$((COUNT + 1))
  if ! php -l "$file" >/dev/null; then
    php -l "$file"
    ERRORS=$((ERRORS + 1))
  fi
done < <(find . -type f -name '*.php' -not -path './backups/*' -not -path './.git/*' -print0)

echo "Checked ${COUNT} PHP files (${ERRORS} errors)."
if [ "$ERRORS" -ne 0 ]; then
  exit 1
fi

#!/usr/bin/env bash
# Download third-party assets into public/vendor for offline use.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

mkdir -p public/vendor/bootstrap/css public/vendor/bootstrap/js
mkdir -p public/vendor/bootstrap-icons/fonts
mkdir -p public/vendor/lucide
mkdir -p public/vendor/tom-select/css public/vendor/tom-select/js
mkdir -p public/fonts/noto-nastaliq-urdu

curl -fsSL -o public/vendor/bootstrap/css/bootstrap.min.css \
  "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
curl -fsSL -o public/vendor/bootstrap/js/bootstrap.bundle.min.js \
  "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
curl -fsSL -o public/vendor/bootstrap-icons/bootstrap-icons.min.css \
  "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
curl -fsSL -o public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2 \
  "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2"
curl -fsSL -o public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff \
  "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff"
curl -fsSL -o public/vendor/lucide/lucide.min.js \
  "https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"
curl -fsSL -o public/vendor/tom-select/css/tom-select.bootstrap5.min.css \
  "https://cdn.jsdelivr.net/npm/tom-select@2.4.1/dist/css/tom-select.bootstrap5.min.css"
curl -fsSL -o public/vendor/tom-select/js/tom-select.complete.min.js \
  "https://cdn.jsdelivr.net/npm/tom-select@2.4.1/dist/js/tom-select.complete.min.js"
curl -fsSL -o public/fonts/noto-nastaliq-urdu/noto-nastaliq-urdu-400.woff2 \
  "https://cdn.jsdelivr.net/npm/@fontsource/noto-nastaliq-urdu@5.0.8/files/noto-nastaliq-urdu-arabic-400-normal.woff2"
curl -fsSL -o public/fonts/noto-nastaliq-urdu/noto-nastaliq-urdu-600.woff2 \
  "https://cdn.jsdelivr.net/npm/@fontsource/noto-nastaliq-urdu@5.0.8/files/noto-nastaliq-urdu-arabic-600-normal.woff2"

echo "Vendor assets updated in public/vendor and public/fonts/noto-nastaliq-urdu"

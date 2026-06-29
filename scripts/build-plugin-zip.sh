#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSION="$(grep -m1 'Version:' "$ROOT/zanini-site-abilities.php" | sed 's/.*Version:[[:space:]]*//' | tr -d '[:space:]')"
SLUG="zanini-site-abilities"
BUILD_DIR="$(mktemp -d)"
OUT="$ROOT/dist/${SLUG}-${VERSION}.zip"

mkdir -p "$ROOT/dist"
rm -rf "$BUILD_DIR/$SLUG"
mkdir -p "$BUILD_DIR/$SLUG"

rsync -a \
	--exclude '.git' \
	--exclude 'dist' \
	--exclude 'vendor' \
	--exclude '.DS_Store' \
	"$ROOT/" "$BUILD_DIR/$SLUG/"

cd "$BUILD_DIR"
zip -rq "$OUT" "$SLUG"

echo "Built $OUT"
unzip -l "$OUT" | head -20

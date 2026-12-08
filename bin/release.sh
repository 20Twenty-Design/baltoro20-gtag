#!/usr/bin/env bash
# Usage: bin/release.sh 1.0.1
# Bumps the version in baltoro20-gtag.php, commits, tags v1.0.1 and pushes.
# GitHub Actions then builds baltoro20-gtag.zip and publishes the release.
set -euo pipefail

VERSION="${1:-}"
FILE="baltoro20-gtag.php"

if [[ ! "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "Usage: bin/release.sh X.Y.Z" >&2
  exit 1
fi

cd "$(dirname "$0")/.."

if [[ -n "$(git status --porcelain)" ]]; then
  echo "Working tree not clean. Commit or stash first." >&2
  exit 1
fi

if git rev-parse "v$VERSION" >/dev/null 2>&1; then
  echo "Tag v$VERSION already exists." >&2
  exit 1
fi

# Portable in-place edit (macOS + Linux).
perl -pi -e "s/^( \* Version:\s+).*/\${1}$VERSION/" "$FILE"
perl -pi -e "s/(define\( 'BALTORO20_GTAG_VERSION', ')[^']*(' \);)/\${1}$VERSION\${2}/" "$FILE"

git add "$FILE"
git commit -m "Release v$VERSION"
git tag -a "v$VERSION" -m "v$VERSION"
git push origin HEAD "v$VERSION"

echo "Pushed v$VERSION. Watch the build: gh run watch"

#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DATE_STAMP="$(date +%Y%m%d-%H%M)"
BUILD_DIR="${ROOT_DIR}/build/package-beta1-${DATE_STAMP}"
WORKTREE_DIR="${BUILD_DIR}/worktree"
DIST_DIR="${ROOT_DIR}/dist/beta1"
ZIP_NAME="crm-beta1-${DATE_STAMP}.zip"

cleanup() {
  if git -C "${ROOT_DIR}" worktree list | grep -q "${WORKTREE_DIR}"; then
    git -C "${ROOT_DIR}" worktree remove --force "${WORKTREE_DIR}" >/dev/null 2>&1 || true
  fi
  rm -rf "${BUILD_DIR}"
}
trap cleanup EXIT

mkdir -p "${BUILD_DIR}"

git -C "${ROOT_DIR}" worktree add --detach "${WORKTREE_DIR}" HEAD >/dev/null

cd "${WORKTREE_DIR}"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
npm ci
npm run build

if [ ! -f "${WORKTREE_DIR}/public/build/manifest.json" ]; then
  echo "Error: Vite manifest not found at public/build/manifest.json. Run npm run build." >&2
  exit 1
fi

rm -rf "${DIST_DIR}"
mkdir -p "${DIST_DIR}/public_html" "${DIST_DIR}/app" "${DIST_DIR}/deploy"

rsync -a \
  --exclude=".git" \
  --exclude="node_modules" \
  --exclude="tests" \
  --exclude=".env" \
  --exclude="public" \
  --exclude="dist" \
  --exclude="build" \
  --exclude="storage/logs" \
  --exclude="storage/framework/cache" \
  --exclude="storage/framework/sessions" \
  --exclude="storage/framework/views" \
  "${WORKTREE_DIR}/" "${DIST_DIR}/app/"

rsync -a \
  --exclude=".git" \
  "${WORKTREE_DIR}/public/" "${DIST_DIR}/public_html/"

if [ ! -f "${DIST_DIR}/public_html/.htaccess" ]; then
  echo "Error: public_html/.htaccess is missing in the package." >&2
  exit 1
fi

if [ ! -f "${DIST_DIR}/public_html/build/manifest.json" ]; then
  echo "Error: public_html/build/manifest.json is missing in the package." >&2
  exit 1
fi

if [ -f "${DIST_DIR}/app/.env" ]; then
  echo "Error: .env was included in the package. Aborting." >&2
  exit 1
fi

INDEX_FILE="${DIST_DIR}/public_html/index.php"
perl -pi -e "s#__DIR__.'/../storage/#__DIR__.'/../app/storage/#g" "${INDEX_FILE}"
perl -pi -e "s#__DIR__.'/../vendor/#__DIR__.'/../app/vendor/#g" "${INDEX_FILE}"
perl -pi -e "s#__DIR__.'/../bootstrap/#__DIR__.'/../app/bootstrap/#g" "${INDEX_FILE}"

cp "${ROOT_DIR}/deploy/README_DEPLOY.md" "${DIST_DIR}/deploy/README_DEPLOY.md"
cp "${ROOT_DIR}/deploy/env.example.production" "${DIST_DIR}/deploy/env.example.production"

mkdir -p "${ROOT_DIR}/dist"
(
  cd "${ROOT_DIR}/dist"
  rm -f "${ZIP_NAME}"
  zip -r "${ZIP_NAME}" "beta1" -x "*.DS_Store"
)

echo "Package created: ${ROOT_DIR}/dist/${ZIP_NAME}"
echo "Included:"
echo " - public_html (index.php, .htaccess, build assets)"
echo " - app (Laravel app, vendor, storage, bootstrap)"
echo " - deploy (README_DEPLOY.md, env.example.production)"

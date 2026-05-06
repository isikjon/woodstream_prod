#!/bin/zsh

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
BUILD_DIR="$ROOT_DIR/build/thick-dmg"
STAGE_DIR="$BUILD_DIR/stage"
DMG_ROOT="$BUILD_DIR/dmg-root"
APP_NAME="Woodstream Local Publisher"
APP_BUNDLE="$STAGE_DIR/${APP_NAME}.app"
CONTENTS_DIR="$APP_BUNDLE/Contents"
MACOS_DIR="$CONTENTS_DIR/MacOS"
RESOURCES_DIR="$CONTENTS_DIR/Resources"
RUNTIME_DIR="$RESOURCES_DIR/runtime"
PHP_RUNTIME_DIR="$RUNTIME_DIR/php"
NODE_RUNTIME_DIR="$RUNTIME_DIR/node"
TEMPLATE_DIR="$RESOURCES_DIR/project-template"
VERSION="${1:-$(date +%Y.%m.%d-%H%M%S)}"
DMG_PATH="$ROOT_DIR/dist/${APP_NAME// /-}-${VERSION}.dmg"

mkdir -p "$BUILD_DIR" "$STAGE_DIR" "$DMG_ROOT" "$ROOT_DIR/dist"
rm -rf "$APP_BUNDLE" "$DMG_ROOT"
mkdir -p "$DMG_ROOT"

mkdir -p "$MACOS_DIR" "$RESOURCES_DIR" "$RUNTIME_DIR" "$NODE_RUNTIME_DIR" "$TEMPLATE_DIR"

echo "==> Building portable PHP runtime"
python3 "$ROOT_DIR/scripts/build-portable-php-runtime.py" "$PHP_RUNTIME_DIR" "$(which php)"

echo "==> Bundling Node runtime"
cp "$(which node)" "$NODE_RUNTIME_DIR/node"
chmod +x "$NODE_RUNTIME_DIR/node"

echo "==> Preparing project template"
rsync -a \
  --prune-empty-dirs \
  --include='/app/***' \
  --include='/bootstrap/***' \
  --include='/config/***' \
  --include='/database/***' \
  --include='/public/***' \
  --include='/resources/***' \
  --include='/routes/***' \
  --include='/scripts/***' \
  --include='/vendor/***' \
  --include='/artisan' \
  --include='/composer.json' \
  --include='/composer.lock' \
  --include='/.env.example' \
  --exclude='*' \
  "$ROOT_DIR/" "$TEMPLATE_DIR/"

mkdir -p \
  "$TEMPLATE_DIR/storage/app/local-vk-automation" \
  "$TEMPLATE_DIR/storage/app/tg-queue/images" \
  "$TEMPLATE_DIR/storage/framework/cache/data" \
  "$TEMPLATE_DIR/storage/framework/sessions" \
  "$TEMPLATE_DIR/storage/framework/views" \
  "$TEMPLATE_DIR/storage/logs" \
  "$TEMPLATE_DIR/bootstrap/cache"

python3 - <<'PY' > "$RESOURCES_DIR/default.env"
import base64, os
key = base64.b64encode(os.urandom(32)).decode()
print(f"""APP_NAME=Woodstream
APP_ENV=local
APP_KEY=base64:{key}
APP_DEBUG=true
APP_URL=http://127.0.0.1:8011
LOG_CHANNEL=stack
LOG_LEVEL=debug
CACHE_STORE=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120
LOCAL_VK_PUBLISHER_ENABLED=true
""")
PY

echo "$VERSION" > "$RESOURCES_DIR/app-version.txt"

cp "$ROOT_DIR/packaging/macos/launcher.sh" "$MACOS_DIR/woodstream-local-publisher"
chmod +x "$MACOS_DIR/woodstream-local-publisher"

cat > "$CONTENTS_DIR/Info.plist" <<PLIST
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>CFBundleDisplayName</key>
    <string>$APP_NAME</string>
    <key>CFBundleExecutable</key>
    <string>woodstream-local-publisher</string>
    <key>CFBundleIdentifier</key>
    <string>com.woodstream.localpublisher</string>
    <key>CFBundleInfoDictionaryVersion</key>
    <string>6.0</string>
    <key>CFBundleName</key>
    <string>$APP_NAME</string>
    <key>CFBundlePackageType</key>
    <string>APPL</string>
    <key>CFBundleShortVersionString</key>
    <string>${VERSION%%-*}</string>
    <key>CFBundleVersion</key>
    <string>1</string>
    <key>LSMinimumSystemVersion</key>
    <string>12.0</string>
    <key>NSAppleEventsUsageDescription</key>
    <string>Приложение управляет Google Chrome, Finder и WhatsApp Desktop для локальной публикации постов.</string>
</dict>
</plist>
PLIST

echo "==> Cleaning quarantine attributes"
xattr -dr com.apple.quarantine "$APP_BUNDLE" || true

echo "==> Ad-hoc signing bundled executables and libraries"
while IFS= read -r file; do
  codesign --force --sign - "$file"
done < <(find "$APP_BUNDLE" -type f \( -name '*.dylib' -o -name '*.so' -o -path '*/MacOS/*' -o -name 'php' -o -name 'node' \))

echo "==> Ad-hoc signing app bundle"
codesign --force --sign - "$APP_BUNDLE"
codesign --verify --deep --strict --verbose=2 "$APP_BUNDLE"

echo "==> Verifying bundled runtimes"
export DYLD_LIBRARY_PATH="$PHP_RUNTIME_DIR/lib"
export PHPRC="$PHP_RUNTIME_DIR/etc"
"$PHP_RUNTIME_DIR/bin/php" -v >/dev/null
"$NODE_RUNTIME_DIR/node" -v >/dev/null

echo "==> Verifying packaged Laravel route"
export PATH="$NODE_RUNTIME_DIR:/usr/bin:/bin:/usr/sbin:/sbin:$PATH"
export WOODSTREAM_NODE_BINARY="$NODE_RUNTIME_DIR/node"
export LOCAL_VK_PUBLISHER_ENABLED=true
export APP_ENV=local
cd "$TEMPLATE_DIR"
"$PHP_RUNTIME_DIR/bin/php" artisan route:list --path=local-vk-publisher >/dev/null

echo "==> Building DMG"
cp -R "$APP_BUNDLE" "$DMG_ROOT/"
ln -s /Applications "$DMG_ROOT/Applications"
rm -f "$DMG_PATH"
hdiutil create \
  -volname "$APP_NAME" \
  -srcfolder "$DMG_ROOT" \
  -ov \
  -format UDZO \
  "$DMG_PATH" >/dev/null

echo "==> Done"
du -sh "$APP_BUNDLE" "$DMG_PATH"
echo "DMG: $DMG_PATH"

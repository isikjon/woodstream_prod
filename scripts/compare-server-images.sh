#!/usr/bin/env bash
set -euo pipefail

HOST="${1:-wood}"
DOMAIN="${DOMAIN:-https://woodstream.online}"
PUBLIC_ROOT="${PUBLIC_ROOT:-/var/www/wood/data/www/woodstream.online/public}"
LIMIT="${LIMIT:-30}"

ssh "$HOST" "bash -s" -- "$PUBLIC_ROOT" "$DOMAIN" "$LIMIT" <<'REMOTE'
set -euo pipefail

public_root="$1"
domain="${2%/}"
limit="$3"

img_dir="$public_root/img"
uploads_dir="$public_root/images/uploads"
originals_dir="$public_root/images/uploads/originals"
watermarks_dir="$public_root/img/watermarks"
watermarks_pro_dir="$public_root/img/watermarks_pro"

is_image_name() {
  case "$1" in
    *.jpg|*.JPG|*.jpeg|*.JPEG|*.png|*.PNG|*.webp|*.WEBP|*.gif|*.GIF) return 0 ;;
    *) return 1 ;;
  esac
}

hash_file() {
  if command -v sha256sum >/dev/null 2>&1; then
    sha256sum "$1" | awk '{print $1}'
  else
    shasum -a 256 "$1" | awk '{print $1}'
  fi
}

size_file() {
  stat -c '%s' "$1" 2>/dev/null || stat -f '%z' "$1"
}

url_for() {
  local file="$1"
  local rel="${file#"$public_root"/}"
  printf '%s/%s\n' "$domain" "$rel"
}

printf 'Public root: %s\n' "$public_root"
printf '\nTop folders:\n'
for dir in "$uploads_dir" "$originals_dir" "$watermarks_dir" "$watermarks_pro_dir" "$img_dir" "$public_root/images"; do
  [ -d "$dir" ] || continue
  printf '%8s  %s\n' "$(du -sh "$dir" 2>/dev/null | awk '{print $1}')" "$dir"
done

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT

printf '\nPairs by same basename, with hashes:\n'
printed=0
find "$uploads_dir" "$originals_dir" -maxdepth 1 -type f 2>/dev/null | while IFS= read -r src; do
  name="$(basename "$src")"
  is_image_name "$name" || continue

  for candidate_dir in "$watermarks_dir" "$watermarks_pro_dir"; do
    candidate="$candidate_dir/$name"
    [ -f "$candidate" ] || continue

    src_size="$(size_file "$src")"
    cand_size="$(size_file "$candidate")"
    src_hash="$(hash_file "$src")"
    cand_hash="$(hash_file "$candidate")"

    {
      printf '\n--- %s ---\n' "$name"
      printf 'A %10s  %s  %s\n' "$src_size" "${src_hash:0:16}" "$(url_for "$src")"
      printf 'B %10s  %s  %s\n' "$cand_size" "${cand_hash:0:16}" "$(url_for "$candidate")"
      if [ "$src_hash" = "$cand_hash" ]; then
        printf 'RESULT: byte-identical\n'
      else
        printf 'RESULT: same filename, different bytes (processed/watermarked variant)\n'
      fi
    } >> "$tmp"

    printed=$((printed + 1))
    [ "$printed" -ge "$limit" ] && break 2
  done
done

if [ -s "$tmp" ]; then
  cat "$tmp"
else
  printf 'No same-basename pairs found in the sampled top-level folders.\n'
fi

printf '\nQuick standalone samples from /img/products and /images/uploads:\n'
find "$public_root/img/products" "$uploads_dir" -type f 2>/dev/null | while IFS= read -r file; do
  name="$(basename "$file")"
  is_image_name "$name" || continue
  printf '%s\n' "$(url_for "$file")"
done | head -n "$limit"
REMOTE

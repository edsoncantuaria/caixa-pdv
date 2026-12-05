#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
FRAMES="$ROOT/docs/assets/frames"
OUT="$ROOT/docs/assets/preview.gif"
mkdir -p "$FRAMES"

# Usa frames nomeados frame-*.png (gerados pelo spec de screenshots) ou cai nas capturas principais.
if ! ls "$FRAMES"/frame-*.png >/dev/null 2>&1; then
  # fallback: monta a partir das capturas principais
  cp "$ROOT/docs/screenshots/landing-desktop.png" "$FRAMES/frame-01.png"
  cp "$ROOT/docs/screenshots/pdv-desktop.png" "$FRAMES/frame-02.png"
  cp "$ROOT/docs/screenshots/recibo-desktop.png" "$FRAMES/frame-03.png"
fi

/usr/bin/ffmpeg -y -framerate 1 -pattern_type glob -i "$FRAMES/frame-*.png" \
  -vf "scale=960:-1:flags=lanczos,split[s0][s1];[s0]palettegen=max_colors=128[p];[s1][p]paletteuse=dither=bayer" \
  -loop 0 "$OUT"

# Garante < 8MB
size=$(stat -c%s "$OUT")
if [ "$size" -gt 8000000 ]; then
  echo "GIF acima de 8MB ($size bytes)" >&2
  exit 1
fi
echo "GIF gerado: $OUT ($size bytes)"

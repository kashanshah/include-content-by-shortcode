#!/bin/sh
# Render an SVG to PNG at an exact size with headless Chrome. Usage: render.sh in.svg out.png W H [scale]
IN=$1; OUT=$2; W=$3; H=$4; SCALE=${5:-1}
TMP=$(mktemp -d)
cat > "$TMP/page.html" <<HTML
<!doctype html><html><head><meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;800&display=block" rel="stylesheet">
<style>html,body{margin:0;padding:0;overflow:hidden}img,svg{display:block;width:${W}px;height:${H}px}</style></head>
<body>$(cat "$IN")</body></html>
HTML
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --hide-scrollbars --user-data-dir="$TMP/p" \
  --force-device-scale-factor=$SCALE --window-size=$W,$H --virtual-time-budget=5000 --screenshot="$OUT" "file://$TMP/page.html" >/dev/null 2>&1
rm -rf "$TMP"

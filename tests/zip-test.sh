#!/bin/sh
# Installeert de zip, vult gegevens in, verwijdert de plug-in en installeert opnieuw.
# Gebruik: tests/zip-test.sh [wp-versie] [php-versie]
set -eu
map=$(cd "$(dirname "$0")/.." && pwd)
uit=$(mktemp -d)
trap 'rm -rf "$uit"' EXIT
node -e '
const fs = require("fs");
const [ bron, doel ] = process.argv.slice(1);
const b = JSON.parse(fs.readFileSync(bron));
const stap = (n) => ({ step: "runPHP", code: `<?php $stap = "${n}"; ob_start(); try { require "/tests/zip-stappen.php"; } finally { file_put_contents("/uit/uit.txt", ob_get_clean(), FILE_APPEND); }` });
b.steps = [ ...b.steps.filter((s) => s.step !== "activatePlugin" && s.step !== "runPHP"), stap("installeer"),
	...b.steps.filter((s) => s.step === "runPHP"), stap("vul"), stap("verwijder"), stap("weg"), stap("installeer"), stap("terug") ];
fs.writeFileSync(doel, JSON.stringify(b));
' "$map/tests/blueprint.json" "$uit/b.json"
status=0
${PLAYGROUND:-npx @wp-playground/cli} run-blueprint --wp="${1:-7.2}" --php="${2:-8.3}" --verbosity=quiet \
	--mount="$map/tests:/tests" --mount="$uit:/uit" \
	--mount="$map/baptistengemeente-de-schutse.zip:/zip/plugin.zip" --blueprint="$uit/b.json" >"$uit/log" 2>&1 || status=1
cat "$uit/uit.txt" 2>/dev/null || status=1
[ $status = 0 ] && grep -q 'Klaar: gegevens terug' "$uit/uit.txt" || { head -20 "$uit/log"; exit 1; }

#!/bin/sh
# Zet een gevulde website met de echte versie 1.39.0 over naar kerkagenda.zip en vergelijkt alles ervoor en erna.
# "zip" uploadt de nieuwe naast de oude, "knop" gebruikt de updateknop van WordPress.
# Gebruik: tests/overstap.sh [wp-versie] [php-versie] [zip|knop]
set -eu
map=$(cd "$(dirname "$0")/.." && pwd)
weg=${3:-zip}
uit=$(mktemp -d)
trap 'rm -rf "$uit"' EXIT
git -C "$map" archive --format=zip -o "$uit/oud.zip" v1.39.0 baptistengemeente-de-schutse
node -e '
const fs = require("fs");
const [ bron, doel, weg ] = process.argv.slice(1);
const b = JSON.parse(fs.readFileSync(bron));
const stap = (n) => ({ step: "runPHP", code: `<?php $stap = "${n}"; $weg = "${weg}"; ob_start(); try { require "/tests/overstap-stappen.php"; } finally { file_put_contents("/uit/uit.txt", ob_get_clean(), FILE_APPEND); }` });
b.steps = [ ...b.steps.filter((s) => s.step !== "activatePlugin" && s.step !== "runPHP"), stap("oud"),
	...b.steps.filter((s) => s.step === "runPHP"), ...[ "vul", "voor", "over", "activeer", "na", "weer", "uit", "klaar" ].map(stap) ];
fs.writeFileSync(doel, JSON.stringify(b));
' "$map/tests/blueprint.json" "$uit/b.json" "$weg"
status=0
nice -n 15 ${PLAYGROUND:-npx @wp-playground/cli} run-blueprint --wp="${1:-7.2}" --php="${2:-8.3}" --verbosity=quiet \
	--mount="$map/tests:/tests" --mount="$uit:/uit" --mount="$uit/oud.zip:/zip/oud.zip" \
	--mount="$map/kerkagenda.zip:/zip/nieuw.zip" --blueprint="$uit/b.json" >"$uit/log" 2>&1 || status=1
cat "$uit/uit.txt" 2>/dev/null || status=1
[ $status = 0 ] && grep -q 'Klaar: overgestapt' "$uit/uit.txt" || { head -20 "$uit/log"; exit 1; }

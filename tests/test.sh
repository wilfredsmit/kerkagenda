#!/bin/sh
# Draait elk testbestand in een eigen WordPress Playground, twee tegelijk zodat de computer bruikbaar blijft.
# Sneller kan met bijvoorbeeld TEGELIJK=4 ervoor.
# Gebruik: tests/test.sh [wp-versie] [php-versie]
set -eu
map=$(cd "$(dirname "$0")/.." && pwd)
uit=$(mktemp -d)
trap 'rm -rf "$uit"' EXIT

draai() {
	node -e '
	const fs = require("fs");
	const [ bron, test, doel ] = process.argv.slice(1);
	const b = JSON.parse(fs.readFileSync(bron));
	b.steps.push({ step: "runPHP", code: `<?php ob_start(); try { require "/tests/${test}"; } finally { file_put_contents("/uit/${test}.txt", ob_get_clean()); }` });
	fs.writeFileSync(doel, JSON.stringify(b));
	' "$map/tests/blueprint.json" "$1" "$uit/$1.json"
	nice -n 15 ${PLAYGROUND:-npx @wp-playground/cli} run-blueprint --wp="$wp" --php="$php" --verbosity=quiet \
		--mount="$map/kerkagenda:/wordpress/wp-content/plugins/kerkagenda" \
		--mount="$map/tests:/tests" --mount="$uit:/uit" --blueprint="$uit/$1.json" >"$uit/$1.log" 2>&1
}

wp=${1:-7.2}
php=${2:-8.3}
status=0
for script in "$map"/kerkagenda/*/*.js; do
	node --check "$script" || status=1
done
taken=
aantal=0
for bestand in "$map"/tests/*-test.php; do
	draai "$(basename "$bestand")" &
	taken="$taken $!"
	aantal=$((aantal + 1))
	if [ "$aantal" -ge "${TEGELIJK:-2}" ]; then
		for taak in $taken; do
			wait "$taak" || status=1
		done
		taken=
		aantal=0
	fi
done
for taak in $taken; do
	wait "$taak" || status=1
done
for bestand in "$map"/tests/*-test.php; do
	naam=$(basename "$bestand")
	echo "== $naam"
	cat "$uit/$naam.txt" 2>/dev/null || { echo "FOUT  test is niet gestart"; head -20 "$uit/$naam.log"; }
done
exit $status

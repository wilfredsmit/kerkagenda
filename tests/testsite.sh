#!/bin/sh
# Testsite op http://127.0.0.1:9400. De gegevens blijven bewaard in .testsite/.
set -eu
cd "$(dirname "$0")/.."
site="$PWD/.testsite"
modus=download-and-install
[ -f "$site/wp-includes/version.php" ] && modus=install-from-existing-files-if-needed
mkdir -p "$site"
node -e '
const fs = require("fs");
const b = JSON.parse(fs.readFileSync("tests/blueprint.json"));
b.steps.push({ step: "runPHP", code: "<?php require \"/tests/voorbeelden.php\";" });
fs.writeFileSync(".testsite/blueprint.json", JSON.stringify(b));
'
exec npx --yes @wp-playground/cli server --wp=7.2 --php=8.3 --port=9400 --wordpress-install-mode="$modus" \
	--mount-before-install="$site:/wordpress" \
	--mount="$PWD/baptistengemeente-de-schutse:/wordpress/wp-content/plugins/baptistengemeente-de-schutse" \
	--mount="$PWD/tests:/tests" --blueprint="$site/blueprint.json"

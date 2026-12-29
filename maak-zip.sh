#!/bin/sh
# Maakt kerkagenda.zip met alleen de plug-inmap.
set -eu
cd "$(dirname "$0")"
rm -f kerkagenda.zip
zip -rqX kerkagenda.zip kerkagenda -x '*/.*'
unzip -l kerkagenda.zip

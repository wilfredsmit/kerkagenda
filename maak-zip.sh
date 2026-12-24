#!/bin/sh
# Maakt baptistengemeente-de-schutse.zip met alleen de plug-inmap.
set -eu
cd "$(dirname "$0")"
rm -f baptistengemeente-de-schutse.zip
zip -rqX baptistengemeente-de-schutse.zip baptistengemeente-de-schutse -x '*/.*'
unzip -l baptistengemeente-de-schutse.zip

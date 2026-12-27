#!/bin/bash
# Browser tests of the current code: bash dev/env/e2e.sh <name>[,<name>…]   ·   SQLITE=1 on the SQLite site   ·   no name = all
. "$(dirname "$0")/common.sh"
start_servers
[ "${SQLITE:-0}" = 1 ] && { SITE="$SITESQ"; BASE="http://127.0.0.1:$PORT/nunextsq/"; }
sync_site "$SITE"; sleep 4      # OPcache
cd "$PROJECT" && ONLY="${1:-}" BASE="$BASE" DB="${NU_TESTDB:-$([ "${SQLITE:-0}" = 1 ] && echo "$DBNAME" || echo "-unu -pnu $DBNAME")}" SITE="$SITE" \
	PKG="$(dirname "$PROJECT")/nunext.zip" NODE_PATH="$(npm root -g)" node dev/tests/e2e.js

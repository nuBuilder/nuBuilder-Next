#!/bin/bash
# Release gate (only when the owner says "gate"); it runs in the background, about 90 minutes – never stop it (the tests restore the database):
#   bash dev/env/gate.sh start <version> <changes.txt> ["title"]
#   bash dev/env/gate.sh wait        waits at most 9.5 minutes and shows failures + the last line; repeat until it says ENDED
. "$(dirname "$0")/common.sh"
LOG="$ENVDIR/gate.log"
case "${1:-}" in
start)
	[ -n "${2:-}" ] && [ -f "${3:-}" ] || { echo "usage: gate.sh start <version> <changes.txt> [title]"; exit 2; }
	NOTES="$(realpath "$3")"; start_servers; cd "$PROJECT" || exit 1
	export NUNEXT_TEST_SITE="$SITE" NUNEXT_TEST_BASE="$BASE" NUNEXT_TEST_NUB="http://127.0.0.1:$PORT2/" NUNEXT_TEST_DB="-unu -pnu $DBNAME"
	[ -f "$ENVDIR/f45/nubuilder4.sql" ] && export OLD_DUMP="$ENVDIR/f45/nubuilder4.sql"
	setsid nohup python3 dev/release.py "$2" "${4:-Release gate}" "$NOTES" --gate > "$LOG" 2>&1 < /dev/null &
	echo $! > "$ENVDIR/gate.pid"; echo "started, log: $LOG" ;;
wait)
	for _ in $(seq 1 114); do kill -0 "$(cat "$ENVDIR/gate.pid")" 2>/dev/null || { echo ENDED; break; }; sleep 5; done
	grep -E "FAIL|REPEATED|Traceback" "$LOG" | tail -8; tail -n 3 "$LOG" ;;
*) echo "usage: gate.sh start <version> <changes.txt> [title] | wait"; exit 2 ;;
esac

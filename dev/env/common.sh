# Shared by the scripts of dev/env/ (sourced). Everything can be set from outside; the defaults put the environment next to the project.
PROJECT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENVDIR="${NU_ENV:-$(dirname "$PROJECT")/testenv}"     # outside the project: never in a zip
DBNAME="${NU_DB:-nutest}"
PORT="${NU_PORT:-8099}"                               # nuBuilder Next, PHP messages shown
PORT2="${NU_PORT2:-8096}"                             # nuBuilder Forte for compat.js, PHP messages not shown
SITE="$ENVDIR/nub/nunext"
SITESQ="$ENVDIR/nub/nunextsq"
BASE="http://127.0.0.1:$PORT/nunext/"

sync_site() {   # sync_site <folder>: the project into a test site; its config, packs and backups stay
	rsync -a --exclude /nuconfig.php --exclude /vendor/packs --exclude /_libsrc --exclude _backup "$PROJECT/" "$1/"
}
start_servers() {   # database and web servers stop between two turns of a session: every script calls this first
	mysqladmin ping >/dev/null 2>&1 || service mariadb start >/dev/null 2>&1
	for _ in $(seq 1 20); do mysqladmin ping >/dev/null 2>&1 && break; sleep 1; done
	local common=(-d upload_max_filesize=32M -d post_max_size=32M)
	curl -s -m 5 -o /dev/null "http://127.0.0.1:$PORT/" || {
		(cd "$ENVDIR/nub" && exec setsid nohup php -d display_errors=1 -d error_reporting=-1 "${common[@]}" -S "127.0.0.1:$PORT" -t .) > "$ENVDIR/srv.log" 2>&1 < /dev/null &
	}
	curl -s -m 5 -o /dev/null "http://127.0.0.1:$PORT2/" || {
		(cd "$ENVDIR/nub" && exec setsid nohup php -d display_errors=0 "${common[@]}" -S "127.0.0.1:$PORT2" -t .) > "$ENVDIR/srv2.log" 2>&1 < /dev/null &
	}
	sleep 2
	curl -s -m 10 -o /dev/null -w "test site: HTTP %{http_code}  $BASE\n" "${BASE}index.php?p=login"
}

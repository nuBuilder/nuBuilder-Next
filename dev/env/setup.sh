#!/bin/bash
# Builds the whole test environment in a new session: MariaDB, nuBuilder Forte, nuBuilder Next inside it (MySQL and SQLite), sample
# applications, library packs, web servers, PHPStan, ESLint, the minifiers. Run it from anywhere: bash dev/env/setup.sh
#   NU_ENV=<folder> NU_DB=<database> NU_PORT / NU_PORT2 change the defaults (dev/env/common.sh); ZAP=1 also fetches OWASP ZAP (~240 MB, gate).
# It never touches an existing environment: remove the folder and the database by hand to start again.
set -euo pipefail
. "$(dirname "$0")/common.sh"
say() { printf '\n== %s\n' "$*"; }
[ ! -e "$ENVDIR/nub" ] || { echo "$ENVDIR/nub is there already – bash dev/env/servers.sh starts it"; exit 1; }
TOOLS="$(dirname "$PROJECT")"
mkdir -p "$ENVDIR"

say "database server"
command -v mariadbd >/dev/null && command -v rsync >/dev/null || { apt-get update -q >/dev/null; DEBIAN_FRONTEND=noninteractive apt-get install -yq mariadb-server rsync >/dev/null; }
mysqladmin ping >/dev/null 2>&1 || service mariadb start >/dev/null
[ -z "$(mysql -N -e "SHOW DATABASES LIKE '$DBNAME'")" ] || { echo "database $DBNAME is there already"; exit 1; }
# all databases: the App cloner, the installer and the reset tests make their own
mysql -e "CREATE DATABASE \`$DBNAME\` CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'nu'@'localhost' IDENTIFIED BY 'nu'; CREATE USER IF NOT EXISTS 'nu'@'127.0.0.1' IDENTIFIED BY 'nu';
	GRANT ALL ON *.* TO 'nu'@'localhost'; GRANT ALL ON *.* TO 'nu'@'127.0.0.1';"

say "nuBuilder Forte (current, and the SQL file of 4.5 for the installer test)"
git clone -q --depth 1 https://github.com/nuBuilder/nuBuilder.git "$ENVDIR/nub"
git -c advice.detachedHead=false clone -q --depth 1 -b RELEASE_4.5.8.3 https://github.com/nuBuilder/nuBuilder.git "$ENVDIR/f45" || echo "4.5 not fetched – the installer test leaves that part out"
sed -E "s/^(\\\$nuConfigDBName *= *)\"[^\"]*\"/\1\"$DBNAME\"/; s/^(\\\$nuConfigDBUser *= *)\"[^\"]*\"/\1\"nu\"/; s/^(\\\$nuConfigDBPassword *= *)\"[^\"]*\"/\1\"nu\"/" "$ENVDIR/nub/nuconfig-sample.php" > "$ENVDIR/nub/nuconfig.php"
# Forte refuses the globeadmin password "nu" since 27 Dec 2026
sed -i -E 's/^(\$nuConfigAllowDefaultPassword *= *)false/\1true/' "$ENVDIR/nub/nuconfig.php"
mysql "$DBNAME" < "$ENVDIR/nub/nubuilder4.sql"

say "library packs (GitHub release \"libraries\")"
mkdir -p "$ENVDIR/packs"; REL=https://github.com/nuBuilder/nuBuilder-Next/releases/download/libraries
curl -sfL -o "$ENVDIR/packs/libraries.json" "$REL/libraries.json" || echo "index not fetched – uppy_upload and the TinyMCE tests are skipped"
if [ -s "$ENVDIR/packs/libraries.json" ]; then
	for f in $(python3 -I -c "import json,sys;print(*[l['file'] for l in json.load(open(sys.argv[1]))['libs'] if l['name'] in ('uppy','tinymce')])" "$ENVDIR/packs/libraries.json"); do
		curl -sfL -o "$ENVDIR/packs/$f" "$REL/$f"
	done
fi

prepare() {   # prepare <site>: own tables, setup wizard done, both sample applications, packs, known passwords
	(cd "$1" && php -r 'require "core/nuapp.php"; NuSchema::allow();
		if (nu_db()->type === "sqlite") { print_r(array_filter(NuDbState::setUp("scripts"))); } else { NuSchema::ensure(); NuMigrate::run(); }
		NuAuth::cliGlobeadmin(); NuSample::install(); NuSampleSet::install("ticket"); NuSetupWizard::markDone(false);
		foreach (array_slice($argv, 1) as $f) if (is_file($f)) NuLibs::install($f, "upload");
		nu_db()->run("UPDATE zzzzsys_user SET sus_login_password = ? WHERE sus_login_name LIKE ?", [password_hash("Test1234!", PASSWORD_BCRYPT), "sample_%"]);
		echo nu_db()->type, ": ", count(nu_db()->tableNames()), " tables, uppy ", NuLibs::activeVersion("uppy") ?: "-", ", tinymce ", NuLibs::activeVersion("tinymce") ?: "-", "\n";' \
		"$ENVDIR"/packs/*.zip)
}
key() { php -r 'echo bin2hex(random_bytes(24));'; }

say "nuBuilder Next on MariaDB"
mkdir -p "$SITE" "$SITESQ"; sync_site "$SITE"
cat > "$SITE/nuconfig.php" <<PHP
<?php
\$nuConfigDBHost = "127.0.0.1"; \$nuConfigDBName = "$DBNAME"; \$nuConfigDBUser = "nu"; \$nuConfigDBPassword = "nu";
\$nuConfigDBGlobeadminUsername = "globeadmin"; \$nuConfigDBGlobeadminPassword = "nu";
\$nuConfigSecretKey = "$(key)";
\$nuConfigDevMode = true; \$nuConfigApi = true; \$nuConfigApiAllowHttp = true; \$nuConfigShowInstaller = false;
PHP
prepare "$SITE"

say "nuBuilder Next on SQLite"
mkdir -p "$ENVDIR/sqdb"; sync_site "$SITESQ"
cat > "$SITESQ/nuconfig.php" <<PHP
<?php
\$nuConfigDBType = "sqlite"; \$nuConfigDBName = "$ENVDIR/sqdb/nunext.db";
\$nuConfigDBGlobeadminUsername = "globeadmin"; \$nuConfigDBGlobeadminPassword = "nu";
\$nuConfigSecretKey = "$(key)";
\$nuConfigDevMode = true; \$nuConfigShowInstaller = false;
PHP
prepare "$SITESQ"
cp "$ENVDIR/sqdb/nunext.db" "$ENVDIR/sqdb/good.db"; mysqldump "$DBNAME" > "$ENVDIR/good.sql"        # to put back a damaged database

say "tools next to the project (release.py finds them there)"
[ -s "$TOOLS/phpstan.phar" ] || curl -sfL -o "$TOOLS/phpstan.phar" https://github.com/phpstan/phpstan/releases/download/2.1.17/phpstan.phar || echo "PHPStan not fetched"
[ -d "$TOOLS/node_modules/eslint" ] || npm install --silent --no-save --prefix "$TOOLS" eslint@9.39.5 globals@15.14.0 terser@5.36.0 lightningcss-cli@1.28.2 >/dev/null 2>&1 || echo "ESLint / minifiers not installed"
if [ "${ZAP:-0}" = 1 ] && [ ! -e "$TOOLS/zap/zap.sh" ]; then
	curl -sfL https://github.com/zaproxy/zaproxy/releases/download/v2.17.0/ZAP_2.17.0_Linux.tar.gz | tar xz -C "$ENVDIR" && mv "$ENVDIR/ZAP_2.17.0" "$TOOLS/zap"
fi

say "servers"; start_servers
echo; echo "ready – globeadmin / nu, sample_anna … / Test1234!  ·  tests: bash dev/env/e2e.sh <name>,<name>"
[ -e "$TOOLS/nunext-signing.key" ] || echo "MISSING: $TOOLS/nunext-signing.key – without it releases are unsigned (ask the owner)"

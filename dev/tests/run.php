<?php
declare(strict_types=1);

/*
 * nuBuilder Next – unit tests without a database or web server (run from the nunext folder):  php dev/tests/run.php
 * Called by dev/release.py before every release. Exit code 1 when a test fails.
 * Browser tests against a test installation: dev/tests/smoke.js (see the comment there).
 */
if (PHP_SAPI !== 'cli') exit;
$cfg = tempnam(sys_get_temp_dir(), 'nucfg');
file_put_contents($cfg, "<?php\n\$nuConfigDBName = 'none'; \$nuConfigTrustProxy = true; \$nuConfigSecretKey = 'test-key';\n");
putenv('NU_CONFIG=' . $cfg);
require dirname(__DIR__, 2) . '/core/nuapp.php';

$fails = 0;
$n = 0;
function check(string $name, bool $ok, string $info = ''): void
{
	global $fails, $n;
	$n++;
	if (!$ok) { $fails++; echo "FAIL $name" . ($info !== '' ? " – $info" : '') . "\n"; }
}

// ---------------------------------------------------------------- SQL classification (demo mode, SQL builder preview)
foreach (['SELECT 1' => true, "SELECT * FROM a JOIN b ON a.x = b.y WHERE s = 'DELETE'" => true, 'WITH x AS (SELECT 1) SELECT * FROM x' => true,
	'SELECT `update` FROM t' => true, '(SELECT 1) UNION (SELECT 2)' => true,
	'WITH x AS (SELECT 1) DELETE FROM t' => false, 'SELECT * INTO new_t FROM a' => false, 'SELECT 1; DROP TABLE x' => false,
	"SELECT LOAD_FILE('/etc/passwd')" => false, 'SELECT * FROM t FOR UPDATE' => false, 'UPDATE t SET a = 1' => false, 'CALL p()' => false,
	"SELECT * FROM t INTO OUTFILE '/tmp/x'" => false] as $sql => $want) {
	check("readOnlySql: $sql", NuDemo::readOnlySql($sql) === $want);
}
// procedures that declare a function nuBuilder Next already has (0.8.1159): renamed in that code only, methods / ->h / ::h stay
require_once NU_ROOT . '/core/form/nuphp.php';
$rc = NuPhp::renameClashes("function h(\$v) { return \$v; }\nclass Q { function h() {} }\n\$o->h(); Q::h(); echo h(1);");
check('renameClashes declaration', str_contains($rc, 'function nu_proc_h_') && str_contains($rc, 'echo nu_proc_h_'));
check('renameClashes methods kept', str_contains($rc, 'class Q { function h() {} }') && str_contains($rc, '$o->h(); Q::h();'));
check('renameClashes no clash', NuPhp::renameClashes('function myOwnThing() {} myOwnThing();') === 'function myOwnThing() {} myOwnThing();');
$fi = NuPhp::forteIncludes("require_once ('nusecurity.php');\n\$a = 1;\ninclude \"../core/nucommon.php\";\nrequire_once('../libs/own.php');\n\$x->require('nucommon.php');");
check('forteIncludes core files out', !str_contains($fi, 'nusecurity') && !str_contains($fi, 'core/nucommon.php') && substr_count($fi, "\n") === 4);
check('forteIncludes own files and methods kept', str_contains($fi, "require_once('../libs/own.php');") && str_contains($fi, "\$x->require('nucommon.php');"));
$fc = NuPhp::forteFileConsts("\$d = dirname(__FILE__) . '/../libs/x.php';\n\$e = __DIR__;\n\$s = '__FILE__ stays in a string';");
$fcCore = (is_dir(NuBuilderLib::path() . '/core') ? NuBuilderLib::path() : NU_ROOT) . '/core';
check('forteFileConsts __FILE__ = core/nucommon.php of Forte', str_contains($fc, var_export($fcCore . '/nucommon.php', true)) && str_contains($fc, '$e = ' . var_export($fcCore, true) . ';'));
check('forteFileConsts strings and lines kept', str_contains($fc, "'__FILE__ stays in a string'") && substr_count($fc, "\n") === 2 && NuPhp::forteFileConsts('$a = 1;') === '$a = 1;');
check('tablesOf', NuDemo::tablesOf('SELECT * FROM zzzzsys_user u JOIN `Orders` o ON 1') === ['zzzzsys_user', 'orders']);
check('sqlAllowed select', NuDemo::sqlAllowed('SELECT 1'));
check('sqlAllowed update', !NuDemo::sqlAllowed('UPDATE customer SET a = 1'));
// source map comments whose map is not delivered (0.8.574): removed on install, kept when the map is there or inline / external
$no = static fn($r) => false; $yes = static fn($r) => $r === 'js/a.min.js.map';
check('stripSourceMap js', NuLibs::stripSourceMap('js/a.min.js', "x();\n//# sourceMappingURL=a.min.js.map", $no) === "x();\n");
check('stripSourceMap css', NuLibs::stripSourceMap('c/a.css', "a{}\n/*# sourceMappingURL=a.css.map */\n", $no) === "a{}\n");
check('stripSourceMap map delivered', NuLibs::stripSourceMap('js/a.min.js', "x();\n//# sourceMappingURL=a.min.js.map", $yes) === null);
check('stripSourceMap inline / other files', NuLibs::stripSourceMap('a.js', "x();\n//# sourceMappingURL=data:application/json;base64,e30=", $no) === null
	&& NuLibs::stripSourceMap('a.php', "<?php //# sourceMappingURL=a.map", $no) === null && NuLibs::stripSourceMap('a.js', 'var s = "//# sourceMappingURL=x.map"; y();', $no) === null);
// bundled libraries: no source map comment pointing to a map that is not in the package
$badMaps = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(NU_ROOT . '/vendor/bundled', FilesystemIterator::SKIP_DOTS)) as $bf) {
	$rel = substr($bf->getPathname(), strlen(NU_ROOT) + 1);
	if (preg_match('/\.(js|css)$/', $rel) && NuLibs::stripSourceMap($rel, (string)file_get_contents($bf->getPathname()), static fn($r) => is_file(NU_ROOT . '/' . $r)) !== null) $badMaps[] = $rel;
}
check('bundled: no missing source maps', $badMaps === [], implode(', ', $badMaps));
// Global CSS (0.8.557): a surrounding <style>…</style> is removed, plain CSS and CSS that merely mentions style stay as they are
check('unwrapStyle wrapped', NuCustomCode::unwrapStyle("  <style>\n.a { color: red; }\n</style>\n") === ".a { color: red; }\n");
check('unwrapStyle attributes, two blocks', NuCustomCode::unwrapStyle('<style type="text/css">.a{}</style><STYLE>.b{}</STYLE>') === ".a{}.b{}\n");
check('unwrapStyle plain', NuCustomCode::unwrapStyle('.a { color: red; }') === null && NuCustomCode::unwrapStyle('/* <style> */ .a {}') === null);
// NuListDefs (0.8.553): self::col(…) + ['select' / 'sort' / 'text' / 'label' / 'class' => …] keeps col()'s own key – use array_replace()
preg_match_all("/self::(?:col|badgeCol)\\([^;\\n]*?\\) \\+ \\[[^\\n]*?'(?:select|sort|text|label|class)' =>/", implode("\n", array_map('file_get_contents', array_merge([NU_ROOT . '/core/nulistdefs.php'], glob(NU_ROOT . '/core/lists/*.php')))), $plusCol);
check('list columns: no key dropped by +', $plusCol[0] === [], implode(' | ', $plusCol[0]));

// ---------------------------------------------------------------- English variants (0.8.314)
foreach (['en-US' => 'en-US', 'en' => 'en-US', 'en_CA' => 'en-US', 'en-AU' => 'en-AU', 'en-nz' => 'en-AU', 'en-GB' => 'en-GB', 'en-IE' => 'en-GB', 'en-IN' => 'en-GB', 'de-CH' => 'de-CH', 'de' => 'de-DE', 'de-AT' => 'de-DE', 'fr-CH' => null] as $tag => $want) {
	check("variant of $tag", nu_lang_variant_of($tag) === $want, (string)nu_lang_variant_of($tag));
}
$_SESSION = [];
nu_set_lang('en-US');
check('set en-US', nu_lang() === 'en' && nu_lang_variant() === 'en-US' && nu_locale() === 'en-US');
check('en-US text', t('home_tile_color') === 'Color' && t('save') === (require NU_ROOT . '/lang/en.php')['save']);
nu_set_lang('en');
check('plain en keeps the variant', nu_lang_variant() === 'en-US');
nu_set_lang('en-GB');
check('en-GB text (base)', t('home_tile_color') === (require NU_ROOT . '/lang/en.php')['home_tile_color'] && nu_locale() === 'en-GB');
nu_set_lang('fr');
check('other language drops the variant', nu_lang_variant() === '' && !isset($_SESSION['nu_lang_variant']) && nu_lang_choice() === 'fr');
check('menu choices', array_slice(array_keys(nu_lang_choices()), 0, 5) === ['de-DE', 'de-CH', 'en-GB', 'en-AU', 'en-US'] && !isset(nu_lang_choices()['en']) && !isset(nu_lang_choices()['de']));
// German (0.8.315): de.php = de-DE (ß, „“), de-CH generated (ss, «»)
nu_set_lang('de');
check('plain de = de-DE', nu_lang_variant() === 'de-DE' && nu_locale() === 'de-DE' && t('close') === 'Schließen');
// UI review S6 / S5: server paths relative to the installation, shared setting titles translated only while unchanged
check('nu_short_path inside', nu_short_path(NU_ROOT . '/vendor/packs/x') === 'vendor/packs/x');
check('nu_short_path parent', dirname(NU_ROOT) === '/' || nu_short_path(dirname(NU_ROOT) . '/libsrc/y') === '../libsrc/y');
check('nu_short_path other', nu_short_path('/etc/zz') === '/etc/zz' || str_starts_with(NU_ROOT, '/etc'));
// messages that close by themselves (0.8.1119): done messages and short notes, by length; warnings, errors and messages to act on stay
if (!function_exists('nu_flash_autoclose')) require_once NU_ROOT . '/core/nulayout.php';
check('autoclose success short', nu_flash_autoclose('success', 'Saved.') === 4000);
check('autoclose success longer later', nu_flash_autoclose('success', str_repeat('x', 100)) === 8000 && nu_flash_autoclose('success', str_repeat('x', 400)) === 12000);
check('autoclose info short', nu_flash_autoclose('info', str_repeat('x', 60)) === 8200 && nu_flash_autoclose('info', 'ok') === 7000);
check('autoclose info long stays', nu_flash_autoclose('info', str_repeat('x', 91)) === 0);
check('autoclose warning / error stay', nu_flash_autoclose('warning', 'x') === 0 && nu_flash_autoclose('danger', 'x') === 0);
check('autoclose with a link stays', nu_flash_autoclose('success', 'Saved.', true) === 0);
check('setting title default', NuSettings::title(['cfg_setting' => 'nuDebugIcon', 'cfg_title' => 'Debug Icon']) === t('cfgt_nudebugicon'));
check('setting title own', NuSettings::title(['cfg_setting' => 'nuDebugIcon', 'cfg_title' => 'My icon']) === 'My icon');
check('setting title unknown', NuSettings::title(['cfg_setting' => 'nuSomethingNew', 'cfg_title' => 'X']) === 'X');
nu_set_lang('de-CH');
check('de-CH text', nu_lang() === 'de' && nu_locale() === 'de-CH' && t('close') === 'Schliessen' && !str_contains(t('home_delete_tile_confirm'), '„'));
$_SESSION = [];

// ---------------------------------------------------------------- client IP (last X-Forwarded-For entry), HTTPS behind a proxy
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4, 203.0.113.9';
check('client ip = last forwarded entry', nu_client_ip() === '203.0.113.9', nu_client_ip());
$_SERVER['HTTP_X_FORWARDED_FOR'] = 'not-an-ip';
check('client ip ignores junk', nu_client_ip() === '10.0.0.1');
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
check('https behind trusted proxy', nu_https());
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
check('http', !nu_https());

// ---------------------------------------------------------------- API IP list
check('ip in /24', NuApiClient::ipAllowed('192.168.1.0/24', '192.168.1.77'));
check('ip outside /24', !NuApiClient::ipAllowed('192.168.1.0/24', '192.168.2.1'));
check('ipv6 /64', NuApiClient::ipAllowed('2001:db8::/64', '2001:db8::1'));
check('empty list = all', NuApiClient::ipAllowed('', '8.8.8.8'));

// ---------------------------------------------------------------- update package paths and signature payload
$safe = new ReflectionMethod(NuUpdate::class, 'safePath');
foreach (['core/nuapp.php' => true, '.htaccess' => true, 'core/.htaccess' => true, '../x.php' => false, '/etc/passwd' => false, 'a\\b' => false,
	'.git/config' => false, 'c:/x' => false] as $p => $want) check("safePath $p", $safe->invoke(null, $p) === $want);
check('protected nuconfig', NuUpdate::isProtected('nuconfig.php') && NuUpdate::isProtected('_backup/x.zip'));
$m = json_decode((string)file_get_contents(NU_ROOT . '/nunext-manifest.json'), true);
if (!empty($m['signature'])) check('manifest signature valid', NuUpdate::signatureState($m) === 'valid');
$m2 = ['version' => '1', 'files' => ['b' => ['sha256' => 'x', 'size' => 1], 'a' => ['sha256' => 'y', 'size' => 2]]];
$m3 = ['version' => '1', 'files' => ['a' => ['sha256' => 'y', 'size' => 2], 'b' => ['sha256' => 'x', 'size' => 1]]];
check('signed payload independent of order', NuUpdate::signedPayload($m2) === NuUpdate::signedPayload($m3));
check('tampered package is invalid', NuUpdate::signatureState($m2 + ['signature' => base64_encode(str_repeat('a', 64))]) === 'invalid');

// ---------------------------------------------------------------- passwords, 2FA
[$ok] = NuAuth::verifyPassword('secret', password_hash('secret', PASSWORD_DEFAULT));
check('bcrypt', $ok);
check('md5 legacy', NuAuth::verifyPassword('secret', md5('secret')) === [true, true]);
check('wrong password', NuAuth::verifyPassword('x', md5('secret'))[0] === false);
$b32 = NuTwoFA::base32Encode('12345678901234567890');
check('base32', $b32 === 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $b32);
check('TOTP RFC 6238 (59 s)', NuTwoFA::code($b32, 1) === '287082');
check('TOTP RFC 6238 (1111111109 s)', NuTwoFA::code($b32, intdiv(1111111109, 30)) === '081804');
check('auto-login hash changes with expiry', NuAuth::urlHash('h') !== NuAuth::urlHash('h', time() + 60));
check('auto-login hash old format', NuAuth::urlHash('h') === hash_hmac('sha256', 'nunext-autologin|h', 'test-key'));

// ---------------------------------------------------------------- secrets, next URLs
check('secret names', NuSecurity::secretName('sus_login_password') && NuSecurity::secretName('smtp_secret') && !NuSecurity::secretName('cus_name')
	&& !NuSecurity::secretName('nuConfigPasswordMinLength'));
check('hash values', NuSecurity::hashValue('$2y$10$abcdefghijklmnopqrstuv') && !NuSecurity::hashValue('hello'));
check('validNext local', NuAuth::validNext('index.php?p=users') === 'index.php?p=users');
check('validNext own app (nuexternal.php)', NuAuth::validNext('tools/perno/app.php?mode=edit&id=3') === 'tools/perno/app.php?mode=edit&id=3'
	&& NuAuth::validNext('app.php') === null && NuAuth::validNext('core/nuapp.php') === null && NuAuth::validNext('tools/../index.php') === null
	&& NuAuth::validNext('tools//x.php') === null && NuAuth::validNext('custom/pages/x/index.php') === null
	&& NuAuth::validNext('tools/x.php?u=https://evil.example') === null && NuAuth::validNext('https://evil.example/x.php') === null);
check('external programs: paths', NuExternalApps::parse("/tools/shop\nhttps://www.example.com/shop.php?a=1\n tools/shop/ ")[0] === ['/tools/shop/', '/shop.php']);
check('external programs: refused paths', array_values(NuExternalApps::parse("/\n/a/../b/\n/a b/\n/a;path=/\nhttps://www.example.com")[1])
	=== ['xapp_err_wide', 'xapp_err_path', 'xapp_err_path', 'xapp_err_path', 'xapp_err_wide']);
check('external programs: session names', NuExternalApps::validName('PHPSESSID') && NuExternalApps::validName('my_db') && !NuExternalApps::validName('nunext')
	&& !NuExternalApps::validName('1x') && !NuExternalApps::validName('a;b') && !NuExternalApps::validName(''));
check('external programs: off by default', NuExternalApps::clean([]) === ['on' => false, 'paths' => [], 'name' => 'PHPSESSID', 'hours' => 8]);
check('validNext no other host', NuAuth::validNext('https://evil.example/') === null && NuAuth::validNext('index.php?p=login') === null
	&& NuAuth::validNext('index.php?p=x&u=a') === null && NuAuth::validNext('index.php?p=reauth') === null);
// ?redirect: the referring website is kept for after the sign-in – http(s) addresses of other sites only
$rrSrv = $_SERVER; $_SERVER['HTTP_HOST'] = 'app.example'; $_SERVER['SCRIPT_NAME'] = '/nunext/index.php';
check('validReturn', NuAuth::validReturn('https://intranet.example/page?a=1') === 'https://intranet.example/page?a=1'
	&& NuAuth::validReturn('http://app.example/') === 'http://app.example/'                         // same host, outside nuBuilder Next's folder
	&& NuAuth::validReturn('http://app.example/nunext/index.php?p=login') === null                   // our own page
	&& NuAuth::validReturn('javascript:alert(1)') === null && NuAuth::validReturn('//evil.example/') === null
	&& NuAuth::validReturn('https://user:pw@evil.example/') === null && NuAuth::validReturn("https://a.example/\r\nX: y") === null
	&& NuAuth::validReturn('') === null && NuAuth::validReturn('https://a.example/' . str_repeat('x', 2001)) === null);
$_SERVER = $rrSrv;

// ---------------------------------------------------------------- protected folders
$tmp = sys_get_temp_dir() . '/nunext-test-' . bin2hex(random_bytes(4));
NuSecurity::protectDir($tmp);
check('protectDir', is_file("$tmp/.htaccess") && (string)file_get_contents("$tmp/.htaccess") === NuSecurity::DENY && is_file("$tmp/index.html"));
file_put_contents("$tmp/.htaccess", "# own rules\n");                                // an existing .htaccess is left alone
NuSecurity::protectDir($tmp);
check('protectDir keeps an existing .htaccess', (string)file_get_contents("$tmp/.htaccess") === "# own rules\n");
foreach (["$tmp/.htaccess", "$tmp/index.html"] as $f) @unlink($f);
@rmdir($tmp);
foreach (['core', 'pages', 'lang', 'install', 'docs', 'dev'] as $d) check(".htaccess in $d/", is_file(NU_ROOT . "/$d/.htaccess"));

// ---------------------------------------------------------------- session keys (code review R10): $_SESSION[NuSess::X], never a key as text;
// every NuSess value unique
$sessLit = [];
foreach (array_merge(glob(NU_ROOT . '/*.php'), glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/pages/*.php')) as $f) {
	if (basename($f) === 'nudbadmin.php') continue;   // Adminer's own session
	if (preg_match_all("~\\\$_SESSION\\[\\s*['\"]~", (string)file_get_contents($f), $mm)) $sessLit[] = basename($f);
}
$sessVals = (new ReflectionClass('NuSess'))->getConstants();
check('session keys only through NuSess constants', !$sessLit, implode(', ', array_slice($sessLit, 0, 8)));
check('NuSess: every key once', count($sessVals) === count(array_unique($sessVals)) && count($sessVals) > 80);

// ---------------------------------------------------------------- SQL that differs per database (code review R8): NuDB helpers for MySQL and SQL Server
$dbOf = static function (string $type): NuDB {
	$o = (new ReflectionClass(NuDB::class))->newInstanceWithoutConstructor();
	Closure::bind(function () use ($type) { $this->type = $type; }, $o, NuDB::class)();
	return $o;
};
$my = $dbOf('mysql'); $ms = $dbOf('sqlsrv');
check('NuDB::stamp', $my->stamp(0) === date('Y-m-d H:i:s', 0) && $ms->stamp(0) === date('Y-m-d\TH:i:s', 0));
check('NuDB::firstRows / limitTail', $my->firstRows('SELECT a FROM t', 5) === 'SELECT * FROM (SELECT a FROM t) nuFirst LIMIT 5'
	&& $ms->firstRows('SELECT a FROM t', 5) === 'SELECT TOP 5 * FROM (SELECT a FROM t) nuFirst' && $my->limitTail(3) === ' LIMIT 3' && $ms->limitTail(3) === ' OFFSET 0 ROWS FETCH NEXT 3 ROWS ONLY');
check('NuDB::addColumnSql / dropTableSql', $my->addColumnSql('t', 'c', 'INT NULL') === 'ALTER TABLE t ADD COLUMN c INT NULL' && $ms->addColumnSql('t', 'c', 'INT NULL') === 'ALTER TABLE t ADD c INT NULL'
	&& $my->dropTableSql('t') === 'DROP TABLE IF EXISTS t' && str_starts_with($ms->dropTableSql('t'), "IF OBJECT_ID('t')"));
check('NuDB::castText / jsonText / quoteName', $ms->castText('x') === 'CAST((x) AS NVARCHAR(4000))' && $my->castText('x') === 'CAST((x) AS CHAR)'
	&& str_contains($my->jsonText('j', 'a.b'), "JSON_EXTRACT(j,'$.a.b')") && str_contains($ms->jsonText('j', "a'b"), "JSON_VALUE(j,'$.a''b')")
	&& $my->quoteName('backup') === '`backup`' && $ms->quoteName('backup') === '[backup]');
check('NuDB::savepointSql / label', $ms->savepointSql('s') === 'SAVE TRANSACTION s' && $my->rollbackToSql('s') === 'ROLLBACK TO SAVEPOINT s' && $ms->label() === 'SQL Server');
unset($my, $ms, $dbOf);

// ---------------------------------------------------------------- the form runtime (code review L1): assets/js/nu/nuruntime.js is the join of
// dev/src/nuruntime/*.js (dev/nuruntime_join.py) – an edit of the joined file is lost at the next release, so it must equal the parts
if (is_dir(NU_ROOT . '/dev/src/nuruntime')) {
	$rtParts = glob(NU_ROOT . '/dev/src/nuruntime/*.js') ?: [];
	sort($rtParts);
	$rtJoin = implode('', array_map('file_get_contents', $rtParts));
	$rtNl = strpos($rtJoin, "\n");
	$rtJoin = substr($rtJoin, 0, $rtNl + 1) . "/* GENERATED by dev/nuruntime_join.py from dev/src/nuruntime/*.js (code review L1) – edit the parts there, not this file */\n" . substr($rtJoin, $rtNl + 1);
	check('nuruntime.js = the join of dev/src/nuruntime/ (run python3 -I dev/nuruntime_join.py)', count($rtParts) > 20 && $rtJoin === file_get_contents(NU_ROOT . '/assets/js/nu/nuruntime.js'));
}

// ---------------------------------------------------------------- pages define no global function (code review R7): its helpers are static
// methods of a class (NuXxxPage / NuBuilderApi …, in NU_AUTOLOAD) – a function of a page clashes as soon as two pages are included
$pageFns = [];
foreach (glob(NU_ROOT . '/pages/*.php') ?: [] as $f) if (preg_match('/^function \w+/m', (string)file_get_contents($f))) $pageFns[] = basename($f);
check('pages define no global function', !$pageFns, implode(', ', $pageFns));

// ---------------------------------------------------------------- empty catch blocks (code review Q1): a failure the code goes on without
// calls nu_ignored($e, 'why') – logged in developer mode; only a block whose comment says "expected" may stay empty
$emptyCatch = [];
foreach (array_merge(glob(NU_ROOT . '/*.php'), glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/pages/*.php')) as $f) {
	if (basename($f) === 'nudbadmin.php') continue;   // runs Adminer, before / beside core
	if (preg_match_all('~catch\s*\([^)]*\)\s*\{\s*(?:/\*(.*?)\*/\s*)?\}~s', (string)file_get_contents($f), $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
		foreach ($mm as $m) if (!str_contains((string)($m[1][0] ?? ''), 'expected') && !(basename($f) === 'nuapp.php' && str_contains(substr((string)file_get_contents($f), max(0, $m[0][1] - 120), 120), 'nu_config_path'))) $emptyCatch[] = basename($f);
	}
}
check('no empty catch block without nu_ignored() or an "expected" note', !$emptyCatch, implode(', ', array_slice(array_unique($emptyCatch), 0, 8)));
// ---------------------------------------------------------------- comments say why, not when (code review Q6): no "(0.8.x)" tags in the
// comments of the PHP code – the history is CHANGELOG.md
$verTags = [];
foreach (array_merge(glob(NU_ROOT . '/*.php'), glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/core/lists/*.php'), glob(NU_ROOT . '/pages/*.php')) as $f) {
	foreach (token_get_all((string)file_get_contents($f)) as $tk) {
		if (is_array($tk) && in_array($tk[0], [T_COMMENT, T_DOC_COMMENT], true) && preg_match('~\(0\.8\.\d+[),:]~', $tk[1])) { $verTags[] = basename($f) . ':' . $tk[2]; }
	}
}
check('no "(0.8.x)" version tags in PHP comments', !$verTags, implode(', ', array_slice($verTags, 0, 8)));
// … and a version in a sentence only where it says which data or links of older versions the code still reads
// ("stored before 0.8.x", "until 0.8.x", "packs of 0.8.x", "upgrade baseline 0.8.x") – code review Q6
$verSent = []; $longCode = [];
foreach (array_merge(glob(NU_ROOT . '/*.php'), glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/core/lists/*.php'),
	glob(NU_ROOT . '/pages/*.php'), glob(NU_ROOT . '/apps/*/lib/*.php')) as $f) {
	$kinds = []; $ln = 1;
	foreach (token_get_all((string)file_get_contents($f)) as $tk) {
		$txt = is_array($tk) ? $tk[1] : $tk;
		if (is_array($tk) && in_array($tk[0], [T_COMMENT, T_DOC_COMMENT], true)) {
			$rest = preg_replace('~\b(before|until|of|baseline|since)\s+0\.8\.\d+(\s*[/–-]\s*0\.8\.\d+)*~u', '', $txt);
			if (preg_match('~\b0\.8\.\d{2,4}\b~', (string)$rest)) $verSent[] = basename($f) . ':' . $tk[2];
		}
		// long lines (L5): a line of plain code over 200 characters – templates and long strings / comments are allowed
		$plain = !is_array($tk) || !in_array($tk[0], [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_START_HEREDOC], true);
		for ($l = $ln, $e = $ln + substr_count($txt, "\n"); $l <= $e; $l++) if (!$plain) $kinds[$l] = true;
		$ln += substr_count($txt, "\n");
	}
	foreach (explode("\n", (string)file_get_contents($f)) as $i => $line) if (mb_strlen($line) > 200 && !isset($kinds[$i + 1])) $longCode[] = basename($f) . ':' . ($i + 1);
}
check('PHP comments: a version number only for data / links of older versions (code review Q6)', !$verSent, implode(', ', array_slice($verSent, 0, 8)));
check('no line of plain PHP code over 200 characters (code review L5)', !$longCode, implode(', ', array_slice($longCode, 0, 8)));
check('nu_ignored() is quiet without developer mode and never throws', (static function () { try { nu_ignored(new RuntimeException('x'), 'test'); return true; } catch (Throwable) { return false; } })());

// ---------------------------------------------------------------- PHP 8.5 / 8.6 deprecations: calls that print "Deprecated" on PHP 8.5 / 8.6
$dep85 = [];
$dep85Files = array_merge(glob(NU_ROOT . '/*.php'), glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/pages/*.php'),
	glob(NU_ROOT . '/apps/*/*.php') ?: [], glob(NU_ROOT . '/apps/*/lib/*.php') ?: [], glob(NU_ROOT . '/dev/tests/*.php'));
foreach ($dep85Files as $f) {
	$src = (string)file_get_contents($f);
	$dep86Prev = 0;
	foreach (token_get_all($src) as $i => $tk) {
		if (!is_array($tk)) { $dep86Prev = 0; continue; }
		if ($tk[0] === T_STRING && in_array(strtolower($tk[1]), ['curl_close', 'curl_share_close', 'finfo_close', 'xml_parser_free', 'imagedestroy', 'mhash', 'socket_set_timeout', 'setaccessible'], true)) $dep85[] = basename($f) . ':' . $tk[2] . ' ' . $tk[1];
		if ($tk[0] === T_STRING && preg_match('/^(MYSQL|PGSQL|SQLITE|FIREBIRD|ODBC|DBLIB)_ATTR_|^MYSQL_/', $tk[1]) && basename($f) !== 'nuapp.php') $dep85[] = basename($f) . ':' . $tk[2] . ' PDO::' . $tk[1];
		if ($tk[0] === T_VARIABLE && $tk[1] === '$http_response_header') $dep85[] = basename($f) . ':' . $tk[2] . ' $http_response_header';
		// PHP 8.4 (Q5): session settings that are deprecated when changed – use_only_cookies off, use_trans_sid on, sid_length, sid_bits_per_character
		if ($tk[0] === T_CONSTANT_ENCAPSED_STRING && preg_match('/^.(session\\.)?(use_only_cookies|sid_length|sid_bits_per_character|trans_sid_tags|trans_sid_hosts|referer_check).$/', $tk[1])) $dep85[] = basename($f) . ':' . $tk[2] . ' ' . $tk[1];
		if (in_array($tk[0], [T_BOOL_CAST, T_INT_CAST, T_DOUBLE_CAST, T_STRING_CAST], true) && preg_match('/\((boolean|integer|double|binary)\)/i', $tk[1])) $dep85[] = basename($f) . ':' . $tk[2] . ' ' . $tk[1];
		// PHP 8.6: deprecated functions, the locale sort flag and SplFileObject's CSV methods (fgetcsv / fputcsv as functions stay fine)
		if ($tk[0] === T_STRING && in_array(strtolower($tk[1]), ['is_double', 'is_integer', 'is_long', 'doubleval', 'strcoll', 'metaphone', 'spl_classes', 'spl_object_hash', 'mysqli_get_charset', 'sort_locale_string', 'setcsvcontrol', 'getcsvcontrol'], true)) $dep85[] = basename($f) . ':' . $tk[2] . ' ' . $tk[1];
		if ($tk[0] === T_STRING && in_array(strtolower($tk[1]), ['fgetcsv', 'fputcsv', 'get_charset', 'stmt_init'], true) && $dep86Prev === T_OBJECT_OPERATOR) $dep85[] = basename($f) . ':' . $tk[2] . ' ->' . $tk[1];
		if (!in_array($tk[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) $dep86Prev = $tk[0];
	}
}
check('no functions / constants / casts / session settings deprecated in PHP 8.4 / 8.5 / 8.6', !$dep85, implode(', ', array_slice($dep85, 0, 8)));

// ---------------------------------------------------------------- include guards and class loading
foreach (array_merge(glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php'), glob(NU_ROOT . '/core/lists/*.php'), glob(NU_ROOT . '/pages/*.php'), glob(NU_ROOT . '/lang/*.php')) as $f) {
	if (basename($f) === 'nuapp.php') continue;
	check('include guard ' . substr($f, strlen(NU_ROOT) + 1), str_contains(substr((string)file_get_contents($f), 0, 300), "defined('NU_ROOT') || exit;"));
}
foreach (array_merge(glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/form/*.php')) as $f) {
	if (!preg_match_all('/^(?:final |abstract )?class (\w+)/m', (string)file_get_contents($f), $mm)) continue;
	foreach ($mm[1] as $c) {
		if ($c === 'NuTCPDF' || $c === 'NuSpreadsheetFilter') continue;     // need TCPDF / the PhpSpreadsheet pack first (loaded by hand)
		$where = substr($f, strlen(NU_ROOT) + 1);
		$ok = class_exists($c, false) || (isset(NU_AUTOLOAD[$c]) && NU_AUTOLOAD[$c] === $where) || in_array($where, ['core/form/nuphp_compat.php', 'core/form/nuphp_api.php'], true);
		check("class $c is loaded or in NU_AUTOLOAD", $ok, $where);
	}
}
foreach (NU_AUTOLOAD as $c => $file) check("autoload $c", class_exists($c) || trait_exists($c), $file);
// the system lists (code review L3): every list of NuListDefs::LISTS has its file core/lists/nulist_<key>.php with one trait, used by NuListDefs
$listTraits = class_uses('NuListDefs');
foreach (NuListDefs::LISTS as $k) {
	$lf = NU_ROOT . "/core/lists/nulist_$k.php";
	check("list file of $k", is_file($lf) && preg_match('/^trait (\w+)/m', (string)file_get_contents($lf), $tm) && isset($listTraits[$tm[1]]));
}
check('every list file belongs to a list', count(glob(NU_ROOT . '/core/lists/nulist_*.php')) === count(NuListDefs::LISTS));

// ---------------------------------------------------------------- branding (0.8.297): colours and logo types
check('brand hex short', NuBranding::hex('#ABC') === '#aabbcc');
check('brand hex invalid', NuBranding::hex('red') === '' && NuBranding::hex('#12345') === '');
check('brand contrast black/white', abs(NuBranding::contrast('#000000', '#ffffff') - 21.0) < 0.01);
check('brand text on dark accent', NuBranding::onColor('#7b2cbf') === '#fff');
check('brand text on light accent', NuBranding::onColor('#ffe066') === '#000');
check('brand readable link', NuBranding::contrast(NuBranding::readable('#ffcc00', '#ffffff', 4.5, '#000000'), '#ffffff') >= 4.5);
check('brand svg accepted', NuBranding::imageType('<?xml version="1.0"?>' . "\n" . '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'a.svg') === 'image/svg+xml');
check('brand html refused', NuBranding::imageType('<html><svg></svg></html>', 'a.svg') === '');
check('brand text refused', NuBranding::imageType('hello', 'a.png') === '');

// ---------------------------------------------------------------- dashboards (0.8.298)
$today = date('Y-m-d');
check('dash range today', NuDashboard::range('today') === [$today, $today]);
check('dash range month', NuDashboard::range('month') === [date('Y-m-01'), date('Y-m-t')]);
check('dash range custom', NuDashboard::range('custom', '2026-01-05', '2026-02-01') === ['2026-01-05', '2026-02-01']);
check('dash range custom invalid', NuDashboard::range('custom', '2026-02-30', 'x')[1] === $today);
check('dash range quarter', strlen(NuDashboard::range('quarter')[1]) === 10 && NuDashboard::range('quarter')[0] <= $today && NuDashboard::range('quarter')[1] >= $today);
$o = NuDashboard::options(['width' => 5, 'height' => 5000, 'chart' => 'x', 'decimals' => 9, 'low' => 'abc', 'refresh' => 3], 'kpi');
check('dash options limits', $o['width'] === 3 && $o['height'] === 800 && $o['chart'] === 'bar' && $o['decimals'] === 6 && $o['low'] === '' && $o['refresh'] === 10);
check('dash value numbers', NuDashboard::value('12') === 12 && NuDashboard::value('1.50') === 1.5 && NuDashboard::value('007a') === '007a' && NuDashboard::value(null) === null);
check('dash value long number stays text', NuDashboard::value('12345678901234567890') === '12345678901234567890');
check('dash uses dates', NuDashboard::usesDates([['source' => 'sql', 'query' => "SELECT 1 WHERE d >= '#DATE_FROM#'"]]) && !NuDashboard::usesDates([['source' => 'sql', 'query' => 'SELECT 1']]));

// ---------------------------------------------------------------- negative numbers as nuBuilder: minus after the prefix (0.8.364)
foreach (['N|€ 1.000,00' => ['-99.95', '€ -99,95'], 'N|USD 1,000.00' => ['-1234.5', 'USD -1,234.50'], 'N|1000.00' => ['-5', '-5.00'], 'N|1000.0 %' => ['-7.25', '-7.3 %'],
	'N|1000.0' => ['-0.04', '-0.0']] as $f => [$v, $want]) {   // a negative value that rounds to 0 keeps its minus, as nuBuilder Forte (0.8.965)
	$num = (new ReflectionMethod('NuFormat', 'number'))->invoke(null, $v, substr($f, 2), 'minus');      // without the format registry (no database)
	check("number $f $v", $num === $want, $num);
}

// commercial rounding on the digits themselves – the same values in the browser: dev/tests/e2e/forms.js values_as_typed
foreach ([['1.005', 2, '1.01'], ['2.675', 2, '2.68'], ['1.255', 2, '1.26'], ['0.994999', 2, '0.99'], ['999.995', 2, '1000.00'], ['9.5', 0, '10'], ['0.49', 0, '0'], ['.5', 1, '0.5'], ['007', 2, '7.00'],
	['9007199254740993', 2, '9007199254740993.00'], ['12345678901234567.895', 2, '12345678901234567.90'], ['3.4499999999999997', 1, '3.5'], ['12345678901234.56', 2, '12345678901234.56'],
	['0.30000000000000004', 2, '0.30']] as [$v, $pl, $want]) check("rounded $v to $pl", NuFormat::fixed($v, $pl) === $want, NuFormat::fixed($v, $pl));
$num = static fn(string $v, string $f): string => (new ReflectionMethod('NuFormat', 'number'))->invoke(null, $v, $f, 'minus');
check('number: long ones keep every digit', $num('12345678901234567.89', "1'000.00") === "12'345'678'901'234'567.89" && $num('9007199254740993', '1,000') === '9,007,199,254,740,993');
check('number: 1e-7, not a number', $num('1e-7', '1000.00') === '0.00' && $num('-1e-7', '1000.0') === '-0.0' && $num('abc', '1000.00') === 'abc');

// text masks: a letter and its marks are one place, ß stays ß
foreach ([["e\u{301}", 'A', "E\u{301}"], ["\u{e01}\u{e49}", 'A', "\u{e01}\u{e49}"], ["\u{df}", 'A', "\u{df}"], ["Ame\u{301}lie", 'aaaaaa', "Ame\u{301}lie"], ["\u{628}\u{64e}", 'a', "\u{628}\u{64e}"],
	['ab12', 'AA-99', 'AB-12'], ["\u{e9}", 'A', "\u{c9}"]] as [$v, $mk, $want]) check("mask $mk " . bin2hex($v), NuFormat::mask($v, $mk) === [$want, str_replace('-', '', $want), true, true], NuFormat::mask($v, $mk)[0]);
check('mask: a mark that finds no place is not dropped silently', NuFormat::mask("12\u{301}", '99')[3] === false && NuFormat::maskDisplay("12\u{301}", '99') === "12\u{301}");

// nucron.php run: --single
check('cron run: --single', NuCronRun::parse(['x', '--single'])['single'] === true && NuCronRun::parse(['x'])['single'] === false && is_string(NuCronRun::parse(['x', '--singel'])));

// ---------------------------------------------------------------- nuBuilder Forte's functions of 27 Dec 2026
require_once NU_ROOT . '/core/form/nuphp_api.php';
$hKeep = NuPhp::$hash;
NuPhp::$hash = ['RECORD_ID' => "a'b", 'n' => 7, 'e' => null, 'list' => [1]];
check('nuHashVar', nuHashVar('RECORD_ID') === "a'b" && nuHashVar('n') === '7' && nuHashVar('e') === '' && nuHashVar('nope') === '#nope#' && nuHashVar('list') === '#list#');
check('nuHashRaw', nuHashRaw('n') === '7' && nuHashRaw('nope') === '' && nuHashRaw('nope', 'x') === 'x');
NuPhp::$hash = $hKeep;
check('nuRandomID', strlen(nuRandomID()) === 25 && (bool)preg_match('/^[a-z0-9]{20}$/', nuRandomID(20)) && nuRandomID() !== nuRandomID());
check('nuSafeFileName', nuSafeFileName('../a/.. x?.pdf') === 'x_.pdf' && nuSafeFileName('..\\..\\evil.php') === 'evil.php' && nuSafeFileName(['x']) === '');
check('nuJS', nuJS("</script>'") === '"\u003C\/script\u003E\u0027"', nuJS("</script>'"));
check('list column HTML', NuFormPage::browseCell('<b>x</b>', '', ['html' => 'text', 'index' => 0], false) === '&lt;b&gt;x&lt;/b&gt;'
	&& NuFormPage::browseCell('<b onclick="y()">x</b>', '', ['html' => 'raw', 'index' => 0], false) === '<b>x</b>'
	&& NuFormPage::browseCell('<b>x</b>', '', ['index' => 0], false) === '<b>x</b>');

// ---------------------------------------------------------------- PHP2Shell fixed releases (0.8.362)
foreach (['8.3.6' => '8.3.36', '8.3.35' => '8.3.36', '8.3.36' => '', '8.3.40' => '', '8.2.34' => '8.2.35', '8.2.35' => '', '8.4.26' => '8.4.27',
	'8.4.27' => '', '8.5.11' => '8.5.12', '8.5.12' => '', '8.1.33' => '8.3.36', '7.4.33' => '8.3.36', '8.6.0' => '', '9.0.0' => '',
	'8.3.36-dev' => '', 'x' => ''] as $v => $want) {
	check("phpFixNeeded $v", NuSecurity::phpFixNeeded($v) === $want, NuSecurity::phpFixNeeded($v));
}
check('phpFixNote', NuSecurity::phpFixNote('8.5.12') === '' && str_contains(NuSecurity::phpFixNote('8.3.6'), '8.3.36') && str_contains(NuSecurity::phpFixNote('8.1.2'), '8.3.36'));
// the PHP branch gets no security fixes any more: a note from the day after its last one
$lo = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost:8080', 'SERVER_PROTOCOL' => 'HTTP/1.1', 'REQUEST_METHOD' => 'POST', 'HTTP_ORIGIN' => 'http://localhost:8080', 'HTTP_SEC_FETCH_SITE' => 'same-origin'];
$loT = static fn(array $x, bool $tp = false, string $bu = ''): bool => NuLocalLogin::isLocal($x + $lo, $tp, $bu);
check('local login: this computer', $loT([]) && $loT(['REMOTE_ADDR' => '::1']) && $loT(['REMOTE_ADDR' => '::ffff:127.0.0.1', 'HTTP_HOST' => '127.0.0.1', 'HTTP_ORIGIN' => 'http://127.0.0.1'])
	&& $loT(['HTTP_HOST' => '[::1]:80', 'HTTP_ORIGIN' => 'http://[::1]', 'SERVER_ADDR' => '::1']) && $loT([], false, 'http://localhost:8080/nunext'));
$loBad = array_filter(['address' => ['REMOTE_ADDR' => '192.168.1.5'], 'public' => ['REMOTE_ADDR' => '203.0.113.7'], 'none' => ['REMOTE_ADDR' => ''], 'mapped' => ['REMOTE_ADDR' => '::ffff:10.0.0.1'],
	'host' => ['HTTP_HOST' => 'app.example.com'], 'rebinding' => ['HTTP_HOST' => 'localhost.example.com'], 'suffix' => ['HTTP_HOST' => '127.0.0.1.example.com'], 'no host' => ['HTTP_HOST' => ''],
	'server' => ['SERVER_ADDR' => '203.0.113.9'], 'http/1.0' => ['SERVER_PROTOCOL' => 'HTTP/1.0'], 'xff' => ['HTTP_X_FORWARDED_FOR' => '127.0.0.1'], 'xfh' => ['HTTP_X_FORWARDED_HOST' => 'localhost'],
	'forwarded' => ['HTTP_FORWARDED' => 'for=1.2.3.4'], 'real ip' => ['HTTP_X_REAL_IP' => '1.2.3.4'], 'via' => ['HTTP_VIA' => '1.1 x'], 'cf' => ['HTTP_CF_CONNECTING_IP' => '1.2.3.4'],
	'origin' => ['HTTP_ORIGIN' => 'https://app.example.com'], 'origin null' => ['HTTP_ORIGIN' => 'null'], 'referer' => ['HTTP_REFERER' => 'https://app.example.com/'], 'cross' => ['HTTP_SEC_FETCH_SITE' => 'cross-site']], $loT);
check('local login: refused everywhere else', !$loBad && !$loT([], true) && !$loT([], false, 'https://app.example.com'), implode(', ', array_keys($loBad)));
check('phpEnded', !NuSecurity::phpEnded('8.2.35', '2026-12-31') && NuSecurity::phpEnded('8.2.35', '2027-01-01') && !NuSecurity::phpEnded('8.3.36', '2027-01-01')
	&& NuSecurity::phpEnded('8.1.34', '2026-12-31') && NuSecurity::phpEnded('7.4.33', '2026-01-01') && !NuSecurity::phpEnded('9.0.0', '2027-01-01') && !NuSecurity::phpEnded('x'));

// ---------------------------------------------------------------- hash variables outside quotes (lint)
$lint = static fn(string $code, string $lang) => NuCompat::unquotedVars($code, $lang);
check('lint sql', $lint("SELECT * FROM t WHERE id = '#RECORD_ID#' AND x = #cus_id#", 'sql') === ['cus_id']);
check('lint sql comment', $lint('SELECT 1 -- #x#', 'sql') === []);
check('lint php', $lint('$a = #amount#; $b = "#name#";', 'php') === ['amount']);
check('lint sql in php string', $lint('nuRunQuery("SELECT * FROM t WHERE id = #x#");', 'php') === ['x']);
check('lint record id unquoted', $lint('SELECT * FROM t WHERE id = #RECORD_ID#', 'sql') === ['RECORD_ID']);
// quote fix (NuHashFix): safe spots get quotes, numbers / names / lists / calculations / ORDER BY stay for a person
$hfWhy = static fn(string $code, string $lang) => array_column(NuHashFix::spots($code, $lang), 'why', 'var');
$hfAll = static fn(string $code, string $lang) => NuHashFix::applyTo($code, $lang, array_column(NuHashFix::spots($code, $lang), 'pos'));
check('hashfix sql reasons', $hfWhy("SELECT #f# FROM #t# WHERE a = #a# AND b IN (#l#) AND c IN (#c1#, #c2#) AND d = x + #m# AND p.#n# = 1 ORDER BY #o# LIMIT #k#", 'sql')
	=== ['f' => '', 't' => 'name', 'a' => '', 'l' => 'list', 'c1' => '', 'c2' => '', 'm' => '', 'n' => 'name', 'o' => 'name', 'k' => 'number']);
check('hashfix sql calculation', $hfAll('SELECT id FROM t WHERE y = #y# - 1 OR y = #y# + 1', 'sql') === "SELECT id FROM t WHERE y = '#y#' - 1 OR y = '#y#' + 1"
	&& array_column(NuHashFix::spots('SELECT 1 WHERE y = #y# - 1', 'sql'), 'note') === ['math'] && $hfWhy('$z = #n# + 1;', 'php') === ['n' => 'math']);
check('hashfix order by list', $hfWhy('SELECT a FROM t ORDER BY a, #o#', 'sql') === ['o' => 'order']);
check('hashfix sql apply', $hfAll("SELECT * FROM t WHERE id = #RECORD_ID# AND x = '#a#' LIMIT #n#", 'sql') === "SELECT * FROM t WHERE id = '#RECORD_ID#' AND x = '#a#' LIMIT #n#");
check('hashfix php apply', $hfAll('$id = #RECORD_ID#; $z = #n# + 1;', 'php') === "\$id = '#RECORD_ID#'; \$z = #n# + 1;");
check('hashfix php strings', $hfAll("nuRunQuery(\"SELECT * FROM t WHERE id = #a#\"); nuRunQuery('SELECT * FROM t WHERE c = #b#');", 'php')
	=== "nuRunQuery(\"SELECT * FROM t WHERE id = '#a#'\"); nuRunQuery('SELECT * FROM t WHERE c = \\'#b#\\'');");
check('hashfix fixed code is clean', $lint("nuRunQuery('SELECT * FROM t WHERE c = \\'#b#\\'');", 'php') === []);
check('hashfix server vars', NuHashFix::spots('SELECT * FROM t WHERE u = #USER_ID# AND d = #nu_date#', 'sql') === []);

// ---------------------------------------------------------------- GitHub releases (0.8.374)
$asset = static fn(string $v, string $host = 'github.com') => ['name' => 'nunext.zip', 'size' => 10, 'browser_download_url' => "https://$host/o/r/releases/download/v$v/nunext.zip"];
$rels = [
	['tag_name' => 'v0.8.380', 'draft' => true, 'prerelease' => false, 'assets' => [$asset('0.8.380')]],
	['tag_name' => 'v0.8.376', 'draft' => false, 'prerelease' => true, 'assets' => [$asset('0.8.376')]],
	['tag_name' => 'v0.8.375', 'draft' => false, 'prerelease' => false, 'assets' => [$asset('0.8.375')]],
	['tag_name' => 'v0.8.377', 'draft' => false, 'prerelease' => false, 'assets' => [['name' => 'other.zip'] + $asset('0.8.377')]],
	['tag_name' => 'v0.8.378', 'draft' => false, 'prerelease' => false, 'assets' => [$asset('0.8.378', 'evil.example')]],
	['tag_name' => 'latest', 'draft' => false, 'prerelease' => false, 'assets' => [$asset('9.9.9')]],
];
check('github pick with pre-releases', (NuGitHub::pick($rels, true)['version'] ?? '') === '0.8.376');
check('github pick without pre-releases', (NuGitHub::pick($rels, false)['version'] ?? '') === '0.8.375');
check('github pick none', NuGitHub::pick([], true) === null);
check('github hosts', NuGitHub::hostAllowed('https://objects.githubusercontent.com/x') && !NuGitHub::hostAllowed('http://github.com/x')
	&& !NuGitHub::hostAllowed('https://github.com.evil.example/x') && !NuGitHub::hostAllowed('https://u@github.com/x'));
check('github repo names', NuGitHub::validRepo('nuBuilder/nuBuilder-Next') && !NuGitHub::validRepo('a/../b') && !NuGitHub::validRepo('a/b/c') && !NuGitHub::validRepo('x'));

// ---------------------------------------------------------------- nuRunQuery result with PDOStatement methods (0.8.378)
$pdo = new PDO('sqlite::memory:');
$mk = static function () use ($pdo) { return new NuResult($pdo->query("SELECT 1 AS a, 'x' AS b UNION ALL SELECT 2, 'y'")); };
check('NuResult fetchColumn', $mk()->fetchColumn() == 1);
check('NuResult fetch assoc', ($mk()->fetch(PDO::FETCH_ASSOC)['b'] ?? '') === 'x');
check('NuResult fetchObject', $mk()->fetchObject()->b === 'x');
check('NuResult fetchAll column', $mk()->fetchAll(PDO::FETCH_COLUMN, 1) === ['x', 'y']);
check('NuResult rowCount', $mk()->rowCount() === 2);

// ---------------------------------------------------------------- start page hooks (0.8.378)
NuHomeHook::reset();
NuHomeHook::addTile('bad_key', ['label' => 'x', 'page' => 'help']);
NuHomeHook::addGroup('g_no', 'x');
check('hook: x_ keys enforced', count(NuHomeHook::$problems) === 2 && !NuHomeHook::$tiles && !NuHomeHook::$groups);
NuHomeHook::reset();
NuHomeHook::addTile('x_js', ['label' => 'x', 'url' => 'javascript:alert(1)']);
NuHomeHook::addTile('x_two', ['label' => 'x', 'url' => 'https://example.com/', 'page' => 'help']);
NuHomeHook::addTile('x_nopage', ['label' => 'x', 'page' => 'nosuchpage']);
NuHomeHook::addTile('x_nolabel', ['page' => 'help']);
check('hook: targets refused like the tile editor', count(NuHomeHook::$problems) === 4 && !NuHomeHook::$tiles, implode(' | ', NuHomeHook::$problems));
NuHomeHook::reset();
NuHomeHook::addTile('x_ok', ['label' => '<b>Hi</b>', 'url' => 'index.php?p=help', 'icon' => 'bi-x" onclick="y', 'color' => 'red']);
NuHomeHook::setBadge('users', 'n', 'evil');
NuHomeHook::banner('Hello', 'nope');
check('hook: values cleaned', !NuHomeHook::$problems && NuHomeHook::$tiles['x_ok']['tile']['icon'] === 'bi-star' && NuHomeHook::$tiles['x_ok']['tile']['color'] === ''
	&& NuHomeHook::$badges['users'][1] === 'secondary' && NuHomeHook::$banners[0][1] === 'info');
NuHomeHook::setData('bad name', 1);
NuHomeHook::setData('ok', ['a' => 1]);
NuHomeHook::cacheFor(99999);
check('hook: data and cache', NuHomeHook::$data === ['ok' => ['a' => 1]] && NuHomeHook::$cache === 3600 && count(NuHomeHook::$problems) === 1);
NuHomeHook::reset();

// ---------------------------------------------------------------- browse query the nuBuilder way (0.8.382)
$cols = [['index' => 0, 'expr' => 'c.cus_name'], ['index' => 1, 'expr' => "CONCAT(cus_code, ' - ', cus_name) AS full_name"], ['index' => 2, 'expr' => 'CAST(x AS CHAR)']];
[$in, $ord] = NuBrowse::build("SELECT c.*, t.name AS tname FROM tcustomer c LEFT JOIN tcountry t ON t.id = c.cid WHERE c.a = 'x FROM y' GROUP BY c.id HAVING COUNT(*) > 0 ORDER BY tname DESC, 2 LIMIT 5", 'customer_id', $cols);
check('browse: field list replaced', str_starts_with($in, 'SELECT customer_id AS nu_pk, c.cus_name AS nu_c0, CONCAT(cus_code, \' - \', cus_name) AS nu_c1, CAST(x AS CHAR) AS nu_c2'), $in);
check('browse: from / where / group / having kept', str_contains($in, "FROM tcustomer c LEFT JOIN tcountry t ON t.id = c.cid WHERE c.a = 'x FROM y' GROUP BY c.id HAVING COUNT(*) > 0") && !str_contains($in, 'LIMIT'), $in);
check('browse: order by alias and position', str_contains($in, 't.name AS nu_o0') && str_contains($in, 't.name AS nu_o1') && $ord === 'nuT.nu_o0 DESC, nuT.nu_o1', $ord . ' | ' . $in);
[$in2] = NuBrowse::build('SELECT cus_code FROM (SELECT * FROM t) x WHERE y IN (SELECT 1 FROM z)', 'id', []);
check('browse: sub-queries', $in2 === 'SELECT id AS nu_pk FROM (SELECT * FROM t) x WHERE y IN (SELECT 1 FROM z)', $in2);
[$in3] = NuBrowse::build('SELECT a FROM t UNION SELECT a FROM u', 'id', [['index' => 0, 'expr' => 'a']]);
check('browse: UNION wrapped as before', str_contains($in3, 'FROM (SELECT a FROM t UNION SELECT a FROM u) nuX'), $in3);
// 0.8.930: comments at the end of the browse SQL are taken off (the wrapped SQL would be commented out)
[$in4] = NuBrowse::build("SELECT a FROM t\n-- note\n/* x */", 'id', [['index' => 0, 'expr' => 'a']]);
check('browse: trailing comments', $in4 === 'SELECT id AS nu_pk, a AS nu_c0 FROM t', $in4);
check('browse: comment marks inside a string kept', NuBrowse::trimTrailingComments("SELECT 'a -- b'") === "SELECT 'a -- b'");
// nuBuilder Forte 4.x announcements (0.8.958): 2FA safe addresses, nuOnProcess…() bodies, print settings
check('2fa safe ip: exact', NuAuth::ipPatternMatches('192.168.1.10', '192.168.1.10') && !NuAuth::ipPatternMatches('192.168.1.10', '192.168.1.11'));
check('2fa safe ip: wildcard', NuAuth::ipPatternMatches('192.168.*.*', '192.168.7.3') && !NuAuth::ipPatternMatches('192.168.*.*', '10.0.0.1'));
check('2fa safe ip: cidr v4 / v6', NuAuth::ipPatternMatches('10.0.0.0/8', '10.20.30.40') && NuAuth::ipPatternMatches('2001:db8::/32', '2001:db8:1::5') && !NuAuth::ipPatternMatches('2001:db8::/32', '2001:dead::1'));
check('2fa safe ip: v6 exact + wildcard', NuAuth::ipPatternMatches('::1', '::1') && NuAuth::ipPatternMatches('2001:db8::*', '2001:db8::abcd') && !NuAuth::ipPatternMatches('2001:db8::*', '192.168.0.1'));
check('onprocess: body found', NuOnProcess::body("x();\nfunction nuOnProcessObjects() {\n if (1) { \$a = 1; }\n}\n", 'nuOnProcessObjects') === "{\n if (1) { \$a = 1; }\n}");
check('onprocess: none', NuOnProcess::body('function other() {}', 'nuOnProcessObjects') === null);
check('print: numbers', NuPrintView::numbers(base64_encode('0,2')) === [0, 2] && NuPrintView::numbers('1,3') === [1, 3] && NuPrintView::numbers('[4]') === [4]);
$pc = [0 => ['index' => 0, 'width' => 90], 1 => ['index' => 1, 'width' => 0], 2 => ['index' => 2, 'width' => 50]];
check('print: default = shown columns', array_keys(NuPrintView::columns($pc, [])) === [0, 2]);
check('print: include hidden', array_keys(NuPrintView::columns($pc, ['nuPrintIncludeHiddenColumns' => '1'])) === [0, 1, 2]);
check('print: included only', array_keys(NuPrintView::columns($pc, ['nuPrintIncludedColumns' => base64_encode('1')])) === [1]);
check('print: excluded', array_keys(NuPrintView::columns($pc, ['nuPrintExcludedColumns' => base64_encode('2')])) === [0]);
check('print: csv options', NuPrintView::csvOptions(['nuPrintCSVExportOptions' => base64_encode('{"delimiter":";","autoDownload":1,"x":2}')]) === ['delimiter' => ';', 'autoDownload' => true]);
// responsive containers (0.8.959)
check('responsive: stack cleaned', NuResponsive::cleanStack(['dir' => 'h', 'gap' => '99', 'align' => 'x', 'wrap' => '1']) === ['dir' => 'h', 'gap' => 64, 'wrap' => true, 'phone_v' => true]);
check('responsive: grid columns', NuResponsive::cleanStack(['dir' => 'g', 'cols' => ['lg' => 3]]) === ['dir' => 'g', 'cols' => ['lg' => 3, 'md' => 3, 'sm' => 1]]);
check('responsive: no direction = none', NuResponsive::cleanStack(['dir' => '']) === null && NuResponsive::cleanStack(null) === null);
check('responsive: size', NuResponsive::cleanSize(['w' => 'fixed', 'px' => '5', 'grow' => 3]) === ['w' => 'fixed', 'px' => 10] && NuResponsive::cleanSize(['w' => 'fill', 'px' => 100, 'grow' => 2]) === ['w' => 'fill', 'grow' => 2]);
check('responsive: hide', NuResponsive::cleanHide(['sm', 'x']) === ['sm'] && NuResponsive::cleanHide(['sm', 'md', 'lg']) === null);
check('responsive: hide class', NuResponsive::hideClass(['nunext' => ['hide' => ['sm', 'lg']]]) === ' nuHideSm nuHideLg');
[$rc, $rs] = NuResponsive::box(['dir' => 'g', 'gap' => 8, 'cols' => ['lg' => 3, 'md' => 2, 'sm' => 1]]);
check('responsive: box', $rc === 'nuStack nuStack-g' && $rs === '--nu-stack-gap:8px;--nu-stack-cols-lg:3;--nu-stack-cols-md:2;--nu-stack-cols-sm:1;', $rc . ' ' . $rs);
[$ic, $is] = NuResponsive::item(['nunext' => []], ['dir' => 'h']);
check('responsive: item default in a row = fill', $ic === 'nuStackItem nuStackW-fill' && $is === '--nu-stack-grow:1;');
check('responsive: grid keys only sent ones', NuResponsive::gridKeys(['box' => 'b1', 'stack' => ['dir' => 'v']], 'contentbox') === ['box' => 'b1', 'stack' => ['dir' => 'v']]
	&& NuResponsive::gridKeys(['stack' => ['dir' => 'v']], 'input') === ['stack' => null]);
// AI context pack (0.8.961): help page → Markdown, function reference compact / full
$md = NuAiContext::htmlToMd('<section><h2>Title</h2><p class="doc-lead"><span class="badge doc-adv">Advanced</span> Lead <code>nuX()</code>.</p><p class="doc-for">For: x</p>'
	. '<ul><li>one</li><li><strong>two</strong></li></ul><figure><svg></svg></figure><table><tr><th>A</th><th>B</th></tr><tr><td>1</td><td>2|3</td></tr></table></section>');
check('ai context: help page as Markdown', $md === "### Title\n\nLead `nuX()`.\n\n- one\n- **two**\n\n| A | B |\n| --- | --- |\n| 1 | 2\\|3 |", $md);
$fc = NuAiContext::functions('js', false); $ff = NuAiContext::functions('js', true);
check('ai context: compact reference smaller, no custom pages', strlen($fc) < strlen($ff) && str_contains($fc, '`nuGetValue(') && !str_contains($fc, 'NuPage.fetch') && str_contains($ff, 'NuPage.fetch'));
check('ai context: file name', NuAiContext::fileName('form-x', 'md') === 'nunext-context-form-x-' . NU_VERSION . '.md');
// HTML objects: an unclosed element must not swallow the following objects (0.8.957)
$cf = NuRender::closeFragment('<big>&#9878; Balances<big>');
check('label fragment: unclosed big closed inside the label', $cf === '<big>&#9878; Balances<big></big></big>', $cf);
check('flow layout: tiny HTML object = code holder', NuRender::isCodeHolder(['sob_all_type' => 'html', 'sob_all_width' => 20, 'sob_all_height' => 20])
	&& !NuRender::isCodeHolder(['sob_all_type' => 'html', 'sob_all_width' => 300, 'sob_all_height' => 20]) && !NuRender::isCodeHolder(['sob_all_type' => 'word', 'sob_all_width' => 20, 'sob_all_height' => 20]));
check('flow layout: run button keeps its height', LayoutSize::flowStyle(['sob_all_type' => 'run', 'sob_all_height' => 30, 'sob_run_method' => 'b']) === 'height:30px;'
	&& LayoutSize::flowStyle(['sob_all_type' => 'run', 'sob_all_height' => 30, 'sob_run_method' => 'i']) === 'height:60px;');
$cf = NuRender::closeFragment('<iframe src="x">');
check('html fragment: unclosed iframe closed', $cf === '<iframe src="x"></iframe>', $cf);
$cf = NuRender::closeFragment('<div><b>a</div></span>');
check('html fragment: containers balanced, stray end tag dropped', $cf === '<div><b>a</b></div>', $cf);
$cf = NuRender::closeFragment('<n><small>Note<s/mall></n></small>');
check('html fragment: "<s/mall>" (an s tag) is closed – no strike-through after the object (0.8.978)', str_contains($cf, '</s>') && substr_count($cf, '<s') === substr_count($cf, '</s>') + 1, $cf);
$cf = NuRender::closeFragment('<p>x<br><img src="a.png"/></p><!-- open');
check('html fragment: void tags kept, comment closed', $cf === '<p>x<br><img src="a.png"/></p><!-- open-->', $cf);
$cf = NuRender::closeFragment('<script>if (a < b) "</div>";</script><div>ok</div>');
check('html fragment: script content untouched', $cf === '<script>if (a < b) "</div>";</script><div>ok</div>', $cf);
// 0.8.731: a column naming an alias of the field list gets the alias's expression – unless it is a real column or a source is unknown
$bCols = static fn(string $t): array => ['tcustomer' => ['customer_id', 'cus_code', 'cus_name', 'cid'], 'tcountry' => ['id', 'name']][$t] ?? [];
$bSql = "SELECT c.*, CONCAT(c.cus_code, ' ', c.cus_name) AS full_name, t.name AS tname, c.cus_code AS name, COUNT(*) AS n FROM tcustomer c LEFT JOIN tcountry t ON t.id = c.cid GROUP BY c.customer_id ORDER BY full_name";
[$in4, $ord4] = NuBrowse::build($bSql, 'customer_id', [['index' => 0, 'expr' => 'full_name'], ['index' => 1, 'expr' => '`tname`'], ['index' => 2, 'expr' => 'name'], ['index' => 3, 'expr' => 'n'], ['index' => 4, 'expr' => 'c.full_name'], ['index' => 5, 'expr' => 'UPPER(full_name)']], $bCols);
check('browse: alias of the field list resolved', str_contains($in4, "CONCAT(c.cus_code, ' ', c.cus_name) AS nu_c0") && str_contains($in4, 't.name AS nu_c1') && str_contains($in4, 'COUNT(*) AS nu_c3'), $in4);
check('browse: real column wins, qualified name unchanged, alias inside a call replaced (0.8.1059)', str_contains($in4, 'name AS nu_c2') && !str_contains($in4, 'c.cus_code AS nu_c2')
	&& str_contains($in4, 'c.full_name AS nu_c4') && str_contains($in4, "UPPER(CONCAT(c.cus_code, ' ', c.cus_name)) AS nu_c5") && str_contains($in4, "CONCAT(c.cus_code, ' ', c.cus_name) AS nu_o0"), $in4);
[$in5] = NuBrowse::build("SELECT x.a AS al FROM (SELECT a FROM t) x", 'id', [['index' => 0, 'expr' => 'al']], $bCols);
[$in6] = NuBrowse::build("SELECT u.a AS al FROM tunknown u", 'id', [['index' => 0, 'expr' => 'al']], $bCols);
check('browse: alias expanded with a derived or unknown table', str_contains($in5, 'x.a AS nu_c0') && str_contains($in6, 'u.a AS nu_c0'), $in5 . ' | ' . $in6);
[$in7] = NuBrowse::build('SELECT *, CONCAT(prefix, number, postfix) AS anumber FROM apartment', 'apartment_id', [['index' => 0, 'expr' => 'anumber']],
	static fn(string $t): array => $t === 'apartment' ? ['apartment_id', 'prefix', 'number', 'postfix'] : []);
check('browse: the tester\'s case (SELECT *, … AS anumber)', $in7 === 'SELECT apartment_id AS nu_pk, CONCAT(prefix, number, postfix) AS nu_c0 FROM apartment', $in7);
// 0.8.1059: an alias of the field list INSIDE a column's expression (a tester's report + patch)
$tCols = static fn(string $t): array => ['t' => ['id', 'a', 'b', 'flag', 'name', 'kind'], 'u' => ['uid', 'total']][$t] ?? [];
[$in8, $ord8] = NuBrowse::build("SELECT t.a + t.b AS c, CONCAT(t.name, '-') AS label, t.kind AS kind, t.flag AS date FROM t GROUP BY c HAVING c > 1 ORDER BY CAST(c AS UNSIGNED)", 'id', [
	['index' => 0, 'expr' => "IF(t.flag = 1, c, 0)"],
	['index' => 1, 'expr' => "IF(name LIKE '%c%' OR kind = 'c', c * 2, '')"],
	['index' => 2, 'expr' => "CONCAT(label, ' ', `c`)"],
	['index' => 3, 'expr' => "CAST(t.flag AS date)"],
	['index' => 4, 'expr' => "x.c + c.y + COALESCE(c, 0) + DATE_ADD(NOW(), INTERVAL 1 date)"],
	['index' => 5, 'expr' => "c(1)"],
	['index' => 6, 'expr' => "IF(kind = 1, 'yes', 'no')"],
], $tCols);
check('browse: alias inside an expression replaced, in brackets', str_contains($in8, 'IF(t.flag = 1, (t.a + t.b), 0) AS nu_c0'), $in8);
check('browse: alias inside an expression – text in quotes and real columns stay', str_contains($in8, "IF(name LIKE '%c%' OR kind = 'c', (t.a + t.b) * 2, '') AS nu_c1"), $in8);
check('browse: alias inside an expression – call / quoted name', str_contains($in8, "CONCAT(CONCAT(t.name, '-'), ' ', (t.a + t.b)) AS nu_c2"), $in8);
check('browse: alias after AS / INTERVAL n / qualified / function name stays', str_contains($in8, 'CAST(t.flag AS date) AS nu_c3')
	&& str_contains($in8, 'x.c + c.y + COALESCE((t.a + t.b), 0) + DATE_ADD(NOW(), INTERVAL 1 date) AS nu_c4') && str_contains($in8, 'c(1) AS nu_c5')
	&& str_contains($in8, "IF(kind = 1, 'yes', 'no') AS nu_c6"), $in8);
check('browse: alias in ORDER BY / GROUP BY / HAVING expressions', str_contains($in8, 'CAST((t.a + t.b) AS UNSIGNED) AS nu_o0')
	&& str_contains($in8, 'GROUP BY (t.a + t.b)') && str_contains($in8, 'HAVING (t.a + t.b) > 1'), $in8);
[$in9] = NuBrowse::build("SELECT x.a + 1 AS c FROM (SELECT a FROM t) x", 'id', [['index' => 0, 'expr' => 'IF(1, c, 0)']], $tCols);
check('browse: alias inside an expression with a derived table', str_contains($in9, 'IF(1, (x.a + 1), 0) AS nu_c0'), $in9);
[$in10] = NuBrowse::build("SELECT t.id, s.total AS amount_due, t.name AS label FROM t LEFT JOIN (SELECT ref, SUM(v) AS total FROM w GROUP BY ref) s ON (s.ref = t.id)", 'id',
	[['index' => 0, 'expr' => "IF(label LIKE '%a%', amount_due, '')"], ['index' => 1, 'expr' => 'COALESCE(total, ref)']], $tCols);
check('browse: alias with a LEFT JOIN of a derived table', str_contains($in10, "IF(t.name LIKE '%a%', s.total, '') AS nu_c0") && str_contains($in10, 'COALESCE(total, ref) AS nu_c1'), $in10);
[$in11] = NuBrowse::build("SELECT s.v AS amount FROM (SELECT * FROM w) s", 'id', [['index' => 0, 'expr' => 'CONCAT(amount, \'\')']], $tCols);
check('browse: alias expanded when a source cannot be checked', str_contains($in11, "CONCAT(s.v, '') AS nu_c0"), $in11);
$dc = NuBrowse::sourceColumns("FROM tcustomer c LEFT JOIN (SELECT ref, SUM(v) AS total, x.y FROM w x) z ON (z.ref = c.id)", $bCols);
check('browse: sources of FROM', NuBrowse::sourceColumns('FROM tcustomer c, tcountry t', $bCols) !== null && NuBrowse::sourceColumns('FROM db2.tcustomer c', $bCols) === null
	&& isset($dc['ref'], $dc['total'], $dc['y']) && NuBrowse::sourceColumns('FROM (SELECT * FROM w) z', $bCols) === null, json_encode($dc));
check('browse: nu_filter_match expanded', str_contains(NuBrowse::expandFilterMatch("SELECT * FROM t WHERE nu_filter_match('cus_type', 'abc')"), "FIND_IN_SET(cus_type, '#abc_filter#')"));

// ---------------------------------------------------------------- installer: nubuilder4.sql of any 4.x version (0.8.384)
$core = implode(";\n", array_map(static fn($t) => "CREATE TABLE `$t` (`{$t}_id` varchar(25) NOT NULL) ENGINE=MyISAM", NuInstall::DUMP_CORE)) . ";\n";
$okDump = "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\nSTART TRANSACTION;\n/*!40101 SET NAMES utf8mb4 */;\n" . $core
	. "INSERT INTO `zzzzsys_form` (`zzzzsys_form_id`) VALUES\n('a'),\n('b');\nALTER TABLE `zzzzsys_form` ADD PRIMARY KEY (`zzzzsys_form_id`);\n"
	. "CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `zzzzsys_run_list` AS select 1 AS id;\nCOMMIT;\n";
$r = NuInstall::checkDump($okDump);
check('dump: nuBuilder dump accepted', $r['ok'] && $r['tables'] === 5 && $r['forms'] === 2, json_encode($r));
check('dump: core tables required', !NuInstall::checkDump("CREATE TABLE `zzzzsys_form` (a int);")['ok']);
foreach (['other table' => 'CREATE TABLE customers (a int)', 'insert into other table' => 'INSERT INTO users VALUES (1)', 'USE' => 'USE mysql',
	'DROP DATABASE' => 'DROP DATABASE x', 'GRANT' => "GRANT ALL ON *.* TO 'x'@'%'", 'CREATE USER' => "CREATE USER 'x'@'%'", 'SET PASSWORD' => "SET PASSWORD = 'x'",
	'SET GLOBAL' => 'SET GLOBAL general_log = 1', 'OUTFILE' => "SELECT * FROM zzzzsys_user INTO OUTFILE '/tmp/x'", 'LOAD DATA' => "LOAD DATA INFILE '/etc/passwd' INTO TABLE zzzzsys_form",
	'trigger' => 'CREATE TRIGGER t BEFORE INSERT ON zzzzsys_form FOR EACH ROW SET @a = 1',
	'view on other name' => 'CREATE VIEW users AS SELECT 1', 'INSERT … SELECT' => 'INSERT INTO zzzzsys_form SELECT * FROM mysql.user',
	'conditional comment' => "/*!50003 CREATE PROCEDURE p() BEGIN END */",
	'function in VALUES' => "INSERT INTO zzzzsys_form (a) VALUES ((SELECT LOAD_FILE('/etc/passwd')))", 'sub-query in VALUES' => "INSERT INTO zzzzsys_form VALUES ('a'), ((SELECT 1))"] as $what => $stmt) {
	check('dump: refused ' . $what, !NuInstall::checkDump($okDump . $stmt . ";\n")['ok']);
}
check('dump: strings with SQL in VALUES', NuInstall::checkDump($okDump . "INSERT INTO `zzzzsys_object` VALUES ('x', 'SELECT * FROM t; DROP TABLE y', 'it''s', 'a\\'b', NULL, -1.5, 0x1F);\n")['ok']);
// installer: a dump that cannot be read says why (zip without / with several .sql files)
$dzDir = sys_get_temp_dir() . '/nunext-dz-' . getmypid();
@mkdir($dzDir);
$dz = new ZipArchive(); $dz->open("$dzDir/none.zip", ZipArchive::CREATE); $dz->addFromString('a.txt', 'x'); $dz->close();
$dz = new ZipArchive(); $dz->open("$dzDir/many.zip", ZipArchive::CREATE); $dz->addFromString('a.sql', 'x'); $dz->addFromString('b.sql', 'y'); $dz->close();
check('installer: zip without .sql named', NuInstall::dumpSql("$dzDir/none.zip") === null && NuInstall::dumpReadError("$dzDir/none.zip") === t('ins_dump_err_zip_none'));
check('installer: zip with several .sql named', NuInstall::dumpReadError("$dzDir/many.zip") === t('ins_dump_err_zip_many'));
$dz = new ZipArchive(); $dz->open("$dzDir/ok.zip", ZipArchive::CREATE); $dz->addFromString('dump.sql', $okDump); $dz->close();
$dzChk = NuInstall::checkDumpFile("$dzDir/ok.zip");
check('installer: dump checked as a stream (zip unpacked next to it)', $dzChk['ok'] && is_file($dzChk['file']) && $dzChk['size'] === strlen($okDump));
check('installer: unreadable zip says why', NuInstall::checkDumpFile("$dzDir/many.zip")['error'] === t('ins_dump_err_zip_many'));
foreach (glob("$dzDir/*") ?: [] as $f) @unlink($f);
@rmdir($dzDir);
// installer: the error page of nu_config() never asks nu_db() again (endless: page width / phone back read a setting)
check('nu_db: no endless loop through the config error page', str_contains((string)file_get_contents(NU_ROOT . '/core/nuapp.php'), 'if ($opening) throw new RuntimeException')
	&& str_contains((string)file_get_contents(NU_ROOT . '/core/nupagewidth.php'), 'is_file(nu_config_path())'));

// Reset database (0.8.628): a complete dump – the application's tables allowed, the other rules stay
$full = $okDump . "CREATE TABLE `customers` (`id` int);\nLOCK TABLES `customers` WRITE;\nINSERT INTO `customers` VALUES (1),(2);\nUNLOCK TABLES;\nINSERT INTO `zzzzsys_user` (`zzzzsys_user_id`) VALUES ('u1'),('u2'),('u3');\n";
check('dump: application tables refused for the installer', !NuInstall::checkDump($full)['ok']);
$r = NuInstall::checkDump($full, true);
check('dump: complete dump for Reset database', $r['ok'] && $r['app'] === 1 && $r['tables'] === 6 && $r['users'] === 3, json_encode($r));
foreach (['USE' => 'USE mysql', 'GRANT' => "GRANT ALL ON *.* TO 'x'@'%'", 'OUTFILE' => "SELECT * FROM customers INTO OUTFILE '/tmp/x'",
	'routine with OUTFILE' => "CREATE PROCEDURE p() SELECT 1 INTO OUTFILE '/tmp/x'",
	'other database' => 'CREATE TABLE mysql.x (a int)', 'INSERT … SELECT' => 'INSERT INTO customers SELECT * FROM mysql.user'] as $what => $stmt) {
	check('dump (any table): refused ' . $what, !NuInstall::checkDump($full . $stmt . ";\n", true)['ok']);
}
// complete dumps with routines (0.8.1031): DELIMITER blocks, views, triggers, procedures, sequences as nuBuilder Next's backups write them
$routines = "DROP VIEW IF EXISTS `v_cust`;\nCREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_cust` AS select `id` AS `id` from `customers`;\n"
	. "DROP TRIGGER IF EXISTS `t_cust`;\nSET @nu_saved_sql_mode = @@SESSION.sql_mode;\nDELIMITER \$\$\nCREATE TRIGGER `t_cust` BEFORE INSERT ON `customers` FOR EACH ROW BEGIN SET NEW.id = NEW.id + 1; SET @x = 'a;b'; END \$\$\nDELIMITER ;\n"
	. "DROP PROCEDURE IF EXISTS `p_x`;\nDELIMITER \$\$\nCREATE PROCEDURE `p_x`() BEGIN SELECT 1; SELECT 2; END \$\$\nDELIMITER ;\nDROP SEQUENCE IF EXISTS `s1`;\nCREATE SEQUENCE `s1` start with 1 minvalue 1 maxvalue 9223372036854775806 increment by 1 cache 1000 nocycle ENGINE=InnoDB;\nDO SETVAL(`s1`, 5, 0);\n";
$r = NuInstall::checkDump($full . $routines, true);
check('dump (any table): routines, triggers, views, sequences accepted', $r['ok'], json_encode($r));
check('dump: routines still refused for the installer', !NuInstall::checkDump($okDump . $routines)['ok']);
$sp = NuSqlImport::split($routines);
check('split: DELIMITER blocks stay one statement', count($sp) === 10 && str_ends_with($sp[4], "SET @x = 'a;b'; END") && $sp[6] === 'CREATE PROCEDURE `p_x`() BEGIN SELECT 1; SELECT 2; END', json_encode($sp));
$sp = NuSqlImport::split("SET a=1; -- x;\n# y;\nINSERT INTO t VALUES ('a\\';\nb', \"c;\", 'it''s;'); /* z; */ SELECT `q;`; /*!40000 ALTER TABLE t DISABLE KEYS */;\nSELECT 2");
check('split: strings, comments, conditional comments', $sp === ['SET a=1', "INSERT INTO t VALUES ('a\\';\nb', \"c;\", 'it''s;')", 'SELECT `q;`', '/*!40000 ALTER TABLE t DISABLE KEYS */', 'SELECT 2'], json_encode($sp));
// 0.8.1149: mysqldump's view / trigger form (version comments, DEFINER) → plain CREATE without DEFINER, accepted by the check
$mdView = "/*!50001 CREATE ALGORITHM=UNDEFINED */\n/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */\n/*!50001 VIEW `v_abs` AS select `a`.`x` AS `x` from `customers` `a` */;\n"
	. "DELIMITER ;;\n/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`%`*/ /*!50003 TRIGGER `t2` BEFORE INSERT ON `customers` FOR EACH ROW SET NEW.id = 1 */;;\nDELIMITER ;\n";
$sp = NuSqlImport::split($mdView);
check('split: mysqldump view / trigger without DEFINER', count($sp) === 2 && !preg_match('/DEFINER\s*=|\/\*!/', implode(' ', $sp)) && str_starts_with($sp[0], 'CREATE ALGORITHM=UNDEFINED') && str_contains($sp[0], 'VIEW `v_abs` AS select'), json_encode($sp));
// routines the database user may not create (shared hosts): left out and named, other errors still stop the import
$pe = static function (int $code): PDOException { $e = new PDOException('denied'); $e->errorInfo = ['42000', $code, 'denied']; return $e; };
check('import: CREATE PROCEDURE without the right is skipped', NuSqlImport::skippable($pe(1044), "CREATE PROCEDURE `IP_Add_Bad` (IN ip INT) BEGIN SELECT 1; END") === 'PROCEDURE IP_Add_Bad');
check('import: trigger / function / DROP … IF EXISTS skipped', NuSqlImport::skippable($pe(1419), 'CREATE TRIGGER `t2` BEFORE INSERT ON x FOR EACH ROW SET NEW.id = 1') === 'TRIGGER t2'
	&& NuSqlImport::skippable($pe(1227), 'DROP FUNCTION IF EXISTS `f`') === 'FUNCTION f');
check('import: other statements / errors not skipped', NuSqlImport::skippable($pe(1044), 'CREATE TABLE t (id INT)') === null
	&& NuSqlImport::skippable($pe(1064), 'CREATE PROCEDURE p() BEGIN END') === null);
$r = NuInstall::checkDump(NuSqlImport::split($full . $mdView), true);
check('dump (any table): mysqldump view / trigger accepted', $r['ok'], json_encode($r));
// views the database user may not create: left out and named (with their SQL), the check lists them first
check('import: CREATE VIEW without the right is skipped', NuSqlImport::skippable($pe(1142), 'CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_abs` AS select 1 AS `x`') === 'VIEW v_abs'
	&& NuSqlImport::skippable($pe(1142), 'CREATE VIEW v2 AS SELECT 1') === 'VIEW v2');
$vs = NuSqlImport::viewStmt('CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_abs` AS select `a`.`x` AS `x` from `customers` `a`');
check('import: view statement read', $vs !== null && $vs['name'] === 'v_abs' && !$vs['stub'] && str_starts_with($vs['body'], 'select'), json_encode($vs));
check('import: mysqldump stand-in view recognised', (NuSqlImport::viewStmt("CREATE VIEW `v_abs` AS SELECT\n 1 AS `a`,\n  1 AS `b`")['stub'] ?? false) === true
	&& NuSqlImport::viewStmt('CREATE TABLE v (a int)') === null && NuSqlImport::viewStmt('CREATE DEFINER=`x`@`y` VIEW v AS SELECT 1') === null);
$stand = "/*!50001 DROP VIEW IF EXISTS `v_abs`*/;\n/*!50001 CREATE VIEW `v_abs` AS SELECT\n 1 AS `x` */;\n";
$r = NuInstall::checkDump(NuSqlImport::split($full . $stand . $mdView), true);
check('dump: views listed (not the stand-in, not Forte 4.5\'s own)', $r['ok'] && $r['views'] === ['v_abs'], json_encode($r));
$r = NuInstall::checkDump(NuSqlImport::split($okDump . "CREATE VIEW `zzzzsys_run_list` AS SELECT 1 AS a;\n"));
check('dump: nuBuilder Forte 4.5 views not listed', $r['ok'] && $r['views'] === [], json_encode($r));
check('dump: view with OUTFILE refused', !NuInstall::checkDump(NuSqlImport::split($full . "CREATE VIEW `v9` AS SELECT 1 INTO OUTFILE '/tmp/x';\n"), true)['ok']);
$sp = NuSqlImport::split("CREATE TABLE [a;b] (x int)\nGO\nINSERT INTO #t VALUES (N'C:\\', 'x;y')\nGO\n", 'sqlsrv');
check('split: SQL Server batches (GO, [names], no backslash escapes, #temp)', $sp === ['CREATE TABLE [a;b] (x int)', "INSERT INTO #t VALUES (N'C:\\', 'x;y')"], json_encode($sp));
$tmpSql = sys_get_temp_dir() . '/nunext-split-' . bin2hex(random_bytes(4)) . '.sql.gz';
file_put_contents($tmpSql, gzencode($full . $routines));
$prog = [];
$fromFile = iterator_to_array(NuSqlImport::statements($tmpSql, 'mysql', static function ($d, $t) use (&$prog) { $prog[] = [$d, $t]; }), false);
check('split: .sql.gz read line by line = the same statements', $fromFile === NuSqlImport::split($full . $routines) && NuSqlImport::size($tmpSql) === strlen($full . $routines)
	&& $prog && end($prog)[0] === strlen($full . $routines), json_encode(end($prog)));
check('split: checkDump on a file stream', NuInstall::checkDump(NuSqlImport::statements($tmpSql), true)['ok']);
@unlink($tmpSql);
check('restore: free space check', NuSqlDump::spaceProblem('.', 100 << 20, 50.0 * 1048576) !== null && NuSqlDump::spaceProblem('.', 100 << 20, 500.0 * 1048576) === null
	&& NuSqlDump::spaceProblem('.', 10 << 20, 25.0 * 1048576) !== null);
check('dump: 4.9 table definitions', count(NuInstall::tables49()) === 35 && isset(NuInstall::tables49()['zzzzsys_object']['sob_all_access_condition']));

// ---------------------------------------------------------------- form drafts: snapshot canonical form, hash, diff (0.8.386)
$snapA = ['v' => 2, 'form' => ['zzzzsys_form_id' => 'f1', 'sfo_code' => 'c', 'sfo_javascript' => "a\nb"],
	'tabs' => [['zzzzsys_tab_id' => 't2', 'syt_title' => 'B', 'syt_order' => 20], ['zzzzsys_tab_id' => 't1', 'syt_title' => 'A', 'syt_order' => 10]],
	'objects' => [['zzzzsys_object_id' => 'o1', 'sob_all_id' => 'x', 'sob_all_label' => 'X', 'sob_all_top' => 10, 'sob_all_type' => 'input']],
	'events' => [], 'browse' => [], 'php' => [['zzzzsys_php_id' => 'f1_BE', 'sph_php' => 'echo 1;']], 'selects' => [], 'clauses' => []];
$snapB = $snapA;
$snapB['tabs'] = array_reverse($snapB['tabs']);                                   // another order, same content
$snapB['objects'][0]['sob_all_top'] = '10';                                       // number vs string
check('snapshot: hash ignores order and value types', NuFormSnapshot::hash($snapA) === NuFormSnapshot::hash($snapB));
$snapC = $snapA;
$snapC['objects'][0]['sob_all_label'] = 'Y';
check('snapshot: hash sees a change', NuFormSnapshot::hash($snapA) !== NuFormSnapshot::hash($snapC));
$snapD = $snapA;
$snapD['objects'][0]['sob_new_column'] = null;                                    // a column added by an update since
check('snapshot: column-stable hash', NuFormSnapshot::hash($snapD, $snapA) === NuFormSnapshot::hash($snapA) && NuFormSnapshot::hash($snapD) !== NuFormSnapshot::hash($snapA));
$snapE = $snapC;
$snapE['objects'][] = ['zzzzsys_object_id' => 'o2', 'sob_all_id' => 'y', 'sob_all_type' => 'select'];
$snapE['objects'][0]['sob_all_top'] = 99;                                         // placement only on o1? no: label changed too
$snapE['php'][0]['sph_php'] = 'echo 2;';
$snapE['form']['sfo_javascript'] = "a\nc";
$d = NuFormSnapshot::diff($snapA, $snapE);
check('snapshot: diff', $d['counts']['objects'] === 2 && count($d['objects']['added']) === 1 && $d['objects']['changed'][0]['sob_all_id'] === 'x'
	&& $d['counts']['php'] === 1 && $d['form'][0][0] === 'sfo_javascript' && $d['counts']['total'] === 4, json_encode($d['counts']));
$snapF = $snapA;
$snapF['objects'][0]['sob_all_top'] = 50;
$d = NuFormSnapshot::diff($snapA, $snapF);
check('snapshot: placement only = moved', $d['objects']['moved'] === 1 && !$d['objects']['changed'] && $d['counts']['total'] === 1);
check('snapshot: no change', NuFormSnapshot::diff($snapA, $snapB)['counts']['total'] === 0);

// ---------------------------------------------------------------- page forms (0.8.387)
check('page: folder names', NuPage::validCode('sales-board_2') && NuPage::validCode('A') && !NuPage::validCode('_template') && !NuPage::validCode('../x')
	&& !NuPage::validCode('a b') && !NuPage::validCode('a.b') && !NuPage::validCode('') && !NuPage::validCode(str_repeat('a', 65)) && NuPage::validCode(str_repeat('a', 64)));
check('page: asset paths', NuPage::validAssetPath('assets/app.css') && NuPage::validAssetPath('assets/img/logo 2.svg') && !NuPage::validAssetPath('assets/../index.php')
	&& !NuPage::validAssetPath('index.php') && !NuPage::validAssetPath('/etc/passwd') && !NuPage::validAssetPath('assets/.env') && !NuPage::validAssetPath('assets\\a.css')
	&& !NuPage::validAssetPath('assets//a.css') && !NuPage::validAssetPath('assets/./a.css') && !NuPage::validAssetPath('assets/c:x.css'));
check('page: guard line', NuPage::hasGuard("<?php\ndefined('NU_PAGE') || exit;\n") && NuPage::hasGuard("<?php\n/* app */\n// x\ndeclare(strict_types=1);\ndefined(\"NU_PAGE\") or die;")
	&& !NuPage::hasGuard("<?php\necho 1;\ndefined('NU_PAGE') || exit;") && !NuPage::hasGuard("<html><?php defined('NU_PAGE') || exit; ?>"));
check('page: heights', NuPage::validHeight('auto') && NuPage::validHeight('800px') && NuPage::validHeight('90vh') && NuPage::validHeight('100%') && !NuPage::validHeight('1px; x') && !NuPage::validHeight('calc(1px)'));
check('update: custom pages never touched', NuUpdate::isProtected('custom/pages/sales/index.php') && NuUpdate::isProtected('custom/lib/x.php') && NuUpdate::isProtected('custom/pages/sales/secrets.php')
	&& !NuUpdate::isProtected('custom/.htaccess') && !NuUpdate::isProtected('custom/PAGE_GUIDE.md') && !NuUpdate::isProtected('custom/pages/_template/index.php')
	&& !NuUpdate::isProtected('custom/pages/_template/assets/app.js'));
check('library CVE status: fixed / patched count as dealt with', NuSecurity::cveFixed('fixed in 2.7') && NuSecurity::cveFixed('patched locally 2026-10-23') && NuSecurity::cveFixed('Patched')
	&& !NuSecurity::cveFixed('open – no fix') && !NuSecurity::cveFixed('unpatched') && !NuSecurity::cveFixed(''));
// ---------------------------------------------------------------- start page view (NuHome, 0.8.420)
$lv = NuHome::legacyView(['size' => 'list2', 'display' => 'tabs']);
check('home view: a layout of before 0.8.420 keeps its look', $lv['style'] === 'list' && $lv['listCols'] === '2' && $lv['nav'] === 'tabs' && $lv['delay'] === 800
	&& NuHome::compat($lv) === ['list2', 'tabs'] && NuHome::legacyView(['size' => 'listwide'])['listWidth'] === 'full' && NuHome::legacyView([])['style'] === 'large');
$cv = NuHome::cleanView(['style' => 'bogus', 'desc' => 'hovercard', 'lines' => '3', 'delay' => 5, 'groupColors' => '1', 'x' => 1, 'tabStyle' => ['t_a' => 'panels', 't_z' => 'cards', 't_b' => 'nope'],
	'sizes' => ['phone' => ['nav' => 'sidebar', 'style' => 'nope'], 'watch' => ['style' => 'list'], 'tablet' => []]], ['t_a' => true, 't_b' => true], false);
check('home view: cleaned (wrong values → default, unknown keys / tabs / sizes dropped)', $cv['style'] === 'large' && $cv['desc'] === 'hovercard' && $cv['lines'] === 3 && $cv['delay'] === 300
	&& $cv['groupColors'] === true && !isset($cv['x']) && (array)$cv['tabStyle'] === ['t_a' => 'panels'] && json_encode($cv['sizes']) === '{"phone":{"nav":"sidebar"}}', json_encode($cv));
$map = ['large' => ['large', 'tabs'], 'cards' => ['large', 'tabs'], 'compact' => ['compact', 'tabs'], 'launcher' => ['compact', 'tabs'], 'panels' => ['list', 'tabs'], 'table' => ['listwide', 'tabs']];
$okMap = true;
foreach ($map as $st => $want) $okMap = $okMap && NuHome::compat(['style' => $st, 'nav' => 'sidebar']) === $want;
check('home view: size / display derived (hook variables, Customise)', $okMap && NuHome::compat(['style' => 'list', 'listCols' => '1', 'listWidth' => 'full', 'nav' => 'none']) === ['listwide', 'groups']
	&& NuHome::compat(['style' => 'list', 'listCols' => 'auto', 'nav' => 'groups'])[0] === 'list2');
$oldDef = ['v' => 2, 'display' => 'tabs', 'size' => 'compact', 'tabs' => [['id' => 't_a', 'title' => 'A']], 'groups' => [['id' => 'g_a', 'title' => 'G', 'tab' => 't_a', 'tiles' => ['users'], 'color' => '#ABCDEF']], 'hidden' => [], 'custom' => [], 'fav' => []];
$c1 = NuHome::clean($oldDef, false)[0];
$newDef = $c1; $newDef['view'] = ['style' => 'panels', 'nav' => 'sidebar', 'tabStyle' => ['t_a' => 'table', 'g_a' => 'cards'], 'sizes' => ['tablet' => ['style' => 'cards']]];
$c2 = NuHome::clean($newDef, false)[0];
check('home view: clean() is stable for old and new layouts', json_encode(NuHome::clean($c1, false)[0]) === json_encode($c1) && json_encode(NuHome::clean($c2, false)[0]) === json_encode($c2)
	&& $c1['view']['style'] === 'compact' && $c1['groups'][0]['color'] === '#abcdef' && $c2['size'] === 'list' && $c2['display'] === 'tabs' && json_encode($c2['view']['tabStyle']) === '{"t_a":"table"}');
$ov = NuHome::cleanOverlay(['view' => ['style' => 'cards', 'tabStyle' => ['t_a' => 'list'], 'nav' => 'x'], 'sizes' => ['phone' => ['desc' => 'off'], 'tablet' => ['nav' => 'nope']], 'at' => 'yesterday']);
check('home view: personal view cleaned', $ov['view'] === ['style' => 'cards'] && $ov['sizes'] === ['phone' => ['desc' => 'off']] && preg_match('/^\d{4}-/', $ov['at']) === 1
	&& NuHome::cleanOverlay(['view' => ['style' => 'nope']]) === []);
// user start pages (0.8.425): conditions, a user's own favourites / hidden tiles, report tiles
$cc = NuHome::cleanCond(['team' => 'Sales, Support ,,Sales', 'department' => [' HR ', '', ['x']], 'position' => str_repeat('p', 80), 'colour' => ['red'], 'permission' => []]);
check('user start page: conditions cleaned', $cc === ['team' => ['Sales', 'Support'], 'department' => ['HR'], 'position' => [str_repeat('p', 60)]]
	&& NuHome::cleanCond('team') === [] && count(NuHome::cleanCond(['team' => range(1, 30)])['team']) === 20);
$ovm = NuHome::cleanOverlay(['fav' => ['c_a', 'c_a', 'BAD KEY', 7], 'hide' => array_map(static fn($i) => 'c_' . $i, range(1, 80))]);
check('user start page: own favourites and hidden tiles', $ovm['fav'] === ['c_a'] && count($ovm['hide']) === NuHome::MINE_MAX && $ovm['view'] === []
	&& array_key_exists('fav', NuHome::cleanOverlay(['fav' => []])) && !array_key_exists('fav', NuHome::cleanOverlay(['hide' => ['c_b']])));
[$ct] = NuHome::cleanTile(['label' => 'R', 'kind' => 'report', 'target' => 'x', 'cond' => ['team' => 'A']], false);
[$ct2] = NuHome::cleanTile(['label' => 'L', 'kind' => 'url', 'target' => 'https://x'], false);
$cl = NuHome::clean(['groups' => [['id' => 'g_a', 'tiles' => [], 'cond' => ['position' => 'Lead']], ['id' => 'g_b', 'tiles' => []]]], false)[0];
check('user start page: report kind and conditions kept', $ct['kind'] === 'report' && $ct['cond'] === ['team' => ['A']] && !isset($ct2['cond'])
	&& $cl['groups'][0]['cond'] === ['position' => ['Lead']] && !isset($cl['groups'][1]['cond']));
// PHP 8.3 is the minimum (NU_PHP_MIN): functions and constants of PHP 8.4+ only behind a check – PHPStan's phpVersion does not know constants. Quoted names (defined('…'), constant('…')) and comments are fine.
$newer = '/(?<![\'"\w$>:])(mb_trim|mb_ltrim|mb_rtrim|mb_ucfirst|mb_lcfirst|array_find|array_find_key|array_any|array_all'
	. '|http_get_last_response_headers|http_clear_last_response_headers|array_first|array_last|get_error_handler|get_exception_handler'
	. '|request_parse_body|bcround|bcceil|bcfloor|grapheme_str_split)\s*\(|(?<![\'"\w])(CURLOPT_PREREQFUNCTION|CURLOPT_DEBUGFUNCTION|CURLOPT_TCP_KEEPCNT|CURLINFO_POSTTRANSFER_TIME_T)\b'
	. '|#\[\\?(Deprecated|NoDiscard)\b/';
$hits = [];
$files = array_merge(glob(NU_ROOT . '/{core,core/form,pages,install}/*.php', GLOB_BRACE) ?: [], array_map(static fn($f) => NU_ROOT . '/' . $f, ['index.php', 'api.php', 'nucron.php', 'nudbadmin.php']));
foreach ($files as $f) {
	foreach (file($f) ?: [] as $no => $line) {
		if (preg_match('~^\s*(\*|/\*|//)~', $line)) continue;                 // comment lines
		if (preg_match($newer, (string)preg_replace('~//.*$~', '', $line), $m)) $hits[] = basename($f) . ':' . ($no + 1) . ' ' . trim($m[0]);
	}
}
check('PHP 8.3: no PHP 8.4+ functions / constants without a check', !$hits, implode(', ', array_slice($hits, 0, 5)));
check('PHP minimum: the package asks for the same version', (json_decode((string)file_get_contents(NU_ROOT . '/nunext-manifest.json'), true)['requires']['php'] ?? '') === NU_PHP_MIN);

// browse search terms as nuBuilder reads them (0.8.427): words, "phrases", -exclusions
$bt = NuBrowse::terms('  Alpen  "Mont Blanc" -GmbH -"Lago Verde" - x x "" "open');
check('browse: search terms (words, phrases, exclusions)', $bt === ['in' => ['Alpen', 'Mont Blanc', '-', 'x', '"open'], 'out' => ['GmbH', 'Lago Verde']]
	&& NuBrowse::terms('') === ['in' => [], 'out' => []] && NuBrowse::terms('Zürich -') === ['in' => ['Zürich', '-'], 'out' => []]);
// ---------------------------------------------------------------- Excel writer (NuXlsx, 0.8.398)
check('xlsx: column names', NuXlsx::colName(1) === 'A' && NuXlsx::colName(26) === 'Z' && NuXlsx::colName(27) === 'AA' && NuXlsx::colName(16384) === 'XFD'
	&& NuXlsx::colNumber('AA') === 27 && NuXlsx::range('B3:A1') === [1, 1, 3, 2]);
$bad = 0;
foreach (['A0', '1A', 'A1:', 'ZZZZ1', 'A1;B2', 'A99999999'] as $r) { try { NuXlsx::range($r); } catch (InvalidArgumentException) { $bad++; } }
check('xlsx: invalid ranges refused', $bad === 6);
$x = NuXlsx::create('T <&>');
$s = $x->sheet('a/b:c*?[d]' . str_repeat('x', 40));
$s->header(['Text', 'Num', 'Date', 'Bool'])
	->row(['=1+1', 1.5, new DateTime('2026-03-01'), true])
	->row(["<b>&\x01\nx", -7, new DateTime('2026-03-01 10:15:00'), false])
	->row(['Sum', NuXlsx::formula('=SUM(B2:B3)'), null, NuXlsx::cell('x', ['bold' => true, 'bg' => '#FF0000', 'color' => 'nope', 'border' => 'thin'])])
	->style('B2:B4', ['format' => '0.00']);
$x->sheet('a/b:c*?[d]' . str_repeat('x', 40));
$x->sheet('')->numbersFromText()->row(['12', '007', '1e5', '-3.25']);
$bin = $x->toString();
$tmp = tempnam(sys_get_temp_dir(), 'xt');
file_put_contents($tmp, $bin);
$z = new ZipArchive();
$okZip = $z->open($tmp) === true;
$parts = [];
for ($i = 0; $okZip && $i < $z->numFiles; $i++) $parts[$z->getNameIndex($i)] = (string)$z->getFromIndex($i);
@unlink($tmp);
$wellFormed = true;
foreach ($parts as $pn => $xml) { $d = new DOMDocument(); if (!@$d->loadXML($xml)) { $wellFormed = false; echo "  bad XML: $pn\n"; } }
check('xlsx: zip with all parts, well-formed XML', $okZip && $wellFormed && isset($parts['[Content_Types].xml'], $parts['xl/workbook.xml'], $parts['xl/styles.xml'], $parts['xl/sharedStrings.xml'], $parts['xl/worksheets/sheet3.xml']));
$wb = $parts['xl/workbook.xml'] ?? '';
preg_match_all('/<sheet name="([^"]*)"/', $wb, $m);
check('xlsx: sheet names valid and unique', count($m[1]) === 3 && mb_strlen(html_entity_decode($m[1][0])) <= 31 && !preg_match('/[\/:*?\[\]]/', $m[1][0]) && $m[1][0] !== $m[1][1], implode(' | ', $m[1]));
$s1 = $parts['xl/worksheets/sheet1.xml'] ?? '';
check('xlsx: a string starting with = stays text', str_contains($s1, '<c r="A2" s="') === false && preg_match('/<c r="A2"[^>]* t="s">/', $s1) && substr_count($s1, '<f>') === 1 && str_contains($s1, '<f>SUM(B2:B3)</f>'));
check('xlsx: numbers, dates, booleans typed', (bool)preg_match('/<c r="B2"[^>]*><v>1\.5<\/v>/', $s1) && (bool)preg_match('/<c r="C2"[^>]*><v>46082<\/v>/', $s1)
	&& (bool)preg_match('/<c r="D2"[^>]*t="b"><v>1<\/v>/', $s1) && (bool)preg_match('/<c r="C3"[^>]*><v>46082\.427083/', $s1));
$ss = $parts['xl/sharedStrings.xml'] ?? '';
check('xlsx: text escaped, control characters removed', str_contains($ss, '&lt;b&gt;&amp;' . "\n" . 'x') && !str_contains($ss, "\x01"));
// exports of lists, written row by row: numbers as numbers, text with line breaks wrapped, subject / company, header without a fill
$xs = (new NuXlsxStream('List'))->asList('Search: x', 'E2E Ltd');
$xs->sheet('List', ['Code', 'Number', 'Text']);
$xs->row(['007', '12.5', "two\nlines"]);
$xsf = (string)tempnam(sys_get_temp_dir(), 'nut');
$xs->save($xsf);
$xz = new ZipArchive(); $xz->open($xsf);
$xsheet = (string)$xz->getFromName('xl/worksheets/sheet1.xml'); $xstyle = (string)$xz->getFromName('xl/styles.xml');
check('xlsx list export: text stays text, numbers are numbers', str_contains($xsheet, '>007</t>') && str_contains($xsheet, '<c r="B2"><v>12.5</v>') && (bool)preg_match('/<c r="C2" s="(\d+)" t="inlineStr">/', $xsheet, $xm)
	&& substr_count(explode('</cellXfs>', explode('<cellXfs', $xstyle)[1])[0], '<xf ') === (int)$xm[1] + 1 && str_contains($xstyle, 'wrapText="1"'), $xsheet);
check('xlsx list export: subject and company', str_contains((string)$xz->getFromName('docProps/core.xml'), '<dc:subject>Search: x<') && str_contains((string)$xz->getFromName('docProps/app.xml'), '<Company>E2E Ltd<'));
$xz->close(); unlink($xsf);
check('xlsx: header frozen with autofilter', str_contains($s1, 'state="frozen"') && str_contains($s1, '<autoFilter ref="A1:D4"/>') && str_contains($wb, '_xlnm._FilterDatabase'));
// 0.8.416: revised writer – _x escaping, 15 significant digits, recalculation, _xlfn., old dates as text, false removes a row style, merges
$x2 = NuXlsx::create('T');
$s2 = $x2->sheet('History');
$s2->row(['ABC_x0041_', 1e-20, NuXlsx::formula('TEXTJOIN(",",TRUE,A1:A2)', [], 'a'), new DateTime('1899-06-15'), NAN])
	->row([NuXlsx::cell('plain', ['bold' => false])], ['bold' => true])->height(3, 30)->merge('A5:A5');
$mergeErr = false;
try { $s2->merge('A6:B7')->merge('B7:C8'); } catch (InvalidArgumentException) { $mergeErr = true; }
$arrErr = false;
try { $s2->row([[1, 2]]); } catch (InvalidArgumentException) { $arrErr = true; }
$tmp = tempnam(sys_get_temp_dir(), 'xt'); file_put_contents($tmp, $x2->toString());
$z = new ZipArchive(); $p2 = [];
if ($z->open($tmp) === true) { for ($i = 0; $i < $z->numFiles; $i++) $p2[$z->getNameIndex($i)] = (string)$z->getFromIndex($i); $z->close(); }
@unlink($tmp);
$w2 = $p2['xl/worksheets/sheet1.xml'] ?? ''; $ss2 = $p2['xl/sharedStrings.xml'] ?? ''; $wb2 = $p2['xl/workbook.xml'] ?? '';
check('xlsx: revised writer (escaping, numbers, formulas, dates, styles, merges, History, arrays)',
	str_contains($ss2, 'ABC_x005F_x0041_') && str_contains($w2, '<v>1.0E-20</v>') && str_contains($w2, '_xlfn.TEXTJOIN') && str_contains($wb2, 'fullCalcOnLoad="1"')
	&& str_contains($ss2, '1899-06-15') && !str_contains($ss2, 'NAN') && str_contains($wb2, 'name="History 2"') && (bool)preg_match('/<row r="3"[^>]*customHeight="1"/', $w2)
	&& !str_contains($w2, 'ref="A5:A5"') && $mergeErr && $arrErr && NuXlsx::rangeRef(1, 1, 3, 2) === 'A1:B3');
$st = $parts['xl/styles.xml'] ?? '';
check('xlsx: styles (bold, fill, border, number format; invalid colour ignored)', str_contains($st, '<b/>') && str_contains($st, 'FFFF0000') && str_contains($st, 'style="thin"')
	&& str_contains($st, 'numFmtId="2"') && !str_contains($st, 'nope'));
$s3 = $parts['xl/worksheets/sheet3.xml'] ?? '';
check('xlsx: numbersFromText', (bool)preg_match('/<c r="A1"><v>12<\/v>/', $s3) && (bool)preg_match('/<c r="B1" t="s">/', $s3) && (bool)preg_match('/<c r="C1" t="s">/', $s3) && (bool)preg_match('/<c r="D1"><v>-3\.25<\/v>/', $s3));
$err = 0;
try { NuXlsx::formula('  '); } catch (InvalidArgumentException) { $err++; }
try { $x->sheet()->freeze('A1:B2'); } catch (InvalidArgumentException) { $err++; }
check('xlsx: empty formula / freeze range refused', $err === 2);

// page API versions (0.8.388)
$js = (string)file_get_contents(NU_ROOT . '/assets/js/nupage.js');
preg_match('/var NuPage = \{(.*?)\n\t\};/s', $js, $mm);
preg_match_all('/^\t\t([A-Za-z_]\w*)\s*:/m', $mm[1] ?? '', $keys);
check('page: NuPage::JS_API = the names of nupage.js', ($a = $keys[1]) && !array_diff($a, NuPage::JS_API) && !array_diff(NuPage::JS_API, $a), implode(',', $keys[1]));
$info = NuPage::apiInfo();
check('page: apiInfo', $info['current'] === NuPageContext::API_VERSION && in_array(NuPageContext::API_VERSION, $info['supported'], true)
	&& in_array('user', $info['methods'], true) && in_array('api', $info['methods'], true) && !in_array('__construct', $info['methods'], true));
check('page: declared version', NuPage::declaredApi("<?php\ndefined('NU_PAGE') || exit;\n\$nu->api(1);") === 1 && NuPage::declaredApi('<?php echo 1;') === null
	&& NuPage::declaredApi('$nu -> api( 2 )') === 2);
$scan = ['declared' => 2, 'php' => ['user' => ['index.php'], 'oldThing' => ['x.php'], 'json' => ['index.php']], 'js' => ['fetch' => ['assets/app.js'], 'gone' => ['assets/app.js']]];
$iss = NuPage::check($scan, ['supported' => [1], 'methods' => ['user', 'json'], 'deprecated' => ['json' => ['0.9.1', 'send()']], 'js' => ['fetch'], 'js_deprecated' => []]);
$lv = array_count_values(array_column($iss, 'level'));
check('page: check() – version, unknown, deprecated', count($iss) === 4 && ($lv['error'] ?? 0) === 3 && ($lv['warning'] ?? 0) === 1, json_encode($iss));
check('page: check() – a clean page', NuPage::check(['declared' => null, 'php' => ['user' => ['index.php']], 'js' => ['toast' => ['a.js']]], $info) === []);
check('page: context class', NuPage::contextClass(null) === 'NuPageContext' && NuPage::contextClass(1) === 'NuPageContext');
foreach (['custom/pages/_template/index.php'] as $f) check('page: shipped file has the guard: ' . $f, NuPage::hasGuard((string)file_get_contents(NU_ROOT . '/' . $f)));

// HTML cleaner of formatted notification texts (0.8.400)
$c = NuHtmlClean::clean('<p onclick="x()" style="color:red">Hi <b>you</b> <script>alert(1)</script><img src=x onerror=alert(1)></p><iframe src="//e"></iframe>'
	. '<a href="javascript:alert(1)">bad</a> <a href=" JaVaScRiPt:alert(1)">bad2</a> <a href="&#106;avascript:alert(1)">bad3</a> <a href="https://example.com/a?b=1&amp;c=2" onmouseover="x">ok</a>'
	. '<span style="x">span</span><ul><li>one</li></ul><!-- c --><svg><script>1</script></svg><a href="index.php?p=home">in</a><a href="mailto:a@b.c">m</a>');
check('htmlclean: no scripts, handlers, styles, iframes, images', !preg_match('/script|onclick|onerror|onmouseover|style=|iframe|<img|<svg|javascript|<!--|<span/i', $c), $c);
check('htmlclean: allowed tags and safe links stay', str_contains($c, '<p>Hi <b>you</b>') && str_contains($c, '<ul><li>one</li></ul>') && str_contains($c, '>span')
	&& str_contains($c, 'href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="noopener noreferrer">ok</a>') && str_contains($c, 'href="index.php?p=home"')
	&& str_contains($c, 'href="mailto:a@b.c"') && str_contains($c, 'bad') && !str_contains($c, 'href="javascript'), $c);
check('htmlclean: text, umlauts, empty', NuHtmlClean::clean('Grüße & <i>mehr</i>') === 'Grüße &amp; <i>mehr</i>' && NuHtmlClean::clean('  ') === ''
	&& NuHtmlClean::toText('<p>a<br>b</p><ul><li>c</li></ul>') === "a\nb\n• c", NuHtmlClean::clean('Grüße & <i>mehr</i>'));
// list cells / titles as HTML (0.8.945)
$c = NuHtmlClean::cell('<i class="fas fa-times" onclick="x()"></i> <b style="color:red">Ok</b><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">j</a><a href="index.php?p=x" target="_blank">l</a><span style="background:url(x)">s</span>');
check('htmlclean cell: icons and formatting kept, scripts / events / bad links removed', str_contains($c, '<i class="fas fa-times"></i>') && str_contains($c, '<b style="color:red">Ok</b>')
	&& !str_contains($c, 'script') && !str_contains($c, 'onerror') && !str_contains($c, 'onclick') && !str_contains($c, 'javascript') && str_contains($c, '<img src="x">')
	&& str_contains($c, 'rel="noopener noreferrer"') && str_contains($c, '<span>s</span>'), $c);
$c = NuHtmlClean::cell('<a class="stretched-link text-danger" href="index.php?p=x">l</a><div class="position-fixed p-2" style="position: fixed; top:0">x</div><b style="posi/**/tion:fixed">y</b>');
check('htmlclean cell: nothing can lie over the page', !preg_match('~stretched|fixed|/\*~', $c) && str_contains($c, 'text-danger') && str_contains($c, 'p-2'), $c);
check('htmlclean cell: plain text stays text', NuHtmlClean::cell('a < b & c') === 'a &lt; b &amp; c' && NuHtmlClean::cell('AT&T') === 'AT&amp;T'
	&& NuHtmlClean::cellText('<i class="x"></i> Name &amp; more') === 'Name & more' && NuHtmlClean::cellText('a < b') === 'a < b', NuHtmlClean::cell('a < b & c'));
check('notify: bodyHtml by format', NuNotify::bodyHtml('<b>x</b>') === '&lt;b&gt;x&lt;/b&gt;' && NuNotify::bodyHtml('<b>x</b><script>1</script>', 'html') === '<b>x</b>'
	&& NuNotify::bodyText('<p>a</p><p>b</p>', 'html') === "a\nb");

// concurrent edits (0.8.401)
check('conflict: signatures', NuConflict::sig(null) === 'n' && NuConflict::sig('') !== 'n' && NuConflict::sig('1') === NuConflict::sig(1)
	&& NuConflict::rowHash(['a' => 1, 'B' => 'x']) === NuConflict::rowHash(['b' => 'x', 'A' => '1']) && NuConflict::rowHash(['a' => 1]) !== NuConflict::rowHash(['a' => 2])
	&& NuConflict::rowSigs(['Cus_Name' => null]) === ['cus_name' => 'n']);

// form with AI (0.8.403): the JSON of an AI answer
$pa = NuFormSpec::parse("Here it is:\n```json\n{\"format\": \"nunext-form-1\", \"form\": {\"code\": \"x\"}}\n```\nBye");
$pb = NuFormSpec::parse('Text before {"form": {"code": "y"}, "tabs": []} and after');
$pc = NuFormSpec::parse("{\n  \"form\": {\"code\": \"z\", \"u\": \"https://x.ch\"},   // code\n  // a comment the AI copied\n  \"n\": 1 // one\n}");
check('formspec: parse fenced / plain / with comments / errors', is_array($pa) && $pa['form']['code'] === 'x' && is_array($pb) && $pb['form']['code'] === 'y'
	&& is_array($pc) && $pc['form']['code'] === 'z' && $pc['form']['u'] === 'https://x.ch' && is_string(NuFormSpec::parse('no json here')) && is_string(NuFormSpec::parse('{"a": ')));
$help = preg_replace('~//.*$~m', '', explode("\nRules:", NuFormSpec::formatHelp())[0]);
check('formspec: the example of the prompt is valid JSON', is_array(json_decode((string)$help, true)), json_last_error_msg());

// help: one file per page in docs/pages/, listed in docs/toc.json (0.8.493) – ids unique over all files, every #link points to an id
$helpIds = []; $helpLinks = []; $tocFiles = []; $pageProblems = [];
try { $fnHtml = NuFnRef::tabs(); } catch (Throwable) { $fnHtml = ''; }
$toc = json_decode((string)@file_get_contents(NU_ROOT . '/docs/toc.json'), true);
check('help: docs/toc.json is valid', is_array($toc) && !empty($toc['chapters']));
$rank = static function (string $sec): int {                  // how restrictive a section is: 0 everybody, 1 acl, 2 admin, 3 dev
	if (preg_match('/<section\b[^>]*\bdata-doc="dev"/', $sec)) return 3;
	if (preg_match('/<section\b[^>]*\bdata-doc="admin"/', $sec)) return 2;
	return preg_match('/<section\b[^>]*\bdata-acl="/', $sec) ? 1 : 0;
};
foreach ((array)($toc['chapters'] ?? []) as $ch) {
	$chSrc = (string)@file_get_contents(NU_ROOT . '/docs/pages/' . ($ch['file'] ?? ''));
	$chRank = $rank($chSrc);
	foreach (array_merge([$ch], (array)($ch['pages'] ?? [])) as $pg) {
		$f = (string)($pg['file'] ?? '');
		$tocFiles[] = $f;
		$src = (string)@file_get_contents(NU_ROOT . '/docs/pages/' . $f);
		if ($src === '') { $pageProblems[] = "$f missing"; continue; }
		$src = (string)preg_replace('/<!--.*?-->/s', '', $src);
		if (preg_match_all('/<section\b/', $src) !== 1 || preg_match_all('/<h2\b/', $src) !== 1) $pageProblems[] = "$f: not one section / h2";
		if (preg_match('/\b0\.8\.\d+/', $src)) $pageProblems[] = "$f: version number";
		if ($pg !== $ch && $rank($src) < $chRank) $pageProblems[] = "$f: chapter more restrictive than the page";
		$src = str_replace('<div data-nu-fnref="tabs"></div>', $fnHtml, $src);
		preg_match_all('/\sid="([^"]+)"/', $src, $m);
		foreach ($m[1] as $id) $helpIds[$id][] = $f;
		preg_match_all('/href="#([^"]+)"/', $src, $m);
		foreach ($m[1] as $l) $helpLinks[$l] = $f;
	}
}
// 0.8.884: reading level Essentials – data-level="detail" only on passages (p / li / tr / pre / div without heading), never on the lead /
// audience / see-also lines, the first paragraph after a heading, or the only content of a topic: every page and sub-section stays readable
$detBad = [];
foreach (glob(NU_ROOT . '/docs/pages/*.htm') ?: [] as $f) {
	$src = (string)file_get_contents($f);
	if (!str_contains($src, 'data-level="detail"')) continue;
	$d = new DOMDocument();
	@$d->loadHTML('<?xml encoding="utf-8"?><div id="nuRoot">' . $src . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
	$xp = new DOMXPath($d);
	$b = basename($f);
	foreach ($xp->query('//*[@data-level="detail"]') ?: [] as $el) {
		/** @var DOMElement $el */
		$cls = ' ' . $el->getAttribute('class') . ' ';
		if (!in_array($el->nodeName, ['p', 'li', 'tr', 'pre', 'div', 'ul', 'ol', 'table'], true) || $xp->query('.//h2 | .//h3', $el)->length
			|| preg_match('/ doc-(lead|for|see|sub) /', $cls)) { $detBad[] = "$b: <{$el->nodeName}>"; continue; }
		$prev = $el->previousSibling;
		while ($prev && !($prev instanceof DOMElement)) $prev = $prev->previousSibling;
		if ($prev && in_array($prev->nodeName, ['h2', 'h3'], true)) $detBad[] = "$b: first paragraph after " . trim($prev->textContent);
	}
	foreach ($xp->query('//section | //div[contains(concat(" ", @class, " "), " doc-sub ")]') ?: [] as $box) {
		/** @var DOMElement $box */
		if ($box->getAttribute('data-level') === 'advanced') continue;
		$kept = 0;
		foreach ($box->childNodes as $c) {
			if ($c instanceof DOMElement && in_array($c->nodeName, ['p', 'ul', 'ol', 'table', 'pre', 'figure', 'dl', 'div'], true)
				&& $c->getAttribute('data-level') !== 'detail' && !preg_match('/\bdoc-(for|see|sub)\b/', $c->getAttribute('class'))) $kept++;
		}
		if ($kept === 0) $detBad[] = "$b: #" . $box->getAttribute('id') . ' empty in Essentials';
	}
}
check('help: detail passages keep every topic readable in Essentials', !$detBad, implode(' | ', array_slice($detBad, 0, 6)));

// 0.8.885: no column of an own table is a reserved word of SQL Server or MySQL (CREATE TABLE writes the names unquoted – "backup"
// broke the installation on SQL Server)
$reserved = array_flip(explode(' ', 'ADD ALL ALTER AND ANY AS ASC AUTHORIZATION BACKUP BEGIN BETWEEN BREAK BROWSE BULK BY CASCADE CASE CHECK '
	. 'CHECKPOINT CLOSE CLUSTERED COALESCE COLLATE COLUMN COMMIT COMPUTE CONSTRAINT CONTAINS CONTAINSTABLE CONTINUE CONVERT CREATE CROSS CURRENT '
	. 'CURRENT_DATE CURRENT_TIME CURRENT_TIMESTAMP CURRENT_USER CURSOR DATABASE DBCC DEALLOCATE DECLARE DEFAULT DELETE DENY DESC DISK DISTINCT '
	. 'DISTRIBUTED DOUBLE DROP DUMP ELSE END ERRLVL ESCAPE EXCEPT EXEC EXECUTE EXISTS EXIT EXTERNAL FETCH FILE FILLFACTOR FOR FOREIGN FREETEXT '
	. 'FREETEXTTABLE FROM FULL FUNCTION GOTO GRANT GROUP HAVING HOLDLOCK IDENTITY IDENTITY_INSERT IDENTITYCOL IF IN INDEX INNER INSERT INTERSECT '
	. 'INTO IS JOIN KEY KILL LEFT LIKE LINENO LOAD MERGE NATIONAL NOCHECK NONCLUSTERED NOT NULL NULLIF OF OFF OFFSETS ON OPEN OPENDATASOURCE '
	. 'OPENQUERY OPENROWSET OPENXML OPTION OR ORDER OUTER OVER PERCENT PIVOT PLAN PRECISION PRIMARY PRINT PROC PROCEDURE PUBLIC RAISERROR READ '
	. 'READTEXT RECONFIGURE REFERENCES REPLICATION RESTORE RESTRICT RETURN REVERT REVOKE RIGHT ROLLBACK ROWCOUNT ROWGUIDCOL RULE SAVE SCHEMA '
	. 'SECURITYAUDIT SELECT SESSION_USER SET SETUSER SHUTDOWN SOME STATISTICS SYSTEM_USER TABLE TABLESAMPLE TEXTSIZE THEN TO TOP TRAN TRANSACTION '
	. 'TRIGGER TRUNCATE TSEQUAL UNION UNIQUE UNPIVOT UPDATE UPDATETEXT USE USER VALUES VARYING VIEW WAITFOR WHEN WHERE WHILE WITH WITHIN WRITETEXT '
	. 'ACCESSIBLE ANALYZE BEFORE BIGINT BINARY BLOB BOTH CALL CHANGE CHAR CHARACTER CONDITION DATABASES DEC DECIMAL DELAYED DESCRIBE DIV DUAL '
	. 'EACH ELSEIF ENCLOSED ESCAPED EXPLAIN FALSE FLOAT FORCE FULLTEXT GENERATED GET GROUPS IGNORE INFILE INOUT INT INTEGER INTERVAL ITERATE KEYS '
	. 'LEADING LEAVE LIMIT LINES LOCK LONG LOOP MATCH MOD MODIFIES NATURAL NUMERIC OUT PARTITION PURGE RANGE RANK READS REAL REGEXP RELEASE RENAME '
	. 'REPEAT REPLACE REQUIRE RLIKE ROW ROWS SIGNAL SMALLINT SPATIAL SQL TRAILING TRUE UNDO UNLOCK UNSIGNED USAGE USING VARCHAR WINDOW WRITE XOR'));
$resBad = [];
foreach ((new ReflectionClassConstant('NuSchema', 'TABLES'))->getValue() as $tbl => $def) {
	foreach (array_merge([(string)$def['pk']], array_map(static fn($c) => (string)$c[0], (array)$def['cols'])) as $col) {
		if (isset($reserved[strtoupper($col)])) $resBad[] = "$tbl.$col";
	}
}
check('own tables: no column is a reserved word of SQL Server / MySQL', !$resBad, implode(', ', $resBad));

// FAQ: every question has a link id, an answer, and links only to pages its readers may see (0 everybody, 1 acl, 2 admin)
$faqBad = []; $secRank = [];
foreach (glob(NU_ROOT . '/docs/pages/*.htm') ?: [] as $f) {
	$src = (string)file_get_contents($f);
	preg_match_all('/\sid="([^"]+)"/', $src, $m);
	foreach ($m[1] as $id) $secRank[$id] = $rank($src);
}
$faq = (string)file_get_contents(NU_ROOT . '/docs/pages/15-00-faq.htm');
$faqN = preg_match_all('~<details class="doc-q" id="(faq-[a-z0-9-]+)"([^>]*)><summary>(.+?)</summary><p>(.+?)</p></details>~s', $faq, $qm, PREG_SET_ORDER);
foreach ($qm as $q) {
	$may = str_contains($q[2], 'data-doc="admin"') ? 2 : (str_contains($q[2], 'data-acl=') ? 1 : 0);
	preg_match_all('/href="#([^"]+)"/', $q[4], $m);
	foreach ($m[1] as $l) if (($secRank[$l] ?? 0) > $may) $faqBad[] = $q[1] . ' → ' . $l;
}
check('faq: questions well formed, links only to pages their readers may see', $faqN > 60 && $faqN === substr_count($faq, '<details') && !$faqBad, $faqN . ' ' . implode(', ', $faqBad));

$onDisk = array_map('basename', glob(NU_ROOT . '/docs/pages/*.htm') ?: []);
check('help: every page file is in toc.json and the other way round', !array_diff($onDisk, $tocFiles) && !array_diff($tocFiles, $onDisk) && count($tocFiles) === count(array_unique($tocFiles)),
	implode(', ', array_merge(array_diff($onDisk, $tocFiles), array_diff($tocFiles, $onDisk))));
check('help: pages well formed (one section and h2, no version numbers, chapter not more restrictive)', !$pageProblems, implode('; ', array_slice($pageProblems, 0, 10)));
check('help: pages have chapters', count($helpIds) > 200 && count($tocFiles) > 50);
$dupIds = array_keys(array_filter($helpIds, static fn($f) => count($f) > 1));
check('help: ids unique over all pages', !$dupIds, implode(', ', array_slice($dupIds, 0, 10)));
$deadLinks = array_values(array_filter(array_keys($helpLinks), static fn($l) => !isset($helpIds[$l])));
check('help: every #link of the help points to an id', !$deadLinks, implode(', ', array_slice($deadLinks, 0, 15)));
preg_match_all('/data-help="([^"]+)"/', (string)preg_replace('/<!--.*?-->/s', '', (string)@file_get_contents(NU_ROOT . '/docs/nunext-tutorial.htm')), $m);
$deadTut = array_values(array_filter(array_unique($m[1]), static fn($l) => !isset($helpIds[$l])));
check('help: every help link of the tutorial points to an id', !$deadTut, implode(', ', $deadTut));
// F1 help (0.8.528): every route of NuHelpLink::MAP exists in index.php and points to a section of the help
preg_match_all("/^\t'([a-z0-9_]+)'\s*=>\s*\[/m", (string)file_get_contents(NU_ROOT . '/index.php'), $m);
$f1Bad = [];
foreach (NuHelpLink::MAP + ['home' => 'home-page', 'home ' => 'navigation-p'] as $route => $id) {
	if (!isset($helpIds[$id]) || (trim($route) !== 'home' && !in_array($route, $m[1], true))) $f1Bad[] = $route . ' → ' . $id;
}
check('help: F1 links of the pages (NuHelpLink)', !$f1Bad && count(NuHelpLink::MAP) > 40, implode(', ', $f1Bad));
// long tap on an (i): the documentation section named as the 5th argument of nu_info_tip() exists
$tipBad = [];
foreach (array_merge(glob(NU_ROOT . '/pages/*.php') ?: [], glob(NU_ROOT . '/core/*.php') ?: []) as $tf) {
	if (preg_match_all("/nu_info_tip\\([^;]*?,\\s*'[^']*',\\s*(?:true|false),\\s*'[^']*',\\s*'([a-z0-9-]+)'\\)/", (string)file_get_contents($tf), $tm)) {
		foreach ($tm[1] as $id) if (!isset($helpIds[$id])) $tipBad[] = basename($tf) . ' → ' . $id;
	}
}
check('help: documentation links of (i) tips point to an id', !$tipBad, implode(', ', $tipBad));
// page numbers (0.8.804): every route of NuPageNo::MAP exists, numbers are P<nnn>[.<n>], parse() reads the typed forms
$pnoBad = array_keys(array_filter(NuPageNo::MAP, static fn($e, $n) => !in_array($e[0], $m[1], true) || !preg_match('/^\d{3}(\.\d)?$/', (string)$n), ARRAY_FILTER_USE_BOTH));
check('page numbers: every route exists (NuPageNo)', !$pnoBad && count(NuPageNo::MAP) > 60, implode(', ', $pnoBad));
check('page numbers: parse', NuPageNo::parse('P100') === '100' && NuPageNo::parse(' p 1 ') === '001' && NuPageNo::parse('P700.2') === '700.2' && NuPageNo::parse('100') === null && NuPageNo::parse('P1000') === null);

// translations of the documentation (NuDocLang): every stored passage belongs to its file and keeps code, links and tags
$tlBad = [];
$tlP = ['tutorial.json' => [], 'pages.json' => []];
foreach (array_merge([NU_ROOT . '/docs/nunext-tutorial.htm'], glob(NU_ROOT . '/docs/pages/*.htm') ?: []) as $f) {
	foreach (NuDocLang::passages(NuDocLang::dom((string)file_get_contents($f))) as $p) $tlP[basename(NuDocLang::file('de', basename($f)))][$p['key']] = [$p['src'], isset($p['attr'])];
}
foreach (glob(NU_ROOT . '/docs/lang/*/*.json') ?: [] as $f) {
	$tlName = basename(dirname($f)) . '/' . basename($f);
	$tlT = json_decode((string)file_get_contents($f), true);
	if (!is_array($tlT) || !isset($tlP[basename($f)])) { $tlBad[] = "$tlName: not a translation file"; continue; }
	foreach ($tlT as $k => $v) {
		if (!isset($tlP[basename($f)][$k])) continue;   // its English text has changed since: shown in English until it is translated again
		$x = NuDocLang::problem($tlP[basename($f)][$k][0], (string)$v, $tlP[basename($f)][$k][1]);
		if ($x !== '') $tlBad[] = "$tlName $k: $x";
	}
}
check('documentation translations: code, links and tags as in the English text', !$tlBad, implode('; ', array_slice($tlBad, 0, 5)));
$tlDoc = '<section id="s"><h3 id="x">Hello</h3><p>Click <a href="#y">Save &amp; go</a> or <code>a &lt; b</code>.</p><ul><li>One<ul><li>Two</li></ul></li></ul><pre>keep</pre></section>';
$tlPs = NuDocLang::passages(NuDocLang::dom($tlDoc));
check('NuDocLang: passages', array_column($tlPs, 'src') === ['Hello', 'Click <a1>Save &amp; go</a1> or `a &lt; b`.', 'One', 'Two'], json_encode(array_column($tlPs, 'src')));
$tlD = NuDocLang::dom($tlDoc);
NuDocLang::apply($tlD, [$tlPs[0]['key'] => 'Salut', $tlPs[1]['key'] => '`a &lt; b` ou <a1>Enregistrer</a1>.', $tlPs[3]['key'] => 'Deux'], 'fr');
$tlH = (string)$tlD->saveHTML($tlD->getElementsByTagName('section')->item(0));
check('NuDocLang: translation put in, the rest marked as English', str_contains($tlH, '<h3 id="x">Salut</h3>') && str_contains($tlH, '<p><code dir="ltr">a &lt; b</code> ou <a href="#y">Enregistrer</a>.</p>')
	&& str_contains($tlH, '<li lang="en" dir="ltr">One<ul><li>Deux</li></ul></li>') && str_contains($tlH, '<pre>keep</pre>'), $tlH);
check('NuDocLang: problems found', NuDocLang::problem('a `b` <em>c</em>', 'x `b` <em>y</em>') === '' && NuDocLang::problem('a `b`', 'a `c`') !== '' && NuDocLang::problem('<em>c</em>', 'c') !== ''
	&& NuDocLang::problem('a <em>b</em>', 'a </em>b<em>') !== '' && NuDocLang::problem('%s of %s', '%s', true) !== '');

// function reference of the Help page (0.8.399): every function of the code is documented, and nothing that is gone
$ref = NuFnRef::load();
check('fnref: docs/nunext-functions.json is valid', isset($ref['php']['items'], $ref['js']['items']) && count($ref['php']['items']) > 150 && count($ref['js']['items']) > 300);
foreach (['php', 'js'] as $lang) {
	$code = NuFnRef::codeNames($lang);
	$doc = NuFnRef::documented($lang);
	check("fnref $lang: every function of the code has an entry", !array_diff($code, $doc), implode(', ', array_diff($code, $doc)));
	check("fnref $lang: every entry is a function of the code", !array_diff($doc, $code), implode(', ', array_diff($doc, $code)));
	$names = array_column($ref[$lang]['items'], 'n');
	check("fnref $lang: names unique", count($names) === count(array_unique($names)), implode(', ', array_keys(array_filter(array_count_values($names), static fn($c) => $c > 1))));
	$groups = array_column($ref[$lang]['groups'], 'id');
	$bad = array_filter($ref[$lang]['items'], static fn($it) => !in_array($it['g'] ?? '', $groups, true) || trim((string)($it['d'] ?? '')) === '' || trim((string)($it['s'] ?? '')) === ''
		|| !in_array($it['o'] ?? '', ['nb', 'next'], true) || !in_array($it['k'] ?? 'fn', ['fn', 'method', 'hook'], true));
	check("fnref $lang: entries complete (group, signature, description, origin)", !$bad, implode(', ', array_column($bad, 'n')));
}
// methods of page forms ($nu) and NuXlsx: the documented ones exist (and every public $nu method is documented)
$nuDoc = array_map(static fn($n) => substr($n, 5), array_filter(array_column($ref['php']['items'], 'n'), static fn($n) => str_starts_with($n, '$nu->')));
$nuCode = array_values(array_diff(NuPage::apiInfo()['methods'], ['deprecated']));
check('fnref: $nu methods = NuPageContext', !array_diff($nuCode, $nuDoc) && !array_diff($nuDoc, $nuCode), implode(', ', array_merge(array_diff($nuCode, $nuDoc), array_diff($nuDoc, $nuCode))));
$miss = [];
foreach (array_column($ref["php"]["items"], "n") as $nm) {
	if (preg_match('/^(?:NuXlsx::|\$x->)(\w+)$/', $nm, $m) && !method_exists('NuXlsx', $m[1])) $miss[] = $nm;
	if (preg_match('/^\$sheet->(\w+)$/', $nm, $m) && !method_exists('NuXlsxSheet', $m[1])) $miss[] = $nm;
}
check('fnref: documented NuXlsx methods exist', !$miss, implode(', ', $miss));
$jsDoc = array_map(static fn($n) => substr($n, 7), array_filter(array_column($ref['js']['items'], 'n'), static fn($n) => str_starts_with($n, 'NuPage.')));
check('fnref: NuPage entries = NuPage::JS_API', !array_diff(NuPage::JS_API, $jsDoc) && !array_diff($jsDoc, NuPage::JS_API));
check('fnref: render', str_contains(NuFnRef::render('php'), 'id="fn-php-nuRunQuery"') && str_contains(NuFnRef::render('js'), 'id="ref-js-hooks"')
	&& str_contains(NuFnRef::tabs(), 'data-nu-fn-tab="ref-js"') && str_contains(NuFnRef::render('js'), 'nuFnBlock nuFnOut')
	&& NuFnRef::params('nuX(string $a, int $b = 2, ...$c)')[1][2] === '2' && NuFnRef::params('nuX(string $a, int $b = 2, ...$c)')[2][3] === true
	&& NuFnRef::letter('nuRunQuery') === 'R' && NuFnRef::letter('db_fetch_row') === 'F' && NuFnRef::letter('$nu->user') === 'U');

// ---------------------------------------------------------------- library packs (0.8.405): build, check, install, roll back, index
$lpKp = sodium_crypto_sign_keypair();
$lpSk = sodium_crypto_sign_secretkey($lpKp);
$lpPk = base64_encode(sodium_crypto_sign_publickey($lpKp));
$lpTmp = sys_get_temp_dir() . '/nulp-' . bin2hex(random_bytes(4));
mkdir($lpTmp . '/src/sub', 0755, true);
file_put_contents($lpTmp . '/src/PHPMailer.php', "<?php\nnamespace PHPMailer\\PHPMailer;\nclass PHPMailer { const VERSION = '6.9.3'; }\n");
file_put_contents($lpTmp . '/src/sub/a.txt', 'a');
file_put_contents($lpTmp . '/src/nuconfig.php', '<?php // never packed');
NuLibs::$root = $lpTmp . '/site';
NuLibs::$log = false;
mkdir(NuLibs::$root, 0755);
check('libpack: version detected', NuLibs::detectVersion('phpmailer', $lpTmp . '/src') === '6.9.3');
$lpA = NuLibs::build('phpmailer', $lpTmp . '/src', $lpSk, $lpTmp . '/out', '', $lpPk);
$lpB = NuLibs::build('phpmailer', $lpTmp . '/src', $lpSk, $lpTmp . '/out', '6.9.4+nu1', $lpPk);
check('libpack: built', basename($lpA['file']) === 'nunext-lib-phpmailer-6.9.3.zip' && $lpA['files'] === 2 && basename($lpB['file']) === 'nunext-lib-phpmailer-6.9.4_nu1.zip');
$i = NuLibs::inspect($lpA['file'], $lpPk);
check('libpack: inspect ok', $i['ok'] && $i['signature'] === 'valid' && $i['name'] === 'phpmailer', implode(' ', $i['errors']));
check('libpack: nuconfig.php left out', !isset($i['manifest']['files']['nuconfig.php']));
check('libpack: other key = invalid', NuLibs::inspect($lpA['file'])['signature'] === 'invalid');
copy($lpA['file'], $lpTmp . '/same.zip');
$z = new ZipArchive(); $z->open($lpTmp . '/same.zip'); $z->addFromString('lib/sub/a.txt', 'b'); $z->close();       // same size, other content
check('libpack: changed file passes the listing', NuLibs::inspect($lpTmp . '/same.zip', $lpPk)['ok']);
$err = '';
try { NuLibs::install($lpTmp . '/same.zip', 'test', $lpPk); } catch (Throwable $e) { $err = $e->getMessage(); }
check('libpack: changed file refused at install', $err === t('lp_err_hash', 'sub/a.txt') && !NuLibs::installed('phpmailer') && !glob(NuLibs::$root . '/vendor/packs/.nunext-tmp-*'), $err);
copy($lpA['file'], $lpTmp . '/extra.zip');
$z = new ZipArchive(); $z->open($lpTmp . '/extra.zip'); $z->addFromString('lib/evil.php', '<?php'); $z->close();
check('libpack: extra file refused', !NuLibs::inspect($lpTmp . '/extra.zip', $lpPk)['ok']);
copy($lpA['file'], $lpTmp . '/path.zip');
$z = new ZipArchive(); $z->open($lpTmp . '/path.zip'); $m = json_decode((string)$z->getFromName('nunext-lib.json'), true); $m['files']['../x.php'] = $m['files']['PHPMailer.php']; $z->addFromString('nunext-lib.json', json_encode($m)); $z->close();
check('libpack: path outside refused', !NuLibs::inspect($lpTmp . '/path.zip', $lpPk)['ok']);
$r1 = NuLibs::install($lpA['file'], 'test', $lpPk);
$r2 = NuLibs::install($lpB['file'], 'test', $lpPk);
check('libpack: installed side by side', $r1['version'] === '6.9.3' && $r2['prev'] === '6.9.3' && NuLibs::activeVersion('phpmailer') === '6.9.4+nu1'
	&& is_file(NuLibs::$root . '/vendor/packs/phpmailer-6.9.4_nu1/PHPMailer.php') && (string)file_get_contents(NuLibs::$root . '/vendor/packs/phpmailer-6.9.4_nu1/.htaccess') === NuSecurity::DENY
	&& (string)file_get_contents(NuLibs::$root . '/vendor/packs/.htaccess') === NuSecurity::DENY && NuLibs::webPath('phpmailer') === 'vendor/packs/phpmailer-6.9.4_nu1');
check('libpack: state file not readable as PHP output', str_starts_with((string)file_get_contents(NuLibs::$root . '/' . NuLibs::STATE), '<?php exit; ?>'));
check('libpack: roll back', NuLibs::rollback('phpmailer') === '6.9.3' && NuLibs::activeVersion('phpmailer') === '6.9.3' && NuLibs::state()['phpmailer']['prev'] === '6.9.4+nu1');
$idx = NuLibs::buildIndex([$lpB], $lpSk);
$pi = NuLibs::parseIndex($idx, $lpPk);
check('libpack: index', count($pi) === 1 && $pi[0]['file'] === 'nunext-lib-phpmailer-6.9.4_nu1.zip' && $pi[0]['sha256'] === hash_file('sha256', $lpB['file']));
$bad = json_decode($idx, true); $bad['libs'][0]['sha256'] = str_repeat('0', 64);
$err = '';
try { NuLibs::parseIndex(json_encode($bad), $lpPk); } catch (Throwable $e) { $err = $e->getMessage(); }
check('libpack: changed index refused', $err === t('lp_err_index_sig'));
// a library version that needs a newer PHP: only that version is refused, the one before stays in the index and is offered
check('libpack: PHP a version needs', NuLibs::phpNeed('tcpdf', '7.1.1') === '8.3.0' && NuLibs::phpNeed('tcpdf', '7.0.34') === '8.2.0' && NuLibs::phpNeed('tcpdf', '6.11.3') === ''
	&& NuLibs::phpNeed('tcpdf', '7.2.0', '8.4.0') === '8.4.0' && NuLibs::phpNeed('phpspreadsheet') === '8.2.0');
$tp = static fn(string $v, string $php = ''): array => ['name' => 'tcpdf', 'version' => $v, 'file' => "nunext-lib-tcpdf-$v.zip", 'size' => 1, 'sha256' => str_repeat('a', 64)] + ($php !== '' ? ['php' => $php] : []);
$tl = NuLibs::parseIndex(NuLibs::buildIndex([$tp('7.1.1', '8.3.0')], $lpSk, [$tp('7.0.34'), $lpB]), $lpPk);
check('libpack: index keeps the version for older PHP', array_column($tl, 'version') === ['7.1.1', '7.0.34', '6.9.4+nu1'] && ($tl[0]['php'] ?? '') === '8.3.0', json_encode($tl));
check('libpack: same PHP = replaced', array_column(NuLibs::parseIndex(NuLibs::buildIndex([$tp('7.1.2', '8.3.0')], $lpSk, $tl), $lpPk), 'version') === ['7.1.2', '7.0.34', '6.9.4+nu1']);
$offer = static function (string $php) use ($tl): string {
	NuLibs::$phpVersion = $php;
	$c = array_values(array_filter(NuLibs::available(false, ['libs' => $tl])['tcpdf'], static fn($x) => $x['ok']));
	NuLibs::$phpVersion = PHP_VERSION;
	return $c ? $c[0]['version'] : '';
};
check('libpack: offered per PHP version', [$offer('8.4.1'), $offer('8.2.20'), $offer('8.1.0')] === ['7.1.1', '7.0.34', '']);
check('libpack: newer', NuLibs::newer('6.9.4', '6.9.3') && NuLibs::newer('2.6+git.1.nu2', '2.6+git.1.nu1') && !NuLibs::newer('6.9.3', '6.10.0'));
check('libpack: key check', (static function () use ($lpSk, $lpPk) { try { NuLibs::secretKey("x\n" . base64_encode($lpSk), $lpPk); } catch (Throwable) { return false; } try { NuLibs::secretKey("x\n" . base64_encode($lpSk)); } catch (Throwable) { return true; } return false; })());
// a browser pack gets the allow .htaccess; an old pack of 0.8.405–0.8.408 in third_party/ counts only while vendor/packs/ has no entry (0.8.409)
mkdir($lpTmp . '/tsrc', 0755, true);
file_put_contents($lpTmp . '/tsrc/tinymce.min.js', '/* TinyMCE version 7.9.1 */');
$lpT = NuLibs::build('tinymce', $lpTmp . '/tsrc', $lpSk, $lpTmp . '/out', '', $lpPk);
NuLibs::install($lpT['file'], 'test', $lpPk);
check('libpack: browser pack opened', (string)file_get_contents(NuLibs::$root . '/vendor/packs/tinymce-7.9.1/.htaccess') === NuLibs::ALLOW && NuLibs::tinymce() === 'vendor/packs/tinymce-7.9.1');
NuLibs::remove('tinymce');
mkdir(NuLibs::$root . '/third_party/tinymce-7.0.1', 0755, true);
file_put_contents(NuLibs::$root . '/third_party/tinymce-7.0.1/tinymce.min.js', '/* TinyMCE version 7.0.1 */');
file_put_contents(NuLibs::$root . '/third_party/nunext-libs.php', "<?php exit; ?>\n" . json_encode(['tinymce' => ['active' => '7.0.1'], 'adminer' => ['active' => '5.0.0']]));
(static function () { $r = new ReflectionProperty('NuLibs', 'legacy'); $r->setValue(null, null); })();
check('libpack: old pack in third_party/', NuLibs::tinymce() === 'third_party/tinymce-7.0.1' && NuLibs::isLegacy('tinymce') && NuLibs::activeVersion('tinymce') === '7.0.1'
	&& NuLibs::activeDir('adminer') === null && !NuLibs::installed('tinymce'));
NuLibs::install($lpT['file'], 'test', $lpPk);
check('libpack: a new pack wins over the old one', NuLibs::tinymce() === 'vendor/packs/tinymce-7.9.1' && !NuLibs::isLegacy('tinymce') && NuLibs::state()['tinymce']['prev'] === '');
NuLibs::remove('tinymce');
check('libpack: after remove the old pack counts again', NuLibs::tinymce() === 'third_party/tinymce-7.0.1');
check('update: vendor/packs protected, vendor/bundled a library', NuUpdate::isProtected('vendor/packs/x') && !NuUpdate::isProtected('vendor/bundled/x') && NuUpdate::isLibrary('vendor/bundled/jquery/jquery.min.js') && NuUpdate::isLibrary('assets/vendor/x') && !NuUpdate::isLibrary('assets/js/nuapp.js'));
mkdir($lpTmp . '/libsrc/nudb', 0755, true);
mkdir($lpTmp . '/libsrc/PHPMailer', 0755, true);
check('libpack: ../libsrc/ found (phpMyAdmin also as nudb)', NuLibs::libsrcDir('phpmyadmin', $lpTmp . '/proj') === $lpTmp . '/libsrc/nudb' && NuLibs::libsrcDir('tcpdf', $lpTmp . '/proj') === '' && NuLibs::libsrcDir('phpmailer', $lpTmp . '/proj') === $lpTmp . '/libsrc/PHPMailer'
	&& NuLibs::shortPath(dirname(NU_ROOT) . '/libsrc/tcpdf') === '../libsrc/tcpdf' && NuLibs::shortPath(NU_ROOT . '/vendor/packs/x') === 'vendor/packs/x');
mkdir($lpTmp . '/proj2/_libsrc/tcpdf', 0755, true);
check('libpack: _libsrc/ inside when ../libsrc/ is not there', NuLibs::libsrcDir('tcpdf', $lpTmp . '/proj2') === $lpTmp . '/proj2/_libsrc/tcpdf' && NuUpdate::isProtected('_libsrc/tcpdf/tcpdf.php'));
NuLibs::remove('phpmailer');
check('libpack: removed', !NuLibs::installed('phpmailer') && NuLibs::activeDir('phpmailer') === null && !NuLibs::state());
check('libpack: pack names', NuLibs::isPackName('nunext-lib-tcpdf-6.8.2.zip') && !NuLibs::isPackName('nunext-lib-tcpdf-../x.zip') && !NuLibs::validRel('a/../b') && NuLibs::validRel('a/b.php'));
NuLibs::$root = NU_ROOT;
(static function (string $d): void { $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST); foreach ($it as $f) { $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname()); } rmdir($d); })($lpTmp);

// ---------------------------------------------------------------- library versions a release needs (0.8.406)
$rq = NuLibs::required(['requires_libs' => ['tcpdf' => ['min' => '7.0.0', 'needed' => true], 'phpmyadmin' => ['min' => '5.2.0', 'needed' => false],
	'tinymce' => ['min' => '6.0.0'], 'adminer' => ['min' => '5.0.0'], 'nosuch' => ['min' => '1'], 'phpmailer' => ['min' => '../x']]]);
check('required: parsed', array_keys($rq) === ['tcpdf', 'phpmyadmin', 'tinymce', 'adminer'] && $rq['tcpdf']['needed'] && !$rq['tinymce']['needed']);
$av = ['tcpdf' => [['version' => '6.9.0', 'ok' => true, 'where' => 'local'], ['version' => '7.0.19', 'ok' => true, 'where' => 'github'], ['version' => '8.0', 'ok' => false]]];
$um = NuLibs::unmet($rq, ['tcpdf' => '6.8.2', 'phpmyadmin' => '', 'tinymce' => '8.0.0', 'adminer' => '4.8.1'], $av);
check('unmet: old needed, installed optional below', array_keys($um) === ['tcpdf', 'adminer'] && $um['tcpdf']['best']['version'] === '7.0.19' && $um['adminer']['best'] === null);
check('unmet: missing needed', isset(NuLibs::unmet($rq, ['tcpdf' => ''], [])['tcpdf']) && !NuLibs::unmet($rq, ['tcpdf' => '7.0.1', 'adminer' => '5.0.0+nu1'], []));
check('required: release file valid', NuLibs::required() !== [] && isset(NuLibs::required()['tcpdf']));
check('required: no manifest entry = nothing', NuLibs::required(['version' => '0.8.400']) === []);
// Custom code templates (0.8.524): every template has a title and a description in English, a known tab and category, unique ids
// a form sent as one field (NuPostData, nuapp.js) reads as PHP reads its fields one by one
$pdPairs = [['a', '1'], ['a', '2'], ['l[]', 'x'], ['l[]', 'y'], ['r[n1][id]', ''], ['r[n1][add]', '1'], ['r[2][form]', 'ä & =+%'], ['x.y', 'dot'], ['x z', 'sp'], ['k[a][]', '1'], ['k[a][]', '2'],
	['k[a][z]', '3'], ['m[0][0][0]', 'd'], ['t', "l1\nl2"], ['n[5]', 'five'], ['n[]', 'six'], ['s', 'text'], ['s[k]', 'over']];
parse_str(implode('&', array_map(static fn($p) => rawurlencode($p[0]) . '=' . rawurlencode($p[1]), $pdPairs)), $pdPhp);
check('form in one field: the same $_POST as PHP makes', NuPostData::read($pdPairs) === $pdPhp, json_encode([NuPostData::read($pdPairs), $pdPhp]));
check('form in one field: nonsense is left out', NuPostData::read([['a'], 'x', [1, 2], ['b[', '1'], ['c', ['x']], ['[d]', '1'], ['e', 'ok']]) === ['e' => 'ok']);
check('a cut form is recognised', NuPostData::problem(null) === '' && NuPostData::problem(['message' => 'Undefined variable']) === ''
	&& str_contains(NuPostData::problem(['message' => 'PHP Request Startup: Input variables exceeded 1000. To increase the limit change max_input_vars in php.ini.']), 'max_input_vars')
	&& str_contains(NuPostData::problem(['message' => 'PHP Request Startup: POST Content-Length of 9 bytes exceeds the limit of 8 bytes']), 'post_max_size'));
$pdHuge = [];
for ($i = 0; $i < 3000; $i++) $pdHuge[] = ["rights[$i][id]", (string)$i];
check('form in one field: more fields than PHP takes', count(NuPostData::read($pdHuge)['rights']) === 3000);

// REST API: a list where one value belongs is refused (it was saved as the text "Array")
$apiF = Closure::bind(static function (array $in, array $ok): array { try { return ['ok' => self::fields($in, $ok)]; } catch (NuApiError $e) { return ['no' => $e->errors ?? [], 'msg' => $e->getMessage()]; } }, null, NuApi::class);
check('API: a list as a code is refused, lists where they belong and single values pass', isset($apiF(['code' => ['a']], ['code'])['no']) && isset($apiF(['code' => []], ['code'])['no'])
	&& isset($apiF(['code' => 'a', 'forms' => [['form' => 'x']], 'use_2fa' => true, 'group' => null], ['code', 'forms', 'use_2fa', 'group'])['ok']), json_encode($apiF(['code' => ['a']], ['code'])));

// every text the code names has one (a wrong name is shown as it is: "csv_separator" instead of "Delimiter")
$noText = [];
foreach (array_merge(glob(NU_ROOT . '/*.php') ?: [], glob(NU_ROOT . '/core/*.php') ?: [], glob(NU_ROOT . '/core/*/*.php') ?: [], glob(NU_ROOT . '/pages/*.php') ?: []) as $f) {
	preg_match_all("/(?<![\\w\$>:])t\\(\\s*(?:\$[\\w\\[\\]'>-]+(?:\\s*[!=]==?\\s*(?:'[^']*'|\\d+|null|true|false))?\\s*\\?\\s*)?'([a-z][a-z0-9_]*)'(?:\\s*:\\s*'([a-z][a-z0-9_]*)')?\\s*[,)]/",
		(string)file_get_contents($f), $m);
	foreach (array_filter(array_merge($m[1], $m[2])) as $k) if (!nu_text_has($k)) $noText[$k] = $k . ' (' . basename($f) . ')';
}
check('texts: every name used in t(…) has a text', $noText === [], implode(', ', $noText));

$tplEn = require NU_ROOT . '/lang/en.php';
$tplIds = [];
$tplOk = true;
foreach (NuCodeTemplates::all() as $tab => $list) {
	if (!in_array($tab, ['header', 'style', 'include', 'gjs', 'gcss'], true)) $tplOk = false;
	foreach ($list as $tpl) {
		if (!isset($tplEn['ctpl_' . $tpl['id']], $tplEn['ctpl_' . $tpl['id'] . '_d'], NuCodeTemplates::CATS[$tpl['cat']]) || trim($tpl['code']) === '' || isset($tplIds[$tpl['id']])) { $tplOk = false; echo "  template: {$tpl['id']}\n"; }
		$tplIds[$tpl['id']] = true;
	}
}
check('custom code templates: texts, tabs, categories, unique ids', $tplOk && count($tplIds) >= 20);

// 0.8.714: code snippets by nuBuilder Forte's scope (cot_scope), without a scope by language
check('NuSnippets::scopeOf: JSON, separator, empty', NuSnippets::scopeOf('["0","3"]') === [0, 3] && NuSnippets::scopeOf('2#nuSep#1') === [1, 2] && NuSnippets::scopeOf('[""]') === [] && NuSnippets::scopeOf(null) === []);
$snRows = [['cot_code' => 'b_php', 'cot_source_code' => 'x', 'cot_language' => 'PHP', 'cot_scope' => '["3"]'],
	['cot_code' => 'a_both', 'cot_source_code' => 'x', 'cot_language' => 'JavaScript', 'cot_scope' => '["0","2"]'],
	['cot_code' => 'c_sql', 'cot_source_code' => 'x', 'cot_language' => 'SQL', 'cot_scope' => null],
	['cot_code' => 'd_js', 'cot_source_code' => 'x', 'cot_language' => 'JavaScript', 'cot_scope' => '[""]'],
	['cot_code' => 'e_empty', 'cot_source_code' => '', 'cot_language' => 'PHP', 'cot_scope' => '["3"]']];
$snNames = static fn(int $sc, string $l) => array_column(NuSnippets::pick($snRows, $sc, $l), 0);
check('NuSnippets::pick: scope wins, unscoped by language, sorted, no empty code', $snNames(2, 'SQL') === ['a_both', 'c_sql'] && $snNames(3, 'PHP') === ['b_php']
	&& $snNames(0, 'JS') === ['a_both', 'd_js'] && $snNames(1, 'JS') === ['d_js'] && $snNames(1, 'CSS') === []);

// 0.8.722: IP access rules
// placeholders of translations: same argument, same type, any order; a % in the text is none
$la = require NU_ROOT . '/dev/lang_args.php';
check('Language check: placeholders by argument and type', $la('%s has %d rows') === [1 => 's', 2 => 'd'] && $la('%2$d rows: %1$s') === [1 => 's', 2 => 'd']
	&& $la('%d of %s') !== $la('%s of %d') && $la('%1$s %1$s') === [1 => 's'] && $la('40 % of it, 100 %% sure, % de la') === [] && $la('%05.2f') === [1 => 'f'], json_encode($la('%s has %d rows')));
// themes: text on a colour that is hard to read, with the nearest shade that is readable
$tw = NuTheme::warnings(['accent' => '#007bff', 'nav_bg' => '#ffffff', 'nav_text' => '#999999'], ['fbtn_bg' => '#888888']);
check('Themes: contrast warnings with a shade', array_map(static fn($w) => [$w[0], $w[1], $w[3], $w[4]], $tw) === [['text', 'accent', 'light', 'accent'], ['nav_text', 'nav_bg', 'light', 'nav_text'], ['fbtn_text', 'fbtn_bg', 'dark', 'fbtn_bg']]
	&& $tw[0][2] === 3.9 && NuBranding::contrast($tw[0][5], '#ffffff') >= 4.5 && NuBranding::contrast($tw[1][5], '#ffffff') >= 4.5 && NuBranding::contrast($tw[2][5], '#ffffff') >= 4.5
	&& NuTheme::warnings(['accent' => $tw[0][5]], []) === [], json_encode($tw));
check('Themes: own text against the default page, light and dark apart', array_map(static fn($w) => [$w[0], $w[1], $w[3]], NuTheme::warnings(['text' => '#999999'], ['page_bg' => '#eeeeee']))
	=== [['text', 'page_bg', 'light'], ['text', 'surface', 'light'], ['text', 'page_bg', 'dark']], json_encode(NuTheme::warnings(['text' => '#999999'], ['page_bg' => '#eeeeee'])));
check('Themes: dark text on a light accent is fine', NuTheme::warnings(['accent' => '#ffc107'], []) === []);
// the body of an e-mail template: preview, test e-mail and nuSendEmailFromTemplate() go through the same function
$mb = NuEmailTemplate::body("Hello #name#\nAddress:\n#adr#\n#html#\n#logo#", ['name' => 'Ann', 'adr' => "Street 1\nTown", 'html' => "<p>one</p>\n<p>two</p>", 'logo' => "a < b\nc"]);
check('E-mail template: line ends of the text and of plain values become <br>, a value with HTML stays',
	$mb === "Hello Ann<br />\nAddress:<br />\nStreet 1<br />\nTown<br />\n<p>one</p>\n<p>two</p><br />\na < b<br />\nc", $mb);
// code search: a match over several lines is shown in each of them
$csH = NuCodeSearch::hits("one\nfoo(1,\n  2);\nthree\nfour\nfive\nsix", ['~foo\(1,\s+2\)~u'], 100);
$csL = []; foreach ($csH['blocks'] as $b) foreach ($b as $l) if ($l['hit']) $csL[$l['n']] = $l['html'];
check('Code search: a match over two lines', $csH['hits'] === 2 && array_keys($csL) === [2, 3] && str_contains($csL[2], '<mark>foo(1,</mark>') && str_contains($csL[3], '<mark>  2)</mark>'), json_encode($csL));
check('Code search: windows line ends, room respected', NuCodeSearch::hits("a\r\nb\r\na\r\nb", ['~a\s+b~u'], 1)['hits'] === 1 && NuCodeSearch::hits("a\r\nb", ['~a\s+b~u'], 9)['hits'] === 2
	&& NuCodeSearch::hits("x a b y", ['~a\s+b~u'], 9)['hits'] === 1);
[$ipOk, $ipBad] = NuIpAccess::parse("10.0.0.0/8, 203.0.113.7 # office\n2001:db8::/32;nope 10.0.0.0/33\n");
check('NuIpAccess::parse: lists, comments, invalid entries', $ipOk === ['10.0.0.0/8', '203.0.113.7', '2001:db8::/32'] && $ipBad === ['nope', '10.0.0.0/33']);
$ipS = NuIpAccess::clean(['on' => true, 'default' => ['10.0.0.0/8', 'bad'], 'levels' => ['lvA' => ['mode' => 'any'], 'lvR' => ['mode' => 'ranges', 'ranges' => ['192.168.1.0/24']], 'lvD' => ['mode' => 'default']], 'ga' => ['mode' => 'ranges', 'ranges' => ['127.0.0.1']]]);
check('NuIpAccess::clean: invalid rules and default entries dropped', $ipS['default'] === ['10.0.0.0/8'] && array_keys($ipS['levels']) === ['lvA', 'lvR']);
check('NuIpAccess: level rules (default list, any, own ranges)', NuIpAccess::levelAllows('lvX', '10.1.2.3', $ipS) && !NuIpAccess::levelAllows('lvX', '8.8.8.8', $ipS)
	&& NuIpAccess::levelAllows('lvA', '8.8.8.8', $ipS) && NuIpAccess::levelAllows('lvR', '192.168.1.9', $ipS) && !NuIpAccess::levelAllows('lvR', '10.1.2.3', $ipS));
check('NuIpAccess: any level allows; no level = default list', NuIpAccess::levelsAllow(['lvX', 'lvR'], '192.168.1.9', $ipS) && !NuIpAccess::levelsAllow(['lvX', 'lvR'], '8.8.8.8', $ipS)
	&& NuIpAccess::levelsAllow([], '10.9.9.9', $ipS) && !NuIpAccess::levelsAllow([], '8.8.8.8', $ipS));
check('NuIpAccess: globeadmin rule, IPv6, mapped IPv4', NuIpAccess::gaAllows('127.0.0.1', $ipS) && !NuIpAccess::gaAllows('10.1.1.1', $ipS)
	&& NuIpAccess::gaAllows('10.1.1.1', ['ga' => ['mode' => 'default', 'ranges' => []]] + $ipS) && NuIpAccess::gaAllows('8.8.8.8', ['default' => []] + ['ga' => ['mode' => 'default', 'ranges' => []]] + $ipS)
	&& NuIpAccess::matches(['2001:db8::/32'], '2001:db8:5::1') && !NuIpAccess::matches(['2001:db8::/32'], '10.0.0.1') && NuIpAccess::ip('::ffff:10.2.3.4') === '10.2.3.4');

// 0.8.740: Bootstrap 6 readiness (NuBs6)
$bs = NuBs6::scan('<div class="d-none d-md-block col-lg-6 btn-sm modal-lg form-control-sm navbar-expand-lg bi-list-md nuX-md-y offcanvas-end accordion-item">'
	. '<script>window.bootstrap.Modal; bootstrap.Tooltip.getInstance(x); nuBs.modal(y)</script>');
check('NuBs6::scan: responsive classes, not sizes / icons / own classes', ($bs['responsive'] ?? []) === ['d-md-block', 'col-lg-6', 'navbar-expand-lg']);
check('NuBs6::scan: offcanvas, accordion, window.bootstrap', ($bs['offcanvas'] ?? []) === ['offcanvas-end'] && ($bs['accordion'] ?? []) === ['accordion-item']
	&& ($bs['global'] ?? []) === ['window.bootstrap', 'bootstrap.Tooltip']);
check('NuBs6::scan: plain Bootstrap 5 markup without breakpoints finds nothing', NuBs6::scan('<div class="d-none btn btn-sm modal-lg row g-2">') === []);
$bsOwn = NuBs6::own();
check('NuBs6::own: counts the own files, nubs.js may use bootstrap', $bsOwn['total']['responsive'] > 100 && !isset($bsOwn['files']['assets/js/nubs.js']));

// 0.8.745: password policy (NuPwPolicy) – defaults without notices, invalid values, the online check through the test transport
// 0.8.754: texts for translations – nuTranslate('…') literals in code, texts of fixed select options
check('NuTranslate::codeStrings: literals of nuTranslate, not template literals with values', NuTranslate::codeStrings("x = nuTranslate('Saved'); nuMessage(nuTranslate(\"It's done\")); nuTranslate(`Hi \${n}`); nuTranslate(v); nuTranslate('Row %s1', 3)")
	=== ['Saved', "It's done", 'Row %s1']);
check('NuTranslate::optionTexts: pairs, lines, JSON, odd end; SQL ignored', NuTranslate::optionTexts("a|Apple|b|Banana|") === ['Apple', 'Banana']
	&& NuTranslate::optionTexts("1|One|\n2|Two|\n3") === ['One', 'Two', '3'] && NuTranslate::optionTexts('[["x","Ex"],"Why"]') === ['Ex', 'Why']
	&& NuTranslate::optionTexts('SELECT a, b FROM t') === [] && NuTranslate::optionTexts("-- the countries\nSELECT a FROM t") === [] && NuTranslate::optionTexts('%LANGUAGES%') === []);

// 0.8.999: SQL check of the code editors – hash variables filled in (strings and comments kept), line of a message
$f = NuSqlCheck::fill("SELECT a FROM #TABLE_ID# WHERE b = '#x#' AND c = #RECORD_ID# -- #y#\n/* #z# */ AND d = `#q#`");
check('sql check: fill', $f === "SELECT a FROM " . NuSqlCheck::TABLE_PH . " WHERE b = '#x#' AND c = NULL -- #y#\n/* #z# */ AND d = `#q#`", $f);
check('sql check: line of a message', NuSqlCheck::lineOf("SELECT *\nFROM t\nWHER x = 1", "… near 'x = 1' at line 3") === 3
	&& NuSqlCheck::lineOf("SELECT a\nFROM t\nWHERE ax = 1 AND x = 2", "Unknown column 'x' in 'WHERE'") === 3
	&& NuSqlCheck::lineOf("SELECT a.b\nFROM t a\nJOIN u o ON 1\nWHERE o.bogus = 1", "Unknown column 'o.bogus' in 'where clause'") === 4
	&& NuSqlCheck::lineOf("SELECT *\nFROM nope", "Table 'db.nope' doesn't exist") === 2
	&& NuSqlCheck::lineOf("SELECT 1", 'other') === 1);

// 0.8.1212: suggestions while typing (NuSuggest) – settings cleaned, the typed text always a value
$sgE = static fn(string $v): string => str_replace(["\\", "'"], ["\\\\", "''"], $v);
$sgM = '__nu_suggest_term__';
check('suggest: settings cleaned', NuSuggest::clean(['src' => 'x']) === null && NuSuggest::clean(['src' => 'sql', 'sql' => ' ']) === null && NuSuggest::clean(['src' => 'list', 'list' => []]) === null
	&& NuSuggest::clean('{"src":"list","list":"a\n a \n\nb","min":-3,"max":900,"strict":"0","width":5}') === ['src' => 'list', 'list' => ['a', 'b'], 'min' => 0, 'max' => 50]
	&& NuSuggest::clean(['src' => 'sql', 'sql' => 'SELECT 1', 'fill' => 'zip = adr_zip; city=adr_city, bad col! = x, y = no good', 'strict' => true, 'width' => 300])
		=== ['src' => 'sql', 'sql' => 'SELECT 1', 'min' => 1, 'max' => 15, 'strict' => true, 'fill' => ['zip' => 'adr_zip', 'city' => 'adr_city'], 'width' => 300]
	&& NuSuggest::fillText(['zip' => 'adr_zip', 'city' => 'adr_city']) === 'zip = adr_zip, city = adr_city');
check('suggest: #term# alone becomes a quoted text, inside \'…\' its escaped content, nothing inside "…" / `…` / comments',
	NuSuggest::bindTerm("SELECT a FROM t WHERE a LIKE CONCAT($sgM, '%')", "x' OR '1'='1", $sgE) === "SELECT a FROM t WHERE a LIKE CONCAT('x'' OR ''1''=''1', '%')"
	&& NuSuggest::bindTerm("WHERE a LIKE '$sgM%' AND b = 'it''s' AND c = $sgM", "o'k\\", $sgE) === "WHERE a LIKE 'o''k\\\\%' AND b = 'it''s' AND c = 'o''k\\\\'"
	&& NuSuggest::bindTerm("SELECT `$sgM`, \"$sgM\" -- $sgM\n/* $sgM */ FROM t", 'zz', $sgE) === "SELECT ``, \"\" -- $sgM\n/* $sgM */ FROM t");
check('suggest: only text inputs offer it', NuSuggest::offers(['sob_all_type' => 'input', 'sob_input_type' => 'text']) && NuSuggest::offers(['sob_all_type' => 'input', 'sob_input_type' => ''])
	&& !NuSuggest::offers(['sob_all_type' => 'input', 'sob_input_type' => 'nuDate']) && !NuSuggest::offers(['sob_all_type' => 'select'])
	&& NuSuggest::client(['sob_all_type' => 'input', 'sob_input_type' => 'text', 'sob_all_json' => '{"nunext":{"suggest":{"src":"sql","sql":"SELECT 1","fill":{"a":"b"}}}}']) === ['src' => 'sql', 'min' => 1, 'max' => 15, 'fill' => ['a' => 'b']]);

// 0.8.879: select options as nuBuilder Forte reads them (NuSelectSource)
$sk = static fn(string $s) => NuSelectSource::kind($s);
check('select source: kinds', $sk('') === '' && $sk('SELECT a FROM t') === 'query' && $sk("-- note\n  select a from t") === 'query' && $sk("/* x */ WITH c AS (SELECT 1) SELECT * FROM c") === 'query'
	&& $sk('(SELECT a FROM t) UNION (SELECT b FROM u)') === 'query' && $sk('SHOW TABLES') === 'tables' && $sk('show full tables where Table_type = "BASE TABLE"') === 'tables'
	&& $sk('%LANGUAGES%') === 'languages' && $sk('["a","b"]') === 'array' && $sk('[a, b') === 'list' && $sk('a|A|b|B') === 'list'
	&& $sk('WITH|With|WITHOUT|Without') === 'list' && $sk('SELECTED|Chosen') === 'list' && $sk('#USER_ID#|Me|x|Other') === 'list');
$so = static fn(string $s, array $h = [], bool $x = false) => NuSelectSource::options($s, $h, $x);
check('select source: pipe list – line ends, tabs, closing |, odd end, hash variables as text', $so("a|Apple|\n\tb|Banana|") === [['a', 'Apple'], ['b', 'Banana']]
	&& $so('1|One|2') === [['1', 'One'], ['2', '2']] && $so('#USER_ID#|Me|x|Other', ['USER_ID' => "u'1"]) === [["u'1", 'Me'], ['x', 'Other']]);
check('select source: nuBuilder Forte\'s own result (exact)', $so('1|One|2', [], true) === [['1', 'One'], ['2', 'Undefined']] && $so('a|A|', [], true) === [['a', 'A'], ['', 'Undefined']]
	&& $so('[1, "b"]', [], true) === [[1, 1], ['b', 'b']]);
check('select source: JSON list, pairs, hash variables, invalid JSON = pipe list', $so('["first", "second"]') === [['first', 'first'], ['second', 'second']]
	&& $so('[["1","One"],"Two"]') === [['1', 'One'], ['Two', 'Two']] && $so('["#CODE#"]', ['CODE' => 'X7']) === [['X7', 'X7']]
	&& $so('[#LIST#]', ['LIST' => '"p","q"']) === [['p', 'p'], ['q', 'q']] && $so('[a|A') === [['[a', 'A']]);
$slC = NuDB::$connected;                                      // a test connection must not count as the real one (NuLanguages)
NuDB::$override = new NuDB(['type' => 'sqlite', 'name' => ':memory:', 'host' => '', 'user' => '', 'pass' => '']);
NuDB::$override->exec("CREATE TABLE sel_t (v TEXT, t TEXT)"); NuDB::$override->exec("INSERT INTO sel_t VALUES ('a', 'Apple'), ('b', 'Banana')");
NuDB::$override->exec("CREATE TABLE __sel_hidden (x TEXT)"); NuDB::$override->exec("CREATE VIEW sel_v AS SELECT v FROM sel_t");
check('select source: SQL after a comment line, hash variable bound', $so("-- fruit\nSELECT v, t FROM sel_t WHERE v <> '#NOT#' ORDER BY v", ['NOT' => 'b']) === [['a', 'Apple']]
	&& $so("SELECT v FROM sel_t ORDER BY v") === [['a', 'a'], ['b', 'b']]);
check('select source: SHOW TABLES without "__" tables, BASE TABLE = tables only', $so('SHOW TABLES') === [['sel_t', 'sel_t'], ['sel_v', 'sel_v']]
	&& $so('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') === [['sel_t', 'sel_t']]);
NuDB::$override = null; NuDB::$connected = $slC;
$slDir = sys_get_temp_dir() . '/nunext-sel-' . getmypid();
@mkdir($slDir . '/core/languages', 0777, true);
foreach (['Slovak', 'Afrikaans', 'Portuguese (Brazil)'] as $f) file_put_contents($slDir . '/core/languages/' . $f . '.sql', '');
check('select source: %LANGUAGES% = nuBuilder Forte\'s language files', NuSelectSource::languages($slDir) === ['Afrikaans', 'Portuguese (Brazil)', 'Slovak']);
array_map('unlink', glob($slDir . '/core/languages/*.sql')); @rmdir($slDir . '/core/languages'); @rmdir($slDir . '/core'); @rmdir($slDir);
check('languages: English when nothing else decides', NuLanguages::fallback() === 'en');
$sl = NuSelectSource::languages($slDir);                       // NuLanguages::installed(): every language on the command line
check('select source: %LANGUAGES% without nuBuilder Forte = installed languages by English name, no English', in_array('German', $sl, true) && in_array('French', $sl, true) && !in_array('English', $sl, true), implode(',', $sl));
$pwD = NuPwPolicy::clean([]);
check('NuPwPolicy::clean: defaults (no change, leak both, name rule on)', $pwD['expire'] === 0 && $pwD['ga_expire'] === 0 && $pwD['warn'] === 14 && $pwD['leak'] === 'both' && $pwD['not_name'] && !$pwD['digit']);
check('NuPwPolicy::clean: invalid values dropped', NuPwPolicy::clean(['expire' => 45, 'warn' => 99, 'leak' => 'x', 'levels' => ['lvA' => 30, 'lvB' => '', 'bad id' => 30, 'lvC' => 7]])['levels'] === ['lvA' => 30]
	&& NuPwPolicy::clean(['expire' => 45])['expire'] === 0);
$pwSha = strtoupper(sha1('secret-e2e-pw'));
$pwSent = [];
NuPwPolicy::$transport = static function (string $prefix) use ($pwSha, &$pwSent) { $pwSent[] = $prefix; return "0000000000000000000000000000000000A:0\r\n" . substr($pwSha, 5) . ":17\r\n"; };
check('NuPwPolicy::online: k-anonymity (5 characters sent), count of the suffix', NuPwPolicy::online('secret-e2e-pw') === 17 && $pwSent === [substr($pwSha, 0, 5)] && NuPwPolicy::online('other-e2e-pw') === 0);
NuPwPolicy::$transport = static fn(string $prefix) => null;   // not reachable
check('NuPwPolicy::leaked: offline list as fallback, online only finds nothing', NuPwPolicy::leaked('password', 'both') === -1 && NuPwPolicy::leaked('password', 'online') === 0
	&& NuPwPolicy::leaked('Xq7!vLm2#pRt9zWk', 'offline') === 0);
NuPwPolicy::$transport = null;

// 0.8.761 (review D1): the Security check's web server rules cover every protected folder; the help shows the same nginx rules
$srv = NuSecurity::serverRules('/var/www/html', '/nunext');
$helpSec = (string)file_get_contents(NU_ROOT . '/docs/pages/07-07-security-check.htm');
$srvMiss = [];
foreach (['_update', '_libsrc', 'custom', 'apps', 'nu_uploads', 'vendor/packs/', 'phpspreadsheet', 'third_party/'] as $w) if (!str_contains($srv, $w)) $srvMiss[] = $w;
foreach (array_filter(explode("\n", $srv), static fn($l) => str_starts_with($l, 'location')) as $l) if (!str_contains($helpSec, h($l))) $srvMiss[] = 'help: ' . $l;
check('NuSecurity::serverRules: complete and identical to the help', !$srvMiss, implode(' | ', $srvMiss));
// 0.8.761 (review D2): every API scope has its description text
$scMiss = [];
$enT = require NU_ROOT . '/lang/en.php';
foreach (array_keys(NuApiClient::SCOPES) as $sc) if (!isset($enT['api_scope_' . str_replace(':', '_', $sc)])) $scMiss[] = $sc;
check('NuApiClient::SCOPES: a text api_scope_* for each', !$scMiss, implode(', ', $scMiss));

// 0.8.761 (review D8): dates in the language's order – only the day part of the pattern changes
$df = nu_dfmt('d.m.Y H:i');
check('nu_dfmt: day pattern by language, time kept', in_array($df, ['d.m.Y H:i', 'd/m/Y H:i', 'm/d/Y H:i', 'd-m-Y H:i', 'Y-m-d H:i'], true) && nu_dfmt('H:i') === 'H:i', $df);

// 0.8.744: phpMyAdmin only on MySQL / MariaDB – the installer's / update page's pack list leaves it out on SQL Server
check('NuLibs::forDb: phpMyAdmin MySQL only, Adminer everywhere', NuLibs::forDb('phpmyadmin', 'mysql') && !NuLibs::forDb('phpmyadmin', 'sqlsrv') && NuLibs::forDb('adminer', 'sqlsrv'));
try { $lpMs = NuLibs::overview(true, ['libs' => []], 'sqlsrv'); $lpMy = NuLibs::overview(true, ['libs' => []], 'mysql'); }
catch (Throwable $e) { $lpMs = $lpMy = ['err' => $e->getMessage()]; }
check('NuLibs::overview: no phpMyAdmin on SQL Server', !isset($lpMs['phpmyadmin']) && isset($lpMs['adminer']) && isset($lpMy['phpmyadmin']), json_encode(array_keys($lpMs)));

// 0.8.741: jQuery 4 preparation (NuJquery)
$jqF = NuJquery::scan("var a = \$.trim(x); if (jQuery.isArray(y)) z = \$.parseJSON(s); // \$.type(q)\n\$(el).toggleClass(); \$(b).toggleClass('on', true); \$(c).unbind('click'); f.bind(this); \$.fx.interval = 5;");
check('NuJquery::scan: removed functions, toggleClass(), unbind, fx.interval – not comments, not Function.bind',
	$jqF === ['$.trim()', '$.isArray()', '$.parseJSON()', '$.fx.interval', '.toggleClass() / .toggleClass(boolean)', '.unbind()'], implode(' | ', $jqF));
check('NuJquery::scan: modern code finds nothing', NuJquery::scan("\$('#a').on('click', fn); s.trim(); Array.isArray(x); \$('#b').toggleClass('x', on);") === []);
check('NuJquery::clean: unknown values fall back', NuJquery::clean(['jq' => 'b9', 'migrate' => 'loud', 'ga_jq' => 'c:../x.js', 'ga_warn' => 1])
	=== ['jq' => 'b3', 'migrate' => 'off', 'ga_jq' => '', 'ga_warn' => true]
	&& NuJquery::clean(['jq' => 'c:jquery-4.1.0.min.js', 'migrate' => 'restore'])['jq'] === 'c:jquery-4.1.0.min.js');
// 0.8.891: every library in the package names its project on GitHub (Update → Libraries, the name opens it)
$noUrl = array_values(array_map(static fn($l) => (string)$l['name'], array_filter(json_decode((string)file_get_contents(NU_ROOT . '/vendor/bundled/libraries.json'), true), static fn($l) => NuLibraries::projectUrl($l) === '')));
check('libraries.json: every library has a GitHub project url', $noUrl === [], implode(', ', $noUrl));
check('NuLibraries::projectUrl refuses other hosts', NuLibraries::projectUrl(['url' => 'https://evil.example/x/y']) === '' && NuLibraries::projectUrl(['url' => 'javascript:alert(1)']) === '');
check('NuLibs::projectUrl: every pack slot names its repository', array_keys(array_filter(NuLibs::SLOTS, static fn($v, $k) => NuLibs::projectUrl($k) === '', ARRAY_FILTER_USE_BOTH)) === []);
check('NuLibs::ghReleaseUrl', NuLibs::ghReleaseUrl('nuBuilder/nuBuilder-Next') === 'https://github.com/nuBuilder/nuBuilder-Next/releases/tag/libraries' && NuLibs::ghReleaseUrl('x"/><script>') === '');
check('NuJquery: bundled files exist', is_file(NU_ROOT . '/' . NU_JQUERY4 . '/jquery.min.js') && is_file(NU_ROOT . '/' . NU_JQMIGRATE3 . '/jquery-migrate.js')
	&& is_file(NU_ROOT . '/' . NU_JQMIGRATE4 . '/jquery-migrate.min.js') && !str_contains((string)file_get_contents(NU_ROOT . '/' . NU_JQCONFIRM . '/jquery-confirm.min.js'), '$.trim('));

// 0.8.622: UUID v7 keys for 36-character primary key columns
$u1 = nu_uuid(); usleep(2000); $u2 = nu_uuid();
check('nu_uuid: format, version 7, variant', (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $u1) && $u1 !== $u2);
check('nu_uuid: sorted by time', strcmp($u1, $u2) < 0 && abs(hexdec(substr(str_replace('-', '', $u1), 0, 12)) - (int)(microtime(true) * 1000)) < 5000);
check('nu_new_key: UUID for (n)(var)char(36) / uniqueidentifier, else nu_id', strlen(nu_new_key(['type' => 'varchar', 'length' => 36])) === 36
	&& strlen(nu_new_key(['type' => 'nchar', 'length' => 36])) === 36 && strlen(nu_new_key(['type' => 'uniqueidentifier', 'length' => null])) === 36
	&& strlen(nu_new_key(['type' => 'varchar', 'length' => 25])) < 36 && strlen(nu_new_key(['type' => 'varchar', 'length' => 40])) < 36 && strlen(nu_new_key(null)) < 36);

// 0.8.789: the installer's nuconfig.php for SQL Server sets $nuConfigDBType (it ended inside the header comment) and the SQL Server
// install script has every table of the MySQL ones (the form tables were missing)
$bc = NuInstall::buildConfig(['db' => ['type' => 'sqlsrv', 'host' => 'pc\\SQLEXPRESS', 'port' => '', 'name' => 'nunext', 'user' => 'sa', 'password' => 'x', 'trust' => true],
	'admin' => ['user' => 'globeadmin', 'password' => 'pw', 'email' => '', 'twofa' => false], 'opt' => ['timeout' => 120, 'timezone' => 'Europe/Zurich', 'base_url' => '', 'shared' => false, 'nub_path' => ''],
	'detect' => []]);
$bcFile = tempnam(sys_get_temp_dir(), 'nucfg');
file_put_contents($bcFile, $bc);
$bcVars = (static function (string $f): array { require $f; return get_defined_vars(); })($bcFile);
@unlink($bcFile);
check('installer config: SQL Server type and host set', ($bcVars['nuConfigDBType'] ?? '') === 'sqlsrv' && ($bcVars['nuConfigDBHost'] ?? '') === 'pc\\SQLEXPRESS'
	&& ($bcVars['nuConfigDBTrustServerCertificate'] ?? null) === true && str_contains($bc, 'means "mysql")'), substr($bc, 0, 400));
$myT = []; foreach (NuInstall::schemaFiles('nunext', 'mysql', null) as $f) { preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`?(zzzzsys_\w+)/', (string)file_get_contents($f), $mm); $myT = array_merge($myT, $mm[1]); }
preg_match_all("/OBJECT_ID\('(zzzzsys_\w+)'\) IS NULL CREATE TABLE/", (string)file_get_contents(NU_ROOT . '/install/schema_mssql.sql'), $mm);
check('SQL Server install script: every table of the MySQL scripts', !array_diff(array_unique($myT), $mm[1]), implode(', ', array_diff(array_unique($myT), $mm[1])));

// 0.8.791: MySQL-only SQL for the Compatibility check on SQL Server
$ms = NuCompat::mssqlScan(false, [
	['where' => 'A', 'form' => 'f1', 'code' => "SELECT `name`, IFNULL(x, 0), DATE_FORMAT(d, '%d.%m.%Y') FROM t WHERE note = 'LIMIT 5 IFNULL(' LIMIT 10"],
	['where' => 'B', 'form' => 'f2', 'code' => "SELECT TOP (10) ISNULL(x, 0), DATEDIFF(day, a, b), IIF(a > 1, 1, 0) FROM t -- IFNULL( in a comment\nORDER BY a OFFSET 0 ROWS FETCH NEXT 10 ROWS ONLY"],
	['where' => 'C', 'form' => '', 'code' => "SELECT DATEDIFF(NOW(), d), GROUP_CONCAT(a) FROM t WHERE a = \"x\" AND b <=> c AND flag = TRUE"],
]);
check('mssql scan: MySQL-only parts found', isset($ms['backtick'], $ms['ifnull'], $ms['datefmt'], $ms['limit'], $ms['datediff'], $ms['now'], $ms['gconcat'], $ms['dquote'], $ms['nullsafe'], $ms['boolean']), implode(',', array_keys($ms)));
check('mssql scan: T-SQL, strings and comments are no hit', !array_filter($ms, static fn($l) => in_array('B', array_column($l, 'where'), true)) && count($ms['ifnull']) === 1 && count($ms['limit']) === 1);
$phpSql = NuCompat::phpSqlStrings('$s = nuRunQuery("SELECT * FROM t WHERE id = \'$id\' LIMIT 1"); $t = \'just a text\'; nuRunQuery(\'UPDATE t SET a = NOW()\');');
check('mssql scan: SQL strings of PHP code', count($phpSql) === 2 && str_contains($phpSql[0], 'LIMIT 1') && str_contains($phpSql[1], 'NOW()'), json_encode($phpSql));

// 0.8.792: ORDER BY without repeated items (SQL Server refuses them)
check('NuDB::uniqueOrder', NuDB::uniqueOrder('nu_pk, nu_pk') === 'nu_pk' && NuDB::uniqueOrder('nu_c1 DESC, nu_pk, NU_C1 asc') === 'nu_c1 DESC, nu_pk'
	&& NuDB::uniqueOrder("COALESCE(a, b), CONCAT(a, ','), a") === "COALESCE(a, b), CONCAT(a, ','), a", NuDB::uniqueOrder('nu_c1 DESC, nu_pk, NU_C1 asc'));

// 0.8.794: form cloner dump for MySQL or SQL Server
check('cloner literal: MySQL', NuCloner::literal("it's a \\ path", 'mysql') === "'it''s a \\\\ path'", NuCloner::literal("it's a \\ path", 'mysql'));
check('cloner literal: SQL Server', NuCloner::literal("it's ä \\ path", 'sqlsrv') === "N'it''s ä \\ path'");

// 0.8.812: validation rules – expressions and evaluation (NuFormRules)
$vp = NuFormRules::parse("status = 'shipped' AND (ship_date IS EMPTY OR qty <= 0) AND code IN ('a', 'b') AND COUNT(items) >= 1 AND d BEFORE TODAY AND n BETWEEN 1 AND 9 AND x MATCHES '^\\d+$' AND a != b");
check('rules parse', is_array($vp) && $vp['op'] === 'and' && count($vp['items']) === 8 && $vp['items'][1]['op'] === 'or' && $vp['items'][3]['f'] === 'count:items'
	&& $vp['items'][2]['v'] === ['a', 'b'] && $vp['items'][4]['v'] === 'today' && $vp['items'][5]['v'] === ['1', '9'] && $vp['items'][7]['v'] === ['f' => 'b'], json_encode($vp));
check('rules parse errors', is_string(NuFormRules::parse("a = 'x")) && is_string(NuFormRules::parse('a = 1 AND')) && is_string(NuFormRules::parse('(a = 1')) && is_string(NuFormRules::parse('a BETWEEN 1')));
check('rules text round trip', NuFormRules::parse(NuFormRules::text(['op' => 'and', 'items' => $vp['items']])) == ['op' => 'and', 'items' => $vp['items']], NuFormRules::text(['op' => 'and', 'items' => $vp['items']]));
$vk = ['status' => 'text', 'qty' => 'number', 'd' => 'date', 'ok' => 'checkbox'];
$vh = static fn(string $e, array $v, array $c = []) => NuFormRules::holds(NuFormRules::parse($e), $v, $vk, $c);
check('rules evaluate', $vh("status = 'Shipped'", ['status' => 'shipped ']) && !$vh('qty > 10', ['qty' => '9.5']) && $vh('qty > 10', ['qty' => '10.5']) && $vh('qty < 100', ['qty' => '20'])
	&& $vh('ok IS EMPTY', ['ok' => '0']) && $vh("d AFTER '2020-01-01'", ['d' => '2020-02-01']) && !$vh('d BEFORE TODAY', ['d' => '']) && $vh('COUNT(items) >= 2', [], ['items' => 2])
	&& $vh("status NOT IN ('x', 'y')", ['status' => 'z']) && $vh("status MATCHES '^[A-Z]{2}\\d+$'", ['status' => 'ab12']) && $vh('qty = status', ['qty' => '3', 'status' => '3.0'])
	&& $vh("status CONTAINS 'IPP'", ['status' => 'shipped']) && $vh("status ENDS WITH 'PED'", ['status' => 'shipped']) && !$vh("status STARTS WITH 'x'", ['status' => 'shipped']));

// 0.8.814: hash variables in rules
$hp = NuFormRules::parse("qty <= #MAX_QTY# AND status IN ('a', #ST#)");
check('rules parse hash', is_array($hp) && $hp['items'][0]['v'] === ['h' => 'MAX_QTY'] && $hp['items'][1]['v'][1] === ['h' => 'ST'] && NuFormRules::text($hp) === "qty <= #MAX_QTY# AND status IN ('a', #ST#)", json_encode($hp));
NuFormRules::$hash = ['MAX_QTY' => '10', 'st' => 'b'];
check('rules hash values', NuFormRules::holds($hp, ['qty' => '9', 'status' => 'b'], ['qty' => 'number']) && !NuFormRules::holds($hp, ['qty' => '11', 'status' => 'b'], ['qty' => 'number'])
	&& NuFormRules::hashValue('max_qty') === '10' && NuFormRules::hashValue('NOPE') === null && NuFormRules::hashNames([['check' => $hp, 'msg' => 'over #MAX_QTY# (#qty#)']]) === ['MAX_QTY', 'ST', 'qty']);
NuFormRules::$hash = [];

// 0.8.815: hash variable on the left side
$hl = NuFormRules::parse("#MY_COOKIE# = 123 AND #ACCESS_LEVEL_CODE# IN ('sales', 'boss')");
NuFormRules::$hash = ['MY_COOKIE' => '123', 'ACCESS_LEVEL_CODE' => 'boss'];
check('rules hash on the left', is_array($hl) && $hl['items'][0]['f'] === '#MY_COOKIE#' && NuFormRules::holds($hl, [], [])
	&& NuFormRules::text($hl) === "#MY_COOKIE# = 123 AND #ACCESS_LEVEL_CODE# IN ('sales', 'boss')" && in_array('MY_COOKIE', NuFormRules::hashNames([['check' => $hl, 'msg' => '']]), true), json_encode($hl));
NuFormRules::$hash = ['MY_COOKIE' => '124'];
check('rules hash on the left fails', !NuFormRules::holds($hl, [], []));
NuFormRules::$hash = [];

// 0.8.863: single sign-on – JWK → PEM and the id_token checks
$sk = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$sd = openssl_pkey_get_details($sk);
$jwk = ['kty' => 'RSA', 'kid' => 'k1', 'use' => 'sig', 'n' => NuSso::b64url($sd['rsa']['n']), 'e' => NuSso::b64url($sd['rsa']['e'])];
check('sso jwkToPem = the key', trim(NuSso::jwkToPem($jwk)) === trim($sd['key']));
$mk = static function (array $c, $key = null, string $alg = 'RS256') use ($sk): string {
	$h = NuSso::b64url((string)json_encode(['alg' => $alg, 'kid' => 'k1'])) . '.' . NuSso::b64url((string)json_encode($c));
	openssl_sign($h, $sig, $key ?? $sk, OPENSSL_ALGO_SHA256);
	return $h . '.' . NuSso::b64url($sig);
};
$cl = ['iss' => 'https://idp.example', 'aud' => 'cid', 'exp' => 2000, 'iat' => 1000, 'nonce' => 'n1', 'email' => 'A@Example.com'];
$ssoErr = static function (callable $f): string { try { $f(); return 'ok'; } catch (RuntimeException $e) { return $e->getMessage(); } };
check('sso verify ok', $ssoErr(fn() => NuSso::verify($mk($cl), 'https://idp.example', 'cid', 'n1', [$jwk], 1500)) === 'ok');
$other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$bad = ['signature' => $mk($cl, $other), 'issuer' => $mk(['iss' => 'https://evil'] + $cl), 'audience' => $mk(['aud' => ['x', 'y']] + $cl),
	'expired' => $mk(['exp' => 1000] + $cl), 'nonce' => $mk(['nonce' => 'n2'] + $cl), 'alg none' => $mk($cl, null, 'none')];
foreach ($bad as $why => $tok) check('sso verify refuses: ' . $why, str_contains($ssoErr(fn() => NuSso::verify($tok, 'https://idp.example', 'cid', 'n1', [$jwk], 1500)), explode(' ', $why)[0]) || $why === 'alg none' && $ssoErr(fn() => NuSso::verify($tok, 'https://idp.example', 'cid', 'n1', [$jwk], 1500)) !== 'ok');
check('sso email', NuSso::email(['email_verified' => true] + $cl, 'other') === 'a@example.com' && NuSso::email($cl, 'other') === '' && NuSso::email(['email_verified' => false] + $cl, 'other') === ''
	&& NuSso::email($cl, 'entra') === 'a@example.com' && NuSso::email(['email_verified' => false] + $cl, 'entra') === '' && NuSso::email(['preferred_username' => 'u@x.org', 'email_verified' => true], 'other') === ''
	&& NuSso::email(['upn' => 'u@x.org'], 'entra') === '');
check('sso subject key', NuSso::subjectKey(['iss' => 'a', 'sub' => 'b']) !== NuSso::subjectKey(['iss' => 'a', 'sub' => 'c']) && NuSso::subjectKey(['iss' => 'a']) === '');
check('sso issuer rule', NuSso::validIssuer('https://login.microsoftonline.com/t/v2.0') && NuSso::validIssuer('http://127.0.0.1:9000') && !NuSso::validIssuer('http://idp.example') && !NuSso::validIssuer('https://a?b=1'));
check('sso group map: first match, any case', NuSso::mappedAccess(['Staff', 'admins'], ['group_map' => [['group' => 'ADMINS', 'access' => 'lvA'], ['group' => 'staff', 'access' => 'lvS']]]) === 'lvA'
	&& NuSso::mappedAccess(['x'], ['group_map' => [['group' => 'y', 'access' => 'lvY']]]) === '');
$ssc = NuSso::clean(['scopes' => 'email  profile', 'domains' => 'Example.com, @b.org, bad', 'group_claim' => 'roles']);
check('sso clean', $ssc['scopes'] === 'openid email profile' && $ssc['domains'] === ['example.com', 'b.org'] && $ssc['group_claim'] === 'roles' && $ssc['create'] === false && $ssc['sync'] === true, json_encode($ssc));

// 0.8.867: #ACCESS_LEVEL_IDS# – quoted id list, inserted unescaped into SQL only while it has that form
// hash variables in PHP code: a value never becomes code, wherever the variable stands (security review of 0.8.1630)
$GLOBALS['nuHvPwn'] = 0;
$hvEvil = ['A' => "x'\"\$y\n\$GLOBALS['nuHvPwn']=1;//`id`?>*/", 'N' => '42', 'M' => '-1', 'E' => "1; \$GLOBALS['nuHvPwn'] = 2; 1",
	'B' => "\nEOT;\n\$GLOBALS['nuHvPwn']=3;\n\$z = <<<EOT\n", 'W' => 'abc'];
$hvCases = [
	["\$r = '#A#';", fn($r) => is_string($r) && str_contains($r, 'nuHvPwn')],
	["// saving #A#\n\$r = 1;", fn($r) => $r === 1],
	["/* #A# */ \$r = 2;", fn($r) => $r === 2],
	["# #A#\n\$r = 3;", fn($r) => $r === 3],
	["\$r = #N# * 2;", fn($r) => $r === 84],
	["\$r = #M# == -1;", fn($r) => $r === true],
	["\$r = #E#;", fn($r) => is_string($r) && str_contains($r, 'nuHvPwn')],
	["\$r = <<<EOT\nv #B# w\nEOT;\n", fn($r) => is_string($r) && str_contains($r, 'nuHvPwn')],
	["\$r = <<<'EOT'\nv #B# w\nEOT;\n", fn($r) => is_string($r)],
	["\$v_#W# = 5; \$r = \$v_abc;", fn($r) => $r === 5],
	["\$r = \"[#A#]\";", fn($r) => is_string($r) && str_contains($r, 'nuHvPwn')],
];
foreach ($hvCases as $i => [$code, $ok]) {
	$GLOBALS['nuHvPwn'] = 0;
	$php = NuHash::php($code, $hvEvil);
	$r = null;
	try { $r = (static function () use ($php) { $r = null; eval($php); return $r; })(); } catch (Throwable $e) { $r = 'ERR ' . $e->getMessage(); }
	check("hash in PHP code, case $i", $GLOBALS['nuHvPwn'] === 0 && $ok($r), json_encode([$code, $php, $r, $GLOBALS['nuHvPwn']]));
}
check('hash in PHP: shell argument quoted', str_contains(NuHash::php('$r = `echo #E#`;', $hvEvil), "'1; \$GLOBALS"));
check('hash in PHP: leading <?php kept', str_starts_with(NuHash::php("<?php \$r = '#N#';", $hvEvil), "<?php \$r = '42';"));
check('hash in PHP: no # = unchanged', NuHash::php("\$x = 1; // #NOPE#", $hvEvil) === "\$x = 1; // #NOPE#");
check('hash idList', NuHash::idList(['a1', 'b_2', "x'y", '']) === "'a1','b_2'" && NuHash::idList([]) === "''");
check('hash ACCESS_LEVEL_IDS in SQL', NuHash::replace('IN (#ACCESS_LEVEL_IDS#)', ['ACCESS_LEVEL_IDS' => "'a1','b2'"], NuHash::SQL) === "IN ('a1','b2')"
	&& str_contains(NuHash::replace('x = #FOO#', ['FOO' => "'a1','b2'"], NuHash::HTML), '&#039;'));

// 0.8.873: bound hash variables ($nuDevSelectQueryRunParameterised)
NuHash::$bindTest = true; NuHash::$bound = [];
NuDB::$override = new NuDB(['type' => 'sqlite', 'name' => ':memory:', 'host' => '', 'user' => '', 'pass' => '']);
$bh = ['PARENT_ID' => "o'1", 'USER_ID' => 'u7', 'TABLE_ID' => 'nut1', 'ACCESS_LEVEL_IDS' => "'a','b'"];
$bs = NuHash::sql("SELECT * FROM #TABLE_ID# t WHERE t.p = '#PARENT_ID#' AND u = #USER_ID# AND a IN (#ACCESS_LEVEL_IDS#) AND x = '#NOPE#' -- #USER_ID#\n AND y = ?", $bh);
check('bound sql: markers, table / list as text, unknown kept, comment untouched', $bs === "SELECT * FROM nut1 t WHERE t.p = __nuhp_0__ AND u = __nuhp_1__ AND a IN ('a','b') AND x = '#NOPE#' -- #USER_ID#\n AND y = ?" && NuHash::$bound === ["o'1", 'u7'], $bs);
[$rs, $rp] = NuHash::resolveMarks("SELECT COUNT(*) FROM ($bs) nuT WHERE nuT.c LIKE ? AND z = '?'", ['first', 'second']);
check('bound sql: markers and ? in order', $rp === ["o'1", 'u7', 'first', 'second'] && substr_count($rs, '?') === 5 && !str_contains($rs, '__nuhp'), json_encode($rp));
[$rs2, $rp2] = NuHash::resolveMarks('SELECT __nuhp_1__ AS a WHERE b = :b', ['b' => 2]);
check('bound sql: named parameters', $rs2 === 'SELECT :nuhp1 AS a WHERE b = :b' && $rp2 === ['b' => 2, 'nuhp1' => 'u7']);
check('bound sql: cache key follows the values', NuHash::boundKey($bs) !== '' && NuHash::boundKey('SELECT 1') === '');
$bdb = NuDB::$override;
$bdb->exec("CREATE TABLE tb (id TEXT, p TEXT)"); $bdb->exec("INSERT INTO tb VALUES ('1', 'o''1'), ('2', 'x'), ('3', 'o''1')");
$bq = NuHash::sql("SELECT id FROM tb WHERE p = '#PARENT_ID#' AND '#PARENT_ID#' LIKE 'o%'", $bh);
check('bound sql: runs with the value as a parameter', array_column($bdb->all($bq . ' ORDER BY id'), 'id') === ['1', '3'] && str_contains($bq, '__nuhp_'), $bq);
NuDB::$override = null;
NuHash::$bindTest = null; NuHash::$bound = [];

// 0.8.1209: backup JSON copies streamed into a file (large tables ran out of memory)
$jdb = new NuDB(['type' => 'sqlite', 'name' => ':memory:', 'host' => '', 'user' => '', 'pass' => '']);
$jdb->exec("CREATE TABLE tj (id TEXT, v TEXT)"); $jdb->exec("INSERT INTO tj VALUES ('1', 'ä\"x'), ('2', NULL)");
$jf = tempnam(sys_get_temp_dir(), 'nutj');
$jn = NuUpdate::tableJson($jdb, 'tj', $jf);
check('backup json: rows streamed, valid JSON', $jn === 2 && json_decode((string)file_get_contents($jf), true) === [['id' => '1', 'v' => 'ä"x'], ['id' => '2', 'v' => null]], (string)file_get_contents($jf));
NuUpdate::tableJson($jdb, 'tj', $jf, true);
check('backup json: rows left out = []', file_get_contents($jf) === '[]');
$jdb->exec("CREATE TABLE tje (id TEXT)");
NuUpdate::tableJson($jdb, 'tje', $jf);
check('backup json: empty table = []', file_get_contents($jf) === '[]');
@unlink($jf);
// SQL check: the ODBC driver's prefix is not part of the message
$sqm = new ReflectionMethod(NuSqlCheck::class, 'message');
$sqe = new PDOException('x'); $sqe->errorInfo = ['42000', 102, "[Microsoft][ODBC Driver 17 for SQL Server][SQL Server]Incorrect syntax near 'WH'."];
check('sql check: ODBC prefix removed', $sqm->invoke(null, $sqe) === "Incorrect syntax near 'WH'.", $sqm->invoke(null, $sqe));
// SQL Server's DROP TABLE (IF OBJECT_ID … DROP TABLE …) forgets the cached list of tables
$jdb->tableExists('tj');
$nw = new ReflectionMethod(NuDB::class, 'noteWrite');
$tc = new ReflectionProperty(NuDB::class, 'tableCache');
$nw->invoke($jdb, "IF OBJECT_ID('tj') IS NOT NULL DROP TABLE tj");
$c1 = $tc->getValue($jdb);
$jdb->tableExists('tj');
$nw->invoke($jdb, "EXEC sp_rename 'tj', 'tk'");
check('table cache: SQL Server batches (IF … DROP, EXEC) clear it', $c1 === [] && $tc->getValue($jdb) === []);

// 0.8.874: Markdown in report fields, HTML made safe for TCPDF
$mdh = NuMarkdown::toHtml("# Title\nA **b** *i* `c` ~~d~~ [l](https://x.org) [j](javascript:x) <b>x</b>\nnext\n\n- one\n- two\n  - deep\n1. first\n\n| a | b |\n|---|--:|\n| 1 | 2 |\n\n> q\n\n---");
check('markdown: blocks and inline', str_contains($mdh, '<h1>Title</h1>') && str_contains($mdh, '<b>b</b>') && str_contains($mdh, '<i>i</i>') && str_contains($mdh, '<font face="courier">c</font>')
	&& str_contains($mdh, '<del>d</del>') && str_contains($mdh, '<a href="https://x.org">l</a>') && !str_contains($mdh, 'javascript') && str_contains($mdh, '&lt;b&gt;x&lt;/b&gt;')
	&& str_contains($mdh, '<br>next') && str_contains($mdh, '<ul><li>one</li><li>two<ul><li>deep</li></ul></li></ul>') && str_contains($mdh, '<ol><li>first</li></ol>')
	&& str_contains($mdh, '<td align="right">2</td>') && str_contains($mdh, '<blockquote><p>q</p></blockquote>') && str_contains($mdh, '<hr>'), $mdh);
check('markdown: hash names keep their underscores', NuMarkdown::toHtml('#USER_NAME# and #nu_pages#') === '<p>#USER_NAME# and #nu_pages#</p>');
// 0.8.1062: <img> paths of the web server become full file paths (TCPDF 7 does not look below the document root)
$liDir = sys_get_temp_dir() . '/nunext-li-' . getmypid();
@mkdir($liDir . '/fotos', 0777, true);
file_put_contents($liDir . '/fotos/a b.jpg', 'x');
file_put_contents($liDir . '/secret.php', 'x');
$liReal = realpath($liDir);
$li = NuReportEngine::localImages('<p><img src="/fotos/a%20b.jpg?v=1" width="5"><img src=\'fotos/a b.jpg\'><img src="/fotos/none.jpg"><img src="/secret.php"><img src="../x.jpg"><img src="https://h/x.jpg"><img src="data:image/png;base64,AA"></p>', [$liDir]);
check('localImages: root-relative and relative paths resolved', substr_count($li, 'src="' . $liReal . '/fotos/a b.jpg"') === 2 && str_contains($li, 'width="5"'));
check('localImages: missing files, other types, .., addresses and data URLs untouched', str_contains($li, 'src="/fotos/none.jpg"') && str_contains($li, 'src="/secret.php"') && str_contains($li, 'src="../x.jpg"') && str_contains($li, 'src="https://h/x.jpg"') && str_contains($li, 'src="data:image/png;base64,AA"'));
// sums of report groups: one pass for all groups gives what a pass per group gave (same() decides which rows are one group)
$rsVals = [null, '', 'a', 'A', 'Ä', 'ä', '1', '01', '1.0', '0', '-0', '1e1', '10', ' 2', '2', 'x1', '9007199254740993'];
$rsRows = [];
for ($i = 0; $i < 400; $i++) $rsRows[] = ['g' => $rsVals[($i * 7) % count($rsVals)], 'h' => $rsVals[intdiv($i, 3) % count($rsVals)], 'a' => $i % 11 === 0 ? null : ($i % 13) / 10, 'b' => $i % 5];
$rsCls = new ReflectionClass('NuReportEngine');
$rsEng = $rsCls->newInstanceWithoutConstructor();
$rsCls->getProperty('rows')->setValue($rsEng, $rsRows);
$rsBad = 0;
foreach ([[], ['g'], ['g', 'h']] as $rsF) foreach ($rsRows as $rsRow) {
	$flt = array_intersect_key($rsRow, array_flip($rsF));
	$a = $b = 0.0; $seen = false;
	foreach ($rsRows as $r) {
		foreach ($flt as $f => $v) if ($r[$f] === null || !NuReportEngine::same($r[$f], $v ?? '')) continue 2;
		if ($r['a'] !== null) $seen = true;
		$a += (float)$r['a']; $b += (float)$r['b'];
	}
	if ($rsCls->getMethod('sumOf')->invoke($rsEng, 'a', 'b', $flt) !== [$a, $b, $seen]) $rsBad++;
}
check('report sums: one pass over the rows = a pass per group', $rsBad === 0);
check('localImages: text without pictures unchanged', NuReportEngine::localImages('a < b', [$liDir]) === 'a < b');
@unlink($liDir . '/fotos/a b.jpg'); @unlink($liDir . '/secret.php'); @rmdir($liDir . '/fotos'); @rmdir($liDir);
$sh = NuReportEngine::safeHtml('<link rel="stylesheet" href="http://x/a.css"><img src="/p.jpg"><img src="phar://a.jpg"><img src="../x.png"><img src="data:image/png;base64,AA"><img src=\'/a.png\' src="file:///b"><a href="javascript:x">j</a><script>s()</script><style>b{color:red}</style>');
check('report html: unsafe parts removed', $sh === '<img src="/p.jpg"><img src="data:image/png;base64,AA"><a>j</a><style>b{color:red}</style>', $sh);

// 0.8.877: passkeys – a software authenticator signs registration and sign-in like a browser would (ES256, Ed25519, RS256)
$cbor = static function (mixed $v) use (&$cbor): string {
	$head = static function (int $major, int $len): string {
		if ($len < 24) return chr(($major << 5) | $len);
		if ($len < 256) return chr(($major << 5) | 24) . chr($len);
		if ($len < 65536) return chr(($major << 5) | 25) . pack('n', $len);
		return chr(($major << 5) | 26) . pack('N', $len);
	};
	if (is_array($v) && array_key_exists('__b', $v)) return $head(2, strlen($v['__b'])) . $v['__b'];
	if (is_int($v)) return $v >= 0 ? $head(0, $v) : $head(1, -1 - $v);
	if (is_string($v)) return $head(3, strlen($v)) . $v;
	if (is_array($v)) { $o = $head(5, count($v)); foreach ($v as $k => $x) $o .= $cbor($k) . $cbor($x); return $o; }
	throw new RuntimeException('cbor');
};
check('cbor decode', NuCbor::decode($cbor([1 => 2, 3 => -7, -1 => 1, -2 => ['__b' => "\x01\x02"], 'fmt' => 'none'])) === [1 => 2, 3 => -7, -1 => 1, -2 => "\x01\x02", 'fmt' => 'none']);
check('cbor refuses trailing bytes', (static function () { try { NuCbor::decode("\x01\x02"); return false; } catch (RuntimeException) { return true; } })());
NuPasskey::$testOrigin = 'http://localhost:8099';
$_SESSION['nu_schema'] = NuSchema::VERSION . '/' . NU_VERSION;   // no table creation on the test's SQLite database (NuLog::write)
NuDB::$override = new NuDB(['type' => 'sqlite', 'name' => ':memory:', 'host' => '', 'user' => '', 'pass' => '']);
NuDB::$override->exec('CREATE TABLE zzzzsys_nunext_passkey (zzzzsys_nunext_passkey_id TEXT PRIMARY KEY, user_id TEXT, cred_id TEXT, public_key TEXT, alg INTEGER, '
	. 'sign_count INTEGER, user_handle TEXT, name TEXT, aaguid TEXT, transports TEXT, backed_up TEXT, created_at TEXT, last_used_at TEXT)');
NuDB::$override->exec('CREATE TABLE zzzzsys_nunext_log (zzzzsys_nunext_log_id TEXT, log_time TEXT, user_id TEXT, login TEXT, ip TEXT, event TEXT, object TEXT, record_id TEXT, details TEXT)');
$pkB = static fn(string $b): string => NuPasskey::b64($b);
$pkAuth = static function (string $flags, int $count, string $att = '') { return hash('sha256', 'localhost', true) . $flags . pack('N', $count) . $att; };
$pkClient = static fn(string $type, string $c, string $origin = 'http://localhost:8099') => json_encode(['type' => $type, 'challenge' => $c, 'origin' => $origin]);
$pkKeys = [];
// OpenSSL gives the EC coordinates without leading zero bytes (about one key in 64 has a shorter x or y) – a COSE key always has 32
$ec = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
if ($ec) { $d = openssl_pkey_get_details($ec)['ec']; $pkKeys['ES256'] = [[1 => 2, 3 => -7, -1 => 1, -2 => ['__b' => str_pad($d['x'], 32, "\0", STR_PAD_LEFT)], -3 => ['__b' => str_pad($d['y'], 32, "\0", STR_PAD_LEFT)]], static fn($m) => openssl_sign($m, $sg, $ec, OPENSSL_ALGO_SHA256) ? $sg : '']; }
$rsa = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
if ($rsa) { $d = openssl_pkey_get_details($rsa)['rsa']; $pkKeys['RS256'] = [[1 => 3, 3 => -257, -1 => ['__b' => $d['n']], -2 => ['__b' => $d['e']]], static fn($m) => openssl_sign($m, $sg, $rsa, OPENSSL_ALGO_SHA256) ? $sg : '']; }
if (function_exists('sodium_crypto_sign_keypair')) { $kp = sodium_crypto_sign_keypair(); $pkKeys['EdDSA'] = [[1 => 1, 3 => -8, -1 => 6, -2 => ['__b' => sodium_crypto_sign_publickey($kp)]], static fn($m) => sodium_crypto_sign_detached($m, sodium_crypto_sign_secretkey($kp))]; }
check('passkey test keys', count($pkKeys) === 3, implode(',', array_keys($pkKeys)));
$pkUser = ['id' => 'u_pk', 'login' => 'pkuser', 'display' => 'PK User'];
foreach ($pkKeys as $alg => [$cose, $sign]) {
	$credId = random_bytes(16);
	$reg = NuPasskey::registrationOptions($pkUser);
	$attObj = $cbor(['fmt' => 'none', 'attStmt' => [], 'authData' => ['__b' => $pkAuth("\x45", 0, str_repeat("\0", 16) . pack('n', strlen($credId)) . $credId . $cbor($cose))]]);
	$r = NuPasskey::register($pkUser, ['id' => $pkB($credId), 'rawId' => $pkB($credId), 'type' => 'public-key',
		'response' => ['clientDataJSON' => $pkB($pkClient('webauthn.create', $reg['challenge'])), 'attestationObject' => $pkB($attObj), 'transports' => ['internal', 'bad value!']]], "Key $alg");
	check("passkey $alg registered", $r['ok'] === true, json_encode($r));
	$row = NuDB::$override->one('SELECT * FROM zzzzsys_nunext_passkey WHERE zzzzsys_nunext_passkey_id = ?', [hash('sha256', $credId)]);
	check("passkey $alg stored", $row && $row['user_id'] === 'u_pk' && $row['transports'] === 'internal' && $row['name'] === "Key $alg" && $row['user_handle'] === $reg['user']['id']);
	$get = static function (string $kind, int $count, string $flags = "\x05", ?string $user = 'u_pk', string $origin = 'http://localhost:8099') use ($credId, $sign, $pkAuth, $pkClient, $pkB, $reg) {
		$o = NuPasskey::assertionOptions($kind, $user);
		$ad = $pkAuth($flags, $count);
		$cd = $pkClient('webauthn.get', $o['challenge'], $origin);
		return NuPasskey::verify($kind, ['id' => $pkB($credId), 'rawId' => $pkB($credId), 'type' => 'public-key',
			'response' => ['clientDataJSON' => $pkB($cd), 'authenticatorData' => $pkB($ad), 'signature' => $pkB($sign($ad . hash('sha256', $cd, true))), 'userHandle' => $reg['user']['id']]], $err) ? 'ok' : $err;
	};
	check("passkey $alg sign-in", $get('login', 5, "\x05", null) === 'ok');
	check("passkey $alg counter must grow", $get('login', 5, "\x05", null) === 'pk_err_clone');
	check("passkey $alg without user verification: second factor yes, sign-in no", $get('2fa', 6, "\x01") === 'ok' && $get('login', 7, "\x01", null) === 'pk_err_uv');
	check("passkey $alg other origin refused", $get('login', 8, "\x05", null, 'https://evil.example') === 'pk_err_check');
	check("passkey $alg of another user refused", $get('2fa', 9, "\x05", 'u_other') === 'pk_err_unknown');
	check("passkey $alg ceremony used up", NuPasskey::verify('login', ['rawId' => $pkB($credId), 'response' => []], $e2) === null && $e2 === 'pk_err_expired');
}
$reg = NuPasskey::registrationOptions($pkUser);
check('passkey: second passkey keeps the user handle, excludes the first ones', count($reg['excludeCredentials']) === count($pkKeys)
	&& $reg['user']['id'] === (string)NuDB::$override->value("SELECT user_handle FROM zzzzsys_nunext_passkey WHERE user_id = 'u_pk' LIMIT 1"));
NuPasskey::testCeremony('reg', NuPasskey::b64(random_bytes(32)), 'u_pk');
check('passkey: registration with a wrong challenge refused', NuPasskey::register($pkUser, ['rawId' => 'AAAA', 'response' => ['clientDataJSON' => $pkB($pkClient('webauthn.create', 'xyz'))]], 'x')['ok'] === false);
check('passkey log: added, failures with a reason', (int)NuDB::$override->value("SELECT COUNT(*) FROM zzzzsys_nunext_log WHERE event = 'passkey_added'") === count($pkKeys)
	&& (string)NuDB::$override->value("SELECT details FROM zzzzsys_nunext_log WHERE event = 'passkey_failed' AND details LIKE '%origin%' LIMIT 1") !== '');
check('passkey remove', NuPasskey::removeAll('u_pk') === count($pkKeys) && NuPasskey::count('u_pk') === 0);
NuDB::$override = null;
NuPasskey::$testOrigin = null;
unset($_SESSION['nu_schema']);

// form department / team (0.8.1020): sfo_json nunext, other keys kept, empty = removed
check('form tag cleaned', NuFormMeta::cleanTag("  Sales \t  North ") === 'Sales North' && NuFormMeta::cleanTag('  ') === null && mb_strlen((string)NuFormMeta::cleanTag(str_repeat('x', 80))) === 60);
$tj = NuFormMeta::mergeNunextJson('{"x":1,"nunext":{"rules":[{"id":"r1"}],"layout":"grid"}}', NuFormMeta::tagsIn(['department' => ' Sales ', 'team' => 'North', 'other' => 'no']));
$td = json_decode((string)$tj, true);
check('form tags merged, other nunext keys kept', ($td['x'] ?? null) === 1 && ($td['nunext']['rules'][0]['id'] ?? '') === 'r1' && ($td['nunext']['layout'] ?? '') === 'grid'
	&& ($td['nunext']['department'] ?? '') === 'Sales' && ($td['nunext']['team'] ?? '') === 'North' && !isset($td['nunext']['other']));
$td2 = json_decode((string)NuFormMeta::mergeNunextJson($tj, NuFormMeta::tagsIn(['team' => ''])), true);
check('form tag emptied = key removed', !array_key_exists('team', $td2['nunext']) && ($td2['nunext']['department'] ?? '') === 'Sales' && NuFormMeta::tagsOf($tj) === ['department' => 'Sales', 'team' => 'North'] && NuFormMeta::tagsOf(null) === ['department' => '', 'team' => '']);

$ti = NuFormMeta::tileIn(['tile_icon' => ' bi-people ', 'tile_color' => '#2563EB', 'x' => 1]);
check('form tile look validated', $ti === ['tile_icon' => 'bi-people', 'tile_color' => '#2563eb']
	&& NuFormMeta::tileIn(['tile_icon' => 'fa-user"><script>', 'tile_color' => 'red']) === ['tile_icon' => null, 'tile_color' => null]
	&& NuFormMeta::tileIn(null) === [], json_encode($ti));

// NuDDL::createSql: the declarative column list of the system tables (first column = primary key, "type:length", "=SQL", extra after a space)
$ddl = NuDDL::createSql('t_x', ['t_x_id' => '=VARCHAR(25)', 'b' => '=INT NOT NULL DEFAULT 0', 'c' => '=SMALLINT']);   // "=" types: no database needed
check('NuDDL::createSql', $ddl === 'CREATE TABLE t_x (t_x_id VARCHAR(25) NOT NULL PRIMARY KEY, b INT NOT NULL DEFAULT 0, c SMALLINT NULL)', $ddl);

// doc comments (code audit): a docblock directly above another one documents nothing – a function was put between a docblock and
// its function. File headers in the first lines are fine.
$stacked = [];
foreach (array_merge(glob(NU_ROOT . '/core/*.php'), glob(NU_ROOT . '/core/*/*.php'), glob(NU_ROOT . '/pages/*.php')) as $f) {
	$src = (string)file_get_contents($f);
	if (preg_match_all('~/\*\*(?:(?!\*/).)*\*/\n\t*(?=/\*\*)~s', $src, $mm, PREG_OFFSET_CAPTURE)) {
		foreach ($mm[0] as $m) { $ln = substr_count(substr($src, 0, $m[1]), "\n") + 1; if ($ln > 8) $stacked[] = basename($f) . ':' . $ln; }
	}
}
check('no docblock above another docblock', !$stacked, implode(', ', array_slice($stacked, 0, 5)));

check('form setting select_stale', NuFormMeta::selectStaleIn(['select_stale' => 'empty']) === ['select_stale' => 'empty']
	&& NuFormMeta::selectStaleIn(['select_stale' => '']) === ['select_stale' => null] && NuFormMeta::selectStaleIn(['x' => 1]) === []);

// CI workflow (0.8.1016): every static call Nu…::method() in .github/workflows/ci.yml exists (a removed method failed both jobs)
if (is_file(NU_ROOT . '/.github/workflows/ci.yml')) {
	preg_match_all('~\\b(Nu[A-Za-z0-9]+)::([a-zA-Z_][a-zA-Z0-9_]*)\\(~', (string)file_get_contents(NU_ROOT . '/.github/workflows/ci.yml'), $ciM, PREG_SET_ORDER);
	$ciBad = [];
	foreach ($ciM as [, $c, $m]) if (!class_exists($c) || !method_exists($c, $m)) $ciBad[] = "$c::$m";
	check('CI workflow calls existing methods', count($ciM) > 3 && !$ciBad, implode(', ', array_unique($ciBad)));
}

// prompt generator (0.8.1014): every link points to a file of nuBuilder Next's repository that exists
$pgUrls = array_merge(array_column(NuPrompt::topics(), 'url'), ...array_values(array_map(static function ($e) { preg_match_all('~\((https://[^)]+)\)~', $e['text'], $m); return $m[1]; }, NuPrompt::languages())));
$pgBad = array_filter($pgUrls, static fn($u) => !str_starts_with($u, NuPrompt::WIKI) && (!str_starts_with($u, NuPrompt::REPO) || !is_file(NU_ROOT . '/' . substr($u, strlen(NuPrompt::REPO)))));
check('prompt generator links nuBuilder Next files (+ Forte wiki)', !$pgBad && count($pgUrls) > 30, implode(', ', $pgBad));

// grid / auto layout (0.8.1088): worked-out spans of one row never add up to more than 12; grid rows keep the column order
check('layout spans fit 12', NuLayout::fitRow([5, 5, 5], [false, false, false]) === [4, 4, 4] && NuLayout::fitRow([6, 6], [false, false]) === [6, 6]
	&& array_sum(NuLayout::fitRow([7, 3, 5, 2], [false, false, false, false])) === 12 && NuLayout::fitRow([8, 5, 5], [true, false, false]) === [8, 2, 2]
	&& NuLayout::fitRow([7, 7], [true, true]) === [7, 7] && NuLayout::fitRow([11, 4, 4], [true, false, false]) === [11, 1, 1]);
$lyO = static fn($id, $left, $w, $g = null) => ['zzzzsys_object_id' => $id, 'sob_all_id' => $id, 'sob_all_type' => 'input', 'sob_input_type' => 'text', 'sob_all_top' => 10, 'sob_all_left' => $left, 'sob_all_width' => $w, 'sob_all_height' => 20] + ($g ? ['nunext' => $g] : []);
$ly = NuLayout::build([$lyO('a', 10, 700), $lyO('b', 720, 700), $lyO('c', 1430, 700)], 'auto');
check('layout three wide fields stay in one row', count($ly['rows']) === 1 && array_sum(array_column($ly['rows'][0], 'span')) === 12);
$ly = NuLayout::build([$lyO('a', 10, 200, ['row' => 10, 'col' => 20]), $lyO('b', 300, 200, ['row' => 10, 'col' => 15]), $lyO('c', 600, 200, ['row' => 10, 'col' => 10])], 'grid');
check('layout grid row follows the column, not the left position', array_map(static fn($it) => $it['obj']['sob_all_id'], $ly['rows'][0]) === ['c', 'b', 'a']);


// spreadsheet memory check instead of a fixed 10 MB (0.8.1094)
$xl = tempnam(sys_get_temp_dir(), 'nuxl') . '.xlsx';
$z = new ZipArchive(); $z->open($xl, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$z->addFromString('xl/workbook.xml', '<workbook xmlns:r="x"><sheets><sheet name="Small" sheetId="1" r:id="rId1"/><sheet name="Big &amp; wide" sheetId="2" r:id="rId2"/></sheets></workbook>');
$z->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="/xl/worksheets/sheet2.xml"/></Relationships>');
$z->addFromString('xl/worksheets/sheet1.xml', str_repeat('a', 1000));
$z->addFromString('xl/worksheets/sheet2.xml', str_repeat('b', 3000000));
$z->addFromString('xl/sharedStrings.xml', str_repeat('c', 500));
$z->close();
check('spreadsheet unpacked size of the chosen sheet', NuSpreadsheet::unpackedSize($xl, 'xlsx', 'Small') === 1500 && NuSpreadsheet::unpackedSize($xl, 'xlsx', 'Big & wide') === 3000500
	&& NuSpreadsheet::unpackedSize($xl, 'xlsx', '', 1) === 3000500 && NuSpreadsheet::unpackedSize($xl, 'xls') === null);
$memErr = static function (string $sheet, int $limit) use ($xl): string { $c = NuDB::$connected; NuDB::$connected = false; try { NuSpreadsheet::memoryCheck($xl, 'xlsx', $sheet, 0, $limit); return ''; } catch (RuntimeException $e) { return $e->getMessage(); } finally { NuDB::$connected = $c; } };
$base = memory_get_usage() + NuSpreadsheet::MEM_RESERVE;
check('spreadsheet memory check: small sheet fits, big one refused, no limit = no check', $memErr('Small', $base + 10485760) === ''
	&& $memErr('Big & wide', $base + 10485760) !== '' && $memErr('Big & wide', $base + 80 * 1048576) === '' && $memErr('Big & wide', -1) === '');
check('spreadsheet .xls file limit follows the memory, zipped types by content', NuSpreadsheet::maxBytes('xls', $base + 40 * 1048576) === 1048576
	&& NuSpreadsheet::maxBytes('xlsx', $base + 40 * 1048576) === PHP_INT_MAX && NuSpreadsheet::maxBytes('xls', -1) === PHP_INT_MAX);
@unlink($xl);

// ---- reports with AI (0.8.1097): the short format ⇄ nuBuilder Forte's layout
$rsSpec = ['format' => 'nunext-report-1', 'report' => ['paper' => 'A4', 'orientation' => 'landscape'], 'groups' => [['field' => 'grp', 'dir' => 'desc']], 'bands' => [
	'page_header' => ['height' => 8, 'objects' => [['type' => 'text', 'text' => 'Title #page#', 'x' => 15, 'y' => 1, 'w' => 100, 'h' => 5, 'bold' => true, 'color' => '#0f766e'],
		['type' => 'line', 'x' => 15, 'y' => 7, 'w' => 180, 'h' => 0.5]]],
	'group_header_1' => ['height' => 7, 'objects' => [['type' => 'field', 'field' => 'grp', 'x' => 15, 'y' => 1, 'w' => 60, 'h' => 5]]],
	'detail' => ['height' => 6, 'objects' => [['type' => 'field', 'field' => 'amount', 'x' => 150, 'y' => 0.5, 'w' => 40, 'h' => 5, 'align' => 'right', 'format' => 'N|1,000.00']]],
	'group_footer_1' => ['height' => 7, 'objects' => [['type' => 'sum', 'field' => 'amount', 'x' => 150, 'y' => 1, 'w' => 40, 'h' => 5], ['type' => 'average', 'fields' => ['amount', 'qty'], 'x' => 100, 'y' => 1, 'w' => 40, 'h' => 5]]]]];
$rsL = NuReportSpec::toLayout($rsSpec, null);
$rsG = $rsL->groups;
check('report spec: bands land in nuBuilder Forte\'s groups, mm become px', NuReportSpec::bandPos('detail') === [0, 0] && NuReportSpec::bandPos('group_footer_2') === [4, 1]
	&& NuReportSpec::bandPos('nope') === null && $rsL->orientation === 'L' && $rsG[3]->sortField === 'grp' && $rsG[3]->sortBy === 'd'
	&& (int)$rsG[0]->sections[0]->height === 24 && (int)$rsG[0]->sections[0]->objects[0]->left === 600 && (int)$rsG[0]->sections[0]->objects[0]->width === 160);
check('report spec: sum / average / line as nuBuilder Forte writes them', $rsG[3]->sections[1]->objects[0]->fieldName === 'SUM(amount)'
	&& $rsG[3]->sections[1]->objects[1]->fieldName === 'AVERAGE(amount,qty)' && $rsG[2]->sections[0]->objects[1]->objectType === 'label'
	&& $rsG[2]->sections[0]->objects[1]->fieldName === 'KEEP EXACT HEIGHT' && $rsG[2]->sections[0]->objects[0]->fieldName === 'Title #page#');
$rsBack = NuReportSpec::fromLayout($rsL);
$rsStrip = static function (array $sp): array { foreach ($sp['bands'] as &$b) foreach ($b['objects'] as &$o) unset($o['id']); return $sp['bands']; };
check('report spec: layout → spec gives the same bands, objects and places', $rsBack['report']['orientation'] === 'landscape' && $rsBack['groups'] === [['field' => 'grp', 'dir' => 'desc']]
	&& array_keys($rsBack['bands']) === ['page_header', 'group_header_1', 'detail', 'group_footer_1'] && $rsBack['bands']['detail']['objects'][0]['format'] === 'N|1,000.00'
	&& $rsBack['bands']['group_footer_1']['objects'][1]['fields'] === ['amount', 'qty'] && $rsBack['bands']['page_header']['objects'][1]['type'] === 'line'
	&& (float)$rsBack['bands']['page_header']['objects'][1]['h'] === 0.5 && isset($rsBack['bands']['detail']['objects'][0]['id']));
check('report spec: an unchanged layout comes back identical (ids, extra keys, colour spelling)', (static function () use ($rsL): bool {
	$base = json_decode(json_encode($rsL));
	$base->groups[0]->sections[0]->objects[0]->zzExtra = 'kept';
	$base->groups[2]->sections[0]->objects[0]->fontColor = '#0F766E';
	$again = NuReportSpec::toLayout(NuReportSpec::fromLayout($base), $base);
	return json_encode($again) === json_encode($base);
})());
check('report spec: the answer is read from a code block, other text is refused', is_array(NuReportSpec::parse("Sure:\n```json\n" . json_encode($rsSpec) . "\n```\nDone."))
	&& is_array(NuReportSpec::parse(json_encode($rsSpec))) && is_string((static function () { $c = NuDB::$connected; NuDB::$connected = false; try { return NuReportSpec::parse('no json here'); } finally { NuDB::$connected = $c; } })())
	&& NuReportSpec::hex('#abc') === '#aabbcc' && NuReportSpec::hex('red') === '#ff0000' && NuReportSpec::hex('javascript:1') === '');

check('report spec: a box without a border gets its frame in the fill colour; the prompt says a page break starts a new page before the band', (static function (): bool {
	$L = NuReportSpec::toLayout(['format' => 'nunext-report-1', 'bands' => ['detail' => ['height' => 6, 'objects' => [
		['type' => 'box', 'color' => '#1e3a8a', 'x' => 15, 'y' => 0, 'w' => 100, 'h' => 6],
		['type' => 'box', 'color' => '#1e3a8a', 'x' => 15, 'y' => 0, 'w' => 100, 'h' => 6, 'border' => ['width' => 1, 'color' => '#ff0000']]]]]], null);
	$o = $L->groups[0]->sections[0]->objects;
	return strcasecmp($o[0]->borderColor, '#1e3a8a') === 0 && (string)$o[0]->borderWidth === '0' && strcasecmp($o[1]->borderColor, '#ff0000') === 0
		&& str_contains(NuReportSpec::formatHelp(), 'BEFORE the band') && !str_contains(NuReportSpec::formatHelp(), 'a new page after it');
})());

// ---- AI providers (0.8.1099): the request of each kind, reading the answers
$aiD = static fn(string $kind, array $x = []) => $x + ['id' => 'p1', 'name' => 'n', 'kind' => $kind, 'base_url' => '', 'api_key' => 'plain:k-123', 'model' => 'm-1', 'temperature' => '0.2',
	'max_tokens' => 0, 'timeout' => 60, 'system' => 'Be exact.', 'params' => '', 'active' => true, 'access' => 'all', 'levels' => [], 'password' => '', 'month_limit' => 0];
$aiM = [['user', 'Prompt'], ['assistant', 'First'], ['user', 'Fix it']];
[$aiU, $aiH, $aiB] = NuAiProvider::build($aiD('anthropic'), $aiM);
check('AI providers: Anthropic request', $aiU === 'https://api.anthropic.com/v1/messages' && in_array('x-api-key: k-123', $aiH, true) && in_array('anthropic-version: 2023-06-01', $aiH, true)
	&& $aiB['model'] === 'm-1' && $aiB['max_tokens'] === 8192 && $aiB['system'] === 'Be exact.' && $aiB['temperature'] === 0.2 && count($aiB['messages']) === 3
	&& $aiB['messages'][1] === ['role' => 'assistant', 'content' => 'First']);
[$aiU, $aiH, $aiB] = NuAiProvider::build($aiD('openai', ['max_tokens' => 500, 'params' => '{"top_p": 0.9, "temperature": null}']), $aiM);
check('AI providers: OpenAI request (system message, max_completion_tokens, extra parameters win, null removes)', $aiU === 'https://api.openai.com/v1/chat/completions'
	&& in_array('Authorization: Bearer k-123', $aiH, true) && $aiB['messages'][0] === ['role' => 'system', 'content' => 'Be exact.'] && count($aiB['messages']) === 4
	&& $aiB['max_completion_tokens'] === 500 && !isset($aiB['max_tokens']) && $aiB['top_p'] === 0.9 && !array_key_exists('temperature', $aiB));
[$aiU, , $aiB] = NuAiProvider::build($aiD('openai', ['base_url' => 'http://localhost:11434/v1/', 'max_tokens' => 500, 'api_key' => '']), $aiM);
check('AI providers: an OpenAI-compatible server gets max_tokens at its own address', $aiU === 'http://localhost:11434/v1/chat/completions' && $aiB['max_tokens'] === 500);
[$aiU, $aiH, $aiB] = NuAiProvider::build($aiD('gemini', ['model' => 'models/g-1', 'max_tokens' => 900]), $aiM);
check('AI providers: Gemini request', $aiU === 'https://generativelanguage.googleapis.com/v1beta/models/g-1:generateContent' && in_array('x-goog-api-key: k-123', $aiH, true)
	&& $aiB['contents'][1] === ['role' => 'model', 'parts' => [['text' => 'First']]] && $aiB['systemInstruction']['parts'][0]['text'] === 'Be exact.'
	&& $aiB['generationConfig'] === ['temperature' => 0.2, 'maxOutputTokens' => 900]);
$aiT = static function (string $kind, int $code, array $j): array { $c = NuDB::$connected; NuDB::$connected = false; try { return NuAiProvider::parse($kind, $code, (string)json_encode($j)); } finally { NuDB::$connected = $c; } };
check('AI providers: answers of the three kinds are read with their tokens', $aiT('anthropic', 200, ['content' => [['type' => 'text', 'text' => 'A'], ['type' => 'text', 'text' => 'B']], 'usage' => ['input_tokens' => 7, 'output_tokens' => 3]]) === ['AB', 7, 3, '']
	&& $aiT('openai', 200, ['choices' => [['message' => ['content' => 'C'], 'finish_reason' => 'stop']], 'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2]]) === ['C', 5, 2, '']
	&& $aiT('gemini', 200, ['candidates' => [['content' => ['parts' => [['text' => 'D']]], 'finishReason' => 'STOP']], 'usageMetadata' => ['promptTokenCount' => 4, 'candidatesTokenCount' => 1]]) === ['D', 4, 1, '']);
check('AI providers: errors and cut answers are reported', str_contains($aiT('anthropic', 401, ['error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']])[3], 'invalid x-api-key')
	&& $aiT('openai', 200, ['choices' => [['message' => ['content' => 'half'], 'finish_reason' => 'length']]])[0] === 'half' && $aiT('openai', 200, ['choices' => [['message' => ['content' => 'half'], 'finish_reason' => 'length']]])[3] !== ''
	&& $aiT('anthropic', 200, ['content' => []])[3] !== '' && str_contains(NuAiProvider::fixMessage(['Unknown column "x"']), 'Unknown column "x"'));

// ---- AI providers (0.8.1101): the API key behind a configuration's password
if (NuAiProvider::canDerive()) {
	$aiSalt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
	$aiK = NuAiProvider::derive('correct horse battery', $aiSalt);
	$aiStored = NuAiProvider::lock('sk-secret-123', $aiK);
	$aiP = $aiD('anthropic', ['access' => 'password', 'api_key' => $aiStored, 'salt' => base64_encode($aiSalt)]);
	$aiRef = new ReflectionClass('NuAiProvider');
	$aiCall = static function (string $m, ...$a) use ($aiRef) { $f = $aiRef->getMethod($m); return $f->invoke(null, ...$a); };
	$_SESSION['nu_ai_unlocked'] = [];
	NuAiProvider::$cookieTest = '';
	check('AI key behind a password: stored without the key or a hash, locked without the session', str_starts_with($aiStored, 'pw:') && !str_contains($aiStored, 'sk-secret') && !str_contains(base64_decode(substr($aiStored, 3)), 'sk-secret')
		&& NuAiProvider::pwMode($aiP) && NuAiProvider::apiKey($aiP) === null && !NuAiProvider::unlocked($aiP)
		&& $aiCall('unlockKey', $aiStored, NuAiProvider::derive('wrong password!!', $aiSalt)) === null && $aiCall('unlockKey', $aiStored, $aiK) !== null);
	$aiCall('remember', 'p1', $aiK);
	$aiSess = (string)$_SESSION['nu_ai_unlocked']['p1'];
	$aiCookie = (string)NuAiProvider::$cookieTest;
	check('AI key behind a password: unlocked with session + cookie, neither alone opens it', NuAiProvider::apiKey($aiP) === 'sk-secret-123' && NuAiProvider::unlocked($aiP)
		&& !str_contains(base64_decode($aiSess), $aiK) && (static function () use ($aiP, $aiCookie): bool {
			NuAiProvider::$cookieTest = '';                                  // the session file without the browser's cookie
			$noCookie = NuAiProvider::apiKey($aiP) === null;
			NuAiProvider::$cookieTest = base64_encode(random_bytes(32));     // another browser
			$other = NuAiProvider::apiKey($aiP) === null;
			NuAiProvider::$cookieTest = $aiCookie;
			return $noCookie && $other && NuAiProvider::apiKey($aiP) === 'sk-secret-123';
		})());
	$aiSalt2 = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
	$aiP2 = ['api_key' => NuAiProvider::lock('sk-secret-123', NuAiProvider::derive('another password 1', $aiSalt2)), 'salt' => base64_encode($aiSalt2)] + $aiP;
	check('AI key behind a password: a new password locks the configuration again; the request carries the key only when unlocked', NuAiProvider::apiKey($aiP2) === null && !NuAiProvider::unlocked($aiP2)
		&& in_array('x-api-key: sk-secret-123', NuAiProvider::build($aiP, $aiM)[1], true) && in_array('x-api-key: ', NuAiProvider::build($aiP2, $aiM)[1], true));
	NuAiProvider::$cookieTest = null;
	unset($_SESSION['nu_ai_unlocked']);
}

// ---------------------------------------------------------------- secrets at rest (0.8.1326, NuSecret)
$sk1 = str_repeat('a', 64); $sk2 = str_repeat('b', 64);
$sv = NuSecret::seal('smtp-pw', 'smtp|', $sk1);
check('NuSecret: sealed value opens with its key and context only', str_starts_with($sv, 'enc:') && !str_contains($sv, 'smtp-pw')
	&& NuSecret::open($sv, 'smtp|', $sk1) === 'smtp-pw' && NuSecret::tryOpen($sv, 'smtp|', $sk2) === null && NuSecret::tryOpen($sv, 'ai|', $sk1) === null);
$legacy = (static function (string $s, string $k): string { $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES); return 'enc:' . base64_encode($n . sodium_crypto_secretbox($s, $n, hash('sha256', 'webhook|' . $k, true))); })('wh-secret', $sk1);
check('NuSecret: reads the earlier formats (webhook context, plain:, raw 2FA value)', NuSecret::open($legacy, 'webhook|', $sk1) === 'wh-secret'
	&& NuSecret::open('plain:abc') === 'abc' && NuSecret::open('JBSWY3DP') === 'JBSWY3DP' && NuSecret::seal('x', '', '') === 'plain:x' && NuSecret::seal('x', '', '', true) === 'x');

// ---------------------------------------------------------------- per-request memo, settings in one read, record page class (0.8.1341)
NuDB::$override = new NuDB(['type' => 'sqlite', 'name' => ':memory:', 'host' => '', 'user' => '', 'pass' => '']);
$mdb = NuDB::$override;
NuMemo::reset();                                           // an earlier test took the raw connection (NuDB::pdo switches the memo off)
$mdb->exec('CREATE TABLE zzzzsys_nunext_setting (zzzzsys_nunext_setting_id TEXT PRIMARY KEY, setting_value TEXT)');
$mdb->exec('CREATE TABLE memo_a (id TEXT, v TEXT)');
$mdb->exec('CREATE TABLE memo_b (id TEXT, v TEXT)');
$mdb->insert('memo_a', ['id' => '1', 'v' => 'one']);
$memoLoads = 0;
$memoRead = static function () use ($mdb, &$memoLoads) {
	return NuMemo::get('t:a', ['memo_a'], static function () use ($mdb, &$memoLoads) { $memoLoads++; return $mdb->value('SELECT v FROM memo_a WHERE id = ?', ['1']); });
};
check('NuMemo: a value is read once per request', $memoRead() === 'one' && $memoRead() === 'one' && $memoLoads === 1);
$mdb->insert('memo_b', ['id' => '1', 'v' => 'x']);
check('NuMemo: a write to another table keeps it', $memoRead() === 'one' && $memoLoads === 1);
$mdb->run('UPDATE memo_a SET v = ? WHERE id = ?', ['two', '1']);
check('NuMemo: a write to its table drops it', $memoRead() === 'two' && $memoLoads === 2);
NuMemo::put('t:any', ['*'], 'kept');
$memoHad = NuMemo::has('t:any');
$mdb->run('DELETE FROM memo_b');
check('NuMemo: a value of "any table" is dropped by every write', $memoHad && !NuMemo::has('t:any') && $memoRead() === 'two' && $memoLoads === 2);
$mdb->all('SELECT * FROM memo_b');
check('NuMemo: a plain read drops nothing', $memoRead() === 'two' && $memoLoads === 2);
try {
	$mdb->transaction(static function (NuDB $db) use ($memoRead): void { $db->run("UPDATE memo_a SET v = 'three'"); $memoRead(); throw new RuntimeException('back'); });
} catch (RuntimeException) { /* rolled back */ }
check('NuMemo: a rollback forgets what was read after a write inside it', $memoRead() === 'two', (string)$memoRead());
$memoBefore = $memoLoads;
try {
	$mdb->transaction(static function () use ($memoRead): void { $memoRead(); throw new RuntimeException('back'); });
} catch (RuntimeException) { /* nothing was written */ }
check('NuMemo: a rollback without a write keeps the values', $memoRead() === 'two' && $memoLoads === $memoBefore);

nu_setting_forget();
$bigSetting = str_repeat('x', NU_SETTING_INLINE + 10);
foreach (['s_small' => '{"a":1}', 's_big' => $bigSetting, 's_big2' => $bigSetting . 'y', 's_null' => null] as $k => $v) $mdb->insert('zzzzsys_nunext_setting', ['zzzzsys_nunext_setting_id' => $k, 'setting_value' => $v]);
check('settings: every short value comes with the first read', nu_setting_value('s_small') === '{"a":1}' && nu_setting_value('s_none') === null
	&& nu_setting_has('s_null') && nu_setting_value('s_null') === null && !nu_setting_has('s_none') && nu_setting_has('s_big'));
check('settings: a long value is left out until it is asked for', nu_setting_rows($mdb)['s_big'] === false && nu_setting_value('s_big') === $bigSetting && nu_setting_rows($mdb)['s_big'] === $bigSetting);
nu_setting_forget();
check('settings: several long values in one go', nu_setting_values(['s_big', 's_big2', 's_small', 's_none']) === ['s_big' => $bigSetting, 's_big2' => $bigSetting . 'y', 's_small' => '{"a":1}', 's_none' => null]);
nu_setting_save('s_small', ['setting_value' => 'saved']);
nu_setting_save('s_new', ['setting_value' => 'n']);
check('settings: saved values are read back', nu_setting_value('s_small') === 'saved' && nu_setting_value('s_new') === 'n');
$mdb->run("UPDATE zzzzsys_nunext_setting SET setting_value = 'direct' WHERE zzzzsys_nunext_setting_id = 's_small'");
check('settings: any write to the table through NuDB drops the loaded rows', nu_setting_value('s_small') === 'direct');
NuDB::$override = null;

// record pages: every page that prints the title bar .nuRecHead marks the page for the style sheet (body.nuRecPage, nu_body_class)
$recBad = [];
foreach (glob(NU_ROOT . '/pages/*.php') as $f) {
	$src = (string)file_get_contents($f);
	if (str_contains($src, 'nuRecHead') !== str_contains($src, "nu_body_class('nuRecPage')")) $recBad[] = basename($f);
	if (substr_count($src, 'nuTitleBar nuRecHead') > substr_count($src, "nu_body_class('nuRecPage')")) $recBad[] = basename($f) . ' (a title bar without the class)';
}
check('record pages: nu_body_class(\'nuRecPage\') wherever a page prints .nuRecHead', $recBad === [], implode(', ', $recBad));
$cssHas = [];
foreach (['assets/css/nuapp.css', 'assets/css/nuform.css'] as $f) {
	$css = (string)preg_replace('~/\*.*?\*/~s', '', (string)file_get_contents(NU_ROOT . '/' . $f));
	// rules that cost a restyle of the whole page per change of the page (measured): :has() in front of a universal / wide subject
	foreach (['body:has(.nuRecHead)', 'body:has(#nuNavCrumbs)', 'tr:has(+ tr', '.btn-group:has(> .btn-check) >', ':has([data-nu-dashboard]))) ', ':has(> [class*="col"]))) >'] as $bad) {
		if (str_contains($css, $bad)) $cssHas[] = $f . ': ' . $bad;
	}
}
check('style sheets: no :has() in front of the styled element in the rules that were rewritten', $cssHas === [], implode(' | ', $cssHas));

// 0.8.1342 (review P4): no :has() in front of the element a rule styles, in any own style sheet – only on the subject (the last part)
$hasBad = [];
foreach (array_merge(glob(NU_ROOT . '/assets/css/*.css') ?: [], glob(NU_ROOT . '/apps/*/assets/*.css') ?: []) as $f) {
	if (str_ends_with($f, '.min.css')) continue;
	$css = (string)preg_replace('~/\*.*?\*/~s', '', (string)file_get_contents($f));
	preg_match_all('/([^{}]+)\{/', $css, $mm);
	foreach ($mm[1] as $selText) {
		$selText = trim($selText);
		if (!str_contains($selText, ':has(') || str_starts_with($selText, '@')) continue;
		// top-level commas, then the start of the last compound (after the last top-level combinator)
		$parts = []; $depth = 0; $cur = '';
		foreach (str_split($selText) as $c) {
			if ($c === '(' || $c === '[') $depth++;
			elseif ($c === ')' || $c === ']') $depth--;
			if ($depth === 0 && $c === ',') { $parts[] = $cur; $cur = ''; } else $cur .= $c;
		}
		$parts[] = $cur;
		foreach ($parts as $sel) {
			$sel = trim($sel); $depth = 0; $last = 0; $len = strlen($sel);
			for ($i = 0; $i < $len; $i++) {
				$c = $sel[$i];
				if ($c === '(' || $c === '[') $depth++;
				elseif ($c === ')' || $c === ']') $depth--;
				elseif ($depth === 0 && strpbrk($c, ' >+~') !== false) {
					$j = $i; while ($j < $len && strpbrk($sel[$j], ' >+~') !== false) $j++;
					if ($j < $len) $last = $j;
					$i = $j - 1;
				}
			}
			if (str_contains(substr($sel, 0, $last), ':has(')) $hasBad[] = basename($f) . ': ' . $sel;
		}
	}
}
check('style sheets: :has() only on the element a rule styles (CLAUDE.md → Performance)', $hasBad === [], implode(' | ', array_slice($hasBad, 0, 5)));

// form token masked per response (0.8.1342, review P2): nu_csrf_valid accepts the masked and the plain token, nothing else
$_SESSION['nu_csrf'] = str_repeat('ab', 32);
$t1 = nu_csrf_token(); $t2 = nu_csrf_token();
check('csrf: a masked token differs on every call and is valid', $t1 !== $t2 && strlen($t1) === 128 && nu_csrf_valid($t1) && nu_csrf_valid($t2));
check('csrf: the plain token is valid, others not', nu_csrf_valid(str_repeat('ab', 32)) && !nu_csrf_valid(str_repeat('ac', 32)) && !nu_csrf_valid('')
	&& !nu_csrf_valid(null) && !nu_csrf_valid(substr($t1, 0, 127) . 'x') && !nu_csrf_valid(str_repeat('0', 128)) && !nu_csrf_valid(['x']));
// one-step statements: native() runs its function also on a connection without them (SQLite / SQL Server)
$ndb = new NuDB(['type' => 'sqlite', 'name' => ':memory:']);
check('NuDB::native on SQLite: runs, nothing emulated', $ndb->native(static fn () => 7) === 7 && !$ndb->emulated());
// minified copies: assets/min.json lists sources with their size; nu_asset serves the copy only for the recorded size
check('nu_asset_min: a list (empty without dev/minify.py or in developer mode)', is_array(nu_asset_min()));

// code review D5: what a list column holds – advanced search and the pivot ask the same function
check('NuFormat::kind: date / number / text from the format', NuFormat::kind('D|dd.mm.yyyy') === 'date' && NuFormat::kind('n|1,000.00') === 'number'
	&& NuFormat::kind('') === 'text' && NuFormat::kind('T|X') === 'text' && NuAdvSearch::typeOf(['format' => 'N|1']) === 'number'
	&& NuAdvSearch::typeOf(['type' => 'bool', 'format' => 'N|1']) === 'bool');

// plugins: manifest shape, payload over the file hashes, the signature of dev/plugin_sign.php, requirements, the API's names
[$pm] = NuPlugin::cleanManifest(['id' => 'demo_x', 'name' => 'Demo', 'version' => '1.2.0', 'api' => 1, 'tables' => ['notes', 'Bad-Name'], 'entry' => '../x.php', 'url' => 'http://x']);
check('NuPlugin::cleanManifest: tables checked, entry and url made safe', $pm !== null && $pm['tables'] === ['notes'] && $pm['entry'] === 'plugin.php' && $pm['url'] === '');
check('NuPlugin: id pattern (= folder name, short enough for the settings row plg:<id>)', preg_match(NuPlugin::ID_RE, 'demo_x') === 1
	&& preg_match(NuPlugin::ID_RE, 'Demo') === 0 && preg_match(NuPlugin::ID_RE, str_repeat('a', 21)) === 0 && strlen('plg:' . str_repeat('a', 20)) <= 25);
$kp = sodium_crypto_sign_keypair();
$pm['files'] = ['plugin.php' => ['sha256' => hash('sha256', 'a'), 'size' => 1], 'lang/en.php' => ['sha256' => hash('sha256', 'bb'), 'size' => 2]];
$sig = base64_encode(sodium_crypto_sign_detached(NuPlugin::payload($pm), sodium_crypto_sign_secretkey($kp)));
$pm2 = $pm; $pm2['files'] = array_reverse($pm['files'], true);
check('NuPlugin::payload: order of the files does not matter, a signature verifies with its key', NuPlugin::payload($pm) === NuPlugin::payload($pm2)
	&& NuLibs::verify(NuPlugin::payload($pm2), $sig, base64_encode(sodium_crypto_sign_publickey($kp))) === 'valid');
$pm3 = $pm; $pm3['files']['plugin.php']['size'] = 2;
check('NuPlugin::payload: a changed file breaks the signature', NuLibs::verify(NuPlugin::payload($pm3), $sig, base64_encode(sodium_crypto_sign_publickey($kp))) === 'invalid');
check('NuPlugin::requirements: nothing missing for a plugin of this API version', NuPlugin::requirements(['api' => 1, 'requires' => ['php' => '8.1']]) === []);
$papi = new NuPluginApi(['id' => 'demo_x', 'name' => 'Demo', 'version' => '1.0']);
$papi->api('GET', 'items/{item}', static fn() => []);
$bad = false;
try { $papi->on('no.event', static fn() => null); } catch (InvalidArgumentException) { $bad = true; }
check('NuPluginApi: table prefix, REST pattern with named parts, unknown events refused', $papi->table('notes') === 'zzzzsys_nunext_plg_demo_x_notes'
	&& preg_match($papi->apiRoutes()[0][1], '/items/42', $mm) === 1 && $mm['item'] === '42' && $bad);
check('NuPlugin::report: the API versions of a new release', NuPlugin::apiInfo()['current'] === NuPlugin::API_VERSION);

$enLang = require NU_ROOT . '/lang/en.php';
$noTitle = array_filter(array_keys(NuMigrate::CHANGES), static fn($id) => !isset($enLang['upd_mig_' . substr($id, 0, 4)]));
check('every database step has a short title (text upd_mig_<number>) for the update page', $noTitle === [], implode(', ', $noTitle));

// SQLite: SQL written for MySQL – "…" is a string, backslash escapes, functions, INSERT IGNORE / ON DUPLICATE KEY, CREATE TABLE with MySQL types
$sq = new NuDB(['type' => 'sqlite', 'name' => ':memory:']);
check('SQLite: "…" strings and backslash escapes as in MySQL', $sq->value('SELECT "a\nb"') === "a\nb" && $sq->value("SELECT CONCAT(\"x\", 'it\\'s')") === "xit's"
	&& $sq->value("SELECT 'a\\\\b'") === 'a\\b' && $sq->value("SELECT 'x' LIKE 'x\\_' ") === 0
	&& $sq->value('SELECT ' . $sq->quote("a\\b'c\"d")) === "a\\b'c\"d" && NuSqlite::fromDump("INSERT INTO t VALUES ('a\\'b', 0x41)") === "INSERT INTO t VALUES ('a\\'b', X'41')");
$sq->run('CREATE TABLE zt (id varchar(25) NOT NULL, a VARCHAR(20) NULL, n int(11) DEFAULT 0, PRIMARY KEY (id), KEY a (a)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$sq->run("INSERT INTO zt (id, a) VALUES ('1', 'Ä')");
$sq->run("INSERT IGNORE INTO zt (id, a) VALUES ('1', 'x')");
$sq->run("INSERT INTO zt (id, a, n) VALUES ('1', 'y', 2) ON DUPLICATE KEY UPDATE n = VALUES(n)");
$zc = $sq->columns('zt');
check('SQLite: CREATE TABLE with MySQL types, INSERT IGNORE, ON DUPLICATE KEY, NOCASE + accents, DATE_FORMAT, information_schema',
	($zc['a']['length'] ?? 0) === 20 && (int)$sq->value("SELECT n FROM zt WHERE a = 'a'") === 2 && $sq->value("SELECT DATE_FORMAT('2026-03-04', '%d.%m.%Y')") === '04.03.2026'
	&& (int)$sq->value("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_NAME = 'zt'") === 3 && in_array('zt', NuSqlite::tables($sq), true));

// SQLite: MySQL's multi-table UPDATE / DELETE and user variables
$sq->run('CREATE TABLE zu (id varchar(5) PRIMARY KEY, total int, name varchar(10))');
$sq->run('CREATE TABLE zv (id varchar(5) PRIMARY KEY, u varchar(5), amount int)');
$sq->run("INSERT INTO zu VALUES ('1', 0, 'x'), ('2', 0, 'y'), ('3', 5, 'z')");
$sq->run("INSERT INTO zv VALUES ('a', '1', 10), ('b', '1', 5), ('c', '2', 7)");
$sq->run("UPDATE zu u JOIN (SELECT u, SUM(amount) s FROM zv GROUP BY u) v ON v.u = u.id SET u.total = v.s, name = CONCAT(u.name, '!') WHERE u.id <> '3'");
$sq->run("UPDATE zu u LEFT JOIN zv v ON v.u = u.id SET u.total = -1 WHERE v.id IS NULL");
$sq->run("UPDATE zu, zv SET zu.name = zv.id WHERE zv.u = zu.id AND zv.id = 'c'");
$zu = $sq->all('SELECT id, total, name FROM zu ORDER BY id');
check('SQLite: UPDATE … JOIN / LEFT JOIN / comma list as in MySQL', array_map(static fn($r) => $r['total'] . $r['name'], $zu) === ['15x!', '7c', '-1z']);
$sq->run("DELETE u FROM zu u JOIN zv v ON v.u = u.id WHERE v.id = 'c'");
check('SQLite: DELETE … JOIN', array_column($sq->all('SELECT id FROM zu ORDER BY id'), 'id') === ['1', '3']);
$sq->run("SET @n = 0, @p := 'X'");
$rn = $sq->all('SELECT @n := @n + 1 AS rn, CONCAT(@p, id) AS k FROM zv ORDER BY id');
$rn2 = $sq->all('SELECT (@r := @r + 1) AS rn, id FROM zv, (SELECT @r := 10) init ORDER BY id');
check('SQLite: user variables (SET @x, @x := …, an initialising sub-query)', array_column($rn, 'rn') === [1, 2, 3] && $rn[0]['k'] === 'Xa'
	&& (int)$sq->value('SELECT @n') === 3 && array_column($rn2, 'rn') === [11, 12, 13] && $sq->value("SELECT 'a@b'") === 'a@b');

[$zch, $zgen] = NuPrompt::sqliteChecks('CREATE TABLE "x" ("a" int CHECK (a > 0), "b" text, "c" int GENERATED ALWAYS AS (a * 2) VIRTUAL, d int AS (a+1), CONSTRAINT ck_b CHECK (length(b) < 10), PRIMARY KEY ("a"))');
check('SQLite: checks and generated columns read from CREATE TABLE', array_column($zch, 'n') === ['a', 'ck_b'] && $zch[1]['x'] === 'length(b) < 10'
	&& array_column($zgen, 'x') === ['a * 2', 'a+1']);

// new installations start with these security settings – existing installations keep theirs
check('security: a new installation hands out only own access levels', (NuSecurity::NEW_INSTALL['assign_own_levels'] ?? false) === true
	&& NuSecurity::DEFAULTS['assign_own_levels'] === false && array_diff_key(NuSecurity::NEW_INSTALL, NuSecurity::DEFAULTS) === []);
$lfSrc = (string)file_get_contents(NU_ROOT . '/dev/src/nuruntime/369-left-early.js');
check('form runtime: a form leaving by itself is noted only before the first key / click', str_contains($lfSrc, "'pointerdown', 'keydown'") && str_contains($lfSrc, 'pagehide'));

// nuJavaScriptCallback as nuBuilder Forte: only the last call counts (also when called by procedures run with eval(nuProcedure(…)))
require_once NU_ROOT . '/core/form/nuphp_api.php';
require_once NU_ROOT . '/core/form/nuphp_compat.php';
NuPhp::reset();
nuAddJavascript('a();');
nuJavaScriptCallback('home();');
nuAddJavascript('b();');
nuJavaScriptCallback('x();');
nuJavaScriptCallback('done();');
nuAddJavascript('first();', false, true);
$cbJs = NuPhp::$js;
nuJavaScriptCallback('last();');
check('nuJavaScriptCallback replaces the earlier callback', $cbJs === ['first();', 'a();', 'b();', 'done();'] && NuPhp::$js === ['first();', 'a();', 'b();', 'last();']);
NuPhp::reset();

// the change history: `code`, **bold** and *names*; plain asterisks and bullets stay
$chg = NuUpdate::changeHtml("- *Save* and `a*b` and **bold**\n* a bullet 2 * 3 * 4 <i>x</i>");
check('changeHtml inline marks', str_contains($chg, '<em>Save</em>') && str_contains($chg, '<strong>bold</strong>') && str_contains($chg, '2 * 3 * 4 &lt;i&gt;'), $chg);
check('changeHtml keeps code', str_contains($chg, '<code>a*b</code>'), $chg);

@unlink($cfg);
// Form cloner: tables renamed in SQL (FROM, JOIN, commas, qualifiers) – not in texts, comments, aliases or columns of the same name
$ren = static fn(string $q): string => NuClonerRefs::renameTables($q, ['Customer' => 'cus2', 'orders' => 'ord2']);
foreach ([
	['SELECT * FROM customer', 'SELECT * FROM cus2'],
	['SELECT customer.name, `customer`.`id` FROM `customer` WHERE customer.name <> \'customer\'', 'SELECT cus2.name, `cus2`.`id` FROM `cus2` WHERE cus2.name <> \'customer\''],
	['SELECT c.name FROM customer c JOIN orders AS o ON o.customer = c.id', 'SELECT c.name FROM cus2 c JOIN ord2 AS o ON o.customer = c.id'],
	['SELECT customer.x FROM customer AS customer', 'SELECT customer.x FROM cus2 AS customer'],
	['SELECT customer FROM x, orders WHERE a IN (SELECT id FROM customer) -- customer', 'SELECT customer FROM x, ord2 WHERE a IN (SELECT id FROM cus2) -- customer'],
	['SELECT 1 FROM (SELECT * FROM orders) customer WHERE customer.a = 1', 'SELECT 1 FROM (SELECT * FROM ord2) customer WHERE customer.a = 1'],
	['SELECT * FROM db.customer LEFT JOIN customer_old ON 1 = 1', 'SELECT * FROM db.cus2 LEFT JOIN customer_old ON 1 = 1'],
	["SELECT * FROM [customer] WHERE f = '#customer#' AND CONCAT(orders.a, customer.b) = 1", "SELECT * FROM [cus2] WHERE f = '#customer#' AND CONCAT(ord2.a, cus2.b) = 1"],
	['customer.name', 'cus2.name'], ['name', 'name'], ['customer', 'customer'],
] as [$from, $want]) check('NuClonerRefs::renameTables: ' . $from, $ren($from) === $want, $ren($from));
check('NuCloner::recode: calls by code and id, not other texts', NuCloner::recode("nuRunPHPHidden('calc'); nuRunReport(\"rep\"); nuProcedure( 'p1' ); x = 'calc'; nuRunReport('calc')",
	['procedure' => ['calc' => 'calc_clone_1', 'p1' => 'calc_clone_1'], 'report' => ['rep' => 'rep_clone_1']])
	=== "nuRunPHPHidden('calc_clone_1'); nuRunReport(\"rep_clone_1\"); nuProcedure( 'calc_clone_1' ); x = 'calc'; nuRunReport('calc')");
$clo = NuClonerRefs::options('{"tables":{"a":"data","b":"drop"},"copy":{"a":{"mode":"empty","name":" n "},"b":{"mode":"x"}},"items":{"dump":{"procedure|1":true,"user|1":true}},"extra":["table|x","zz|y","table|x"]}');
check('NuClonerRefs::options: only known choices', $clo['tables'] === ['a' => 'data'] && $clo['copy'] === ['a' => ['mode' => 'empty', 'name' => 'n']]
	&& $clo['items'] === ['dump' => ['procedure|1' => true], 'clone' => []] && $clo['extra'] === ['table|x'] && $clo['overwrite'] === false);
check('NuCloner::refield: only where a field is meant', NuCloner::refield("nuSetValue('amount', nuGetValue(\"amount\") + 1); \$('#amount').hide(); x.amount = 'amount'; WHERE a = '#amount#' AND amount > 1; nuGetValue('amounts')", ['amount' => 'amount_2'])
	=== "nuSetValue('amount_2', nuGetValue(\"amount_2\") + 1); \$('#amount_2').hide(); x.amount = 'amount'; WHERE a = '#amount_2#' AND amount > 1; nuGetValue('amounts')");
check('NuClonerRefs::allowedTable: no system tables', !NuClonerRefs::allowedTable('zzzzsys_user') && !NuClonerRefs::allowedTable('ZZZZSYS_session') && NuClonerRefs::allowedTable('customer'));
check('NuClonerRefs::mapJson keeps what it does not change', NuClonerRefs::mapJson('{"a":{},"b":[],"n":1.0,"s":"x"}', static fn(string $v): string => $v) === '{"a":{},"b":[],"n":1.0,"s":"x"}'
	&& NuClonerRefs::mapJson('{"a":{},"s":["x"]}', static fn(string $v): string => $v . '2') === '{"a":{},"s":["x2"]}');


// Web Push (core/nupush.php): the example of RFC 8291, appendix A – same keys and salt, same bytes
$b64d = static fn(string $x): string => NuSso::b64urlDecode($x);
$asPub = 'BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8';
$sec1 = "\x30\x77\x02\x01\x01\x04\x20" . $b64d('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw') . hex2bin('a00a06082a8648ce3d030107a144034200') . $b64d($asPub);
$rfcPem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($sec1), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
$rfc = NuPush::encrypt('When I grow up, I want to be a watermelon', 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4', 'BTBZMqHH6r4Tts7J_aSIgg', $rfcPem, $b64d('DGv6ra1nlYgDCS1FRnbzlw'));
check('NuPush::encrypt: the example of RFC 8291', NuSso::b64url($rfc) === 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN', NuSso::b64url($rfc));
$sigOk = true;
for ($i = 0; $i < 40; $i++) { [, $pk] = NuPush::newKeys(); openssl_sign("m$i", $der, $pk, OPENSSL_ALGO_SHA256); if (strlen(NuPush::rawSignature($der)) !== 64) $sigOk = false; }
check('NuPush::rawSignature: always 64 bytes', $sigOk && NuPush::rawSignature(hex2bin('3006020101020102')) === str_repeat("\0", 31) . "\1" . str_repeat("\0", 31) . "\2");
foreach (['https://fcm.googleapis.com/fcm/send/abc' => true, 'https://updates.push.services.mozilla.com/wpush/v2/x' => true, 'https://web.push.apple.com/Q' => true, 'https://db5p.notify.windows.com/w/?token=x' => true,
	'http://fcm.googleapis.com/x' => false, 'https://fcm.googleapis.com.evil.com/x' => false, 'https://evil.com/fcm.googleapis.com' => false, 'https://u:p@fcm.googleapis.com/x' => false,
	'https://fcm.googleapis.com:8443/x' => false, 'https://127.0.0.1/x' => false, 'https://evilpush.apple.com/x' => false] as $url => $want) check('NuPush::validEndpoint ' . $url, NuPush::validEndpoint($url) === $want);
check('NuPush::important', NuPush::important(['level' => 'warning', 'must_confirm' => '0']) && NuPush::important(['level' => 'info', 'must_confirm' => '1']) && !NuPush::important(['level' => 'success', 'must_confirm' => '0']));

// Backups: everything a database holds comes back (the round trips themselves: dev/tests/dump/)
$lite = static fn(string $stmt, string $type = 'sqlite') => NuInstall::checkDump([$stmt], true, false, false, $type);
foreach (['CREATE TABLE "a b" (x TEXT DEFAULT \';\' /* ; */, y [int])' => true, 'CREATE UNIQUE INDEX i ON t (lower(x)) WHERE x > 0' => true, 'CREATE VIEW v AS SELECT 1;' => true,
	'CREATE TRIGGER g AFTER INSERT ON t BEGIN UPDATE t SET x = CASE WHEN 1 THEN 2 END; DELETE FROM u; END' => true, "DELETE FROM sqlite_sequence WHERE name = 'x'" => true,
	"CREATE TABLE a (x); ATTACH DATABASE 'x.php' AS y" => false, "CREATE TABLE a (x);/**/ATTACH DATABASE 'x.php' AS y" => false, "ATTACH DATABASE 'x.php' AS y" => false,
	"CREATE TRIGGER g AFTER INSERT ON t BEGIN SELECT 1; END; ATTACH DATABASE 'x' AS y; END" => false, 'PRAGMA writable_schema = 1' => false] as $stmt => $want) {
	$r = $lite(NuSqlite::RAW . $stmt);
	check('dump: SQLite definition ' . substr($stmt, 0, 60), $r['ok'] === $want, (string)$r['error']);
}
check('dump: SQLite definitions only into SQLite', $lite(NuSqlite::RAW . 'CREATE TABLE a (x)', 'mysql')['error'] === t('ins_dump_err_sqlite'));
foreach (['CREATE TABLE `Price list (2)` (`a``b ü` int)', 'INSERT INTO `Price list (2)` (`a``b ü`) VALUES (1)', "CREATE TABLE `t` (a int COMMENT 'INTO OUTFILE x')",
	'CREATE AGGREGATE FUNCTION f(x INT) RETURNS INT BEGIN RETURN 1; END'] as $stmt) check('dump: accepted ' . substr($stmt, 0, 50), $lite($stmt, 'mysql')['ok'], (string)$lite($stmt, 'mysql')['error']);
$outfile = "CREATE PROCEDURE p() BEGIN SELECT 1 INTO OUTFILE '/tmp/x'; END";
check('dump: files in a procedure only in an own backup', !NuInstall::checkDump([$outfile], true, false)['ok'] && NuInstall::checkDump([$outfile], true, false, true)['ok']);
$tmpSql = (string)tempnam(sys_get_temp_dir(), 'nud');
file_put_contents($tmpSql, "DELIMITER $$\nCREATE PROCEDURE p()\nBEGIN\n  -- keep; this\n  # and this\n  SELECT 1; /* and that */\nEND\n$$\nDELIMITER ;\n");
$got = '';
foreach (NuSqlImport::statements($tmpSql) as $stmt) $got .= $stmt;
check('import: comments of a routine stay', str_contains($got, '-- keep; this') && str_contains($got, '# and this') && str_contains($got, '/* and that */'), $got);
unlink($tmpSql);
foreach ([0.1, 1 / 3, 1.7976931348623157e308, -2.2250738585072014e-308, 5e-324, 123456789012345678.0] as $x) check("NuDB::floatText $x", (float)NuDB::floatText($x) === $x, NuDB::floatText($x));
$go = NuAppCloner::msLiteral("a\nGO\nb\r\ngo\r\n", false);
check('SQL Server: no line of a text is GO', preg_match('/^\s*GO\s*$/mi', $go) === 0, $go);
$cfgFile = (string)tempnam(sys_get_temp_dir(), 'nuc');
file_put_contents($cfgFile, "<?php\n// \$nuConfigDBName = \"no\"; \$nuConfigDBName = \"no\";\n\$nuConfigDBType = \"sqlite\"; \$nuConfigDBName = \"/a/b.db\";\n\$nuConfigDBPort = 1;\n");
NuAppCloner::updateConfig($cfgFile, ['type' => 'mysql', 'host' => 'h', 'db' => 'new', 'user' => 'u', 'password' => 'p$"', 'port' => 3307]);
$got = (static function (string $f): array { include $f; return get_defined_vars(); })($cfgFile);
check('App cloner: settings on one line of nuconfig.php', [$got['nuConfigDBType'], $got['nuConfigDBName'], $got['nuConfigDBPort'], $got['nuConfigDBPassword'], $got['nuConfigDBHost']]
	=== ['mysql', 'new', 3307, 'p$"', 'h'], json_encode($got));
unlink($cfgFile);
$cfgOf = static function (string $text, array $t) use ($cfgFile): array {
	file_put_contents($cfgFile, $text);
	$ok = NuAppCloner::updateConfig($cfgFile, $t + ['host' => 'h', 'db' => 'copy', 'user' => 'u', 'password' => 'p', 'port' => 3307]);
	$v = (static function (string $f): array { ob_start(); include $f; ob_end_clean(); return get_defined_vars(); })($cfgFile);
	unlink($cfgFile);
	return [$ok, $v['nuConfigDBHost'] ?? '', $v['nuConfigDBName'] ?? ''];
};
check('App cloner: a worked out database name', $cfgOf("<?php\n\$nuConfigDBHost = 'live';\n\$nuConfigDBName = getenv('NO_SUCH') ?: 'live';\n", []) === [true, 'h', 'copy']);
check('App cloner: set per server, closing tag', $cfgOf("<?php\nif (true) {\n\t\$nuConfigDBHost = 'a'; \$nuConfigDBName = 'live';\n} else {\n\t\$nuConfigDBHost = 'b'; \$nuConfigDBName = 'dev';\n}\n\$nuConfigDBName = 'live2';\n?>\n", []) === [true, 'h', 'copy']);
check('App cloner: a comment is no setting', $cfgOf("<?php\n// \$nuConfigDBName = 'x';\n\$nuConfigDBHost = 'a'; // \$nuConfigDBHost = 'old';\n\$nuConfigDBName = 'live';\n", []) === [true, 'h', 'copy']);

// App cloner: what the comparison at the end says
$cmp = static function (array $opt, array $counts, array $before, string $targetSql, array $failed = []): array {
	$rc = new ReflectionClass('NuAppCloner');
	$c = $rc->newInstanceWithoutConstructor();
	$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
	$pdo->exec($targetSql);
	$lines = [];
	foreach (['o' => $opt + ['insert' => 'INSERT', 'skip_sessions' => true], 's' => $pdo, 't' => $pdo, 'counts' => $counts, 'before' => $before, 'failed' => $failed,
		'log' => static function (string $l, string $k) use (&$lines): void { $lines[] = $k; }] as $n => $v) $rc->getProperty($n)->setValue($c, $v);
	$rc->getMethod('compare')->invoke($c, array_keys($counts + ['structure' => 0]));
	return [$rc->getProperty('countMismatch')->getValue($c), $lines];
};
$tt = 'CREATE TABLE structure (a); INSERT INTO structure VALUES (1); CREATE TABLE t (a); INSERT INTO t VALUES (1),(2),(3);';
check('App cloner: counts agree, also of the chosen rows only', $cmp([], ['t' => 3], [], $tt) === [false, ['ok']] && $cmp([], ['t' => 2], ['t' => 1], $tt) === [false, ['ok']] && $cmp(['insert' => 'REPLACE'], ['t' => 2], ['t' => 2], $tt) === [false, ['ok']]);
check('App cloner: a missing table, other counts, a table that failed', $cmp([], ['t' => 3, 'gone' => 1], [], $tt) === [true, ['warn']] && $cmp([], ['t' => 4], [], $tt) === [true, ['warn']] && $cmp([], ['t' => 3], [], $tt, ['t' => true])[0] === true);

// Unattended update: the report of the library packs joins the one of nuBuilder Next
$upd = ['ok' => true, 'status' => 'up_to_date', 'errors' => []];
$tc = ['library' => 'TCPDF', 'from' => '7.1.2', 'to' => '7.1.3'];
$got = NuAutoUpdate::withPacks($upd, ['ok' => true, 'dry_run' => false, 'status' => 'up_to_date', 'packs' => [], 'packs_kept' => [$tc], 'errors' => []]);
check('update --libs: nothing to do', $got['ok'] && $got['status'] === 'up_to_date' && $got['packs_kept'] === [$tc]);
$got = NuAutoUpdate::withPacks($upd, ['ok' => false, 'dry_run' => false, 'status' => 'failed', 'packs' => [$tc], 'errors' => ['x']]);
check('update --libs: one pack failed', !$got['ok'] && $got['status'] === 'failed' && $got['errors'] === ['x'] && $got['packs'] === [$tc]);
$need = [['library' => 'tcpdf', 'min' => '7.1.3'], ['library' => 'uppy', 'min' => '6.0.0']];
$got = NuAutoUpdate::withPacks(['status' => 'done', 'libraries' => $need] + $upd, ['ok' => true, 'dry_run' => false, 'status' => 'libraries_updated', 'packs' => [$tc], 'errors' => []]);
check('update --libs: a met requirement is gone', $got['status'] === 'done' && array_column($got['libraries'], 'library') === ['uppy']);

// nucron.php update: every option arrives, everything else is refused
[$got, $sw, $bad] = NuAutoUpdate::arguments(['--github', '--ignore-integrity', '--dry-run=1', '--libs=no', '--backup=sql', '--quiet']);
check('nucron.php update: options', !$bad && $got === ['backup' => 'sql'] && $sw === ['github' => true, 'ignore_integrity' => true, 'dry_run' => true, 'libs' => false, 'quiet' => true], json_encode([$got, $sw, $bad]));
[$o] = NuAutoUpdate::options($got + $sw, true);
check('nucron.php update: switches reach the update', $o['github'] && $o['ignore_integrity'] && $o['dry_run'] && !$o['reinstall'] && $o['backup'] === 'sql');
foreach (['--dryrun', '--dry_run', '-n', 'dry-run', '--backup', '--backup=', '--dry-run=maybe', '--lib', '--Github', 'update'] as $a1) {
	check('nucron.php update refuses ' . $a1, count(NuAutoUpdate::arguments(['--github', $a1])[2]) === 1);
}
$mf = ['files' => ['index.php' => [], 'core/nuapp.php' => [], 'docs/lang/ar/pages.json' => [], 'newdir/sub/a.php' => [], 'core/new/x.php' => []]];
check('folders an update writes into', NuUpdate::targetDirs($mf) === ['', 'core', 'docs/lang/ar']);
check('folders inside a listed one are left out', NuUpdate::topDirs(['docs/lang', 'docs/lang/ar', 'docs/language', 'lang']) === ['docs/lang', 'docs/language', 'lang']
	&& NuUpdate::topDirs(['core', '', 'lang']) === ['']);
check('nucron.php update --status <job>', NuAutoUpdate::arguments(['--status', 'abc']) === [['_job' => 'abc'], ['status' => true], []]);

// As nuBuilder Forte: text in front of a list query's SELECT is ignored, older names of time zones are accepted
check('list query with a note in front of SELECT', NuBrowse::splitSelect('orders: SELECT a, b FROM t WHERE x = 1 ORDER BY b') == NuBrowse::splitSelect('SELECT a, b FROM t WHERE x = 1 ORDER BY b'));
check('older time zone names', nu_timezone_ok('Asia/Calcutta') && nu_timezone_ok('US/Eastern') && nu_timezone_ok('Europe/Zurich') && !nu_timezone_ok('Nowhere/Town') && !nu_timezone_ok(''));

// File Manager: nothing is lost when something goes wrong half way (its classes on throwaway folders)
if (!defined('NU_PAGE')) define('NU_PAGE', true);
foreach (['fs', 'config', 'guard', 'i18n'] as $l) require_once NU_ROOT . '/apps/nufiles/lib/' . $l . '.php';
$T = sys_get_temp_dir() . '/nuf-' . bin2hex(random_bytes(5));
foreach (['data/trash', 'data/versions', 'data/tmp', 's/north', 's/south', 's/to'] as $d) mkdir($T . '/' . $d, 0777, true);
NufConfig::$dataDir = $T . '/data';
$share = ['id' => 'x', 'root' => $T . '/s', 'trash' => true, 'type' => 'files', 'extensions' => [], 'deny' => [], 'hidden' => true, 'max_upload' => 1e9];
$lim = ['zip_max_entries' => 5000, 'zip_max_mb' => 500, 'copy_max_mb' => 2000];
$me = ['id' => '1', 'login' => 'me'];
$put = static fn(string $f, string $v) => file_put_contents($T . '/s/' . $f, $v);
$err = static function (callable $f): string { try { $f(); return ''; } catch (NufError $e) { return $e->key; } };
foreach (['north', 'south'] as $d) { $put("$d/report.csv", $d); $put("$d/REPORT.csv", $d . '2'); }
NufFs::zipTo($share, ['north/report.csv', 'south/report.csv', 'south/REPORT.csv', 'north/report.csv'], $T . '/z.zip', $lim);
$z = new ZipArchive(); $z->open($T . '/z.zip'); $in = [];
for ($i = 0; $i < $z->numFiles; $i++) $in[(string)$z->getNameIndex($i)] = $z->getFromIndex($i);
$z->close();
check('files: the same name from several folders, all in the ZIP', $in === ['north/report.csv' => 'north', 'south/report.csv' => 'south', 'south/REPORT (2).csv' => 'south2'], json_encode($in));
$put('a.txt', 'a'); $put('b.txt', 'b'); $log = [];
$r = NufFs::transfer($share, ['a.txt', 'missing.txt', 'b.txt'], $share, 'to', false, $lim, static function (string $s, string $t) use (&$log): void { $log[] = "$s>$t"; });
check('files: one entry fails, the others are moved and logged', $r['done'] === 2 && $r['failed'][0][0] === 'missing.txt' && count($r['failed']) === 1 && $log === ['a.txt>to/a.txt', 'b.txt>to/b.txt'], json_encode($log));
check('files: everything fails = an error', $err(static fn() => NufFs::transfer($share, ['missing.txt'], $share, 'to', false, $lim, static fn() => null)) !== '');
mkdir($T . '/s/big'); $put('big/1', str_repeat('x', 700000)); $put('big/2', str_repeat('x', 700000));
check('files: a copy that is stopped leaves nothing behind', $err(static fn() => NufFs::transfer($share, ['big'], $share, 'to', true, ['copy_max_mb' => 1] + $lim, static fn() => null)) === 'err_too_big' && !file_exists($T . '/s/to/big'));
// recycle bin
$put('gone.txt', 'x'); $id = NufFs::delete($share, 'gone.txt', $me);
check('files: the recycle bin holds the file and its description', is_file("$T/data/trash/$id/item") && array_column(NufFs::trashList(null), 'path') === ['gone.txt']);
rename("$T/data/trash", "$T/data/trash-away"); $put('keep.txt', 'x');
check('files: no recycle bin, nothing is deleted', $err(static fn() => NufFs::delete($share, 'keep.txt', $me)) === 'err_trash_gone' && is_file($T . '/s/keep.txt'));
NufConfig::$dataDir = '';
check('files: no data folder, nothing is deleted for good unasked', $err(static fn() => NufFs::delete($share, 'keep.txt', $me)) === 'err_trash_gone' && is_file($T . '/s/keep.txt'));
NufFs::delete($share, 'keep.txt', $me, true);
check('files: deleted for good when the question said so', !file_exists($T . '/s/keep.txt'));
NufConfig::$dataDir = $T . '/data';
// an upload that replaces a file
$upload = static function (string $name, string $v) use ($share, $me, $T): array {
	$tok = NufFs::uploadInit($share, '', $name, strlen($v), true, $me)['token'];
	file_put_contents("$T/data/tmp/$tok.part", $v);                       // all the data is there, only the end is missing
	return [$tok, static fn() => NufFs::uploadChunk($share, $tok, strlen($v), [], NufFs::ticket($tok, $me), 1000)];
};
$put('rep.txt', 'v1'); $put('rep.txt.nufiles-old', 'mine');
[, $end] = $upload('rep.txt', 'v2');
check('files: no recycle bin, nothing is replaced', $err($end) === 'err_trash_gone' && file_get_contents($T . '/s/rep.txt') === 'v1');
rename("$T/data/trash-away", "$T/data/trash");
[$tok, $end] = $upload('rep.txt', 'v2'); $r = $end();
check('files: an upload whose last answer was lost is finished', $r['done'] && $r['replaced'] && file_get_contents($T . '/s/rep.txt') === 'v2');
check('files: the old version is in the recycle bin, other files are not touched', file_get_contents($T . '/s/rep.txt.nufiles-old') === 'mine' && in_array('rep.txt', array_column(NufFs::trashList(null), 'path'), true));
NufFs::receipt($tok, $me, $r);
check('files: the receipt of an upload belongs to its user', NufFs::receipt($tok, $me) === $r && NufFs::receipt($tok, ['id' => '2']) === null);
// two people save at the same moment
file_put_contents($T . '/race.php', '<?php define("NU_ROOT", 1); define("NU_PAGE", true); foreach (["fs", "config", "guard"] as $l) require ' . var_export(NU_ROOT . '/apps/nufiles/lib/', true) . ' . $l . ".php";
NufConfig::$dataDir = ' . var_export($T . '/data', true) . '; while (microtime(true) < (float)$argv[1]);
try { NufFs::save(' . var_export($share, true) . ', ' . var_export($T . '/s/race.txt', true) . ', str_repeat($argv[2], 200000), sha1("start"), false, 10); echo "ok"; } catch (NufError $e) { echo $e->key; }');
$got = [];
for ($i = 0; $i < 6; $i++) {
	$put('race.txt', 'start'); $at = (string)(microtime(true) + 0.25); $h = [];
	foreach (['A', 'B'] as $w) $h[] = popen(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($T . '/race.php') . " $at $w", 'r');
	$two = array_map(static fn($x) => trim((string)stream_get_contents($x)), $h); array_map('pclose', $h); sort($two); $got[] = implode(' ', $two);
}
check('files: two saves at the same moment, one is told of the conflict', array_unique($got) === ['err_conflict ok'], json_encode($got));
exec('rm -rf ' . escapeshellarg($T));

// Importing SQL files: texts stay as they are, cut-off and damaged files are noticed
$pc = static fn(string $x) => NuSqlImport::plainCreate($x);
check('sql: owner removed from the head only', $pc("CREATE DEFINER=`a`@`%` PROCEDURE p() SELECT 'DEFINER=`x`@`y` z' /* c */") === "CREATE PROCEDURE p() SELECT 'DEFINER=`x`@`y` z' /* c */");
check('sql: a default that says DEFINER= stays', $pc("CREATE TABLE t (v VARCHAR(30) DEFAULT 'DEFINER=u@h')") === "CREATE TABLE t (v VARCHAR(30) DEFAULT 'DEFINER=u@h')");
check('sql: mysqldump view', $pc("/*!50001 CREATE ALGORITHM=UNDEFINED */\n/*!50013 DEFINER=`r`@`l` SQL SECURITY DEFINER */\n/*!50001 VIEW `v` AS select 1 AS `a` */") === "CREATE ALGORITHM=UNDEFINED\nSQL SECURITY DEFINER\nVIEW `v` AS select 1 AS `a`");
check('sql: mysqldump trigger with a comment inside', $pc("/*!50003 CREATE*/ /*!50017 DEFINER=`r`@`l`*/ /*!50003 TRIGGER `t` BEFORE INSERT ON `x` FOR EACH ROW BEGIN /* keep */ SET NEW.a = 1; END */")
	=== "CREATE  TRIGGER `t` BEFORE INSERT ON `x` FOR EACH ROW BEGIN /* keep */ SET NEW.a = 1; END");
check('sql: owner without a host', $pc('CREATE DEFINER=CURRENT_USER VIEW v AS SELECT 1') === 'CREATE VIEW v AS SELECT 1' && $pc("CREATE DEFINER='a b'@'%' SQL SECURITY INVOKER VIEW v AS SELECT 1") === 'CREATE SQL SECURITY INVOKER VIEW v AS SELECT 1');
check('sql: InnoDB only as the option', NuSqlImport::innoDb("CREATE TABLE `ENGINE=MyISAM` (a TEXT COMMENT 'it''s ENGINE=MyISAM') /* ENGINE=MyISAM */ ENGINE = MyISAM COMMENT=\"ENGINE=MyISAM\"")
	=== "CREATE TABLE `ENGINE=MyISAM` (a TEXT COMMENT 'it''s ENGINE=MyISAM') /* ENGINE=MyISAM */ ENGINE=InnoDB COMMENT=\"ENGINE=MyISAM\"");
check('sql: InnoDB never in data or code', NuSqlImport::innoDb("INSERT INTO t VALUES ('ENGINE=MyISAM')") === "INSERT INTO t VALUES ('ENGINE=MyISAM')" && str_contains(NuSqlImport::innoDb("CREATE PROCEDURE p() CREATE TABLE x (a int) ENGINE=MyISAM"), 'MyISAM'));
$T = sys_get_temp_dir() . '/nusql-' . bin2hex(random_bytes(5)); mkdir($T);
$core = implode('', array_map(static fn($x) => "CREATE TABLE `$x` (a int);\n", NuInstall::DUMP_CORE));
$body = $core . "INSERT IGNORE INTO `zzzzsys_form` (`a`,`b`) VALUES (1,'x),(y'),\n(2,NULL);\n" . implode('', array_map(static fn($i) => "INSERT INTO app VALUES ($i,2);\n", range(1, 3000)));
$full = "-- MySQL dump 10.13\n" . $body . "-- Dump completed on 2027-01-01\n";
$chk = static function (string $name, string $data) use ($T): array {
	file_put_contents($T . '/' . $name, $data);
	try { return NuInstall::checkDump(NuSqlImport::statements($T . '/' . $name), true, true, false, 'mysql'); } catch (RuntimeException $e) { return ['ok' => false, 'error' => $e->getMessage()]; }
};
$r = $chk('a.sql', $full);
check('sql file: whole; INSERT IGNORE taken, rows counted outside texts', $r['ok'] && $r['forms'] === 2 && $r['unfinished'] === false, json_encode($r));
$gz = (string)gzencode($full);
check('sql file: packed, also in two parts', $chk('a.sql.gz', $gz)['ok'] && $chk('b.sql.gz', gzencode(substr($full, 0, 5000)) . gzencode(substr($full, 5000)))['ok']);
check('sql file: damaged .gz', $chk('c.sql.gz', substr($gz, 0, (int)(strlen($gz) * 0.6)))['error'] === t('ins_dump_err_cut'));
$bad = $gz; $bad[intdiv(strlen($gz), 2)] = chr(ord($bad[intdiv(strlen($gz), 2)]) ^ 0x55);
check('sql file: .gz with a changed byte', !$chk('d.sql.gz', $bad)['ok']);
check('sql file: last line missing', ($chk('e.sql', "-- MariaDB dump 10.19\n" . $body)['unfinished'] ?? null) === true && ($chk('f.sql', "-- phpMyAdmin SQL Dump\n" . $body)['unfinished'] ?? null) === false);
check('sql file: cut inside a row or a text', $chk('g.sql', $full . 'INSERT INTO app VALUES (1,2),(3')['error'] === t('ins_dump_err_cut') && $chk('h.sql', $full . "INSERT INTO app VALUES ('op")['error'] === t('ins_dump_err_cut'));
check('sql file: a last statement without semicolon is fine', $chk('i.sql', $body . 'INSERT INTO app VALUES (1,2)')['ok']);
check('sql file: our export stopped by an error', str_contains($chk('j.sql', "-- nuBuilder Next app cloner – SQL export of database `x`\n" . $body . "\n-- ERROR: gone away\n")['error'], 'gone away'));
$zip = static function (array $files) use ($T): string { $z = new ZipArchive(); $z->open($T . '/z.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE); foreach ($files as $n => $d) $z->addFromString($n, $d); $z->close();
	$z->open($T . '/z.zip'); $p = NuSqlImport::zipPick($z); $r = $p === null ? '' : (string)$z->getNameIndex($p); $z->close(); return $r; };
check('sql file: which file of a .zip', $zip(['a/nubuilder4.sql' => '1', 'b/nubuilder4.sql' => '2']) === '' && NuInstall::dumpReadError($T . '/z.zip') === t('ins_dump_err_zip_two')
	&& $zip(['x/y/nubuilder4.sql' => '1', 'x/nubuilder4.sql' => '2']) === 'x/nubuilder4.sql' && $zip(['my.sql' => '1', '__MACOSX/._my.sql' => '2']) === 'my.sql');
exec('rm -rf ' . escapeshellarg($T));

// data import / export: numbers, dates and texts as they are
check('number in full', NuXlsx::plainNumber(0.1 + 0.2) === '0.3' && NuXlsx::plainNumber(4e-13) === '0.0000000000004' && NuXlsx::plainNumber(-1234.5) === '-1234.5' && NuXlsx::plainNumber(1e20) === '1' . str_repeat('0', 20)
	&& NuXlsx::plainNumber(-0.0) === '0' && NuXlsx::plainNumber(100.0) === '100');
check('export: a decimal beyond 15 digits stays a text', NuDataExport::typed('123456789012345.67', 'decimal') === '123456789012345.67' && NuDataExport::typed('1234.50', 'decimal') === 1234.5
	&& NuDataExport::typed('0.00', 'decimal') === 0 && NuDataExport::typed('-0.10', 'decimal') === -0.1 && NuDataExport::typed('0.30000000000000004', 'decimal', true) === 0.30000000000000004);
check('export: kinds of time columns', NuDataExport::kindOfType('timestamp') === 'datetime' && NuDataExport::kindOfType('time') === 'time' && NuDataExport::kindOfType('datetimeoffset') === 'datetime');
check('export: "none chosen" is kept, a name with an umlaut too', NuDataExport::cleanDataset(['none' => true])['none'] === true && NuDataExport::cleanDataset(['none' => true, 'columns' => [['col' => 'Größe']]])['none'] === false
	&& NuDataExport::cleanDataset(['columns' => [['col' => 'Größe'], ['col' => "a`b"]]])['columns'] === [['col' => 'Größe', 'head' => '', 'fmt' => '']] && NuDataExport::checkDataset(NuDataExport::cleanDataset(['none' => true])) === t('dxp_err_no_columns'));
$cv = static fn(string $v, string $kind, array $o = [], array $c = []) => NuImport::convert($v, $c + ['kind' => $kind, 'nullable' => true, 'default' => false, 'auto' => false, 'len' => null, 'type' => ''], NuImport::options($o));
check('import: thousands only in groups', $cv('1,234.50', 'decimal')[0] === '1234.50' && $cv('12,34.5', 'decimal')[1] !== null && $cv("1'234.50", 'decimal')[0] === '1234.50' && $cv("12'34", 'decimal')[1] !== null && $cv('1.234,50', 'decimal', ['decimal' => ','])[0] === '1234.50');
check('import: text for no value, formula without result', $cv('n/a', 'text', ['nulltext' => 'n/a']) === [null, null] && $cv(NuImport::NO_RESULT, 'text')[1] === t('imp_err_formula'));
$again = ['profile' => '1', 'trim' => '1', 'decimal' => ',', 'empty' => 'keep'];
check('import: file made for re-import', $cv('\E', 'text', $again) === ['', null] && $cv('\\\\E', 'text', $again) === ['\E', null] && $cv('', 'text', $again) === [null, null] && $cv("'=1", 'text', $again) === ['=1', null] && $cv(' a ', 'text', $again) === [' a ', null]
	&& $cv('1.5', 'decimal', $again) === ['1.5', null] && $cv('2026-01-02 03:04:05.123456', 'datetime', $again) === ['2026-01-02 03:04:05.123456', null] && $cv('838:59:59', 'time', $again) === ['838:59:59', null] && $cv('2026-02-31', 'date', $again)[1] !== null);
$T = tempnam(sys_get_temp_dir(), 'nudel');
$del = static function (string $x) use ($T): string { file_put_contents($T, $x); return NuImport::detectDelimiter($T); };
check('import: separator from whole records', $del("id;text\n1;\"a, b\nc, d\ne, f\"\n2;\"g, h\ni, j\"\n") === ';' && $del("a,b\n1,2\n") === ',' && $del("a\tb\n1;x\t2\n") === "\t" && $del("one\ntwo\n") === ',');
unlink($T);

echo ($fails ? "$fails of $n tests FAILED" : "all $n tests passed") . "\n";
exit($fails ? 1 : 0);

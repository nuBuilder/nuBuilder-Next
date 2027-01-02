<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** The draft was changed by somebody else since the builder loaded it (optimistic locking, NuFormDraft::save). */
final class NuDraftRevException extends RuntimeException {}

/**
 * Form drafts: a working copy of a form in zzzzsys_nunext_form_draft (a NuFormSnapshot as JSON) – nuBuilder and the users
 * keep the live form until the draft is published. Lifecycle open → published | discarded (review: Phase 2). Publishing checks that
 * live was not changed since the draft started (hash of base_snapshot), writes the draft into nuBuilder's tables in one transaction
 * (NuFormSnapshot::apply) and records the version in the history ("before publish", "published vN"). A preview session
 * ($_SESSION[NuSess::FORM_PREVIEW]) makes NuFormMeta::load() return the draft for its author / designers – read-only unless the draft
 * allows saving.
 */
final class NuFormDraft
{
	public const TABLE = 'zzzzsys_nunext_form_draft';
	public const OPEN = 'open', REVIEW = 'review', PUBLISHED = 'published', DISCARDED = 'discarded';
	public const UNDO_MAX = 20;
	public const PREVIEW_TTL = 7200;                 // seconds a preview stays on in the session
	public const TYPES = ['input', 'select', 'textarea', 'editor', 'display', 'calc', 'lookup', 'subform', 'html', 'chart', 'word', 'contentbox', 'run', 'image'];
	private const SESSION = NuSess::FORM_PREVIEW;

	/** @var array<string, ?array> preview snapshots of this request */
	private static array $previewCache = [];

	// ---------------------------------------------------------------- rights
	public static function canEdit(): bool { return NuAcl::can(NuAcl::FORM_FORM, 'save') && !NuDemo::active(); }
	public static function canPublish(): bool { return NuAdmin::can('formpublish', 'change') && !NuDemo::active(); }
	/** Designers (view right on the form builder) may preview; the session entry alone is no permission. */
	public static function canPreview(): bool { return NuAcl::can(NuAcl::FORM_FORM, 'view'); }
	private static function login(): string { return mb_substr((string)(NuAuth::currentRaw()['login'] ?? ''), 0, 50); }
	private static function now(): string { return date('Y-m-d H:i:s'); }
	private static function json(mixed $v): string { return (string)json_encode($v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }

	// ---------------------------------------------------------------- read
	public static function ready(): bool
	{
		try { return nu_db()->tableExists(self::TABLE); } catch (Throwable) { return false; }
	}

	public static function get(string $id): ?array
	{
		if ($id === '' || !self::ready()) return null;
		return nu_db()->one('SELECT * FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_form_draft_id = ?', [$id]);
	}

	/** The open draft of a form (status open or review), null when there is none. */
	public static function openFor(string $formId): ?array
	{
		if ($formId === '' || !self::ready()) return null;
		return nu_db()->page('SELECT * FROM ' . self::TABLE . ' WHERE form_id = ? AND status IN (?, ?)', [$formId, self::OPEN, self::REVIEW], 'created_at DESC', 1, 0)[0] ?? null;
	}

	public static function snapshotOf(array $d, string $col = 'snapshot'): array
	{
		$s = json_decode((string)($d[$col] ?? ''), true);
		return is_array($s) ? $s : [];
	}

	/** For the builder / the forms list: who, when, how many changes, conflict. */
	public static function info(?array $d): ?array
	{
		if (!$d) return null;
		$live = NuFormSnapshot::capture((string)$d['form_id']);
		$snap = self::snapshotOf($d);
		$base = self::snapshotOf($d, 'base_snapshot');
		$undo = json_decode((string)($d['undo_list'] ?? '[]'), true) ?: [];
		return ['id' => (string)$d['zzzzsys_nunext_form_draft_id'], 'form_id' => (string)$d['form_id'], 'status' => (string)$d['status'], 'rev' => (int)$d['rev'],
			'note' => (string)($d['note'] ?? ''), 'created_by' => (string)$d['created_by'], 'created_at' => (string)$d['created_at'],
			'updated_by' => (string)($d['updated_by'] ?? ''), 'updated_at' => (string)($d['updated_at'] ?? ''), 'preview_saves' => (int)($d['preview_saves'] ?? 0) === 1,
			'changes' => $live && $snap ? NuFormSnapshot::diff($live, $snap)['counts']['total'] : 0,
			'ddl' => count(json_decode((string)($d['ddl'] ?? '[]'), true) ?: []),   // table changes waiting in the draft (an empty draft = 0 changes and no ddl)
			'conflict' => $live === null || ($base && NuFormSnapshot::hash($live, $base) !== (string)$d['base_hash']),
			'undo_count' => count($undo), 'undo_label' => (string)($undo[0]['label'] ?? ''),
			'redo_count' => count($redo = json_decode((string)($d['redo_list'] ?? '[]'), true) ?: []),
			// the step Undo / Redo would take back / do again, in words (tooltips of the design bar)
			'undo_text' => self::stepOf($undo[0]['snapshot'] ?? null, $snap, true), 'redo_text' => self::stepOf($redo[0]['snapshot'] ?? null, $snap, false),
			'mine' => (string)$d['created_by'] === self::login(),
			'preview_url' => nu_url('form', ['f' => (string)$d['form_id'], 'draft' => (string)$d['zzzzsys_nunext_form_draft_id']])];
	}

	// ---------------------------------------------------------------- write
	public static function start(string $formId, string $note = ''): array
	{
		if (!self::canEdit()) throw new RuntimeException(t('err_forbidden'));
		if (str_starts_with($formId, 'nu') && $formId !== NuUserHome::FORM) throw new RuntimeException(t('builder_err_system'));   // User Home
		NuSchema::ensure();
		if ($open = self::openFor($formId)) throw new RuntimeException(t('builder_draft_exists', (string)$open['created_by']));
		$snap = NuFormSnapshot::capture($formId) ?? throw new RuntimeException(t('form_err_not_found'));
		$id = nu_id();
		$json = self::json($snap);
		nu_db()->insert(self::TABLE, ['zzzzsys_nunext_form_draft_id' => $id, 'form_id' => $formId, 'changeset_id' => $id, 'status' => self::OPEN,
			'note' => mb_substr(trim($note), 0, 1000), 'base_hash' => NuFormSnapshot::hash($snap), 'base_snapshot' => $json, 'snapshot' => $json, 'undo_list' => '[]',
			'rev' => 0, 'preview_saves' => NuSecurity::get('form_preview_saves') ? 1 : 0, 'testers' => null, 'ddl' => '[]',
			'created_at' => self::now(), 'created_by' => self::login(), 'updated_at' => self::now(), 'updated_by' => self::login()]);
		NuLog::write('form_draft_started', (string)($snap['form']['sfo_code'] ?? ''), $formId, ['draft' => $id]);
		return self::get($id) ?? [];
	}

	/**
	 * A change made to the live form outside the draft (help pages linked from the help page editor) applied to an open draft too:
	 * $fn changes a snapshot; it runs on the draft AND on its base, so publishing neither drops the change nor reports it as a conflict.
	 * No undo step (not the designer's change). Returns true when a draft was changed.
	 */
	public static function patchOpen(string $formId, callable $fn): bool
	{
		$d = self::openFor($formId);
		if (!$d) return false;
		$snap = $fn(self::snapshotOf($d));
		$base = $fn(self::snapshotOf($d, 'base_snapshot'));
		nu_db()->update(self::TABLE, ['snapshot' => self::json($snap), 'base_snapshot' => self::json($base), 'base_hash' => NuFormSnapshot::hash($base),
			'updated_at' => self::now()], 'zzzzsys_nunext_form_draft_id', (string)$d['zzzzsys_nunext_form_draft_id']);
		unset(self::$previewCache[$formId]);
		return true;
	}

	/** Every change of a draft: the previous snapshot goes to the undo list, rev + 1 – refused when rev is not the current one. */
	public static function save(string $id, int $rev, array $snap, string $label): int
	{
		return nu_db()->transaction(static function (NuDB $db) use ($id, $rev, $snap, $label): int {
			$d = $db->one('SELECT * FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_form_draft_id = ?', [$id]);
			if (!$d || $d['status'] !== self::OPEN) throw new RuntimeException(t('builder_draft_not_open'));
			if ((int)$d['rev'] !== $rev) throw new NuDraftRevException(t('builder_draft_rev', (string)$d['updated_by']));
			$undo = json_decode((string)$d['undo_list'], true) ?: [];
			array_unshift($undo, ['at' => self::now(), 'login' => self::login(), 'label' => mb_substr($label, 0, 60), 'snapshot' => (string)$d['snapshot']]);
			// conditional on rev: two requests with the same rev – only one of them changes the row
			// a new change ends what could be redone (review H2)
			$n = $db->run('UPDATE ' . self::TABLE . ' SET snapshot = ?, undo_list = ?, redo_list = ?, rev = ?, updated_at = ?, updated_by = ? WHERE zzzzsys_nunext_form_draft_id = ? AND rev = ?',
				[self::json($snap), self::json(array_slice($undo, 0, self::UNDO_MAX)), '[]', $rev + 1, self::now(), self::login(), $id, $rev])->rowCount();
			if ($n !== 1) throw new NuDraftRevException(t('builder_draft_rev', (string)$d['updated_by']));
			unset(self::$previewCache[(string)$d['form_id']]);
			return $rev + 1;
		});
	}

	/** Back to the snapshot before the last change. */
	public static function undo(string $id, int $rev): int
	{
		return nu_db()->transaction(static function (NuDB $db) use ($id, $rev): int {
			$d = $db->one('SELECT * FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_form_draft_id = ?', [$id]);
			if (!$d || $d['status'] !== self::OPEN) throw new RuntimeException(t('builder_draft_not_open'));
			if ((int)$d['rev'] !== $rev) throw new NuDraftRevException(t('builder_draft_rev', (string)$d['updated_by']));
			$undo = json_decode((string)$d['undo_list'], true) ?: [];
			$last = array_shift($undo);
			if (!$last) throw new RuntimeException(t('builder_history_empty'));
			$redo = json_decode((string)($d['redo_list'] ?? '[]'), true) ?: [];          // the state undone can be redone (review H2)
			array_unshift($redo, ['at' => self::now(), 'login' => self::login(), 'label' => (string)($last['label'] ?? ''), 'snapshot' => (string)$d['snapshot']]);
			$db->run('UPDATE ' . self::TABLE . ' SET snapshot = ?, undo_list = ?, redo_list = ?, rev = ?, updated_at = ?, updated_by = ? WHERE zzzzsys_nunext_form_draft_id = ? AND rev = ?',
				[(string)$last['snapshot'], self::json($undo), self::json(array_slice($redo, 0, self::UNDO_MAX)), $rev + 1, self::now(), self::login(), $id, $rev]);
			return $rev + 1;
		});
	}

	/**
	 * What the top entry of the undo / redo list changes, as stepText(): undo = the change that led from that state to the draft (what
	 * Undo takes back), redo = the change from the draft to that state (what Redo does again). '' when there is none or it cannot be read.
	 */
	private static function stepOf(mixed $json, array $snap, bool $undo): string
	{
		if (!is_string($json) || $json === '' || !$snap) return '';
		$other = json_decode($json, true);
		if (!is_array($other)) return '';
		try {
			return self::stepText($undo ? NuFormSnapshot::diff($other, $snap) : NuFormSnapshot::diff($snap, $other));
		} catch (Throwable $ig) { nu_ignored($ig, 'undo / redo step text'); return ''; }
	}

	/** A short text of what a step changed (NuFormSnapshot::diff of the state before and after): up to three parts, labels before ids. */
	public static function stepText(array $d): string
	{
		$name = static function (array $o): string {
			$l = trim(html_entity_decode(strip_tags((string)($o['label'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
			return $l !== '' ? $l : (string)($o['sob_all_id'] ?? '');
		};
		$tab = static fn(array $x): string => trim(strip_tags((string)($x['title'] ?? '')));
		$parts = [];
		foreach ($d['objects']['added'] ?? [] as $o) $parts[] = t('ds_step_added', $name($o));
		foreach ($d['objects']['removed'] ?? [] as $o) $parts[] = t('ds_step_removed', $name($o));
		foreach ($d['objects']['changed'] ?? [] as $o) $parts[] = t('ds_step_changed', $name($o));
		foreach ($d['tabs']['added'] ?? [] as $x) $parts[] = t('ds_step_added', t('ds_step_tab', $tab($x)));
		foreach ($d['tabs']['removed'] ?? [] as $x) $parts[] = t('ds_step_removed', t('ds_step_tab', $tab($x)));
		foreach ($d['tabs']['changed'] ?? [] as $x) $parts[] = t('ds_step_changed', t('ds_step_tab', $tab($x)));
		if (!$parts && ($d['objects']['moved'] ?? 0)) $parts[] = t('ds_step_geom', (string)$d['objects']['moved']);
		if (!$parts && (!empty($d['objects']['order']) || !empty($d['tabs']['order']))) $parts[] = t('ds_step_order');
		if (!empty($d['form'])) $parts[] = t('ds_step_form');
		$n = count($parts);
		return $n > 3 ? implode(', ', array_slice($parts, 0, 3)) . ' … (+' . ($n - 3) . ')' : implode(', ', $parts);
	}

	/** Again the change that undo took back (review H2). */
	public static function redo(string $id, int $rev): int
	{
		return nu_db()->transaction(static function (NuDB $db) use ($id, $rev): int {
			$d = $db->one('SELECT * FROM ' . self::TABLE . ' WHERE zzzzsys_nunext_form_draft_id = ?', [$id]);
			if (!$d || $d['status'] !== self::OPEN) throw new RuntimeException(t('builder_draft_not_open'));
			if ((int)$d['rev'] !== $rev) throw new NuDraftRevException(t('builder_draft_rev', (string)$d['updated_by']));
			$redo = json_decode((string)($d['redo_list'] ?? '[]'), true) ?: [];
			$next = array_shift($redo);
			if (!$next) throw new RuntimeException(t('builder_history_empty'));
			$undo = json_decode((string)$d['undo_list'], true) ?: [];
			array_unshift($undo, ['at' => self::now(), 'login' => self::login(), 'label' => (string)($next['label'] ?? ''), 'snapshot' => (string)$d['snapshot']]);
			$db->run('UPDATE ' . self::TABLE . ' SET snapshot = ?, undo_list = ?, redo_list = ?, rev = ?, updated_at = ?, updated_by = ? WHERE zzzzsys_nunext_form_draft_id = ? AND rev = ?',
				[(string)$next['snapshot'], self::json(array_slice($undo, 0, self::UNDO_MAX)), self::json($redo), $rev + 1, self::now(), self::login(), $id, $rev]);
			unset(self::$previewCache[(string)$d['form_id']]);
			return $rev + 1;
		});
	}

	/**
	 * A column added for the draft (DDL runs at once – additive and nullable); listed in the publish summary.
	 * $change: a changed column, e.g. "varchar(25) → varchar(50)" ('' = a column added).
	 */
	public static function addDdl(string $id, string $table, string $column, string $type, string $length, string $change = ''): void
	{
		$d = self::get($id);
		if (!$d) return;
		$ddl = json_decode((string)($d['ddl'] ?? '[]'), true) ?: [];
		$ddl[] = ['table' => $table, 'column' => $column, 'type' => $type, 'length' => $length, 'at' => self::now(), 'login' => self::login()] + ($change !== '' ? ['change' => $change] : []);
		nu_db()->update(self::TABLE, ['ddl' => self::json($ddl)], 'zzzzsys_nunext_form_draft_id', $id);
	}

	public static function setPreviewSaves(string $id, bool $on): void
	{
		$d = self::get($id);
		if (!$d || $d['status'] !== self::OPEN) throw new RuntimeException(t('builder_draft_not_open'));
		nu_db()->update(self::TABLE, ['preview_saves' => $on ? 1 : 0, 'updated_at' => self::now(), 'updated_by' => self::login()], 'zzzzsys_nunext_form_draft_id', $id);
		if ($on) NuLog::write('form_draft_preview_saves', (string)(self::snapshotOf($d)['form']['sfo_code'] ?? ''), (string)$d['form_id'], ['draft' => $id]);
	}

	/** Discard: the author or the globeadmin; the row stays (status discarded) for the log. */
	public static function discard(string $id): void
	{
		$d = self::get($id);
		if (!$d || !in_array($d['status'], [self::OPEN, self::REVIEW], true)) throw new RuntimeException(t('builder_draft_not_open'));
		if ((string)$d['created_by'] !== self::login() && empty(NuAuth::user()['globeadmin']) && !self::canPublish()) throw new RuntimeException(t('err_forbidden'));
		nu_db()->update(self::TABLE, ['status' => self::DISCARDED, 'updated_at' => self::now(), 'updated_by' => self::login()], 'zzzzsys_nunext_form_draft_id', $id);
		self::forgetPreview($id);
		NuLog::write('form_draft_discarded', (string)(self::snapshotOf($d)['form']['sfo_code'] ?? ''), (string)$d['form_id'], ['draft' => $id]);
	}

	/**
	 * Checks before publishing. Errors block: code empty / taken, object ids, types, tabs, PHP that does not parse, forms referred to
	 * that do not exist. Warnings need a tick: objects without a column, browse SQL changed, live changed but forced.
	 * @return array{errors: list<string>, warnings: list<string>}
	 */
	public static function validate(string $formId, array $snap, ?array $live = null): array
	{
		$db = nu_db();
		$e = $w = [];
		$f = $snap['form'] ?? [];
		$live ??= NuFormSnapshot::capture($formId);
		$lf = $live['form'] ?? [];
		// problems the draft did not cause: parts that are as on the live form only warn – a database of nuBuilder Forte may hold
		// e.g. a run button to a form deleted long ago, and that must not stop publishing an unrelated change
		$same = static function ($a, $b): bool {
			if (!is_array($a) || !is_array($b)) return false;
			foreach ($a + $b as $k => $_) if ((string)($a[$k] ?? '') !== (string)($b[$k] ?? '')) return false;
			return true;
		};
		$add = static function (bool $changed, string $msg) use (&$e, &$w): void { if ($changed) $e[] = $msg; else $w[] = $msg; };
		$code = trim((string)($f['sfo_code'] ?? ''));
		if ($code === ''
			|| (int)$db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = ? AND zzzzsys_form_id <> ?', [$code, $formId])) $add($code !== trim((string)($lf['sfo_code'] ?? ''))
			|| !$live, t('builder_draft_err_code', $code));
		$tabs = array_flip(array_map(static fn($t) => (string)$t['zzzzsys_tab_id'], $snap['tabs'] ?? []));
		if (!$tabs && ($snap['objects'] ?? [])) $e[] = t('builder_err_one_tab');
		$seen = [];
		$cols = trim((string)($f['sfo_table'] ?? '')) !== '' && ($f['sfo_type'] ?? '') !== 'launch' ? $db->columns((string)$f['sfo_table']) : [];
		$formExists = static fn(string $id): bool => $id === '' || nu_form_exists($id);
		// ids of the live form: an id nuBuilder Forte allowed (e.g. with umlauts) blocks only when it is new or renamed in the draft
		$liveIds = $liveObj = [];
		foreach ($live['objects'] ?? [] as $lo) { $k = (string)($lo['zzzzsys_object_id'] ?? ''); $liveIds[$k] = (string)($lo['sob_all_id'] ?? ''); $liveObj[$k] = $lo; }
		foreach ($snap['objects'] ?? [] as $o) {
			$oid = (string)($o['sob_all_id'] ?? '');
			$key = (string)($o['zzzzsys_object_id'] ?? '');
			$kept = ($liveIds[$key] ?? null) === $oid;
			$changed = !$same($o, $liveObj[$key] ?? null);
			if (!$kept && !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $oid)) $e[] = t('builder_err_id') . ' (' . $oid . ')';
			elseif (isset($seen[$oid])) $add($changed, t('builder_err_id_taken', $oid));
			$seen[$oid] = true;
			if (!in_array((string)($o['sob_all_type'] ?? ''), self::TYPES, true)) $add($changed, t('builder_err_type') . ' (' . $oid . ')');
			if (!isset($tabs[(string)($o['sob_all_zzzzsys_tab_id'] ?? '')])) $add($changed, t('builder_draft_err_tab', $oid));
			foreach (['sob_subform_zzzzsys_form_id' => 'subform', 'sob_lookup_zzzzsys_form_id' => 'lookup'] as $col => $type) {
				if (($o['sob_all_type'] ?? '') === $type && !$formExists(trim((string)($o[$col] ?? '')))) $add($changed, t('builder_draft_err_ref', $oid, (string)$o[$col]));
			}
			// a sub-form without its link column saves rows that belong to no record (the save fails): blocks when new or changed
			$sfForm = trim((string)($o['sob_subform_zzzzsys_form_id'] ?? ''));
			if (($o['sob_all_type'] ?? '') === 'subform' && $sfForm !== '' && $formExists($sfForm)) {
				$fk = trim((string)($o['sob_subform_foreign_key'] ?? ''));
				$childTable = (string)(nu_form($sfForm)['table'] ?? '');
				if ($fk === '') $add($changed, t('builder_draft_err_fk', $oid));
				elseif ($childTable !== '' && $db->tableExists($childTable) && NuRecord::column($db->columns($childTable), $fk) === null) {
					$add($changed, t('builder_draft_err_fk_col', $oid, $fk, $childTable));
				}
			}
			if (($o['sob_all_type'] ?? '') === 'run' && strtoupper((string)($o['sob_run_type'] ?? '')) === 'F' && !$formExists(trim((string)($o['sob_run_zzzzsys_form_id'] ?? '')))) {
				$add($changed, t('builder_draft_err_ref', $oid, (string)$o['sob_run_zzzzsys_form_id']));
			}
			if ($cols && ($p = NuDDL::typeForObject($o)) !== null && NuRecord::column($cols, $oid) === null) $w[] = t('builder_draft_warn_column', $oid, (string)$f['sfo_table']);
		}
		$redir = trim((string)($f['sfo_browse_redirect_form_id'] ?? ''));
		if (!$formExists($redir)) $add($redir !== trim((string)($lf['sfo_browse_redirect_form_id'] ?? '')), t('builder_draft_err_ref', $code, $redir));
		$livePhp = [];
		foreach ($live['php'] ?? [] as $lp) $livePhp[(string)($lp['zzzzsys_php_id'] ?? '')] = (string)($lp['sph_php'] ?? '');
		foreach ($snap['php'] ?? [] as $p) {
			try { token_get_all('<?php ' . (string)($p['sph_php'] ?? ''), TOKEN_PARSE); }
			catch (Throwable $x) { $add(($livePhp[(string)$p['zzzzsys_php_id']] ?? null) !== (string)($p['sph_php'] ?? ''), t('builder_draft_err_php', (string)$p['zzzzsys_php_id'], $x->getMessage())); }
		}
		if ($live && trim((string)($lf['sfo_browse_sql'] ?? '')) !== trim((string)($f['sfo_browse_sql'] ?? ''))) $w[] = t('builder_draft_warn_browse');
		return ['errors' => array_values(array_unique($e)), 'warnings' => array_values(array_unique($w))];
	}

	/** The highest published version of a form (history "published vN" and the drafts table). */
	public static function latestVersion(string $formId): int
	{
		$v = self::ready() ? (int)nu_db()->value('SELECT MAX(version) FROM ' . self::TABLE . ' WHERE form_id = ?', [$formId]) : 0;
		foreach (nu_db()->all("SELECT action FROM zzzzsys_nunext_form_history WHERE form_id = ? AND action LIKE 'published v%'", [$formId]) as $r) {
			if (preg_match('/^published v(\d+)/', (string)$r['action'], $m)) $v = max($v, (int)$m[1]);
		}
		return $v;
	}

	/**
	 * Publish: the draft becomes the live form. @return array{ok: bool, version?: int, conflict?: bool, changes?: array,
	 * errors?: list<string>, warnings?: list<string>}
	 */
	public static function publish(string $id, string $note, bool $force = false, bool $warningsOk = false, ?int $rev = null): array
	{
		$d = self::get($id);
		if (!$d || !in_array($d['status'], [self::OPEN, self::REVIEW], true)) throw new RuntimeException(t('builder_draft_not_open'));
		if (!self::canPublish()) throw new RuntimeException(t('err_forbidden'));
		if ($rev !== null && (int)$d['rev'] !== $rev) throw new NuDraftRevException(t('builder_draft_rev', (string)$d['updated_by']));   // somebody changed it since it was shown
		$note = trim($note);                                 // optional: empty = an automatic note with the number of changes, below
		$formId = (string)$d['form_id'];
		$live = NuFormSnapshot::capture($formId);
		if ($live === null) return ['ok' => false, 'errors' => [t('builder_draft_form_gone')]];
		$base = self::snapshotOf($d, 'base_snapshot');
		$snap = self::snapshotOf($d);
		// status: Maintenance is switched on the live form at once – a draft that did not change the status keeps the live one,
		// and a status changed only on the live form is no conflict
		$bs = $base['form']['sfo_status'] ?? null;
		if (isset($snap['form']) && ($snap['form']['sfo_status'] ?? null) === $bs) $snap['form']['sfo_status'] = $live['form']['sfo_status'] ?? null;
		$liveCmp = $live;
		if (isset($liveCmp['form']) && array_key_exists('sfo_status', $base['form'] ?? [])) $liveCmp['form']['sfo_status'] = $bs;
		$conflict = NuFormSnapshot::hash($liveCmp, $base) !== (string)$d['base_hash'];
		if ($conflict && !$force) return ['ok' => false, 'conflict' => true, 'changes' => NuFormSnapshot::diff($base, $live)];
		if ($note === '') {
			$n = (int)(NuFormSnapshot::diff($live, $snap)['counts']['total'] ?? 0);
			$note = t($n === 1 ? 'builder_draft_note_auto_1' : 'builder_draft_note_auto', $n);
		}
		$v = self::validate($formId, $snap, $live);
		if ($v['errors']) return ['ok' => false, 'errors' => $v['errors']];
		if ($v['warnings'] && !$warningsOk) return ['ok' => false, 'warnings' => $v['warnings']];
		// only the globeadmin renames or deletes tabs – also not through a draft
		if (empty(NuAuth::user()['globeadmin'])) {
			$tabs = [];
			foreach ($snap['tabs'] ?? [] as $t) $tabs[(string)$t['zzzzsys_tab_id']] = trim((string)$t['syt_title']);
			foreach ($live['tabs'] as $t) {
				$tid = (string)$t['zzzzsys_tab_id'];
				if (!array_key_exists($tid, $tabs) || $tabs[$tid] !== trim((string)$t['syt_title'])) return ['ok' => false, 'errors' => [t('builder_tabs_globeadmin')]];
			}
		}
		NuSchema::ensure();                                  // may change tables – not in the transaction
		try {
			// one step: the draft and the live form are the ones checked above, then form, history, version and the draft's status together
			$version = nu_db()->transaction(static function (NuDB $db) use ($id, $d, $formId, $live, $snap, $note): int {
				$f = $db->lockRow('zzzzsys_form', 'zzzzsys_form_id', $formId);            // one publication of a form after the other
				$now = $db->lockRow(self::TABLE, 'zzzzsys_nunext_form_draft_id', $id);
				if (!$f || !$now || !in_array($now['status'], [self::OPEN, self::REVIEW], true)) throw new RuntimeException(t('builder_draft_not_open'));
				if ((int)$now['rev'] !== (int)$d['rev'] || (string)$now['snapshot'] !== (string)$d['snapshot']
					|| NuFormSnapshot::hash(NuFormSnapshot::capture($formId) ?? [], $live) !== NuFormSnapshot::hash($live)) {
					throw new NuDraftRevException(t('builder_draft_rev', (string)$now['updated_by']));
				}
				$before = NuFormHistory::snapshot($formId, 'before publish');
				NuFormSnapshot::apply($db, $formId, $snap);
				NuFormMeta::forget($formId);
				$version = self::latestVersion($formId) + 1;
				NuFormHistory::snapshot($formId, 'published v' . $version . ' – ' . mb_substr($note, 0, 40));
				$db->update(self::TABLE, ['status' => self::PUBLISHED, 'note' => mb_substr($note, 0, 1000), 'published_at' => self::now(), 'published_by' => self::login(),
					'version' => $version, 'history_id' => $before, 'updated_at' => self::now(), 'updated_by' => self::login()], 'zzzzsys_nunext_form_draft_id', $id);
				return $version;
			});
		} catch (Throwable $e) {
			NuFormMeta::forget($formId);
			throw $e;
		}
		$code = (string)($snap['form']['sfo_code'] ?? '');
		NuLog::write($conflict ? 'form_draft_forced' : 'form_published', $code, $formId, ['draft' => $id, 'version' => $version, 'note' => mb_substr($note, 0, 200)]);
		self::forgetPreview($id);
		return ['ok' => true, 'version' => $version];
	}

	/** A form that was never published (status Draft, sfo_status 0): Publish = status Active and version 1. */
	public static function publishNewForm(string $formId): int
	{
		if (!self::canPublish()) throw new RuntimeException(t('err_forbidden'));
		$f = nu_db()->one('SELECT sfo_code, sfo_status FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$formId]) ?? throw new RuntimeException(t('form_err_not_found'));
		if ((string)$f['sfo_status'] !== '0') throw new RuntimeException(t('builder_draft_not_open'));
		nu_db()->update('zzzzsys_form', ['sfo_status' => '1'], 'zzzzsys_form_id', $formId);
		NuFormMeta::forget($formId);
		$version = self::latestVersion($formId) + 1;
		NuFormHistory::snapshot($formId, 'published v' . $version);
		NuLog::write('form_published', (string)$f['sfo_code'], $formId, ['version' => $version, 'new' => true]);
		return $version;
	}

	/**
	 * Live edits in the builder (and the label menu) while drafts are in use: a form never published may always be edited; "changes only
	 * through drafts" – only the globeadmin; an open draft – non-globeadmins are refused, the globeadmin after a confirmation ($liveOk).
	 * @return array{code: string, message: string}|null refusal, null = allowed
	 */
	public static function liveEditRefused(string $formId, bool $liveOk): ?array
	{
		if (!self::ready()) return null;
		if ((string)(nu_form($formId)['status'] ?? '') === '0') return null;
		$ga = !empty(NuAuth::user()['globeadmin']);
		$open = self::openFor($formId);
		if ($open) {
			if (!$ga) return ['code' => 'draft_open', 'message' => t('builder_draft_open', (string)$open['created_by'])];
			return $liveOk ? null : ['code' => 'draft_open_confirm', 'message' => t('builder_draft_live_confirm')];
		}
		if (NuSecurity::get('form_drafts_required') && !$ga) return ['code' => 'draft_required', 'message' => t('builder_draft_required')];
		return null;
	}

	/**
	 * Where a Save of the form's code side panels goes (label in their title) – the same rules as the builder API's form.save:
	 * draft = the draft shown in the preview · unpub = a form never published (changed directly) · open = live while a draft is open
	 * (the globeadmin confirms, others are refused) · need = "changes only through drafts" for non-globeadmins · live = the live form.
	 * @return array{mode: string, label: string, tip: string}
	 */
	public static function saveTarget(string $formId): array
	{
		$mk = static fn(string $m, string $label, string $tip): array => ['mode' => $m, 'label' => $label, 'tip' => $tip];
		$d = self::previewInfo($formId);
		if ($d) return $mk('draft', t('svt_draft', $d['rev']), t('svt_draft_tip'));
		if (!self::ready() || NuFormMeta::liveStatus($formId) === '0') {
			return self::ready() ? $mk('unpub', t('svt_unpub'), t('svt_unpub_tip')) : $mk('live', t('svt_live'), t('svt_live_tip'));
		}
		$ga = !empty(NuAuth::user()['globeadmin']);
		$open = self::openFor($formId);
		if ($open) return $mk('open', t('svt_open'), $ga ? t('svt_open_tip_ga', (string)$open['created_by']) : t('builder_draft_open', (string)$open['created_by']));
		if (NuSecurity::get('form_drafts_required') && !$ga) return $mk('need', t('svt_need'), t('builder_draft_required'));
		return $mk('live', t('svt_live'), t('svt_live_tip'));
	}

	// ---------------------------------------------------------------- preview session
	/** Starts the preview of a draft in this session (plus the open drafts of the same author for the forms it shows inside). */
	public static function startPreview(string $id): void
	{
		$d = self::get($id);
		if (!$d || !in_array($d['status'], [self::OPEN, self::REVIEW], true)) throw new RuntimeException(t('builder_draft_not_open'));
		if (!self::canPreview()) throw new RuntimeException(t('draft_preview_denied'));
		$s = $_SESSION[self::SESSION] ?? [];
		$drafts = is_array($s['drafts'] ?? null) && (int)($s['until'] ?? 0) > time() ? $s['drafts'] : [];
		$drafts[(string)$d['form_id']] = $id;
		foreach (self::snapshotOf($d)['objects'] ?? [] as $o) {
			foreach (['sob_subform_zzzzsys_form_id', 'sob_run_zzzzsys_form_id', 'sob_lookup_zzzzsys_form_id'] as $col) {
				$ref = trim((string)($o[$col] ?? ''));
				if ($ref === '' || isset($drafts[$ref])) continue;
				$rd = self::openFor($ref);
				if ($rd && (string)$rd['created_by'] === (string)$d['created_by']) $drafts[$ref] = (string)$rd['zzzzsys_nunext_form_draft_id'];
			}
		}
		$_SESSION[self::SESSION] = ['until' => time() + self::PREVIEW_TTL, 'drafts' => $drafts, 'saves_ok' => (array)($s['saves_ok'] ?? [])];
		self::$previewCache = [];
	}

	/** Ends the preview: of one form (its draft is shown no more, the others stay), or of all forms (no form id). */
	public static function stopPreview(string $formId = ''): void
	{
		$s = $_SESSION[self::SESSION] ?? null;
		if ($formId !== '' && is_array($s)) {
			unset($s['drafts'][$formId]);
			if (!empty($s['drafts'])) $_SESSION[self::SESSION] = $s; else unset($_SESSION[self::SESSION]);
		} else {
			unset($_SESSION[self::SESSION]);
		}
		self::$previewCache = [];
	}

	/**
	 * The forms this session previews (form id => draft row), the drafts that are still open – the banner, the top bar pill and the
	 * forms list use it.
	 * @return array<string, array<string, mixed>>
	 */
	public static function previewList(): array
	{
		if (!self::previewActive()) return [];
		$out = [];
		foreach (array_keys((array)($_SESSION[self::SESSION]['drafts'] ?? [])) as $fid) {
			$d = self::previewDraft((string)$fid);
			if ($d) $out[(string)$fid] = $d;
		}
		return $out;
	}

	/** The form id of the page being drawn (nu_layout_start option preview_form): the banner names that form. */
	public static string $pageForm = '';

	/** The menu of the previewed forms (banner and top bar pill): per form Open / Design / Stop preview, at the end Stop all. */
	private static function previewMenu(array $list, string $back): string
	{
		$designer = NuAcl::can(NuAcl::FORM_FORM, 'view');
		$stop = static fn(string $fid, string $label, string $cls, string $icon, string $tip): string =>
			'<form method="post" action="' . h(nu_url('draftpreview')) . '" class="d-inline">' . nu_csrf_field()
			. '<input type="hidden" name="f" value="' . h($fid) . '"><input type="hidden" name="back" value="' . h($back) . '">'
			. '<button type="submit" class="' . $cls . '" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-custom-class="nuTipWide" title="' . h($tip) . '"><i class="bi ' . $icon . ' me-1" aria-hidden="true"></i>' . h($label) . '</button></form>';
		$h = '<ul class="dropdown-menu dropdown-menu-end nuPvMenu">';
		foreach ($list as $fid => $d) {
			$info = self::info($d) ?? [];
			$desc = (string)(self::snapshotOf($d)['form']['sfo_description'] ?? $fid);
			$h .= '<li class="nuPvItem" data-form="' . h((string)$fid) . '"><div class="nuPvName">' . h($desc) . '</div>'
				. '<div class="nuPvMeta">' . h(t('draft_preview_changes', (string)($info['changes'] ?? 0), (string)$d['created_by'])) . '</div>'
				. '<div class="nuPvActs"><a class="btn btn-sm btn-outline-secondary nuPvOpen" href="' . h(nu_url('form', ['f' => $fid])) . '">'
				. '<i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>' . h(t('draft_preview_open')) . '</a>'
				. ($designer ? '<a class="btn btn-sm btn-outline-secondary nuPvDesign" href="' . h(nu_url('form', ['f' => $fid, 'design' => '1'])) . '">'
					. '<i class="bi bi-tools me-1" aria-hidden="true"></i>' . h(t('ds_mode')) . '</a>' : '')
				. $stop((string)$fid, t('draft_preview_stop'), 'btn btn-sm btn-outline-secondary nuPvStop', 'bi-eye-slash', t('draft_preview_leave_tip')) . '</div></li>';
		}
		$h .= '<li><hr class="dropdown-divider"></li><li class="px-2">' . $stop('', t('draft_preview_stop_all'), 'btn btn-sm btn-dark w-100 nuPvStopAll', 'bi-box-arrow-right',
			t('draft_preview_stop_all_tip')) . '</li></ul>';
		return $h;
	}

	/** The back address of a stop button: the page being shown (validated again when used). */
	private static function backUrl(): string
	{
		$q = (string)($_SERVER['QUERY_STRING'] ?? '');
		return 'index.php' . ($q !== '' ? '?' . $q : '');
	}

	/** Top bar: "Preview · n ▾" on pages that are not a previewed form – the forms list, other forms, tool pages. */
	public static function pill(): string
	{
		$list = self::previewList();
		if (!$list || isset($list[self::$pageForm])) return '';
		return '<div class="dropdown nuPvPillWrap"><button type="button" class="btn btn-sm nuPvPill" id="nuPvPill" data-bs-toggle="dropdown" aria-expanded="false"'
			. ' data-bs-popper-config=\'{"strategy":"fixed"}\' title="' . h(t('draft_preview_pill_tip')) . '">'
			. '<i class="bi bi-cone-striped me-1" aria-hidden="true"></i><span class="nuPvPillTxt">' . h(t('draft_preview_pill')) . '</span>'
			. ' <span class="badge nuPvPillN ms-1">' . count($list) . '</span></button>' . self::previewMenu($list, self::backUrl()) . '</div>';
	}

	private static function forgetPreview(string $draftId): void
	{
		$s = $_SESSION[self::SESSION] ?? null;
		if (!is_array($s)) return;
		$s['drafts'] = array_filter((array)($s['drafts'] ?? []), static fn($v) => $v !== $draftId);
		if ($s['drafts']) $_SESSION[self::SESSION] = $s; else unset($_SESSION[self::SESSION]);
		self::$previewCache = [];
	}

	/** The draft previewed for a form in this session (row), null when none (expired, closed, no right). */
	public static function previewDraft(string $formId): ?array
	{
		$s = $_SESSION[self::SESSION] ?? null;
		if (!is_array($s) || (int)($s['until'] ?? 0) < time()) return null;
		$id = (string)(($s['drafts'] ?? [])[$formId] ?? '');
		if ($id === '' || !self::canPreview()) return null;
		$d = self::get($id);
		return $d && in_array($d['status'], [self::OPEN, self::REVIEW], true) ? $d : null;
	}

	/** The snapshot NuFormMeta::load() uses instead of live (cached per request). */
	public static function previewSnapshot(string $formId): ?array
	{
		if (!isset($_SESSION[self::SESSION]) || $formId === '') return null;
		if (!array_key_exists($formId, self::$previewCache)) {
			$d = self::previewDraft($formId);
			self::$previewCache[$formId] = $d ? self::snapshotOf($d) : null;
		}
		return self::$previewCache[$formId];
	}

	public static function previewActive(): bool
	{
		$s = $_SESSION[self::SESSION] ?? null;
		if (!is_array($s)) return false;
		if ((int)($s['until'] ?? 0) < time()) { unset($_SESSION[self::SESSION]); return false; }
		return (bool)($s['drafts'] ?? []);
	}

	/** Client data of the form page: the draft shown (label menu, iframe badge). */
	public static function previewInfo(string $formId): ?array
	{
		$d = self::previewDraft($formId);
		if (!$d) return null;
		return ['id' => (string)$d['zzzzsys_nunext_form_draft_id'], 'rev' => (int)$d['rev'], 'author' => (string)$d['created_by'], 'saves' => self::previewSaves($formId)];
	}

	/** Save / Delete in the preview: the draft allows it and the user confirmed it once in this session. */
	public static function previewSaves(string $formId): bool
	{
		$d = self::previewDraft($formId);
		if (!$d || (int)$d['preview_saves'] !== 1) return false;
		return !empty(($_SESSION[self::SESSION]['saves_ok'] ?? [])[(string)$d['zzzzsys_nunext_form_draft_id']]);
	}

	public static function confirmPreviewSaves(string $formId): void
	{
		$d = self::previewDraft($formId);
		if ($d && (int)$d['preview_saves'] === 1) $_SESSION[self::SESSION]['saves_ok'][(string)$d['zzzzsys_nunext_form_draft_id']] = true;
	}

	/**
	 * The yellow banner while the page shows a previewed form (bare pages / iframes: a small badge). It names the form of the page;
	 * other previewed forms are in its menu. Pages that are not a previewed form get the pill in the top bar instead (pill()).
	 */
	public static function banner(bool $bare): string
	{
		if (!self::previewActive()) return '';
		if ($bare) return '<div class="nuDraftBadge" role="status"><i class="bi bi-cone-striped me-1" aria-hidden="true"></i>' . h(t('draft_preview_badge')) . '</div>';
		$list = self::previewList();
		$formId = self::$pageForm;
		if (!isset($list[$formId])) return '';
		$d = $list[$formId];
		$info = self::info($d) ?? [];
		$desc = (string)(self::snapshotOf($d)['form']['sfo_description'] ?? $formId);
		$saves = self::previewSaves($formId) || (int)$d['preview_saves'] === 1;
		$more = count($list) > 1 ? '<div class="dropdown"><button type="button" class="btn btn-sm btn-outline-dark dropdown-toggle" id="nuPvMore" data-bs-toggle="dropdown"'
			. ' aria-expanded="false" data-bs-popper-config=\'{"strategy":"fixed"}\'>' . h(t('draft_preview_n', (string)count($list))) . '</button>'
			. self::previewMenu($list, self::backUrl()) . '</div>' : '';
		return '<div class="alert alert-warning rounded-0 border-0 border-bottom mb-0 py-2 nuDraftBanner" role="status" data-form="' . h($formId) . '">'
			. '<div class="container-fluid d-flex flex-wrap align-items-center gap-2">'
			. '<i class="bi bi-cone-striped" aria-hidden="true"></i><span class="me-auto"><strong>'
				. h(t('draft_preview_banner', $desc, (string)$d['created_by'], (string)($info['changes'] ?? 0))) . '</strong> '
			. h(t($saves ? 'draft_preview_saves_on' : 'draft_preview_saves_off')) . '</span>'
			. $more
			. (NuAcl::can(NuAcl::FORM_FORM, 'view') ? '<a class="btn btn-sm btn-outline-dark" href="' . h(nu_url('form', ['f' => $formId, 'design' => '1']))
				. '"><i class="bi bi-tools me-1" aria-hidden="true"></i>' . h(t('draft_preview_builder')) . '</a>' : '')
			. '<a class="btn btn-sm btn-dark" id="nuDraftLeave" title="' . h(t('draft_preview_leave_tip')) . '" href="'
				. h(nu_url('form', ['f' => $formId, 'draft' => 'off'])) . '"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>'
				. h(t('draft_preview_leave')) . '</a>'
			. '</div></div>';
	}
}

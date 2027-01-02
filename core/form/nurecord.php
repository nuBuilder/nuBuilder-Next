<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** Loading, saving and deleting form records incl. subform rows and BS/AS/BD/AD hooks. */
final class NuRecord
{
	private const QUIET = 'record:quiet';      // NuMemo: nothing was written since (afterCode)
	/** Object types whose value is written to the table column with the same name. */
	public const SAVED_TYPES = ['input', 'select', 'textarea', 'calc', 'lookup', 'editor'];

	public static function load(NuFormMeta $meta, string $id): ?array
	{
		if ($meta->table() === '' || $id === '' || $id === '-1') return null;
		$sql = 'SELECT * FROM ' . NuDB::ident($meta->table()) . ' WHERE ' . NuDB::ident($meta->primaryKey()) . ' = ?';
		return nu_db()->one($sql, [$id]);
	}

	/** Subform rows: the subform form's browse SQL (or its table) filtered by the foreign key. */
	public static function subformRows(array $sfObject, string $parentId): array
	{
		$sub = NuFormMeta::load((string)$sfObject['sob_subform_zzzzsys_form_id']);
		if (!$sub || $parentId === '' || $parentId === '-1') return [];
		$fk  = NuDB::ident(trim((string)$sfObject['sob_subform_foreign_key']));
		$sql = trim((string)$sub->form['sfo_browse_sql']);
		$table = trim((string)$sfObject['sob_subform_table']) ?: $sub->table();
		if ($sql === '') $sql = 'SELECT * FROM ' . NuDB::ident($table);
		$sql = NuHash::replace($sql, NuHash::forForm($sub, $parentId), NuHash::SQL);
		[$inner, $order] = NuBrowse::splitOrder($sql);
		$pk = NuDB::ident($sub->primaryKey());
		$by = NuDB::uniqueOrder(($order !== '' ? $order . ', ' : '') . $pk);          // no repeated item (SQL Server)
		try {
			return nu_db()->all("SELECT * FROM ($inner) nuT WHERE nuT.$fk = ? ORDER BY $by", [$parentId]);
		} catch (PDOException $e) {
			$rows = self::subformRowsForte($sub, $sql, $table, $fk, $parentId);
			if ($rows === null) throw $e;
			return $rows;
		}
	}

	/**
	 * The rows of a sub-form whose query cannot be read as a derived table (ORDER BY a column that is not selected, two columns of the
	 * same name …) – as nuBuilder Forte does: only FROM, WHERE and ORDER BY of the query give the ids, the rows come from the table.
	 */
	private static function subformRowsForte(NuFormMeta $sub, string $sql, string $table, string $fk, string $parentId): ?array
	{
		$p = NuBrowse::splitSelect($sql);
		if (!$p || $p['group'] !== '' || $p['having'] !== '') return null;
		$db = nu_db();
		$pk = NuDB::ident($sub->primaryKey());
		$where = $p['where'] !== '' ? ' AND (' . preg_replace('/^WHERE\b/i', '', $p['where']) . ')' : '';
		try {
			$ids = $db->all("SELECT $pk AS nu_id {$p['from']} WHERE ($fk = ?)$where" . ($p['order'] !== '' ? ' ORDER BY ' . $p['order'] : ''), [$parentId]);
			$rows = [];
			foreach (array_chunk(array_unique(array_map(static fn($r) => (string)$r['nu_id'], $ids)), 500) as $part) {
				$in = implode(',', array_fill(0, count($part), '?'));
				foreach ($db->all('SELECT t.*, t.' . $pk . ' AS nu_id FROM ' . NuDB::ident($table) . " t WHERE t.$pk IN ($in)", $part) as $r) {
					$key = strtolower((string)$r['nu_id']);
					unset($r['nu_id']);
					$rows[$key] = $r;
				}
			}
			$out = [];
			foreach ($ids as $r) if (isset($rows[strtolower((string)$r['nu_id'])])) $out[] = $rows[strtolower((string)$r['nu_id'])];
			return $out;
		} catch (PDOException $ig) {
			nu_ignored($ig, 'sub-form rows');
			return null;
		}
	}

	// ================================================================= nuBuilder's <table>_nulog

	/**
	 * The record log column of nuBuilder (core/nudata.php): <table>_nulog, JSON {"added": {"user", "time"}, "edited": {"user", "time"}}
	 * – user = user id (globeadmin: 'globeadmin'), time = Unix time; only the last edit. Never taken from the browser.
	 */
	public static function nulogColumn(array $columns, string $table): ?string
	{
		return self::column($columns, $table . '_nulog');
	}

	public static function nulogUser(): string
	{
		$u = NuAuth::user();
		return $u ? (string)$u['id'] : 'unknown';
	}

	/** JSON for a new record. */
	public static function nulogAdded(): string
	{
		return (string)json_encode(['added' => ['user' => self::nulogUser(), 'time' => time()]]);
	}

	/** JSON after an edit: keeps "added" (nuBuilder: {"user": "unknown", "time": 0} when the column was empty or no JSON object). */
	public static function nulogEdited(mixed $current): string
	{
		$d = json_decode((string)$current, true);
		if (!is_array($d) || array_is_list($d)) $d = ['added' => ['user' => 'unknown', 'time' => 0]];
		$d['edited'] = ['user' => self::nulogUser(), 'time' => time()];
		return (string)json_encode($d);
	}

	/**
	 * nuBuilder Forte writes "viewed" {user, time} into <table>_nulog each time a record is opened (core/nuform.php, getform) – the
	 * same here before the record is read; a column that is empty or no JSON object gets Forte's "added" {unknown, 0}.
	 * Not in demo mode; never stops the page.
	 */
	public static function nulogViewed(NuFormMeta $meta, string $recordId): void
	{
		if ($meta->table() === '' || $meta->primaryKey() === '' || $recordId === '' || $recordId === '-1' || NuDemo::active()) return;
		try {
			$db = nu_db();
			$columns = $db->columns($meta->table());
			$col = $columns ? self::nulogColumn($columns, $meta->table()) : null;
			$pk  = $columns ? self::column($columns, $meta->primaryKey()) : null;
			if ($col === null || $pk === null) return;
			$t = NuDB::ident($meta->table());
			$c = NuDB::ident($col);
			$k = NuDB::ident($pk);
			$row = $db->one("SELECT $c AS nl FROM $t WHERE $k = ?", [$recordId]);
			if ($row === null) return;
			$d = json_decode((string)($row['nl'] ?? ''), true);
			if (!is_array($d) || array_is_list($d)) $d = ['added' => ['user' => 'unknown', 'time' => 0]];
			$d['viewed'] = ['user' => self::nulogUser(), 'time' => time()];
			$db->run("UPDATE $t SET $c = ? WHERE $k = ?", [(string)json_encode($d), $recordId]);
		} catch (Throwable $e) {
			error_log('nuBuilder Next nulog viewed ' . $meta->code() . ': ' . $e->getMessage());
		}
	}

	/** "Added …" / "Edited …" of a record for the ⋮ menu (null: the table has no _nulog column or it is empty). */
	public static function nulogInfo(NuFormMeta $meta, string $recordId): ?array
	{
		if ($meta->table() === '' || $meta->primaryKey() === '' || $recordId === '' || $recordId === '-1') return null;
		$db = nu_db();
		$columns = $db->columns($meta->table());
		$col = $columns ? self::nulogColumn($columns, $meta->table()) : null;
		if ($col === null) return null;
		$v = $db->value('SELECT ' . NuDB::ident($col) . ' FROM ' . NuDB::ident($meta->table()) . ' WHERE ' . NuDB::ident($meta->primaryKey()) . ' = ?', [$recordId]);
		$d = json_decode((string)$v, true);
		if (!is_array($d)) return ['column' => $col, 'added' => null, 'edited' => null];
		$one = static function ($e): ?array {
			if (!is_array($e) || !isset($e['user'])) return null;
			$user = (string)$e['user'];
			$name = $user;
			if ($user !== '' && $user !== 'unknown' && $user !== 'globeadmin') {
				$name = NuAuth::userLabel($user) ?: $user;
			}
			$time = (int)($e['time'] ?? 0);
			return ['user' => $user, 'name' => $name, 'time' => $time, 'when' => $time > 0 ? date(nu_dfmt('d.m.Y H:i'), $time) : ''];
		};
		return ['column' => $col, 'added' => $one($d['added'] ?? null), 'edited' => $one($d['edited'] ?? null)];
	}

	// ================================================================= save

	/**
	 * @param array $p payload: record_id, values{}, edited[], subforms{ id: {rows: [{pk, values{}, edited[], deleted}]}}, props{}
	 */
	public static function save(NuFormMeta $meta, array $p): array
	{
		$db       = nu_db();
		$recordId = (string)($p['record_id'] ?? '-1');
		$isNew    = $recordId === '' || $recordId === '-1';
		$values   = is_array($p['values'] ?? null) ? $p['values'] : [];
		$edited   = array_flip(array_map('nu_scalar', is_array($p['edited'] ?? null) ? $p['edited'] : []));
		$props    = is_array($p['props'] ?? null) ? $p['props'] : [];
		$posted   = is_array($p['subforms'] ?? null) ? $p['subforms'] : [];

		if ($meta->table() === '' || $meta->primaryKey() === '') return self::fail(t('form_err_no_table'));
		$oldRow = $isNew ? [] : (self::load($meta, $recordId) ?? null);
		// as nuBuilder Forte: a record id that is not in the table – the form was opened empty under that id; the UPDATE of
		// the main record changes nothing, the sub-form rows are saved with this id as their foreign key
		$ghost = !$isNew && $oldRow === null;
		if ($ghost) $oldRow = [];
		if (!$isNew && !$ghost && !self::visible($meta, $recordId)) return self::fail(t('record_not_found'));

		$table   = NuDB::ident($meta->table());
		$pk      = NuDB::ident($meta->primaryKey());
		$columns = $db->columns($meta->table());
		if (!$columns) return self::fail(t('form_err_table_missing', $meta->table()));

		// concurrent edits: fields someone else changed since the form was opened – before Before Save runs
		$checkCc = !$isNew && !$ghost && empty($p['cc_force']) && is_array($p['cc'] ?? null);
		if ($checkCc && ($c = NuConflict::check($meta, $recordId, $p, false))) return ['ok' => false, 'conflict' => $c];

		// "only while it is as it was read" (REST API, If-Match): $p['row_hash'] = the record as the caller checked it
		$want = !$isNew && !$ghost && is_string($p['row_hash'] ?? null) ? $p['row_hash'] : null;
		if ($want !== null && NuConflict::rowHash($oldRow) !== $want) return ['ok' => false, 'conflict' => NuConflict::changed($meta, $recordId, $oldRow)];

		NuPhp::reset();
		NuPhp::$subforms = self::nuSubformObjects($meta, $posted);
		// fields of a new record left empty are not written, but they are hash variables ('') as in nuBuilder Forte
		$blank = $isNew && is_array($p['untouched'] ?? null) ? array_fill_keys(array_filter(array_map('strval', $p['untouched']), static fn($f) => preg_match('/^\w{1,100}$/', $f) === 1), '') : [];
		$hash = NuHash::forForm($meta, $isNew ? '-1' : $recordId, $values + $blank, $props);
		$formData = self::nuFormData($meta, $isNew ? '-1' : $recordId, $values, $edited);   // nuBuilder's #nuFORMdata#
		$hash['nuFORMdata'] = $formData;
		self::$accessHash = NuHash::forForm($meta, $isNew ? '-1' : $recordId, [], $props);   // access conditions: as when the form was drawn

		// --------------------------------------------------- validation (sob_all_validate)
		$errors = array_merge(self::validate($meta, $values, $posted, $isNew ? null : $recordId), self::badEmails($meta, $values, $edited, $posted));
		if ($errors) return ['ok' => false, 'errors' => $errors];

		// --------------------------------------------------- validation rules of the form (NuFormRules) – before Before Save
		if (NuFormRules::of($meta)) {
			$rv = [];
			foreach (array_keys(NuFormRules::fieldsOf($meta)) as $f) {
				if (array_key_exists($f, $values)) { $rv[$f] = $values[$f]; continue; }
				$c = self::column($oldRow, $f);
				$rv[$f] = $c !== null ? $oldRow[$c] : '';
			}
			$rr = NuFormRules::run($meta, $rv, $posted, is_array($p['rules_ok'] ?? null) ? $p['rules_ok'] : [], $hash);   // hash variables as in Before Save
			if ($rr['errors']) return ['ok' => false, 'errors' => $rr['errors']] + ($rr['warnings'] ? ['rules_warn' => $rr['warnings']] : []);
			if ($rr['warnings']) return ['ok' => false, 'rules_warn' => $rr['warnings']];
		}

		// --------------------------------------------------- before save
		if ($want !== null) NuMemo::put(self::QUIET, ['*'], true);              // gone with the first statement that writes
		// global hook nu_before_save, then the form's Before Save (as nuBuilder 4.9)
		// $nudata = nuBuilder Forte's variable of these hooks (nuEvalSafe($code, $nudata)) – the same objects as #nuFORMdata#
		if (!NuProcedure::hook('nu_before_save', $hash, ['nudata' => $formData])) return ['ok' => false] + self::hookResult();
		$plg = NuPlugin::emit('record.before_save', ['form' => $meta->code(), 'form_id' => $meta->id, 'table' => $meta->table(), 'record_id' => $isNew ? '' : $recordId,
			'new' => $isNew, 'values' => $values]);
		if ($plg !== null) return self::fail($plg);                 // a plugin refused the save
		if (!NuPhp::run($meta->php('BS'), $hash, 'Before Save', ['nudata' => $formData])) return ['ok' => false] + NuPhp::result();
		// as nuBuilder Forte: Before Save may insert the row of a record id that was not there yet (Forte's procedure form does so for
		// the event code <object id>_AB of a code button) – the UPDATE then writes the edited fields into it
		if ($ghost && ($made = self::load($meta, $recordId)) !== null) { $ghost = false; $oldRow = $made; }
		// the form was opened with a stored record that is gone now (somebody deleted it): nothing could be written, so the save must not look successful
		if ($ghost && !empty($p['stored'])) return self::fail(t('form_deleted_meanwhile'));
		// opened under an id without a record, on a form that saves nothing but this record: the page says so above the form
		if ($ghost && $edited && NuFormPage::savesOnlyRecord($meta)) return self::fail(t('form_no_such_record'));
		if ($want !== null) $want = self::afterCode($meta, $recordId, $want);
		$jsBefore = NuPhp::$js;
		$cbBefore = NuPhp::$callbackAt;
		self::applyFormData($formData, $values, $edited, $posted);   // nuSetNuDataValue() in Before Save changes what is saved

		$written = [];
		$audit = ['form_id' => $meta->id, 'form_code' => $meta->code(), 'source' => 'form', 'action' => $isNew && !empty($p['clone']) ? 'clone' : null];
		NuAudit::begin();                                         // audit trail: main record and sub-form rows share one change
		try {
		// clone: the source record, when the user may see it – for the fields he cannot write
		$cloneFrom = $isNew && !empty($p['clone']) ? trim((string)($p['clone_from'] ?? '')) : '';
		$cloneSrc = $cloneFrom !== '' && NuFieldAccess::rulesOfForm($meta->id) && self::visible($meta, $cloneFrom) ? self::load($meta, $cloneFrom) : null;
		$newId = $db->transaction(function (NuDB $db) use ($meta, $isNew, $ghost, $recordId, $values, $edited, $columns, $table, $pk, $posted, $oldRow, $audit, &$written, $checkCc, $p, $cloneSrc, $want) {
			if ($checkCc && ($c = NuConflict::check($meta, $recordId, $p, true))) throw new NuConflictFound($c);   // again, with the rows locked
			if ($want !== null) self::stillThere($meta, $recordId, $want);
			$row = self::rowOf($meta, $edited, $isNew, $columns, $cloneSrc, $values);

			$row = self::serverColumns($table, $columns, $row, $meta, $isNew);

			// nuBuilder's <table>_nulog: added on insert, edited when a field of the record itself is written – a save that only changed
			// sub-form rows leaves the main record's log as it was, as nuBuilder Forte (no UPDATE of an unedited row)
			$nl = self::nulogColumn($columns, $meta->table());
			if ($nl !== null) unset($row[$nl]);
			$written = $row;
			if ($nl !== null && !$ghost && ($isNew || $row !== [])) $row[$nl] = $isNew ? self::nulogAdded() : self::nulogEdited($db->value("SELECT $nl FROM $table WHERE $pk = ?", [$recordId]));

			if ($isNew) {
				$pkCol = self::column($columns, $meta->primaryKey());
				if ($pkCol !== null && !$columns[$pkCol]['auto']) $row = [$pkCol => nu_new_key($columns[$pkCol])] + $row;   // UUID for a 36-character key
				$db->insert($table, $row ?: [$pk => nu_new_key($pkCol !== null ? $columns[$pkCol] : null)]);
				$id = isset($row[$pkCol]) && !$columns[$pkCol]['auto'] ? (string)$row[$pkCol] : $db->lastInsertId();
				NuAudit::record('insert', $meta->table(), (string)$id, [], $written, array_filter($audit));
			} else {
				$id = $recordId;
				if ($row && !$ghost) $db->update($table, $row, $pk, $id);
				if (!$ghost) NuAudit::record('update', $meta->table(), (string)$id, $oldRow, $written, array_filter($audit));
			}

			foreach ($posted as $sfId => $sf) self::saveSubform($meta, (string)$sfId, is_array($sf) ? $sf : [], $id, $audit);
			// webhooks: queued in this transaction (gone again with a rollback), sent once the page has answered
			$whEvent = $isNew ? 'insert' : 'update';
			if (!$ghost && NuWebhook::of($meta->id, $whEvent)) NuWebhook::queue($meta->id, $meta->code(), $meta->table(), $whEvent, (string)$id, (array)$db->one("SELECT * FROM $table WHERE $pk = ?", [$id]), $isNew ? [] : (array)$oldRow);
			return $id;
		});
		} catch (NuConflictFound $cf) {
			return ['ok' => false, 'conflict' => $cf->conflict];
		} finally {
			NuAudit::end();
		}
		NuBrowse::forgetValues();                                   // list filter choices may have changed

		// --------------------------------------------------- after save
		NuPhp::$js = $jsBefore;
		NuPhp::$callbackAt = $cbBefore;
		$hash['RECORD_ID'] = $newId;
		if (isset($formData[0]->rows[0][0])) $formData[0]->rows[0][0] = (string)$newId;   // nuFORMdata of After Save: the saved record
		self::logChanges($meta, $oldRow, $written, $posted, $isNew, $newId);
		$hash[$meta->primaryKey()] = $newId;
		NuPhp::$openRecord = null;
		NuPhp::$stoppedAnswer = ['ok' => true, 'record_id' => $newId];     // code that stops with die(): the record is saved all the same
		NuPhp::run($meta->php('AS'), $hash, 'After Save', ['nudata' => $formData]);
		NuPhp::$stoppedAnswer = null;
		NuPlugin::emit('record.after_save', ['form' => $meta->code(), 'form_id' => $meta->id, 'table' => $meta->table(), 'record_id' => (string)$newId, 'new' => $isNew]);
		$open = NuPhp::$openRecord !== null && NuPhp::$openRecord !== (string)$newId ? ['open_id' => NuPhp::$openRecord] : [];   // nuReturnNewRecord()

		return ['ok' => true, 'record_id' => $newId] + $open + NuPhp::result();
	}

	/** The main record's columns to write: saved objects the user may write and changed; for new records autonumbers, for a clone the locked values of its source. */
	private static function rowOf(NuFormMeta $meta, array $edited, bool $isNew, array $columns, $cloneSrc, array $values): array
	{
		$row = [];
		foreach ($meta->objects as $o) {
			$f = (string)$o['sob_all_id'];
			// display objects: written only when edited (nuRefreshDisplayObject / nuSetValue) and their column exists – as nuBuilder Forte
			$display = $o['sob_all_type'] === 'display';
			if ($display && !isset($edited[$f])) continue;
			if (!$display && !in_array($o['sob_all_type'], self::SAVED_TYPES, true) || ($o['sob_input_type'] ?? '') === 'button' || NuRender::isUppy($o)) continue;   // Uppy: files go to the server folder
			if ($isNew && ($o['sob_input_type'] ?? '') === 'nuAutoNumber' && $o['sob_all_type'] === 'input'
				&& ($col = self::column($columns, $f)) !== null && ($n = NuAutoNumber::next((string)$o['zzzzsys_object_id'])) !== null) {
				$row[$col] = $n;                                   // nuBuilder: new records get the next number (nuAutoNumber / nuUpdateCounter)
				continue;
			}
			// a clone takes the locked values (protected, masked, withheld) of its source from the database, never from the browser
			if ($cloneSrc && $f !== $meta->primaryKey() && (string)$o['sob_all_cloneable'] !== '0' && in_array(NuFieldAccess::mode($o), ['prot', 'mask', 'wh'], true)) {
				if (($col = self::column($columns, $f)) !== null && ($sc = self::column($cloneSrc, $f)) !== null && $cloneSrc[$sc] !== null) $row[$col] = $cloneSrc[$sc];
				continue;
			}
			if (!array_key_exists($f, $values) || $f === $meta->primaryKey()) continue;
			if (!NuFieldAccess::writable($o, $isNew) && !(isset(self::$codeSet[''][$f]) && NuFieldAccess::writableByCode($o, $isNew))) {   // read only / hidden (protect_fields), field data access
				self::dropped($meta, $f);                        // … unless Before Save set it on the server
				continue;
			}
			$col = self::column($columns, $f);
			if ($col === null) continue;
			if (!$isNew && !isset($edited[$f])) continue;
			if ($isNew && !isset($edited[$f]) && self::untouchedEmpty($o, $values[$f])) continue;   // as nuBuilder: not written – column default / NULL
			$v = self::dbValue($values[$f], $columns[$col]);
			if ($isNew && $v === null) continue;                 // empty date/number on insert: keep the column default
			$row[$col] = $v;
		}
		return $row;
	}

	/** Columns the server sets on every save: "Updated on" of notes / code snippets and the audit columns of forms created with "audit" – never taken from the browser. */
	private static function serverColumns(string $table, array $columns, array $row, NuFormMeta $meta, bool $isNew): array
	{
		// nuBuilder notes / code snippets: "Updated on" follows every save (MySQL does it for cot_updated_on, MSSQL does not)
		$stamp = ['zzzzsys_note' => 'not_updated_on', 'zzzzsys_code_snippet' => 'cot_updated_on'][strtolower($table)] ?? null;
		if ($stamp !== null && ($c = self::column($columns, $stamp)) !== null) $row[$c] = self::dbValue(date('Y-m-d H:i:s'), $columns[$c]);

		// audit columns (forms created with "audit"): set by the server, never taken from the browser
		if (!empty($meta->settings()['audit'])) {
			$user = NuAuth::user();
			$now  = date('Y-m-d H:i:s');
			$who  = $user['globeadmin'] ? 'globeadmin' : $user['login'];
			$set  = $isNew ? ['created_at' => $now, 'created_by' => $who] : ['updated_at' => $now, 'updated_by' => $who];
			foreach (array_keys(NuDDL::AUDIT) as $a) if (($c = self::column($columns, $a)) !== null) unset($row[$c]);
			foreach ($set as $a => $v) if (($c = self::column($columns, $a)) !== null) $row[$c] = self::dbValue($v, $columns[$c]);
		}
		return $row;
	}

	/** The log entries record_inserted / record_updated of a save – only while the audit trail does not cover the table. */
	private static function logChanges(NuFormMeta $meta, array $oldRow, array $written, array $posted, bool $isNew, $newId): void
	{
		if (nu_cfg('nuConfigLogRecordChanges') && !(NuAudit::on() && NuAudit::audited($meta->table()))) {   // the audit trail replaces these log entries
			$changes = NuLog::diff($oldRow, $written);
			$subs = array_filter(array_map(static fn($sf) => count($sf['rows'] ?? []), $posted));
			if ($changes || $isNew || $subs) {
				NuLog::write($isNew ? 'record_inserted' : 'record_updated', $meta->code(), (string)$newId,
					array_filter(['table' => $meta->table(), 'fields' => $changes, 'subform_rows' => $subs ?: null]));
			}
		}
	}

	/**
	 * A field of a NEW record the user did not touch and that is empty (an unticked checkbox counts as empty): nuBuilder sends only
	 * edited fields (core/nudata.php – a field with a start value is marked edited), so such a column keeps its default / NULL.
	 */
	private static function untouchedEmpty(array $o, mixed $v): bool
	{
		$v = is_array($v) ? '' : trim((string)$v);
		return $v === '' || ($v === '0' && ($o['sob_input_type'] ?? '') === 'checkbox');
	}

	private static function saveSubform(NuFormMeta $meta, string $sfId, array $sf, string $parentId, array $audit = []): void
	{
		$o = $meta->byId[$sfId] ?? null;
		if (!$o || $o['sob_all_type'] !== 'subform') return;
		$sub = NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']);
		if (!$sub) return;

		$db      = nu_db();
		$tName   = trim((string)$o['sob_subform_table']) ?: $sub->table();
		$table   = NuDB::ident($tName);
		$columns = $db->columns($tName);
		$pkCol   = self::column($columns, $sub->primaryKey());
		$fkCol   = self::column($columns, trim((string)$o['sob_subform_foreign_key']));
		if ($pkCol === null || $fkCol === null) throw new RuntimeException("Subform $sfId: primary or foreign key column missing in $tName");
		$canAdd    = (string)$o['sob_subform_add'] !== '0';
		$canDelete = (string)$o['sob_subform_delete'] !== '0';
		$nl        = self::nulogColumn($columns, $tName);                    // nuBuilder's <table>_nulog of the sub-form table
		$ctx       = ['form_id' => $meta->id, 'form_code' => $meta->code(), 'source' => 'subform', 'parent_table' => $meta->table(), 'parent_id' => $parentId];
		$auditOn   = NuAudit::on() && NuAudit::audited($tName);
		$old       = static fn(string $id) => $auditOn ? ($db->one("SELECT * FROM $table WHERE $pkCol = ? AND $fkCol = ?", [$id, $parentId]) ?? []) : [];

		foreach (is_array($sf['rows'] ?? null) ? $sf['rows'] : [] as $rk => $r) {
			if (!is_array($r)) continue;
			$byCode  = self::$codeSet[$sfId][$rk] ?? [];         // fields Before Save set in this row
			$rowPk   = trim((string)($r['pk'] ?? ''));
			$deleted = !empty($r['deleted']);
			$vals    = is_array($r['values'] ?? null) ? $r['values'] : [];
			$ed      = array_flip(array_map('strval', is_array($r['edited'] ?? null) ? $r['edited'] : []));

			if ($deleted) {
				if ($rowPk !== '' && $canDelete) {
					$before = $old($rowPk);
					if ($db->run("DELETE FROM $table WHERE $pkCol = ? AND $fkCol = ?", [$rowPk, $parentId])->rowCount() && $before) NuAudit::record('delete', $tName, $rowPk, $before, [], $ctx);
				}
				continue;
			}

			$data = [];
			foreach ($sub->objects as $so) {
				$f = (string)$so['sob_all_id'];
				$display = $so['sob_all_type'] === 'display';   // display objects only when edited
				if (!$display && !in_array($so['sob_all_type'], self::SAVED_TYPES, true) || ($so['sob_input_type'] ?? '') === 'button' || NuRender::isUppy($so)) continue;   // Uppy: files go to the server folder
				if (!array_key_exists($f, $vals)) continue;
				if ($display && !isset($ed[$f])) continue;
				if (!NuFieldAccess::writable($so, $rowPk === '') && !(isset($byCode[$f]) && NuFieldAccess::writableByCode($so, $rowPk === ''))) { self::dropped($sub, $f); continue; }   // field data access per row
				$col = self::column($columns, $f);
				if ($col === null || $col === $pkCol || $col === $fkCol || $col === $nl) continue;
				if ($rowPk !== '' && !isset($ed[$f])) continue;
				if ($rowPk === '' && !isset($ed[$f]) && self::untouchedEmpty($so, $vals[$f])) continue;   // new row: as the main form
				$data[$col] = self::dbValue($vals[$f], $columns[$col]);
			}

			if ($rowPk === '') {
				if (!$canAdd || !array_filter($data, static fn($v) => $v !== null && $v !== '' && $v !== '0')) continue;   // blank new row
				foreach ($sub->objects as $so) {                       // nuAutoNumber columns of the subform
					if ($so['sob_all_type'] === 'input' && ($so['sob_input_type'] ?? '') === 'nuAutoNumber' && ($c = self::column($columns, (string)$so['sob_all_id'])) !== null
						&& $c !== $pkCol && $c !== $fkCol && ($n = NuAutoNumber::next((string)$so['zzzzsys_object_id'])) !== null) $data[$c] = $n;
				}
				$data[$fkCol] = $parentId;
				if ($nl !== null) $data[$nl] = self::nulogAdded();
				if (!$columns[$pkCol]['auto']) $data = [$pkCol => nu_new_key($columns[$pkCol])] + $data;
				$db->insert($table, $data);
				if ($auditOn) NuAudit::record('insert', $tName, (string)($columns[$pkCol]['auto'] ? $db->lastInsertId() : $data[$pkCol]), [], $data, $ctx);
			} elseif ($data) {
				$before = $old($rowPk);
				if ($nl !== null) $data[$nl] = self::nulogEdited($db->value("SELECT $nl FROM $table WHERE $pkCol = ? AND $fkCol = ?", [$rowPk, $parentId]));
				$set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($data)));
				$db->run("UPDATE $table SET $set WHERE $pkCol = ? AND $fkCol = ?", [...array_values($data), $rowPk, $parentId]);
				if ($before) NuAudit::record('update', $tName, $rowPk, $before, $data, $ctx);
			}
		}
	}

	// ================================================================= delete

	/** Answer when a global hook stopped: its errors, or its $error text. */
	private static function hookResult(): array
	{
		$r = NuPhp::result();
		if (!$r['errors'] && NuPhp::$error !== '') $r['errors'] = [['message' => NuPhp::$error, 'field' => '']];
		return $r;
	}

	public static function delete(NuFormMeta $meta, string $recordId, array $props = [], array $in = []): array
	{
		$row = self::load($meta, $recordId);
		if (!$row || !self::visible($meta, $recordId)) return self::fail(t('record_not_found'));
		if ($c = NuConflict::checkDelete($meta, $recordId, $in)) return ['ok' => false, 'conflict' => $c];   // changed since it was opened
		// the same again in the transaction, with the record locked: somebody may save it while Before Delete runs
		$want = is_string($in['row_hash'] ?? null) ? $in['row_hash'] : (is_string($in['cc_h'] ?? null) && $in['cc_h'] !== '' && empty($in['cc_force']) && NuConflict::enabled() ? NuConflict::rowHash($row) : null);
		if ($want !== null && NuConflict::rowHash($row) !== $want) return ['ok' => false, 'conflict' => NuConflict::changed($meta, $recordId, $row) + ['delete' => true]];

		$children = self::childTables($meta);
		// recycle bin: a copy of the record + sub-form rows. Too big for it: nothing happens (no code of the form either) before the user said so
		$recycle = NuRecycle::days($meta) > 0 && !NuDemo::active();
		$skip = $recycle && !empty($in['recycle_skip']);
		if ($recycle) NuSchema::ensure();                                      // no DDL inside the transaction
		if ($recycle && ($big = NuRecycle::tooBig($row, $children, $recordId)) !== null) {
			if (!$skip) return ['ok' => false, 'too_big' => $big];
			nu_time_limit(0);
		}

		NuPhp::reset();
		$hash = NuHash::forForm($meta, $recordId, $row, $props);
		if ($want !== null) NuMemo::put(self::QUIET, ['*'], true);              // gone with the first statement that writes
		if (!NuProcedure::hook('nu_before_delete', $hash)) return ['ok' => false] + self::hookResult();   // global hook
		if (!NuPhp::run($meta->php('BD'), $hash, 'Before Delete')) return ['ok' => false] + NuPhp::result();
		$plg = NuPlugin::emit('record.before_delete', ['form' => $meta->code(), 'form_id' => $meta->id, 'table' => $meta->table(), 'record_id' => $recordId, 'row' => $row]);
		if ($plg !== null) return self::fail($plg);                 // a plugin refused the delete
		if ($want !== null) $want = self::afterCode($meta, $recordId, $want);

		NuAudit::begin();
		$recycleId = null;
		$copy = $recycle && !$skip;
		try {
		nu_db()->transaction(function (NuDB $db) use ($meta, $recordId, &$row, $copy, $children, &$recycleId, $want) {
			$row = self::stillThere($meta, $recordId, $want) ?? $row;      // what is really deleted: audit trail, recycle bin and webhooks keep this
			$ctx = ['form_id' => $meta->id, 'form_code' => $meta->code(), 'source' => 'form'];
			$kept = [];
			foreach ($children as [$t, $fk, $spk]) {
				$audit = $spk !== null && NuAudit::on() && NuAudit::audited($t);
				if ($audit || $copy) {                 // audit trail / recycle bin: the sub-form rows go with the record
					$srs = $db->all('SELECT * FROM ' . NuDB::ident($t) . ' WHERE ' . NuDB::ident($fk) . ' = ?', [$recordId]);
					if ($copy) $kept[] = [$t, $fk, (string)($spk ?? ''), $srs];
					if ($audit) NuAudit::recordDeleted($t, $spk, $srs, ['source' => 'subform', 'parent_table' => $meta->table(), 'parent_id' => $recordId] + $ctx);
				}
				$db->run('DELETE FROM ' . NuDB::ident($t) . ' WHERE ' . NuDB::ident($fk) . ' = ?', [$recordId]);
			}
			if ($copy) $recycleId = NuRecycle::keep($meta, $recordId, $row, $kept);
			$db->delete(NuDB::ident($meta->table()), NuDB::ident($meta->primaryKey()), $recordId);
			NuAudit::record('delete', $meta->table(), $recordId, $row, [], $ctx);
			NuWebhook::queue($meta->id, $meta->code(), $meta->table(), 'delete', $recordId, $row);   // webhooks
		});
		} catch (NuConflictFound $cf) {
			return ['ok' => false, 'conflict' => $cf->conflict + ['delete' => true]];
		} catch (NuRecycleTooBig $tb) {                 // the exact copy, or rows added since it was measured
			return ['ok' => false, 'too_big' => $tb->answer];
		} finally {
			NuAudit::end();
		}
		NuBrowse::forgetValues();
		if ($skip) NuLog::write('recycle_too_big', $meta->code(), $recordId, ['table' => $meta->table()]);

		if (nu_cfg('nuConfigLogRecordChanges') && !(NuAudit::on() && NuAudit::audited($meta->table()))) {
			NuLog::write('record_deleted', $meta->code(), $recordId, ['table' => $meta->table(), 'fields' => NuLog::diff([], $row)]);
		}
		NuPhp::$stoppedAnswer = ['ok' => true];
		NuPhp::run($meta->php('AD'), $hash, 'After Delete');
		NuPhp::$stoppedAnswer = null;
		NuPlugin::emit('record.after_delete', ['form' => $meta->code(), 'form_id' => $meta->id, 'table' => $meta->table(), 'record_id' => $recordId]);
		return ['ok' => true] + ($recycleId !== null ? ['recycle' => $recycleId] : []) + NuPhp::result();
	}

	/**
	 * Tables whose rows are deleted with a record: the sub-forms with a link column. @return list<array{0: string, 1: string, 2: ?string}> [table, link
	 * column, primary key column]
	 */
	private static function childTables(NuFormMeta $meta): array
	{
		$out = [];
		foreach ($meta->objects as $o) {
			if ($o['sob_all_type'] !== 'subform') continue;
			$sub = NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']);
			$t   = trim((string)$o['sob_subform_table']) ?: ($sub?->table() ?? '');
			$fk  = trim((string)$o['sob_subform_foreign_key']);
			if ($t === '' || $fk === '') continue;
			$cols = nu_db()->columns($t);
			if (self::column($cols, $fk) === null) continue;
			$k = strtolower($t . '|' . $fk);                        // two sub-forms on the same rows: once
			$pk = $sub ? self::column($cols, $sub->primaryKey()) : null;
			$out[$k] = [$t, $fk, $out[$k][2] ?? $pk];
		}
		return array_values($out);
	}

	/**
	 * The record's hash after the form's own code ran: a change of that code is not somebody else's. Code that wrote nothing (only checks
	 * something) leaves it as it was – what was changed while it ran is then somebody else's work and found by stillThere().
	 */
	private static function afterCode(NuFormMeta $meta, string $recordId, string $want): string
	{
		if (NuMemo::has(self::QUIET)) return $want;
		$row = self::load($meta, $recordId);
		return $row === null ? $want : NuConflict::rowHash($row);
	}

	/** Inside the transaction: the record, locked – a conflict when it is not as expected any more. null: it is gone and nobody expects it. */
	private static function stillThere(NuFormMeta $meta, string $recordId, ?string $want): ?array
	{
		$row = nu_db()->lockRow($meta->table(), $meta->primaryKey(), $recordId);
		if ($want !== null && ($row === null || NuConflict::rowHash($row) !== $want)) throw new NuConflictFound(NuConflict::changed($meta, $recordId, $row));
		return $row;
	}

	// ================================================================= helpers

	/** Column name as stored in the table for a (case-insensitive) field id, or null. */
	public static function column(array $columns, string $field): ?string
	{
		if ($field === '') return null;
		if (isset($columns[$field])) return $field;
		foreach (array_keys($columns) as $c) if (strcasecmp((string)$c, $field) === 0) return (string)$c;   // a column named "1" is an int key
		return null;
	}

	private static function dbValue(mixed $v, array $col): mixed
	{
		if (is_array($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
		$v = $v === null ? null : (string)$v;
		if (($v === null || trim($v) === '') && ($col['numeric'] || $col['temporal'])) return null;
		if ($v !== null && $col['temporal'] && nu_db()->type === 'sqlsrv') $v = str_replace(' ', 'T', trim($v));
		return $v;
	}

	private static function fail(string $msg): array
	{
		return ['ok' => false, 'errors' => [['message' => $msg, 'field' => '']]];
	}

	/**
	 * Fields of the input type E-mail that were edited and hold no address (one or several, separated by commas or semicolons; also
	 * "Name <address>"). Only edited fields: an old value does not stop a save of something else. Off per form: sfo_json nunext.email_check false.
	 */
	private static function badEmails(NuFormMeta $meta, array $values, array $edited, array $posted): array
	{
		$fields = static fn(NuFormMeta $m) => array_filter($m->objects, static fn($o) => $o['sob_all_type'] === 'input' && ($o['sob_input_type'] ?? '') === 'email'
			&& !self::hiddenFor($o));
		$errors = [];
		if (($meta->settings()['email_check'] ?? null) !== false) {
			foreach ($fields($meta) as $o) {
				$f = (string)$o['sob_all_id'];
				if (isset($edited[$f]) && is_string($values[$f] ?? null) && !self::emailOk($values[$f])) {
					$errors[] = ['message' => t('form_err_email', self::label($o)), 'field' => $f];
				}
			}
		}
		foreach ($posted as $sfId => $sf) {
			$o = $meta->byId[(string)$sfId] ?? null;
			$sub = $o ? NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']) : null;
			if (!$sub || !is_array($sf) || ($sub->settings()['email_check'] ?? null) === false) continue;
			foreach ($fields($sub) as $so) {
				$f = (string)$so['sob_all_id'];
				foreach ($sf['rows'] ?? [] as $i => $r) {
					if (!empty($r['deleted']) || !in_array($f, (array)($r['edited'] ?? []), true) || !is_string($r['values'][$f] ?? null) || self::emailOk($r['values'][$f])) continue;
					$errors[] = ['message' => t('form_err_email_row', self::label($so), $i + 1), 'field' => $sfId . sprintf('%03d', $i) . $f];
				}
			}
		}
		return $errors;
	}

	/** Empty, or one or several e-mail addresses. */
	public static function emailOk(string $v): bool
	{
		foreach (preg_split('/[,;]/', $v) ?: [] as $a) {
			$a = trim($a);
			if ($a !== '' && preg_match('/<([^<>]*)>$/', $a, $m)) $a = trim($m[1]);
			if ($a !== '' && !preg_match('/^[^\s@<>"]+@(?:localhost|[^\s@<>"._-][^\s@<>"]*\.[^\s@<>".]{2,})$/u', $a)) return false;
		}
		return true;
	}

	/** sob_all_validate: 1 = no blanks, 2 = no duplicates, 3 = both. */
	private static function validate(NuFormMeta $meta, array $values, array $posted, ?string $recordId): array
	{
		$errors = [];
		$db     = nu_db();
		$columns = $db->columns($meta->table());
		foreach ($meta->objects as $o) {
			$v = (string)$o['sob_all_validate'];
			if (!in_array($v, ['1', '2', '3'], true) || !in_array($o['sob_all_type'], self::SAVED_TYPES, true) || NuRender::isUppy($o)) continue;
			if (($o['sob_input_type'] ?? '') === 'button') continue;   // a button holds no value – nuBuilder Forte never validates it
			if (self::hiddenFor($o) || !NuFieldAccess::writable($o, $recordId === null)) continue;   // what the user cannot write is not checked from the post
			$f = (string)$o['sob_all_id'];
			$label = self::label($o);
			$val = $values[$f] ?? '';
			$val = is_array($val) ? implode(',', array_map('nu_scalar', $val)) : trim((string)$val);
			if (($v === '1' || $v === '3') && $val === '') {
				$errors[] = ['message' => t('form_err_blank', $label), 'field' => $f];
			}
			if (($v === '2' || $v === '3') && $val !== '' && ($col = self::column($columns, $f)) !== null) {
				$sql = 'SELECT COUNT(*) FROM ' . NuDB::ident($meta->table()) . " WHERE $col = ?" . ($recordId !== null ? ' AND ' . NuDB::ident($meta->primaryKey()) . ' <> ?' : '');
				if ((int)$db->value($sql, $recordId !== null ? [$val, $recordId] : [$val])) $errors[] = ['message' => t('form_err_duplicate', $label), 'field' => $f];
			}
		}

		// text masks that must be complete
		foreach ($meta->objects as $o) {
			$fmt = self::maskOf($o);
			if ($fmt === '' || self::hiddenFor($o) || !NuFieldAccess::writable($o, $recordId === null)) continue;
			$val = $values[(string)$o['sob_all_id']] ?? '';
			if (is_string($val) && !NuFormat::maskComplete(trim($val), $fmt)) $errors[] = ['message' => t('fmt_err_incomplete', self::label($o)), 'field' => (string)$o['sob_all_id']];
		}

		foreach ($posted as $sfId => $sf) {
			$o   = $meta->byId[(string)$sfId] ?? null;
			$sub = $o ? NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']) : null;
			if (!$sub || !is_array($sf)) continue;
			foreach ($sub->objects as $so) {
				if (($fmt = self::maskOf($so)) !== '' && !self::hiddenFor($so)) {
					foreach ($sf['rows'] ?? [] as $i => $r) {
						if (!empty($r['deleted']) || (($r['pk'] ?? '') === '' && empty($r['edited']))) continue;
						$val = trim((string)($r['values'][(string)$so['sob_all_id']] ?? ''));
						if (!NuFormat::maskComplete($val, $fmt)) $errors[] = ['message' => t('fmt_err_incomplete_row', self::label($so), $i + 1), 'field' => $sfId . sprintf('%03d', $i) . $so['sob_all_id']];
					}
				}
				$v = (string)$so['sob_all_validate'];
				if (!in_array($v, ['1', '2', '3'], true) || self::hiddenFor($so)) continue;
				$f = (string)$so['sob_all_id'];
				$seen = [];
				foreach ($sf['rows'] ?? [] as $i => $r) {
					if (!empty($r['deleted']) || (($r['pk'] ?? '') === '' && empty($r['edited']))) continue;   // ignore the blank add-row
					$val = trim((string)($r['values'][$f] ?? ''));
					if (($v === '1' || $v === '3') && $val === '') {
						$errors[] = ['message' => t('form_err_blank_row', self::label($so), $i + 1), 'field' => $sfId . sprintf('%03d', $i) . $f];
					}
					if (($v === '2' || $v === '3') && $val !== '') {
						if (isset($seen[$val])) $errors[] = ['message' => t('form_err_duplicate_row', self::label($so), $i + 1), 'field' => $sfId . sprintf('%03d', $i) . $f];
						$seen[$val] = true;
					}
				}
			}
		}
		return $errors;
	}

	/** Text mask of an input ('' when none). */
	private static function maskOf(array $o): string
	{
		$f = trim((string)($o['sob_input_format'] ?? ''));
		return $o['sob_all_type'] === 'input' && str_starts_with($f, 'T|') && in_array((string)$o['sob_input_type'], ['text', 'tel', 'search', ''], true) ? $f : '';
	}

	/**
	 * Admin tools → Security check, "Do not save read-only and hidden fields" (off by default – nuBuilder saves what the browser
	 * sends, and JavaScript that fills such fields relies on it): sob_all_access 1 (read only), 2 (hidden), 3 (hidden for users),
	 * 4 (hidden for users, read only for the globeadmin).
	 */
	public static function protectedField(array $o): bool
	{
		static $on = null;
		$on ??= (bool)NuSecurity::get('protect_fields');
		$a = self::accessOf($o);
		$closed = $a === '1' || $a === '2' || $a === '4' || ($a === '3' && !NuAuth::user()['globeadmin']);
		// an access condition (access 9) is enforced always: what it hides or makes read only is never taken from the browser
		if ((string)$o['sob_all_access'] === '9') return $closed;
		return $on && $closed;
	}

	/**
	 * nuBuilder's access condition (nuGetObjectAccess() in nuBuilder's core/nuform.php): an object with access 9 runs
	 * sob_all_access_condition (SQL with the form's hash variables); the first value of the single row is its access – 0 editable,
	 * 1 read only, 2 hidden, 3 hidden for users, 4 hidden for users + read only for the globeadmin. No row or several rows = 0, as
	 * nuBuilder. An error hides the object (nuBuilder would show it) – a broken condition must not open a protected field.
	 * $accessHash: the hash of the form being drawn or saved (set by NuRender / save); one query per object and record.
	 */
	public static array $accessHash = [];
	/** Fields Before Save set on the server: ['' => [field => true], sub-form id => [row key => [field => true]]] (applyFormData). */
	private static array $codeSet = [];
	private static array $accessCache = [];

	public static function accessOf(array $o): string
	{
		$a = (string)($o['sob_all_access'] ?? '0');
		if ($a !== '9') return $a;
		$cond = trim((string)($o['sob_all_access_condition'] ?? ''));
		if ($cond === '') return '0';
		$hash = self::$accessHash ?: NuHash::plain();
		$key = (string)($o['zzzzsys_object_id'] ?? '') . "\x1f" . (string)($hash['RECORD_ID'] ?? '') . "\x1f" . hash('sha256', $cond);
		if (isset(self::$accessCache[$key])) return self::$accessCache[$key];
		try {
			$sql = NuHash::sql($cond, $hash);                  // bound with $nuDevSelectQueryRunParameterised
			$rows = nu_db()->readOnly(static fn() => nu_db()->all($sql));
			$v = count($rows) === 1 ? (string)(array_values($rows[0])[0] ?? '0') : '0';
			$v = in_array($v, ['0', '1', '2', '3', '4'], true) ? $v : '0';
		} catch (Throwable $e) {
			error_log('nuBuilder Next access condition of ' . ($o['sob_all_id'] ?? '?') . ': ' . $e->getMessage());
			$v = '2';
		}
		return self::$accessCache[$key] = $v;
	}

	/**
	 * Before Edit (and the global hook nu_before_edit) lets the user open the stored record: false when it ends with nuDisplayError().
	 * For pages that show a record outside its form; the globeadmin always may.
	 */
	public static function openable(NuFormMeta $meta, string $recordId): bool
	{
		if (NuAuth::user()['globeadmin'] && empty(NuAuth::user()['demo'])) return true;
		$row = self::load($meta, $recordId);
		if ($row === null) return true;
		$hash = NuHash::forForm($meta, $recordId, $row, []);
		return (bool)NuPhp::isolated(static fn() => NuProcedure::hook('nu_before_edit', $hash) && NuPhp::run($meta->php('BE'), $hash, 'Before Edit'))['result'];
	}

	/**
	 * A database refused a value because of its size: a text for the user with the field's label, null for other errors.
	 * @return array{message: string, field: string}|null
	 */
	public static function sizeError(Throwable $e, NuFormMeta $meta): ?array
	{
		$state = $e instanceof PDOException ? (string)($e->errorInfo[0] ?? $e->getCode()) : '';
		if ($state !== '22001' && $state !== '22003') return null;
		$range = $state === '22003';
		if (!preg_match("/column '([^']+)'/i", $e->getMessage(), $m)) return ['message' => t('form_err_value_size'), 'field' => ''];
		$column = $m[1];
		$metas = [$meta];
		foreach ($meta->objects as $o) {
			if ($o['sob_all_type'] === 'subform' && ($s = NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']))) $metas[] = $s;
		}
		foreach ($metas as $x) {
			foreach ($x->objects as $o) {
				if (strcasecmp((string)$o['sob_all_id'], $column) !== 0) continue;
				$label = trim(strip_tags((string)($o['sob_all_label'] ?? ''))) ?: $column;
				$length = (int)(nu_db()->columns($x->table())[strtolower($column)]['length'] ?? 0);
				return ['message' => $range ? t('form_err_value_range', $label) : ($length > 0 ? t('form_err_value_long', $label, $length) : t('form_err_value_size')),
					'field' => $x === $meta ? (string)$o['sob_all_id'] : ''];
			}
		}
		return ['message' => t($range ? 'form_err_value_range' : 'form_err_value_size', $column), 'field' => ''];
	}

	/**
	 * Admin tools → Security check, "Records only through the form's list": the record must be found through the form's browse SQL
	 * (with the user's hash variables) – a user cannot open, save or delete a record his list does not show. Off by default
	 * (nuBuilder has no such check). Forms without browse SQL, and browse SQL that fails here (e.g. it needs a temporary table of
	 * Before Browse), are not checked. $always: checked without the setting – for what only a row of the list can ask for (row details).
	 */
	public static function visible(NuFormMeta $meta, string $recordId, bool $always = false): bool
	{
		if ($recordId === '' || $recordId === '-1' || (!$always && !NuSecurity::get('record_check'))) return true;
		if (NuAuth::user()['globeadmin'] && empty(NuAuth::user()['demo'])) return true;
		if (!$always && NuFormMeta::recordCheckOff((string)($meta->form['sfo_json'] ?? ''))) return true;   // the form's own setting
		if (self::recordAllowed($meta->id, $recordId)) return true;                              // nuNextRecordCheck(false) in Before Edit
		if (trim((string)$meta->form['sfo_browse_sql']) === '' || $meta->primaryKey() === '') return true;
		$hash = NuHash::forForm($meta, $recordId, [], []);                                       // carries #TABLE_ID# for a Before Browse temp table
		$pk   = $meta->primaryKey();
		$found = static function (array $h) use ($meta, $pk, $recordId): bool {
			[$inner] = NuBrowse::build(NuBrowse::innerSql($meta, $h), $pk, []);                  // the record as the list builds it
			return (bool)nu_db()->value('SELECT COUNT(*) FROM (' . $inner . ') nuT WHERE nuT.nu_pk = ?', [$recordId]);
		};
		try {
			return $found($hash);
		} catch (Throwable $first) {
			// the browse SQL may need a temporary table that Before Browse builds (#TABLE_ID#). Run the form's Before Browse the way
			// the list does – in an isolated scope, so a save in progress keeps its own PHP state – then check once more, instead of
			// opening the record because the first attempt threw (a form on such a list used to pass the check unchecked).
			try {
				$bb = (string)$meta->php('BB');
				if (trim($bb) === '') throw $first;                                              // no Before Browse: nothing to build
				NuPhp::isolated(static fn() => NuPhp::run($bb, $hash, 'Before Browse (record check)'));
				register_shutdown_function(static function () use ($hash): void {
					try { nu_db()->run('DROP TABLE IF EXISTS ' . $hash['TABLE_ID']); } catch (Throwable $ig) { nu_ignored($ig, 'temp table gone already'); }
				});
				return $found($hash);
			} catch (Throwable $second) {
				// the check cannot be evaluated: the record opens and the error is logged – or it stays closed (Security settings)
				error_log('nuBuilder Next record check ' . $meta->code() . ': ' . $second->getMessage());
				$strict = (bool)NuSecurity::get('record_check_strict');
				if (empty(self::$checkFailed[$meta->id])) {
					self::$checkFailed[$meta->id] = true;
					NuLog::write('record_check_failed', $meta->code(), $recordId, ['error' => mb_substr($second->getMessage(), 0, 500), 'opened' => !$strict]);
				}
				return !$strict;
			}
		}
	}

	/**
	 * nuNextRecordCheck(false) in Before Edit: this record of this form may be opened although the form's list does not show it –
	 * kept in the session (12 hours, at most 200 records) so its Save / Delete pass too. $formRecordCheck = what Before Edit set (null = not called).
	 */
	public static ?bool $formRecordCheck = null;
	/** @var array<string, true> forms whose record check failed in this request (logged once) */
	private static array $checkFailed = [];
	private const RC_KEY = NuSess::RECORD_OK, RC_HOURS = 12, RC_MAX = 200;

	public static function allowRecord(string $formId, string $recordId): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE) return;
		$a = is_array($_SESSION[self::RC_KEY] ?? null) ? $_SESSION[self::RC_KEY] : [];
		$a[$formId . '|' . $recordId] = time();
		if (count($a) > self::RC_MAX) { asort($a); $a = array_slice($a, -self::RC_MAX, null, true); }
		$_SESSION[self::RC_KEY] = $a;
	}

	public static function recordAllowed(string $formId, string $recordId): bool
	{
		$t = (int)($_SESSION[self::RC_KEY][$formId . '|' . $recordId] ?? 0);
		return $t > 0 && $t > time() - self::RC_HOURS * 3600;
	}

	/** Hidden for this user: nuBuilder's access 2 / 3 / 4, or field data access hide / withheld (NuFieldAccess). */
	public static function hiddenFor(array $o): bool
	{
		return NuFieldAccess::hidden($o);
	}

	/** false while the values come from the server itself (calendar: the whole stored record with a new start / end) – nobody tried to write a locked field. */
	public static bool $reportDropped = true;

	/** A posted value the user may not write was left out (once per field and request, in Debug results – nuBuilder JavaScript often fills such fields). */
	private static function dropped(NuFormMeta $meta, string $field): void
	{
		static $seen = [];
		if (!self::$reportDropped) return;
		$k = $meta->id . '.' . $field;
		if (isset($seen[$k]) || !NuFieldAccess::rulesOfForm($meta->id)) return;
		$seen[$k] = true;
		try { NuDebugLog::write('field access: ' . $meta->code() . '.' . $field . ' not saved (' . (NuAuth::user()['login'] ?? '') . ')', 'fieldaccess'); } catch (Throwable $ig) { nu_ignored($ig); }
	}

	private static function label(array $o): string
	{
		$l = trim(strip_tags((string)$o['sob_all_label']));
		return $l !== '' ? $l : (string)$o['sob_all_id'];
	}

	/**
	 * nuBuilder's nuFORMdata (nuform.js nuFORM.data()): the edit form ('nuBuilder4EditForm') and its sub-forms as objects with fields
	 * (ID first, nuDelete last), rows, edited, deleted – for nuGetNuDataValue() / nuSetNuDataValue() in Before / After Save.
	 * The objects are shared with the hash, so a change made through nuSetNuDataValue() is seen by applyFormData().
	 * @return list<stdClass>
	 */
	private static function nuFormData(NuFormMeta $meta, string $recordId, array $values, array $edited): array
	{
		// as nuBuilder Forte's nuFORM.data(): ID, nuDelete, then the fields (nuDelete was last)
		$fields = ['ID', 'nuDelete'];
		foreach ($meta->objects as $o) {
			if (in_array($o['sob_all_type'], self::SAVED_TYPES, true) && !NuRender::isUppy($o) && $o['sob_all_type'] !== 'subform') $fields[] = (string)$o['sob_all_id'];
		}
		$row = [$recordId, 0];
		$ed  = [0, 0];
		foreach (array_slice($fields, 2) as $f) { $row[] = isset($values[$f]) && is_scalar($values[$f]) ? (string)$values[$f] : ''; $ed[] = isset($edited[$f]) ? 1 : 0; }
		$out = [(object)['id' => 'nuBuilder4EditForm', 'foreign_key' => '', 'foreign_key_name' => '', 'primary_key' => $meta->primaryKey(),
			'object_id' => $meta->id, 'table' => $meta->table(), 'action' => 'save', 'fields' => $fields, 'rows' => [$row], 'edited' => [$ed], 'deleted' => [0]]];
		foreach (NuPhp::$subforms as $sf) {
			$sf['foreign_key_name'] = $sf['foreign_key'];
			$sf['foreign_key'] = $recordId;
			$sf['object_id'] = $sf['id'];
			$sf['action'] = 'save';
			$out[] = (object)$sf;
		}
		return $out;
	}

	/** Values the code changed in nuFORMdata go into the save (only changed cells and cells it marked edited). */
	private static function applyFormData(array $formData, array &$values, array &$edited, array &$posted): void
	{
		self::$codeSet = [];
		foreach ($formData as $d) {
			if (!$d instanceof stdClass || !is_array($d->fields ?? null) || !is_array($d->rows ?? null)) continue;
			$fields = array_values($d->fields);
			if ($d->id === 'nuBuilder4EditForm') {
				$row = (array)($d->rows[0] ?? []);
				$ed  = (array)($d->edited[0] ?? []);
				foreach ($fields as $i => $f) {
					if ($i === 0 || $f === 'nuDelete' || !array_key_exists($i, $row) || !is_scalar($row[$i]) && $row[$i] !== null) continue;
					$was = isset($values[$f]) && is_scalar($values[$f]) ? (string)$values[$f] : '';
					$set = isset(NuPhp::$codeSet['nuBuilder4EditForm'][0][$f]);
					if ((string)$row[$i] === $was && !$set && (empty($ed[$i]) || isset($edited[$f]))) continue;
					$values[$f] = (string)$row[$i];
					$edited[$f] = true;
					self::$codeSet[''][$f] = true;                  // set on the server: saved past read only / hidden
				}
				continue;
			}
			$sfId = (string)$d->id;
			if (!isset($posted[$sfId]['rows']) || !is_array($posted[$sfId]['rows'])) continue;
			foreach (array_values($posted[$sfId]['rows']) as $n => $r) {
				$key = array_keys($posted[$sfId]['rows'])[$n];
				$row = (array)($d->rows[$n] ?? []);
				$ed  = (array)($d->edited[$n] ?? []);
				foreach ($fields as $i => $f) {
					if ($i === 0 || $f === 'nuDelete' || !array_key_exists($i, $row) || !is_scalar($row[$i]) && $row[$i] !== null) continue;
					$was = isset($r['values'][$f]) && is_scalar($r['values'][$f]) ? (string)$r['values'][$f] : '';
					$set = isset(NuPhp::$codeSet[$sfId][$n][$f]);
					if ((string)$row[$i] === $was && empty($ed[$i]) && !$set) continue;
					if ((string)$row[$i] !== $was || $set) self::$codeSet[$sfId][$key][$f] = true;
					$posted[$sfId]['rows'][$key]['values'][$f] = (string)$row[$i];
					$list = (array)($posted[$sfId]['rows'][$key]['edited'] ?? []);
					if (!in_array($f, $list, true)) $list[] = $f;
					$posted[$sfId]['rows'][$key]['edited'] = $list;
				}
			}
		}
	}

	/** Posted subforms in nuBuilder's nuSubformObject() shape, for BS/AS hooks. */
	private static function nuSubformObjects(NuFormMeta $meta, array $posted): array
	{
		$out = [];
		foreach ($posted as $sfId => $sf) {
			$o   = $meta->byId[(string)$sfId] ?? null;
			$sub = $o ? NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']) : null;
			if (!$sub || !is_array($sf)) continue;
			$fields = ['ID'];
			foreach ($sub->objects as $so) if (in_array($so['sob_all_type'], self::SAVED_TYPES, true) && !NuRender::isUppy($so)) $fields[] = (string)$so['sob_all_id'];
			$fields[] = 'nuDelete';
			$rows = $deleted = $editedRows = [];
			foreach ($sf['rows'] ?? [] as $r) {
				$row = [(string)($r['pk'] ?? '') !== '' ? (string)$r['pk'] : '-1'];   // a new row's ID is -1, as nuBuilder Forte
				$ed  = [0];
				$edited = array_flip((array)($r['edited'] ?? []));
				foreach (array_slice($fields, 1, -1) as $f) { $row[] = $r['values'][$f] ?? ''; $ed[] = isset($edited[$f]) ? 1 : 0; }
				$row[] = !empty($r['deleted']) ? 1 : 0;
				$rows[] = $row;
				$deleted[] = !empty($r['deleted']) ? 1 : 0;
				$editedRows[] = $ed;
			}
			// nuBuilder Forte always sends the blank add row last (ID -1, deleted) when rows can be added – code such as
			// "for ($i = 0; $i < count($rows) - 1; $i++)" counts on it; the browser does not post an untouched blank row
			if ((string)($o['sob_subform_add'] ?? '') === '1') {
				$blank = ['-1'];
				foreach (array_slice($fields, 1, -1) as $f) {
					$so = null;
					foreach ($sub->objects as $x) if ((string)$x['sob_all_id'] === $f) { $so = $x; break; }
					$blank[] = $so && $so['sob_all_type'] === 'input' && (string)($so['sob_input_type'] ?? '') === 'checkbox' ? 0 : '';
				}
				$blank[] = 1;
				$rows[] = $blank;
				$deleted[] = 1;
				$editedRows[] = array_fill(0, count($fields) - 1, 0);
			}
			$out[(string)$sfId] = [
				'id' => (string)$sfId, 'foreign_key' => (string)$o['sob_subform_foreign_key'], 'primary_key' => $sub->primaryKey(),
				'table' => trim((string)$o['sob_subform_table']) ?: $sub->table(), 'fields' => $fields, 'rows' => $rows,
				'deleted' => $deleted, 'edited' => $editedRows,
			];
		}
		return $out;
	}
}

/** nuBuilder's nuAutoNumber input type: the next value of zzzzsys_object.sob_input_count ("1000" → "1001", "INV7" → "INV8"). */
final class NuAutoNumber
{
	/** Takes the next number (compare-and-set, safe against parallel saves); null when it could not be taken. */
	public static function next(string $objectId): ?string
	{
		$db = nu_db();
		for ($i = 0; $i < 20; $i++) {
			$cur = $db->one('SELECT sob_input_count FROM zzzzsys_object WHERE zzzzsys_object_id = ?', [$objectId]);
			if (!$cur) return null;
			$old    = (string)($cur['sob_input_count'] ?? '');
			$prefix = (string)preg_replace('/[0-9]+/', '', $old);
			$num    = (string)preg_replace('/[^0-9]/', '', $old);
			$new    = $prefix . ((int)($num === '' ? '0' : $num) + 1);
			$st = $old === ''
				? $db->run("UPDATE zzzzsys_object SET sob_input_count = ? WHERE zzzzsys_object_id = ? AND (sob_input_count IS NULL OR sob_input_count = '')", [$new, $objectId])
				: $db->run('UPDATE zzzzsys_object SET sob_input_count = ? WHERE zzzzsys_object_id = ? AND sob_input_count = ?', [$new, $objectId, $old]);
			if ($st->rowCount() === 1) return $new;
		}
		return null;
	}
}

/** A conflict found inside the save transaction (rolls it back). */
final class NuConflictFound extends RuntimeException
{
	public function __construct(public readonly array $conflict)
	{
		parent::__construct('conflict');
	}
}

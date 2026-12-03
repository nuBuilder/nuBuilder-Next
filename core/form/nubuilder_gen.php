<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * "New form" generator: form + tab + one object per column + browse columns.
 * The table is either an existing one (columns read from the database) or created here from the column grid.
 */
final class NuBuilderGen
{
	public static function create(array $in): string
	{
		$db    = nu_db();
		$type  = in_array($in['type'] ?? '', ['browseedit', 'browse', 'edit', 'launch', 'subform', 'page'], true) ? $in['type'] : 'browseedit';
		$code  = trim((string)($in['code'] ?? ''));
		$desc  = trim((string)($in['description'] ?? ''));
		$mode  = $type === 'launch' || $type === 'page' ? 'none' : (($in['table_mode'] ?? '') === 'new' ? 'new' : 'existing');
		$table = trim((string)($in['table'] ?? ''));
		$pk    = trim((string)($in['primary_key'] ?? ''));
		$audit = $mode === 'new' && !empty($in['audit']);
		$nulog = $mode === 'new' && !empty($in['nulog']);                       // nuBuilder's <table>_nulog

		if ($code === '' || $desc === '') NuBuilderApi::err(t('builder_err_code_desc'));
		if ((int)$db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = ?', [$code])) NuBuilderApi::err(t('builder_err_code_taken'));
		if ($type === 'page' && !NuPage::validCode($code)) NuBuilderApi::err(t('page_err_code', $code));     // the code is the folder name

		$fields = [];                                 // what to generate objects for
		if ($mode === 'existing') {
			if ($table === '' || !NuDDL::validName($table)) NuBuilderApi::err(t('builder_err_table_name'));
			$cols = $db->columns($table);
			if (!$cols) NuBuilderApi::err(t('form_err_table_missing', $table));
			if ($pk === '') foreach ($cols as $n => $c) { if ($c['auto']) { $pk = $n; break; } }
			if ($pk === '') $pk = (string)array_key_first($cols);
			if (NuRecord::column($cols, $pk) === null) NuBuilderApi::err(t('builder_err_pk'));
			if (!empty($in['generate'])) {
				$prefix = self::commonPrefix(array_keys($cols));
				$pick = is_array($in['pick'] ?? null) ? $in['pick'] : null;
				if ($pick === null) {
					foreach ($cols as $name => $c) {
						if ($name === $pk && $c['auto']) continue;
						$fields[] = self::fromColumn($name, $c, self::label($name, $prefix));
					}
				} else {
					// chosen columns: only these, in this order, own label, list column on / off – unknown names and doubles are skipped
					$seen = [];
					foreach ($pick as $p) {
						if (!is_array($p)) continue;
						$name = (string)($p['name'] ?? '');
						$real = NuRecord::column($cols, $name);
						if ($real === null || isset($seen[strtolower($real)])) continue;
						$seen[strtolower($real)] = true;
						$label = mb_substr(trim((string)($p['label'] ?? '')), 0, 100);
						$f = self::fromColumn($real, $cols[$real], $label !== '' ? $label : self::label($real, $prefix));
						$f['browse'] = !empty($p['browse']);
						$f['filter'] = !empty($p['browse']) && !empty($p['filter']);   // column filter of the list
						$f['pick'] = true;
						$fields[] = self::shown($f, $p);
					}
				}
			}
		} elseif ($mode === 'new') {
			$spec   = self::validateNewTable($table, $pk, is_array($in['columns'] ?? null) ? $in['columns'] : [], $audit, $nulog);
			$pk     = $spec['pk'];
			$prefix = self::commonPrefix(array_column($spec['columns'], 'name'));
			foreach ($spec['columns'] as $c) $fields[] = self::shown(self::fromSpec($c, $c['label'] !== '' ? $c['label'] : self::label($c['name'], $prefix)), $c);
			if ($audit) {
				foreach (array_keys(NuDDL::AUDIT) as $name) {
					$f = self::fromSpec(['name' => $name, 'type' => NuDDL::AUDIT[$name] === 'datetime' ? 'datetime' : 'text', 'length' => '50', 'required' => false], t('builder_audit_' . $name));
					$f['access'] = '1';
					$f['browse'] = false;
					$fields[] = $f;
				}
			}
			NuDDL::createTable($table, $pk, $spec['columns'], $audit, $nulog, ($in['pk_type'] ?? '') === 'uuid' ? 'uuid' : 'id');   // DDL commits implicitly on MySQL – keep it outside the transaction
		} else {
			$table = '';
			$pk    = '';
		}

		$formId   = nu_id();
		$layout   = in_array($in['layout'] ?? '', ['auto', 'grid'], true) ? $in['layout'] : null;
		$settings = array_filter(['layout' => $layout, 'audit' => $audit ?: null]);
		try {
			$db->transaction(static function (NuDB $db) use ($formId, $type, $code, $desc, $table, $pk, $fields, $settings) {
				$db->insert('zzzzsys_form', [
					'zzzzsys_form_id' => $formId, 'sfo_type' => $type, 'sfo_code' => $code, 'sfo_description' => $desc,
					// changes only through drafts: a new form starts as Draft – only designers open it until it is published
					'sfo_status' => NuSecurity::get('form_drafts_required') ? '0' : '1',
					'sfo_table' => $table ?: null, 'sfo_primary_key' => $pk ?: null, 'sfo_browse_rows_per_page' => 20,
					'sfo_browse_sql' => $table !== '' ? 'SELECT * FROM ' . $table : null,
					'sfo_breadcrumb_title' => '|' . $desc, 'sfo_json' => $settings ? json_encode(['nunext' => $settings]) : null,
				]);
				$tabId = nu_id();
				$db->insert('zzzzsys_tab', ['zzzzsys_tab_id' => $tabId, 'syt_zzzzsys_form_id' => $formId, 'syt_title' => 'Main', 'syt_order' => 10, 'syt_access' => '0']);

				$top = 20; $order = 10; $browse = 0;
				foreach ($fields as $f) {
					$db->insert('zzzzsys_object', [
						'zzzzsys_object_id' => nu_id(), 'sob_all_zzzzsys_form_id' => $formId, 'sob_all_table' => $table, 'sob_all_type' => $f['otype'],
						'sob_all_id' => $f['name'], 'sob_all_label' => $f['label'], 'sob_all_zzzzsys_tab_id' => $tabId, 'sob_all_order' => $order,
						'sob_all_top' => $top, 'sob_all_left' => 170, 'sob_all_width' => $f['w'], 'sob_all_height' => $f['h'], 'sob_all_cloneable' => $f['access'] === '1' ? '0' : '1',
						'sob_all_align' => $f['numeric'] && $f['itype'] !== 'checkbox' ? 'right' : 'left', 'sob_all_validate' => $f['validate'], 'sob_all_access' => $f['access'],
						'sob_input_type' => $f['otype'] === 'input' ? $f['itype'] : null, 'sob_input_format' => $f['fmt'],
					] + ($f['extra'] ?? []));
					$top += $f['h'] + 10; $order += 10;
					$inList = !empty($f['pick']) ? $f['browse'] : ($f['browse'] && $browse < 6 && $f['otype'] !== 'textarea');   // chosen columns: as ticked
					if ($inList && $type !== 'edit' && $type !== 'subform') {
						$db->insert('zzzzsys_browse', ['zzzzsys_browse_id' => nu_id(), 'sbr_zzzzsys_form_id' => $formId, 'sbr_title' => $f['label'],
							'sbr_display' => $f['name'], 'sbr_align' => $f['numeric'] ? 'r' : 'l', 'sbr_format' => $f['fmt'], 'sbr_order' => ($browse + 1) * 10, 'sbr_width' => min(250, max(80, $f['w'])),
							'sbr_json' => !empty($f['filter']) ? NuFormMeta::mergeNunextJson(null, ['filter' => true]) : null]);
						$browse++;
					}
				}
			});
		} catch (Throwable $e) {
			if ($mode === 'new') {
				try { NuDDL::dropTable($table); } catch (Throwable $ig) { nu_ignored($ig); }
			}
			throw $e;
		}
		if ($type === 'page') {                                             // settings row of a custom page; open mode from the dialogue
			$pm = (string)($in['page_open_mode'] ?? 'tab');
			NuPage::save($formId, ['open_mode' => in_array($pm, NuPage::MODES, true) ? $pm : 'tab'] + NuPage::defaults());
		}
		// after creating: a run button on nuBuilder Forte's User Home, access + start page tile for chosen access levels
		if ($type !== 'subform') {
			if (!empty($in['user_home']) && NuUserHome::addButton($formId, $desc, $type)) nu_flash('success', t('builder_userhome_done', $desc), true);
			$levels = self::grantLevels($formId, is_array($in['levels'] ?? null) ? $in['levels'] : []);
			if ($levels) NuHome::addFormTile($levels, $formId, $desc, (string)(NuAuth::currentRaw()['login'] ?? ''));
		}
		return $formId;
	}

	/**
	 * Design mode "New sub-form…": the form of type sub-form for a child table of the form $parentId, in one step. $in: mode existing |
	 * new, table, fk (the link column; existing table: proposed when empty, add_fk = add it when the table has none), columns (new table:
	 * [{name, type, label}]), description. The link column gets an index and no object (it is filled by the sub-form itself).
	 * @return array{form_id: string, fk: string, description: string}
	 */
	public static function createSubform(string $parentId, array $in): array
	{
		$db = nu_db();
		$meta = NuFormMeta::load($parentId);
		$pTable = (string)($meta->form['sfo_table'] ?? '');
		$pPk = (string)($meta->form['sfo_primary_key'] ?? '');
		if ($pTable === '' || $pPk === '') NuBuilderApi::err(t('ds_sfn_err_parent'));
		$new = ($in['mode'] ?? '') === 'new';
		$table = trim((string)($in['table'] ?? ''));
		if ($table === '' || !NuDDL::validName($table)) NuBuilderApi::err(t('builder_err_table_name'));
		$fk = trim((string)($in['fk'] ?? ''));
		if ($fk !== '' && !NuDDL::validName($fk)) NuBuilderApi::err(t('builder_err_column_name', $fk));
		$pkType = (int)(($db->columns($pTable)[NuRecord::column($db->columns($pTable), $pPk) ?? $pPk]['length'] ?? 0)) === 36 ? 'uuid' : 'id';
		$cfg = ['type' => 'subform', 'generate' => 1, 'layout' => null];
		if ($new) {
			$rows = is_array($in['columns'] ?? null) ? $in['columns'] : [];
			if ($fk === '') $fk = $pPk;
			foreach ($rows as $r) if (is_array($r) && strtolower(trim((string)($r['name'] ?? ''))) === strtolower($fk)) NuBuilderApi::err(t('builder_err_column_dup', $fk));
			$rows[] = ['name' => $fk, 'type' => $pkType, 'label' => ''];
			$cfg += ['table_mode' => 'new', 'table' => $table, 'primary_key' => $table . '_id', 'columns' => $rows];
		} else {
			if (!$db->tableExists($table)) NuBuilderApi::err(t('form_err_table_missing', $table));
			if (str_starts_with(strtolower($table), 'zzzzsys')) NuBuilderApi::err(t('builder_err_table_reserved'));
			if ($fk === '') $fk = NuBuilderApi::proposeFk($pTable, $pPk, $table);
			if ($fk === '' && !empty($in['add_fk'])) $fk = $pPk;
			if ($fk === '') NuBuilderApi::err(t('ds_sfn_err_fk'));
			$cols = $db->columns($table);
			if (NuRecord::column($cols, $fk) === null) {
				if (empty($in['add_fk'])) NuBuilderApi::err(t('builder_draft_err_fk_col', $table, $fk, $table));
				NuDDL::addColumn($table, $fk, $pkType);
			}
			$cfg += ['table_mode' => 'existing', 'table' => $table];
		}
		$desc = trim((string)($in['description'] ?? ''));
		if ($desc === '') $desc = (string)($meta->form['sfo_description'] ?? '') . ' – ' . $table;
		$base = substr(preg_replace('/[^a-z0-9_]/', '_', strtolower((string)($meta->form['sfo_code'] ?? 'form') . '_' . $table)), 0, 50);
		$code = $base;
		for ($i = 2; (int)$db->value('SELECT COUNT(*) FROM zzzzsys_form WHERE sfo_code = ?', [$code]); $i++) $code = $base . '_' . $i;
		$formId = self::create($cfg + ['code' => $code, 'description' => $desc]);
		$fkReal = NuRecord::column($db->columns($table), $fk) ?? $fk;
		// the link column: filled by the sub-form, never a column of its rows
		$db->run('DELETE FROM zzzzsys_object WHERE sob_all_zzzzsys_form_id = ? AND LOWER(sob_all_id) = ?', [$formId, strtolower($fkReal)]);
		try { NuDDL::ensureIndex($table, $fkReal); } catch (Throwable $ig) { nu_ignored($ig, 'index of the link column'); }
		NuFormMeta::forget($formId);
		NuLog::write('subform_created', 'zzzzsys_form', $formId, ['subform_of' => $parentId, 'table' => $table]);
		return ['form_id' => $formId, 'fk' => $fkReal, 'description' => $desc, 'code' => $code];
	}

	/**
	 * All rights on the new form for these access levels (rows of zzzzsys_access_form as the access level form writes them). Needs
	 * the right to change access levels; with "Only the globeadmin grants admin rights" not for a level the user holds himself.
	 * @return list<string> the levels that got the rights
	 */
	private static function grantLevels(string $formId, array $levels): array
	{
		if (!$levels || !NuAcl::can(NuAcl::FORM_ACCESS, 'save')) return [];
		$db = nu_db();
		$known = NuAcl::levelCodes();
		$out = [];
		foreach (array_unique(array_map('strval', $levels)) as $acc) {
			if (!isset($known[$acc]) || (NuSecurity::restricted() && NuUserAccess::holds($acc))) continue;
			if ((int)$db->value('SELECT COUNT(*) FROM zzzzsys_access_form WHERE slf_zzzzsys_access_id = ? AND slf_zzzzsys_form_id = ?', [$acc, $formId])) { $out[] = $acc; continue; }
			$row = ['zzzzsys_access_form_id' => nu_id(), 'slf_zzzzsys_access_id' => $acc, 'slf_zzzzsys_form_id' => $formId];
			foreach (NuAcl::RIGHTS as $col) $row[$col] = '1';
			$db->insert('zzzzsys_access_form', $row);
			NuLog::write('form_access_granted', 'zzzzsys_access', $acc, ['form' => $formId, 'access' => (string)$known[$acc]]);
			$out[] = $acc;
		}
		return $out;
	}

	/** Checks name, primary key and column grid of a new table. */
	private static function validateNewTable(string $table, string $pk, array $rows, bool $audit, bool $nulog = false): array
	{
		$db = nu_db();
		if ($table === '' || !NuDDL::validName($table)) NuBuilderApi::err(t('builder_err_table_name'));
		if (str_starts_with(strtolower($table), 'zzzzsys')) NuBuilderApi::err(t('builder_err_table_reserved'));
		if ($db->tableExists($table)) NuBuilderApi::err(t('builder_err_table_exists', $table));
		if ($pk === '') $pk = $table . '_id';
		if (!NuDDL::validName($pk)) NuBuilderApi::err(t('builder_err_column_name', $pk));

		$seen = [strtolower($pk) => true];
		if ($audit) foreach (array_keys(NuDDL::AUDIT) as $a) $seen[$a] = true;
		if ($nulog) $seen[strtolower($table . '_nulog')] = true;
		$columns = [];
		foreach ($rows as $r) {
			if (!is_array($r)) continue;
			$name = trim((string)($r['name'] ?? ''));
			if ($name === '') continue;
			if (!NuDDL::validName($name)) NuBuilderApi::err(t('builder_err_column_name', $name));
			if (isset($seen[strtolower($name)])) NuBuilderApi::err(t('builder_err_column_dup', $name));
			$seen[strtolower($name)] = true;
			$type = (string)($r['type'] ?? 'text');
			if (!in_array($type, NuDDL::TYPES, true)) NuBuilderApi::err(t('builder_err_column_type', $name));
			$length = trim((string)($r['length'] ?? ''));
			if ($length !== '' && !preg_match('/^\d{1,5}([,.]\d{1,2})?$/', $length)) NuBuilderApi::err(t('builder_err_column_length', $name));
			$columns[] = ['name' => $name, 'type' => $type, 'length' => $length, 'required' => !empty($r['required']), 'label' => trim((string)($r['label'] ?? '')),
				'shown' => (string)($r['shown'] ?? ''), 'options' => (string)($r['options'] ?? ''), 'lookup' => (string)($r['lookup'] ?? '')];
		}
		if (!$columns) NuBuilderApi::err(t('builder_err_no_columns'));
		return ['pk' => $pk, 'columns' => $columns];
	}

	private static function field(string $name, string $label, string $otype, ?string $itype, ?string $fmt, int $w, int $h, bool $numeric, bool $required = false): array
	{
		return ['name' => $name, 'label' => $label, 'otype' => $otype, 'itype' => $itype, 'fmt' => $fmt, 'w' => $w, 'h' => $h,
			'numeric' => $numeric, 'validate' => $required ? '1' : '0', 'access' => '0', 'browse' => true];
	}

	/** Object for a column of the new-table grid. */
	private static function fromSpec(array $c, string $label): array
	{
		$len = (int)$c['length'];
		$req = !empty($c['required']);
		return match ($c['type']) {
			'longtext'       => self::field($c['name'], $label, 'textarea', null, null, 400, 60, false, $req),
			'int', 'bigint'  => self::field($c['name'], $label, 'input', 'number', null, 100, 22, true, $req),
			'decimal'        => self::field($c['name'], $label, 'input', 'number', null, 120, 22, true, $req),
			'date'           => self::field($c['name'], $label, 'input', 'nuDate', 'D|dd.mm.yyyy', 110, 22, false, $req),
			'datetime'       => self::field($c['name'], $label, 'input', 'nuDate', 'D|dd.mm.yyyy hh:nn', 150, 22, false, $req),
			'time'           => self::field($c['name'], $label, 'input', 'time', null, 100, 22, false, $req),
			'bool'           => self::field($c['name'], $label, 'input', 'checkbox', null, 20, 20, false, false),
			default          => self::field($c['name'], $label, 'input', 'text', null, $len > 0 ? min(400, max(80, $len * 5)) : 250, 22, false, $req),
		};
	}

	public const SHOWN = ['text', 'textarea', 'editor', 'number', 'date', 'time', 'checkbox', 'select', 'multiselect', 'yesno', 'lookup'];

	/**
	 * "Shown as" of the wizard: another object type for a column – select / multiselect with their options, Yes / No as a select,
	 * a lookup on another form (its code and description = the first two columns of that form's list). '' = as made by default.
	 */
	public static function shown(array $f, array $in): array
	{
		$s = (string)($in['shown'] ?? '');
		if ($s === '' || !in_array($s, self::SHOWN, true)) return $f;
		$keep = ['name' => $f['name'], 'label' => $f['label'], 'validate' => $f['validate'], 'access' => $f['access'], 'browse' => $f['browse']]
			+ array_intersect_key($f, ['pick' => 1, 'filter' => 1]);
		$mk = static fn(string $otype, ?string $itype, ?string $fmt, int $w, int $h, bool $num, array $extra = []): array
			=> ['otype' => $otype, 'itype' => $itype, 'fmt' => $fmt, 'w' => $w, 'h' => $h, 'numeric' => $num, 'extra' => $extra] + $keep;
		switch ($s) {
			case 'text':     return $mk('input', 'text', null, 250, 22, false);
			case 'textarea': return $mk('textarea', null, null, 400, 60, false);
			case 'editor':   return $mk('editor', null, null, 400, 150, false);
			case 'number':   return $mk('input', 'number', null, 100, 22, true);
			case 'date':     return $f['itype'] === 'nuDate' ? $f : $mk('input', 'nuDate', 'D|dd.mm.yyyy', 110, 22, false);
			case 'time':     return $mk('input', 'time', null, 100, 22, false);
			case 'checkbox': return $mk('input', 'checkbox', null, 20, 20, false);
			case 'yesno':    return $mk('select', null, null, 120, 22, false, ['sob_select_sql' => '1|' . t('yes') . '|0|' . t('no'), 'sob_select_multiple' => '0']);
			case 'select':
			case 'multiselect':
				$opt = trim((string)($in['options'] ?? ''));
				if (mb_strlen($opt) > 4000) NuBuilderApi::err(t('builder_err_options_long', $f['name']));
				$multi = $s === 'multiselect';
				return $mk('select', null, null, 200, $multi ? 80 : 22, false, ['sob_select_sql' => $opt !== '' ? $opt : null, 'sob_select_multiple' => $multi ? '1' : '0']);
		}
		// lookup
		$form = (string)($in['lookup'] ?? '');
		$lf = $form !== '' ? nu_form($form) : null;
		if (!$lf || ($lf['table'] ?? '') === '') NuBuilderApi::err(t('builder_err_lookup_form', $f['name']));
		$cols = array_column(nu_db()->all('SELECT sbr_display FROM zzzzsys_browse WHERE sbr_zzzzsys_form_id = ? ORDER BY sbr_order', [$form]), 'sbr_display');
		$cols = array_values(array_filter(array_map('strval', $cols), static fn($c) => $c !== ''));
		$code = $cols[0] ?? (string)nu_db()->value('SELECT sfo_primary_key FROM zzzzsys_form WHERE zzzzsys_form_id = ?', [$form]);
		return $mk('lookup', null, null, 120, 22, false, ['sob_lookup_zzzzsys_form_id' => $form, 'sob_lookup_code' => $code,
			'sob_lookup_description' => $cols[1] ?? $code, 'sob_lookup_description_width' => 200]);
	}

	/** Object for a column of an existing table. */
	private static function fromColumn(string $name, array $c, string $label): array
	{
		$t = $c['type'];
		if (in_array($t, ['text', 'mediumtext', 'longtext', 'ntext'], true)) return self::field($name, $label, 'textarea', null, null, 400, 60, false);
		if (in_array($t, ['tinyint', 'bit', 'boolean'], true)) return self::field($name, $label, 'input', 'checkbox', null, 20, 20, false);
		if ($t === 'date') return self::field($name, $label, 'input', 'nuDate', 'D|dd.mm.yyyy', 110, 22, false);
		if (in_array($t, ['datetime', 'datetime2', 'timestamp', 'smalldatetime'], true)) return self::field($name, $label, 'input', 'nuDate', 'D|dd.mm.yyyy hh:nn', 150, 22, false);
		if ($c['numeric']) return self::field($name, $label, 'input', 'number', null, 100, 22, true);
		return self::field($name, $label, 'input', 'text', null, 250, 22, false);
	}

	/** The label each column gets when none is typed (wizard: placeholder of the column list). @return array<string, string> */
	public static function defaultLabels(array $names): array
	{
		$prefix = self::commonPrefix($names);
		$out = [];
		foreach ($names as $n) $out[(string)$n] = self::label((string)$n, $prefix);
		return $out;
	}

	/** "cus_" when most columns start with it. */
	private static function commonPrefix(array $names): string
	{
		$count = [];
		foreach ($names as $n) if (preg_match('/^([A-Za-z0-9]+_)/', $n, $m)) $count[$m[1]] = ($count[$m[1]] ?? 0) + 1;
		arsort($count);
		$best = (string)array_key_first($count);
		return $best !== '' && $count[$best] >= max(2, count($names) * 0.6) ? $best : '';
	}

	private static function label(string $name, string $prefix): string
	{
		if ($prefix !== '' && str_starts_with($name, $prefix) && strlen($name) > strlen($prefix)) $name = substr($name, strlen($prefix));
		return ucwords(str_replace('_', ' ', $name));
	}
}

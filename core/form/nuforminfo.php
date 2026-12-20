<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Form info for the globeadmin (layout "clean sheet, context first"): the (i) panel of a form – a head with the form's
 * description, code and type, a context line for the page it was opened from (the list: rows, page, search, sort; a record: its ID
 * and the last change; a new record), then only the rows that help on that page (record first on an edit page; no record and no
 * stored browse SQL on the list) and a footer with actions. Copy buttons sit at the end of each row (shown on hover / focus),
 * "Copy all" copies what is shown as "Label: value" lines (nuapp.js: data-nu-copy-text).
 */
final class NuFormInfo
{
	/** Form type shown by name with an icon (Copy all copies the name). */
	private const TYPE_ICON = ['browse' => 'bi-list-ul', 'browseedit' => 'bi-window', 'edit' => 'bi-pencil-square', 'launch' => 'bi-rocket-takeoff',
		'subform' => 'bi-table', 'page' => 'bi-file-earmark-code'];

	/**
	 * The rows of the form info: 'head' rows (description, code, type) go into the panel's head; the others into sections by 'group'.
	 * $ctx: 'title' = the breadcrumb title as shown (hash variables replaced).
	 * @return list<array{key: string, label: string, value: string, code: bool, long?: bool, edit?: string, group?: string, field?: string, head?: bool, sub?: string}>
	 */
	public static function rows(NuFormMeta $meta, string $mode, ?string $recordId, array $ctx = []): array
	{
		$f = $meta->form;
		$rows = [];
		$grp = 'head';
		$add = static function (string $key, string $value, bool $code = true) use (&$rows, &$grp): void {
			$rows[] = ['key' => $key, 'label' => t('fi_' . $key), 'value' => $value, 'code' => $code, 'group' => $grp, 'head' => in_array($key, ['description', 'code', 'type'], true)];
		};
		$add('description', $meta->description(), false);
		$add('code', $meta->code());
		if (NuDesign::allowed($meta) && $meta->type() !== 'page') {     // changed right in the panel: builder API form.save
			$rows[0]['field'] = 'sfo_description';
			$rows[1]['field'] = 'sfo_code';
		}
		$add('type', $meta->type());
		// an edit page: the record first – created / changed only where recorded, nothing for a new record (the context line says so)
		if ($mode === 'edit' && $meta->type() !== 'launch' && $recordId !== null && $recordId !== '' && $recordId !== '-1') {
			$grp = 'record';
			$add('record_id', $recordId);
			if ($meta->table() !== '') {
				[$created, $changed] = self::audit($meta->table(), $recordId);
				if ($created !== '') $add('created', $created, false);
				if ($changed !== '') $add('changed', $changed, false);
			}
		}
		$grp = 'data';
		if ($meta->table() !== '') {
			$add('table', $meta->table());
			$add('pk', $meta->primaryKey());
		}
		$grp = 'form';
		$add('form_id', $meta->id);
		$tpl = trim((string)($f['sfo_breadcrumb_title'] ?? ''));
		if ($tpl !== '' && $meta->type() !== 'page') {                  // the title as users see it, the template below when they differ
			$shown = trim((string)($ctx['title'] ?? ''));
			$add('name', $shown !== '' ? $shown : $tpl, false);
			if ($shown !== '' && $shown !== $tpl) $rows[count($rows) - 1]['sub'] = $tpl;
		}
		// the stored browse SQL is not shown: on the list the side pane has it with "As run", designers reach it from Design ▾
		return $rows;
	}

	/** Created / last changed of a record from the audit trail: "dd.mm.yyyy hh:mm:ss · login", '' when not recorded. @return array{string, string} */
	public static function audit(string $table, string $recordId): array
	{
		$db = nu_db();
		if (!$db->tableExists(NuAudit::TABLE)) return ['', ''];
		$one = static function (string $where, string $order) use ($db, $table, $recordId): string {
			$r = $db->page('SELECT changed_at, login FROM ' . NuAudit::TABLE . ' WHERE table_name = ? AND record_id = ?' . $where, [$table, $recordId], 'changed_at ' . $order, 1, 0)[0] ?? null;
			if (!$r) return '';
			return date(nu_dfmt('d.m.Y H:i:s'), (int)strtotime((string)$r['changed_at'])) . ((string)$r['login'] !== '' ? ' · ' . $r['login'] : '');
		};
		return [$one(" AND action IN ('insert', 'clone')", 'ASC'), $one('', 'DESC')];
	}

	/** Log events that only name a record without creating it (a login link for a user, a playground request). */
	private const NOT_CREATED = ['login_token_created', 'apg_request_created'];

	/**
	 * Created / last changed of a record from nuBuilder Next's log: first "…_created" / "…_added" event, last "…_updated" /
	 * "…_changed" / "user_permissions" event of that table + id – "dd.mm.yyyy hh:mm:ss · login", '' when not logged (e.g. made in nuBuilder,
	 * or the log row was purged by the retention). @return array{string, string}
	 */
	public static function logged(string $table, string $recordId): array
	{
		[$c, $u] = self::loggedRaw($table, $recordId);
		$f = static fn(?array $x): string => $x ? date(nu_dfmt('d.m.Y H:i:s'), (int)strtotime($x['t'])) . ($x['by'] !== '' ? ' · ' . $x['by'] : '') : '';
		return [$f($c), $f($u)];
	}

	/** As logged(), as data: [created, changed] each ['t' => 'Y-m-d H:i:s', 'by' => login] or null. */
	public static function loggedRaw(string $table, string $recordId): array
	{
		try {
			$db = nu_db();
			if ($recordId === '' || !$db->tableExists('zzzzsys_nunext_log')) return [null, null];
			$in = implode(', ', array_fill(0, count(self::NOT_CREATED), '?'));
			$one = static function (string $where, array $args, string $order) use ($db, $table, $recordId): ?array {
				$r = $db->page('SELECT log_time, login FROM zzzzsys_nunext_log WHERE object = ? AND record_id = ? AND (' . $where . ')',
					array_merge([$table, $recordId], $args), 'log_time ' . $order, 1, 0)[0] ?? null;
				if (!$r) return null;
				return ['t' => date('Y-m-d H:i:s', (int)strtotime((string)$r['log_time'])), 'by' => (string)$r['login']];
			};
			return [
				$one("(event LIKE '%_created' OR event LIKE '%_added') AND event NOT IN ($in)", self::NOT_CREATED, 'ASC'),
				$one("event LIKE '%_updated' OR event LIKE '%_changed' OR event = 'user_permissions'", [], 'DESC'),
			];
		} catch (Throwable) {
			return [null, null];
		}
	}


	/**
	 * The (i) button with its panel (a Bootstrap dropdown: closes on Esc and on a click outside).
	 * $ctx (pages/nuform.php): 'title' breadcrumb title as shown, 'list' => [total, page, pages, search, sort, filters] on a list,
	 * 'history' URL of the record's audit history, 'design' URL of design mode (empty: none).
	 */
	public static function html(NuFormMeta $meta, string $mode, ?string $recordId, array $ctx = []): string
	{
		$rows = self::rows($meta, $mode, $recordId, $ctx);
		$opt = ['icon' => self::TYPE_ICON[$meta->type()] ?? 'bi-window', 'foot' => []];
		$type = $meta->type();
		$isNew = $recordId === null || $recordId === '' || $recordId === '-1';
		if ($mode === 'browse' && isset($ctx['list']) && is_array($ctx['list'])) {
			$l = $ctx['list'];
			$sub = [];
			if ((string)($l['search'] ?? '') !== '') $sub[] = t('fi_ctx_search', (string)$l['search']);
			if ((string)($l['sort'] ?? '') !== '') $sub[] = t('fi_ctx_sort', (string)$l['sort']);
			if ((int)($l['filters'] ?? 0) > 0) $sub[] = t('fi_ctx_filters', (int)$l['filters']);
			$main = t('n_records', (int)($l['total'] ?? 0)) . ((int)($l['pages'] ?? 1) > 1 ? ' · ' . t('fi_ctx_page', (int)($l['page'] ?? 1), (int)$l['pages']) : '');
			$opt['ctx'] = ['kind' => 'list', 'icon' => 'bi-list-ul', 'main' => $main, 'sub' => implode(' · ', $sub), 'copy' => t('fi_grp_list')];
		} elseif ($mode === 'edit' && $type !== 'launch') {
			if ($isNew) $opt['ctx'] = ['kind' => 'new', 'icon' => 'bi-plus-square', 'main' => t('fi_ctx_new'), 'sub' => t('fi_ctx_new_sub'), 'dirty' => true];
			else {
				$by = array_column(array_filter($rows, static fn($r) => in_array($r['key'], ['created', 'changed'], true)), 'value', 'key');
				$sub = isset($by['changed']) ? t('fi_ctx_changed', $by['changed']) : (isset($by['created']) ? t('fi_ctx_created', $by['created']) : '');
				$opt['ctx'] = ['kind' => 'record', 'icon' => 'bi-file-earmark-text', 'main' => t('fi_ctx_record', (string)$recordId), 'sub' => $sub, 'dirty' => true];
			}
		} elseif ($mode === 'edit') {
			$opt['ctx'] = ['kind' => 'launch', 'icon' => 'bi-rocket-takeoff', 'main' => t('form_type_launch'), 'sub' => '', 'dirty' => true];
		}
		if ($mode === 'browse') {
			$opt['foot'][] = ['bi-filetype-sql', t('builder_browse_sql'), '', 'nuBrowseSqlEdit'];   // the list's side pane (shown when it exists)
			if (($ctx['design'] ?? '') !== '') $opt['foot'][] = ['bi-pencil-square', t('fi_foot_design_list'), (string)$ctx['design'], ''];
		} else {
			if (($ctx['history'] ?? '') !== '') $opt['foot'][] = ['bi-clock-history', t('fi_foot_history'), (string)$ctx['history'], ''];
			$opt['foot'][] = ['bi-code-slash', t('ecp_title'), '', 'nuEditCodeEdit'];
			if (($ctx['design'] ?? '') !== '') $opt['foot'][] = ['bi-pencil-square', t('fi_foot_design'), (string)$ctx['design'], ''];
		}
		return self::panel($rows, t('fi_title'), 'nuFormInfo', [], $opt);
	}


	/**
	 * Record info of nuBuilder Next's own record pages (user, procedure): the record ID, the table and created / last changed
	 * from the audit trail, plus $extra rows ['key' => value] (labels fi_<key>). The same (i) panel as the form info.
	 * $after: more rows [key => value] after created / changed (plain text, label t('fi_<key>'))
	 * @param list<array{0: string, 1: string, 2: string}> $links [icon, label, href] shown below the rows (user form – log, sessions)
	 */
	public static function record(string $table, string $id, array $extra = [], string $idBase = 'nuRecInfo', array $after = [], array $links = []): string
	{
		$rows = [];
		$grp = 'record';
		$add = static function (string $key, string $value, bool $code = true) use (&$rows, &$grp): void {
			$rows[] = ['key' => $key, 'label' => t('fi_' . $key), 'value' => $value, 'code' => $code, 'group' => $grp];
		};
		$add('record_id', $id);
		foreach ($extra as $k => $v) $add((string)$k, (string)$v);
		[$created, $changed] = $table === 'zzzzsys_user' ? NuUserJson::stamps($id) : ['', ''];   // users: the stamps in sus_json
		if ($created === '' || $changed === '') { [$ac, $au] = self::audit($table, $id); $created = $created ?: $ac; $changed = $changed ?: $au; }   // audit trail
		if ($created === '' || $changed === '') {                    // own record pages write the log instead
			[$lc, $lu] = self::logged($table, $id);
			if ($created === '') $created = $lc;
			if ($changed === '') $changed = $lu;
		}
		if ($created !== '') $add('created', $created, false);
		if ($changed !== '') $add('changed', $changed, false);
		foreach ($after as $k => $v) $add((string)$k, (string)$v, false);
		$grp = 'data';
		$add('table', $table);
		return self::panel($rows, t('fi_record_title'), $idBase, $links);
	}

	/**
	 * The (i) button with its panel: a head (the form's description, code and type – rows with 'head' – or else the title) with Copy all,
	 * the context line ($opt['ctx']: kind, icon, main, sub, dirty = shows "Unsaved changes" while the record is edited), one section per
	 * group with a small upper-case label, each row = label · value · copy (at the end, shown on hover / focus); long values (several
	 * lines) take the full width: label, four lines of the value (a click opens the dialogue with all of it), Show all · Edit.
	 * Footer: $links [icon, label, href] and $opt['foot'] [icon, label, href, id of a button to click instead].
	 * @param list<array{key: string, label: string, value: string, code: bool, long?: bool, edit?: string, group?: string, field?: string, head?: bool, sub?: string}> $rows
	 * @param list<array{0: string, 1: string, 2: string}> $links
	 * @param array{icon?: string, ctx?: array<string, mixed>, foot?: list<array{0: string, 1: string, 2: string, 3: string}>} $opt
	 */
	public static function panel(array $rows, string $title, string $idBase, array $links = [], array $opt = []): string
	{
		$all = [];
		$groups = [];
		$head = '';
		$dialogs = '';
		$ctx = $opt['ctx'] ?? null;
		foreach ($rows as $r) {
			$v = $r['value'];
			$long = !empty($r['long']) && $v !== '';
			$isHead = !empty($r['head']);
			$dlg = $idBase . 'Dlg_' . preg_replace('/[^a-z0-9_]/i', '', $r['key']);
			$copyBtn = static fn(): string => '<button type="button" class="btn btn-sm btn-link nuFormInfoCopy" data-nu-copy-text="' . h($v) . '" title="'
				. h(t('copy')) . '" aria-label="' . h(t('copy') . ': ' . $r['label']) . '"><i class="bi bi-clipboard" aria-hidden="true"></i></button>';
			if ($r['key'] === 'type') {
				$name = isset(self::TYPE_ICON[$v]) ? t('form_type_' . $v) : $v;
				$shown = '<span class="nuFiType" title="' . h($v) . '">' . h($name) . '</span>';
				if ($name !== '') $all[] = $r['label'] . ': ' . $name;
			} else {
				if ($v === '') $shown = '<span class="text-body-secondary">–</span>';
				elseif ($long) $shown = '<div class="nuFiCode"><pre class="nuFormInfoSql mb-0" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#'
					. h($dlg) . '" title="' . h(t('fi_sql_view')) . '">' . h($v) . '</pre>'
					. '<button type="button" class="btn btn-sm nuFormInfoCopy nuFiCodeCopy" data-nu-copy-text="' . h($v) . '" aria-label="'
						. h(t('copy') . ': ' . $r['label']) . '"><i class="bi bi-clipboard me-1" aria-hidden="true"></i>' . h(t('copy')) . '</button></div>';
				else $shown = ($r['code'] ? '<code>' . h($v) . '</code>' : h($v))
					. (!empty($r['sub']) ? '<span class="nuFiSub" title="' . h(t('fi_name_template')) . '">' . h((string)$r['sub']) . '</span>' : '');
				if ($v !== '') $all[] = $r['label'] . ': ' . $v;
			}
			if ($long) {                                                 // several lines: Copy inside the box, Show all · Edit below
				$acts = '<div class="nuFormInfoActs">'
					. '<button type="button" class="btn btn-sm nuFiSoft nuFormInfoView" data-bs-toggle="modal" data-bs-target="#' . h($dlg) . '" aria-label="'
						. h(t('fi_sql_view') . ': ' . $r['label']) . '"><i class="bi bi-chevron-down me-1" aria-hidden="true"></i>' . h(t('fi_show_all')) . '</button>'
					. (!empty($r['edit']) ? '<a class="btn btn-sm btn-outline-secondary nuFormInfoEdit" href="' . h($r['edit']) . '" target="_blank" rel="noopener"'
						. ' title="' . h(t('fi_sql_edit')) . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>' . h(t('edit')) . '</a>' : '')
					. '</div>';
				$dialogs .= '<div class="modal fade" id="' . h($dlg) . '" tabindex="-1" aria-labelledby="' . h($dlg)
					. 'T" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">'
					. '<div class="modal-header"><h2 class="modal-title fs-5" id="' . h($dlg) . 'T">' . h($r['label'])
						. '</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . h(t('close')) . '"></button></div>'
					. '<div class="modal-body"><pre class="nuFormInfoSqlBig mb-0" tabindex="0">' . h($v) . '</pre></div>'
					. '<div class="modal-footer">'
					. (!empty($r['edit']) ? '<a class="btn btn-outline-primary me-auto nuFormInfoEdit" href="' . h($r['edit']) . '" target="_blank" rel="noopener"'
						. '><i class="bi bi-pencil-square me-1"></i>' . h(t('edit')) . '</a>' : '')
					. '<button type="button" class="btn btn-outline-secondary" data-nu-copy-text="' . h($v) . '"><i class="bi bi-clipboard me-1"></i>' . h(t('copy')) . '</button>'
					. '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">' . h(t('close')) . '</button></div>'
					. '</div></div></div>';
				$groups[(string)($r['group'] ?? '')] = ($groups[(string)($r['group'] ?? '')] ?? '') . '<div class="nuFormInfoRow nuFiLong" data-key="' . h($r['key']) . '">'
					. '<dt>' . h($r['label']) . '</dt><dd>' . $shown . '</dd>' . $acts . '</div>';
				continue;
			}
			$btns = $v !== '' && $r['key'] !== 'type' ? $copyBtn() : '';
			if (!empty($r['field'])) {                                   // pencil: the value becomes a field, Enter saves, Esc cancels
				$shown = '<span class="nuFiVal">' . $shown . '</span>';
				$btns = '<button type="button" class="btn btn-sm btn-link nuFiChange" data-nu-fi-field="' . h($r['field'])
					. '" data-nu-fi-value="' . h($v) . '" title="' . h(t('fi_change')) . '" aria-label="' . h(t('fi_change') . ': ' . $r['label'])
					. '"><i class="bi bi-pencil" aria-hidden="true"></i></button>' . $btns;
			}
			$btns = '<span class="nuFiActs">' . $btns . '</span>';
			if ($isHead) {                                               // head: the label only for screen readers, the buttons right after the value
				$head .= '<div class="nuFormInfoRow nuFiHeadRow" data-key="' . h($r['key']) . '"><dt class="visually-hidden">' . h($r['label']) . '</dt>'
					. '<dd>' . $shown . '</dd>' . $btns . '</div>';
				continue;
			}
			$g = (string)($r['group'] ?? '');
			$groups[$g] = ($groups[$g] ?? '') . '<div class="nuFormInfoRow" data-key="' . h($r['key']) . '"><dt>' . h($r['label']) . '</dt><dd>' . $shown . '</dd>' . $btns . '</div>';
		}
		// context line: what the panel was opened on – first line of Copy all on a list
		$ctxHtml = '';
		if (is_array($ctx) && (string)($ctx['main'] ?? '') !== '') {
			$ctxHtml = '<div class="nuFiCtx" data-ctx="' . h((string)($ctx['kind'] ?? '')) . '"><i class="bi ' . h((string)($ctx['icon'] ?? 'bi-info-circle')) . '" aria-hidden="true"></i>'
				. '<div class="nuFiCtxText"><div class="nuFiCtxMain">' . h((string)$ctx['main'])
				. (!empty($ctx['dirty']) ? ' <span class="nuFiDirty" hidden>' . h(t('fi_ctx_dirty')) . '</span>' : '') . '</div>'
				. ((string)($ctx['sub'] ?? '') !== '' ? '<div class="nuFiCtxSub">' . h((string)$ctx['sub']) . '</div>' : '') . '</div></div>';
			if (!empty($ctx['copy'])) {
				$line = (string)$ctx['copy'] . ': ' . (string)$ctx['main'] . ((string)($ctx['sub'] ?? '') !== '' ? ' · ' . (string)$ctx['sub'] : '');
				$n = count(array_filter($rows, static fn($r) => !empty($r['head']) && $r['value'] !== ''));
				array_splice($all, $n, 0, [$line]);
			}
		}
		$body = '';
		foreach ($groups as $g => $html) {
			$hid = $idBase . 'G_' . preg_replace('/[^a-z0-9_]/i', '', $g);
			$body .= '<section class="nuFiSec" data-group="' . h($g) . '"' . ($g !== '' ? ' aria-labelledby="' . h($hid) . '"' : '') . '>'
				. ($g !== '' ? '<h3 class="nuFiSecHead" id="' . h($hid) . '">' . h(t('fi_grp_' . $g)) . '</h3>' : '')
				. '<dl class="nuFormInfoList mb-0">' . $html . '</dl></section>';
		}
		$copyAll = '<button type="button" class="btn btn-sm btn-outline-secondary nuFiCopyAll" id="' . h($idBase) . 'CopyAll" data-nu-copy-text="' . h(implode("\n", $all))
			. '" title="' . h(t('fi_copy_all')) . '"><i class="bi bi-clipboard me-1" aria-hidden="true"></i>' . h(t('fi_copy_all')) . '</button>';
		$headHtml = $head !== ''
			? '<div class="nuFiHead"><span class="nuFiHeadIcon" aria-hidden="true"><i class="bi ' . h($opt['icon'] ?? 'bi-window') . '"></i></span>'
				. '<dl class="nuFiHeadMain mb-0">' . $head . '</dl>' . $copyAll . '</div>'
			: '<div class="nuFiHead"><span class="nuFiTitle">' . h($title) . '</span>' . $copyAll . '</div>';
		$foot = '';
		foreach ($links as $l) $foot .= '<a class="nuFiLink" href="' . h((string)$l[2]) . '"><i class="bi ' . h((string)$l[0]) . '" aria-hidden="true"></i>' . h((string)$l[1]) . '</a>';
		foreach ($opt['foot'] ?? [] as $l) {
			$foot .= $l[3] !== ''                                     // a button of the page (Design ▾): clicked for you; hidden when the page has none
				? '<button type="button" class="nuFiLink" data-nu-fi-click="' . h($l[3]) . '"><i class="bi ' . h($l[0]) . '" aria-hidden="true"></i>' . h($l[1]) . '</button>'
				: '<a class="nuFiLink" href="' . h($l[2]) . '"><i class="bi ' . h($l[0]) . '" aria-hidden="true"></i>' . h($l[1]) . '</a>';
		}
		return '<div class="dropdown">'
			. '<button type="button" class="btn btn-outline-secondary" id="' . h($idBase)
				. 'Btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-nu-doc="" aria-expanded="false" title="' . h($title) . '" aria-label="' . h($title)
				. '"><i class="bi bi-info-circle"></i></button>'
			. '<div class="dropdown-menu dropdown-menu-end p-0 nuFormInfo" id="' . h($idBase) . '" data-nu-fi-texts="'
				. h((string)json_encode(['save' => t('save'), 'cancel' => t('cancel'), 'saved' => t('fi_saved'), 'required' => t('builder_err_required')])) . '">'
			. $headHtml . $ctxHtml
			. '<div class="nuFiBody">' . $body . '</div>'
			. ($foot !== '' ? '<div class="nuFiFoot nuFormInfoLinks">' . $foot . '</div>' : '')
			. '</div></div>' . $dialogs;
	}
}

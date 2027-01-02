<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Renders the edit view of a nuBuilder form with nuBuilder's element IDs, so existing custom code finds its targets:
 *   field            #<id>              label            #label_<id>
 *   lookup           #<id> (pk, hidden) #<id>code #<id>button #<id>description
 *   subform row      #<sf><row3><field> delete checkbox  #<sf><row3>nuDelete (data-nu-checkbox=<sf>)
 *   subform title    #title_<sf><field> scroll area      #<sf>scrollDiv
 *   tabs             #nuTab0 …          wrapper (nuBuilder Next) #nuw_<id>
 */
final class NuRender
{
	private array $selectCache = [];
	public array $clientObjects = [];    // per main field: what the JS runtime needs
	public array $clientSubforms = [];

	public function __construct(
		private NuFormMeta $meta,
		private string $recordId,
		private array $row,
		private array $hash,
		private string $layout,
	) {
		NuRecord::$accessHash = $hash;                     // access conditions (access 9) of this form use its hash variables
		$this->pageHash = NuFieldAccess::scrubHash($meta, $hash);   // HTML objects: no withheld / masked values
	}

	/** The hash for what goes into the page as text (HTML objects): withheld fields empty, masked ones masked. */
	private array $pageHash = [];

	/** Number of the tab being drawn, for data-nu-tab. */
	private string $tabNo = '';

	/**
	 * data-nu-tab as nuBuilder Forte (nuAddDataTab): the number of the tab on every field, label and part of a lookup, x = Access: Hidden.
	 * Form code reads it, e.g. to lock all fields of a tab for a user: $('input').each(… attr('data-nu-tab') == '0' … nuDisable(id)).
	 */
	private function tabAttr(array $o, string $prefix = ''): string
	{
		if ((string)($o['sob_all_access'] ?? '') === '2') return ' data-nu-tab="x"';
		if ($prefix === '') return ' data-nu-tab="' . $this->tabNo . '"';
		$n = 0;                                               // a sub-form's cell: the tab inside the sub-form's own form
		$form = NuFormMeta::load((string)($o['sob_all_zzzzsys_form_id'] ?? ''));
		foreach ($form ? $form->tabs : [] as $i => $t) {
			if ((string)$t['zzzzsys_tab_id'] === (string)($o['sob_all_zzzzsys_tab_id'] ?? '')) { $n = $i; break; }
		}
		return ' data-nu-tab="' . $n . '"';
	}

	// ================================================================= tabs

	public function tabs(): string
	{
		$tabs = $this->meta->tabs ?: [['zzzzsys_tab_id' => '', 'syt_title' => $this->meta->description(), 'syt_access' => '0']];
		$isAdmin = (bool)NuAuth::user()['globeadmin'];
		$nav = '';
		$panes = '';
		$areas = ['above' => '', 'top' => ''];                // objects shown on all tabs (core/form/nualltabs.php)
		foreach ($tabs as $i => $t) {
			$access = (string)$t['syt_access'];
			$hidden = $access === '2' || ($access === '3' && !$isAdmin);
			$nav .= '<li class="nav-item" role="presentation"' . ($hidden ? ' style="display:none"' : '') . '>'
				. '<button type="button" class="nav-link nuTab' . ($i === 0 ? ' active nuTabSelected' : '') . '" id="nuTab' . $i . '" data-nu-tab="' . $i . '"'
				. ' data-nu-tab-id="' . h($t['zzzzsys_tab_id']) . '" data-bs-toggle="tab" data-bs-target="#nuPane' . $i . '" role="tab"'
				. ' aria-controls="nuPane' . $i . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '">' . h($this->tabTitle($t)) . '</button></li>';
			$objects = $this->meta->objectsOfTab((string)$t['zzzzsys_tab_id']);
			$this->tabNo = (string)$i;
			// the pane carries data-nu-pane-tab, not data-nu-tab-id: in nuBuilder Forte only the tab has that attribute, and form code
			// such as $('div[data-nu-tab-id=…]').html(title) (Forte's Procedures form) would otherwise empty the pane
			$cut = 0;
			if (count($tabs) > 1 && !$hidden) {
				[$rest, $shared] = NuAllTabs::split($objects, $this->layout);
				foreach ($shared as $place => $list) {
					if ($list) $areas[$place] .= $this->layout === 'absolute' ? $this->absolute($list, NuAllTabs::shift($list)) : $this->flow($list);
				}
				if (count($rest) < count($objects)) $cut = max(0, NuAllTabs::shift($rest) - NuAllTabs::shift($objects));   // the room they had at the top
				$objects = $rest;
			}
			$panes .= '<div class="tab-pane nuTabPane' . ($i === 0 ? ' show active' : '') . '" id="nuPane' . $i . '" role="tabpanel" aria-labelledby="nuTab' . $i
				. '" data-nu-pane-tab="' . h($t['zzzzsys_tab_id']) . '">'
				. ($this->layout === 'absolute' ? $this->absolute($objects, $cut) : $this->flow($objects))
				. (!$objects && $this->meta->isUserHome() && NuDesign::allowed($this->meta) ? self::userHomeEmpty() : '') . '</div>';
		}
		$navHtml = count($tabs) > 1 || $this->meta->tabs === [] ? '<ul class="nav nav-tabs nuTabHolder" id="nuTabHolder" role="tablist">' . $nav
			. '</ul>' : '<ul class="nav nav-tabs nuTabHolder d-none" id="nuTabHolder" role="tablist">' . $nav . '</ul>';
		return $this->allTabsArea('above', $areas['above']) . $navHtml . '<div class="tab-content nuLayout-' . $this->layout . '" id="nuRECORD">'
			. $this->allTabsArea('top', $areas['top']) . $panes . '</div>';
	}

	/** An area of objects shown on all tabs: above the tabs, or in #nuRECORD before the panes. */
	private function allTabsArea(string $place, string $html): string
	{
		if ($html === '') return '';
		return '<div class="nuAllTabs nuAllTabs-' . $place . ' nuLayout-' . $this->layout . (NuAllTabs::sticky($this->meta->settings()) ? ' nuAllTabsSticky' : '')
			. '" data-nu-alltabs="' . $place . '" role="group" aria-label="' . h(t('form_alltabs')) . '"><div class="nuAllTabsBody">' . $html . '</div></div>';
	}

	/** An empty tab of User Home (no buttons yet) – a hint for whoever may design it instead of an empty white card (usability review). */
	private static function userHomeEmpty(): string
	{
		return '<div class="nuUhEmptyTab text-body-secondary small p-3"><i class="bi bi-grid-3x3-gap me-2" aria-hidden="true"></i>' . h(t('uhome_empty_tab')) . '</div>';
	}

	// ================================================================= layouts

	/** $cut: pixels taken off at the top of the canvas; the objects keep their coordinates (form code and design mode read them). */
	private function absolute(array $objects, int $cut = 0): string
	{
		$height = 40;
		$width  = 0;
		$html   = '';
		// content boxes as containers (core/form/nucontainer.php): their objects stay together in the drawing / Tab key order
		$boxes   = NuContainer::map($objects);
		$objects = NuContainer::order($objects, $boxes);
		foreach ($objects as $o) {
			$top  = (int)$o['sob_all_top'];
			$left = (int)$o['sob_all_left'];
			$w    = LayoutSize::width($o);
			$h    = (int)$o['sob_all_height'];
			$height = max($height, $top + $h + ($o['sob_all_type'] === 'subform' ? 40 : ($o['sob_all_type'] === 'contentbox' ? 22 + 12 : 20)));   // content box: Forte's 22 px title bar
			$width  = max($width, $left + $w + 20);
			// stacking as in nuBuilder: objects get no z-index (they stack in drawing order, and a z-index:-1 inside an HTML object
			// sends that element behind the others – before, z-index:1 on every wrapper trapped it), content boxes -1; the canvas is isolated
			$z = $o['sob_all_type'] === 'contentbox' ? 'z-index:-1' : '';
			// input buttons keep their height like run buttons (as in nuBuilder) – other inputs size themselves
			$isBtn = $o['sob_all_type'] === 'input' && (string)($o['sob_input_type'] ?? '') === 'button';
			$style = "top:{$top}px;left:{$left}px;width:{$w}px;" . ($h > 0 && ($isBtn || !in_array($o['sob_all_type'], ['input', 'select', 'calc', 'display', 'lookup', 'word'], true)) ? "height:{$h}px;" : '') . $z;
			// narrow text fields (a time "05:00" in 47 px): Forte's 2 px side padding instead of .4rem, the value stays readable;
			// narrow selects (a year in 54 px) get a smaller arrow
			$narrow = in_array($o['sob_all_type'], ['input', 'calc', 'display', 'select'], true)
				&& !in_array((string)($o['sob_input_type'] ?? ''), ['button', 'checkbox'], true) && (int)$o['sob_all_width'] < 80;
			$html .= $this->wrapper($o, ($narrow ? 'nuAbs nuAbsNarrow' : 'nuAbs') . (isset($boxes[(string)$o['sob_all_id']]) ? ' nuBoxC' : ''), $style,
				$this->object($o, 'absolute'), NuContainer::attrs($o, $boxes));
		}
		return '<div class="nuAbsoluteCanvas" style="height:' . $height . 'px;min-width:' . $width . 'px' . ($cut > 0 ? ';margin-top:-' . $cut . 'px' : '') . '">' . $html . '</div>';
	}

	private function flow(array $objects): string
	{
		// tiny HTML objects (both sides ≤ 30 px) hold code or a decoration drawn for the fixed layout (a background grid behind
		// the buttons): in rows they took a column and their content pushed everything below it – here they keep their <style> /
		// <script> but take no room
		$holders = '';
		$rest = [];
		foreach ($objects as $o) {
			if (self::isCodeHolder($o)) $holders .= $this->wrapper($o, 'nuFlowHolder', '', $this->object($o, 'flow'));
			else $rest[] = $o;
		}
		return ($holders !== '' ? '<div class="nuFlowHolders" aria-hidden="true">' . $holders . '</div>' : '') . $this->rows(NuLayout::build($rest, $this->layout));
	}

	/** An HTML object of at most 30 × 30 px – a holder of code / styles, not content (auto and grid layouts). */
	public static function isCodeHolder(array $o): bool
	{
		return ($o['sob_all_type'] ?? '') === 'html' && (int)($o['sob_all_width'] ?? 0) <= 30 && (int)($o['sob_all_height'] ?? 0) <= 30;
	}

	private function rows(array $tree): string
	{
		$html = '';
		foreach ($tree['rows'] as $items) {
			$row = '';
			$tall = false;
			foreach ($items as $it) {
				$o   = $it['obj'];
				$col = 'col-12 col-md-' . $it['span'];
				if ($o['sob_all_type'] === 'contentbox') {
					$row .= $this->wrapper($o, $col, '', $this->contentbox($o, $this->boxInner($o, $it['children'] ?? ['rows' => []])));
				} else {
					$part = $this->wrapper($o, $col . ' nuCell', '', $this->object($o, 'flow'));
					if ($o['sob_all_type'] === 'subform' || ($o['sob_all_type'] === 'run' && str_contains($part, 'nuIframe'))) $tall = true;
					$row .= $part;
				}
			}
			// classes for nuform.css (they were :has() rules, which make the browser restyle the page on every change):
			// nuRowTall = a sub-form or a framed form in the row (more room below), nuRowNoLabel = no label in the row (no label space)
			$cls = ($tall ? ' nuRowTall' : '') . (preg_match('/class="[^"]*\bnuLabel\b/', $row) ? '' : ' nuRowNoLabel');
			$html .= '<div class="row g-3 nuGridRow' . $cls . '">' . $row . '</div>';
		}
		return $html;
	}

	/** The inside of a content box: rows as before, or – with a direction (nunext.stack) – a stack / grid of its objects. */
	private function boxInner(array $box, array $tree): string
	{
		$stack = NuResponsive::cleanStack($box['nunext']['stack'] ?? null);
		if ($stack === null) return $this->rows($tree);
		[$cls, $style] = NuResponsive::box($stack);
		$html = '';
		foreach ($tree['rows'] as $items) {                  // rows top to bottom, left to right = the order in the box
			foreach ($items as $it) {
				$o = $it['obj'];
				[$icls, $istyle] = NuResponsive::item($o, $stack);
				$html .= $o['sob_all_type'] === 'contentbox'
					? $this->wrapper($o, $icls, $istyle, $this->contentbox($o, $this->boxInner($o, $it['children'] ?? ['rows' => []])))
					: $this->wrapper($o, $icls . ' nuCell', $istyle, $this->object($o, 'flow'));
			}
		}
		return '<div class="' . h($cls) . '" data-nu-stack="' . h($stack['dir']) . '"' . ($style !== '' ? ' style="' . h($style) . '"' : '') . '>' . $html . '</div>';
	}

	private function wrapper(array $o, string $class, string $style, string $inner, string $attrs = ''): string
	{
		$class .= NuResponsive::hideClass($o);               // hidden on phones / tablets / desktops
		$hidden = NuRecord::hiddenFor($o);
		if ($hidden) {
			$style .= ($style !== '' ? ';' : '') . 'display:none';
			$attrs .= ' data-nu-access-hidden="1"';           // nuShow() leaves it hidden, as nuBuilder Forte does with Access: Hidden
		}
		return '<div id="nuw_' . h($o['sob_all_id']) . '" class="nuWrap nuWrap_' . h($o['sob_all_type']) . ' ' . $class . '"'
			. ' data-nu-object-id="' . h($o['zzzzsys_object_id']) . '"' . $attrs . ($this->phoneFold($o) ? ' data-nu-ph-fold="1"' : '') . ($style !== '' ? ' style="' . h($style) . '"' : '') . '>' . $inner . '</div>';
	}

	// ================================================================= objects

	/** Label + control of a main-form object. */
	private function object(array $o, string $mode): string
	{
		$type = (string)$o['sob_all_type'];
		$id   = (string)$o['sob_all_id'];
		if (NuFieldAccess::withheld($o)) return '';              // field data access: no label, no control, no value
		$value = $this->valueOf($o);

		$this->clientObjects[$id] = [
			'type' => $type, 'object_id' => $o['zzzzsys_object_id'], 'input' => (string)$o['sob_input_type'],
			'format' => $this->formatOf($o), 'cloneable' => (string)$o['sob_all_cloneable'] !== '0', 'label' => trim(strip_tags((string)$o['sob_all_label'])),
			// nuSERVERRESPONSE.objects[i].js as nuBuilder Forte: the object's events [{event, js}] (already in the page as handlers)
			'js' => array_map(static fn($ev, $js) => ['event' => (string)$ev, 'js' => (string)$js], array_keys($this->meta->events[$o['zzzzsys_object_id']] ?? []), array_values($this->meta->events[$o['zzzzsys_object_id']] ?? [])),
		];
		// globeadmin: what the label menu (quick changes of the object) shows as current values
		if (!empty(NuAuth::user()['globeadmin'])) {
			$this->clientObjects[$id] += ['access' => (string)$o['sob_all_access'], 'align' => (string)$o['sob_all_align'], 'validate' => (string)$o['sob_all_validate'],
				'tab' => (string)$o['sob_all_zzzzsys_tab_id'],
				// position and size for the menu's number fields (as nuBuilder Forte's object menu)
				'top' => (int)$o['sob_all_top'], 'left' => (int)$o['sob_all_left'], 'width' => (int)$o['sob_all_width'], 'height' => (int)$o['sob_all_height'],
				'label_raw' => (string)$o['sob_all_label'], 'icon' => (string)($o['sob_input_icon'] ?? '')];
			// button settings dialog: what a run object runs and how it opens
			if ($type === 'run') $this->clientObjects[$id]['run'] = self::runSettings($o);
		}

		if ($type === 'contentbox') return $this->contentbox($o, '');
		if ($type === 'subform') return $this->label($o, $mode, true) . $this->subform($o);

		$control = $this->control($o, '', $value, $mode === 'absolute' ? LayoutSize::controlStyle($o) : LayoutSize::flowStyle($o));
		$noLabel = in_array($type, ['word', 'html', 'run'], true) || ($type === 'input' && in_array($o['sob_input_type'], ['button'], true));
		// absolute layout = nuBuilder Forte's (nuLabel calls of nuform.js): HTML objects and framed run objects show their label,
		// an editor does not (its label stays the field name of the form)
		if ($mode === 'absolute') {
			if ($type === 'html' || ($type === 'run' && (string)$o['sob_run_method'] !== 'b')) $noLabel = false;
			if ($type === 'editor') $noLabel = true;
		}
		if ($type === 'input' && $o['sob_input_type'] === 'checkbox' && $mode !== 'absolute') {
			return '<div class="form-check nuCheckWrap">' . $control . $this->label($o, 'check') . '</div>';
		}
		return ($noLabel ? ($mode === 'absolute' ? '' : '<div class="nuLabelSpacer"></div>') : $this->label($o, $mode)) . $control;
	}

	/** Labels nuBuilder Next does not show (nuBuilder's own forms stay unchanged in the database): form id => object ids. */
	private const HIDDEN_LABELS = ['nunotes' => ['not_content', 'not_text']];

	/** Objects of nuBuilder Forte's system forms folded on phones without an entry of their own (sob_all_json nunext.phone_fold). */
	private const PHONE_FOLD = ['nunotes' => ['not_title', 'not_zzzzsys_note_category_id', 'not_updated_on']];

	/** Folded into the summary row of a saved record on phones (fixed layout, assets/js/nu: phoneFold). */
	private function phoneFold(array $o): bool
	{
		$j = $o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null);
		if (array_key_exists('phone_fold', $j)) return !empty($j['phone_fold']);
		return in_array((string)$o['sob_all_id'], self::PHONE_FOLD[$this->meta->id] ?? [], true);
	}

	/** Tab titles of nuBuilder Forte's system forms shown differently (form id => tab id => [stored title, text key]); only while the
	 *  stored title is still Forte's own – Forte's rows stay as they are. */
	private const TAB_TITLES = ['nunotes' => ['nu684e16abd1b5744' => ['Additional', 'notes_tab_text']]];

	private function tabTitle(array $t): string
	{
		$title = (string)$t['syt_title'];
		$o = self::TAB_TITLES[$this->meta->id][(string)$t['zzzzsys_tab_id']] ?? null;
		return $o !== null && trim($title) === $o[0] ? t($o[1]) : $title;
	}

	private function label(array $o, string $mode, bool $isTitle = false): string
	{
		$text = self::closeFragment((string)$o['sob_all_label']);   // nuBuilder Forte sets labels as innerHTML: an unclosed <big> stays inside
		if (trim($text) === '') return '';
		if (in_array((string)$o['sob_all_id'], self::HIDDEN_LABELS[$this->meta->id] ?? [], true)) return '';   // e.g. "Content" above the note editor
		$id  = (string)$o['sob_all_id'];
		$for = $o['sob_all_type'] === 'lookup' ? $id . 'code' : $id;
		$cls = match ($mode) {
			'absolute' => 'nuLabel nuLabelLeft' . ($isTitle ? ' nuLabelSf' : ''),   // a sub-form's label left of it at its top, as nuBuilder Forte (was a title above)
			'check'    => 'form-check-label nuLabel',
			default    => 'form-label nuLabel',
		};
		$cls .= ' ' . self::validClass($o);
		$marks = $o['sob_all_type'] !== 'subform' ? $this->marks($o) : '';
		$marks .= NuUserHelp::mark($o);                          // user help page of the field (sob_all_json nunext.help)
		return '<label id="label_' . h($id) . '"' . $this->tabAttr($o) . ' for="' . h($for) . '" class="' . $cls . '">' . $text . $marks . '</label>';
	}

	// ================================================================= validation markers (sob_all_validate) – display only


	/** nuBuilder Forte's class of a label by the validation (nuLabelGetValidationClass) – form code selects e.g. label.nuBlank. */
	private static function validClass(array $o): string
	{
		return match ((string)$o['sob_all_validate']) { '1' => 'nuBlank', '2' => 'nuDuplicate', '3' => 'nuDuplicateOrBlank', default => 'nuNone' };
	}

	/** 1 = no blanks, 2 = no duplicates, 3 = both: [required, unique]. */
	private static function rules(array $o): array
	{
		$v = (string)$o['sob_all_validate'];
		return [in_array($v, ['1', '3'], true), in_array($v, ['2', '3'], true)];
	}

	private static function marksOn(): bool
	{
		return nu_cfg('nuConfigValidationMarkers') !== false;
	}

	/**
	 * Red * (no blanks, title "Required field") and a key (no duplicates – before a blue ◆) after a label; the key has its own
	 * tooltip (nu_unique_mark: unique / required and unique) and is focusable. Screen readers get "required" and the key's name. Not on
	 * forms the user cannot edit. The validation itself (NuRecord::validate) is unchanged.
	 */
	private function marks(array $o): string
	{
		if (!self::marksOn() || !$this->editable() || in_array($o['sob_all_type'], ['contentbox', 'subform', 'word', 'html', 'run'], true)) return '';
		[$req, $uni] = self::rules($o);
		if (!$req && !$uni) return '';
		$out = '';
		if ($req) $out .= '<span class="nuMark nuMarkRequired" title="' . h(t('val_required')) . '" aria-hidden="true">*</span><span class="visually-hidden"> (' . h(t('val_required_sr')) . ')</span>';
		if ($uni) $out .= nu_unique_mark($req);
		return '<span class="nuMarks">' . $out . '</span>';
	}

	private function ariaRequired(array $o, bool $ro): string
	{
		$editableType = in_array($o['sob_all_type'], ['input', 'textarea', 'select', 'lookup'], true) && (string)$o['sob_input_type'] !== 'button';
		return self::marksOn() && !$ro && $editableType && self::rules($o)[0] ? ' aria-required="true"' : '';
	}

	private function contentbox(array $o, string $inner): string
	{
		$classes = $this->styleClasses($o);
		$title   = trim((string)$o['sob_all_label']);
		$id      = h($o['sob_all_id']);
		// box_<id> and content_<id> as in nuBuilder Forte: form code colours, frames or hides the box by them. Fixed layout: the objects
		// lie on top of the box, so its content is an empty layer
		return '<div id="' . $id . '"' . $this->tabAttr($o) . ' class="nuContentBoxContainer ' . h($classes['content']) . '"' . $this->attributes($o) . $this->styleAttr($o) . '><div class="nuContentBox" id="box_' . $id . '">'
			. ($title !== '' ? '<div class="nuContentBoxTitle ' . h($classes['title']) . '" id="label_' . $id . '">' . $title . '</div>' : '')
			. '<div class="nuContentBoxContent' . ($inner !== '' ? ' nuContentBoxBody' : '') . '" id="content_' . $id . '">' . $inner . '</div></div></div>';
	}

	/**
	 * The control itself. $prefix is the subform row prefix ("sub_dates000") or ''.
	 */
	public function control(array $o, string $prefix, mixed $value, string $sizeStyle, ?string $events = null): string
	{
		$type  = (string)$o['sob_all_type'];
		$field = (string)$o['sob_all_id'];
		$id    = $prefix . $field;
		$acc   = $this->access($o);
		$events ??= $this->eventsOf($o, $prefix !== '' ? 'sub' : 'main');
		// the object's alignment as nuBuilder Forte applies it: inputs, Display, Calc, Word and Run objects – not HTML objects, selects …
		$align = in_array($o['sob_all_align'], ['right', 'center'], true) && in_array($type, ['input', 'display', 'calc', 'word', 'run', 'lookup'], true)
			? 'text-align:' . $o['sob_all_align'] . ';' : '';
		$style = $sizeStyle . $align . (($o['sob_all_style_type'] ?? '') === 'CSS' ? (string)($o['sob_all_style'] ?? '') : '');
		$cls   = 'nuObject nu_' . $type . (($o['sob_all_style_type'] ?? '') === 'Class' && $type !== 'contentbox' ? ' ' . ($o['sob_all_style'] ?? '') : '');
		// nuBuilder Forte's class of the control (nuINPUTInput: input_<input type>; Calc input_text; Display input_) – form code and CSS
		// select fields by it, e.g. $('.input_nuNumber')
		$forteCls = match ($type) { 'input' => 'input_' . (string)($o['sob_input_type'] ?? ''), 'calc' => 'input_text', 'display' => 'input_', default => '' };
		if ($forteCls !== '' && preg_match('/^input_\w*$/', $forteCls)) $cls .= ' ' . $forteCls;
		// data-nu-form as nuBuilder Forte: '' on the main form, the sub-form's id in its rows (prefix = id + 3-digit row) – form code builds
		// row prefixes from it (el.attr('data-nu-form') + row number)
		$nuForm = $prefix === '' ? '' : (string)preg_replace('/(\d{3}|__ROW__)$/', '', $prefix);
		$common = ' id="' . h($id) . '" data-nu-field="' . h($field) . '" data-nu-prefix="' . h($prefix) . '" data-nu-form="' . h($nuForm) . '" data-nu-object-id="' . h($o['zzzzsys_object_id']) . '"'
			. $this->tabAttr($o, $prefix) . ' data-nu-type="' . h($type) . '"' . ($o['sob_all_validate'] ? ' data-nu-validate="' . h($o['sob_all_validate']) . '"' : '')
			. $this->attributes($o) . ($type === 'lookup' ? '' : $events) . ($style !== '' && $type !== 'lookup' ? ' style="' . h($style) . '"' : '');
		$ro = $acc['readonly'];
		if ($type !== 'lookup') $common .= $this->ariaRequired($o, $ro);
		// field data access: a masked field is a locked text with the mask only – the value never reaches the page
		if (NuFieldAccess::masked($o)) {
			$mStyle = $style !== '' && $type === 'lookup' ? ' style="' . h($style) . '"' : '';
			return '<input type="text" class="form-control nuReadonly nuMasked ' . h($cls) . '"' . $common . $mStyle . ' readonly tabindex="-1" data-nu-masked="1" value="'
				. h(NuFieldAccess::maskValue($type === 'display' ? $this->display($o) : $value, NuFieldAccess::maskOf($o))) . '">';
		}

		switch ($type) {
			case 'input':
				return $this->input($o, $id, $value, $common, $cls, $ro);

			case 'textarea':
				return '<textarea class="form-control ' . h($cls) . '"' . $common . ($ro ? ' readonly' : '') . '>' . h($value) . '</textarea>';

			case 'editor':
				// nuBuilder WYSIWYG (TinyMCE): the textarea holds the HTML, TinyMCE runs in #<id>_container
				return '<div class="nuEditorWrap" id="' . h($id) . '_parent_container">'
					. '<textarea class="form-control nuEditor ' . h($cls) . '"' . $common . ($ro ? ' readonly data-nu-readonly="1"' : '') . '>' . h($value) . '</textarea>'
					. '<div class="nuTinyMCE" id="' . h($id) . '_container"></div></div>';

			case 'select':
				$multi = (string)$o['sob_select_multiple'] === '1';
				$sel   = $multi ? (json_decode((string)$value, true) ?: array_filter(explode(',', (string)$value), static fn($s) => (string)$s !== '')) : [(string)$value];
				// nuBuilder Forte 4.9.2: no blank item when the validation allows no blanks (1 No Blanks, 2 No Duplicates, 3 both);
				// multiple selects get it too, as in Forte's nuSELECT (form code that turns one into a single list box finds nothing chosen)
				$noBlank = in_array((string)$o['sob_all_validate'], ['1', '2', '3'], true);
				$opts  = $noBlank ? '' : '<option value=""></option>';
				$found = [];
				$list  = '';
				foreach ($this->options($o) as [$v, $t]) {
					$is = in_array((string)$v, array_map('strval', (array)$sel), true);
					if ($is) $found[(string)$v] = true;
					$list .= '<option value="' . h($v) . '"' . ($is ? ' selected' : '') . '>' . h($t) . '</option>';
				}
				// a stored value that is not one of the options (the option was removed later): a greyed, disabled entry "<value> (no longer
				// in the list)" shows what is stored and cannot be picked again; the value stays in the database unless the field is edited.
				// Form setting "Outdated values in drop-downs: empty" (sfo_json nunext.select_stale = 'empty'): nothing chosen, as nuBuilder
				// Forte ($(…).val(value) finds no option, nuGetValue() = '')
				$stale = false;
				if (!$this->staleEmpty()) {
					foreach ((array)$sel as $sv) {
						$sv = (string)$sv;
						if ($sv === '' || isset($found[$sv])) continue;
						$found[$sv] = $stale = true;
						$opts .= '<option value="' . h($sv) . '" selected disabled class="nuSelStale">' . h(t('sel_stale', $sv)) . '</option>';
					}
				}
				$opts .= $list;
				// searchable (Tom Select) only with "Select2" on, as nuBuilder Forte – a multiple select without it is the browser's list box,
				// which form code can change like Forte's (removeAttr('multiple'), size …) (was: every multiple select)
				$ts = (string)$o['sob_select_2'] === '1' ? ' nuSelect2' : '';
				return '<select class="form-select ' . h($cls) . $ts . ($stale && !$multi ? ' nuSelHasStale' : '') . '"' . $common . ($multi ? ' multiple' : '')
					. ($noBlank && !$multi ? ' data-nu-noblank="1"' : '') . ($ro ? ' disabled data-nu-readonly="1"' : '') . '>' . $opts . '</select>';

			case 'display':
				$dv = $this->display($o);
				// nuBuilder Forte: a value with line breaks (several columns of the first row, a procedure's lines) is shown in a textarea
				if (str_contains($dv, "\n")) return '<textarea class="form-control nuReadonly ' . h($cls) . '"' . $common . ' readonly tabindex="-1">' . h($dv) . '</textarea>';
				return '<input type="text" class="form-control nuReadonly ' . h($cls) . '"' . $common . ' readonly tabindex="-1" value="' . h($dv) . '">';

			case 'calc':
				$fmt = (string)$o['sob_calc_format'];
				// nuBuilder (nuform.js nuCALC): in a sub-form row nuTotal('qty') means this row's field – "al('" gets the row prefix
				$formula = $prefix !== '' ? str_replace("al('", "al('" . $prefix, (string)$o['sob_calc_formula']) : (string)$o['sob_calc_formula'];
				return '<input type="text" class="form-control nuReadonly nuCalculator ' . h(trim($cls . ' ' . NuFormat::cssClass($value, $fmt))) . '"' . $common . ' readonly tabindex="-1"'
					. ' data-nu-formula="' . h($formula) . '" data-nu-format="' . h($fmt) . '" data-nu-calc-order="' . (int)$o['sob_all_order'] . '"'
					. ' value="' . h(NuFormat::format($value, $fmt)) . '">';

			case 'lookup':
				return $this->lookup($o, $prefix, $value, $common, $cls, $ro, $sizeStyle, $events);

			case 'word':
				return '<div class="nuWord ' . h($cls) . '"' . $common . self::iconAttr($o) . '>' . self::withIcon(self::closeFragment((string)$o['sob_all_label']), $o) . '</div>';

			case 'html':
				if (($calendar = NuCalendar::ofObject($o)) !== null) {      // calendar object: an HTML object with nunext.calendar – Forte shows its (empty) code
					$cc = NuCalendar::objectClient($this->meta, $o, $this->recordId);
					return '<div class="nuHtml nuCalObj ' . h($cls) . '"' . $common . '>'
						. ($cc ? NuCalendar::host($cc, '', $this->layout === 'absolute' && !$calendar['height'] ? 'nuCalFill' : '') : '<div class="nuCalNone small text-body-secondary">' . h(t('cal_err_none')) . '</div>') . '</div>';
				}
				$code = self::deferScripts(self::closeFragment(NuHash::replace((string)$o['sob_html_code'], $this->pageHash, NuHash::HTML)));
				// an HTML object with a dashboard keeps the application's look (nuform.css: the others get nuBuilder Forte's typography) – a class
				// also set by nudashboard.js for a dashboard that code places later
				$dash = preg_match('/<[a-z][^<>]*\sdata-nu-dashboard\b/i', $code) === 1 ? 'nuHasDash ' : '';
				return '<div class="nuHtml ' . $dash . h($cls) . '"' . $common . '>' . $code . '</div>';

			case 'run':
				return $this->run($o, $common, $cls);

			case 'chart':
				return $this->chart($o, $common, $cls);

			case 'image':
				$src = nu_db()->tableExists('zzzzsys_file') ? self::fileDataUrl((string)nu_db()->value('SELECT sfi_json FROM zzzzsys_file WHERE zzzzsys_file_id = ?',
					[(string)$o['sob_image_zzzzsys_file_id']])) : '';
				return '<img class="nuImage ' . h($cls) . '"' . $common . ' alt="' . h(strip_tags((string)$o['sob_all_label'])) . '"'
					. ($src !== '' && str_starts_with($src, 'data:image/') ? ' src="' . h($src) . '"' : '') . '>';
		}
		return '<div class="nuUnsupported"' . $common . '>' . h($type) . '</div>';
	}

	private function input(array $o, string $id, mixed $value, string $common, string $cls, bool $ro): string
	{
		$it  = (string)($o['sob_input_type'] ?: 'text');
		$fmt = $this->formatOf($o);
		if ($ro && !in_array($it, ['checkbox', 'button'], true)) $cls .= ' nuReadonly';   // as nuBuilder Forte's nuSetAccess
		switch ($it) {
			case 'button':
				// a <button> with the label as HTML in .nuButtonLabel and the object's icon inside, as nuBuilder 4.9 (nuINPUT –
				// before: <input type="button"> with the label as plain text, no icon)
				return '<button type="button" class="btn nuFormBtn nuButton ' . h($cls) . '"' . $common . self::iconAttr($o) . ' data-nu-org-label="' . h((string)$o['sob_all_label']) . '"'
					. self::nameIfIconOnly((string)$o['sob_all_label'], '') . ($ro ? ' disabled' : '') . '>'
					. self::withIcon('<span class="nuButtonLabel">' . self::closeFragment((string)$o['sob_all_label']) . '</span>', $o, (string)$o['sob_all_label']) . '</button>';
			case 'checkbox':
				// value attribute as nuBuilder Forte's nuINPUTSetValue: the stored value on a saved record ('' for NULL), none on a new record
				// without a value – $(…).val() is then "on"; the saved value always comes from .checked
				$isNew = $this->recordId === '-1' || $this->recordId === '';
				$valAttr = !$isNew || (string)$value !== '' ? ' value="' . h((string)$value) . '"' : '';
				return '<input type="checkbox" class="form-check-input ' . h($cls) . '"' . $common . $valAttr . ((string)$value === '1' ? ' checked' : '') . ($ro ? ' disabled data-nu-readonly="1"' : '') . '>';
			case 'nuDate':
				return '<input type="text" class="form-control nuDate ' . h($cls) . '"' . $common . ' autocomplete="off" data-nu-format="' . h($fmt) . '"'
					. ($ro ? ' readonly' : ' onclick="nuPopupCalendar(this);"') . ' value="' . h(NuFormat::format($value, $fmt)) . '">';
			case 'nuNumber':
				return '<input type="text" class="form-control nuNumber ' . h(trim($cls . ' ' . NuFormat::cssClass($value, $fmt))) . '"' . $common
					. ' inputmode="decimal" autocomplete="off" data-nu-format="' . h($fmt) . '"'
					. ($ro ? ' readonly' : '') . ' value="' . h(NuFormat::format($value, $fmt)) . '">';
			case 'nuAutoNumber':
				return '<input type="text" class="form-control nuReadonly ' . h($cls) . '"' . $common . ' readonly value="' . h($value) . '"'
					. ((string)$value === '' && $this->recordId === '-1' ? ' placeholder="' . h(t('form_autonumber_new')) . '"' : '') . '>';
			case 'nuScroll':
				return '<input type="text" class="form-control nuScroll ' . h($cls) . '"' . $common . ' data-nu-scroll="' . h($o['sob_input_javascript']) . '"' . ($ro ? ' readonly' : '')
					. (str_contains($common, ' title="') ? '' : ' title="' . h(t('form_scroll_hint')) . '"') . ' value="' . h($value) . '">';   // nuBuilder's hint
			case 'file':
				if (self::isUppy($o)) return $this->uppyField($o, $id, $common, $cls);   // target "File System"
				return $this->fileField($o, $id, (string)$value, $common, $ro);
		}
		$allowed = ['text', 'number', 'date', 'datetime-local', 'email', 'month', 'password', 'range', 'search', 'tel', 'time', 'url', 'week', 'color'];
		$type    = in_array($it, $allowed, true) ? $it : 'text';
		if ($type === 'datetime-local' && $value) $value = str_replace(' ', 'T', substr((string)$value, 0, 16));
		if ($type === 'date' && $value) $value = substr((string)$value, 0, 10);
		$list = trim((string)($o['sob_input_datalist'] ?? '')) !== '' ? ' list="nuDatalist_' . h($id) . '"' : '';
		// suggestions while typing (NuSuggest): the settings without the query – assets/js/nu/nusuggest.js attaches on focus
		if (!$ro && ($sg = NuSuggest::client($o)) !== null) $list .= ' data-nu-suggest="'
			. h((string)json_encode($sg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
			. '" role="combobox" aria-autocomplete="list" aria-expanded="false"';
		$mask = str_starts_with($fmt, 'T|') && in_array($type, ['text', 'tel', 'search'], true)
			? ' data-nu-format="' . h($fmt) . '" placeholder="' . h(self::maskPlaceholder(substr($fmt, 2))) . '"' : '';
		if ($mask !== '') $value = NuFormat::format($value, $fmt);
		return '<input type="' . $type . '" class="form-control' . ($type === 'color' ? ' form-control-color' : '') . ' ' . h($cls) . '"' . $common . $list . $mask . ' autocomplete="off"'
			. ($type === 'number' ? ' step="any"' : '') . ($ro ? ' readonly' : '') . ' value="' . h($value) . '">' . $this->datalist($o, $id);
	}

	/** nuBuilder's file object with target "File System" (sob_input_file_target 1): uploaded with Uppy, nothing stored in the record. */
	public static function isUppy(array $o): bool
	{
		return ($o['sob_all_type'] ?? '') === 'input' && ($o['sob_input_type'] ?? '') === 'file' && (string)($o['sob_input_file_target'] ?? '0') === '1';
	}

	/**
	 * File object with target "File System" as nuBuilder's nuINPUTfileFileSystem: a div with the object's HTML code – usually
	 * the Uppy template (snippet nu_upload_file_uppy_code_template) – after nuBuilder's replacements: #uppy_div# → <id>_uppy_div,
	 * #this_object_id# → <id>, nuInitUppy() → nuInitUppy_<id>() (several objects on one form), .cssNumber( → .nuCSSNumber(,
	 * new Uppy.Core() → new Uppy.Uppy() (Uppy 1 code). Its scripts run like those of HTML objects (deferScripts).
	 */
	private function uppyField(array $o, string $id, string $common, string $cls): string
	{
		$html = strtr((string)$o['sob_html_code'], ['#uppy_div#' => $id . '_uppy_div', '#this_object_id#' => $id, 'nuInitUppy()' => 'nuInitUppy_' . $id . '()',
			'.cssNumber(' => '.nuCSSNumber(', 'new Uppy.Core()' => 'new Uppy.Uppy()']);
		$common = (string)preg_replace('/ data-nu-field="[^"]*"/', '', $common, 1);   // nothing of it is a field of the record (not saved, never "edited")
		return '<div class="nuFileUppy ' . h($cls) . '"' . $common . '>' . self::deferScripts(NuHash::replace($html, $this->hash, NuHash::HTML)) . '</div>';
	}

	/**
	 * File stored in the field like nuBuilder: JSON {"file": base64(dataURL), "name", "size", "type"}.
	 * #<id> (hidden textarea) holds the JSON, #<id>_file is the file picker.
	 */
	private function fileField(array $o, string $id, string $value, string $common, bool $ro): string
	{
		$info = '';
		$d = json_decode($value, true);
		if (is_array($d) && isset($d['file'])) {
			$url  = self::fileDataUrl($value);
			$name = (string)($d['name'] ?? 'file');
			$img  = str_starts_with((string)($d['type'] ?? ''), 'image/') && str_starts_with($url, 'data:image/');
			$info = ($img ? '<img class="nuFileThumb" src="' . h($url) . '" alt="">' : '<i class="bi bi-file-earmark fs-4 text-body-secondary"></i>')
				. '<span class="nuFileName text-truncate">' . h($name) . '</span><span class="small text-body-secondary">' . h(self::fileSize((int)($d['size'] ?? 0))) . '</span>'
				. ($url !== '' ? '<a class="btn btn-sm btn-outline-secondary nuFileDownload" href="' . h($url) . '" download="' . h($name) . '" title="'
					. h(t('file_download')) . '" aria-label="' . h(t('file_download')) . '"><i class="bi bi-download"></i></a>' : '');
		}
		$remove = $ro ? '' : '<button type="button" class="btn btn-sm btn-outline-danger nuFileRemove" title="' . h(t('remove')) . '" aria-label="'
			. h(t('remove')) . '"><i class="bi bi-x-lg"></i></button>';
		return '<div class="nuFileField" data-nu-file-for="' . h($id) . '">'
			. '<textarea class="d-none nuFileData"' . $common . '>' . h($value) . '</textarea>'
			. '<div class="nuFileInfo' . ($info === '' ? ' d-none' : '') . '">' . $info . $remove . '</div>'
			. ($ro ? '' : '<input type="file" class="form-control form-control-sm nuFileInput" id="' . h($id) . '_file" data-nu-prefix="'
				. h(substr($id, 0, strlen($id) - strlen((string)$o['sob_all_id']))) . '" aria-label="'
				. h(strip_tags((string)$o['sob_all_label']) ?: t('file_choose')) . '">')
			. '</div>';
	}

	/**
	 * nuBuilder inserts HTML objects with jQuery after its libraries are loaded, so their <script> may use $ and every nu… function.
	 * Here the HTML is part of the page: its JavaScript scripts get type="text/nu-deferred" and run in order once the runtime has
	 * loaded (nuNextRunDeferred in assets/js/nu/nuruntime.js, before the form's own JavaScript). Other script types stay as they are.
	 */
	public static function deferScripts(string $html): string
	{
		if (stripos($html, '<script') === false) return $html;
		return (string)preg_replace_callback('/<script\b([^>]*)>/i', static function (array $m): string {
			$attrs = $m[1];
			if (preg_match('/\btype\s*=\s*(["\']?)([^"\'\s>]*)\1/i', $attrs, $t)) {
				$type = strtolower(trim($t[2]));
				if (!in_array($type, ['', 'text/javascript', 'application/javascript', 'module'], true)) return $m[0];
				$attrs = str_replace($t[0], 'data-nu-type="' . h($type) . '"', $attrs);
			}
			return '<script type="text/nu-deferred"' . $attrs . '>';
		}, $html);
	}

	private const RAW_TEXT = ['script', 'style', 'iframe', 'textarea', 'title', 'xmp', 'noembed', 'noframes', 'noscript'];
	private const CONTAINERS = ['div', 'span', 'table', 'ul', 'ol', 'a', 'b', 'i', 'u', 'strong', 'em', 'section', 'article', 'header', 'footer',
		'nav', 'label', 'select', 'button', 'fieldset', 'center', 'font', 'small', 'big', 'sup', 'sub', 'blockquote', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
		// the rest of HTML's formatting elements: an unclosed one is re-opened by the browser after the object ends – "<s/mall>"
		// in a word object's label struck through every field after it
		's', 'strike', 'code', 'tt', 'nobr', 'mark', 'del', 'ins'];

	/**
	 * The HTML of one object as a closed fragment: nuBuilder Forte puts each HTML object into the page with innerHTML, so an
	 * unclosed <iframe>, <div> … ends with its object. Here the HTML is part of one page – an unclosed <iframe> would swallow every
	 * object after it, an unclosed <div> would hold them. Missing end tags are added at the end, stray ones (no start tag) dropped.
	 */
	public static function closeFragment(string $html): string
	{
		if (!str_contains($html, '<')) return $html;
		$out = ''; $stack = []; $pos = 0; $n = strlen($html);
		while ($pos < $n) {
			$lt = strpos($html, '<', $pos);
			if ($lt === false) { $out .= substr($html, $pos); break; }
			$out .= substr($html, $pos, $lt - $pos);
			if (substr($html, $lt, 4) === '<!--') {
				$end = strpos($html, '-->', $lt + 4);
				if ($end === false) { $out .= substr($html, $lt) . '-->'; $pos = $n; break; }
				$out .= substr($html, $lt, $end + 3 - $lt); $pos = $end + 3; continue;
			}
			if (!preg_match('~\G<(/?)([A-Za-z][A-Za-z0-9-]*)\b[^>]*>~A', $html, $m, 0, $lt)) { $out .= '<'; $pos = $lt + 1; continue; }
			$tag = strtolower($m[2]); $close = $m[1] === '/'; $pos = $lt + strlen($m[0]);
			if (!$close && in_array($tag, self::RAW_TEXT, true)) {
				$out .= $m[0];
				if (preg_match('~</' . $tag . '\b[^>]*>~i', $html, $e, PREG_OFFSET_CAPTURE, $pos)) {
					$out .= substr($html, $pos, $e[0][1] + strlen($e[0][0]) - $pos); $pos = $e[0][1] + strlen($e[0][0]);
				} else {
					$out .= substr($html, $pos) . '</' . $tag . '>'; $pos = $n;
				}
				continue;
			}
			if (!in_array($tag, self::CONTAINERS, true) || (!$close && str_ends_with(rtrim($m[0], '> '), '/'))) { $out .= $m[0]; continue; }
			if (!$close) { $stack[] = $tag; $out .= $m[0]; continue; }
			$at = array_search($tag, array_reverse($stack, true), true);
			if ($at === false) continue;                                   // stray end tag: the browser ignores it in innerHTML
			while (count($stack) > $at) { $t = array_pop($stack); if ($t !== $tag) $out .= '</' . $t . '>'; }
			$out .= $m[0];
		}
		while ($stack) $out .= '</' . array_pop($stack) . '>';
		return $out;
	}

	/** data: URL from a nuBuilder file JSON (its "file" is base64 of the data URL). */
	public static function fileDataUrl(string $json): string
	{
		$d = json_decode($json, true);
		if (!is_array($d) || !isset($d['file'])) return '';
		$f = (string)$d['file'];
		if (str_starts_with($f, 'data:')) return $f;
		$dec = base64_decode($f, true);
		return ($dec !== false && str_starts_with($dec, 'data:')) ? $dec : '';
	}

	private static function fileSize(int $bytes): string
	{
		if ($bytes <= 0) return '';
		return $bytes < 1024 ? $bytes . ' B' : ($bytes < 1048576 ? round($bytes / 1024) . ' KB' : round($bytes / 1048576, 1) . ' MB');
	}

	/** Width of a lookup's description: 0 = hidden (as nuBuilder: visibility hidden), empty = 150. */
	public static function lookupDescWidth(array $o): int
	{
		$w = trim((string)($o['sob_lookup_description_width'] ?? ''));
		return $w === '' ? 150 : max(0, (int)$w);
	}

	private function lookup(array $o, string $prefix, mixed $value, string $common, string $cls, bool $ro, string $sizeStyle, string $events): string
	{
		$id    = $prefix . $o['sob_all_id'];
		[$code, $desc] = $this->lookupDisplay($o, (string)$value);
		// a stored id the lookup's list does not contain (e.g. a user its Before Browse leaves out): the field is empty, as nuBuilder Forte
		// (nuGetLookupValues: the id of the lookup row, '' when none) – nothing is saved unless the field is edited
		if ($this->lookupMissing) $value = '';
		$descW = self::lookupDescWidth($o);
		$codeW = (int)$o['sob_all_width'];
		$attrs = ' data-nu-prefix="' . h($prefix) . '" data-nu-form="' . h($prefix === '' ? '' : (string)preg_replace('/(\d{3}|__ROW__)$/', '', $prefix))
			. '" data-nu-object-id="' . h($o['zzzzsys_object_id']) . '" data-nu-target="' . h($id) . '"' . $this->tabAttr($o, $prefix)
			. ' data-nu-lookup-form="' . h($o['sob_lookup_zzzzsys_form_id']) . '"';
		$hidden = '<input type="hidden" class="nuLookupId nuHiddenLookup"' . $common . ' value="' . h($value) . '">';
		// auto / grid layouts: code and description share the width of the cell in the proportion of their stored widths (Width : Description
		// width, as the fixed layout draws them), so a wider cell (col-md-N) widens both; the fixed layout keeps the pixel widths
		$flow  = $sizeStyle === '' || str_contains($sizeStyle, '100%');
		return $hidden . '<div class="input-group input-group-sm nuLookupGroup' . ($flow ? '' : ' nuLookupFixed') . '">'
			. '<input type="text" class="form-control nuLookupCode ' . h($cls) . '" id="' . h($id) . 'code" data-nu-field="' . h($o['sob_all_id']) . 'code"' . $attrs
			. $events . $this->ariaRequired($o, $ro) . ' autocomplete="off"'
				. ($flow ? ($descW === 0 ? '' : ' style="flex:' . max(1, $codeW) . ' 1 0;min-width:70px"') : ' style="width:' . $codeW . 'px;flex:none"') . ($ro ? ' readonly' : '') . ' value="'
				. h($code) . '">'
			. '<button type="button" class="btn btn-outline-secondary nuLookupButton" id="' . h($id) . 'button"' . $attrs . ($ro ? ' disabled' : '')
				. ' aria-label="' . h(t('form_lookup_search') . (trim(strip_tags((string)($o['sob_all_label'] ?? ''))) !== '' ? ': ' . html_entity_decode(trim(strip_tags((string)$o['sob_all_label']))) : '')) . '"><i class="bi bi-search"></i></button>'
			. '<input type="text" class="form-control nuLookupDescription nuReadonly' . ($descW === 0 ? ' d-none' : '') . '" id="' . h($id)
				. 'description" data-nu-field="' . h($o['sob_all_id']) . 'description"' . $attrs
			. ' readonly tabindex="-1" placeholder=" "' . ($descW === 0 ? '' : ($flow ? ' style="flex:' . $descW . ' 1 0"' : ' style="width:' . $descW . 'px;flex:none"')) . ' value="' . h($desc) . '">'
			. '</div>';
	}

	/**
	 * nuBuilder's object icon (sob_input_icon, nuAddInputIcon) inside input buttons, run buttons and words: "fa …" / "bi …" = an
	 * icon class, anything else = HTML (the developer's, like the label); "left|right" = one before and one after the label. With
	 * visible text a non-breaking space separates them (as nuBuilder's nuAttachFontAwesome / nuAttachHTML).
	 */
	public static function withIcon(string $inner, array $o, ?string $label = null): string
	{
		$icon = trim((string)($o['sob_input_icon'] ?? ''));
		if ($icon === '') return $inner;
		$parts = explode('|', $icon, 2);
		$hasText = trim(html_entity_decode(strip_tags($label ?? $inner), ENT_QUOTES, 'UTF-8')) !== '';
		$one = static function (string $p) : string {
			$p = trim($p);
			if ($p === '') return '';
			if (preg_match('/^(fa|bi)[\w\s-]*$/', $p)) {
				$cls = preg_match('/^bi-/', $p) ? 'bi ' . $p : $p;                       // "bi-table" as nuBuilder Next's nuAddInputIcon
				return '<i class="nuObjIcon fa-width-auto ' . h($cls) . '" aria-hidden="true"></i>';
			}
			return '<span class="nuObjIcon">' . $p . '</span>';
		};
		$l = $one($parts[0]);
		$r = $one($parts[1] ?? '');
		$sep = $hasText ? '&nbsp;' : '';
		return ($l !== '' ? $l . $sep : '') . $inner . ($r !== '' ? $sep . $r : '');
	}

	/** nuBuilder's nu-data-icon attribute (form code reads it). */
	private static function iconAttr(array $o): string
	{
		$icon = trim((string)($o['sob_input_icon'] ?? ''));
		return $icon !== '' ? ' nu-data-icon="' . h($icon) . '"' : '';
	}

	/** A button without visible text (only an icon, or nothing): aria-label + title, from $name (empty: nothing). */
	private static function nameIfIconOnly(string $label, string $name): string
	{
		if (trim(html_entity_decode(strip_tags($label), ENT_QUOTES, 'UTF-8')) !== '' || $name === '') return '';
		return ' aria-label="' . h($name) . '" title="' . h($name) . '"';
	}

	/**
	 * May the current user open the target of a run object? The globeadmin and users who design forms always (they must see
	 * what they lay out); a form: the view right of its access levels (NuAcl), a report: NuReport::canRun, a procedure: global, the
	 * admin role "Procedures: change" or zzzzsys_access_php – the same rules as running it. An unknown target stays visible (its
	 * own error tells what is wrong).
	 */
	public static function runAllowed(array $run): bool
	{
		$u = NuAuth::user();
		if (!$u) return false;
		if (!empty($u['globeadmin'])) return true;
		$key = $run['type'] . ':' . ($run['type'] === 'F' || $run['type'] === 'U' ? $run['form'] : $run['code']);
		// NuMemo (code review R9): a change of rights through NuDB in this request drops the answers
		return NuMemo::get('runok:' . $u['id'] . ':' . $key, self::RIGHT_TABLES, static fn(): bool => self::runAllowedNow($run, $u));
	}

	private const RIGHT_TABLES = ['zzzzsys_access', 'zzzzsys_php', 'zzzzsys_report', 'zzzzsys_form', 'zzzzsys_nunext_user_access', 'zzzzsys_nunext_admin'];

	private static function runAllowedNow(array $run, array $u): bool
	{
		try {
			if (NuAcl::can(NuAcl::FORM_FORM, 'save')) return true;
			if ($run['type'] === 'F') return $run['form'] === '' || !NuFormMeta::load($run['form']) || NuAcl::can($run['form'], 'view');
			if ($run['type'] === 'U' && $run['form'] !== '') return NuAcl::can($run['form'], 'browse') && NuAcl::can($run['form'], 'print');   // pivot
			if ($run['type'] === 'R') { $r = NuReport::load($run['code']); return !$r || NuReport::canRun($r); }
			if ($run['type'] === 'P') {
				$db = nu_db();
				$php = $db->one('SELECT zzzzsys_php_id, sph_global FROM zzzzsys_php WHERE sph_code = ? OR zzzzsys_php_id = ?', [$run['code'], $run['code']]);
				if (!$php || (string)$php['sph_global'] === '1' || NuAdmin::can('procedures', 'change')) return true;
				[$in, $lv] = NuUserAccess::inSql('slp_zzzzsys_access_id', $u);
				return (bool)$db->value("SELECT COUNT(*) FROM zzzzsys_access_php WHERE $in AND slp_zzzzsys_php_id = ?", [...$lv, (string)$php['zzzzsys_php_id']]);
			}
		} catch (Throwable) {
			return true;
		}
		return true;
	}

	/**
	 * Click action of a list column for the browser (NuFormMeta::cleanAction): null when its target does not exist or the user may
	 * not open it (as run objects, runAllowed) – the cell then shows its plain value. {t, form | code | fn, hidden, rec, open, pass}.
	 */
	public static function cellAction(array $a): ?array
	{
		$uid = (string)(NuAuth::user()['id'] ?? '');
		return NuMemo::get('cellact:' . $uid . ':' . json_encode($a), self::RIGHT_TABLES, static fn(): ?array => self::cellActionNow($a));
	}

	private static function cellActionNow(array $a): ?array
	{
		$out = ['t' => $a['t'], 'pass' => $a['pass'] ?? ''];
		try {
			$db = nu_db();
			if ($a['t'] === 'js') return $out + ['fn' => $a['id']];
			if ($a['t'] === 'form' || $a['t'] === 'list') {
				if (!nu_form_exists((string)$a['id']) || !self::runAllowed(['type' => 'F', 'form' => $a['id']])) return null;
				return $out + ['form' => $a['id'], 'rec' => $a['rec'] ?? 'row', 'open' => $a['open'] ?? '0'];
			}
			if ($a['t'] === 'proc') {
				$php = $db->one('SELECT sph_code, sph_run FROM zzzzsys_php WHERE zzzzsys_php_id = ? OR sph_code = ?', [$a['id'], $a['id']]);
				if (!$php || !self::runAllowed(['type' => 'P', 'code' => (string)$php['sph_code']])) return null;
				return $out + ['code' => (string)$php['sph_code'], 'hidden' => strtolower((string)$php['sph_run']) === 'hide'];
			}
			if ($a['t'] === 'report') {
				if (!$db->tableExists('zzzzsys_report') || !$db->value('SELECT COUNT(*) FROM zzzzsys_report WHERE zzzzsys_report_id = ?', [$a['id']])
					|| !self::runAllowed(['type' => 'R', 'code' => $a['id']])) return null;
				return $out + ['code' => $a['id']];
			}
		} catch (Throwable) {
			return null;
		}
		return null;
	}

	/** A run object's URL as stored: https:// / http:// or a path of this site; null = not a URL (other schemes, too long). */
	public static function cleanRunUrl(string $u): ?string
	{
		$u = trim($u);
		if ($u === '' || strlen($u) > 2000 || preg_match('/[\x00-\x1f\\\\]/', $u)) return null;
		if (preg_match('~^([a-z][a-z0-9+.\-]*):~i', $u, $m)) return in_array(strtolower($m[1]), ['http', 'https'], true) ? $u : null;
		return str_starts_with($u, '//') ? null : $u;                // a relative path of this site (no protocol-relative hosts)
	}

	/** Hash variables in the URL, each value URL-encoded; a result that is no longer a safe URL gives '' (the button does nothing). */
	public static function fillRunUrl(string $u, array $hash): string
	{
		$filled = NuHash::replace($u, array_map(static fn($v) => is_scalar($v) || $v === null ? rawurlencode((string)$v) : $v, $hash), NuHash::RAW);
		return self::cleanRunUrl($filled) ?? '';
	}

	/** frame-src additions for run objects of type URL shown as an iframe: their scheme + host (hosts with a hash variable are left out). */
	public static function urlFrameSources(array $objects): string
	{
		$out = [];
		foreach ($objects as $o) {
			if (($o['sob_all_type'] ?? '') !== 'run' || (string)($o['sob_run_method'] ?? '') !== 'i') continue;
			$u = self::cleanRunUrl((string)(($o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null))['url'] ?? ''));
			if ($u === null || !preg_match('~^(https?)://([A-Za-z0-9.\-]+(?::\d+)?)(/|$|\?|#)~i', $u, $m)) continue;
			$out[strtolower($m[1] . '://' . $m[2])] = true;
		}
		// <iframe src="https://…"> in HTML objects (e.g. an embedded spreadsheet) – nuBuilder Forte sends no CSP, so they show there
		foreach ($objects as $o) {
			if (($o['sob_all_type'] ?? '') !== 'html') continue;
			if (!preg_match_all('~<iframe\b[^>]*\bsrc\s*=\s*["\']?(https?)://([A-Za-z0-9.\-]+(?::\d+)?)~i', (string)($o['sob_html_code'] ?? ''), $mm, PREG_SET_ORDER)) continue;
			foreach ($mm as $m) $out[strtolower($m[1] . '://' . $m[2])] = true;
		}
		return $out ? ' ' . implode(' ', array_keys($out)) : '';
	}

	/** The settings of a run object for the object menu's button settings dialog: type F / P / R / U / V, target, record, filter, method, open in. */
	public static function runSettings(array $o): array
	{
		$nx = $o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null);
		$target = trim((string)$o['sob_run_zzzzsys_form_id']);
		$pv = self::cleanRunPivot($nx['pivot'] ?? null);
		$url = self::cleanRunUrl((string)($nx['url'] ?? ''));
		$type = $pv ? 'V' : ($url !== null ? 'U' : strtoupper(trim((string)($o['sob_run_type'] ?? ''))));
		if (!in_array($type, ['F', 'P', 'R', 'U', 'V'], true)) {
			$db = nu_db();
			$type = $target !== '' && $db->value('SELECT COUNT(*) FROM zzzzsys_php WHERE zzzzsys_php_id = ?', [$target]) ? 'P'
				: ($target !== '' && $db->tableExists('zzzzsys_report') && $db->value('SELECT COUNT(*) FROM zzzzsys_report WHERE zzzzsys_report_id = ?', [$target]) ? 'R' : 'F');
		}
		return ['type' => $type, 'target' => $target, 'record' => (string)($o['sob_run_id'] ?? ''), 'filter' => (string)($o['sob_run_filter'] ?? ''),
			'method' => (string)$o['sob_run_method'] === 'i' ? 'i' : 'b', 'open' => (string)($o['sob_run_target'] ?? '0') ?: '0',
			'url' => $url ?? '', 'pivot' => $pv ? $pv['f'] . '|' . $pv['id'] : ''];
	}

	/** A run object's pivot: "<form id>|<saved pivot id>" or {f, id} → {f, id}, null when empty / invalid. */
	public static function cleanRunPivot(mixed $v): ?array
	{
		if (is_string($v)) { $p = explode('|', $v, 2); $v = ['f' => $p[0], 'id' => $p[1] ?? '']; }
		if (!is_array($v)) return null;
		$f = trim((string)($v['f'] ?? '')); $id = trim((string)($v['id'] ?? ''));
		return $f !== '' && strlen($f) <= 50 && preg_match('/^[\w.-]*$/', $id . $f) ? ['f' => $f, 'id' => $id] : null;
	}

	public static function runInfo(array $o, array $hash): array
	{
		$pv = self::cleanRunPivot(($o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null))['pivot'] ?? null);
		if ($pv !== null) {                                        // a saved pivot of a form list – opens the list page in pivot-only mode
			$method = (string)$o['sob_run_method'] === 'i' ? 'i' : 'b';
			$runTarget = (string)($o['sob_run_target'] ?? '');
			$runTarget = in_array($runTarget, ['0', '1', '2', '3'], true) ? $runTarget : '2';
			return ['type' => 'U', 'form' => $pv['f'], 'code' => '', 'hidden' => false, 'record' => '', 'filter' => '', 'method' => $method, 'target' => $runTarget,
				'url' => nu_url('form',
					['f' => $pv['f'], 'pivot' => $pv['id'] === '' ? '-' : $pv['id'], 'pvonly' => $method === 'i' || $runTarget !== '0' ? '1' : null, 'iframe' => $method === 'i' ? '1' : null])];
		}
		$target = trim((string)$o['sob_run_zzzzsys_form_id']);
		$type   = strtoupper(trim((string)($o['sob_run_type'] ?? '')));
		$url    = self::cleanRunUrl((string)(($o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null))['url'] ?? ''));
		if ($url !== null) {                                       // a URL (nuBuilder Next only, kept in sob_all_json nunext.url)
			$method = (string)$o['sob_run_method'] === 'i' ? 'i' : 'b';
			$runTarget = (string)($o['sob_run_target'] ?? '');
			return ['type' => 'U', 'form' => '', 'code' => '', 'hidden' => false, 'record' => '', 'filter' => '', 'method' => $method,
				'target' => in_array($runTarget, ['0', '1', '2', '3'], true) ? $runTarget : '2',
				'url' => self::fillRunUrl($url, $hash)];
		}
		$db     = nu_db();
		$php    = $target !== '' && $type !== 'F' && $type !== 'R' ? $db->one('SELECT zzzzsys_php_id, sph_code, sph_run FROM zzzzsys_php WHERE zzzzsys_php_id = ?', [$target]) : null;
		if ($type === '' || $type === 'P') $type = $php ? 'P' : ($type === 'P' ? 'P' : '');
		if ($type === '' && $target !== '' && $db->tableExists('zzzzsys_report') && $db->value('SELECT COUNT(*) FROM zzzzsys_report WHERE zzzzsys_report_id = ?', [$target])) $type = 'R';
		if ($type === '') $type = 'F';
		$method = (string)$o['sob_run_method'];
		$runTarget = (string)($o['sob_run_target'] ?? '');
		if ($method === 'w') { $method = 'b'; $runTarget = '2'; }       // nuBuilder Next 0.2 "window" option
		return [
			'type'   => $type,
			'form'   => $type === 'F' ? $target : '',
			'code'   => $type === 'P' ? (string)($php['sph_code'] ?? $target) : ($type === 'R' ? $target : ''),
			'hidden' => $type === 'P' && strtolower((string)($php['sph_run'] ?? '')) === 'hide',
			'record' => NuHash::replace((string)($o['sob_run_id'] ?? ''), $hash, NuHash::RAW),
			'filter' => NuHash::replace((string)($o['sob_run_filter'] ?? ''), $hash, NuHash::RAW),
			'method' => $method === 'i' ? 'i' : 'b',
			'target' => in_array($runTarget, ['0', '1', '2', '3'], true) ? $runTarget : '0',
		];
	}

	/** nuBuilder's chart types (sob_html_chart_type) → Google Charts type, series type, stacked (as nuBuilder's nuform.php). */
	public const CHART_TYPES = [
		'p'   => ['PieChart', 'pie', false],
		'l'   => ['ComboChart', 'lines', false],
		'b'   => ['ComboChart', 'bars', false],
		'bs'  => ['ComboChart', 'bars', true],
		'bh'  => ['BarChart', 'bars', false],
		'bhs' => ['BarChart', 'bars', true],
	];

	/**
	 * Chart object: a box that nuChart() (assets/js/nu/nuruntime.js) fills with a Google chart when the form is shown.
	 * sob_html_javascript = the data: name of a JavaScript array (set in the form's JS or with nuAddJavascript) or an array literal.
	 * Title and axis labels may contain hash variables. (nuBuilder reads the vertical label from a misspelt column – here it works.)
	 */
	private function chart(array $o, string $common, string $cls): string
	{
		$t = self::CHART_TYPES[(string)($o['sob_html_chart_type'] ?? '')] ?? null;
		$attr = $t ? ' data-nu-chart-type="' . h($t[0]) . '" data-nu-chart-series="' . h($t[1]) . '" data-nu-chart-stacked="' . ($t[2] ? '1' : '0') . '"'
			. ' data-nu-chart-data="' . h(trim((string)($o['sob_html_javascript'] ?? ''))) . '"'
			. ' data-nu-chart-title="' . h(NuHash::replace((string)($o['sob_html_title'] ?? ''), $this->hash)) . '"'
			. ' data-nu-chart-htitle="' . h(NuHash::replace((string)($o['sob_html_horizontal_label'] ?? ''), $this->hash)) . '"'
			. ' data-nu-chart-vtitle="' . h(NuHash::replace((string)($o['sob_html_vertical_label'] ?? ''), $this->hash)) . '"' : '';
		return '<div class="nuChart ' . h($cls) . '"' . $common . $attr . ' role="img" aria-label="' . h(strip_tags((string)($o['sob_html_title'] ?? '') ?: (string)$o['sob_all_label'])) . '">'
			. '<div class="nuChartMsg"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' . h(t('chart_loading')) . '</div></div>';
	}

	/**
	 * nuBuilder "run" object: a button (or iframe) that opens a form or runs a procedure.
	 *   sob_run_zzzzsys_form_id  form id, procedure id (zzzzsys_php) or report id
	 *   sob_run_type             F form, P procedure, R report ('' = detected from the id)
	 *   sob_run_id               record id: '' = browse, -1 = new record, value or #hash# = that record
	 *   sob_run_filter           browse filter (always-applied search words)
	 *   sob_run_method           b button, i iframe
	 *   sob_run_target           0 new breadcrumb, 1 current breadcrumb, 2 new tab, 3 popup
	 */
	private function run(array $o, string $common, string $cls): string
	{
		$label = strip_tags((string)$o['sob_all_label']);
		$run   = self::runInfo($o, $this->hash);
		// a button (or embedded frame) to a form, report or procedure the user may not open is not shown – an empty, hidden
		// placeholder keeps the id for the form's JavaScript (nuHide / nuShow …); the run itself is refused on the server as before
		if ($run['type'] === 'U' && $run['form'] !== '' && !self::runAllowed($run)) return '<span class="nuRunDenied d-none"' . $common
			. ' hidden aria-hidden="true" data-nu-run-denied="1"></span>';   // pivot
		if ($run['type'] === 'U') {
			if ($run['method'] === 'i') return '<iframe class="nuIframe nuIframeUrl ' . h($cls) . '"' . $common . ($run['url'] !== '' ? ' src="' . h($run['url']) . '"' : '')
				. ' title="' . h($label ?: $run['url']) . '" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
			$hint = ['2' => t('run_hint_tab'), '3' => t('run_hint_popup')][$run['target']] ?? '';
			$raw = self::closeFragment((string)$o['sob_all_label']);
			$name = self::nameIfIconOnly($raw, $run['url']);
			if ($hint !== '' && !str_contains($common, ' title="')) $name = $name !== '' ? ' aria-label="' . h($run['url']) . '" title="' . h($hint) . '"' : ' title="' . h($hint) . '"';
			return '<button type="button" class="btn nuFormBtn nuRunButton ' . h($cls) . '"' . $common . ' data-nu-run-type="U" data-nu-run-url="' . h($run['url']) . '"'
				. ' data-nu-run-target="' . h($run['target']) . '"' . self::iconAttr($o) . $name . ($hint !== '' ? ' data-nu-run-hint="' . h($hint) . '"' : '') . '>'
				. self::withIcon('<span class="nuButtonLabel">' . $raw . '</span>', $o, $raw) . '</button>';
		}
		if (!self::runAllowed($run)) return '<span class="nuRunDenied d-none"' . $common . ' hidden aria-hidden="true" data-nu-run-denied="1"></span>';
		// a page form in an iframe: its own output directly, with the opening form and record (pf / pr)
		if ($run['method'] === 'i' && $run['type'] === 'F' && $run['form'] !== '' && ($pm = NuFormMeta::load($run['form'])) && $pm->isPage()) {
			$src = NuPage::rawUrl($pm, ['r' => $run['record'], 'ps' => self::$scope ?: null, 'pf' => $this->meta->id, 'pr' => $this->recordId !== '' && $this->recordId !== '-1' ? $this->recordId : null]);
			return '<iframe class="nuIframe nuPageFrame ' . h($cls) . '"' . $common . ' src="' . h($src) . '" title="' . h($label ?: $pm->description()) . '" data-nu-height="fixed"></iframe>';
		}
		if ($run['method'] === 'i' && $run['type'] === 'F' && $run['form'] !== '' && NuFormMeta::load($run['form'])) {
			$src = nu_url('form', ['f' => $run['form'], 'r' => $run['record'], 'rf' => $run['filter'], 'iframe' => '1', 'ps' => self::$scope ?: null]);
			// data-nu-src: the runtime sets src once its functions exist – a framed form's code that calls parent.nuSetValue()
			// at load (Forte's Files form) ran before the parent page's scripts when the frame loaded first
			return '<iframe class="nuIframe ' . h($cls) . '"' . $common . ' data-nu-src="' . h($src) . '" title="' . h($label ?: 'iframe') . '"></iframe>';
		}
		if ($run['method'] === 'i' && $run['type'] === 'R' && $run['code'] !== '') {    // nuBuilder: the report's launch form, else the PDF
			$src = nu_url('report', ['c' => $run['code'], 'iframe' => '1']);
			return '<iframe class="nuIframe ' . h($cls) . '"' . $common . ' src="' . h($src) . '" title="' . h($label ?: t('rpt_title')) . '"></iframe>';
		}
		if ($run['method'] === 'i' && $run['type'] === 'P' && $run['code'] !== '') {
			return '<iframe class="nuIframe nuIframeProcedure ' . h($cls) . '"' . $common . ' srcdoc="' . h($this->iframeProcedure($o, $run['code'])) . '"'
				. ' data-nu-run-code="' . h($run['code']) . '" title="' . h($label ?: $run['code']) . '"></iframe>';
		}
		if ($run['type'] === 'F' && $run['form'] !== '' && $run['target'] === '0' && NuPage::opensInTab($run['form'])) $run['target'] = '2';   // page forms: new tab
		$data = ' data-nu-run-type="' . h($run['type']) . '" data-nu-run-form="' . h($run['form']) . '" data-nu-run-code="' . h($run['code']) . '"'
			. ' data-nu-run-record="' . h($run['record']) . '" data-nu-run-filter="' . h($run['filter']) . '" data-nu-run-target="' . h($run['target']) . '"'
			. ($run['hidden'] ? ' data-nu-run-hidden="1"' : '');
		// the label is HTML as in nuBuilder (nuRUN: .html(label)) – e.g. only an icon <i class="fa fa-table"></i> (before, the tags
		// were stripped and an icon-only button showed the target's id); the id / code only when the label is really empty
		// an empty label gives an empty button as in nuBuilder (showed the target's description); the object's icon
		// (sob_input_icon) goes inside. Without visible text the target's description is the name for screen readers and the tooltip.
		// No icon of our own any more (as nuBuilder Forte: the ▶ / page / ⧉ icons took room, labels wrapped); a new tab or a
		// popup is said in the tooltip instead (data-nu-run-hint – nuruntime.js adds the label when it is cut off).
		$raw = self::closeFragment((string)$o['sob_all_label']);
		$fallback = $run['type'] === 'F' && $run['form'] !== '' && ($fm = NuFormMeta::load($run['form'])) ? $fm->description() : ($run['form'] ?: $run['code']);
		$hint = ['2' => t('run_hint_tab'), '3' => t('run_hint_popup')][$run['target']] ?? '';
		$name = self::nameIfIconOnly($raw, $fallback);
		if ($hint !== '' && !str_contains($common, ' title="'))                 // an own title (object attributes) stays
			$name = $name !== '' ? ' aria-label="' . h($fallback) . '" title="' . h($fallback . ' – ' . $hint) . '"' : ' title="' . h($hint) . '"';
		// nuBuilder Forte's onclick of the run button (nuRUNGetOnClickEvent: nuForm(…) / nuPopup(…) / nuRunReport(…) / nuRunPHP(…)) – form
		// code reads or rewrites it, e.g. replaces a #name# of the record id with a value it found; nuRunButton() keeps the
		// leave question of nuBuilder Next. An onclick event of the object follows it in the same attribute, as in Forte
		// (nuAddJSObjectEvents: run code + ';' + event) – before, the event replaced the run code and a button whose event
		// disables it (nuButtonLoading) only spun and never opened its form
		$onclick = '';
		$own = (string)($this->meta->events[$o['zzzzsys_object_id']]['onclick'] ?? '');
		if ($own !== '') $common = (string)preg_replace('/\sonclick="[^"]*"/i', '', $common, 1);
		if (!preg_match('/\sonclick=/i', $common)) {
			$q = static fn(string $v): string => "'" . str_replace(['\\', "'", "\n", "\r"], ['\\\\', "\\'", ' ', ' '], $v) . "'";
			$call = match ($run['type']) {
				'F' => $run['form'] === '' ? '' : ($run['target'] === '3'
					? 'nuPopup(' . $q($run['form']) . ',' . $q($run['record']) . ',' . $q($run['filter']) . ')'
					: 'nuForm(' . $q($run['form']) . ',' . $q($run['record']) . ',' . $q($run['filter']) . ', \'\',' . $q($run['target']) . ')'),
				'R' => $run['code'] === '' ? '' : 'nuRunReport(' . $q($run['code']) . ')',
				'P' => $run['code'] === '' ? '' : ($run['hidden'] ? 'nuRunPHPHidden(' : 'nuRunPHP(') . $q($run['code']) . ')',
				default => '',
			};
			if ($call !== '') $onclick = ' data-nu-run-onclick="1" onclick="' . h('nuRunButton(this, event, function () { ' . $call . '; })' . ($own !== '' ? ';' . $own : '')) . '"';
			elseif ($own !== '') $onclick = ' onclick="' . h($own) . '"';
		}
		return '<button type="button" class="btn nuFormBtn nuRunButton ' . h($cls) . '"' . $common . $data . $onclick . self::iconAttr($o) . $name
			. ($hint !== '' ? ' data-nu-run-hint="' . h($hint) . '"' : '') . '>'
			. self::withIcon('<span class="nuButtonLabel">' . $raw . '</span>', $o, $raw) . '</button>';
	}

	/**
	 * Output of a procedure shown in an iframe run object (nuBuilder: nurunphp.php in the iframe) – run while the form is rendered,
	 * with the form's hash variables, access rights checked as for a run button. Errors appear inside the iframe.
	 */
	private function iframeProcedure(array $o, string $code): string
	{
		$hash = ['OBJECT_ID' => (string)$o['zzzzsys_object_id']] + $this->hash;
		$r = NuPhp::isolated(static fn() => NuPhp::procedure($code, $hash));
		$err = !($r['result']['ok'] ?? false) ? (string)($r['result']['error'] ?? '') : ($r['errors'][0]['message'] ?? null);
		if ($err === null) return $r['output'];
		error_log('nuBuilder Next iframe procedure ' . $o['sob_all_id'] . ': ' . $err);
		return '<!doctype html><meta charset="utf-8"><body style="font:14px system-ui,sans-serif;color:#842029;background:#f8d7da;margin:0;padding:.75rem">' . h($err) . '</body>';
	}

	// ================================================================= subform grid

	private function subform(array $o): string
	{
		$sub = NuFormMeta::load((string)$o['sob_subform_zzzzsys_form_id']);
		$sf  = (string)$o['sob_all_id'];
		if (!$sub) {
			$which = trim((string)$o['sob_subform_zzzzsys_form_id']);
			// a sub-form just added: no form chosen yet – a hint instead of an error
			return '<div class="alert alert-' . ($which === '' ? 'secondary nuSfNoForm' : 'warning') . '" id="' . h($sf) . '">'
				. h($which === '' ? t('form_sf_no_form') : t('form_err_subform_missing', $which)) . '</div>';
		}

		$cols = array_values(array_filter($sub->objects, static fn($so) => !in_array($so['sob_all_type'], ['contentbox', 'subform'], true) && !NuFieldAccess::withheld($so)));   // withheld: no column
		usort($cols, static fn($a, $b) => [(int)$a['sob_all_order'], (int)$a['sob_all_left']] <=> [(int)$b['sob_all_order'], (int)$b['sob_all_left']]);
		$canAdd    = (string)$o['sob_subform_add'] !== '0' && $this->editable();     // a read-only record (no save right): no blank row, no delete boxes (review D6)
		$canDelete = (string)$o['sob_subform_delete'] !== '0' && $this->editable();
		$sfEvents  = $this->meta->events[$o['zzzzsys_object_id']] ?? [];

		// "Fit columns to the width" (sob_all_json nunext.fit): widths as shares of the visible columns' total, table 100 % wide
		// with table-layout fixed; each column keeps at least 60 % of its designed width (min 50 px) – below that the table scrolls as before
		$fit = strtolower(trim((string)$o['sob_subform_type'])) !== 'f' && !empty(($o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null))['fit']);
		$colW = static fn(array $c): int => max(30, (int)$c['sob_all_width'] + ($c['sob_all_type'] === 'lookup' ? self::lookupDescWidth($c) + 40 : 0)) + 4;
		$fitTotal = 0; $fitMin = $canDelete ? 40 : 0;
		if ($fit) foreach ($cols as $c) if (!NuRecord::hiddenFor($c)) { $fitTotal += $colW($c); $fitMin += max(50, (int)round($colW($c) * .6)); }
		$fit = $fit && $fitTotal > 0;
		$head = '';
		foreach ($cols as $c) {
			$hidden = NuRecord::hiddenFor($c);
			if ($fit) {
				$pct = $hidden ? 0 : round($colW($c) / $fitTotal * 100, 3);
				$head .= '<th id="title_' . h($sf . $c['sob_all_id']) . '" class="nuSubformTitle' . ((string)$c['sob_all_validate'] === '1' ? ' nuBlank' : '') . '" data-nu-field="' . h($c['sob_all_id']) . '" data-nu-obj="'
					. h((string)$c['zzzzsys_object_id']) . '" data-nu-sf-form="' . h((string)$o['sob_subform_zzzzsys_form_id']) . '" style="width:' . $pct . '%'
					. ($hidden ? ';display:none' : '') . '">'
					. self::closeFragment((string)$c['sob_all_label']) . $this->marks($c) . '</th>';
				continue;
			}
			// + 4 px = the cell's side padding (2 px each, nuform.css): the control gets the object's width as in nuBuilder Forte
			$w = max(30, (int)$c['sob_all_width'] + ($c['sob_all_type'] === 'lookup' ? self::lookupDescWidth($c) + 40 : 0)) + 4;
			$head .= '<th id="title_' . h($sf . $c['sob_all_id']) . '" class="nuSubformTitle' . ((string)$c['sob_all_validate'] === '1' ? ' nuBlank' : '') . '" data-nu-field="' . h($c['sob_all_id']) . '" data-nu-obj="'
				. h((string)$c['zzzzsys_object_id']) . '" data-nu-sf-form="' . h((string)$o['sob_subform_zzzzsys_form_id']) . '" style="min-width:' . $w
				. 'px;width:' . $w . 'px' . ($hidden ? ';display:none' : '') . '" title="' . h(trim(html_entity_decode(strip_tags((string)$c['sob_all_label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) . '">'
				// the title is cut to the column (as nuBuilder Forte's fixed-width titles): a longer label must not widen the column
				. '<span class="nuSfTitleText" style="width:' . max(1, $w - 8) . 'px">' . self::closeFragment((string)$c['sob_all_label']) . $this->marks($c) . '</span></th>';
		}
		if ($canDelete) $head .= '<th class="nuSubformDeleteTitle" style="width:40px" title="' . h(t('delete'))
			. '"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">' . h(t('delete')) . '</span></th>';

		$isForm = strtolower(trim((string)$o['sob_subform_type'])) === 'f';
		$rowFn0 = $isForm
			? fn(string $row, ?array $data) => $this->subformFormRow($sub, $sf, $cols, $row, $data, $canDelete, $sfEvents)
			: fn(string $row, ?array $data) => $this->subformRow($sub, $sf, $cols, $row, $data, $canDelete, $sfEvents);

		$failed = '';
		try {
			$rows = NuRecord::subformRows($o, $this->recordId);
		} catch (Throwable $e) {                                         // as nuBuilder Forte: only the blank row is shown – with a message that rows are missing
			$rows = [];
			$failed = '<div class="alert alert-danger d-flex flex-wrap align-items-center gap-2 py-2 mb-2 nuSfFailed" role="alert"><span><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>'
				. h(t('form_sf_failed')) . '</span><button type="button" class="btn btn-sm btn-outline-danger nuSfRetry">' . h(t('form_sf_retry')) . '</button></div>';
			error_log('nuBuilder Next sub-form ' . $o['sob_all_id'] . ': ' . $e->getMessage());
			if (class_exists('NuDebugLog')) NuDebugLog::write('Subform ' . $o['sob_all_id'] . ":\n" . $e->getMessage());
		}
		// the lookups of all rows in one statement per lookup column (NuLookup::prime) – they were read row by row
		if (count($rows) > 1) {
			foreach ($cols as $c) {
				if ($c['sob_all_type'] !== 'lookup') continue;
				$ids = [];
				foreach ($rows as $r) $ids[] = (string)$this->columnValue($r, (string)$c['sob_all_id']);
				NuLookup::prime($c, $ids, $this->hash);
			}
		}
		// each row is drawn with its own hash, as nuBuilder Forte (nuGetSubformRecords): #RECORD_ID# = the row's key (-1 in the blank row)
		$pkCol = $sub->primaryKey();
		$rowFn = fn(string $row, ?array $data) => $this->inRow($data, $pkCol, fn() => $rowFn0($row, $data));
		$body = '';
		foreach ($rows as $i => $r) $body .= $rowFn(sprintf('%03d', $i), $r);
		if ($canAdd) $body .= $rowFn(sprintf('%03d', count($rows)), null);
		$template = $canAdd ? '<template id="' . h($sf) . 'Template">' . $rowFn('__ROW__', null) . '</template>' : '';

		$fields = $formats = [];
		foreach ($cols as $c) {
			if (($c['sob_all_type'] === 'display' || in_array($c['sob_all_type'], NuRecord::SAVED_TYPES, true)) && $c['sob_input_type'] !== 'button') {
				$fields[] = (string)$c['sob_all_id'];
				$formats[(string)$c['sob_all_id']] = $this->formatOf($c);
			}
		}
		$this->clientSubforms[$sf] = [
			'object_id' => $o['zzzzsys_object_id'], 'form_id' => $sub->id, 'fields' => $fields, 'formats' => $formats,
			'add' => $canAdd, 'delete' => $canDelete, 'foreign_key' => (string)$o['sob_subform_foreign_key'], 'primary_key' => $sub->primaryKey(),
			'table' => trim((string)$o['sob_subform_table']) ?: $sub->table(), 'events' => array_keys($sfEvents),
		];

		if ($failed !== '') $this->clientSubforms[$sf]['failed'] = 1;        // totals of its rows are not calculated (and not saved)

		$h = (int)$o['sob_all_height'];
		if ($isForm) {
			return '<div class="nuSubform nuSubformForm" id="' . h($sf) . '"' . $this->tabAttr($o) . ' data-nu-subform="' . h($sf) . '" data-nu-object-id="'
				. h($o['zzzzsys_object_id']) . '" style="width:100%">' . $failed
				. '<div class="nuSubformScroll" id="' . h($sf) . 'scrollDiv"' . ($h > 0 ? ' style="max-height:' . max(120, $h) . 'px"' : '') . '>'
				. '<div class="nuSubformBody">' . $body . '</div></div>' . $template . '</div>';
		}
		// phones (usability review G15): each row a small card with the column titles as labels – unless nunext.phone = 'table'
		$phCards = ((($o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null))['phone'] ?? '') !== 'table') ? ' nuSfPhCards' : '';
		// width / height inline (100 % of the wrapper = the object's size) as nuBuilder Forte sets them on its sub-form div: a style of the
		// application for .nuSubform (display, width …) must not shrink the box to its columns
		return '<div class="nuSubform" id="' . h($sf) . '"' . $this->tabAttr($o) . ' data-nu-subform="' . h($sf) . '" data-nu-object-id="' . h($o['zzzzsys_object_id'])
			. '" style="width:100%">' . $failed
			. '<div class="nuSubformScroll" id="' . h($sf) . 'scrollDiv"' . ($h > 0 ? ' style="max-height:' . max(80, $h) . 'px"' : '') . '>'
			. '<table class="table table-sm align-middle mb-0 nuSubformTable' . $phCards . ($fit ? ' nuSubformFit" style="min-width:' . $fitMin . 'px' : '')
				. '"><thead><tr>' . $head . '</tr></thead><tbody class="nuSubformBody">' . $body . '</tbody></table></div>'
			. $template . '</div>';
	}

	/**
	 * Runs $draw with the hash of one sub-form row: its columns (as text) over the form's hash, RECORD_ID = the row's key, '-1' for the
	 * blank row – nuBuilder Forte sets $_POST['nuHash']['RECORD_ID'] per row, so Display / Select SQL and HTML of a row see that row.
	 * The columns go over the form's values as in nuSubformRefreshDisplayObject (row values first).
	 */
	private function inRow(?array $data, string $pkCol, callable $draw): string
	{
		$keep = $this->hash;
		$keepPage = $this->pageHash;
		$row = [];
		foreach ($data ?? [] as $k => $v) if (is_string($k) && (is_scalar($v) || $v === null)) $row[$k] = (string)$v;
		$id = $data !== null ? (string)($data[$pkCol] ?? '') : '-1';
		$this->hash = ['RECORD_ID' => $id] + $row + $keep;
		$this->pageHash = ['RECORD_ID' => $id] + $keepPage;           // HTML objects: only the key – the row's columns may be withheld
		try { return $draw(); } finally { $this->hash = $keep; $this->pageHash = $keepPage; }
	}

	private function subformRow(NuFormMeta $sub, string $sf, array $cols, string $row, ?array $data, bool $canDelete, array $sfEvents): string
	{
		$prefix = $sf . $row;
		$pk     = $data !== null ? (string)($data[$sub->primaryKey()] ?? '') : '';
		$html   = '<tr id="' . h($prefix) . '" class="nuSubformRow' . ($data === null ? ' nuNewRow' : '') . '" data-nu-subform="' . h($sf) . '" data-nu-row="' . h($row) . '"'
			. ' data-nu-prefix="' . h($prefix) . '" data-nu-primary-key="' . h($pk) . '">';
		foreach ($cols as $c) {
			$value  = $data !== null ? $this->columnValue($data, (string)$c['sob_all_id']) : '';
			$hidden = NuRecord::hiddenFor($c);
			$events = $this->eventsOfMeta($sub, $c);
			// nuBuilder Forte puts a row's objects straight into the row (<prefix>nuRECORD with data-nu-primary-key): form code that reads
			// event.target.parentNode's id and then its data-nu-primary-key finds both on the cell. The id is Forte's row holder
			// <prefix>nuRECORD on every cell of the row (Forte code cuts the sub-form id and row number from it) and holds no field name, so
			// selectors such as [id^="<sub-form>"][id*="<field>"] find only the field itself (was <prefix><field>_nucell)
			$html  .= '<td class="nuSubformCell" id="' . h($prefix) . 'nuRECORD" data-nu-primary-key="' . h($pk) . '" data-nu-label="'
				. h(NuHtmlClean::cellText((string)$c['sob_all_label'])) . '"' . ($hidden ? ' style="display:none"' : '') . '>'
				. $this->control($c, $prefix, $value, in_array($c['sob_all_type'], ['textarea', 'editor'], true) ? 'height:' . max(30, (int)$c['sob_all_height']) . 'px;' : '', $events) . '</td>';
		}
		if ($canDelete) {
			$click = isset($sfEvents['clickdelete']) ? ' onclick="' . h($sfEvents['clickdelete']) . '"' : '';
			$html .= '<td class="nuSubformDeleteCell" data-nu-label="' . h(t('delete')) . '"><input type="checkbox" class="form-check-input nuSubformDelete" id="' . h($prefix) . 'nuDelete"'
				. ' data-nu-checkbox="' . h($sf) . '" data-nu-prefix="' . h($prefix) . '"' . $click . ' aria-label="' . h(t('delete')) . '"'
				. ($data === null ? ' checked' : '') . '></td>';   // the blank new row: ticked as in nuBuilder Forte, cleared once it is edited
		}
		return $html . '</tr>';
	}

	/** One subform record as a small form (sob_subform_type = 'f'), laid out like the auto layout. */
	private function subformFormRow(NuFormMeta $sub, string $sf, array $cols, string $row, ?array $data, bool $canDelete, array $sfEvents): string
	{
		$prefix = $sf . $row;
		$pk     = $data !== null ? (string)($data[$sub->primaryKey()] ?? '') : '';
		$tree   = NuLayout::build($cols, 'auto');
		$inner  = '';
		foreach ($tree['rows'] as $items) {
			$inner .= '<div class="row g-2">';
			foreach ($items as $it) {
				$c      = $it['obj'];
				$field  = (string)$c['sob_all_id'];
				$value  = $data !== null ? $this->columnValue($data, $field) : '';
				$hidden = NuRecord::hiddenFor($c);
				$label  = trim((string)$c['sob_all_label']) !== '' && !in_array($c['sob_all_type'], ['word', 'html'], true) && $c['sob_input_type'] !== 'button'
					? '<label class="form-label nuLabel" id="label_' . h($prefix . $field) . '" for="'
						. h($prefix . $field . ($c['sob_all_type'] === 'lookup' ? 'code' : '')) . '">' . self::closeFragment((string)$c['sob_all_label']) . $this->marks($c) . '</label>'
					: '';
				$control = $this->control($c, $prefix, $value, LayoutSize::flowStyle($c), $this->eventsOfMeta($sub, $c));
				if ($c['sob_all_type'] === 'input' && $c['sob_input_type'] === 'checkbox') {
					$control = '<div class="form-check nuCheckWrap">' . $control . str_replace('form-label nuLabel', 'form-check-label nuLabel', $label) . '</div>';
					$label = '';
				}
				$inner .= '<div class="col-12 col-md-' . $it['span'] . ' nuCell"' . ($hidden ? ' style="display:none"' : '') . ' id="nuw_' . h($prefix . $field) . '">'
					. $label . $control . '</div>';
			}
			$inner .= '</div>';
		}
		$del = '';
		if ($canDelete) {
			$click = isset($sfEvents['clickdelete']) ? ' onclick="' . h($sfEvents['clickdelete']) . '"' : '';
			$del = '<div class="form-check form-switch ms-auto mb-0"><input type="checkbox" class="form-check-input nuSubformDelete" role="switch" id="' . h($prefix) . 'nuDelete"'
				. ' data-nu-checkbox="' . h($sf) . '" data-nu-prefix="' . h($prefix) . '"' . $click . '>'
				. '<label class="form-check-label small" for="' . h($prefix) . 'nuDelete">' . h(t('delete')) . '</label></div>';
		}
		return '<div id="' . h($prefix) . '" class="nuSubformRow nuSubformCard' . ($data === null ? ' nuNewRow' : '') . '" data-nu-subform="' . h($sf) . '" data-nu-row="' . h($row) . '"'
			. ' data-nu-prefix="' . h($prefix) . '" data-nu-primary-key="' . h($pk) . '">'
			. '<div class="nuSubformCardHead d-flex align-items-center gap-2"><span class="small text-body-secondary nuSubformCardNo">'
			. ($data === null ? '<i class="bi bi-plus-circle me-1"></i>' . h(t('new')) : '#' . ((int)$row + 1)) . '</span>' . $del . '</div>'
			. $inner . '</div>';
	}

	// ================================================================= values & helpers

	private function valueOf(array $o): mixed
	{
		$f = (string)$o['sob_all_id'];
		if ($o['sob_all_type'] === 'display') return $this->display($o);
		$v = $this->columnValue($this->row, $f);
		// nuBuilder Forte (4.7, nuApplyAttributes): an attribute value=… is the default of a NEW record only
		if ($v === '' && $this->recordId === '-1' && in_array($o['sob_all_type'], ['input', 'textarea', 'select', 'lookup'], true)
			&& ($d = self::attribute($o, 'value')) !== null) return $d;
		return $v;
	}

	private function columnValue(array $row, string $field): string
	{
		// demo mode: password hashes and secret columns are never sent to the browser (NuSecurity::demoMask)
		if (array_key_exists($field, $row)) return (string)(NuSecurity::demoMask($field, $row[$field]) ?? '');
		foreach ($row as $k => $v) if (strcasecmp((string)$k, $field) === 0) return (string)(NuSecurity::demoMask($field, $v) ?? '');
		return '';
	}

	private function formatOf(array $o): string
	{
		if ($o['sob_all_type'] === 'calc') return (string)$o['sob_calc_format'];
		if ($o['sob_all_type'] !== 'input') return '';
		$f = trim((string)$o['sob_input_format']);
		return match ((string)$o['sob_input_type']) {
			'nuDate', 'nuNumber' => $f,
			'text', 'tel', 'search', '' => str_starts_with($f, 'T|') ? $f : '',
			default => '',
		};
	}

	/** Placeholder of a text mask: placeholders become _ (literals stay). */
	private static function maskPlaceholder(string $mask): string
	{
		return implode('', array_map(static fn($t) => $t[0] === 'L' ? $t[1] : '_', NuFormat::maskTokens($mask)));
	}

	/** readonly / hidden from sob_all_access (0 editable, 1 readonly, 2 hidden, 3 hidden for users, 4 hidden for users + readonly for globeadmin) */
	private function access(array $o): array
	{
		$a = NuRecord::accessOf($o);
		$isAdmin = (bool)NuAuth::user()['globeadmin'];
		$fa = NuFieldAccess::resolve($o)[1] !== null;          // a field data access rule decides, else nuBuilder's access as before
		$ro = $fa ? NuFieldAccess::readonly($o, $this->recordId === '-1') : ($a === '1' || ($a === '4' && $isAdmin));
		return ['readonly' => $ro || !$this->editable(), 'hidden' => NuRecord::hiddenFor($o)];
	}

	private bool $readonlyForm = false;

	public function setReadonly(bool $ro): void
	{
		$this->readonlyForm = $ro;
	}

	private function editable(): bool
	{
		return !$this->readonlyForm;
	}

	private function eventsOf(array $o, string $where): string
	{
		return $this->eventsOfMeta($this->meta, $o);
	}

	private function eventsOfMeta(NuFormMeta $meta, array $o): string
	{
		$out = '';
		foreach ($meta->events[$o['zzzzsys_object_id']] ?? [] as $ev => $js) {
			if (!preg_match('/^on[a-z]+$/', $ev) || $o['sob_all_type'] === 'subform') continue;     // subform events are handled by the runtime
			$out .= ' ' . $ev . '="' . h($js) . '"';
		}
		return $out;
	}

	private function attributes(array $o): string
	{
		$raw = trim((string)($o['sob_input_attribute'] ?? ''));   // older nuBuilder tables / drafts may lack the column
		if ($raw === '') return '';
		$out = '';
		foreach (preg_split('/,(?=\s*[A-Za-z_:][-A-Za-z0-9_:.]*\s*(=|,|$))/', $raw) as $part) {
			$part = trim($part);
			if ($part === '') continue;
			[$k, $v] = array_pad(explode('=', $part, 2), 2, null);
			$k = trim($k);
			if (!preg_match('/^[A-Za-z_:][-A-Za-z0-9_:.]*$/', $k) || preg_match('/^on/i', $k)) continue;
			// value = the default of a new record (nuBuilder Forte's nuApplyAttributes, valueOf()) – never an HTML attribute that would come
			// before the field's own value and win over the stored one; id / type are the object's own
			if (in_array(strtolower($k), ['value', 'id', 'type'], true)) continue;
			if ($v !== null) { $v = trim($v); if (preg_match('/^(["\'])(.*)\1$/s', $v, $q)) $v = $q[2]; }   // one pair of quotes, not every quote at the ends
			$out .= ' ' . $k . ($v !== null ? '="' . h($v) . '"' : '');
		}
		return $out;
	}

	/** The value of one attribute of the object's Attributes (sob_input_attribute), or null. */
	public static function attribute(array $o, string $name): ?string
	{
		$raw = trim((string)($o['sob_input_attribute'] ?? ''));
		if ($raw === '') return null;
		foreach (preg_split('/,(?=\s*[A-Za-z_:][-A-Za-z0-9_:.]*\s*(=|,|$))/', $raw) as $part) {
			[$k, $v] = array_pad(explode('=', trim($part), 2), 2, null);
			if (strcasecmp(trim((string)$k), $name) !== 0 || $v === null) continue;
			$v = trim($v);
			return preg_match('/^(["\'])(.*)\1$/s', $v, $q) ? $q[2] : $v;
		}
		return null;
	}

	private function styleAttr(array $o): string
	{
		return $o['sob_all_style_type'] === 'CSS' && trim((string)$o['sob_all_style']) !== '' ? ' style="' . h($o['sob_all_style']) . '"' : '';
	}

	/** contentbox "Class" style: JSON {"nuContentBoxTitle": cls, "nuContentBoxContent": cls} or plain class names */
	private function styleClasses(array $o): array
	{
		$out = ['title' => '', 'content' => ''];
		if ($o['sob_all_style_type'] !== 'Class') return $out;
		$d = json_decode((string)$o['sob_all_style'], true);
		if (is_array($d)) {
			$out['title']   = (string)($d['nuContentBoxTitle'] ?? '');
			$out['content'] = (string)($d['nuContentBoxContent'] ?? '');
		} else {
			$out['content'] = (string)$o['sob_all_style'];
		}
		return $out;
	}

	/**
	 * Options of a select – the formats of nuBuilder Forte (SQL, SHOW TABLES, %LANGUAGES%, JSON list, value|text list; NuSelectSource).
	 * Hash variables: bound in SQL, filled in as text in lists (as nuBuilder Forte).
	 */
	public function options(array $o): array
	{
		$src = trim((string)$o['sob_select_sql']);
		$proc = trim((string)($o['sob_select_procedure'] ?? ''));
		// a source that names a hash variable of the row (sub-form rows: RECORD_ID and the row's columns) is read per row
		$key = $o['zzzzsys_object_id'];
		if ($proc !== '') $key .= '|' . ($this->hash['RECORD_ID'] ?? '');
		elseif (preg_match_all('/#([A-Za-z_][A-Za-z0-9_]*)#/', $src, $m)) {
			$used = [];
			$lc = array_change_key_case($this->hash);              // #record_id# works too
			foreach (array_unique($m[1]) as $n) $used[$n] = $this->hash[$n] ?? $lc[strtolower($n)] ?? null;
			$key .= '|' . md5(serialize($used));
		}
		if (isset($this->selectCache[$key])) return $this->selectCache[$key];
		if ($proc !== '') return $this->selectCache[$key] = $this->selectProcedure($o, $proc);   // nuBuilder Forte 4.9
		try {
			$opts = NuSelectSource::options($src, ['OBJECT_ID' => (string)$o['zzzzsys_object_id']] + $this->hash);
		} catch (Throwable $e) {
			error_log('nuBuilder Next select ' . $o['sob_all_id'] . ': ' . $e->getMessage());
			$opts = [['', '⚠ ' . (NuAuth::user()['globeadmin'] ? $e->getMessage() : t('form_err_options'))]];
		}
		// texts of a fixed list in the reader's language (zzzzsys_translate – nuBuilder Forte shows them as entered); the values stay
		if (NuTranslate::active() && NuSelectSource::isFixed($src)) foreach ($opts as $i => $op) $opts[$i][1] = NuTranslate::text($op[1]);
		return $this->selectCache[$key] = $opts;
	}

	/**
	 * Value of a display object: its procedure (sob_display_procedure, like nuBuilder: what the PHP code echoes) or else the
	 * columns of the first row of sob_display_sql, one per line. Used on load and by nuRefreshDisplayObject.
	 */
	public function display(array $o): string
	{
		// asked twice while one field is drawn (its value, then its markup): once per object and hash
		$key = (string)$o['zzzzsys_object_id'] . '|' . md5(serialize($this->hash));
		return $this->displayed[$key] ??= $this->displayNow($o);
	}

	/** @var array<string, string> */
	private array $displayed = [];

	private function displayNow(array $o): string
	{
		$hash = ['OBJECT_ID' => (string)$o['zzzzsys_object_id']] + $this->hash;
		$proc = trim((string)($o['sob_display_procedure'] ?? ''));
		if ($proc !== '') return $this->displayProcedure($o, $proc, $hash);
		$sql = trim((string)$o['sob_display_sql']);
		if ($sql === '') return '';
		try {
			// nuBuilder Forte: every column of the first row, one per line (rtrim(implode("\n", row)))
			$r = nu_db()->run(NuHash::replace($sql, $hash, NuHash::SQL))->fetch(PDO::FETCH_NUM);
			return $r === false ? '' : rtrim(implode("\n", array_map(static fn($v) => (string)$v, $r)), "\n");
		} catch (Throwable $e) {
			return self::displayError($o, $e->getMessage() . "\n\n" . $sql);
		}
	}

	/**
	 * A Display object whose SQL / procedure fails stays empty, as in nuBuilder Forte – form code tests its value (`x.value != ''`), so a
	 * message in the value enabled buttons it should not; the error goes to the Debug results (Forte: nuRunQuery's debug entry).
	 */
	private static function displayError(array $o, string $message): string
	{
		error_log('nuBuilder Next display ' . $o['sob_all_id'] . ': ' . $message);
		if (class_exists('NuDebugLog')) NuDebugLog::write('Display ' . $o['sob_all_id'] . ":\n" . $message);
		return '';
	}

	/** Form setting: a stored value missing from a drop-down's options shows nothing chosen (as nuBuilder Forte), not a greyed entry. */
	private function staleEmpty(): bool
	{
		return ($this->meta->settings()['select_stale'] ?? '') === 'empty';
	}

	/**
	 * Options of a select from its procedure (sob_select_procedure, nuBuilder Forte 4.9): what the procedure leaves in $result –
	 * rows [value, text] (a row with one value is both), plain values, or a text in one of the formats of sob_select_sql.
	 * @return list<array{0: string, 1: string}>
	 */
	private function selectProcedure(array $o, string $proc): array
	{
		$admin = (bool)(NuAuth::user()['globeadmin'] ?? false);
		try {
			$php = nu_db()->one('SELECT sph_code, sph_php FROM zzzzsys_php WHERE zzzzsys_php_id = ? OR sph_code = ?', [$proc, $proc]);
		} catch (Throwable) {
			$php = null;
		}
		if (!$php) {
			error_log('nuBuilder Next select ' . $o['sob_all_id'] . ': procedure not found: ' . $proc);
			return [['', $admin ? '⚠ ' . t('form_err_proc_missing', $proc) : '']];
		}
		$hash = ['OBJECT_ID' => (string)$o['zzzzsys_object_id'], 'PROCEDURE_CODE' => (string)$php['sph_code']] + $this->hash;
		$r = NuPhp::isolated(static function () use ($php, $hash) {
			NuPhp::run((string)$php['sph_php'], $hash, (string)$php['sph_code']);
			return NuPhp::$result;
		});
		if (($err = $r['errors'][0]['message'] ?? null) !== null) {
			error_log('nuBuilder Next select ' . $o['sob_all_id'] . ': ' . $err);
			return [['', $admin ? '⚠ ' . $err : t('form_err_options')]];
		}
		$res = $r['result'];
		if (is_string($res)) {
			try { return NuSelectSource::options($res, $hash); } catch (Throwable) { return []; }
		}
		$out = [];
		foreach (is_iterable($res) ? $res : [] as $row) {
			if (is_object($row)) $row = (array)$row;
			if (is_array($row)) {
				$row = array_values($row);
				if (!$row) continue;
				$out[] = [(string)$row[0], (string)($row[1] ?? $row[0])];
			} elseif (is_scalar($row)) {
				$out[] = [(string)$row, (string)$row];
			}
		}
		return $out;
	}

	/**
	 * Runs the display procedure (by id or code) and returns its output. As in nuBuilder no access check – the procedure belongs to
	 * the form; demo mode still blocks writes. The procedure runs isolated: what it collects (errors, JavaScript, properties) does not
	 * leak into the form's own NuPhp state.
	 */
	private function displayProcedure(array $o, string $proc, array $hash): string
	{
		try {
			$php = nu_db()->one('SELECT sph_code, sph_php FROM zzzzsys_php WHERE zzzzsys_php_id = ? OR sph_code = ?', [$proc, $proc]);
		} catch (Throwable $e) {
			$php = null;
		}
		if (!$php) {
			return self::displayError($o, t('form_err_proc_missing', $proc));
		}
		$r = NuPhp::isolated(static fn() => NuPhp::run((string)$php['sph_php'], $hash + ['PROCEDURE_CODE' => (string)$php['sph_code']], (string)$php['sph_code']));
		$out = $r['output'];
		$err = $r['errors'][0]['message'] ?? null;
		if ($err !== null) {
			return self::displayError($o, $err);
		}
		return $out;
	}

	private function datalist(array $o, string $id): string
	{
		$src = trim((string)($o['sob_input_datalist'] ?? ''));
		if ($src === '') return '';
		$vals = [];
		if (preg_match('/^\s*SELECT\b/i', $src)) {
			try { $vals = nu_db()->run(NuHash::replace($src, $this->hash, NuHash::SQL))->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $ig) { nu_ignored($ig); }
		} else {
			$d = json_decode($src, true);
			$vals = is_array($d) ? $d : preg_split('/\s*[,\n]\s*/', $src);
		}
		$html = '<datalist id="nuDatalist_' . h($id) . '">';
		foreach ($vals as $v) $html .= '<option value="' . h(is_array($v) ? ($v[0] ?? '') : $v) . '">';
		return $html . '</datalist>';
	}

	/** The last lookupDisplay() found no row for its id. */
	private bool $lookupMissing = false;

	/** Code + description of the record a lookup points to. */
	private function lookupDisplay(array $o, string $pk): array
	{
		$this->lookupMissing = false;
		if ($pk === '') return ['', ''];
		$r = NuLookup::byId($o, $pk, $this->hash);
		$this->lookupMissing = !$r;
		return $r ? [$r['code'], $r['description']] : ['', ''];   // record not found: empty, as nuBuilder Forte
	}

	/** Property scope of the page being rendered (iframes inherit it), see NuProps. */
	public static string $scope = '';

	/** Form properties handed over by the opening form (?ps=<scope key>, values kept in the session). */
	public static function props(): array
	{
		return NuProps::load(is_string($_GET['ps'] ?? null) ? $_GET['ps'] : '')[0];
	}
}

/** Pixel sizes for the absolute layout. */
final class LayoutSize
{
	public static function width(array $o): int
	{
		$w = (int)$o['sob_all_width'];
		if ($o['sob_all_type'] === 'lookup') $w += NuRender::lookupDescWidth($o) + 34;
		if ($o['sob_all_type'] === 'image' && ($w <= 0 || (int)$o['sob_all_height'] <= 0)) return 0;   // size 0 = not shown, as nuBuilder Forte
		return max($w, 10);
	}

	public static function controlStyle(array $o): string
	{
		$type = $o['sob_all_type'];
		$h    = (int)$o['sob_all_height'];
		if ($type === 'lookup') return 'width:' . (int)$o['sob_all_width'] . 'px;';
		if ($type === 'input' && $o['sob_input_type'] === 'checkbox') return '';
		// Uppy: a width in px – nuBuilder's template reads it with nuCSSNumber('width'), also while its tab is hidden ('100%' gave 100 px)
		if (NuRender::isUppy($o)) return 'width:' . max(10, (int)$o['sob_all_width']) . 'px;max-width:100%;height:' . max(18, $h) . 'px;';
		if (in_array($type, ['textarea', 'editor', 'html', 'run', 'word', 'chart'], true) || ($type === 'select' && $h > 40) || NuRender::isUppy($o)) return 'width:100%;height:' . max(18, $h) . 'px;';
		return 'width:100%;';
	}

	public static function flowStyle(array $o): string
	{
		$type = $o['sob_all_type'];
		$h    = (int)$o['sob_all_height'];
		if ($type === 'editor') return 'height:' . max(200, $h) . 'px;';
		// a button keeps its own width, as in the absolute layout (nuform.css --nu-btn-own: a style or class of the form, or the width
		// in a box, goes first) – and a run button its height (it was at least 60 px – the size meant for a run iframe)
		$w = (int)($o['sob_all_width'] ?? 0);
		$own = $w > 0 ? '--nu-btn-own:' . max(26, $w) . 'px;' : '';
		if ($type === 'input' && ($o['sob_input_type'] ?? '') === 'button') return $own;
		if ($type === 'run' && (string)($o['sob_run_method'] ?? '') !== 'i') return $own . ($h > 0 ? 'height:' . max(26, $h) . 'px;' : '');
		if ($type === 'textarea' || $type === 'run' || ($type === 'select' && $h > 40)) return 'height:' . max(60, $h) . 'px;';
		if (($type === 'html' || NuRender::isUppy($o)) && $h > 0) return 'min-height:' . $h . 'px;';
		return '';
	}
}

<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Translations of the documentation and the tutorial. The English files (docs/pages/*.htm, docs/nunext-tutorial.htm) stay the only source
 * of structure, links, ids and code; docs/lang/<language>/pages.json and tutorial.json hold the texts passage by passage:
 * {"<key of the English passage>": "<translation>"}. A passage = a run of text and inline elements inside one block (paragraph, list
 * entry, cell, heading …). The key is made from the English text, so a passage that was changed has no translation any more and is
 * shown in English until it is translated again – a translation is never out of date.
 *
 * Passages are kept in a short form (compact()): `code` for <code>, plain <em> / <strong> / <kbd> …, and numbered tags for elements with
 * attributes (<a1>…</a1>, <i2/>), whose attributes always come from the English file. Tools: php dev/doclang.php.
 */
final class NuDocLang
{
	private const INLINE = ['a', 'abbr', 'b', 'br', 'code', 'em', 'i', 'img', 'kbd', 'q', 'small', 'span', 'strong', 'sub', 'sup'];
	private const SKIP = ['pre', 'svg', 'script', 'style'];
	/** Texts in attributes: the tools of the FAQ, pictures. */
	private const ATTRS = ['alt', 'data-shown', 'data-none', 'data-open', 'data-close', 'data-all', 'data-find', 'data-link', 'data-copied'];

	/** @var array<string, array<string, string>> translation files read in this request */
	private static array $read = [];

	/** Language the texts are shown in: the reader's, or English when he asked for the original. */
	public static function lang(): string
	{
		return empty($_SESSION[NuSess::DOC_ENGLISH]) ? nu_lang() : 'en';
	}

	/** Remember "show the English original" / "show the translation" (?original=1|0 of the help and the tutorial). */
	public static function choose(): void
	{
		if (!isset($_GET['original'])) return;
		if ($_GET['original'] === '1') $_SESSION[NuSess::DOC_ENGLISH] = true;
		else unset($_SESSION[NuSess::DOC_ENGLISH]);
	}

	/** Are there translations in this language at all? */
	public static function available(string $lang): bool
	{
		return $lang !== 'en' && preg_match('/^[a-z]{2}$/', $lang) === 1 && (glob(NU_ROOT . "/docs/lang/$lang/*.json") ?: []) !== [];
	}

	/** Line above the text for readers of another language: how it was translated, and the switch between translation and original. */
	public static function notice(string $route, array $params = []): string
	{
		if (!self::available(nu_lang())) return '';
		$original = self::lang() === 'en';
		return '<div class="small text-body-secondary mb-2" id="nuDocLang"><i class="bi bi-translate me-1" aria-hidden="true"></i>'
			. ($original ? '' : h(t('doc_translated')) . ' ')
			. '<a id="nuDocLangSwitch" href="' . h(nu_url($route, $params + ['original' => $original ? '0' : '1'])) . '">'
			. h(t($original ? 'doc_translation' : 'doc_original')) . '</a></div>';
	}

	/** File with the translations of one English file (all documentation pages share one). */
	public static function file(string $lang, string $name): string
	{
		return NU_ROOT . '/docs/lang/' . $lang . '/' . ($name === 'nunext-tutorial.htm' ? 'tutorial' : 'pages') . '.json';
	}

	/** @return array<string, string> key => translation */
	public static function texts(string $lang, string $name): array
	{
		if ($lang === 'en' || !preg_match('/^[a-z]{2}$/', $lang)) return [];
		$f = self::file($lang, $name);
		if (isset(self::$read[$f])) return self::$read[$f];
		$j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
		return self::$read[$f] = is_array($j) ? array_filter($j, 'is_string') : [];
	}

	/** Read the translation files again (tools that write them). */
	public static function forget(): void
	{
		self::$read = [];
	}

	public static function dom(string $html): DOMDocument
	{
		$dom = new DOMDocument();
		$old = libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($old);
		return $dom;
	}

	/** The HTML of one file in the reader's language (the <section> of a documentation page). */
	public static function html(string $html, string $name, string $lang): string
	{
		$texts = self::texts($lang, $name);
		if (!$texts) return $html;
		$dom = self::dom($html);
		self::apply($dom, $texts, $lang);
		$out = '';
		foreach ($dom->getElementsByTagName('body')->item(0)->childNodes ?? [] as $n) $out .= $dom->saveHTML($n);
		return $out;
	}

	/** Put the translations into a parsed file; what has none keeps its English text, marked lang="en". @param array<string, string> $texts */
	public static function apply(DOMDocument $dom, array $texts, string $lang): void
	{
		if (!$texts) return;
		$swiss = $lang === 'de' && nu_lang_variant() === 'de-CH';
		foreach (self::passages($dom) as $p) {
			$tr = $texts[$p['key']] ?? null;
			if ($tr !== null && $swiss) $tr = strtr($tr, ['ß' => 'ss', '„' => '«', '“' => '»', '‚' => '‹', '‘' => '›']);
			if (isset($p['attr'])) {
				if ($tr !== null) $p['el']->setAttribute($p['attr'], $tr);
				continue;
			}
			if ($tr === null) {
				if (!$p['el']->hasAttribute('lang')) { $p['el']->setAttribute('lang', 'en'); $p['el']->setAttribute('dir', 'ltr'); }
				continue;
			}
			$frag = $dom->createDocumentFragment();
			if (!@$frag->appendXML($p['lead'] . self::expand($tr, $p['tags']) . $p['tail'])) continue;
			$first = $p['nodes'][0];
			$first->parentNode?->insertBefore($frag, $first);
			foreach ($p['nodes'] as $n) $n->parentNode?->removeChild($n);
		}
	}

	/**
	 * Every passage of a parsed file in reading order.
	 * @return list<array{key: string, src: string, el: DOMElement, attr?: string, nodes: list<DOMNode>, tags: array<string, string>, lead: string, tail: string}>
	 */
	public static function passages(DOMDocument $dom): array
	{
		$out = [];
		$body = $dom->getElementsByTagName('body')->item(0);
		if ($body) self::walk($body, $out);
		return $out;
	}

	/** @param list<array<string, mixed>> $out */
	private static function walk(DOMElement $el, array &$out): void
	{
		if (in_array($el->nodeName, self::SKIP, true)) return;
		self::attributes($el, $out);
		$run = [];
		foreach (iterator_to_array($el->childNodes) as $n) {
			if ($n instanceof DOMText || ($n instanceof DOMElement && in_array($n->nodeName, self::INLINE, true))) { $run[] = $n; continue; }
			self::run($el, $run, $out);
			$run = [];
			if ($n instanceof DOMElement) self::walk($n, $out);
		}
		self::run($el, $run, $out);
	}

	/** @param list<array<string, mixed>> $out */
	private static function attributes(DOMElement $el, array &$out): void
	{
		foreach (self::ATTRS as $a) {
			$v = trim($el->getAttribute($a));
			if ($v !== '' && preg_match('/\p{L}/u', $v)) {
				$out[] = ['key' => self::key('@' . $v), 'src' => $v, 'el' => $el, 'attr' => $a, 'nodes' => [], 'tags' => [], 'lead' => '', 'tail' => ''];
			}
		}
	}

	/**
	 * @param list<DOMNode> $run
	 * @param list<array<string, mixed>> $out
	 */
	private static function run(DOMElement $el, array $run, array &$out): void
	{
		if (!$run) return;
		$tags = [];
		$src = '';
		foreach ($run as $n) $src .= self::compact($n, $tags);
		$src = (string)preg_replace('/\s+/u', ' ', $src);
		$text = trim($src);
		if (!preg_match('/\p{L}/u', (string)preg_replace(['/`[^`]*`/', '/<[^>]+>/', '/&#?\w+;/'], '', $text))) return;
		foreach ($run as $n) if ($n instanceof DOMElement && $n->nodeName === 'img') self::attributes($n, $out);
		$out[] = ['key' => self::key($text), 'src' => $text, 'el' => $el, 'nodes' => $run, 'tags' => $tags,
			'lead' => $src !== ltrim($src) ? ' ' : '', 'tail' => $src !== rtrim($src) ? ' ' : ''];
	}

	public static function key(string $src): string
	{
		return substr(hash('sha256', $src), 0, 12);
	}

	/** Short form of a node; $tags collects "a1" => 'a href="…"' of the elements with attributes. @param array<string, string> $tags */
	private static function compact(DOMNode $n, array &$tags): string
	{
		if (!$n instanceof DOMElement) return $n instanceof DOMText ? str_replace('`', '&#96;', htmlspecialchars($n->data, ENT_NOQUOTES | ENT_XML1, 'UTF-8')) : '';
		$name = $n->nodeName;
		if ($name === 'code' && !$n->attributes->length && $n->childElementCount === 0 && !str_contains($n->textContent, '`')) {
			return '`' . htmlspecialchars($n->textContent, ENT_NOQUOTES | ENT_XML1, 'UTF-8') . '`';
		}
		$short = $name;
		if ($n->attributes->length) {
			$short = $name . (count($tags) + 1);
			$open = $name;
			foreach ($n->attributes as $a) $open .= ' ' . $a->nodeName . '="' . htmlspecialchars((string)$a->nodeValue, ENT_QUOTES | ENT_XML1, 'UTF-8') . '"';
			$tags[$short] = $open;
		}
		$in = '';
		foreach ($n->childNodes as $c) $in .= self::compact($c, $tags);
		return $in === '' ? "<$short/>" : "<$short>$in</$short>";
	}

	/** Short form → XML of the passage. @param array<string, string> $tags */
	private static function expand(string $tr, array $tags): string
	{
		$tr = (string)preg_replace('/`([^`]*)`/', '<code dir="ltr">$1</code>', $tr);
		return (string)preg_replace_callback('~<(/?)([a-z]+\d+)(/?)>~', static function (array $m) use ($tags): string {
			$open = $tags[$m[2]] ?? 'span';
			return $m[1] !== '' ? '</' . explode(' ', $open)[0] . '>' : '<' . $open . $m[3] . '>';
		}, $tr);
	}

	/** What is wrong with a translation ('' = fine): the same code, the same tags, well formed. */
	public static function problem(string $src, string $tr, bool $attr = false): string
	{
		if (trim($tr) === '') return 'empty';
		if ($attr) return substr_count($src, '%s') === substr_count($tr, '%s') ? '' : 'placeholders %s';
		$code = static function (string $s): array { preg_match_all('/`[^`]*`/', $s, $m); sort($m[0]); return $m[0]; };
		if ($code($src) !== $code($tr)) return 'code differs: ' . implode(' ', array_merge(array_diff($code($src), $code($tr)), array_diff($code($tr), $code($src))));
		$tag = static function (string $s): array { preg_match_all('~<[^>]+>~', $s, $m); sort($m[0]); return $m[0]; };
		if ($tag($src) !== $tag($tr)) return 'tags differ: ' . implode(' ', $tag($src)) . ' / ' . implode(' ', $tag($tr));
		$d = new DOMDocument();
		return @$d->loadXML('<x>' . $tr . '</x>') ? '' : 'not well formed (& and < as &amp; and &lt;)';
	}

	/** How much of a file is translated: [translated, passages]. @return array{int, int} */
	public static function coverage(string $lang, string $name, string $html): array
	{
		$texts = self::texts($lang, $name);
		$all = self::passages(self::dom($html));
		return [count(array_filter($all, static fn(array $p): bool => isset($texts[$p['key']]))), count($all)];
	}
}

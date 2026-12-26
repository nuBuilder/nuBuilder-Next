# Translating the documentation – rules for the translator

Input: a batch file. At the top a glossary of interface texts (English = the text the program shows in your language; several, separated by
` | `: choose what fits the context), then passages: a line `@@ <key>` and below it the English text.
Output: a file with the same `@@ <key>` lines, each followed by the translation only. Every key once, nothing else (no glossary, no
comments, no `###` lines).

- **Exact markup.** Text in backticks is code: copy it unchanged, including the backticks – never translate, add or drop one. Keep every tag:
  `<em>`, `<strong>`, `<kbd>`, and numbered ones such as `<a1>…</a1>`, `<i2/>` (links, icons); translate the text between them. They may move
  to where the sentence needs them. Same tags, same number. `&amp;` `&lt;` `&gt;` stay as they are.
- **Interface texts** (mostly in `<em>` / `<strong>`) use exactly the wording of the glossary, because the reader looks for them on the
  screen. A name that is not in the glossary: look it up – `grep -n "'English text'" lang/en.php` gives the key, the same key in
  `lang/<your language>.php` has the text. Not there either: translate it. Text inside `<kbd>` stays (Ctrl, Shift, Enter …), except that
  German uses Strg / Umschalt / Entf / Esc.
- **Keep unchanged:** product names (nuBuilder, nuBuilder Next, nuBuilder Forte, phpMyAdmin, TinyMCE …), file names, function names,
  `globeadmin`, field and table names, addresses, values.
- **Meaning first.** Complete and exact: every condition, exception and number of the English text; nothing added. Warnings stay as strong as
  they are.
- **Natural language.** Write what a good technical writer would have written in your language, not word for word. Short sentences. One term
  for one thing throughout: use the interface's own words for form, record, list, sub-form, access level, procedure, draft, tile, start page.
- **Address:** neutral or informal as the interface does it (`lang/<your language>.php` shows the style). German: neutral wording
  (infinitive, "man"), never "Sie"; ß and „quotes“; no Swiss spelling. French, Spanish, Italian, Portuguese, Dutch, Polish, Russian: the form
  of address that `lang/` uses. Chinese: simplified, full-width punctuation. Arabic: modern standard Arabic, Arabic punctuation (، ؛ ؟).
- Quotation marks, decimal signs and spacing follow your language's rules.

Check your file with `php dev/doclang.php check <language> <file>` and correct what it reports until there are 0 problems.

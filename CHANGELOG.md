# nuBuilder Next – changelog

Every version, newest first. A new section is written by `dev/release.py`; the same text is shown on the update page
(Admin tools → Update → Change history). Installation and overview: [README.md](README.md).

## 0.8.1703 – nuBuilder Forte of 27 December 2026, release gate
- nuBuilder Forte of 27 December 2026 (its security update) is supported: Forte's system forms, which use new functions, open and save again in nuBuilder
  Next; the earlier Forte 4.9.2 works as before.
- PHP functions of the new Forte: nuHashVar, nuHashRaw, nuRunQueries, nuRandomID, nuUploadDirectory, nuUploadURL, nuTempDirectory, nuSafeFileName, nuJS,
  nu2FATestMode (Help → Code reference).
- Lists: Forte's column setting HTML = Text shows tags as typed. Safe HTML and Raw HTML both show formatting without scripts, as every list so far.
- Uploads: Forte's new upload template works and stores files in the same folder for both programs.
- Fixed: new tables (sample applications, tables made by the form wizard) get the collation of nuBuilder's tables when none is set in nuconfig.php – the lists
  of the ticket sample stayed empty on a database of the new Forte.
- Release gate: all tests passed – smoke, end-to-end, comparison with nuBuilder Forte, installer wizard and the security scan (OWASP ZAP).

## 0.8.1702 – PHP 8.3 recommended, TCPDF 7 pack for PHP 8.3 only
- PHP 8.3 or newer is recommended now: PHP 8.2 gets no security fixes from the PHP project after 31 December 2026. nuBuilder Next still runs on PHP 8.1 and 8.2.
- Security check and installer: a note as soon as the server's PHP branch gets no security updates any more (for PHP 8.2 from 1 January 2027, later for the
  newer branches on their dates). Nothing is blocked. For PHP 8.1 and older the PHP2Shell note names the fixed PHP 8.3 release.
- Library packs: TCPDF 7 is offered for PHP 8.3 or newer only (TCPDF 7.1); the older TCPDF 7.0.34 for PHP 8.2 is no longer in the list. Installed packs stay;
  without a pack reports use the TCPDF 6 of nuBuilder Forte if it is there.
- Help updated in all languages (requirements, library packs, security check, FAQ).

## 0.8.1701 – Library pack: TCPDF 7.1.3
- Library pack TCPDF 7.1.3 (tc-lib-pdf 8.95.4, needs PHP 8.3): fixes for page breaks inside table rows, merged cells below a repeated table head and
  tables whose last row has a page break; page-break-after works on all elements. Servers with PHP 8.2 stay on TCPDF 7.0.34.
- Install it with Update → Libraries → *Look on GitHub* once it is in the GitHub release "libraries".
- No change to the program.

## 0.8.1700 – Hand-over notes and test environment scripts
- Development notes: CLAUDE.md starts with "Start here" for a new session; the README links to it (section Development).
- Development: `bash dev/env/setup.sh` builds the whole test environment; scripts for single browser tests and the release gate; helpers for translating the
  documentation (dev/doclang_tools.php).
- No change to the program.

## 0.8.1699 – Library packs: Adminer 6.3.4, Uppy 6.0.10
- Library pack Adminer 6.3.4 (security fixes GHSA-g58q-jvwr-x3pg: how SQL command and Import split statements, GHSA-ppcf-545x-q33p: database names in
  PostgreSQL; tooltips on touch screens).
- Library pack Uppy 6.0.10 (uploads; @uppy/core 6.5.0, locales 5.3.4): the end of a retried upload is reported like that of a first one, thumbnails go on
  after a waiting file was removed, the Remove button stays reachable on narrow screens after a failed upload, French texts updated.
- Install both with Update → Libraries → *Look on GitHub* once they are in the GitHub release "libraries".

## 0.8.1698 – Release gate
- Release gate: all tests passed – smoke, end-to-end, comparison with nuBuilder Forte, installer wizard and the security scan (OWASP ZAP).
- Documentation of the Form cloner and of *Sound and phone* translated into all ten languages.
- Tests: a test that fails only because the headless browser lost a navigation runs once more and is reported as repeated; every other failure stops the release as before.

## 0.8.1697 – Notifications: sound and phone
- Notifications: *Sound and phone* (in the bell's panel and on *My notifications*) sets how each device tells about new notifications – off,
  important ones only (level Warning or Important, or to be confirmed) or all.
- Sound: a short chime while nuBuilder Next is open, on computers also in a background tab, once however many tabs are open. Off by default.
- Notifications on phones and computers while nuBuilder Next is closed (Web Push). Off until switched on under Notifications → Manage →
  Settings; every user then allows it on their own devices. Needs https://; on iPhone and iPad (iOS 16.4) nuBuilder Next must be on the Home Screen.
- The lock screen shows "You have a new notification"; title and text only when the settings allow it. The messages are encrypted, and only the
  push services of the browser makers are contacted.
- Users see and remove their devices; signing out pauses a device. Scheduled notifications go out with nucron.php.
- A copy made with the App cloner sends nothing to the devices of real users.

## 0.8.1696 – Form cloner takes tables and procedures along
- Form cloner: the new card *Tables, procedures and more* lists what a form uses besides itself, and why – tables, procedures (also those they
  call), lookup and other forms, reports and e-mail templates. What code puts together while it runs can be added by hand.
- SQL for another database: each table can be left out, written with its structure or with structure and data (or all at once); procedures,
  lookup forms, reports and templates go along when ticked. What exists there already stays, unless *Replace what exists there* is ticked.
- Cloning in this database: the copy can get a table of its own, empty or with the data (also for sub-forms copied along). Lists, selects and
  settings of the copy use the new table; places in PHP and JavaScript that name the old table are listed for checking.
- Procedures, lookup forms, reports and templates can be copied with a new code; the copied form then calls the copies.
- These choices are kept with saved settings. Settings saved before, or in nuBuilder Forte, work as they did.
- Fixed: SQL created for MySQL now names its character set – accents and dashes could be damaged when a program imported it with another one.
- Fixed: on SQLite, views were missing where nuBuilder Next looks up its tables.
- The main button of the Form cloner is on the left.

## 0.8.1695 – Release gate
- Release gate: all tests passed – smoke, end-to-end, comparison with nuBuilder Forte, installer wizard and the security scan (OWASP ZAP).
- README, to-do list and development notes brought up to date for 0.8.1683–0.8.1694 (review, translated documentation).

## 0.8.1694 – Documentation complete in all languages
- Documentation in Russian, Chinese and Arabic is now complete: all chapters, the tutorial and the FAQ are available in all ten
  translated languages. Passages changed later show in English until their translation is updated.

## 0.8.1693 – Documentation complete in Polish
- The documentation is completely translated into Polish.
- For development: `CLAUDE.md` holds only the rules, the architecture and the versions since the last gate; the history of all versions is in `dev/HISTORY.md`.

## 0.8.1692 – Documentation complete in Dutch
- The documentation is completely translated into Dutch.
- Dutch: the interface uses one form of address and one word each for permission items, the SQL builder and admin roles.

## 0.8.1691 – Documentation complete in Portuguese
- The documentation is completely translated into Portuguese.
- English documentation corrected: how an outdated plugin interface is announced, the databases and versions Adminer works with, what the search of the procedures list covers. The German, French, Italian, Spanish and Portuguese texts follow.
- Portuguese: several buttons and labels of design mode, notifications and undo now use the same words as the rest of the program.

## 0.8.1690 – Documentation complete in Spanish
- The documentation is completely translated into Spanish.
- English documentation corrected: the messages of Undo in design mode, the log entry of a failed cron run and the names of two settings. The German, French, Italian and Spanish texts follow.
- Spanish: passkeys and the path to the e-mail settings have the same name everywhere.

## 0.8.1689 – Documentation complete in Italian
- The documentation is completely translated into Italian.
- English documentation corrected: how User Home is opened, names of buttons and tabs (End session, Test mail, Check file), how long the start page hook keeps its result. The translations follow.
- Links to other pages of the documentation use the same titles as those pages (German, French, Italian).
- Italian: some interface texts reworded (pivot, safe mode, hash variables in quotes).

## 0.8.1688 – Documentation complete in French
- The documentation is completely translated into French.
- English documentation corrected: names of settings and buttons, how a `DEFINER` in an SQL file is treated (it is taken out, not refused), the number of nuBuilder Forte functions that are not included, a garbled note about admin roles. The translations follow.
- French: hash variables have one name everywhere ("variables de hachage").

## 0.8.1687 – Documentation complete in German, chapters 1 to 3 in all languages
- The documentation is completely translated into German (German (CH) is made from it).
- Chapters 1 to 3 are now translated into Chinese and Arabic too, so tutorial, FAQ and these chapters exist in all ten languages. The other chapters are shown in English there until they follow.
- Outdated or wrong passages of the English documentation are corrected (names of buttons and sections, the default language of an installation, the order of a sentence about access conditions).
- German: "Zugriffsstufe" is used everywhere for an access level.
- For development: `php dev/doclang.php move` keeps the translations of passages whose English text was only corrected.

## 0.8.1686 – Documentation chapters 1 to 3 in eight languages
- The documentation chapters "Overview", "Using nuBuilder Next" and the third chapter are translated into German, French, Italian, Spanish, Portuguese, Dutch, Polish and Russian; the first part of them into Chinese. The rest of Chinese, Arabic and the further chapters follow; until then they are shown in English.
- The tutorial's help page no longer says that the text is only in English.
- A few terms of the translated tutorial and FAQ are now the same as in the documentation (Italian, Dutch, Russian).
- The translations are kept in two files per language instead of one per page, so updates and uploads stay quick.

## 0.8.1685 – Tutorial and FAQ in ten more languages
- The tutorial (all three tracks) and the FAQ are translated into German, French, Italian, Spanish, Portuguese, Dutch, Polish, Russian, Chinese and Arabic. They follow the language of the interface; German (CH) is made from the German text.
- English stays the original: a passage that is not translated yet, or whose English text has changed since, is shown in English. A line above the text says so and switches to the English original and back. The rest of the documentation follows chapter by chapter.
- Links to a question or section, the reading levels, the search and the reader's rights work the same in every language; Arabic runs right to left, code stays left to right.
- The subtitle of the documentation no longer says "only in English".
- For development: `dev/doclang.php` (status, export, check, import, prune) and `dev/doclang-guide.md`; the unit tests check that every translation keeps the code, links and tags of its passage.

## 0.8.1684 – Unsaved changes on phones: Discard above the other buttons
- "Unsaved changes" on phones: *Discard changes and leave* now stands above *Save* and *Keep editing*. Nothing changes on larger screens.

## 0.8.1683 – Review: side panes, speed, consistent pages, new tour
- Review of the whole program: code, speed, security, accessibility and every page (122) on desktop, tablet and phone, light and dark.
- Fixed: the side panes (list design, form code, AI assistant of procedures) covered the right part of the page. The page is narrower again
  while a pane is open, and the pane's toolbar is only as high as its buttons.
- Fixed: Settings → Sign-in & security, E-mail and Code & includes opened the overview when called by address or page number.
- Fixed: after importing a project, the message had lost its link to the restore file.
- Fixed: dark mode – text typed into searchable selects and "No results found" could not be read.
- Fixed: *user&id=new* opens the form of a new user instead of "record no longer exists".
- Faster with many forms and procedures: "Used in" of the procedures list, code search, compatibility check, security check and the first page
  after signing in read only what they need (measured with 600 forms: about half the time, a tenth of the memory).
- Main buttons on the left everywhere: settings, e-mail, notifications, projects, data access and the installer; + Add comes right after Back in
  every list.
- Record pages on phones have a one-line header: name, menu, Save. Page headers show Save next to the title.
- Cards on phones: values stand next to their label, also when they have several lines.
- E-mail templates stay inside the settings, with side bar and breadcrumb. Breadcrumbs added to New form with AI, Data access, custom user
  fields and Security.
- Update → History shows emphasis and code instead of the marks around them. Procedures: "1 form", "1 place".
- Permission item: the search text disappears after choosing a user. Sample data: the status stays visible in the selected entry.
- Tour for the project page: 29 new screenshots (new: registration, plugins, documentation), chapters and automatic play.
- Under the hood: one shared splitter for all resizable panes, unused code removed, accessibility test for all pages and four screen sizes, new
  tests for everything above.

## 0.8.1682 – Release gate
- Release gate: all tests passed – smoke, end-to-end, comparison with nuBuilder Forte, installer wizard and the security scan (OWASP ZAP).
- Tutorial, feature list and to-do list brought up to date for 0.8.1678–0.8.1681 (use of space, FAQ, fingerprint sign-in).

## 0.8.1681 – Sign in with the fingerprint: offered on phones
- Phones and tablets: after signing in with the password, a card asks once "Sign in faster next time?". *Set up* adds a passkey, so the
  next sign-in needs only the fingerprint, face or PIN of the device; *Not now* hides the question. It appears only while *Sign in with a
  passkey (no password)* is on (Security check → Security settings) and the device has a screen lock – once per user and device.
- FAQ: *Can I sign in with my fingerprint?*

## 0.8.1680 – Frequently asked questions
- FAQ: 89 questions with short answers in twelve topics, from installing and updating to code, rights, e-mail, AI and problems. It is a
  chapter of the documentation right after the overview, also in the user menu (*FAQ*). English only, like the documentation.
- Questions fold open; a field and buttons narrow them down to a word or a topic, and every question has a link of its own. The search of
  the documentation finds them too.
- Users see only the questions that concern them, administrators all of them.
- The former pages *FAQ* and *Troubleshooting* are part of it. Corrected: what is sent to an AI service, and how forms look on phones.

## 0.8.1679 – Better use of space on all pages
- Size review of all pages. Text fields grow with their text, up to 60 % of the window: the SQL of the SQL builder, the text of an e-mail
  template, the prompt generator, translations, descriptions of data exports and permission items, to-dos of a project.
- The same for multi-line text fields of your forms in the automatic and grid layouts; the height set in design mode is the minimum. The
  absolute layout is unchanged.
- The editor of the help pages reaches down to the end of the window on large screens.
- Phones: missing translations, *Data access*, the password policy per access level and the logins of a sample show each row as a card;
  parts and to-dos of a project wrap their text. *All objects as a table* keeps the column *ID / field* in view.
- Phones: a dashboard inside a form, the access levels of a procedure or report and the table list of *System status* are shown in full,
  only the page scrolls. On large screens the table list uses the height of the window.
- API playground: search field for the endpoints.
- Fixed: on phones the cards of a form list with its own row height lay on top of each other (for example *Code Snippets*).
- Fixed: *Data access → By access level* was wider than a phone's screen; a dashboard inside a form had a needless sideways scroll bar.

## 0.8.1678 – Sub-forms use the free height
- Sub-forms use the free height of the window. In the automatic and grid layouts a sub-form with nothing below it on its tab (for example
  *Conversation* and *Attachments* of the ticket sample) reaches down to the end of the window; the height set in design mode is now the
  minimum. A height set by the form's code is kept, and forms in the absolute layout look as before on wide screens.
- Phones: a sub-form shows all its rows, only the page scrolls. Before, the rows scrolled in a small box inside the page.
- Fixed: a tab with a sub-form had a second scroll bar of its own, and the page could be scrolled far below its content.

## 0.8.1677 – Release gate
- Release gate: all tests passed – smoke, end-to-end, comparison with nuBuilder Forte, installer wizard and the security scan (OWASP ZAP).
- Documentation brought up to date for 0.8.1650–0.8.1676 (keyboard, form rights on phones, registration, sign-in methods).

## 0.8.1676 – Pages no longer lose a script
- Fixed: now and then (about one of 2,600 page views in a test) a page loaded without one of its scripts and its buttons did nothing until
  it was loaded again. The service worker of the installable app handed out the scripts and lost one. It answers only while the device is
  offline now (offline page); online, scripts and styles come from the browser's own cache, as fast as before.
- Help: *Sign-in methods* names the registration; feature list brought up to date.

## 0.8.1675 – Registration: people create their own account
- **Registration** (Settings → Sign-in & security → Registration, off by default): people create their own account from the link
  *Create account* on the sign-in page. Who may: only listed e-mail domains, anyone, or only people with an invitation link.
- The access level comes from the settings – a default and, if wanted, one per e-mail domain – or from the invitation, never from the
  browser. Access levels with administrator rights are not offered and are refused again when the account is created.
- The account is created only after the link of an e-mail was opened and a password chosen; the password policy applies.
- Optional approval: the globeadmin and administrators with the new right *Registration* get a notification with *Approve* / *Reject*;
  the same buttons are in the tab *Requests*. The person is told by e-mail.
- Invitation links with access level, expiry date and number of accounts; the link is shown once, only its hash is stored.
- Optional expiry date for new accounts and additional user fields on the form.
- Protection: limits per IP address, e-mail address and hour, a hidden field against bots, the same answer whether or not an address has
  an account, every step in the log.

## 0.8.1674 – Tutorial: contents without cut-off badges
- Tutorial, contents: advanced lessons are marked with a small rocket icon at the right edge (tooltip "Advanced") – the badge no longer wraps below a long title or gets cut off, and long titles are indented evenly.
- The contents stay beside the lesson while you scroll and use the whole height of the window.

## 0.8.1673 – Library packs: PHP version per library version (TCPDF 7.1)
- Library packs: the PHP version a library needs is checked per version. TCPDF 7.1 needs PHP 8.3 – servers with PHP 8.2 are offered TCPDF 7.0.34 instead, and a pack that cannot run on the server is refused with a clear message.
- The list of library packs can hold two versions of a library: the newest one, and the last one for an older PHP.
- New library pack: TCPDF 7.1.1 (tc-lib-pdf 8.95.2).

## 0.8.1672 – New records start in the first field
- New records start in their first field on all of nuBuilder Next's own pages. It was missing on Data export, admin roles, AI providers, Form cloner, App cloner, dashboards and widgets, help pages, notifications, projects, procedures, custom user fields and webhooks.
- SQL query builder: a new query starts in Code (required), not in Description.
- User form: an existing user opens with the focus in Full name again (a folded field took it before).
- Data export and recycle bin: a gap between the buttons and the cards below.

## 0.8.1671 – Design mode: sub-form columns with the arrow keys
- Design mode, sub-form shown as a table: with a column title selected, ← / → select the previous / next column; a column out of view is scrolled in.
- Ctrl+Shift+← / → move the selected column one place.
- Fixed: the arrow keys moved or resized the objects of the folded edit-form view there, without anything to see.

## 0.8.1670 – Draft previews: what stopping means
- Draft preview menu: "Stop all previews" and "Stop preview" explain in a tooltip what they do – the published forms are shown again, only for you, and the drafts stay.
- Top bar: a gap between "Preview" and the number of previews.

## 0.8.1669 – Design mode: tab order with the keyboard
- Design mode: Ctrl+Shift+↑ / ↓ move the selected objects one place up / down in the tab order. The tab order numbers show for a moment and the status line names the new place; every press is one Undo step.
- Design mode: Ctrl+Shift+← / → still change the width by 20 px; the height changes with Shift+↑ / ↓ (5 px) or in the panel.

## 0.8.1668 – Thin keyboard focus on tabs
- Tabs: the keyboard focus is a thin line inside the tab instead of a wide frame around it.

## 0.8.1667 – Tabs with the keyboard on own pages
- Ctrl+Shift+← / → select the previous / next tab on nuBuilder Next's own pages too (user, access level, settings and all other pages with tabs), as on form pages. In a list they still turn the page.

## 0.8.1666 – Form rights on phones: more room and a better table
- Access level → Form rights on phones: name, a ⋮ menu (Clone, Delete, record info) and Save share one row at the top and stay there while you scroll.
- The search shares one row with a funnel (all filters, with the number of filters set) and + (add one or several forms), so the first form shows much higher on the page.
- The switch By form / By right / Table stays visible while scrolling.
- View Table on phones: the names stay on the left while the rights scroll sideways, the columns are narrower, the page scrolls instead of a box inside the page and the column titles stay in view.
- Fixed: the view Table on phones showed every right twice (a button and a tick box).
- "Access levels of this form" on phones: the view Table keeps the names on the left as well.

## 0.8.1665 – Form rights on phones: buttons react to a tap
- Fix: form rights as cards on phones – a tap on a right (*Add*, *Save*, *Clone* …) did nothing unless it hit the upper left corner of
  the button. The whole button reacts now, on the access level and in the dialogue *Access levels of this form*.

## 0.8.1664 – Form rights as cards on phones
- Form rights on phones: the access level's tab *Form rights* and the dialogue *Access levels of this form* show cards instead of the wide
  table. *By form* (*By level*): a summary per row, a tap opens it with big buttons, data mode, form type and remove. *By right*: one
  right with a switch per row and one for all rows shown. *Table* shows the full table; the browser remembers the choice.
- Changed rows are marked until you save. The lists for group, data mode and form type are behind a *Filter* button, the chips are in one
  row, and the list scrolls with the page. The dialogue uses the whole screen on phones. Tablets and computers are unchanged.

## 0.8.1663 – Unsaved changes: easier with the keyboard
- *Unsaved changes*: *Save* comes first on the left, then *Keep editing*; *Discard changes and leave* is set apart on the right (on phones
  in a row below).
- Keyboard in this and in the confirmation dialogues: Tab, Shift+Tab and the arrow keys go round the buttons; the underlined letter
  selects a button, Enter presses it. The selected button shows its ring from the start. Esc closes the dialogue as before.
- Enter no longer does harm by accident: where *Save* is not offered, *Keep editing* is selected instead of *Discard*; dangerous questions
  start on *Cancel*; an Enter key still held down from opening the dialogue is ignored.

## 0.8.1662 – F1 opens the help page of the field
- Help pages of fields: **F1** in a field with a (?) opens the page of that field, before the page of the tab or form; F1 again or Esc
  closes the panel and the focus is back in the field. In all other fields F1 works as before.
- Tab no longer stops at the (?); screen readers read it with the field. It stays a tab stop while the field is switched off.

## 0.8.1661 – Tab skips the icons next to labels
- Keyboard: Tab goes from field to field. The (i), the key of unique fields and the rename pencil next to a label are no longer tab
  stops – on nuBuilder Next's own pages, in dialogues and on forms. An (i) without a field of its own (headings, table titles) or whose
  field is switched off stays reachable with Tab.
- **Alt+F1** in a field shows its hint, again the next one (unique), Esc closes it. Screen readers read the hint with the field.
- User form: **F2** in *Code*, *Additional 1* or *Additional 2* renames the title (globeadmin); afterwards the focus is back in the field.

## 0.8.1660 – Projects: taller description field
- Projects: the *Description* field (new project and tab *Settings*) uses the free height of the window, at most 15 rows and never less
  than three. A height you drag yourself stays.

## 0.8.1659 – Forgot password: Send link only with a name
- *Forgot password*: *Send link* is disabled while the field is empty or holds only spaces. An empty request sent anyway shows the form
  again instead of the message that a link was sent.

## 0.8.1658 – Compatibility check: pages that call Forte's server scripts
- Compatibility check: new point G14 lists code that calls nuBuilder Forte's own server scripts (`core/nuapi.php`, `core/nurun….php`) or
  reads `nuSESSION`, also inside the HTML a procedure prints. Includes and upload code (Uppy) are left out – they work.
- Help, *Porting a nuBuilder Forte external script*: `nuSESSION` is empty in nuBuilder Next; how the buttons of a page printed by a
  procedure call the form instead (`window.opener.nuSetProperty()`, `nuRunPHPHidden()`, `nuRunPHP()`).

## 0.8.1657 – Access levels of a form: undo and redo before saving
- *Access levels of this form*: *Undo* and *Redo* at the bottom left (Ctrl+Z, Ctrl+Y) take changes back before saving. Ticking a whole
  column or switching *Everyone* is one step; the first changed level scrolls into view.
- Same dialogue: changing only the data mode or the form type of a level now enables *Save* – before, the button stayed off.

## 0.8.1656 – JS errors box closes when Debug results opens
- Form pages: the *JS errors* box closes when Debug results, another menu or a dialogue opens – it stayed on top and covered them.
  Messages of the form's own code (`nuMessage()`) stay open as before.

## 0.8.1655 – Debug results panel: delete a single entry
- Debug results panel (red bug icon in the top bar): the × of an entry deletes just that entry. It shows when the mouse or the
  keyboard focus is on it, always on touch screens, and only for users with the right to delete Debug results.
- The panel stays open, the next older entry moves up, the number goes down, and *Undo* brings the entry back.

## 0.8.1654 – Debug results panel: wider, whole message on hover
- Debug results panel (red bug icon in the top bar): much wider on desktop, so more of each message is visible; phones are unchanged.
- The mouse on an entry of the panel shows the whole message as a tooltip (up to 1,500 characters).

## 0.8.1653 – New form wizard: cursor in Description
- New form wizard: the cursor is in the Description field when the wizard opens (computers with a mouse and keyboard; on touch screens
  nothing gets the focus, so the on-screen keyboard does not pop up). Test: e2e new_form_focus.

## 0.8.1652 – Record check: close the row-details / refresh side channels and the Before Browse temp-table gap
- Record check ("Records only through the form's list"): closed two ways a record the list hides could still be reached.
  - The row-details drawer and nuRefreshDisplayObject / nuRefreshSelectObject (the form API's details / refresh actions) now check the
    record against the list before returning anything – before, they returned a hidden record's sub-form rows and display value by its id.
    Suggestions while typing are checked the same way. A record the list shows is unaffected.
  - A form whose list SQL needs a temporary table built in Before Browse (#TABLE_ID#) is now checked correctly: the check runs the form's
    Before Browse (in an isolated scope, so a save in progress keeps its own state) and then looks for the record. Before, the check threw
    because the table did not exist and let the record open. A check that still cannot be evaluated logs the reason and opens the record,
    so a user is never locked out of their own data.
- Test: e2e record_check_sidechannels (details / refresh / suggest of a hidden record, and the Before Browse temp-table case).

## 0.8.1651 – DeepSource Python report
- DeepSource Python report (PY-R1000): dev/tcpdf_assemble.py pick() split – allows(rule) gives the test for a caret, tilde or exact
  rule, rule_low() the lowest version; pick() keeps the highest allowed tag. Same result as before for every rule tried
  (^8, ^8.84, ^8.84.1, ~8.93.3, ~8.93, ~7, exact tags with and without v).

## 0.8.1650 – DeepSource secrets report
- DeepSource secrets report: dev/tour/capture.js – the primary key column of the Form with AI example is a constant (PRJ_ID_COL),
  so the scanner no longer reads `primary_key: '…'` as a credential (the one new finding). The other hits are old texts in
  CHANGELOG.md / nunext-manifest.json (setup-token.txt, HMAC-SHA256, purgeExpired) – false positives, to be marked in DeepSource.

## 0.8.1649 – Release gate
- Release gate (0.8.1647 docs, 0.8.1648 outdated drop-down values; release notes record v0.8.1633 as published)

## 0.8.1648 – drop-downs: outdated stored values as a greyed entry, setting for Forte's empty box
- Drop-downs: a stored value whose option was removed later shows as a greyed, disabled entry "<value> (no longer in the list)"
  instead of an empty box – it cannot be chosen again; saving without changing the field keeps the value; searchable selects too;
  in a multiple select such entries are shown but are not part of the value. A refresh of the select keeps the entry.
- Form setting (design mode → form settings → Data): "Outdated values in drop-downs" – Shown greyed (default) or "Empty, as
  nuBuilder Forte" (nothing chosen, nuGetValue() gives '').
- Docs: object types, form settings, differences to nuBuilder Forte; e2e test select_stale, Forte compatibility test updated.

## 0.8.1647 – docs: setting helpers and missing Forte tables on the schema page
- Docs: database schema page – the setting helpers nu_setting_json / nu_setting_json_save / nu_setting_put, and how missing nuBuilder
  Forte tables are created (NuDDL::ensureTable with a column list). README unchanged (no new feature or requirement).

## 0.8.1646 – code audit: shared helpers instead of repeated request, clipboard, download, table and access code; doc comments on the right functions
- Code audit (no new features): copy-paste was already low (under 0.5 %); the redundancies were patterns, now shared helpers.
- Scripts: requests through NuUtil.post / the new NuUtil.get and NuUtil.form instead of about 45 hand-built fetch calls with the token
  (one path for the CSRF token and JSON answers); NuUtil.copy (clipboard – 8 copies), NuUtil.save and NuUtil.fileName (downloads –
  9 copies). The copy buttons of the user page use data-nu-copy; a read-only field of such a button is selected on focus.
- PHP: NuDDL::ensureTable with declarative columns for the 17 nuBuilder Forte tables that may be missing (identical DDL, checked on
  MariaDB); NuAcl::grants / setGrants (procedures, reports); NuListView::userNamed* (saved searches, pivots, code searches);
  NuAuth::ownerId / actor instead of 8 private copies; NuDDL::columnProposal (design mode live and draft); one read-only SQL runner for
  the SQL builder preview and dashboards; one GitHub package download; nu_setting_put and nu_setting_json_save for setting writes.
- Doc comments: 67 docblocks sat above the wrong function (a function had been put between a docblock and its function) – moved to
  their functions; two stale types they carried corrected. A unit test now refuses a docblock directly above another one.
- Files app (apps/nufiles): loads nuutil.js before the code editor tools.

## 0.8.1645 – docs: form tile icons in start page help, glossary, README
- Docs: form tile icons also in the globeadmin's start page (own tiles: an empty icon / colour on a form tile follows the
  form) and in the glossary (Tile); README highlights mention form tile icons.

## 0.8.1644 – forum: form tile icon and colour, used by every tile page
- Forms bring their own tile icon and colour (forum request): design mode → form settings → More settings → Tile icon
  (Bootstrap Icons name, e.g. bi-people) and Tile colour (#rrggbb). Every tile page uses them – the automatic page, saved
  tile pages and the globeadmin's start page.
- A tile with an icon or colour of its own (Customise → pencil on the tile) keeps it. In the tile dialog an empty icon now
  means "the form's icon" (shown as placeholder and preview); new form tiles follow the form by default.
- Fixed: the tile dialog refused form tiles without an icon of their own.
- Docs: tile pages (Icons and colours of form tiles), design mode form settings, tutorial; e2e test form_tile_icon and a
  unit test for the value checks.

## 0.8.1643 – Notes
- Notes: the library packs TinyMCE 8.12.0, TCPDF 7.0.34 and Adminer 6.3.3 are on the GitHub release "libraries" (index and checksums checked).

## 0.8.1642 – Library packs: TinyMCE 8.12.0, TCPDF 7.0.34, Adminer 6.3.3
- Library packs (GitHub release "libraries", installed from Update → Libraries): TinyMCE 8.12.0 (includes the security fixes of 8.11.1 – stored XSS through iframe data: URLs, sandbox bypasses, DOMPurify 3.5.0), TCPDF 7.0.34 (tc-lib-pdf 8.93.3), Adminer 6.3.3 (security advisory GHSA-g5w4-6gc3-67v9: sort only by functions Adminer offers).
- dev/tcpdf_assemble.py: understands tilde version rules (TCPDF 7.0.34 requires tc-lib-pdf ~8.93.3).

## 0.8.1641 – Start page: switch between home form and tile page
- Start page (forum request): users of an access level that opens its Home form switch between the home form and the tile page. The user menu shows "Tile page" – and on the tile page the home form by its name ("… (home form)"); the tile page has a button back to the home form at the top. The same for the globeadmin with $nuConfigGlobeadminHome.
- Access level → tab Start page: "Users may choose" (needs a Home form). Its users get the switch "Start with the tile page" in the user menu: sign-in, Home and the logo then open the tile page instead – stored per user (sus_json; the globeadmin in a setting, demo visitors for the session). Switched off, the level's choice applies again, also after a later change of it; without the tick a stored choice is ignored. Carried in project packages.
- Levels that start on the tile page and do not let users choose show no switch (as before).
- New texts in 11 languages; docs: After sign-in (switching), Access levels, tutorial lesson on access levels.
- Test: e2e start_page_switch.

## 0.8.1640 – Screenshot tour: 26 slides
- Screenshot tour (dev/tour/, dev package) updated: 26 slides with screenshots of 0.8.1639 – new: totals and groups, pivot table, calendar view, view mode, all objects as a table, a list's design in a side pane, Forms with AI, AI assistant for procedures, recycle bin, projects, sample applications; texts of the other slides brought up to date (SQLite in the installer, design mode, notifications with approvals).
- dev/tour/capture.js: the new shots; the Getting ready bar and the start page's notices are left out; the ticket sample's users sign in for the dashboard shot; notification times in the application's time zone.

## 0.8.1639 – Before Save values pass read-only protection (Ticket sample)
- Fixed (forum): in the Ticket sample a customer's new ticket was saved without requester, channel and status, and saving ended with "The record no longer exists" – on installations with the Security setting "Do not save read-only and hidden fields from the browser" on (the default of new installations).
- Cause: that setting dropped not only what the browser sent for read-only / hidden fields, but also the values Before Save set on the server. Values set with nuSetNuDataValue() or nuNextSetSaveValue() (or changed in $nudata) are now saved into read-only, hidden, insert-only and update-only fields, main form and sub-form rows; protected, masked and withheld fields stay closed; a browser value for such a field is still dropped.
- Ticket sample version 14: Before Save sets the status of a customer's new ticket as well (read only for customers) – the Samples page shows "version 13 installed – version 14 available"; installing it again brings the new code, or copy the three-line change into tktticket_BS by hand.
- Docs: save flow, Security check (the rule), function reference of nuSetNuDataValue / nuNextSetSaveValue.
- Test: e2e field_access_code_set.

## 0.8.1638 – Form info: clean sheet, context first
- Form info redesigned (Option A of the mockups, "clean sheet, context first"): the head names the form – description, code, type – with Copy all; a context line says what you are looking at; plain sections with small labels instead of tinted cards; values without chips.
- Context line: on the list the records, page, search, sorted column and filters; on a record its ID and the last change, with "Unsaved changes" while it is edited; on a new record "Not saved yet".
- Only what helps on the page: a record shows Record first, then Data and Form; the list no record; the stored browse SQL is gone from the panel (the list's side pane has it with "As run"); created / changed only when recorded; the breadcrumb title as users see it, the stored text with hash variables below.
- Copy buttons at the end of each row, shown on hover / focus (always on touch screens); the pencil for description and code sits right after the value in the head. Copy all copies what is shown, on the list with a "List:" line.
- Footer links: list – Browse SQL (side pane), Design the list; record – History (audited tables), Code, Design the form. Record info panels of the own record pages use the same look.
- New texts fi_ctx_* / fi_foot_* / fi_name_template in 11 languages; help page Lists → Form info rewritten.
- Tests: e2e form_info, form_info_size, form_info_copy_left updated.

## 0.8.1637 – Design mode: dock the properties panel left or right
- Design mode: the properties panel can be docked to the left or the right (Option A of the mockups). Docked left it sits between the icon bar and the form; fly-outs (Structure, Add …) open over it.
- Ways to switch: two dock buttons in the panel's head, the ⋮ panel menu (Dock left, Dock right, Standard width), Ctrl/Cmd+Alt+←/→, and dragging the panel's head to the left or right edge (drop zones; Esc cancels).
- The side is remembered in this browser like the width; the resize edge and its arrow keys work from either side. Phones and tablets keep the bottom sheet.
- New texts ds_dock_* and ds_key_dock in 11 languages; keyboard list shows the new shortcut.
- Docs: Builder work → "Panel on the left or right" (#design-dock), keyboard list; tutorial lesson "Design mode".
- Test: e2e design_panel_dock.

## 0.8.1636 – Test e-mails
- Test e-mails: while testing, e-mails go to a test address instead of the real recipients.
  - E-mail → Settings → Test e-mails: Off, On for the globeadmin and test users, or Every e-mail of the installation (for test copies –
    also e-mails of users, the scheduler, webhooks and the API), plus the test address.
  - Who: the globeadmin – also while acting as a user or testing an admin role – and users whose admin role has the new right
    "Test e-mails" (they use their own e-mail address unless they set a test address).
  - User menu → Test e-mails: the switch for the session and the own test address; while it is on, an envelope in the top bar shows it.
  - Per form (design mode → Data → Test e-mails): as switched, always to the test address, or never (real recipients, e.g. newsletters).
    E-mails of a procedure count for the form it was started from.
  - The e-mail goes to the test address only, the subject starts with [Test] and a box at the top lists the real recipients; the e-mail
    log shows the status "redirected" with the real recipients. Without a test address such an e-mail is not sent.
  - Never redirected: two-factor codes, forgot-password and login-link e-mails.
  - The App cloner starts a new copy with "Every e-mail of the installation" and this installation's test address.
  - PHP: nuMailRedirect() gives the address an e-mail sent now would go to.

## 0.8.1635 – Documentation and tutorial for 0.8.1634
- Tutorial: the lessons Procedures, Log and debug results, Bringing a nuBuilder Forte application, Code functions and debugging, Custom
  pages and – in the nuBuilder Forte track – Code: what stays, what changed and Integration now cover errors of procedures in Debug results,
  nuAllowedActivities() and $_POST['nudata'], own scripts in nuBuilder Forte's folder and sign-in tickets.
- Help: sign-in tickets in Sign-in methods, the configuration ($nuConfigSecretKey) and the Security check; a step for own PHP scripts in
  Migrating from nuBuilder Forte 4.9.
- Security check: the text for an empty $nuConfigSecretKey says that auto-login links and sign-in tickets are off without it.

## 0.8.1634 – Forte compatibility: session, request, external scripts
- nuBuilder Forte compatibility (from a forum report: a Forte 4.9 application with nuBuilder Next in a sub-folder):
  - nuAllowedActivities() works as in nuBuilder Forte: an object with session (user id, access level id, login name, names, language,
    global_access '1' / '0', user_permissions …), access_level_code, access_level_group and the lists forms ([id, add, print, save, clone,
    delete]), reports and procedures. With the shared login of nuBuilder Forte it is Forte's own session record; otherwise it is built from the
    user and the rows of the access levels (main and additional levels together). Before, procedures that used it stopped with "Call to
    undefined function".
  - $_POST['nudata'] (the same objects as $nudata) is set in Before Save and After Save, and $_POST['nuHash'] while any form code runs, as
    nuBuilder Forte does – a plausibility check that read $_POST['nudata'] got nothing and the record was saved without the check. nuEval()
    inside a save gets the posted rows as in Forte.
  - Scripts and stylesheets that form code adds with an address relative to nuBuilder Forte's folder (<script src="myscripts/x.js">,
    <link rel="stylesheet" href="…">) are loaded from Forte's folder when they are not in nuBuilder Next's folder, as pictures and frames
    already were.
  - Compatibility check: G12 lists PHP that reads other request variables of nuBuilder Forte ($_POST['nuSTATE'] …), G13 relative addresses in
    form code that exist only in nuBuilder Forte's folder (links, window.open(), fetch(), files of procedures).
- Errors of procedures and form code are no longer silent:
  - The output window of nuRunPHP shows them above the output on its first view (it stayed empty – the error was shown on the form behind it).
  - Every error that stops PHP code (an exception, a missing function) is written to the Debug results with the flag "php error", its line,
    the form, the record and the user – a normal user sees only that the code failed, so the globeadmin finds the details there.
- Sign-in tickets for scripts outside nuBuilder Next's folder (a download or preview page in nuBuilder Forte's folder does not get nuBuilder
  Next's sign-in cookie): nuNextTicket() in PHP and JavaScript and nuNextTicketOpen() (opens the window at once and adds nuticket=…) give a
  short-lived ticket of the signed-in user; the script checks it with nuexternal.php: NuNextUser::fromTicket() / currentOrTicket(). A ticket
  is valid for 5 minutes by default (at most an hour), only while its session stays signed in, and can be tied to one script. Needs
  $nuConfigSecretKey.
- Help: "Scripts in another folder: sign-in tickets" and "Porting a nuBuilder Forte external script" (Custom pages), errors of procedures
  and uploads (Procedures), Debug results, Compatibility check, Migrating from nuBuilder Forte 4.9.

## 0.8.1633 – Release gate
- Release gate (security fixes of 0.8.1632)

## 0.8.1632 – Security fixes
- Security (from an outside security review):
  - Admin roles: a user whose admin role has a right the acting user does not have himself can no longer be changed,
    archived, deleted or reset by him – in the user form and through the REST API. Before, an admin with only the right
    "Users" could set the password of a stronger admin (e.g. one with Procedures or Update) and sign in as him.
  - Hash variables in PHP code (procedures, form events, nuProcedure()): a value can no longer become code, wherever the
    #variable# stands. Inside quotes as before; in a heredoc the line ends are escaped, in a nowdoc they become spaces;
    inside backticks the value is one quoted shell argument; in a comment it has no line ends; in plain code a whole number
    stays a number (#RECORD_ID# == -1 keeps working) and anything else becomes a quoted string; next to a name or
    $variable only letters, digits and _ are kept. Before, a value with a line end could add code (e.g. in a comment
    holding a field value).
  - Single sign-on: the first sign-in finds the user by the provider's verified e-mail address only (email_verified must
    be true; Microsoft Entra ID's e-mail claim counts – only the configured tenant can sign in), no longer by the login
    name or preferred_username / upn. The user is then linked to the provider account (issuer + subject): later sign-ins
    use the link, also after the e-mail changes; another provider account with that e-mail is refused.
  - Installer: the server check asks the web server for a test file in the protected folder _install. When it comes back
    (the server ignores .htaccess – nginx without the rules, AllowOverride None) the installer stops, because the setup
    token, backups and code would be readable by anyone.
  - Stored files (?p=file): only pictures keep their own type; every other file goes out as application/octet-stream, so a
    stored script cannot run on the application's own address.
  - Auto-login links need a secret key ($nuConfigSecretKey, 16 characters or more); without one they are off (the
    Security check shows it in red). Before, the link's signature used an empty key.
  - Health check: while the database cannot be reached, a request with any key gets only {"status": "fail"} instead of
    the full report.
  - REST API: a request from the same computer counts as HTTPS only when no proxy forwarded it.
  - FEATURES.md and .deepsource.toml are denied by the web server rules (.htaccess and the nginx rules); Docker: the image
    leaves out FEATURES.md, .deepsource.toml and .gitignore, and docker/compose.yml needs a database password
    (NUNEXT_DB_PASSWORD) instead of a fixed default.
  - Packaging: a stray folder of test screenshots was removed; dev/release.py refuses folders named after a missing value.

## 0.8.1631 – Release gate
- Release gate (title on phones, FullCalendar 7.2.0, Prettier 3.10.3, sql-formatter 15.10.1, Uppy 6.0.9 pack)

## 0.8.1630 – Library updates
- Libraries: FullCalendar 7.2.0 (calendars – fixes; toolbar buttons no longer wrap their labels, drag with a short snap
  duration, months outside the valid range), Prettier 3.10.3 and sql-formatter 15.10.1 (code formatting – fixes).
- Library pack Uppy 6.0.9 (uploads; @uppy/core 6.4.0, locales 5.3.3) – published in the GitHub release "libraries";
  install it with Update → Libraries.

## 0.8.1629 – Title on phones
- nuSetBrowseTitle() and nuSetTitle() also change the heading on phones (it kept the form's title) and the title that
  nuFORM.getProperty('title') returns, as in nuBuilder Forte. On wider screens the heading is the last breadcrumb, which already changed.

## 0.8.1628 – Release gate
- Release gate (sub-form frames and calculated cells, iframes of other sites on form pages)

## 0.8.1627 – Iframes of other sites on form pages
- Form pages allow iframes of other https sites: an iframe that form code adds while the form is open (for example through
  nuJavascriptCallback from a procedure) was refused by the page's Content Security Policy (frame-src). nuBuilder Forte sends
  no such policy; the other site must still allow being framed. The same for the output page of nuRunPHP.

## 0.8.1626 – Sub-form frames and calculated cells
- Grid sub-forms: the frame stays as wide as the sub-form object on every record. A read-only cell whose value was cut widened
  the whole frame (only on records whose rows held such values), so the frames of sub-forms of the same width differed.
- Calculated read-only cells of sub-forms no longer show the "=" sign over their digits (it looked like lines through the
  zeros), and read-only cells keep the column's room for the value.

## 0.8.1625 – SQLite test shim
- Tests (SQLite): the stand-in for mysqldump / mysql of the browser tests also handles a dump written to the screen and fed back
  through mysql – the backup restore tests failed in the SQLite job of CI

## 0.8.1624 – Notes
- Notes: v0.8.1623 published on GitHub

## 0.8.1623 – Release gate
- Release gate (docs: grid sub-forms keep their width on every record)

## 0.8.1622 – Sub-forms keep their width with any data
- Grid sub-forms: the table is laid out with fixed columns (the widths of the column titles), so a long value in a row no longer
  widens it – before, the same sub-form looked wider or narrower depending on the record shown; a hidden column gives its room back
- The delete column of a grid sub-form has a fixed width

## 0.8.1621 – Installer: nuconfig.php not cached after writing
- Installer on PHP 8.5 and newer: after writing nuconfig.php the installer now clears PHP's cached copy of it (OPcache, always on
  from PHP 8.5). A reinstall on an existing database could otherwise keep reading the old file for a while, so signing in with the
  new globeadmin password failed right after the installation (seen in the CI rows for PHP 8.5 / 8.6).

## 0.8.1620 – Release gate
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte, installer wizard, security scan).

## 0.8.1619 – All objects as a table as own page
- All objects as a table is now nuBuilder Next's own page and works on every installation (it opened nuBuilder Forte's Form Objects
  form before, which a database set up by nuBuilder Next does not have). One row per object: tab, ID, type, label, order, top, left,
  width, height, alignment, validation, access and Cloneable – filter by text, tab and type, show only changed rows, sort by any column,
  edit cells directly, and set one value for several ticked rows at once.
- Saving follows the rules of form drafts, as in design mode: the changes go into the form's open draft or into a new one (one undo
  step), a form never published is changed directly; Publish and Discard draft are on the page. Each row opens its object in design
  mode; on a database that has nuBuilder Forte's own form, a link opens that one too.
- The ⋮ entries for sub-forms and the sub-form column menu open the same page for the sub-form's form.

## 0.8.1618 – Code buttons of Forte's Objects form
- The code buttons of nuBuilder Forte's Objects form work in nuBuilder Next (e.g. After Browse on the Lookup tab): nuPopPHP(), nuPopSQL()
  and nuPopEvent() are added – the event's PHP or SQL opens in a popup, with Ctrl / Cmd + click in the same window, as in Forte.
- A record that Before Save creates itself (as Forte's procedure form does for the code of a new event) now gets the edited fields saved
  into it – before, the first save of such event code was lost.

## 0.8.1617 – Sub-form column widths, object table of sub-forms
- Grid sub-forms keep the columns at the widths of their objects, as in nuBuilder Forte: the table is no longer stretched to the width of
  the sub-form box (the extra width was spread over the columns, so sub-forms with the same column widths came out differently), and a
  column title longer than its column is cut with … (full title as tooltip) instead of widening the column.
- ⋮ menu: "All objects as a table" also for the form of each sub-form on the form (one entry per sub-form), and in the right-click menu of
  a sub-form's column title.

## 0.8.1616 – Notes
- Notes: release v0.8.1615 published on GitHub.

## 0.8.1615 – Release gate
- Release gate (full test run: smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, security scan).
- Documentation brought up to date: feature list and points to verify for 0.8.1611–0.8.1614.
- Tests: form_ai_design waits for the check's answer instead of a fixed time; new e2e framed_list_temp_table (a list in a run
  object on a second tab whose Before Browse builds #TABLE_ID# from a field of the outer form, reloaded with nuGetBreadcrumb()).

## 0.8.1614 – nuGetBreadcrumb() reload
- nuGetBreadcrumb() without a breadcrumb number opens the current form again on the tab it shows, and builds the address from
  the form and record: form code that rewrote the browser's address (history.pushState / replaceState) made it open another
  page. The browser console shows the address it opens ("nuGetBreadcrumb() reloads …").

## 0.8.1613 – Sub-form width, all objects as a table
- Sub-forms keep the width set in their object also when a style of the application sets display or width on sub-forms – the box no
  longer shrinks to the width of its columns (nuBuilder Forte sets the width directly on the sub-form, so such styles had no effect there).
- New entry in the ⋮ menu of form pages, "All objects as a table" (Ctrl+Shift+G, as in nuBuilder Forte): every object of the form in one
  editable table with tab, ID, type, label, position, size, validation and access – nuBuilder Forte's Form Objects list.

## 0.8.1612 – PhpSpreadsheet 5.13.0
- PhpSpreadsheet 5.13.0 as a library pack (reading .xlsx / .xls / .ods for the data import, Excel exports of procedures): many formula
  results now match Excel, cyclic formulas no longer loop, an .xlsx reader no longer keeps its file open. The pack and a new signed index
  are ready for the GitHub release "libraries"; install it with Update → Libraries once it is there.

## 0.8.1611 – AI assistant for procedures
- AI assistant for procedures: the new button "AI assistant" on a procedure opens a pane next to the code. Ask a question, describe a
  change, or describe a new procedure; the assistant works on the selected lines, otherwise on the whole procedure.
- What is sent is shown as chips and can be switched off: the procedure's code, the selection, the structure of the tables the code
  names (more can be added), the function reference and hash variables, and – off by default – the last test output and three sample rows.
- The proposal is shown as a list of changes and checked on the server (PHP syntax, tables and columns that do not exist). "Apply to
  editor" puts it into the editor only – nothing is saved until Save, Ctrl+Z undoes it. Follow-up questions keep the conversation.
- Quick actions Explain, Fix errors, Add comments and Quote hash variables. Without an AI service, Copy prompt and Paste answer work the
  same way. Needs the right to change procedures; Ask AI also needs an AI provider (new feature "Procedure assistant" in their usage list).

## 0.8.1610 – Notes
- Notes: release v0.8.1609 published on GitHub.

## 0.8.1609 – Release gate
- Release gate

## 0.8.1608 – Sub-form rows with their own hash variables
- Sub-forms: Display objects of a sub-form row are worked out for that row, as in nuBuilder Forte – #RECORD_ID# is the
  row's key (-1 in the blank new row) and the row's columns are hash variables too. Before, every row used the main
  record's values, so a Display SQL filtering on #RECORD_ID# stayed empty. The same applies to select options and HTML
  of the row's objects (HTML: #RECORD_ID# only) and to nuSubformRefreshDisplayObject.

## 0.8.1607 – Sort lists by any column
- Lists: a "Sort by" button in the title bar of nuBuilder Next's own lists (users, access levels, forms, procedures,
  log …) lists every column the list can be sorted by – also columns the current view does not show, such as the
  users' Created, Last changed and Last login – plus Ascending / Descending. It works on phones too, where the cards
  have no column titles; date columns start with the newest first.
- Users: new view "Newest first" (the usual columns, sorted by the creation date, last added first).
- Users: when updating, users without a creation date get it once from the log entry of their creation, where the log
  still has it.

## 0.8.1606 – Notes
- Notes: TCPDF 7.0.33 pack and libraries.json uploaded to the GitHub release libraries.

## 0.8.1605 – Own sign-in page: buttons calling a function
- Own sign-in page ($nuWelcomeBodyInnerHTML): a further button with onclick="MyFunction()" (a function name without
  arguments, as nuBuilder Forte's HTML often has) now calls that function instead of sending the sign-in. Inline code is
  still not run – the function goes into Global code → All pages → JavaScript with "Sign-in pages" switched on.
  Buttons with onclick="nuLoginRequest()" or without onclick sign in as before. Docs (configuration) and nuconfig-sample.php.

## 0.8.1604 – TCPDF 7.0.33, Acorn 8.19.2
- TCPDF 7.0.33 library pack (fixes of TCPDF and its tc-lib libraries; tc-lib-pdf 8.93.0) – in the GitHub release
  libraries; install it on Update → Libraries. Reports tested with it: pictures, rich text, Excel, page breaks.
- Acorn 8.19.2 (the JavaScript parser of the syntax check in the code editors; fixes only).

## 0.8.1603 – Back keeps the tab
- Back and the breadcrumb open a form on the tab it was left on: a form opened from a run button on the second tab of a
  menu (launch) form led back to that form's first tab – as in nuBuilder Forte, which keeps the tab in the breadcrumb, the
  tab stays. A form opened anew still starts on its first tab.

## 0.8.1602 – Notes
- Notes: release v0.8.1601 published on GitHub.

## 0.8.1601 – Release gate
- Release gate (full test run: smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, security scan).
- Documentation brought up to date: feature list and points to verify for 0.8.1585–0.8.1596.

## 0.8.1600 – Forte frames: core pages left alone
- Frames of form code: addresses below core/ are no longer looked up in nuBuilder Forte's folder – Forte's own pages
  (the SQL builder's drawing area) need Forte's page around them and emptied the query when loaded inside nuBuilder Next.

## 0.8.1599 – Frames of form code from nuBuilder Forte's folder
- Frames that form code adds with an address relative to nuBuilder Forte's folder (an iframe set with innerHTML pointing to
  a file the application wrote) were looked for in nuBuilder Next's folder and stayed empty – when the file is not there but
  in Forte's folder, the frame is pointed there, as pictures already were
- Tests: a security scan finding on the sort / page parameters of list exports recorded as known (read as numbers; the files
  were checked to be the same)

## 0.8.1598 – Test fix before the gate
- Tests: the language variants test waits for the settings page to reload after Save

## 0.8.1597 – Test fixes before the gate
- Tests: the design panel test waits for the column type line and uses a taller window; a security scan finding on the
  property scope key of list exports recorded as known (the key is checked and only looked up in the session)

## 0.8.1596 – Back to the list inside an iframe
- Lists shown in an iframe (run object, method iframe) keep their own navigation: a record opened from
  such a list – by a row click, through the list's "Redirect to form", or with Add – shows Back and a
  breadcrumb that lead back to that list inside the iframe (with its filter). Before, the record in the
  frame had no way back to the list.

## 0.8.1595 – Draft preview bar per form
- Draft preview: the yellow bar now names the form of the page you are on, and only shows on forms that are
  being previewed. With several previewed forms, "Previews: n" in the bar lists them with Open, Design
  mode, Stop preview and Stop all previews. On every other page (forms list, other forms, tool pages) a
  small "Preview n" button in the top bar opens the same list instead of the full bar.
- Leave preview ends the preview of this form only; the previews of other forms stay on.
- Forms list: an eye next to "Draft · user" marks the drafts you are previewing.

## 0.8.1594 – Column type under ID / field in design mode
- Design mode: the database type of a field's column is shown in grey under "ID / field" in the panel
  (for example varchar(100) · NULL, with a Primary key badge), with a link "Change column…" next to it.
  When the form's table has no column of that name, the line says so.

## 0.8.1593 – Form area grows while designing
- Design mode: the form's area now grows while objects are dragged, resized or moved with the arrow keys
  below its end – before, it kept its height, the objects disappeared behind a scroll bar inside the tab
  and stayed hidden until the page was loaded again.

## 0.8.1592 – Dragging several objects to the edge keeps their layout
- Design mode: several selected objects dragged towards the top or left edge of the form piled up on
  top of each other – each object stopped at the edge on its own while the others kept moving. The
  selection now stops as a whole at the edge and keeps its layout; the same for the arrow keys.

## 0.8.1591 – Design mode messages in the status line
- Design mode: messages such as "Saved", "Undone: …" and errors now appear in the status line at the
  bottom of the form, in place of the hint, on screens from 992 px. A confirmation disappears after a few
  seconds; an error stays in red with a × to close it. On phones and tablets the messages stay below
  the top bar as before.

## 0.8.1590 – Design status at the bottom
- Design mode: the draft's status moved from the top bar to a slim bar along the bottom of the form – "Draft saved · 2 changes",
  what it means for users and the last change, always in full; the top bar keeps its room for the buttons. Phones and tablets keep
  the coloured dot.

## 0.8.1589 – Preview button in design mode
- Design mode: Preview button in the bar (next to Discard) – opens the form with your draft in a new tab, as users will get it
  (only you see the draft); keep the tab open and reload it after a change. Also in the ⋯ menu on phones.

## 0.8.1588 – Design bar with a wide panel
- Design mode: with a wide properties panel the buttons of the bar (Discard, Publish, Close …) move to a second row instead
  of running under the panel.

## 0.8.1587 – Text mask without example buttons
- Formats → New format → Text mask: the buttons with example masks (IBAN, phone, postcode …) are gone; the legend of the
  mask characters stays.

## 0.8.1586 – Debug results in a new tab
- Debug icon: "Open Debug results" and the entries of its panel open the list in a new tab – the page you are on stays
  as it is.

## 0.8.1585 – Notes
- Notes: release v0.8.1584 published on GitHub.

## 0.8.1584 – Release gate
- Release gate: the full test suite (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, ZAP) on the
  changes since 0.8.1577; documentation and open points brought up to date first.

## 0.8.1583 – Column widths of fitted lists in form code
- Lists with columns fitted to the width: nuCurrentProperties().column_widths gives the stored widths again (it read the shares
  of the width since 0.8.1578).

## 0.8.1582 – Lists open their redirect form
- Lists with "Open records in form" (nuBuilder Forte's redirect form) on a form that has a record view of its own: a click on a
  row and Add now open that form, as in nuBuilder Forte – before they opened the list's own form; also in a list shown in a frame.
- Opening a form from form code (nuForm, rows, Add, run buttons) no longer does nothing when the request that hands over the
  properties fails: the form opens with the properties the page has.

## 0.8.1581 – Approvals in notifications
- Approvals through the notification centre: nuNextNotify() in form code (e.g. After Save) takes three more keys.
  'ref' keeps one open notification per thing – a second call with the same ref replaces it.
  'actions' adds up to four buttons (e.g. Approve / Reject, optionally with a comment) in the bell, on My notifications and in
  the confirm dialogue; the first click answers it for everyone, runs the button's procedure as that person (with
  #NOTIFY_LABEL#, #NOTIFY_COMMENT#, #NOTIFY_REF# and the given 'vars') and marks the notification Done – who answered, how and
  when show on its read receipts. A failing procedure opens it again.
  nuNextNotifyDone(ref) settles it from code.

## 0.8.1580 – Form info in the options menu
- Form pages: Form info is now the first entry of the ⋮ menu (Ctrl+Shift+M as before) instead of an (i) button in the
  toolbar. It opens the same panel below the ⋮ button – sections, copy buttons, editing description and code; on phones as a
  dialogue as before.

## 0.8.1579 – Sorting keeps the list's sideways place
- Lists wider than the screen (for example after widening columns by dragging): sorting by a column whose title is only partly
  in view no longer scrolls the list sideways – the first column stays where it was. A sorted column is only brought into view
  when it is wholly off screen.

## 0.8.1578 – Fitted list columns, address changes of form code
- Form lists with fitted columns: the columns now share the list's width in the proportion of their widths, also when these add
  up to more than the list is wide. Before, such a list was a few pixels too wide, scrolled sideways and kept that place – the
  first column looked cut off at the left.
- "A form left by itself right after opening": form code that only changes the address shown (history.pushState / replaceState,
  a # link) no longer counts as leaving, and a reload or Back by the person never shows the notice.

## 0.8.1577 – Release gate
- Release gate: the full test suite (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, ZAP) on the
  changes since 0.8.1561; documentation, tutorial and open points brought up to date first.

## 0.8.1576 – PHPMailer 7.5.0
- PHPMailer 7.5.0 (library pack and the copy in the install package): maintenance release – DKIM signing fixes, SMTP enhanced
  status codes and DSN options, SMTPUTF8 decided per message, every inline attachment sent, the reason of a failed login or TLS
  negotiation kept in the error message.

## 0.8.1575 – Form info: copy buttons before the labels
- Form info panel: the copy button (and the pencil after it) sits in a fixed column before each label instead of at the far right,
  and Copy all comes before the title – a short way from the (i) button the panel opens from.

## 0.8.1574 – Content boxes as containers
- Content boxes as containers in forms with fixed positions: switch *Container* on (design mode, select the box, Layout) and the
  objects inside belong to the box – nuHide / nuShow of the box hides and shows them too; optional: fold the box by its title (objects
  below move up, remembered per user and device), fill the form's width (each object follows by its anchor: stays left, moves with the
  right edge, stretches or stays centred), one card on phones. New JavaScript function nuNextBoxCollapse(id, fold).
- Design mode: objects join or leave a container box when dragged in or out, *Take out of the box* without moving, *Take in … more* for
  objects added later; resizing a container box moves or stretches its objects by their anchors; the Structure list nests them below
  their box. The objects keep their positions on the tab, so form code and nuBuilder Forte see the form as before.
- Auto / grid layouts: the content box's arrangement starts with the same *Container* switch (on = One under the other).

## 0.8.1573 – Discard a draft without opening design mode
- Form page, bar of an unpublished draft: Discard now asks right on the form page and removes the draft there – design mode no longer
  opens just to ask. The bar disappears and a short message confirms that the published form is unchanged.

## 0.8.1572 – Tooltip for Discard in the draft bar
- Form page, bar of an unpublished draft: Discard now has a tooltip – it throws away the draft's changes, the published form stays
  as it is, and design mode asks before anything is removed.

## 0.8.1571 – Design mode opens on the shown tab
- Design mode now opens on the tab the form was showing when Design was clicked – also on launch forms and wherever the page's own
  tab memory did not apply before (it always started on the first tab there).

## 0.8.1570 – Style field in its own row
- Design mode: in the Style section of an object, the Style field now has its own row below Style type and uses the panel's full
  width, so longer CSS or class lists can be read.

## 0.8.1569 – Open or run targets from the design panel
- Design mode: two small buttons now follow every choice of a form, procedure or report in the properties panel (what a button
  runs, the form of a lookup or sub-form, a list column's click action, a calendar's edit form). The pencil opens the object for
  editing in a new tab (a form in design mode, a procedure in its editor, a report in the report designer); the play button runs it
  (opens the form, runs the procedure, shows the report). Sub-form forms and display procedures have only the pencil. The buttons
  are greyed out while nothing is chosen, and their tooltips name the object.

## 0.8.1568 – Undo and Redo name their step
- Design mode: the tooltips of Undo and Redo name the step they would take back or do again – for example "Undo: changed Name
  (cus_name) (Ctrl+Z)"; without a step they keep their plain name.

## 0.8.1567 – Design mode: saved as you go, Close, draft reminder
- Design mode: the bar says that changes are saved as they are made – "Saving…" while a change is sent, then "✓ Draft saved · 1 change –
  only you see it until you publish".
- Design mode: "Done" is now "Close" (✕) with the tooltip "Leave design mode – your changes stay saved as a draft"; leaving with
  unpublished changes still asks whether to publish them now.
- Forms: while a draft of the form is open, the form page outside design mode shows a bar for those who may design it – "This form has an
  unpublished draft – 1 change" – with Publish, Continue designing and Discard (Discard asks first), so a forgotten draft is noticed.

## 0.8.1566 – Where the System tab's dot comes from
- Update → System: the yellow dot on the tab now shows where it comes from – a box at the top lists the points to look at (a database
  step not run yet, a missing column or one with a smaller type, a requirement not met); each line opens its card, scrolls to it and
  makes it flash. The card itself is marked with a yellow frame and a "to check" label.
- A column whose type in the database is larger or different than expected no longer lights the dot; it stays in Database structure as
  information (changing it is not recommended).

## 0.8.1565 – Users of an access level by name
- Access levels: the Users card shows each user's full name on the left (the link to the user) and the login name on the right,
  sorted by name; a user without a name shows the login name on the left.

## 0.8.1564 – More idle times for signing users out
- Logged-in users: Sign out idle users offers more than 1, 2, 4, 8, 10, 15, 18 and 24 hours – all times, also those above the session
  timeout (before, only times below the longest session timeout were offered).

## 0.8.1563 – Procedures open on their first tab
- Procedures: a procedure opened anew starts on its first tab (PHP). The tab used last comes back only when the same procedure is
  shown again – after Save, a reload or Back / Forward – as on form pages; it is kept per procedure for the browser tab only (before,
  the last tab of any procedure was used for every procedure).

## 0.8.1562 – PHPMailer 7.4.1, TCPDF 7.0.29, Adminer 6.3.2, Prettier 3.10.2
- Libraries: PHPMailer 7.4.1 (fixes of security advisories – header injection through attachment names, MIME types, the priority and
  DKIM parameters, address quoting in SMTPUTF8 mode, data left in the buffer after STARTTLS, punycoded addresses; XOAUTH2 tokens hidden
  in debug output; html2text without slow regular expressions), TCPDF 7.0.29, Adminer 6.3.2 (library packs – install them on
  Update → Libraries → Look on GitHub once they are in the release "libraries") and Prettier 3.10.2 (code formatting, in the package).

## 0.8.1561 – Release gate
- Release gate (full test run: smoke, all end-to-end tests, comparison with nuBuilder Forte, installer wizard, security scan).

## 0.8.1560 – nuJavaScriptCallback as in nuBuilder Forte
- nuJavaScriptCallback() works as in nuBuilder Forte: only the last call of a request counts. Before, every call was kept and
  run – a procedure that runs other procedures with eval(nuProcedure(…)) also ran their callbacks (for example one that goes back
  to the start page), so the form left right after the procedure. The callback runs after the code of nuAddJavascript.
- The browser note "ResizeObserver loop completed with undelivered notifications" is no longer listed as a script error of the
  form – it only says that a size changed twice within one frame.

## 0.8.1559 – Release gate
- Release gate (full test run: smoke, all end-to-end tests, comparison with nuBuilder Forte, installer wizard, security scan).

## 0.8.1558 – Picture library row
- Help pages: the picture library's filter and Upload new share one row.

## 0.8.1557 – Help page languages, picture library, form leaving report
- Help pages: each page names the language its text is written in (new pages start with the installation's default language;
  pages saved before show "Not set (all languages)"). Users with that language read the page itself, and the translations menu
  no longer offers it; a translation into the page's own language is refused. Also a column of the help pages list, exported and imported.
- Help pages: a new translation starts as a copy of the page – title, text with its pictures and keywords – so it can be translated
  in place; "Start from" takes another translation or an empty page instead.
- Help pages: Insert → Picture from the library lists every picture already stored for any page or translation, with the pages that
  use it, and inserts it; the picture dialogue of the visual editor lists them too.
- Forms: a form whose own code sends the browser elsewhere right after opening (before any click or key) is reported on the page it
  lands on, to those who may design it – the function called, where in the code it came from, the script errors so far, and a link
  that opens the form without its code (safe mode); "Not for this form" stops the message.
- Security: new installations start with "Users hand out only their own access levels" switched on; existing installations keep their setting.

## 0.8.1556 – CI on Ubuntu 24.04
- CI: the jobs run on Ubuntu 24.04 instead of ubuntu-latest – GitHub's runner moved to Ubuntu 26.04, where Playwright 1.49's
  install-deps step asks for font packages that no longer exist (fonts-freefont-ttf, fonts-unifont, xfonts-*, fonts-ipafont-gothic,
  fonts-wqy-zenhei, fonts-tlwg-loma-otf) and failed before any test ran. The SQL Server driver source follows the runner's version.
- Notes: v0.8.1555 published on GitHub.

## 0.8.1555 – Release gate
- Release gate (form designer: new sub-forms, sub-form columns, guides, drop on tabs of 0.8.1553 / 0.8.1554 tested with the full suite).

## 0.8.1554 – Form designer: new sub-forms, sub-form columns, guides, drop on tabs
- Design mode, new sub-form: a click on Sub-form in Add opens "New sub-form" – an existing sub-form form, a table of the database (the
  sub-form form is made from its columns) or a new table (name, columns with their types; the table gets its key and the link column
  with an index). The link column is proposed and can be added to a table that lacks it. Dragging the tile still places an empty
  sub-form. The table and the sub-form form made this way stay when the draft is discarded.
- Design mode, sub-form forms: a form of type sub-form is designed as the table it shows – click a column title to select it, drag it to
  change the order, drag its right edge to change the width; the edit form's canvas is folded away below. The panel of a sub-form
  object lists its columns; a click on one (or a double-click on a column title on the form) opens the sub-form's design with that
  column selected.
- Design mode, absolute layout: guide lines while dragging, the objects snap to the edges and centres of the others (Alt = free).
- Design mode: drop an object on the title of another tab to move it there.
- Right-click menu of objects: Clone and Move to tab at the top level, Delete at the end (no Actions submenu).
- Undo / Redo in design mode show what was taken back or done again (e.g. "Undone: moved Name (cus_name)").
- Wording: the Arrange buttons, the delete question (label and id), the input types (name · type) and the layout change question say
  plainly what they do.

## 0.8.1553 – Design mode: sub-form foreign key, Undo in Structure, user test fixes
- Design mode, found by testing it as a user: choosing the form of a sub-form now proposes its foreign key (a foreign key of the
  sub-form's table to this form's table, a column named like this form's primary key, or one ending in _ + it); when none is found the
  bar says so. Before, the field stayed empty and the sub-form could be published that way – saving a record then failed with a
  technical message.
- Design mode: publishing is refused for a sub-form without a foreign key or with one that is not a column of the sub-form's table.
- Design mode: a sub-form just added shows a hint to choose its form instead of the warning `Sub-form form "" not found.`
- Design mode: Undo and Redo update the Structure flyout and the panel (they showed the state before the step).
- Design mode: calculated objects keep their value after a change (they were empty until the page was loaded again).
- Design mode: the Getting ready bar is hidden (the icon bar and the properties panel covered its ends); with the Add or Structure flyout
  open the bar wraps and leaves out the status text, so Done no longer runs under the properties panel.
- Design mode: Structure shows each object's label with its ID below.
- New form wizard: Back · Next / Create form on the left, Cancel at the right end; a new table's name is proposed from the form's code.
- e2e test design_subform_fk_undo; new_form_steps checks the proposed table name.

## 0.8.1552 – Reports: rich text at page ends, Excel content
- Reports: a band with rich text (HTML or Markdown) that does not fit in the room left on the page but fits on a page of its own now
  starts on the next page as a whole – before, it was cut at a slice of its height, so a line of text was printed half at the bottom of
  one page and again at the top of the next.
- Reports as Excel: rich text is written as plain text – paragraphs, line breaks and list items (•) become lines of the cell, a
  Markdown report header becomes several lines (before: raw tags and Markdown in the cells, list items run together).
- Reports as Excel: a heading across the page (a label over several detail columns) and the labels of a group header that holds
  fields are no longer used as column titles; a group header label ending in ":" is joined to its value with a space ("Country: AT").
- Found by building a set of typical reports on the sample tables (lists, one and two group levels with sums and averages, page break
  per group, landscape, criteria, conditional colours, fonts, HTML / Markdown content, an empty report) and comparing PDF and Excel.
- e2e test report_rich_keep_xlsx.

## 0.8.1551 – Test helpers wait for the reload after Save
- Tests (CI SQLite job): a test that ended with Save could leave the reload of the saved record still running on a slow machine; it then
  interrupted the next test's page change, and each interrupted test broke the one after it. The test helpers now wait for the reload a
  Save starts, and opening a page tries once more when such a late page change interrupts it.

## 0.8.1550 – DeepSource report of the FullCalendar build script
- DeepSource Python report (PTC-W6004) on the FullCalendar build script: its two file helpers read and write only the folders the
  developer names on the command line – marked as such; the script works as before.

## 0.8.1549 – Release gate
- Release gate (library updates and FullCalendar 7 of 0.8.1548 tested with the full suite).

## 0.8.1548 – Library updates, FullCalendar 7
- Libraries updated: jQuery 3.8.0 (form pages, default; security fix of 3.7.x) and jQuery 4.1.0 (optional), the code editor
  CodeMirror 6.44.2 (search 6.7.3, commands 6.11.2), sql-formatter 15.10.0 and Prettier 3.10.1 for the Format button.
- Calendars use FullCalendar 7.1.5 (was 6.1.22): the classic theme in the colours of the page, light and dark; it fits its box
  by itself (a calendar shown later in a tab or dialogue draws then). List view, calendar objects and dashboard calendars work as
  before – views, dragging, new records from a day, groups, languages.
- ApexCharts stays on 4.7.0, the last release under the MIT licence.

## 0.8.1547 – Notes
- Notes: v0.8.1546 published on GitHub.

## 0.8.1546 – Release gate
- Release gate (docs: tutorial – users view / own access levels, SQLite backups and the App cloner's move; FEATURES; README: SQLite
  moved to MySQL, PHP tested up to 8.6; TODO please-verify 0.8.1537–0.8.1539).

## 0.8.1545 – Calendars mounted once
- Calendars: a form with a calendar object and a dashboard loaded the calendar script twice, so one box could end up with two calendars –
  the one drawn stayed on today's month while the arrows and Today moved the other (empty grid, events not shown). The script is printed
  and run once now, a calendar still loading is not started a second time, and a calendar mounted while hidden (a tab not shown yet)
  draws itself again once its box gets a size.
- Tests: the side pane's "As run" test waits for the SQL editor; the calendar test checks one calendar per box.

## 0.8.1544 – Secrets scan: storage names renamed
- Code clean-up: storage names of a few scripts renamed (*_KEY → *_STORE), which a secrets scanner read as credentials; no change
  of behaviour, the stored values keep their names.

## 0.8.1543 – Notes: new library packs on GitHub
- Notes only: the library packs PHPMailer 7.3.0, TCPDF 7.0.28, TinyMCE 8.11.0 and Uppy 6.0.8 are now in the GitHub release
  "libraries" – Update → Libraries offers them.

## 0.8.1542 – Library packs: PHPMailer 7.3, TCPDF 7.0.28, TinyMCE 8.11, Uppy 6
- Library packs: PHPMailer 7.3.0 (fixes – among them SMTP errors that name the cause, e.g. a TLS certificate failure, and no duplicate
  mails when an instance is reused), TCPDF 7.0.28 (tc-lib-pdf 8.89.1 – a security fix: untrusted values written into generated
  JavaScript and PDF syntax are escaped; HTML cells no longer lose their text when the server's locale is e.g. German; line baselines
  after sub / superscript; tables with nested tables break pages later), TinyMCE 8.11.0 (fixes – among them image resize on devices
  with touch and mouse, Firefox font names, accordions) and Uppy 6.0.8 (was nuBuilder Forte's 4.2.0; the same look and the same 20
  languages). Install them under Update → Libraries once they are in the GitHub release "libraries".
- Update → Libraries: the self-check of Uppy named it "TinyMCE"; the version of an Uppy 6 pack is read from the pack.

## 0.8.1541 – SQLite move: sessions stay, restore message
- Move to MySQL / MariaDB (SQLite installations): users signed in during the move now stay signed in, as promised – before, the move
  ended every session, because a session belongs to one installation and the new database counted as another one.
- Restore database (SQLite): the message says that the database file of the backup was used (every table, index, view and trigger
  as it was) instead of counting SQL statements; `nucron.php restore` names it too.
- App cloner: a new target database is created without a collation when none is given (the server's default) instead of failing.

## 0.8.1540 – SQLite: joins, variables, file backups, move to MySQL
- SQLite: `UPDATE … JOIN` (also a comma list of tables) and `DELETE … JOIN` work with one target table, and user variables (`@x`,
  `SET @x = …`, `@n := @n + 1`, numbering rows with `(SELECT @r := 0)`) live for the request – SQL written for MySQL needs no change.
- SQLite: a backup of the whole database also holds a copy of the database file (made while others go on working); Restore database takes
  that file when it is intact – every table, index, view and SQLite trigger exactly as it was, in one transaction.
- SQLite: the prompt generator describes a table as on MySQL – foreign keys in both directions, checks, generated columns, triggers,
  a view's SELECT, number of rows.
- App cloner on SQLite: copies the whole database into another SQLite file, into a MySQL / MariaDB database (row counts compared) or as
  an SQL file MySQL imports. New card *Move to MySQL / MariaDB*: copies everything with the sessions, compares the row counts, then
  switches nuconfig.php to the new database (the old file is kept as nuconfig.before-move-<date>.php). Moving to SQL Server is not offered.
- Fix: the App cloner's log of a dry run / run was cut off after the first line on servers where pages are compressed – the rest of
  the page (and the form) did not arrive.

## 0.8.1539 – Users hand out only their own access levels
- New Security setting "Users hand out only their own access levels" (off by default): everyone who manages users,
  except the globeadmin, can give a user – as main or additional level – only access levels they hold themselves.
  Levels a user already has stay. The user form offers only those levels; the user import and the REST API follow
  the same rule. While it is on, such users manage users on nuBuilder Next's user page only (nuBuilder Forte's user
  form cannot check the rule).

## 0.8.1538 – Reset password from the user's view mode
- User form in view mode: a "Reset password…" link below the user's name opens the reset dialogue above the view
  (shown with the same rights as the button in the summary). Esc closes the dialogue first, then the view.

## 0.8.1537 – Start page search row sticky on phones
- Start page on phones: the row with the search field, Customise and Start pages stays below the top bar while
  scrolling (as on wide screens) and keeps all its buttons in one line – the search field shrinks to make room.

## 0.8.1536 – Notes
- Notes: v0.8.1535 published on GitHub.

## 0.8.1535 – Release gate
- Release gate (all test suites).

## 0.8.1534 – View mode: Back closes it when you opened it
- View mode and Back: when you open view mode yourself (View button or Ctrl+Shift+V), the browser's Back or the phone's
  back gesture closes it and shows the record again. Closing it with Edit or Esc leaves no extra Back step. When a record
  opens in view mode by itself (from a list with "Always open in view mode"), Back goes to the list as before.
- Stepping through records with ‹ / › in view mode no longer adds a Back step per record.

## 0.8.1533 – View mode: Cards | Table switch for sub-forms on phones
- View mode on phones: a Cards | Table switch above each sub-form. Cards stay the default; Table shows the rows as a table
  again, which scrolls sideways inside its own box (the page itself does not). The choice is remembered per sub-form on the
  device. Wide screens and print always show the table.

## 0.8.1532 – View mode: sub-form rows as cards on phones
- View mode on phones: the rows of a sub-form are shown as cards – one box per row, each column on its own line with its name –
  instead of a table that had to scroll sideways and broke the text into narrow columns. Wide screens keep the table; there,
  short values (a date, a short word) are no longer broken in the middle, long text still wraps.

## 0.8.1531 – Lookup code field grows with the cell
- Lookups in the auto and grid layouts: the code field now grows with the cell. Before, it stayed at its pixel width and only the
  description grew when the lookup spanned more columns. Code and description now share the cell's width in the proportion of
  their stored widths (Width : Description width – 100 : 150 gives 40 % code, 60 % description). The fixed layout keeps the pixel
  widths, as nuBuilder Forte draws them.
- Tests: lookup_add_record waits for the form's runtime in the dialogue before Save and reports the dialogue's state when it stays open.

## 0.8.1530 – Notes
- Development notes: v0.8.1529 recorded as the last published release.

## 0.8.1529 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, installer
  wizard, security scan).

## 0.8.1528 – Tests without the online password leak check
- Tests: the end-to-end run switches the online check for leaked passwords off. Where the test
  machine has internet, the check knew the tests' known password, and every sign-in of a sample
  user ended on "change your password" – three tests of the SQLite job failed that way.

## 0.8.1527 – Release gate
- Release gate: smoke, all end-to-end tests, the cross-tests against nuBuilder Forte, the installer wizard and the security scan
- Help: a form with a file upload field shows an empty drop area while the Uppy library pack is missing, and the rest of its code runs
- Tests: every password confirmation in the browser tests sends the form itself (the page also holds hidden buttons of the menus)

## 0.8.1526 – Ticket sample list in nuBuilder Forte
- Ticket sample (version 13): the hidden Created column of the tickets list named its column with the table alias, so the list stayed
  empty in nuBuilder Forte on the same database; it now names the column alone and works in both
- Tests: the update steps test confirms the password when the update page asks for it again

## 0.8.1525 – Uppy stand-in, test fixes for the automatic tests
- A form whose upload field uses Uppy no longer stops with a script error when the Uppy library pack is not installed: nuUppyCreate()
  gives a stand-in whose methods do nothing, so the rest of the form's code runs; the globeadmin still sees the notice to install the pack
- Tests: the installer wizard test watches the spinner of Check with an observer in the page (the older Playwright of the automatic
  tests could not poll it under the strict content security policy – PHP 8.5 / 8.6 rows failed); run_query_error uses any form list
  (an installation made from the install scripts, as on SQLite, has no nuBuilder Forte system forms)

## 0.8.1524 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, OWASP ZAP) and documentation
  brought up to date for SQLite (backups and restore, Reset database, database tools, migration, development with Claude: the SQLite
  test mode of the browser tests).

## 0.8.1523 – SQLite: tests
- Tests: field_access puts the form's objects back as they were (the Data access page's Save changes the nuBuilder Forte access of
  fields with a default rule; a following self-test saw one field read-only). Full browser test run on SQLite: every test passes or is
  skipped with its reason (MySQL routines, a second MySQL database, MySQL connection settings).

## 0.8.1522 – SQLite: more MySQL SQL, backups, packages
- SQLite: more of MySQL's SQL is understood – JSON_EXTRACT answers as MySQL does (JSON text: "x" quoted, true / false),
  hex literals (0x2f), CREATE TABLE … AS (SELECT …) with parameters, RENAME TABLE while a view names the table, information_schema
  EVENTS; quoted values (NuDB::quote) and nuBuilder Forte's db_fetch_value() / db_update_value() work with names in backticks;
  backups write names in backticks, so a restore of an SQLite backup gets the same tables back.
- SQLite: yes / no columns of new tables are TINYINT(1) as on MySQL (shown as tick boxes by the New form wizard); project packages
  carry tables and views on SQLite too (written as MySQL's CREATE TABLE, so they also go to a MySQL installation).
- SQLite: nuexternal.php (the signed-in user for plain PHP apps) reads an SQLite database; the SQL check names the line of a syntax
  error; plugins may name sqlite in their requirements (the example plugin does).
- Tests: browser tests that need MySQL itself (routines, triggers, user variables, a second database, connection settings) are skipped
  on SQLite with the reason; dev/tests/e2e/sqlite.txt = the list the CI job runs.

## 0.8.1521 – SQLite as a third database
- SQLite as a third database: the whole database in one file, no database server needed. The installer offers *SQLite (one
  database file)* with a proposed path outside the web folder (warning when the file would lie inside it); the content step offers the
  same as for MySQL (install scripts, nubuilder4.sql, an uploaded dump). SQL written for MySQL – your browse SQL, procedures, reports and
  nuBuilder Next's own – is translated on the fly: MySQL's string rules ("…" strings, backslash escapes), date and text functions,
  INSERT IGNORE, ON DUPLICATE KEY UPDATE, INTERVAL, GROUP_CONCAT (with ORDER BY / SEPARATOR / DISTINCT), JSON_ARRAYAGG, multi-table DELETE, information_schema, SHOW / DESCRIBE, CREATE / ALTER TABLE with
  MySQL's column types; text comparisons ignore case and accents as in MySQL. Backups (SQL dump in MySQL format), restore, Reset
  database, data export / import, design mode's new tables and columns and Adminer work on SQLite. Not on SQLite: the App cloner,
  phpMyAdmin, the conversion to InnoDB, MySQL routines / triggers and UPDATE … JOIN. nuBuilder Forte has no SQLite – such an installation is nuBuilder Next alone.
- Tests: a CI job installs on SQLite and runs the smoke test, the self-test and browser tests; the browser tests run on an SQLite test
  site with SQLITE=1 (dev/tests/sqlq.php stands in for the mysql tools).
- Documentation: Requirements and installation (SQLite), Databases (what differs on SQLite), configuration ($nuConfigDBType sqlite).

## 0.8.1520 – CI browser tests on PHP 8.5 / 8.6
- CI (PHP 8.5 / 8.6 rows): the browser tests no longer fail on two test-only problems – page.waitForFunction of the Playwright
  version CI uses is refused by the strict Content Security Policy (the tests now poll through evaluate(), which the policy does not
  concern), and the Excel export test needs openpyxl (installed in the step). No change of the program.

## 0.8.1519 – Release gate
- Release gate: smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard (with nuBuilder Forte on the installed
  database) and security scan. Documentation brought up to date (feature list, tutorial, open checks).

## 0.8.1518 – Act as user on grouped sessions
- Logged-in users: a user with several sessions (one grouped row) now has *Act as user* on the group row too – it was only on the
  session rows, which are folded away.
- Tests: two end-to-end tests followed changes of the pages (access levels list, grouped sessions).

## 0.8.1517 – Installer test checks nuBuilder Forte afterwards
- Tests: the installer test now also opens nuBuilder Forte on the database the installer has just set up on an existing Forte
  database. It signs in, opens the users list and the access levels, and saves an access level without a change; nuBuilder
  Forte's rows must stay as they were. Runs in every gate; skipped when no nuBuilder Forte configuration is present (CI).

## 0.8.1516 – PHP 8.6 tested, CI row no longer nightly
- PHP 8.6 (released): the same run as for PHP 8.5 – installer wizard (new installation and existing database), 30 browser tests of
  the update page, backups and restore, data export, Data import, cloners, reset database and reports, the App cloner and the unit
  tests – with every PHP message shown: no message.
- CI: the PHP 8.6 row is no longer a nightly row – a failure on 8.6 now turns the run red like the other rows.

## 0.8.1515 – PHP 8.5 tested, PDF library notices
- PHP 8.5: installer wizard, update page, backups and restore, data export, Data import, App cloner / Form cloner, reset database and
  reports tested on PHP 8.5 (and the App cloner, unit tests on PHP 8.6) with every PHP message shown – one problem found: with
  nuBuilder Forte's TCPDF 6, a deprecation notice of the library ("xml_parser_free() is deprecated") was printed into the PDF or the
  self-test's answer while display_errors is on. Deprecation notices raised inside the PDF library's own files are now dropped while
  reports run; every other message goes on as before.
- CI: the PHP 8.5 and 8.6 rows also run the installer wizard and the browser tests of the update page, backups, exports, imports,
  cloners, reset database and reports (list in dev/tests/e2e/php-new.txt).

## 0.8.1514 – Objects in nuBuilder Forte's order
- Forms in the fixed (absolute) layout draw the objects of a tab in nuBuilder Forte's order: content boxes first, then the order
  value, a run object after the other objects of the same order value. This only changes objects that share an order value –
  for them the keyboard's Tab order now matches nuBuilder Forte (before: top, then left).
- nuSERVERRESPONSE.objects lists the objects in nuBuilder Forte's order (one list over the whole form: content boxes, order value,
  tab, run objects last), so form code that counts on the position in that list finds the same object as in nuBuilder Forte.

## 0.8.1513 – Smaller menu button on phones
- Phones: the menu button (☰) in the top bar is smaller – 44 × 36 px instead of 56 × 40 px, closer to the other buttons.

## 0.8.1512 – Hash variables in quotes: calculations in SQL
- Compatibility check → Hash variables in quotes: a hash variable in a calculation in SQL (WHERE year = #year# - 1) can now be
  fixed too – it becomes '#year#' - 1, which the database reads as a number; the page notes this under the new line.
  Calculations in PHP code stay for a person.

## 0.8.1511 – Compatibility check: put hash variables in quotes
- Compatibility check → Hash variables outside quotes → Fix…: a page with every such spot, the line as it is and as it will be
  with quotes. Where quotes keep the code working (a value after =, <>, LIKE, in VALUES, in a list of several values, a plain PHP
  value, SQL inside PHP strings) the spot is ticked and "Fix ticked" puts the variable in quotes – '#field#', or \'#field#\'
  inside a single-quoted PHP string. Numbers after LIMIT / OFFSET / TOP, table or column names, IN (#list#), calculations and
  ORDER BY / GROUP BY are shown with the reason, to fix by hand. Only the globeadmin changes code (password asked again); forms
  get a version in their history first, every run can be undone on the same page. The quoted code works in nuBuilder Forte too.
- The check itself now reads SQL inside single-quoted PHP strings correctly: \'#field#\' counts as quoted.

## 0.8.1510 – E-mail templates: preview of read-only templates
- E-mail templates: the preview stayed empty for the read-only templates (their fields are locked, and locked fields were not sent
  with the preview request), and the mail's inline styles (button colours, spacing) were blocked by the page's security policy.
  The preview now takes the locked fields too and is shown in a frame with a policy of its own, so it looks as the mail will.

## 0.8.1509 – E-mail: scroll to the check result
- E-mail settings: after Check connection or Send test mail, the page scrolls to the result when it is below the screen
  (phones) – before, the result was out of sight under the test mail form.

## 0.8.1508 – Phones: toolbar buttons added by form code on their own line
- Phones: when a list's own code adds buttons to the toolbar row (for example filter buttons of older nuBuilder Forte code),
  the row gets a line of its own below the title and wraps – the page no longer scrolls sideways and the title stays readable.
  Lists without such buttons keep the one-line header.

## 0.8.1507 – Options button before buttons of form code
- Form pages: the ⋮ options button sits right after nuBuilder Next's own toolbar buttons; buttons that a form's code adds
  to the toolbar (for example filter buttons of older nuBuilder Forte code) now come after it instead of before it.

## 0.8.1506 – nuconfig.php editor fills the window
- Configuration file (nuconfig.php): the code editor uses all the vertical space down to the bottom of the window, also
  when the warning above it is closed or shown, the toolbar wraps or fonts load late.

## 0.8.1505 – SQL builder: code mandatory
- SQL builder: the Code field is now mandatory (marked with *, a query without a code is not saved).

## 0.8.1504 – SQL builder preview rows on one line
- SQL builder: the preview rows show one line each; long values are cut with … and the whole value shows when the
  mouse rests on the cell (values up to 4000 characters are sent, was 300).

## 0.8.1503 – SQL builder field widths
- SQL builder: the Code field is at most 350 px and the Description field at most 600 px wide on wide screens
  (full width on phones).

## 0.8.1502 – List filters 250 px wide
- System lists: on wide screens every filter (for example Group and Source type of the reports list) is at most
  250 px wide, with the same gap between them – they no longer stretch across the whole row.

## 0.8.1501 – Access levels: start page column
- Access levels list: new column Start page shows whether a level starts on its tile page (own, default or built
  automatically – a click opens the tile editor) or on its Home form (a click opens the form); a Home form that is set
  but not used shows only in the tooltip. New filter Start page (Tile page / Home form).

## 0.8.1500 – Design split button joined again
- Lists: the ▾ next to Design is attached to the Design button again – one split button without a gap, the inner
  corners square. The common look of the toolbar buttons had rounded both halves; button groups now keep their
  joined corners everywhere.

## 0.8.1499 – Database steps grouped by area
- Update → System → Database steps: the list is grouped by area – feature tables, tables shared with nuBuilder Forte,
  settings, templates and code, indexes and columns, files. Each step shows a short title, what it did, the tables it
  touched and the kind of change. The run date is shown once on top when all steps ran together, otherwise on each row.
  A search field and area chips filter the list; pending steps are marked.

## 0.8.1498 – Act as user menu above the list
- Logged-in users: the "Act as user" menu of a row now opens above the list. With only a few rows it was cut off at
  the bottom of the table and could only be reached by scrolling. Same for the button on the user form.

## 0.8.1497 – Sign-in page without version
- Sign-in page: the program name and version are no longer shown below the sign-in box – also on the other
  sign-in pages (forgotten password, new password, two-factor sign-in). Visitors who are not signed in no longer
  learn which version runs on the server. Signed-in users still find the version in System info and on the update page.

## 0.8.1496 – Notes
- Development notes: v0.8.1495 recorded as the last published release.

## 0.8.1495 – Release gate
- Release gate: the full test run (smoke, end-to-end, cross-tests with nuBuilder Forte, installer wizard, security scan). Documentation
  brought up to date: feature list (print views, favourites order, debug results with Undo, forms on phones) and the points to verify.

## 0.8.1494 – Logo not selectable
- The logo (top bar, sign-in page, own logo of Branding) can no longer be selected or dragged – no blue selection after a double
  click or a long press.

## 0.8.1493 – Setup wizard: Next on the left
- Setup wizard: Next (Apply on the last step) sits right after Back on the left of the top row, the steps follow – the mouse is
  usually on the left; on phones the order is Back · Next · step menu.

## 0.8.1492 – Setup wizard: Back and Next on top
- Setup wizard: Back, the steps and Next (Apply on the last step) are in one row at the top that stays visible while the page
  scrolls – also on small screens; the buttons at the end of the form are gone. Steps already done show a tick and can be
  clicked to go back (the answers of the open step are kept); Enter in a field still means Next. Phones and tablets show the
  steps as a menu ("3/5 · Security ▾") between Back and Next.

## 0.8.1491 – Customise: the Content tab is the editor
- Start page: Customise → Content is now the editor itself. Choosing the tab makes the page editable at once and the panel stays
  open with the tools: a searchable list of the tiles that are not on the page (+ puts one into the first group of the open tab),
  Add tile for an own tile, groups or tabs, Add group / Add tab, the favourites filter, Start from, and at its foot the state,
  Cancel and Save. The button "Edit tiles and groups" and the edit bar above the page are gone; the list of hidden tiles moved
  from the page into the panel.
- Leaving the Content tab, closing the panel, Esc or Cancel with unsaved changes asks inside the panel: Discard, Keep editing or
  Save. Without changes the page simply goes back to normal. The panel never opens on Content by itself.
- Users personalise the same way: Content puts the star, eye and grip on the tiles, Save and Cancel are in the panel.
- Phones: while editing, the panel is a lower sheet of half the screen and the page scrolls above it.

## 0.8.1490 – Back closes the File Manager editor
- File Manager: Back (phone gesture or browser button) closes an open editor or preview and stays in the File Manager instead of leaving it; with unsaved changes it asks first.

## 0.8.1489 – File Manager editor starts at the top
- File Manager: a file opened in the editor always starts at its first line, also when the file opened before was scrolled down.

## 0.8.1488 – Reset database without developer mode
- Reset database no longer needs developer mode: the globeadmin finds it on the start page (tile with a red Danger badge) on MySQL / MariaDB and SQL Server, and on the command line. The page now starts with a red Danger zone box naming the database and what is deleted.

## 0.8.1487 – No tile tooltip on touch screens
- Start page on touch screens: the black tooltip with a tile's description no longer appears after a tap or when coming back to the page; a long press opens the tile's menu with the full description instead.

## 0.8.1486 – Debug icons next to the checkbox
- Debug results: the copy and × icons of each message sit right next to its checkbox on desktop; on phones they stay at the right end of the line.

## 0.8.1485 – Debug results: delete with Undo
- Debug results: "Delete selected" sits next to "Delete all"; each message has an × that deletes it. Deleting (×,
  selected or all) no longer asks – the message that follows offers Undo, which writes the deleted messages back.
  Delete all asks only when there is too much text to keep for Undo.

## 0.8.1484 – Print view without jumping columns
- Print view of lists: the columns no longer jump in width after loading or sorting – the column widths dragged in
  the normal list are not applied there, and the table is shown once the remembered hidden / moved columns are in place.

## 0.8.1483 – Sorting in the print view
- Print view of form lists: sorting by a column title stays in the print view (it went back to the normal list).

## 0.8.1482 – Move columns in print views
- Print views (system lists and form lists): drag a column title onto another to move the column there (keyboard:
  Alt+← / Alt+→ on a title). Printing, Copy, Export CSV and Export Excel follow the shown order; Undo takes back the
  last step, Reset view restores all columns in their first order; the order is remembered per list in the browser.

## 0.8.1481 – Hide columns in the print view of form lists
- Print view of form lists (Export → HTML page): the × after a column title hides that column, Undo shows the last one
  again, Reset view all of them – as in the print view of the system lists. Remembered per form in the browser; Copy,
  Export CSV and Export Excel take only the visible columns.

## 0.8.1480 – Search without duplicate pages
- Start page search: a page that a tile already opens is listed only once (for example "Configuration file" as a
  tile and again as a settings entry); likewise two other entries that open the same page.

## 0.8.1479 – Drag cursor on the start page
- Start page: the mouse cursor shows a closed hand while a tile or a favourite is dragged, and an open hand over the
  tiles while personalising.

## 0.8.1478 – Own tile order in Personalise
- Personalise on users' tile pages: tiles can be put into an own order within each group – drag a tile by its new
  grip (mouse, pen or touch; with the mouse also by the tile itself), or use the arrow keys on the grip. Done saves,
  for this user only. Tiles the administrator adds later come at the end of their group; Back to the standard
  also removes the own order.
- Start page: after dragging a favourite (or a tile while personalising) and releasing the mouse outside it, the next
  click (for example on Done) was swallowed.

## 0.8.1477 – Tile page without greeting
- The tile page of users no longer shows the greeting "Welcome, <name>" – the tiles start right below the top bar
  (the page heading stays for screen readers).

## 0.8.1476 – Launch forms without title
- Launch forms show no title and no breadcrumb, as in nuBuilder Forte; the header row disappears completely
  when it holds no button (for administrators the Design button stays, a Back button stays when the form was
  opened from another page). The title is still there for screen readers.

## 0.8.1475 – Filter for form rights
- Access level → Form rights: a filter above the grid – chips Can add · Can save · Can delete · Print / view only · No rights
  ticked, plus Group, Data mode and Form type, together with the text filter. The title shows how many of all forms are listed;
  the box below a right's title now ticks (and shows the state of) only the rows shown.

## 0.8.1474 – Tile page without the access level line
- Start page (tile page) of users: the line with the access level (code badge and description) under the greeting is no
  longer shown.

## 0.8.1473 – Options menu without duplicates
- Forms: the ⋮ options menu is no longer shown when it would only hold Documentation and Change password – both are already
  in the user menu at the top right (typical for users without design rights). The keyboard shortcuts still work; inside
  windows without a top bar, and when the form's code fills the menu itself, it stays.

## 0.8.1472 – Password check procedures of nuBuilder Forte
- Fix: a password check procedure written for nuBuilder Forte (nu_check_password_policy reading #new_password#) refused
  every new password – the hash variables #new_password#, #confirm_password# and #old_password# (the old one when users
  change their own password) are now filled as in nuBuilder Forte.
- The procedure's message is shown as plain text: line breaks (<br>) and other HTML no longer appear as code.

## 0.8.1471 – Password reset: other address and language
- Reset password (user form): when the link goes by e-mail, the dialog now has a field for the address – prefilled with the
  user's, changeable for this one e-mail – and a choice of the e-mail's language (default: the user's language). The preview
  follows the chosen language. The user's saved address and language stay unchanged; a user without an address can get the
  link at an address typed in.

## 0.8.1470 – Arrange favourites
- Start page: the favourites can be put in any order – drag a chip of the row Favourites with the mouse, or use Move left /
  Move right in its right-click menu (long press on phones), Alt+Arrow keys on a chip. Saved at once; the side bar shows the same order.

## 0.8.1469 – Add next to additional access levels
- User form: the Add button of "Additional access levels" sits right next to its heading (was at the far right of the card).

## 0.8.1468 – Searchable additional access levels
- Searchable selects with a button next to them (for example the access level with its open button on the user form): the
  focus ring is no longer cut off by the button.
- User form: additional access levels are searchable selects like the main access level – grouped, with the description as a
  second line.

## 0.8.1467 – Admin roles: access column
- Admin roles list: "full access" has its own column Access – a soft pill in every row (Full access with a shield, or Limited);
  its tooltip names the rights that lead to full access. The column can be sorted and filtered; Rights shows only the count,
  right-aligned.

## 0.8.1466 – No keyboard on full screen
- Text editors on phones and tablets: switching full screen on or off no longer puts the cursor into the text, so the
  on-screen keyboard does not open.

## 0.8.1465 – Full screen first on phones
- Text editors on phones: the full-screen button is the first button of the toolbar.

## 0.8.1464 – TinyMCE toolbar on phones in one row
- Text editors on phones: the short toolbar is one row again that scrolls sideways – the ⋯ button opened three more rows that left
  the editor only a few lines high. Undo, bold, italic, underline and lists come first; still no menu bar.

## 0.8.1463 – TinyMCE on phones
- Text editors on phones follow TinyMCE's recommendations for mobile: no menu bar, a short toolbar with the most used buttons
  (undo, redo, bold, italic, lists) in one row and the rest behind ⋯ instead of a toolbar that scrolls sideways. Tablets keep the
  desktop toolbar; a toolbar or mobile set given by the form's code is kept.

## 0.8.1462 – Fold fields on phones
- Phones: fields can fold into one summary row at the top of a saved record – the first value as its title, the others below.
  A tap opens them; open or folded is remembered per form on the device; new records always show the fields. Set per field in
  design mode (Fold on phones, fixed-layout forms). The Notes form folds title, category and "Updated on" by default, which
  gives the note's editor more room.

## 0.8.1461 – Notes text tab
- Notes: the tab with the extra text is shown as "Text" (stored title unchanged, so nuBuilder Forte keeps its own name) and the text
  field has no separate "Text" label any more.
- Notes: more room between the bottom of the text field and the edge of the card.

## 0.8.1460 – Notes text on phones and in full screen
- Notes, text on the tab Additional: on phones the field stays inside the screen (it was as wide as on a large screen and ran
  past the edge). A full-screen button at its top right gives the whole window for reading and writing; Esc or the button
  ends it, and on phones and tablets it opens no on-screen keyboard.
- Phones in general: a text area whose width the form's code sets stays as wide as the screen.

## 0.8.1459 – HTML objects grow on phones
- Phones: HTML objects of forms with fixed positions grow to their text, which wraps onto more lines in the narrow width – the
  text was cut off and the next object covered it. Wider screens keep the height of the form.

## 0.8.1458 – Tooltip icons on phones
- Tooltip icons (attribute nu-tooltip-icon) on phones: when the field fills the width, the icon now sits after the field's label
  instead of past the right edge of the screen. On wider screens it stays right of the field.

## 0.8.1457 – Notes
- Development notes: a confirmed point removed from the open checks.

## 0.8.1456 – English as the fallback language
- Language when the browser sends none, or only languages the installation does not include: English (was German); German
  only when English is not included.

## 0.8.1455 – Code editor full screen without keyboard on phones
- Code editors on phones and tablets: the full-screen button no longer puts the cursor into the editor, so the on-screen
  keyboard stays closed when the editor is enlarged and when it goes back to its normal size. With a mouse and keyboard the
  editor keeps the focus as before.

## 0.8.1454 – Dumps with views on hosts without CREATE VIEW
- Importing a dump with views as a database user who may not create views (common on shared hosts): Reset database, the
  installer and the database set-up now check this before anything is deleted, name the views and run the import only after
  "Import without these views" is ticked. The views are left out (as procedures and triggers already were), and the result
  shows their SQL with a copy button, so someone with the right can create them later. Before, the import stopped at the
  first view and left the database half imported.
- Restoring a backup on such a server leaves the views out instead of failing; they are named and their SQL is in the log entry.
- Command line: php nucron.php reset --sql=<file> needs --skip-views in that case.

## 0.8.1453 – Notes
- Development notes: v0.8.1451 recorded as the last published release.

## 0.8.1452 – Cross-tests on empty tables
- Cross-tests against nuBuilder Forte: a form whose table is empty no longer skips its record and save checks – the test adds
  one row (required fields filled), runs them and removes the row again.
- Saving a record without a change: an untouched multiple select no longer writes "[]" into a column that was empty in a
  table shared with nuBuilder Forte (Forte leaves it empty).

## 0.8.1451 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, OWASP ZAP) and documentation
  brought up to date (feature list, help on tooltips and on Reset database, tutorial note on moving work between installations).

## 0.8.1450 – Phone list menu entries fit the screen
- Phones: in the ⋮ menu of a list's title bar, entries taken from a menu (such as Tools of the forms list) show their own
  text instead of their longer tooltip. The forms list showed "Put forms into maintenance or end it – several at once"
  instead of "Maintenance…", running off the screen. The menu is never wider than the screen, and long entries wrap.

## 0.8.1449 – Custom page drafts with own data, pages in packages
- Custom pages: a draft now works on its own copy of the page's data. Create draft copies `_data/` into
  `_draft/_data/`, and `$nu->dataDir()` points there while a designer looks at the draft. The live data is no longer
  changed by testing, and the draft's data is never published. Reset draft data (Draft and versions card) copies the live
  data again. A `secrets.php` in the draft folder (for example test API keys) wins over the live one.
- New in the page API: `$nu->isDraft()`. The database stays shared, so a page can use it to keep its draft away from live
  tables.
- Custom pages travel to other installations: the application package and project packages carry the page's code files.
  The `_data` folder, the draft, the versions and `secrets.php` never travel. The import check shows new, changed and
  removed files; on import the replaced files are kept as a version of the page, like a publish. In the folder of
  `nucron.php app export` the files are plain files below `pages/<code>/files/`.

## 0.8.1448 – Access levels and settings in packages
- Deploying from test to production: the application package (Projects → Export application, and the folder of
  `nucron.php app export`) now also carries the access levels and the settings. Access levels travel by their code: missing
  levels are added, existing ones take description, group, Home form, two-factor switch and start page; their rights follow by
  code. A level that exists only on the target is listed but never deleted. Settings travel part by part – shared settings,
  Global code, branding and logos, themes, languages, security settings, password policy, audit trail settings, custom page
  settings – each with its own line, diff and choice on import, and in the restore point. Secrets and what belongs to one
  installation never travel (secret key, e-mail, single sign-on, IP access, health key, API clients, webhook secrets,
  environment label, passwords, demo mode, debugging, backup folder).
- Projects can hold access levels as items; a project package carries the levels its rights name.

## 0.8.1447 – Phones: title bars without Save scroll away
- Phones: the title bar of pages without Save (Compatibility check, Security check and other overview pages – title, hint, Back and
  switches) scrolls away with the page instead of staying under the top bar and covering the content. Record pages keep their
  button row in view; wide screens are unchanged.

## 0.8.1446 – Second tap closes an (i) hint
- Touch screens: a second tap on an (i) closes its hint. The first tap opens it and the (i) keeps the focus, so the hint
  stayed open until a tap somewhere else.

## 0.8.1445 – Toolbars: one look for every button
- Toolbars: every button of a record or list toolbar now has the same background – View, New, Design, the (i) form info, ⋮,
  Export and Add used an outline (transparent) look next to the filled Back / Save / Clone / Delete. Buttons inside menus and
  dialogues of the toolbar keep their own look.
- Phones: the "‹ back" link of the page after a user record named the texts of the "Act as user" menu in the heading; the
  trail now takes only the heading's own words.

## 0.8.1444 – Pizza example: US defaults
- Example custom page "pizza shop": US defaults – the currency is a setting with a symbol ("$", or a code such as "USD"), sizes in
  inches, times in 12-hour form (setting "clock": "24h" switches back), order times and chart hours in the page's language.

## 0.8.1443 – Example custom page: pizza shop
- Example custom page "pizza shop" in dev/examples/pizza/ of the developer package: customers order from a menu with sizes
  and extras and follow the status of their orders live; a permission item opens the kitchen board, the menu management
  (prices, sold out today, order of the menu, a preview drawn from the toppings) and the day's numbers with charts and an
  Excel export. Plain PHP through $nu – own tables, settings JSON, transactions, audit trail, notifications,
  NuPage.fetch() with polling. The README of the folder lists the steps to install it; docs 11-01 point to it.

## 0.8.1442 – Design mode object menu without duplicate entries
- Design mode: the right-click menu of an object no longer offers "Button settings…" and "Properties…" – the
  object is already selected and its properties panel shows the same settings. Outside design mode both stay.

## 0.8.1441 – Reports with the empty launch form run at once
- Reports whose launch form is nuBuilder Forte's empty launch form (nublank) run right away, as in Forte: a run object
  with method iFrame shows the PDF inside the form, a run button opens the PDF – instead of an empty launch page.

## 0.8.1440 – Next / previous tab as in Forte
- Form code of nuBuilder Forte: $(tab).next() / .prev() of a tab give the next / previous tab again, so
  nuSelectTab($('.nuTabSelected').next()[0]) selects the next tab as in Forte (each tab sits in its own list item of the
  tab bar; a selector argument filters as usual, other elements are unchanged).

## 0.8.1439 – Dumps with routines on shared hosts
- Importing a database dump (Reset database, installer, database set-up): stored procedures, functions, triggers and events
  that the database user may not create on this server – shared hosts give no CREATE ROUTINE / TRIGGER right – are left
  out instead of stopping the import (access-denied errors only; any other error still stops it). Reset database names
  them in its result and in the log; the application works without them unless its code calls them.

## 0.8.1438 – Reset database on SQL Server
- Reset database also on SQL Server: the new first choice "nuBuilder Next: clean installation" needs no file – all tables
  and views are deleted (on SQL Server foreign keys first) and the database is built again from nuBuilder Next's install
  scripts of the database type, then the own tables, the database steps and optionally the sample application, as after a
  file. On SQL Server it is the only choice (SQL files of nuBuilder Forte are MySQL dumps; no upload there). On MySQL it is
  offered next to the files. Command line: php nucron.php reset --clean [--backup] [--sample] --yes.

## 0.8.1437 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, OWASP ZAP);
  documentation brought up to date (features list, help on labels of record forms, verify list).

## 0.8.1436 – Debug icon: Delete all
- Debug icon of the top bar: "Delete all" in the panel (for users who may delete Debug results) asks once, then
  empties the Debug results and hides the icon – no detour through Log → Debug.

## 0.8.1435 – Prompt generator: Ask AI with context, formatted answer
- Prompt generator, Ask AI: a tick box "Include the context file" sends the context file (functions, hash variables
  and the chosen tables of this installation) in front of the prompt; its size and an estimate of the tokens show
  next to it before you send. The choice is remembered in the browser.
- The answer is shown formatted (headings, lists, tables, code) with a Copy button on every code block, and Copy all
  for the whole answer. Nothing of the answer is stored.
- Without an AI provider, administrators who may set one up see a greyed Ask AI with a link to AI providers; the
  note "sends it nowhere" shows only while Ask AI is not offered.

## 0.8.1434 – Labels on top
- Prompt generator, files, permission items and translations: field labels sit above the fields, as on every
  other page (they stood on the left). On the prompt generator Code and Description share one row; the item's
  Active tick box has its label next to it.

## 0.8.1433 – Lookups as one control
- Lookups look like one field: code, search button and description share one border and its rounded corners, at the
  height of the other fields (in grid layouts the lookup was smaller); the description keeps the light read-only fill,
  and the focus ring goes around the whole lookup.

## 0.8.1432 – Run the browse SQL
- Browse SQL: ▶ Run in its code editor (design mode Code and the list's side pane, also Ctrl+Enter) runs the SQL as written –
  saved or not – read only, with the hash variables filled as on the list. A window shows the rows with paging (10–100 per
  page, at most 1,000 rows), the number of rows and the time, all columns or only the list's, Copy as CSV and the SQL as
  run. An error is shown there and puts the cursor on its line. Only one SELECT / WITH; only for those who may design the form.

## 0.8.1431 – Code editor toolbar in groups
- Code editors: the toolbar buttons are grouped by purpose – Insert and # first, then undo / redo, search / replace,
  comment / format / check, and copy, spaces and full screen at the end (at the right end where there is room).

## 0.8.1430 – Code parts without flashing marks
- Design mode, Code: switching between the code parts (e.g. CSS → PHP After Save) no longer flashes error marks for a
  moment – the syntax check of the newly shown part ran once in the previous part's language.

## 0.8.1429 – Column menu copies the column id
- Lists: the head of a column title's right-click menu now shows and copies the column's id (as in nuBuilder Forte),
  not the id of the title element. The title cell also carries nuBuilder Forte's attribute data-nu-title-id.

## 0.8.1428 – Edit translations from the form table
- Translations of one form: an existing translation in the table is now a link – click it to change the translation;
  Save brings you back to the table. nuBuilder Forte's own translations open read-only with Override, as before.

## 0.8.1427 – Section buttons only when needed
- Design mode: the section buttons at the top of the properties panel are hidden while every section fits without
  scrolling (e.g. a wide panel). When some sections are folded and everything fits, only the "unfold all" button stays.

## 0.8.1426 – Resizable design panel
- Design mode: the properties panel on the right can be made wider by dragging its left edge (also with ← / → on the edge;
  a double-click gives the standard width back). The width is kept in this browser, 320 px up to 60 % of the window.
  From about 620 px the panel's sections flow into two columns, so much more fits without scrolling.

## 0.8.1425 – Labels not selectable
- Labels of record forms can no longer be selected (as in nuBuilder Forte), so double clicks and drags do not mark them.
  The globeadmin and users who may design the form can still select and copy them.

## 0.8.1424 – Back to the referring website after sign-in
- Back to another website after the sign-in: a link with `&redirect` (e.g. `index.php?p=home&redirect`) opened while not signed
  in keeps the browser's Referer – the page the link was on – and opens it again after the sign-in (password, two-step login,
  passkey, single sign-on). Only http / https addresses of another website count, kept for 30 minutes; each return is logged.
  Browsers often name only the website, not the page. Users who are already signed in stay in nuBuilder Next.
- A redirect to another website after a form post is now a page that moves on by itself – the page's security rules
  (CSP form-action) stopped a direct redirect there.

## 0.8.1423 – View mode without flicker
- View mode: stepping to the next or previous record (and records that open in view mode by themselves) no longer shows the
  edit form for a moment before the data sheet appears – the page stays hidden until the sheet covers it.

## 0.8.1422 – View mode bar as wide as the sheet
- View mode of records: the bar's controls line up with the edges of the data sheet instead of the window's – on a wide screen
  the previous / next arrows and Edit no longer sit far away on the right. The badge and the "Always open in view mode" switch
  are on the left; the arrows and the position form one group next to Edit, which is now the main (blue) button.

## 0.8.1421 – PHP 8.6 in CI
- CI tests PHP 8.6 too: a row MariaDB 11.4 × PHP 8.6. While the PHP set-up of the CI still installs a nightly build of 8.6,
  a failure of this row is shown but does not fail the run; each job prints its PHP version (`php -v`).
- The unit tests refuse the functions PHP 8.6 deprecates (is_double, is_integer, is_long, doubleval, strcoll, metaphone,
  spl_classes, spl_object_hash, mysqli_get_charset, SORT_LOCALE_STRING, the CSV methods of SplFileObject, mysqli's
  get_charset / stmt_init) – nuBuilder Next's own code uses none of them.

## 0.8.1420 – Release gate
- Release gate: smoke, end-to-end, compatibility, installer wizard (also an existing database of nuBuilder Forte 4.5) and
  security scan.

## 0.8.1419 – Width 0 hides a list column
- Design mode → Browse list: typing 0 as the width of a column hides it (as the eye button does) – the 0 became 100 before.
- Installer test: also an existing database of an older nuBuilder Forte (OLD_DUMP); FEATURES.md and TODO.md brought up to date.

## 0.8.1418 – Older nuBuilder Forte databases brought to 4.9
- Existing databases of an older nuBuilder Forte (before 4.9, e.g. 4.5): the installer accepted such a database, and after the
  sign-in "Create missing tables" stopped with an SQL error (a column of 4.9 was missing) and left the database half set up.
  Now the installer's content step says the database is older than 4.9 and offers to bring it to the structure of 4.9 (tick
  "Bring the database to nuBuilder Forte 4.9", after the backup tick); Install does it as nuBuilder Forte's own update does –
  missing tables and columns are added, the old views of 4.5 are replaced, no data is deleted – then adds the missing tables of
  nuBuilder Next. "Set up the database" (a hand-written nuconfig.php) offers the same with the button "Bring to nuBuilder
  Forte 4.9" instead of only explaining. The integrity check no longer lists 4.5's own views as a problem on such a database.
- Code of nuBuilder Forte's system forms that reads $GLOBALS['nuSetup'] (the setup row) gets it, as in nuBuilder Forte.
- Tested with the database of nuBuilder Forte 4.5.1 both ways (installer on the existing database, uploaded SQL dump): every
  page of nuBuilder Next and every form of the database open without errors. Four of Forte 4.5's own system forms (run list,
  table list of the report builder, CSV transfer, authentication) still need nuBuilder Forte's own update to 4.9.

## 0.8.1417 – Audit columns switch in design mode
- Design mode → Form settings → Data: new switch "Audit columns". It shows whether the server fills created_at /
  created_by (new records) and updated_at / updated_by (changes) of the form's table on every save – so far this was an
  invisible mark the New form wizard set for a new table. It can now be turned off, and turned on for an existing table
  that has these columns. The (i) tip says which of the four columns the table has; without any of them the switch stays
  off and greyed.

## 0.8.1416 – Icons on the Excel tiles of the sample
- Sample application, version 26: the start page tiles "Orders to Excel" and "Excel with chart" have icons like the other
  tiles (an Excel file, a file with a bar chart). Refresh the sample on Settings → Sample data to get them.

## 0.8.1415 – Menus without text selection
- Menus no longer select their text on a long press: a long tap on an entry or the heading of a menu on a phone (the
  start page's tile menu, the user menu, the ⋮ menus, the right-click menus of forms) used to mark its text and open the
  phone's copy bar; fields inside a menu and the form info panel stay selectable.

## 0.8.1414 – Browse list workspace stays open while editing
- Design mode, Browse list of a list: changing a column's title, width, alignment or a list setting no longer reloads the
  page after every field and throws you back to the list. The changes go into the draft right away; the list behind the
  workspace is drawn again when you go back to the form. The focus stays on the field you moved to.

## 0.8.1413 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, installer wizard, security scan).
- Documentation: Shown as in the New form wizard (tutorial), the debug icon (tutorial), points to verify.

## 0.8.1412 – New form wizard: Shown as per column
- New form wizard: "Shown as" for every column – choose the object a column gets, as in nuBuilder Forte's form builder.
  It starts with what the wizard makes by itself and offers what fits the column: select and multiselect (a line below
  the row takes the options: value|text pairs, a JSON list or a query), lookup (choose the form to look up in), a Yes / No
  select, text area or rich text editor. Works for a new table and for the chosen columns of an existing one; the wizard
  is a little wider so the column grid fits.

## 0.8.1411 – Lookup dialog without the size jump
- Lookups: the dialog no longer appears at another size for a moment and then jumps to fit the list. Its content stays
  invisible until the list inside is ready and the dialog has its final size, then fades in; the list of the previous
  lookup is no longer shown while the next one loads.

## 0.8.1410 – SQL check message on SQL Server
- SQL check of the code editors on SQL Server: the message of a marked line no longer starts with the ODBC driver's prefix
  ("[Microsoft][ODBC Driver 17 for SQL Server][SQL Server]") – only SQL Server's own text is shown.

## 0.8.1409 – Debug icon in the top bar
- Debug icon in the top bar: as soon as new Debug results are written (an error in form code, a failing query of a field,
  nuDebug() …), a red bug with their number appears next to the bell. A click lists the newest entries; "Mark as read" or
  opening Debug results makes it go away. It appears only while there is something new and only for users who may open
  Debug results, and it looks again every minute and right after a button or a save of a form talked to the server.

## 0.8.1408 – SQL Server: sample refresh
- SQL Server: refreshing or installing a sample set (sales sample, ticket system) no longer stops with "Table … already exists
  and is not part of the sample data" right after its old tables were removed. A table dropped on SQL Server was still
  counted as existing until the next page load; every statement that may change tables on SQL Server now refreshes that list.

## 0.8.1407 – Release gate
- Release gate (documentation: installer with a nuBuilder Forte dump, star in the start page search, Getting ready dots; README install note; FEATURES).

## 0.8.1406 – List rows with table links
- Lists: link-like buttons inside list cells (the table name that opens the database tool, the number of access levels in the
  forms list) take the cell's text size and no border – with a database tool installed the rows of the forms list were 34 px
  instead of 33.

## 0.8.1405 – Getting ready: find the points to fix
- Getting ready: the step list shows a red dot next to every step with a point to fix and a yellow dot next to steps with a point
  to look at. The red "… to fix" next to the count is now a link: it opens the step with the next point to fix and highlights that
  point; clicking it again goes on to the following one.

## 0.8.1404 – Notes
- Development notes: the Adminer 6.3.1 and PhpSpreadsheet 5.12.0 packs are in the GitHub release "libraries".

## 0.8.1403 – Adminer 6.3.1, PhpSpreadsheet 5.12.0
- Library packs: Adminer 6.3.1 (security fixes – among them SQL and HTML injection fixes and a stricter CSRF token – plus
  Ctrl+K search) and PhpSpreadsheet 5.12.0 (reads and writes WMF / EMF pictures; the pack now includes PHPOffice's WMF library).
  Both are offered on Update → Libraries once they are in the GitHub release "libraries".
- dev/pss_assemble.py: builds PhpSpreadsheet 5.12.0 by default, with its new dependency phpoffice/wmf.

## 0.8.1402 – Installer: progress while checking a dump
- Installer, step Content: with "nubuilder4.sql of a nuBuilder Forte 4.x version" selected, Check and Next show a spinner on the
  pressed button ("Uploading and checking the file …" or "Checking the file …") and a note to keep the page open; the buttons are
  disabled meanwhile, so the step cannot be sent twice.

## 0.8.1401 – Installer: complete nuBuilder Forte dumps
- Installer: a complete dump of a nuBuilder Forte database – nuBuilder Forte's tables plus the application's own tables and
  views – is accepted on the Content step. Before, only nuBuilder Forte's own tables were allowed and Check refused the first
  table of the application. Still refused: other databases, users and rights, files (INTO OUTFILE, LOAD DATA) and anything with
  an explicit DEFINER.
- Installer: Install imports such a dump in steps of a few seconds each, with the progress in percent on the button, so a large
  dump (several hundred MB) does not meet the web server's time limit. The file is not read a second time when it has not
  changed since Check.

## 0.8.1400 – Installer: chosen dump selects its option
- Installer, step Content: choosing a nubuilder4.sql (upload or a file of _install/) now selects "nubuilder4.sql of a nuBuilder
  Forte 4.x version" by itself – before, the default "nuBuilder Next's own tables" stayed selected and was installed when the
  radio button was not changed. Selecting another choice clears the chosen file; the server also takes a chosen file or its
  Check button as the dump choice.

## 0.8.1399 – Star in the start page search
- Start page search (desktop, mouse): a result that is a start page tile shows a star at its right – on the row under the mouse
  and on the selected row; favourites always show the filled star. A click adds or removes the favourite at once without opening
  the tile; a short message with Undo confirms it. Ctrl+Shift+F in the search field does the same for the selected row. Results
  that are no tile (pages, forms, procedures, reports) have no star. Emptying the search reloads the page with the new favourites.

## 0.8.1398 – Installer: large dumps
- Installer and database set-up: a nuBuilder Forte dump larger than 64 MB is accepted. A .zip or .sql.gz is unpacked next to it
  and the SQL is checked and imported statement by statement instead of being read into memory as a whole – a dump copied into
  _install/ has no size limit any more (an upload is still limited by PHP's upload size). The disk needs room for the unpacked SQL.
- Tests: the installer test now installs a dump of more than 64 MB from _install/ and checks that every row arrived.

## 0.8.1397 – Installer Test connection
- Installer: Test connection on the Database step ended with "Maximum call stack size … reached" (or a time-out) on a fresh
  installation – reading the page width setting before nuconfig.php exists started the error page again and again. Fixed; the
  error page of a missing nuconfig.php can no longer call itself.
- Installer and database set-up: when an uploaded dump cannot be read, the message now says why – the SQL is larger than 64 MB
  (import it into the database first, or use Reset database after the installation), the .zip holds no .sql file, or it holds
  several and none is called nubuilder4.sql.
- Release gate: the installer test (whole wizard with an uploaded nubuilder4.sql) is now part of every gate.

## 0.8.1396 – Notes
- Development notes: v0.8.1395 published on GitHub.

## 0.8.1395 – Release gate
- Release gate

## 0.8.1394 – Forum code on nuBuilder Next
- Code from the nuBuilder Forte forum runs in more cases (found by running the forum's 4.x code samples on nuBuilder Forte and on
  nuBuilder Next):
  - JavaScript `nuSubformObject('')` returns the main form (id nuBuilder4EditForm, one row), as in nuBuilder Forte – it failed with a
    selector error.
  - PHP `nuCreateTableFromSelect()`, `db_fetch_value()` and `nuEncodeQueryRowResults()` handle a database error as `nuRunQuery()`
    does: a Debug result, then -1 / false / no rows, and the code goes on (before, the procedure stopped).
  - A popup or lookup window carries nuBuilder Forte's ids while it is open (`#nuDragDialog`, the iframe `#nuWindow`, the overlay
    `#nuModal`): code that sizes the popup from inside or checks whether it runs in one works. A width set by such code is kept.
  - Labels get nuBuilder Forte's classes by their validation (`nuNone`, `nuBlank`, `nuDuplicate`, `nuDuplicateOrBlank`), the id field
    of a lookup `nuHiddenLookup`, the page `nuBrowseBody` / `nuEditBody`; `window.nuDocumentID` is set; the list pager has the ids
    `#nuFirst`, `#nuLast` (previous page) and `#nuEnd`.
- PHP warnings of procedures and form events (an undefined variable, say) are shown to the globeadmin as a yellow notice (the first
  three; the rest in the server's error log). Users still see nothing.

## 0.8.1393 – Icon of the procedure output page
- Procedure output page (nuRunPHP in a new window): the page now carries nuBuilder Next's browser icon (or the logo when Branding
  uses it as icon). Without one, the browser showed the icon of the web server's root folder – often that of another program.
  Output with its own icon keeps it.

## 0.8.1392 – CI: third-party deprecations
- Automatic tests on GitHub: deprecation notices from third-party libraries (e.g. the TCPDF copy of nuBuilder Forte on
  PHP 8.5) are shown as notices and no longer fail the job; messages from nuBuilder Next's own code still do.

## 0.8.1391 – Notes
- Development notes: v0.8.1390 published on GitHub.

## 0.8.1390 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, ZAP); the documentation, the tutorial,
  FEATURES.md and the open points were brought up to date first.

## 0.8.1389 – nuRunPHP output page
- nuRunPHP: the output of a procedure gets a page with an address of its own (as nurunphp.php?i= in nuBuilder Forte).
  A procedure that links to itself with extra parameters ($_SERVER['REQUEST_URI'] . '&name=value') now runs again with
  $_GET['name'] – the link used to go to the form API and ended with "POST required". A reload runs the procedure again;
  the address works for some hours in the session that opened it. Downloads and the iframe of nuRunPHP work as before.
- Tests: the database reset test listens for the reset steps before it starts the reset (a small dump could finish its
  first steps before the test looked).

## 0.8.1387 – Row height of the procedures list
- Procedures list: the "Used in" column no longer makes its rows a little taller than the other lists.
- Tests: adjusted to the larger manifest, the opt-in for the list SQL in the browser and the timing of lookups.

## 0.8.1386 – Code search Replace button
- Code search: Replace is now a button in the search row – on phones an icon next to Options and Filters, on wider screens with its
  name. It turns light blue while the replace field is open. The small link below the search field is gone.

## 0.8.1385 – Always open in view mode
- View mode: new switch "Always open in view mode" in the view's top bar. When it is on, records of that form open in view mode
  first – for you only, stored with your user (every device). New records and copies still open for editing; after Edit the record
  stays open for editing, also when Save reloads it; links with view=0 open for editing. A short message confirms the change; switch
  it off in the same place. Works on every form and on the user form.

## 0.8.1384 – View mode of records
- View mode of a record: a View button next to the record buttons (or Ctrl+Shift+V) shows the whole record as a read-only data
  sheet – every tab at once, fields as text, sub-forms as small tables, no inputs, buttons or links. Empty fields are hidden (Show
  empty fields brings them back), ← / → step through the records of the list it was opened from, Esc or Edit goes back, Ctrl+P
  prints the sheet alone. Fields the form's code hides, withheld and masked fields stay as on the record page.
- Works on every form and on the user form; a form can show up to six fields as key facts on top (design mode → Data → Key facts
  in view mode).

## 0.8.1383 – Lists keep their sideways position
- Phones and narrow screens: a list shown as a table keeps its sideways scroll position when you sort, page, filter or reload it (system
  lists and form lists, per list in the browser tab); after a sort the column you sorted by is moved into view when it is off screen,
  next to the fixed first column.

## 0.8.1382 – Procedures: sort by Used in
- Procedures list: the column "Used in" can be sorted – by the number of forms, then by the number of places; procedures not used and
  hooks come last (or first, the other way round).

## 0.8.1381 – Phones: first column title stays on top
- Fix: lists shown as a table on phones – after scrolling down (column titles stay at the top) and then sideways, the other column titles
  slid over the title of the first column; it now stays on top.

## 0.8.1380 – Procedures: where they are used
- Procedures list: new column "Used in" – the number of forms that use the procedure; the menu behind it lists every place with a link
  (run buttons, objects with it as Select or display procedure or lookup PHP, reports, dashboard widgets, start page tiles, calls in code).
  "≈" marks counts that include calls found in code by their text; form hooks and global hooks are marked as hooks.
- New filter "Used in" on the procedures list: used, not used or hook – for cleaning up (a procedure run from the server's cron or called
  by a name built at run time shows as not used).
- Procedure page, tab Usage: the same places, each with a link (also dashboard widgets, start page tiles, HTML objects and Global code),
  a note for hooks; deleting is blocked while a widget or tile still uses the procedure, and the delete question names the code places
  that still call it.

## 0.8.1379 – Import: parts that exist only here
- Import of a project or application package: parts that exist here but not in the package are listed as "Only here" – for a project
  package the parts of the same project, for the application package every own part. They stay unless you choose Delete per row or
  switch on "Delete all listed".
- A part that something kept still uses (a form opened as sub-form, lookup or button target, a form an access level starts with, a
  procedure or report behind a button) cannot be deleted – the row says by what. Tables are never deleted.
- Access rights on the package's forms, procedures and reports for levels the package gives no right show as one "Only here" line and can
  be removed the same way.
- Deleted parts go into the restore point too, so importing it brings them back; a deleted form is also kept in the form history.
- Command line: nucron.php app import lists parts no longer in the folder as "delete?"; --yes --delete deletes them, --keep=<kind>|<id>
  protects single ones.

## 0.8.1378 – Dev, test and production: application packages and git folders
- Moving the application between development, test and production: Projects → Export application (globeadmin) packs every form,
  procedure, report and the other parts that are not built in, with the table structures, into one package to import elsewhere.
- Project packages now also carry permission items, formats, files, data exports and webhooks (without their secrets), the access
  rights of forms, procedures and reports (matched by the code of the access level) and the translations of the forms' texts.
- Import: a table that exists gets the columns the package has and it lacks (nothing is dropped or changed); help pages that did not
  change show as "the same"; before anything is replaced, the current versions are kept as a restore point in the backup folder,
  linked in the message after the import – importing it undoes the replacements.
- Git: php nucron.php app export --dir=<folder> [--project=<code>] writes the application as a folder – one folder per item, code in
  files of its own; the same database always writes the same files, so a git diff shows only real changes. php nucron.php app import
  --dir=<folder> lists what an import would do, --yes imports.
- Fix: the formats of a project package overwrote the package's format name, so a package with formats could not be imported.

## 0.8.1377 – List SQL in the browser only on request
- Lists: the list's SQL is no longer sent to the browser by default – it showed table and column names and the filter to anyone
  with the browser's tools. A form whose JavaScript needs it (nuCurrentProperties().browse_sql) switches it on in design mode →
  Browse list, "Send the list's SQL to the form's JavaScript"; without the switch it holds only the hash variables without a value.
- Procedures started from a list always get the list's SQL in nuHash()['browse_sql'] – the server takes it from the list it showed,
  never from the browser, so a changed value sent by the browser has no effect.
- Compatibility check: JavaScript that reads browse_sql on a form with the switch off is listed under nuBuilder Forte 4.9 features.

## 0.8.1376 – More (i) tips open their documentation section
- Phones and tablets: a long tap on an (i) now opens the documentation section about that setting on many more pages – e-mail,
  updates and backups, plugins, data export, code search, webhooks, AI providers, single sign-on, IP access, security settings,
  themes, setup wizard, the start page tab of access levels, the user form, the new form wizard, the compatibility check, reports
  with AI and debug results. Other (i) icons open the page's own chapter as before.
- Design mode: F1 and the long tap open the chapter about designing a form instead of the one about editing records.

## 0.8.1375 – Long tap on the toolbar (i)
- Phones and tablets: a long tap on the (i) button of the toolbar (record and form information) also opens the page's chapter of the
  documentation; a short tap still opens the information panel.

## 0.8.1374 – Long tap on (i) opens the documentation
- Phones and tablets: a long tap on an (i) opens the documentation in a new tab – the section about that field where there is one
  (on the user form: Code, one-time login link, admin role, password reset), otherwise the page's own chapter, as F1 does on a
  computer. A short tap still shows the hint; the icon grows slightly once the tap is long enough.

## 0.8.1373 – User code uniqueness switchable
- Users: the hint on the Code title no longer suggests "Cost centre" as a new title – the code is unique, so only one user could
  have each cost centre. The example is now "Staff number", and the hint says whether codes must be unique.
- Users: the globeadmin can switch off that each user has a different code – in the rename dialog of the Code title (pencil),
  switch "Each user has a different code". Then several users can share a code (e.g. a cost centre) on the user form, in the data
  import and over the REST API; the key mark next to the title is hidden and the integrity check no longer lists doubled codes.
  On by default.

## 0.8.1372 – Push only on request or with a gate
- Development notes: fast releases are no longer pushed to GitHub – only on request or with a release gate, so the branch main
  (and "Get branch main" on the update page) stays on tested or explicitly pushed versions.

## 0.8.1371 – CI on PHP 8.4 and 8.5
- Automatic tests on GitHub also run on PHP 8.4 and 8.5 (installation, browser smoke test, self-test, unit tests and the check for
  PHP warnings and deprecations), and the static code analysis also reads the code as PHP 8.4, so functions that newer PHP versions
  removed or changed are reported early.

## 0.8.1370 – Code analysis follow-up
- Development scripts: findings of the code analysis fixed – the style sheet folding script states where no
  target rule exists (its output is unchanged), and the release script only reads the library index from its
  fixed GitHub address.

## 0.8.1369 – main follows every release
- From now on every version is also pushed to the branch main on GitHub, so the update page's "Get branch main" brings the
  newest version. GitHub releases stay at the release gates; versions between them are marked "Not fully tested".

## 0.8.1368 – Update from the branch main
- Update from the branch main: the update page's GitHub card has a button "Get branch main" that downloads the repository's
  branch main instead of a release and checks it exactly like a release (signature of its manifest, every listed file). A GitHub
  archive downloaded by hand (…/archive/refs/heads/main.zip, one top folder) can also be uploaded; its other files are never copied.
- The repository now also holds the minified copies of the scripts and styles, so an archive of main is a complete package.

## 0.8.1367 – Save in records added from a lookup
- Fix: a record added from the list of a lookup (the + in the lookup window, e.g. a new category while editing a note) showed
  no Save button. It now shows the record's buttons; after saving, the window closes with the new record chosen.

## 0.8.1366 – File Manager toolbar on phones
- File Manager on phones: the toolbar buttons have the same width with and without selected files; they only get narrower
  when the row has no room for them.

## 0.8.1365 – Plugin documentation
- Documentation of plugins completed: a tip in the tutorial (Updates and backups), and the help pages of the update page,
  the command line, the REST API and admin roles now name what plugins add there.

## 0.8.1364 – Plugins
- Plugins: extensions written by other developers, each in a folder of its own in plugins/ (plugin.json + plugin.php). A plugin
  talks to nuBuilder Next only through one versioned interface ($plugin) and can add pages, start page tiles, user menu entries,
  admin rights (group Plugins of the admin roles), a settings page, scripts and styles, its own tables and stored values, REST
  routes (scope plugin:<id>) and tasks for the server's cron, and listen to events: before / after a record is saved or deleted
  (it can refuse), sign-in, before an e-mail is sent, housekeeping, and changes to the system lists.
- Update → Plugins (globeadmin): the installed plugins with version, status and signature; switch on / off, settings, remove (also
  with its tables and data). Plugins arrive by copying their folder onto the server, or by uploading a package – uploading is off
  until it is switched on. Before installing, the package is checked (name, version, signature, tables, what it needs).
- Signatures: a signed plugin lists the hash of every file; nuBuilder Next's own key and the trusted keys added on the tab count.
  A plugin whose files changed after signing cannot be switched on; an unsigned one asks once more.
- Safety: a plugin that throws an error, or ends PHP with a fatal error inside its folder, is switched off by itself and logged;
  ?safe=1 loads no plugin on a page; php nucron.php plugins off switches every plugin off from the command line. Updates never touch
  plugins/, and Check package lists the plugins a new version would stop.
- For plugin developers (development package): an example plugin that uses every part (dev/plugin-skeleton/) and a tool to create a
  signing key, sign a plugin and build its package (dev/plugin_sign.php). Documentation: Help → Customisation → Plugins.

## 0.8.1363 – Release script clean-up
- The release script cleaned up after a code analysis report (files closed properly, the main function split into steps);
  packages are built as before.

## 0.8.1362 – Code analysis follow-up
- Internal names of a few one-time values in the session renamed after a code analysis report (no change of behaviour).

## 0.8.1361 – Script clean-up
- Development scripts for style sheets and the form runtime cleaned up after a code analysis report (files closed
  properly, long functions split); their results are unchanged.

## 0.8.1360 – Notes
- Notes only: the published GitHub release recorded (v0.8.1359).

## 0.8.1359 – Release gate
- Release gate: smoke test, all end-to-end tests, the comparison with nuBuilder Forte and the security scan.

## 0.8.1358 – Code review: long lines and comments
- Code review, long lines (L5): long lines of the page templates are wrapped between the attributes of their tags – the pages send
  the same HTML as before (only the spaces between attributes became line breaks). Long texts and strings stay on one line.
- Code review, comments (Q6): version numbers taken out of the remaining comments; only the ones that say which data or links of
  older versions the code still reads stay. The tests now check both rules.
- Performance review: the cache of form definitions across requests is decided against – what it would save is small, and it would
  need a safe way to notice changes made in nuBuilder Forte.

## 0.8.1357 – Code review: long functions and copied code
- Code review, long functions (L4): the user import now checks and writes its rows in named steps (the check of each row, the write, what
  follows the write); the form's "Access levels" dialogue and the start page's Customise panel are built from one small function per part.
- Code review, copied code (D5): IP access and single sign-on read and store their settings and list the access levels through shared
  functions; advanced search and the pivot work out whether a list column holds dates, numbers or text with the same function. The two
  cloners stay as they are – similar in shape, different jobs.

## 0.8.1356 – Usability: the rest of the page list
- Dashboards: table widgets show readable column titles instead of the column names of their query ("cus_name" → "Name"); a line chart
  over many days shows about six dates on phones instead of overlapping labels.
- Form lists with more than three column filters start with them folded on tablets too, as on phones – the funnel opens them.
- Tablets (768–991 px): the fields of the automatic and grid layouts grow into the width of their row, so selects and lookups are no
  longer cut; design mode uses the phone's bottom sheet, so the properties panel no longer covers the form.
- Calendars: the arrow buttons have a name for screen readers.
- Phones: list cards of nuBuilder Forte's system forms show the first five values; the dashboard editor shows each widget as a card; an
  e-mail template has one way back (breadcrumb E-mail / Templates) and its notices folded behind "More information".
- Settings → Data & logs: the audit trail switch and how long it is kept are in one row.
- API clients: the note about the missing secret key stands below the page title.
- Form cloner and App cloner: an empty list offers one way to add the first configuration.
- Report designer: the page can be reached with the Tab key (focus ring; the arrow keys move the selection).
- User Home: a tab without buttons shows whoever may design it a short hint instead of an empty card.
- Ticket sample (version 12): the start page greets the globeadmin without an empty name; the Status and Due columns of the tickets list
  fit their values. Refresh it under Sample data.

## 0.8.1355 – Code review: style sheets by component, page classes, long functions and lines, shared code, comments
- Code review, style sheets (L2): the corrections that had been added at the end of the style sheets now sit next to the rules of their
  component; only moves that cannot change which rule wins were made, and the computed styles of every element on 48 pages (light,
  dark, phone width) are the same as before.
- Code review, pages (R7): every page with actions now hands them to a class of its own – the page reads, shows and renders, the class
  does the work; no page defines functions of its own any more.
- Code review, long functions (L4): saving a record, the top bar, the list card, saving a user, the code search sources and the check of
  Form with AI are split into named steps.
- Code review, long lines (L5): program lines longer than 200 characters are wrapped (only the spacing changed).
- Code review, copied code (D5): one shared piece of code each for the design settings kept with an object (design mode and drafts),
  the access level list of procedures and reports, the head of the sign-in pages, HTML cleaning, reading a JSON setting, reading a file
  from an update package, the sort order and grouping of reports (PDF and Excel) and reading the JSON of an AI answer.
- Code review, comments (Q6): version numbers removed from comments – the history stays in this changelog.

## 0.8.1354 – Code review: session keys, SQL helpers, lists, pages, runtime, styles, tests
- Code review R10: every key nuBuilder Next keeps in the session is now a named constant with one line saying what it holds (about 90
  keys, 414 places); the unit tests fail on a key written as text.
- Code review R8: SQL that differs between MySQL and SQL Server and came back again and again (date values, table options, text casts,
  JSON values, the first rows of a query, adding a column, dropping a table, quoting a name, savepoints) is written once in the database
  layer; about 40 places use it. Nothing changes on MySQL; the SQL Server forms are those of before.
- Code review L3: the definitions of the system lists (columns, filters, views) moved from one 2,000-line file into one file per list.
- Code review R7: the work of the three largest pages moved into classes – the actions of the update page (upload, install, backups,
  library packs …), the actions and the Save of the user form, and the list / record preparation of the form page. The pages read the
  input, call these classes and show the result. No change in use.
- Code review L1: the form runtime (6,400 lines in one function) is kept as 39 parts by topic for development and joined into the one
  file the pages load when a release is built – the delivered file is the same as before.
- Code review L2: in the style sheets, 74 later corrections were folded back into the first rule of the same selector where that cannot
  change any style (nothing in between sets the same kind of property); 20 rules fewer. A comparison of the computed styles of every
  element on 48 pages in light, dark and phone width found no difference.
- Developers: the end-to-end tests are one file per area (forms, design mode, lists, users, start page …) with the run order kept; see
  CLAUDE.md, Conventions.

## 0.8.1353 – Code review: errors, sessions, static analysis
- Code review Q1: failures the code goes on without on purpose are no longer swallowed in silence. About 150 places that caught an
  error and did nothing now pass it to one helper, which writes a line to the server's error log while developer mode is set in
  nuconfig.php (nothing otherwise). Only failures that are expected in normal use (an index that already exists, a table that is not
  there) stay quiet, marked as such; the unit tests fail on any new empty catch block.
- Code review Q5: two places that read another session (the installable app's manifest and the sign-in taken over from nuBuilder
  Forte) no longer change a session setting that PHP 8.4 marks as deprecated and PHP 9 removes. Nothing changes in use; the unit
  tests now also look for the other session settings PHP 8.4 deprecates.
- Code review Q3: static analysis (PHPStan) runs at level 4. The findings of the existing code – all false alarms of the kind
  described in dev/phpstan.neon – are kept in a baseline file, so new code must pass level 4.

## 0.8.1352 – Release gate
- Release gate: full test run (smoke, all end-to-end tests, the cross-tests against nuBuilder Forte, OWASP ZAP) over 0.8.1346–0.8.1351.

## 0.8.1351 – Repeated database reads
- Code review: repeated database reads (R5, R6, R9). The list of access levels is read once per request through one set of functions
  (all levels, one level by id, the codes, the levels ordered by group) instead of by hand in about sixty places; the forms list now
  also carries each form's status and table, with small functions for one form and "does this form exist", which replace the plain
  single-form reads (code, status, table, counts); one user's login name, label and "does this user exist" come from the user row
  that is already kept for the request.
- Values that were kept in static variables of functions or classes and came from the database are now kept for the request in the
  same place as the other shared reads: a change of the table in the same request drops them, and tests can start over. This covers
  custom user fields and their choices, reports of start page tiles, the e-mail log's user links, the people of the notification
  centre, the start page hook procedure, settings of custom pages, the rights of run buttons and list click actions, additional access
  levels of users, permission item types, help pages, project items, the form status, and the settings of the password policy, single
  sign-on, IP access, jQuery, forms for everyone and SMTP with OAuth 2.
- Developers: see CLAUDE.md, Conventions → Performance (1).

## 0.8.1350 – Code review: shared helpers
- Code review R1–R4 and Q4 – shared helpers instead of a copy in every file; nothing changes for users:
  - assets/js/nuutil.js, loaded on every page before the page's own script: creating elements, HTML escaping, the form token, a
    POST with the token, short messages, and browser storage that never throws. The page scripts call these instead of their own
    copies (37 files); the form token is no longer written into requests by hand (26 places); one escape function to review.
  - The form token is also in a meta tag of every page, so scripts find it without a data attribute.
  - One PHP helper for the (i) tooltip next to labels (about 75 hand-written copies replaced) and one for JSON answers (17 pages):
    every JSON answer now has the same headers (JSON in UTF-8, not cached, no content sniffing).

## 0.8.1349 – Code review: dead code removed
- Code review D1–D4 and Q2 – dead code removed, nothing changes for users:
  - Methods that nothing called (a masked-value helper, a table-cache reset, the projects of one item, a count of unencrypted
    authenticator secrets) and three constants nothing read.
  - 58 texts without a reader, in all eleven languages. The language check (dev/check_lang.php) now reports texts that no file names –
    also counting the prefixes the code completes at run time – as a note.
  - Style rules of the former form builder and other rules no page uses any more (toolbar groups, list and column editors, a sticky
    action bar, a notifications column, …).
  - ESLint warns about unused variables inside functions; the one it found is removed.

## 0.8.1348 – Usability: page-by-page fixes
- Usability review, page by page – ten fixes:
  - Notifications the system writes (a to-do that is due or newly assigned) are in the language of the person who gets them,
    not of the request or cron run that wrote them.
  - Help pages for users: the "View as" select has a label (the only critical finding of the accessibility check), and the page
    has one main area instead of one inside another.
  - Password policy: each select per access level is labelled with its access level.
  - IP access on phones: in Exceptions per access level the rule is shown below the name at full width (only its arrow showed).
  - Shared settings on phones: one card per setting – name, setting and category, then the value – instead of a table wider than
    the screen.
  - Documentation on phones and tablets: the index folds behind "Contents", so the text starts at the top; choosing an entry
    closes it again. On the desktop nothing changes.
  - Dashboards: From / To show only for a custom period again – date fields now follow when code hides or disables them; on
    phones the table rows no longer make the page scroll sideways, and the period select and refresh share one row.
  - Code search: the search field gets the focus only with a keyboard, so the on-screen keyboard no longer covers half the page.
  - Debug results: every message folds after a few lines with "more" / "less", as the log's details do.
  - E-mail settings: Save is in the header, as on the other settings pages.

## 0.8.1347 – DeepSource Python: release script
- Release script and minifier (development tools only, nothing changes on a server): every program is started with its full
  path and an explicit result check; the checks and the browser test run are split into smaller functions; ESLint runs from
  its own folder instead of through npx.

## 0.8.1346 – Notes
- Notes for development only: the published GitHub release is recorded (v0.8.1345), and the author of the commits pushed at a release
  gate is fixed in the development notes

## 0.8.1345 – Release gate
- Release gate (full test run: smoke, end-to-end, cross-tests against nuBuilder Forte, security scan). Before it the documentation was
  brought up to date: "Sign in" / "Sign out" in the help pages and the tutorial (as in the texts of 0.8.1344), the feature list (one
  header on phones, touch targets and text sizes, fast pages, sub-form rows as cards on phones)

## 0.8.1344 – Usability G1–G18, nuForm with code:
- Usability, the review's general findings G1–G18 as recommended (the owner: "do recommendations"):
  G1 on touch screens everything one taps reacts on 24 px or more – (i) tips, the key mark, check boxes, switches, small buttons, filter
  chips, "More information" – the look stays the same with a mouse. G2 text inside fields is 16 px on touch screens, so an iPhone no
  longer zooms the page into a field (fields of forms with fixed positions once they are stacked on a phone). G3 phones: the title of a
  record has a row of its own (up to two lines), the buttons sit below it as icons. G4 phones: every page starts the same way – the link
  "‹ previous page", then the title – also pages with only a breadcrumb (New form wizard), only a Back button (documentation) or Back
  inside a list card (translations, notifications, prompts). G5 phones: the tabs of a form that take three rows or more become one row
  that scrolls. G6 rows of tabs or sections wider than the screen: the open one is scrolled into view, the cut edge fades. G7 tablets
  (576–991 px): the buttons of a form show only their icons, the label is the tooltip. G8 form pages have a main heading again – the
  last item of the breadcrumb, it looks as before. G9 no text below 12 px (column titles, badges, counters, small labels). G10 contrast
  of 4.5:1 or more for code inside notes and warnings, the blocked Delete button of the access level form, the chosen view of the
  calendar, the calendar's All chip and grey notes in dark mode. G11 phones: no Getting ready bar (the start page's card stays). G12
  start page: two or more notices share one strip that folds – folded on phones until it is opened, remembered on the device. G13
  wording: Sign in / Sign out everywhere (English), "sub-form", plain names instead of table names in texts of the access level form
  and the Settings tile. G14 phone cards of form lists leave out empty values with their label. G15 phones: rows of a grid sub-form as
  small cards with the column titles as labels; "Table on phones" in the properties of the sub-form object keeps the table. G16 date-time
  fields of nuBuilder Next's own pages (Publish at / Until of notifications) in the language's format, as date fields already were.
  G17 touch screens: TinyMCE's "Press ⌥0 for help" is left out. G18 column titles without text got a name for screen readers (delete
  column of sub-forms, logged-in users, dashboard form, backups, translations, projects and others)
- nuForm('code:<form code>', …) opens a form by its code, as in nuBuilder Forte – it gave "form not found" (the form code alone and the
  form id worked). The same for every place that opens a form by id or code (custom pages, records over the API)

## 0.8.1343 – Form definitions in fewer statements
- Performance, form definitions (the review's P6, option A – within one request; the owner decides on a cache across requests after
  these numbers): a page that shows sub-forms and lookups reads the definitions of those forms together – one statement per table for
  all of them instead of five statements per form – and the Before Browse / Before Edit / Before Save … code of the loaded forms in one
  statement instead of one per hook. Measured against 0.8.1342 on the same data: order record (lookup, sub-form with a lookup) 59 → 46
  statements, ticket record 74 → 56 (33 → 20 ms), record with every object type 81 → 61, customer record 36 → 29; lists and pages
  without sub-forms or lookups unchanged. The definitions are the same as read one by one (a test compares them); drafts shown as a
  preview are still read from the draft
- Field access rules are read once per request for all forms (was: one statement per form on the page)
- A display field is worked out once while it is drawn (its SQL or procedure ran twice – a procedure with side effects ran them twice)
- The label of the code side panels ("Saves to …") uses the form row already loaded instead of reading the status again

## 0.8.1342 – Performance decisions: one-step statements, compressed pages, minified files, help cache
- Performance, the decisions of the review (the owner: as recommended; P6, a cache of form definitions, stays for later):
  MySQL statements in one step, compressed pages, minified scripts and style sheets, the last slow style rules rewritten and the
  help kept ready built. Measured against 0.8.1341 on the same data, 25 pages,
  requests alternating: database round trips 2,618 → 910 (−65 %), bytes of the pages 2.5 MB → 0.6 MB (−75 %), time until a page has
  fully arrived −17 % with the database on the same computer (each round trip saved counts more with a database server elsewhere)
- MySQL: nuBuilder Next's own statements go to the server in one step (the values are quoted by PHP's database driver) instead of
  prepare + execute – about 40 % less time per statement, more with a database server on another computer. Procedures, form events,
  nuRunQuery(), SQL typed by users and custom pages keep the server-side prepares they always had (a bound value where MySQL wants
  a number, such as LIMIT ?, keeps working there). Several statements in one call are refused on nuBuilder Next's connection, as
  before. $nuConfigDBOptions can still set either
- Pages are sent compressed when the browser accepts it (the start page 28 KB instead of 149 KB, the user form 18 KB instead of 81 KB) – only
  HTML pages written in one go; JSON answers, downloads and pages that send their output in parts are unchanged. The form token on
  every page is now a different text each time (masked), so a compressed page gives nothing away about it; tokens of pages that are
  already open keep working
- Minified copies of nuBuilder Next's own scripts and style sheets are in the package (dev/minify.py, run by the release: 2.4 MB →
  1.6 MB, nuruntime.js 394 → 242 KB). Pages load them; in developer mode they load the readable files. A browser cookie nunext_assets
  = src / min chooses either way
- The last 31 style rules that made the browser work out the styles of the whole page again on every change of the page are written
  differently (the breadcrumb of record pages, the header of form pages on phones, list headers on phones, the content sheet on wide
  screens, rows of auto / grid layouts, the code search, the New form wizard, the design panel, the tile editor): classes from the
  server (body classes from what the page printed, grid rows) or from the page's script; the look is the same – compared with
  screenshots old against new on desktop, phone and tablet, in dark mode and as a user. A unit test now refuses any new rule of
  that kind
- Help: the built page is kept per reader group (administrator, user preview, developer mode, and for users the forms they may open)
  in temp/help/ and read from there the next time; a changed help page, another language or an update builds it again (48 → 20 ms,
  and 745 → 228 KB sent with the compression)
- Custom pages: $nu->csrfToken() gives a different text on every call (each one accepted – do not compare it yourself); $nu->db()
  prepares statements on the server as before

## 0.8.1341 – Performance review: fewer database statements per page, lighter style work in the browser
- Performance review – every page asks the database less and the browser has less to do. Measured against 0.8.1340 on the same
  data, 25 typical pages: 1,535 → 884 database statements (start page of the globeadmin 90 → 22, of a user 88 → 33, customer list
  57 → 32, order record of a user 108 → 60), time until the first byte 29 % shorter with the database on the same computer (more
  with a database server elsewhere), style work in the browser halved (a list with badge columns 182 → 45 ms, the help 168 → 60 ms)
- Server: all settings of nuBuilder Next come with one read per request (a quarter of all statements were single settings reads);
  the user's row, the rights of an access level, permission items, hook code and the setup row are read once per request
  (NuMemo – dropped by any write to their tables); the lookups of a sub-form's rows come in one statement per column instead of one
  per row; the bell no longer loads every user to find out who the reader is; the Getting ready card, the tutorial badge and the
  sample badge of the start page use what the session already knows
- A page view writes less: "Recently used" is not written again for the page that is already on top, the temporary table of a
  list is only dropped when code of the form ran
- Dashboards: the widgets of a dashboard are answered side by side and no longer hold up the user's other pages (four widgets of
  half a second each: 2.0 s → 1.0 s; another page opened meanwhile: 461 → 14 ms). The same for a report (PDF / Excel view) and the
  exports of lists: another tab keeps working while a large file is being made. Reports whose data comes from a procedure, and
  Save / E-mail of a report, keep the session as before
- Browser: the bell asks the server right after a page load only when there is something new to announce (one request less per
  page view; the check every minute is unchanged); badge colours of lists and the text colour of buttons are worked out without
  making the browser restyle the page each time; the heights of the top bar and of the sticky title row are only written when
  they change
- Style sheets: six groups of rules made the browser work out the styles of the whole page again on every change of the page
  (2 to 30 ms each time – :has() standing in front of the element a rule styles): the highlight of the hovered list row, HTML
  objects with a dashboard, rows without columns in HTML objects, segmented controls, the breadcrumb of the compact top bar and
  the compact record pages. They are written differently now and look the same – compared with screenshots of about 110 pages
  at desktop, tablet and phone width, in dark mode and as a user
- Developer mode: every page ends with a hidden mark of what it cost on the server (#nuPerf – database statements, their time,
  the time of the request); dev/tests/perf.js compares some twenty pages with a budget, so a page that starts to ask more is noticed
- Fixed on the way: the address of the health check (Settings → Data & logs) and the links in the export of the code search
  lacked the slash after the address of the installation; the pager of the lists had a stray quote in its markup
- Not changed, listed for a decision in TODO.md: prepared statements sent in one step, compression of pages by the server,
  minified JS / CSS, the remaining :has() rules, a cache for the help page and for form definitions

## 0.8.1340 – Notes, storage key names
- Code quality: two names of browser storage keys in the user form's script renamed (reported as possible credentials by a
  secrets scan); no change in behaviour.

## 0.8.1339 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, OWASP ZAP).

## 0.8.1338 – Lookup window fit, documentation
- Lookup window: the dialogue fits the list again when the list was loaded while the dialogue was still opening (it stayed at its
  smallest height now and then).
- Documentation: tutorial tips for the health check, names while typing in the code editors and the records of forms over the
  REST API; README integration line; TODO points to verify for 0.8.1316–0.8.1337.
- Tests: adjusted to the sample's new phone mask, the Excel button of the reports list, the health check's key buttons and a
  cron run of earlier tests.

## 0.8.1337 – Records of forms over the REST API, OpenAPI
- REST API: records of the application's forms – `GET /v1/forms` (the forms the client may use), `GET /v1/forms/{form}` (fields
  and sub-forms), `GET / POST /v1/forms/{form}/records` and `GET / PATCH / DELETE /v1/forms/{form}/records/{id}`. Reading and
  writing go the form's own way: the access level's rights on the form, field data access (hidden fields left out, masked ones
  masked), validation and validation rules, the global hooks and the form's Before / After Save, Before Edit, Before Browse and
  Delete PHP, audit trail, webhooks and recycle bin.
- Lists return the rows the form's list shows, with `q` (the list's search), filters per field (`field=value`,
  `field[gte]=…`, `like`, `starts`, `in`, `null` …), `sort`, `limit` / `offset`, `fields`, `include` (sub-form rows) and `expand`
  (lookups as id, code and description). PATCH changes only the fields sent; sub-form rows with an id are changed, without one
  added, with `"_delete": true` deleted. Errors of the form answer 422 with its messages; warnings of validation rules too, unless
  `?accept_warnings=1`. PATCH and DELETE need the record's ETag.
- New scopes `records:read` and `records:write`. nuBuilder Forte's own forms, forms on system tables, custom pages, launch forms
  and drafts are not served; forms in maintenance answer 503.
- `GET /v1/openapi.json`: an OpenAPI 3.1 description for the client – the endpoints of its scopes and, per form it may use, the
  paths its rights allow with the fields as JSON schema (for Postman, Insomnia, Swagger UI, Power Automate custom connectors).
- API playground: endpoints for forms, records and the OpenAPI description (variable `{{form}}`).

## 0.8.1336 – Code editors suggest tables, columns and hash variables
- Code editors suggest names while typing: in SQL editors and inside strings of PHP, JavaScript and HTML the tables after FROM /
  JOIN / INTO / UPDATE, the columns of a table after `alias.` (aliases are read from the code), and elsewhere the columns of the
  tables the code names – the form's own table first – then the tables. Views are marked, columns show their type.
- Typing `#` in any code editor offers the hash variables and the form's fields; the chosen one is inserted with its closing `#`.
  Ctrl+Space in a string or in SQL shows the names for any word.
- Tables and columns are only offered to users who may design forms or write SQL queries; everyone else gets the hash variables.

## 0.8.1335 – Health check endpoint
- Health check for monitoring tools: `index.php?p=health` answers in JSON and is never cached. Without a key it only says whether
  the database answers (`ok` / `fail`); with the key (header `X-Health-Key`, `Authorization: Bearer` or `?key=`) it lists the
  database, free disk space of the program and backup folders, the age of the newest backup and of the last cron run, maintenance
  mode and the version. HTTP 503 when the database is down, with `&strict=1` also on warnings; a wrong key gets 401.
- Settings → Data & logs → Health check: create or remove the key (shown once, only its hash is stored) and set the warning limits
  (backup age, cron age, free disk space; 0 = off).
- `php nucron.php health [--json]` runs the same checks on the command line (exit code 0 ok, 1 warning, 2 database down).

## 0.8.1334 – Sample: phone mask
- Sales sample (version 25): the customer's phone mask matches the stored numbers, so a phone number shows as stored
  (+1 555 110 2000) – it was regrouped before. The point to decide about masked values is closed.

## 0.8.1333 – Decision: list SQL kept as written
- Decision: nuBuilder Forte's newer wrapping of complex list SQL (its own ORDER BY dropped, table aliases in columns lost) is
  not imitated – nuBuilder Next keeps the list SQL as written. Open point closed.

## 0.8.1332 – Date fields in the language's format
- Date fields of nuBuilder Next's own pages (user form, extra access levels, filters, dialogues) are shown and typed in the
  format of the language (e.g. 24.12.2026 in German, 24/12/2026 in British English, 12/24/2026 in American English) instead of
  the device's format; a calendar button opens the browser's picker; an impossible date is marked; the stored value is unchanged.

## 0.8.1331 – Compatibility check: places open the code
- Compatibility check: every place a function is used is a link that opens its code – the form's code part or the object in
  design mode (for an object event with its events dialog open), the procedure, or the header of the form pages.
- Events of an object that no longer exists are no longer listed (they never run); they showed up as a bare id before.

## 0.8.1330 – Compatibility check: supported features folded
- Compatibility check: the card "nuBuilder Forte 4.9 features" lists only the features not supported yet; the supported
  ones the application uses are folded away below the table (one click shows them, Show all opens them).

## 0.8.1329 – Sub-form event beforeinsertrow
- Sub-form event beforeinsertrow (as nuBuilder Forte): runs on a change in a sub-form row before a new row is added; code that
  sets nuCancel = true stops the new row. Offered in design mode next to afterinsertrow and clickdelete.

## 0.8.1328 – Unsaved changes dialog
- Unsaved changes dialog: "Discard changes and leave" is now a red text link in its own row above Keep editing and Save,
  on the left and set apart by a line – on every screen width.

## 0.8.1327 – Documentation updated
- Documentation: tutorial tips for testing an admin role, reports as Excel and encrypted secrets; open points to verify
  brought up to date.

## 0.8.1326 – Encrypted secrets
- Encrypted secrets: every secret nuBuilder Next stores (authenticator secrets, OAuth e-mail login, single sign-on, webhooks,
  AI provider keys) goes through one encryption with $nuConfigSecretKey; stored formats are unchanged.
- SMTP password: nuBuilder Next now keeps its own encrypted copy and sends with it. New switch in E-mail → Settings "Keep the
  password only in nuBuilder Next (encrypted)" empties the shared settings field – nuBuilder Forte on the same database can
  then no longer send e-mail (off by default; switching it off writes the password back).
- Security check: line "Stored secrets encrypted" (plain text, unreadable, shared SMTP password) with "Encrypt now"; setting
  the key encrypts every secret stored as plain text.
- Command line: php nucron.php secrets status | seal | rekey --new=generate --yes (re-encrypts everything and writes the new
  key into nuconfig.php, all or nothing; --old=<key> when the key was already changed; --dry-run).

## 0.8.1325 – Recycle bin for records
- Recycle bin for records: a form can keep its deleted records for a number of days (design mode → Form → Data,
  "Recycle bin (days)"; off by default). A deleted record goes to the recycle bin with its sub-form rows.
- After a delete a message with Undo appears; the form's ⋮ menu has "Recycle bin", and the new page (Settings → Data & logs)
  lists the deleted records with Restore and Delete for good. Users see the forms they may delete in; the new admin right
  "Recycle bin" shows all.
- A record is restored only when its key is free; sub-form rows whose key is taken are skipped. Old entries are removed by
  the housekeeping.

## 0.8.1324 – Reports as Excel
- Reports as Excel: next to the PDF button in the reports list, on the launch form of a report and in the designer's preview,
  "Excel" downloads the same run as an Excel file. The sheet "Report" has the report's columns with the titles of the page
  header, a row per group header and the group totals (SUM / AVERAGE of the footer bands) plus the grand total; the sheet
  "Data" has every column of the data source with filters. Numbers and dates stay numbers and dates in the layout's formats.
  In form code: nuRunReportXlsx('code'); as a link: index.php?p=report&c=code&fmt=xlsx.

## 0.8.1323 – Admin roles: changed rights highlighted
- Admin roles: while you change the rights of an existing role, each changed row is highlighted and shows its level before
  ("was: …") until the role is saved. The head of the Rights card counts the changes and offers "Show changed only" and
  "Undo changes".

## 0.8.1322 – Ticket sample with row details
- Ticket sample (version 11): the tickets list has row details – ▸ in front of a ticket shows its description, channel and
  creation time below the row. Refresh the sample on Admin tools → Sample data to get it.

## 0.8.1321 – Notification editor colours
- Notification editor in calmer colours: indigo for the step numbers, the add buttons, ticked options and Publish; the chosen
  level gets its own light tint with a coloured border (Warning in orange instead of yellow); the preview is a white card with
  a small tinted icon; "Reaches … users" is a small pill instead of a yellow or green box. Dark mode included.

## 0.8.1320 – New look of nuMessage
- Messages of forms (nuMessage) have a new look: a card with a lightly tinted header holding an icon, the title and the close
  button, and the lines below, aligned left. Messages without a title show only the lines. The close button no longer shows a
  focus ring as soon as the message opens; Esc still closes it.

## 0.8.1319 – nuPrompt focuses its input
- nuPrompt() puts the cursor into its input field as soon as the dialogue opens, with the default value selected – also when
  other code of the form takes the focus away right after it opened.
- A prompt opened while the one before is still closing (for example from its callback) now opens properly once the first has gone.

## 0.8.1318 – Admin roles: test a role as a user
- Admin roles: Test role. On the role form (or the new button in its row of the Admin roles list) you choose a user and work
  as that user with the role added – for this session only, nothing is saved to the user. Their access level, permission items
  and hash variables apply as usual and the role's admin rights come on top, so you see exactly what a holder of the role will
  see – also for a new role nobody has yet. View only or Full access (after a confirmation) as with Act as user; the coloured
  bar names the role, Back returns to the role form. The users who already have the role are listed first. The test uses the
  saved role; unsaved changes are pointed out.
- Who may test: the globeadmin, and users whose own role has Act as another user and Admin roles (change) – only roles whose
  rights they have themselves, never as another admin. Start and end are logged with the role.

## 0.8.1317 – PHP 8.5: no deprecated calls
- PHP 8.5: no more "Deprecated" messages from nuBuilder Next's own code (seen in the installer's Libraries step on a server
  showing PHP's messages): curl_close() is no longer called (it does nothing since PHP 8.0), and the MySQL attribute for
  unbuffered reads (App cloner, backups, data export) uses PHP 8.4's new constant when it exists. A unit test now refuses
  the functions, constants and casts PHP 8.5 deprecates.

## 0.8.1316 – Row details: detail form, several lists, Expand all, hooks
- Row details of form lists extended (design mode → Browse list → Row details, or the list's side pane → Columns):
  - Detail form: any form with an edit screen shown read only in the strip with the row's record – its rights, field access and
    code apply, no buttons. A user who may not open that form does not get it.
  - Several related lists as tabs: sub-forms of the form and child tables found in the database (a foreign key to the form's table,
    or a column named like its primary key or ending in _ + its name); each tab loads once, up to 10 rows with the number of all rows.
    Tables of nuBuilder are never offered; a child table shows its first six columns without the link column.
  - One row open at a time or several; with several, Expand all / Collapse all in the title of the ▸ column. Open rows stay open
    when paging, sorting or coming back to the list in the same tab; after Expand all the next pages open expanded too.
  - Form code: nuNextRowDetails(function (pk, element, row) { … }) fills the strip with own content (HTML, a string or a Promise),
    "Content from the form's code" switches the ▸ on for it; hooks nuOnRowExpand(pk, element) and nuOnRowCollapse(pk).
  - The setting of 0.8.1027 (one related list) is read as before.

## 0.8.1315 – File Manager: globeadmin starts in the web root
- File Manager: the globeadmin starts in the web root when the File Manager opens; other users still start in the share they used last.

## 0.8.1314 – File Manager: ticking several files
- File Manager: ticking several files no longer loses the selection. A click next to a checkbox (anywhere in its cell) ticks or
  unticks that row only – before, it counted as a click on the row, which selects only that row, so a near miss of the 4th box
  unticked the other three. On touch screens, while files are ticked, a tap on another row or tile adds it (a second tap takes
  it out), as in a phone's own file app; with a mouse a plain click on a row still selects only that row (Ctrl+click adds).
  The File Manager build for nuBuilder Forte too.

## 0.8.1313 – Report designer: layer order prints as shown
- Report designer: Send to back and Bring to front now decide what prints on top. The PDF prints a band's objects in their order
  (as in nuBuilder Forte – the layer number is not read there), so the buttons also move the objects to the start / end of their
  band: a coloured box sent to back prints behind the fields instead of covering them.
- Report designer: an object sent to back is no longer hidden behind the band in the designer.
- Help: Getting ready – "until the next sign-in" is not cancelled by new red points (only "for 7 days" and "for good" are).

## 0.8.1312 – Getting ready: hide until next sign-in
- Getting ready: the Hide menu (bar, start page card and the checklist page) has a new first entry "Hide until next sign-in" – the bar and the card stay away for this session only and come back at the next sign-in; nothing is stored.

## 0.8.1311 – Getting ready: Hide menu above the search row
- Getting ready: the Hide menu of the start page card was half covered by the start page's search row (it stays on top while scrolling) – the menus of the card and the bar now lie above it.

## 0.8.1310 – Getting ready checklist after the installation
- Getting ready: a checklist for the globeadmin after the installation. A slim bar below the top bar ("Getting ready – 9 of 30
  done", red count to fix) and a card on the start page (progress ring and the next three points) lead to the new page
  Settings → General → Getting ready. It walks through eight steps – Security, Server, Database, Backups and updates, E-mail,
  People and rights, Look, Next steps – with 30 points such as the globeadmin password, two-step sign-in, HTTPS, the secret key,
  the red points of the Security check, PHP extensions, writable folders, cron, a recent backup, the clean-up rule, the look for
  new versions, library packs, the mail server, access levels, users, title / logo and languages.
- Most points check themselves each time the page opens (green / yellow / red); the others are ticked by hand. "Open" leads to
  the page where the point is done, "Not needed" takes it out of the count.
- Hide (× on the bar or the card): for 7 days or for good. New red security or backup points bring the bar back in both cases.
- Help: Install → Getting ready checklist; tutorial lesson "The start page and navigation".

## 0.8.1309 – File Manager toolbar on phones follows the selection
- File Manager on phones: the toolbar follows the selection. Without a selection it shows Upload, New folder, New file and the
  view buttons – Download, Copy, Move, Zip and Delete are hidden instead of greyed out. With files or folders selected it shows
  "× <count>" (clears the selection) plus Download, Copy, Move, Zip and Delete (Delete at the right); Upload, New folder,
  New file and the view buttons are hidden meanwhile. Wider screens unchanged. The File Manager build for nuBuilder Forte too.

## 0.8.1308 – DeepSource secrets report
- DeepSource secrets report (SCT-A000) assessed – no real secret: a storage key name of design mode's
  "Set order by position" (variable renamed so it no longer reads as a credential), and names of files, settings and the
  HMAC algorithm in the release texts. CHANGELOG.md and nunext-manifest.json are no longer scanned (.deepsource.toml).

## 0.8.1307 – Notes
- Notes: v0.8.1306 published on GitHub (dev/release-notes.md updated).

## 0.8.1306 – Release gate
- Release gate: documentation brought up to date (FEATURES lookup window, notification editor, design mode panel,
  tab order by position, content boxes, Discard, Save target; tutorial lookup / panel chips / order by position; TODO
  please-verify 0.8.1293–0.8.1305).

## 0.8.1305 – Properties panel chips
- Design mode, properties panel: chips of the sections (Content, Behaviour, Layout, Style, Tools, Help) stay at the top –
  a click opens the section and jumps to it, the section in view is marked; a button folds / unfolds all sections; a
  folded section shows its values in one line.

## 0.8.1304 – Leave preview tooltip
- Draft preview bar: "Leave preview" shows a tooltip "Show published form – the draft stays as it is".

## 0.8.1303 – Discard only with changes
- Design mode: Discard is greyed out while the draft holds no change (for example after undoing back to the published
  form); its tooltip names the number of changes. An empty draft of your own is removed by itself when you click Done.

## 0.8.1302 – Content boxes in design mode
- Design mode, content boxes: a selected box stays behind its objects (they no longer disappear and stay clickable), the
  objects inside it are tinted, and in absolute layout they move with the box – dragging and arrow keys.
- Design mode: arrow keys move the selected objects also right after opening (the form's first field had the focus and took
  the keys).

## 0.8.1301 – Tab order by position
- Design mode: "Set order by position" below "Show tab order" (and floating at the bottom left while the numbers are shown)
  sets the tab order of every tab from where the objects are – row by row or, with its ▾, column by column; a content box
  keeps its objects together; one Undo step. Absolute layout only – in auto and grid layouts the order is the position.

## 0.8.1300 – Save target in the code panels
- Code side panels of forms (Design ▾ → Code on a record, and the list's pane): a label in the title says where Save goes –
  Live, Draft (rev n) while a draft is previewed, Not published yet, Live – draft open (Save asks first) or Draft needed;
  its tooltip explains the rule.

## 0.8.1299 – Lighter greys
- Lighter greys everywhere: grey count and state badges (e.g. Form rights, Users, Archived) are light grey with dark text;
  a chosen grey button (Active / Archived / All and other filter toggles) is light blue like the active tab; an open
  dropdown button and the Close / Cancel buttons of dialogues are light grey; keys in the help (Ctrl, F1 …) look like light
  key caps. Dark mode gets the matching softer shades.

## 0.8.1298 – Notification editor on wide screens
- Notification editor on wide screens (from 1400 px): Message on the left, Recipients and Delivery on the right, and a third
  column with a live preview of the notification as recipients see it, the summary (reach, from, until, must confirm,
  pinned, the first names) and Save as draft / Publish – the whole notification fits on one screen. Narrower screens keep
  the single column with the bar at the bottom.

## 0.8.1297 – Search in the users card of access levels
- Access level form, Users card: a search field next to Active / Archived / All narrows the list by login name
  or name (every word must match); Esc clears it.

## 0.8.1296 – Notes text as wide as the editor
- Notes: the text field on the tab Additional is as wide as the editor on the tab Notes.

## 0.8.1295 – Notes text fills the height
- Notes: the text field on the tab Additional fills the free height of the window (like the editor on the tab
  Notes) and follows when the window changes size.

## 0.8.1294 – Lookup list as a table on wide screens
- Lookup window: on wide screens the list is shown as a table again; the cards are used only when the
  screen itself is a phone (a lookup window narrower than 576 px switched to cards before).

## 0.8.1293 – Lookup window fits its list
- Lookup window: named after the list (was "Search"), as wide as the list's columns and as tall as its rows (at most the window) –
  no large empty area below a short list. The list's own title row is gone; its buttons (Add, ⋮) sit in the search row.
- The record already chosen is marked with a tick; Clear at the bottom empties the lookup field.
- Keyboard: the cursor starts in the search, ↓ / ↑ and Enter pick a row, Esc first clears the search, then closes the window; a
  line at the bottom names the keys. Rows show the pointer.
- Phones: search, filter, Add and ⋮ in one row.

## 0.8.1292 – Notes
- Development notes only: v0.8.1291 recorded as the last published GitHub release.

## 0.8.1291 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, OWASP ZAP); documentation brought up to date
  (feature list: Reset database in steps; open points to verify).

## 0.8.1290 – Reset database in steps
- Reset database runs in short steps: a large SQL file no longer ends in an error page of the web server (503 / 504) after a while.
  The page works through backup, unpacking, deleting the tables, the import and nuBuilder Next's tables in steps of a few seconds;
  a dropped connection is simply asked again, and reloading the page goes on where it stopped. Session settings of the dump (time
  zone, SQL mode, character set) carry over from step to step. A .zip / .sql.gz is unpacked first and the copy removed afterwards.
- While the reset runs, a window shows what is being done and how far the import is (as Install on the update page); it cannot be
  closed by accident.
- The reset goes on when the browser connection is lost (package and command-line resets too).

## 0.8.1289 – Start pages button on the start page
- Start pages panel: its button moved from the top bar to the start page, right of Customise (icon only, like
  Customise). On other pages a right-click or long press on the Home button of the top bar opens the start page
  with the panel open; a plain click still just goes Home.

## 0.8.1288 – Notes
- Notes for the development: v0.8.1287 is published on GitHub.

## 0.8.1287 – Release gate
- Release gate: the full test suite (smoke, end-to-end, cross-tests with nuBuilder Forte, security scan) for
  0.8.1263–0.8.1287; feature list, tutorial and open checks brought up to date.

## 0.8.1286 – Publishing no longer blocked by old problems
- Design mode, publishing: problems in parts of a form the draft did not change (for example a button that
  opens a form deleted long ago, common on older databases) no longer block publishing – they are shown as
  warnings and "Publish anyway" publishes. Before, Publish refused with an error that was hard to see.
- The publish window shows warnings, errors and failures at the top, scrolled into view (they were below the
  summary of changes, out of sight, so Publish seemed to do nothing).

## 0.8.1285 – Done → Publish now publishes directly
- Design mode: Done → Publish now publishes at once and leaves design mode. Before, a second publish
  window opened on top of the closing question, and its Publish button could seem to do nothing. A window
  now opens only for warnings, errors or when someone else changed the published form.

## 0.8.1284 – User menu: help section after the tools
- User menu: Documentation and Tutorial (with the help pages and "Install as app") now form their own section after the
  database tools and the File Manager; the personal entries (password, import, my account) come first.

## 0.8.1283 – User Home out of the globeadmin's user menu
- User menu: User Home is no longer listed for the globeadmin (it is in the head of the Start pages panel); other users who
  may open it keep the entry, now with the window icon of its tile instead of the house.

## 0.8.1282 – User Home in the Start pages panel head
- Start pages panel: User Home sits in the head of the panel (button with its window icon, pencil for design mode),
  one tap away on both tabs however long the list is; it is no longer a row of the Home forms list.

## 0.8.1281 – Start page without the User Home button
- Start page: the User Home button (house) next to Customise is gone – with the Start pages button there were two house
  icons. User Home still opens from its tile, Recently used, the user menu and the Start pages panel.

## 0.8.1280 – Start pages panel without the access level count
- Start pages panel: the number of access levels is no longer shown next to the title.

## 0.8.1279 – Empty tile pages marked and no longer kept
- Tile pages of users: a tile page saved without any tile is no longer kept – the access level uses the default tile page
  again. Older own tile pages without tiles are marked "own, empty" in the tile page editor (with a note that "Use the default"
  removes them) and "empty" in the Tile pages tab of the Start pages panel.

## 0.8.1278 – Start pages panel: one line per row
- Start pages panel: every row is one line – title (cut with … when long, full title as tooltip), number of access levels and
  Open / Design as small icon buttons at the right, also on phones. About twice as many rows fit on a phone screen.

## 0.8.1277 – Start pages button next to the menu button on phones
- Phones: with a logo in the top bar, the Start pages button (house ▾) now sits right before the menu button and has the same
  size.

## 0.8.1276 – Start pages panel with a Tile pages tab
- The Home forms panel next to the Home button is now "Start pages" with two tabs: Home forms (as before) and Tile pages.
  Tile pages lists the default tile page of users (or the automatic one while none is saved) with the access levels that use
  it, then every saved tile page with its access levels; a level chip opens that level's tile page in the editor, Open the
  tile page itself. The search works on the shown tab and the panel opens on the tab used last. The former last row
  "Tile pages of users" is replaced by the tab.

## 0.8.1275 – Phone cards: two lines per value
- Phones: in the card view of form lists every value shows at most two lines and ends with "…" – a long text no longer makes
  one card fill the screen. A tap on the card opens the record with the whole text; stored data, search and the print view
  are unchanged.

## 0.8.1274 – Home forms list: tile pages of users
- Home forms list (globeadmin): its last row "Tile pages of users" lists the access levels that start on a tile page;
  a click on one opens its tile page in the editor, Open shows the default tile page of users. The link "Tile page"
  in the foot, which only led to the globeadmin's own tile page, is gone – that page is the Home button.

## 0.8.1273 – Sign-in for own PHP apps
- New for own PHP apps: nuexternal.php – a plain PHP app in a sub-folder of nuBuilder Next includes it and gets the
  signed-in user (name, team, department, position, access levels, permission items) through the class NuNextUser,
  with require() (to the sign-in page and back), deny() and checks such as hasPermission() or inTeam(). It only reads
  and loads nothing else of nuBuilder Next, so the app keeps its own code and session. Help: Custom pages → Own PHP
  apps without a custom page.
- The sign-in page can return to such an app page after signing in.

## 0.8.1272 – Help: rights on system forms
- Help: rights on the system forms (users, access levels, forms, procedures …) also open the matching admin
  tools and show their tiles on the start page – unlike in nuBuilder Forte; noted under How rights work and
  in the list of differences to nuBuilder Forte.

## 0.8.1271 – Notification editor layout
- Notification editor in a new layout: one column with three numbered sections (Message, Recipients,
  Delivery). Recipients are added as rows with "+ Users", "+ Teams" … instead of six empty fields; level and
  options are tiles with a short explanation; a bar at the bottom always shows the summary (how many users,
  from / until, must confirm) with Save as draft and Publish. Works the same on phones, tablets and desktops.

## 0.8.1270 – Home forms list without missing forms
- Home forms menu: access levels whose Home form no longer exists are left out of the list
  (no "form not found" rows).

## 0.8.1269 – Start page: back to the tiles
- Access levels, Start page: a level with "Home form" chosen but no Home form now saves as the tile page instead of stopping
  with an error, so a level can always go back to the tiles; clearing the Home form also switches the choice to "Tile page".

## 0.8.1268 – Blank page (system)
- nuBuilder Forte's empty form "Blank" (nublank) is shown as "Blank page (system)" wherever a form is named – e.g. the access
  levels list and the Home form field – and is no longer listed in the Home forms menu next to the Home button.

## 0.8.1267 – Top bar lines up with the content
- Top bar on large screens: the white bar still spans the window, but the logo / Home button and the menus now line up with
  the edges of the content (the 1600 px sheet from 1680 px on, or the page width chosen for the device). Below 1680 px, with
  "Full width" and in design mode nothing changes.

## 0.8.1266 – Home forms list collapsed
- Home forms list: rows start collapsed – the form's title and the number of its access levels; a click on the title folds out
  the code and the access levels. A search folds out the rows it finds.

## 0.8.1265 – Page keys in all lists
- Lists: Ctrl+Shift+← / → go to the previous / next page and Ctrl+Shift+Home / End to the first / last page in nuBuilder
  Next's own lists too (users, forms, procedures, log …), as in nuBuilder Forte's browse lists – also while the search field
  has the focus. Form lists already had these keys.

## 0.8.1264 – Home forms at a glance
- Home forms at a glance: the globeadmin opens a list of every Home form of the access levels from the ▾ next to the Home
  button (with a logo in the top bar: the house button right of the logo); without a logo, a right-click on Home or a long
  press on a phone opens it too, a plain click still goes Home.
- Each row shows the form's title and code, its access levels as chips (solid = the level starts on this form, dashed = on
  the tile page; a chip opens the level's Start page tab), Open and Design; a search field finds a form or an access level,
  the foot counts the levels without a Home form.

## 0.8.1263 – Notes
- Notes only: v0.8.1262 published on GitHub (dev/release-notes.md).

## 0.8.1262 – Release gate
- Release gate. Documentation checked page by page against the application: every page's buttons, fields and menus compared with
  its help page, and every menu path and label named in the help and the tutorial compared with the texts of the application.
  Corrected: the tutorial's drafts lesson (the Changes button of the design bar, Publish with one click or with a note, the
  preview from the forms list), the names "On click" of list columns, "Use the answer" of help pages with AI and "Copy" of the
  print view; feature list and open checks brought up to date.

## 0.8.1261 – Procedure tools on phones: one size
- Procedure editor on phones: the toolbar buttons, the Insert menu and # are one size again (26 px each) and still fit in one row
  on a 360 px screen – 0.8.1255 had made them slightly different widths. Documentation checked page by page against the
  application and the tutorial (see the next release).

## 0.8.1260 – Global code: full screen shows only the code
- Global code: full screen of a code editor shows only the toolbar and the code – the description above it (what the tab is for)
  and the "Runs on" switches of Global JS / CSS are hidden while it lasts and come back when it ends.

## 0.8.1259 – Record pages without a load flash
- Record pages no longer flash while they load: the tabs' contents stay hidden until the form's code (nuOnLoad) has run and the
  layout is done, then appear at once. On phones the fields no longer show for a moment at their desktop positions before they
  are put below each other, and objects the form's code hides or moves no longer appear briefly. If the page's scripts fail,
  the record still appears after 3 seconds.

## 0.8.1258 – Notes: PHPMailer pack published
- Notes only: the PHPMailer 7.2.0 library pack is now in the GitHub release "libraries" – existing installations see it
  under Update → Libraries.

## 0.8.1257 – PHPMailer 7.2.0
- PHPMailer 7.1.1 → 7.2.0 (library pack). Fixes only: an XOAUTH2 login with a long token could be reported as successful
  when it had failed, long address lines are folded correctly, S/MIME signed messages no longer contain bare line feeds,
  no QUIT while DATA is being sent. nuBuilder Next uses none of the parts 7.2.0 deprecates. New installations get 7.2.0
  from nunext.zip; existing ones see it under Update → Libraries once the pack is in the GitHub release "libraries"
  (pack and new index given to the owner to upload there).

## 0.8.1256 – Sample data: change history
- Sample data: every sample has a tab "Changes" with the history of its versions, newest first – the versions not installed yet
  are marked "New". When a sample is out of date, the Overview tab lists what Refresh brings (the versions after the installed
  one). The history is written in English, like the changelog.

## 0.8.1255 – Procedure editor tools in one row on phones
- Procedures on phones: the editor tools, the insert button {*} and the # button stay in one row on a 360 px wide screen
  (narrower buttons and smaller gaps below 576 px); the # button no longer wraps onto a line of its own.

## 0.8.1254 – Procedures list: search the code too
- Procedures list: a box "Code" in the search field also searches the PHP and JavaScript of the procedures (off by default;
  ticking it searches again, sorting and paging keep it). Without it the search looks at code, description, group, category
  and launch form as before. Other system lists can get such optional search columns the same way.

## 0.8.1253 – File Manager editor without on-screen keyboard
- File Manager: a file opened in the editor no longer takes the focus by itself on phones and tablets, so the on-screen keyboard
  only comes up when you tap into the text. With a mouse or trackpad the editor is focused as before. Also in the File Manager
  for nuBuilder Forte.

## 0.8.1252 – Notes
- Notes for development: the TCPDF 7.0.24 library pack is in the GitHub release "libraries". No change to the application.

## 0.8.1251 – TCPDF 7.0.24 pack
- Library pack TCPDF 7.0.24 (tc-lib-pdf 8.84.1) for the GitHub release "libraries". Fixes of 7.0.23 / 7.0.24: PDF/A documents and
  the sRGB mode no longer fail with "Unable to read sRGB.icc.z" when TCPDF is installed with Composer (as in the pack); fonts that
  are not in a custom font folder are still found in the bundled font packages. Reports tested with the pack: pictures, rich text,
  group headers, reports with AI. No change to nuBuilder Next itself.

## 0.8.1250 – Delete access levels used only by expired users
- Access levels: a level that only expired users still have can be deleted. Delete is blocked only by active users –
  the level is their main level, or a still valid additional level. The confirmation says how many expired users will be
  left without an access level; their user form asks for a new level if one of them is reactivated. Additional
  assignments of the level that ended or belong to expired users are removed with it. The same rule applies to
  DELETE /v1/access-levels/{id} of the REST API. Logged with the users left without a level.

## 0.8.1249 – Notes
- Development notes: v0.8.1248 recorded as the last published GitHub release.

## 0.8.1248 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, OWASP ZAP). Documentation, tutorial, FEATURES.md
  and the open points (TODO.md) brought up to date first.

## 0.8.1247 – Tab sections on the user form
- FIX found by the release gate: the ▾ / long tap on a tab with several sections listed nothing on the user form's General tab since
  the new layout – section cards with a title of their own are listed again (Person, Organisation, Sign-in & access …).
- Tests: the record check test picks a customer of the sample itself and says why a field cannot be filled; the security scan's
  report of the list export to Excel (parameter bt) is a known false positive – only the file's creation time differs.

## 0.8.1246 – Documentation review
- Documentation checked again: "Admin tools →" (no longer exists) replaced by the start page tile or Settings in eleven pages; the user
  form's sections and summary named as they are now (users, phones, sign-in methods: Reset password, passkeys, welcome e-mail, additional
  access levels); shortcuts and the ⋮ menu corrected (E / J only as shortcuts, Q = change password, no Browse SQL / PHP in ⋮);
  "What's new" through System info; User Home button next to Customise; Customise → Appearance instead of View; Tile page in the user menu;
  Global code instead of the old Setup code page.
- Added: one line per list row with the full text as tooltip and widths kept while sorting (Lists), User Home in the Form cloner, the
  procedure editor filling the window, Acorn in the bundled libraries, phones: user summary and code search, page width vs the framed sheet;
  FEATURES.md: records only through a form's list.

## 0.8.1245 – Compact user summary on phones
- User form on phones: the summary card is compact – avatar beside the name, status and access level in one row (a long access level is
  cut with … and shown in full as tooltip), smaller text and spacing; Reset password and the one-time login link side by side where they fit.

## 0.8.1244 – Tutorial up to date
- Tutorial brought up to date: user menu (Documentation, System info…), Back returns to the page before, ⋮ / Design ▾ of forms, the
  access level's Start page tab (tile page or Home form), the user form's summary (Reset password) and Permission items tab, the Log
  out menu of Logged-in users (also idle users), the New form start page (wizard, AI, copy, custom page; views in a group of their own),
  the read-only welcome e-mail template, Customise with its tabs Appearance / Content / Layouts, Delete older log entries, database tools
  as library packs, procedures from cron, seven library packs (with PhpSpreadsheet), the GitHub check interval; Forte track: Home form
  as start page, Save = Ctrl+Shift+S, the new user form layout.

## 0.8.1243 – Docs: existing Forte databases
- Documentation: the tutorial (lesson on migrating), the FAQ and the installation page still said that existing nuBuilder Forte
  databases are refused – they are accepted after a backup (installer and sign-in page ask for it); the texts now say so.

## 0.8.1242 – Code search placeholder
- Code search: the search field shows the short placeholder "Search…" (the longer hint is its tooltip now).

## 0.8.1241 – Code search on phones
- Code search on phones: one search row like the start page – field, Options and Filters (with the number set); the Search
  button is left out (Enter searches). Options (match mode, whole word, case, regular expression, Without, quick searches) and the
  filters open as sheets from the bottom; closing one after a change searches again. Chips below the field show what is set, × removes
  it. Wider screens unchanged.

## 0.8.1240 – Compact settings
- Settings centre: switch "Compact" next to the title of the overview and of each section hides the descriptions of the
  cards and entries, so more sections fit on the screen (the page links stay). Remembered per device, applied before the page is
  drawn.

## 0.8.1239 – Summary jumps without on-screen keyboard
- User form summary: on phones and tablets a click on the login name or the code scrolls to the field and marks it without
  focusing it, so the on-screen keyboard no longer opens. With a keyboard the field still gets the cursor.

## 0.8.1238 – User summary jumps to its fields
- User form: in the summary on the left, the login name, the code, the status badge (Active / Expired) and the access level badge are
  now clickable – they scroll to their field (the status to "Valid until"), focus it and mark it briefly.

## 0.8.1237 – System info dialog
- User menu → "System info…" (globeadmin and admins with the right Update; replaces the version link): a dialog with nuBuilder Next
  (version, fully tested or not, newest on GitHub, developer mode, nuBuilder Forte version), the server (PHP and its limits, web
  server, operating system, time zone, missing PHP extensions), the database (server and version, name and collation, size and
  tables, own tables) and the browser (browser and system, screen, window, pixel ratio, language, time zone, theme, page width).
  "Copy for support" copies all of it as text; no passwords, keys, database host or user. JSON route ?p=sysinfo.

## 0.8.1236 – Security settings: narrow number fields
- Security settings: the three numbers (Keep the log, Ask for the password again after, … in developer mode) are only as wide as five
  digits (were a third of the card each).

## 0.8.1235 – Shorter description of the welcome template
- Read-only welcome e-mail template (nu_send_welcome_email_template): shorter description – "Welcome e-mail (read-only). Clone it as
  nu_send_welcome_email to use your own text." (11 languages); existing rows that still have the old text get the new one with the update.

## 0.8.1234 – Record check per form
- "Records only through the form's list" per form: design mode → Form → Data → "Any record can be opened (no list check)" switches
  the check off for that form (sfo_json nunext.record_check, ignored by nuBuilder Forte; open, save and delete; the form's rights
  still apply). For single records: nuNextRecordCheck(false) in Before Edit – a form whose Before Edit calls it runs Before Edit
  before the check, and the record stays allowed (also for Save / Delete) for 12 hours of the session.

## 0.8.1233 – Full text of a cut list cell as title
- Form lists: the pointer on a cell whose text is cut shows the whole text (line by line) as its title; a cell that fits, or one with
  a title of its own, is left alone.

## 0.8.1232 – List rows stay one line high
- Form lists: every row stays one line high, as in nuBuilder Forte – a cell with a long text or with line breaks (HTML with <br>)
  shows its first line, cut with …, instead of making its row many lines high. A form with its own row height keeps it; phone
  cards and the print view show the whole text.

## 0.8.1231 – User form keeps its width on wide windows
- User form: the sections stop at 1100 px next to the summary – on wide windows (page width Wide / Full) the rest stays empty
  instead of stretching every field; Code, Valid until and Language at most 200 px, a row of additional access levels at most
  520 px.

## 0.8.1230 – User form: summary on the left, one grid
- User form, new layout (the owner picked mockup A of five): a summary card on the left – initials, full name, login name and code,
  Active / Expired, access level, last sign-in, created / changed, last password change, and the sign-in tools (Reset password…,
  one-time login link, passkeys). On the right three sections Person, Organisation and Sign-in & access, each in the same
  three-column grid, so all fields line up. Below 992 px the summary sits above the sections, on phones every field takes the
  full width. Field names, rules and saving are unchanged.

## 0.8.1229 – Procedure code editor fills the window
- Procedures: the code editor (PHP and JS tab) fills the window down to its bottom edge – it grows and shrinks with the window and
  when Details are opened or closed (at least 22rem / 16rem); the full screen of the code tools is unchanged.

## 0.8.1228 – Lists keep their column widths when sorting
- System lists (access levels, users, procedures …): sorting, paging and searching keep the column widths. The rows of the new page
  sized the columns anew, so every sort moved them; the widths as shown before now carry over (as shares of the table width – a
  column whose new content needs more still grows). Widths dragged by hand are kept as before.

## 0.8.1227 – Page width in Customise → Appearance
- Page width of a device moved from the user menu to the start page: Customise → Appearance → This device (desktop screens).
  The default for everyone stays in Settings → Look.

## 0.8.1226 – Page width per device
- Page width: the width of the pages can be widened. Per device in the user menu (from 992 px): Standard (as before, up to 1600 px),
  Wide (2400 px), Full width (no limit, no sheet frame) or a custom pixel value (1200–3840) – kept in this browser, applied at once and
  before the first paint. A default for everyone in Settings → Look → Page width (globeadmin or the admin right Branding); "Default" in
  the user menu follows it. Pages that already use the full window (design mode, report designer, SQL builder) are not touched.

## 0.8.1225 – Back from list after record leads back to the start page
- Back: the Back button of a record page (access level, user, procedure, permission item …) whose link already was the page before
  counted as a step forward, so Back on the list then led to the record again instead of the start page. Every Back button now
  counts as going back.

## 0.8.1224 – Remembered tab without a flash of the first tab
- Forms with several tabs: a record or launch form shown again (reload, back / forward, after Save) opens on its remembered tab
  without the first tab flashing up for a moment – the tabs stay hidden from the first paint until that tab is selected.

## 0.8.1223 – User Home: code pane, Form cloner
- Design ▾ → Code on the User Home form opened nothing: the code pane got no parts for it. It now opens with Before Edit,
  the one code part User Home has, as in design mode.
- Form cloner: User Home is listed with the application's forms (it was only offered after "Show nuBuilder Forte's forms").

## 0.8.1222 – Tile pages: level list above the search row
- Tile pages (start page editor of an access level): the list of the level select opens above the search row below
  it – the sticky search row covered part of the list.

## 0.8.1221 – Release gate
- Release gate: documentation brought up to date (differences to nuBuilder Forte, start page after sign-in, feature list, open points to verify).

## 0.8.1220 – User Home button back on the start page
- The User Home button (house icon) is back in the start page's search row, next to Customise – for users who may open User Home
  (removed in 0.8.1203; User Home stays in the user menu and as a tile too).

## 0.8.1219 – Home form as start page on Forte databases
- Start page of access levels on a database from nuBuilder Forte: every access level with a Home form now starts on it, as in Forte –
  before, all levels started on the tile page until "Home form" was chosen on the level's Start page tab. Set once by a database step
  when nuBuilder Next is installed on a Forte database (installer, first sign-in, Reset database) or updated; levels already set to
  "Home form" stay, levels without a Home form and the levels of the sample applications keep the tile page. A database set up in
  nuBuilder Next keeps the tile page as default.
- On such a database a new access level with a Home form starts on it too: on the access level form choosing a Home form also chooses
  "Home form" as start page (until the start page is chosen by hand), and the REST API's new access levels do the same.

## 0.8.1218 – Framed lists follow the outer form, browse SQL as Forte
- Lists shown in a run object (a form in a frame) take the current field values of the form around them each time they load again
  (nuGetBreadcrumb(0) in the frame), as nuBuilder Forte does: a list that filters by selects of the outer form now follows them –
  before it kept the values of its first load and only took over properties set with nuSetProperty.
- nuHideHolders(0, 1) in a framed list also hides the list's search row and the form title, as in nuBuilder Forte.
- nuFORM.getCurrent().browse_sql / nuCurrentProperties().browse_sql is the list's SQL again, as nuBuilder Forte builds it: the primary key
  and the column expressions in front of the list's SQL with its hash variables filled in (a hash variable without a value stays as
  text). Form code that builds an export from it works. Columns hidden or masked by field data access are left out.
- __FILE__ and __DIR__ in PHP code of forms and procedures point to nuBuilder Forte's core folder, as when Forte runs the code, so code
  that finds its own files with dirname(__FILE__) . '/../libs/…' reaches the application's folder (nuBuilder Next's own folder when no
  Forte folder is found).
- Selects narrower than 80 px in the fixed layout get slim padding and a small arrow, so a short value such as a year stays readable.

## 0.8.1217 – Checkbox values as nuBuilder Forte
- Checkboxes carry the stored value as on nuBuilder Forte: on a saved record a checkbox has its stored value as value attribute
  ('1', or empty for an unset value), so form code reading `$(…).val()` or `.value` gets the same result as in Forte – before it
  was always "on". A new record without a value keeps "on", as in Forte. Ticking and saving still go by whether the box is ticked.

## 0.8.1216 – Release gate
- Release gate: documentation brought up to date (language of the globeadmin, breadcrumb on a Home form, the Database steps card,
  backups of large logs, code of older nuBuilder Forte versions, suggestions in the tutorial), feature list and open checks.
- Tests: the end-to-end suite starts with the globeadmin's stored language cleared and fails a test that leaves it in another
  language (stored since the language fix of 0.8.1205); one test now puts it back the way a user would.
- Tests: the test that signs out runs last; a ZAP false positive on the forms list noted.
- Tests: the suggestion test uses an input of its own for nuNextAutocomplete().

## 0.8.1215 – Delete without false change warning, self-built uploads, lookup parts placed by code
- Delete: a record whose table has nuBuilder Forte's ..._nulog column no longer asks "changed by ... after you opened it" every
  time – that column is written when the record is viewed and is not a change by another user.
- Uploads: Uppy built by the form's own code (new Uppy.Core() with an upload to core/nuapi.php, as older templates did) now
  uploads through nuBuilder Next, as nuUppyCreate() already did.
- Form code that replaces nuIsVisible() with a version for ids only no longer causes a JavaScript error on opening a record.
- Fixed layout: css('top') / css('left') on a lookup's code field, button or description read and set form positions as in
  nuBuilder Forte, so code that places the description below the code field puts it there.

## 0.8.1214 – Code of older nuBuilder Forte versions: lookups, uploads, event code, tab panes
- Lookups: a lookup form whose list does not select its primary key works again – key, code and description are then read
  from the list's tables, as nuBuilder Forte did before 4.9. Before, such a lookup stayed empty (and a required one stopped the save).
- Uploads: form code that still names the upload procedures as before nuBuilder Forte 4.9 (NUUPLOADFILE…) finds them under
  their new names (nu_upload_file…).
- PHP code that includes a core file of nuBuilder Forte (for example require_once('nusecurity.php')) no longer stops: the line
  is left out, the functions are there already.
- Event code: $phpid (form id and event, e.g. …_BS) is set as in nuBuilder Forte; nuSubformObject('') gives the main form
  with its table and primary key; the hash variable #form_code# exists.
- Tab panes have the ids nuPane0, nuPane1 … (were nuTabPane…): scripts written for nuBuilder Forte that select the tabs with
  DIV[id^=nuTab] emptied the form's content.

## 0.8.1213 – Start page tab on access levels, suggestions in the ticket sample
- Access levels: a third tab "Start page" holds everything users of the level see first. The choice Tile page / Home form and
  the Home form moved there from the General tab. Next to them a read-only preview shows the level's tile page – its tiles by
  group, a dashed tile where a condition decides – with a badge that says where the page comes from (own tile page, the default
  for all access levels, or automatic = the forms and reports of the level). "Edit tile page" / "Own tile page for this level"
  opens the tile editor for the level, "Edit default" the one for all levels without an own page. The tab stays after Save
  (&tab=start); the button "Tile page" in the title bar is gone.
- Ticket sample (version 10): the subject of a ticket shows suggestions while typing – the subjects of earlier tickets that
  contain the typed text. Refresh the sample under Sample data to get it.
- Help (Access levels, What users see after sign-in, Tile pages of users, Sample data), tutorial; tests start_page_form and
  sample_ticket_suggest.

## 0.8.1212 – Suggestions while typing
- New: suggestions while typing. A text input (text, search, tel, e-mail, url, number) can open a list below the field – a fixed
  list, or the rows of a query – and a choice fills the field. With a query, a choice can also fill other fields from the columns
  of the chosen row (for example postcode → city); in a sub-form the fields of the same row. Set in design mode: select the
  input → Content → Suggestions while typing (source, values or query, Fill fields, From characters, Rows at most, Only values of
  the list).
- The query is one SELECT with #term# for the typed text and the usual hash variables. It stays on the server; the typed text is
  always put in as a value (quoted where #term# stands alone, escaped inside '…'), so it cannot change the query. Only a read-only
  SELECT runs, with a row limit, for signed-in users with a right on the form.
- Keys: ↓ ↑ move, Enter or Tab take the marked row, Esc closes; the typed part is marked in each row; late answers are dropped.
- JavaScript: nuNextAutocomplete(id, {source, min, max, delay, strict, fill, width, autoFocus, select}) – source = a list, an own
  function (term, done) or a URL. Form code written for jQuery UI – $(…).autocomplete({source, minLength, delay, autoFocus,
  select}) – is answered by the same list when jQuery UI is not included.
- Help (Object types → Suggestions while typing), function reference, FEATURES.md; tests input_suggest and unit tests.

## 0.8.1211 – Unknown record IDs open an empty form
- Found while comparing another nuBuilder Forte database with nuBuilder Next: a form opened with a record ID that is not in its
  table now opens empty under that ID, as in nuBuilder Forte – before, the page said "The record no longer exists". Its sub-forms
  list the rows that belong to the ID; a save writes those rows but no main record. Forms that only carry a sub-form and are opened
  with the parent's ID (run object with #RECORD_ID#) work this way. A record that exists but is not in the user's list is still
  refused when the Security setting "Records only through the form's list" is on.
- A record that Before Edit refuses (nuDisplayError) no longer shows the record's title in the breadcrumb and the browser tab –
  only the form's name.
- Help (Object types → Run objects); test record_unknown_id.

## 0.8.1210 – nuOnPropertySet hook, nuGetFirstObject
- Found while comparing another nuBuilder Forte database with nuBuilder Next: the hook nuOnPropertySet(name, value) is now called –
  after nuSetProperty(name, value, true) once the hash cookie is stored, as in nuBuilder Forte (not for properties without persist).
  Buttons that set a hash cookie and open a form from this hook did nothing before.
- New JavaScript functions of nuBuilder Forte: nuGetFirstObject(objects, tabNr) – the first object of a tab a user can type into
  (lookup: its code field; null when there is none) – and nuAddHome() (does nothing: nuBuilder Next always shows its own Home).
  Global code that focuses the first field on load no longer stops with "nuGetFirstObject is not defined".
- Function reference and porting page updated; test forte_property_hook.

## 0.8.1209 – Backup without running out of memory
- Fix (reported in the forum): the backup before an update ran out of memory on large databases ("Allowed memory size …
  exhausted" in core/nuupdate.php). The copies of nuBuilder Next's own tables were read into memory as a whole and encoded
  as one JSON text. They are now written row by row into a temporary file (unbuffered query on MySQL) and added to the zip
  from there; the temporary files are removed after the zip is closed, also when the backup stops.
  Measured: 200,000 log rows (150 MB of JSON) with memory_limit 64M – peak 8 MB (before: out of memory).
- "Without logs" (the default) now also leaves the log rows out of these JSON copies, as the SQL dump already did.
- A table that cannot be copied is no longer dropped silently: backup.json lists it under table_errors and the reason goes
  to the PHP error log. A row that cannot be encoded fails its table instead of being written half.

## 0.8.1208 – Tooltips close for dialogues
- Fix: on phones, tapping "Check & install" showed the button's tooltip on top of the installation dialogue that the same tap
  opened. Opening a dialogue or sending a form now closes every tooltip, and the page behind an open dialogue shows none
  (tooltips inside the dialogue still work). Applies to every page.

## 0.8.1207 – Database steps folded
- Update → System: the card "Database steps" is folded by default, with the number of steps next to its title. It opens by
  itself while a step is still pending (the badge then shows pending / all in yellow).

## 0.8.1206 – Home form as first breadcrumb
- Fix: when a form opens instead of the tile page (start page "Home form" of the access level, or the globeadmin's
  $nuConfigGlobeadminHome), its breadcrumb started with "Home", which only led back to the same form. Now, as in nuBuilder
  Forte, the Home form itself is the first breadcrumb: on the Home form (and on forms opened from it) there is no extra crumb,
  on other forms the first crumb is the Home form instead of "Home".

## 0.8.1205 – Globeadmin keeps his language
- Fix: the globeadmin got the language of the user who signed in before him in the same browser. The globeadmin has no user
  row, so his language came from the session, which keeps the last language for the sign-in page after a log-out. His own
  choice of language is now stored (nuBuilder Next's own setting) and used at his next sign-in.
- A language left over from the previous user no longer counts as "picked on the sign-in page": users without a language of
  their own get the default language again instead of the previous user's. A language chosen on the sign-in page still counts.

## 0.8.1204 – Home form opens without a form rights row
- Fix: an access level with the start page "Home form" still showed the tile page when its Home form was not in the level's form
  rights. As in nuBuilder Forte, users may now open the Home form of their access level without a form rights row – without Add,
  Save, Delete, Clone and Print. Admin-equivalent system forms (users, access levels, forms, procedures, SQL, setup) are excluded.

## 0.8.1203 – Start page per access level, tile pages
- Start page per access level: the access level form has a new choice "Start page" – Tile page (default, unchanged behaviour) or
  Home form. With Home form, users of the level open their Home form after sign-in and with Home / the logo, as in nuBuilder Forte,
  provided the form exists and they may open it (otherwise the tile page). The user menu then offers "Tile page". Stored in
  nuBuilder Next's own settings; nuBuilder Forte's tables are unchanged. Home form requires a form to be chosen.
- Names: the tile editor "Start pages of users" is now "Tile pages" (Tile page for, Automatic tile page, Use the default …) in all
  eleven languages; the Home form explains itself in an (i) tooltip. The tile editor shows a note for levels that open their Home form.
- The User Home icon left the start page's search row (User Home stays in the user menu and as a tile).
- Help: new page "What users see after sign-in" (the terms and which page opens); access levels, tile pages, tutorial and the
  differences to nuBuilder Forte updated.

## 0.8.1202 – Start page editor: access level choice fits phones
- Start pages of users: the "Start page for" choice is searchable and never wider than the screen – long access level
  names are cut with "…" on phones instead of pushing the page sideways.

## 0.8.1201 – Notes
- Notes: v0.8.1200 published on GitHub.

## 0.8.1200 – Release gate
- Release gate: full test run (smoke, all end-to-end tests, comparison with nuBuilder Forte, security scan).
- Documentation brought up to date for 0.8.1180–0.8.1199: code pane of records, form info, browse SQL "As run",
  quiet read-only fields, list row highlight, Properties… in the object menu, unique tab names, nuAttachSaveButtonTo.

## 0.8.1199 – Code pane: groups as cards
- Code pane of record pages: each group of the part list (JavaScript, Style, PHP, List) is a small card with a
  tinted heading and the number of its parts that hold code ("2 / 5"); the List card is dashed, as its parts act
  on the list only.

## 0.8.1198 – Unique tab names
- Tab names are unique: a new tab in design mode gets a free name (New tab, New tab 2 …), and renaming a tab to a name
  another tab of the form already has – compared without HTML, spaces and case – is refused, in design mode (the field
  stays open with a message) and in the tab menu outside it (the server checks it too). Tabs a form already has with the
  same name (nuBuilder Forte allows them) are left as they are and do not block other changes.

## 0.8.1197 – Code of a form in a side pane beside the record
- Code of a form beside the record: the ▾ next to Design on a record has a new entry Code (Ctrl+Shift+B, as the list's
  pane on lists). A pane on the right lists the parts of design mode's Code – JavaScript (edit and list, edit), CSS, the
  PHP events Before Edit / Before Save / After Save / Before Delete / After Delete and, greyed at the end, the parts that
  only act on the list (its JavaScript, Before Browse, browse SQL) – with a dot on the parts that hold code, and the code
  editor of the chosen part. Save (Ctrl+S) stores every changed part in one go and reloads; Esc closes; the width can be
  dragged. On phones the entry is in the ⋮ menu.

## 0.8.1196 – nuAttachSaveButtonTo also for hidden objects
- nuAttachSaveButtonTo() places the Save button as nuBuilder Forte does: from the object's CSS top and height, so the place
  is right also while the object is hidden at that moment (it ended at the top of the tab before). Calling it again after
  form code moved fields reuses the button's holder instead of leaving empty ones behind.
- $(…).cssNumber() of older nuBuilder Forte forms is available (only when the site's own code does not define it).

## 0.8.1195 – No install-banner console message on desktops
- Installable app: on desktops the browser's install offer is no longer held back with preventDefault() – Chrome logged
  "Banner not shown: beforeinstallpromptevent.preventDefault() called …" in the console on every page. The user menu's
  "Install app" works as before; on touch screens the offer is still held back (it stops Chrome's own mini bar there).

## 0.8.1194 – Design mode no longer loses its start parameters to code that rewrites the address
- Design mode gets what to open and select (object of Properties…, code part, line of a code search link, flyout,
  workspace) from the server instead of reading the address bar: form or global code that rewrites the address while the
  page loads (for example a nuBuilder Forte style permalink ?f=…&r=…&h=…) removed these parameters, so Properties…
  opened design mode without selecting the object.

## 0.8.1193 – Properties…: field id fallback and a message when nothing is selected
- Object menu → Properties…: design mode also finds the object by its field id when the object id does not match its
  data, and says so when the object cannot be selected (a message in the design bar and a line with the details in the
  browser console) instead of opening without a selection.

## 0.8.1192 – Properties… selects the object reliably
- Object menu → Properties…: design mode opens on the record that was open (it opened the form's first record before),
  and the object is selected reliably – design mode tries again until the panel shows the object, instead of one try
  after a fixed delay that a slow page or the form's own code could miss. When the object is not shown on that record,
  a message says so (select it in Structure).

## 0.8.1191 – Button settings: label column, fitted field widths
- Button settings dialogue: the labels sit in a column on the left and each field is only as wide as its value needs
  (Run, Method, Open in, icon and access short; form, filter, address and label wider; record ID short). The dialogue
  is 640 px wide instead of the full large width. On phones the fields still stack below their labels.
- TODO.md: the Bootstrap note names 5.3.9.

## 0.8.1190 – Keyboard row stays in view
- Lists by keyboard: with ↓ / ↑ (and Home, End, PageDown, PageUp) the page now scrolls so the chosen row stays in view – it no
  longer slides under the list's footer with the pager at the bottom of the window, or under the top bar, the sticky title
  bar and the column titles at the top.

## 0.8.1189 – Soft rounded fill for the selected row
- Lists: the row chosen with the keyboard is shown as a soft rounded fill in a light accent tint instead of a blue frame, and
  a row under the mouse gets the same rounded shape in grey; the lines next to the row disappear. Form lists and the system
  lists, light and dark, from tablet width up (phones keep their cards).

## 0.8.1188 – Bootstrap 5.3.9
- Bootstrap 5.3.8 → 5.3.9 (maintenance release, no breaking changes): placeholder animations respect "reduce motion", tooltip
  and popover text written in data-bs-title / data-bs-content stays as written (no longer read as a number) and an empty
  title no longer breaks them, the minute part of date / time fields has its padding back, carousel and scrollspy fixes, and a
  new modal size .modal-xxl for form code. The old library folder stays on updated servers (an update never deletes library
  files).

## 0.8.1187 – Browse SQL as run in the side pane
- The SQL a list ran moved from Form info to the list's side pane: the Browse SQL tab has a switch Written | As run. As run
  shows, read only, the SQL this page ran with its hash variables filled in – filled values green, hash variables without a
  value amber (they stay as text in the SQL) – and lists each variable with its value below; Copy copies that SQL. Save is off
  while As run is shown; the pane remembers the choice.
- Form info of a list now shows the sections Form and Data only; on a record page it still shows the stored browse SQL with
  Show all and Edit (design mode in a new tab).

## 0.8.1186 – Esc closes the side pane and Form info
- Esc closes the list's side pane also when the cursor is in its code editor (after Ctrl+Shift+B the focus is there and the
  editor kept the key); an open search box or suggestion list of the editor closes first. With the focus on the page Esc
  closes the pane as well.
- Esc closes the Form info panel wherever the focus is (before, only with the focus inside the panel). With the panel open
  above the side pane, the first Esc closes the panel, the next one the pane.

## 0.8.1185 – Form info: Edit opens the side pane, description and code editable
- Form info panel: the button below the browse SQL is now called Edit and opens the list's side pane on the browse SQL (as
  Ctrl+Shift+B) instead of a new tab; with Ctrl held, and on record pages, it still opens design mode in a new tab.
- Form info panel: description and code can be changed right in the panel by users who may design the form – the pencil
  turns the value into a field, Enter or Save stores it (in the open draft when one is shown), Esc or Cancel keeps the old
  value; errors (an empty value, a code another form already has) show below the field.
- Form info panel: it now lies above the list's side pane when both are open.

## 0.8.1184 – Form info as section cards
- Form info (i) panel as section cards (layout 5 of the mockups): a head with an info icon, the title and Copy all; each
  section (Form, Data, List, Record) is its own card with a tinted title bar and an icon. The form type is shown by name with
  an icon (Copy still copies the stored type). The browse SQL sits in a box with an accent stripe and its Copy button inside;
  Show all and Edit in design mode below it. Dark mode and the phone dialogue follow the same layout (on phones Copy sits
  below the SQL). The record info of the own record pages uses the same cards.

## 0.8.1183 – Form info in grouped sections
- Form info (i) panel in grouped sections (layout 1 of the mockups): a head with the title and Copy all, then the sections
  Form (description, code, form ID, type, title), Data (table, primary key), List (browse SQL as run, hash variables) and,
  on a record, Record (ID, created, last changed) – each with a small upper-case heading. Codes and IDs are shown as quiet
  chips; the browse SQL takes the full width with Show all · Edit in design mode · Copy as buttons below it. The record info
  of the own record pages (users, procedures, reports …) uses the same layout (Record, then Data). On phones the dialogue
  of the ⋮ menu keeps Copy all.

## 0.8.1182 – Form info: SQL as run, four lines
- Form info (i) on lists: only the Browse SQL as run is shown (the stored Browse SQL row is left out there – it stays
  on record pages); its edit link moved to that row. Long values (SQL, hash variables) show four lines, faded at the
  bottom when there is more, without a scroll bar; a click on the box (or ↗) opens the whole text.

## 0.8.1181 – Read-only fields: quiet surface
- Forms: read-only and disabled fields have a new look – a soft fill without a border, the value in full contrast
  (was grey on grey) and a small lock at the right; calculated fields show "=", a disabled select shows the lock
  instead of its arrow, a disabled checkbox keeps a readable tick. Lookup descriptions, narrow fields, date / time
  / number pickers and sub-form grid cells get the fill without an icon. Words, HTML objects and images switched off
  by form code no longer get a grey band. Light and dark mode (help: Working with forms).

## 0.8.1180 – Form info panel taller and wider
- Form info (i): the panel uses the height of the window below its button, so the Browse SQL and the other long values
  show in full without a scroll bar of their own; only a panel taller than the window scrolls, as a whole. On wider
  screens the panel is wider (from 768 px and 1200 px).

## 0.8.1179 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, security scan) of 0.8.1168–0.8.1178.

## 0.8.1178 – Code search line links into procedures
- Code search: a line link into a procedure opened the tab used last (e.g. JavaScript) instead of the tab with that
  line.
- Documentation: feature list, tutorial tip for the code search, points to verify.

## 0.8.1177 – Text fields above their neighbours while in use
- Forms in fixed layout: a large text field you click into or enlarge by dragging its corner now lies above the
  fields around it, so it no longer disappears behind its neighbours; a click elsewhere puts it back in its layer.
  It keeps its new size (help: Working with forms).

## 0.8.1176 – Code search: calls only
- Code search, "Functions nuBuilder Next lacks": a function the form's code declares itself (function nuSomething() { … } – e.g. an empty
  hook of the same name) and methods of objects (x.nuSomething()) no longer count as calls; JavaScript names are looked for only in
  JavaScript / HTML and PHP names only in PHP, PHP names without regard to case as PHP does (nuAddJavaScript() in PHP is nuAddJavascript).

## 0.8.1175 – Code search: lacking functions
- Code search, "Functions nuBuilder Next lacks": functions that work were found as well (e.g. nuSetFormValue) – the list was read from
  the whole section of the help page, including the explanations that name working functions. Now only the lists themselves count, and
  any documented function nuBuilder Next has is left out. The chip of this search sits below the search field (with × to end it), so the
  field keeps its width.

## 0.8.1174 – Code search: search and replace
- Code search: search and replace (globeadmin, password confirmed). Replace… → Preview shows every hit with the line as it will read
  afterwards; untick the lines that should stay, then "Replace in … ticked lines". Exact text or a regular expression (with $1 … of its
  groups); a part that changed since the preview is left alone, PHP that would no longer be valid is not written. Forms get a version in
  their history first; "Recent replacements" lists the last runs with Undo (each part is put back while it still holds what the run wrote).
  Not replaced here: forms with an open draft, drafts, custom page files, data export queries, validation rules, SQL builder queries and
  nuBuilder Forte's own code – the preview names the reason. New table for the undo data (database step 0043).

## 0.8.1173 – Code search preset
- Code search: "Functions nuBuilder Next lacks" failed on servers with nginx (414 Request-URI Too Large) – the regular expression over
  all function names went into the address. The search is now built on the server and shown as a chip in the search field; typing an own
  text ends it.

## 0.8.1172 – Code search
- Code search (start page tile Code search, page number 296): one search over the code of the application – procedures (PHP and
  JavaScript), form JavaScript / CSS / Browse SQL / list columns / validation rules / form events, object code (event JavaScript, lookup
  JavaScript and PHP with After Browse, HTML, input JavaScript, select and display SQL, calc formulas, access conditions, run filters,
  styles), SQL builder queries, header / style / include of the form pages and Global JS / CSS, code snippets, e-mail templates, dashboard
  widget SQL, data export SQL, webhook templates, defaults of custom user fields, the files of custom pages and open form drafts (marked).
  Exact text, all words or any word, whole word, match case, regular expression and "Without"; filters by language, place, forms, form group,
  department, team and project; nuBuilder Forte's own rows on request. Results grouped by form / procedure / item with the lines around each
  hit; a click on a line number opens the editor at that line (design mode's Code, procedures, Global code …). Export as CSV or Excel,
  "My searches" per user, quick searches: where a function, table or hash variable is used, and calls of nuBuilder Forte functions nuBuilder
  Next lacks. Read only – nothing typed there runs.
- Also: form ⋮ menu → Find in this form's code; the function reference has a "Where used" link per function; new admin right Code search
  (full access, part of the Developer role).

## 0.8.1171 – Current date and time format
- nuCurrentDateTime(format): a date format such as 'dd.mm.yyyy hh:nn' is applied as in nuBuilder Forte – before, the value came
  back unformatted unless the format started with 'D|'. The function reference shows how to fill a field with the current date
  and time: nuSetValue('field', nuCurrentDateTime()).

## 0.8.1170 – Context menus of form code
- Context menus of form code as in nuBuilder Forte: a button whose onclick event calls nuOpenContextMenu(event, menu, this)
  with items built by nuContextMenuItemText(label, icon) now opens its menu – headings, actions, links, sub menus, dividers
  and disabled items as with Forte's ctxmenu library; window.ctxmenu (show, hide, attach, update, delete) and
  nuContextMenuClose() work too. The menu has nuBuilder Next's look (dark mode included), opens beside the button and closes
  with a click outside, Esc or after an action. Help: function reference, differences to nuBuilder Forte.

## 0.8.1169 – Build script check
- Development: the FullCalendar build script stops with a clear message when npx is missing (DeepSource type check TYP-050).

## 0.8.1168 – Notes
- Notes: v0.8.1167 published.

## 0.8.1167 – Release gate
- Release gate: help, tutorial, README, FEATURES.md and TODO.md brought up to date for 0.8.1162–0.8.1166.

## 0.8.1166 – Calendars in the ticket sample
- Ticket sample with calendars (sample version 9 – Sample data → Refresh): the tickets list has a calendar view by due date (a colour and a
  chip per status, drag and drop moves the due date), each category shows its tickets in a calendar object (SQL source, opens and moves the
  tickets), and the support dashboard has a "Due dates" calendar of the open tickets coloured by priority.
- Calendars: the week and day views show the whole day unless hours are set (scrolled to 7 o'clock) – with the earlier default of
  07:00–20:00 entries outside those hours were not shown at all; on phones the calendar opens with the list of the week; the "All" chip is
  no longer struck through while groups are hidden; group colours with better contrast.

## 0.8.1165 – Calendars
- Calendar view of form lists (a forum suggestion): design mode → Browse list → Calendar view – start column (date or date and time), optional
  end, title, group and colour columns, first view, hours of the day, all-day entries. The list then has a Calendar button: month, week, day and
  list views of the records the list shows (search, filters and advanced search apply). Each group gets its own colour and a chip to show or
  hide it. A click on an entry opens its record in a window above the calendar; a click or drag on empty days opens a new record with start and
  end filled in. Optional drag and drop / resizing saves the record through the form – rights, validation, rules, Before Save and the audit
  trail apply; a refused save puts the entry back and says why.
- Calendar objects: design mode → Add → Calendar puts a calendar on a form (an HTML object with its settings beside it – nuBuilder Forte shows
  an empty HTML object). Entries come from a list with a calendar view, filtered by the record (e.g. #RECORD_ID#), or from SQL with columns
  named id, start, end, title, color, group, allday – with a form to open and move the entries.
- Dashboards: new widget type Calendar (SQL, SQL builder query or procedure; columns by name; nu_record_id opens the record with a form link).
- Library: FullCalendar 6.1.22 standard edition (MIT), loaded only when a calendar is shown; its styles come as a file for the strict content
  security policy (dev/fullcalendar_build.py builds the folder from the npm packages).
- Fix: design mode could not save an object whose id nuBuilder Forte allowed but nuBuilder Next does not (e.g. letters with accents) – such an
  id is kept as long as it is not changed; publishing a draft with such an object works again.

## 0.8.1164 – Publish with existing object ids
- Publishing a form draft: an object id that nuBuilder Forte allows but nuBuilder Next would not give (for example with umlauts)
  no longer blocks the publish when that object is unchanged – the check applies only to ids that are new or renamed in the draft.

## 0.8.1163 – Button settings dialogue
- Button settings: the right-click menu of a button (run object or input button) starts with "Button settings…" – one dialogue
  with the tabs Run (what it runs, target, record, filter, button or iframe, where it opens, a link to the target), Events
  (JavaScript per event), Label & look (label, icon) and Access; one Save, live or into the open draft. Alt+click on a button
  opens it too.

## 0.8.1162 – Notes
- Notes: v0.8.1161 published.

## 0.8.1161 – Release gate
- Release gate: documentation for 0.8.1153–0.8.1160 (feature list, TODO please-verify).

## 0.8.1160 – Object menu on phones
- Object menu on phones: a long press on a label no longer selects its text (the browser's search sheet covered the bottom of
  the screen and with it the lower part of the menu), and the menu fits into the visible part of the window.

## 0.8.1159 – Procedures: own functions with a taken name
- Procedures and form events that declare a function of their own with the same name as one of nuBuilder Next's helper
  functions (for example h() or t()) run as in nuBuilder Forte: the function gets another name inside that code. PHP stopped
  with a "Cannot redeclare" fatal error before, which could not be caught and broke the answer ("not valid JSON").

## 0.8.1158 – Procedure toolbar on phones
- Procedure form on phones: the code toolbar starts at the left edge and wraps, instead of running past the right edge.

## 0.8.1157 – Inspect record: closable hint
- Inspect record: the hint below the table closes with ×; it stays closed (in this browser), and an (i) brings it back.

## 0.8.1156 – Run buttons show a pivot
- Run buttons can show a pivot: run type "Show a pivot" in design mode picks a saved pivot of a form list (shared pivots, or
  your own marked "only you"); the button opens just the pivot in a new tab, a popup or this tab, or shows it as an iframe in the
  form. The list behind it stays hidden. The object is left out for users without view and print rights on that list.

## 0.8.1155 – Samples with pivots
- Samples with pivots: the sales sample (version 24) brings three shared pivots of the orders list – revenue by month and status
  (heat map), top 5 customers by revenue, orders per quarter as a chart; the ticket sample (version 8) three of the tickets list –
  by category and status, workload per agent, due tickets per month. Refresh the samples on the Sample data page to get them.
- My pivots lists shared pivots (people icon) for everyone who opens the list; they cannot be deleted there.

## 0.8.1154 – Pivot full width on phones
- Pivot on phones: the window fills the screen again – the width rule of 0.8.1153 also applied to the full-screen window and
  left a grey strip on the right.

## 0.8.1153 – Pivot: width and number format
- Pivot: the window keeps one width for every view, and each value column shows one number format (two decimals when any of
  its numbers has a fraction, else none).

## 0.8.1152 – Release gate
- Release gate: documentation for 0.8.1144–0.8.1151 (TODO please-verify, README, tutorial tip on the pivot).

## 0.8.1151 – Pivot of form lists
- Pivot of form lists (Export ▾ → Pivot…): drag the list's columns into Rows, Columns, Values and Filters, as in an Excel
  pivot table. Date columns group by year, quarter, month, month of the year, week, weekday or day; values are the number of
  records or Sum / Average / Minimum / Maximum / Count distinct of a column. The database works the numbers out over the
  records the list shows (its search, filters, advanced search and column access apply), with totals per row, per column,
  overall and subtotals of the outer row field. Show as % of row / column / total, heat map, sort by total and top N, chart
  (bars, stacked, lines), a click on a number lists its records, "My pivots" saves a layout, CSV / Excel export of the table.

## 0.8.1150 – Lists: no flash before the form code
- Lists of forms with their own JavaScript: the rows stay hidden until the form's code has run, as in nuBuilder Forte – values the
  code rewrites (for example JSON turned into coloured badges) no longer show for a moment. After 3 seconds the rows show in any
  case, so a script that stops early cannot leave the list empty.

## 0.8.1149 – Reset database: mysqldump views and triggers
- Reset database / restore: SQL files made by mysqldump with views, triggers or routines are accepted – mysqldump writes them
  in version comments with a DEFINER clause, which the check refused. The DEFINER clause is now left out on import, so the
  objects belong to the database user that imports them (a definer missing on this server would stop the import anyway).

## 0.8.1148 – Reset database: time limit of the check
- Reset database and Update → Backups → Restore: checking a large SQL file no longer stops at the server's time limit
  (max_execution_time, e.g. 60 seconds) – the check now lifts it like the import itself.

## 0.8.1147 – Global code: Runs on tooltips
- Global code → All pages: hovering the "Runs on" switches (Form pages, Other app pages, Sign-in pages) shows what each one
  covers.

## 0.8.1146 – Layout switch in the phone menu
- Phones, ⋮ menu of a record: the layout switch below Form info (Fixed / Auto / Grid) showed as an empty box – the rule
  that turns the toolbar buttons into icons also hid its labels.

## 0.8.1145 – Form info on phones
- Form info on phones (⋮ → Form info): the dialogue no longer runs past the right edge – it takes the screen's width, each
  label sits above its value and the copy / view / edit buttons and Copy all stay inside.

## 0.8.1144 – Notes
- TODO: decision point for phone number checks and formatting without JavaScript (options A–E).

## 0.8.1143 – Release gate
- Release gate: the test of design mode's attribute field also types into the field.

## 0.8.1142 – Design mode fixes, release gate notes
- Design mode: a text message that a browser extension sends to the page (for example a plug-in for digital signatures) no
  longer stops the designer's message handler (tester's report).
- Design mode: Apply in the attribute editor of HTML attributes saves the field again – the change handler read the value of
  the wrapper around the field instead of the field itself (tester's report).
- Release gate: documentation for 0.8.1140 / 0.8.1141 (TODO please-verify, release notes record v0.8.1139 as published).
- Installable app: the service worker no longer answers page loads while the browser is online – the browser loads pages
  itself, the offline page is used only offline (a page load could stall while a new worker took over, seen after a
  database reset from a package).

## 0.8.1141 – Grid sub-forms: fit columns to the width
- Grid sub-forms: new switch "Fit columns to the width" (design mode, properties of the sub-form object; a suggestion from
  the forum). On: the table fills the sub-form's width and the columns share it in the proportions of their widths; hidden
  columns are left out; no column gets narrower than about 60 % of its width (at least 50 px) – below that the table scrolls
  sideways as before. Off (default): fixed pixel widths as in nuBuilder Forte. Stored in the sub-form object's own settings,
  which nuBuilder Forte ignores. Form with AI knows it as "fit": true.

## 0.8.1140 – Admin role cards: user count after the name
- Admin roles list on phones: each card shows the number of users in brackets after the role name (grey), and the code and
  the rights in one row – two lines per role instead of four. List definitions can use this for other lists too (keys
  card_count / card_join).

## 0.8.1139 – Installable app: no sign-out
- Installable app: the files the browser fetches by itself (service worker, offline page, icons, manifest) are now served
  without starting a session. One of these answers could carry a fresh session cookie and sign the user out – seen in
  the automatic tests on GitHub.

## 0.8.1138 – Release gate
- Release gate: documentation brought up to date (README: Docker under Install; open checks for the newest versions).

## 0.8.1137 – Docker
- Docker: an image (PHP 8.3 with Apache and every PHP extension nuBuilder Next uses, also the SQL Server driver) and
  compose files in the repository folder docker/. "docker compose -f docker/compose.yml up -d" starts nuBuilder Next
  with MariaDB on http://localhost:8080; docker/compose.sample.yml adds the sample application. With NUNEXT_DB_* set the
  container writes nuconfig.php and sets the database up by itself; the globeadmin password comes from
  NUNEXT_ADMIN_PASSWORD or is printed in the log. Without them the installer runs in the browser.
- Updates in Docker: Update in the application as on any server, or a newer image – the container copies the new program
  files into its volume (settings, custom pages, backups and data stay) and runs the database steps.
- The image is published to the GitHub Container Registry for every release (ghcr.io/nubuilder/nubuilder-next, tags
  <version> and edge; amd64 and arm64).
- Automatic tests on GitHub: MariaDB 10.11, MariaDB 11.4 and MySQL 8.4, each with PHP 8.2 and 8.3, plus SQL Server, plus
  the Docker image (build, start, smoke test).
- Help: Installation → Docker.

## 0.8.1136 – Installable app
- Installable app: phones, tablets and computers can install nuBuilder Next with its own icon on the home screen and its
  own window without browser bars. Name, short name and colour come from Branding; the icon is the logo when "Use the
  logo as browser icon" is on, otherwise nuBuilder Next's icon. A long press on the icon lists the user's first
  favourites.
- The user menu shows "Install app" where the browser offers it; on iPhone / iPad it explains Share → Add to Home Screen.
- Faster start: styles, scripts and icons of the program are kept on the device and replaced with each new version.
  Pages and data always come from the server – nothing is stored for reading offline.
- Without a connection the app shows a short page with "Try again" instead of the browser's error.
- Branding → "Installable app" switches it off (on by default); an installed app then removes its stored files.
- Help: Branding → Installable app.

## 0.8.1135 – Procedures by cron
- Procedures by cron: "php nucron.php run <procedure code>" runs a procedure from the server's cron – the crontab decides
  when. Options: --user=<login name> (the user it runs as; default the globeadmin – a user needs the right on the
  procedure), name=value (hash variables of the run), --quiet, --mail=<address>. #NU_CRON# is 1 in such a run.
- Every run is one log entry (Procedure run by cron / … failed) with the duration and the error. Exit code 0 = done,
  1 = failed, 2 = wrong call.
- E-mail when a run fails: Settings → Data & logs → Scheduled procedures takes one or more addresses; the e-mail names the
  procedure, time, user, error and output. --mail= replaces the address for one job.
- nucron.php: a fatal problem (e.g. the database cannot be reached) is now one line of plain text with exit code 1 – it
  was an HTML page with exit code 0, so cron could not see the failure.
- Help: Procedures → Procedures by cron.

## 0.8.1134 – Options menu: Database
- Form ⋮ menu: the entry "Table in the database tool" is now called "Database" (all languages). It still opens the
  form's table in phpMyAdmin or Adminer.

## 0.8.1133 – A dot on tabs that hold code
- List side pane: the PHP and JavaScript tabs show a small dot after their name while they hold code – it appears with
  the first character typed and goes when the editor is emptied. The same sign as in design mode's Code list.
- Procedure form: the JS tab shows the same dot instead of the badge "1", and follows typing.

## 0.8.1132 – Python helper scripts tidied
- Development only (code analysis of the Python helper scripts): the stand-in servers of the tests and the build script of the File Manager for nuBuilder Forte were tidied; nothing in the product changes. The Forte file's address stamp of script and style is now a SHA-256 value.

## 0.8.1131 – Tom Select 2.7.0
- Tom Select (the searchable selects) updated from 2.6.2 to 2.7.0. The new version brings fixes only: search no longer mixes up characters of Chinese, Japanese and Korean, ß is found as ss, late answers of a remote search no longer overwrite the current list, and the empty option stays first.

## 0.8.1130 – Notes
- Notes for development: version 0.8.1129 is published on GitHub; compiled Python files are kept out of the repository.

## 0.8.1129 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, security scan).
- Documentation brought up to date: feature list (totals and groups, a list's design in the side pane, Last opened, Recently used without favourites, file manager tiles, messages that close by themselves), README, tutorial (totals and groups in lists), open points to verify.
- File Manager on the narrowest phones (below 360 px): with the list / tiles switch the toolbar wrapped into two rows - the Refresh button is left out there (opening a folder reloads).

## 0.8.1128 – Lists of forms: groups with subtotals, totals of selected rows
- Grouped lists: one column can group a list of a form (design mode: select the column - Behaviour - Group the list by this column; also in the side pane). The list is sorted by that column first; each group has a heading with its number of records and, where columns have a total, a row of subtotals. Count and subtotals cover the whole group, also when it continues on another page. A click on another column title sorts inside the groups.
- Totals of selected rows: a list with a total has a checkbox in front of each row and one for the whole page. While rows are ticked, the row of totals turns blue and shows the values of the ticked rows only; the number in front clears the selection. The selection covers the page shown.
- Form with AI: list columns carry "total" (sum, avg, min, max, count) and "group", so an AI can read and set both.
- The print view shows groups and subtotals; lookup lists and CSV exports are not grouped.

## 0.8.1127 – Column totals in lists of forms
- Lists of forms can show column totals: per column Sum, Average, Minimum, Maximum or Count. A row below the list shows the value under its column, with the name of the function and in the column's format.
- The totals cover all records the search and the filters match - every page, not only the one shown - and follow each search. They come with the query that counts the records, so the list needs no extra query.
- On a date column minimum and maximum read Earliest and Latest; Count counts the rows that have a value. A column a user does not see, or sees masked, has no total.
- The row stays in view at the bottom of the window while the list is longer than the window, becomes a card of its own on phones, is part of the print view and of the Excel export (not CSV), and is left out when nothing matches and in lookup lists.
- Set it in design mode (select the column - Behaviour - Total) or in the side pane of a list (Columns tab, More settings of the column). nuBuilder Forte ignores the setting.
- Form code finds the values in nuNext.browse.totals. On SQL Server the feature is untested.

## 0.8.1126 – List side pane: Settings fold away
- List side pane, Columns tab: the Settings block (rows per page, row height, click target, form, the two switches) folds away with a click on its heading, so the columns start at the top. The choice is kept in the browser.

## 0.8.1125 – Design menu of lists: one heading instead of four times Edit
- Lists, Design menu: the entries no longer all start with "Edit". A small heading "Edit" stands above them and the entries are the plain names - Browse SQL, PHP (Before Browse), JavaScript, Columns - like the tabs of the side pane they open. On phones, where these entries sit in the three-dots menu without a heading, they keep the full wording.

## 0.8.1124 – Reports list: quieter run button
- Reports list: the button that runs a report has the same grey frame as the designer button next to it; only its icon keeps the accent colour (was a blue frame in every row).

## 0.8.1123 – File Manager for nuBuilder Forte: new file works at once
- File Manager for nuBuilder Forte (the single-file version): after replacing the file, the browser kept using its stored copy of the old script and style for up to a day - new buttons such as the light / dark switch appeared but did nothing. The address of script and style now changes with every build, so a new file works at once.

## 0.8.1122 – File Manager for nuBuilder Forte: light / dark switch
- File Manager for nuBuilder Forte (the single-file version): a switch for light and dark mode at the foot of the side bar, as nuBuilder Forte has none of its own. The choice is kept in the browser; the code editor follows it.
- The File Manager of nuBuilder Next is unchanged - it follows the theme of the application.

## 0.8.1121 – File Manager: tiles with thumbnails
- File Manager: a folder can be shown as tiles. The new button left of Refresh switches between the list and the tiles; the choice is kept in the browser.
- Pictures (JPEG, PNG, GIF, WebP and small SVG files) show a thumbnail, every other file and folder the icon of its type. Thumbnails are made on the server on first view (PHP's GD), kept in the File Manager's data folder and removed when they are no longer used. Without GD the tiles show icons.
- Tiles work like the rows of the list: click and Ctrl+click select, double click opens, right-click and the three-dots menu offer the same actions; a bar above the tiles selects all and sorts by name, size or date. On phones two tiles per row.
- The single-file File Manager for nuBuilder Forte has the tiles too.

## 0.8.1120 – Closed warnings no longer flash
- Fixed: on the Global code page (and the config file page) the yellow warning, once closed with ×, still showed for
  a moment every time the page opened. A closed warning is no longer drawn at all; the icon next to the title still
  brings it back.

## 0.8.1119 – Messages that close by themselves
- Messages at the top of a page: a "done" message (green) now closes by itself – after 4 seconds for a short text,
  later for a longer one, at most 12 seconds. A short note (blue, up to 90 characters) closes after 7 to 12 seconds.
- A message stays while the pointer or the keyboard focus is on it, and while the browser tab is in the background.
- Warnings, errors, longer notes and every message with a link or something to act on stay until closed. The sign-in,
  password reset and installer pages are unchanged: nothing closes by itself there.

## 0.8.1118 – View name Recently opened
- Fixed: the new view of the forms, procedures, reports and SQL query lists was shown under its internal name
  "recent". It is now called *Recently opened* (translated like the other standard views).

## 0.8.1117 – Last opened in the code lists
- Lists of forms, procedures, reports and SQL queries: new column *Last opened* and a ready-made view *Recently
  opened* (view menu), sorted newest first with what was never opened at the end. It is personal: it shows when you
  last opened a procedure, a report or a query, or a form in design mode. Using a form as a user does not count.
- The column can be added to own views, sorted, and used in the advanced search. The default views are unchanged.
- The update adds one small table for it; entries not touched for 400 days are removed.

## 0.8.1116 – Customise panel: Without favourites with (i)
- Start page, Customise → Appearance: the explanation of *Without favourites* is behind an (i) next to the name
  (hover, focus or click) instead of a line of text, and the panel no longer scrolls sideways.

## 0.8.1115 – Recently used without the favourites
- Start page, Customise → Appearance → On top of the page: new switch *Without favourites* below *Recently used*.
  Switched on, a page that is already in the Favourites row is left out of Recently used – on the start page and in
  the side bar – and the row fills up with the next pages instead. Off by default; greyed out while the Favourites row
  or Recently used is off.
- Fixed: starring or hiding a tile for the first time on the built-in start page layout reset the personal view
  (for example Recently used switched itself off). The view now stays.

## 0.8.1114 – One row height in lists
- Lists: a row with one line now has the same height everywhere (33 px) – whether it holds only text, a badge or
  row buttons. Before, rows were 30, 32–33 or 42 px high depending on the list.
- Forms and reports lists: the buttons in a row are smaller on desktop, so these rows are as high as in the other
  lists (about a fifth more rows per screen). Touch screens keep the larger buttons.
- Log, audit trail and e-mail log use the same row spacing and title row as the other lists.
- Rows whose cells have two lines (help pages, projects, e-mail templates, formats) stay taller. Phone cards are
  unchanged.

## 0.8.1113 – Forms list: Maintenance in the Tools menu
- Forms list: *Maintenance…* is the last entry of the *Tools* menu (below a divider) instead of a button of its own
  in the title bar.

## 0.8.1112 – One Help per place
- Options menu (⋮) of forms: the entry that opens the manual is called *Documentation* (book icon), as in the user
  menu. *Help* now means one thing on a form: the form's own help page, the button in the toolbar. Ctrl+Shift+? is
  unchanged.
- User menu: *Help* (the reader of the help pages) is no longer shown to the globeadmin and to administrators who
  manage the help pages – they reach it from *Help pages*. Other users keep the entry. *Documentation* has the book
  icon here too.

## 0.8.1111 – List menus without double entries
- Lists: *Browse SQL* and *PHP Before Browse* are no longer in the options menu (⋮) – they were there twice. Editing
  a list is in the ▾ of *Design* only (browse SQL, PHP Before Browse, JavaScript, columns). Ctrl+Shift+B still opens
  the pane. On phones the Design entries stay at the top of the ⋮ menu, because the Design button is hidden there.

## 0.8.1110 – Version info shortcut removed
- Forms: the shortcut Ctrl+Shift+V (Version info) is gone too. The installed version is shown on the update page.

## 0.8.1109 – Options menu without Version info
- Options menu (⋮) of forms: the entry *Version info* is gone. Ctrl+Shift+V still shows it.

## 0.8.1108 – List side pane: PHP, JavaScript, column details, row details
- Lists, side pane of the Design ▾ menu: two new entries, *Edit PHP (Before Browse)…* and *Edit JavaScript…*. The pane
  now has the tabs Browse SQL · PHP · JavaScript · Columns; each code tab has the full code editor, and one Save stores
  everything that changed and reloads the list.
- Columns tab: the slider icon of a column opens its other settings below the row – format, filter, *Show as badge*
  and what a click on its cells does (open a form or a list, run a procedure or a report, call a JavaScript function,
  with target, record, where it opens, look). The icon is blue while one of them is set. Colour rules of a badge are
  kept and still edited in design mode.
- Columns tab: *Row details* (hidden columns and cut text, related list) below the columns, and a link to the column
  access by access level.
- On phones the two new entries are at the top of the ⋮ menu with the other designer tools.

## 0.8.1107 – Design button in the neutral look
- Lists and record pages: the Design button is a neutral button like the ones next to it – no blue outline and blue
  text any more; only its pencil keeps the accent colour. The ▾ menu (Browse SQL, Columns, layout) is unchanged.

## 0.8.1106 – Context menus: focused item by background only
- Right-click menus of forms (object, tab, list column, sub-form column, and the tab menu of design mode): the item
  under the keyboard is marked by its background only, a step darker than an item under the mouse – the thick outline
  is gone, as in the browser's own context menu. Light and dark mode.

## 0.8.1105 – Check & install shows the progress notice
- Update page, developer mode: *Check & install* now shows the same notice as *Install* while it runs – a window
  that cannot be closed, with the steps and the request to keep the page open until the result is shown.
  *Check package* stays as it was.

## 0.8.1104 – Notes, test helpers
- Notes: v0.8.1103 is published on GitHub (release notes template and development notes updated).
- Tests: the stand-in servers of the browser tests (AI service, password leak service, webhook receiver, OAuth and
  OpenID Connect providers) say why their request log is switched off – a code analysis report flagged the empty
  method. No change to the product.

## 0.8.1103 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, security scan).
- Documentation brought up to date: README highlight "Forms and reports with AI", tutorial tips for Reports with AI and AI
  providers, feature list.

## 0.8.1102 – Prompt generator: full table schema
- Prompt generator: a chosen table is now described in full in the complete prompt. Below the columns it lists – only where
  they exist – a primary key over several columns, unique keys, indexes over several columns, foreign keys with their delete /
  update rule, the tables that refer to this one, CHECK constraints, generated columns, triggers, the table comment, the
  approximate number of rows, and for a view its SELECT.
- It also lists the relations nuBuilder itself knows, because nuBuilder applications rarely declare foreign keys: the forms on
  the table with their primary key, lookups (which column points at which table) and sub-forms (child table and link column),
  in both directions. No data rows are included.
- Help: Prompt generator.

## 0.8.1101 – AI providers: API key encrypted with the password
- AI providers: in a configuration protected by a password, the API key is now encrypted with that password as well (on top of
  the server's secret key). Without the password nobody can use or read the key – not from the database, not from a backup, and
  not an administrator who does not know it. No hash of the password is stored.
- After the password is entered, the configuration is unlocked for the session. The key needed for that is kept in the session
  encrypted with a random value that only the browser holds in a cookie – the session file alone opens nothing.
- The configuration's page shows a bar "locked / unlocked for this session" with the password field. Test, Fetch models, a new
  API key, a new password and switching to another access rule need the configuration unlocked (or the API key entered again).
- Passwords of AI configurations need at least 12 characters. A forgotten password cannot be reset: enter the API key again
  with a new password.
- Password-protected configurations of 0.8.1099 / 0.8.1100 convert by themselves the first time they are unlocked.
- Needs PHP's sodium extension with Argon2 (already required for signed updates on most installations).
- Database: one new column in the AI providers table.
- Help: AI providers → Who may use a configuration.

## 0.8.1100 – Ask AI: correction round in Form with AI
- Form with AI: "Ask AI" now runs the automatic correction round (the check's errors were not handed back, so the first answer
  stayed as it was).

## 0.8.1099 – AI providers
- AI providers (new page, start page tile and Settings → Logs & integration; admin right "AI providers"): configurations of AI
  services – Anthropic (Claude), OpenAI-compatible (OpenAI, Azure OpenAI, Mistral, OpenRouter, local models such as Ollama or
  LM Studio) and Google Gemini. Per configuration: address, API key (stored encrypted, never shown again), model with "Fetch
  models", temperature, maximum answer length, timeout, an extra instruction, extra parameters as JSON, and "Test".
- "Ask AI" in every AI dialogue (Form with AI, Ask AI in design mode, Reports with AI, help page draft, translations, prompt
  generator), next to "Copy prompt": the prompt is sent from the server to the chosen service and the answer is put into the
  answer box. It is checked like a pasted answer – nothing is created or applied by the request itself. Copy and paste stays.
- Automatic correction: when the check of a form or report answer finds errors, they are sent back to the AI once and the
  corrected answer is checked again.
- Who may use a configuration: everyone who can open the AI dialogue, chosen access levels, or whoever knows its password – the
  password is asked once per session (5 wrong tries lock it for 15 minutes).
- Usage: every request is recorded with user, place, model, tokens and duration – never the content. The list shows requests and
  tokens of the month; an optional monthly token limit per configuration refuses further requests.
- Safety: only https addresses on the public internet unless "Allow private addresses" is switched on (needed for local models);
  no redirects; the key never reaches the browser; no AI requests in demo mode.
- Database: two new own tables (configurations, usage).
- Help: Features → AI providers.

## 0.8.1098 – Report page break on the first group header
- Reports: a page break on a group header no longer leaves the first page empty. The first group now starts on page 1 below the
  report header; every later group still starts a new page. (nuBuilder Forte prints the empty first page – a deliberate difference.)
- Reports with AI: the prompt describes a page break as starting a new page BEFORE the band and tells the AI to set it on the
  group header for a new page per group (it said "after", so the AI put it on the group footer and the totals moved to the next page).
- Reports with AI: a box or line without a border gets its hairline frame in the fill colour – a coloured bar no longer shows a
  thin black frame (in both nuBuilder Next and nuBuilder Forte).
- Help: Reports → Report designer (New page), differences to nuBuilder Forte.

## 0.8.1097 – Reports with AI
- Reports with AI: a report layout can be written or changed by an AI chat, by copy and paste (no API key). The report page has the
  button "Create with AI…" / "Change with AI…", the report designer has it in its toolbar, and a new report offers "Save and create
  with AI…" after code, description and data source are entered.
- The dialogue: describe the report (or the change), copy the prompt – it holds the description format, the columns of the data
  source, the criteria fields, formats, fonts, stored images and the current layout –, paste the answer. The answer is checked
  (bands, places and sizes, column names, formats, fonts, colours) and a plan shows paper, sort groups, bands and how many objects
  are kept, new and removed. "Preview PDF" prints the described layout without saving; "Apply" stores it.
- "Download context" gives a file to attach to the chat (format, data source with column types, layout, the guide to reports);
  the first three rows of the data only when ticked.
- Optional: "The AI may write a new query" – the prompt then describes the chosen tables and the answer may hold a SELECT. Only a
  read-only query that runs is accepted; on Apply it is saved as an SQL builder query and becomes the report's data source. Needs
  the rights to add and save SQL builder queries.
- Earlier layouts: before a layout is applied or restored, the current one (with its data source) is kept – tab History of the
  report, "Earlier layouts", with Restore. The newest 20 per report are kept; deleting a report removes them.
- The AI answers in a short format (millimetres, bands by name); it is converted to nuBuilder Forte's layout format, so both
  designers open the result. An unchanged layout converts back identically.
- Database: new table for the earlier layouts of reports.
- Help: Reports → Reports with AI.

## 0.8.1096 – Phones: Refresh in the Debug title bar
- Debug results on phones: Refresh stays as an icon in the title bar instead of being the only entry of a ⋮ menu; ⋮ appears only
  when there is more to offer (Export). In general a list's title bar on phones no longer folds a single button into ⋮.

## 0.8.1095 – File Manager: size or date on phones
- File Manager on phones: a button left of Refresh switches the list between the size and the modified date (only one fits on a
  phone); the choice is kept in this browser. The nuFiles build for nuBuilder Forte has it too.

## 0.8.1094 – Spreadsheet import: memory check instead of 10 MB
- Data import: Excel and OpenDocument files no longer have a fixed 10 MB limit – the same file size limit as CSV applies, and the
  chosen sheet is checked against the server's memory (PHP memory_limit) before it is read. A sheet that would not fit is
  refused with a clear message and the hint to save it as CSV, instead of a PHP memory error (a 1 MB .xlsx full of numbers
  can need over 100 MB to read). Old .xls files are limited by their file size and the memory.

## 0.8.1093 – Lists on phones: filters folded
- Lists on phones: the filters stay folded also while a filter is set (e.g. the reports list while you work on a project) – the chips below the search show what is set and the filter button opens them; from 768 px a set filter still opens them

## 0.8.1092 – Projects list: short descriptions
- Projects list: a description longer than 70 characters is cut with … in the cards and the table; the full text shows as a tooltip

## 0.8.1091 – Additional access levels: wider select
- User form, additional access levels: the access level select gets more room and the "until" date field is only as wide as a date needs (on phones the select was cut to a few letters)

## 0.8.1090 – Notes
- Notes: v0.8.1089 published on GitHub

## 0.8.1089 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, ZAP); documentation brought up to date.
- File Manager: the "…" menu of a long path stays open when the window is resized right after it was opened (the breadcrumb was rebuilt and the menu closed).

## 0.8.1088 – Grid rows fit 12 columns
- Grid and auto layout: the widths of one row are shared out so that a row never needs more than 12 columns – a row of
  wide fields shrank to one line instead of pushing its last field to the next line (each width was rounded on its own,
  e.g. 5 + 5 + 5 = 15). Spans set by hand in design mode stay as set. Also in the design mode preview and when a form is
  converted to the grid layout.
- Grid layout: the objects of a row follow their column numbers. They were ordered by their old pixel position again, so an
  object dragged before another one, or given a lower column number, could stay behind it.

## 0.8.1087 – Log: delete older entries
- Log: Delete older entries… (globeadmin, asks for the password again): removes log entries older than 30 / 90 / 365 days
  or all of them – the last 15 minutes always stay for the sign-in limit, and the deletion itself is written to the log

## 0.8.1086 – Compatibility check counts on phones
- Compatibility check on phones: the JavaScript / PHP cards show their counts (missing, stub, your own, supported) as one quiet
  line with coloured dots below the title instead of four badges; counts that need attention are bold

## 0.8.1085 – Config file warning can be closed
- Configuration file page: the yellow warning can be closed with ×; it stays closed in this browser, and the warning symbol
  next to the (i) shows it again

## 0.8.1084 – Settings (i) on phones
- Settings pages on phones: tapping the (i) next to a page title (e.g. the configuration file) shows its explanation again –
  the explanation was hidden on small screens together with the subtitle

## 0.8.1083 – Admin roles on phones: fixed columns
- Admin roles on phones: the rights are shown like on the desktop – the titles None / View / Change stay at the top and
  every right has its three choices in the same columns, so Change never moves when a right has no View level

## 0.8.1082 – Object menu on words, images and sub-form titles
- Right-click menu on more objects (as nuBuilder Forte): words and images now open the object menu too, and a right-click
  on a column title of a grid sub-form opens a menu for that column – copy its id, Properties (the sub-form's form in design
  mode with the column chosen) and Design the sub-form's form

## 0.8.1081 – ApexCharts stays on 4.7.0
- Charts: ApexCharts stays on 4.7.0, the last release under the MIT licence (decision); the open point in the to-do list is closed

## 0.8.1080 – CodeMirror 6 stays
- Code editors: CodeMirror 6 stays (decision); the open point in the to-do list is closed

## 0.8.1079 – Searchable lists of forms and tables
- Searchable lists: every dropdown of forms, tables, procedures or reports can now be searched – also "Open records in
  form" in the browse SQL pane, the form / report / procedure of a start page tile and the item of a project task

## 0.8.1078 – Form lists: edges like the system lists
- Form lists: the first and last column have the same 16 px edge as the system lists (users, procedures …); the
  columns in between keep their spacing, so stored column widths hardly change

## 0.8.1077 – Notes
- Notes: v0.8.1076 published on GitHub

## 0.8.1076 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, ZAP); feature list and open checks updated.

## 0.8.1075 – Browse aliases with sub-queries in FROM
- Lists: an alias of the browse SQL's field list is now also replaced when FROM holds a sub-query (for example
  LEFT JOIN (SELECT … SUM(…) AS total …) s) – in a plain column and inside expressions such as IF(…, alias, ''),
  CONCAT, COALESCE, and in GROUP BY / HAVING. A sub-query gives the names of its own field list; a real column still
  wins. Where a source cannot be checked the alias is used (reported by a tester).

## 0.8.1074 – Custom user fields: worked-out defaults
- Custom user fields: the default can now be worked out when a user is created – dates (today, yesterday, today+30d,
  month_end …), a counter (next:EMP-{0000}), the new user's own values ({first_name}.{last_name}, {email}) and hash
  variables (#USER_NAME#); the globeadmin can also use a read-only SQL query (= SELECT …) or a procedure (proc:<code>).
  Insert ▾ next to Default lists them, an example below the field shows the result, and a default that does not fit
  the field's type is refused. The user form shows the value when it opens (templates fill in while the name is typed);
  data import and REST API work it out for every new user

## 0.8.1073 – Notes
- Notes: v0.8.1071 published on GitHub

## 0.8.1072 – Development script: DeepSource Python findings
- Development script dev/tcpdf_assemble.py (DeepSource): main() split into four steps, programs started with their
  full path; the built TCPDF pack is unchanged

## 0.8.1071 – Release gate
- Release gate: help pages for phones (list title bars, settings, touch screens, folded filters), procedures / items /
  e-mail templates (Origin and language filters), library packs (remove older versions); FEATURES.md and TODO.md updated
  The e2e tests follow the phone list layout of the UI review (⋮ menu, phone back link).

## 0.8.1070 – Card or table icon in the list menu
- Lists on phones: the "Card or table" entry of the ⋮ menu lost its icon while a list was shown as a table (e.g. Procedures) – fixed on every list

## 0.8.1069 – Card or table first in the list menu
- Lists on phones: "Card or table" is now the first entry of the ⋮ menu

## 0.8.1068 – UI review H1–H6
- UI review H1–H6: compact start page notices; column filters of form lists folded on phones; list title bars on
  phones keep Back, Add and the view menu – the other actions move into ⋮; compact record fields only with a mouse,
  touch tablets keep full-size controls; procedures and items show your own rows by default (system rows behind the
  new Origin filter), e-mail templates show your language by default; settings on phones: sections as one select,
  no subtitle

## 0.8.1067 – UI review: items, tabs, wizard, formats, help index
- Items: an item whose value is only an id (nuBuilder Forte's own items) shows its description as the title and the id as a small
  line below.
- Debug · Log · Audit trail · Logged-in users: the tabs stay on one line and scroll sideways on phones.
- Setup wizard: on phones the current step is named next to its icon.
- Configuration file: the short path with a button that copies the full path.
- Formats: the same list card as the other lists – title, Back, Add and Export in its header, the search inside the card.
- Help: the index has finger-sized lines on touch screens.

## 0.8.1066 – UI review: phones, tablets, settings, empty states
- Phones: nuBuilder Next's own pages with a breadcrumb and a Back button show one link "‹ previous page" instead of both; on
  record pages the record's name is shown below it.
- Phones: wide tables (backups, library packs, Compatibility check, formats, form and app cloner) show each row as a card with
  the column titles.
- Tablets: system lists with more than five columns (users, forms, procedures …) show cards up to 992 px wide.
- Settings → General and Updates & libraries: Save is in the header, as on the other settings pages. Webhooks: the setting for
  addresses in your own network is saved when switched.
- Long explanations (backups, Reset database, File Manager set-up) are folded behind "More information"; long server paths are
  shortened (configuration file, System status). Data access: a short intro with the details behind (i), and an access badge
  only for fields that are not editable.
- Record pages of forms (globeadmin): the layout switch (Absolute / Auto / Grid) moved into Design ▾.
- New form: the start page and the wizard start at the left, like every other page.
- The secret-key notice on API clients and webhooks is a quiet line; the Security check keeps the warning.
- Form cloner and App cloner: an empty list shows a short explanation and "Add the first one".
- Report designer and SQL builder: on phones a note says they need a larger screen.
- Sales sample (version 23): in the order form the customer's name no longer runs into the label "Status" – refresh the sample
  to get it.
- Texts in all languages; Help → Phones and Using forms describe the changes.

## 0.8.1065 – Libraries: remove older versions
- Update → Libraries: new entry "Remove older versions…" in the ⋯ menu of a library that has more than one version on the server.
  A dialogue lists the versions that are not in use with their size; the ticked ones are deleted. The version in use always
  stays; the previous version is not ticked by default, because without it there is no rolling back. Texts in all languages.
- Help → Installation (library packs) describes it.

## 0.8.1064 – Development scripts: DeepSource Python findings
- Development scripts only (DeepSource's Python report): the build script of the file manager for nuBuilder Forte no longer reuses
  a variable name of the module, a type the checker could not follow is clear now, and reading project files by path is marked as
  intended. The built file is unchanged. No change to the application.

## 0.8.1063 – Notes
- Notes for development: the TCPDF 7.0.22 library pack is in the GitHub release "libraries"; open hardening ideas of the
  security check recorded in TODO.md. No change to the application.

## 0.8.1062 – Reports: pictures with TCPDF 7, TCPDF 7.0.22 pack
- Reports with TCPDF 7: pictures were left out of the PDF – an <img src="/folder/photo.jpg"> in an HTML field, or a picture stored
  outside nuBuilder Next's own folder. TCPDF 7 only reads files below its own folders; nuBuilder Next now also allows the web
  server's document root, its own folder, nuBuilder Forte's folder and the PDF cache, and turns web paths of pictures into file
  paths before printing. Pictures given as an address are loaded from this installation's own host only (TCPDF 7 loads nothing
  from other servers). TCPDF 6 behaves as before.
- Library pack TCPDF 7.0.22 (tc-lib-pdf 8.84.0) for the GitHub release "libraries"; the pack is built by the new
  dev/tcpdf_assemble.py (development package only).
- Help → Reports: where pictures of a report are read from.

## 0.8.1061 – Notes
- Notes for development: v0.8.1060 recorded as the last published GitHub release. No change to the application.

## 0.8.1060 – Release gate
- Release gate: the full test run (smoke test, all end-to-end tests, the cross-test against nuBuilder Forte, the OWASP ZAP scan)
  passed. Documentation brought up to date first: the feature list (help pages linked from their editor, the file manager on
  phones and as a single file for nuBuilder Forte) and the open points to verify.
- Tests: two new browser tests left the shared test page at another window size, which made later tests fail; they put it back
  now, and the test runner fails any test that leaves the size changed (and resets it).

## 0.8.1059 – Lists: computed fields inside column expressions
- Lists: a column that uses a computed field of the browse SQL inside an expression now shows its value
  (SELECT a + b AS total … with the column IF(paid = 1, total, '') or CONCAT(total, ' €')). Before, only a column that was
  exactly the alias name was resolved; inside IF, CONCAT, CAST or arithmetic the alias stayed and the column was empty.
  Text in quotes, qualified names (x.total), function names, real columns of the tables and the word after AS
  (CAST(x AS date)) are left alone; the expression is put in brackets so that total * 2 keeps its meaning.
  The same now works in the browse SQL's ORDER BY (CAST(total AS UNSIGNED)), GROUP BY and HAVING.
  Reported with a ready patch by a tester – thank you.

## 0.8.1058 – File Manager: toolbar in one row on phones
- File Manager on phones: the toolbar fits in one row again (also on 320 px wide screens) – the separator line is left out and
  the buttons sit closer together; they keep their full height for tapping.
- The single-file File Manager for nuBuilder Forte got the same change.

## 0.8.1057 – File Manager: readable folder path on phones
- File Manager: the folder path stays readable in deep folders. On phones it shows ‹ with the parent folder and the full name of
  the current folder; a tap on the name lists the whole path, each level one tap away. On wider screens the folders in between
  fold into "…" (a list of them) as soon as the path no longer fits, so the share and the last folders keep their full names.
  On phones and tablets the search field gets its own full-width row.
- The single-file File Manager for nuBuilder Forte got the same change.

## 0.8.1056 – File Manager: close the folder list on phones
- File Manager on phones: the folder list opened with ☰ now closes without choosing anything – tap outside it (the page behind
  is dimmed), swipe it to the left or press Esc; Trash and Log close it too. The ☰ button reports open / closed to screen readers.
- The single-file File Manager for nuBuilder Forte got the same change.

## 0.8.1055 – nuFiles for nuBuilder Forte
- nuFiles for nuBuilder Forte: nuBuilder Next's File Manager as ONE php file for nuBuilder Forte – saved as
  third_party/tinyfilemanager/tinyfilemanager.php it replaces Tiny File Manager and opens from Forte's own File Manager
  entry. Users as before (globeadmin + $nuConfigFileMangerUsers, optional read-only users); folders, uploads (chunked,
  drag and drop), new folder / file, rename, copy / move, delete with recycle bin and restore, zip / unzip, preview,
  download, code editor (Forte's Ace: search, Ctrl+S, PHP / JSON check, conflict check, older versions), permissions
  (globeadmin), change log, password confirmation for code folders, light / dark, English / German. Settings in an
  array at the top of the file (or nufiles-settings.php next to it). Built from the File Manager's sources with
  dev/forte/build_nufiles_forte.py (developer package only; not part of nunext.zip).

## 0.8.1054 – Help pages: link to forms from the editor
- Help pages: "Used on" can be changed in the editor itself. "Add to a form…" opens a dialog – choose the form (searchable),
  then the whole form (its Help button), a tab or a field. A place that already shows another help page names it and the
  button becomes "Replace". The × next to an entry removes the link after a confirmation; the help page itself stays.
  The published form changes at once; an open draft of the form gets the same change, so publishing it neither drops the
  link nor reports a conflict. Each change is in the form history and the log.
- Searchable selects in dialogues close their list after a choice.

## 0.8.1053 – Content sheet on large screens
- Large screens: from 1680 pixels the content of every page sits in one framed sheet (at most 1600 pixels wide, rounded
  corners, hairline border) centred on a slightly darker background, so the cards no longer hang loose on the page. The top
  bar keeps the full width; design mode, the report designer and narrower windows look as before. Light and dark mode.

## 0.8.1052 – Help panel resizable
- Help panel of form pages: its left edge is a splitter – drag to make the panel wider or narrower, double-click
  for the default width, arrow keys when focused. The width is kept in the browser; phones keep the full width.

## 0.8.1051 – Help pages: Focus explained in Draft with AI
- Help pages, Draft with AI: "Focus (optional)" has an (i) explaining it (a hint for the AI on what the page should
  cover or stress – a task, a group of users, a tricky field; empty = a general page about the form) and an example
  placeholder.

## 0.8.1050 – Help pages: form search in Draft with AI
- Help pages, Draft with AI: the list "Form the page is about" opens with a search field at the top, so a form
  can be found by its name or code.

## 0.8.1049 – Installer: all library packs ticked
- Installer, step Libraries: every library pack that can be installed is now ticked by default, also the
  optional ones (they can still be unticked).

## 0.8.1048 – Installer: no library packs in the dump list
- Installer: the list "Or a file in the folder _install/" no longer offers the library packs of the package
  (nunext-lib-….zip) – they are not database dumps.

## 0.8.1047 – Installer: server checks folded
- Installer: the server checks on the first step show one summary line ("9 of 10 checks passed – Show all");
  the passed checks are folded below it, problems and warnings are always listed. A check that passes but
  carries a note (an old or unpatched PHP version) is shown as a warning.

## 0.8.1046 – Phones: no keyboard after Home
- Phones: tapping Home no longer puts the cursor into the start page's search field, so the on-screen keyboard no longer
  pops up. Some phones report a mouse-like pointer, which made nuBuilder Next take them for a computer with a keyboard; a
  touch screen of phone size now counts as a phone. Fields focused automatically on other pages follow the same rule.

## 0.8.1045 – Notes
- Notes for development: v0.8.1044 is the last published GitHub release.

## 0.8.1044 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, security scan). Documentation brought
  up to date: feature list (help pages drafted in any language, the ticket sample's project and help pages), open points to verify.

## 0.8.1043 – Notes: standard title field
- Notes: the title field looks like every other field (no maroon, bold, larger text – hard to read in dark mode). Only
  nuBuilder Next shows it this way; the form in nuBuilder Forte is unchanged.

## 0.8.1042 – Editor without a white flash in dark mode
- Dark mode: the visual editor (TinyMCE) no longer shows a white box for a moment while it loads – help pages,
  notifications and editor fields of forms.

## 0.8.1041 – Editor follows light / dark
- The visual editor (TinyMCE) follows a switch between light and dark at once – on help pages, in notifications and in the
  editor fields of forms; no page reload needed. The text is kept and the page or record is not marked as changed.

## 0.8.1040 – No HTML source before the editor
- Help pages and notifications: the HTML source of the text no longer shows for a moment before the visual editor (TinyMCE)
  appears. The box keeps its place and height while the editor loads, so nothing jumps; if the editor cannot load, the text is
  shown as before. The editor objects of forms already hid it.

## 0.8.1039 – Ticket sample with help pages
- Ticket system sample: help pages for its users – Support desk, Tickets (with a German translation), Handling a ticket,
  Knowledge base and Categories. Customers and the support team read different parts of the same page; Handling a ticket
  is for the team only, Categories for the team lead only. The forms open them with the help button, the tab Handling and
  the field Due have their own page. The pages are parts of the sample's project.
- Ticket system sample: the labels of the created / changed fields were German – now English.
- Refresh the sample (version 7) to get the help pages.

## 0.8.1038 – Draft with AI: Markdown answers
- FIX Help pages → Draft with AI: an answer in Markdown (headings with #, numbered and bulleted lists, tables, bold) was
  put into the visual editor as one block of text without line breaks. It is now converted into the editor's formatting
  (headings, lists, tables, bold, code); on a page in Markdown format the text is kept as it is.
- The prompt asks the AI for the HTML in one code block, without text or suggestions around it, so it can be copied cleanly.

## 0.8.1037 – Draft with AI: language of the page
- Help pages → Draft with AI: new field Language – the AI writes the page in the chosen language (installed languages,
  your interface language first; the last choice is remembered). Changing it clears a prompt already built. Translations of
  an existing page still use the translations menu.

## 0.8.1036 – Ticket sample with a project
- Ticket system sample: now comes with the project "Ticket system" – all its forms, procedures, the report, the e-mail
  templates and the tables as parts, a pinned note on how the parts fit together, an ideas note and four to-dos (one done,
  dates moved to the day of installing like the rest of the sample). Sample data → Ticket system → Contents → "Open the
  project". Removing the sample removes the project too; refresh the sample (version 6) to get it.

## 0.8.1035 – Projects
- Projects: a project groups the forms, procedures, reports, SQL queries, tables, e-mail templates, snippets and help pages of
  one piece of work, with notes and to-dos (start page tile Projects, page number P295). The parts stay where they are.
- Add parts by kind with a search; "Suggest related" lists what the parts already use and is not in the project yet
  (sub-forms, lookups, run buttons, tables of the list SQL, procedures and reports named in the code, report sources, the
  tables of SQL queries).
- Notes in Markdown, pinned notes on the overview; to-dos with a user, a due date and the part they are about – the user
  gets a notification when it is given to them and on the day it is due. Your open to-dos are listed above the projects.
- The overview shows the recent changes of the project's forms and their open drafts.
- "Work on this": the lists of forms, procedures, reports, SQL queries and e-mail templates show only the project's parts
  (new filter Project in these lists) until you stop or sign out.
- Export a project as one JSON package (with or without the rows of its tables); Import project shows every part with its
  state and lets you choose add / replace / leave before anything changes. Existing tables are never changed, a replaced
  form keeps its earlier version in the form history, access rights are not part of a package.
- New admin right Projects; users who may change forms can use projects too. Help page "Projects".

## 0.8.1034 – PHP function nuGetTranslation
- PHP function nuGetTranslation($l) as in nuBuilder Forte: every translation of a language from zzzzsys_translate as a list of
  ['english' => …, 'translation' => …], sorted by the English text with the installation's own rows before nuBuilder Forte's.
  In the function reference; no longer listed as not ported.

## 0.8.1033 – PHP function nuEval
- PHP function nuEval($phpid, $returnOutput = false) as in nuBuilder Forte: runs a row of the procedures table by its id – a
  procedure or an event of a form such as "<form id>_BS" – with the hash variables of the request and $nudata. Its $result is put
  into $_POST['nuRunPHPHiddenResult'], errors join the request's errors; with $returnOutput what the code prints is returned instead
  of printed. In the function reference; no longer listed as not ported.

## 0.8.1032 – Restore database: way back on failure, row counts, free space
- Restore database: if the restore fails after the tables were dropped (a statement of the dump that cannot run), the backup of
  the current database made first is put back by itself, and the message names both; you stay signed in. From the update page
  this backup is now always made (command line: --no-backup still leaves it out).
- Restore database: backups note the row count of every table; after a restore the counts are compared and a difference is shown
  (backup → now) and logged. The check card says so.
- SQL dumps: a large table is committed about every 10 MB on import instead of in one transaction.
- Backups and restores check the free disk space first (program files plus an estimate of the dump) and refuse with the space
  needed and free; hosts that do not report free space are not checked.

## 0.8.1031 – Restore database from a backup, dump reader with DELIMITER
- Restore the database from a backup (Update → Backups, globeadmin, MySQL / MariaDB): a new button in the row of a backup with a
  complete SQL dump checks the dump first (read to its end, what it holds, what is replaced and dropped – nothing changes), then
  restores it: optionally a backup of the current database first (ticked; if it fails, nothing changes), maintenance mode, the
  tables of the dump's scope dropped (whole database: also views, routines and events; nuBuilder tables: every zzzzsys_ table),
  the dump run, then nuBuilder Next's tables and the database steps of the installed version. You stay signed in; logged.
  Command line: php nucron.php restore <backup> [--check] [--no-backup] --yes (with progress).
- FIX: an SQL dump with functions, procedures, triggers or events could not be read back by nuBuilder Next itself – the importer
  split their bodies at the first ";". The new reader understands DELIMITER lines (and GO batches of SQL Server), strings,
  quoted names and comments; Reset database now also accepts such complete dumps (still without DEFINER, other databases,
  users, rights or files).
- Reset database reads the SQL file line by line (.sql / .sql.gz / .zip): no 64 MB limit any more, constant memory; progress on
  the command line.
- SQL dumps (backups, App cloner download): numbers are written without quotes – smaller files and faster imports.

## 0.8.1030 – Passkey unit test fixed
- Tests: the passkey unit test failed now and then (about one run in 64) because the test's own EC key sometimes had a
  coordinate shorter than 32 bytes; the test key is now padded as an authenticator sends it. No change to the application.

## 0.8.1029 – Notes
- Notes: last published GitHub release is v0.8.1028.

## 0.8.1028 – Release gate
- Release gate: the full test run (smoke, all end-to-end tests, the cross-test against nuBuilder Forte, OWASP ZAP).
- Documentation brought up to date: the tutorial explains lists by keyboard, row details and help pages for users; the feature
  list names Back to the page before and forms grouped by department / team.

## 0.8.1027 – Row details in lists
- Row details of form lists: a ▸ at the start of each row folds a strip open below it, without leaving the list. Set in design
  mode → Browse list → Row details: "Hidden columns and cut text" (columns with width 0 and the full text of cells that end in …)
  and "Related list" (one of the form's sub-forms: its rows for the record, up to 10, with the number of all rows – e.g. the items
  of an order). Values as on the edit screen (option texts, lookup descriptions, formatted numbers and dates); fields hidden or
  withheld for the reader are left out, masked ones stay masked. The strip has "Open record". Keys on a row: Space folds it open
  or closed, → opens, ← closes. Not in lookups, print views or design mode; works in the phone card view.
- Design mode: switches of the panel can carry an (i) tooltip.

## 0.8.1026 – Lists by keyboard
- Lists by keyboard (form lists, lookups and the system lists): in the search field ↓ moves to the first row; on a row ↑ / ↓,
  Home / End, Page Down / Page Up (next / previous page, the new page starts on its first / last row), Enter opens (Ctrl+Enter:
  new tab), Esc back to the search field. A list is one Tab stop; the focused row is outlined. After opening a record with Enter
  and going back, the same row has the focus again.
- Help pages: the "Answer from the AI" label of Draft with AI on its own line.

## 0.8.1025 – Help pages: related screens in the AI prompt
- Help pages → Draft with AI: related screens of the chosen form are found and offered as ticks – sub-forms (ticked), the
  lists a field picks its value from, and forms opened by buttons. Ticked ones are added to the prompt with their fields and how
  they are used from the screen, so the help also explains adding rows or picking a value.
- The prompt lists fields by tab only when a form has several tabs; lookup fields say a value is picked from a list.
- Fix: the AI prompt and the translation editor showed "Array" instead of the language name (PHP warning).

## 0.8.1024 – Help pages: pictures as files
- Help pages: pictures are stored as files on the server instead of inside the page – the editor uploads pasted and chosen
  pictures (PNG, JPEG, GIF or WebP, checked by their content, up to 10 MB), pictures that still come inside a text (Markdown
  pages, AI answers, imports) become files when the page is saved. They are shown only to users who are signed in; the same
  picture is kept once; pictures no page uses any more are removed by the housekeeping after a day. An export still carries
  the pictures inside the JSON file, so it can be imported on another server.

## 0.8.1023 – Help pages for your users
- Help pages for your users: write help for the people who use your application in the browser, without code – a visual
  editor (TinyMCE library pack; pictures pasted or chosen from a file are kept inside the page) or Markdown. New tile and
  admin right Help pages (view = list, change = write). Pages have a code, a parent page and an order (the contents is a tree),
  keywords, access levels and a draft / published switch. The text is cleaned on save (no scripts, event handlers, frames,
  unsafe links).
- Opened where it is needed: in design mode (section Help) link a page to the whole form, to each tab and to a field. The
  form gets a Help button (also F1) that opens the page in a side panel next to the form; a tab with its own page opens that
  one; a field gets a (?) after its label with the first paragraph as tooltip. Links between pages (#help=<code>) open
  inside the panel, which also has Back, Edit and Open in a new tab.
- Different help per access level: a whole page only for some access levels, or parts of a page with
  [[level: codes]] … [[else]] … [[/level]] and [[not: codes]] … [[/not]]. Editors see every part framed and labelled; View as
  shows the help exactly as a user of one access level reads it. Hash variables such as #USER_FIRST_NAME# are filled in.
- Reader page Help (user menu, ?p=userhelp): contents, search over title, keywords and text, sub-pages, print. Help pages are
  in the start page search / Ctrl+K and can be a tile on user start pages (page userhelp).
- Translations of a page per installed language (users read theirs, else the page itself); Draft with AI / Translate with AI
  build a prompt (the tabs and fields of a form, or the page to translate) to paste into any AI chat; export / import of all
  pages as JSON (access levels by their code).

## 0.8.1022 – Admin role rights in own columns
- Admin role form: the rights table has its own columns – Right, Area (grey), Full access (red shield instead of the badge
  next to the name), None, View, Change. A right without a View level shows a dash. One flat list in the order of the areas;
  every column title sorts (third click = back to that order). On phones each right shows name, shield and area in one line
  with None / View / Change as buttons below.

## 0.8.1021 – Logged-in users as cards on phones
- Logged-in users on phones (below 576 px): one card per user instead of the wide table – status, login, name and badges, then
  Logged in and Last activity as label and value, and the log-out button. IP address and browser show only on the sessions of a
  user with several, unfolded under the card as compact lines with an icon to log that session out. Desktop keeps the table.

## 0.8.1020 – Department and team of forms
- Forms: two optional settings, Department and Team (design mode → form settings → Content), free text of up to 60 characters
  for grouping and filtering the forms list – no effect on access, rights or behaviour, no link to the users' department / team.
  Suggestions while typing are the values other forms already use. They are kept in the form's JSON settings (sfo_json, key
  "nunext"; nuBuilder Forte ignores it, no new columns), go through the draft like the other settings (undo / redo, publish,
  history), and an empty value removes them.
- Forms list: columns Department and Team (list view All, or add them to your own view) and filters with the values in use plus
  "– none –"; the filters appear in the default view once a form has a value. Works on MySQL / MariaDB and SQL Server.
- Form with AI: the form format accepts optional "department" and "team"; a changed form keeps its values unless the answer sets
  them. The Form cloner and the App cloner copy them with the form.

## 0.8.1019 – Compact Person card
- User form: the Person card is compact – the initials and the full name sit in the card's header, the card holds only the fields
  (full name, first and last name, e-mail, code) with less padding.

## 0.8.1018 – User form layout, Back fixes
- User form: new layout – the person's identity as a strip across the top (initials, full name, first and last name, e-mail,
  code at their natural width; the initials follow the names as you type), below it three columns: Organisation (position,
  department, team, additional 1 / 2, then the custom user fields), Login credentials, and Access & roles with Account settings.
  Two columns below 1200 px, one on phones.
- Back: a plain link to a page visited before now adds a step (Back leads to where you just were); only Back, the breadcrumb and
  the browser's Back go back along the trail. A form opened from another form keeps its breadcrumb as the way back.

## 0.8.1017 – Back goes to the page you came from
- Back goes to the page you came from, on every page: own pages, records, lists, form pages (#nuBackButton) and the phone
  header's ‹ link. nuBuilder Next notes the pages of the browser tab; searching, paging or saving on the same page does not add a
  step, and going back to a page drops the steps after it. Without a page before (new tab, bookmark) Back keeps its fixed target
  (the page above in the breadcrumb).
- User form → (i) → "Log of this user", "Changes to this user (log)" and the logged-in users open with their filter set but the
  filter fields folded; the funnel opens them (?nf=1 on any system list).

## 0.8.1016 – CI set-up step fixed
- CI (GitHub Actions, MySQL and SQL Server jobs): the database set-up step still called a check removed together with the block of
  existing nuBuilder Forte databases, so both jobs stopped right after a successful set-up. The step now checks that the database is
  ready, was set up by nuBuilder Next and needs no backup note. The unit tests now check that every nuBuilder Next method the CI
  workflow calls exists.

## 0.8.1015 – Prompt generator: Forte wiki links back
- Prompt generator: the matching nuBuilder Forte wiki pages are linked again next to nuBuilder Next's own pages (PHP, JavaScript,
  HTML, naming conventions and every topic) – most of the wiki applies to nuBuilder Next too. The instruction tells the AI that
  nuBuilder Next's function reference is right where the two differ.

## 0.8.1014 – Prompt generator links nuBuilder Next
- Prompt generator: the prompt now points to nuBuilder Next instead of nuBuilder Forte. Languages link the PHP / JavaScript
  function pages, the function reference (JSON) and the runtime source files of nuBuilder Next's repository; topics link the
  matching pages of nuBuilder Next's documentation. The default instruction names nuBuilder Next and asks the AI to use only the
  functions of its function reference; saved prompts that still hold the earlier default instruction get the new one.

## 0.8.1013 – No keyboard on the phone start page
- Start page on phones and tablets: going back to the start page (Home button, logo, title) no longer puts the cursor into the
  search field, so the on-screen keyboard no longer pops up. With mouse and keyboard the cursor still goes there.

## 0.8.1012 – Shorter README, FEATURES.md
- README.md shortened to the essentials (about 500 words instead of 2,500): what nuBuilder Next is, eight highlights,
  requirements, install in four steps, updating, compatibility and licence – table names, settings variables and other
  details stay in the documentation.
- New FEATURES.md in the repository: the full feature list, one line per feature, grouped for users, application builders,
  administrators and nuBuilder Forte users.

## 0.8.1011 – Notes
- Notes: v0.8.1010 published on GitHub (dev/release-notes.md).

## 0.8.1010 – Release gate
- Release gate (full test run: smoke, end-to-end, comparison with nuBuilder Forte, OWASP ZAP; installer test with an existing
  nuBuilder Forte database).

## 0.8.1009 – Fix: code tools after saving
- Fix: after saving a form whose page had loaded the code editor tools later (e.g. the inline code editor of code snippets), the
  reloaded page showed the error "NuCodeTools.attach is not a function". Variables that form code puts on window travel with the
  reload after a save (since 0.8.1000) – now only plain values: no library objects and no objects that hold functions.

## 0.8.1008 – Existing nuBuilder Forte databases allowed
- Existing nuBuilder Forte databases are no longer blocked: the installer accepts a database with nuBuilder Forte's tables. Its
  content step asks to confirm a backup of the database and the files first (e.g. phpMyAdmin → Export, Adminer, mysqldump or
  SQL Server Management Studio) and shows the integrity check as before; nothing is imported, nuBuilder Next only adds its own tables.
- nuconfig.php written by hand for a nuBuilder Forte database that nuBuilder Next has not set up yet: the sign-in page shows the
  same backup note until the globeadmin's first sign-in adds the own tables (anonymous requests still change nothing). The notice
  page "existing nuBuilder Forte database" and the start page / Security check warning of older installations are gone.
- Fix: the installer stopped with a time-out at the database step (since the Back button setting for phones: the page head read
  nuconfig.php before it existed and the error page called itself again).
- Docs: installation, migration, start page, Reset database, tutorial and README updated.

## 0.8.1007 – UI review suggestions
- UI review, suggestions done: the system lists (users, forms, procedures, reports, log …) get the compact phone header of the form
  pages – ← Back as a small link above, the title on the left, the buttons as plain icons on its right; the breadcrumb above is left
  out on phones (Back leads to the same page). The shared setting Back Button on Phones applies here too.
- Menus that open near the bottom of the window flip upwards once their content has loaded (hash variables menu, every dropdown).
- The error page of reports (report missing, no right …) follows dark mode, fits phones and has a "Back to home" link.
- Shared settings show their titles in the user's language (all eleven languages); a title changed in nuBuilder Forte is shown as
  it is, the search of the settings centre also finds the English title.
- Tooltips that only repeated the visible text of a link or label are dropped (nuDropEchoTitles in assets/js/nuapp.js).
- Server paths in tooltips (library packs, PHPMailer on the e-mail page) are shown relative to the installation (nu_short_path()).
- Texts that still pointed to "Admin tools → …" now name the place in the Settings centre or System status; the Security check
  text on admin-equivalent rights says "forms" instead of "form builder". Seven language keys nothing used any more were removed.
- Docs: phones (list header), shared settings (translated titles). Tests: run.php (nu_short_path, setting titles), e2e ui_suggestions.

## 0.8.1006 – Docs: designer tools on phones
- Help (forms: keyboard shortcuts and the options menu): on phones Design, its entries, form info and the layout switch are at the top of
  the ⋮ menu.

## 0.8.1005 – UI review: dark rows, menus, tooltips
- UI review of every page (light, dark, phone width): no page wider than a phone screen and no menu outside it were found; fixed:
  - dark mode: highlighted table rows (e.g. the primary key row of Inspect record) kept their light yellow / grey background with
    light text – they now use a dark tint;
  - Formats list: the "used by" menu of a much-used format scrolls inside the menu instead of running far below the screen;
  - tooltips and texts brought up to date in all languages: custom user fields are a card on the tab General of the user form (not
    a tab), the draft preview leads back to design mode, the dashboard placement hint and the Security setting "Form drafts" name
    design mode instead of the form builder.

## 0.8.1004 – Texts: design mode instead of the builder
- Texts that still named the old form builder now name design mode, in all languages: the note under "Create draft" of Form with AI
  (new form and change), the message when the published form was changed meanwhile, and the hints of the procedures page about
  form events (edited in the design mode of the form, Code).

## 0.8.1003 – Compact form header on phones
- Phones (the owner picked mockup B): form pages get one compact header below 576 px – a link "‹ <previous page>" (replaces the
  breadcrumb and the Back button) and the page title with the buttons as plain icons on its right (lists: table / cards, Export, ⋮;
  records: Save, Clone, New, Delete, ⋮); an edited Save keeps its red frame. Add of a list sits as a blue button next to the search
  field (hidden when form code hides Add). Wider screens are not changed.
- The shared setting Back Button on Phones applies to that "‹" link on form pages: icon = only the chevron, hidden = no link.

## 0.8.1002 – Back button on phones
- Back button on phones: new shared setting Back Button on Phones (Settings → Shared settings, category Form; nuBuilder Next's own row
  nuPhoneBackButton, which nuBuilder Forte shows and ignores) – text (icon and text, the default), icon (icon only, the text stays as
  tooltip and accessible name) or hidden. Applies below 576 px to the Back buttons of form pages and nuBuilder Next's own pages; wider
  screens are not changed. Without $nuConfigSettingsFromDB it is read from nuUXOptions['nuPhoneBackButton'] in nuconfig.php. The row is
  added by a database step for existing installations.

## 0.8.1001 – Designer tools in the ⋮ menu on phones
- Phones (the owner picked mockup C): below 576 px the form toolbar keeps only the buttons every user needs – Design, its entries
  Edit browse SQL… / Edit columns…, the (i) form info and the layout switch (Absolute · Auto · Grid) move to the top of the ⋮ menu
  (the form info opens as a dialogue there); the toolbar of a record fits in one row again.
- Phones: New on a record shows only its icon, like Add on lists (the text is the tooltip and the accessible name).

## 0.8.1000 – Third Forte database compared
- Found by comparing a third nuBuilder Forte database with nuBuilder Next, form by form:
- A sub-form whose query fails (a foreign key column the sub-form's table does not have, a sub-form form without a table) no longer
  stops the whole form with an error page: as in nuBuilder Forte the form opens and the sub-form shows only its blank row; the error
  goes to Debug results.
- A browse list whose SQL fails shows its column titles and no rows, as in nuBuilder Forte (the error goes to Debug results); the
  globeadmin still sees the database's message above the list.
- Multiple selects carry the blank item as in nuBuilder Forte, so form code that turns one into a single list box finds nothing chosen
  (before, the first option was chosen).
- nuPortraitScreen() (nuBuilder Forte) works: the edit form shows its objects in one column at any width – the phone layout, capped at
  720 px on wide screens.
- nuUserName() returns the user's name (the field Name of the user form) and an empty text for the globeadmin, as in nuBuilder Forte
  (it returned the login name / "globeadmin"); nuSERVERRESPONSE.user_name likewise.
- Variables that form code put on window while the record was edited (plain values: text, numbers, yes / no, small lists and objects)
  are still there after a save reloads the page, as in nuBuilder Forte's one-page app – for example the field nuAfterSave should focus.
- TinyMCE is loaded on form pages whose code starts it itself (tinymce.init on a textarea), as nuBuilder Forte loads it on every form
  page.

## 0.8.999 – SQL check in the code editors
- Code editors: SQL is now checked too – by the database itself, without running it. Syntax errors (with their line), unknown
  tables and columns are marked in the gutter like JavaScript and PHP problems, in the browse SQL pane, design mode and every other
  SQL field. Hash variables and #TABLE_ID# do not count as errors; option lists are not checked. Only for users who may design forms.

## 0.8.998 – Search row spacing
- Start page: the User Home button is no longer part of the search field – search field, User Home and Customise now stand apart
  with the same gap.

## 0.8.997 – Phone title switch
- Branding: "Show the title on phones" – its own switch for the phone title, independent of the switch for larger screens; the
  phone fields now sit together below the title.

## 0.8.996 – Title on phones
- Branding: "Title on phones" – a separate (e.g. shorter) title for the top bar on screens narrower than 576 px; left empty, phones
  show no title, so the bar keeps its room for the buttons.

## 0.8.995 – Start page rows without a jump
- Start page: the row Recently used is drawn with the page instead of appearing a moment later (it jumped open on every reload), and
  a folded row Favourites / Recently used is folded from the first moment.

## 0.8.994 – Add as icon on phones
- Phones: the "+ Add" button of form lists and system lists shows only its icon (the text stays as tooltip and for screen readers);
  the buttons after it move up into the first row.

## 0.8.993 – No table flash on phones
- Phones: lists of forms show their rows as cards from the first moment – the table no longer flashes up for a fraction of a second
  while the page loads (unless the table was chosen for that form).

## 0.8.992 – Cards or table in form lists
- Phones: lists of forms get the ▦ / ☰ button of the system lists – rows as cards or as a table (scrolling sideways); the choice is
  kept per form on the device.

## 0.8.991 – Context file in the prompt generator
- Prompt generator: "Download context" as in Form with AI – a file to attach to the AI chat with the prompt: the PHP and JavaScript
  functions, hash variables and guide of this installation, the forms by code and the structure of the chosen tables (no data); a zip
  and the full reference in the ▾ menu.

## 0.8.990 – Phone top bar
- Phones: when the top bar has no logo, the theme and language buttons move from the bar to the top of the user menu (theme buttons,
  language and own theme as lists). The bar now fits on a phone also with an environment label; wider screens are unchanged.

## 0.8.989 – Disabled selects, display objects
- Fix: a select that form code disables with nuDisable() was sent as empty when saving – a required one stopped the save with
  "… must not be empty", and its hash variable was empty in Before Save / After Save. The value is sent again (a mistake of 0.8.984).
- Display objects refreshed with nuRefreshDisplayObject() count as a change and are saved into the column of the same name, as in
  nuBuilder Forte (before, the value was only shown).
- Found by comparing another nuBuilder Forte database with nuBuilder Next.

## 0.8.988 – Wide forms
- Record forms with a fixed layout that are wider than the window: the page margins around the form are taken away while the form
  would need a sideways scroll, so a form that fits nuBuilder Forte's window fits in nuBuilder Next too.

## 0.8.987 – Print of wide forms
- Printing a record form that is wider than the paper (browser print or nuPrintEditForm()) no longer cuts off its right part: the form
  area is no scroll box in print, so the browser shrinks the whole form to the page as in nuBuilder Forte. Found by comparing another
  nuBuilder Forte database with nuBuilder Next.

## 0.8.986 – Notes
- Development notes: two open decisions recorded (spacing of the start page search row, the list SQL in browse_sql).

## 0.8.985 – Help: screenshots and a report from a procedure
- Help, "Your first application": eight screenshots of the steps (list, New form wizard, design mode, a lookup, a sub-form, the
  report designer, an access level's form rights, a user's start page), taken from the sample application.
- Help, "Reports": a worked report from a procedure – the procedure builds #TABLE_ID# in two steps, reads the criteria with
  nuHash(), and the report prints the table.

## 0.8.984 – nuHash() as in nuBuilder Forte
- nuHash() in PHP holds what nuBuilder Forte's holds (compared in Before Browse, Before Edit and a hidden procedure on several forms):
  the fields of the record as text (an empty column is ''), Forte's page state keys (title, search, page_number, sort,
  sort_direction, rows, row_height, iframe, lookup_id, form_code, browse_columns … – in a procedure the open page's values),
  #USER_A11Y#, and in a procedure started from an edit form nuFORMdata with the form and its sub-forms, so nuGetNuDataValue()
  works there too.
- nuFORM.data() / nuFORMdata as in Forte: the main form as 'nuBuilder4EditForm' with ID and nuDelete first, checkboxes as 0 / 1,
  an edited mark for every field.
- Fixed: the values of an edit form sent to the server contained the column titles of its sub-forms as empty fields.
- Fixed: a select whose chosen option is disabled (the "English" placeholder that nuSelectAddEnglishOption adds to an empty
  language select) sent that option's value – saving the user stored the language "1". It now sends '' as in Forte.
- Documentation from an older nuBuilder Forte user guide: Forte's double-click shortcuts and report line in "If you know
  nuBuilder Forte", the report footer's place, an empty user language in Forte.

## 0.8.983 – Load handlers of form code as in nuBuilder Forte
- Form code that waits for the page to load (document DOMContentLoaded / readystatechange, window load, window.onload =) no longer
  runs, as in nuBuilder Forte, where form code runs after the page has loaded. The browser console names each dropped handler;
  $(function () {…}) and nuOnLoad run as before. Setup → Header is not affected.
- Compatibility check: new point G11 lists the forms whose code waits for the page to load, so the code can be moved into nuOnLoad().

## 0.8.982 – nuRunQuery errors as in nuBuilder Forte
- nuRunQuery() handles a database error as nuBuilder Forte does: the error goes to the Debug results (message, SQL and the code that
  ran it), the query returns -1, nuGetLastError() describes it (user, message, sql, trace) and the procedure or hook goes on – before,
  the code stopped with an error. nuRunQueryNoDebug() writes no Debug result. Refusals of demo mode still stop the code.

## 0.8.981 – nuCurrentProperties as in nuBuilder Forte
- nuCurrentProperties() and nuFORM.getCurrent() now return the same keys and value types as nuBuilder Forte (compared on the users
  list and a user record in both): form_group, title, rows / row_height (20 / 18 when the form has none), redirect_form_id,
  redirect_other_form_id, browse_target, browse_title_multiline, browse_autoresize_columns, mobile_view, data_mode, column_widths,
  browse_table_id, session_id, lookup_id, run_code / run_description, sort, sort_direction, nosearch_columns, object_id, forms,
  subforms, iframe, refreshed, username, password; browse_columns as stored (title, display, align, width, order, format, id); in an
  edit form the list keys are 0 or [] and tab_start holds the selected tab as text, as in Forte.
- nuFORM.getProperty / setProperty work on every one of these keys; a value set there wins in nuCurrentProperties().

## 0.8.980 – Notes
- Development notes: v0.8.979 is published on GitHub.

## 0.8.979 – Release gate
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, OWASP ZAP).
- Documentation brought up to date for 0.8.964–0.8.978 (the comparison of another nuBuilder Forte database with nuBuilder Next):
  differences table (JavaScript variables of form code, `DOMContentLoaded` handlers, SQL errors in `nuRunQuery`), hash variables of
  the opening form, multiple selects, the list of ported functions, the tutorial's nuBuilder Forte track, TODO.

## 0.8.978 – Formatting tags, select values and data-nu-form as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a feedback form and a number management form with a
  history sub-form):
- Labels of objects close every unclosed formatting tag inside the object (`<s>`, `<strike>`, `<code>`, `<tt>`, `<nobr>`, `<mark>`,
  `<del>`, `<ins>` besides the ones already handled) – a word object's label with a typo like `<s/mall>` opened a strike-through
  that the browser carried on over every field after it.
- A select whose stored value is not one of its options shows nothing chosen, as in Forte (before: an extra option with the raw
  value). The value stays in the database unless the field is edited.
- Fields carry Forte's `data-nu-form` attribute: '' on the main form, the sub-form's id in its rows (also rows added later) – form
  code that builds a row prefix from it (`el.attr('data-nu-form') + row number`) read "undefined".

## 0.8.977 – List boxes and the hash of empty fields as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a request form that shows its fields by the chosen
  request and sends an e-mail After Save):
- A multiple select is the browser's list box unless "Select2" is on, as in Forte (before: every multiple select was a searchable
  Tom Select dropdown). Form code that changes it like a native select (`removeAttr('multiple')`, `size`) works again – the list
  was 1 px wide.
- Fields of a new record left empty are hash variables with an empty value in Before / After Save, as in Forte – they are still
  not written. An e-mail subject built with `nuReplaceHashVariables('… #field#')` kept the `#field#` text.
- `nuReplaceHashVariables()` trims the text, as Forte's.

## 0.8.976 – Hash of the opening form, lookups and nulog as in Forte
- User form: a new user (no id yet) showed the PHP warnings "Undefined array key nu_pwr_link" / "Trying to access array offset on
  null" in the password reset box – the empty id matched the missing one-time link.
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a yearly balance form with a sub-form and Next /
  Previous buttons):
- A form opened from an edit form (`nuForm`, run buttons, framed run objects) gets that record's fields as hash variables, below its
  own values – nuBuilder Forte's `nuHashFromEditForm`. Display SQL of a new record such as `… WHERE year = #year# + 1` now finds the
  same row as in Forte. Opened from a list nothing is passed on. Source "opening form" in the hash viewer.
- A lookup whose stored id is not in the lookup's list (its Before Browse leaves it out) is empty, the id too, as in Forte – form code
  that reads the id (`nuSubformObject`) got a value Forte never shows. Nothing is saved unless the field is edited.
- `<table>_nulog`: "edited" is written only when a field of the record itself is saved – a save that only changed sub-form rows
  leaves the main record's log as it was, as in Forte.

## 0.8.975 – Form code helpers and launch forms as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a launch form that builds input fields from a text
  template):
- Layout helpers of Forte's form code: `nuGetWordWidth`, `nuCreateElementWithId`, `nuSetObjectBounds`, `nuTotalWidth`,
  `nuTotalHeight`, `nuRoundNearest` (before: "not defined" – the form's code stopped half way and the fields were never built).
  `nuGetWordWidth` measures in the font of the form's labels.
- `$(…).clone()` of a field of the fixed layout keeps the size the field shows (px instead of the wrapper's 100 %) and the look of
  the fixed layout (class `nuAbsClone`) – fields cloned by form code next to `#nuRECORD` were page-wide and tall.
- `nuSetPlaceholder(id)` without a text uses the field's format (dd.mm.yyyy, 1000.00), as Forte; a field without a format still
  gets its label.
- `$(…).val()` of a checkbox field is "on", as in Forte (the field has no value attribute any more; the saved value still comes from
  the tick).
- Leaving a launch form after an edit (`nuGetBreadcrumb()`, links, reload) does not ask any more – a launch form is never saved, as
  in Forte.

## 0.8.974 – Framed forms and list details as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a form with an embedded list as preview):
- Framed forms (run objects shown as iframe) get the properties the form's code set while loading (`nuSetProperty` before the frame
  loads), as in Forte – a preview list whose SQL needs such a property showed no rows.
- The run filter of a run object / `nuForm(…, filter)` is found in the primary key and in hidden columns (width 0), as Forte's
  search over all columns; the user's own search still skips hidden columns.
- List column titles no longer carry `data-nu-column` (only the cells do, as in Forte) – form code that rewrites every
  `[data-nu-column=0]` element turned the title into broken markup.
- Form pages have Forte's body id `#nubody`; the list footer has Forte's id `#nuBrowseFooter`; `nuFORM.getCurrent()` carries
  `pages` and `page_number`.
- Form code that hides `#nuActionHolder` (or `#nuSearchField`) at load hides the list's search row too, as in Forte where the search
  sits in the action holder; the action holder can be hidden with `$(…).hide()` (no `d-flex !important` any more). In framed forms the
  title is `#nuBreadcrumbHolder`, so hiding it works there too.
- The row height of a list (`sfo_browse_row_height`) cuts longer cell content, as in Forte (before, rows grew; not in the phone cards).
- Methods the form's code adds to built-in prototypes (`Date.prototype.x = function …`) further down are defined before the code
  above them calls them – in Forte the page keeps them from the list, here each record is a new page.
- Fixed layout as in Forte: HTML objects and framed run objects show their label, an editor (TinyMCE) does not; text fields
  narrower than 80 px use Forte's narrow side padding (a time "05:00" in 47 px was cut); a button label cut by less than a pixel
  now takes the tighter padding.
- TinyMCE of forms shows the File menu by default, as in Forte.

## 0.8.973 – Run buttons with their own onclick
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a button on User Home):
- A run button with an onclick event of its own runs both, as nuBuilder Forte: first the run (open the form, report or procedure),
  then the event. Before, the event replaced the run – a button whose event shows a loading spinner (`nuButtonLoading`) only spun
  and never opened its form.
- `nuFORM.getCurrent()` carries the list properties (`browse_columns`, `browse_rows` …), as Forte's breadcrumb – form code that looks
  up column numbers by title failed.
- `nuFORM.getCurrent().browse_sql` lists the hash variables of the list's SQL that had no value (Forte sends the SQL with the values
  filled in; nuBuilder Next does not send the SQL itself) – form code that reloads the list while a property is still missing works.

## 0.8.972 – Auto layout of fixed-layout forms
- Found by comparing another nuBuilder Forte database with nuBuilder Next (the portal form in the Auto layout):
- Auto and Grid layouts: a tiny HTML object (at most 30 × 30 px – it holds styles or code, or a decoration drawn for the fixed
  layout, such as a background grid behind the buttons) takes no room any more. Its content had pushed every button below it far
  down the page; its styles and scripts still apply.
- Run buttons keep their own height in these layouts (they were at least 60 px high), and a row without field labels leaves no
  space for one above its buttons.

## 0.8.971 – Portal forms as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (a portal form and the forms its buttons open):
- The header style of the form pages comes before the form, as in nuBuilder Forte – a `<style>` element of an HTML object now wins
  over it (a grid of boxes had the column layout of the shared style instead of its own).
- An unclosed tag in a label (`<big>` without its end tag) stays inside that label – it enlarged every later title of the form.
  Applies to words, buttons, field labels and sub-form column titles.
- Word objects are bold and 13 px in the fixed layout, as in Forte.
- A form button tall enough for two lines wraps its label instead of cutting it with ….
- `nuCurrentProperties().filter` (and `nuFORM.getCurrent().filter`) returns the run filter the form was opened with – form code
  that names the list after it showed the wrong title.
- The selected tab carries the class `nuTabSelected`, as in Forte – form code that reads `$('.nuTabSelected')[0].id` (a vertical
  tab menu) failed.
- The blank row of a sub-form has its delete box ticked until the row is edited, as in Forte.
- A Display object whose SQL or procedure fails stays empty, as in Forte; the error goes to the Debug results (the error text in the
  value made form code enable buttons that check for a value).
- A lookup whose record is not found shows an empty code (it showed the stored id).

## 0.8.970 – HTML object controls as in Forte
- Found by comparing another nuBuilder Forte database with nuBuilder Next (next form):
- Controls that form code puts into an HTML object (filter selects, a date field) no longer mark the record as edited – a filter
  that reloads the form asked about unsaved changes and stopped, as nuBuilder Forte never does; they also no longer get the first
  focus when the form opens.
- An element with the class `row` inside an HTML object that holds no Bootstrap columns is no Bootstrap grid any more – nuBuilder
  Forte loads no Bootstrap on form pages, so buttons in such a "row" stood one below the other at full width. Rows with `col…`
  children keep the grid.

## 0.8.969 – Sixth form of the second Forte database
- Found by comparing another nuBuilder Forte database with nuBuilder Next (next form):
- Browser tab title as nuBuilder Forte when the shared settings nuShowBrowserTabTitle / nuBrowserTabTitlePrefix are set (read with
  `$nuConfigSettingsFromDB = true`, as Forte): "<prefix> - <form or record title>", also after `nuSetTitle()`; prefix only when the title
  is switched off. Without those settings the title stays as before.

## 0.8.968 – Fifth form of the second Forte database
- Found by comparing another nuBuilder Forte database with nuBuilder Next (next form):
- Run buttons carry nuBuilder Forte's onclick (`nuForm(…)`, `nuPopup(…)`, `nuRunReport(…)`, `nuRunPHP(…)`) – form code that reads or
  rewrites it works, e.g. replaces a `#name#` in the record id with a value it found (a button to the matching record did nothing:
  "Cannot read properties of null"). The leave question for unsaved changes stays (`nuRunButton()`); a run object with an onclick
  event of its own keeps it as before.
- Selects that form code adds to the action bar without a class get the size and border of the bar's controls (Forte styles every
  select).

## 0.8.967 – Fourth form of the second Forte database
- Found by comparing another nuBuilder Forte database with nuBuilder Next (next form and the form its button opens):
- Controls carry nuBuilder Forte's classes: `input_<input type>` (e.g. `input_nuNumber`, `input_text`, `input_checkbox`), Calc
  `input_text`, Display `input_`, and `nuReadonly` on read-only fields – form code that selects `$('.input_nuNumber')` works (a
  switch between hours and days did nothing before).
- An object's alignment applies where nuBuilder Forte applies it (inputs, Display, Calc, Word, Run) – an HTML object with "center" kept
  its text left in Forte but was centred.
- List titles: the title text has Forte's id `nusort_<column>` (code that styles a title, e.g. bold).
- A negative number that rounds to zero keeps its minus ("-0.0"), as nuBuilder Forte shows it; brackets (saved formats) still drop it.
- `nuAlign()` / `nuAlignmentStyle()` (l / r / c → CSS) as in Forte.
- Run button "Popup": the dialog shows the opened form's title, and a list is as wide as its columns (at most the window), as in Forte;
  a form in a dialog of a wide window keeps the desktop layout (a narrow dialog showed the list as phone cards).
- `nuCurrentProperties().browse_rows[i][0]` keeps the primary key's type (a number stays a number).

## 0.8.966 – Another form of the second Forte database
- Found by comparing another nuBuilder Forte database with nuBuilder Next (next form):
- Lists keep the stored column widths unless the columns are to be fitted, as in nuBuilder Forte: the form's "Fit columns" = 1, or
  empty and the shared setting nuAutosizeBrowseColumns on (its default). Otherwise the list is as wide as its columns and scrolls
  sideways (before, the columns were always squeezed into the window and values were cut). A stored width is the content's width –
  the cell padding comes on top, as in Forte.
- HTML objects: sizes as in the browser (`box-sizing: content-box`, nuBuilder Forte loads no global border-box) – a box with height and
  padding written for Forte is as tall as there (its fields no longer stand out below the frame).
- Images of form code with a path relative to nuBuilder Forte's folder (e.g. `custom/graphics/x.png` in list cells) load from Forte's
  folder when nuBuilder Next's folder does not have them.
- `nuCopyToClipboard()` with a field (jQuery object or element) copies its value, as in Forte (copied "[object Object]" before).
- `nuSERVERRESPONSE.home_id` (code that writes the address with `&h=` – it said "undefined").
- Buttons of the fixed layout use the tighter side padding when their label does not fit (a "Copy" button in 50 px showed "Co…").

## 0.8.965 – Second Forte database compared
- Found by comparing another nuBuilder Forte database with nuBuilder Next, form by form:
- `nuHasNotBeenEdited()` / `nuSetSaved()` only reset the record's edited state (Save button, leave question), as in nuBuilder Forte –
  the fields keep their edit marks. Values a form's code set while loading (e.g. the first row of a new record's sub-form, then
  `nuHasNotBeenEdited()`) were not saved before.
- nuBuilder Forte's record log `<table>_nulog` gets "viewed" (user, time) each time a record is opened.
- PHP hash of form events: `#user_id#`, `#session_id#` and `#redirect_form_id#` (lower case) as nuBuilder Forte sends them with every
  request (e.g. `nuHash()['user_id']` in After Save code).
- List cells are drawn as in nuBuilder Forte: `div#nucell_<row>_<column>.nuCell` (with data-nu-row / -column / -primary-key) inside the
  table cell – form code that selects `div[id^='nucell_…']` (e.g. colouring rows) works.
- `nuCurrentProperties().browse_rows` holds the values as the browse SQL returned them, not the formatted text of the cells.
- `nuAddJavascript()` of Before Edit / Before Browse and the form's JavaScript run in one script, as in nuBuilder Forte – the added code
  may call a function the form's JavaScript declares (it ran first and alone before: "… is not defined").
- Relative `src` / `href` of `<script>` / `<link>` tags in the Setup header (e.g. `libs/x.js`) that only exist in nuBuilder Forte's
  folder are linked there (they gave 404 in nuBuilder Next's subfolder).
- Grid sub-forms: a cell's id is nuBuilder Forte's row holder `<prefix>nuRECORD` (was `<prefix><field>_nucell` – selectors like
  `[id^="<sub-form>"][id*="<field>"]` also caught the cell); `nuAddRow()` works as in nuBuilder Forte (the blank row becomes a row, a new
  blank row follows, the focus goes there – before, a second blank row was added); `nuSubformToClipboard()` includes the nuDelete column.
- Fixed layout: a label's top / left set by form code are form coordinates as in nuBuilder Forte (e.g. a label moved above its field);
  before, setting a label's top moved the field too. The canvas grows with HTML objects whose content the code fills later (it was cut
  at the stored height); a table caption in an HTML object stays above its table.
- Look in nuBuilder Forte's sizes: list cells and titles with less side padding (fewer values cut with …, titles break between words
  only), grid sub-form controls keep their object's width (cell padding added to the column) with smaller side padding, narrow number
  fields show their value.

## 0.8.964 – Notes
- Development notes: v0.8.963 is published on GitHub.

## 0.8.963 – Release gate
- Release gate (full test run: smoke, all end-to-end tests, the compatibility suite with nuBuilder Forte – now including every
  Forte system form opened as a form – and the OWASP ZAP scan).
- Documentation, README, tutorial and TODO brought up to date for 0.8.953–0.8.962.

## 0.8.962 – Framed forms load after the page
- Run objects that show a form in a frame: the frame loads once the page's own functions are ready – a framed form whose code
  calls parent.nuSetValue() while loading (nuBuilder Forte's Files form sets its tab title this way) could run before them.
- Compatibility suite: the system-forms pass saves each record in nuBuilder Forte first and accepts what Forte's own form code
  changes on a save the same way (Forte's Objects form clears the input format of an object that is not an input).

## 0.8.961 – AI context file
- Form with AI and design mode's Ask AI: *Download context* next to *Copy prompt* gives a file to attach to the AI chat together
  with the prompt, so the AI knows this installation instead of guessing: the request format, the chosen tables (structure only),
  the forms, three complete example forms (the sample application's customers and orders forms), the hash variables, the guide
  pages on form events, object types and validation, and the PHP and JavaScript functions nuBuilder Next has.
- One Markdown file (nunext-context-form-<version>.md, …-form-<form code>-… when changing a form, …-app-… for a small app) that
  every AI chat reads; the ▾ menu also offers a zip with one file per section and a switch for the full function reference
  (parameters, results and examples of every function, more guide pages). The prompt asks the AI to read the file first.
- The file holds no data of your tables, no settings and no passwords; downloads are logged.

## 0.8.960 – Forte system forms as forms
- nuBuilder Forte's own system forms (Users, Forms, Objects, Files, Procedures …) opened as forms in nuBuilder Next – a test pass of the
  compatibility suite now does this for every one of them (list, record, save without a change, Forte opens the record afterwards),
  so regressions of the form runtime are caught on every gate. Fixes it found:
- A save was refused when a form had input buttons with a validation ("… must not be empty"): buttons hold no value and are never
  validated, as in nuBuilder Forte (Forte's Forms form).
- nuBeforeSave() without a return value stopped the save; only a returned false stops it now, as in nuBuilder Forte (Forte's Objects form).
- JavaScript helpers of nuBuilder Forte's nucommon.js: String.prototype.containsAny(array), window.nuImages, and nuSearchableMultiPopup()
  on a filter object of nuAddBrowseFilter; nuCurrentProperties() of a list carries browse_columns, browse_rows and browse_filtered_rows.
- The label of a sub-form stands left of it (at its top), as in nuBuilder Forte – it was drawn above the sub-form.
- Narrow buttons (50–60 px, "+27", "100") keep their label: less side padding before the label is cut.
- Form code that writes into div[data-nu-tab-id=…] (the tab in nuBuilder Forte) emptied the tab's pane – the pane now carries
  data-nu-pane-tab (Forte's Procedures form lost its Access Levels tab content).

## 0.8.959 – Responsive containers
- Responsive forms with containers (design mode, auto and grid layouts): a content box gets an Arrangement – one under the other, side by side (wrapping onto the next line, a column on phones) or a grid with a number of columns per screen size (desktop, tablet, phone) – plus gap, alignment and spread. Every object in such a box has a Width in the box: automatic, fixed (px), fit content or fill the rest (shared by a share number, between a minimum and a maximum), and in a grid box a column span. Boxes can be nested. Hide on phone / tablet / desktop for any object. Several selected objects (Ctrl+click, now in every layout) → "Put in a new box". The settings live in the objects' JSON; nuBuilder Forte ignores them and keeps the positions.

## 0.8.958 – Forte announcements: points 1-7
- nuBuilder Forte's forum announcements checked against nuBuilder Next; points 1–7 of the review built:
  - An attribute value=… in an object's Attributes is the default of a new record only (as nuBuilder Forte); a stored record now always shows its own value.
  - Selects with a Select procedure get their options from the procedure's $result (rows [value, text], plain values or a list text); nuRefreshSelectObject runs it again.
  - nuOnProcessObjects() in Before Edit and nuOnProcessBrowseRows() in Before Browse work as in nuBuilder Forte: the function's body changes the objects ($f->objects – label, value, position, access …) or the rows of the list page ($f->browse_rows) before they are drawn.
  - Selects with the validation No Blanks, No Duplicates or both have no empty item; with nothing chosen no option is selected (as nuBuilder Forte 4.9.2).
  - Two-step login: $nuConfig2FASafeIPAddresses skips the second factor from safe addresses (addresses, networks, * for whole parts) for the globeadmin and for users.
  - Print view of a form's list: Ctrl+Shift+C copies, Ctrl+Shift+D downloads the CSV, Ctrl+Shift+O opens the CSV options; form code chooses the columns and options with nuPrintIncludeColumns(), nuPrintExcludeColumns(), nuPrintIncludeHiddenColumns(), nuPrintUseBrowseFormats() and nuPrintCSVExportOptions() (autoDownload, autoClose) – the CSV and Excel export follow.
  - Display objects show every column of the first row of their SQL, one per line (a text area when there are several lines).

## 0.8.957 – Forte demo database tested side by side
- A second nuBuilder Forte database (the demo application) tested side by side with nuBuilder Forte – browse, edit, save without change of every form, the metadata editors and every button of the object demo form. Fixed in nuBuilder Next:
  - Forms with a column named only by digits (for example "1") no longer end in an error.
  - HTML objects: elements an object leaves open (an iframe without its end tag, an open div or comment) are closed at the end of the object, so they no longer swallow the objects after it.
  - Form code that reads nuSERVERRESPONSE.objects[i].js (an object's events), nuFORM.getProperty('tab_start') and the other breadcrumb keys, or the id / primary key of a grid sub-form cell (event.target.parentNode) works as in nuBuilder Forte.
  - The Google Charts loader is added to form pages when $nuConfigIncludeGoogleCharts is on or the form's code uses google.charts; iframes of HTML objects are allowed by the page's security policy.
  - Lookups read the description of a stored value with the FROM part of the lookup form's SQL only, and a typed code without an exact match finds codes or descriptions that contain it – as nuBuilder Forte.
  - Saving an access level, an SQL builder query or a report without a change leaves nuBuilder Forte's stored values as they were (2FA switch, query graphic, report focus / HTML flag).

## 0.8.956 – Forte database side by side
- Tested on a nuBuilder Forte 4.9.1 database side by side with nuBuilder Forte (dev/tests/compat.js); fixed what differed:
  - Lookups: the lookup form's Before Browse runs before code and description are read (as Forte's nuGetLookupValues) –
    lookups into lists built with #TABLE_ID# (e.g. Forte's own File form) showed the record id.
  - The database session gets the application time zone's offset (MySQL / MariaDB, as Forte's nuClientTimeZone), so NOW()
    and FROM_UNIXTIME() in SQL give the same times.
  - Lists whose browse SQL has no ORDER BY keep the table's own order on MySQL (as Forte; SQL Server still sorts by the key).
  - Save without a change on access levels, procedures and SQL queries keeps nuBuilder Forte's NULL columns and spaces
    around codes.
  - nuSubformObject(): new rows have the ID -1 and sub-forms that allow adding send the blank row last (PHP and JavaScript),
    as Forte.
- dev/tests/compat.js ignores Forte's hidden blank row of sub-forms without Add.

## 0.8.955 – Recently used: add to favourites
- Start page: the right-click / long-press menu of a chip in Recently used offers Add to favourites (or Remove from
  favourites) when the entry is a tile of the start page.

## 0.8.954 – Notes
- Notes: v0.8.952 published on GitHub.

## 0.8.953 – Data & logs: narrower Keep field
- Settings → Data & logs: the audit trail's Keep select is at most 170 px wide.

## 0.8.952 – Release gate
- Release gate (TODO: please verify the functions aligned with Forte; tutorial: link to the remaining differences)

## 0.8.951 – Form code as in nuBuilder Forte (review)
- Form code now behaves as in nuBuilder Forte 4.9 in 20 more places (review of every function both products share):
  - nuSetValue on a lookup looks up the record (code and description follow), on a WYSIWYG field it fills the
    editor, on a button or label it changes the text (a label keeps its markers); nuSetValue(…, false) no longer
    marks the field as edited; nuGetValue reads buttons, labels and editors the same way.
  - nuMessage closes by itself after a timeout (nuMessage(text, 3000) or nuMessage(title, lines, 3000, callback))
    and takes a first <h1>…<h5> line as its title.
  - nuSubformEnable(sf, field, false) disables; without a field nuSubformDisable / Enable also lock the delete boxes.
  - nuShowTabById(id, false) hides the tab; nuDisableAllObjects / nuEnableAllObjects take (excludeTypes, excludeIds).
  - nuRunPHP(code, iFrame, runBeforeSave): output into an iframe, nuBeforeSave() first.
  - nuAddActionButton: built-in ids (Save, SaveClose, Delete, Clone, Add, Print, Back, Run …) get label, action and
    icon by themselves; new arguments icon and insertAfterElement.
  - nuSelectRemoveEmpty() without an id works on every select (no change event); nuHasBeenSaved() counts the saves
    (-1 / 0 / 1 / 2 …); nuSelectedTabNumber() returns text; nuSetToolTip translates, shows on hover and takes
    labelHover or an options object; optional arguments of nuPad2/3/4, nuAttachFontAwesome, nuMainForm,
    nuSubformHideColumns.
  - PHP: nuCreateTableFromSelect no longer drops an existing table and takes $temporary; nuHasProperty returns the
    value; nuEncodeQueryRowResults always returns rows as lists; nuRunQuery runs leading # lines as commands;
    nuProcedure finds a procedure by code or id; nuGetProperty takes an array to read from.
- Help → Differences to nuBuilder Forte lists the differences that stay (nuSetTitle on lists, nuDisplayError's
  return value, system variables in nuSetProperty, nuUserLanguage for the globeadmin, hash cookies, nuForm's SQL
  argument); function reference updated.

## 0.8.950 – nuTinyMCEOnChangeHandler, nuHasBeenEdited as in Forte
- Forms with their own TinyMCE set-up copied from nuBuilder Forte: `nuTinyMCEOnChangeHandler(editor)` now exists – it copies the
  editor's text into its field and marks the record as edited, so the editor (and its toolbar) starts and changes are saved.
- `nuHasBeenEdited()` now does what it does in nuBuilder Forte: it marks the record as edited (Save turns red, leaving asks first).
  Before, it only told whether the record had been changed – use `nuIsSaved()` for that.

## 0.8.949 – Notes
- Notes only: v0.8.948 published on GitHub (release notes template updated).

## 0.8.948 – Release gate
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte, OWASP ZAP); README, tutorial and
  TODO brought up to date for 0.8.936–0.8.947.

## 0.8.947 – Resizable browse SQL pane
- Browse SQL pane: its left edge is a splitter – drag it to make the pane wider or narrower (arrow keys too, double-click = default
  width); the list makes room and the browser remembers the width.

## 0.8.946 – Drag list columns
- Columns of a list can be dragged to another place: by their number in the Columns tab of the browse SQL pane, and by their row
  in the column list of the design panel (besides the up / down and left / right buttons).

## 0.8.945 – Testers' reports: lists in design mode, HTML in lists
- Design mode: searchable lists of the panel (the form, procedure or report of a run button, the target of a list column's click
  action, the form of a lookup, *Open records in form* …) opened behind the design panel and looked empty – they now open above it
  (testers' reports).
- Lists: column titles and cell values may hold HTML again, as in nuBuilder Forte – Font Awesome / Bootstrap icons, bold, spans with
  classes or styles, links and images built in the browse SQL are drawn instead of shown as text. The HTML is cleaned first (scripts,
  `on…` attributes, unsafe links and styles removed); exports, filter labels and the phone labels show the text.
- `nuRunPHPHidden(code, true)` and `nuRunPHPHiddenWithParams(code, name, params, true)` run `nuBeforeSave()` first and stop when it
  returns false, as in nuBuilder Forte.

## 0.8.944 – One password eye in Edge
- Microsoft Edge: its own password reveal button is hidden on the password fields that have nuBuilder Next's eye button (sign-in,
  confirm password, reset password, change password, user form) – no second eye; other password fields keep Edge's.

## 0.8.943 – Edit columns in the Design menu
- Lists: the ▾ of the Design button also offers *Edit columns…* – it opens the browse SQL pane on its Columns tab (or
  switches an open pane to it); *Edit browse SQL…* always opens the SQL tab.

## 0.8.942 – Browse SQL pane: Columns tab
- Browse SQL pane: two tabs at the top – *Browse SQL* (the editor as before, its toolbar now in a row of its own below the tabs) and
  *Columns*: the list's settings (rows per page, row height, where a click on a row opens the record, the form records open in,
  column titles on several lines, columns fill the width) and its columns (title, display with the table's column names as
  suggestions, width, alignment, hide / show, move up / down, delete, Add column), as design mode's Browse list. Changes are kept
  in the pane and stored with its Save (Ctrl+S) – in the open draft while its preview is shown – then the list reloads; closing
  with unsaved changes asks first. The pane opens on the tab used last.

## 0.8.941 – Top bar menus above the browse SQL pane
- Lists: the menus of the top bar (user menu, theme, language, notifications) open above the browse SQL pane
  instead of behind it.

## 0.8.940 – Recently used: start page tiles
- Start page: opening a tile while the built-in start page layout is used failed on the server ("Cannot use object of
  type stdClass as array" in the log) and the tile was not added to Recently used.

## 0.8.939 – Code analysis: JavaScript findings checked
- Code quality (static analysis report, JavaScript): the scripts name the shared Bootstrap helper as a known global;
  an empty error handler got a comment. No change in behaviour.

## 0.8.938 – Code analysis: findings checked
- Code quality (static analysis report): the release tool's stand-in for the security class no longer hides the real one
  from the analysers; cache keys use SHA-256 instead of MD5; numbers written into the list's HTML are cast to integers.
  No change in behaviour.

## 0.8.937 – Code analysis: variables set before use
- Code quality: variables that a static analysis reported as "might not be defined" are now set before use (start page,
  files, permission items, tutorial, form page, custom page editor); PHPStan checks this on every release. No change in behaviour.

## 0.8.936 – Notes
- Notes: the GitHub release v0.8.935 is published.

## 0.8.935 – Release gate (0.8.907–0.8.934)
- Release gate: full test run (smoke, end-to-end, cross-tests against nuBuilder Forte, security scan).
- Documentation, README, tutorial and to-do list brought up to date for 0.8.907–0.8.934.

## 0.8.934 – One tile for the Form cloner
- Start page: "Clone form" and "Form cloner" open the same page – the tile shows only once (the Forms ▾ menu
  keeps its entry; the Developer profile has the Form cloner in the Forms group).

## 0.8.933 – Dragged column widths without a jump
- Lists: column widths dragged in a list are drawn by the server on the next page – paging no longer shows
  the stored widths for a moment and then jumps to the dragged ones. They last until the browser is closed.

## 0.8.932 – Ctrl+Shift+B for the browse SQL pane
- Lists: Ctrl+Shift+B opens the browse SQL pane; the ⋮ entry Browse SQL opens it too.

## 0.8.931 – Pin for the browse SQL pane, steady column widths
- Lists: the browse SQL pane can be kept open (pin) – it opens again after saving, on the next page
  and on other lists until it is closed.
- Lists: the columns keep their stored widths (spread over the list's width, as nuBuilder Forte); they no
  longer change size with the content of each page, so paging does not make them jump. Longer values end in …

## 0.8.930 – Edit browse SQL from the list
- Lists: the Design button has a ▾ menu with "Edit browse SQL…" – the browse SQL in a pane on the right,
  saved to the form (or the open draft) with Save / Ctrl+S, then the list reloads.
- Lists: comments at the end of the browse SQL no longer break the list.

## 0.8.929 – Column menu on list titles
- Lists: a right-click on a column title opens the column menu also outside design mode (for the
  globeadmin) – rename, align, width, filter, move, hide, delete, or open the column in design mode.

## 0.8.928 – Compact object menu
- Object menu: compact spacing – less padding of the menu, its entries, the section lines and the
  Top / Left / Width / Height block.

## 0.8.927 – Clone in the object menu
- Object menu: Actions → Clone (first entry) copies the object – a new id (<id>_2, _3 …), every
  property, its events and code, placed below the original; also in an open draft and in design mode.

## 0.8.926 – Missing nuBuilder Forte PHP functions
- PHP functions of nuBuilder Forte that were missing or incomplete: nuGetFormProperties($formId) and nuGetURLParams() (the
  parameters of the address the session was opened with, without the password); nuCreateTableFromSelect() takes the parameters
  of its SELECT; nuAddJavascript() takes $beforeCreated and $first (code first); nuRunQuery() without SQL returns host, database
  and user (the password stays empty). Function reference and the porting page updated.

## 0.8.925 – Database tool opens the form's table
- Database tool from the user menu or the side bar: opened while a form with a table is on the screen (list or record),
  phpMyAdmin / Adminer opens that table instead of the database overview.

## 0.8.924 – Simple save values in PHP
- PHP: nuNextSaveValue('field'[, 'subform_id', $row]) and nuNextSetSaveValue('field', $value[, 'subform_id', $row]) read and
  change the record being saved in Before Save / After Save – without $nudata or a form id, also any row of a sub-form.
  nuGetNuDataValue / nuSetNuDataValue stay as in nuBuilder Forte. Function reference and help (save flow, procedures).

## 0.8.923 – Database tool with the form's table
- Object menu: Top / Left / Width / Height save without a message, and several clicks on a spin arrow in a row are saved once,
  shortly after the last click.
- Form ⋮ menu: "Table in the database tool" on forms with a table – phpMyAdmin opens the table's rows, Adminer the table (as
  Ctrl+Shift+E, which had no menu entry). Shown to users with the database tool right when phpMyAdmin or Adminer is installed.

## 0.8.922 – $nudata in Before Save
- PHP hooks Before Save, After Save and nu_before_save: the variable $nudata is ready, as in nuBuilder Forte – code written as
  in Forte's documentation (nuGetNuDataValue($nudata, …) / nuSetNuDataValue($nudata, …)) works unchanged. Before, $nudata did not
  exist there and only nuHash()['nuFORMdata'] worked. Both functions also fall back to the form data of the save when they are given
  no data. Function reference updated.

## 0.8.921 – Position and size in the object menu
- Object menu (right-click on a label or button, globeadmin): Top, Left, Width and Height fields as in nuBuilder Forte, for the
  absolute layout. The object moves / resizes at once; the values are saved without a reload on Enter, when the field is left or
  the menu closes, and for the spin arrows only once the mouse button is released (one save, not one per step).

## 0.8.920 – Content box height as in nuBuilder Forte
- Absolute layout: content boxes have nuBuilder Forte's height – Forte draws a title bar at the object's top and the frame of
  the object's full height below it, so the box reaches below top + height; nuBuilder Next's frame ended at top + height. The
  frame now covers the same area (title on its top line), and the form area grows with it.

## 0.8.919 – Tab menu on a right-click
- Edit forms: a right-click on a tab opens a tab menu for the globeadmin also outside design mode (as the label menu of the
  objects): copy the tab id, rename, visibility (visible / hidden / hidden for users), move left / right, delete (objects move
  to the first remaining tab) and Edit in design mode. Ctrl + right-click keeps the browser's menu. Help: Hash variables and the
  label menu.

## 0.8.918 – Neutral names in tests and notes
- Test data and examples use neutral names only (no customer or project names): a test fixture's form and table, two test
  values and a code comment renamed; changelog text of 0.8.917 reworded.

## 0.8.917 – Labels of input buttons
- Own <input type="button"> buttons with the class nuActionButton keep their label with .val() again: the label hook of
  0.8.915 is only for nuBuilder Next's own <button> action buttons (a filter button showed only "✓" instead of "✓" and its name).

## 0.8.916 – Filters after a Forte-style address
- Browse lists: filters set by code work when the address bar was rewritten the way nuBuilder Forte does (index.php?f=…&r=…&h=…,
  e.g. by Forte code in the header of the form pages). nuSearchAction() and the other list reloads now build nuBuilder Next's
  own address, and the redirect of such an address keeps its other parameters (property scope, search, page, sort) – before,
  the filter value was lost on the way and the list came back unfiltered.

## 0.8.915 – Action buttons with a value as in nuBuilder Forte
- Action buttons (nuAddActionButton) behave like nuBuilder Forte's for code that reads or changes their label: the button's
  value is its label, and jQuery's .val() gets and sets the label (Forte's buttons are <input type="button">). Filter buttons
  that mark the chosen button with "✓ " or read the filter from the button's value work again.

## 0.8.914 – Browse SQL as run in the form info
- Form info (i) of a list (globeadmin): new rows "Browse SQL as run" – the browse SQL of the page with its hash variables
  filled in – and "Hash variables" – every #name# the browse SQL uses with its value, or "not set – stays as text". Shows at
  once why a filter of a list does not work.

## 0.8.913 – nuBrowseLoop as in nuBuilder Forte
- nuBrowseLoop() works as in nuBuilder Forte: columns can be given by number or by column id, an empty list means every
  column, each cell gets row, column, columnId and the properties text / html, and the values the callback returns are
  collected and returned. Before, only column numbers worked and the cell had none of these properties.

## 0.8.912 – Filters set by form code on browse lists
- Browse lists: filters made by form code work again – a button or select in the toolbar that sets a property
  (nuSetProperty) and then calls nuSearchAction() reloaded the list with the properties of the page as it was loaded, so
  the hash variable in the browse SQL never changed. nuSearchAction() now stores the changed properties first.
- Browse lists: the rows sit in an element with the id nuRECORD, as in nuBuilder Forte, so code that loops over
  '#nuRECORD .nuCell' finds the cells.

## 0.8.911 – No JavaScript check on the browse SQL
- Design mode → Code: the browse SQL no longer shows a false "Unexpected token". The workspace uses one editor for every
  code part, and after a JavaScript part the JavaScript syntax check kept running on the SQL. Parts without a check (SQL)
  now clear the marks and are not checked; JavaScript, CSS and PHP parts are checked as before. Saving SQL no longer asks
  about these false errors either.

## 0.8.910 – Sticky list titles
- Long lists: the column titles stay visible below the top bar and the button row while scrolling – form browse lists and
  the system lists (users, log, procedures …). The titles keep sorting, column resizing and horizontal scrolling; on phones
  with the card view nothing changes.

## 0.8.909 – To do grouped by topic
- TODO.md (Admin tools → To do, developer mode) is grouped by topic instead of by release: Decisions for the owner, SQL Server,
  Live server, Sign-in and security, Forms and design mode, Lists, Users, Reports, Code editors and libraries, Update page,
  Samples, nuBuilder Forte compatibility, Documentation, the two proposals and the ideas. Every point starts with a short
  bold title and its version, so a folded topic shows what is behind it at a glance.

## 0.8.908 – Users list: access level in a new tab
- Users list: the access level badge opens the access level in a new tab (with the ↗ icon, as the home form in the access
  levels list).

## 0.8.907 – Access levels list: home form link
- Access levels list: the home form is a link that opens the form in a new tab (the row itself still opens the access
  level).

## 0.8.906 – DeepSource configuration
- Repository: a .deepsource.toml tells DeepSource to skip third-party code (vendor/bundled/, dev/libsrc/ with PHPMailer's
  sources), treat dev/tests/ as tests and run the PHP, JavaScript, Python and secrets analysers. The file is not part of
  the install package.

## 0.8.905 – Code editors: keys with minus
- Code editors: key bindings with the minus key (for example Ctrl+-) were not recognised by the CodeMirror 6 adapter –
  "Ctrl--" was turned into a wrong key name. Fixed (found by a DeepScan report; the other points of the report were
  dead code, which is removed, or false alarms).

## 0.8.904 – Unsaved changes dialog: Discard away from Save
- Unsaved changes dialog: "Discard changes" is no longer next to "Save". On wide screens it sits on the left, with
  "Keep editing" and "Save" on the right; on phones "Keep editing" and "Save" share the first row and "Discard changes"
  stands alone in a row below, on the left.

## 0.8.903 – CI: PHP start-up warning
- GitHub Actions (MySQL and SQL Server jobs): the check for PHP messages in the server log failed on PHP's own
  start-up warning "JIT is incompatible with third party extensions … JIT disabled. in Unknown on line 0" of the
  runner. PHP now starts without code coverage extensions and with JIT off, and start-up lines that do not come from
  nuBuilder Next's code ("in Unknown on line 0") are shown as a notice instead of failing the job.

## 0.8.902 – Release gate
- Release gate: full test run (smoke, end-to-end, compatibility with nuBuilder Forte, OWASP ZAP) before the push.
- README: Reset password by the administrator; help: Sign-in methods lists the administrator's reset; to-do list: what to verify
  for 0.8.887–0.8.901.
- Library pack TinyMCE 8.10.1 in the GitHub release "libraries" (Settings → Updates & libraries → Libraries).

## 0.8.901 – Reset password by the administrator
- User form → Login credentials: Reset password… The user gets a personal link to set a new password – valid 24 hours, usable
  once; a new link replaces older ones. The administrator never sees or chooses the password (best practice of NIST SP 800-63B /
  OWASP). In the dialogue:
  - Send the link by e-mail (with a preview of the e-mail) or show the link once in the form to pass it on yourself.
  - Block the current password now (for an account that may be compromised): the old password stops working at once, the user is
    signed out everywhere, an open one-time login link is removed and, if chosen, the passkeys too.
  - Two-factor authentication stays as it is.
- After a password reset (from the administrator's link or from "Forgot password?") every other session of the user ends and the
  user gets an e-mail "Your password was changed".
- Safeguards: save right on users; not for the own record, demo users, API service users or expired accounts; users with
  admin-equivalent rights only by the globeadmin; the administrator confirms the own password when the last confirmation is too old;
  at most five links per user and hour; everything logged (Password reset link, Password blocked, Password reset).
- E-mail text: own template nu_password_reset (user's language first), else the new read-only templates nu_password_reset_template
  (group nunext, one per language, database step 0036), else the built-in text; placeholders as for the welcome e-mail.

## 0.8.900 – Breadcrumb closer to the top bar
- Less space above the breadcrumb on laptops and tablets (from 576 px wide: 10 px instead of 24 px between the top bar and the page),
  so more of the page fits on smaller screens; phones keep their 4 px.

## 0.8.899 – Code snippets: inline code editor, read-only fields, first field focus
- Code snippets: Source code is edited in place with the code editor (line numbers, highlighting, toolbar with undo / redo, search,
  replace, comment, format, full screen, syntax check, Insert menu) instead of a plain text box. The Language field switches the
  highlighting at once; the Language decides also when the form's own code marks the field as JavaScript.
- Forms with a fixed layout: a read-only field whose value is cut (e.g. "Updated on" of code snippets) grows to the right as far as the
  layout has room; a value that is still cut shows in full as tooltip.
- Forms: the first field gets the focus again when a record opens – before, the first searchable select got it and opened its list
  (code snippets: "Selectable in").
- The PHP code window of form pages has PHP highlighting again with CodeMirror 6.

## 0.8.898 – Code editors on CodeMirror 6 (trial)
- Code editors on CodeMirror 6 (trial): every code editor (procedures, Global code, nuconfig.php, data export SQL, design mode code
  window and workspace, the code dialog of form pages, File Manager) now runs on CodeMirror 6.43.15 instead of CodeMirror 5.65.21.
  A small adapter keeps the CodeMirror 5 calls nuBuilder Next uses, so the toolbar (undo / redo, search, replace, comment, invisibles,
  format, full screen, syntax check), the Insert menu, suggestions while typing and the # menu work as before. Search (Ctrl+F) is
  CodeMirror 6's search panel (next / previous / all, match case, regexp, whole word, replace), with texts in the user's language.
- Library folder vendor/bundled/codemirror-6.43.15 (one script file; codemirror-addons.js stays as an empty file for custom pages that
  load it). CodeMirror 5 is no longer in the package; updated servers keep its folder.
- Strict Content Security Policy: CodeMirror 6's own styles come as a constructed style sheet (no <style> element), so the editors
  keep their layout on pages without 'unsafe-inline'.

## 0.8.897 – Notes
- Notes only: the open question about CodeMirror 6 corrected – nuBuilder Forte uses the Ace editor, not CodeMirror, so a later move
  to CodeMirror 6 would only touch nuBuilder Next's own code editors.

## 0.8.896 – Formatters and ApexCharts 4.7.0
- Code formatters of the editors updated: js-beautify 1.15.4 → 2.0.3 (JavaScript, HTML, CSS – `<script type="importmap">` is now
  formatted as JSON), Prettier 3.3.3 → 3.9.10 with @prettier/plugin-php 0.25.0 → 0.26.0 (PHP) and sql-formatter 15.6.4 → 15.9.0 (SQL).
  The same code comes out formatted as before.
- ApexCharts 4.4.0 → 4.7.0 (charts of dashboards and of form code with $nuConfigIncludeApexCharts). 4.7.0 is the last version under the MIT
  licence: from 5.0 ApexCharts is dual-licensed – free only for organisations below 2 million USD revenue, and a platform that others
  build on needs a paid OEM licence – so nuBuilder Next stays on 4.x for now. The old folder vendor/bundled/apexcharts-4.4.0/ is no
  longer used after the update.

## 0.8.895 – Acorn 8.19.0
- Acorn 8.15.0 → 8.19.0 – the JavaScript parser of the syntax check in every code editor. The newer versions know Unicode 18 and
  reject a few more kinds of invalid code (e.g. `new super()`, a bare arrow function as the condition of `? :`, `**` after an arrow
  function); valid code is checked as before. The old folder vendor/bundled/acorn-8.15.0/ is no longer used after the update.

## 0.8.894 – PHPMailer 7.1.1
- PHPMailer 6.10.0 → 7.1.1 (library pack). 7.1 makes several PHPMailer settings harmless that were not sanitised before (security fix)
  and checks the Encoding value strictly; 7.0 changed only code that extends PHPMailer's classes – nuBuilder Next does not. New
  installations get 7.1.1 from nunext.zip; existing ones see it under Update → Libraries once the pack is in the GitHub release
  "libraries" (pack and new index given to the owner to upload there).

## 0.8.893 – Font Awesome 7.3.1
- Font Awesome 7.0.0 → 7.3.1 (the newest release, from the project's GitHub release). nuBuilder Next uses it for the "fa fa-…" icons of
  forms only when nuBuilder Forte's own copy is not found; 7.3.1 keeps every icon name of 7.0 and adds new ones. After the update the
  old folder vendor/bundled/fontawesome-7.0.0/ is no longer used and can be deleted by hand.

## 0.8.892 – Pack repositories
- Update → Libraries, library packs: an icon after each name opens the library's own repository on GitHub in a new tab (TCPDF,
  PHPMailer, TinyMCE, phpMyAdmin, Adminer, Uppy, PhpSpreadsheet); a click on the name still ticks the row.

## 0.8.891 – Library links to GitHub
- Update → Libraries: "GitHub" in the column Available is a link – it opens the GitHub release with the library packs in a new tab.
- Update → Libraries → card "Libraries · In the package": the name of each library opens its project page on GitHub in a new tab
  (Bootstrap, jQuery, Tom Select, CodeMirror, Font Awesome …).

## 0.8.890 – ESLint update
- Automatic checks on GitHub: ESLint (the JavaScript check) moved from 9.17.0, which npm marks as no longer supported, to 9.39.5 – the
  maintained release of version 9. No new findings.

## 0.8.889 – Self-test on the command line and in CI
- Self-test on the command line: `php nucron.php selftest [--sample] [--groups=…] [--lang=en] [--json]` runs the checks of Admin tools
  → Self-test as the globeadmin (developer mode only, as on the page); `--sample` installs the sample application first when it is
  missing. Exit code 1 when a check failed. Without the PDF library (TCPDF) the report check is now skipped instead of failed.
- Automatic checks on GitHub: both the MySQL and the SQL Server job run the self-test on their new installation (saves, sub-form rows,
  deletes, audit trail, rights and notifications on the real database), and the SQL Server job now counts – a failure there turns the
  run red.

## 0.8.888 – PHP messages fail the GitHub checks
- Automatic checks on GitHub (MySQL and SQL Server): the test web server now runs with PHP warnings switched on, and a new step reads
  its log after the smoke test – a PHP warning, notice or deprecation of any request (also of background JSON calls) fails the job.
  Before, such messages went unseen while the pages still answered 200.

## 0.8.887 – Duplicate language key
- Language files: the key file_download was written twice in the English and German files (same text, so nothing changed on screen);
  the second copy is removed, and dev/check_lang.php now reports any key that appears twice in one language file.

## 0.8.886 – Release gate (0.8.882–0.8.886)
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte, the OWASP ZAP security scan for the
  first time) for 0.8.882–0.8.886 – ZAP in the gate, the help's reading level, the SQL Server fix of the passkey table.
- Tutorial: the lesson on help and documentation names the reading level.
- Forms: a list shown in a run object (iframe) that had already loaded when the form set it up kept its first height on phones and in
  the flowing layouts – it now grows with its rows in every case (found by the gate under load).

## 0.8.885 – SQL Server: passkey table
- SQL Server: setting up nuBuilder Next stopped while creating its own tables – the passkey table had a column named backup, a
  reserved word of SQL Server. The column is now backed_up; an update moves the values of installations on MySQL (0.8.877 and later)
  and drops the old column. Found by the SQL Server job of the GitHub CI, which reached this point for the first time.
- Unit tests: no column of nuBuilder Next's own tables may be a reserved word of SQL Server or MySQL.

## 0.8.884 – Help: reading level
- Help: a reading level in the side bar replaces the switch "Show advanced topics" – Essentials, Standard, Everything. Essentials
  shows every topic with its main points and leaves out details and internals (column names, exceptions, differences to nuBuilder
  Forte, source file boxes); a small … after a paragraph opens what was left out, in place. Standard is the previous default,
  Everything adds the advanced topics (the old switch's "on" is taken over). A search or a link always finds a hidden passage.
- 44 passages of the guide are marked as details; a unit test makes sure no topic loses its lead, its first paragraph or all of its
  content in Essentials. Help → Navigation describes the reading level.

## 0.8.883 – OWASP ZAP scan in the release gate
- Release gate: OWASP ZAP scans the test installation (dev/tests/zap.js) – the public pages without a session, then signed in as the
  globeadmin a spider, the passive rules and a time-capped active scan of the admin pages and forms. Known alerts and accepted
  findings are listed with a reason in dev/tests/zap-known.json; an unlisted alert of risk Medium or High stops the release.
  Pages that change files or the installation, run code by design, send mail or requests, or end the session stay out of its scope.
- Hardening the first scan found: the X-Powered-By header (PHP's version) is removed from every answer; X-Content-Type-Options:
  nosniff now covers the static files too (Apache: the root .htaccess; nginx: a rule in the Security check and the help).

## 0.8.882 – Notes
- Notes: v0.8.881 published on GitHub; release notes template points to it.

## 0.8.881 – Release gate (0.8.870–0.8.881)
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte) for 0.8.870–0.8.880 – passkeys,
  report rich text (HTML / Markdown), sub-form filters by lookup code, select options as in nuBuilder Forte, documentation.

## 0.8.880 – Documentation for 0.8.876–0.8.879
- Documentation for 0.8.876–0.8.879: the tutorial shows the select formats in "Object types" (with a link to "Options of a
  select") and, in the track "Coming from nuBuilder Forte", that select options and sub-form filters are read as there;
  Translations names the option sources that are not translated; Form with AI keeps a select's list as written; the
  JavaScript reference and "Differences to nuBuilder Forte" say that a sub-form filter compares a lookup by its code.
- To do: points to verify for 0.8.876–0.8.879.

## 0.8.879 – Select options as in nuBuilder Forte
- Select objects read their Options as nuBuilder Forte does: an SQL that starts with "-- " comment lines is run as SQL (it
  became a pipe list before), hash variables work in value|text lists and JSON lists too (#USER_ID#|Me|0|Everyone),
  SHOW TABLES / SHOW FULL TABLES list the tables (without those starting with "__"; on SQL Server from its catalog) and
  %LANGUAGES% lists nuBuilder Forte's language names. A text that starts with "[" but is no valid JSON is read as a pipe list.
  A list such as "WITH|With|WITHOUT|Without" stays a list.
- One routine for the select object, nuRefreshSelectObject, the PHP function nuSelectOptions() (which keeps nuBuilder Forte's
  own result), translations of option texts and Form with AI – a JSON list is no longer turned into a pipe list when a form
  spec leaves the options unchanged.
- Design mode: the (i) next to Options lists the formats. Help: "Options of a select" on the Object types page.

## 0.8.878 – Sub-form filter: lookups by their code
- Sub-form filters (nuSubformAddFilter): a lookup column is now listed and filtered by its code, as in nuBuilder Forte
  (before: by the description shown next to it). Select columns still use the option text.
- Help: the function reference and "Object types" say which value a filter compares.

## 0.8.877 – Passkeys
- Passkeys (WebAuthn): *Security* → *Passkeys* lists a user's passkeys (name, added, last used, synced) and adds one with the device's
  fingerprint, face or PIN (password confirmation first); a bin button removes it. Our own checker – no library: ES256, RS256 and
  Ed25519 signatures (openssl / sodium), the site address and a one-time challenge, the counter (a copied passkey is refused);
  attestation "none". New table zzzzsys_nunext_passkey (database step 0034-passkeys).
- Second factor: users with a passkey get it first on the two-step page (*Use a passkey*, "Remember this device" as before); the
  authenticator app and the e-mail code stay available below it, and the other methods offer *Use a passkey*.
- Sign in without a password (Security settings → *Sign in with a passkey (no password)*, off by default): a button on the sign-in page
  and the passkeys offered in the user name field. The passkey checks the user (PIN, fingerprint, face), so it counts as both factors;
  the same refusals as a password sign-in (expired, API service user, no access level, IP access, access levels that allow only single
  sign-on); no forced password change; the session counts as confirmed.
- Password confirmation before dangerous actions: *Confirm with a passkey* (not while acting as a user).
- Admins: the user form lists a user's passkeys (Login credentials → Passkeys) and removes them; deleting a user removes them; the
  housekeeping removes those of users deleted in nuBuilder Forte. `php nucron.php passkeys off <login name>` removes all of a user's
  passkeys (also the globeadmin's).
- Security settings: *Passkeys as a second factor* (on) and *Sign in with a passkey (no password)* (off); Security check point
  *Passkeys* (how many users have one, or why they cannot be used – https and a domain name are needed).
- Log events: Passkey added / removed / refused (with the reason), the login with via passkey or 2fa passkey.
- Help: Security → Passkeys, Sign-in methods → Passkeys, security settings, cron commands, table reference; tutorial; README.

## 0.8.876 – nuSetFormValue is PHP only
- Form JavaScript: `nuSetFormValue` is no longer one of the placeholder functions – nuBuilder Forte has it only in PHP (a lookup's
  After Browse; supported, also in Before Edit and after other server calls). A JavaScript call is now reported by the Compatibility
  check as a function that does not exist instead of a placeholder.
- Help → Differences and functions not ported: placeholders 16 (were 17); `nuEnableMultiSelect`, `nuShowFile`, `nuSetDateFormat`,
  `nuSetTabHelpButtons` and `nuSetSideBarStyle` are marked as not in nuBuilder Forte 4.9's JavaScript (kept for older code);
  `nuSetFormValue` points to the PHP functions. TODO.md "Not supported yet" follows the real list (`nuSetSelect2` works).

## 0.8.875 – Docs for the latest features
- Docs brought up to date for 0.8.870–0.8.874: README (list values that open a form, a filtered list, a procedure or a report;
  report fields as text, HTML or Markdown; hash variables as bound parameters), Help → nuconfig.php settings
  (`$nuDevSelectQueryRunParameterised`), tutorial (tips on column click actions and rich text in reports; nuBuilder Forte track:
  bound parameters, click actions, the Content property of reports), TODO.md "please verify" for 0.8.870–0.8.874.
- nuconfig.php editor: *Insert variable* offers `$nuDevSelectQueryRunParameterised` (group Login and security); the settings
  search finds it.

## 0.8.874 – Rich text in reports: HTML and Markdown per field
- Reports: each field and label has a **Content** property – Automatic (the report's "Fields contain HTML"), Text, HTML or
  Markdown – in the designer's properties with an (i) explanation; HTML / Markdown objects carry a small tag on the canvas.
  The property is stored only when chosen (`contentType` in the layout); nuBuilder Forte ignores it and prints by its switch.
- Reports: HTML fields and labels grow to the height of the printed HTML (measured with TCPDF) instead of the length of the raw
  text – also with the report-wide switch. A long one continues on the next page.
- Reports: Markdown without a library (core/numarkdown.php) – headings, bold, italic, struck, code, lists (one level of nesting),
  quotes, rules, tables with alignment, links (http, https, mailto) and fenced code; HTML in Markdown is printed as text.
- Reports, security: HTML is cleaned before TCPDF prints it – `<link>` (TCPDF would read its style sheet), `<script>`, `<iframe>`
  … removed, pictures only as data URL, http(s) address or path of the web server's folder (no `phar:` / `file:`, no `..`),
  links only http(s), mailto and #; hash variables in HTML / Markdown labels are inserted as text.
- Help: Reports → "Rich text: HTML and Markdown".

## 0.8.873 – Bound hash variables
- Bound hash variables: with nuBuilder Forte's $nuDevSelectQueryRunParameterised = true in nuconfig.php, the hash variables of the
  browse SQL and its columns, of select objects and of access conditions go to the database as bound parameters (?) instead of
  text. nuBuilder Forte does this for select objects and access conditions; nuBuilder Next also for browse lists.
- '#X#' and #X# both become the parameter. Stricter than nuBuilder Forte, so existing SQL keeps working: only real hash variable
  names, nothing inside longer strings (LIKE '%#X#%' stays text, escaped) or comments, table names as text (#TABLE_ID#, after FROM /
  JOIN / INTO / UPDATE / TABLE, next to a "."), #ACCESS_LEVEL_IDS# stays a list, hash variables without a value stay as they are.
- Help: Hash variables → Bound parameters; nuRunQueryString removed from the list of functions not ported; unit tests (also against
  SQLite) and e2e test hash_bound.

## 0.8.872 – Lists: click actions per column
- Lists: a click action per column (design mode → list → column → Behaviour → On click). A click on a value of the column then
  opens another form (the row's record, the id in that column or a new record), opens another list in the context of the row,
  runs a procedure or a report, or calls a JavaScript function – instead of opening the row's edit form; the rest of the row still
  opens it. Example: apartments → the people living in the clicked apartment → one resident; or a button "Meter readings".
- The row's id goes along as a hash variable (default #PARENT_ID#, name adjustable; #PARENT_FORM_ID# = the form of the click), so the
  target's browse SQL filters with it. A JavaScript function gets {pk, value, row, column, formId, $cell}.
- Look: link, button (icon and text) or icon button – real buttons, usable with the keyboard; Ctrl+click opens forms in a new tab.
  Users who may not open the target see the plain value (same check as run buttons); no actions in lookups and the print view.
- Stored in the column's sbr_json (nunext.action); nuBuilder Forte ignores it – there the row opens its edit form as before.
  Help: Designing a form → On click of a column; e2e test browse_cell_action.

## 0.8.871 – CI: SQL Server job fixed
- CI (GitHub Actions), job mssql: Microsoft's ODBC driver is only installed when the runner does not have it, and Microsoft's package
  source is only added when none is configured – gpg stopped on the key file the runner image already has ("cannot open /dev/tty").
  gpg runs with --batch --yes.
- CI: "cat srv.log" after a failure no longer fails itself when the job stopped before the web server was started.
- CI: actions/checkout and actions/setup-node v5 (GitHub's notice that Node.js 20 actions are deprecated).

## 0.8.870 – Data import: templates always shown
- Data import: a Templates menu in step 1 is always shown to users who may import users – also when the page was opened for a
  table, not only from the users list. For now it holds the users template (ZIP with the CSV and a readme); further templates go
  into the same menu.

## 0.8.869 – Release gate (0.8.825–0.8.869)
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte). Help and tutorial: single sign-on in
  the security lesson, status texts of the library packs; TODO.md: points to verify for 0.8.862–0.8.868.
- Fix: nuHideHolders(1) / nuRemoveHolders(1) set the top bar's height variable to 0 at once again (sticky rows of the form moved
  up only after the next resize).
- Tests: Global code check switches to "Form pages" before the Includes tab; waits for slow saves and embedded lists under load.

## 0.8.868 – Help: access levels in your code
- Help: new section "Access levels in your code" (Access levels) – which functions and hash variables return the main level and
  which return all levels, examples in JavaScript, PHP and SQL (browse SQL, access condition), and the SQL for other users without
  the helpers (with the collation note for MySQL and SQL Server). Links from the user form help, the access condition of objects
  and the function reference.

## 0.8.867 – All access levels in form code
- All access levels of a user in form code: PHP nuNextAccessLevels($userId = null) and JavaScript nuNextAccessLevels() return
  the main level first, then the active additional levels (id, code, description, group, main, valid_until); empty for the
  globeadmin. nuAccessLevelId() / nuAccessLevelCode() stay the main level, as in nuBuilder Forte.
- Hash variable #ACCESS_LEVEL_IDS#: the same ids quoted and comma separated, for SQL without quotes around it –
  WHERE x IN (#ACCESS_LEVEL_IDS#); '' (matches nothing) for the globeadmin. In the "#" menu of the code editors.
- Help (Access levels → Additional access levels, hash variables) and function reference updated; e2e test access_levels_js.

## 0.8.866 – New form: narrower description and code fields
- New form → step by step, step 1: the Description field is at most 500 px wide, the Code field at most 380 px.

## 0.8.865 – Library packs: status names the source
- Update → Libraries, table "Library packs": the status says where a working library comes from – "Installed (pack)",
  "Installed (nuBuilder Forte's copy)" or "Installed (copied by hand)" instead of a plain "OK".

## 0.8.864 – Search results: readable selected row
- Start page search: the selected result (↓ / ↑, Enter) is a darker solid blue with a white, bold title, a near-white description and
  the icon on a white square – the dark text on the bright blue was hard to read (choice C of the mockup; light and dark mode).

## 0.8.863 – Single sign-on with OpenID Connect
- Single sign-on with OpenID Connect: Settings → Sign-in & security → Single sign-on (globeadmin). Microsoft Entra ID, Google
  Workspace, Keycloak or any other OpenID Connect provider (discovery document); client secret sealed with $nuConfigSecretKey; the
  redirect URI is the existing oauth.php.
- The sign-in page shows a button such as "Sign in with Microsoft" above the password form. The user is found by the provider's
  verified e-mail (e-mail or login name, exactly one match); allowed e-mail domains; optional creation of new users (off by default)
  with the access level of a group map (claim "groups" or another) or a default level; optionally the main access level follows the
  map at every sign-in.
- Checked here: authorization code with PKCE, state and nonce, signature of the ID token with the provider's keys (RS256/384/512),
  issuer, audience, times. No own second factor and no password policy for these sign-ins; expiry, access level, rate limit, IP access
  and nu_startup apply. Everything is logged (Login via sso, Single sign-on refused with the reason, user created, access level changed).
- "Single sign-on only" per access level refuses the password, auto-login and one-time login links for those users; nuBuilder Forte's
  $nuConfigLogonMode = 'sso' with $nuConfigSsoOnlyExcept works the same way and folds the password form. The globeadmin always signs in
  with the password of nuconfig.php.
- Test sign-in shows which user a provider account would sign in as (or would be created), the access level and the claims – nothing is
  changed, also while single sign-on is still off.
- Help page "Single sign-on", page number P636, compatibility check point M10 supported; e2e test sso_login with a fake provider
  (dev/tests/fakeoidc.py), unit tests of the token checks.

## 0.8.862 – Documentation update
- Documentation brought up to date for 0.8.825–0.8.861: tutorial (Global code with the Form pages | All
  pages switch, creating a custom page from Forms → Add), help (database tools in an installed app, what
  happens to files uploaded for Reset database, custom pages are stored like forms), README (form designer on
  phones and on views, run buttons with a URL and by rights, where custom pages are created and listed),
  TODO.md (please-verify list for 0.8.832–0.8.861).

## 0.8.861 – Custom pages apart from forms
- Custom pages apart from forms: Forms → Add now asks "New form or page" with a fourth card Custom page. A
  short dialogue asks for the description, the code (proposed from the description – it is the folder
  custom/pages/<code>/) and how the page opens, then the page editor opens. The step-by-step wizard no
  longer offers Custom page as a form type.
- The list Custom pages: Forms → Tools → Custom pages (also in the ▾ of the start page tile Forms) shows
  the forms list with only custom pages; its Add opens the dialogue. Custom pages stay in the forms list
  with their badge, and access levels grant rights on them as before.

## 0.8.860 – Custom page tooltip corrected
- The (i) of the type Custom page no longer says the page gets nuBuilder Next's menu: nuBuilder Next checks
  the sign-in and the rights before the page runs, and the page's look is entirely its own.

## 0.8.859 – Custom pages
- The form type "Page (custom PHP)" is now called "Custom page" – in every text of the 11 languages, the help,
  the tutorial, the README and custom/PAGE_GUIDE.md ("page form" → "custom page", "Pages (custom PHP)" →
  "Custom pages"). An (i) next to the type in the page editor (and the tooltip of the option in the new form
  wizard) explains it: your own PHP app in custom/pages/<code>/, shown inside nuBuilder Next with its
  sign-in, rights and menu. Code names, addresses and the folder custom/pages/ stay as they were.

## 0.8.858 – Sample data: Remove in the title row
- Sample data: Remove sits in the title row of each sample, next to Open and Refresh (also when only
  leftovers of a sample are there) – before it was hidden on the tab Maintenance. A note above the tabs
  says why it is greyed out when other users still have a sample access level.

## 0.8.857 – Global code tabs: switch and short names
- Global code: a switch Form pages | All pages, then only that group's tabs with short names – JavaScript,
  CSS, Includes – instead of five tabs that repeated "Form" and "Global". The full name stays as the tab's
  tooltip; each group reopens the tab last used there, and a link to a tab (#gjs) moves the switch along.
  On phones the switch takes the full width and the tabs fit one line.

## 0.8.856 – Global code warning can be hidden
- Global code: the warning on top of the page (code runs for every user, ?safe=1) can be closed with ×.
  The browser remembers the choice; an (i) next to the page title shows the warning again.

## 0.8.855 – Tile menu in the start page search
- Start page search: a right-click (a long press on a phone) on a tile in the search results opens the
  tile's menu – Add to / Remove from favourites, Hide tile / Hide for me. Pages, forms, procedures and
  reports that are no tile keep the browser's own menu. After the change the page reloads with the
  search still in the field.

## 0.8.854 – Database tools: session cookie in app windows
- phpMyAdmin / Adminer in an installed app: "Invalid session" – the browser held back the tool's SameSite=Strict cookie on a
  redirect that the app window had started. The link now answers with a short "Opening …" page that moves on by itself, so the
  step to the tool comes from our own page and the cookie is sent (the cookie stays Strict).

## 0.8.853 – Database tools: link stays valid
- phpMyAdmin / Adminer in an installed app: the one-time link of 0.8.852 was used up when the app window loaded it a second
  time ("The tool could not be opened"). The link now stays valid for its two minutes in the same session.

## 0.8.852 – Database tools open in installed apps
- phpMyAdmin / Adminer open in an installed app (Chrome "Install" / home screen icon): the new window got the form's POST
  without its data and showed System status. The tools now open through a one-time link (valid two minutes, used once) that
  the page fetches first; without JavaScript the form posts as before.

## 0.8.851 – New form: tables and views grouped
- New form wizard, existing table: the searchable list shows views under their own heading "Views" below "Tables" (only when
  the database has views) instead of a "(view)" suffix after each name; labels unchanged. Help updated.

## 0.8.850 – Record log option wording
- New form wizard: the option reads "Add record log (_nulog, JSON)" with a shorter (i) text (what the column holds, where it
  shows) in all languages; help page wording to match.

## 0.8.849 – Notes
- TODO.md only: open question "Audit columns switch" (visible / switchable automatic created / updated stamps in design mode).

## 0.8.848 – New form: one Add, then the choice
- New form: Forms → Add first asks how to start (the owner picked mockup A) – Step by step (the wizard), Describe it – AI
  creates it (Form with AI) or, for the globeadmin, Copy an existing form (Form cloner); the last choice is marked. The
  forms list has no separate "With AI" button and the wizard no AI box any more. Help and tutorial updated.

## 0.8.847 – Reset database: uploads cleaned up
- Reset database: the uploaded file (_update/dbreset-….zip / .sql) is deleted after the reset, after Cancel, after a failed
  check and when another file is checked; such uploads are no longer listed on the update page or as a reset source, and
  housekeeping deletes any older than a day (also the ones left by 0.8.844–0.8.846).

## 0.8.846 – Design mode: kind of input when adding
- Design mode → Add → Input opens a second page "What kind of input?": the frequent kinds as tiles (text, number, date,
  checkbox, e-mail, phone, button, file, time), the other eleven under "All input types"; click adds (label = the kind),
  drag places it, the page stays open for the next one, the arrow goes back. Help: Designing a form → Add.

## 0.8.845 – Notices wrap long paths on phones
- Notices on phones: long paths and code (e.g. the crontab line of the renamed-files notice on the start page) wrap
  instead of making the page wider than the screen (nuapp.css: code in .alert, flex text column min-width 0).

## 0.8.844 – Reset database: fresh installation from a package
- Reset database (developer mode): a signed nunext.zip can be chosen or uploaded instead of an SQL file – a fresh installation
  of that version (any version, also older or the same): its files installed as an update does (backup first), every installed
  library pack replaced by the package's own, all tables deleted and a new, empty database built from the package's install
  scripts; the database steps and the optional sample data run on the next page with the new code, then maintenance mode ends.
  nuconfig.php, custom/ and the backups stay. Logged as database_fresh.
- Help: Reset database → Fresh installation from a package.

## 0.8.843 – Form with AI as a wizard
- Form with AI is a wizard in three steps: 1 What to create (one form or a small app, description), 2 Existing tables
  (None – new tables only / All tables / Choose tables in a searchable list), 3 Answer and check (paste, check, create).
  A finished step opens again by clicking its title; Next on step 1 needs a description, a copied prompt leads to step 3.
  Something new starts with None, a change of a form with Choose tables and the form's own table.
- Help: Forms with AI describes the steps.

## 0.8.842 – Form with AI: optional tables
- Form with AI: the table field is called "Existing tables to describe (optional)", and its (i) explains that a new
  table needs nothing there. New choice "None – new tables only" sends no existing table, for the shortest prompt.

## 0.8.841 – Form with AI: textarea as input type
- Form with AI: an object written as "type": "input" with "input": "textarea" (or select, html, display, lookup, word)
  is taken as that object type, with a warning instead of an error – AIs often write a textarea that way.

## 0.8.840 – To-do: function example test
- To-do list: proposal for a test that runs every example of the function reference (waiting for the owner).

## 0.8.839 – Sample code formatted
- Sample data: the PHP code of the sample procedures and form hooks (sales sample and ticket system) is formatted as
  "Format code" formats it – one statement per line, blocks in braces. Sample data version 22, ticket system version 5:
  Admin tools → Sample data offers the refresh.

## 0.8.838 – Procedure run setting explained
- Procedure form: the Run setting is called "Run from a button" and explains in an (i) what Hidden and New tab do;
  the test buttons are set apart as "Test now" with their own (i).

## 0.8.837 – Procedure form layout
- Procedure form: the details are two rows of fields sized to their content – Code, Description (up to 560 px) and
  Status, then Group, Category and Start from; the hint of Start from is an (i). On phones every field takes the full
  width.

## 0.8.836 – No breadcrumb flash
- Top bar without logo: the page's breadcrumb no longer flashes below the bar for a moment on every page load (for
  example when a list is sorted) – from 768 px it is hidden by the style sheet right away, before the script moves it
  into the bar.

## 0.8.835 – Compact record pages
- Record pages more compact (user, access level, admin role, procedure, API client, webhook and the other pages of one
  record): less card padding, less space between fields, smaller labels and fields. On phones the fields keep 16 px
  text, so iOS does not zoom in when a field is tapped. Forms built in nuBuilder are not changed.

## 0.8.834 – Access levels list without clone button
- Access levels list: the clone button of each row is gone (cloning an access level is rare); Clone stays on the
  access level form.

## 0.8.833 – Compact tables
- Lists and form browse lists more compact: rows .3rem / .75rem padding (was .5rem / 1rem), text .875rem with line
  height 1.4, title row .5rem, smaller badges; list header .375rem and filter row .625rem above and below.

## 0.8.832 – Compact list header
- Lists: compact header (padding .5rem .75rem instead of 1rem 1.25rem); the filter row keeps the same left and right
  edge (.75rem), also on phones.

## 0.8.831 – Design mode on phones
- Design mode on phones: the bar is one line (Done, a status dot, Structure, Add and a ⋯ menu with the other
  actions) and slides away while scrolling down. The properties panel is a bottom sheet with three heights –
  peek, half and full – switched with its handle (tap or swipe); typing in a field opens it half way, and the
  form keeps the selected object visible above it.
- Phones: a small toolbar above the selected object – Label and ID, Move up, Move down, Duplicate, Delete,
  All settings.
- Fix: the space below the form in design mode on phones now follows the panel's height.

## 0.8.830 – Run objects can open a URL
- Run objects can open a URL: run type "Open URL" in design mode, with an https:// / http:// address or a path of this site
  (e.g. custom/report.php). Hash variables such as #RECORD_ID# or #field# are filled in and URL-encoded. As a button it opens in a new
  tab (default), a popup window or this tab (unsaved changes ask first); as an iframe it shows the page inside the form, and the form
  page allows that host in its Content Security Policy. javascript:, data: and other schemes are refused.
- The URL is kept in nuBuilder Next's own part of the object (sob_all_json); nuBuilder Forte's columns stay as they are, so Forte shows
  such a button without a target.

## 0.8.829 – Run buttons only for users who may open their target
- Forms: a run button (or run iframe) to a form, report or procedure is only shown to users who may open it – the view right on the
  form, the report's access levels, the procedure's access levels or "Global". Others no longer see a button that would only answer
  "no access"; an empty hidden element keeps the button's ID, so form JavaScript that shows / hides it still works. The globeadmin and
  users who design forms see every button. Input objects of type button are not checked – their target is in their own JavaScript.

## 0.8.828 – Auto collapse for the start page rows
- Start page: the right-click / long-press menu of the rows Favourites and Recently used has a new switch "Auto collapse". When it is
  on, the row is folded every time the page opens and folds again after you pick one of its entries; a click on the heading still opens
  it. Remembered per row and per device.

## 0.8.827 – Core review: fewer queries, a password policy fix, dead code removed
- Core review (code quality, performance, security – no change of behaviour intended, except the fix below).
- Fix: a password change interval set per access level (Security → Password policy, "Regular change" per level) never applied –
  the per-level look-up failed silently and only the global interval counted. The browser test checks it now.
- Fewer database queries on every page: settings rows are read once per request (`nu_setting_value()`; a write clears the cache),
  "does this table exist" is answered from one listing of the database's tables instead of one catalogue query per table, and
  design mode loads the events, PHP hooks and lookup code of a form with three queries instead of one per object. The start page
  went from 78 to about 50 queries, the users list from 62 to about 40 (measured with MariaDB's general log).
- One helper writes a settings row (`nu_setting_save()`) – the same update-or-insert code was written out 26 times.
- The installed manifest is decoded once per request on the update page; demo mode masks settings by the same rule as the Security
  check (`NuSecurity::secretName`, which also covers passwd / passwort / TOTP / _hash).
- Removed unused code: `nu_pagination()`, `NuToken::purgeExpired()`, `NuPermission::copyUser()`, `NuSpreadsheet::isSpreadsheet()`,
  `NuWebhook::secretOf()`, `NuXlsxStream::sheetNames()`, three unused constants and three unused JavaScript variables.
- Checked and found in order: no SQL built from user input without parameters, every redirect target validated, no `eval` outside the
  procedure runner, every POST behind the CSRF check, PHPStan level 5 shows no real finding besides the fix above.

## 0.8.826 – api.php and oauth.php keep their names
- api.php and oauth.php keep their old names again: other systems call them (REST clients such as n8n, Zapier or scripts; the
  OAuth 2 redirect URI registered at Google or Microsoft 365), so a new name would break them. Only cron.php → nucron.php and
  dbadmin.php → nudbadmin.php stay renamed. The notice on the start page after an update lists only these two.
- Updating from 0.8.825: nuapi.php and nuoauth.php are removed and api.php / oauth.php come back – a REST client or OAuth redirect
  URI already changed to the new names must be changed back.

## 0.8.825 – Entry files with the nu prefix
- The entry files in the root folder got the nu prefix (no old names kept): api.php → nuapi.php, cron.php → nucron.php,
  oauth.php → nuoauth.php, dbadmin.php → nudbadmin.php. The update deletes the old files.
- After updating: change the crontab line to nucron.php, the address of REST clients to …/nuapi.php/v1/…, the redirect URI
  of the SMTP login with OAuth 2 (Google Cloud console / Azure) to …/nuoauth.php; Adminer bookmarks to nudbadmin.php. The
  start page shows the globeadmin this list until it is hidden.

## 0.8.824 – Release gate (0.8.803–0.8.824)
- Release gate (full test run: smoke, all end-to-end tests, compatibility with nuBuilder Forte).
- Documentation brought up to date for 0.8.803–0.8.823: README (validation rules, Browse list, Maintenance status, Form with AI
  apps), tutorial (validation rules as an alternative to Before Save code), TODO (points to verify).

## 0.8.823 – Browse list: drag and drop of columns
- Design mode → Browse list: columns can be dragged by their number to a new place (a line shows where they land); the
  arrows stay.

## 0.8.822 – Design mode: Browse list in the large window
- Design mode: the icon List is now "Browse list" and opens in the large window, as a tab next to Code and History –
  settings and code of the list on the left, the columns as a table on the right.

## 0.8.821 – CI: ODBC driver for SQL Server
- CI (GitHub Actions, SQL Server job): installs Microsoft's ODBC Driver 18 for SQL Server, which pdo_sqlsrv needs, and waits
  until SQL Server accepts the login before creating the test database.

## 0.8.820 – Design mode: List panel, Forte's list settings
- Design mode: the icon bar in a new order – Form settings, Structure, Add, Code, Validation rules, History, List.
- New icon List (forms with a list): one panel next to the form with every list setting – rows per page, row height,
  what a click on a row does (new breadcrumb, in place of the list, new tab, popup), the form that opens the records,
  column titles on several lines, columns that fill the width; buttons for Browse SQL, PHP Before Browse and the list's
  JavaScript; and all columns (title, column / expression, width, alignment, show / hide, order, delete, add) – also from
  the edit form. The form settings no longer hold the list settings (a button opens the List panel).
- nuBuilder Forte's list settings now work on the list: row height, multi-line titles, auto-resize columns (columns fill the
  width) and the target of a row click (current breadcrumb, new tab, popup).

## 0.8.819 – Form options menu: PHP Before Browse
- Form options menu ⋮ in lists: new entry PHP Before Browse next to Browse SQL – opens design mode with the list's Before
  Browse PHP in the code editor.

## 0.8.818 – Form options menu: Browse SQL
- Form options menu ⋮: Refresh, Database, Logged-in users and File Manager removed (their keyboard shortcuts stay).
- New entry Browse SQL in lists (for users who may design the form): opens design mode with the list's SQL in the code editor.

## 0.8.817 – Design mode: icon bar from Code / History
- Design mode: from Code or History, the icon bar's Structure, Add, Validation rules and Form settings open at once – the
  workspace closes first (unsaved code still asks); before, the flyout opened hidden behind the workspace.

## 0.8.816 – Rule editor: errors in sight
- Rule editor: a missing message or condition – and every error of the check – is shown on top of the dialogue in a red
  box that stays in sight while scrolling; the dialogue scrolls up and the field concerned is marked and focused.
- The searchable boxes of the rule editor: Enter right after typing takes what was typed (before it could take the old first
  entry), and their lists are removed with their rows.

## 0.8.815 – Validation rules: hash variables on the left, icon bar
- Validation rules: a hash variable can be the thing that is checked – #MY_COOKIE# = 123, or under "Only when …"
  #ACCESS_LEVEL_CODE# = 'sales'; in the builder the field box takes #NAME# as well (hash cookies, #USER_ID# …).
- Design mode: Validation rules moved from the form settings panel to the icon bar on the left (with the number of rules;
  on phones in the bar on top) – the list with Add rule and Test all opens next to the form.
- The searchable boxes of the rule editor search plainly (no fuzzy matches).

## 0.8.814 – Validation rules: hash variables
- Validation rules: hash variables as values – #NAME# in an expression or in the builder: hash cookies and form properties
  (nuSetProperty), #USER_ID#, #ACCESS_LEVEL_CODE# and the other user / record variables, with the values of Before Save; also
  in IN (…) and BETWEEN, and filled into messages.
- Builder: the value field is a searchable box that takes any text and offers the hash variables (system variables and the
  page's hash cookies) while typing.
- In the browser a property set by the page's JavaScript is used first, so the live check matches the save; Test rule uses
  the hash of the tested record.

## 0.8.813 – File Manager permissions fix
- File Manager → Permissions …: the dialog no longer ends in "Call to undefined function posix_getpwuid()" on servers that
  switch off single posix functions – owner and group are shown as numbers there.

## 0.8.812 – Validation rules
- Validation rules without code: design mode → form settings → Validation rules. A rule says what must be true before
  the record is saved – built row by row (field, operator, value / other field / today; all or any) or typed as an
  expression (= != < > <= >=, CONTAINS, STARTS WITH, ENDS WITH, IS EMPTY, IN, BETWEEN, MATCHES, BEFORE / AFTER TODAY,
  COUNT(sub-form), AND / OR, brackets), with an optional "Only when …" condition.
- Error (the save is refused) or warning ("Save anyway?"); a message with #field# values, translated like other texts of the
  form; a field to mark (red / yellow while typing).
- Checked on the server for every save – after the built-in checks, before Before Save PHP – and the same rules in the browser
  while typing and before the save.
- Sub-forms: a rule for every row (the message names the row) and COUNT(sub-form) for the number of rows.
- Only for some access levels and / or a permission item; switch a rule off without deleting it.
- Test rule / Test all: the rules against a saved record before saving them.
- Stored with the form (sfo_json), so rules go through drafts, the form history and the Form cloner.

## 0.8.811 – Form cloner sources
- Form cloner: the source list offered entries that cannot be cloned – the rights entries of nuBuilder Next's own pages
  (not real forms) and the built-in File Manager page form. They are gone (and refused if sent anyway). nuBuilder Forte's own
  forms (ids nu…) are hidden by default; "Also show nuBuilder Forte's own forms" lists them (a copy keeps their code, which
  often works only inside nuBuilder Forte).

## 0.8.810 – Form with AI: small apps, code, Ask AI
- Form with AI goes further (still copy and paste with any AI chat – no API key, nothing is sent from nuBuilder Next):
  - Small app: one description creates several forms with their tables at once (e.g. projects with their tasks) – the
    forms may refer to each other (sub-form, lookup) before they exist; tables, columns and an index on each sub-form's
    foreign key are created in one go, every form gets status Draft; afterwards the forms are listed with Design links and
    Publish all. New format "nunext-app-1" in the prompt.
  - Code: the AI may also write the form's JavaScript (list / record / both), CSS, PHP hooks (BB, BE, BS, AS, BD, AD) and
    object events (onchange, onclick …). PHP is checked for syntax errors before anything is created; an answer with PHP is
    flagged (read it in the draft before publishing); code left out stays as it is. Prompts of a change show the form's code.
  - Columns no object shows (a sub-form's foreign key) can be listed in the form's "columns".
- Design mode: Ask AI (panel → Tools) is now a dialog – describe the change, copy the prompt, paste the answer, Check, Apply
  to the draft; the page reloads with the change and you can ask again. Each step goes into the open draft as one undo step
  (before: a second change was refused while a draft was open). A form that was never published is changed directly.
- New form page: box "Describe it – AI creates it" (one form or a small app) leads to Form with AI with the text filled in.
- Form with AI page: Paste button (reads the clipboard), pasting into the answer field checks it at once; "One form" /
  "Small app" switch.

## 0.8.809 – Forms list without the cloner button
- Forms list: the Form cloner button (copy icon) in each row is gone; the Form cloner stays in Forms → Tools and on the
  start page.

## 0.8.808 – Form maintenance
- New form status Maintenance (value 2 – nuBuilder Forte shows it as "Disabled" and refuses it to users as well). While a
  form is in maintenance users can neither open nor save it: they get a message page with an optional text and expected
  time; a record that was open before is not saved (the answer says why). The globeadmin and form designers (save right on
  the forms form) still open it and see a red notice with Change… and End maintenance.
- Switching: forms list – right-click on the status, or the new toolbar button Maintenance for several forms at once (search,
  message, expected time); the bar of design mode (cone icon); the form's status select (design mode, page forms). Works on
  the published form at once, also while a draft is open – publishing that draft keeps the maintenance and is no conflict.
  Logged (form_maintenance_on / _off); the message is kept in the setting row form_maintenance, cleaned up by housekeeping.
- Start page tiles and the side bar show the badge Maintenance (tiles greyed for those who cannot open the form), Ctrl+K
  names it. A form used as a sub-form inside another form keeps working there.
- Archived forms are now closed for users too, as in nuBuilder Forte (the globeadmin and form designers still open them) and
  no longer offered to them in Ctrl+K.

## 0.8.807 – Row menus on the start page
- Start page rows Favourites and Recently used: the Edit link next to Favourites is gone. A right-click on a row (a long
  press on a phone) opens a menu instead – Favourites: Edit favourites (Customise with only the favourites shown) and Hide
  this row; Recently used: Clear recently used and Hide this row. On a chip of a row these entries come below the chip's
  own ones.
- A hidden row comes back with Customise → Appearance → Favourites / Recently used; the message after hiding names that
  way and has Undo. The Appearance switch Favourites is back (view key favRow, on by default; personal like the other
  switches).

## 0.8.806 – Favourites row on the start page
- Start page: the ☆ button "Show favourites only" next to the search is gone. Starred tiles now always appear in the row
  Favourites above the groups (above Recently used; hidden while no tile is starred) – foldable as before, with the number
  of entries when folded and an Edit link next to its heading that opens Customise (edit mode, or Personalise for users)
  with only the favourites shown. The Appearance switch "Favourites" is no longer needed and removed.
- Removed with it: the per-login setting "favourites only" (POST action fav_only, setting home_fav_only_ga) and the start
  page hook event favourites of nuHome.on().

## 0.8.805 – Tour: intro window and enlarged screenshots
- Screenshot tour (dev package): the alpha note opens once in a window when the page is opened ("Start the tour") and no longer
  sits above the slides; a click or tap on a screenshot shows it enlarged (phones: twice the screen width, scroll sideways).

## 0.8.804 – Page numbers
- Page numbers: every page has a number (P001 start page, P100 users, P110 access levels … P700 update – blocks of 100 by
  area). Typed into the start page search or Ctrl+K, Enter opens the page; a suffix opens a tab or section (P700.2 = Update →
  Backups). An unknown number comes back with a message. The full list is in the help (Navigation → Page numbers).

## 0.8.803 – Notes
- Notes: v0.8.802 is published on GitHub (dev/release-notes.md, CLAUDE.md).

## 0.8.802 – Release gate
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte 4.9). Documentation checked first:
  README (feature list, the SQL Server note), help pages, TODO.md (a "please verify" list for 0.8.768–0.8.801) and these notes.

## 0.8.801 – Shared settings – wording
- Wording: settings, tables and code that nuBuilder Next and nuBuilder Forte both use are no longer called "nuBuilder Forte's …".
  The settings section of the table zzzzsys_config is now "Shared settings" (Settings → Shared settings; its address stays), the
  form pages' code is "header, style and include of the form pages", the nuconfig.php editor and the help call these variables
  simply settings, and tables like zzzzsys_file are "shared with nuBuilder Forte". nuBuilder Forte is named where it is about
  compatibility, migration or what works differently. All languages, help pages, tutorial and README.

## 0.8.800 – Wording of the user field titles
- User form: the (i) of Code / Additional 1 / 2 and the rename dialog call $nuConfigUserCodeLabel … simply a setting (it is one of
  nuBuilder Next as well) and name the place as in the app: Settings → nuBuilder Forte, category Form – shared with nuBuilder Forte.

## 0.8.799 – Rename user field titles on the user form
- User form: an (i) next to Code, Additional 1 and Additional 2 tells that these titles can be renamed (and, once renamed, the
  built-in title). The globeadmin renames them right there with the pencil – no need to open nuconfig.php. The title is written
  where nuBuilder Forte reads it too: its settings table while $nuConfigSettingsFromDB is on, otherwise nuconfig.php (with a
  backup). An empty title brings back the built-in one; the change is logged and may ask for the password again.

## 0.8.798 – Own titles for Code / Additional 1 / 2
- Users: the titles Code, Additional 1 and Additional 2 can be renamed as in nuBuilder Forte – $nuConfigUserCodeLabel,
  $nuConfigUserAdditional1Label and $nuConfigUserAdditional2Label in nuconfig.php or, with $nuConfigSettingsFromDB, in nuBuilder
  Forte's settings (category Form). The name goes through the translations and is used on the user form, in the users list
  (columns, filters, exports) and in the Data import (template and readme; a file with the old title is still mapped). Only the
  title changes – the database columns stay the same.

## 0.8.797 – Done asks, one-click publish
- Design mode: Done asks when there are changes that are not published – Publish now, Leave as draft or Cancel (a new form that
  was never published asks too; without the right to publish only Leave as draft is offered).
- Design mode: Publish and Done explain on mouse over what they do.
- Design mode: the ▾ next to Publish has "Ask for a note before publishing" (kept in this browser). Switched off, Publish works
  with one click; the window still opens for warnings, errors or when someone else changed the published form. "Publish with
  a note…" always asks.
- Publishing a form draft no longer needs a note: without one, History records "3 changes (published without a note)".

## 0.8.796 – Sticky titles on the admin role form
- Admin roles: the titles of the rights table (Right · None · View · Change) stay visible below the button row while scrolling
  down the list.

## 0.8.795 – Screenshot tour
- Screenshot tour for people who want to look before installing (dev package only, folder dev/tour/): 15 slides – installer,
  start page, users with filters, user form, access levels of a form, form lists with advanced search, editing an order,
  design mode, dashboard, notifications, audit trail, settings, security check, phone view and dark mode – with the version of
  the screenshots and a note that the alpha is subject to change. Arrow keys, swipe, thumbnails; copy the folder to any PHP
  server. dev/tour/capture.js takes the screenshots again from a test installation with the sample applications.
- Notifications: a message from the day before shows "yesterday" instead of "1 days ago".

## 0.8.794 – Form cloner: SQL for MySQL or SQL Server
- Form cloner, "Only create SQL": new choice "SQL for" – MySQL / MariaDB or Microsoft SQL Server; it starts with the kind this
  installation runs on. The SQL is written for the chosen one (SQL Server: N'…' texts with '' for a quote, no REPLACE INTO; MySQL:
  backslashes escaped) – a dump made on SQL Server can be run on MySQL and the other way round. The first line of the dump says which
  database it is for (and which one it was read from). Saved configurations keep the choice.

## 0.8.793 – Help: SQL Server Express
- Help → Databases: SQL Server Express (named instance) – how to give the instance a fixed TCP port for Adminer, and which PHP
  extension / ODBC driver SQL Server needs.

## 0.8.792 – SQL Server: no repeated ORDER BY items
- SQL Server: form browse lists (customers, products …) failed with "A column has been specified more than once in the order by list"
  – the list's default order named the primary key twice. Every paged list, sub-form rows and data exports now leave repeated items
  out of ORDER BY (MySQL ignored them, SQL Server refuses them).

## 0.8.791 – Compatibility check: MySQL-only SQL on SQL Server
- Compatibility check on Microsoft SQL Server: a new section "SQL that SQL Server does not understand" (shown only while nuBuilder
  Next runs on SQL Server) lists MySQL-only SQL in browse SQL, select / display SQL of objects, the SQL builder and the SQL strings of
  procedures and PHP events – backticks, LIMIT, IFNULL(), IF(), GROUP_CONCAT(), NOW(), DATE_FORMAT(), DATE_ADD() / INTERVAL, two-
  argument DATEDIFF(), ON DUPLICATE KEY UPDATE, INSERT IGNORE, double-quoted strings and more – with what T-SQL uses instead and the
  places (forms and procedures open in a new tab). Text inside strings and comments does not count.

## 0.8.790 – Installer language, Adminer on SQL Server
- Installer: the first page asks for the language of the installation (the wizard switches to it at once, and it is ticked under
  "Languages to include" until the Options step is saved).
- Adminer on SQL Server: "Invalid server." – Adminer 6 accepts only host:port, so nuBuilder Next passes the port with ":" and, for a
  named instance (e.g. PC\SQLEXPRESS), looks up the instance's TCP port and passes host:port. When no port can be found the page says
  how to give the instance a fixed TCP port ($nuConfigDBPort).

## 0.8.789 – SQL Server installation fixes
- Installer on Microsoft SQL Server: nuconfig.php got its $nuConfigDBType line inside a comment, so nuBuilder Next tried MySQL after
  the installation – the line is written as its own line again.
- A database connection that fails no longer exhausts PHP's memory (the error page asked for the connection again, endlessly); it shows
  "Database connection failed" at once.
- The SQL Server install script also creates nuBuilder Forte's form tables (forms, tabs, browse columns, events, procedures, objects –
  with their indexes); they were missing.

## 0.8.788 – Installer: sodium and HTTPS hints
- Installer without PHP's sodium extension: a box on top of every step says what it means (library packs and updates cannot be
  checked, so they are not installed – the installation itself works) and what to do (php.ini: extension=sodium; Windows: the two
  DLLs; restart the web server). The server check lists sodium as its own row.
- Libraries step: the hint to copy packs into _install/ also names the case where PHP cannot reach GitHub over HTTPS (extensions
  openssl / curl, CA certificates in php.ini).

## 0.8.787 – No reload for the open tab
- A click on the tab or menu entry of the page that is already open (e.g. Settings → E-mail → tab Test mail, the settings side bar's
  current entry, the selected view of a switch) no longer loads the page again – nothing flickers. Other tabs and links load as before.

## 0.8.786 – Home on the start page without reload
- Start page: Home and the title / logo of the top bar no longer load the start page again while you are on it (no flicker) – the
  page goes back to its first view in place: search emptied, back to the top, cursor in the search field. From any other page, and
  while customising the start page, they load it as before.

## 0.8.785 – Access levels dialog: select all in the Open column
- Access levels of one form: the tick box that selects Open for all levels shown sits in the title of the Open column, like the ones of
  the buttons (the "Select all" next to the group filter is gone); it now ticks every level shown – it stopped after the first one.
- The "Everyone" box is grey while the switch is off and blue only while it is on.

## 0.8.784 – Forms for everyone
- Forms for everyone: a form's Access levels dialog (form ⋮ → Access levels, forms list, design mode) has a switch "Everyone" – every
  access level gets the form with the buttons ticked under "Buttons for all" (Open always). It writes the normal form rights of each
  level, so nuBuilder Forte opens the form for everyone too. While it is on the table of levels follows it; the badge counts the levels
  that already have the form (orange when some miss it – Save adds them). Switching it off keeps the rows.
- "Also for new access levels" (on by default): an access level created or cloned later in nuBuilder Next – also through the REST
  API – gets these forms at once, with a message naming them. Levels created in nuBuilder Forte do not; the Compatibility check lists
  such gaps (FE).
- Forms list: the column Access levels shows "Everyone" for these forms; new filter Access levels (For everyone / Without access level).
- Admin-equivalent forms (users, access levels, forms, procedures, SQL builder, setup) can never be given to everyone.

## 0.8.783 – Segmented controls
- Choices of one (notification level and the other button groups of radio choices – permission item type, user filters, Forte
  settings status, API client user, new form table, welcome preview, advanced search match …, plus the help view, form layout, theme
  preview and tutorial track): one segmented look – a light frame with dividers, the chosen one on a light background with a thin
  accent line below instead of the dark grey filled button. Icons are unchanged.

## 0.8.782 – Language variants on offer
- Settings → General → Languages: English and German offer their variants – English UK / Australia / US, Deutsch DE / CH. Only the
  ticked variants appear in the language menus, on the sign-in page and in the user form; a user, link or browser asking for another
  one gets the default variant (UK / DE, or the first ticked one). At least one variant of each language stays ticked.

## 0.8.781 – Syntax check in the code editors
- Syntax check in every code editor (Global code, design mode, procedures, form code fields, formats, nuconfig.php …): a moment after
  you stop typing a problem is marked next to its line number (red = error, yellow = warning; hover names it, a click goes there).
  The new ✓ button of the toolbar (Shift+Alt+C) lists the problems or says none were found. Nothing is run: JavaScript is parsed in
  the browser (Acorn 8.15.0, MIT, added to the package), PHP on the server with PHP's own parser, CSS is checked for unclosed { },
  comments and strings plus rules the browser ignores (warnings), HTML for unclosed <script> / <style> and the code inside them.
  Hash variables such as #RECORD_ID# count as names. SQL is not checked.
- Save on the Global code page, in procedures and in design mode's code window checks first: with an error a dialogue lists the
  problems – "Save anyway" saves, Cancel goes back to the first error.

## 0.8.780 – nuconfig.php editor fills the window
- nuconfig.php editor: the code editor fills the window below it (also after resizing the window); the warning above it is shorter.

## 0.8.779 – Record pages without the big heading
- Record pages without the big heading: the breadcrumb names the record ("Admin roles / Administrator without system"), so the heading
  is no longer shown (it stays for screen readers) and the buttons are back on the left, right below the breadcrumb. A heading that
  carries more than the name stays, compact: badges such as "Expired" or "Template", and the user form's "Act as user" icon.
- The type label above the name (0.8.778) is gone again.

## 0.8.778 – Compact title bar on record pages
- Record pages have a compact title bar: the breadcrumb already names the record, so the heading is smaller – a small type label
  (e.g. "Admin role") above the record's name, with Back / Save / Clone / Delete / (i) on the same row to the right (below 768 px in
  their own row). Access levels, admin roles, API clients, data exports, files, items, permission items, procedures, prompts, reports,
  SQL queries, translations, users, custom user fields, webhooks and webhook calls. Lists and overview pages keep their title.

## 0.8.777 – CI: database set up as a new installation
- GitHub checks (CI): the mysql and mssql jobs set up the database as a new installation does (nuBuilder Forte's nubuilder4.sql through
  the database set-up, or the SQL Server install scripts) instead of importing the dump by hand – nuBuilder Next took that database for
  an existing nuBuilder Forte database and answered every page with 503. The set-up wizard is switched off for the test run.
- Smoke test: the print check of lists also works on a new database without users (it uses the log then).

## 0.8.776 – Lists refreshed in place
- Lists no longer flicker: a search, a filter, a sort title, another page or page size of a system list (users, log, audit trail …)
  loads only the list and swaps it in place – the page stays; the address follows, Back / Forward go through the earlier searches,
  a slow answer dims the list a little, anything unusual loads the page as before.
- Form browse lists do the same for forms without code of their own (no form / browse JavaScript, no script in Setup → Include, no
  non-empty load or search hook in Setup → Header – the empty hooks of nuBuilder Forte's default header do not count). Forms with
  code load the page as before; nuNextSmoothBrowse(true) in nuOnLoad turns it on for them (nuLoadBrowseGlobal / nuOnLoad then run
  again after each refresh), nuNextSmoothBrowse(false) off.

## 0.8.775 – Permission items: type filter
- Permission items list: the filter "Type" (Plain / Data import) sits next to "Group" in the default and compact views (before: only in
  "All columns"); column and filter are there also before the update step has created the type table (every item is plain then).
  An own saved list view keeps its own filters – add "Type" there in the view editor.
- e2e perm_type_import checks the filter.

## 0.8.774 – Home button focuses the start page search
- Start page: after a click on the Home button of the top bar (or on the logo) the cursor is in the search field, so typing filters the
  tiles at once. A plain visit of the start page (address, Back, a link) keeps the focus as before; Ctrl / middle click into a new tab
  too. Not while Customise is open.
- Docs: Navigation → Your start page; e2e home_btn_focus.

## 0.8.773 – Permission item types: Data import per table
- Permission items have a type: "Plain" (the switch for your own code, as before and as in nuBuilder Forte) or "Data import". A Data
  import item lists tables and what is allowed – add new rows, update existing rows by a key column, or both. Users with the item can
  use Data import for those tables only, without the admin right "Data import" (which still allows every table); several items add up.
  They reach it from the user menu (or a start page tile of the page Data import), the wizard offers only their tables and only the
  allowed kinds of import, and a note names the item. The server checks table and kind on every step; the log of each import names
  the item that allowed it. The import writes straight into the table (no Before Save code of forms), as before – the item page says so.
- The type is stored in a table of nuBuilder Next (zzzzsys_nunext_permission_type, keyed by the item's id; update step 0032):
  nuBuilder Forte's permission items stay unchanged, Forte sees a typed item as a plain one, and nuUserHasPermission() /
  #USER_PERMISSIONS# work as before. Deleting an item removes its type; types of items deleted in nuBuilder Forte are removed by the
  housekeeping. A clone keeps the type.
- Permission items list: column and filter "Type" (badge, the settings as tooltip). User form: a typed item shows what it allows below
  its ident ("Data import: orders, order_items · add + update").
- Docs: Permission items, Data import; e2e perm_type_import.

## 0.8.772 – File Manager: permissions
- File Manager: the globeadmin can change the permissions of a file or folder – "Permissions …" in its ⋮ menu (or the right-click menu)
  shows owner, group and the account the web server runs as, and the rights as a grid (owner / group / others × read / write / execute)
  and as a number (644, 755 …), both kept in step; warnings when others may write or a file gets "execute". For a folder optionally
  "also for everything inside": sub-folders get the same rights, files the same without "execute".
- Safety: always with password confirmation; only three digits (no setuid / setgid / sticky bits), the owner keeps "read" (folders
  also "open"), links are never changed (chmod would follow them), nuFiles' data folder is skipped, at most 20,000 entries; logged in
  the File Manager's log ("chmod" with the mode and how many changed / failed). Not offered on Windows servers, in read-only shares or
  while viewing as another user; the web server can only change files that belong to its own account – the dialogue names the owner.
- Docs: Admin tools → File Manager, apps/nufiles/README.md; e2e file_manager_chmod.

## 0.8.771 – File Manager: right-click menu
- File Manager: on a computer a right-click on a file or folder opens its ⋮ menu at the mouse pointer (open, preview / edit, download,
  rename, copy, move, info, delete …). The row becomes the selection unless it is already part of it; Esc closes the menu. The ⋮ button
  works as before; on phones and tablets nothing changes.
- Docs: Admin tools → File Manager; e2e file_manager_ctx.

## 0.8.770 – Own cache folder for the PDF library
- Reports: the PDF library (TCPDF) now uses a cache folder of its own – temp/tcpdf of nuBuilder Next (protected from the web), or a
  folder of its own below the system's temp folder when that cannot be written. Before, it used the system's temp folder (e.g. /tmp/)
  and, after a report, deleted every picture it had printed from below that folder – a photo shown with <img src="…"> in a report
  could disappear from the server when it was stored there. TCPDF's leftovers there are removed by the housekeeping after a day.
- Help: Reports → "Pictures per row" – a photo per row with an image object and a column holding the picture's full address (or a data
  URL / a file of Files), or a field with <img src="…"> and "Fields contain HTML"; what does not work (an <img> tag in an image object,
  short paths) and why a cut tag shows nothing.
- e2e report_photo_kept.

## 0.8.769 – Advanced search on the system lists
- Advanced search on the system lists: the ▾ next to the search of nuBuilder Next's own lists (users, access levels, forms, procedures,
  reports, files, log, audit trail, e-mail log, API clients, webhooks and their calls, data exports, notifications, dashboards, self-test …)
  opens the same panel as on form lists – conditions per column with operators by type: text, numbers (e.g. Users ≥ 1 on the access
  levels), dates (on / before / after / between, today, last 7 / 30 days, this month / year, empty – e.g. Last login, Created, Valid until)
  and yes / no (2FA, Active, Required …). Every column with a value of its own can be searched, also those of the "All columns" view.
  All conditions must match, together with the search field and the filters; they show as chips next to the filter chips (✕ removes one),
  stay with paging, sorting and list views, and CSV / Excel / print follow them. "My searches" are kept per list and user.
- Columns that only show a code or a summary (status badges, the log's Details, old / new values of the audit trail, secrets) are not
  searchable, so a search cannot probe what a list masks; conditions are always parameters on the list's own column expressions.
- Phones: long badges in list cards (e.g. German log event names) wrap instead of making the page wider than the screen.
- Docs: Lists → Advanced search; e2e list_adv_search.

## 0.8.768 – Password checklist on typing, test progress
- User form: the password checklist ("The new password needs: …") appears only once something is typed into the password field –
  while the password stays unchanged it no longer fills the form. Change password, reset and welcome links show it as before.
- Development: dev/release.py prints every test result of the browser suites as it happens (with a running number, the start time
  and the minutes per suite), so a long gate shows its progress and a stopped run is noticed at once. Notes: v0.8.767 recorded as
  the last published GitHub release.
- Docs: Password policy; e2e pw_rules_on_type.

## 0.8.767 – Release gate
- Release gate: smoke, every end-to-end test and the cross-test against nuBuilder Forte 4.9 passed; documentation, README, TODO.md and the
  development notes checked first (review of 31 Oct 2026 done in 0.8.761–0.8.766: bugs, speed, accessibility, documentation, page headers
  and Save, empty lists, delete dialogue, settings sections, phones, design mode, compression, self-test list).

## 0.8.766 – Self-test list without temporary table, error details
- Self-test page: "An unexpected error occurred" on some servers – the results list used a temporary table, which fails where the
  database user may not create temporary tables (or the server refuses them, e.g. MySQL with GTID consistency / primary keys required).
  The list now reads the session's results as a derived table (SELECT … UNION ALL with parameters, NuSelfTest::source()) – nothing is
  created in the database; the empty list before the first run works with every view and filter.
- Error details: $nuConfigDebug = true in nuconfig.php now shows them even when $nuConfigSettingsFromDB lets nuBuilder Forte's settings
  table override the file (before, the table's false won and the page said "Set $nuConfigDebug = true"); the globeadmin in developer mode
  sees them too (nu_debug(), used everywhere instead of nu_cfg('nuConfigDebug')). The hint names both places; the Security check counts
  either as "debug on".
- e2e selftest_page: every view before a run.

## 0.8.765 – Design mode redo and messages, column picker, compression, review part 5
- Speed (review B2 / B3): column filters of form lists with more than 15 values are searchable (Tom Select); when the list stops at 300
  values it says so, and a chosen value beyond them stays selected. CSS / JavaScript / SVG / JSON go out gzip-compressed (mod_deflate
  rules in assets/.htaccess and vendor/bundled/.htaccess, the nginx gzip line in the help) – the pages load about a fifth of the bytes;
  form pages no longer load the code-editor toolbar (52 KB) up front – it comes with CodeMirror when a code editor opens (design mode
  loads it as before).
- Design mode (H1): messages of the form's own JavaScript (toasts, nuMessage) no longer cover the panel – the bar collects them behind a
  button with their number (and explains Safe mode).
- Design mode (H2): Redo (button next to Undo, Ctrl+Y / Ctrl+Shift+Z; the draft keeps a redo list – new column redo_list, NuSchema 24);
  Code / History take the focus, so Esc closes them, and the focus returns to the button; a double-click on an object puts the cursor
  into its label in the panel; the icons of the bar and the icon bar name themselves after 300 ms (tooltips instead of the slow title).
- Design mode (H3): "+" of the list design first asks which column – the table's columns not shown yet, or an expression – nothing is
  added (and no draft started) before a choice; the column menu shows the column's title (the id stays to copy); formats in the panel
  read "Date / time: dd.mm.yyyy" instead of "D|dd.mm.yyyy", sorted by type.
- Start page (I1): the warning about an existing nuBuilder Forte database can be hidden by the globeadmin – until the next update.
- Removed (J): the temporary header layout switcher of developer mode (assets/js/nuheadervariant.js, its CSS, texts and test).
- Docs: design mode, start page, web server rules; e2e review_765, design_list (column picker).

## 0.8.764 – Phones: stacked forms, list cards, embedded lists, admin role rights
- Phones (review F1): forms with fixed positions (nuBuilder Forte's pixel layout) no longer cut fields off below 576 px – every object
  gets its label above it and the full width, in the order of the positions (top, then left); content boxes become section titles,
  inputs, lookups and buttons get touch height (38 / 40 px). Form code keeps the fixed layout with nuNextPhoneLayout(false) in nuOnLoad.
  Wider screens and design mode are unchanged.
- Phones (F2): form browse lists show each row as a card (first column as title, the others as "Title: value"); dashboard table widgets
  the same.
- Embedded lists (F3): a form shown in a run object of another form gets a compact header, keeps its column filters folded behind the
  funnel until one is set, and – on phones and in automatic / grid layouts – grows to its rows (before: only "Total: 8 records" showed).
- Admin roles on phones (F4): each right is a row with its name and None · View · Change as buttons (before: the radios were off-screen).
- Docs: Phones page, JavaScript reference nuNextPhoneLayout; e2e review_764.

## 0.8.763 – Page headers, Save placement, empty lists, delete dialogue, settings sections
- One page header (review E1): nu_page_header() draws breadcrumb, icon + title, subtitle and the buttons row (Back first) the same way on
  every own page that is not a list – now used by the settings sections, Security check, IP access, password policy, jQuery, Global
  code, Branding, Themes, nuBuilder Forte's settings, E-mail, System status, Sample data, Update and the dashboard / widget records.
  Inside the settings centre the breadcrumb is Home / Settings / section and Back leads to the section.
- Save in the title bar (E2): the password policy and jQuery pages save from the title bar instead of a button below the content; Data &
  logs has one form with one Save for audit trail, notifications and backups (three Save buttons before); the Security check is split into
  the tabs Checks and Security settings – the switches no longer sit far below the report, Save shows with the settings, links to a setting
  open its tab.
- Empty lists (E3): the system lists explain what they are for and offer the first record (custom user fields, data exports, webhooks, API
  clients, dashboards, admin roles, notifications, prompts) or say what fills them (audit trail, e-mail log, webhook calls, self-test); the
  search field is hidden while there is nothing to search. A search or filter that hides every row says so, with "Show all".
- Delete dialogue (E4): deleting a record of a form asks in nuBuilder Next's own dialogue (not jquery-confirm) – it names the record and
  the sub-form rows deleted with it ("Also deleted: 3 rows of Items"), says it cannot be undone, and Cancel has the focus (Enter does not
  delete); the same for the delete buttons of browse rows and for every dangerous confirmation of the own pages (red OK button).
  nuConfirmAsk(text, onOk, okLabel, okClass, extra) takes {title, details, note, cancelFirst}.
- Settings centre (G1): new sections Users & access (users, access levels, admin roles, permission items, custom user fields, logged-in
  users, password policy, IP access) and Logs & integration (log, audit trail, e-mail log, debug results, API clients, webhooks) – in the
  side bar, the overview and the settings search.
- Docs: settings centre, Security check tabs, list chips and empty states, the delete dialogue.

## 0.8.762 – Documentation checked against the code
- Documentation checked against the code (review A1), all chapters, README, tutorial and function reference:
  - existing nuBuilder Forte databases: the help and tutorial no longer promise that nuBuilder Next runs on one today – the installer
    refuses it for now; the migration page describes how to try an application on a copy (new installation + Reset database in
    developer mode); a developer-only setting is no longer named in the help;
  - corrected: nginx rules (README points to the help), the save rule for read-only / hidden fields (one statement in the Security
    check page, linked from the others), backup options, Tiny File Manager leftovers, nuChart = Google Charts, rights of admin roles
    instead of "globeadmin only", the user menu and Back targets, the ⋮ menu, phones with and without a logo, SQL Server not yet verified
    on a real server, "Admin tools →" paths replaced by the real tiles and Settings sections;
  - added: Data export in the output chapter, PhpSpreadsheet in the library lists and pack rules, users Created / Last changed,
    installed languages, password policy and IP access in sign-in and architecture pages, Include custom pages, Excel export of lists,
    every own list with views, the pseudo forms in the rights table, the missing nuconfig.php variables (configuration page grouped by
    topic with an Origin column), cron.php commands, the REST API endpoints grouped by resource;
  - restructured: Updating, Installing, Configuration, Start page and REST API in sub-sections; British spelling (Customisation,
    colour, dialogue) and gender-neutral wording throughout.
- Texts: the backup time-out hint names the option "nuBuilder tables" (the removed "nuBuilder Next tables" option); the self-test
  view "Problems" shows its name (was the raw key).

## 0.8.761 – Review fixes: bugs, speed, accessibility
- Review fixes, bugs (D1–D9): the nginx rules of the Security check (and the help) now cover every protected folder – _update, _libsrc,
  temp, custom, lib, apps, nu_uploads, the server-only library packs and third_party (one source: NuSecurity::serverRules, a unit test
  compares it with the help); missing text of the API scope exports:run (unit test: every scope has a text); opening a built-in theme
  says "copy it to change it" instead of "Page not found"; Data export: an empty condition row no longer filters out every row; dashboard
  tables format numbers again (the hidden record-id column moved the "first column unformatted" rule); read-only users no longer see the
  blank new row and delete boxes in sub-forms; system lists show the active filters as chips under the search (also the view's own
  defaults such as "Status: Active", one click removes a filter); texts: no duplicate "Password policy" in the settings search, Debug
  titles without raw <b>, side bar tooltip, singular "1 place", English reset text, "Page editor" / design mode instead of "Form builder",
  "Logged-in users" everywhere, German "Zugriffsstufe" only; dates in the order of the language (en-GB 31/10/2026, en-US 10/31/2026,
  de 31.10.2026 …, nu_dfmt()); Libraries tab says "Use pack" instead of "Update" when the installed version equals the pack's.
- Speed (B1): the users list sorted by Last login took 39.5 s with 500 users and 200,000 log rows – now 54 ms; "All columns" 1.0 s → 26 ms.
  New index zzzzsys_nunext_log (user_id, event, log_time) and NuDB::sameTextOn(): compares across collations without CAST … BINARY, so
  the index of the own table is used. Also in this version (made earlier, unreleased): log indexes step 0031 (object / record), the
  option lists of form browse filters cached for 2 minutes per form (cleared by the data import), streamed REST export answers, and
  help / README / tutorial corrections.
- Accessibility (C1–C3, axe-core WCAG 2.1 AA now clean on all pages): grey badges and pressed grey buttons back to #6c757d (white text
  on the lighter grey had 3.1:1), outline buttons in blue / yellow and green status lines darker in light mode; CodeMirror's scroll box
  reachable with the keyboard (focus moves on to the editor); scrolling help tables / diagrams focusable on phones; update page tabs
  without controls inside the tab buttons (the ▾ of tabs with several cards is decorative now, Shift+F10 or right-click opens the list),
  the hidden dot text no longer makes the update page wider than a phone.
- Tests: e2e review_761, run.php nu_dfmt; load.js times more pages (all user columns, sorts, exports, advanced search, data export runs).

## 0.8.760 – Self-test results as a list
- Self-test: the results are shown as a list like the users list – sortable titles (status: failed, warning, OK, skipped),
  filters Group and Status, search, the views Default / Problems / All columns, cards on phones, print and export. The run
  controls and the summary of the last run sit above the list. Nothing is stored: the results stay in the session and feed the
  list through a temporary table of the request.

## 0.8.759 – User created / changed stamps
- Users: when a user was created and last changed, and by whom. nuBuilder Forte's user table has no such columns, so nuBuilder
  Next now stamps the user's sus_json (NUNEXT_CREATED / NUNEXT_CHANGED with time and login) on every create or change it makes –
  user form, My account, Data import, REST API. The (i) panel of the user form shows both; the users list gets the columns
  "Created" and "Last changed" (view "All columns" or any list view, sortable). Users from before get their created stamp from
  the Log on their next change (while the log still has the entry); without a stamp the panel falls back to the audit trail and
  the Log as before. A saved clone starts with its own stamps.

## 0.8.758 – Data export
- Data export (Admin tools → Data export, also Forms → Tools): saved exports of tables, views and queries to Excel (.xlsx) or CSV.
  An export has one or more datasets – each a sheet of the workbook or a CSV file (several → ZIP): a table or view with ticked
  columns in your order, headings, number / date formats per column, conditions (type-aware operators, all / any) and sorting;
  a typed SELECT; or an SQL builder query. #placeholders# in a query are asked for when the export runs (system hash
  variables are filled in). Values are typed from the database column (numbers, yes/no, real Excel dates; text keeps leading
  zeros, numbers with more than 15 digits stay text); secret-looking columns are exported only when ticked; "For re-import"
  puts the key column first with column names as headings for the Data import. CSV options: separator, line ends, BOM,
  header, NULL text, date formats, decimal separator, yes/no values, formula protection. Exports are streamed (any size;
  Excel's row limit continues on a second sheet) in a read-only transaction. Preview (20 rows), row count, Run (download),
  Duplicate, definition as JSON (download / upload between installations), run count and last run, log event "Data export run".
- Admin right "Data export" (full access: view = run, change = edit), start page tile, REST API: GET /v1/exports and
  POST /v1/exports/{code}/run (scope exports:run; the service user needs the right) answer with the file.
- Help: new page Data export (pages of chapter 8 after it renumbered), REST API table; README. e2e test data_export.

## 0.8.757 – Data import
- "CSV import" is now called "Data import" (tile, page title, start page search, audit / webhook source, log events, help, README,
  tutorial) – in all languages, with a neutral upload icon. The tile and the users list's import button say "CSV or Excel file";
  Excel and OpenDocument workbooks (a sheet to choose) are read when the PhpSpreadsheet library pack is installed. The address
  (?p=import), saved configurations and help links stay the same.

## 0.8.756 – Excel export in the sample
- Sample application (version 21): Excel export. Start page tiles "Orders to Excel" (procedure sample_xlsx, built-in writer:
  styled header, number and date formats, total with SUM, frozen header, filter) and "Excel with chart" (sample_xlsx_pss, library
  pack PhpSpreadsheet: second sheet with COUNTIF / SUMIF per country, bar chart, conditional formatting; without the pack a hint).
  Refresh the sales sample on Admin tools → Sample data to get them.
- Procedures can send files: an answer with "Content-Disposition: attachment" is saved as a download by nuRunPHP (its window
  closes), nuRunPHPHidden, start page procedure tiles and Run on the procedure page (line with the file name).
- Docs: Procedures (sending a file), Sample data (Excel export). e2e test sample_excel.

## 0.8.755 – PhpSpreadsheet library pack and Excel import
- New optional library pack PhpSpreadsheet (5.10.0 with its libraries, about 1.4 MB, PHP 8.2+): Update → Libraries offers it from
  the GitHub release "libraries"; on PHP 8.1 it is not offered, its self-test writes and reads an .xlsx file and names missing
  PHP extensions.
- CSV import reads Excel and OpenDocument files (.xlsx, .xls, .ods, up to 10 MB) with the pack: a Sheet select instead of
  separator and quote, then mapping and check as for CSV – also for the user import. Formulas give their saved result (never
  calculated), dates become YYYY-MM-DD, macros and external links are not used. Without the pack the page says how to get it.
- Form code: nuNextSpreadsheetAvailable(), nuNextReadSpreadsheet($file, $sheet); the PhpOffice\PhpSpreadsheet classes load by
  themselves in procedures and hooks; page forms: $nu->spreadsheet() and $nu->readSpreadsheet().

## 0.8.754 – Translations per form and with AI
- Translations → Missing: choose a form – its texts and those of its sub-forms in every language at once (installed languages,
  languages with translations, users' languages), with the kind of each text and + to add a missing one. Also found now: the
  texts of fixed select options and the fixed texts of nuTranslate('…') in the form's JavaScript, events, HTML objects and PHP hooks.
- Translate with AI: pick languages, copy an English prompt with the texts as JSON into any AI chat, paste the answer back,
  check it (new / changes / unchanged / skipped, warning when placeholders differ) and save the selected translations.
- Design mode: form settings → Tools → Translations, with the number of missing texts.
- Fixed select options are shown in the reader's language when a translation exists (the stored value stays; nuBuilder Forte
  shows them as entered).

## 0.8.753 – Database basics and first application in the help
- Help: two new pages, based on what nuBuilder Forte's User Guide teaches and adapted to nuBuilder Next – Database basics
  (tables, primary and foreign keys, one-to-many, naming conventions, a little SQL, planning a schema) and Your first application
  (a contact manager step by step: list and record, forms, object IDs, object types, lookup, sub-form, a report with its bands,
  an access level and how to test it, differences for nuBuilder Forte users).
- Help: key concepts explain the list-and-record pattern, nine new glossary terms, access levels and reports point out the
  criteria form and the lookup form a user also needs.

## 0.8.752 – User import template with readme
- CSV import of users: Download template now gives a ZIP with the template (CSV, header row only) and readme.txt in the user's
  language – every column with required / optional, what to enter and the maximum length, the access level codes allowed, the
  installed languages, the date format, the password rules (minimum length, hash, change at the first sign-in, empty = random
  password or welcome e-mail) and the custom user fields with their type and choices.

## 0.8.751 – Users list filters folded
- Users list: the filter fields are folded by default also on wide screens – the filter button (funnel) opens them, and they stay
  open while a filter is set.

## 0.8.750 – Notes
- Notes for development: v0.8.747 recorded as the last published GitHub release.

## 0.8.749 – No Export without records on Debug results and Formats
- Debug results and Formats: the Export button is hidden while the list shows no records, as on the other lists.

## 0.8.748 – No list tools without records
- System lists without records (e.g. Custom user fields with none yet): the view menu ("All columns") and, on phones, the
  cards / table switch are hidden. The view menu stays when the chosen view's own filters hide every row, so it can be changed.

## 0.8.747 – Release gate
- Release gate: the full test run (smoke, every end-to-end test, the cross-test against nuBuilder Forte 4.9) passed.
- Help brought up to date since the last gate: password policy (sign-in methods, own password, tutorial security lesson), breadcrumb in
  the top bar, start page search row, admin role links and sorting; README features: password policy, jQuery 4.

## 0.8.746 – Start page search stays visible
- Start page (desktop, from 768 px): the search row with its buttons stays below the top bar while scrolling; on phones it scrolls
  away as before.

## 0.8.745 – Password policy
- Password policy: new page Settings → Sign-in & security → Password policy (admin right Security check, password again after 15 minutes).
  - Rules for every new password (user form, Change password, reset and welcome links, REST API): minimum length (at least
    $nuConfigPasswordMinLength), optional upper-case / lower-case / digit / special character (off by default, as NIST SP 800-63B and the
    BSI recommend), not the login, the name or the e-mail name. A checklist below the password fields ticks the rules while typing; a
    refused password names every broken rule. nuBuilder Forte's nu_check_password_policy still runs afterwards.
  - Known leaked passwords: Have I Been Pwned with k-anonymity (only 5 characters of the SHA-1 hash leave the server) and/or an offline
    list of the 10,000 most common passwords (fallback when the service is not reachable). Optionally also at sign-in: a leaked
    password must be changed right away (result remembered 30 days per password).
  - Regular change, off by default (best practice): users every 30–365 days, per access level another interval (the shortest of a user's
    levels counts), reminder 7 / 14 / 30 days before; expired = forced change after signing in. The globeadmin (password in nuconfig.php)
    only gets a reminder with a link to the nuconfig.php editor – never a lock-out.
  - "Try a password" checks a typed password against the rules (nothing stored).
- Help: new page Password policy (Users and rights).

## 0.8.744 – SQL Server: Adminer only
- SQL Server: phpMyAdmin is no longer offered – its library pack is not listed on Update → Libraries and in the installer's library
  step (also refused there), the Database buttons open Adminer. The Admin tools page explains it as a note instead of a warning that
  still named Tiny File Manager.
- Help: Tiny File Manager removed from the install, library pack and shortcut texts; phpMyAdmin marked as MySQL / MariaDB only.
  TODO.md: the outdated point "phpMyAdmin / Tiny File Manager on MSSQL" removed.

## 0.8.743 – nuHideHolders: button row, top bar, tabs
- nuHideHolders() / nuRemoveHolders() for form code: 0 = the row with Add, Back, Save …, 1 = nuBuilder Next's top bar (logo, search,
  user menu – only hidden, also by nuRemoveHolders, because its menus are needed), 2 = the tabs. nuBuilder Forte's 1 (breadcrumbs) is
  replaced by the top bar. Function reference updated; the open question is gone from TODO.md.

## 0.8.742 – Sample data page as list and detail
- Sample data page reorganised: the samples are listed on the left with their state at a glance (dot: installed / update available /
  not installed, version), the selected one opens on the right – Install or Open sample start page / Refresh at the top, tabs Overview,
  Contents, Logins and Maintenance (New passwords, Remove). New samples appear in the list automatically.
- Logins: users, access levels and descriptions as a table; passwords created by Install / New passwords open on this tab, masked until
  "Show passwords", each with a copy button. ?p=sample&s=<sample> opens a sample directly.
- Fix: the editor of page forms printed "Undefined variable $canDeleteForm" (since the form builder was replaced); Delete form is
  shown to the globeadmin again.

## 0.8.741 – jQuery 4 preparation
- jQuery 4 preparation: new page Settings → Code → jQuery (admin right Global code, password again after 15 minutes).
  - jQuery of the form pages: the bundled 3.7.1 (default), the bundled 4.0.0, or an own file the admin copies into custom/jquery/ on the
    server (never touched by updates; version read from the file; served through ?p=jqfile; falls back to 3.7.1 when the file is gone).
  - jQuery Migrate bundled: 3.6.0 for jQuery 3 (reports what jQuery 4 removes while still on 3.7.1) and 4.0.2 for jQuery 4. Modes: Off,
    Warnings (debug build; messages also collected per form and listed on the page, with count and Clear list) and Restore removed
    functions (production build, no messages).
  - Test as globeadmin: another jQuery and / or Migrate with warnings only for the globeadmin – all other users keep their settings.
- Compatibility check: new point J4 lists removed jQuery functions ($.trim, $.isArray, $.parseJSON, $.type …) and code Migrate warns about
  (.toggleClass() without a class, .unbind(), .delegate() …) in the application's JavaScript – grey, a preparation, not counted as open.
- nuBuilder Next's form runtime checked for jQuery 4 (no removed functions) and the whole end-to-end suite run twice on jQuery 4 +
  Migrate with warnings – all tests pass; the only messages came from jquery-confirm. jquery-confirm is now nuBuilder Next's build
  3.3.4-nu1: $.trim (removed in jQuery 4) replaced, .unbind / .click(fn) / .focus() shorthands (Migrate warnings) replaced.
- Page forms: vendor('jquery4', 'jquery.min.js').
- Help: new page "jQuery version and jQuery 4" (Administration), Compatibility check and bundled libraries updated.

## 0.8.740 – Bootstrap 6 preparation
- Bootstrap 6 preparation (developer mode only). nuBuilder Next stays on Bootstrap 5.3 until Bootstrap 6 is stable; nothing changes
  for users.
- Compatibility check: new point BS6 lists Bootstrap 5 markup in the application's code that Bootstrap 6 changes – responsive classes
  with the breakpoint inside the name (d-md-none → md:d-none, col-lg-6 → lg:col-6), offcanvas, accordion and window.bootstrap – in form
  and object JavaScript, HTML objects, form CSS, Setup and Global code. Shown grey as a preparation and not counted as open.
- Developer script dev/bs6_scan.php counts the same in nuBuilder Next's own files (totals, files with most hits, --files, --rule=).
- TODO.md: the Bootstrap 6 alpha facts (newer browsers only, ES modules without window.bootstrap, prefixed classes, drawer, details,
  dialog, token prefix) and the plan for the switch.

## 0.8.739 – Admin role form: links and sorting
- Admin role form: the rights link to their page (opens in a new tab), and the table sorts by right or by the chosen level (None /
  View / Change) – a sorted table is one list with the group as a tag, a third click on the title shows the groups again; kept per browser.
- German: the right for the log is called "Protokoll" (it had the same name as the audit trail).

## 0.8.738 – Open the admin role from the user form
- User form: next to the admin role a button opens the chosen role in a new tab (like the one of the access level); it follows the
  selection and is shown to users who may view admin roles.

## 0.8.737 – Breadcrumb in the top bar centred
- Top bar without logo: the breadcrumb next to the Home button is centred vertically with the buttons and the title.

## 0.8.736 – Title in Branding
- Branding: a Title field – the name of the application in the browser tab, on the sign-in page and in the top bar, without editing
  nuconfig.php (empty = nuBuilder Forte's $nuConfigTitle, shown as the placeholder). The switch reads "Show the title in the top bar" while
  the logo is not shown there ("next to the logo" otherwise).
- Setup wizard: saving the environment label no longer resets Branding → Show logo to "everywhere".

## 0.8.735 – Test for the reported list query
- Tests: the tester's list query (SELECT *, CONCAT(prefix, number, postfix) AS anumber FROM apartment with the column anumber) is
  a unit test now; checked against the database as well.

## 0.8.734 – Hide the logo by right-click
- Top bar: the globeadmin can right-click the logo to hide it – after a confirmation the logo shows only on the sign-in pages
  (as Branding → Show logo) and a message says where to show it again.

## 0.8.733 – Check & install in developer mode
- Update page in developer mode: "Check & install" next to Check package – checks the package and, when it is newer, installs it at
  once (backup without database, safe database columns added, sample data refreshed); anything that needs a decision (not newer,
  server requirement, missing library pack, integrity problems) opens the normal check with the reason. The tooltip says what it does.

## 0.8.732 – Searchable selects stay one line high
- Searchable selects (users list filters, other lists, design mode): a chosen value no longer makes the field two lines high – the search
  input stays on the same line, a long value ends with …

## 0.8.731 – List columns that name an alias
- Form lists: a list column that names an alias of the browse SQL's field list (SELECT CONCAT(a, b) AS full_name … with the
  column full_name) works – its expression is used, because the field list is replaced. A real column of that name in the FROM
  tables still wins (as in nuBuilder Forte); with a sub-query in FROM or an unknown table the name stays as it is (reported by a tester).

## 0.8.730 – Breadcrumb in the top bar without logo
- Top bar without logo: on a computer screen (from 768 px) the page's breadcrumb stands in the bar next to the Home button
  instead of above the page (the start page step is the Home button); on phones it stays in the page.

## 0.8.729 – Users list filters
- Users list: on desktop (from 992 px) every filter is 250 px wide with the same gap between all of them.

## 0.8.728 – Home button like the other tool buttons
- Top bar: the Home button keeps the look of the other tool buttons on the start page too (no grey fill).

## 0.8.727 – Wider start page search
- Start page: the search field is 180 px wider from 768 px on (phones unchanged).

## 0.8.726 – Multi-tenancy proposal in the To do list
- TODO.md: the multi-tenancy proposal (options A–F with a recommendation) recorded for the owner's decision.

## 0.8.725 – Documentation
- Documentation: IP access in the tutorial (Security lesson), in the sign-in rules and in the Security check page (its check line,
  the checklist for a live server); views in the tutorial's New form lesson; README feature list (IP access, one search list);
  TODO.md: points to verify for IP access and views on SQL Server.

## 0.8.724 – Search results by keyboard
- Start page search: ↓ / ↑ in the search field move the selection through the results (the first one is selected), Enter opens the
  selected result.

## 0.8.723 – Start page search as one list
- Start page search: one result list instead of "More results" above the filtered tiles – the matching tiles of the start page first,
  then pages and settings, own tiles, forms, procedures and reports that are no tile (forms, procedures and reports with their code);
  Enter opens the first result.
- Funnel button in the search field: choose what the search includes (tiles, pages and settings, forms, procedures, reports) – kept in
  the browser, the button is marked while something is left out; "Include everything" resets it.
- Search (also Ctrl+K): a form, procedure or report whose description has no letter or digit ("-", "....") is listed by its code.

## 0.8.722 – IP access
- IP access (Settings → Security → IP access, the globeadmin): allowed addresses / networks (203.0.113.7, 10.0.0.0/8, IPv6, # comments)
  for all access levels, exceptions per access level (Default / Any address / Own ranges) and a rule for the globeadmin (Same as all
  access levels / Any address / Own ranges). A user with several access levels (additional levels included) may work when any of them
  allows the address. Checked when signing in (password, auto-login link, one-time login link – before the second factor) and on every
  page (a session from an address that is not allowed ends); REST API clients keep their own "Allowed IPs", demo sessions are not
  checked, a globeadmin acting as a user is checked by the globeadmin's rule. Refusals are logged (Refused because of the IP address).
- Saving asks for the password again and is refused when the rules would block the globeadmin's current address; "Test an address"
  shows who could work from an address; locked out: php cron.php iprules off (the rules stay stored). Security check line "IP access".

## 0.8.721 – New form on a view
- New form on a view: views are listed with “(view)” after their name. Picking one suggests the key column (<view>_id, else the
  first column ending in _id, else id, else the first column), says whether the database can save changes to it (MySQL / MariaDB:
  information_schema.VIEWS; SQL Server: the view's text) and points out a key column with repeated or empty values. A view the
  database cannot save to switches the form type to Browse. Builder API: tables also returns views, columns returns view info.

## 0.8.720 – Documentation updated
- Documentation: the list of fields behind "Please check the highlighted fields" (Help → Working with forms), the advanced search
  in the tutorial lesson "Working with forms and lists" and in the README feature list (the help page on lists already had it).

## 0.8.719 – Advanced search for form lists
- Advanced search for form lists: the ▾ next to the search opens a panel to build conditions – a column of the list, a condition
  and a value, one row each, all / any. Text: contains, does not contain, equals, is not, starts / ends with, is one of / none of,
  empty / not empty; numbers: =, ≠, <, ≤, >, ≥, between, empty; dates: on, before, after, between, today, last 7 / 30 days, this
  month / year, empty. Works with any browse SQL (conditions on the list's own columns, values as parameters, MySQL and SQL Server);
  hidden and masked columns are not offered.
  - Active conditions as chips below the search (✕ removes one), Clear, the ✕ Back to all records; kept in the address (?adv=),
    paging, sorting, Print and Export.
  - My searches: save the search under a name per user and form, use it again, delete it.
  - Form code: nuNextAdvancedSearch() reads / sets the search (function reference); #ADV_SEARCH# in Before Browse.

## 0.8.718 – Check the highlighted fields: list of the fields
- "Please check the highlighted fields" after saving (users, access levels, permission items, webhooks, API clients, admin roles,
  custom user fields, notifications, My account …): the message can be clicked and then lists the fields with their messages
  (e.g. "Login name – Required."); a click on one opens its tab or folded section, scrolls to it and puts the cursor there.

## 0.8.717 – Smaller gap below the top bar on phones
- Phones (below 576 px): the gap between the top bar and the page is 4 px instead of 24 px.

## 0.8.716 – Notes
- Notes only: v0.8.715 is published as a pre-release on GitHub (dev/release-notes.md, development notes).

## 0.8.715 – Webhooks, release gate
- Webhooks (Admin tools → Webhooks, admin right "Webhooks"): after a record of the chosen forms is inserted, changed or deleted,
  nuBuilder Next calls a URL – n8n, Zapier, Teams, Slack or your own service. Also for CSV imports into a form's table.
  - The call is stored with the save (a failed save leaves none) and sent right after the page has answered; on an error it is
    tried again by the housekeeping (cron.php) after 1 min, 5 min, 30 min, 2 h and 12 h – 6 attempts; a refusal (HTTP 4xx) is not
    repeated. Tab Calls: every call with status, attempts and the receiver's answer; one call's page shows its body and attempts,
    "Send again" sends it once more. Calls are kept 30 days.
  - Signed: X-NuNext-Signature = sha256=HMAC-SHA256(secret, "<timestamp>.<body>"); the secret is shown once and stored encrypted
    with $nuConfigSecretKey.
  - Body: standard JSON (event, form, record_id, user, data, changed) or an own template with #column# and variables (Teams,
    Slack); Fields limit the columns sent; columns that look like passwords or tokens are always masked.
  - Only https addresses on the internet; private / local addresses refused (also via DNS, the address is pinned), no redirects,
    5 s timeout – the setting "Allow http and addresses in your own network" lifts it (n8n on your own server).
  - "Send test" sends one call with a sample record at once. Help page Webhooks, tutorial lesson, start page tile.
- Release gate: full test run (smoke, all end-to-end tests, the cross-tests against nuBuilder Forte). The end-to-end test of admin
  roles now expects the settings centre to open for a role with one of its settings pages (as since 0.8.702).

## 0.8.714 – Code snippets by scope
- Code snippets by scope: nuBuilder Forte's "Selectable in" (cot_scope) now decides where a snippet is offered – tab Snippets of the
  Insert menu in every code editor: Forms / Custom Code = the form's JavaScript, CSS and HTML (design mode, double-click editors),
  Setup / Header = Global code, SQL = SQL fields (they now get the Insert button with this tab), Procedures/PHP = procedures and PHP
  events. Snippets without a scope appear in the editors of their language, as before. Loaded on first opening the menu
  (?p=snippetlist, read only, for people who work in a code editor); "Manage snippets" opens Forte's snippets form for users with
  the right on it.
- Sample application 20: its three snippets get a scope (JavaScript → Forms / Custom Code, PHP → Procedures/PHP, SQL → SQL).
- Fixed: the unit tests (dev/tests/run.php) stopped early since 0.8.701 without being noticed – the language list tried to connect
  to the database from the command line. The language list no longer connects there, and release.py now needs the "all … tests
  passed" line.

## 0.8.713 – TODO.md updated
- TODO.md: the installer languages point updated – the interface is limited to the installed languages since 0.8.701.

## 0.8.712 – To do page: upload nunext-dev.zip
- To do page (developer mode): "Upload nunext-dev.zip" when TODO.md is missing, "Upload new" when it is there. Only TODO.md is
  taken out of the zip (top level or the nunext/ folder) and written; an existing TODO.md is replaced without asking; the uploaded
  zip is deleted right away. TODO.md can also be uploaded on its own, e.g. when the zip is larger than PHP's upload limit
  (checked in the browser first). A zip without TODO.md (e.g. nunext.zip) is refused. Logged as "TODO.md uploaded".

## 0.8.711 – Export button icon only on phones
- Export button of form browse lists (and system lists) on phones: the icon only, the word "Export" as tooltip and accessible name;
  from 576 px on it shows icon and text as before.

## 0.8.710 – No Export button without records
- Form browse lists and system lists: the Export button (HTML page, CSV, Excel) is hidden while the list shows no records,
  e.g. after a search without hits. On phones, the export entries of the ⋮ menu are hidden too.

## 0.8.709 – Logged-in users: filters on phones, folded Forte card
- Logged-in users on phones: the User and Status filters are hidden until the funnel button next to the search is clicked, as on
  the users list. They open at once while a filter is set. From 768 px on they are shown next to the search as before.
- Logged-in users: the nuBuilder Forte card is folded by default; its title (with the number of sessions) opens it.

## 0.8.708 – User menu tidied, side bar switch in Customise
- User menu: "Security", "System status" and "Side bar" removed. Administrators open Security and System status from their
  start page tiles (or Ctrl+K); users without an admin role keep Security in the user menu, since their start page may not have that tile.
- The personal side bar switch moved to the start page: Customise → Appearance → Side bar ("Show the side bar", only for you).
  The default for everyone stays in Settings → Look.

## 0.8.707 – Home button in the top bar without logo
- Top bar without logo: a Home button sits at the very left of the bar (every screen width) instead of Home in the user menu;
  the bar's own Home link is left out then. Branding hint updated.

## 0.8.706 – Compact top bar on phones without logo
- Phones: when the logo is not shown in the top bar (Branding → Show logo "only on the sign-in pages" or "nowhere"), the bar is
  compact – search, bell, theme and language stay in the bar instead of behind ☰, the pin is gone, and the user menu's button
  shows ☰ and opens the user (globeadmin) menu directly, with Home (and the bar's links for other users) at the top. Without a
  logo the user menu offers Home on every screen width.

## 0.8.705 – Installer: existing nuBuilder Forte database
- Installer on an existing nuBuilder Forte database (for the developer, undocumented like the variable): with an empty file
  _install/allow-existing-db the installer no longer refuses a database with nuBuilder Forte's tables – the content step shows
  the integrity check (problems need the tick), the written nuconfig.php gets $nuConfigAllowExistingNuDB = true, the origin is
  "nubuilder", and the safer defaults for new installations (record check, protected fields) are not set; the marker file is
  removed with the installer's other files. Install test covers both cases.

## 0.8.704 – Self-test page: sortable, Dev badge
- Self-test page: the Dev badge sits in the title next to (i); the result table is sortable (group, check, status – failed
  first –, details, ms; a second click reverses); "E-mail not set up" is shown as Skipped instead of a warning.

## 0.8.703 – Installer: test connection
- Installer: "Test connection" (step Database) stopped with "nuconfig.php not found – rename nuconfig-sample.php …" since
  0.8.701 – the languages of the installation were read from the configuration file that the installer is about to write.
  Before nuconfig.php exists every language is offered and nothing is read (NuLanguages); install test covers the button.

## 0.8.702 – Settings centre
- Settings centre: Admin tools → Settings is now one place for every setting – an overview, a side bar of sections
  (General, Look, Sign-in & security, E-mail, Data & logs, Code & includes, Updates & libraries, nuBuilder Forte,
  Configuration file) and a search over all settings (own settings, security settings, nuBuilder Forte's settings table and
  the variables of nuconfig.php; key /) that opens the page at the setting and marks it.
- Edited in place: languages, side bar for everyone, audit trail, how long notifications are kept, backups (SQL dumps kept,
  clean-up rule), update from GitHub. The big editors (Branding, Themes, E-mail, Security check, Global code, nuconfig.php)
  keep their pages, now inside the settings frame; nuBuilder Forte's settings list moved to the section nuBuilder Forte.
- The side bar default for everyone left the user menu (Settings → Look); the Settings tile lists the sections under ▾; each
  step of the setup wizard links to its section.

## 0.8.701 – Only the installed languages in the interface
- Languages of the installation: only the languages chosen in the installer ("Languages to include") are offered in the
  interface – language menus, sign-in page, user form, setup wizard, e-mail template languages; a stored or linked language
  that is not installed shows the default language. With one language (no variants) the language menu is hidden.
- Admin tools → Settings: new card "Languages" to add or remove languages later (users per language shown; an added language
  gets its welcome e-mail template at once, the built-in templates of removed ones are deleted; at least one stays; logged).
  Installations from before keep all eleven languages.

## 0.8.700 – TinyMCE full screen over the page
- WYSIWYG editor (TinyMCE) in full screen: the top bar, breadcrumb and record buttons were drawn over the editor and hid its
  menu and part of the toolbar – the absolute layout's own stacking layer (isolation, for content boxes behind objects) held
  the editor; it is lifted while an editor is in full screen.

## 0.8.699 – TinyMCE links open in a new tab
- WYSIWYG editors (TinyMCE) of forms start with link_default_target '_blank': new links open in a new tab by default (the link
  dialogue preselects it; form code can still pass other options to nuInitTinyMCE).

## 0.8.698 – Integrity check of the database before an update
- Integrity check of the database before an update: Check package now also looks at the existing tables for what would make
  the update fail or leave data unusable – Problems (missing core tables, views in place of tables, damaged tables, duplicate
  ids without a primary key, duplicate login names, missing setup row, database steps of a newer version, no right to change
  the table structure), Warnings (primary keys, empty ids, missing / smaller columns, storage engines, character sets,
  strict-mode traps, invalid JSON, references to deleted records, duplicate codes / object ids, a user with the globeadmin's
  login name) and Notes (MyISAM / utf8mb3 and oddities in nuBuilder Forte's own rows). Problems need the tick "go on anyway"
  (checked on the server, logged).
- The same check on request (Update → System → Database integrity), with php cron.php integrity [--json], on the database
  set-up page before "Create missing tables", and in the unattended update (problems stop it; option ignore_integrity).

## 0.8.697 – Dashboard form: access levels tab with group filter
- Dashboard form: the access levels are on their own tab "Access levels" (its title shows ticked / all), with a group filter
  when the levels have several groups – hidden levels keep their ticks; Save stays on the tab.
- Dashboard form: the description is saved again (its field name did not match what the save read).

## 0.8.696 – Sortable columns in the access levels of a form
- Access levels of one form (⋮ → Access levels…, design mode Tools): the column titles sort the list – level, Open and
  every button (ticked first), data mode and form type; a second click reverses the order.

## 0.8.695 – Themes: per access level folded
- Themes: the list "Per access level" is folded by default – a click on its title opens it; a badge shows how many access levels have a
  theme of their own.

## 0.8.694 – Unique theme names
- Themes: names are unique (also against the built-in themes, upper / lower case ignored). The name field in the editor says so while
  typing and Save refuses a name in use (also on the server); Duplicate and Import give a taken name a number, e.g. "Ocean (2)".
- Tests: e2e theme_names.

## 0.8.693 – Lists, access levels, security check, installer languages
- Users list: the filters Position, Department, Team and Status are at most 280 px wide; admin roles: "Has users" at most 200 px.
- Access level: a button next to Home form opens the chosen form in a new tab; the Users card shows each user's full name; the Form
  rights table sorts by a click on a column title (form, each right – ticked first –, data mode, form type), remembered per browser.
- Permission item: the users in the list on the right and "Show in the users list" open in a new tab.
- Security check: a click on the badge Problem, Check or OK shows only those checks; a second click shows all again.
- Compatibility check: procedures named under "Used in" are links that open the procedure in a new tab.
- Installer: new option "Languages to include" – the welcome e-mail templates are created only in the chosen languages (also by later
  updates); the interface keeps every language.
- Fixed: the installer page broke off after its first lines (since 0.8.632) – a fresh installation could not be started.
- Notes: v0.8.692 published on GitHub.
- Tests: e2e owner_693; dev/tests/install.js checks the language choice.

## 0.8.692 – Release gate (0.8.678–0.8.691)
- Release gate: full test run (smoke, all end-to-end tests, cross-tests against nuBuilder Forte 4.9) for 0.8.678–0.8.691.
- README: lists with filters and coloured badges, Clone as an unsaved copy, welcome e-mail preview, the access levels of a form in one
  dialogue, filters and links between users, access levels, permission items and the log.
- Ticket sample (version 4): the list's columns Requester, Category and Assigned to no longer use the browse SQL's table aliases, so
  nuBuilder Forte (which wraps such a browse SQL) shows the tickets too; refresh the sample to get it.
- Lists: a cell whose badge shows a label instead of the stored value keeps the value in data-nu-raw (used by the cross-test).
- Cross-test against nuBuilder Forte: badge labels compare by the stored value; the ticket list's other order in nuBuilder Forte is
  recorded as a known difference and its cells are compared per record.

## 0.8.691 – Samples as a showcase: badges, filters, links
- Sales sample (Refresh it on the Sample data page): orders show the status as coloured badges and have the filters Customer and Status
  (design mode settings, no code); the customer name opens the customer (the list's JavaScript); products show Active as a green / grey
  badge with the filter Category; customers have the filter Country and credit limits above 30,000 in red (nuBrowseStyleBadge with a
  test rule); in All objects the Select and Checkbox columns show labelled badges; the start form ends with a box "What to look at".
- Ticket sample: the ticket list also filters by Assigned to and Requester and shows overdue due dates as a red badge; the knowledge base
  shows Visibility as Public / Internal badges with the filter Category; categories show Active as a badge with the filter Team; the
  team's start page has a "What to look at" box.
- Help (Sample data) and tutorial describe what each sample list shows.
- Tests: e2e sample_showcase; new_form_levels counts the sales sample's levels (the ticket sample brings its own), sample_ticket runs before the logout test.

## 0.8.690 – Admin tool lists: log, audit, e-mail log, notifications, dashboards
- Log: new filter Object (users, access levels, forms, procedures, reports …), the record number opens the user, access level, form,
  procedure, report or permission item while it still exists, long details fold to three lines with "more".
- Audit trail: the filter User is a searchable select of the logins in the audit trail.
- E-mail log: the filter Tag is shown in the Default view (and translated), a recipient that belongs to exactly one user opens that user.
- Notifications → Manage is a system list: search, views, export, filters Status, Must confirm, level and period, a "Must confirm"
  badge, read count → read receipts, the ⋯ actions as before.
- Dashboards: the list is a system list with the filters On the start page and Access levels; the widget count opens the widgets.
- Form cloner / App cloner: the search above the saved settings appears only when there are more than ten.
- Update from GitHub: the update page looks again when the release it knows is not newer than the installed version and the last look
  is more than an hour old – the card no longer shows an old release as "older than installed" for up to a day after a new one is out.
- Tests: e2e admin_lists.

## 0.8.689 – Help and tutorial review points D1–D14
- Help: object types say "design mode" instead of "the builder" (suggestions, File System upload); lists: some views open with their
  filters shown; log: the filters Event, User, From / To and the Compact view's Period described; sample data: what to look at in the
  sample lists (filters, badges, dashboard row links).
- Function reference: "Also see" can name functions and a help section by hand – nuBrowseStyleBadge now links nuBrowseLoop and the help
  section "Badges in a browse column"; that section points to design mode's Show as badge.
- Tutorial: the ticket system in "Sample data" (four roles, what to try with each user), the welcome e-mail preview, Access levels… on a
  form as the quick way to give a form to several levels, Clone on nuBuilder Next's own pages, a task with nuBrowseStyleBadge rules,
  dashboard tables that open a record (nu_record_id, new tab).
- Notes: TODO.md has one short "please verify" list (SQL Server, live server, browsers, real data) plus the sections since the last gate;
  the older sections moved unchanged to dev/TODO-archive.md. CLAUDE.md "Where things stand" tidied (one line per release since the gate).

## 0.8.688 – Forms and code lists: filters, links, badges
- Forms list: new column Access levels (number of levels that have the form) – a click opens the dialogue to change them; the table opens
  in the database tool; filter Draft (forms with an open draft) shown by default.
- Procedures: filter Run (button / hidden / new tab), Category shown by default; the access count opens the Access levels tab.
- Reports: filters Source type and Source; the source links to its SQL builder query or procedure, the launch form to its form, the
  access count to the Access levels tab.
- SQL builder: the list is a system list (views, search, export) with filters SQL (from the builder / edited by hand) and Used by reports;
  the report count opens the reports list filtered to that query.
- E-mail templates: the list is a system list with filters Group, Category, Language, Form and Template, the form as a link and a badge
  "welcome" on the template the welcome e-mail uses.
- Files: filters Type (image, PDF, other) and Used by image objects, a column with the count that opens the file's Used by card.
- Items: filter Form shown by default, the form as a link. Formats: the Used number opens a menu of the forms using the format.
- Design mode, list columns: "Show as badge" with colour rules (is / contains / starts with / any other value → colour), stored in the
  column's sbr_json and drawn with nuBrowseStyleBadge before the form's nuOnLoad (nuBuilder Forte ignores it).
- New form wizard: a Filter tick per list column in the column list.
- Tests: e2e code_lists, design_list_badge; new_form_pick checks the filter; sample_ticket waits for its navigations.

## 0.8.687 – Users, access levels and permission items linked; admin roles list; sessions per user
- Users list: new filters Permission item (users who have it active) and Access level (also additional); Department and Team are
  shown in the Default view; the access level badge opens that access level. A filter set by a link from another page is shown even
  when the list view hides it.
- User form: the (i) record info has links Log of this user, Changes to this user (log) and Sessions of this user; the permission
  items' group filter is at most 450 px wide.
- Access levels list: the counts Form rights, Procedures and Reports open the level; new filter Can open form. Access level: the Users
  card links to the users list with every user of the level (also as additional level).
- Permission items: the Users count opens the users list filtered by the item; the item page lists its saved users with a search and
  Active / Archived / All, each opening the user, and links to the users list.
- Admin roles: a system list (search, list views, export, filter Has users); the Users count opens the users list filtered by the role.
- Logged-in users: filters User and Status (active / idle); a user with several sessions is one folded row with the number of
  sessions and End sessions (all of them except your own); the user name opens the user record.
- Fix: rows hidden by a filter stayed visible when they carried Bootstrap's d-flex (e.g. archived users of an access level).
- e2e test users_access_links.

## 0.8.686 – Log filters event and user
- Log: the filters Event and User are searchable selects (User lists the logins found in the log; it was a text field) and the filter
  row is open by default in the built-in views Default and All (saved own views keep their setting).
- e2e test log_filters.

## 0.8.685 – Permission items filter width, Log out position
- Permission items list: the group filter is at most 450 px wide (system list filters get the class nuLvFlt-<list key>).
- Logged-in users: the Log out button sits right of Refresh instead of at the far right of the title bar.

## 0.8.684 – Welcome e-mail preview
- User form: "Preview the e-mail before sending" below "Send welcome e-mail" (off by default, remembered per browser). With it on,
  Save first runs every check of the form (errors are shown as usual) and then opens the welcome e-mail instead of saving: recipient,
  Cc / Bcc of the template, a template to switch to (Automatic, every nu_send_welcome_email and read-only template, the other e-mail
  templates of the user form, the built-in text), the subject and the e-mail with all placeholders replaced. Click into the e-mail to
  change it or edit it as HTML. The set-password link stays #SET_PASSWORD_URL# until it is sent (the user does not exist yet) and must
  be kept. "Save and send" saves the user and sends the edited e-mail; Cancel goes back to the form without saving. Not offered while an
  own procedure nu_send_welcome_email sends the mail. Also for existing users (sending the welcome e-mail again).
- When sending fails, the e-mail log keeps the edited e-mail (with the placeholder instead of the link).
- Welcome templates: their Cc / Bcc are used (also without the preview).
- e2e test welcome_preview.

## 0.8.683 – Access levels of a form
- Access levels of one form: on the open form (list or record) ⋮ → Access levels…, and in design mode Form settings → Tools → Access
  levels, open a dialog with every access level – Open (the level may use the form), its buttons (Add, Save, Delete, Clone, New, Print),
  data mode and form type; search, group filter, Select all and a toggle per button column. A level that gets the form starts with Open
  only. Save writes only the changed levels into nuBuilder Forte's zzzzsys_access_form (the same rows as the access level page) and logs
  each one; the arrow opens the level. Needs the right to view access levels (changes: their Save right); with "Only the globeadmin
  grants admin rights" own levels and new admin-equivalent rights are refused as on the access level page.
- e2e test form_access_dialog.

## 0.8.682 – Ticket sample: filters, badges, attachments, row links
- Ticket sample (version 2 – Sample data → Refresh): the ticket list has filters for category, priority and status and coloured badges
  for priority and status (nuBrowseStyleBadge with rules); the attachments sub-form is on the Attachments tab (it was placed on
  Conversation by mistake), so files can be attached while a new ticket is written; the rows of "Due next" and "My latest tickets" open
  the ticket in a new tab.
- Dashboards: a table widget linked to a form makes each row open its record when the query has a column nu_record_id (the primary
  key, not shown). New widget option "Open in a new tab" for the title link and these rows (Ctrl+click / middle button always opens one).
- File fields: the remove button (×) lost its icon once a file was chosen – fixed.

## 0.8.681 – nuBrowseStyleBadge with rules
- nuBrowseStyleBadge(column, rules, options): badges of a browse column with colours by value. rules is either a map of exact values
  ({open: '#cfe2ff', closed: {bg: '#d1e7dd', color: '#0f5132'}}) or a list of rules – the first that matches wins: equals, contains,
  startsWith, endsWith, regex, test: (value, row) => …, default: true; each sets bg, color, border (any CSS colour, or '$value' = the
  cell's value as colour), class (e.g. text-bg-danger), label, icon (Bootstrap Icons), title or badge: false; ignoreCase per rule or for
  all. With only bg the text colour is chosen for contrast. Without rules it works as before; nuBuilder Forte ignores the extra parameters.
- Help: JavaScript functions → Badges in a browse column; function reference with examples. e2e test browse_badge_rules.

## 0.8.680 – Clone as in nuBuilder Forte
- Clone works as in nuBuilder Forte on nuBuilder Next's own record pages: procedures, reports, SQL builder, permission items, e-mail
  templates, files, items, prompts and the saved settings of the Form cloner and App cloner. *Clone* now opens an unsaved copy (free code,
  access levels, report layout, query, stored file) with the badge "Clone – not saved yet" and a red Save – nothing is stored until Save.
  Before, Clone saved the copy at once.
- Users and access levels (already unsaved copies) show the same badge and red Save; leaving a clone asks before the copy is lost.
- e2e test record_clone.

## 0.8.679 – Ticket system sample
- New sample application: a ticket system for a support desk (Admin tools → Sample data, its own card next to the sales sample).
  Four roles with their own start pages – customers (report problems, follow and answer their own tickets, rate the solution),
  1st-level agents, a 2nd-level specialist and the team lead; tickets with automatic numbers, SLA due dates from the category,
  a conversation sub-form with internal notes customers never see, attachments, a knowledge base, row-level security through the
  browse SQL and Before Edit, field access rules, permission items, three e-mail templates sent after saving, notifications on
  assignment and escalation, the buttons "Take ticket" and "Escalate", two dashboards, a PDF report and 60 sample tickets whose
  dates are moved to today when installed. Built entirely with design mode – open any form with Design to see how it is made.
- Further samples are stored as JSON (install/samples/<key>.json) and installed / removed exactly by NuSampleSet; the developer tool
  dev/sample_capture.php captures an application built in design mode with readable ids.
- Fixed: adding a sub-form object to a form draft in design mode failed on servers that show PHP warnings (no answer, nothing added).
- Fixed: a dashboard on a form that the user's role may not see answered with an error (403) in the browser console; it is now
  hidden quietly.
- Release gate: the update check and library requirement tests now run with the last built package.
- Help: Sample data describes the ticket system; README lists both samples.

## 0.8.678 – Notes: v0.8.677 published
- Notes: v0.8.677 published on GitHub (pre-release); the release notes template records it as the last published release.

## 0.8.677 – Release gate (0.8.648–0.8.676)
- Release gate: the full test run (smoke, all end-to-end tests, the cross-test against nuBuilder Forte) for 0.8.648–0.8.676.
- Documentation brought up to date first: help pages, tutorial (design mode instead of the builder in the nuBuilder Forte lessons, New
  form column choice), README feature list, the open points list.

## 0.8.676 – Form info: browse SQL larger view and edit
- Form info (i) → Browse SQL: two new buttons next to Copy – "Show larger" opens the SQL in a large dialogue (with Copy and Edit),
  "Edit the SQL (new tab)" opens the form's list in design mode in a new tab with the code window on the browse SQL.
- Design mode links can name the code part to open first (&dswork=code&dsitem=<column>).
- Dialogues opened from a toolbar dropdown are no longer covered by their own dark backdrop, and the dropdown closes.

## 0.8.675 – New form: choose columns and their order
- New form on an existing table: next to "Create an object and a browse column for each table column" a folded area "Choose
  columns and order" lists the table's columns – untick the ones you do not need, type your own labels (the default label is shown
  as a placeholder), choose which go into the list, and change the order by dragging a row (grip), with the arrows or Alt+↑ / Alt+↓.
  "All columns" / "All in the list" tick or clear everything, Reset goes back to the default.
- The new form gets only the ticked columns as objects, in that order, and list columns exactly as ticked. Without opening the
  area nothing changes: every column (without an auto-increment key) and six list columns, as before.

## 0.8.674 – New form: select all access levels, group filter
- New form → Access for access levels: a "Select all" checkbox above the list ticks or clears all levels shown (shows a partly
  ticked state when only some are ticked).
- A group filter (the access levels' group, sal_group) next to it shows only the levels of one group; it appears when at least one
  access level has a group. Levels ticked in another group stay ticked, a counter shows "x of y selected".

## 0.8.673 – GitHub update check interval
- Update page → Update from GitHub: the Settings button now sits right after the title instead of at the far right edge.
- "Look once a day" became "Check for updates automatically" with a dropdown: Never, Once a day (default), Once a week, Once a month.
  The info line shows the choice ("checks once a week"); the housekeeping looks again only when that time has passed (library packs
  follow the same interval). Existing settings are kept: the former switch on = Once a day, off = Never.
- Settings form laid out in one row: repository, interval, pre-releases, Save (stacked on phones).

## 0.8.672 – Design mode: column menu of the list
- Design mode on the list: a right-click on a column title opens the column menu, as in nuBuilder Forte – the object name (click to
  copy), Properties…, Rename…, Align (left / right / centre), Width (type and Enter), Filter, Move left / right, Hide / Show, Delete;
  same look and keys as the form's object menu; Ctrl + right-click keeps the browser's menu.

## 0.8.671 – Design mode: Structure filters, shortcuts
- Design mode → Structure: filters by tab and object type below the search; tab sections fold with a click on their title (with the
  number of their objects); a search or type filter shows the matches anyway.
- Design mode keys: Ctrl/⌘ + arrows move the selected objects by 20 px (all four directions), F2 opens a rename dialog (label and ID;
  on the list the column title), Tab / Shift+Tab select the next / previous object in tab order, Ctrl+C / Ctrl+X / Ctrl+V copy, cut
  and paste objects with their properties and events (onto the open tab, also of another form), Ctrl+Z undoes the last change,
  Ctrl+S says that every change is saved at once, ? (or the keyboard icon at the bottom of the icon bar) lists all shortcuts.

## 0.8.670 – The form builder replaced by design mode
- The form builder is replaced by design mode: every form is designed where it runs. Links to the builder (forms list, bookmarks,
  shortcuts Ctrl+Shift+A / H / F / O, Data access and Form AI "Back", the compatibility check, procedure / report usage lists) open
  design mode – the object, Code, History, Structure or Add when the link asked for it, the list for browse-only forms.
- The New form wizard opens the new form in design mode (browse forms on their list, page forms in their own editor); the switch
  "Open the new form in design mode" is gone. Form AI opens the created form or the draft of a change in design mode.
- Page forms keep their own editor. The builder API stays and is design mode's API.
- Draft saves of objects check the icon length and trim the object ID as live saves do.
- Help: "Working in the form builder" became "Designing a form"; the tutorial, README and the other help pages speak of design mode.
- Tests: the builder's UI tests were removed or moved to design mode (arrange, icons, searchable lists, Change column, access 9, User
  Home, Form AI); compat.js checks a published draft whose change was undone leaves nuBuilder Forte's rows unchanged.

## 0.8.669 – Design mode: all settings, the list, tools
- Design mode: all form settings in the panel – description, code, group, type, status, breadcrumb title, table, primary key, the list's
  rows per page and redirect form, layout, "Show tab order"; tools: Change with AI, Data access, Delete form (with its table).
- Design mode: every object property – formats with the format designer, text masks, datalists, nuScroll, auto-number start, file target
  with the Uppy template, display procedure, lookup table / JavaScript / After Browse PHP, sub-form table and Add / Delete rows, chart
  settings, image file, run record id and filter, grid row / column / content box, HTML attributes with the attribute editor.
- Design mode: Change column… in an object's tools; the password confirmation leads back to design mode.
- Design mode on the list: Design on a form's list page – click a column title, change title / display / format / width / alignment /
  filter, drag or move columns, add and remove them; all in the draft.
- Sub-forms: "Design the sub-form" opens the sub-form's own form in design mode.
- Steps 3–5 of replacing the form builder (plan in TODO.md).

## 0.8.668 – Design mode: code, history, changes of the draft
- Design mode: Code in the icon bar – the form's JavaScript (browse & edit, edit, browse), CSS, the PHP hooks and the browse SQL in one
  full-width editor with the code editors' toolbar; dots show which parts hold code and which are changed; Save / Ctrl+S saves all of
  them into the draft; going back to the form reloads it so the new code runs.
- Design mode: History – the saved states of the form with Compare (to now, or to the draft) and Restore (without an open draft).
- Design mode: Changes of the draft (button in the bar) – what the draft changes against the published form, code line by line, the
  checks before publishing and a warning when the published form was changed meanwhile.
- Publish in design mode shows the summary of the changes; after a change of the published form it overwrites only with the typed
  form code (as in the builder).
- Builder API: history.diff. Fix: the safe mode button is announced as a toggle button (accessibility).
- Step 2 of replacing the form builder (plan in TODO.md).

## 0.8.667 – Design mode for users with form rights, safe mode
- Design mode for everybody with the save right on the form builder, not only the globeadmin. The builder's limits stay: only the
  globeadmin renames or deletes tabs (greyed in the tab menu), Publish needs the admin right "Publish form drafts", changes of a
  published form go into a draft. The object menu (right-click) works in design mode for these users too.
- Safe mode in design mode (shield button in the bar, ?safe=1): the form opens without its own JavaScript, CSS, Before Edit PHP,
  Setup header / include and scripts of HTML objects – to fix a form whose code breaks the page.
- Step 1 of replacing the form builder with the designer (plan in TODO.md).

## 0.8.666 – Design mode: navigation bar menus above the designer
- Design mode: the menus of the navigation bar (light / dark, language, user) open fully above the designer – the design bar,
  the properties panel and the Structure / Add panels now sit below the navigation bar.

## 0.8.665 – Design mode without reloads, content boxes, code window
- Design mode no longer reloads the whole page after a change (adding an object, access, tab, type, tabs, Undo, Publish …):
  only the form's body is drawn again, the selection, tab and scroll position stay. The form's own JavaScript does not run again
  until the new "Reload the form" button in the bar.
- Content boxes: selected by a click on their title or frame and dragged by them, like the other objects – the objects inside a
  box stay selectable (design mode and the form builder preview).
- Code fields in the properties panel (options and display SQL, HTML, calculation, access condition, the events' JavaScript)
  have a button next to their label that opens a larger code window with CodeMirror, the code editors' toolbar and, for SQL and
  HTML, the # menu of hash variables.

## 0.8.664 – Design mode: live properties, fixed gaps, object menu
- Design mode: label, top, left, width and height change on the form while you type in the properties panel; Esc puts the
  saved value back. The change is saved once (Enter or leaving the field), and a label change no longer reloads the page.
- Arrange with a fixed gap: "Horizontal gap" and "Vertical gap" (px) with Apply – in the design mode panel and in the form
  builder preview's Arrange panel. The first object stays, each next one follows at exactly that distance; horizontally the gap
  is measured to the next object's label, so labels never overlap. The gaps are remembered in the browser.
- Design mode: right-click an object for the form's object menu again (properties, rename, actions, access, alignment,
  validation); its changes go into the draft like the panel's.

## 0.8.663 – Form designer: structure, add, tabs, full panel, new form in steps
- Form designer, stages 2–6 (design mode on the form, the globeadmin):
- Icon bar on the left: Structure (Ctrl+K) lists the tabs and their objects – search, click to select, drag to change the order
  or onto another tab; Add lists the table's columns that are not on the form yet (with a matching type) and every object type –
  click adds at the bottom of the open tab, drag places it where it is dropped. A new object without a column in the table gets
  the offer to add it. Ctrl+D duplicates the selected objects with their events. On phones both are buttons in the bar.
- Tabs on the form: double-click renames, "+" adds a tab, drag reorders; right-click for Hide / Show, Hide for users, Move left /
  right and Delete. Hidden tabs are shown faded while designing.
- Properties panel: lookup, sub-form and run objects choose their form, procedure or report in searchable lists; dates, numbers
  and calculations their format; "Edit events…" edits an object's events in a dialog; new Style section (alignment, icon, style
  type and value, HTML attributes); several objects get an Arrange section (align, space, same size, up / down) and their tab;
  one object gets Order (up / down). The designer's floating Arrange panel is not shown in design mode any more.
- Phones: the properties panel is a bottom sheet with its sections as tabs.
- New form in three steps – Form, Table and fields, Layout and access; Next checks each step. The globeadmin's new form opens in
  design mode on an empty record (switch in the last step).
- Fixed: a new object added in a draft no longer shows PHP warnings about missing fields in the preview.

## 0.8.662 – Form designer: design mode on the form (stage 1)
- Form designer, stage 1: design mode on the form itself. On a record the globeadmin clicks Design in the form's toolbar; the
  form stays as it is (data, tabs) and gets a bar at the top and a properties panel on the right (a bottom sheet on phones).
- Objects are selected, moved and resized on the form (Ctrl+click, box selection, arrow keys, Arrange panel, Delete with a
  question); buttons and links do not run while designing; objects the form's JavaScript hides are shown faded with
  "Hidden by form code".
- Properties panel: Content (ID / field, label, input type, options, HTML), Behaviour (access, validation, events) and Layout
  (position and size in absolute layout, column width in auto / grid, tab), with "More settings" for the rest; the form's
  description, code, table and layout when nothing is selected; common access and validation for several objects; a link to
  all properties in the form builder.
- Changes of a published form go into a draft, started by the first change (an open draft is continued): users keep the
  published form until Publish (with a change note); Undo and Discard in the bar. A form never published is changed directly.

## 0.8.661 – Form builder: Delete key with confirmation
- Form builder: the Delete key (or Backspace) deletes the selected objects – the object open on Objects, or all objects
  selected in the preview – after a question that names them. In a field or code editor the key works as usual.

## 0.8.660 – Form builder: open the chosen form
- Form builder → object: next to the form of a lookup, a sub-form and a run object (form) a button (↗) opens that form in the form
  builder in a new tab – as the access level on the user form; it follows the choice and is greyed out while none is chosen.
- Help: Form builder – working with objects.

## 0.8.659 – Label menu on User Home
- Form pages: the label menu of the globeadmin (right-click on a label or button – Rename…, Actions, Access, Align, Validation) also
  on nuBuilder Forte's User Home (nuuserhome), whose objects the form builder edits; other nuBuilder Forte system forms still have none.
- Help: Hash variables and the label menu.

## 0.8.658 – Welcome e-mail templates, start page columns 1–4
- Welcome e-mail as in nuBuilder Forte: nuBuilder Next ships its own read-only e-mail template nu_send_welcome_email_template (group
  nunext, one per language – the text of the welcome e-mail with the "Set password" button, linked to the user form for the
  placeholders). Clone it under E-mail templates – the copy is called nu_send_welcome_email, can be changed and is used from then on.
  Order: own procedure nu_send_welcome_email → own template nu_send_welcome_email → the read-only template in the user's language
  (otherwise English) → the built-in text (only while the templates are missing).
- The templates come with this update (step 0028) and are added again whenever one is missing; they are never changed, and a nuBuilder
  Forte update keeps them (ids nx_welcome_…).
- nuBuilder Forte's shipped rows are not used for it: its template (group nubuilder, "Temporary OTP Password") and its procedure
  template send the password itself; a procedure nu_send_welcome_email shipped with nuBuilder Forte (id "nu…", its example) is ignored –
  only an own procedure counts. Opening Forte's template says so.
- User form: ticking "Send welcome e-mail" names the read-only template when it is the one used. E-mail templates: the read-only
  templates of nuBuilder Next say "nuBuilder Next's welcome e-mail" instead of "shipped with nuBuilder Forte".
- Help: Users – welcome e-mail.
- Start page: the tile "Configuration file (nuconfig.php)" is called "Configuration file"; nuconfig.php is named in its description
  (shown on mouse over when descriptions are on). The page itself keeps the full title.
- Start page → Customise → Appearance → List: *Columns* 1, 2, 3, 4 or Auto (before: 1, 2, Auto). 4 columns need at least 900 px for
  the tiles (else 3), 3 and 4 at least 640 px (else 2), below 560 px one – the start page is at most 1100 px wide.
- Test: sessions_idle counts every session idle for longer than 4 hours (a long test session failed it).

## 0.8.657 – User form: welcome e-mail always shown
- User form: *Send welcome e-mail* is always shown – greyed out while e-mail is not set up (no SMTP host, no $nuConfigMailLog); its (i)
  then says "Set up e-mail first" and, with the right to the e-mail settings, a link *E-mail settings* leads there. Before, the
  switch was hidden without a word.
- Help: Users – welcome e-mail.

## 0.8.656 – New form: primary key help as (i)
- New form → New table: the help for *Primary key* (nuBuilder Forte ID or UUID, empty = <table>_id) is the tooltip of an (i) next to
  the label instead of a line below the field.

## 0.8.655 – Logged-in users: 1 hour in the singular
- Logged-in users: the confirmation of "Log out idle users" for more than one hour now says "1 hour" (before: "1 hours") – own text
  in all languages.

## 0.8.654 – Logged-in users: Log out menu at every width
- Logged-in users: the one *Log out* button with its menu (idle users with one entry per time, all others, everyone incl. me) is now
  used at every screen width; the time choice and the three separate buttons are gone. Each entry still asks first.
- Help: Logged-in users.

## 0.8.653 – Logged-in users: Log out menu on phones
- Logged-in users on phones and narrow screens (below 768 px): one *Log out* button with a menu instead of the time choice and three
  buttons – *Log out idle users* with one entry per time (> 1 h, > 2 h …), *Log out all others*, *Log out everyone (incl. me)*; each
  asks first, as before. Wider screens unchanged.
- Help: Logged-in users.

## 0.8.652 – Start page: Hide tile in the tile menu
- Start page: the right-click / long-press menu of a tile has *Hide tile* below *Add to favourites* – on the admin start page it takes
  the tile off the layout as Edit tiles and groups does (for everyone who uses that layout); on a user's start page *Hide for me*
  hides it for that user only, as Personalise does. Same rights as the favourites in that menu. Afterwards a message with *Undo* puts
  the tile back in its group and place; it shows once.
- Fix: a layout saved for the first time (the built-in layout becomes a stored copy) is also the current one for the rest of that request.
- Help: Navigation – favourites and hiding by right-click.

## 0.8.651 – Own lists: column widths by dragging
- nuBuilder Next's own lists (users, forms, procedures, reports, log, audit trail …): column widths by dragging a column title, as in the
  browse lists – mouse, pen or finger, at least 40 px, a click without moving still sorts. Kept per list and list view while paging,
  sorting and searching in that browser tab, never saved (the column widths of a saved list view stay as they are); narrow cells end with …
  Columns without a title (buttons) keep their width.
- Browse lists and own lists use one helper (nuColResize in assets/js/nuapp.js); the CSS moved from nuform.css to nuapp.css.
- Help: Lists – column width also for the own lists.

## 0.8.650 – Browse lists: column widths by dragging
- Browse lists (forms and lookups): column widths can be changed by dragging a column title to the left or right, as in nuBuilder
  Forte – with the mouse, a pen or a finger, at least 40 px; the right edge of a title shows the resize cursor. A click without moving
  still sorts. The widths stay while paging, sorting and searching in that list (for the browser tab only) and are never saved; a
  new tab starts with the form's widths. A narrowed column ends with …
- nuDisableBrowseResize() (nuBuilder Forte) switches it off from the form's JavaScript; nuSetBrowseColumnSize() keeps working with
  changed widths.
- Help: Lists – column width; function reference: nuDisableBrowseResize().

## 0.8.649 – Permission items: copy from another user
- User form → Permission items: new button *Copy from user…* – takes over the permission items of another user. The dialogue lists
  the users with at least one item (searchable, with their number of items) and says how many of the chosen user's items are not
  ticked yet; *Replace* ticks exactly that user's items, *Add* keeps the ticked ones and adds theirs. Nothing is saved until *Save*;
  *Undo* goes back as after *All* / *None*. Only active items are copied.
- Help: Users → Permission items describes the copy.

## 0.8.648 – Notes: v0.8.647 published
- Development notes: v0.8.647 published on GitHub (pre-release); the release notes template now counts from it.

## 0.8.647 – Release gate (0.8.621–0.8.646)
- Release gate (0.8.621–0.8.646): full test run – smoke, all end-to-end tests and the cross-tests against nuBuilder Forte.
- Form builder: the objects list and the preview stay below the sticky header row again while the page scrolls (the view grid gave
  their columns no room to stick), and the preview's height leaves room for that row – the top of the preview and the Arrange panel
  were hidden under the header on windows up to ~900 px high.
- Development notes: state since the last gate.

## 0.8.646 – Docs check
- Documentation, README and the development notes checked and brought up to date (designs, form builder, cloner, AI, tutorial versions,
  database set-up, branding logo; CLAUDE.md: NuDbState, state since the last gate).

## 0.8.645 – Database set-up when nuconfig.php was written by hand
Database not set up (nuconfig.php written by hand or copied from nuBuilder Forte): nuBuilder Next now checks once per session whether
  the database is ready instead of failing with "Base table … not found" / "Unknown column". The sign-in page shows a hint, users
  cannot sign in, the globeadmin is sent to the new page Set up the database (?p=dbsetup; also reachable with the setup token from
  _install/setup-token.txt or install.allow):
  empty database → nuBuilder Next's install scripts or (MySQL) a nuBuilder Forte SQL dump of any 4.x, brought to 4.9;
  tables missing → "Create missing tables" (adds only what is missing);
  nuBuilder Forte older than 4.9 (4.9 columns missing) → explained (new empty database + dump, or Forte's own update), nothing changed.
  The globeadmin's sign-in no longer creates the own tables on a database that is not ready (core/nudbstate.php NuDbState).
Existing nuBuilder Forte database (still blocked): the notice now says how to go on.
Update from GitHub: the error names the real reason (not signed, signature not valid, not a package, PHP zip missing) instead of
  always "no valid signature"; without PHP sodium the download is kept and Check package warns, as for an uploaded zip.
Security check: PHP extensions for updates (zip, sodium).
Docs: installation, updating, README. e2e: db_setup.

## 0.8.644 – Permission items: always Assigned on open
User form → Permission items: always opens on "Assigned" – also for a user without any items (a hint says to choose "All items"), after a reload and after the browser's back button (the browser no longer restores the last choice).
Docs: users. e2e: user_perm_state.

## 0.8.643 – Themes: use for me, complete export
Themes: "Use for me" on every theme – the globeadmin can always pick any theme for himself (also when users may not choose; also in the light / dark menu); other admins when users may choose. Badge "Yours" marks the theme you see, ⋯ → "Stop using for me" goes back.
Themes → Export: the JSON holds every colour, light and dark – the theme's own values plus nuBuilder Next's for the rest (colours that follow the accent follow the theme's accent); other values as far as the theme sets them. The built-in nuBuilder Next theme no longer exports an empty file.
Docs: themes. e2e: theme_mine.

## 0.8.642 – Sticky button row, permission filter
Record and form pages: the row with breadcrumb / title and the buttons (Back, Save, Delete, ⋮ …) stays at the top while scrolling – desktop and mobile; a thin line below it once it sticks. Sticky side panels (help, previews, field lists, builder sidebar), anchors and the tab-sections jump stop below it; a form-draft banner is taken into account.
User form → Permission items: new selection Assigned (default) / All items / Not assigned; a user without any items opens on All items. The selection applies when chosen, so an unticked item stays in view until it changes.
Start page: the User Home icon (house) is aligned with the star next to it.
Docs: editing records (sticky row), users (permission filter). e2e: tests adapted to the permission filter.

## 0.8.641 – Pinned menu pin: light look
- Pin of the ☰ menu when pinned: a grey (filled) pin on a light background instead of the filled grey button.

## 0.8.640 – Lighter grey for selected buttons and badges
- Light mode: pressed / selected grey buttons (the pin of the ☰ menu, Active / Archived / All, tutorial Basic / Advanced …) and grey
  badges (counters) use a lighter grey (#8a939b instead of #6c757d).

## 0.8.639 – Arrow for tab sections
- Tabs with several cards show a small ▾ next to their name, so it is visible that they have a sections menu; a tap on the ▾
  opens it at once (as the long tap / right-click).

## 0.8.638 – Tab sections on a long tap
- Tabs with several cards (e.g. General of the user form): a long tap on the tab (right-click on a computer) lists its sections –
  Person, Login credentials, Access & roles, Account settings …; a tap opens the tab and scrolls to that card, which lights up
  briefly. Help: Phones and small screens.

## 0.8.637 – Pin for the ☰ menu
- Top bar on phones and tablets: a pin button left of the user button keeps the ☰ menu open on every page (kept in this browser);
  click it again and the menu closes as before.

## 0.8.636 – User button on phones: icon only
- Top bar on phones (inside the ☰ menu): the user button shows only its icon, without the name – the name stays as tooltip.

## 0.8.635 – Tutorial: Coming from nuBuilder Forte
- Tutorial: a third tutorial "Coming from nuBuilder Forte" for people who know nuBuilder Forte – part "What works differently"
  (same database and code, start page and navigation, forms at work, form builder, code, users / rights / settings, reports and SQL
  builder) and part "New in nuBuilder Next" (security and sign-in, audit trail / log / notifications, working with data,
  integration, operation), 13 lessons with links to the pages and the documentation.
- The tutorial's start screen offers the three tutorials (Basic, Advanced, Coming from nuBuilder Forte); the buttons at the top
  switch between them, lessons done stay done. A link to a lesson of another tutorial opens it with a note and a switch button.

## 0.8.634 – Header layouts to try (developer mode)
- Temporary, developer mode only: user menu → "Header layout (test)" switches the header of the pages (breadcrumb, title, buttons)
  to the variants of the layout mockup – A: title and buttons in one row; B: the breadcrumb is the title; C: Save + ⋮ menu (on
  phones Save in a bar at the bottom); D: header stays visible while scrolling; E: C + compact spacing; "Today" goes back. Works
  on record pages, form pages and lists; the choice is kept in this browser. Buttons in the ⋮ menu stay in the page (hidden), so
  form code that uses them keeps working. Will be removed once a layout is chosen.

## 0.8.633 – Form cloner, attached Save, AI tables, object menu
- Form cloner (renamed from Cloner – clearer next to the App cloner): "Only create SQL (dump), do not clone" is ticked by default;
  a tile of its own on the start page (Admin tools, group Data) – before it was only in the ▾ menu of Forms ("Clone form") and in
  the forms list.
- nuAttachSaveButtonTo(id, dx, dy, height, width, fontSize) as in nuBuilder Forte: Save 15 px below the object (dx / dy shift it),
  in the given size and font size, on one line (the icon goes when the label needs the room). In the absolute layout the tab grows
  when the button would end below it – before it was cut off.
- Change / new form with AI: "Tables in the prompt" below the description – a searchable choice of several tables (the form's own
  table preselected); only those tables and their columns go into the prompt. None chosen = all tables, as before.
- Form builder: Clone object, Change column… and Delete object left the toolbar – they are in the ⋮ menu of each object in the
  objects list.

## 0.8.632 – Themes
- Themes (Admin tools → Themes): the look of nuBuilder Next's pages and of the forms of your application. Five built-in themes –
  nuBuilder Next, Forte Classic (close to nuBuilder Forte 4.9), Corporate, Soft, High contrast – and own ones: Duplicate makes an
  editable copy. Values: accent colour, page / card backgrounds, text, borders, corner radius, shadow, font (system fonts), font
  size, density, top bar, buttons of the pages (also nuActionButton), fields and labels, required mark, tabs (underline, boxes as in
  nuBuilder Forte, pills), lists, and the buttons and labels of forms. Every colour for light and dark mode – empty keeps nuBuilder
  Next's own colour.
- Editor with a live preview (top bar, buttons, fields, tabs, a list and a form, light / dark) and warnings for text that is hard to
  read. Export as JSON file and import.
- Who uses which theme: a theme for everyone (also on the sign-in pages), a theme per access level, and optionally users choose
  their theme from the allowed ones in the menu next to light / dark ("As set for me" goes back).
- Own CSS (Global code, Setup → Style, a form's Style) still wins over a theme. The accent colour moved from Branding into the
  themes: one set before becomes the own theme "My theme", used for everyone (database step 0027).
- Help: new page Extended features → Themes.

## 0.8.631 – nuActionButton class for form code
- nuBuilder Forte's CSS class nuActionButton now has a look of its own: buttons that form code creates itself
  (e.g. $('<button class="nuActionButton">')) get nuBuilder Forte's size and spacing (31 px high, 8 px left margin, light surface,
  thin border, rounded corners), in light and dark mode; span.nuActionButton and .nuActionButtonIcon as in nuBuilder Forte.
  A rule .nuActionButton { … } in Setup → Style, the form's Style or Global code still wins. nuBuilder Next's own buttons that
  carry the class are unchanged.

## 0.8.630 – Branding: Show logo
- Admin tools → Branding: new setting "Show logo" – everywhere (top bar and sign-in pages, as before), only on the sign-in pages,
  or nowhere. Applies to an own logo and to nuBuilder Next's. Without a logo in the top bar the title stands there when "Show the
  title next to the logo" is on; Home is then reached through the menu. The preview follows the choice.

## 0.8.629 – E-mail settings: Export / import menu
- E-mail → Settings: "Copy settings" and "Paste settings" are now in one button "Export / import" with a menu, next to Save. New
  entry "Download settings (file)": the same JSON as Copy settings, saved as smtp-settings-<server>.json – without the password;
  its content can be pasted again with Paste settings.

## 0.8.628 – Reset database (developer mode)
- Admin tools → Reset database (developer mode only, `$nuConfigDevMode = true`, MySQL / MariaDB): deletes all tables and views of the
  database and imports a nuBuilder Forte (4.x) SQL file – nuBuilder's nubuilder4.sql (any 4.x, brought to 4.9) or a complete dump of a
  nuBuilder database with the application's tables (.sql, .sql.gz or .zip from _install/, _update/, the nuBuilder Forte folder or an
  upload). Then nuBuilder Next's tables are created as in a new installation; the database counts as set up by nuBuilder Next.
- The file is checked first (nothing changes): what it creates, and the list of every table that would be deleted. Only plain
  statements are allowed, as in the installer. Options: a backup of the whole database first (ticked) and the sample application
  afterwards. The database name must be typed to confirm. You stay signed in; "Open the setup wizard" sets up the rest – nuconfig.php,
  files and backups are not touched. The reset is logged.
- Command line: `php cron.php reset --sql=<file> [--check] [--backup] [--sample] --yes` (developer mode only).
- Help: new page Administration → Reset database.

## 0.8.627 – Key for unique fields
- Unique fields show a small key after the label instead of the blue ◆ – after the red * when the field is also required
  (Code * 🔑). The key has its own tooltip: "Must be unique – no other record may have the same value." or "Required, and must be
  unique – …"; it can be reached with the keyboard. The * keeps its tooltip "Required field". Edit forms, form sub-forms and grid
  sub-form column titles; the legend below forms is gone. The validation itself is unchanged.
- nuBuilder Next's own pages show the key at their unique fields too: login name and code of users, codes of access levels, admin
  roles, procedures, reports, files, dashboards, prompts, SQL builder queries, custom user fields, App cloner configurations, page
  forms and new forms, permission item idents.
- Help → Validation: a table of the required and unique fields of every nuBuilder Next page.

## 0.8.626 – Unique user code
- Users: the code is unique – the user form, the CSV user import (also within the file) and the REST API refuse a code another user
  already has (trimmed, upper / lower case ignored; empty is always allowed) and name that user. nuBuilder Forte does not check
  it; codes already doubled stay until such a user is saved.

## 0.8.625 – Release check: library packs and GitHub
- Development: dev/release.py compares the library packs nunext.zip brings in _install/ (PHPMailer) with the GitHub release
  "libraries" and warns when a version differs – new installations and updates would otherwise get different versions.

## 0.8.624 – Update page: backup choice on phones
- Update page on phones: "Database in the backup" goes below its label and the select fits the screen (before it was cut off at
  the right edge); the database choice of "Back up now" never gets wider than the screen either.

## 0.8.623 – Change column in the form builder
- Form builder: "Change column…" in the object panel changes the database column of an object (as nuBuilder Forte's "Alter
  Database Column"): the current type, rows, primary key and other forms of the table are shown; pick a new type and length and the
  dialog shows the ALTER TABLE and checks the data first – values longer than the new length, texts that are not numbers or dates,
  numbers too big or rounded, dates losing their time, values that are not 0 / 1, empty texts in a NOT NULL column, each with the
  count and examples. When values would change, a tick is needed. Nullability, default and comment are kept.
- The globeadmin can write his own ALTER TABLE for the table instead (one statement, no DROP / DELETE …, no data check).
- Needs the password again after the confirmation time, runs at once (no undo), is logged ("Column changed") and listed in the
  publish summary of a draft. MySQL / MariaDB and SQL Server; not for auto-increment columns or nuBuilder's zzzzsys_ tables.
- The builder's "add missing column" offers the column type "Record ID – UUID" too.

## 0.8.622 – Tutorial in two versions, UUID keys
- Tutorial in two versions: on first opening it asks "Basic" (the essentials, 25 lessons) or "Advanced" (every lesson, 52). The
  buttons Basic / Advanced at the top switch at any time; lessons done count in both, the choice is kept with the progress.
  Lessons only in the advanced version carry the badge "Advanced"; an advanced lesson linked from Basic opens with a note and
  "Switch to Advanced".
- 15 new lessons in the part "In depth" (advanced version): event order, code functions and debugging, global code, page forms,
  forms with AI, drafts, data access, two people on one record, audit trail, notifications, custom user fields and additional
  access levels, library packs and the File Manager, updates from GitHub and the command line, self-test. "Next steps" is now a
  chapter of its own at the end.
- UUID primary keys (suggestion from a forum user): when the primary key of an application table is a text column of exactly
  36 characters (VARCHAR(36) / CHAR(36); SQL Server also NVARCHAR(36) and uniqueidentifier), new records get a UUID (version 7,
  time-ordered) instead of a nuBuilder id – main records, sub-form rows, clones and generated ids of the CSV import. Records can
  so be exchanged with other systems with the same key. Every other key works as before.
- Form builder → new form with a new table: key type nuBuilder ID (VARCHAR(25)) or UUID (VARCHAR(36)); new column type
  "Record ID – UUID" for columns that point to such records. PHP: nuNextUUID().

## 0.8.621 – Form buttons and HTML objects like nuBuilder Forte
- Form buttons (input buttons and run objects) are solid again, as in nuBuilder Forte: the accent colour of Branding with white
  text (black on a very light accent), rounded corners, a light shadow, a shade darker on mouse over and when pressed, a focus
  ring for the keyboard, dark mode included. Before: light surface with dark text – still available as the Global code template
  "Light form buttons" (Form CSS).
- Buttons coloured by the form's CSS (background colour only, as usual for nuBuilder Forte) keep readable text: white, dark only
  on a light background; a text colour the CSS sets itself is kept. Before, they had dark text on the coloured background.
- Run buttons show only their label and their own icon – no extra symbol for procedures, reports and new tabs any more (as
  nuBuilder Forte; it took room and made labels wrap). A new tab or a popup is said in the tooltip.
- Labels of form buttons stay on one line; a label too long for its button ends with … and shows in full as tooltip.
- HTML objects show their content as in nuBuilder Forte, which loads no Bootstrap: 13 px text and normal line height in the
  absolute layout, headings bold in the browser's sizes and margins, paragraphs with the browser's margins – content made for
  nuBuilder Forte fits its object again (before: large, thin headings, text running out of boxes). Own CSS and Bootstrap classes
  still win.
- Sample data 18: start tiles with their own icons for new tab, procedure and report; headings and notes of "all objects" adapted.

## 0.8.620 – Release gate (0.8.601–0.8.619)
- Release gate (0.8.601–0.8.619): full test run – smoke, all end-to-end tests and the cross-tests against nuBuilder Forte.
- Documentation brought up to date: form builder toolbar, README (backup with nuBuilder's zzzzsys_* tables), development notes.

## 0.8.619 – Form builder: cleaner toolbar
- Form builder: cleaner toolbar – Back | Save · Undo | Clone object · Open form · Change with AI · Data access, groups divided
  by a thin line; Delete object and Delete form in their own row below. Buttons and icons unchanged; the title wraps on phones.

## 0.8.618 – User Home created when missing
- User Home is created when the database has none – on installation and with every update, as nuBuilder Forte's installation
  does: the launch form nuuserhome with its tabs Main and Fast Forms (install/nuuserhome.json, the rows of nuBuilder Forte 4.9's
  nubuilder4.sql with the same ids). Databases set up by nuBuilder Next's installer had no User Home, so the house icon on the start
  page, the User Home tile and the wizard's "Add a button to User Home" were missing. An existing User Home is never changed.
  Database step 0026-user-home; logged as "User Home created".

## 0.8.617 – Help: one-time login link under Sign-in methods
- Help: the one-time login link has its own section under Authentication and security → Sign-in methods (also a row in the
  overview table); Configuration keeps a short link to it, the Users page links to it.

## 0.8.616 – Documentation
- Documentation: permission item page (Usage in code), tutorial lesson on updating (backup with nuBuilder tables), development notes.

## 0.8.615 – Backups: nuBuilder tables
- Backups: new database choice "nuBuilder tables" = every zzzzsys_* table (nuBuilder Forte's and nuBuilder Next's) – all an update
  can change; an update never touches the application's own tables. It is the default of the backup before an update (a select
  next to Install: nuBuilder tables · whole database · none, with an (i) note that application data needs its own backup, e.g. the
  host's database backup) and is offered in "Back up now" (none · nuBuilder tables · whole database). "nuBuilder Next tables" is no
  longer offered – it missed changes an update makes to nuBuilder Forte's tables (procedures, settings); older backups keep it.
- Unattended update (cron.php / REST API): backup auto now means nuBuilder tables without logs; new value nubuilder; sql and
  sql_nologs stay the whole database.

## 0.8.614 – Permission items: code examples folded
- Permission item page: the code examples (PHP / JavaScript and SQL) are folded under "Usage in code" – a click shows them.

## 0.8.613 – Permission items: SQL examples
- Permission item page: besides PHP / JavaScript it shows how to check the item in SQL – with #USER_PERMISSIONS# (MySQL and SQL
  Server, the globeadmin through #GLOBAL_ACCESS#) and with a sub-query for any user – and links to more examples in the help.

## 0.8.612 – User form: open permission items
- User form, tab Permission items: a link next to each ident opens that permission item for editing in a new tab (shown with the
  right to the permission items).

## 0.8.611 – User form: sortable permission items
- User form, tab Permission items: the list can be sorted – a click on Ident, Group or Description sorts by that column, a second
  click reverses it; the first column puts the ticked items first. The order is remembered in the browser.

## 0.8.610 – User form: narrower cards
- User form: the cards Login credentials, Access & roles and Account settings are at most 530 px wide on wide screens.

## 0.8.609 – Form builder: objects resize at once
- Form builder preview (absolute layout): resizing an object shows the new size at once – run buttons, text areas, editors, HTML
  objects, charts and lookups grow or shrink with their frame while dragging the handle, with Shift + arrow keys and with Shortest /
  Tallest / Thinnest / Widest (before, only the dashed frame changed until the preview was reloaded). Labels keep their size.

## 0.8.608 – Form builder: tab order numbers follow Up / Down
- Form builder preview: Up / Down in the Arrange panel update the tab order numbers (123) and the Tab key order of the preview at
  once – the objects change places in the page without a reload.

## 0.8.607 – Form builder: movable Arrange panel
- Form builder preview: the Arrange panel can be dragged by its title row (grip icon) to any place in the preview; the place is kept
  in the browser, a double-click on the title row puts it back in the top right corner. It stays inside the preview when the window
  gets smaller.

## 0.8.606 – Form builder: select several objects, Arrange panel
- Form builder preview (absolute layout): several objects at once, as in nuBuilder Forte's arrange mode – Ctrl/⌘ + click adds or
  removes an object, dragging on an empty place selects an area, Ctrl/⌘ + A selects all objects of the tab, Esc none; the selection
  moves together with the mouse or the arrow keys (Alt: 1 px), Shift + arrow keys change the width / height.
- Arrange panel in the preview: Up / Down (object order), Top / Bottom / Left / Right (align), Vertical / Horizontal (space evenly),
  Shortest / Tallest / Thinnest / Widest (same size). Several objects are saved in one step (builder action objects.geometry, also in
  drafts) and undone together.
- Arrow keys work right after clicking an object in the preview (the preview takes the keyboard focus).

## 0.8.605 – User Home in the form builder, launch form breadcrumb
- Launch forms: the breadcrumb shows the form's title instead of "New record" (a launch form has no record).
- User Home (nuuserhome) in the form builder: the builder button shows on User Home; tabs, objects with their events and the Before
  Edit PHP can be changed (also as a draft) – the parts nuBuilder Forte's updates keep. Form settings, other code, list, layout
  change and delete stay locked (note in the builder). Help: New form → After creating. e2e userhome_builder.

## 0.8.604 – nuBrowseRowsPerPageFilter
- nuBuilder Forte's nuBrowseRowsPerPageFilter(options): called in a form's JavaScript, it replaces the page sizes of the browse
  list footer's menu for that form, e.g. nuBrowseRowsPerPageFilter([25, 50, 100]); without options nuBuilder Forte's sizes
  (10, 20 … 100, 150, 200). Form browse lists take any page size 1–1000 in ?per= (system lists keep their menu).
  Function reference entry; e2e rows_per_page_filter, list_footer adjusted.

## 0.8.603 – User Home: house icon and user menu entry
- Start page: a house icon right of ☆ in the search row opens User Home (nuBuilder Forte's nuuserhome) – for everyone who may open
  it (the globeadmin, levels with User Home as home form or with rights on it); also an entry "User Home" in the user menu.
- New form wizard: after "Add a button to User Home" a message says where the button is. e2e user_home extended.

## 0.8.602 – User Home: button for new forms, access levels
- New form wizard: "After creating" (not for sub-forms) – "Add a button to User Home" (on by default) places a run button for the new
  form on the tab Fast Forms of nuBuilder Forte's User Home form (nuuserhome), with the same rows as nuBuilder Forte's Fast Form
  builder, so nuBuilder Forte shows it too; "Access for access levels" gives the ticked levels all rights on the new form, and their
  users find it on their start page (saved start page layouts get a tile in their first group). Logged.
- Start page: tile "User Home" (opens nuuserhome). A user whose access level has User Home as home form may open it and finds it
  on the automatic start page, as in nuBuilder Forte (NuUserHome). Help: New form → After creating. e2e user_home.

## 0.8.601 – Notes: v0.8.600 published
- Development notes: v0.8.600 published on GitHub (dev/release-notes.md, CLAUDE.md).

## 0.8.600 – Release gate (0.8.551–0.8.599)
- Release gate (0.8.551–0.8.599): documentation brought up to date first (README feature list: page forms with draft and versions,
  Insert menu of the code editors, additional access levels, logging out idle users; CLAUDE.md, TODO.md).
- Full test run: smoke, all 163 end-to-end tests, comparison with nuBuilder Forte 4.9 (31 tests). Two known differences recorded in
  dev/tests/compat-known.json: the phone input mask of the sample customer form, and a test-kit list that nuBuilder Forte's current
  version shows without rows.

## 0.8.599 – Page forms: draft and versions
- Page forms: draft and versions. In the form builder of a page, "Create draft" copies the page's files to _draft/; designers open the
  draft ("Open draft", remembered until "Show live version"), everyone else keeps the live files. "Publish draft" makes it live and keeps
  the replaced files as a version; "Restore" brings a previous version back (the current files become a version first); the newest ten
  versions are kept. _data, secrets.php and the database are shared. Logged; help page "Page forms → Draft and versions".

## 0.8.598 – Edited by field wider
- Custom user fields: on desktop, "Edited by" is wider (at most 360 px) and "Type" narrower.
- The "Edited by" options are shorter in all languages (e.g. "User (My account) and admins"), so they are fully visible.

## 0.8.597 – Wider custom user field form
Custom user fields: the edit form is about 50 % wider on desktop screens, so its fields are wider too.

## 0.8.596 – nuBuilder Forte naming
nuBuilder 4.x is now called "nuBuilder Forte" in all texts: help pages, tutorial, README, function reference, Logged-in users, Installation, Update, Data access, Translations, App cloner, settings catalogue and messages (11 languages).
Help pages name it "nuBuilder Forte (4.x)" at the first mention; plain "nuBuilder" remains only where both products are meant.

## 0.8.595 – Logged-in users: log out idle users
- Logged-in users: "Log out idle users" with a choice of the last activity – more than 1, 2, 4, 8, 12 or 24 hours (only times below
  the longest session timeout; older sessions end by themselves). Ends every nuBuilder Next session idle for longer, never the own;
  the confirmation names the hours; log event "Idle sessions ended". e2e sessions_idle.

## 0.8.594 – Insert menu: detail next to the list
- Code editors → Insert: on wide screens (900 px and more) the detail with signature, parameters, example and result is shown to
  the right of the list, each scrolling on its own – no more scrolling below the fold; narrow screens keep it below the list (more
  room for the detail). The menu always stays fully inside the window.

## 0.8.593 – Code editors: insert functions, suggestions while typing
- Code editors: "Insert" next to the toolbar (PHP, JavaScript and HTML editors – procedures, form builder, Global code, the form's
  double-click editor): the functions of the help's function reference (route ?p=fnlist, docs/nunext-functions.json) – search, group,
  detail with signature, description, parameters, return value, example and sample result; Insert call (Enter, required parameters,
  the first one selected), Insert example (Shift+Enter), Help (the entry in a new tab). The procedures page shows its code snippets
  as a second tab (the former "Insert snippet" button).
- Suggestions while typing: nu… / db_… functions after two letters (not in strings and comments), with signature and description
  next to the list; Ctrl+Space suggests for any word. CodeMirror's show-hint add-on (5.65.21) added to the bundled CodeMirror.
  e2e code_insert.

## 0.8.592 – Code editors: toolbar on the left
- Code editors: the toolbar (undo / redo, search, replace, comment, invisibles, format, full screen, # menu, snippets) now sits on
  the left, right after the label with some spacing, instead of at the right edge – nearer for the mouse: procedures (PHP and
  JavaScript; "Example" stays on the right), Configuration file, Global code (below the hint, right above the editor), form
  builder property editors and the double-click editor of the form runtime. On narrow screens the toolbar takes a line of its own.

## 0.8.591 – User form: additional fields as a card
- User form: the custom user fields are a card "Additional fields" on the tab General, below Person (with "Manage fields"), instead
  of a tab of their own; the tabs are General and Permission items. An old address with tab=more opens General, a field with an error
  shows there. e2e user_fields.

## 0.8.590 – Update page: upload card above the result (developer mode)
- Update page, developer mode: after an update the card "Install a new version" now comes first, the result ("Updated from … to
  …") below it.

## 0.8.589 – User form: effective rights
- User form → Access & roles: button "Effective rights" (shown once there is an additional access level) opens a dialog with the
  combined rights of the main and the additional levels as entered in the form, also before saving (POST action effective,
  NuUserAccess::effective – NuAcl::levelRights per level, combined like NuAcl): forms with View / Add / Save / Delete / Clone /
  Print (badge "Additional" for forms only an additional level grants, the level's name next to a tick only it grants, list only /
  edit only), procedures and reports with their levels; search, "Only from additional levels", Copy (tab-separated); expired levels
  crossed out and not counted. e2e effective_rights.

## 0.8.588 – Update page: upload card after an update (developer mode)
- Update page, developer mode ($nuConfigDevMode): after an update the card "Install a new version" is shown again below the
  result ("Updated from … to …"), so the next package can be uploaded without going back first.

## 0.8.587 – User form: password placeholder, hints in (i)
- User form, existing user: the password fields show the placeholder "(unchanged)" instead of the text "Leave empty to keep the
  current password." below; "Password last changed" (date and how) moved into the record info (i) next to Delete
  (NuFormInfo::record $after rows).
- User form: the hint of "Valid until" ("Empty = unlimited. Login is possible through this day.") is the tooltip of an (i) next to
  the label instead of a text below the field. e2e user_pw_info.

## 0.8.586 – User form: three cards
- User form: the card "Login & access" is split into three – Login credentials (login name, password, auto-login / one-time
  login link, change password at next login), Access & roles (access level, additional access levels, admin role) and Account
  settings (valid until, language, welcome e-mail). Fields, names and behaviour unchanged.

## 0.8.585 – Additional access levels per user
- Additional access levels per user: the user form gets "Additional access levels" below the access level – Add a level and,
  optionally, a date "until"; the rights of all active levels are combined (they only add): form rights (NuAcl), procedures,
  reports, dashboards, the forms list and the automatic start page. Start page layout, list views, field data access by level and
  #ACCESS_LEVEL_ID# stay with the main level; two-factor login is required when any level asks for it. New own table
  zzzzsys_nunext_user_access (step 0025-user-access, NuUserAccess).
- Security: with "Only the globeadmin grants admin rights" only the globeadmin adds a level with admin rights, nobody changes the
  additional levels of his own account or the rights of a level he holds, users with such a level are changed by the globeadmin
  only. Changes are logged (User changed, access_extra:<code>).
- Access level form: the Users card lists users with the level as an additional one (badge "Additional", expired under
  Archived); Delete is blocked while it is in use. Compatibility check G10 lists these users (nuBuilder 4.x gives them only the
  main level). Help: Access levels → Additional access levels, Users, Differences. e2e user_extra_access.

## 0.8.584 – Permission items: Undo after All / None
- User form, Permission items: after "All" or "None" an Undo button brings back the ticks from before (all items, also the ones
  filtered out); a change by hand ends it. e2e perm_undo.

## 0.8.583 – Access level: users filter
- Access level form, Users card: filter Active (default) · Archived · All with counts – archived = "Valid until" in the past, as in
  the users list; archived users carry a badge. Up to 500 users are listed (was 50). e2e access_users_filter.

## 0.8.582 – Help: permission items in SQL
- Help → Permission items: new section "Permission items in SQL" – #USER_PERMISSIONS# with FIND_IN_SET (MySQL), an EXISTS query on
  the permission tables (MySQL and SQL Server), the globeadmin (#GLOBAL_ACCESS#) and a column shown only to some users; linked from
  the hash variables.

## 0.8.581 – #USER_GROUP_ID#
- Hash variables: #USER_GROUP_ID# (nuBuilder's name of the access level id, nuGetUserAccess) is set – the same value as
  #ACCESS_LEVEL_ID#, in forms, procedures, SQL and reports; offered in the code editor's "#" menu. Compatibility check G7 no longer
  lists it. e2e hidden_lower_hash.

## 0.8.580 – Compatibility check: G6 only what is blocked
- Compatibility check G6: lists only addresses the form page's Content Security Policy really blocks (NuCompat::cspBlocked) – images
  from https, this server and the sites of scripts / stylesheets named in $nuConfigIncludeJS / CSS or Setup → Include are allowed and
  no longer listed; every address of an HTML object is checked, not only the first. The text says how to allow a site. e2e gap_compat.

## 0.8.579 – Compatibility check: links in a new tab
- Compatibility check: the links to the form builder (functions, features, hash variables) open in a new tab, so the list stays open.

## 0.8.578 – Compatibility check reads include files
- Compatibility check: functions defined in the files of $nuConfigIncludeJS (and $nuConfigIncludePHP, now also from nuBuilder's
  folder), in the scripts of Setup → Include (inline or local files) and in Global JS count as "your own" instead of missing
  (NuCompat::definedOutside, NuIncludes::localFile – same lookup as the form page: nuBuilder Next's folder, then nuBuilder's).
  e2e config_includes.

## 0.8.577 – Compatibility check: G8 as supported
- Compatibility check: G8 (hidden procedures that read #RECORD_ID# / #FORM_ID#) is shown as supported since 0.8.576 – the values are
  set, to the open record and form (nuBuilder: the procedure code and "doesntmatter"); the places stay listed to check code that
  compares with nuBuilder's values. G7 text without #form_id# / #record_id# (set since 0.8.576).

## 0.8.576 – Lower-case #form_id# / #record_id#
- Hash variables: nuBuilder's lower-case #form_id#, #record_id# and #hash_record_id# now hold the same values as #FORM_ID# /
  #RECORD_ID# (NuHash::build / plain). nuBuilder code that reads them in hidden procedures – the usual way there, because nuBuilder
  fills #RECORD_ID# with the procedure code and #FORM_ID# with "doesntmatter" – works unchanged. A field, property or hash cookie
  of the same name comes first, as in nuBuilder. Compatibility check G7 no longer lists them. e2e hidden_lower_hash.

## 0.8.575 – Settings open on Used, status menu in the forms list
- Settings: the page opens with the filter "Used" (after a save with errors: "All", so no field with an error is hidden).
- Forms list: form designers right-click the status (long press on touch screens, Enter / Space on the focused status) and pick
  Active / Draft / Archived. Saved through the builder API (form.save, sfo_status) – same rights, draft rules (open draft: confirmation
  for the globeadmin, refused for others; "Only through drafts") and form history as the builder; the badge changes in place
  (assets/js/nuformstatus.js). e2e settings_used, forms_status_menu.

## 0.8.574 – Source map comments removed
- Libraries: the `sourceMappingURL` comment is removed from minified JS / CSS files whose .map file is not delivered
  (NuLibs::stripSourceMap) – in the bundled files (Bootstrap, Tom Select, sql-formatter), during an update and when a library
  pack is installed. The browser's developer tools no longer ask for the missing .map files (CSP error in the console).
  Packs installed earlier are cleaned on the next install. Unit test: no bundled file points to a missing map.

## 0.8.573 – Global code: file address
- Global code: the Global JavaScript / CSS files are served at `?p=globalcodefile&t=js|css` (was ?p=customcode; page file
  pages/nuglobalcodefile.php). Pages load them from there by themselves – nothing to change; the old address answers 404.

## 0.8.572 – Global code: address ?p=globalcode
- Global code: address `?p=globalcode` (was ?p=setupcode); files pages/nuglobalcode.php, assets/js/nuglobalcode.js, help page
  docs/pages/08-05-globalcode.htm (anchors #globalcode …); the admin right and the start page tile are called `globalcode` too.
  No compatibility path (alpha): the old address answers 404, admin roles need the right *Global code* ticked again, a saved start
  page layout loses the old tile (Customise → Add tile adds it again).

## 0.8.571 – Custom code renamed to Global code
- Admin tools → *Custom code* is now called *Global code* (all eleven languages: German *Globaler Code*) – nuBuilder uses "Custom
  Code" for a form's own JavaScript. Page title, start page tile and search, admin role right, saved / log messages, compatibility check,
  help, README. Unchanged: the address ?p=setupcode, the admin right, the stored settings – links and roles keep working.

## 0.8.570 – Notes: code in files, open points
- Development notes: TODO.md – the suggestion "code in files instead of in the form" (options A–D, waiting for a decision) and the
  open points of this session (drawing order, library messages, first sign-in errors, object menu on more types, compat differences).

## 0.8.569 – Object menu on titles of HTML objects
- Forms (globeadmin): the object menu (right-click) also opens on a title an HTML object draws itself – an element with class
  `title`, `h1`–`h6`, `legend` or `card-header` inside it (framed boxes built with the form's CSS); it is the HTML object's menu.
  Elsewhere in an HTML object the browser's own menu stays. Content box titles keep their menu.
- Tests: e2e label_menu_rightclick (title inside an HTML object).

## 0.8.568 – nuBuilder permalinks open the form
- Fixed: nuBuilder's permalinks `index.php?f=<form>&r=<record>[&h=<home>]` (written by nuBuilder's URL permalink option and its
  "Copy permalink") opened the start page – also on F5 of such an address. They open that form and record now (signed out: after the
  sign-in); `h` is not used, values such as `undefined` count as empty (r empty = the list).
- `nuSetURLPermaLink()` for form code: puts nuBuilder Next's own address of the open form and record into the address bar.
- Tests: e2e permalink.

## 0.8.567 – Absolute layout: stacking as in nuBuilder
- Fixed: in the absolute layout, HTML objects covered the other objects when their content draws its own box behind the form (an
  element with `z-index: -1`, e.g. framed boxes from Setup → Style). Every object had `z-index: 1`, which kept such an element inside
  its own object. Now objects stack as in nuBuilder: no z-index, in drawing order; content boxes `z-index: -1`; the canvas is its own
  stacking layer, so these boxes lie behind the other objects but stay in front of the form's background.
- Fixed: PHP warnings for objects without style / attribute / datalist columns (older nuBuilder tables, drafts).
- Tests: e2e object_stacking.

## 0.8.566 – Form builder Code: grouped buttons
- Form builder → Code: the buttons in two groups with a heading – JavaScript & CSS (Browse & Edit, Edit, Browse, CSS) and PHP (Before
  Edit, Before Save, After Save, Before Browse, Before Delete, After Delete); the buttons show the name without JS / PHP, the full name
  is the tooltip and the editor's name; the buttons of both groups start in the same column.
- Tests: e2e builder_code_split (groups, names).

## 0.8.565 – Form builder Code: toolbar, splitter
- Form builder → Code: no label above the editor (the row of buttons names it); Copy / paste is a clipboard button in the editor
  toolbar, which sits on the left of the editor.
- Form builder → Code: a splitter between the code and the preview (from 1200 px) – drag it or use the arrow keys (Shift = bigger steps,
  Home / End), a double-click goes back to the default (60 % code); the width is remembered in this browser (localStorage).
- Tests: e2e builder_code_split.

## 0.8.564 – Form builder: view order, one-page form settings
- Form builder: views in the order Form settings · Browse · Objects · Code · History (the builder still opens on Objects, or on the view
  in the address); no vertical scrollbar on the row of views; #view links and Back / Forward switch the view.
- Form builder → Form settings on one page (no inner tabs General / Browse): Description, Code and Type are required as in nuBuilder –
  red *, checked before saving and on the server; Breadcrumb title and Layout explain themselves in an (i) instead of a line of text.
- Form builder → Browse: the list settings (browse SQL, rows per page, open records in form) moved here from Form settings → Browse,
  above the columns – one Save for both. Edit and launch forms have no Browse view.
- Tests: e2e builder_form_settings; builder_views and builder_redirect_search follow the new places.

## 0.8.563 – Form builder: views and wider layout
- Form builder: views Objects · Form settings · Browse · Code · History. The objects list shows only on the new first view
  *Objects* (with the chosen object and the preview); the other views have no objects list. The former *Tabs* view is a section of
  Form settings (titles, visibility, order – saved with the form settings, one Save). Code comes after Browse.
- Form builder, wide screens: no width cap any more; from 1200 px the objects list and the middle card keep their width and the preview
  takes the rest; Code gives the editors the larger share and fits them to the window height (code editors also keep the full width of
  a wide panel now). The preview can still be folded away.
- Form builder: the open view is in the address (#objects, #form, #browse, #code, #history) and comes back after a reload; a click on
  an object in the preview or Properties… in a form's right-click menu opens it on Objects. Objects switches the preview back to the
  record when Browse had switched it to the list; only your own choice of Browse / Edit in the preview is remembered.
- Tests: e2e builder_views.

## 0.8.562 – Object menu on right-click, also on buttons
- Forms (globeadmin): the object menu (Object · Properties… · Rename… · Actions · Access · Align · Validation) opens with a right-click,
  as in nuBuilder 4.x – on labels, content box titles and now also on buttons (input and run buttons). A left click on a label focuses
  its field again; Ctrl + right-click shows the browser's own menu; the context-menu key / Shift+F10 opens it at the element.
- Tests: e2e label_menu_rightclick.

## 0.8.561 – Permission items: description as wide as fits
- User form → Permission items: the description shows on one line, as much as fits in its column, and ends with … when cut – the
  text is at most 750 px wide (replaces the 80-character limit of 0.8.560); the full text is the tooltip. Phones: the line below the
  ident works the same way.
- Tests: e2e user_perm_all (one line, ≤ 750 px, no sideways scrolling).

## 0.8.560 – User form: permission items columns
- User form → Permission items: columns in the order Ident · Group · Description; descriptions longer than 80 characters end
  with …, the full text is the tooltip (also on phones, below the ident). The search still looks at the whole description.
- Tests: e2e user_perm_all (column order, long description).

## 0.8.559 – Object icons (sob_input_icon), buttons as in nuBuilder 4.9
- Form builder: field *Icon* (nuBuilder's `sob_input_icon`) for input buttons, run buttons and words, with an (i) on the syntax:
  `fa fa-table` = Font Awesome, `bi-table` = Bootstrap icon, anything else = HTML, `left|right` = one before and one after the label
  (at most 50 characters). The icon is drawn inside the object, before the label, as in nuBuilder – in forms and in the preview
  (before: the column was ignored).
- Input buttons are `<button>` elements with the label as HTML in `.nuButtonLabel`, as in nuBuilder 4.9 (before: `<input type="button">`
  with the label as plain text). Form code reading a button's `.value` should read its text instead – as for nuBuilder 4.9.
- Run buttons: an empty label gives an empty button as in nuBuilder (0.8.558 showed the target form's description); without visible
  text the description is the tooltip and the name for screen readers.
- `nuAddInputIcon()` puts the icon inside the button / word (before: next to it), as nuBuilder.
- Tests: e2e object_icons, run_button_label. CLAUDE.md: compat.js runs without display_errors (nuBuilder's own notices).

## 0.8.558 – Run buttons: HTML labels (icon-only)
- Fixed: run buttons with an icon-only label (e.g. `<i class="fa fa-table" aria-hidden="true"></i>`) showed the target form's id –
  in forms and the form builder's preview. The label is HTML now, as in nuBuilder (nuRUN): icons and markup show; an icon-only button
  gets the target form's description as its name and tooltip; an empty label shows that description (before: the id).
- Tests: e2e run_button_label.

## 0.8.557 – Global CSS: remove surrounding style tags
- Custom code → Global CSS: a surrounding `<style>…</style>` (e.g. pasted from Form CSS, where both forms work as in nuBuilder) is
  removed on Save, with a note – Global CSS is loaded as a .css file, where the tag is no CSS and made the browser skip the first
  rule. `NuCustomCode::unwrapStyle()`.
- Tests: unit tests unwrapStyle; e2e custom_code saves wrapped CSS.

## 0.8.556 – Side bar: pin; libraries install reads the GitHub index again
- Side bar: pin button in its header (screens from 992 px) – the side bar stays open as a column next to the page, on every page,
  sticky below the top bar, until unpinned (pin again, or the button left of the logo). Stored per user (sus_json
  NUNEXT_SIDEBAR_PIN; the globeadmin: setting sidebar_pin_ga; demo visitors: the session). Narrower screens keep the drawer.
- Fixed: Update → Libraries → *Install / update* compared the downloaded packs with the index saved at the last *Look on GitHub*:
  after the release "libraries" got new zips with the same names it reported "does not match the index" / "download is
  incomplete" (and newer packs such as Uppy were missing). Installing from GitHub now reads the index again first.
- Tests: e2e sidebar_pin.

## 0.8.555 – Users list: readable e-mail column
- Users list: the E-mail column keeps a readable width (12–20 rem) when many columns are shown – long addresses take at most two
  lines and end with …, the full address is the tooltip (before: the column shrank to a few characters and rows grew very high).
  Export and print keep the full address. New helper class `nuClamp2` (two lines, then …).
- Tests: e2e users_email_col.

## 0.8.554 – Custom code: taller editors with toolbar
- Custom code: the editor of the open tab reaches down to the bottom of the window (at least 360 px), also after resizing the window
  – a taller screen shows more lines (before: CodeMirror's 300 px won over the page's height rule).
- Custom code: every tab has the code editor toolbar of the procedures page – undo / redo, search, replace, toggle comment, show
  spaces and tabs, format (JavaScript, CSS, HTML), copy / paste and full screen (F11).
- Tests: e2e custom_code (height, toolbar, full screen on / off).

## 0.8.553 – Procedures list warning, user import access level, Created in (i)
- Fixed: the procedures list showed "Undefined array key "sph_template"" in every row on servers that display PHP warnings – the
  template badge column never selected its value (a list column's own `select` was dropped by `+`). The same mistake had silently
  dropped eight secondary sort orders (forms / procedures / reports / files / permission items by group, items by form,
  translations by language) and made the API clients' IP column sortable.
- Fixed: CSV import of users with custom user fields gave the new users a wrong (or no) access level – the field loop overwrote the
  access level code.
- Fixed: PHP warnings for objects without position / size / order in form drafts (form builder preview and published drafts).
- User form and the other record pages: the (i) panel shows *Created* and *Changed* (date and login) from the Log when the audit trail
  has nothing – e.g. users created in nuBuilder Next. nuBuilder keeps no creation date, so users made there show no *Created*.
- Tests: the test server shows PHP warnings in the page (`display_errors=1`, CLAUDE.md), so smoke / e2e fail on them; unit test
  against list columns whose keys `+` drops; e2e record_info (Created / Changed from the log), user_fields (imported access level).

## 0.8.552 – User form: code after e-mail, permission items; installer fix
- User form: *Code* now sits right after *E-mail* (same row); Position, Department and Team follow, then Additional 1 and 2.
- User form → Permission items: *All* asks first when more than five items are shown (the dialog names the number; *None* and
  smaller filtered lists still act at once).
- User form → Permission items on phones: switch *Descriptions* hides the descriptions for a more compact table; the choice is
  remembered in that browser and does not count as an unsaved change.
- Fixed: the installer showed "nuconfig.php not found" instead of its first page (since 0.8.523: Global CSS of Custom code was
  looked up in the database before nuconfig.php existed).
- Record pages (user, access level): switches marked `data-nu-noguard` no longer turn Save red; new script helper
  `nuConfirmAsk(text, onOk[, okLabel, okClass])` opens the common confirmation dialog.
- Tests: e2e `user_perm_all`.

## 0.8.551 – Notes: v0.8.550 published
- Development notes: v0.8.550 is the last published GitHub release (release notes template and CLAUDE.md).

## 0.8.550 – Release gate (0.8.548–0.8.549)
- Release gate: full test run (smoke, all end-to-end tests, compatibility with nuBuilder) for 0.8.548–0.8.549; development notes
  brought up to date first.

## 0.8.549 – Docs before every gate
- Development flow: before every gate the documentation is brought up to date first (help pages of all changes since the last gate,
  README, CLAUDE.md, TODO.md, tutorial). Help → Development with Claude and CLAUDE.md say so.

## 0.8.548 – Notes and README brought up to date
- README: Custom code (global JavaScript / CSS with templates) and F1 help in the feature list.
- Development notes (CLAUDE.md, TODO.md): current state up to 0.8.547, searchable selects convention, builder field options.

## 0.8.547 – API clients as a system list; release gate
- API clients: the list is a system list like Users – view menu (Default / Compact / All columns, own views), search, filters
  status (active / inactive / expired) and scope, print and export, cards on phones; more columns (client_id, expires, requests /
  minute, IP addresses, created, ID). Scopes no longer make the table wide: a small button "n scopes" opens a menu with the scopes
  and their meaning (fits on phones). The API playground moves into the ⋮ menu on phones; the base URL hint is an (i) by the title.
- Help: REST API → Clients.
- Release gate: full test run (smoke, all end-to-end tests, compatibility with nuBuilder) for 0.8.527–0.8.547.

## 0.8.546 – Custom user fields as a system list
- Custom user fields: the list is a system list like Users – view menu (Default / Compact / All columns, own views), columns
  label, code (#USER_…#), type, edited by, required, unique, in the users list, default, hint, order, changed, ID; filters type and
  edited by; search; print and export; phone cards. The arrows still move a field up or down.
- Custom user fields: the explanation (where the fields are shown and how to use them in SQL – LEFT JOIN zzzzsys_nunext_user_ext
  USING (zzzzsys_user_id) – and form code – #USER_<CODE># or nuNextUserField('code')) is an (i) next to the title; it names the
  user form's tab "Additional fields".
- Help: Custom user fields.

## 0.8.545 – Setup wizard: paired fields side by side
- Setup wizard: New password and Repeat password sit right next to each other (no longer half a page apart); the same for
  Language / Time zone and the two session timeouts.

## 0.8.544 – Setup wizard: reasonable field widths
- Setup wizard: fields as wide as their content needs – session timeouts 80 px, language 260 px, time zone 320 px, address
  520 px, nuBuilder folder 640 px, application title 400 px, environment label 200 px with its colour right next to it,
  passwords 320 px, e-mail 400 px.

## 0.8.543 – Setup wizard: language switches at once
- Setup wizard: picking a language switches the wizard (and the rest of the session) to it at once; the entries of the step are
  kept, and the installation's default language is still saved with Apply.
- Help: Setup wizard.

## 0.8.542 – Setup wizard: Next beside Back
- Setup wizard: Next (and Apply on the last step) sits right of Back with some space between them, instead of at the far right.

## 0.8.541 – Documentation in a new tab
- User menu: Documentation opens in a new tab (the page you are on stays open), like F1.

## 0.8.540 – Logged-in users: search by user
- Logged-in users: a search field finds users by login name, display name or full name – in the nuBuilder Next and the nuBuilder
  list; the sort order is kept, × clears the search. "Log out all others" / "Log out everyone" still end every session.
- Help: Logged-in users (search; a doubled sentence removed).

## 0.8.539 – Notes: readable title in dark mode
- Notes: the title field is readable in dark mode – nuBuilder's form gives it the inline colour maroon; in dark mode it is now a
  light red (Bootstrap's danger text colour). Light mode and nuBuilder's form are unchanged.

## 0.8.538 – Form lists: narrower column filters
- Form lists: column filters (e.g. the category filter of Notes) are at most 330 px wide.

## 0.8.537 – Form lists: filters next to the search
- Form browse lists (e.g. Notes with its category filter): column filters are labelled selects next to the search field, as in
  the users list – no longer a row below the column titles. Choosing a value keeps the search words; the filter button (funnel)
  shows / hides the filters and is filled while one is set.
- Help: Lists, Notes.

## 0.8.536 – Searchable selects for long lists, object ID check
- Searchable selects (Tom Select) for long lists: form builder objects – Lookup form, Sub-form form, Run → Form and Report,
  Display → Procedure; access levels → Start form; procedures → Launch form; e-mail templates → Form; Cloner → Source and
  Destination form; dashboard widgets → SQL builder select and Procedure; installer and setup wizard → Time zone.
  Helpers nu_ts_head() / nu_ts_foot() load Tom Select for <select class="nuListTomSelect"> on own pages.
- Form builder: an object's ID / field turns red while it holds characters that are not allowed (letters, digits and _, not
  starting with a digit), and spaces at both ends are removed when leaving the field (also on the server before saving).
- Help: form builder (ID check, searchable lists).

## 0.8.535 – Form builder: searchable Open records in form
- Form builder → Form settings → Browse: "Open records in form" is searchable (Tom Select – type code or description). Builder
  selects can now be made searchable with one option (spec.search); Tom Select is loaded on every builder page.
- Form builder → select objects: the switch "Searchable (select2)" is now just "Searchable" – nuBuilder Next uses Tom Select.

## 0.8.534 – Update page: Install right below the package title
- Update page: after "Check package" the install options (back up the whole database, include custom pages, refresh the sample
  data …) with Install and Cancel come right below the package title; the details of the check (signature, files, what's new,
  database changes and structure) follow below them.

## 0.8.533 – Form builder: examples in Style and HTML attributes
- Form builder: the field Style shows an example as placeholder that follows the style type – CSS: "e.g. border: 1px solid
  #b00020; font-weight: bold – separate styles with ;", Class: "e.g. text-danger fw-bold – separate classes with spaces" (also as
  tooltip, the field is narrow). HTML attributes: the hint "Comma separated, e.g. placeholder=Name, spellcheck=false" is now the
  field's placeholder instead of a line below it.

## 0.8.532 – Form builder: suggestions (datalist) explained
- Form builder: the input field "Suggestions" is now "Suggestions (datalist)" (nuBuilder's Datalist), with an (i) tooltip that
  explains it – values the browser suggests while typing, as comma / line separated values, a JSON list or a SELECT – and an
  example as placeholder. Builder fields can now carry such an (i) (spec.tip).
- Help → Object types: new section "Suggestions (datalist)".

## 0.8.531 – Form builder: sections as tabs next to the draft bar
- Form builder: Form settings, Code, Tabs, Browse and History are tabs in one row above the work area (no longer a list on top
  of the objects), with "Start draft" on the right of the same row; its explanation is an (i) tooltip. The bar of an open draft
  takes that place too. The objects list on the left starts higher and shows more objects.
- Help: form builder layout.

## 0.8.530 – API clients: new or existing service user
- API clients: the service user is now a clear choice – "New service user" (login name, display name, access level) or
  "Existing user" (searchable list; the chosen user's access level is shown below it). The explanation moved to an (i) next to
  "Service user". Choosing Existing user without a user is refused with the choice kept.
- API clients: the scope notifications:write has its description (it showed the text key).
- Help → REST API: "Create a client" describes both choices.

## 0.8.529 – Help: creating an API client
- Help → REST API: new section "Create a client – step by step" (switch the API on and set the secret key, name, service user and
  its access level, scopes, optional limits, copy the secret, test in the API playground).

## 0.8.528 – F1 opens the documentation of the page
- F1 opens the matching page of nuBuilder Next's documentation in a new tab: form pages → Editing records, admin pages (users,
  access levels, reports, procedures, settings, Custom code, update …) → their own chapter, start page → the start page chapter
  (users: navigation). Pages without a matching chapter leave F1 to the browser.
- Help: F1 in "Navigation".

## 0.8.527 – Searchable service user on API clients
- API clients: the field Service user is searchable (Tom Select) – login name, with the full name and access level as a second
  line (also searched). "Create a new service user" stays the first entry.

## 0.8.526 – Release gate (0.8.511–0.8.525)
- Release gate: full test run (smoke, all end-to-end tests, compatibility with nuBuilder) for 0.8.511–0.8.525.

## 0.8.525 – Clearer custom code tab names
- Custom code: clearer tab names – Form JavaScript, Form CSS and Form includes (nuBuilder's Setup → Header, Style, Include),
  Global JavaScript and Global CSS. An (i) next to the hint of each form tab names the field in nuBuilder.

## 0.8.524 – Custom code templates
- Custom code: every tab (Header, Style, Include, Global JS, Global CSS) has a Templates menu with ready-made code – buttons and
  look, page-specific examples, form helpers and ready-made functions. A click inserts the code at the cursor; "Preview all …"
  shows each template with a description and code to insert or copy.
- Help: Custom code → Templates.

## 0.8.523 – Custom code: Global JS & CSS with page hook
- Admin tools → "Setup code" is now "Custom code", with two groups of tabs: Form pages (nuBuilder's Setup → Header, Style,
  Include – unchanged, form pages only) and All pages: new Global JS and Global CSS for every page of nuBuilder Next.
- Global JS & CSS: kept in nuBuilder Next's own settings (nuBuilder is not affected), delivered as files of this server (the strict
  Content-Security-Policy stays), with switches for where they run – form pages, other app pages, sign-in pages (off by default).
  Never on the Custom code page and the Update page; ?safe=1 opens any page without them (globeadmin and admins with the right).
  On form pages Global JS comes before Setup → Header and the form's code, so a form's nuOnLoad always wins.
- Page hook: <body data-nu-page data-nu-mode data-nu-form data-nu-admin> on every page for CSS, and nuOnPageLoad(page, info) plus
  the event nu:pageload for JavaScript (on form pages after nuOnLoad).
- The page and the Compatibility check (new G9) warn when Global JS defines nuBuilder hook names such as nuOnLoad.
- Help: Custom code page rewritten (form pages, all pages, page hook with examples); function reference: nuOnPageLoad, nu:pageload.

## 0.8.522 – Setup code page without subtitle
- Setup code page: the line below the title about nuBuilder's Setup form removed.

## 0.8.521 – Show tab order in the form builder
- Form builder: new button "Show tab order" (123) in the preview header – a red number on every object the Tab key stops at,
  in that order and over all tabs, like nuBuilder's arrange mode; remembered in the browser.

## 0.8.520 – First tab when a record is opened
- Forms: a record opened from the list (or a link, a lookup …) always starts on the first tab; the last tab is kept only
  for the same record – after Save, a reload, back / forward or another layout.

## 0.8.519 – New example names
- Sample data and help: new example names – made-up international company and place names, US dollar amounts and
  international phone numbers. Refresh the sample data (Admin tools → Sample data) to get them.

## 0.8.518 – Consistent form buttons
- Form buttons: input buttons and run buttons have one clean look – light surface, thin border, rounded corners, dark text,
  a shade darker on hover, dark-mode version. A button with its own btn-* class (form code) keeps that look. Input buttons keep
  their object height in the absolute layout, like run buttons and nuBuilder.

## 0.8.517 – Form builder in a new tab, shorter options menu
- Form pages: the form builder button (tools icon next to Absolute / Auto / Grid) opens the builder in a new tab.
- Options menu ⋮: Arrange objects, Save, Delete, Clone and Log out removed – buttons on the page (and the user menu) do the
  same; their keyboard shortcuts still work.

## 0.8.516 – File Manager in a new tab
- Start page: the File Manager tile opens in a new tab (also as a favourite in the side bar), like the database tools.

## 0.8.515 – Side bar close button on the left
- Side bar: the close button × sits on the left, right where the open button is – it can be opened and closed again without
  moving the mouse.

## 0.8.514 – Modern scrollbars
- Scrollbars: thin, soft grey and rounded everywhere, with a dark version in dark mode (Chrome / Edge / Safari with rounded
  thumbs, Firefox with its thin standard scrollbar in the same colours).

## 0.8.513 – Side bar as a drawer on every screen
- Side bar: on desktops too it is now a drawer opened by the button left of the logo (as on phones) – no column next to the page
  and no narrow icon strip any more.

## 0.8.512 – Users list: full name with all columns
- Users list: when first name and last name are shown as columns of their own (e.g. view "All columns"), the Name column
  shows only the full name; other views keep first + last name with the full name below.

## 0.8.511 – Two-factor note only when switched on
- Access levels: the note "Not active yet: $nuConfig2FAUser is not true …" and its Switch on button appear only while
  "Use two-factor authentication" is switched on.

## 0.8.510 – Exclude users in notifications, searchable report fields (gate)
- Notifications: new field "Exclude users" (Tom Select) – these users never get the notification, also with Everybody (audience key
  "exclude", also for nuNextNotify() and POST /v1/notifications). "Show" opens the recipients in a dialogue as a table – full name,
  login name, department, team, position – sortable by a click on the column title.
- Reports: the fields Launch form and Data source are searchable (Tom Select, description as second line).
- Release gate: full test run (smoke, all end-to-end tests, compatibility with nuBuilder).

## 0.8.509 – Placeholder line breaks, To do folded
- E-mail templates: a placeholder clicked into the body gets a line break after it (<br>), so the next one starts on a new line.
- To do (developer mode): every section is folded when the page opens; the folded state is no longer remembered.

## 0.8.508 – User form details, sortable logged-in users, notes tab
- User form: the field Confirm password has its own Show password button.
- User form: ticking "Send welcome e-mail" shows a message saying what will send it – the procedure nu_send_welcome_email,
  the e-mail template nu_send_welcome_email for the chosen language (code, language, description) or the built-in text.
- User form: the tab "More" is now "Additional fields"; every field label shows its data type in brackets.
- Logged-in users: the columns of both tables can be sorted (click the column title; default: newest activity first).
- Notes: a note with an empty editor but text on the tab Additional opens on that tab (not remembered as the last tab).
- E-mail templates: Back, Save, Clone and Delete in one row (normal button size).

## 0.8.507 – Narrower permission item fields
- Permission item form: the fields Ident and Group are at most 350 px wide.

## 0.8.506 – Upload sample
- Sample data 16: the form "Sample: all objects" has a new tab Upload – a file object with the target File System (Uppy). Files go
  into the folder nu_uploads/ next to the web root through nuBuilder's procedure nu_upload_file_template (set up with the sample
  data when missing); needs the library pack Uppy. Refresh the sample data (Admin tools → Sample data) to get it.
- Uppy upload objects keep their width when their tab is opened later (nuBuilder's template read "100%" as 100 px on a hidden tab).

## 0.8.505 – Update page: Install and Cancel on their own row
- Update page: Install and Cancel on their own row below the install options (backup of the whole database, sample data …).

## 0.8.504 – Start page: confirm before applying or undoing my view
- Start page → Customise → Appearance, "Only me": "Make my view the layout’s view" and "Undo my changes" first open a dialog that says
  what happens (Apply for everyone / Undo my changes, or Cancel). "You have 1 own change." in the singular. New texts
  home_v_mine_count_one, home_v_make_layout_title / _text / _ok, home_v_undo_mine_title / _text / _ok. e2e home_view_confirm.

## 0.8.503 – Security check: correct file results on hosts with bot protection
- Security check → Files on the web shows correct results on hosts with a bot protection (e.g. InfinityFree): the requests carry the
  browser's cookies (the host lets them through, as when the file is clicked), and a file counts as readable only when the answer is
  the file itself (NuSecurity::probeMarks: its first characters; empty files: an empty answer). Any other page with HTTP 200 is shown
  as "blocked – another page, not the file". New text secchk_probe_other. e2e sec_probe (simulated host page and 403).

## 0.8.502 – Security check: files as links
- Security check → Files on the web: every file is a link (new tab, no referrer) – open it yourself, best in a private window, to
  see what a stranger sees (hosts with a bot protection, e.g. InfinityFree, can answer the check's cookie-less requests with their own
  page and HTTP 200). New text secchk_probe_link.

## 0.8.501 – Record info (i) on nine more pages
- Record info (i) also on access levels, permission items, admin roles, reports, dashboards, translations, items, user fields and
  files: record ID, code (where there is one), table, copy buttons. Reports and files: the title bar buttons sit in their own row as on
  every page; the "ID …" text of the report page is gone. e2e record_info covers all pages.

## 0.8.500 – Record info (i) on the user and procedure pages
- User form and procedure editor: an (i) button next to Delete shows the record ID, the login name / code and the table, each with
  a copy button and "Copy all" (NuFormInfo::record / panel – the panel of the form info, its styles now in nuapp.css); the "ID …" text
  in the title bar is gone. New texts fi_record_title, fi_login. e2e record_info.

## 0.8.499 – Developer mode: no whole-database backup by default
- Update page: in developer mode ($nuConfigDevMode) "Back up the whole database too" is not ticked at first (otherwise as before:
  ticked below 50 MB); the hint says so in all languages. e2e update_check checks it.

## 0.8.498 – Remove single entries from Recently used
- Recently used: right-click on an entry (long press on a phone) → Remove from recently used, in the side bar and in the start
  page's row (NuSidebar::forget, POST ?p=sidebar action forget; demo: session); the menu also offers Clear recently used. New text
  sb_recent_remove. e2e recent_forget.

## 0.8.497 – Start page: favourites by right-click / long press
- Start page: right-click on a tile (long press on a phone) opens a small menu with the tile's name and description and Add to
  favourites / Remove from favourites (same change as the ☆ of the side bar, POST ?p=sidebar action fav; then the page reloads). Only
  where the reader may change the favourites, not while customising; without that right a long press still shows the description.
  e2e home_ctx_fav.

## 0.8.496 – Help: ten more diagrams
- Help: ten more diagrams in the style of the architecture and schema diagrams (light and dark mode) – sign-in and sessions, how a
  save works, form lifecycle and event order (list, record, save, delete), form rendering pipeline, installing an update, which data
  access rule wins, which start page a user gets, drafts and publishing, where libraries come from, fast and gated releases. The
  text drawings of sessions and save are replaced.
- Diagram colours: amber for your own code and for exits / stops, small labels on arrows (.dg-a, .dg-lbl in nuapp.css); wide
  diagrams (.doc-flow-wide).
- dev/doc_diagrams.py draws them and writes them into the pages (run again after a change; never edit the SVG in a page by hand).

## 0.8.495 – Help: database schema diagram
- Help → Database schema: the tables are a diagram (form definition, users and access) instead of the text drawing, light and
  dark mode. dev/doc_svg.py turns a drawn SVG into the help's class-based inline SVG (strict CSP: no style attributes).

## 0.8.494 – Help: architecture request flow diagram
- Help → Architecture: the request flow is a diagram (inline SVG, colours by class in nuapp.css for light and dark mode) instead
  of the text drawing. The help search does not mark words inside diagrams.

## 0.8.493 – Help as wiki pages with basic / advanced topics
- Help restructured like a wiki: numbered chapters → pages, one file per page in docs/pages/ (94 pages), reading order and tabs in
  docs/toc.json. docs/nunext-docs.htm, docs/nunext-ref.htm and docs/porting-review.md are gone (an update removes them); every old
  anchor still works (links from forms, the tutorial, the builder).
- Page template: purpose, audience, content, "See also", relevant source files (admins). No version numbers in the text any more.
- Basic / advanced: "Show advanced topics" switch in the help (remembered per browser); 24 advanced pages are hidden while it is off,
  numbering closes the gaps; a link into an advanced page turns it on. New texts help_show_advanced / help_advanced.
- New pages: key concepts, databases, phones, architecture (routing, startup, sessions, schema, rendering), form lifecycle and event
  order, how a save works, validation, sign-in methods, table reference, theming, bundled libraries, migration, glossary, FAQ.
- Differences and functions not ported (was porting-review.md): review questions removed; report functions (nuRunReport,
  nuRunReportAction, nuRunReportSave), nuGet/SetNuDataValue, nuLogout, nuBrowseRow, nuGetNumberFormat, nuSetUploadError no longer listed
  as missing; reports and SQL builder described as supported.
- dev/tests/run.php reads the pages through toc.json (every page listed, one section / h2 each, no version numbers, chapter not more
  restrictive than its pages, unique ids, links); e2e help_pages (switch, old ids, link into an advanced page).

## 0.8.492 – Recently used as one list; release gate (0.8.464–0.8.492)
- Recently used is one list: the start page row "Recently used" shows the side bar's list (per user on the server, every device) instead of
  the search box's browser history. Pages and forms are recorded also while the side bar is off; tiles opened on the start page that
  lead to no page of their own (reports, links, tools) count through a beacon (POST ?p=sidebar action used → NuSidebar::recordTile,
  answer 204, demo: read-only list). The ✕ of the row empties the same list as the side bar's ✕ / right-click menu.
- e2e home_strips rewritten for the shared list.
- Phones: page content keeps Bootstrap's .75 rem side gutter (0.8.490 used 1 rem everywhere – the procedure editor's tool buttons wrapped).
- Release gate: smoke, all e2e, compat (0.8.464–0.8.492).

## 0.8.491 – Start page: clear Recently used
- Start page: the row "Recently used" has a ✕ next to its heading – it forgets the tiles of the row (the search box keeps its
  other history) and hides the row; hidden while the row is folded. e2e home_strips checks it.

## 0.8.490 – Full-width pages, content aligned with the logo
- Page width: own pages use the full width with 1 rem on both sides (class .nuContainer, as the top bar) – the content lines up with
  the logo; centred only above 1920 px. Before: container-xl (max 1140 / 1320 px, wide empty margins). Security check and API clients
  keep their narrower layout, Help its own text column; forms, builder, report designer unchanged (already full width).

## 0.8.489 – Side bar: Clear recently used in a right-click menu
- Side bar: right-click on "Recently used" opens a small menu with "Clear recently used" (same action as the ✕ button; Esc, a
  click outside or scrolling the list closes it; context-menu key / Shift+F10 work too). New text sb_recent_clear_menu.
- e2e: sidebar clears the list through the menu; E2E_STACK=1 prints the stack of a failing test.

## 0.8.488 – Access levels: Add button border
- Access levels → Form rights: the Add button really shows its full right border now – Bootstrap gives every button of an input
  group z-index 2, so the fix of 0.8.485 (also 2) lost to the "Several…" button after it; now 4 (hover / focus stay 5).

## 0.8.487 – Start page: lighter chip and group borders
- Start page, light mode: chips (.nuHomeChip) and panel groups (.nuHomeGroup) have a lighter border (#6060602d) and no shadow
  (variables --nu-home-line / --nu-home-shadow in nuhome.css; dark mode unchanged).

## 0.8.486 – Access levels: Add form list above the grid
- Access levels → Form rights: the "Add form…" list opens above the rights grid (its sticky header and the selects showed through).

## 0.8.485 – Access levels: Add form as Tom Select
- Access levels → Form rights: "Add form…" is a searchable Tom Select (type code or description, Enter adds the row; forms already in
  the grid are greyed out; app forms and nuBuilder system forms stay in their groups) – assets/js/nuaccesslevel.js.
- The blue Add button next to "Several…" shows its full right border (the next button of the input group covered it).

## 0.8.484 – Access levels: General and Form rights tabs
- Access levels: the form has two tabs – General (code, description, group, start form, two-factor login, users and the procedure /
  report counts side by side) and Form rights (the full-width rights grid with filter, Add / Several…, data mode and form type; the
  count badge is on the tab too). The open tab is kept after Save and in the address (?tab=rights); an error opens the tab that shows it.
- Generic remembered tabs: a tab list with data-nu-tabfield="<hidden input>" writes the open tab into that input and the address (nuapp.js).
- e2e: new test access_tabs; gap_access opens the rights tab.

## 0.8.483 – Logo fixed at the left
- Navigation bar: the logo stays at the left edge of the window (1 rem margin) on every page, the search, bell and user menu at the
  right – before, the bar was centred and 1320 px wide, so the logo moved with the window width and with the scrollbar. The room of the
  scrollbar is always kept (scrollbar-gutter), so pages with and without a scrollbar no longer shift.

## 0.8.482 – File Manager editor toolbar
- File Manager (nuFiles) – the editor's header: the file name has its own row (shortened with … when too long, full name as tooltip),
  the tools below. On phones Versions, Save and Close show only their icon and the "Wrap lines" switch a wrap icon; all buttons have
  the same size.
- The editor gets nuBuilder Next's code tool buttons: Undo / Redo, Search, Replace, Toggle comment, Show spaces and tabs, Format (PHP,
  JavaScript / JSON, SQL, HTML, CSS) and Copy / Paste / Paste (replace existing) – the same as the other code editors. The editor fills
  the rest of the window, whatever the header's height.
- NuCodeTools.attach(): option noFull (no full-screen button) and toolbar.nuDetach() to attach again for another file.

## 0.8.481 – Fix: update package installable again
- Fix: 0.8.479 and 0.8.480 could not be installed by an update ("The package must not contain custom/pages/nufiles/…"): installed
  versions never let a package write into custom/. The File Manager page nuFiles now comes in apps/nufiles/ (a built-in page,
  NuPage::BUILTIN, closed to the web by apps/.htaccess); its data stays in custom/pages/nufiles/_data/. A copy in custom/pages/nufiles/
  takes precedence. dev/release.py refuses a package with such files under custom/.
- Includes everything of 0.8.479 (File Manager = nuFiles, Tiny File Manager removed) and 0.8.480 (data access per field and list column).
- nginx: add apps to the deny rule (Help → Security check → web server rules); the Security check probes apps/nufiles/.

## 0.8.480 – Data access per field and list column
- Data access per field and per list column (handover of 25 Oct 2026, step 3: specs 04 field data access and 07 browse column
  visibility). New page Form builder → Data access (?p=dataaccess&f=<form id>, right: the form builder) with the tabs Fields, List
  columns, By access level and Preview as user.
- Fields: modes Editable, Read only / Hidden (nuBuilder), Protected (shown locked, never saved), Insert only, Update only, Masked (only
  a mask such as •••• 1234 reaches the browser – last:N, first:N, email, text:…) and Withheld (not in the page at all). A default plus
  rules for an access level, a user, a permission item, a team or a department; the most specific rule wins (user > permission item >
  team / department > access level > everyone), a tie goes to the more open mode; optional SQL condition per rule (counts only when it
  returns 1, an error never counts). A field without rules keeps nuBuilder's access exactly as before.
- Enforced on the server: edit form and sub-form rows (withheld = no control, label or column; masked = locked text), HTML objects and
  breadcrumb title (hash variables blanked / masked), lookups and display refreshes, save of the main record and sub-form rows (values the
  user may not write are dropped and noted in Debug results), validation, clone (locked values come from the database), the list,
  exports, the record history and its restore, the concurrent-edit signatures.
- List columns: Visible / Hidden by default with rules per subject (a tie hides), stored in the column's sbr_json. A hidden column – also
  one showing a withheld field – is removed before the list query is built: never selected, searched, filtered, sorted or exported; a
  masked column shows the mask and is not searched, filtered or sorted.
- The globeadmin keeps nuBuilder's access; new Security setting "Apply data access rules to the globeadmin" for testing. "Act as user"
  applies the rules of that user. A new default mode sets the object's nuBuilder access to the nearest value (read only / hidden for
  users) for nuBuilder 4.9 on the same database; the Security check counts the rules.
- New table zzzzsys_nunext_object_access (step 0024), housekeeping removes rules of deleted objects. PHP functions nuFieldAccessMode()
  and nuFieldAccessAllowed() for procedures and reports.
- Help: chapter "Data access"; e2e test field_access.

## 0.8.479 – File Manager = nuFiles
- File Manager = nuFiles (handover of 25 Oct 2026, step 2: nuFiles core changes C1–C5 and C9). Tiny File Manager is removed.
- nuFiles 1.0.0 comes with nuBuilder Next as the page custom/pages/nufiles/ (updated with every release; its settings and its data
  folder _data/ stay). Every File Manager entry – start page tile, user menu, form ⋮ menu (Ctrl+Shift+Q), nuVendorLogin('TFM') –
  opens index.php?p=filemanager: the page, or for the globeadmin "Set up the File Manager" (page form nufiles, open mode tab,
  shares Uploads = the folder of the upload procedure and Web root (code) without .git / nuconfig.php, password asked again for
  code folders: setting reauth "code"). Works with every database (Tiny File Manager: MySQL only). Admin right "File Manager" as before.
- Update step 0023 deletes Tiny File Manager: its library packs (vendor/packs/tinyfilemanager-*, old packs in third_party/) and
  nuBuilder Next's copy in third_party/tinyfilemanager/ – never nuBuilder's own. A copy it cannot delete is red in the Security check.
  The library pack slot, its Security check line and the System status card are gone; $nuConfigTFMURL is no longer used.
- Page API (no version change, methods added): $nu->vendor($lib, $file) (bundled Bootstrap, Bootstrap Icons, CodeMirror, jQuery, Tom
  Select, ApexCharts with version stamp), $nu->recentAuth(), $nu->reauthUrl($back), $nu->dataDir() (<page>/_data, closed),
  $nu->dangerousName($name). nuFiles uses them by itself. PAGE_GUIDE.md and the function reference list them.
- Help: new chapter "File Manager (nuFiles)", admin tools and library packs without Tiny File Manager; nuFiles README; e2e test
  file_manager.

## 0.8.478 – Security quick wins
- Security quick wins from the security assessment of 0.8.460 (handover of 25 Oct 2026, step 1).
- Uploads (C1): the upload procedure nu_upload_file_template stores files in nu_uploads/ next to the web root – where that folder cannot
  be created (shared hosting), in nu_uploads/ inside it, closed with a deny-all .htaccess and an empty index.html – instead of the web
  root, where anyone could download them without signing in. Its answer names only the file, no longer the server path. Update step
  0022 replaces the procedure when it is an unchanged copy of nuBuilder 4.9's template or of the earlier hardened one; an edited
  procedure is kept and marked red in the Security check.
- Messages and titles (K2): nuSetTitle, nuSetLabelText and nuMessage keep HTML but remove script (<script>, on… attributes, javascript:
  links, SVG animation handlers) – a record value shown in a title no longer runs in another user's browser. Form code with onclick
  buttons in messages: nuNextSafeHtml(false) on that page. New JS function nuSafeHtml(html). Removed parts are named in the console.
- Images (K3): ?p=file serves a file shown by image objects only to users who can open one of those forms (or a form that has such a
  form as sub-form); files without an image object stay open to signed-in users, as in nuBuilder. The globeadmin sees all.
- Folder listings (K5): the root .htaccess hides files of folders without an index page (IndexIgnore – no "AllowOverride Options"
  needed); _install/ in nunext.zip gets a deny-all .htaccess.
- Safer defaults (C2 / K1): new installations switch on "Records only through the form's list" and "Do not save read-only and hidden
  fields"; existing installations keep their settings. The Security check shows both (orange while off) and the upload procedure's folder.
- Help (security chapter, uploads, settings table, nginx rule for nu_uploads/), function reference, TODO (handover steps 2–4,
  nuFiles decisions); e2e test sec_quick_wins, uppy_upload checks the folder and the answer.

## 0.8.477 – Notifications: Settings button as icon on phones
- Notifications → Manage: the Settings button shows only its gear icon on phones (below 576 px); the name stays as tooltip and for
  screen readers. e2e test ntf_settings_phone.

## 0.8.476 – Copy / paste menu on code editor labels
- Code editors: a click on the label of a code field (e.g. PHP / JavaScript on the procedure page, the code fields of the form builder)
  opens a menu with Copy (the whole code), Paste (at the cursor – replaces a selection, like Ctrl+V) and Paste (replace existing)
  (the clipboard becomes the whole code; Undo brings the old code back, no confirmation). Editors without a label (double-click
  editor, nuconfig.php editor) get a clipboard button in the toolbar with the same menu. Read-only editors offer only Copy.
- Without HTTPS or when the browser refuses to read the clipboard, Paste opens a small box to paste into, then Insert. Copy falls back
  to the older copy command; a short "Copied" badge confirms it. Keyboard: Enter / Space on the label, Esc closes the menu.
- Help: "Copy and paste" in the code editor chapter; e2e test code_clip_menu.

## 0.8.475 – Procedure editor tools on phones
- Procedure editor on phones: *Insert snippet* shows only its icon (the name stays as tooltip and for screen readers); the tool
  buttons, # and the snippet button all have the same square size (31 px) and stay in one row – before, the two-line snippet label
  stretched the whole row. On wider screens the snippet button keeps its label at the same height.
- The editor tool buttons have the same height everywhere they are used (code editors of the setup code, nuconfig.php …).
- e2e test proc_tools_phone.

## 0.8.474 – Title bars: buttons in their own row
- Fixed: title bars of the procedure, SQL builder, item and translation pages had their buttons (and on the procedure page the record
  ID) directly next to the heading – when the bar wrapped, the ID stood left of Back. Now as on every other page: heading, the ID as a
  small line below it, then one row of buttons starting with Back.
- e2e test title_bars (structure of the title bar on eight record pages, ID above the buttons on a phone).

## 0.8.473 – Setup wizard: password fields show (unchanged)
- Setup wizard, step Security: both globeadmin password fields show "(unchanged)" – left empty, the current password stays (once a new
  password has been entered in this run, the field says "entered – leave empty to keep it" as before).
- The e-mail change of 0.8.472 is taken back (a misunderstanding): the globeadmin's e-mail field shows the stored address again, without
  "(unchanged)" and without "Remove the address".
- Help (Setup wizard); e2e test wizard_password (replaces wizard_email).

## 0.8.472 – Setup wizard: globeadmin e-mail as (unchanged)
- Setup wizard run again, step Security: a stored globeadmin e-mail address is shown as placeholder "(unchanged) address" in an empty
  field (as the password) – leaving it empty keeps it, typing a new one replaces it, *Remove the address* clears it.
- Help (Setup wizard); e2e test wizard_email.

## 0.8.471 – Lists on phones: cards or table
- System lists on phones (users, access levels, forms, procedures, reports, log …): cards or table.
- Per view: the editor's tab Phone has *On phones: Cards / Table* (stored with the view – a shared view shows the same to everyone).
- Per device: a cards / table button next to the view menu (only below 768 px) switches the list; the choice is kept on the device for
  this list (read before the page is drawn – no flicker); switching back to the view's layout removes it.
- The table on a phone: smaller text and padding, no line breaks, the first column stays in place while the others scroll sideways;
  a tap on a row opens the record as before.
- Help (List views); e2e test list_phone_layout.

## 0.8.470 – Confirmation dialogs readable in dark mode
- Fixed: confirmation dialogs (Delete … – jquery-confirm, also those of nuBuilder form code) were unreadable in dark mode – the box stayed
  white while title and text took the light text colour. They now follow the theme: dark box with light text, grey Cancel, darker
  backdrop; light mode with dark text as before.
- e2e test confirm_dark (contrast of title and text at least 4.5:1).

## 0.8.469 – Notes: delete button in each row
- Notes: a delete button at the very left of each row of the list – it asks once (as Delete in the note) and deletes the note without
  opening it; the list reloads with a "Record deleted" notice. The delete goes through the form API (right to delete, Before Delete,
  nu_before_delete, audit trail). Shown only with the right to delete notes – not in lookups, the print view or demo mode.
- TODO.md: section "Open questions for the owner" (nuHideHolders(0)).
- Help (Notes); e2e test notes_row_delete.

## 0.8.468 – nuBrowseRow; nuSelectBrowse and nuSubformValue as in nuBuilder
- nuBuilder JavaScript checked against the owner's notes (nuBeforeDelete, nuBrowseRow, nuEndsWith / nuStartsWith, nuHideHolders,
  nuOnClone, nuOnLoad, nuOnSelectTab, nuOnSetSaved, nuOnTabSelected, nuSelectBrowse, nuSubformValue):
- New: nuBrowseRow(elOrEvent, columnNumberOrId) as nuBuilder 4.7+ – {pk, row, column, colId, html, value, $cell} of the clicked browse
  cell or of another cell of the same row (zero-based column number or the column id); browse cells carry data-nu-column-id.
- Fixed: nuSelectBrowse(event, element) gets the clicked cell, as nuBuilder – before, a cell with a style class gave the inner element,
  so $(element).attr('data-nu-primary-key') was empty.
- Fixed: nuSubformValue(el, field) returns the value as shown in the field (formatted numbers stay formatted), as nuBuilder.
- Function reference: nuBrowseRow, nuSelectBrowse, nuSubformValue; e2e test nub_js_notes.

## 0.8.467 – To do: fold sections, collapse / expand all
- To do page (developer mode): every section of TODO.md folds – a tap on its heading closes or opens it; the heading shows the number
  of open points. *Collapse all* / *Expand all* in the title bar folds or opens all sections at once (the label follows the state);
  folded sections are remembered on the device (assets/js/nutodo.js).
- e2e test todo_fold.

## 0.8.466 – Lists on phones: numbers inside the cards
- Lists on phones: values that are links (e.g. the number of users of an access level) stay inside their card. A card is a link
  itself, and a link inside it ended the card early – the number appeared below the card. Inside a card such values are now plain text
  (the whole card still opens the record); the table on wider screens keeps the links.
- e2e test list_cards (access levels, users, forms, procedures, reports at phone width).

## 0.8.465 – Start page: fold Favourites and Recently used
- Start page: the rows *Favourites* and *Recently used* fold – a tap on the heading closes the row (▸ and the number of entries) or
  opens it again (▾). The state is remembered per device, for each row separately; without a choice both are open, on phones
  (below 576 px) *Recently used* starts folded.
- Fixed: the Customise panel showed a tab without content (the filter of empty tabs was inside a comment).
- Help (Your start page); e2e test home_strips.

## 0.8.464 – Documentation in two tabs: Guide and Code reference
- Documentation in two tabs: *Guide* (docs/nunext-docs.htm) and *Code reference* (new file docs/nunext-ref.htm) – the developer
  reference (hooks, hash variables, PHP / JavaScript helpers), the function reference, Pages (custom PHP), start page hooks, REST API,
  Compatibility check and Development with Claude moved to the code reference. The guide page is about a quarter smaller.
- The code reference is loaded only when its tab is opened (or a link, #anchor or search needs it); each tab has its own contents list.
  ?p=help&tab=ref opens it; old links such as ?p=help#api or #fn-php-nuRunQuery open the right tab by themselves.
- Search: in the open tab; *Search both tabs* searches both, shows the hits per tab and switches to the tab with hits.
- The tab is shown only to readers who may see something in it (globeadmin, admin roles; users with form builder rights see *Pages*);
  the user preview shows none.
- Tests: dev/tests/run.php checks that ids are unique over both files and that every #link of the help and every help link of the
  tutorial points to an existing id; e2e test help_tabs (on-demand loading, links into the other tab, search in both tabs, user view).

## 0.8.463 – Release gate
- Release gate for 0.8.458–0.8.462 (permission items as a table, uploads with Uppy, side bar with favourites and recently used,
  gap analysis nuBuilder 4.9 / nuBuilder Next: data mode / form type, access condition in the save transaction, global hooks,
  sub-form calc, onnuload / onenter, no own tables before the globeadmin's sign-in, nuFORMdata, Compatibility check G1–G8):
  smoke, all end-to-end tests and the cross-tests against nuBuilder passed.

## 0.8.462 – Gap analysis: global hooks, sub-form calc, onnuload / onenter, no own tables before sign-in
- Gap analysis nuBuilder 4.9 / nuBuilder Next, second part (items 3–9 of the owner's list; B1 stays the owner's decision).
- B2 – no changes to a live nuBuilder database by a copy next to it: nuBuilder Next's own tables (zzzzsys_nunext_*) are created only
  by the installer, cron.php or the globeadmin's first sign-in – never by a request without a login (login page, failed sign-in) and
  not at all while an existing nuBuilder database is blocked (also before the set-up, when nuBuilder's tables are there and
  $nuConfigAllowExistingNuDB is not set). Until the globeadmin has signed in once, other users see "nuBuilder Next is not set up yet".
  Once the tables exist, signed-in requests apply an update's database steps as before.
- B5 – nuBuilder's global hook procedures: nu_before_save (before every Before Browse and Before Save, also the browse export),
  nu_before_edit, nu_before_delete, nu_startup (after every sign-in – login form, link, demo, second factor; $error ends the
  session with that text), nu_invalid_login, nu_check_password_policy (user form, own password, reset link, REST API: $newPassword,
  $userId, $check = false or nuDisplayError refuses), nu_after_update (after the database steps of an update, also unattended) and
  nu_debug_result_added ($nuDebugId, $nuDebugMessage). An error in a save hook stops the save.
- B6 – calc objects in grid sub-forms: the formula gets the row prefix as in nuBuilder (nuTotal('qty') = this row's field), so row values
  and totals are right; calculating no longer marks the blank new row as edited – a new record with such a sub-form saves again and
  afterinsertrow runs once per new row.
- B7 – object events onnuload (after the calc objects, before nuOnLoad, "this" as nuBuilder rewrites it) and onenter (Enter key).
- Smaller differences: nuFORMdata in the hash of Before Save / After Save with nuGetNuDataValue() and nuSetNuDataValue() (a change in
  Before Save is saved – edit form and the first row of a sub-form); #USER_NAME# is sus_name (was first + last name);
  nuLookupRecord() has the key as ID; the group footer of an empty (NULL) report group is blank instead of 0.00.
  Not changed on purpose: #RECORD_ID# / #FORM_ID# of hidden procedures.
- Compatibility check: new findings G1–G8 – access levels with data mode / form type, global hook procedures, calc objects on
  sub-forms, onnuload / onenter, nuFORMdata, scripts / frames / styles / images from other sites (blocked by the Content Security
  Policy), hash variables nuBuilder Next does not set, hidden procedures reading #RECORD_ID# / #FORM_ID#.
- Tests: the test application of the analysis is in dev/tests/gapkit/; e2e tests gap_hooks, gap_calc_events, gap_schema (fresh
  database and a second server), gap_small, gap_compat; compat.js loads the test application (GAPKIT=0 leaves it out).
- Help: global hooks, nuFORMdata, object events, own tables on the first sign-in, Compatibility check G1–G8; function reference
  nuGetNuDataValue / nuSetNuDataValue, nuLookupRecord with ID.

## 0.8.461 – Access level data mode and form type; saves with access conditions
- Fixed (gap analysis B4, data): a form with an object of access 9 (access condition) could not be saved – the condition's read-only
  check started its own transaction inside the save, which in MySQL / MariaDB commits the save half way (main row written, After Save
  and sub-form rows skipped, "There is no active transaction"). Inside a running transaction `NuDB::readOnly()` now uses a SAVEPOINT
  (SQL Server: SAVE TRANSACTION) and rolls back to it.
- Fixed (gap analysis B3, access): nuBuilder's per-form *Data mode* and *Form type* of the access level are enforced, as in 4.9 –
  data mode 0 (no changes to existing records): existing records open read only without Save, the server refuses a save
  ("Changes to existing records are not allowed"); new records, Clone and Delete follow their own rights. Form type 0 (browse only):
  no record opens, also no new one (no Add, rows open nothing); form type 1 (edit only): no list and no list export. The globeadmin
  and admin roles with "change" on the form are not limited.
- Access levels: two new columns per form, *Data mode* and *Form type* (as nuBuilder's access level form); a save without a change
  leaves nuBuilder's rows as they were.
- Tests: the gap analysis' test application in dev/tests/gapkit (forms tt*, users ttfull / ttlim, global hooks, events, access 9);
  e2e tests gap_access and gap_access9.

## 0.8.460 – Side bar: favourites and recently used
- Side bar (optional): a column on the left of every page with **Favourites** – the start page's ☆ tiles, same order – and
  **Recently used** – the last 8 pages and forms (a form counts once, whichever record). Each user switches it on or off in the user
  menu → *Side bar*; the globeadmin sets the default for everybody without an own choice (*Side bar for everyone by default*; off
  until then). Entries without the right to open them are not shown.
- ☆ next to an entry makes a start page tile a favourite or stops it – the start page shows the same change (admins: the layout,
  users: their own favourites of their start page). ⊗ empties *Recently used*.
- « collapses it to an icon strip (names on hover, remembered per device, no jump while the page loads); below 992 px it is a drawer
  opened by the button left of the logo (Esc / a tap beside it closes it). Colours of the start page groups, light and dark mode;
  the current page is marked.
- Recently used is kept per user in the new table zzzzsys_nunext_recent (update step 0021-recent, the last 10) and only while the side
  bar is on; demo visitors keep everything for the session; not recorded while the globeadmin acts as another user.
- Help chapter *Side bar*; e2e test sidebar (on / off, recent order, current page, ☆ both ways, icon strip, clear, default for users,
  own choice, phone drawer); a11y: favourites title 4.5:1 in light mode.

## 0.8.459 – Uploads with Uppy (file target File System)
- Uploads with Uppy, as nuBuilder 4.9: a file input with the target *File System* (`sob_input_file_target` 1) shows its HTML code –
  nuBuilder's Uppy template – and uploads files to a folder on the server (compatibility report M5). nuBuilder's replacements
  (`#uppy_div#`, `#this_object_id#`, `nuInitUppy_<id>()`, `.cssNumber(`, `new Uppy.Core()`), `nuUppyCreate()`, `nuUppySetLanguage()`,
  `nuUppyGetLanguageCodeAndLocale()` and the hook `nuOnFileUploadComplete()`; templates written for nuBuilder run unchanged.
- Uppy is a library pack (slot `uppy`, `vendor/packs/uppy-<version>/`, not in `nunext.zip`): Update → Libraries lists it with version,
  self-test and upload; form pages load it only where a form uses it; a missing pack shows the globeadmin a notice. Pack
  `nunext-lib-uppy-4.2.0.zip` = the build nuBuilder 4.9.2 ships (Uppy core 4.2.0, locales).
- Upload route `index.php?p=upload`: `nuUppyCreate()` sends the template's endpoint `core/nuapi.php` there with the CSRF header (the
  login counts – nuBuilder's `session_id` is not used) and adds the form id. The procedure named in the template runs with the user's
  procedure rights and the form's hash variables; its `$result` and HTTP status are the answer, as in nuBuilder. File names a web
  server could run or obey (`.php`, `.phtml`, `.phar`, `.htaccess`, `.user.ini` …, also `x.php.pdf`) are refused before any procedure
  runs. Uploads are logged (*File uploaded* / *File upload refused*); demo visitors cannot upload.
- PHP: a procedure's variable `$result` is kept (`NuPhp::$result`, nuBuilder's `nuRunPHPHiddenResult`); new `nuSetUploadError()`.
- Update step `0020-upload-template`: databases without nuBuilder's rows get the snippet `nu_upload_file_uppy_code_template`
  (nuBuilder's text) and `nu_upload_file_template` in a hardened version – the extension must fit the content type, no HTML /
  JavaScript / SVG / XML, an existing file is never overwritten (`name-1.pdf`). It runs in nuBuilder too. Existing rows stay.
- Form builder: *File target* (Database / File System) for file inputs; File System shows the HTML code and fills in the Uppy
  template when it is empty. The object is never saved with the record, validated or offered as a new column.
- The Uppy dashboard follows dark mode when the template sets no theme.
- Help (Forms → File uploads to the server, Libraries), porting review, function reference; e2e test `uppy_upload` (real uploads,
  name guard, type check, no overwrite, log, CSRF, record save, step 0020). Development notes: PHPStan 2.1.17 as in CI.

## 0.8.458 – Permission items as a table in the user form
- User form → Permission items: the items are a table now – checkbox, ident, description and group, one row per item (before: a grid
  of checkboxes under group headings). A click anywhere on a row ticks or unticks it; search, group filter, *All* / *None* and the
  count work as before. On phones the description sits below the ident and the group column is left out.
- Help (Users → Permission items); e2e test user_tabs checks the table and the row click.

## 0.8.457 – Release gate
- Release gate for 0.8.455–0.8.456 (Customise as an icon next to the search, function reference with PHP / JavaScript tabs, examples
  and results): smoke, all end-to-end tests and the cross-tests against nuBuilder passed.
- Tests: the sign-in helpers of `dev/tests/smoke.js` and `dev/tests/e2e.js` wait for the page the click opens (`waitForNavigation`)
  instead of `waitForLoadState`, which returned at once on the already loaded sign-in page – a failed sign-in could be cut off before
  it was counted, so "login rate limit without cookies" failed now and then.

## 0.8.456 – Function reference: PHP / JavaScript tabs with examples and results
- Help → Function reference: two tabs, "PHP functions" and "JavaScript functions" (the last tab is remembered; a link to a function
  of the other tab, e.g. from the contents or the A–Z index, opens that tab). Group chips on top of each tab.
- Every function (635) now has a sample call, and the 338 that return a value a sample result – shown as "console.log()" output
  for JavaScript examples that log, otherwise as "Result". Cards in the style of nuBuilder's wiki: signature, parameters (type,
  default, description), returns, description, example with copy button, result and "Also see" links to related functions.
- The help search ignores the "Also see" links; opening the help with #function jumps there at once.

## 0.8.455 – Customise as an icon next to the search
Start page: the Customise button sits right next to the favourites (☆) button and shows only its icon (name as tooltip); the search field is at most 300 px wide.

## 0.8.454 – Custom user fields
Custom user fields: Users → Custom user fields (start page tile, admin right "Custom user fields") adds own fields to the user form – label (translatable), code, type (text, long text, whole number, number, date, yes / no, e-mail, phone, web address, choice list with fixed values or a read-only SELECT), default, help text (i), required, unique, "In the users list", and who edits it (admins with rights on users, only the globeadmin, or the user himself on My account). Values live in zzzzsys_nunext_user_ext – one row per user, one real column per field, joinable with LEFT JOIN zzzzsys_nunext_user_ext USING (zzzzsys_user_id) in browse SQL, reports and lookups; deleting a field offers a CSV of its values first.
Where they show up: user form tab "More"; "My account" in the user menu (fields the user edits himself); users list columns, filters and search; CSV user import and its template; hash variables #USER_<CODE># (also in the # menu); PHP nuNextUserField() / nuNextSetUserField(); JavaScript nuNextUserField(); REST /v1/users "fields"; conditions of user start page tiles and groups; the log.
Database step 0019-user-fields (zzzzsys_nunext_user_field). Help chapter Users → Custom user fields; README; e2e test user_fields.

## 0.8.453 – Customise panel: Appearance first
Start page → Customise: the tabs are now Appearance · Content · Layouts; Appearance opens first (later the last tab used).

## 0.8.452 – One Customise button on the start page
Start page: one "Customise" button instead of "View" and "Customise". Its panel has three tabs (the last one used opens again): Content – "Edit tiles and groups" starts the edit mode (users: Personalise); Appearance – how the tiles look (before: View; key V opens this tab), with "Changes apply to: only me / everyone"; Layouts – choose, save, rename, share and delete layouts. Each setting is in one place only: the tile size was removed from the edit bar (it is the tile style on Appearance).
Help and tutorial updated; e2e test home_customise.

## 0.8.451 – Delete several backups, clean-up rule, no blank tab when paging
Update page → Backups: tick several backups (or all on the page) and "Delete selected (n)" – the confirmation shows how many and how much space is freed. "Clean up…": keep the newest n backups or delete backups older than n days, with a preview of what would go, "Delete now" and "Save rule"; optionally applied automatically after each update. The newest backup and the newest safety backup made before a roll back are never deleted this way (lock instead of a checkbox; the server checks too). Every deletion is logged ("Backups deleted"), also of a single backup.
Paging a table in a tab (update page → Backups / History) no longer blanks the tab for a moment: pager links and redirects name the tab (?tab=), so the server opens it directly; the same for the Setup code page after saving.
Development: no gate reminders (this account has no GitHub connection – a gate runs the full test suite locally, without a push); e2e test backups_bulk with dev/tests/fakebackups.py.
Tests: list_footer no longer depends on the amount of log data.

## 0.8.450 – Update from GitHub foldable
Update page: "Update from GitHub" can be folded (chevron before the title) – open by default, the folded state is remembered in the browser, a newer release keeps it open; Settings unfolds it first.

## 0.8.449 – Compact properties panel in the form builder
Form builder: the properties panel packs its fields tighter when it is wide (preview hidden, wide screens) – three or four fields per row, single-line fields no longer full width; text and code areas stay wide. The normal layout with the preview is unchanged.

## 0.8.448 – Documentation brought up to date
Docs: README (e-mail OAuth 2 and connection check, user start pages, Setup code, Insert variable), help (authentication methods, builder buttons), porting review (M6 includes, Setup → Include) and the development notes brought up to date.

## 0.8.447 – Form builder buttons below the title
Form builder: Back, Save, Undo, Open form, Change with AI and Delete form are in their own row below the title.

## 0.8.446 – Slimmer options menu
Forms: the options menu (⋮) no longer lists Add record, Print, Search, Form info, Form properties and Form object list – they have their own buttons on the page; their keyboard shortcuts (Ctrl+Shift+A / P / S / M / F / O) still work, and Ctrl+Shift+M now opens the form info panel (i). e2e test options_menu.

## 0.8.445 – SMTP login with OAuth 2 (Google, Microsoft 365)
E-mail: SMTP login with OAuth 2 (XOAUTH2) – authentication method "OAuth 2" in E-mail → Settings with provider Google, Microsoft 365 or another OAuth 2 service (own addresses and scope), client ID / secret, the redirect URI to copy (oauth.php) and "Save and connect account": the provider's sign-in page, back with the permission, "Connected: <mailbox>". Access tokens are fetched with the refresh token when needed (no Composer / League libraries – PHPMailer's own OAuth interface); used by every mail of nuBuilder Next, the test mail and Check connection ("login … · OAuth 2"). Client secret and tokens encrypted with $nuConfigSecretKey (warning without a key), not in Copy settings, hidden in the server conversation; connect / failure / disconnect logged.
Help: chapter E-mail → OAuth 2 with the setup at Google and Microsoft 365 step by step and what to do when it fails.
Tests: dev/tests/fakeoauth.py (fake OAuth provider), fakesmtp.py with XOAUTH2, RCPT and DATA; e2e test mail_oauth (connect, check, test mail, token refresh, foreign state refused, disconnect).

## 0.8.444 – Setup code page, Include on form pages, no tab flash
Admin tools → Setup code (new page, admin right "Setup code" = full access): nuBuilder's Setup → Header (JavaScript), Style (CSS) and Include (HTML) in code editors, saved to the same zzzzsys_setup fields; only changed fields are written, a field changed elsewhere meanwhile is not overwritten (the text is kept); logged; tabs in the address.
Form pages: Setup → Include is used – its <link>, <script> and <style> elements (other text, comments and nuBuilder's default text ignored) after the runtime, before Setup → Header; addresses on other servers allowed by the page's Content-Security-Policy.
Tabs that a script opens after loading (update page #backups / #history, the last tab of a procedure) no longer flash the first tab while the page loads (data-nu-tab-restore).
Also in 0.8.443 (not listed there): JavaScript nuSetSaveButtonPosition(top, left, height, width, fontSize) as in nuBuilder (absolute layout).
e2e test setup_code.

## 0.8.443 – nuconfig.php: IncludeJS / IncludeCSS
nuconfig.php: nuBuilder's $nuConfigIncludeJS and $nuConfigIncludeCSS are supported (form pages; a file name or a list) – loaded after the runtime, before Setup → Header and the form's code (CSS after nuBuilder Next's styles); https:// addresses as they are (added to the page's Content-Security-Policy), relative paths from the nuBuilder Next folder, else from nuBuilder's folder, with the file's change time (?v=). Compatibility report: M6 supported.
$nuConfigIncludePHP: a relative path is also looked for in nuBuilder's folder, so the line of nuBuilder's nuconfig.php works unchanged.
Security check: include files that are not found are named. Insert variable: $nuConfigIncludeJS / CSS added (group Includes). e2e test config_includes.

## 0.8.442 – nuconfig.php: Insert variable
nuconfig.php editor: "Insert variable" – lists the variables nuBuilder Next reads that the file does not set yet (nuconfig-sample.php plus the ones read only by the code, without developer switches; NuConfigFile::catalog) in groups, with default value and comment; commented-out lines are marked. A click inserts the line below the cursor (otherwise at the end, before a closing ?>); own variables with name, type (text / number / true / false) and comment. Nothing is written before Save. e2e test config_insert.

## 0.8.441 – count() out of loop conditions
Code: count() no longer in for-loop conditions (browse SQL parser, form spec, select options of the form runtime, report group headers) – DeepSource PHP-P1000; no change in behaviour.

## 0.8.440 – Release script without shell call
dev/release.py: the clean-up of failed logins before the browser suites runs mysql without a shell (DeepSource BAN-B602; development only, not in the install package).

## 0.8.439 – Builder preview: Browse or Edit
Form builder: the preview of a Browse and edit form switches between Browse (the list – browse columns, browse SQL, rows per page, of the draft too) and Edit (a record); remembered per form in the browser, the browse columns and the Browse tab of the form settings switch to the list. e2e test builder_preview_mode.

## 0.8.438 – nu_home hooks, user form tabs
Start page hooks renamed: the procedures nunext_home and nunext_home_user are now nu_home and nu_home_user. The update renames existing procedures once (database step 0018-home-hook-codes; not when the new code is taken already) and the description of the setting $nuConfigHomeHooks; the old codes no longer run.
User form: tabs General and Permission items (with the number ticked); one Save stores both, the tab stays open after Save (?tab=perm), a field the browser finds invalid opens its tab. e2e test user_tabs.

## 0.8.437 – Page size menu in the list footer
Lists: with several pages the page size in the footer is a menu – 10 / 25 / 50 / 100 / 250 / 500 rows (system lists, form browse lists, debug results); the choice stays while paging, sorting and searching (?per=). e2e test list_footer extended.

## 0.8.436 – Pager only when there is more than one page
Lists: the footer shows the pager and the page size only when the records fill more than one page; a list that fits on one page shows only the total (all system lists, form browse lists, debug results). The forms list keeps 500 per page, so its pager appears from the 501st form. e2e test list_footer.

## 0.8.435 – Form info for the globeadmin
Forms: form info for the globeadmin – an (i) button next to Delete (browse and edit) opens a panel with title, code, description, type, form ID, table, primary key and browse SQL; in a record also the record ID and created / last changed (time and login) from the audit trail. Every value has a copy button, "Copy all" copies everything as "Label: value" lines; Esc or a click outside closes it.
Copy helper data-nu-copy-text (nuapp.js) with a fallback for http without TLS. e2e test form_info (also: not shown to other users).

## 0.8.434 – E-mail template: no code title
E-mail templates: the code is no longer repeated as a title next to Save (it is in the Code field and the folded line); screen readers still get it as heading. A new template keeps its title.

## 0.8.433 – Code clean-up (DeepScan)
Code clean-up after a DeepScan review (no change in behaviour): procedure result also without a JSON object, redundant jQuery and window checks in the runtime removed, unused function reload (form builder) and tableValue (import) removed, unused parameters of setState and the designer's drag removed, info bar destroy() called with its one argument; e2e test edit_conflict checks the draft save.

## 0.8.432 – E-mail: check connection, foldable template fields
E-mail → Settings / Test: new "Check connection" – tests the saved SMTP settings without sending anything (connect, encryption SSL/TLS or STARTTLS, login, sender address via MAIL FROM, then RSET/QUIT); each step with the server's answer, conversation with hidden passwords, logged as email_check / email_check_failed.
E-mail templates: code, group, category, language, description and To/Cc/Bcc fold away under "Template and recipients"; the folded line shows code · description · To; the state is remembered in the browser, a field with an error opens it again.
Tests: dev/tests/fakesmtp.py (local fake SMTP server) and e2e tests mail_check and emt_fold.

## 0.8.431 – Tiny File Manager status
- Security check / Update → Libraries: Tiny File Manager shows OK when the copy's NUNEXT-VERSION.txt marks CVE-2025-15138 as patched
  (as before), now with a short note while the newer reports for versions up to 2.6 – CVE-2025-46651 (upload from URL) and
  CVE-2026-108801 (upload via fullpath, October 2026) – are not marked patched too; a copy without that file still gets the warning.
- Help (libraries: NUNEXT-VERSION.txt example with the three CVE lines).

## 0.8.430 – PHP 8.1: GitHub download
- Fixed on PHP 8.1: downloads from GitHub (installer step Libraries, Update → Look on GitHub, library packs, `cron.php update --github`)
  and the unattended update's download stopped with "Undefined constant CURLOPT_XFERINFOFUNCTION" – that option exists only from PHP 8.2
  on. PHP 8.1 now uses CURLOPT_PROGRESSFUNCTION (same callback, same 64 MB limit): `nu_curl_progress_opt()`.
- Unit test: no PHP 8.2+ functions or constants without a check in the code (PHPStan's phpVersion 8.1 does not catch constants).

## 0.8.429 – Release gate
- Release gate for 0.8.424–0.8.428 (release notes template, start pages of users, sample start pages, search highlighting and
  nuBuilder's search syntax, back to all records in lists): smoke, all end-to-end tests and the cross-tests against nuBuilder passed.

## 0.8.428 – Back to all records in lists
- Form lists: a × button right of the search ("Reset filter", as in nuBuilder Next's own lists) while a search or a column filter is
  active – it shows all records again; sorting, rows per page and a filter set by form code (nuSetBrowseFilter) stay.
- All lists: Esc in the search field and the browser's × in the field empty it and show the list without the search words at once
  (before, the × only emptied the box). Esc in an empty field does nothing, so a lookup window still closes with it.
- Help (Lists → Search); e2e test browse_reset.

## 0.8.427 – Search highlighting in lists
- Browse lists highlight the search words, as in nuBuilder (nuHighlightSearch runs after the list is loaded, before nuOnLoad) – but
  better: every occurrence (nuBuilder: the first per text piece), all words in one pass (no marks inside marks), case- and
  accent-insensitive like the database (zurich finds and marks Zürich, ß = ss) with exact positions (nuBuilder's accent mode marked the
  rest of the text too), only in the columns that are searched (nuSetNoSearchColumns / nuSetSearchColumns), and not inside form fields,
  buttons or `.nuNoHighlight`. Colour: CSS variable `--nu-highlight` (light and dark mode).
- nuBuilder's search syntax in browse lists: `"phrases"` in double quotes and exclusions `-word` / `-"phrase"` (before, a minus was searched
  literally). An empty column counts as not containing an excluded word.
- nuBuilder Next's own lists (users, forms, procedures …) mark their search words too.
- `$.fn.nuHighlight(pattern, accentInsensitive)` takes a word or a list; new `$.fn.nuUnhighlight()`, `nuHighlightText()`, `nuHighlightClear()`.
  Marks are `<mark class="nuHighlight">` (nuBuilder: `<span class="nuBrowseSearch">`, the class of the search form in nuBuilder Next).
- Help (Lists → Search), function reference, porting review; unit test for the search terms, e2e test browse_highlight.

## 0.8.426 – Sample start pages of users
- Sample data 15: example start pages of users – sample_sales (Dario): a sales desk in the style Cards with a favourites row, a *New order*
  tile, a report and a group *Pricing* only for the permission item sample_discount; sample_manager (Carla): two tabs *Daily work* /
  *Insights* with group colours, a procedure tile and a group *Team lead* only for team Lead; sample_editor (Ben): a list in two columns
  with *New …* tiles and a report only for the positions Clerk and Manager. sample_viewer and sample_secure keep the automatic page.
  Admin tools → Sample data → *Refresh* installs them; removing the sample data also removes start pages saved later for a sample access level.
- Help (Start pages of users → Examples, Sample data), tutorial lesson *Start pages of users* and the sample data page point to them;
  e2e test home_user checks the three pages.

## 0.8.425 – Start pages of users
- Start pages of users: users without an admin role get a tile start page too – one per access level, with the same groups, tabs,
  tile styles and View panel as the globeadmin's. Without a page of its own an access level uses the default for all access levels,
  else an automatic page with its forms (home form first) and the reports it may run. The table "My forms and rights" is gone; the
  globeadmin sees it (collapsed) while acting as the user.
- Editor: Access levels → a level → *Start page*, or Access levels ▾ → *Start pages of users* (right "Start page layout"): *Start page
  for* (default or an access level), a preview with that level's rights, Customise, *Use the default* / *Remove the default*.
- Tiles for forms, reports (new tile type, also on the admin start page and in `nuHomeAddTile()`), procedures (run with the user's rights),
  links and a few pages. *Only for*: a tile or a whole group can be limited to permission items, team, department or position; the
  editor marks such tiles with a funnel.
- Users: *Personalise* – own favourites and tiles hidden only for them (*Hidden by you*, *Back to the standard*); *View* changes only
  their own view.
- Hook procedure `nunext_home_user` for these pages (`#HOME_PAGE#`, `#HOME_ACCESS#`); `nunext_home` keeps running only on the admin page.
- Fixed: on the tile start page the dashboards of an admin role user's access level did not load (their script was dropped).
- Help: chapters *Start pages of users* and *Your start page*; tutorial lesson *Start pages of users*; function reference example of
  `nuHomeAddTile()` corrected (`url`, not `href`). E2E test `home_user`.

## 0.8.424 – Release notes: last published release
- Release notes template (`dev/release-notes.md`): the last published GitHub release is v0.8.423 now – the next notes cover
  the changes after it.

## 0.8.423 – Release gate
- Release gate for 0.8.419–0.8.423 (release notes template, start page View panel, installer required fields, Panels quick actions,
  Back from forms opened by page forms): smoke, all end-to-end tests and the cross-tests against nuBuilder passed.

## 0.8.422 – Page forms: Back returns to the page
- Page forms: forms opened from a page now go *Back* to the page instead of the Forms list. `$nu->formUrl()` adds a breadcrumb trail
  (`&bt=`) – the page's own breadcrumbs plus the page; `NuPage.openForm()` passes the same trail through the window around the page
  (assets/js/nupagehost.js used to drop it). A page shown in a launch form's iframe leads back to that form, with its description in the
  breadcrumbs. Breadcrumbs: Home › page › form; from a record: record → list → page. Pages need no own code for it (no internal class).
- `custom/PAGE_GUIDE.md` and the help: links to forms inside a page need `target="_top"` (the page runs in an iframe) or
  `NuPage.openForm()`. E2E test `page_back`.

## 0.8.421 – Installer: required fields, Panels quick actions
- Installer: required fields have a red star after their label and a legend "* Required field" above them – token, database host and
  name, the administrator's login name and password (both fields; not when the password is kept), time zone and session timeout.
  The administrator's e-mail is optional; it gets the star (and becomes required) only while two-step login is ticked.
- Start page, tile style Panels: the quick actions + and ▾ are shown at the end of a row (small, framed on hover) – the pages behind a
  tile can be opened and pinned as in the other styles. They follow the switch *Quick actions* of the View panel; Launcher keeps
  them hidden (no room – the hover card lists the pages there).

## 0.8.420 – Start page: View panel
- Start page: the ▾ menu next to Customise is replaced by a **View** panel (button `View` next to the search, key `V`): how the tiles
  look, applied at once without reloading – a drawer on the right on wide screens (the page moves aside), an overlay on tablets, a sheet
  from the bottom on phones. Its section *Layout* holds the saved layouts (switch, + Save as, ⋯ name / visibility, delete, default).
- Tile styles: Large, Cards (new), Compact, List (1, 2 or Auto columns; readable or full width), Launcher (new, big icons), Panels (new,
  one card per group with links), Table (new, sortable by name, group and status – not saved). All styles share one tile markup; the
  style, descriptions and navigation are classes, sized by container queries.
- Descriptions: Auto, Always, Tooltip, Hover card (description, badge and the pages behind ▾), Info icon (ⓘ), Off – with lines and hover
  delay; keyboard focus and a long press on touch screens show them too. Navigation: Groups, Tabs, Sidebar (new, a drop-down list on narrow
  screens), No groups. Rows on top: favourites and recently used tiles (the history of Ctrl+K, tiles opened on the start page count too).
  Look: density, icon style (soft, solid, outline, grey, plain), a colour per group, badges, quick actions.
- Per tab (Tabs / Sidebar): a tab may have its own tile style. Per screen size: settings for all sizes or only the phone / tablet / desktop
  (width of the page, not the device); phones without own settings show a one-column list and the sidebar instead of tabs.
- Shared layouts: changes in View go to the person's own view of the layout (users: `sus_json` key `NUNEXT_HOME_VIEW`, globeadmin: setting
  `home_view_ga`, demo visitors: the session) – tiles, groups and tabs keep coming from the layout; *Undo my changes*. With the right
  *Start page layout*: *Only me* (default each time the panel opens) or *Everyone using "…"* (note, Undo in the toast); *Make my view the
  layout's view*. The server writes the layout only when it may be changed (`view_layout`, otherwise 403) and cleans every payload.
- Layouts keep a new key `view`; layouts of earlier versions look as before (size → style, display → navigation, the compact tooltip keeps
  its 800 ms). `size` and `display` are derived from it (hook variables `#HOME_SIZE#` / `#HOME_DISPLAY#`, Customise); new hook variable
  `#HOME_VIEW#` and JavaScript `nuHome.view` + event `view`. Profiles carry a view (Developer: compact, tabs, hover card). Groups accept an
  own colour (`groups[].color`).
- Texts in all languages, help (start page chapter), tutorial, e2e test `home_view`, unit tests for the view model.

## 0.8.419 – Release notes template
- Developer files: dev/release-notes.md – template for the GitHub release notes (tag, title, attachment, pre-release; structure:
  link to the changelog, alpha note, highlights, security, steps after updating; example of v0.8.418; last published release).
  Referenced in the development notes and in Help → Development with Claude.

## 0.8.418 – Release gate
- Release gate for 0.8.416–0.8.417 (Excel writer revised, patched library CVEs accepted): smoke, all end-to-end tests and the
  cross-tests against nuBuilder passed.

## 0.8.417 – Patched library CVEs accepted
- Security check / Libraries: a CVE line in a library's NUNEXT-VERSION.txt that starts with "patched" (e.g. "CVE-2025-15138: patched
  locally 2026-10-23") now counts as dealt with, like "fixed" – the Tiny File Manager warning goes away for a patched own build.

## 0.8.416 – Excel writer revised
- Excel writer (NuXlsx) revised – fixes in the generated file:
  text like `ABC_x0041_` stays as typed (`_x005F_` escaping); numbers with 15 significant digits (1e-20 no longer 0, -0 → 0);
  formulas are recalculated when the file is opened (LibreOffice, previews), optional cached result `NuXlsx::formula($f, value: …)`;
  functions newer than Excel 2007 (TEXTJOIN, IFS, XLOOKUP …) get their `_xlfn.` prefix; `height()` also on rows without cells;
  `false` in a cell style removes a value of the row style (`['bold' => false]`); one-cell merges are ignored, overlapping ones refused;
  Windows line breaks become `\n`; new helper `NuXlsx::rangeRef()`.
- Changed on purpose (check exports that rely on them): the autofilter covers the header and the data block below it (until the first
  empty row); a sheet named `History` (reserved by Excel) becomes `History 2`; NAN / INF are empty cells; dates before 1900-03-01 or after
  9999-12-31 are written as ISO text; arrays or objects without a text form as values throw `InvalidArgumentException`.
- Downloads: file names with umlauts kept (RFC 5987 plus an ASCII fallback), clear error when output was already sent, output compression
  switched off for the download, `nosniff` header, the file is built in a temporary file; `save()` writes to a temporary file and renames it
  (no half files). Auto width counts wide characters (CJK, emoji) double and leaves room for the filter arrow and thousands separators.

## 0.8.415 – Release gate
- Release gate for 0.8.410 – 0.8.414 (library pack sources in ../libsrc/ or _libsrc/, found / not found ticks, open_basedir notice,
  help for publishing the packs on GitHub): smoke test, all end-to-end tests and the cross-tests against nuBuilder passed.

## 0.8.414 – Help: publishing library packs on GitHub
- Help: new section "Publishing the library packs on GitHub (step by step)" – the first time (build and download, unpack the bundle,
  Draft a new release, tag "libraries", Release title, attach libraries.json and every pack zip, Set as a pre-release, Publish,
  check with Look on GitHub) and when a library changes (rebuild only that one with "Keep the other libraries", edit the same
  release, replace libraries.json and the zip). The build page's hint and the developer chapter link to it.

## 0.8.413 – Library pack sources: found / not found
- Build library packs: a green tick shows that a source folder was found (filled: in ../libsrc/ or _libsrc/, outlined: the library in
  use), a red cross that none was found. The hint under the table names _libsrc/ too.

## 0.8.412 – Library pack sources in _libsrc/
- Build library packs: sources can also be in _libsrc/<name>/ inside nuBuilder Next, next to index.php – for hosts whose open_basedir
  allows only the web folder (e.g. free hosting with only htdocs/). nuBuilder Next writes a deny-all .htaccess into _libsrc/ as soon
  as it reads it. An update never touches the folder, and it is never part of a package, backup or the repository. Each library is
  looked for in ../libsrc/ first (when PHP may read it), then in _libsrc/; the line under its name says where it was found.
- Security check probes _libsrc/; nginx rule in the help extended.

## 0.8.411 – Library pack sources: spelling, open_basedir
- Build library packs: folders in ../libsrc/ are found in any spelling (PHPMailer = phpmailer). When the host's open_basedir does not
  let PHP read the folder above nuBuilder Next (PHP then simply sees no folder), the page says so with the allowed folders –
  ask the host to add it, or keep libsrc/ in an allowed folder outside the web root and type the paths.

## 0.8.410 – Library pack sources in ../libsrc
- Build library packs: the source folder defaults to ../libsrc/<name>/ next to the project (tcpdf, phpmailer, tinymce, phpmyadmin or
  nudb, adminer, tinyfilemanager) – outside the project and the web root. A library without such a folder falls back to the
  library in use. The line under each name now says where the source comes from ("from ../libsrc/", "the library in use", "not
  found") instead of the folder the pack is installed into; paths are shown relative to the project.
- dev/libpack.php: --all builds every library found in ../libsrc/; a slot without "=folder" uses ../libsrc/<slot>.

## 0.8.409 – Library folders vendor/
- Library folders: all third-party code is in vendor/ now. vendor/bundled/ holds the libraries of the package – an update replaces
  them, never deletes them (Bootstrap, Bootstrap Icons, jQuery, jquery-confirm, Tom Select, CodeMirror, formatters, QR code,
  ApexCharts). vendor/packs/ holds the library packs – installed separately, an update never touches it. assets/ keeps only nuBuilder
  Next's own css, js and images. Bundled paths only through constants (NU_VENDOR, NU_TOMSELECT, NU_CODEMIRROR, NU_QRCODE …).
- Library packs install into vendor/packs/<name>-<version>/. vendor/packs/ is closed for the browser (deny-all .htaccess, written on
  first use). Browser packs (TinyMCE, phpMyAdmin, Tiny File Manager) get an allow file; server-only packs keep their deny-all one. A
  browser pack must not bring its own top-level .htaccess (building refuses it). phpMyAdmin and Tiny File Manager keep nuBuilder's
  config files: their "../../nuconfig.php" reaches vendor/nuconfig.php, a small loader for nuBuilder Next's nuconfig.php.
- Existing installations: nothing is moved. Packs of 0.8.405–0.8.408 in third_party/ keep working as an old place until a pack of that
  library is installed into vendor/packs/. assets/vendor/, third_party/ hand copies and lib/PHPMailer stay as old places until the
  upgrade baseline moves; the update leaves the old assets/vendor/ folders alone (delete them by hand, a later version removes them).
- PHPMailer comes with nunext.zip: release.py builds and signs its pack from dev/libsrc/phpmailer/ into _install/, so the installer
  installs e-mail without internet. Existing servers get it from the GitHub release "libraries".
- Font Awesome 7.0.0 (the version nuBuilder 4.9 ships) is bundled as a fallback for nuBuilder's "fa fa-…" icons when nuBuilder's copy is
  not found; it is linked directly, nuBuilder's copy is still served through ?p=fa.
- Update: vendor/packs/ protected, vendor/bundled/ treated as library (NuUpdate::isLibrary, also for the unattended update). Security
  check probes vendor/packs/. Texts: TinyMCE notices point to the pack, "Kept" of the update page, library pack hint. Help: folders,
  old places, Font Awesome, PHPMailer in the package, nginx rules for vendor/; README; developer chapter.
- Development: release.py, ESLint and .gitignore follow the new folders; test sites are synced with --exclude /nuconfig.php
  --exclude /vendor/packs. Tests: unit tests for the folders, browser packs, old packs in third_party/ and the update rules.

## 0.8.408 – Help: development with Claude
- Help: new chapter "Development with Claude", shown only to the globeadmin in developer mode (new filter data-doc="dev"). It covers
  what a Claude session needs, how to start a new session (nunext-dev.zip + signing key, first message), the signing key (what it
  is, where the tools look for it, how to make a new pair and what that means for installations; not the same as
  $nuConfigSecretKey), how requests are handled (short request, "suggest", "gate"), fast release vs. gate (checks, manifest flags,
  push, test variables), making and publishing a release by hand (release.py, inspect.php, GitHub release with nunext.zip, the
  separate "libraries" release), what nunext.zip / nunext-dev.zip / the manifest contain, and the test suites.
- Tests: e2e test "help_dev" (chapter only in developer mode, never in the user preview).

## 0.8.407 – TCPDF and PHPMailer optional
- Library versions a release needs: TCPDF and PHPMailer are no longer marked as required (install/libraries-required.json, all six
  "needed": false). nuBuilder Next runs without them – without TCPDF no PDF reports, without PHPMailer no e-mail. Check package now
  warns only when an installed library is older than the version the release needs, never because one is missing. The tab Libraries
  still shows missing libraries as "not installed".

## 0.8.406 – Library versions a release needs
- Library versions a release needs: install/libraries-required.json lists, per library, the lowest version this version of
  nuBuilder Next works with. TCPDF and PHPMailer must be installed; TinyMCE, phpMyAdmin, Adminer and Tiny File Manager count only when
  they are installed. dev/release.py copies the list into the package manifest (requires_libs).
- Check package: a box lists every library the server does not meet, with the installed version and the pack that would meet it (from
  GitHub or _update/). "Install the packs first" installs them and returns to the checked package. The update can still be
  installed; the box says that those features may fail until the libraries are updated.
- Tab Libraries: a library below what the installed version needs is marked "nuBuilder Next needs ≥ …" and counts for the dot on the
  tab. The unattended update (CLI / API, also the dry run) reports these libraries as "libraries".
- Tests: unit tests for the requirements, e2e test "libreq" (package that needs a newer PHPMailer → install the pack from the check page).

## 0.8.405 – Library packs
- Library packs: TCPDF, PHPMailer, TinyMCE, phpMyAdmin (with nuBuilder's login config), Adminer and Tiny File Manager now come as
  signed zips, one per library and version (nunext-lib-<name>-<version>.zip), independent of nuBuilder Next's own version and of
  nuBuilder's copies. They are installed into third_party/<name>-<version>/ next to each other; the active version is noted in
  third_party/nunext-libs.php. The active version and two older ones are kept, so a roll back is immediate. An update of nuBuilder
  Next never touches them.
- Every pack is checked the same way wherever it comes from: the Ed25519 signature (the key of nunext.zip), every file against its
  SHA-256 and size, and nothing outside the listed files. Installing writes into a temporary folder and switches only when every file
  checked out. TCPDF, PHPMailer and Adminer get a deny-all .htaccess.
- Update page: new tab Libraries. Per library it shows the version in use and where it comes from, the newest pack available, and the
  state against the safe version (dot on the tab, badges). Actions: Install / Update (one or the ticked ones), Install again,
  Self-test, Roll back, Remove, Look on GitHub, and Upload a pack (for servers without access to GitHub). The libraries of the
  package are listed below.
- Sources: the GitHub release with the tag "libraries" (signed index libraries.json; looked up with the daily update check), zips
  copied into _update/, and uploads.
- Self-test: TCPDF writes a PDF, PHPMailer checks addresses, TinyMCE is checked for its parts, phpMyAdmin and Tiny File Manager for
  nuBuilder's login check in their config, and Adminer for its blocked folder.
- Installer: new step "Libraries" before Install, with the packs from GitHub or from zips copied into _install/ or _update/. TCPDF,
  PHPMailer and TinyMCE are ticked; phpMyAdmin, Adminer and Tiny File Manager are optional. Refused packs are shown with the reason.
  A pack that fails does not stop the installation.
- Developer mode: page "Build library packs" (Update → Libraries; password asked again; HTTPS or this computer). It builds and signs
  the packs and libraries.json from the libraries in use or from other folders. The key file is uploaded per build, used in memory
  and never stored. The page checks the results and offers them as single files or one zip for the GitHub release. The same is
  available on the command line: php dev/libpack.php.
- Lookups use the active pack first. The old places ($nuConfigTCPDFPath / $nuConfigPHPMailerPath, third_party/tcpdf, nudb, adminer,
  tinyfilemanager, assets/vendor/tinymce, nuBuilder's third_party/) are used only while no pack is installed. Notices about a
  missing library link to the tab Libraries.
- Tests: unit tests for packs (build, signature, changed or extra files, paths, roll back, index), e2e test "libpacks", and the
  installer test with LIBPACKS=<folder>. Help: chapter "Libraries (library packs)", nginx rule for the library folders.

## 0.8.404 – Release gate
- Release gate: smoke test, all end-to-end tests and the cross-tests against nuBuilder 4.9 for the releases 0.8.399–0.8.403
  (function reference, formatted notification texts, concurrent edits, Delete on the notification edit page, forms with AI).

## 0.8.403 – Forms with AI
- Forms with AI: *Forms → With AI* (also on the new-form page) creates a form, *Change with AI* in the form builder changes one –
  with any AI chat (Claude, ChatGPT …), no API key, nothing is sent by nuBuilder Next. Describe the form, *Copy prompt* (it holds
  nuBuilder Next's form format, the tables and columns of the database, the forms for lookups / sub-forms and, for a change, the
  current form), paste the AI's whole answer, *Check* – errors to correct, or what happens: new table / columns, new / changed /
  removed objects, tab and list changes – and *Create draft*.
- Never live at once: a new form gets status *Draft* (designers only, publish it in the builder); a change becomes a form draft
  (preview, compare, publish). A missing table or columns are created only after a tick.
- The format ("nunext-form-1", core/form/nuformspec.php) describes inputs, textareas, selects, lookups, sub-forms, display, HTML and
  word objects, tabs and list columns; other objects ("keep"), events, custom code, hooks and SQL builder rows stay unchanged; existing
  objects keep their place, new ones are placed below the one before them. A form read and written back unchanged gives no change
  (checked for all sample forms).

## 0.8.402 – Delete notifications on phones
- Notifications: the edit page has a *Delete* button and a ⋯ menu (read receipts, copy, withdraw) next to *Save* – before,
  these were only in the list's ⋯ column.
- Notifications → Manage on phones: the ⋯ column stays visible at the right while the table scrolls sideways (it was off-screen).

## 0.8.401 – Concurrent edits
- Concurrent edits in forms: when someone saved the same field after you opened the record, Save stops with *Changed meanwhile* –
  who changed it and when (audit trail, else nuBuilder's record log), and per field the value when opened, yours and the one saved
  now; pick *Mine* or *Theirs* per field and save, or *Reload*. Fields only the other user changed are kept (only edited fields
  are written); the same value on both sides is no conflict. The record is compared with the database, so changes made in
  nuBuilder, by procedures or by SQL are found too – checked before Before Save and again with a row lock inside the save.
- Sub-form rows the same way: edited fields per row, a row someone else deleted (named, its changes are dropped), a row deleted
  here that was changed there (*Delete anyway* / *Keep the row*). Delete of a record changed since it was opened asks first.
- "Also open": a note above the form shows who else has the same record open, and whether they have unsaved changes
  (checked every 30 s, does not keep the session alive, never blocks). New table zzzzsys_nunext_presence (step 0017).
- Off: `$nuConfigEditConflictCheck = false;` and `$nuConfigEditPresence = false;` in nuconfig.php (both in nuconfig-sample.php);
  per form in Before Edit: `nuNextConflictCheck(false);` / `nuNextPresence(false);`. The note is always off in demo mode.

## 0.8.400 – Formatted notification texts
- Notifications: a switch *Formatted text* next to the text field. On: an editor (TinyMCE) for bold, italic, underline,
  strikethrough, lists, links and quotes; the bell, the confirm dialog, the page *My notifications* and the e-mail show the
  formatting. Off: plain text as before (line breaks, web addresses as links). Switching on takes the plain text over; switching
  off asks and removes the formatting.
- The server cleans formatted text when saving and again when showing it (new NuHtmlClean, an allowlist): only these tags stay,
  no attributes except checked links (https://, mailto:, pages of nuBuilder Next – opened in a new tab), no colours, fonts,
  images, styles or scripts. This also holds for `nuNextNotify(['format' => 'html', …])` and `POST /v1/notifications` with
  `"format": "html"`. At most 4000 characters including the tags.
- TinyMCE is not part of the package: copy nuBuilder's third_party/tinymce to assets/vendor/tinymce (as for form editors).
  Without it the formatted text is edited as HTML. New column `format` in zzzzsys_nunext_notification (added by itself).

## 0.8.399 – Function reference in the help
- Help: two new chapters, *PHP function reference* (266 entries) and *JavaScript function reference* (357 entries) – every
  function for procedures, form hooks, lookups and form code with its signature, a short description, the return value and
  examples where useful, marked *nuBuilder* (works as in nuBuilder 4.9) or *nuBuilder Next* (with the version that added it).
  Also the hooks a form may define, the methods of page forms (`$nu`, `NuPage`), NuXlsx and `nuHome`.
- Each reference has its own search field (name, signature, description, example; Enter jumps to the first hit, Escape clears),
  an A–Z index (sorted without the prefixes nu / db_) and its groups in the contents on the left. The search of the help page
  narrows the functions too. For the globeadmin and users with an admin role.
- The reference is kept in docs/nunext-functions.json; the unit tests check that every function of the code has an entry and
  that no entry names a function that is gone.

## 0.8.398 – Excel export, Export menu
- Excel export: own writer NuXlsx (core/nuxlsx.php, no other library – only PHP's zip extension) for .xlsx files with typed cells
  (numbers, dates, booleans; a string is always text and never a formula – formulas only with NuXlsx::formula()), styles (bold,
  italic, underline, strike, size, font, colour, fill, number format, alignment, wrap, borders), several sheets, column widths
  (or from the content), frozen rows / columns, autofilter, merged cells, right to left, file properties; save, download or as a
  string (e.g. an e-mail attachment). Usable in procedures and PHP hooks (new NuXlsx / NuXlsx::create) and in page forms
  ($nu->excel()); Help → PHP functions and custom/PAGE_GUIDE.md describe it.
- Lists and form browse lists: the Print button became an "Export" menu – HTML page (the print view), CSV … (the options dialog)
  and Excel (bold, frozen header row with autofilter, plain numbers as numbers). On phones the entries are in the ⋮ menu. The
  print view of the system lists has "Export Excel" next to "Export CSV"; both take only the columns that are not hidden there.

## 0.8.397 – Print view: hide columns
- Print view of the lists (&export=print): a small × after each column title hides that column – for printing and Copy.
  Undo shows the last hidden column again, Reset view shows all; a note says how many are hidden. The hidden columns are
  remembered per list in the browser; one column always stays. Export CSV still has all columns.

## 0.8.396 – Lists: reset button border
- Lists: the × (reset) button next to the funnel has the same light border as the search and filter buttons (light and dark
  mode, also on hover).

## 0.8.395 – Lists: reset next to the filter
- Lists with a search or filter set: the × (reset) button sits right next to the funnel (or next to the search field when a
  list has no filters), with the same size – before, it was a separate wider button at the end of the filter row. All system
  lists, formats, debug results, e-mail templates, SQL builder, Cloner and App cloner.

## 0.8.394 – Page builder: Save in the title bar, examples
- Form builder of a page form: Save sits in the title bar right of Back (no longer at the bottom of the card). While there are
  unsaved changes, Open page, Copy AI prompt and Create from template are switched off – they use the saved settings – and a
  line says so.
- Settings (JSON): an "Examples" menu – a JSON built from the keys the page reads (every $nu->setting() with its default,
  dot paths as nested objects), the page folder's settings.example.json, and three samples of the format (lists and
  colours, limits and switches, one block per client), each with the $nu->setting() call that reads it.

## 0.8.393 – Help and tutorial: newer version notice
- Help and tutorial: when the daily GitHub check has found a newer version, a notice at the top says that these texts belong
  to the installed version and that the newer ones come with the update, with a link to the Update page. Only for users who may
  update; no extra request to GitHub (the stored result of the daily check).

## 0.8.392 – Update page in tabs
- Update page in four tabs: Update (install a new version, package check, progress and result; one line for the server
  requirements, the full list when one fails), Backups (list, Back up now, restore, keep rule), History (change history with
  search) and System (server requirements, libraries – open, database steps, database structure check).
- Tab badges: number of backups and of history entries; a dot on System when something needs a look (red: a server
  requirement is not met; yellow: a library problem, an open database step or a difference in the database structure).
- The tab is part of the address (#backups, #history, #system): links, reloads and the actions of a tab (Back up now, keep
  rule, delete, restore, apply database structure) come back to it; older anchors such as #updHistory open their tab.

## 0.8.391 – Page settings: keys and example
- Page forms, Settings (JSON): below the field the form builder lists the keys the page reads – every $nu->setting('key',
  default) in its PHP files – with the default in the code, the file and whether the key is set (updated while typing); keys
  set but never read are named (typos). Keys built in code show as "clients.…"; pages that read everything with $nu->settings()
  get a note instead.
- settings.example.json in a page folder: "Insert example" fills the settings field with it. The template has one, and the
  guide explains page settings (literal keys, always a default, the example file).

## 0.8.390 – Update page: Look again as a link
- Update page, "Update from GitHub": the big "Look for a new version" button became a small "Look again" link in the
  "Last checked" row (the page already looks once a day by itself). The only big button left is "Download 0.8.x", shown when
  GitHub has a newer version.

## 0.8.389 – Update page: GitHub card, not-gated packages
- Update page: "Update from GitHub" laid out as label / value rows (Repository, Last checked, Newest release with its badges,
  Details) with a larger title and the Settings button on the right; on phones the rows stack. "Other ways to update" no longer
  repeats "upload a zip · folder _update" next to it.
- Fast releases: packages built without the full release gate say so in their manifest; "Check package" shows "Not fully
  tested (no release gate)" for them – try such a package on a test installation before a live server.

## 0.8.388 – Page API versions
- Page forms: the page API has a version (1). A page declares the version it is written for with $nu->api(1) as the second line
  of index.php (template, guide and Copy AI prompt include it; no line = 1); an unsupported version stops the page with a clear
  message for the globeadmin. NuPage.version in nupage.js.
- Compatibility rule (guide and Help): within one version methods are only added, never removed or changed; a breaking change
  raises the version and the older one keeps running through an adapter for at least 6 months / 20 releases. Deprecated methods
  keep working and write a notice to Debug results once a day per page (JavaScript: a console warning).
- The update manifest lists the page API of each release (versions, $nu methods, NuPage names, deprecations). "Check package"
  on the update page checks every page form's files against it and lists the pages the new version would break or that use
  deprecated calls – before installing.
- Form builder of a page form: declared API version and the problems with the installed version; the forms list shows a warning
  next to the type of such pages.

## 0.8.387 – Page forms (custom PHP)
- New form type "Page (custom PHP)": a PHP app in custom/pages/<form code>/index.php that nuBuilder Next runs after it has
  checked the login and the access level's view right on the page form – the page writes no login code. Opened like any form
  (menu, start page tile, run button, iframe run object, nuForm(), bookmark); open mode per page: new tab (default), inside
  nuBuilder Next (iframe with breadcrumbs, height "auto" or fixed) or the whole window.
- The page API $nu (version 1): the user (login, names, e-mail, team, department, position, permission items, access level),
  hasPermission / inTeam / inDepartment / hasPosition / can / rights / require, the record and the opening form (only with the
  right on it), nuSetProperty values, hash variables, page settings (JSON, dot paths), secrets.php, database helpers with
  checked table names and the audit trail, URLs, assets, JSON answers, notifications, the debug log and an own session store.
- nupage.js for the page: NuPage.fetch (CSRF token, JSON errors), automatic iframe height, toast, close, refresh of the opening
  form, open a form, title. Messages are accepted only from page iframes of the same origin.
- Security: login and view right before any page code, folder only from the form code (checked, confined to the pages folder),
  CSRF on every POST, JSON answers for fetch requests (401 login, 400 csrf, 403, 404, 500 – error details for the globeadmin only),
  framing by the same origin only, assets only from assets/ with a type whitelist. Every page file starts with the NU_PAGE guard;
  custom/ is blocked by .htaccess, Help → Security has the nginx rule and the security check warns when custom/ is reachable.
- Form builder of a page form: folder status (index.php, guard, secrets.php), open mode, iframe height, settings JSON (checked,
  Format button), Content-Security-Policy, notes; Open page, Create from template, Copy AI prompt (guide, page data and the
  application's tables for any AI). Form codes of pages must be valid folder names.
- custom/PAGE_GUIDE.md (the guide for page authors and AIs) and custom/pages/_template/ come with the package; updates never touch
  the installation's own page folders. Backups can include them ("Include custom pages"). Form cloner and App cloner copy the page
  settings, with a hint to copy the folder by FTP. $nuConfigCustomPagesDir in nuconfig.php can move the pages folder out of the web root.
- Help: chapter "Pages (custom PHP)".
- Database step 0016 (table zzzzsys_nunext_page).

## 0.8.386 – Form drafts
- Form drafts (phase 1): change a form in a draft while users keep working with the live form, then publish it in one step.
  Start draft in the form builder copies the whole form (settings, tabs, objects, events, PHP hooks, list columns, SQL builder
  selects); one draft per form, shown in the forms list as "Draft · author" (filter "With draft"); undo in the draft (20 steps).
- Preview of a draft: only for its author, with a banner; read-only by default, saving in the preview (live data) after a
  confirmation when allowed. Forms the draft opens that have a draft of the same author are previewed too.
- Compare with live: form settings, tabs, objects (added, removed, changed, moved), events, PHP / JavaScript line by line,
  list columns and SQL builder. Publish with a note, the change summary and checks (errors stop, warnings need a tick); the live
  form goes into the history first, is replaced in one transaction and kept as "published vN" (never pruned).
- Conflicts: a live change after the draft was started is shown at publishing; overwriting needs the form code typed in. Two
  windows on one draft: the second save is refused and the builder reloads.
- New admin right "Publish forms (drafts)". Security settings "Change published forms only through drafts" (new forms then start
  as drafts, visible to form designers only; the globeadmin may still change live after a confirmation) and "New drafts: allow
  saving in the preview". While a draft is open, live changes ask first and deleting the form is refused.
- Form history: snapshots now also hold the PHP hooks of lookups and the SQL builder selects (older entries restore as before).
- Help: chapter "Drafts and publishing"; the start page chapter no longer mentions the removed Reset.
- Database step 0015 (table zzzzsys_nunext_form_draft).

## 0.8.385 – Start page profiles
- Start page profiles: ten ready-made layouts – Standard, All tiles, Developer (three tabs), Minimal, Getting started, Users &
  security, Operations, Reporting, Integration & mail, Blank. Tiles a profile does not show are hidden (search and Ctrl+K still find
  them); tiles this installation does not have are left out.
- Customise → "Start from" ▾ (replaces Reset): a profile replaces the page being edited; a blue strip says what was loaded and has
  Undo; nothing is saved until Done, Cancel goes back to the saved layout. "Keep my own tiles" (on by default) moves own tiles into a
  group "My tiles"; Standard with the switch off is what Reset did.
- ▾ → Save as new layout…: new first field "Based on" – the current layout (a copy, as before) or a profile, with its description and
  numbers and "Take my own tiles along"; the name follows the profile until one is typed. The current layout stays unchanged.
- The Customise hint names "Start from"; docs and tutorial updated. e2e test home_profiles.

## 0.8.384 – Installer: nubuilder4.sql of any 4.x version
- Installer: new choice "nubuilder4.sql of a nuBuilder 4.x version" (MySQL / MariaDB) – upload the file (.sql, .sql.gz or .zip)
  or copy it into the folder _install/ by FTP / SFTP and pick it there.
- The file is checked before it runs and again right before the import: it may only create, fill and change nuBuilder's own
  tables (zzzzsys_…) – other tables, other databases, users and rights, files (INTO OUTFILE / LOAD DATA / LOAD_FILE), triggers,
  routines, sub-queries in VALUES and a DEFINER are refused. The uploaded file is removed after the installation.
- A file of an older version (tested with 4.5.1, 4.5.8, 4.6, 4.7, 4.8.1) is brought to the structure of nuBuilder 4.9, as nuBuilder's
  own update does: missing tables from install/nubuilder49_tables.sql, nuBuilder's column list (nuAlterSystemTables) adapted to 4.9's
  own nubuilder4.sql – sal_group VARCHAR(80), set_include TEXT, zzzzsys_email_log keeps DATETIME, the DROP of
  zzzzsys_prompt_generator.sph_template and the pdf_temp columns only where they exist – the *_json columns, 4.5's views replaced.
  A 4.9 file stays as it is; a second run changes nothing. The same upgrade runs after "nuBuilder's complete system" from the
  nuBuilder folder.
- Tests: dev/tests/nub49/upgrade_check.php (each 4.x dump → same structure as 4.9), dev/tests/install.js (the wizard in the browser
  with an uploaded dump, a refused one, sign-in afterwards), unit tests of the file check.

## 0.8.383 – nuBuilder 4.9 compatibility: form JavaScript
- Scripts in HTML objects run as in nuBuilder (compatibility report M1): after jQuery and the nu… functions are loaded, in page
  order and before the form's own JavaScript – `$` and functions they define work again. Other script types stay untouched.
- `nuAfterSave()` / `nuAfterSaveGlobal()` run on the reloaded form after `nuOnLoad` (M7) – their messages and changes stay, and
  `nuRecordId()` is the saved record. Save & Close: `nuCloseAfterSaveGlobal()` returning false keeps the form open.
- `nuFORM` with nuBuilder's methods (M8): getProperty, setProperty, subform, subforms, data, calc, scrollList, breadcrumbs,
  getTables … (no table schema in the browser); `nuSERVERRESPONSE` with the form's properties (N1).
- Hooks (N2): `nuFormatValueCleared` / `nuFormatValueClearedGlobal` – a date field that does not hold a real date is cleared when
  it is left, as in nuBuilder; sub-form filters call `nuSubformFilterOnAddValue(s)` and `nuSubformOnFilterRows`; the flags
  `nuBrowseNoData` / `nuBrowseNoSearchResults` are set.
- More nuBuilder functions (N3): `nuAddActionCheckbox`, `nuGetStartingTab`, `nuSubformFilterArray`, `nuSubformFilterAddObject`,
  `nuDatalistShowAllOnArrowClick`, `nuSearchablePopupUtils`.
- Values set while the form loads (e.g. `nuSetValue` in `nuOnLoad`) no longer turn Save red or ask when leaving (N4); they are
  still saved with the next save.
- Compatibility check: the findings above are marked as supported; N2 and N3 are also found in the application's code.
- Start page: the Customise hint no longer says the start page is the same for every globeadmin – Done saves the layout chosen
  under Layouts.
- Test form tjs (dev/tests/nub49/build_app3.php) and e2e test nub49_js; docs/porting-review.md updated.

## 0.8.382 – nuBuilder 4.9 compatibility: browse lists and access conditions
- Browse lists built the nuBuilder way (compatibility report C1–C6): the form's browse SQL stays as written – table-qualified
  columns, aliases, ORDER BY by alias or position, tables without primary key, duplicate column names and hash variables in
  column expressions all work; search, filters and sorting run on the result columns. UNION / WITH queries are wrapped as before.
- `nu_filter_match` in browse SQL (MySQL and SQL Server), `nuAddBrowseTitleSelect()` and title filters with `multiSelect`
  (several values, checkbox menu).
- Access 9 (access condition, `sob_all_access_condition`): the SELECT is run with the record's hash variables when the form is
  shown and again when it is saved – hidden and read-only fields are never taken from the browser. The form builder offers
  "Condition (SQL)" with the condition field.
- Compatibility check: new card "nuBuilder 4.9 features" – which findings of the compatibility report occur
  in your application and since which version nuBuilder Next supports them.
- Test application of the compatibility report in dev/tests/nub49 and e2e test nub49_app; docs/porting-review.md lists the
  changes.

## 0.8.381 – Update page: folder list
- Update page → Packages in the folder _update: the list is at most 450 px wide and "Check package" sits below it instead of
  next to it.

## 0.8.380 – Existing nuBuilder databases blocked for now
- Existing nuBuilder databases (while nuBuilder Next is being tested): the installer refuses a database that already holds
  nuBuilder's tables ("choose a new, empty database"). An installation set up by hand on an existing nuBuilder database shows
  only a notice with Sign out. Installations made before this version keep working; the globeadmin sees a warning on the start
  page and in the Security check. A new database step 0014 notes where the database came from (setting db_origin: new database
  / installed before / existing nuBuilder database).
- README.md: the alpha warning now also says that new versions may break things and that compatibility with earlier versions
  or existing nuBuilder applications is not guaranteed; requirements and the installer step in the Help say "new, empty database".
- e2e test existing_db.

## 0.8.379 – Start page hooks (JavaScript)
- Start page hooks, part 2 (JavaScript): the JavaScript of the procedure nunext_home (when "JavaScript active" is on) runs on
  the tile start page. The page allows only scripts from files, so it is served as ?p=homejs&v=<hash> (login and a tile page
  user needed, cached until the code changes) and loaded after the page's own script; safe mode and $nuConfigHomeHooks = false
  skip it.
- window.nuHome: on(event, fn) / off – events tile (replayed for the tiles already drawn, called again for tiles added later),
  ready, search (query, shown tiles), tab, favourites, customize; tiles(filter), tile(key) and data (the values of
  nuHomeSetData()). A tile object has key, el, source (builtin, own, pinned, dynamic), kind (form, page, procedure, url, post),
  label, hint, icon, color, badge, group, tab, size, fav, href and setBadge(), setHint(), hide(), show() (respected by the search
  and "Favourites only") and onClick(fn) (return false cancels the tile's action). Every callback runs in try/catch: the error
  goes to the console and – once – to a message for the globeadmin; the other callbacks still run.
- Every tile of the start page carries data-nu-source, data-nu-kind, data-nu-group, data-nu-tab, data-nu-label and
  data-nu-desc.
- Help: "JavaScript: nuHome" in the chapter Start page hooks; e2e test home_hook_js (API, replay, ready, search, hidden tile not
  found, onClick cancels, error once, Customise event, safe mode, file refused for normal users); home_hook_off also checks
  the JavaScript.

## 0.8.378 – Start page hooks (PHP)
- Start page hooks, part 1 (PHP): a procedure with the reserved code nunext_home runs every time the tile start page
  (globeadmin, admin roles) is built and changes only that page view – nuHomeSetBadge($key, $text, $color), nuHomeSetHint,
  nuHomeHideTile, nuHomeAddGroup($id, $title, $tab) and nuHomeAddTile($key, $tile) (keys x_…; a tile has exactly one target –
  form + record, page, procedure + run, url + newtab – and is checked like an own tile of the tile editor), nuHomeBanner($text,
  $level), nuHomeSetData($name, $value) (for JavaScript, next step) and nuHomeCache($seconds). Hash variables of the user plus
  #ADMIN_ROLE#, #HOME_LAYOUT#, #HOME_SIZE#, #HOME_DISPLAY#. Dynamic tiles are drawn like all other tiles (search, compact
  tooltips, every size), are not part of Customise and cannot be favourites; every text is escaped.
- A failing hook (error, exception, refused tile or key) leaves the page without its changes; the globeadmin sees the message
  with a link to the procedure, admin roles see nothing; errors and echo output go to Debug results. Off: $nuConfigHomeHooks =
  false (nuconfig.php or the new Settings row "Start Page Hooks", database step 0013); safe mode for one page view:
  ?p=home&tiles=1&safe=1 (globeadmin). An active hook is listed as information in the Security check and in System status.
  The procedure editor suggests the code nunext_home; draft / archived procedures do not run.
- nuRunQuery() results also offer nuBuilder's PDOStatement methods fetch(), fetchColumn(), fetchObject(), fetchAll(),
  rowCount() and columnCount() (nuBuilder returns a PDOStatement).
- Help: chapter "Start page hooks"; tutorial lesson "Start page hooks"; self-test check; unit tests and e2e tests home_hook
  (badge, hint, hidden, dynamic group / tiles, banner, data, echo in Debug results, search, not in Customise, safe mode, refused
  tile, exception, admin role) and home_hook_off ($nuConfigHomeHooks = false).
- README.md: quick links with full GitHub addresses (releases, changelog), the nuBuilder forum and the documentation.

## 0.8.377 – GitHub check answers as a toast
- Update page → "Look for a new version": the answer is shown as a toast at the top right and the page no longer jumps down
  to the GitHub section. Four answers: a newer version is available (green), up to date, the installed version is newer than
  the newest release on GitHub (e.g. a version not yet published there), no release found / GitHub error (red, stays longer).
  Saving the GitHub settings answers with a toast too.
- The badge next to the newest release says "installed" or "older than installed" instead of "installed or older".
- Flash messages can be toasts for every page: nu_flash(type, message, true) (core/nulayout.php, assets/js/nuapp.js).

## 0.8.376 – Update page: GitHub first
- Update page: the card "Install a new version" shows "Update from GitHub" first (in a frame, "Look for a new version" is the
  main button while nothing newer is known). "Other ways to update" – upload a zip, packages in the folder _update – is folded
  below it; this browser remembers whether it was open (localStorage), and it opens by itself when a signed package waits in
  _update. New texts: hint of the card, "Other ways to update", "Upload a zip".
- Collapses with data-nu-remember-open="key" remember their state for every page (assets/js/nuapp.js); a chevron toggle
  (.nuChevToggle) turns when open.
- e2e test update_layout (order, folded at first, state remembered).
- README.md: the alpha warning now says not to use nuBuilder Next on an existing nuBuilder database for now – only on a new,
  empty database.

## 0.8.375 – README for GitHub
- README.md: new front page for GitHub – one-line summary, quick links (releases, changelog, documentation, development,
  nuBuilder home page and forum), overview, "Why nuBuilder Next?" and the core features for everyone, for building
  applications and for administrators; requirements, install, updating and licence as before. Updating also mentions the
  download from GitHub (0.8.374).

## 0.8.374 – Update from GitHub
- Update page: new section "Update from GitHub". It looks for the newest release of the repository (default
  nuBuilder/nuBuilder-Next, public repositories only) with nunext.zip attached and shows version, date, size, a pre-release badge
  and a link to the release notes. "Download x.y.z and check" downloads the zip into the folder _update/ and continues with the
  usual check page; a download without a valid signature is deleted at once – the signature, not GitHub, decides what is installed.
  Downloads only from GitHub's own addresses (https), at most 64 MB, size compared with GitHub's.
- Settings of the section: repository (owner/name), "Pre-releases count" (default on – nuBuilder Next is alpha) and "Look once a
  day" (default on: cron.php, or the start page / update page of a user who may update, asks GitHub once a day – nobody else waits for it). A newer version shows a green "New: x.y.z" badge on the Update tile
  of the start page.
- Unattended: php cron.php update --github [--dry-run …] and POST api.php/v1/system/update {"github": true} install the newest
  release (an error when it is not newer, unless reinstall).
- Without curl PHP's own HTTPS functions are used. GitHub allows 60 requests per hour per server address; the error is shown
  in the section.
- Tests: unit tests for the release choice, allowed hosts and repository names; e2e test github_update (badge, download button,
  settings; GITHUB=1 also asks GitHub).

## 0.8.373 – Short README, CHANGELOG.md, alpha note
- README.md is short now (about 90 lines, the front page on GitHub): a big alpha warning on top ("not ready for production"),
  what nuBuilder Next is, requirements, install, updating (also from the folder _update/), compatibility notes and the licence.
- The changelog moved to CHANGELOG.md (newest first); the old "0.2–0.7 additions" sections are at its end under "Earlier
  versions (0.2–0.7)". dev/release.py writes new sections there and keeps the version in the README title.
- LICENSE (GPL-3.0, like nuBuilder) is part of the package.
- CHANGELOG.md and LICENSE are protected like README.md: Apache .htaccess, the nginx rules (Security check, Help) and the
  update's file list.
- Help → Updating by hand: the outdated hint to delete old files listed in the README is replaced by a pointer to CHANGELOG.md.

## 0.8.372 – Update from the folder _update
- Update page: packages copied by FTP into <nuBuilder Next>/_update/ are listed next to the file chooser (name, version, size, date,
  signature) and can be installed from there instead of uploading – useful for big packages or a small upload limit. Only packages
  with a valid signature can be chosen (unsigned, broken or foreign zips are listed but not offered); the newest is preselected,
  same or older versions are marked "reinstall". Check package and Install work as with an upload; after a successful install the
  zip is deleted from the folder. The page creates the folder with a deny-all .htaccess; updates never touch it. Logged as
  "Update package taken from the folder _update".
- e2e test update_folder (needs SITE; with PKG also the signed / unsigned case).

## 0.8.371 – Users list on phones: Import and Print in a menu
- Users list on phones (below 576 px): Import and Print are entries of a ⋮ menu right of the Add button instead of two more
  button rows; on larger screens the buttons stay as they were.
- List pages: option 'more' of NuListView::page() for such buttons (shown as buttons from 576 px on, in the ⋮ menu with Print on
  phones) – usable for other lists.
- e2e test users_more_menu (phone and desktop).

## 0.8.370 – nuSetSelect2 and Select2 calls of form code
- nuSetSelect2(id, obj) works (it was a placeholder): makes a select searchable with Tom Select, as nuBuilder does with Select2 – the
  options of nuOnSetSelect2Options are taken over, obj {top, left, width} places the box on forms with absolute layout, the return
  value is the box id (id_select2). nuSelect2(id) (older code): the same.
- Form code that uses Select2 directly: $('#x').select2({…}) builds Tom Select with the Select2 options it knows (placeholder,
  allowClear, maximumSelectionLength, minimumResultsForSearch, tags, data, multiple); .select2('open' | 'close' | 'focus' | 'isOpen'
  | 'data' | 'enable' | 'disable' | 'destroy') work on it. Values set by code ($('#x').val(v).trigger('change')) are taken over.
- Help (JavaScript hooks) and docs/porting-review.md updated; e2e test select2_api.

## 0.8.369 – nuScroll: arrow keys and suggestions on phones
- Input type nuScroll works now (it was a plain text field): the arrow keys ↑ / ↓ step through the list of the object's Scroll
  property (nuBuilder's nuFORM.scrollList) and start over at the end; text that is not in the list can still be typed. A value that
  is not in the list: ↓ starts with the first entry, ↑ with the last (nuBuilder skipped the first entry on the first ↓).
- Phones: the same list as suggestions (<datalist>) – tap the field and choose; on desktops a small arrow in the field opens it.
  One list per field, shared by the rows of a sub-form. Tooltip with the hint (all languages).
- e2e test nuscroll (keys, wrap-around, own text, save, phone).

## 0.8.368 – Accessibility, PHPStan level 3
- Accessibility (dev/tests/a11y.js: axe-core, WCAG 2.1 A/AA, ~40 pages in light, dark and at phone width) – no critical / serious
  findings left:
  - text contrast 4.5:1: grey outline buttons, "+ Add", links on the grey page, the active tab and the red Save a shade darker
    in light mode; red / green texts, red outline buttons, list headings lighter in dark mode;
  - CodeMirror in dark mode: a dark palette for every editor (form code, procedures, builder, nuconfig.php) – it kept its light
    colours on the dark page; line numbers readable;
  - names for screen readers: sub-form cells (column title), lookup code / description, selects with search (Tom Select), the
    code editor's input, the update page's file field, the logo link in dark mode, pager buttons and status icons;
  - boxes that scroll (wide tables, code blocks, the update history) can be reached with the keyboard;
  - phones: help tables scroll inside their box, the update page's file field fits the screen.
- PHPStan raised to level 3 (return types, array shapes): outdated type comments fixed; levels 4 and 5 tried – only false alarms.
- dev/release.py: NUNEXT_TEST_A11Y=1 runs the accessibility scan before a release.

## 0.8.367 – Security review of the newer parts
- Security review of the parts added after 0.8.207 (audit trail, notifications, report links, one-time login tokens, REST API) –
  findings and what was checked in TODO.md.
- Audit trail: the history of a record shows only the columns of the form and its sub-forms that the user sees there (globeadmin and
  the audit right: all) – before, admin-only / hidden fields and columns of other forms on the same table were shown. Restore is
  refused for a field the user does not see or may not change, and for a record his list does not show.
- Notifications: a link other than http(s)://…, index.php… or ?… is not sent to the bell, the page or the e-mail (defence in depth for
  rows written past the form).
- e2e tests audit_hidden_field and notification_link (39 browser tests).

## 0.8.366 – Large data, indexes, browser cache
- Browser cache (Lighthouse "Use efficient cache lifetimes"): assets/.htaccess lets browsers keep scripts, stylesheets and pictures
  for a year without asking again (Cache-Control: public, max-age=31536000, immutable) – every page loads them with ?v=<file time>,
  so a changed file gets a new address; files without a version (fonts, pictures of a stylesheet) one week. Only with Apache's
  mod_headers / mod_expires (tested on Apache 2.4 with and without them); nginx: rule in Help → Security → Web server rules.
- Sub-form link columns get an index: NuDDL::ensureIndex() – the form builder adds it when a sub-form object is saved, the sample
  application on install / refresh (sample_order_item, sample_order, sample_all_line). Without it every record with a sub-form read
  the whole child table.
- Form builder: saving an object keeps its JavaScript event rows when they did not change (they were deleted and inserted again).
- Large data test (dev/tests/load.js): 500 users, 100,000 customers and orders (300,000 items), 100,000 audit rows, 1,000
  notifications, 200,000 log rows; ~25 pages and the bell timed against budgets, MariaDB's slow / no-index queries listed. Result:
  every page within 330 ms, one bell check 8 ms. dev/release.py runs it with NUNEXT_TEST_LOAD=1.
- e2e test subform_index.

## 0.8.365 – More automatic tests
- User form: "Create login link" (one-time login link, 0.8.339) did nothing unless $nuConfigAutoLogin was on – its form was only
  rendered together with the auto-login form. Found by the new test.
- Browser tests (dev/tests/e2e.js) from 23 to 37: nuBuilder form events (Before Save and Before Delete stop with nuDisplayError,
  After Save, Before Edit with nuAddJavascript, a lookup's After Browse with #ROW# and nuSetFormValue), lookup by code, an object's
  JavaScript event, a hidden procedure, permission items (nuUserHasPermission in Before Save), admin roles (view only, 403 elsewhere),
  demo mode ("Try the demo", nothing saved – needs SITE), one-time login link (works once), user CSV import (the new user logs in),
  branding, dashboards (data for the dashboard's access levels only), login rate limit.
- Cross-tests (dev/tests/compat.js): a password set in nuBuilder Next works in nuBuilder, a login link of nuBuilder Next logs in to
  nuBuilder.

## 0.8.364 – Cross-tests against nuBuilder
- Cross-tests against nuBuilder itself (dev/tests/compat.js, development package): real nuBuilder 4.9 and nuBuilder Next on the same
  database. For every application form: browse list (same records, same cells), field values of the first records (main form and
  sub-form rows), and a save without a change must leave the rows as nuBuilder leaves them. Sample application: the same typed input as
  a new record in both gives the same row, sub-form rows added / deleted across both, reports run as PDF in both. nuBuilder Next's
  editors (user, access level, procedure, SQL builder, report designer, permission item, e-mail template, form builder): a save without
  a change leaves nuBuilder's rows exactly as they were and nuBuilder still opens them. Accepted differences with their reason:
  dev/tests/compat-known.json. Runs against a copy of a real nuBuilder database too.
- Fixed with it (differences to nuBuilder):
  - new records: fields not touched and empty are not written (column default / NULL, as nuBuilder – was '' / '0' / #000000 / the
    first option of a select); new sub-form rows the same; the HTML editor field as nuBuilder ('');
  - saves in the editors no longer turn '' into NULL in nuBuilder's tables (NuDB::update writes only changed columns there);
  - text from multi-line fields is saved with LF line ends as in nuBuilder (browsers post CRLF);
  - SQL builder: the SQL text is rebuilt only after a change in the builder; clause rows keep their ids;
  - report designer: values keep their JSON type (border width / font size as text, as nuBuilder's designer);
  - e-mail templates: nuBuilder's template flag is no longer set to '0' on save;
  - negative numbers: the minus after the prefix as nuBuilder (€ -99,95, USD -500.00).
- dev/release.py: with NUNEXT_TEST_BASE / NUNEXT_TEST_SITE / NUNEXT_TEST_NUB set it runs the browser suites (smoke, e2e, compat) and
  stops the release when a test fails.

## 0.8.363 – Start page: list in 2 columns
- Start page (globeadmin): new tile layout "List in 2 columns" – in Customise → Tiles and in the ▾ next to Customise. The list rows
  use the full width in two columns, filled row by row in the order of the group (dragging in Customise works the same way); below
  768 px one column as before. Size key 'list2' (NuHome::SIZES), CSS .nuHomeList2.
- End-to-end test home_list2; Help: start page section.

## 0.8.362 – PHP2Shell warning
- Security check: the PHP version is a red point while PHP lacks the fix for PHP2Shell (CVE-2026-109618 / CVE-2026-109619, remote
  code execution without login, 21.10.2026) – fixed in PHP 8.2.35, 8.3.36, 8.4.27 and 8.5.12; PHP 8.1 and older get no official fix
  and are told to move to 8.2.35 or later. The text names the release to update to and notes that distributions / hosts can backport
  the fix without changing the version number (NuSecurity::PHP_FIXED, phpFixNeeded(), phpFixNote()).
- Self-test: the check "PHP and extensions" warns with the same text; the installer's server check shows it next to the PHP version.
- Minimum PHP version for install / update stays 8.1 (open decision in TODO.md).
- Unit tests for the fixed-release table; Help: Security check and Self-test sections.

## 0.8.361 – Self-test and browser tests
- Self-test (Admin tools → Self-test, ?p=selftest): only for the globeadmin in developer mode ($nuConfigDevMode = true). Checks the
  installation in five groups – system (PHP, writable folders, own tables, database steps, nuBuilder's table structure, languages,
  Security check, e-mail), data (sample application, browse list, system lists, report PDF), forms (save, required / unique, change,
  sub-form rows, hash variables, audit trail and restore, delete), rights (access levels, admin roles) and features (notification,
  housekeeping) – with status, details and duration. The form checks write into the sample application and remove their records again.
- Browser tests for the development (dev/tests/e2e.js, not in the install package): 22 end-to-end tests – login, forms, sub-forms,
  validation, clone, delete, search, rights of access levels, audit trail and restore, notifications, list views, start page favourites,
  CSV import, update package check, the self-test, CSRF, include guards, logout. The suite saves the database and puts it back.
- The smoke test also opens the audit trail, notifications and self-test pages.
- Help: section "Self-test (developer mode)".

## 0.8.360 – Developer notes for a new session
- Developer notes for a new session: CLAUDE.md – checklist for every request (start, texts, tests, test database, docs, release, check,
  delivery), what a new feature usually touches, test server command, known sample passwords, test database discipline (state at 0.8.360),
  more test gotchas. README – title and structure with the audit trail, notification centre and update preview.
- New developer tools (only in nunext-dev.zip): dev/inspect.php checks a package like the update page (signature, files, errors);
  dev/lang_add.py adds new texts to all eleven language files from one JSON file.

## 0.8.359 – Documentation checked
- Documentation checked after 0.8.350–0.8.358: help – the log section points to the audit trail, the Support admin role includes the audit
  trail (new roles), admin roles may have "Notifications", REST API table with /v1/notifications; CLAUDE.md – own tables and settings rows
  (audit, notify, favourites), "Where things stand" 0.8.359.

## 0.8.358 – Notification levels in their colour
- Notifications form: the chosen level is shown light in its own colour (info blue, success green, warning yellow, important red) instead of
  the dark grey button; the others stay white. Also in dark mode.

## 0.8.357 – Notification centre
- Notification centre: a bell in the top bar for every signed-in user – red badge with the number of unread notifications, checked every
  60 seconds (not in background tabs; the check does not keep an idle session alive), the bell rings and a short message appears for new ones.
- Bell panel: the latest ten (unread highlighted, level icon, time), mark read / unread, hide, open the link, "Mark all as read",
  "Show all" → My notifications (all / unread / hidden).
- "Must confirm": shown as a dialog on the next page until "Got it"; the time is recorded.
- Notifications → Manage: create, edit, copy, publish (now or at a time), withdraw, delete; title, text (links become clickable, no HTML),
  level, link, expiry, pinned, must confirm, also by e-mail. Recipients combined: everybody, single users, departments, teams, positions,
  access levels – with the live number and names. "Whoever matches at the time" or "Fixed list when published" (exact read receipts).
- Read receipts per notification: who read / confirmed / hid it and when. Housekeeping: e-mails of scheduled notifications, notifications
  deleted after 180 days (setting).
- Who may send: the globeadmin, the admin role right "Notifications" = change, the permission items NUNEXT_NOTIFY (anyone) and
  NUNEXT_NOTIFY_OWN (own department / team only) – both created by the update.
- PHP nuNextNotify([...]) for procedures and form events; REST API POST /v1/notifications, GET / DELETE /v1/notifications/{id}
  (scope notifications:write). New tables zzzzsys_nunext_notification and zzzzsys_nunext_notification_user (database step 0012).
- Start page tile "Notifications"; Help section "Notifications"; tutorial lesson "E-mail".

## 0.8.356 – Tile tooltip after 800 ms
- Compact start page tiles: the tooltip with name and description appears only when the mouse rests 800 ms on a tile – every movement
  starts the wait again, so moving across the tiles shows nothing (before: 350 ms). The long tap on phones stays at 500 ms.

## 0.8.355 – Start page: tile descriptions as tooltip
- Start page: the tile size "Large, description on (i)" of 0.8.352 is removed again; a layout that used it shows "Large with description".
- Compact tiles: name and description as a tooltip – on desktop when the mouse rests on a tile, on phones and tablets with a long tap
  (the tile does not open then, no copy / link menu; a tap elsewhere closes it). The browser's own title tooltip is gone.
- Help: section "Start page".

## 0.8.354 – Customise: favourites
- Customise on the start page: favourite tiles show a ★ in the corner (in the lists next to the name); the tools with ☆ / ★ still appear
  when pointing at a tile.
- Customise: button "Favourites" in the bar shows only the favourite tiles and their groups while editing (starts as on the start page,
  not saved; greyed out without favourites).
- Help: section "Start page".

## 0.8.353 – Start page favourites
- Start page favourites: in Customise, ☆ on a tile marks it as a favourite (★ = favourite, click again to remove); stored with the layout.
- Button "Favourites" next to the start page search: shows only the favourite tiles – groups and tabs without one are hidden, a search
  still finds all tiles. Kept per login; greyed out while the layout has no favourites.
- Help: section "Start page".

## 0.8.352 – Start page: tiles with description on (i)
- Start page: new tile size "Large, description on (i)" (▾ next to Customize, and in Customize): large tiles without the description
  text; a click on the (i) in the top corner of a tile shows the description as a tooltip, a click elsewhere closes it. The tile itself
  still opens its page; + and ▾ buttons stay.
- Help: section "Start page".

## 0.8.351 – Audit trail: delete
- Audit trail → Delete… (globeadmin or admin role right "Audit trail" = change, not in demo mode): a dialog that combines "Only the rows of
  the current search and filters" (exactly the listed rows, all pages) with an age – any, older than 1 / 2 / 3 / 6 / 12 months or before a
  date (a save goes as a whole). Neither = the whole audit trail, confirmed by typing DELETE (checked on the server too).
- The dialog shows the number of rows and saves before deleting; "Download as CSV first" saves exactly these rows with all columns.
- Deleting asks for the password when the last confirmation is too old, runs in batches of 5000 rows and is written to the log
  ("Audit trail entries deleted" with number, filter and date).
- Help: section "Audit trail".

## 0.8.350 – Audit trail
- Audit trail (menu Log → Audit trail, new table zzzzsys_nunext_audit): every change made in the forms, one row per changed column – who (user,
  login, IP), when, action (added / changed / deleted / copied / restored), source (form, sub-form, CSV import, restore), table, record, form,
  parent record of sub-form rows, column, old and new value. One save shares a change id. Captured by nuBuilder Next itself (no database
  triggers): saving and deleting in forms with their sub-form rows, saving a clone, the CSV import. nuBuilder's own zzzzsys_ tables, _nulog
  and the audit columns are not recorded; secret-looking columns are stored as •••, values over 4000 characters are cut.
- Settings (globeadmin or admin role right "Audit trail" = change): on/off (default: $nuConfigLogRecordChanges), keep (for ever … 10 years,
  housekeeping), tables or columns not recorded. While it is on, the log no longer gets the record added / changed / deleted entries.
- The update copies the record changes of the log into the audit trail (database step 0011-audit).
- List with list views, filters (action, table, form, user, record, column, date), search, print and CSV; access via the admin role right
  "Audit trail" or rights on the pseudo form nunextaudit; tab on the log pages; start page: Log tile → Audit trail.
- Record ⋮ menu → "History of this record": all changes of the record and its sub-form rows, newest first, one block per save (rights: view
  on the form). ↺ restores an old value (only while the column still holds the newer value) or a deleted record / sub-form row (only while
  the key is free); needs save on the form, not in demo mode, recorded as "restored".
- Help: section "Audit trail"; tutorial lesson "Log and debug results".

## 0.8.349 – nuBuilder's record log (_nulog)
- nuBuilder's record log <table>_nulog (VARCHAR(1000), JSON {"added": {"user", "time"}, "edited": {"user", "time"}}) is written like nuBuilder: "added" for a new record, "edited" on every save of an existing one (a record from before the column gets "added" unknown / 0), also for sub-form rows that are added or changed and in the CSV import (edited only when the row changed); a value posted for the column is ignored. Before, nuBuilder Next left it untouched.
- Form builder → new table: switch "Add nuBuilder's record log (_nulog)" creates the column as nuBuilder's "nulog" option does.
- Record ⋮ menu: "Added by … · Last edited by …" (name and time) for tables with a _nulog column.
- Help: section "Who added / changed a record" – the _nulog column, nuBuilder Next's audit columns (created_at / created_by / updated_at / updated_by) and the change log.

## 0.8.348 – Update preview: larger column types are no change
- Update page → Database changes of this update: columns whose type in the database is larger than nuBuilder 4.9's (e.g. longtext instead of mediumtext) are no longer listed as changes – they are not changed unless ticked under "Database structure" (not recommended). They are counted in one folded line ("… column(s) have a larger type … – left as they are") with the list, and "No changes to the database" shows when nothing else changes. Same in the dry run of the unattended update ("kept").

## 0.8.347 – Compatibility check: dashboard functions
- Compatibility check: JavaScript functions of nuBuilder Next outside the form runtime count as supported – it reads every script a form page loads, plus assets/js/nuapp.js and assets/js/nudashboard.js. Before, nuNextDashboard / nuNextDashboardRefresh (used by the sample start form sample_home) were reported as missing.

## 0.8.346 – Database changes shown before an update
- Update page → Check package: new block "Database changes of this update", grouped by table – the package's database steps this database has not run yet with the tables they touch and how (new table / new column / column type / data), new tables and columns of nuBuilder Next's own tables, missing columns and other types of nuBuilder's tables (risky type changes marked) and a sample data refresh; each structure change with its SQL for this database ("SQL" link); "No changes to the database" when there is nothing. Nothing is changed by the check.
- Packages carry install/db_changes.json (written by dev/release.py: the steps with their changes from NuMigrate::CHANGES and the own table definitions); packages built before 0.8.346 show "not described" and only the structure comparison.
- Unattended update: the dry run (API "dry_run": true, php cron.php update … --dry-run) returns the same list as "database"; the command line prints it readably.
- nuBuilder Next's own tables: missing columns of existing tables are now added automatically (before: only missing tables were created).

## 0.8.345 – 13 more nuBuilder JavaScript hooks
- Form JavaScript: 13 more of nuBuilder's hooks are called, with nuBuilder's arguments and return values – nuBeforeSaveGlobal (false cancels), nuAfterSaveGlobal, nuAfterDelete, nuAfterDeleteGlobal (window.last_action = 'delete'), nuOnLookupPopulated / nuOnLookupPopulatedGlobal (id, prefix, data – for every lookup, nuBuilder only in sub-form rows), nuOnSetSaved(isSaved), nuOnMessage(messageDiv, errors), nuOnSetCalendarOptions (minDate / maxDate for the browser's date picker), nuOnRawValueFormatted(id, rawValue, format) (a returned value replaces the number), nuOnPopupOpenedGlobal(formId, recordId, filter), nuOnSetSelect2Options (placeholder, allowClear, maximumSelectionLength, minimumResultsForSearch, tags – or {tomselect: {…}} – for Tom Select), nuOnOptionsListLoadedGlobal (each time the ⋮ menu opens). A …Global hook (Setup → header) runs before the form's own, as in nuBuilder.
- Help → JavaScript functions: table of all hooks (when, arguments, return); porting-review.md: the differences of the lookup, calendar, Select2 and options list hooks.

## 0.8.344 – Pasted numbers in other notations
- Number fields (format type Number) accept typed or pasted numbers in other notations – from Excel, calculators or PDFs – and show them in their own format when the field is left: currency signs, letters, %, spaces (also no-break / thin) and apostrophes are ignored; the calculator minus (−), dashes, a trailing minus and brackets mean negative (before, the calculator minus was lost); with both "." and "," the last one is the decimal separator, several of one kind are thousands separators, a single one is the decimal separator when it is the field's own or is not followed by exactly three digits. Before, a number in the other notation silently became a wrong value (1.234,56 in a 1,000.00 field → 1.23).

## 0.8.343 – Documentation checked
- Documentation checked after 0.8.327–0.8.342: help – browse lists in the look of the system lists (0.8.337, form code keeps its ids); README – title and structure (list views, one-time login links, report API, demo data, mailer); CLAUDE.md – architecture of the new classes, own tables and settings rows, migrations 0008–0010, conventions for secrets / public token links / own settings, test gotchas, "Where things stand" 0.8.342.

## 0.8.342 – SMTP authentication method
- E-mail → Settings: new field "Authentication method" – Automatic (as before: PHPMailer takes the first method the server offers, CRAM-MD5 first) or LOGIN, PLAIN, CRAM-MD5 (PHPMailer's AuthType). For servers that offer a method and then refuse it. Stored in nuBuilder Next's own settings (zzzzsys_setup has no field for it), used for everything nuBuilder Next sends, also with the nuconfig.php SMTP settings; shown under "Active configuration" and included in Copy / Paste settings.
- E-mail → Test: with authentication the result shows the methods the server offers and the one used; when sending fails with Automatic it suggests LOGIN (or PLAIN), and it warns when the chosen method is not offered. Read from the server conversation, also when the chosen debug level shows less.

## 0.8.341 – Demo mode: SQL check, save limit, data reset, $nuConfigIsDemo
- Demo mode, security: typed SQL of demo visitors (SQL builder preview, dashboard widgets) may not mention the hidden tables anywhere in the statement – before, a table after a comma, in STRAIGHT_JOIN or in parentheses slipped past the check (e.g. `FROM sample_customer, zzzzsys_user`); also the server catalogs (mysql, sys, performance_schema) are refused. `sus_json` is shown without the login token, two-factor / OTP secrets and the auto-login epoch.
- Demo mode: saving in the allowed forms at most 10 times per hour per visitor (IP address) and 100 times per hour for all demo visitors together (log event "Saved in the demo").
- Demo data reset: System status → Demo mode → Demo data – snapshot of the tables of the allowed forms and their sub-forms, "Reset now", and automatic reset by the housekeeping (never / 6 / 12 hours / 1 / 2 / 7 days, default 1 day; cron.php: demo_reset).
- nuBuilder's `$nuConfigIsDemo` with `$nuConfigDemoDBGlobeadminUsername` / `…Password` is honoured: that login opens a read-only demo globeadmin session (also as a "Try the demo" button); the real globeadmin wins; Settings tag "Used". Developer mode is never on in a demo session.

## 0.8.340 – Reports through the REST API (PDF links, PDF, e-mail, jobs)
- REST API: reports. New scope `reports:run`; rights as in the browser (scope AND the report right of the service user's access level), data-source procedures run as in the browser.
- `GET /v1/reports` lists the reports the client may run with the hash variables they use (`params`). `POST /v1/reports/{id or code}/run` {params, filename, expires_minutes, max_downloads, url, email, async} runs one: `params` become hash variables (the service user's own variables such as USER_ID cannot be passed).
- Download link without login: `index.php?p=reportfile&t=<token>` (`&dl=1` = as attachment), valid 15 minutes and for one download by default (1–1440 minutes, 1–100 downloads), then 410. Only a hash of the token is stored; the PDF waits in the protected temp folder and is deleted after the last download or by the housekeeping (cron.php: report_files). Runs and downloads are logged.
- `Accept: application/pdf` returns the PDF itself; `"email": {to, cc, bcc, subject, body}` sends it as attachment (`"url": false` = e-mail only); `"async": true` answers 202 with a job – `GET /v1/reports/jobs/{job}` gives the status and the result (runs right after the answer on PHP-FPM, otherwise at the first status request).
- Limit of 10 report runs per minute per client (429). API playground: examples for listing, running, background run and job status.

## 0.8.339 – One-time login links (nuBuilder's LOGIN_TOKEN)
- One-time login link – nuBuilder's "Single-User Password Token": `index.php?u=<login name or user id>&p=<token>[&f=&r=]` signs a user in once when the token matches `LOGIN_TOKEN` in `sus_json`; like nuBuilder without a second factor, and the token is then replaced by a new random one. Tokens written by other systems (as in nuBuilder's wiki, at least 20 characters) work unchanged; optional `LOGIN_TOKEN_EXPIRES` (Unix time, nuBuilder Next only).
- Safer than nuBuilder: exact comparison in constant time (no LIKE), the token is replaced in one conditional UPDATE (two clicks at the same moment cannot both log in), never the globeadmin or API service users, expiry date and access level apply, failures count for the login rate limit, every use is logged (Login, via token). The token is removed from the address bar at once; a link opened while somebody else is logged in asks first.
- User form (globeadmin): "One-time login link" – validity 1 hour / 1 day / 7 days / 30 days / no expiry, create (link shown once, copy), create and e-mail (in the user's language), remove token.
- PHP: `nuCreateLoginToken($userId, $minutes = 0, $formId = '', $recordId = '')` returns the link. REST API: `POST /v1/users/{id}/login-link` and `DELETE` with the new scope `users:login_link` (API playground example included).
- Security check: new setting "Accept nuBuilder's one-time login tokens" (on by default); info point with the number of users that have a token (plain text, as in nuBuilder) and "Remove all tokens".

## 0.8.338 – Longer password confirmation in developer mode
- Developer mode (`$nuConfigDevMode = true`): the globeadmin is asked to confirm the password for dangerous actions (update, backups, nuconfig.php, settings, App cloner, API clients …) much less often. New Security setting "Ask for the password again in developer mode (minutes)", default 480 = 8 hours, 0 = never ask; without developer mode "Ask for the password again after (minutes)" applies as before.
- Security check: info point "Developer mode" while `$nuConfigDevMode` is on, with the current confirmation interval – developer mode is not meant for a live system.
- Security settings: the number fields line up even when a label wraps.

## 0.8.337 – Browse lists look like the system lists
- Browse lists of forms look like the system lists: the search field sits inside the list card with the search button on the right (350 px, as on Users or Forms), and the table uses the same header (uppercase labels), row height and padding.
- The search button of a browse list has the nuBuilder id `nuSearchButton`; `nuSearchField`, `nuBrowseTable`, `nuHideSearchField()` and `nuDisableSearchField()` keep working.

## 0.8.336 – Honour $nuUseMd5PasswordHash
- nuBuilder's $nuUseMd5PasswordHash is honoured (nuconfig.php or Settings): with true, new passwords are stored as md5 and never converted to bcrypt – as nuBuilder does, which then accepts md5 only. This applies to the user form, CSV import, password page, reset / welcome link and the REST API. md5 logins then work even when "Accept old md5 passwords" is off.
- Security check: red point "md5 password storage" while the setting is on (insecure – switch it off once no nuBuilder needs it); old md5 passwords are then reported as kept. Settings: the tag of $nuUseMd5PasswordHash is now "Used".
- Switched off again (default): md5 passwords become bcrypt at the next login, as before.

## 0.8.335 – Keep session alive: not needed
- Settings: $nuConfigKeepSessionAlive and $nuConfigKeepSessionAliveInterval are tagged "Not needed" (before: "Not yet") – a session ends only after the inactivity timeout ($nuConfigSessionTimeout / $nuConfigSessionTimeoutGlobeadmin), every click, save or background request counts and PHP keeps sessions at least that long; for long data entry without saving, raise the timeout.

## 0.8.334 – List views for all system lists
- List views for the other system lists: Forms, Procedures, Reports, Files, Items, Translations, Permission items, Prompt generator, Log and E-mail log – View button, Default / Compact / All columns, own and shared views (also for chosen access levels), default view, editor with columns, phone cards and filters, export / import, Print and CSV with the view's columns. Default views show the lists as before.
- More columns and filters: forms (table filter, ID), procedures (category, template, run by everyone), reports (launch form), items (category, language, form, sort order), permission items (has users), prompts (template, prompt text), log and e-mail log (period: last 7 / 30 / 90 days; e-mail log: tag, sender, error).
- Files: display Tiles (the thumbnails as before, default) or Table with a small preview column.
- Filters can now also be text fields and from / to dates (log, e-mail log). Translations use ?lv= for the view (?view= is the tab "Missing").
- Debug results keep their own message list (select, delete, auto refresh).

## 0.8.333 – Start page: saved layouts
- Start page: saved layouts. The ▾ next to Customise lists the layouts and switches at once; "Save as new layout…" copies the current one – personal, or (with the right "Start page layout") shared for every admin or only for chosen admin roles. "Name and visibility…", "Delete layout", "Set as default for everyone".
- Every admin may save and customise own layouts (also without the right "Start page layout"); shared layouts are changed only with that right. Reset puts the default tiles into the current layout.
- The layout of earlier versions becomes the shared layout "Standard" and the default for everyone (database step 0010). Stored like the list views (zzzzsys_nunext_list_view, list "home").

## 0.8.332 – Start page: no version badges
- Start page: the Update tile no longer shows the installed version (still in the user menu → "nuBuilder Next 0.8.x · What's new" and on the Update page).
- Start page: the Sample data tile no longer shows the installed sample version; the yellow badge "update available" stays when a newer sample set comes with nuBuilder Next.

## 0.8.331 – Fix: mixed collations in the users list
- Fix: Users list with columns or filters from nuBuilder Next's own tables (last login, authenticator app, online now, admin role – e.g. the view "All columns") failed with "Illegal mix of collations" (MySQL error 1267) when nuBuilder's tables and nuBuilder Next's tables use different collations (utf8mb4_general_ci / utf8mb4_unicode_ci). Such comparisons now go through NuDB::sameText() (MySQL: compared as bytes, SQL Server: COLLATE DATABASE_DEFAULT).
- The same fix for the user list of an admin role and the API clients list (service user and its access level).

## 0.8.330 – User import template
- User import (Users → Import…): new button "Download template" next to "Load configuration" – a CSV file with the column titles of the user import in the user's language (header row only, separator $nuConfigCSVSeparator or ;, UTF-8 with BOM for Excel). Fill it in with Excel, save as CSV and upload it: "Map automatically" now also recognises these titles, so every column is mapped at once.

## 0.8.329 – List views for users and access levels
- New: list views for the Users and Access levels lists – the View button in the title bar switches between Default (the list as before), Compact, All columns, shared views and own views.
- A view sets the columns and their order, width (auto / narrow / wide) and alignment, sort, rows per page, the filters offered with their default values and whether they start open – and separately the phone: below 768 px every row is a card (title, badge, up to 4 lines).
- Editor (New view… / Edit view…): tabs Columns (drag or arrows), Phone (with preview), Filters, General.
- Personal views for everyone who may open the list, with "Set as my default". Shared views (globeadmin or the new admin right "List views"): for everyone or only for chosen access levels; "Set as default for everyone"; "Share a copy with everyone" for personal views; export / import as JSON.
- More columns for users: first / last / full name, department, team, status, valid until, language, additional 1/2, last login, authenticator app, admin role, online now, password changed, ID; more filters: department, team, language, last login, valid until, authenticator app, online, admin role. Access levels: procedures, reports, 2FA, ID; filters 2FA and "has users".
- Print and Export CSV follow the view's columns and order. Old links (access, pos, state, group …) keep working.
- Built to be extended: column / filter catalogues in core/nulistdefs.php, engine in core/nulistview.php, table zzzzsys_nunext_list_view (database step 0009).

## 0.8.328 – Tutorial for the globeadmin
- New: Tutorial (start page tile in System, user menu, Ctrl+K; index.php?p=tutorial) – a step-by-step introduction for the globeadmin in 36 lessons: Basics (start page, sample data, forms and lists, users, access levels, permission items, acting as a user, admin roles), Building applications (forms and builder, object types, code and hash variables, procedures, reports, dashboards, e-mail, branding, import / export) and Administration (configuration, settings, security, logs, updates and backups, system status, cron, App cloner, REST API, demo mode, migrating a nuBuilder application).
- Each lesson: explanation, links that open the page it is about (or the documentation chapter) in a new tab, and a "Try it" exercise, mostly with the sample data. Progress per person ("Done – next lesson", "Start again"); the tile shows it.
- Start page note "New to nuBuilder Next?" until hidden or finished; shown again right after the setup wizard, whose last page links to the tutorial.
- Users with an admin role see the tutorial with the lessons of their rights. The text is English (docs/nunext-tutorial.htm), the page around it in all languages. No pictures yet.

## 0.8.327 – User import, searchable access level
- Users list: new button "Import…" – opens the CSV import in a new tab with the target "Users (zzzzsys_user)". Available to whoever may add users (globeadmin, access level, admin role "Users"); users with only that right see no other target.
- User import runs the checks of the user form: login required and unique, full name (or first + last name), e-mail, access level by code column or one level for all rows (no admin-equivalent levels when restricted), language (de, de-CH, en-US, German …), valid until. Existing logins are skipped and listed.
- Passwords: optional column, stored as a hash with "change at first login"; never shown in the preview. Rows without a password get a random one and – optional – the welcome e-mail with the link to set their own.
- The check of the user import writes nothing (zzzzsys_user is often MyISAM); "all or nothing" writes no user while a row has a problem. Every created user is logged.
- User form: the access level is searchable (Tom Select, code with the description below).

## 0.8.326 – Admin roles: group headings
- Admin roles, rights table: the groups (System, Data, Development …) are clearly headings now – a grey band with an icon and normal text instead of small grey capitals like the column titles; the rights below are indented.

## 0.8.325 – Start page search placeholder
- Start page search field: placeholder just "Search…" (the hint "(/)" for the keyboard shortcut is gone; / still jumps into the field).

## 0.8.324 – Top bar menus inside the screen on phones
- Phones: the menus of the collapsed top bar (user menu, language, theme) stay inside the screen – the user menu ran off the right edge because Bootstrap places these menus at the button's left edge; they are shifted in and limited to the screen width.

## 0.8.323 – Admin roles
- Admin roles: other users can get a defined part of the globeadmin's rights in nuBuilder Next. A role is a set of rights, one per tool (Update, nuconfig.php, Settings, Security check, Setup wizard, System status, Database, File Manager, CSV import, App cloner, Sample data, forms, procedures, reports, dashboards, prompt generator, users, access levels, logged-in users, act as another user, Admin roles, Branding, start page layout, e-mail, API clients, change log, debug results, compatibility check), each "view" or "change". Start page → Admin roles; the role of a user is chosen on the user form (field "Admin role").
- Five default roles, editable and copyable: Full administrator, Administrator without system, Developer, User manager, Support (read only). Rights that lead to full access in the end (PHP on the server, the whole database, the web folder, passwords) carry a red "full access" badge.
- A user with a role sees the start page tiles, menu entries, Ctrl+K results and admin help of his rights (plus his normal forms); every page checks the right on the server (403 otherwise); view-only pages say so and switch their buttons off. Rights on nuBuilder's system forms are added to the user's access level. nuBuilder itself does not know the roles.
- Managed by the globeadmin and users with the right "Admin roles"; nobody gives rights he does not have, changes his own role or acts as another admin. Log and Security check name the users with admin roles. Migration step 0008 creates the tables zzzzsys_nunext_admin_role / _admin_user with the default roles.

## 0.8.322 – Upgrade baseline 0.8.321
- Upgrade baseline 0.8.321: nuBuilder Next has not been released yet and every installation runs 0.8.321, so the upgrade paths from earlier nuBuilder Next versions are removed – renaming of the nunext_* tables (0.6 and older), the start page layout conversion of 0.8.316, migration step 0006 (step 0001 creates every own table), the list of 78 files removed in earlier versions, deleting the tool cookies of before 0.8.264, sessions without installation id, replacing old .htaccess texts, the welcome e-mail template code nu_welcome_email (before 0.8.100).
- Kept on purpose (nuBuilder compatibility, not upgrade code): migration steps 0002–0005 for older nuBuilder databases, md5 passwords of nuBuilder before 4.5, auto-login links without expiry.
- Removed the texts of the former Admin tools view menu (Full / Compact) in all languages; new migration step 0007 deletes its setting row vendor_layout.

## 0.8.321 – Pins, start page search and Ctrl+K
- Start page (globeadmin): pin any entry of a tile's ▾ menu (Forms → Formats, E-mail → E-mail log, API clients → API playground …) – it becomes a tile of its own right after its tile; a second click takes it off again. Customize → Add tile offers "Page of nuBuilder Next": every tile, page and action that is not on the start page yet.
- Start page search: a field above the tiles (/ jumps into it) filters the tiles as you type, in the current language and in English; "More results" lists matching pages and actions of the ▾ menus, own tiles, forms, procedures and reports. Enter opens the first hit, Esc clears. On wider screens Customize sits next to it.
- Ctrl+K (or the magnifier in the top bar) on every page, globeadmin only: search box for pages, actions, own tiles, forms, procedures and reports, grouped; ↑ ↓ Enter, Ctrl+Enter = new tab; the entries opened last come first (kept in the browser). List from ?p=palette (core/nupalette.php).

## 0.8.320 – Customize at the top right on wider screens
- Start page (globeadmin): on wider screens (from 768 px) Customize and its ▾ sit at the top right above the tiles, the menu opens downwards; on phones they stay at the bottom left.

## 0.8.319 – Reset in the start page edit bar
- Start page, Customise mode: Reset (back to the default groups and tiles – asks first, deletes own tiles) sits in the edit bar now, red, next to Add tile – before it was a small link at the end of the page. Below 1400 px only its icon shows.

## 0.8.318 – Top bar menus above the edit bar
- Start page, Customise mode: the menus of the top bar (language, theme, user) open above the edit bar again, and when scrolling the edit bar stops below the top bar instead of sliding behind it (height of the top bar as CSS variable --nu-nav-h).

## 0.8.317 – Start page list rows aligned
- Start page, sizes List and Wide list: the Database tile (with ▾) lines up with the other rows – its icon and text sat too far left; no double line between a File Manager row and its neighbours.

## 0.8.316 – Admin tools on the start page
- Admin tools merged into the globeadmin's start page: Update, Security check, Settings, nuconfig.php, Setup wizard, System status, Branding, Dashboards, Database, File Manager, CSV import, App cloner, Sample data, API clients, Prompt generator and Compatibility check are tiles now, in the groups System, Look, Data and Integration – customizable like every tile (order, groups, tabs, size, hide, rename). With display Tabs they sit in their own tab "Admin tools".
- Start pages customized before: these groups are added once at the end (only tools not placed yet – nothing moves; a group name already used becomes "Admin tools").
- Badges on tiles: installed version (Update), sample data version / update available, and how many points of System status need a look.
- The Admin tools page (?p=vendor) is now "System status": time zone warning, missing database tool / File Manager, storage engine (InnoDB) and demo mode. Old links still work; the user menu entry is "System status".
- The tools' Back buttons and breadcrumbs lead to the start page; Dashboards got "+" (new dashboard) on its tile.

## 0.8.315 – Deutsch DE / CH
- German in two versions: Deutsch (DE) and Deutsch (CH) in the language menu, the user form and the setup wizard. lang/de.php is German German now (ß – außerhalb, Größe, schließen – and „quotes“); lang/de-CH.php holds the Swiss texts (ss, «quotes») and is generated at every release by dev/lang_variants.php (ß → ss, „“ → «»).
- The page language and the number / date formats of nuBuilder Next's own pages follow the choice (de-DE: 1.234,50 · de-CH: 1'234.50); nuBuilder's formats (zzzzsys_format) stay as they are. nuBuilder keeps "German"; the version is stored in sus_json (NUNEXT_LANG_VARIANT), as for English.
- Without a choice: the user's version, one picked on the sign-in page, the installation's default (setup wizard), else the browser's – de-CH → Deutsch (CH), every other German (plain "de", de-DE, de-AT …) → Deutsch (DE).

## 0.8.314 – English UK / Australia / US
- English in three versions: English (UK), English (Australia) and English (US) in the language menu, the user form and the setup wizard. lang/en.php is British English now (colour, customise, cancelled); lang/en-US.php holds only the texts spelled differently and is generated at every release from a word list with exceptions (dev/lang_variants.php); lang/en-AU.php is a hand-kept overlay (empty for now – Australia spells like the UK).
- The page language and the formats of nuBuilder Next's own pages follow the choice (en-GB / en-AU / en-US); nuBuilder's formats (zzzzsys_format) stay as they are.
- nuBuilder compatibility: sus_language stays "English"; the version is kept in sus_json (NUNEXT_LANG_VARIANT). Without a choice of the user: one picked on the sign-in page, else the installation's default (setup wizard), else the browser's (en-US, en-CA, plain "en" → US; en-AU, en-NZ → Australia; other English → UK). E-mails use the recipient's version.
- Start page (globeadmin): Customize and ▾ at the bottom left.

## 0.8.313 – Access level form without ID
- Access level edit form: the "ID …" text next to the buttons is gone.

## 0.8.312 – Setup wizard, underline tabs
- Setup wizard: right after the globeadmin's sign-in, nuBuilder Next asks for its own settings in five steps – also when nuconfig.php already exists (e.g. nuBuilder Next added to a running nuBuilder). Basics: default language (nuBuilder's Setup → Language), time zone, address, session timeouts (users / globeadmin), nuBuilder folder, shared login. Look & tools: application title, environment label (TEST / DEV), primary database tool, REST API. Security: new globeadmin password (signs out), 2FA for the globeadmin with e-mail, HTTPS check, cron line to copy. Sample data: install or refresh. Summary with old → new values; nothing changes before Apply.
- When it opens: once per sign-in until finished or "Skip, do not show again"; both write $nuConfigShowInstaller = false to nuconfig.php (and note it in the database – enough when nuconfig.php is read-only). $nuConfigShowInstaller = true shows it again; Admin tools → Setup wizard opens it any time. After a new installation the wizard follows the first sign-in.
- Settings are written to nuconfig.php in one save (backup, check); a second assignment on the same line is now found too. With $nuConfigSettingsFromDB, values with a row in zzzzsys_config go there. Read-only nuconfig.php: the lines to add by hand are shown.
- Language: the globeadmin and users without their own language now start in nuBuilder's default language (Setup → Language), unless a language was picked on the sign-in page.
- Tabs in a clean underline look: no boxes, grey text, the selected tab in blue with a 2 px line below; icons and colours unchanged, dark mode included.
- Copy buttons: data-nu-copy="#field" (global).

## 0.8.311 – Procedures list: Category and Status before Description
- Procedures list: columns in the order Code · Group · Category · Status · Description · Run · Launch form · Access levels – also in
  print and export.

## 0.8.310 – Procedures list: Group after Code
- Procedures list: column Group right after Code (before Description) – also in print and export.

## 0.8.309 – Users list without row buttons, access levels list only Clone
- Users list: no Clone / Delete buttons in the rows any more (on any screen) – clone, archive and delete on the user form.
- Access levels list: only the Clone button in the rows (hidden below 768 px) – delete an access level on its page.

## 0.8.308 – Update page: progress window while installing
- Update page: after confirming Install, a window with a spinner shows the version being installed, the steps, and that the page
  must stay open (no reload, no closing, no Back) – it cannot be closed while the install runs; it also explains maintenance mode,
  what happens when the connection drops and the automatic restore.
- Update page on phones: the list of database steps wraps instead of making the page wider than the screen.

## 0.8.307 – Notes list: category filter
- Notes list: filter by category (below the column title Category: All, without category, or one category). A default of nuBuilder
  Next for nuBuilder's form nunotes – the form builder can switch it off, and a nuBuilder update does not remove it.

## 0.8.306 – Access levels list: Group after Code
- Access levels list: column Group right after Code (before Description) – also in print and export.

## 0.8.305 – Start page: larger Customize ▾ on touch screens
- Globeadmin start page on phones and touch screens: Customize and its ▾ are 44 px high, the ▾ is 48 px wide (was 22 px) – easy to
  hit with the thumb.

## 0.8.304 – Start page: tile-size menu fully visible on phones
- Globeadmin start page on phones: the ▾ tile-size menu of Customize (bottom of the page) is scrolled fully into view when it
  opens – before, the last options could be below the screen.

## 0.8.303 – Start page: Customize at the bottom
- Globeadmin start page: Customize (with ▾ for the tile size) moved from the top to the bottom right, below the tiles – the tiles
  start at the top of the page; the size menu opens upwards.

## 0.8.302 – Lists: no row buttons on small screens
- Users and access levels lists: on small screens (below 768 px) the Clone / Delete buttons of the rows are hidden – the list keeps
  its room for the data; both are on the record page.

## 0.8.301 – Unattended update: command line and REST API
- Unattended update without a browser – the update page's steps for scripts, cron jobs and several installations:
  command line "php cron.php update --url=… | --zip=…" and REST API "POST /v1/system/update" (new scope system:update).
- Options: url (https) or zip, sha256, backup auto|files|sql|sql_nologs, schema none|missing|safe|all, sample auto|yes|no,
  reinstall, dry_run (check only: signature, requirements, file changes, database differences, sample data, backup mode).
- Only signed packages; $nuConfigEnableDatabaseUpdate = false blocks it; one update at a time; jobs in _backup/update-job-*.json.
  The database steps run with the new code: the command line starts a new PHP process, the API on GET /v1/system/update/{job};
  pending jobs are also finished by cron.php and the update page. API playground: three new requests.

## 0.8.300 – Update page: update the sample data too
- Update page: "Update the sample data too (version x → y)" next to Install when the sample data is installed – ticked when the
  package brings a newer sample version. After the update, with the new code, the sample data is refreshed (as Sample data →
  Refresh, new passwords for the sample users); the result page shows the version and links to the new passwords.

## 0.8.299 – Sample data with four dashboards
- Sample data (version 14) with four dashboards: sample_sales (start page of sample_manager / sample_sales – KPIs, revenue by day,
  orders by status, top products, latest orders, date filter), sample_products (start page of every sample level – SQL, the SQL
  builder query sample_orders and the new PHP procedure sample_dashboard_data with nuDashboardData), sample_customer (customer form,
  new tab Statistics, #RECORD_ID# and #cus_name#) and sample_country (sample start form: the field home_country filters,
  nuNextDashboardRefresh()). SQL for MySQL and SQL Server; the sample page offers "Refresh".
- Dashboards: charts on a hidden tab are drawn when the tab is opened; axis labels without the text before / after and decimals
  from 100 up (the tooltip shows the full value).

## 0.8.298 – Dashboards: KPI tiles, charts and tables on the start page and on forms
- New: Admin tools → Dashboards (globeadmin) – KPI tiles (value, change ▲▼ against a previous value, colour by thresholds),
  ApexCharts charts (columns, bars, line, area, pie, donut, radial; one series per column) and small tables.
- Data from SQL (one SELECT), a saved SQL builder query or a PHP procedure (nuDashboardData($rows)); always read-only (rolled-back
  READ ONLY transaction, 10 s limit), cached per user (refresh button, optional auto-refresh).
- On the start page of users per access level, and anywhere on any launch or edit form: HTML object
  <div data-nu-dashboard="CODE"></div> (empty in nuBuilder) or nuNextDashboard('CODE', 'element_id'); nuNextDashboardRefresh().
- Hash variables: the user's, #DATE_FROM# / #DATE_TO# (date filter with ranges and custom dates, remembered per browser), on forms
  #RECORD_ID# and the saved record's field values from the database (escaped); also in widget titles. New record: "available after
  saving". Access: form and record rights, the dashboard's access levels, placement checked on the server.
- Editor with Test (preview + rows before saving), live preview of the dashboard, snippet and "used in" list; dark mode, accent
  colour, phones. Strict CSP kept: ApexCharts' CSS as a file, style attributes and a per-page style nonce only on dashboard pages.
- New tables zzzzsys_nunext_dashboard / zzzzsys_nunext_widget (migration 0006). All texts in 11 languages, help page section.

## 0.8.297 – Branding: logo, accent colour, environment label
- New: Admin tools → Branding (globeadmin) – own logo and optional logo for dark mode (PNG, JPG, WebP, GIF, SVG up to 512 KB),
  stored in nuBuilder's zzzzsys_file (codes nunext_logo / nunext_logo_dark: part of backups and App cloner copies); shown in the
  top bar and on the sign-in pages, optionally as browser icon; nuBuilder Next's logo comes back when the file is deleted.
- Title ($nuConfigTitle) next to the logo in the top bar (optional).
- Own accent colour: buttons, links, switches, tabs, focus rings – via a generated, cached stylesheet (strict CSP); lighter in dark
  mode, links darkened automatically when they would be hard to read, black button text for very light colours (with a warning).
- Environment label (e.g. TEST) with its own colour: badge in the top bar and on the sign-in pages, a coloured line at the top,
  [TEST] in the browser tab title. $nuConfigEnvironmentLabel / $nuConfigEnvironmentColor in nuconfig.php take priority (the label
  belongs to the server, not to the copied database).
- Live preview, Reset; SVG logos are served with a sandbox policy. All texts in 11 languages, help page section "Branding".

## 0.8.296 – Docs: backup dump
- Help: the backup section says that the SQL dump is now taken in one consistent snapshot with TIMESTAMP values in UTC and
  size-limited INSERT statements (same code as the App cloner, 0.8.295).
- Developer notes (CLAUDE.md, not in the install package): "Where things stand" brought up to date.

## 0.8.295 – App cloner: snapshot, streaming, size-limited batches, UTC
- App cloner (MySQL / MariaDB), ideas from mysqldump (no code taken over): all tables are read in one consistent snapshot
  (START TRANSACTION WITH CONSISTENT SNAPSHOT) – a record saved during the clone is completely in the copy or not at all.
- Each table is streamed with one unbuffered SELECT instead of LIMIT/OFFSET pages (large tables no longer get slower towards the end).
- INSERT batches are limited by size as well (about 1 MB, at most half of the target's max_allowed_packet): tables with large BLOBs
  no longer break the clone or the import; a single row that is too large is a warning and the clone goes on.
- TIMESTAMP values are read and written in UTC (time_zone '+00:00'): no shift when the servers run in different time zones.
- Faster: the rows of a table are written in one transaction; the SQL file wraps each table in SET autocommit = 0 … COMMIT and
  DISABLE / ENABLE KEYS. The target connection uses native prepares (binary values are no longer escaped to twice their size).
- Also for the SQL dump in backups (same code).

## 0.8.294 – More room below subforms
Forms in Auto / Grid layout: the row after a subform or an iframe gets more room above it – the labels of the next row sat right on the subform box (e.g. Sample: orders, "Quantity" and "Total (after save)" below the items). Sample data (version 13): in Sample: orders also in Absolute layout Quantity / Total and Note moved down a little; Admin tools → Sample data offers "Refresh".

## 0.8.293 – Sample: tabs Run, Subform, Charts, Miscellaneous
Sample data (version 12): form "Sample: all objects" – the tab "Run & subform" is split into "Run" and "Subform" (the subform label no longer sits over the iframe / first subform row), and "New features" into "Charts" (the three charts at the top) and "Miscellaneous" (tooltip icons, info bar, button spinner). Admin tools → Sample data offers "Refresh".

## 0.8.292 – TODO: rated ideas for what could come next
TODO.md: new section "Ideas – what could come next" – 36 suggestions rated 1–10 (10 = must have in a modern business-app framework), grouped into must have / important / useful / nice to have, with effort estimates and a suggested order; checked against what nuBuilder Next already has. Readable in the app under Admin tools → To do (developer mode, TODO.md copied into the installation folder).

## 0.8.291 – App cloner: verified 1:1 copy, 6 fixes
App cloner verified for a 1:1 copy (MySQL / MariaDB): a test database with every object kind – all column types (binary, BIT, geometry, JSON, generated, zero dates, emoji, per-column collations), tables without primary key and with more rows than one copy page, partitions, MyISAM, foreign keys with CASCADE / SET NULL, CHECK constraints, unique / prefix / descending / ignored / fulltext / spatial indexes, a MariaDB sequence, chained views, a view calling a function, functions and procedures with their own sql_mode, triggers with FOLLOWS, events – cloned directly and as SQL file, then compared object by object and byte by byte: now 0 differences (also on a server in strict sql_mode, with "Empty it first", and for the full nuBuilder test database). Fixed on the way:
- A view that calls a stored function stopped the whole clone ("FUNCTION … does not exist"): views are now created after functions and procedures.
- BIT columns were copied wrong (b'10101010' became 0xFF, 0 became 0x30): read and written as numbers now.
- Tables or rows a strict server refuses (zero dates, old ENUM definitions) failed: the copy runs with sql_mode NO_AUTO_VALUE_ON_ZERO only, as mysqldump does (direct copy and SQL file).
- MariaDB sequences lost their settings and current value: CREATE SEQUENCE as in the source + SETVAL; "Empty it first" also drops sequences.
- Functions, procedures, triggers and events are created with their own sql_mode (events also with their time zone), as mysqldump does; triggers in their execution order (a trigger with FOLLOWS failed before when sorted by name).
- Copy pages are ordered by the primary key of every table (before only nuBuilder's <table>_id); geometry columns go into the SQL file as binary.
- An object that cannot be created is now a warning in the log and the rest is still copied (before, the first error stopped the clone).

## 0.8.290 – Adminer designs from third_party/adminer
Adminer designs: adminer.css (and adminer-dark.css of Adminer 5 / 6) placed next to adminer.php in third_party/adminer/ are now applied. Adminer only looks for them in the folder it runs from (through dbadmin.php the nuBuilder Next folder) and links them relative to dbadmin.php, while third_party/adminer/ is blocked for the browser – dbadmin.php now lets Adminer find them there and serves them itself (dbadmin.php?nu_css=…, only these two file names). Tested with Adminer 4.8.1, 5.5.0 and 6.1.2.

## 0.8.289 – Adminer 6: offline cache of its service worker removed
Adminer 6 in Chrome: page without styling after a normal reload (fine after a hard reload, fine in Edge). Adminer 6 installs a service worker that keeps its files (default.css, functions.js …) in the browser's Cache Storage by version – Chrome had stored the files of the damaged adminer.php there, and a hard reload or "Empty cache" does not clear that. dbadmin.php now serves its own worker.js instead of Adminer's: it deletes Adminer's caches ("adminer-…") and caches nothing (the browser's normal cache still holds Adminer's files). Browsers that have Adminer's worker get the new one with their next visit.

## 0.8.288 – Adminer: stale cached scripts are refreshed
Adminer: scripts that a browser kept from a damaged or older adminer.php (e.g. functions.js before the 0.8.287 repair – "ReferenceError: partial … is not defined") are sent again. Adminer gives its files a one-year, "immutable" cache and answers every If-Modified-Since with 304 regardless of the file; dbadmin.php now lets Adminer send them again when the browser's copy is older than the Adminer file in use (repaired copy or a newly copied adminer.php). A browser that does not ask at all still needs one reload with Ctrl+F5.

## 0.8.287 – Adminer: copies with Windows line endings repaired
Adminer showed numbers instead of its texts ("44: nunext", "303" …) with "ReferenceError: partial … is not defined" when adminer.php had been copied with Windows line endings (FTP in text mode, a Windows editor, git autocrlf): Adminer 6 packs its texts with line breaks, which no longer unpack. dbadmin.php now notices such a copy and uses a repaired one (line endings restored, written once as .nunext-lf-<size>-<time>.php next to it, renewed when the file changes); the Security check reports the converted file. The official Adminer files contain no "\r", so the repair restores them exactly.

## 0.8.286 – Adminer: no PHP warnings in its pages
Adminer: "ReferenceError: partial / ajaxSetHtml / tableCheck … is not defined" on servers with display_errors on fixed. Adminer 6 changes session settings with ini_set() without @; because dbadmin.php has already started Adminer's session, PHP printed a warning into the page and into Adminer's background requests (JSON), which broke its scripts. dbadmin.php now switches off display_errors for Adminer – PHP messages still go to the server's error log. This also keeps Adminer 4's PHP 8 notices out of the page. Tested with display_errors on: Adminer 4.8.1, 5.5.0 and 6.1.2.

## 0.8.285 – Adminer 6 manifest fixed
Adminer 6: "Manifest: Line 1, column 1, Syntax error" fixed – Adminer 6 loads a web app manifest (dbadmin.php?manifest=), which dbadmin.php redirected to the database page (HTML). The automatic login and the jump to a table now only happen for the plain start (dbadmin.php or ?nu_table=…, GET); every other request goes to Adminer unchanged.
Security headers: "bluetooth" removed from Permissions-Policy – Chrome does not know it and logged "Unrecognized feature: 'bluetooth'" on every page.

## 0.8.284 – Database menu: star makes a tool the default
Database tile (start page) and Database card (Admin tools): in the ▾ menu a star next to each tool – filled = the default, a click on the empty star makes that tool the default. Saved as $nuConfigPrimaryDatabaseManagement in nuconfig.php (or in the Settings table when $nuConfigSettingsFromDB is on); the Settings row is updated in both cases. Asks for the password when the last confirmation is older than 15 minutes, as the other admin tool actions.

## 0.8.283 – Adminer 6: automatic login fixed
Adminer 6.x: the automatic login of dbadmin.php works again – Adminer 6 asks for a form token at login (verifyLoginToken()), which the login sent by nuBuilder Next does not have, so Adminer showed its login form. Tested with Adminer 4.8.1, 5.4.1, 5.5.0, 6.0.0 and 6.1.2.

## 0.8.282 – Adminer as database tool, primary tool setting
Adminer as database tool besides / instead of phpMyAdmin (not part of the package): copy adminer.php or adminer-<version>.php (5.x recommended, 4.8.1 works) to third_party/adminer/. It never opens directly (deny-all .htaccess; the Security check probes it) but through the new dbadmin.php: it checks the same session row as phpMyAdmin (cookie nu_ADM only for dbadmin.php, globeadmin, activity within the session timeout) and logs Adminer in with the database account of nuconfig.php – no password typed, no other server or account, no permanent login; Adminer's Logout ends the access. Works with MySQL / MariaDB and SQL Server (SQL Server untested).
$nuConfigPrimaryDatabaseManagement = "phpMyAdmin" | "Adminer" (nuconfig.php or Settings – new row, update step 0005; commented line in nuconfig-sample.php): the tool the Database buttons open – start page tile, Admin tools card (new), form ⋮ menu / Ctrl+Shift+E (opens the form's table). Not set: phpMyAdmin when installed, else Adminer. With both installed, ▾ on the tile and the card and the user menu offer the other one. nuVendorLogin('ADM') / nuVendorLogin('DB') in form code. Admin tools: one card explains where to copy phpMyAdmin or Adminer while neither is there. Security check: Adminer version (4.x reported as old).

## 0.8.281 – $nuConfigEnableDatabaseUpdate = false switches updates off
$nuConfigEnableDatabaseUpdate (nuBuilder's setting, in nuconfig.php or zzzzsys_config with $nuConfigSettingsFromDB): set to false, the Update page shows a notice and allows no upload / install of a package, no rollback and no "Apply" of the database structure – the buttons are hidden and the actions are also refused on the server. Backups, downloads and deleting backups still work; the automatic database steps of the installed version still run. Not set or true = as before. The setting is now tagged "Used" on the Settings page.

## 0.8.280 – Settings: tag filter as buttons with counts
Settings: the filter by the nuBuilder Next tag is now a row of buttons with counts – All · Used · Not yet · Not needed – below the search (before: a third drop-down that was easy to miss); the chosen one takes the colour of its tag.

## 0.8.279 – Settings: tags used / not yet / not needed in nuBuilder Next
Settings (zzzzsys_config): every nuBuilder setting has a tag after its title showing what it means for nuBuilder Next – Used (8: read by nuBuilder Next), Not yet (18: not built yet, only nuBuilder uses it for now) or Not needed (27: nuBuilder Next has its own solution or it is always on). Hover / tap the tag for the reason. The switch "only settings nuBuilder Next uses" became a filter by these three; a legend is in the footer. $nuConfigGlobeadminHome is now marked as used (it already was). Developer: the list is NuSettings::STATUS – move a setting to "next" when it is implemented.

## 0.8.278 – Update page: nuBuilder-only tables marked as not needed
Update page, Database structure: nuBuilder tables that only nuBuilder uses (zzzzsys_info, zzzzsys_report_data, zzzzsys_timezone) are listed separately as "not needed by nuBuilder Next", with a note that nuBuilder Next works without them and nuBuilder creates them itself when installed – nothing to do. Other missing tables are still listed as before.

## 0.8.277 – Backups: space before the SQL badge
Update page, Backups: more space between the reason and the SQL badge (SQL size / SQL removed / incomplete).

## 0.8.276 – Saved settings for Cloner and App cloner (nuBuilder tables)
App cloner: saved configurations, as in nuBuilder. Admin tools → App cloner opens a list of configurations (search, Add); a configuration has a code and a description and keeps target database, login (without the password), contents, tables, files and the modes; Save, Clone and Delete as on other pages. They are stored in nuBuilder's table zzzzsys_app_cloner – nuBuilder's App cloner opens the same rows, and the other way round (database / file mode "create" = add / copy over, cla_opt_1–9 = the parts, chosen tables as JSON). The target password is never written; one saved by nuBuilder is used when the field stays empty. Download SQL, Dry run and Run work with the values on the page, saved or not.
Cloner (copy a form): saved settings in nuBuilder's table zzzzsys_cloner – list, Add, Save, Clone, Delete. Source form, destination, tabs, subforms and iframe forms (stored as nuBuilder does: the forms they show), with / without objects, SQL dump, keep keys and notes; access rights and REPLACE INTO in clo_json. The copy button of a form in the Forms list opens new settings for that form.
Update step 0004-cloner-tables creates zzzzsys_cloner and zzzzsys_app_cloner with nuBuilder's structure when they are missing; the installer creates them too.

## 0.8.275 – Translation table created by an update step
New update step 0003-translate-table: creates nuBuilder's translation table zzzzsys_translate when it is missing. New installations already create it; installations made before it was added to the installer got it only when the first translation was saved, so the update page listed it as a missing table.

## 0.8.274 – Test mail: required field marked
- E-mail → Test mail: the required field "To" is marked with a red * (the subject falls back to the default text when empty,
  the diagnosis always has a value).

## 0.8.273 – Fix: Update page on servers with disabled functions
- Fix: the Update page ended with "Call to undefined function disk_total_space()" on servers that switch that function off
  (disable_functions). The disk space row now shows "?" there.
- The same protection for other functions hosts often switch off: set_time_limit, ignore_user_abort, ini_get / ini_set,
  get_current_user (new helpers nu_time_limit, nu_ignore_abort, nu_ini_get, nu_ini_set) – tested with these functions disabled.

## 0.8.272 – Update: free disk space in GB / TB
- Update → Requirements: free disk space in readable units with the total and share, e.g. "1.8 TB free of 1.9 TB (92 %)"
  instead of "1878838 MB". Sizes elsewhere (backups, files, SQL dumps) also switch to GB / TB when they get that large.

## 0.8.271 – Logged-in users laid out like Debug and Log
- Log → Logged-in users: laid out like Debug and Log – the tabs first, then the card with the title (i), Back · Refresh and the list.
  "Log out all others" / "Log out everyone" sit at the right end of the button row (on phones below it), the nuBuilder Next session
  count above the table.

## 0.8.270 – Reports list: row buttons on the left
- Reports list: the report designer and Run (PDF) buttons are in the first column, left of the code (as in the Forms, Access
  levels and Users lists). Look and colours unchanged.

## 0.8.269 – Update nuBuilder Next renamed to Update
- "Update nuBuilder Next" is now just "Update" (page title, start page tile, Admin tools, menus) in all 11 languages; Help updated.

## 0.8.268 – Title bars like the user form
- Title bars like the user form on all pages: title (with subtitle), then a row of their own with Back and the page's buttons in
  the same style (nuBtnAct, normal size) – Logged-in users (Back · Refresh), Security check (Back · Save), Inspect (Back · Copy as
  JSON · Refresh), Update, TODO, E-mail, E-mail templates, Help (Back · view), Compatibility check (Back · switches), Admin tools
  (Back · View), CSV import (Back · steps), API test console (hint as subtitle). Before, Back sat next to the title.

## 0.8.267 – Fix: Print on lists
- Fix: Print on the lists (Users, Access levels, Forms, Procedures, Log, Debug, Reports, Items, Files, Prompts, Permissions,
  Translations, E-mail templates, Formats) opened the same list again in a new tab instead of the print view – a broken link since
  0.8.262. The browser smoke test now checks the print link.

## 0.8.266 – Tabs in nuBuilder's look
- Tabs everywhere (form tabs, Log / Debug / Logged-in users, E-mail, items, procedures, start page …) in nuBuilder's look
  (.nuTab / .nuTabSelected): 28 px high, 13 px Segoe UI, #ddd border with 5 px rounded top corners, the background of the surface
  they sit on, hover #f5f5f5; the selected tab has a 2 px blue top line, semibold black text and opens into the content below.
  Dark mode: the same shapes with dark colours.

## 0.8.265 – Help: hardened phpMyAdmin config
- Help → Admin tools: the hardened phpMyAdmin config.inc.php explained (age check, strict globeadmin check, no database details,
  blowfish_secret, no nuConfigDBPasswordBlank cookie, no version check / error reports, optional $nuPmaNunextOnly). The file itself
  is delivered separately (third_party is not part of the package).

## 0.8.264 – Tool cookies only for the tool folder, SameSite=Strict
- phpMyAdmin / Tiny File Manager login cookies (nu_PMA, nu_TFM, nu_timezone) are only sent to the tool's own folder (e.g.
  /nunext/third_party/tinyfilemanager/ – or the path of $nuConfigPMAURL / $nuConfigTFMURL) instead of the whole domain, and use
  SameSite=Strict (still HttpOnly, Secure on HTTPS). The cookies of earlier versions (path /) are removed on the next launch.
- Help → Admin tools: the cookie and a hardened Tiny File Manager config.php explained (age check, exact user list, no echoed
  values or database details, valid time zone, no demo accounts, no online viewer, optional $nuTfmNunextOnly). The config.php
  itself is delivered separately (third_party is not part of the package).

## 0.8.263 – Start page: edit directly on the page (drag and drop, touch)
- Start page (globeadmin): Customize now edits the page itself instead of opening a separate editor. The tiles stay where they are
  (in the chosen size) and get small tools; a sticky bar holds display, tile size, Add group, Add tile, Cancel and Done.
- Drag and drop with the mouse and on touch screens (hold a tile for a moment, then drag – a quick swipe still scrolls): tiles
  within a group, into another group or into Hidden; groups by their handle; tabs along the tab bar. Moving a tile or group over
  a tab title opens that tab. The page scrolls by itself near the top / bottom edge; Esc cancels a drag.
- In place: group names and the name of the open tab are typed directly; arrows on tiles, groups and tabs as an alternative to
  dragging; eye = hide / show, pencil and bin on own tiles, + after the tabs adds a tab, × deletes the open tab.
- Done saves everything at once, Cancel discards the changes (asks first); leaving the page with unsaved changes asks too.
  Reset moved to the end of the page.
- Texts in all 11 languages; Help → Start page of the globeadmin updated.

## 0.8.262 – Debug: buttons in one style, auto refresh on the right
- Log → Debug: Back, Refresh and Print are next to each other in the same style (height, colour) – also "Delete all". The switch
  "Refresh every 5 s" is at the right end of the button row; on phones it gets its own row below the buttons.

## 0.8.261 – Permission items: group filter always shown
- User form → Permission items: the group selection is always shown (it was hidden when all items are in one group).

## 0.8.260 – User form: permission items filtered by group
- User form → Permission items: a group selection next to the search (shown when there is more than one group). It combines
  with the search; All and None then tick / untick only the items of that group (the others keep their state).
- Texts in all 11 languages; Help → Users updated.

## 0.8.259 – Backups: clearer roll back buttons
- Update page → Backups: download, roll back and delete are one row of equal buttons (same height, same border style as the
  buttons in the other lists). "Roll back" has dark text on white with an amber icon (good contrast) and turns light amber on
  hover; download and delete are bordered icon buttons. Light and dark mode.

## 0.8.258 – Users list: row buttons on the left
- Users list: the clone and remove buttons are in the first column, left of the name (as in the Forms and Access levels lists).
  Look and colours unchanged; without the rights the column is not shown.

## 0.8.257 – Access levels list: row buttons on the left
- Access levels list: the clone and delete buttons are in the first column, left of the code (as in the Forms list). Look and
  colours unchanged; without clone / delete rights the column is not shown.

## 0.8.256 – Back button on every page
- Back (←) on every page of nuBuilder Next: the lists (Users, Access levels, Forms, Procedures, Reports, SQL builder, Items,
  Files, Translations, Prompts, Formats, Permissions, Log, Debug, Logged-in users, E-mail, API clients …) and the admin pages
  (Admin tools, Update, Settings, nuconfig.php, Security check, Compatibility check, CSV import, App cloner, Cloner, API test
  console, TODO, Help, Security, Change password).
- It is the first button of the page's toolbar (or right after the title when there is no toolbar) and goes one step up: to
  the page above it in the breadcrumb (e.g. Settings → Admin tools, Procedures → Forms, Permissions → Users), otherwise to the
  start page. Inspect returns to its record. Not shown when a password change is required.
- Help → Navigation updated.

## 0.8.255 – Back button on form pages and the remaining edit pages
- Form pages: Back (←) is the first toolbar button – from a record to its list, from a list to where it was opened (the Forms list,
  the start page or another form). It follows the breadcrumb and also calls nuOnBeforeGetBreadcrumb(). Not in iframes, lookup
  windows and print view.
- Forms list: forms opened from it show "Start / Forms / <form>" in the breadcrumb, so Back returns to the list (with its search).
- Back also added to: form builder (to the Forms list), files, items, prompts (AI) and translations (back to the list or to
  "missing translations"). The record buttons there and the Back of e-mail templates / e-mail log have the normal size.
- Help → Navigation updated.

## 0.8.254 – Logged-in users: log out all users
- Log → Logged-in users: two new buttons above the list – "Log out all others" (every nuBuilder Next session except your own)
  and "Log out everyone (incl. me)" (also your own; you go to the login page and sign in again). Both ask first and are logged
  ("All sessions ended", with the number of sessions). nuBuilder's own sessions are not touched.
- Texts in all 11 languages; Help → Logged-in users updated.

## 0.8.253 – Forms list: row buttons on the left
- Forms list: the form designer and cloner buttons are in the first column, left of the description (they were at the right end
  of the row). Look and colours unchanged. Users without the designer right do not get the empty column.

## 0.8.252 – Form pages: toolbar and search like the other lists
- Form pages: the toolbar buttons have the same size and style as on the other lists (Forms, Users …) – above the list (Add, Print,
  form designer, ⋮) and in a record (Save, Clone, New, Delete, layout switch), also buttons added with nuAddActionButton().
- The search field above a form's list has the same height and width (350 px) as on the other lists.

## 0.8.251 – Lists: first column without link colour
- Lists (forms, users, procedures, reports, access levels …): the first column (the record's name) is no longer blue – it uses the
  normal text colour, stays bold and is underlined on hover. Light and dark mode.

## 0.8.250 – New form: narrower Type, Layout and table switch
- Forms → New form: the Type and Layout selections are narrower (one third of the card on wide screens instead of half), and the
  "Existing table / New table" switch is only as wide as its two buttons. On phones everything stays full width.

## 0.8.249 – New form: breadcrumb lined up
- Forms → New form: the "Forms" link above the title lines up with the title and the card (it was at the far left of the window).
  All other pages were checked at 1300 and 1700 px width: their links line up with the card below.

## 0.8.248 – $nuConfigTitle in browser tab and login; sessions hint as (i)
- $nuConfigTitle (nuBuilder's setting, in nuconfig.php or Setup → Settings) is used: it replaces "nuBuilder Next" in the browser
  tab ("Forms · <title>") and is shown above "Sign in" on the login page. Without it everything stays as before.
  Settings marks it as used by nuBuilder Next. No new variable in nuconfig-sample.php.
- Log → Logged-in users: the timeout text ("Sessions with activity in the last … minutes …") is now behind an (i) next to the title.
- Help updated (Settings, Logged-in users).

## 0.8.247 – Tabs: renamed or deleted by the globeadmin only
- Form builder → Tabs: only the globeadmin can rename or delete existing tabs. Other users with rights on forms see the titles
  greyed and without the remove button; they can still add tabs (and name the new ones), change the order and the visibility.
- The server checks it too: a tab change that renames or removes an existing tab is refused, and so is an Undo / History restore
  that would rename or remove tabs (for the globeadmin both work as before).
- Texts in all 11 languages; Help → Forms and the form builder updated.

## 0.8.246 – Delete form: globeadmin only
- Form builder: only the globeadmin can delete a form (with its objects, tabs, list columns, events, PHP hooks and access rights).
  Other users with rights on forms no longer see "Delete form"; the server refuses the request as well.
- Texts in all 11 languages; Help → Forms and the form builder updated.

## 0.8.245 – Delete form – optionally with its table (type the name to confirm)
- Form builder → Delete form opens a dialog. The globeadmin can tick "Also delete the table <name> (<n> records)"; then the
  table name must be typed exactly (case matters, pasting is blocked) before "Delete form and table" works. The server checks
  the name again.
- The table is only offered when it is a real table (no view, no zzzzsys table) and no other form uses it – otherwise the
  dialog says why it is kept. Deleting the table also needs a recent password confirmation (link in the dialog, back to the
  dialog afterwards).
- The form is deleted first, then the table; if the table cannot be dropped, a message says so. Log events "Form deleted" and
  "Table deleted" (with the number of records).
- Texts in all 11 languages; Help → Forms and the form builder updated.

## 0.8.244 – Bootstrap JS through one helper (nuBs) – preparation for Bootstrap 6
- Bootstrap's JavaScript is used through one small helper, assets/js/nubs.js (nuBs.modal / tooltip / dropdown / tab / toast /
  collapse / ready). All 13 page scripts and the form runtime use it instead of calling bootstrap.* directly, so a later switch to
  Bootstrap 6 changes one file. Nothing changes on screen.
- window.bootstrap stays available for nuBuilder form code; form code may also use nuBs (Help → JavaScript functions).
- Bootstrap 6 (alpha) was evaluated: nuBuilder Next stays on Bootstrap 5.3.8 for now (TODO.md).

## 0.8.243 – tooltips: only one open at a time
- (i) tooltips everywhere: only one is open at a time – tapping / clicking another (i) closes the previous one, and a tap or click
  anywhere else closes it (on touch screens the tooltips stayed open before). E.g. Settings on a phone.

## 0.8.242 – settings: description behind an (i) on narrow screens
- Admin tools → Settings: below 800 px screen width the long "Description" column is hidden; an (i) next to the title shows the
  description on tap, click or hover. Wider screens are unchanged. Help → Settings updated.

## 0.8.241 – README: menu name Database
- README: the older sections name the globeadmin menu entry "Database" (since 0.8.215) instead of "Database (phpMyAdmin)".

## 0.8.240 – documentation checked (README, TODO, development notes)
- Documentation checked: README (structure lists core/nulibraries.php; "Bundled libraries" names TCPDF 6 / 7 and NUNEXT-VERSION.txt),
  TODO.md (package size ~2.4 MB; new check point for TCPDF 7 with your own reports) and the development notes (state 0.8.240,
  library overview, TCPDF 7 bundle, recent list and editor changes). Help was already up to date.

## 0.8.239 – notes / editors: editor fits the window, legend visible on small screens
- Forms (notes): the lowest editor of a tab now takes exactly the free height of the window – between 250 and 800 px, also less
  than its designed height – so the legend below the form stays visible without scrolling on smaller screens too (e.g. a window
  of about 790 px: editor about 390 px). Before it never got smaller than designed.

## 0.8.238 – notes / editors: legend below the form stays visible
- Forms (notes): the growing editor of 0.8.237 pushed the legend below the form (Required / Unique value) out of the window. It now
  grows only as far as the legend and the bottom margin still fit; the space the form reserves below the editor is no longer
  counted twice, and the editor uses its full designed height (not 300 px) when it cannot grow.

## 0.8.237 – notes / editors: TinyMCE fills the free height (max. 800 px)
- Forms: a WYSIWYG editor (TinyMCE) that is the lowest object of its tab – e.g. the notes form – fills the free height of the window
  (at most 800 px, never less than its designed height). Editors with other objects below them keep their designed height.

## 0.8.236 – users list: Position and Code columns, position filter
- Users list: new columns "Position" (after Department / Team) and "Code" (after Login name), both sortable; on narrow screens
  Position hides below 768 px and Code below 1200 px. New filter "Position" between Access level and Status – All, "(no position)"
  or one of the positions in use. Print / CSV include both columns and the position filter. Texts in all languages; Help updated.

## 0.8.235 – forms list: group filter
- Forms list: new filter "Group" between Type and Status – All, "(no group)" or one of the groups (only groups of the forms you may
  see). The Group column was already there. Print / CSV name the chosen group. Texts in all languages; Help → Lists updated.

## 0.8.234 – forms list: status column and filter (archived hidden by default)
- Forms list: new column "Status" (Active, Draft, Archived – nuBuilder's sfo_status, empty counts as Active) and a filter "Status"
  next to "Type": All except archived (default), All, Active, Draft, Archived. Archived forms are hidden unless chosen. The Print /
  CSV list includes the status. Texts in all languages; Help → Lists updated.

## 0.8.233 – report designer: title in its own row below the toolbar
- Report designer: the report's code, description and source (table / SQL) are no longer squeezed into the toolbar – they stand in a
  row of their own below it, in full length. The toolbar keeps only the buttons.

## 0.8.232 – reports: TCPDF 7 support (Composer installation in third_party/tcpdf)
- Reports: TCPDF 7 is supported. TCPDF 7 is only a facade over tc-lib-pdf (class Com\Tecnick\Pdf\Tcpdf) and needs Composer's
  vendor/autoload.php with the tc-lib-* libraries and the fonts of tc-lib-pdf-font. nuBuilder Next now finds a Composer installation
  in <nuBuilder Next>/third_party/tcpdf/ (vendor/tecnickcom/tcpdf), loads its autoloader and uses tc-lib-pdf-font's fonts.
  TCPDF 7 without its libraries or on PHP < 8.2 gives a clear message instead of "Class … not found". TCPDF 6 works as before.
  Tested with TCPDF 7.0.19 / tc-lib-pdf 8.81.1: the sample reports look the same as with TCPDF 6.
- Help → Installation (Files you copy yourself) explains TCPDF 7. Texts in all languages.

## 0.8.231 – NUNEXT-VERSION.txt for own builds of copied libraries
- Copied libraries (TCPDF, PHPMailer, TinyMCE, phpMyAdmin, Tiny File Manager): an own build or patched copy can carry a file
  NUNEXT-VERSION.txt in its folder (e.g. third_party/tinyfilemanager/). nuBuilder Next reads "version:" from it (e.g.
  2.6+git.4149143.nu1 – compared as 2.6) and lines "CVE-…: open …" / "fixed …". The Libraries card on the update page shows that
  version with a wrench icon whose tooltip shows the whole file; the Security check keeps warning about Tiny File Manager until the
  line "CVE-2025-15138:" starts with "fixed".
- NUNEXT-VERSION.txt is never served on the web: root .htaccess (Apache) and a new nginx rule in Security check / Help; the
  "Files on the web" probe tests it.
- Update page: the Libraries card is shown even without change history (it sat inside that card); folders of nuBuilder's copies
  are shown relative (../third_party/tcpdf/). Help → Installation explains the file with an example. Text in all languages.

## 0.8.230 – update page: Libraries after Change history, collapsed
- Update page: the card "Libraries" comes after "Change history" and is collapsed – its title shows the number of libraries and, in
  yellow, how many need attention (missing in the package, other version, older than the safe version). Click it to open.

## 0.8.229 – update page: library overview, library changes of a package
- Update page: new card "Libraries" – every third-party library with version, folder, use and licence, read from the files on the
  server. "In the package" (Bootstrap, Bootstrap Icons, jQuery, jquery-confirm, Tom Select, CodeMirror, js-beautify, sql-formatter,
  Prettier, @prettier/plugin-php, qrcode-generator, ApexCharts – replaced by an update) and "Copied / from nuBuilder" (TCPDF,
  PHPMailer, TinyMCE, phpMyAdmin, Tiny File Manager – not installed / older than the known safe version are marked).
- Check package: a new line lists the libraries the package changes ("Libraries that change: Tom Select 2.6.2 → 2.7.0") or
  "Libraries: unchanged" – for packages from this version on.
- New registry assets/vendor/libraries.json; dev/release.py checks that each library file shows the registered version and copies
  the list into nunext-manifest.json ("libraries"). README "Bundled libraries", Help → Update and CLAUDE.md updated.

## 0.8.228 – update page: Cancel locked while installing
- Update page: while "Installing…" runs, Cancel is locked too (before it stayed clickable). Clicking it would not have stopped the
  install – the server finishes it anyway – but the page would have left before the closing step, so the "Updated from … to …"
  message was skipped and the uploaded package deleted afterwards. The install now also explicitly keeps running when the browser
  leaves the page (closed tab, other link). Generic: form[data-nu-once] accepts data-nu-lock="<selector>" for more buttons to lock.

## 0.8.227 – lists: search field max. 350 px, filters next to it
- Lists (users, access levels, forms, procedures, reports, SQL builder, log, e-mail, files, items, permissions, prompts,
  translations …): the search field (with its magnifier) is at most 350 px wide, and the filters (funnel) stand right next to it
  instead of after a half-width column. Phones and narrow windows: full width as before.

## 0.8.226 – procedures: "Run the saved version:" before the run buttons
- Procedures: the run row reads "Run [dropdown]  Run the saved version: [Hidden] [New tab]" – the text now stands before the two
  buttons (before it followed them as "Runs the saved version."). In all languages.

## 0.8.225 – procedures: fields in a collapsible Details block
- Procedures (PHP tab): code, description, group, category, status and "Launch from" are in a collapsible block "Details" –
  collapsed for a saved procedure (the closed line shows code – description · group), open for a new procedure and when saving
  failed because of one of these fields. Run and the PHP editor move up. Text in all languages; Help → Procedures updated.

## 0.8.224 – all vendor libraries in the package again
- Package: all libraries under assets/vendor/ are included again (they were left out of the recent packages – an update keeps the
  ones already on the server, but a fresh install from nunext.zip missed them):
  - codemirror-5.65.21/ – codemirror-bundle.js (core, matchbrackets, closebrackets, modes xml, javascript, css, htmlmixed, clike,
    php, sql), codemirror-addons.js (comment, dialog, searchcursor, search, jump-to-line), codemirror.css, LICENSE
  - formatter/ – beautify.min.js, beautify-css.js, beautify-html.min.js, sql-formatter.min.js (as in nuBuilder), prettier-standalone.js
    (Prettier 3.3.3) and prettier-plugin-php.js (0.25.0) with their licences
  - jquery/ (jQuery 3.7.1), jquery-confirm/ (3.3.4), tom-select-2.6.2/, qrcode-generator-2.0.4/
  Only TinyMCE is still copied by hand. Checked: code editors with search / comment, Format for PHP, SQL and JS, form runtime with
  jQuery, jquery-confirm and Tom Select, QR codes.
- The package is now about 3 MB: PHP's default upload_max_filesize (2M) is too small – raise it (update page → Server → PHP upload
  limit) or update by hand.
- README, Help (Installation), TODO.md and CLAUDE.md updated.

## 0.8.223 – Add buttons in the style of the Print button
- "+ Add" buttons (all lists, form runtime, builder): the same style as the Print button next to them – grey text, transparent
  background, light border, normal weight (before light blue with blue semibold text). Dark mode included.

## 0.8.222 – admin tools: "View" instead of "Customize"
- Admin tools: the button for Full / Compact is called "View" (before "Customize"), with an eye icon; the menu shows the two choices
  without the extra heading.

## 0.8.221 – admin tools compact: no description in the Demo mode card
- Admin tools → Customize → Compact: the Demo mode card no longer shows its description ("Off. To switch it on …" / what demo mode
  does) – only the title and the On / Off badge, with the demo users and their problems when it is on. The Storage engine and Demo
  mode cards are as slim as the others.

## 0.8.220 – admin tools: Customize – Full or Compact
- Admin tools: new "Customize" button (top right) with two views – Full (cards with descriptions, as before) and Compact (titles
  only, smaller cards, without the description of the storage engine card). The choice is saved (setting vendor_layout) and needs
  no password confirmation. Texts in all languages; Help → Admin tools updated.

## 0.8.219 – update page: (i) help for "Folder writable"
- Update page, card "Server": a red "Folder writable" gets an (i) icon (hover or click) that explains why and how to fix it – the
  account PHP runs as (e.g. www-data) and the folder path are filled in: chown by SSH (PHP owns the files, or shared with the SFTP
  user through the group: 2775 / 664), or without SSH in the SFTP client: folders to 777 (recursive, folders only – "execute" on a
  folder means "may enter it") for the update and back to 755 afterwards; or update by hand. In all languages.
- Help → Update: the Server card's "Folder writable" and "PHP upload limit" explained.

## 0.8.218 – update page: failed requirements named, PHP upload limit checked
- Update page: "The server does not meet all requirements (see below)" now names the failed requirements right there (with the
  detail, e.g. which folder PHP cannot write to) and links to the "Server" card further down, which is framed red with the failed
  rows highlighted.
- Update page: new requirement "PHP upload limit" – shows upload_max_filesize and post_max_size and is red below 16 MB (PHP's default
  of 2M is too small for some packages). A package that is too big now says so with both values, instead of "The upload failed
  (file too big for upload_max_filesize?)".
- Package: Bootstrap Icons without the old .woff font (only .woff2, which every current browser uses) – the package stays below 2 MB.

## 0.8.217 – admin tools: new order of the cards
- Admin tools: new order – Update nuBuilder Next, Security check, Compatibility check, Prompt generator, Settings, Configuration
  file (nuconfig.php), CSV import, App cloner, API clients, Sample data, Storage engine, Demo mode. The "To do" card (developer mode
  only) comes last; the cards for missing tools (phpMyAdmin, Tiny File Manager) stay at the top.

## 0.8.216 – installer: "nuconfig.php not found" on Install fixed
- Installer: "Install" on an empty MySQL / MariaDB database stopped with "nuconfig.php not found – rename nuconfig-sample.php …".
  Creating nuBuilder's settings table looked up the collation of zzzzsys_object through the normal database connection, which
  needs nuconfig.php – but the installer writes nuconfig.php only afterwards. It now uses the installer's own connection.
  If an installation stopped this way: open the installer again (the database is no longer empty, so it is not imported twice) –
  it writes nuconfig.php; create the settings table later with Admin tools → Settings → Create settings table if it is missing.

## 0.8.215 – globeadmin menu: "Database" instead of "Database (phpMyAdmin)"
- Globeadmin menu: the entry that opens phpMyAdmin is called "Database" (before "Database (phpMyAdmin)") – in all languages.

## 0.8.214 – Bootstrap Icons 1.13.2 in the package
- Package: Bootstrap Icons 1.13.2 is included under assets/vendor/bootstrap-icons-1.13.2/ – bootstrap-icons.min.css, fonts/ (woff2,
  woff) and LICENSE (MIT). A fresh install from nunext.zip shows all icons; an update writes the same files.
- README, Help and TODO.md: the list of libraries that are still not in the package no longer names Bootstrap Icons.

## 0.8.213 – documentation checked: README, Help, development notes
- Documentation checked and brought up to date:
  - README: Install now names nunext.zip vs. nunext-dev.zip, the setup token / install.allow, the Security check, cron and the
    libraries the package does not contain; Updating mentions the signature; Structure lists cron.php, nusecurity, nuhousekeeping,
    the split report / API files, .htaccess and what is only in nunext-dev.zip.
  - Help: requirements (AllowOverride All or nginx rules), install from nunext.zip and the libraries to copy, update chapter
    (spinners, maintenance mode ends by itself).
  - CLAUDE.md (development notes): state 0.8.213, UI patterns for the Back button, lists and confirm + send-once.
  - TODO.md: new open point – Bootstrap Icons, Tom Select, CodeMirror, jQuery, jquery-confirm, QR code generator and the formatter
    are not in the package, so a fresh install from nunext.zip lacks them.

## 0.8.212 – $nuConfigBaseURL explained better
- $nuConfigBaseURL explained better (Help → nuconfig.php settings and the comment in nuconfig-sample.php): the address users open
  nuBuilder Next with, needed for complete links in e-mails, auto-login links and API addresses; what happens while it is empty
  (taken from the page request – can be wrong behind a proxy; "Forgot password" uses the globeadmin's last address).

## 0.8.211 – Back button in the style of Save / Clone / Delete
- Back buttons of the record pages (users, access levels, procedures, reports, SQL builder, permission items, API clients, e-mail
  templates, e-mail log) have the same light background and border as Save, Clone and Delete.

## 0.8.210 – update page: spinner on Check package and Install
- Update page: "Check package" and "Install" show a spinner ("Checking package…" / "Installing…") and are locked until the server
  answers – a second click or Enter does nothing. Install shows it after the confirmation dialog.
- Confirmation dialogs of send-once forms (data-nu-once) now also lock their button after OK (requestSubmit instead of submit).

## 0.8.209 – update: maintenance mode ends when the update is complete
- Update: maintenance mode ends by itself as soon as the update is complete. Before, the "finish" step after the update switched it
  off – when the update logged the globeadmin out (as 0.8.207 does once), that step was lost and maintenance mode stayed on until its
  15 minutes ran out ("Maintenance mode is on until …"). The database steps were not affected – they run on the next page view anyway.

## 0.8.208 – lists: column header without grey band
- Lists (users, access levels, forms, procedures, runtime browse …): the column header has no grey band any more – it has the card's
  background, lighter labels and only a line below. Rows, search, filters, buttons and the record navigator are unchanged.
- User list: the second grey line under the name (the user's "Name" field when it differs from first + last name) stays as before.

## 0.8.207 – security review: all findings fixed (S1–S26, B1–B10), new Admin tools → Security check
- All findings of the 0.8.206 security review are fixed (S1–S26, B1–B10). Points to check on the live server: TODO.md
  "0.8.207 security review" and Help → Security check.
- Changes you notice after the update:
  - The globeadmin is logged out once: the session is now bound to the globeadmin's name + password and to this installation.
  - New Admin tools → Security check with settings stored in the database (not in nuconfig.php; nuconfig-sample.php is unchanged).
    "Only the globeadmin grants admin rights" is on by default.
  - New root .htaccess plus deny-all .htaccess files in core/, pages/, lang/, install/, docs/ and dev/ (Apache 2.2 and 2.4).
    If the site answers 500 after the update, the server forbids a directive: delete the root .htaccess by SFTP.
  - The installer always needs the token or install.allow – except PHP's built-in server opened from the same computer.
  - Update packages are signed (Ed25519); the update page shows valid / unsigned and refuses a package with a wrong signature.
  - The install package nunext.zip has no CLAUDE.md, TODO.md, dev/ and .github/ any more; nunext-dev.zip has everything.
- Admin tools → Security check (globeadmin): HTTPS, base URL, secret key, weak globeadmin password, 2FA, debug mode, display_errors,
  PHP version, auto-login, old md5 passwords, admin-equivalent access levels, hash variables outside quotes, housekeeping,
  log retention, backup folder and library versions (TCPDF, PHPMailer, TinyMCE, phpMyAdmin, Tiny File Manager). "Files on the web"
  requests files that must never be served (README.md, core/*.php, install/*.sql, _backup/ …) and shows the Apache / nginx rules.
  Settings: only the globeadmin grants admin rights, do not save read-only / hidden fields, records only through the form's list,
  accept old md5 passwords, keep the log (days), ask for the password again after (minutes).
- Login: failed logins are counted in the database per name + IP, per name and per IP (15 minutes) – deleting the cookie no longer
  resets the lock. Old md5 passwords can be refused. The session id is strict, the cookie belongs to the nuBuilder Next folder
  and is "secure" on HTTPS (also behind a trusted proxy). A weak globeadmin password shows a notice after login.
- Password confirmation: update, nuconfig.php, settings, app cloner, API clients, vendor tools and impersonation ask for the
  password again when the last login or confirmation is older than the set minutes (default 15).
- Rights: users with rights on users or access levels cannot change admin-equivalent users, their own access level or its rights,
  or grant rights on the admin forms (also through the REST API). Admin forms are marked with a shield in the access level form.
  Runtime forms on the system tables (users, access levels, forms, procedures, selects, setup) save and delete for the
  globeadmin only.
- SQL builder and ad-hoc queries: run only a single SELECT / WITH inside a read-only transaction with a time limit; the preview
  needs the right to change SQL builder queries; error details only for the globeadmin; demo users cannot read system tables.
- E-mail templates: the preview needs rights on the template's form, the test mail the right to change templates (max. 10 per hour).
  "Forgot password" builds links from $nuConfigBaseURL (or the address the globeadmin used last) and allows 10 requests per IP
  per hour.
- Auto-login links: choose a validity (1, 7, 30, 90 days or unlimited) in the user form, "Revoke links" makes all existing links
  invalid; a link opened while another user is logged in asks first.
- Secrets: passwords, tokens and secret fields are masked in the log, in e-mail template previews and for demo users; plain TOTP
  secrets can be encrypted from Admin tools → nuconfig.php.
- Hash variables in SQL are escaped the right way for NO_BACKSLASH_ESCAPES and SQL Server. The compatibility check lists hash
  variables outside quotes in SQL and in SQL inside PHP code.
- Optional (Security check settings): do not save read-only and hidden fields sent by the browser; open, save and delete only
  records that the form's list shows.
- Housekeeping: expired tokens, sessions, API tokens, rate-limit rows, old log rows and temp files are cleaned up – by cron.php
  (*/15 * * * * php …/nunext/cron.php, as the web server's user) or, without cron, now and then on a page view.
- More: security headers (COOP, Permissions-Policy, HSTS on HTTPS), client IP from the last X-Forwarded-For entry behind a trusted
  proxy, the language switch does not write while impersonating, report errors without details for users, database names checked
  in the installer, backup / install / temp folders protected, size limits for form properties, backup downloads logged.
- Development: classes are loaded on demand (autoload); NuApiClient, NuApiPlayground and NuReportEngine are in their own files;
  every PHP file in core/, pages/ and lang/ ends at once when opened directly. dev/release.py runs php -l, the language check,
  unit tests, PHPStan and ESLint, signs the manifest and builds nunext.zip + nunext-dev.zip. New: dev/tests (unit + browser
  smoke test), dev/phpstan.neon, dev/eslint.config.mjs, .github/workflows/ci.yml, .gitignore.
- Help: new chapter "Security check"; auto-login, SQL builder, e-mail templates, installer, rights, compatibility check and
  update chapters updated.

## 0.8.206 – nuconfig.php readable for FTP / SFTP (0644)
- nuconfig.php is now written readable for every account on the server (0644, before 0640) – by the installer and by Admin tools →
  nuconfig.php. PHP writes it as the web server's user (e.g. www-data); with 0640 an FTP / SFTP user could not read or download
  it. It stays read only for FTP: change it with Admin tools → nuconfig.php, or download, edit and upload a copy.
  An existing nuconfig.php gets 0644 the next time it is saved with Admin tools → nuconfig.php.
- The installer keeps copying nuconfig-sample.php (it stays in the folder – it is part of the package and the update check).
  Help chapter "Installer" updated.

## 0.8.205 – start page: no "Updated to …" notice after an update
- Start page (globeadmin): the notice "Updated to nuBuilder Next … (from …, … versions). See what's new." after an update is gone.
  The change history stays on the update page (Admin tools → Update → Change history).
- Removed: NuUpdate::whatsNew() and the texts upd_whatsnew_notice / upd_whatsnew_show (all languages). The stored setting
  `whatsnew_seen` in zzzzsys_nunext_setting is no longer used (harmless, can stay). Help chapter "Start page" updated.

## 0.8.204 – installer: readable setup token, install.allow always accepted
- Installer, setup token: `_install/setup-token.txt` is now written readable for every account on the server (0644, before 0600).
  PHP writes it as the web server's user (e.g. www-data); with 0600 an FTP / SFTP user could not download it ("permission denied").
  A token file left by an older version is repaired on the next visit of the installer. The folder `_install/` is created with 0755.
  Web access stays blocked by `_install/.htaccess` (Apache) as before.
- Installer, `install.allow`: an empty file `install.allow` in the nuBuilder Next folder (created by FTP / SFTP / file manager) is now
  always accepted as proof of access – click Start without a token. Before, it only counted when the token file could not be
  written. The start page shows this option below the token field; the token field is no longer required.
- An empty token field shows "Enter the token or create the file install.allow." and does not count as a wrong try (10 wrong tokens
  still lock the installer for 15 minutes).
- New texts in all languages: ins_allow_alt, ins_err_token_empty. Help chapter "Installer" updated.

## 0.8.203 – Bootstrap 5.3.8 in the package
- Package: Bootstrap 5.3.8 is included again under assets/vendor/bootstrap-5.3.8/ – css/bootstrap.min.css, css/bootstrap.rtl.min.css
  (Arabic), js/bootstrap.bundle.min.js and LICENSE. No .map files (only the browser's developer tools ask for them). Bootstrap Icons
  (assets/vendor/bootstrap-icons-1.13.2/) are still not in the package – keep the folder you have.

## 0.8.202 – notes for development (CLAUDE.md, release and language tools)
- Notes for development – to continue in another session (or with another developer / a new Claude session):
  - **CLAUDE.md** (read automatically by Claude Code): the owner's standing rules (changelog, version, eleven languages, docs, TODO,
    nothing new in nuconfig-sample.php, nuBuilder compatibility, (i) tooltips), architecture, coding and UI conventions (CSP,
    both databases, rights, log, demo mode, buttons, tabs, tooltips, confirm / guard / send-once forms), how to build a test
    installation (MariaDB, PHP server, nuBuilder clone for TCPDF, Playwright) and the gotchas found while testing.
  - **dev/release.py**: one command for a release – README title and changelog section, NU_VERSION, manifest (file hashes and
    the change history entry), ../nunext.zip.
  - **dev/check_lang.php**: compares the eleven language files with en.php (missing keys, extra keys, different %s / %d).
    The folder dev/ is blocked for the web (.htaccess) and not used by the app.
- README: "Structure" brought up to date (all core parts, eleven languages, install, dev) and a new section "Development".

## 0.8.201 – user form: welcome e-mail hint behind an (i) icon
- User form, "Send welcome e-mail": the explanation ("After saving: login name and a personal link to set the password (valid 72
  hours, once). For a new user the password can then stay empty.") is no longer printed below the switch but shown as tooltip of an
  (i) icon right of the label (hover, or keyboard focus); clicking the icon does not toggle the switch. Screen readers still read
  the text with the switch. No new texts.

## 0.8.200 – user form: "Act as user" as the icon before the name
- User form (globeadmin): **Act as user** is no longer a button after Delete but the icon in front of the user name (person with a
  gear, replacing the plain person icon). A click opens the same menu (view only / full access); tooltip "Act as user". Other users,
  new users and the globeadmin's own record keep the person icon. The title bar gets one button less (phones: Back, Save, Clone,
  Delete fit in one row). Log → Sessions keeps its "Act as user" button.
- For developers: NuImpersonate::button() takes an optional $iconOnly.

## 0.8.199 – Save, Clone, Delete and tabs in nuBuilder style
- **Save / Clone / Delete** of records (users, access levels, permission items, procedures, reports, SQL builder queries, files,
  formats, prompts, e-mail templates, translations, settings, nuconfig.php, API clients, password, start page, form builder,
  format and report designer, and nuBuilder forms): one quiet style as in nuBuilder – light background, thin border, dark text with
  a Bootstrap icon (Save: floppy disk instead of the check mark, Clone: copy, Delete: trash). Before, Save was a blue button and
  Delete red-outlined. Save alone changes while there are unsaved changes: red text and icon on a slightly red background with a
  reddish border (dark mode: light red on dark red) – instead of a solid red button.
- Every Save button now turns red when its form has changes (before only forms, users / access levels and the e-mail settings):
  a general rule in assets/js/nuapp.js (.nuBtnSave gets .nuSaveEdited on the first change of its form; changes made by scripts
  while the page loads don't count). Settings and the report designer use the same class instead of switching to btn-danger.
- **Tabs** in nuBuilder style everywhere (forms, E-mail, Log / Debug / Sessions, procedures, reports, start page tabs …): each tab a
  small box with rounded top corners and a thin border on a grey base line; the active tab has a blue top line, bold dark text and
  a slightly darker background (before: underline tabs). Dark mode with matching colors. Vertical form tabs (nuSetVerticalTabs) keep
  their side bar on wider screens and become tab boxes on phones.
- Phones: Save / Clone / Delete still show only their icon (since 0.8.174).
- For developers: classes nuBtnAct (the style), nuBtnSave, nuBtnDel; tab colors as CSS variables --nu-tab-* (assets/css/nuapp.css).

## 0.8.198 – App cloner and database backups on SQL Server
- **App cloner** works with **SQL Server** too (source and target SQL Server; MySQL / MariaDB as before). The structure is read from
  SQL Server's catalog (sys.tables, sys.columns, sys.indexes, sys.sql_modules …): columns with their types, IDENTITY (seed /
  increment), defaults (named constraints), computed columns (PERSISTED), collation where it differs from the database, primary key,
  unique and check constraints, indexes with INCLUDE columns, filters and DESC (XML / spatial / columnstore indexes are reported and
  left out). Views, functions (scalar, inline, table-valued), procedures and DML triggers from their definition – functions before
  views, in creation order; encrypted or unreadable ones are reported. Foreign keys between the copied tables are added after the
  data. Data in batches within SQL Server's limits (1000 rows per INSERT, 2100 parameters), SET IDENTITY_INSERT, binary data as 0x…,
  text as N'…' (Unicode), SET DATEFORMAT ymd. Target: same or other server (port 1433, TrustServerCertificate from nuconfig.php),
  "create database" with the collation, modes stop / add (existing tables left as they are) / empty first.
- **Download SQL** on SQL Server: a T-SQL script with GO between batches (SSMS or sqlcmd); it drops the copied tables' foreign keys
  and tables first, so it can be run again on the same database.
- Page on SQL Server: collation instead of character set, no INSERT IGNORE / REPLACE, "Events" greyed out (SQL Server has none), a
  short hint below the buttons.
- **Backups with the database** (Update page) now also work on SQL Server – same code; size estimate from sys.allocation_units.
- Not tested against a real SQL Server (none was available) – the SQL was checked with simulated catalog data and a T-SQL parser;
  TODO.md has a checklist. MySQL / MariaDB: unchanged (clone and export re-tested).
- Docs (App cloner, Updating), all eleven languages.

## 0.8.197 – backups with the database (SQL), optional
- Update page, card Backups: **Back up now** moved into the card, with **Database**: *none* (default) / *nuBuilder Next tables* /
  *whole database* (size estimates shown) and **without logs** (default on: zzzzsys_debug, the e-mail log, nuBuilder Next's log and
  form history are created empty). The SQL is written by the App cloner's export code (tables, views in dependency order, data in
  batches, binary as hex, functions / procedures / triggers / events without DEFINER, no sessions and one-time tokens) – one code for
  both (core/nusqldump.php uses core/nuappcloner.php) – gzip-compressed into the backup as db/database.sql.gz. MySQL / MariaDB only;
  with MSSQL / SQLite the choice is greyed out.
- Backup list: badge **SQL <size>** (tooltip: what, tables, rows); the download button offers **Whole backup (.zip)** or **SQL only
  (.sql.gz)** (for phpMyAdmin; logged). The header shows the number and total size of the backups.
- Incomplete dumps are recognised: every dump ends with a marker line that is checked after writing – missing marker or an error →
  red badge "SQL incomplete" and a message after "Back up now". If the server stops the script (time limit), no backup is saved, the
  half-written files are removed and the next view of the update page reports it once (with a hint when the database was included).
- Before an update: **Back up the whole database too (≈ size)** next to Install, ticked when the database is smaller than 50 MB.
- **Keep SQL dumps in the newest N backups** (default 5, 0 = all; setting backup_keep_sql in zzzzsys_nunext_setting): older backups
  lose their dump automatically (badge "SQL removed"), their program files stay – they can still be rolled back.
- Backups are sorted by their real time (before: as text, wrong with different time zones). The lock against two backups at once now
  covers every backup (also before an update and before a rollback).
- App cloner: unchanged for you; for developers new options skip_rows and title.
- Docs (Updating → Database in the backup), TODO.md, all eleven languages. New file: core/nusqldump.php.

## 0.8.196 – "Back up now": no double backups
- Update page, **Back up now**: a double click (or Enter pressed twice) made two backups in a row. Now:
  - the button is disabled after the first click and shows "Creating backup…" with a spinner until the page reloads;
  - the server accepts each page view's form only once (one-time token in the session) – a second request with the same form is
    refused with "The backup was already made – the button was clicked more than once." (also without JavaScript, or when the
    browser resends the form);
  - a lock (_backup/.backup.lock) makes sure two backups never run at the same time (two tabs, two globeadmins): "A backup is being
    created right now – please wait until it is finished."
- For developers: form[data-nu-once] sends a form only once; data-nu-busy on its button sets the text shown while it is sent
  (assets/js/nuapp.js; reset when the page comes back from the browser's back/forward cache). The server still has to check.
- All eleven languages.

## 0.8.195 – Debug: hint behind an (i) icon
- Debug page: "Messages from nuDebug() in PHP code, newest first." is no longer printed below the title but shown as tooltip of an
  (i) icon right of "Debug" (hover, or keyboard focus). No new texts.

## 0.8.194 – e-mail log: delete single entries
- E-mail → E-mail log: every row has a delete button (trash icon at the end) and the detail of an entry a **Delete** button. After
  a confirmation the entry is removed; the list stays on the same page with its search and filters. Clicking the button does not open
  the row. Shown only with the delete right of nuBuilder's form nuemaillog (as "Delete entries older than … days"). Each deletion is
  logged ("E-mail log entry deleted", with the subject). All eleven languages.

## 0.8.193 – test mail: hint behind an (i) icon
- E-mail → Test mail: "Sends a mail with the active configuration and shows the SMTP dialogue (passwords are hidden). The mail is
  written to the e-mail log." is no longer printed in the empty right column but shown as tooltip of an (i) icon left of the
  "Send test mail" button (hover, or keyboard focus). The right column now only shows the result after sending. No new texts.

## 0.8.192 – e-mail settings: SSL hint behind an (i) icon
- E-mail → Settings, "Use SSL": the explanation (encryption follows the port: 465 = SSL/TLS, 587 / 25 = STARTTLS, "Use SSL" only for
  other ports) is no longer printed below the switch but shown as tooltip of an (i) icon right of the label (hover, or keyboard
  focus). The icon sits outside the label, so clicking it does not toggle the switch. No new texts.

## 0.8.191 – e-mail: PHPMailer folder behind an (i) icon
- E-mail → Settings, card Active configuration: the PHPMailer folder (or, when PHPMailer is missing, the places searched) is no longer
  printed below the version but shown as tooltip of an (i) icon right of "PHPMailer" (hover, or keyboard focus); the row is now one
  line like the others. Long paths wrap inside the tooltip (wider tooltip, class nuTipWide in assets/css/nuapp.css). No new texts.

## 0.8.190 – e-mail settings: copy / paste as JSON (without password)
- E-mail → Settings: buttons **Copy settings** and **Paste settings** next to Save. Copy puts the settings shown in the form (server,
  port, user name, sender address and name, authentication, SSL) as JSON on the clipboard – never the password. Paste fills the fields
  from that JSON (also nuBuilder's column names set_smtp_host …); a password in it is ignored, the stored password stays. Nothing is
  saved until you click Save. Without clipboard access (http without TLS, permission refused) copy uses a selection and paste opens
  a dialog with a text field. A message next to the buttons says what happened. Paste needs the save right; copy only viewing.
- The Save button of this form now turns red on unsaved changes, as on record pages.
- All eleven languages. New file: assets/js/nuemail.js.

## 0.8.189 – update page: change history 10 per page
- Update page, card Change history: shows 10 versions per page with the same list footer as the backups (total, first / previous /
  page x of y – click to type a page number – / next / last); the links jump back to the card. The newest five on the first page are
  open. The search now runs on the server when you press Enter (version, title and text across all versions, every hit open, paged
  too); clearing the field (×) shows all versions again.
- Both lists page independently (?pg= for the backups, ?hpg= and ?hq= for the history) and keep each other's page.
- For developers: nu_list_footer() takes an optional page parameter name and anchor (two lists on one page). No new texts.

## 0.8.188 – update page: backups 10 per page
- Admin tools → Update nuBuilder Next, card Backups: shows the newest 10 backups; with more, the list footer known from the other
  lists (total, first / previous / page x of y – click to type a page number – / next / last) pages through the rest
  (?p=update&pg=2). After deleting a backup the list stays on the same page. No new texts.

## 0.8.187 – documentation brought up to date
- Help (Documentation), checked against the changes since 0.8.172:
- Run objects: "Reports are not supported yet" removed; type Report and method button / iframe described (iframe with a form,
  a procedure's output or a report).
- Access levels: "Use two-factor authentication" with its (i) hint, status and "Switch on"; report rights (count on the form, set on
  each report); deleting / cloning includes the report rights.
- Editing: on phones Save, Clone and Delete show only their icon.
- Object menu: submenus unfold below their row on narrow screens.
- Start page of the globeadmin: the one-time "What's new" notice after an update.

## 0.8.186 – change history on the update page, "What's new"
- Update page (Admin tools → Update nuBuilder Next): new card "Change history" with every version of the installed package,
  newest first (from nunext-manifest.json). The installed version has a green badge, the last five are open, the others open on click;
  a search field filters by version, title and text, "Open all" / "Close all". Long entries are shown as flowing text with their
  bullet lines and headings.
- User menu (globeadmin): "nuBuilder Next 0.8.x · What's new" opens the change history.
- Start page (globeadmin): after an update – through the update page or by copying the files – a notice "Updated to nuBuilder Next
  0.8.x (from 0.8.y, n versions)" with a button to the change history, shown once. A new installation only remembers its version
  (setting whatsnew_seen in zzzzsys_nunext_setting). All texts in the eleven languages.
- Package: a stray file nothing-0.0.3-py2.py3-none-any.whl that was in the 0.8.185 zip is gone (delete it if you unpacked that zip).

## 0.8.185 – access level: 2FA hint behind an (i) icon
- Access level form, "Use two-factor authentication": the explanation is no longer printed below the switch but shown as tooltip of
  an (i) icon right of the label (hover, or keyboard focus). Text shortened: "Users of this access level must confirm their login with
  a second factor – an authenticator app or a code by e-mail" (without "as in nuBuilder"), in all eleven languages.
- For developers: elements with data-bs-toggle="tooltip" get a Bootstrap tooltip on every page (assets/js/nuapp.js); class nuInfoTip
  for such (i) icons (assets/css/nuapp.css).

## 0.8.184 – own grab cursor (light / dark)
- Things that are dragged show an own hand cursor instead of the browser's: black in light mode, white with a dark outline in dark
  mode; while dragging the closed hand. Used for the field list of the report designer and the tiles when customizing the start page.
  CSS variables --nu-cursor-grab / --nu-cursor-grabbing and the class nuGrab (assets/css/nuapp.css, SVG as data URL – no script,
  works with the strict CSP); the browser's grab / grabbing cursor is the fallback.
- Report designer, read only: the field list shows the normal arrow (nothing can be dragged there).

## 0.8.183 – reports: PDF runner, modern report designer, SQL builder
- **Reports** (nuBuilder's zzzzsys_report, same format – a report works in nuBuilder and in nuBuilder Next): Forms → Tools → Reports
  (?p=reports, rights of nuBuilder's form nubuildreport) and a new start page tile. List with search, group, data source, launch form,
  access count, designer and PDF buttons; record page with code, description, group, data source (procedure filling #TABLE_ID#,
  SQL builder query or table / view), launch form, access levels (zzzzsys_access_report), usage, history; clone, delete (refused
  while run objects use it).
- **PDF runner**: a port of nuBuilder's core/nurunpdf.php with the same layout rules – sections cut over pages, growing fields
  (min. / max. lines), page header and footer on every page, sort groups with headers / footers, SUM() / AVERAGE() per group,
  conditional formatting (#B#rrggbb| / #F#rrggbb|), #page# / #pages# / #code# / #description# / date parts and hash variables in
  labels, images (column, Image:<file code> incl. SVG, URL), KEEP EXACT HEIGHT boxes, "Use HTML". Criteria as in nuBuilder: every hash
  variable that is not a column (e.g. the launch form's fields) is added to the rows. Sorting and sums happen in PHP, so reports also
  run on MSSQL. TCPDF comes from nuBuilder (<nuBuilder>/third_party/tcpdf, <nuBuilder Next>/third_party/tcpdf or $nuConfigTCPDFPath);
  without it the pages say so. No "Powered by TCPDF" link.
- **Running**: run objects of type Report (button: new tab; iframe: launch form or PDF), ?p=report&c=<code> (launch form first, with a
  "Run report" button), and nuRunReport(code[, iframe]), nuRunReportSave(code, tag, callback, fileName) (temp folder + pdf_temp, as
  nuBuilder), new: nuPreviewReport(code) (PDF in a dialog) and nuEmailReportPDF(code, to, subject, body, fileName, callback). Each
  run is logged. The form builder now offers type Report with a report list, and method iframe for procedures and reports too.
- **Report designer** (?p=reportdesigner&id=…): page with rulers and grid, bands in print order with drag handles for their height,
  fields of the data source and launch form, page / system texts and images to drag in; field, text, box, line, image; move (also into
  another band), resize, multi-select (Shift-click, frame), align / same size / distribute, layers, copy / paste / duplicate, keyboard
  (arrows, Del, Ctrl+Z / Y / C / V / D / S), undo / redo, zoom (fits the page on first open); properties in mm and points with
  summary (SUM / AVERAGE), format, font, colors, border, lines; band height / page break / color; report tab with paper, orientation,
  HTML and up to five sort groups (add, order, direction, remove); PDF preview of the unsaved layout; help. Saves nuBuilder's JSON.
- **SQL builder** (?p=sqlbuilder, nuBuilder's zzzzsys_select / zzzzsys_select_clause, rights of form nuselect): tables as boxes
  (click or drag in, alias, all columns or single ones), joins by dragging a column onto another table's column (click: JOIN ↔ LEFT
  JOIN), clauses WHERE / GROUP BY / HAVING / ORDER BY, SQL written like nuBuilder's builder or edited by hand, run preview (first
  50 rows, SELECT only). Stored in nuBuilder's JSON, so nuBuilder opens it too.
- Access levels show the number of report rights; deleting / cloning an access level handles them. Procedures list the reports that
  print from them (and cannot be deleted while they do).
- Database: the four tables are created when missing (update step 0002, install scripts for MySQL and MSSQL).
- Sample application (version 11): reports "customers by country" (table) and "orders by customer" (SQL builder query), tiles on the
  start page, a run object in All objects, rights for all sample access levels.
- Demo mode: designer preview and field list, SQL builder preview work (read only).
- All eleven languages. New files: core/nureport.php, core/nusqlselect.php, core/nutcpdf.php, pages/nureports.php, nureport.php,
  nureportpdf.php, nureportdesigner.php, nusqlbuilder.php, assets/js/nureportdesigner.js, nusqlbuilder.js, nureports.js,
  assets/css/nureportdesigner.css, nusqlbuilder.css.

## 0.8.182 – ApexCharts ($nuConfigIncludeApexCharts) as in nuBuilder
- nuBuilder ships ApexCharts and loads it on every page when $nuConfigIncludeApexCharts is true (off by default); forms then use it in
  their own code (new ApexCharts(element, options).render() – nuBuilder's nuChart and chart objects stay Google Charts).
  nuBuilder Next now does the same: ApexCharts 4.4.0 (MIT, the same file as nuBuilder's, with its locales) is bundled in
  assets/vendor/apexcharts-4.4.0/ and loaded in the head of form pages when $nuConfigIncludeApexCharts is on – so scripts in HTML
  objects can use it too. The setting is read from nuconfig.php or, with $nuConfigSettingsFromDB, from nuBuilder's settings table
  (marked as used on the Settings page).
- A form whose code uses ApexCharts (form JavaScript, Before Edit PHP, HTML objects) while the setting is off shows the globeadmin a
  hint with a **Switch on** button (sets it in nuconfig.php after a confirmation, backup, log "ApexCharts switched on", back to the
  same record) – or a link to Settings when the settings table is used. All eleven languages.
- New vendor files (included in this zip): assets/vendor/apexcharts-4.4.0/ (apexcharts.min.js, LICENSE, locales/*.json).
- For developers: NuConfigFile::enableButton() takes an optional return query (form id and record), NU_APEXCHARTS (core/nuapp.php).

## 0.8.181 – TODO.md: outdated point removed
- Removed "Left out on purpose: nuChart, nuGetPHP" – both exist: nuChart since 0.8.90 (Google Charts, as in nuBuilder), nuGetPHP in
  JavaScript (opens the procedure in nuBuilder Next's procedure editor) and in PHP (returns the procedure record).

## 0.8.180 – nuAutoNumber: last number in the builder, sample records numbered
- The TODO point "nuAutoNumber is not filled yet" was out of date: new records and subform rows get the next number on save
  (sob_input_count + 1, prefix kept: INV7 → INV8, safe against parallel saves – the same result as nuBuilder's nuUpdateCounter).
  Checked again on sample_all. What was missing around it:
- Builder: input type nuAutoNumber shows the field **Last number** (sob_input_count) to set or correct the counter.
- New records show the placeholder "assigned on save" in the empty, read-only field.
- Sample application: the two sample_all records have the numbers 1001 and 1002 (counter at 1002), so the field is no longer empty.
  Applies to newly installed samples. All eleven languages.

## 0.8.179 – display procedures, procedures in iframes, English as default translation language
- Display objects with a **Display procedure** (nuBuilder's sob_display_procedure): the procedure's output (echo) is the value, as in
  nuBuilder; it takes precedence over Display SQL. It gets the form's hash variables (#RECORD_ID#, field values …) and #OBJECT_ID#,
  runs on load and again with nuRefreshDisplayObject / nuSubformRefreshDisplayObject (current values). Like nuBuilder without an
  access check (the procedure belongs to the form); demo mode still blocks writes. Errors: the globeadmin sees "⚠ message".
  The builder offers the field (Type settings of a display object, list of procedures; a code stored by nuBuilder stays selectable).
- Run objects with method **iframe** and a procedure show the procedure's output in the iframe (nuBuilder: nurunphp.php), run
  when the form opens, with the form's hash variables; access rights as for a run button, errors appear inside the iframe.
- Procedures that run while a form is rendered no longer mix their errors, JavaScript or properties into the form's own result
  (NuPhp::isolated()).
- Translations (zzzzsys_translate): when sus_language (users) / set_language (globeadmin) is empty, the reader's language is now
  **English** (no translation), as in nuBuilder – the nuBuilder Next menu language no longer decides.
- Three TODO.md points done. All eleven languages.

## 0.8.178 – nuconfig.php editor: Save checks first, error line marked
- Admin tools → nuconfig.php: Save now checks the text first in the background (the same checks as before: valid PHP, runs without
  error or output, $nuConfigDBName, database connection). With an error nothing is sent for saving: the message appears above the
  editor, the line PHP names is marked red and scrolled into view (the mark goes away with the next edit). Only a text that passes is
  saved. The server still checks again when saving (also without JavaScript).

## 0.8.177 – developer mode: TODO.md under Admin tools
- With nuBuilder's developer mode on ($nuConfigDevMode = true in nuconfig.php, globeadmin) Admin tools shows a card **To do**
  (?p=todo): TODO.md as a page – headings, open / done checkboxes (read only), nested points, code – with the number of open
  points. Without developer mode the card is hidden and the page answers 404; demo users never see it.
  nuconfig-sample.php is unchanged (it already lists $nuConfigDevMode as a comment). New file: pages/nutodo.php.

## 0.8.176 – access level: 2FA hint corrected, status and "Switch on"
- Access level form, "Use two-factor authentication": the hint said nuBuilder Next does not ask for 2FA yet – wrong, it does (since
  0.3: authenticator app or e-mail code, remembered devices). It needs $nuConfig2FAUser = true as in nuBuilder; the form now shows
  whether it is on. While it is off, the globeadmin gets a button **Switch on** (sets it in nuconfig.php after a confirmation – checks,
  backup, log "Two-factor login for users switched on" – and returns to the same access level), or a link to Settings when
  $nuConfigSettingsFromDB takes the value from the settings table. All eleven languages.
- For developers: NuConfigFile::enableForm() – a switch-on form whose button sits inside another form (<button form="…">).

## 0.8.175 – object menu: submenus stay on screen on phones
- Globeadmin object menu (click on a label of an edit form): on narrow screens the submenus (Actions, Move to tab, Access, Align,
  Validation) opened beside the menu and ended up off screen. When there is no room on either side, a submenu now unfolds below its
  row inside the menu (tap to open / close, chevron turns down); the menu scrolls if it gets taller than the window. Wider screens
  keep the submenus beside the menu.

## 0.8.174 – phones: Save, Clone, Delete as icons
- On phones (below 576 px) the Save, Clone and Delete buttons of edit pages (users, access levels, permission items, procedures,
  files, formats …) and of forms show only their icon; Save shows a floppy disk there instead of the check mark. The text stays for
  screen readers and appears as tooltip (title). Back and the other buttons keep their text; desktop and tablets are unchanged.
  CSS in assets/css/nuapp.css (.nuTitleBar buttons with data-nu-save / bi-copy / bi-trash, #nuSaveButton, #nuCloneButton, #nuDeleteButton).

## 0.8.173 – new table: wider Label and Type columns on phones
- Forms → Add → New table, column grid: on narrow screens Label and Type were squeezed to a few characters. They now keep a
  minimum width (Label 8.5rem, Type 10.5rem – long type names such as "Record ID (lookup)" are readable); the grid scrolls
  sideways instead.

## 0.8.172 – documentation brought up to date
- Help (Documentation): user form – Full name first, Code after Team, "Valid until" (was "Expires on"); Act as user is the last
  button after Delete; the Table select of a new form can be searched. (The other changes of 0.8.156–0.8.171 were documented
  with them: tile layout menu and Wide list, nuconfig.php editor, settings / API / secret key buttons, time zone, languages.)

## 0.8.171 – Dutch, Polish and Arabic (right to left)
- Three new interface languages: Nederlands, Polski, العربية (lang/nl.php, pl.php, ar.php – all 2,216 texts, placeholders checked
  against English). Language menu (top bar, login, installer) lists all eleven; the user form's Language select stores nuBuilder's
  names Dutch, Polish, Arabic in sus_language, so nuBuilder's zzzzsys_translate translations match. Browser languages nl / pl / ar are
  recognised (Accept-Language). Code editor toolbar and search dialog translated too; e-mails go out in the user's language.
- Arabic is shown right to left: html dir="rtl" and Bootstrap's RTL stylesheet (assets/vendor/bootstrap-5.3.8/css/bootstrap.rtl.min.css –
  new vendor file, included in this zip). nuBuilder Next's own CSS now uses logical properties (inline-start / -end), so spacing and
  positions flip by themselves; arrows point the reading way; code editors and code stay left to right. E-mails in Arabic are RTL too.
  Numbers and dates use Western digits (locale ar-u-nu-latn). nuBuilder forms with absolute (pixel) positions keep their layout.
- For developers: NU_LANGS_RTL and nu_lang_rtl() (core/nuapp.php).

## 0.8.170 – "Generate key" for $nuConfigSecretKey
- API clients: the notice "$nuConfigSecretKey is empty …" now has a button **Generate key**. It opens a dialog with a random key
  (32 bytes = 64 hex characters, made in the browser with crypto.getRandomValues; New key / Copy; editable) and lists what changes:
  secrets of existing API clients must be rotated (shown with their number), older auto-login links stop working, 2FA secrets
  are encrypted from now on. *Save to nuconfig.php* writes it like the nuconfig.php editor (checks, backup, log "Secret key set" –
  only the length, never the key).
- Only while the key is empty (server-side check): replacing a key would make encrypted 2FA secrets unreadable. Format: 32–128
  characters A–Z a–z 0–9 _ -.

## 0.8.169 – "Switch the API on" button
- API clients and API playground: the notice "The REST API is switched off …" now has a button **Switch the API on**. After a
  confirmation it sets `$nuConfigApi = true;` in nuconfig.php and returns to the same page. Saved like the nuconfig.php editor
  (checks, backup, log "REST API switched on"); not writable → a note instead of the button.
- Generic: NuConfigFile::enableButton() / SWITCHES – a variable must be listed there to be switched on this way.

## 0.8.168 – new form: Table select with search
- Forms → Add (new form), existing table: the *Table* select is now searchable (Tom Select – bundled, Select2-like): type part of
  a table name to filter the list. Choosing a table loads its columns and primary keys as before. Without JavaScript or the library
  the plain select stays.

## 0.8.167 – user edit form: Code after Team
- User edit form: *Code* moved from next to Full name to after Team (row Code · Additional 1 · Additional 2); Full name now uses
  the full width of its row.

## 0.8.166 – user edit form: Full name first
- User edit form: *Full name* is now the first field (with Code next to it), First name / Last name below it. New users start
  in Full name, which fills First / Last name as before.

## 0.8.165 – new nuBuilder Next logo
- The new logo (colour circle + "nuBuilder NEXT") replaces the "nu" square and the text "nuBuilder Next": in the top bar, on the
  login page, on the other sign-in pages (forgot / reset password, 2FA – the ones without an own icon) and in the installer.
- Two images with transparent background: assets/img/nunext-logo.png (dark text) and nunext-logo-dark.png (light text) – the dark
  theme shows the second one. nu_brand_logo() in core/nulayout.php draws it ('lg' = sign-in pages).

## 0.8.164 – user edit form: "Act as user" after Delete
- User edit form: the *Act as user* button now comes last in the button row, after Delete (it was between Reset 2FA and Clone).

## 0.8.163 – time zone: nuBuilder's Setup as fallback, warning on Admin tools
- Times showed the server's zone (e.g. a backup at 15:00 instead of 21:00) when nuconfig.php has no `$nuConfigTimezone` – it is
  written only by nuBuilder Next's installer, nuBuilder's own nuconfig.php does not have it. The time zone is now taken from:
  1. `$nuConfigTimezone` (nuconfig.php, or the settings table with $nuConfigSettingsFromDB), 2. nuBuilder's **Setup → Time zone**
  (zzzzsys_setup / zzzzsys_timezone – what nuBuilder uses; read once per session), 3. the server's default.
- Admin tools: a warning when the server's default is used, with a button to the nuconfig.php editor.
- Times already stored keep their value: backups carry their UTC offset and show correctly now; log entries and audit columns
  written before stay in the server's time.

## 0.8.162 – settings: "Use these settings" sets $nuConfigSettingsFromDB
- Admin tools → Settings: the notice "These settings are not used …" now has a button **Use these settings**. After a confirmation it
  sets `$nuConfigSettingsFromDB = true;` in nuconfig.php (the existing line is changed, its comment kept; without one the line is
  added) and reloads the page. Saved like the nuconfig.php editor: checks, backup, log ("Settings table switched on").
  If nuconfig.php is not writable, the notice says so instead of showing the button.

## 0.8.161 – nuconfig.php editor: tool buttons
- Admin tools → Configuration file (nuconfig.php): the editor now has the code tool buttons of the procedure editor – undo / redo,
  search, replace, toggle comment, show spaces and tabs, Format (Prettier, PHP; Undo reverts it) and full screen (F11, Esc) –
  without the hash variable (#) button. Ctrl+S still saves, also in full screen.

## 0.8.160 – edit nuconfig.php in the browser
- Admin tools → **Configuration file (nuconfig.php)** (`?p=configfile`, globeadmin; also in the ▾ of the Admin tools tile): edits
  nuconfig.php in a code editor (CodeMirror, PHP). Save writes only if the text is valid PHP, starts with <?php, runs without an error
  or output, sets $nuConfigDBName and connects to the database with its settings; *Check* runs the same tests without saving.
- Before writing, the current file is copied to the backup folder as `nuconfig-<YYYYmmdd-His>.php` (newest 10 kept; .php so a
  misconfigured server runs it instead of showing the passwords). *Backups* loads one into the editor, Save restores it.
- Refused if the file changed since the page was opened; written through a temporary file + rename, OPcache invalidated.
  Logged as "nuconfig.php changed" (backup name and size only). Not available in demo mode (the file holds the passwords).
- New: core/nuconfigfile.php, pages/nuconfigfile.php, assets/js/nuconfigfile.js; texts in all eight languages.

## 0.8.159 – start page: "Wide list" tile layout
- New tile layout *Wide list*: the list over the full page width, as before 0.8.158. *List* stays at most 550 px wide.
  Offered in the ▾ menu next to Customize and in Customize → Tiles (all eight languages).

## 0.8.158 – start page: list layout no wider than 550 px
- Globeadmin start page, tiles as *List*: the list is at most 550 px wide (left-aligned) instead of the full page width, so
  the + / ▾ buttons stay next to the text. Narrower screens still use the full width. Large and compact tiles are unchanged.

## 0.8.157 – start page: Prompt generator tile text
- The description of the start page tile *Prompt generator* is now "Generate AI Prompts, Ready to Copy"
  (was "AI prompts with your tables and nuBuilder context – to copy"); the other seven languages say the same.

## 0.8.156 – start page: tile layout from the ▾ next to Customize
- Globeadmin start page: Customize now has a ▾ on its right. It opens a menu "Tiles" with Large with description, Compact and
  List (the current one ticked); a click saves the layout right away and reloads the page – no need to go through Customize.
  Saved like Customize (zzzzsys_nunext_setting, log entry "Start page changed"); in demo mode it shows the demo message.

## 0.8.155 – Ctrl+click on list rows: new tab in front
- Ctrl+click (Mac: Cmd+click) – or Ctrl+Enter – on a record in a list now opens it in a new tab that becomes active: form lists and
  nuBuilder Next's lists (users, access levels, procedures …). Same for run buttons set to "New browser tab". Middle-click still
  opens a background tab. nuOpenTabFront(url) (assets/js/nuapp.js) is the shared helper.

## 0.8.154 – start page Ctrl+click: second attempt
- 0.8.153 did not help: Chrome and Firefox 130+ also open window.open() in the background while the Ctrl+click event is running.
  The tab is now opened right after the click (setTimeout) – no current event with Ctrl any more, the click still allows the pop-up.
  If a pop-up blocker refuses it, the page opens in the current tab.

## 0.8.153 – start page: Ctrl+click opens the tile in a new, active tab
- Ctrl+click (Mac: Cmd+click) on a start page tile, or on an entry of a tile's "▾" / "+" button, opens it in a new tab that comes to
  the front (the browser's own Ctrl+click left it in the background). Middle-click still opens a background tab.

## 0.8.152 – buttons on their own row below the title
- Title bars of lists, forms and record pages: the buttons (Add, Print, Save, Back, ⋮ …) now always sit on a row of their own below
  the title (and its hint), left-aligned – on desktop like on phones. Hints such as the procedures' (i) text now appear between the
  title and the buttons on every screen width.

## 0.8.151 – hash variable search ignores #
- "Insert hash variable" (# menu of the code editors): searching with the # signs (e.g. #USER_ID#) now finds the variable.

## 0.8.150 – permission items: explanation behind (i)
- The permission items list no longer shows the explanation text above the list; the (i) button next to the title shows / hides
  it (like the procedures list).

## 0.8.149 – "Add" right for list Add buttons; access level Delete explains why
- The Add button of a list now needs the form right **Add** (slf_add_button), as in nuBuilder – "New" (slf_new_button) is only the
  New button on the edit screen. Form lists and nuBuilder Next's lists: users, access levels, procedures, items, files, formats,
  translations, permission items, prompts, e-mail templates. Saving a new record still works with either right (e.g. after New).
- Access levels: Delete of a level that users still have was a disabled button that did nothing. It now opens a message
  "Still assigned to N user(s), cannot be deleted." (list and edit page). Generic: a button with data-nu-info shows its text.

## 0.8.148 – list footer on phones
- On small screens (below 576 px) the list footer no longer shows "xx per page" (it was cut off): total on the left, pager on the right.

## 0.8.147 – French, Italian, Spanish, Portuguese, Russian, Simplified Chinese; neutral German
- Six new interface languages: Français, Italiano, Español, Português, Русский, 简体中文 (lang/fr.php, it.php, es.php, pt.php, ru.php,
  zh.php – all 2,165 texts). Language menu (top bar, login, installer) lists all eight; the user form's Language select offers them
  and stores nuBuilder's names (French, Italian, Spanish, Portuguese, Russian, Chinese) in sus_language, so nuBuilder and its
  zzzzsys_translate translations use the same language. Without a user language the browser decides (Accept-Language with q values,
  first supported language; none supported: German as before). Missing texts fall back to English.
- E-mails (welcome, password reset, 2FA codes) go out in the user's language; e-mail templates offer all languages by default.
- Code editor toolbar and search dialog (CodeMirror) translated too. #USER_LANGUAGE# / #LANGUAGE# return the nuBuilder name.
- The help (Documentation) stays English.
- German: no more formal "Sie" – all texts are neutral now (e.g. "Bitte die markierten Felder überprüfen."), including the e-mails.
- For developers: NU_LANGS (core/nuapp.php) lists the languages; nu_lang_code(), nu_locale() are new.

## 0.8.146 – unsaved changes: Save / Discard / Keep editing
- Leaving a record with unsaved changes through a link (Back, breadcrumbs, menu, top bar, start page, …) now opens a dialog
  "Unsaved changes" with **Save** (saves, then opens the link – if the save fails you stay on the record with the error),
  **Discard changes** and **Keep editing**. Esc / ✕ = keep editing.
- Where: form edit screens (also run buttons that open another form), the form builder (also switching to another panel – form,
  object, tabs, list, code, history), users, access levels, permission items, procedures, e-mail templates, e-mail settings, files,
  items, prompts, translations, API clients, settings, change password.
- Sending another form of the page while there are unsaved changes (e.g. Clone) asks Discard / Keep editing first.
- Browser back button, reload and closing the tab: browsers only allow their own question ("Leave site?"), which is shown now on all
  these pages too.
- For developers: nuLeaveGuard.add({dirty, save, discard}) / nuLeaveGuard.ask(urlOrFunction) (assets/js/nuapp.js);
  <form data-nu-guard> registers a form; the hidden field _nu_then makes nu_redirect() go to the clicked link after a successful save.

## 0.8.145 – edit forms: focus on the first field
- When an edit form opens (Add, Clone or a record from the list), the first editable field gets the focus, so you can type straight away.
  Form edit screens (also in popups, after nuOnLoad – a focus set by nuSetFocus() in nuOnLoad wins) and nuBuilder Next's own record
  pages: users, access levels, permission items, procedures, e-mail templates, files, items, prompts, translations. Skipped: read only,
  disabled and hidden fields (other tabs), sub-form rows, code editors. A searchable select gets the focus without opening its list.
  A field with autofocus (e.g. the code of a new procedure) keeps priority. Not in iframe objects embedded in another form.
- Touch screens (no mouse / trackpad): nothing gets the focus automatically, so the on-screen keyboard does not pop up – also the
  autofocus fields (login, 2FA code, …) and the search field of a lookup window. nuHasKeyboard() and nuFocusFirst(root) are global.

## 0.8.144 – list footer: first and last page
- The footer of every list (form lists and the nuBuilder Next pages: users, access levels, procedures, log, …) has two more buttons:
  « first page and » last page, around Previous / Page x of y / Next. Greyed out on the first / last page; tooltip "First page" /
  "Last page". On phones they show as icons like Previous / Next.

## 0.8.143 – read only fields look grey
- Fields that cannot be edited now have a grey background and grey text, like Bootstrap's disabled inputs: fields set to read only in
  the object's access (e.g. Created at / Created by / Updated at / Updated by), all fields of a view-only form, Display / Calc fields,
  lookup descriptions, disabled selects (also with search) and fields switched with nuDisable() / nuReadonly() at runtime.
  No focus ring on read only fields.

## 0.8.142 – documentation updated
- Help (user menu → Documentation) brought up to date with 0.8.134–0.8.141: signing in with "Try the demo"; "+" / "▾" on the start
  page tiles; configuration table with $nuConfigDemoUser and $nuConfigDemoSavingAllowedIds; procedures: "Demo access"; form builder:
  crossing out rows (tabs, list columns, events, columns of a new table, HTML attributes); settings: $nuConfigDemoSavingAllowedIds is
  used by nuBuilder Next; Admin tools: the other cards and the Demo mode status; users: "Demo user" badge; Inspect record and the
  Demo mode chapter: nuDemo(). Each part is shown only to those who may use it.
- README: compatibility note on nuBuilder's demo settings.

## 0.8.141 – start page: "+" and "▾" on tiles
- Globeadmin start page: instead of ">" some tiles have a button on the right. "+" opens a new record straight away: Users, Access levels,
  Permission items, Procedures, Prompt generator, Notes. "▾" opens a menu with the pages behind the tile: Forms (New form, Clone form,
  CSV import, Code snippets, Items, Files, Formats, Translations), API clients (New API client, API playground), E-mail (Settings,
  Test mail, Templates, New template, E-mail log), Log (Debug, Log, Logged-in users), Admin tools (Update, Sample data, CSV import,
  App cloner, Settings, API clients, Prompt generator, Compatibility check). The tile itself still opens its page.
- Logged-in users, Update and Settings keep ">", phpMyAdmin / File Manager keep "↗", own tiles are unchanged. Works in all tile sizes
  (large, compact, list) and on phones; card and button lift together on hover. NuHome::actions() defines the buttons.

## 0.8.140 – demo mode
- Like nuBuilder's demo mode, but with real users: create a user (login, password, any access level) and name it in nuconfig.php –
  $nuConfigDemoUser = "demo"; (login name or user id; several separated by commas, e.g. one per role). Optional: nuBuilder's
  $nuConfigDemoSavingAllowedIds = "form1,form2"; (ids or codes) – forms where demo users may still save.
- Login page: "Try the demo" logs in without a password (one button per demo user, also on the $nuWelcomeBodyInnerHTML page).
  Name + password and auto-login links work as well. Demo users get no second factor and no forced password change.
- A demo user sees everything the globeadmin sees – forms, records, form builder, procedures, settings, log, admin tools – with every
  button. Whatever would change something answers "Not available in the demo": saving (except in the allowed forms), deleting (never,
  also not sub-form rows), builder, formats, users, access levels, settings, update, import, cloners, sample data, phpMyAdmin / File
  Manager, acting as another user, ending sessions, start page Customize, test e-mails. Procedures run only with "Demo access"
  (sph_demo) and cannot write; no e-mails are sent; "Forgot password" sends nothing for demo users.
- Enforced in index.php (form posts refused unless they only read; backup downloads), in the JSON APIs (formapi, builderapi,
  formatapi) and in the database layer: NuDB refuses INSERT / UPDATE / DELETE / DDL of a demo session except nuBuilder Next's session,
  log, token and debug tables, temporary tables (#TABLE_ID# = ___nu…, #…) and system tables created on first use – so form code
  (Before Browse / Before Edit) that writes ends with the demo message, while temporary tables for lists keep working.
- Never shown to demo users: passwords / keys in Settings and Inspect record, auto-login links, the database name, IP addresses
  (sessions, log, log CSV).
- Top bar badge "Demo – read only"; user form badge "Demo user"; Admin tools → Demo mode: the demo users with warnings (unknown,
  expired, no access level, API service user, globeadmin), the forms that allow saving, the procedures with "Demo access".
- Shared login: a nuBuilder demo session (IS_DEMO) is no longer taken over as a globeadmin session.
- nuDemo($showError) (PHP) ported: true in a demo session. New file core/nudemo.php; help chapter "Demo mode".

## 0.8.139 – remove = cross out until saved
- Access level, form rights: the remove button no longer deletes the row at once – it crosses it out (faded, struck through,
  tooltip "Removed when you save") and turns into "Undo removal" (↺). The row is deleted when the access level is saved; until then
  one click brings it back with its rights. The counter shows the rows that stay; the column switches skip crossed-out rows; the form
  stays taken in "Add form" (undo instead of adding it twice). If saving fails for another reason, the row comes back crossed out
  (posted as rights[..][remove] = 1).
- Form builder, the same for: columns of a new table ("New form"), tabs, list columns, object events and the HTML attribute editor
  (left out of the result until Apply). Crossing out turns Save red.
- nuBuilder form sub-forms already worked this way (Delete switch per row) and are unchanged; the start page's Customize keeps its
  own Cancel and the "Hidden" tray.
- Shared helper window.nuToggleRemoved(row, button, labels[, on]) (nuapp.js) and CSS class nuRowRemoved (nuapp.css).

## 0.8.138 – Delete buttons with a light red border
- Light theme: red outline buttons (Delete on edit pages and in the form toolbar, Delete all, the row delete buttons in lists,
  Reset on the start page …) have the light red border #ebaab1. On hover they fill red as before (row buttons keep their soft hover);
  dark mode unchanged.

## 0.8.137 – grey buttons with a light border
- Light theme: grey outline buttons (Back, Act as user, Clone, New, Refresh, Tools, the ⋮ options button, Import …) have the light
  border #dee2e6 like Print and the search button – also on hover. The selected button of a group (Absolute | Auto | Grid) keeps
  its dark fill; the top bar buttons keep #e4e4e4; dark mode unchanged.

## 0.8.136 – tabs with an underline
- All tabs (Debug / Log / Logged-in users, E-mail, Translations, record tabs of items and procedures, nuBuilder form tabs, form builder,
  start page tabs, API playground) no longer look like boxes: grey text on a thin grey base line, the active tab in blue with a
  3 px blue line; on hover the text darkens and a light grey line appears. Dark mode: light grey text, active tab light blue.
- nuSetVerticalTabs(): the line sits on the right edge of the active tab; on phones the tabs run across with the underline.
- CSS variables --nu-tab-line, --nu-tab-color, --nu-tab-hover-color, --nu-tab-hover-line, --nu-tab-active (nuapp.css) replace the old
  --nu-tab-bg / --nu-tab-bg-hover / --nu-tab-active-bg.

## 0.8.135 – Add buttons in light blue
- "+ Add" buttons (lists, form toolbar, form builder) are light blue with a blue border and blue semibold text instead of solid blue,
  so they stand out less than Save. Dark mode: the same in a translucent blue. CSS class nuAddBtn (nuapp.css).
- E-mail templates, e-mail log and Debug: the Print button is small again like the buttons next to it (NuListExport::buttons(..., true)).

## 0.8.134 – buttons right after the title
- Lists, edit pages and form pages: the buttons (Add, Print, Save, Clone, Delete …) follow the title instead of sitting at the far
  right – a short mouse way on wide screens. Applies to all of nuBuilder Next's own lists and edit pages, the toolbar of nuBuilder
  forms (list and edit), the form builder and the print views. Phones unchanged (the buttons wrap below the title).
- The main button comes first: Add before Print in lists; Save before Clone and Delete on the edit pages of items, files, prompts,
  translations and e-mail templates. There, Enter in a field now saves – before, the first button was Delete, so Enter asked to delete.
- Subtitles and hints (Formats, Settings, API clients, Help …) sit on their own line below title and buttons.
- The ⋮ options menu of forms and the Tools menu of the forms list open to the right.
- New CSS class nuTitleBar (nuapp.css) for title bars: title, optional nuTitleSub, buttons.

## 0.8.133 – top bar buttons with a light border
- Top bar and login page: the theme, language and user menu buttons have a light border (#e4e4e4), also on hover and when open; dark mode unchanged.

## 0.8.132 – globeadmin start page without greeting
- Globeadmin start page: no "Welcome, Globeadmin" and no Globeadmin badge any more – the tiles start at the top, Customize sits on the right. Other users keep their greeting with the access level.

## 0.8.131 – documentation and README updated
- README: description of what nuBuilder Next changes in the database (own zzzzsys_nunext_* tables, zzzzsys_config only on
  request, columns only after confirming the structure check), sus_json through nuSetUserJSONData, use of zzzzsys_session,
  the settings table in the installation steps; feature list in the title.
- Help: navigation – the globeadmin's start page with Customize and the admin entries of the user menu.

## 0.8.130 – start page: tabs with several groups
- Globeadmin start page, display "Tabs": tabs can now hold several groups. Customize → Add tab (rename, order, delete – its groups
  move to the first tab); each group has a tab selection, "Add group" next to a tab adds a group there, groups are ordered within
  their tab. Without tabs every group is a tab of its own (as before); empty tabs are not shown.
- Customize: a tile can also be dropped on the title row of a group.

## 0.8.129 – customizable globeadmin start page
- Globeadmin start page in groups: Users & rights, Development, Communication, System (now also API clients, Update and Settings).
- Customize (top right): drag tiles between groups or move them with the arrows; rename, add, delete and order groups; hide tiles
  (tray "Hidden", show again with the eye); display as groups or tabs (last tab remembered); tiles large, compact or as a list;
  Reset to the default. One layout for the installation in the new table zzzzsys_nunext_setting; changes are logged.
- Own tiles: label, description, Bootstrap icon with suggestions, colour; opens a form (list, new record or a record), a nuBuilder
  Next page, a procedure (output in a new tab or hidden with a message) or a link (https://… / index.php?…), optionally in a new
  tab. Checked on the server (known form / page / procedure, no javascript: links).
- $nuConfigGlobeadminHome (nuBuilder's setting, id or code of a launch form): opened instead of the tile page; the user menu then
  has "Start page (tiles)". nuhome or empty = the tile page.

## 0.8.128 – update: "not newer" notice in red
- Update: the notice that the package is not newer than the installed version is shown in a soft red (with an icon) instead of yellow.

## 0.8.127 – sample start form redesigned
- Sample data: new look of the start form sample_home – logo (now green) next to the title, the logged-in user below it, section
  titles in small capitals and the run objects as tiles with an icon (Customers, Products, Orders, All objects; New order,
  Customers in a new tab, Procedure, Hidden), lifted on hover, light and dark mode; the hash cookie note as a light box.
  Done with the form's CSS (sfo_style) and the class sampleTile on the run objects – an example of styling a launch form.
  Looks the same in the layouts Absolute, Auto and Grid; on phones two tiles per row. Sample version 9: Admin tools →
  Sample data → Refresh applies it.

## 0.8.126 – help: CSV import and Prompt generator only for those who can use them
- Help: the chapters CSV import (globeadmin only) and Prompt generator (rights on nupromptgenerator) are shown only to users who
  can use them, like the other admin chapters.

## 0.8.125 – test e-mail remembers the recipient
- E-mail → Test e-mail: the "To" address is remembered in this browser (localStorage) and filled in when the tab is opened
  again; without a stored address the own e-mail address is used as before. Other fields can use the same with
  data-nu-remember="key".

## 0.8.124 – settings: create the table when it is missing
- Settings: the table is checked with a direct query (no longer through information_schema). When it cannot be read, the page names
  the database from nuconfig.php and shows the database's message.
- New button "Create settings table" when zzzzsys_config is missing – e.g. a database set up with nuBuilder Next's own install
  scripts, which did not contain it: creates the table as in nuBuilder (MySQL / MariaDB, MSSQL, SQLite) with nuBuilder's 53 default
  settings (install/settings_defaults.json); existing rows are never changed. The installer now creates the table as well.

## 0.8.123 – nuBuilder settings (zzzzsys_config)
- Admin tools → Settings (globeadmin): nuBuilder's Setup → Settings (table zzzzsys_config) – category, title, setting, value,
  description; search, category filter and "only settings nuBuilder Next uses" (marked Next). Value fields by type: true / false
  selection, number, Ace theme list, text with nuBuilder's suggestions. Changed values marked, Save red, only changes stored and
  logged; a note for settings nuBuilder applies after a new login or browser restart.
- Import as nuBuilder's button, but robust: PHP variables are taken by including nuconfig.php (real values, no splitting at = or ;,
  quotes inside values kept), nuUXOptions['…'] = …; lines (also in $nuJSOptions) by a regular expression, commented lines skipped;
  Monday / Sunday → 1 / 0 for nuCalendarStartOfWeek. Settings not set in nuconfig.php stay unchanged.
- $nuConfigSettingsFromDB = true (as in nuBuilder): the table's values replace those of nuconfig.php – nu_cfg() and window.nuUXOptions
  in forms – as typed values (true / false, numbers, text) without eval. Database access, $nuConfigSecretKey and the switch itself
  always come from nuconfig.php. Without the switch nuUXOptions come from nuconfig.php.

## 0.8.122 – top bar: no lone "Start" link
- Top bar: no "Start" link when it would be the only one (globeadmin, users without rights to Users, Access levels, Forms,
  Log, E-mail or Notes) – the logo opens the start page. Next to other areas "Start" stays (shows where you are, first entry
  of the phone menu).

## 0.8.121 – procedures: clearer edit form layout
- Procedure edit form (tab PHP): labels above the fields in semibold, normal-size fields; Code and Description full width,
  Group / Category and Status / Launch from side by side (one below the other on phones), the Launch from hint below that row;
  Run with its selection and the Hidden / New tab buttons (dark text, light border) on one line.

## 0.8.120 – documentation updated
- Help: configuration table with $nuConfigValidationMarkers, $nuConfigApi, $nuConfigApiTokenMinutes, $nuConfigApiAllowHttp and
  what $nuConfigSecretKey is used for; signing in after the session has ended; ◆ for unique values; users list filters on wide
  screens; lookups with description width 0.
- README: structure with api.php, core/nuapi.php, core/nuinfra.php, core/nuschemacheck.php and docs/.

## 0.8.119 – lighter hover on grey buttons
- Grey outline buttons (Act as user, Clone, Back, Print, row and tool buttons, the theme / language / user menu in the top bar …):
  on hover a light grey background (#e1e3e87d) with dark text (#0c0b0b) instead of the dark grey fill. The search and filter
  buttons keep their own hover; dark mode is unchanged.

## 0.8.118 – list footer: jump to a page
- List footer (all lists and form browse lists): a click on "Page x / y" turns it into a number field – type a page and
  press Enter to jump there (numbers beyond the last page go to the last one, Esc or leaving the field cancels).
  Only when the list has more than one page.

## 0.8.117 – clone buttons in lists: border like the search button
- Lists: the grey row buttons (Clone in the users and access levels lists, Tools and Cloner in the forms list) have the same
  border colour as the search button – also on hover, when pressed and in dark mode. Delete buttons stay red.

## 0.8.116 – print button border like the search button
- Print button of the lists (users, forms, procedures …) and of form browse lists: same border colour as the search button –
  also on hover, when pressed and in dark mode.

## 0.8.115 – filter button border like the search button
- Lists (users, forms, procedures, e-mail templates and all others with a filter button): the filter button has the same
  border colour as the search button next to it – also on hover, while the filters are open and in dark mode.

## 0.8.114 – users list: filters open on wide screens
- Users list: on screens at least 800 px wide the filters (access level, status) are shown at once; the filter button still
  hides them. Narrower screens keep them behind the button. Other lists can use the same with data-nu-open-min="800".

## 0.8.113 – validation markers after labels
- Edit forms show the validation of each object after its label: red * = No blanks, blue ◆ (Bootstrap icon) = No duplicates,
  both for No duplicates and blanks. Taken from the Validation setting of the object (sob_all_validate) – nothing per field, the
  validation itself is unchanged.
- Tooltips "Required field" / "Value must be unique"; screen readers hear "required" / "must be unique" instead of the symbols;
  required inputs get aria-required (not the HTML required attribute, so the browser does not validate on its own).
- Legend below the form with the markers in use. Colours stay red and blue, with lighter shades in dark mode for contrast.
- Also in subform column titles and form-layout subforms; not on forms that can only be viewed, nor on hidden objects.
- nuSetLabelText() keeps the markers; label texts read by nuSetPlaceholder(), the label menu and subform filters leave them out.
- $nuConfigValidationMarkers = false in nuconfig.php switches the markers off.

## 0.8.112 – back to the page after a new login
- After the session has ended, the login now always returns to the page that was clicked (e.g. Admin tools): the target is
  carried in the login URL (?next=…) and in the login form, so it also works when the session itself is gone (idle tab, cleared
  session files on shared hosting) and separately in every tab.
- A form posted after the session had ended returns to the page it was posted from; background requests (JSON) report the login
  URL with that page.
- An expired login form (left open until the session was gone) shows the login page again with a note instead of "Form expired".
- Only pages of this installation are accepted as target (no other host, not the login / logout pages, no auto-login links).

## 0.8.111 – API playground
- API playground (Admin tools → API clients → API playground): choose a client and scope, send requests to api.php/v1 from the
  browser and see status, time, body and headers; copy a request as curl. The token is fetched for the client without its secret
  (logged with via: playground), or – to test the real token request – with the client secret, which is not stored.
- Endpoints list with example bodies; variables {{name}} in path, headers and body – own ones and {{last_id}}, {{last_etag}},
  {{last_status}} from the last response; If-Match sent automatically with the ETag last seen for the resource.
- Saved requests (name, folder, method, path, headers, body, client, scope), shared by the administrators, and settings per login
  (client, scope, variables, If-Match option) in the new table zzzzsys_nunext_api_request. Help: REST API → Playground.

## 0.8.110 – REST API (phase 1)
- REST API, phase 1 (api.php/v1/…, switched on with $nuConfigApi = true, HTTPS only): users (list with search / filter / paging,
  read, create, change, archive or delete, set password or send the welcome e-mail, permission items of a user), access levels with
  their form rights, permission items; GET /v1/me. JSON in and out, unknown fields are refused, ETag + If-Match on every change,
  errors as RFC 9457 problem+json.
- Authentication: OAuth 2.0 client credentials – client_id + client_secret (shown once) give a 15-minute access token
  ($nuConfigApiTokenMinutes); secrets and tokens are stored only as HMAC with $nuConfigSecretKey. Ten wrong secrets lock the client
  for 15 minutes; optional IP allowlist, requests per minute (429), expiry date; new secret with 24 h overlap, revoke all tokens.
- Permissions: the client's scopes (users:read/write/password, access:read/write, permissions:read/write) and the rights of its
  service user's access level (as in the browser). Service users cannot log in, and neither they nor their access level can be
  changed through the API.
- Admin tools → API clients: create clients (with a new service user), scopes, IP list, rate limit, expiry, new secret, revoke, delete,
  link to the client's requests in the log. Every token and request is logged.
- New tables zzzzsys_nunext_api_client, _api_token, _api_rate (created automatically). Help: chapter REST API.

## 0.8.109 – auto login by link (hash), back to the page after login
- Login: nuBuilder's auto login by link (wiki "Login"): index.php?u=<login>&p=<hash>[&f=<form>&r=<record>][&h=<home form>].
  p is a hash, never the plain password: HMAC-SHA256 of the stored password hash with $nuConfigSecretKey (the link stops working when
  the password changes). Switched on with $nuConfigAutoLogin = true (default off); not for the globeadmin; 2FA, expiry and the lock
  after wrong attempts apply; logged as login via url; the hash is removed from the address bar at once (no referrer). The globeadmin
  finds the link in the user form (Auto-login link, copy button). Without p the login page opens with the name filled in and the form
  opens after the login. A link that opens another user's session logs the current user out first.
- Login: a page opened while logged out (e.g. a bookmarked form or record) opens again after the login (also after two-step login).

## 0.8.108 – update: database structure check
- Update: the package check also compares the database structure with what the new version expects (install/schema_expected.json:
  nuBuilder 4.9's zzzzsys_ tables and nuBuilder Next's own tables). Missing columns and columns with a smaller type are listed and
  selected (default on) and are changed when you install, before the files are copied; columns with a larger or different type are
  listed separately and not selected (changing them could shorten data). Types are compared on MySQL / MariaDB; MSSQL and SQLite
  get missing columns only. Primary keys and extra columns are never changed; missing tables are listed, not created. Every change is
  logged (Log: column added / changed). The same check, for the installed version, is at the bottom of the update page.
- Note: the check of a package is done by the installed version, so it appears from the update after 0.8.108 on; the check at the
  bottom of the update page works right away.

## 0.8.107 – more nuBuilder PHP and JavaScript functions
- Form code: 112 more nuBuilder 4.9 PHP functions (core/form/nuphp_compat.php) and 130 more JavaScript functions
  (assets/js/nu/nucompat.js) for events, lookups and procedures, e.g.
  - PHP: db_fetch_value, db_update_value, db_fetch / db_fetch_all_array / db_fetch_key_pair_array, db_field_names / exists / types,
    db_primary_key, db_quote, nuHasNewRecordID, nuHasNoRecordID, nuRunProcedure, nuRunPHPHidden, nuGetPHP, nuDisplayMessage,
    nuJavaScriptCallback, nuSetJSONData / nuGetJSONData, nuObjKey, nuJsonDecode, nuEncode / nuDecode, the nuString… helpers,
    nuFormatDate, nuAddFormatting, nuSelectOptions, nuGetSQLValue, nuListTables, nuUser, nuGetUserAccess, nuPasswordHash,
    nuGenerateToken, nuGetIPAddress, nuSQL, nuGetSysJSONValue / nuSetSysJSONValue, nuAutoNumber / nuUpdateCounter.
  - JavaScript: nuSubformGetValue / SetValue / GetObjectId, nuSubformHide / Show / HideColumns, nuSubformSetHeight, nuAddSubformRow,
    nuSubformToClipboard, nuSubformEnableMultiPaste, nuSortSubform, nuSelectTabById / ByTitle, nuRemoveTabById / ByTitle,
    nuSelectNextTab, nuSelectToArray, nuSelectSelectAll, nuSelectSelectedValueArray, nuSelectRemoveOption, nuSetBrowseTitle,
    nuSetBrowseNoDataMessage, nuHighlightSearch, nuSortBrowse, nuGetPage, nuPrompt, nuRunPHPWithParams, nuSetAccess,
    nuCopyToClipboard, nuGetStorageItem / nuSetStorageItem, nuAddCSSStyle, nuEscapeHTML, nuLogout, nuAddBackButton,
    nuAddActionButtonSaveClose; nuSaveAction(true) saves and goes back to the previous breadcrumb.
- Input objects of type nuAutoNumber get the next number (sob_input_count) when a new record or subform row is saved.
- Compatibility check (Admin tools) counts the new functions.
- docs/porting-review.md: functions to review (behaviour differs or purpose unclear) and the nuBuilder functions that are not
  ported, with the reason. Developer reference in the help updated.

## 0.8.106 – procedures: hint behind (i) button
- Procedures list: the hint "PHP code started by run buttons and nuRunPHP – form events are edited in the form builder." is hidden;
  the small (i) button next to the title shows and hides it.

## 0.8.105 – lookups: description width 0 hides the description
- Lookups: a description width of 0 hides the description, as in nuBuilder (an empty width still means 150 px). Layout widths and the
  builder's resize handle take it into account.
- Notes: the category shows only once (its lookup has description width 0), and the label "Updated on" no longer overlaps the category.

## 0.8.104 – password change time (sus_json), nuSetUserJSONData
- Password changes are stored like nuBuilder in zzzzsys_user.sus_json: PASSWORD_CHANGED_TIME (Unix time) and PASSWORD_CHANGED_SOURCE –
  "user" (own change, as nuBuilder), "admin" (set in the user form) or "reset" (forgot-password / welcome link). The user form shows
  "Password last changed" with date and source under the password. Nothing is stored when the column sus_json is missing.
- Form and procedure code: nuSetUserJSONData($key, $value, $userId = '') and nuGetUserJSONData($key, $userId = '') as in nuBuilder
  (current user when $userId is empty; for the globeadmin a data row with only its user name is created, as nuBuilder does).
- Users list, start page count and permission items no longer show nuBuilder's globeadmin data row (a zzzzsys_user row without login name).
- Cloning a user no longer copies LOGIN_TOKEN, 2FA_…, PASSWORD_… and OTP_… from sus_json.

## 0.8.103 – lists: filters behind the filter button everywhere
- Lists: the filters are now hidden until the filter button (funnel) right of the search field is clicked – also in the e-mail log
  (status, from, to), Files (group), Formats (type), Items (group, active), Translations (language, source); they stay open while a
  filter differs from its default, and the × button resets search and filters. These lists use the common search field (search
  button, cursor in the field on a computer). Dates in the e-mail log apply with the search button or Enter, as in the log.
- Documentation: lists chapter mentions the filter button.

## 0.8.102 – e-mail templates list: filters behind the filter button
- E-mail templates list: the Group and Category filters are hidden until the filter button (funnel) next to the search field is clicked,
  as in the users list; they stay open while a filter is set, and the × button resets search and filters.

## 0.8.101 – procedures: code suggestions
- Procedures: the Code field suggests the codes of nuBuilder's global procedures (suggestion list with arrow): nu_before_save, nu_after_save,
  nu_before_edit, nu_before_browse, nu_before_delete, nu_after_delete, nu_startup, nu_check_password_policy, nu_invalid_login,
  nu_after_update, nu_send_welcome_email, nu_debug_result_added. Any other code can still be typed.

## 0.8.100 – e-mail templates: nuBuilder templates read-only, welcome template
- E-mail templates: nuBuilder's shipped templates (emt_template = 1) are read-only for everyone, the globeadmin included – view, preview
  and test only, no Save or Delete (also refused on the server). The switch "nuBuilder template" is gone. Clone makes an editable copy
  without the suffix _template, e.g. nu_send_welcome_email_template → nu_send_welcome_email; the template shows the code its clone gets.
  A clone keeps nuBuilder's form (e.g. nuuser) even when that form is not in the form list.
- Welcome e-mail: uses the e-mail template nu_send_welcome_email (as nuBuilder); nu_welcome_email of earlier versions still works.
  The template shows a hint with the available placeholders.

## 0.8.99 – users list: status "Active" by default
- Users list: the status filter has the new option "Active" (users that are not expired) right after "All", and it is the default –
  archived and expired users show with "All" or "Expired". The user counts in the access levels list open the users list with "All".

## 0.8.98 – user form: Delete / Archive dialog
- User form: the Delete button opens the same Delete / Archive dialog as the users list (also for users with only the Save right,
  who can archive). After archiving, the user form stays open with the new "Valid until"; after deleting, the users list opens.
- Documentation: users chapter updated (dialog in the form, searchable access level filter).

## 0.8.97 – users list: searchable access level filter
- Users list: the filter "Access level" is a searchable select (Tom Select) – type to search by code or description; the description is
  shown below each code. Choosing a level filters the list at once, as before.

## 0.8.96 – forms list: Tools menu
- Forms list: Code snippets, Cloner, CSV import, Prompt generator, Procedures, Items, Files, Translations and Formats are no longer
  separate buttons in the toolbar but entries of one "Tools" dropdown (only the entries the user may open; hidden when there are none).
  The toolbar now shows Print, Tools and Add.

## 0.8.95 – lists: button "Add"
- Lists: the button for a new record is called "Add" everywhere (as in form lists) – Users, Access levels, Forms, Formats,
  Procedures, Prompt generator, Permission items, Files, Items, Translations, E-mail templates; the tooltip still says what is
  added (e.g. "New user"). The users list uses the same plus icon as the others.

## 0.8.94 – users list: no Permission items button
- Users list: the button "Permission items" is removed. Permission items open from the start page tile and from "Manage" in the user form.

## 0.8.93 – documentation updated
- Documentation (Help): new chapters Inspect record, Cloner, App cloner and, in the developer reference, Info bar (nuInfoBar),
  Tooltip icons (nu-tooltip-icon), Charts (nuChart) and Button spinner (nuButtonLoading), with examples. Updated: lists (search
  focus), editing (Ctrl+Shift+S, suggestion lists, searchable selects, help icons), users (Delete / Archive, open access level,
  suggestions), access levels (Several…), builder (attribute editor, chart object type), prompt generator (Instruction, character
  count), sample data (tab New features), configuration ($nuConfigImportMaxMB, $nuConfigWelcomeLinkHours, own login page with
  $nuWelcomeBodyInnerHTML), debugging (Google Charts in the security policy) and the administrator shortcuts (the outdated note
  that Cloner and Prompt generator do not exist is gone). Code examples in the help have a frame.

## 0.8.92 – app cloner
- Admin tools → App cloner (globeadmin): nuBuilder's Application Cloner, adapted. Copies the whole application into another
  MySQL / MariaDB database – nuBuilder system tables and views, own tables and views, system records (nu…), application records,
  data of own tables, functions, procedures, triggers, events; all or chosen tables – and optionally the nuBuilder folder (with
  nuBuilder Next) into another folder, with the database settings changed in the copied nuconfig.php files. Dry run shows what
  would happen; "Download SQL" streams the database as an SQL file for an import elsewhere (e.g. shared hosting where databases
  cannot be created from PHP). Options: create the database, what to do when it is not empty (stop / add to it / empty it),
  character set and collation, INSERT / INSERT IGNORE / REPLACE, what to do with a non-empty folder (stop / copy over / empty),
  folders to leave out, same server and login as this database. Improvements: safety checks (never this database, no target
  folder inside the source or the other way round, nothing deleted outside the target); DEFINER removed from views, routines,
  triggers and events; views in dependency order; data read in pages and written in batches, binary data kept; sessions and
  one-time tokens are not copied (option); record counts compared at the end; routines the database user may not read are
  reported instead of failing; the log is shown while it runs. MSSQL / SQLite are not supported (nuBuilder's export to MSSQL
  is not taken over: its automatic conversion of tables and routines is unreliable).

## 0.8.91 – form cloner
- Forms → Cloner (globeadmin; also a button per form in the forms list): nuBuilder's cloner, adapted. Copies a form with tabs,
  browse columns, form PHP (BB, BE, BS, AS, BD, AD …), objects, object events and object PHP (e.g. lookup After Browse), nuBuilder's
  SQL builder rows when the tables exist, optionally its subforms and iframe (run) forms and the access level rights – as a
  new form or as new tabs into an existing form; or only as an SQL dump (copy / download .sql, notes, keep primary keys,
  REPLACE INTO). Improvements: one transaction (an error changes nothing); code and description of the new form can be chosen
  (default <code>_clone_<n>, the first free number, checked for duplicates); tabs chosen by id; subform / iframe references are
  changed in the copied objects only (nuBuilder's cloner changed every form that used the subform) and a subform used twice is
  copied once; into an existing form the tabs come after its own and object ids that exist there get _2, _3 … (listed); object
  PHP keeps its code; the result lists the copied rows per table with links to the form and the form designer; the change is
  in the form history and the log.

## 0.8.90 – chart objects (nuChart, Google Charts)
- Forms: object type chart as in nuBuilder (builder: type Chart with chart type, JavaScript array, title, vertical and horizontal
  label – the same columns sob_html_chart_type / _javascript / _title / _vertical_label / _horizontal_label). Chart types pie, line,
  bars vertical / horizontal, each bar type also stacked (nuBuilder's codes p, l, b, bs, bh, bhs). The chart is drawn with
  Google Charts by nuChart(chartId, chartType, dataArray, chartTitle, xAxisTitle, yAxisTitle, seriesType, isStacked) – same
  function and parameters as nuBuilder, plus an options object as 9th parameter; window[id + '_wrapper'] and
  nuChartOnReady(id, wrapper) as nuBuilder. Improvements: the data may be the name of an array (also obj.data, let / const), an
  array literal, an array, a function or a DataTable; the Google loader is loaded once and only on forms that use charts
  (www.gstatic.com is allowed in the Content-Security-Policy only there); charts in a hidden tab are drawn when the tab opens
  and redrawn when their size changes; colours and font follow the page, also after a light / dark switch; title and labels
  may contain hash variables; the vertical label works (nuBuilder reads it from a misspelt column); a message instead of an
  empty box when the data is missing, no chart type is chosen or Google Charts cannot be loaded; returns a Promise.
- Sample data "all objects", tab New features: three charts – bars from an array in the form JavaScript, a pie with orders per
  status from the database (Before Edit PHP with nuAddJavascript) and horizontal stacked bars with the array in the object.
  Sample version 8.

## 0.8.89 – access level: add several forms
- Access level, form rights: the button "All" is replaced by "Several…". It opens a dialog to add many forms at once: search
  (code, description, table, id), filter by form group (sfo_group, when the column exists), type and own / nuBuilder system
  forms; tick single forms or "Select all shown"; forms already in the list are hidden (or shown greyed out); choose the rights
  the added forms get (all ticked by default, e.g. untick Delete). Added rows can still be changed before saving.

## 0.8.88 – sample: tab "New features"
- Sample data "all objects": new tab "New features" with tooltip icons (nu-tooltip-icon with themes and positions, a field
  changed in nuOnToolTipIcon with onClick, nu-tooltip on the field itself), info bar buttons (all types stacked, dark with shake,
  Yes / No, modal, bottom with fade, close all) and nuButtonLoading (auto-enable after 3 s, spinner until a task is done, a
  procedure button), plus a note where to find Inspect record, the attribute editor and Ctrl+Shift+S. Sample version 7:
  Admin tools → Sample data offers "Refresh".

## 0.8.87 – tooltip icons (nu-tooltip-icon)
- Forms: tooltip icons as in nuBuilder – a form object with the HTML attribute nu-tooltip-icon="text / HTML" gets a help icon on
  its right; hover, focus or tap shows the text in a tooltip with an arrow. Per object: nu-tooltip-position (top / bottom / left /
  right), nu-tooltip-theme (light, dark, blue, green, purple, red, orange), nu-tooltip-arrow-size (small / default / large);
  nu-tooltip="…" shows the tooltip on the field itself. Same API: nuAttachToolTip(options), nuAttachToolTip.refresh(),
  .destroy(); nuOnToolTipIcon(element, settings) changes theme, iconSize, gapRight, tooltipPosition, animationDuration,
  iconClasses, onClick per field; nuOnToolTipIconClick(element, text). Improvements: the icon sits inside the object, so it
  moves, hides (nuHide, tabs) and scrolls with the field; lookups get it after the description, select2 after the visible box;
  fields added or removed later are handled by themselves; the tooltip flips to the other side when there is no room and stays
  on screen; the mouse can move into it (links); a click / tap pins it, Escape or a click elsewhere closes it; Bootstrap Icons
  by default; theme light follows light / dark mode; the text is cleaned (simple formatting, http(s) links only). The attribute
  editor suggests the new attributes; the compatibility check lists nuAttachToolTip as supported.

## 0.8.86 – Inspect record
- Forms (globeadmin): options menu → "Inspect record" opens the record of the edit form in a new tab, as nuBuilder's Tools →
  Inspect Record: every column in table order with data type (NULL / NOT NULL, default and comment as tooltip) and the stored
  value. Sort by #, column, type or value (empty / NULL last); show all, only columns with a value or only empty / NULL ones
  (remembered); search in names, types and values; copy a value or the whole record as JSON. Keys: primary key, real foreign
  keys (→ table.column), unique and normal indexes; nuBuilder-style references (…_<table>_id) are marked as probable links.
  NULL and an empty string are shown differently; long values are cut to one line with a preview and open on click (JSON
  pretty printed, with character count); binary columns show their size; values of password / secret / token columns are
  blurred until the eye is clicked. MySQL / MariaDB, MSSQL and SQLite. Read only. Not offered for new records.

## 0.8.85 – nuButtonLoading
- Forms: nuButtonLoading(button, spinning = true, autoEnableAfterSeconds = 0) as in nuBuilder: shows a spinner on the button and
  disables it while a background process runs; nuButtonLoading(button, false) ends it, autoEnableAfterSeconds ends it by itself.
  Works on Run buttons and own <button> elements (Bootstrap spinner in place of the icon, before the label) and on input objects
  of type button (<input type="button">, animated spinner inside the button). Improvements: button as id, element or jQuery
  ($(…).nuButtonLoading() too); the width stays the same; aria-busy for screen readers; a disabled button does not start (as
  nuBuilder) and is not enabled by the end call; calling it again while spinning only restarts the auto-enable time; a removed
  button is ignored; no Font Awesome needed. Returns the button.

## 0.8.84 – builder: attribute editor
- Form builder: next to "HTML attributes" of the selected object a button opens an attribute editor (adapted from nuBuilder's).
  One row per attribute with name (suggestions) and value; known attributes get a selection (autocomplete, spellcheck, inputmode,
  autocapitalize, enterkeyhint, dir, nu-label-position) or no value (readonly, required, autofocus, disabled, multiple,
  nu-disable-calendar). Checks while typing: invalid names, duplicates, event handlers (on…, use the object's events), whole
  numbers (maxlength, minlength, tabindex, rows) and one character for accesskey. The result is shown below and written back as
  name="value", … (values with " are put in single quotes). Enter adds a row, Ctrl+Enter applies; Bootstrap dialog, light / dark,
  English / German. Save the object as usual.
- Forms: HTML attributes keep quotes inside a value (data-x='a "b"'); only one pair of surrounding quotes is removed.

## 0.8.83 – nuInfoBar
- Forms: $.nuInfoBar – nuBuilder's info bar (assets/js/nu/nuinfobar.js), same API and options: $.nuInfoBar(options), .info / .success /
  .warning / .error(message, options), .modal(…) and .modal.info / … , .shake(), .shakeLast(), .closeAll(), .updateContent(),
  .fixed(), $(…).nuInfoBar(); types, light / dark theme, icons, customClass, autoClose, close button, click to close,
  slide / fade up / down, top / bottom, fixed or in the form area, zIndex, opacity, shake, modal, onShow / onClose / onClick / onShake.
  Improvements: several bars are stacked instead of overlapping; closing (also closeAll) uses each bar's own settings; fixed bars
  push the page, the sticky navbar and the action bar by their real height and give the room back; modal bars have a backdrop
  (a click on it shakes the bar) and keep the focus; auto-close pauses while the mouse or the focus is on the bar; Escape closes
  a bar with a close button; screen reader roles (status / alert / alertdialog); no motion with "reduce motion"; theme light
  follows light / dark mode; Bootstrap Icons by default (Font Awesome classes work when nuBuilder's Font Awesome is loaded);
  every call returns the bar, plus $.nuInfoBar.close(bar) and .count(). Forms open as new pages, so bars disappear with their
  form; with hideOnFormClose: false a bar is shown again on the next page of the tab (without callbacks). The compatibility
  check lists nuInfoBar as supported.

## 0.8.82 – buttons attached to a field: field border
- Buttons attached to a field (input group: open access level, show / generate password, search) have the same border colour
  as the field again instead of the darker #6c757d; standalone outline buttons keep #6c757d.

## 0.8.81 – user form: open access level, button borders
- User form: next to "Access level" a button opens the chosen access level in a new tab. It follows the selection and is
  disabled while none is chosen; shown only to users who may open access levels.
- Buttons: every .btn-outline-secondary has the border colour #6c757d, also the row, tool, search / filter and input-group
  buttons that had lighter borders (light and dark mode).

## 0.8.80 – Ctrl+Shift+S saves on all edit pages
- Ctrl+Shift+S (Mac: ⌃⇧S) saves on nuBuilder Next's own edit pages too, as in nuBuilder forms: user, access level, permission
  items, procedures, prompt generator, e-mail settings and templates, files, items, translations and change password. It works
  while typing in a field or the code editor (the field is committed first) and goes through the normal Save (validation,
  confirmations). Inside an open dialog it only saves when the dialog has its own Save button. The tooltip of the Save button
  shows the shortcut. (Until now only nuBuilder form pages had it.)

## 0.8.79 – prompt generator: Instruction first, no token count
- Prompt generator: the field "Instruction" comes before "Prompt" (the order of the complete prompt); the cursor still starts
  in "Prompt" for a new prompt. Above the complete prompt only the number of characters is shown, no token estimate.

## 0.8.78 – sample: image no longer overlapped
- Sample data "all objects", tab Display: the HTML object (3 lines) is 100px instead of 60px high and the image, "Styled (CSS)" and
  "Hash variables" move down, so the HTML box no longer covers the image. Sample version 6: Admin tools → Sample data offers
  "Refresh" for existing installations.

## 0.8.77 – select2 multiple: items no longer cut off
- Forms: in searchable multiple selects (select2 / Tom Select) the chosen items (Red × Blue ×) were cut off at the bottom of the
  26px field. The field is now 30px high and grows when the items need more lines; the empty search field only takes room
  while the field has the focus (typing). Also in subforms.

## 0.8.76 – renamed to nuBuilder Next
- The product is now called "nuBuilder Next" (screens, page titles, e-mails, language files, documentation, README, comments,
  log messages, default 2FA issuer and sender name). Technical names stay the same, so existing installs, updates and backups
  keep working: folder and file names (nunext, nunext-manifest.json, nunext-docs.htm), tables zzzzsys_nunext_*, the session
  cookie, browser storage keys, the JavaScript objects window.nuNext… and "product": "nuNext" in the update manifest and backups.

## 0.8.75 – select2 dropdown on top
- Forms: the dropdown of searchable selects (select2 / Tom Select) opened behind the following objects, because every
  form object has its own z-index, and was cut off in subforms. It is now attached to the page (dropdownParent body,
  z-index 1070, above all objects and below tooltips), keeps the small font of the form, and follows its field when the
  form or a subform scrolls (it closes when the field scrolls out of view).

## 0.8.74 – suggestion lists: arrow shows all values
- Inputs with a suggestion list: clicking the arrow now opens the full list even when the field has a value (browsers only list
  matching options). As nuBuilder's nuDatalistShowAllOnArrowClick, the value is moved into the placeholder and the field
  emptied while the list is open. Picking or typing keeps the new value; clicking into the text, a second click on the
  arrow, Escape, leaving the field or submitting the form brings the old value back, without marking the form as changed.
  For all datalist inputs, no per-field call needed.

## 0.8.73 – suggestion lists: arrow always visible
- Inputs with a suggestion list (HTML5 datalist, e.g. Position, Department, Team in the user form) always show an arrow, like
  a select, in light and dark mode. Clicking the arrow opens the list (showPicker); typing still filters it. Chrome draws
  its own arrow only on hover and Bootstrap hides it, so CSS on ::-webkit-calendar-picker-indicator has no effect; the
  arrow is a background image like Bootstrap's .form-select. With a validation error, the error icon is shown instead.

## 0.8.72 – user form: suggestions from active users
- User form: the suggestion lists (HTML5 datalist) of Position, Department and Team only contain values of other, active users
  ("Valid until" empty or today or later; archived and expired users are left out). Values are trimmed, listed once
  (ignoring upper / lower case) and sorted alphabetically.

## 0.8.71 – users: Delete / Archive, password buttons
- Users list: the row button is now "Delete / Archive" and opens a dialog with both options. Archive sets "Valid until" to
  yesterday: the user can no longer log in (open sessions end on the next click) and all data stays; to reactivate, change
  or clear "Valid until". Archive needs the Save right, Delete the Delete right; for users who are already expired, Archive
  is disabled. Your own account has no button. After Delete or Archive, the list comes back with the same search,
  filters, sort and page. New log event "User archived" (with the previous date).
- User form: the "Generate password" button has the same border and colours as "Show password". Password fields on the user
  form, Change password and Reset password no longer show a rounded corner between the input and the buttons when there is
  no error (Bootstrap's has-validation is only set together with an error message).

## 0.8.70 – lighter input focus ring
- Inputs: lighter focus ring (`.form-control:focus { box-shadow: 0 0 0 .1rem rgb(140 180 239 / 8%) }`), also on the inputs of an own login page.

## 0.8.69 – own login page ($nuWelcomeBodyInnerHTML), search focus, thinner tab line
- Login: when `$nuWelcomeBodyInnerHTML` is set in nuconfig.php (same variable as nuBuilder), its HTML replaces the login card.
  nuBuilder's markup works as it is: the inputs `#nuusername` / `#nupassword` and the button are wired to nuBuilder Next's login by
  `assets/js/nulogincustom.js`, because inline `onclick` / `onsubmit` handlers stay blocked. The CSRF field is added to
  every form, `style="…"` is allowed on this page, and image paths `core/graphics/…` point to nuBuilder's folder
  (`$nuConfigNuBuilderURL` or `../`). nuBuilder's "SSO Log in" button is hidden. Error messages, "Forgot password?",
  the theme and language menus and the version stay. nuBuilder's classes `nuLogin`, `nuLoginInput` and `nuButton` get
  nuBuilder Next styling. nuconfig-sample.php contains a commented-out example.
- Tabs: the line above the active tab is 1px instead of 2px.
- Lists (Users, Access levels, Forms, Procedures, Permission items, Log, Debug, Prompts): the search field has the focus when the
  page opens, on desktop only (no keyboard popping up on phones and tablets).

## 0.8.68 – notes: no "Content" label
- Notes edit form: the label "Content" above the editor is no longer shown. Done in nuBuilder Next (`NuRender::HIDDEN_LABELS`), so nuBuilder's form in
  the database stays unchanged.

## 0.8.67 – e-mail templates: placeholders with label
- E-mail templates: a form field inserted into the **body** comes with its label in bold – `<b>Field Id: </b>#field_id#` (a colon at the end of the
  label is not doubled, the label is HTML-escaped). Subject, To, Cc, Bcc and the system placeholders (#USER_NAME# …) still get only `#field_id#`.

## 0.8.66 – note categories, Add in lookups
- Notes list: new **Categories** button (form `nunotescategroy`, with the Categories right) – before, categories could only be reached by URL.
- Lookup windows (all forms): **Add** is available when the lookup's form allows new records; after saving, the new record is chosen in the
  field that opened the lookup and the window closes – e.g. a new category straight from a note.

## 0.8.65 – CSV import
- New **CSV import** (Admin tools card and Forms toolbar, globeadmin only), based on the nuBuilder CSV import – rebuilt with prepared statements:
  - File: upload or drag & drop; encoding detected and converted (UTF-8 / BOM, UTF-16, Windows-1252), separator detected (`;` `,` tab `|` or own),
    text qualifier, header row; preview of the first 10 rows.
  - Mapping: target table (not `zzzzsys_…`), auto-mapping by name (common column prefix, German / English synonyms, similarity), CSV column,
    fixed value or generated nuID() per column; date format per column (detected; also Unix timestamp and Excel serial number); decimal
    separator (detected, thousands only in groups of three – no silently wrong numbers); yes/no → 1/0; length, required and type checks;
    live preview of the converted values.
  - Modes: insert, update existing (key column), update or insert; empty → NULL or empty text; trim; created/updated audit columns.
  - **Check**: complete trial run in a transaction that is rolled back – exact counts and problems (also database errors like duplicate keys),
    downloadable as CSV. Import: **all or nothing** (default, one transaction) or skip faulty rows (savepoint per row).
  - Save / load the configuration as JSON (matched by column names). Temp file private, outside the web root, deleted after the import.
    Log events CSV imported / CSV import failed. Setting `$nuConfigImportMaxMB` (default 20).

## 0.8.64 – prompt generator
- New **Prompt generator** (Forms toolbar, start page tile, Admin tools card; rights on nuBuilder's form `nupromptgenerator`), like nuBuilder's,
  stored in `zzzzsys_prompt_generator` (shared with nuBuilder, created if missing). nuBuilder Next does **not** call an AI – the prompt is copied.
  - Prompt, Languages, Scopes, Topics, Tables (column list with types, NOT NULL, defaults, keys – MySQL, MSSQL; no data), Instruction,
    Code (only for saving), Description, Template. Lists stored as JSON arrays of nuBuilder's codes.
  - **Complete prompt** next to the fields, updated while typing (instruction → context → request last), Copy button, character and token count.
  - Magic wand: suggests topics, languages and scopes from words in the prompt (English and German) – no AI.
  - Improved notes (parameterised nuRunQuery, nuDisplayError in Before Save …), new scopes After Delete and SQL, language SQL Server.
  - List with search, Template filter, Print / CSV; Clone (new code `…_2`), Delete; prefill via `?p=prompts&id=new&table=…&scope=…&lang=…`.

## 0.8.63 – forms list: coloured form types
- Forms list: the Type badge has its own colour per type – Browse and edit blue, Browse cyan, Edit green, Launch amber, Subform violet
  (light and dark theme; classes `nuFormType-…`). Subform descriptions are blue like the others; with the builder right a subform row opens
  the form builder (subforms cannot run on their own).

## 0.8.62 – user form: welcome e-mail
- User form: new switch **Send welcome e-mail** (when e-mail is set up). After saving, the user gets the login name and a personal
  link to set the password (valid `$nuConfigWelcomeLinkHours`, default 72 hours, once) – no password in the e-mail. A new user then needs no
  password in the form (random unknown one until the link is used); an e-mail address is required. Like nuBuilder's After Save:
  own procedure `nu_send_welcome_email` first, else e-mail template `nu_send_welcome_email` (clone of nuBuilder's `nu_send_welcome_email_template`; `nu_welcome_email` also works; user's language first), else a built-in text in the
  user's language. Placeholders: `#sus_…#` fields, `#SET_PASSWORD_URL#`, `#SET_PASSWORD_HOURS#`, `#LOGIN_URL#`, `#NUNEXT_URL#`, `#NUBUILDER_URL#`,
  `#PASSWORD_MIN_LENGTH#`, `#check_password#` (old templates). Values are HTML-escaped in templates. Log events Welcome e-mail sent / failed.

## 0.8.61 – user form: password generator
- User form: new button (magic wand) next to the password field opens a **password generator**: password with New and Copy buttons,
  strength bar (bits), length 8–64 (slider and number; at least `$nuConfigPasswordMinLength`), switches for upper case, lower case, numbers,
  symbols and "avoid look-alike characters" (0 O o 1 l I |). At least one character of every chosen kind, secure random numbers
  (crypto.getRandomValues, no bias), symbols that are safe to paste (no quotes, backslash, < >). **Use password** fills password and
  confirmation and copies it to the clipboard. Created in the browser; settings remembered per browser. Only with the Save right.

## 0.8.60 – user form: full name fills first and last name
- User form: changing **Full name** fills First name and Last name for a new user ("Anna Maria Muster" → Anna Maria / Muster,
  "Muster, Anna" → Anna / Muster); parts typed by hand are kept. Existing users: the parts change only on request – type `*` into
  First or Last name. With an empty full name, it is built from first and last name (and follows them until typed by hand).
  The full name is tidied to single spaces. Functions `nuUserSplitFullName()` and `nuUserSetNameParts()` in assets/js/nuuser.js.

## 0.8.59 – user form: Full name, required
- User form: "Display name" (`sus_name`) is now called **Full name** (German "Vollständiger Name") and is required (red *).
  Existing users without one need it the next time they are saved in nuBuilder Next; nuBuilder is not affected.

## 0.8.58 – lower list rows
- nuBuilder Next's list tables (Users, Access levels, Forms, Procedures, Log, Items, Translations, Files …): cell padding above and below
  .5rem instead of .8rem – rows about 10 px lower (users list: 49 px instead of 58 px). Header row and form browse lists unchanged.

## 0.8.57 – search fields without label
- All list pages (Users, Access levels, Forms, Procedures, Permission items, Log, Debug, Items, Translations, E-mail templates, Files, Formats,
  e-mail log) and form browse lists: the "Search" label above the search field is gone; the field shows "Search…" as placeholder.
  The former hints (e.g. "Login, Name, E-Mail …") show as tooltip on the field.

## 0.8.56 – users list: light blue access level badge
- Users list: the access level badge is light blue (background #eaf4ff, border #dcd7ff; darker blue in the dark theme). Class `nuAccessBadge`.

## 0.8.55 – Admin tools: clickable cards
- Admin tools: the Update, Sample data and Compatibility check cards no longer have buttons – the whole card opens the page
  (hover effect and arrow like the start page tiles). The InnoDB card keeps its Convert button (it runs an action).

## 0.8.54 – Update page: Check package only with a file
- Admin tools → Update: the **Check package** button appears only once a zip file is chosen (and hides again when the choice is cleared).

## 0.8.53 – code editor toolbar: # button same size
- Code editor toolbar: the # button (hash variables) has the same size and vertical position as the other tool buttons (Undo, Find, Format …).

## 0.8.52 – users list: Clone instead of Edit
- Users list: the Edit (pencil) button in each row is gone – clicking the row opens the user. In its place a **Clone** button
  (with the Clone right) opens a copy of that user, as Clone in the user form. Delete stays.

## 0.8.51 – procedures, permission items, log, debug: search and filter like the users list
- Procedures, Permission items, Log and Debug: search button at the right end of the search field (searches on click, Enter as before);
  the filters (Procedures: group, status · Permission items: group · Log: event, user, from, to · Debug: flag, user, from, to) are hidden at first
  and shown with the filter button (funnel) right of the search button – open and blue when one is set. The separate Filter buttons are gone;
  text and date filters apply with the search button or Enter. New: × (reset) when a search or filter is set.

## 0.8.50 – forms list: search and filter like the users list
- Forms list: search button at the right end of the search field, the separate Filter button is gone; the Type filter is hidden at first
  and shown with the filter button (funnel) right of the search button – open and blue when a type is set. × (reset) when a search or type is set.
- Users, Access levels and Forms share the new helpers `nu_list_search()` and `nu_list_reset()` (core/nulayout.php).

## 0.8.49 – start page tiles: normal weight
- Start page of the globeadmin: the tile names (Users, Access levels, Forms …) keep the larger size but are no longer bold (font weight 400).

## 0.8.48 – access levels list: search and filter like the users list
- Access levels list: search button at the right end of the search field (searches on click, Enter as before), the separate Filter button is gone.
  The Group filter is hidden at first and shown with the filter button (funnel) right of the search button; when a group is set it stays open
  and the button is blue. The × (reset) shows when a search or group is set.

## 0.8.47 – users list: filters behind a button
- Users list: the Access level and Status filters are hidden at first; the filter button (funnel) right of the search button shows and hides them.
  When one of them is set, they stay open and the button is blue (filled funnel).

## 0.8.46 – print view: Copy instead of Print
- Print view (the new tab from a list's Print button): the Print button is replaced by **Copy** – it puts the table on the clipboard
  as HTML (pastes as a table into Excel, Word, e-mail) and as tab-separated text; only the visible columns. The button shows "Copied" for a moment.
  Printing still works with the browser's print command (Ctrl+P). Export CSV stays.

## 0.8.45 – Print and CSV like nuBuilder
- Lists (nuBuilder Next's own lists and form browse lists): only a **Print** button – it opens the list as an HTML table in a new tab
  (no automatic print dialog any more; the form's header, buttons and pager are not shown there). The separate CSV button is gone.
- On that page: **Print** prints the table, **Export CSV** opens a dialog – delimiter (semicolon, comma, tab, pipe; default `$nuConfigCSVSeparator`),
  file name, column titles in the first row, UTF-8 BOM for Excel – and then starts the download. The choices are remembered per browser.
- `?p=…&export=csv` and `?p=formexport` take the options as `sep`, `head`, `bom`, `name` (without them: as before).

## 0.8.44 – users list: department and team once when equal
- Users list: when department and team are the same (ignoring upper/lower case), the column shows the value only once ("Sales" instead of "Sales / Sales").

## 0.8.43 – users list: new column order
- Users list: columns Name, Department / Team, Access level, Login name, E-mail. The name is the link to the user and the default sort.
  "Valid until" is no longer shown (the Status filter "Expired" stays; Print and CSV still contain the date).
  E-mail only on large screens (from 992 px), not on phones and tablets. Print and CSV use the same column order.

## 0.8.42 – phones: list pages no longer wider than the screen
- Phones: on list pages (Users, Access levels, Forms …) the page could be swiped sideways and down into empty space.
  Cause: the hidden "Actions" column header (`.visually-hidden`, absolutely positioned) escaped the table's scroll box and widened the page.
  `.table-responsive` is now `position: relative`, so only the table scrolls sideways inside its card.

## 0.8.41 – Admin tools: tool cards only when missing
- Admin tools: the phpMyAdmin and Tiny File Manager cards only appear while the tool is not installed (with the folder to copy it to);
  installed tools open from the start page tiles and the user menu as before. The note "Opens in a new tab …" is gone with them.

## 0.8.40 – start page tiles without counts
- Start page of the globeadmin: the tiles no longer show record counts (no COUNT queries on opening the page);
  the tile names (Users, Access levels, Forms …) are larger and bold, the short hint stays below.
  Other users with rights on Users / Access levels still see the counts.

## 0.8.39 – globeadmin session timeout, simpler login screen
- New setting `$nuConfigSessionTimeoutGlobeadmin` (minutes, default 720 = 12 hours): inactivity timeout for the globeadmin.
  Everybody else keeps `$nuConfigSessionTimeout` (default 120); a globeadmin acting as a user gets the user timeout.
  Applies to the sign-out, the list on *Log → Logged-in users* (its hint shows both values) and the phpMyAdmin / File Manager logins.
- PHP keeps idle sessions at least as long as the longer timeout (`session.gc_maxlifetime`; PHP's default of 24 minutes ended sessions early).
- Login screen: the line "Please sign in with your nuBuilder account." is gone.

## 0.8.38 – tabs like nuBuilder, modernised
- All tabs (form tabs at runtime and every nuBuilder Next page): each tab a separate rounded box with border and light grey background, small gap;
  the active tab is white with blue bold text and a blue line on top, joined to the content below. Hover: darker grey, blue text. Dark theme included.

## 0.8.37 – users list: search button in the field
- Users list: the search icon sits at the right end of the search field and searches when clicked (Enter as before).
  The Filter button is gone – Access level and Status filter at once; the × (reset) shows when a filter is set.

## 0.8.36 – list pages as one card
- List pages (Users, Access levels, Log, Debug, Items, Procedures, Permission items, Forms; filters + table on Translations and the e-mail log):
  one card with the title and buttons in its header, the filters below (small uppercase labels), then the table and the footer (unchanged).
- Tables: thin dividers between rows instead of stripes, roomier cells, header band #f8fafc with lines above and below, accent tint on hover
  for rows that open something. Phones: cells stay on one line, the table scrolls sideways.
- Users list: row buttons Edit (pencil) and Delete as small square buttons (Clone stays in the user form).

## 0.8.35 – user form: Person first
- User form: the Person card comes first (left), Login & access second (right; below on small screens).

## 0.8.34 – softer border on list toolbar buttons
- Print, CSV and the link buttons above lists (Permission items on Users; Snippets, Procedures, Items, Files, Translations, Formats on Forms):
  border #c9d1d8 (dark theme #3a4652). Class `nuToolBtn`.

## 0.8.33 – globeadmin: only Home in the top bar
- The globeadmin's top bar shows only Home; Users, Access levels, Forms, Log, E-mail and Notes are reached through the tiles on the start page.
  Other users keep their menu entries.

## 0.8.32 – list tables: zebra stripes and hover
- All list tables (nuBuilder Next lists, form browse lists, "My forms" on the start page) after the table style specification:
  no lines between rows, every second row with a light stripe (`rgba(127,140,155,.09)`), rows that open something get an accent tint on hover
  (light `rgba(47,111,206,.12)`, dark `rgba(77,159,255,.14)`); other rows no hover. Header: same layout, colours from the spec
  (background #f4f6f8 / #0f1419, text #5b6773 / #8b98a5, bottom line #d7dde2 / #2c3742). Subform grids and editing tables are unchanged.

## 0.8.31 – Database and File Manager tiles
- Start page of the globeadmin (MySQL): tiles **Database** (phpMyAdmin) and **File Manager** (Tiny File Manager) – they open the tool in a new tab
  as the user menu does. Not copied yet → the tile says so and opens Admin tools.

## 0.8.30 – start page tiles for the globeadmin
- Start page of the globeadmin: besides Users and Access levels also tiles for Forms, Procedures, Permission items, Log (opens Debug),
  E-mail, Notes, Logged-in users and Admin tools – each with its count and a short hint (the top menu stays as it is).

## 0.8.29 – label menu for the globeadmin
- Globeadmin, edit form (not nuBuilder system forms): a click on an object's label opens a menu, as in nuBuilder:
  - **Object: <id>** – click copies the object id to the clipboard (on http without clipboard access: shown selected in a prompt)
  - **Properties…** – opens the object in the form builder (new tab, `?p=builder&f=<form>&obj=<object id>`)
  - **Rename…** – new label
  - **Actions** → **Delete** (after a confirmation; the table column stays) · **Move to tab** → the other tabs of the form
  - **Access** (Editable, Read only, Hidden, Hidden for users, Hidden for users / read only for globeadmin) · **Align** (Left, Center, Right) ·
    **Validation** (None, No blanks, No duplicates, No blanks / no duplicates) – the current value is bold with a check mark
- Changes are saved through the builder API (rights on `nuform`) and the form reloads; unsaved record changes are asked about first.
- Submenus open on hover, by click (touch) and with the arrow keys; Esc closes a submenu, then the menu. Other users: labels work as before.

## 0.8.28 – Debug first in Log
- Menu Log: tabs in the order Debug · Log · Logged-in users; the menu entry opens Debug (users without Debug rights get the Log).

## 0.8.27 – no Browse tab for edit and launch forms
- Form settings: the Browse tab is hidden for the types Edit and Launch (also right after changing the type). Its values stay unchanged.

## 0.8.26 – taller code editors in the builder
- Form settings → Browse: the browse SQL editor is about 16 lines high (was 3 – 4). All builder code editors now start at the height
  their field asks for (e.g. Code panel 18 lines, HTML 8) and still grow with the content up to 62 % of the window.

## 0.8.25 – form settings in tabs
- Form builder → Form settings: two tabs, **General** (description, code, type, group, status, table, primary key, breadcrumb, layout) and
  **Browse** (browse SQL, rows per page, form that opens the records). The open tab stays open after saving; one Save stores both tabs.

## 0.8.24 – full screen code editor, no record count above lists
- Code editor toolbar (form builder, procedures, double-click editor): new button **Full screen** (also F11; Esc or F11 ends it).
  Builder and procedures: label, toolbar and editor fill the window. Double-click editor: the dialog becomes full screen (the separate
  button in its header is now in the toolbar; Esc still closes the dialog).
- The number of records above lists (under the title, in the form browse search bar, e-mail log, translations) is gone – the list footer shows it.
  The print view of a form list keeps it.

## 0.8.23 – list footer
- Every list (form browse, users, access levels, log, debug, e-mail log, items, files, translations, procedures, permission items) has the same
  footer: "Total: N records" · ‹ Previous | Page x / y | Next › · "N per page". Always shown – also with only one page – and sticky at the
  bottom of the window while the list is longer than the screen. On phones the words Previous / Next / records are left out.
- New helper `nu_list_footer()` in `core/nulayout.php` (replaces the page-number pagination on these pages).

## 0.8.22 – visibility and enabling as in nuBuilder
- Ported from nuBuilder (nucommon.js) and adapted to nuBuilder Next's form: `nuObjectComponents()`, `nuEnable(id, enable)`, `nuDisable()`,
  `nuReadonly(id, readonly = true)`, `nuShow(ids, visible, openTab)`, `nuHide()`, `nuRemove()`, `nuIsVisible()`, `nuIsHidden()`, `nuIsEnabled()`,
  `nuIsDisabled()`, plus `nuSetFocus()` and `nuSelectRemoveEmpty(id, setIndex)`.
- Hide / show: every object has a wrapper `#nuw_<id>` (label + control); `nuHide()` gives it the class `nuHidden`, `nuShow()` removes it.
  It stays hidden when tabs change (nuBuilder's `data-nu-tab="x…"` marker is not needed, `openTab` is accepted and ignored).
  Subform cells without a wrapper hide their parts. `nuShow()` also shows objects hidden by the access setting or by `$().hide()`.
- Lookups: code, button and description together. Tom Select fields are enabled / disabled with their select.
- `nuReadonly()`: text fields read only (copyable); selects, checkboxes, buttons and files cannot be read only and are disabled.
  `nuReadonly(id, false)` undoes it. `nuDisable()` calls nuBuilder's hook `nuOnDisableGlobal(id, $component)` (return false = keep usable).
- `nuIsDisabled()` is also true for fields read only by the object's access setting.
- `nuSetValue(id, value, method, change)`: `change === false` sets the value without a change event. `nuSetPlaceholder(id, text, translate)`:
  without text the label is used. `nuSetLabelText(id, text, translate)`.
- `nuSetFocus()`: opens the tab of the object first; lookups get the focus on the code field.

## 0.8.21 – nuBuilder jQuery plugins
- Form runtime: nuBuilder's jQuery plugins (`jQuery.fn.extend` from nucommon.js) – `$('#id').nuEnable()`, `.nuReadonly()`, `.nuDisable()`, `.nuShow()`,
  `.nuHide()`, `.nuRemove()`, `.nuSelectRemoveEmpty()`, `.nuGetValue()`, `.nuSetValue()`, `.nuGetText()`, `.nuSetText()`, `.nuGetHTML()`, `.nuTranslate()`,
  `.nuRemoveFormatting()`, `.nuIsVisible()`, `.nuIsHidden()`, `.nuIsDisabled()`, `.nuIsEnabled()`, `.nuSetFocus()`, `.nuSetPlaceholder()`,
  `.nuSetLabelText()`, `.nuTogglePassword()`. Each calls the global function with the element id, as in nuBuilder (replaces the simple `.nuHide()` / `.nuShow()`).
- `nuRemove()`, `nuSelectRemoveEmpty()` and `nuSetFocus()` are not ported yet: they write a console warning until they follow.

## 0.8.20 – less repetition in page headers
- Breadcrumbs no longer repeat the current page (it is the heading right below) – only the way back is shown, e.g. "Users" above "sample_ben".
  Applies to all nuBuilder Next pages with breadcrumbs (not the form runtime, which has its own).
- User form: "ID …" is only shown when the record id differs from the login name.

## 0.8.19 – no footer
- The footer "nuBuilder Next <version> · MySQL" below every page is gone. The version stays visible for the globeadmin under Admin tools (Update) and in the form options menu (Version).

## 0.8.18 – start page
- Start page of the globeadmin: the sentence "You have unrestricted access." is gone (the Globeadmin badge stays).

## 0.8.17 – act as user (globeadmin)
- The globeadmin can work as another user: **Act as user** in the user form (next to Clone) and in each row of Log → Sessions (nuBuilder Next and nuBuilder
  sessions). The globeadmin chooses each time: **View only** (no save / delete / clone / new, no procedures, no form posts – checked on the server)
  or **Full access** (after a confirmation; everything counts as the user).
- Bar on every page (blue = view only, red = full) with **Back to globeadmin** (also in the user menu); returns to the page where it started, no new login.
- Any user, also expired users and users with two-step login. Blocked while acting: change password, security page. The user deleted or
  given a new password meanwhile → back to the globeadmin.
- Log: `impersonate_start` / `impersonate_end` (target, mode, minutes); entries written while acting carry `acting_globeadmin`. Sessions page marks the session.
- New files: `core/nuimpersonate.php`, `pages/nuimpersonate.php`.

## 0.8.16 – options menu on touch devices
- Phones and tablets without mouse (no Ctrl key): the form's options menu lists the actions without the keyboard shortcuts.

## 0.8.15 – menu button focus
- The menu (hamburger) button on small screens no longer shows Bootstrap's thick focus ring after a tap; keyboard focus shows a thin ring.

## 0.8.14 – permission items
- **Users → Permission items** (`index.php?p=permissions`, rights of nuBuilder's form `nupermissionitem`): list (search, group, number of users, Print / CSV)
  and editor – ident (unique), group, description, the users who have it (add / remove directly), "Used in code", clone, delete (removes it from all users).
- **User form**: new card *Permission items* – tick the items of the user, grouped, with search and All / None. Saved with the user, copied by Clone, removed with the user.
- Same tables as nuBuilder: `zzzzsys_permission_item` and `zzzzsys_user_permission` (`upe_ident` = item id, `upe_active` = '1'). Created when missing;
  now also in `install/schema_mysql.sql` / `schema_mssql.sql`. Unticking deletes the row (nuBuilder's subform delete); rows nuBuilder Next does not know stay.
- nuBuilder functions: PHP `nuGetUserPermissions($userId = null)`, `nuUserHasPermission($item, $userId = null)`; JavaScript `nuUserPermissions()`,
  `nuUserHasPermission(item, userOnly = false)`. The globeadmin has every item (as nuBuilder). `#USER_PERMISSIONS#` as before.
- Log: `permission_created` / `_changed` / `_deleted` / `_users`, `user_permissions` (added / removed idents).
- Sample data (version 5): 3 items `sample_order_status`, `sample_export`, `sample_discount` for Ben, Carla, Dario and Eva; the order form disables
  the status without `sample_order_status` (Before Save checks it as well); the procedure `sample_hello` shows the user's items. Click *Refresh* under Admin tools → Sample data.
- New files: `core/nupermission.php`, `pages/nupermissions.php`, `assets/js/nupermissions.js`, `assets/js/nuuser.js`.

## 0.8.13 – password button
- The show / hide password button (user form, change password, reset password) has the same border colour as the input beside it, in light and dark theme.

## 0.8.12 – code formatter and editor toolbar
- Every code editor (double-click editor, form builder, procedures) has a toolbar: **Undo / Redo**, **Search** (<kbd>Ctrl</kbd>+<kbd>F</kbd>),
  **Replace** (<kbd>Ctrl</kbd>+<kbd>H</kbd>), **Toggle comment** (<kbd>Ctrl</kbd>+<kbd>/</kbd>), **Show spaces and tabs**, **Format** (<kbd>Shift</kbd>+<kbd>Alt</kbd>+<kbd>F</kbd>).
  Read-only editors show only Search and Show spaces. Formatting is one undo step.
- Formatters as nuBuilder's `nuace.php` (same options): js-beautify for JavaScript, HTML and CSS; sql-formatter for SQL (MySQL or T-SQL, after `$nuConfigDBType`);
  PHP with Prettier + @prettier/plugin-php (PHP 8.1, 4 spaces, single quotes, 1tbs). Code without `<?php` stays without it.
- Hash variables (`#RECORD_ID#` …) survive formatting (they would otherwise be treated as comments in PHP / MySQL). Code with a syntax error is not changed – a message says why.
- The formatter scripts are loaded only on the first click on Format (no extra load on normal pages; works on the strict CSP pages).
- New files: `assets/js/nu/nucodetools.js`.
- New vendor files (included in this zip): `assets/vendor/formatter/` (beautify.min.js, beautify-css.js, beautify-html.min.js, sql-formatter.min.js – from nuBuilder's
  `third_party/formatter`; prettier-standalone.js 3.x and prettier-plugin-php.js 0.25 – MIT, licences beside them) and
  `assets/vendor/codemirror-5.65.21/codemirror-addons.js` (CodeMirror's comment, dialog, searchcursor, search and jump-to-line add-ons, MIT).

## 0.8.11 – procedures
- **Forms → Procedures** (`index.php?p=procedures`, rights of nuBuilder's form `nuprocedure`): list (search, group, status, Print / CSV) and editor like
  nuBuilder's procedure form – tabs PHP · JS · Access levels · Usage · History.
- PHP tab: code, description, group, category, status (active / draft / archived), launch from, run (hidden / new tab); CodeMirror with the `#` menu and
  "Insert snippet" (PHP / JavaScript code snippets); test run of the saved version: *Hidden* shows result, returned JavaScript, debug; *New tab* shows the output.
- JS tab: `nuOnProcedureRun()` runs before a test run from this page when "Active" is set (as in nuBuilder): `nuSetProperty()` passes values (`#name#`),
  `return false` cancels, `nuRunThisProcedure()` runs it later.
- Access levels: everyone (`sph_global`), demo access, the access levels that may run it (`zzzzsys_access_php`).
- Usage: run / display / select / lookup objects that use it, and form code, events and procedures that name it in quotes. Delete is blocked while objects use it.
- Clone (copies access levels; a template's copy loses "_template", as in nuBuilder). Templates and system procedures are read-only outside developer mode.
- History: every change made here is logged with old / new values (PHP and JavaScript code side by side), access changes and test runs.
- Form events (`<form>_BE` …) and lookup After Browse code stay in the form builder and are not listed; codes ending in `_BB` … `_AB` are refused.
- New files: `core/nuprocedure.php`, `pages/nuprocedures.php`, `assets/js/nuprocedures.js`.

## 0.8.10 – builder preview can be hidden
- Form builder: button in the preview header hides / shows the preview. Hidden on wide screens, the settings panel takes the space;
  on small screens only the header bar stays. The choice is stored in the browser (localStorage `nunext-builder-preview`);
  without a stored choice the preview starts hidden below 992 px. "Arrange" (Ctrl+Shift+A from a form) always shows it.

## 0.8.9 – Print and CSV on all lists
- Users, Access levels, Forms, Log, Debug, Files, Items, Translations, E-mail templates, Formats and the E-mail log have **Print** and **CSV**
  buttons, like form browse lists: current search, filters and sort, all rows (print up to 5,000, CSV up to 50,000).
- Right: "Print" (`slf_print_button`) of the matching nuBuilder form (`nuuser`, `nuaccess`, `nuform`, `nunextlog`, `nudebug`, `nufile`, `nuitem`,
  `nutranslate`, `nuemailtemplate`, `nuformat`, `nuemaillog`); the globeadmin always. Without it the buttons are hidden and `&export=` is refused.
- Print opens a printable page in a new tab and starts printing; CSV is UTF-8 with BOM, separator `$nuConfigCSVSeparator` (default `;`).
- Exports are logged (`browse_exported`). New file: `core/nulistexport.php`.

## 0.8.8 – confirm dialog default
- The shared confirm dialog's default button is now a neutral "OK"; only dialogs that delete something show the red "Delete"
  (they set `data-confirm-ok` / `data-confirm-class`). A dialog that forgets to name its button can no longer say "Delete".
- Note: the update page's dialog comes from the version that is running – updating from 0.8.4 or older still shows "Delete" once.

## 0.8.7 – install scripts
- `install/schema_mysql.sql` and `install/schema_mssql.sql` create `zzzzsys_file` (Files) and `zzzzsys_translate` (Translations) like nuBuilder.
- Databases installed with older scripts: the Files page, Translations and the sample data create the missing table themselves;
  image objects show no picture instead of an error while the table is missing.

## 0.8.6 – buttons on top
- User and access level pages: Back and Save sit in the toolbar next to Clone / Delete (and Reset 2FA); the bar at the bottom is gone.
  Save turns red on unsaved changes, as on forms. Enter in a field still saves.

## 0.8.5 – confirm dialogs
- Confirm dialogs say what they do: "Convert all to InnoDB", "End session", "Install", "Roll back", "Reset 2FA", "Refresh" … –
  "Delete" (red) only where something is deleted. Forms set it with `data-confirm-ok` / `data-confirm-class`.

## 0.8.4 – hash variables
- New hash variables as in nuBuilder 4.9: `#nu_date#`, `#nu_date_time#`, `#nu_time#`, `#nu_year#`, `#nu_month#`, `#nu_day#`, `#nu_hour#`, `#nu_minute#`,
  `#HOME_ID#`, `#LANGUAGE#`, `#DEV_MODE#` (`$nuConfigDevMode`, globeadmin; also `nuDevMode()`), `#USER_PERMISSIONS#`,
  `#OBJECT_ID#` in display / select SQL, `#ROW#` in `nuSetFormValue('#ROW#field', …)` of lookup After Browse code (sets the field of the same subform row).
- Values stay escaped for SQL / PHP / HTML (difference to nuBuilder, on purpose).
- Code editors (form builder and double-click editor): `#` button for SQL, PHP and HTML – every variable with a description, the fields of the form
  (also when editing nuBuilder's form / object / PHP records) and your hash cookies; search, click or Enter inserts at the cursor.
- Fix: Setup → Header is output like nuBuilder does – as JavaScript in `<script id="nuheader">` (HTML via `</script> … <script>`), followed by
  Setup → Style. Before, a nuBuilder header was shown as text at the bottom of every form and `nuLoadEditGlobal` & co. were not defined.
  A header that starts with a tag (`<script>`, `<link>` …) is output unchanged.
- `nuEventName()` (JavaScript) added.
- Sample data version 4: lookup After Browse with `#ROW#` on the order items, a display object with the new variables; hash cookie demo on the start page.
- New file: `assets/js/nu/nuhashvars.js`.

## 0.8.2 – sample data
- **Admin tools → Sample data** (globeadmin): install, refresh, remove a sample application; new passwords for the sample users.
- 7 forms (codes `sample_…`, ids `samplehome`, `samplecustomer`, `sampleproduct`, `sampleorder`, `sampleorderitem`, `sampleall`, `sampleallline` –
  no underscore after "sample" because nuBuilder splits PHP hook ids like `sampleorder_BS` at "_"):
  launch form, nuBuilder positions / auto / grid layout, tabs, browse formats, lookup, grid and form subforms, calc, display, iframe,
  every input type, formats, access settings, JavaScript events, BB/BE/BS/AS/BD PHP hooks, audit columns.
- 5 access levels (`sample_viewer`, `sample_editor`, `sample_manager`, `sample_sales`, `sample_secure` with 2FA) and 5 users (random passwords, shown once).
- 9 formats, 2 procedures, an e-mail template, 3 code snippets, a picture in Files; tables `sample_customer`, `sample_product`, `sample_order`,
  `sample_order_item`, `sample_all`, `sample_all_line` with data.
- Stored in nuBuilder's format: tested by opening, logging in and saving in nuBuilder 4.9 on a database from `nubuilder4.sql`.
- Remove deletes everything sample (and rights of other access levels on sample forms) and drops the sample tables; blocked while other users
  have a sample access level. A newer sample version (`NuSample::VERSION`) shows "update available" → Refresh.
- Fix: calc objects are calculated when an edit form opens (as nuBuilder does), without marking the form as edited.
- New files: `core/nusample.php`, `pages/nusample.php`.

## 0.8.1 – installer
- **First run**: while `nuconfig.php` (or `NU_CONFIG`) is missing, every page shows a step-by-step installer:
  Start (server check, setup token) → Database → Content → Administrator → Options → Install.
- **Who may install**: the setup token from `_install/setup-token.txt` (proves file access to the server); requests from the server itself
  (localhost, no proxy headers) skip it; fallback when the token cannot be written: an empty `install.allow` in the nuBuilder Next folder.
  10 wrong tokens → locked for 15 minutes. Token, counters and `install.allow` are removed after the install.
- **Database**: MySQL/MariaDB or MSSQL, test connection, optionally create the database; nuBuilder's `nuconfig.php` next to nuBuilder Next pre-fills it.
- **Content**: existing nuBuilder database → connect only; empty database → nuBuilder's `nubuilder4.sql` (from the nuBuilder folder, MySQL)
  or nuBuilder Next's install scripts; MyISAM is turned into InnoDB while importing; a database with other tables needs a confirmation.
- **Administrator**: globeadmin name/password in plain text in `nuconfig.php` (as nuBuilder), e-mail, optional 2FA; password strength meter.
- **Install** writes `nuconfig.php` from `nuconfig-sample.php` (new secret key, time zone, timeout, base URL, shared login), creates nuBuilder Next's
  tables and runs the database steps. Folder not writable → download / copy the shown file, then "Check again".
- Once `nuconfig.php` exists the installer is off. `_install/` and `install.allow` are never touched by updates and not in the package.
- New files: `core/nuinstall.php`, `pages/nuinstall.php`, `assets/js/nuinstall.js`.

## 0.8.0 – updates from the browser
**Admin tools → Update** (globeadmin):
1. Choose the `nunext.zip` → *Check package*. Nothing changes yet. The page shows the version change, how many files are changed / new /
   unchanged, which old files will be deleted, and what's new (from this README).
2. *Install* (after a confirmation):
   - checks the package: nuBuilder Next manifest (`nunext-manifest.json`), safe paths, the SHA-256 checksum of every file, newer version
     (older or the same only with "Install anyway"), PHP version; and the server: zip extension, writable folders, disk space;
   - unpacks it into a temporary folder outside the web root;
   - backs up the current program files and nuBuilder Next's own tables (`zzzzsys_nunext_*` as JSON) into `_backup/nunext-<version>-<time>-<random>.zip`;
   - switches on maintenance mode – users get "nuBuilder Next is being updated", the globeadmin keeps working; it ends by itself after 15 minutes;
   - copies the files (each one written next to its target and renamed over it), deletes files of the old version that the new one no
     longer has (also the old file names from before 0.7.2), resets OPcache;
   - if copying fails, the backup is put back automatically.
3. The next page runs with the new code: database steps (numbered, each applied once and recorded in `zzzzsys_nunext_migration`),
   maintenance mode off, "Updated from … to …" with what's new.

Never touched: `nuconfig.php`, `third_party/` (phpMyAdmin, Tiny File Manager), `_backup/`. `assets/vendor/` and `lib/` are only replaced when a
package contains them and never deleted – TinyMCE and the other libraries you copied stay.
Backups: list with download, *Roll back* (puts the program files of that version back; the current ones are backed up first; database
changes stay) and delete; *Back up now* for a manual backup. Make a full database backup separately (phpMyAdmin / your hoster).
`$nuConfigBackupPath` puts backups elsewhere (best outside the web root; on nginx `.htaccess` does not protect `_backup/` – the file names
contain 16 random characters). The database steps also run after a manual update, with the globeadmin's next login.

## 0.7.4 – keyboard shortcuts and options menu
Form pages have nuBuilder's **Ctrl+Shift** shortcuts and an **Options** menu (⋮ in the toolbar) that lists them – only what exists in nuBuilder Next
and what the user may use (buttons on the page, rights, globeadmin):

| Key | Edit form | List (browse) | Who |
|---|---|---|---|
| S | Save | Search | save right / everyone |
| C, Y | Clone, Delete | – | clone / delete right |
| A | Arrange objects (builder) | Add record | rights on `nuform` / create right |
| H | Add object (builder) | – | rights on `nuform` |
| F, O | Form properties, object list (builder) | same | rights on `nuform` (not for nuBuilder's own forms) |
| P | – | Print | print right |
| R | Refresh | Refresh | everyone |
| ? | Help (documentation) | – | everyone |
| ← → | Previous / next tab | Previous / next page | everyone |
| Home, End | – | First / last page | everyone |
| 1–9 | – | Column in / out of the search | everyone |
| D | nuDebug results | same | rights on `nudebug` |
| E, Q | Database (phpMyAdmin), File Manager | same | globeadmin, when installed |
| J | Sessions (logged-in users) | same | globeadmin |
| M, V, X | Form info, version info, form properties as JSON | same | globeadmin |
| Q | Change password | – | users (not globeadmin) |
| L | Log out (asks first) | same | everyone |

Not in nuBuilder Next and therefore left out: Cloner (Z), Backup (B), Setup (U), Prompt generator (K), object grid (G), search list (C in lists).
The builder opens in a new tab (`?p=builder&f=…&open=arrange|add|form|objects`).
**Mac**: Control+Shift (shown as ⌃⇧) works for every shortcut. Cmd+Shift works as well, except where macOS or the browser keeps the
combination for itself (e.g. ⌘⇧Q logs out of macOS, ⌘⇧C opens Chrome's element inspector, ⌘⇧? opens the Help menu).

## 0.7.3 – code editor on textareas
Double-click on a textarea with code opens the code editor (CodeMirror, bundled – nothing to copy) in a large dialog:
syntax highlighting for PHP, SQL, JavaScript, HTML and CSS, line numbers, full-screen button, **OK** / Ctrl+Enter / Ctrl+S writes the code back
(the form becomes "edited"), Cancel / Esc asks before discarding changes. Read-only fields open read-only.
Which textareas: the nuBuilder rule (class `js`, `sql`, `php`, `html` or `css` – also what `nuACEInitDblClickHandlers()` binds) and nuBuilder's
code columns, in any form: `sph_php`; `sfo_browse_sql`, `sob_select_sql`, `sob_display_sql`, `sse_sql`; `sfo_javascript`, `sfo_browse_javascript`,
`sfo_edit_javascript`, `sev_javascript`, `sph_javascript`, `sob_input_javascript`, `sob_lookup_javascript`, `sob_html_javascript`; `set_header`,
`sob_html_code`; `sfo_style`, `set_style`, `itm_css`; code snippets (`cot_source_code`, language from `cot_language`). Code fields use a monospace font.
`nuOpenAce(lang, id)` opens the same editor; forms that bind their own double-click (as nuBuilder's do) still get one editor.

## 0.7.2

### Compatibility check – Admin tools → *Compatibility check* (`?p=compat`, globeadmin)
Scans the application's code – form JavaScript (all / browse / edit), object events, lookup JS/PHP, HTML objects, the setup header,
procedures – for `nu…(` calls and shows per function: **supported**, **stub** (exists, does nothing yet), **missing** (nuBuilder function not
in nuBuilder Next), **unknown** (not a nuBuilder function) or **your own** (defined in your code or `$nuConfigIncludePHP`), with the number of calls
and where they are (links to the builder). The supported list is read from the runtime itself, so it is always current. JavaScript that PHP
writes with `nuAddJavascript()` counts as JavaScript.

### More nuBuilder JavaScript functions
- **Hooks**: `nuOnLoad(formId, formCode)` (and `nuLoadBrowseGlobal` / `nuLoadEditGlobal` from the setup header), `nuOnTabSelected`,
  `nuOnBeforeGetBreadcrumb`, `nuBeforeAddActionButtons`, `nuSelectObjectRefreshed`, `nuDisplayObjectRefreshed`, `nuOnSearchAction(Global)`.
- **User**: `nuUserId`, `nuUserLogin`, `nuAccessLevelId`, `nuUserCode`, `nuUserTeam`, `nuUserDepartment`, `nuUserPosition`, `nuUserFirstName`,
  `nuUserLastName`, `nuUserAdditional1/2`.
- **Tabs**: `nuOpenTab`, `nuSelectedTabId/Number/Title`, `nuShowTabByTitle`, `nuHideTabByTitle`, `nuHideTabs`, `nuRemoveTabs`, `nuTabSetMarker`.
- **State and helpers**: `nuIsClone`, `nuIsEnabled`, `nuIsVisible`, `nuCurrentRow`, `nuSubformValue`, `nuCurrentDate`, `nuSetDateValue`, `nuID`,
  `nuPasteText`, String/Date helpers (`'x'.nuStartsWith()`, `nuEndsWith`, `nuReplaceAll`, `nuFormat` …).
- **Layout**: `nuHideHolders`, `nuRemoveHolders`, `nuSetVerticalTabs`, `nuPrintEditForm`, `nuLabelOnTop` (absolute layout), `nuBrowseStyleBadge`.
- **Files**: `nuAttachImage`, `nuAttachButtonImage` (by file code, served by `?p=file&code=…`), `nuEmbedObject`.
- **Refresh**: `nuRefreshSelectObject(selectId, formId, removeBlank)`, `nuRefreshDisplayObject(displayId, formId)` and the `nuSubform…` variants:
  the server re-runs the object's SQL with the current values (main form + subform row). Without a prefix and with a subform's form id,
  every row of that subform is refreshed. The "saved" state is kept.
- **Browse**: `nuSearchAction(search, filter)`, `nuSetNoSearchColumns`, `nuSetSearchColumns`, `nuSearchColumnsReset` (URL parameter `nsc`).
- **Run iFrames**: `nuGetIframeValue`, `nuSetIframeValue`, `nuGetIframeProperty`, `nuSetIframeProperty`, `nuFilterRun`, `nuRecordRun`.
- **Subforms**: `nuSubformAddFilter({sf: ['col'] | {col: {type: 'select' | 'search', all, blank, placeholder, width}}})` – in the column title
  (grid) or in a filter bar (form layout).
- Left out on purpose: `nuChart` (loads Google Charts from Google), `nuGetPHP` (nuBuilder's procedure editor), `nuStopBrowserResize`.

### File names with nu prefix
All own PHP, JavaScript and CSS files now start with `nu` (`core/auth.php` → `core/nuauth.php`, `pages/users.php` → `pages/nuusers.php`,
`assets/css/app.css` → `assets/css/nuapp.css` …). `index.php`, `nuconfig.php`, `lang/`, `install/` and the vendor libraries keep their names;
URLs stay the same (`?p=users`). **After unpacking 0.7.2 over an older version, delete these old files** (they are never loaded any more):

```
core/acl.php
core/app.php
core/auth.php
core/compat.php
core/db.php
core/debug.php
core/files.php
core/infra.php
core/items.php
core/layout.php
core/mail.php
core/sessions.php
core/translate.php
core/twofa.php
core/vendor.php
core/form/browse.php
core/form/builder_gen.php
core/form/ddl.php
core/form/format.php
core/form/hash.php
core/form/history.php
core/form/layout.php
core/form/lookup.php
core/form/meta.php
core/form/php.php
core/form/php_api.php
core/form/record.php
core/form/render.php
core/form/trail.php
pages/access.php
pages/accesslevel.php
pages/builder.php
pages/builderapi.php
pages/compat.php
pages/debug.php
pages/email.php
pages/emailtemplates.php
pages/fa.php
pages/file.php
pages/files.php
pages/forgot.php
pages/form.php
pages/formapi.php
pages/formatapi.php
pages/formats.php
pages/formexport.php
pages/forms.php
pages/help.php
pages/home.php
pages/items.php
pages/lang.php
pages/log.php
pages/login.php
pages/logout.php
pages/password.php
pages/reset.php
pages/security.php
pages/sessions.php
pages/translations.php
pages/twofa.php
pages/user.php
pages/users.php
pages/vendor.php
assets/js/app.js
assets/js/builder.js
assets/js/debug.js
assets/js/emailtemplates.js
assets/js/files.js
assets/js/formatdesigner.js
assets/js/formats.js
assets/js/help.js
assets/js/items.js
assets/js/qr.js
assets/js/theme.js
assets/js/nu/designer.js
assets/css/app.css
assets/css/builder.css
assets/css/form.css
```

## 0.7.1 – translations (`zzzzsys_translate`, rights on nuBuilder's form `nutranslate`)
- Form pages translate object labels, tab titles, list column titles and form descriptions like nuBuilder: exact match of `trl_english` in the
  reader's language (user: `sus_language`, globeadmin: `set_language`; empty → nuBuilder Next menu language, DE = German; English = none).
  Own rows win over nuBuilder's (`nu…`), `|text` is never translated. The builder keeps the original texts.
- `nuTranslate()` in PHP (with `%s` / `%s1` arguments) and JavaScript (string or array), `nuTranslateToEnglish()`, `nuUserLanguage()` return the same as nuBuilder.
- *Forms → Translations*: list (language, own/nuBuilder, search), edit, **Missing** (texts of your forms without a translation, with where they are used,
  one click to translate). nuBuilder's rows are read-only; *Override* creates an own row.

### Bundled libraries
The current list with versions, folders and licences: **Admin tools → Update → Libraries** (read from the files on the server) and
`assets/vendor/libraries.json` (the registry – since 0.8.229 also copied into `nunext-manifest.json`). In the package (0.8.229):
Bootstrap 5.3.8, Bootstrap Icons 1.13.2, jQuery 3.7.1, jquery-confirm 3.3.4, Tom Select 2.6.2, CodeMirror 5.65.21, js-beautify 1.15,
sql-formatter 15.6.4, Prettier 3.3.3, @prettier/plugin-php 0.25.0, qrcode-generator 2.0.4, ApexCharts 4.4.0. Copied by hand or used
from nuBuilder: TCPDF (6.x, or 7.x as a Composer installation in `third_party/tcpdf/` – see 0.8.232), PHPMailer, TinyMCE, phpMyAdmin,
Tiny File Manager; an own build / patched copy can carry `NUNEXT-VERSION.txt` (see 0.8.231).

## Earlier versions (0.2–0.7)

What the first versions added, kept as they were written then. The current state is described in the documentation (`?p=help`).

### Forms (0.2)

#### Runtime – `index.php?p=form&f=<form id or code>[&r=<record id>]`
- Browse lists from `sfo_browse_sql` + `zzzzsys_browse` with server-side search (dates searchable as displayed), sort and paging.
  Hash variables (`#USER_ID#`, `#RECORD_ID#`, `#field#`, properties) are replaced and **escaped** for SQL/PHP/HTML.
- Edit view with tabs (`syt_access` respected) and these object types: input (text, nuDate, nuNumber, number, checkbox,
  button, HTML5 types, nuScroll), select (static list or SQL), textarea, display, calc, lookup (code/description, popup,
  AB hook), subform grid (add/delete rows), contentbox, html, word, run (button or iframe).
- `sob_all_access` 0–4 and `sob_all_validate` 1–3 work like in nuBuilder (validation is enforced on the server).
- Save/delete in one transaction incl. subform rows; PHP hooks `<form>_BB/BE/BS/AS/BD/AD` and `<object>_AB`.
- Procedures (`nuRunPHPHidden`) need a row in `zzzzsys_access_php` (or `sph_global = 1`); globeadmin may run all.
- Rights per form from `zzzzsys_access_form` (view / save / add+new / delete / clone / print).

#### Layouts
| mode | where | behaviour |
|------|-------|-----------|
| absolute (default) | – | pixel positions like nuBuilder |
| auto | `sfo_json {"nunext":{"layout":"auto"}}` | rows derived from top/left, objects inside content boxes nested, responsive (stacks on phones) |
| grid | + `sob_all_json {"nunext":{"row":..,"col":..,"span":1–12,"box":"<contentbox id>"}}` | explicit placement; the builder's "Convert to grid" writes the auto result as a starting point |

Only a `nunext` key is added to the JSON columns; other content is preserved. Globeadmin can preview any layout from the form toolbar.

#### nuBuilder compatibility
- Element IDs match nuBuilder (`label_x`, `xcode`/`xbutton`/`xdescription`, `sub000field`, `sub000nuDelete`, `title_subfield`,
  `nuTab0`, `nucell_r_c`, `nuSaveButton` …), jQuery 3.7 and jquery-confirm are loaded.
- `sfo_javascript` / `sfo_edit_javascript` / `sfo_browse_javascript`, `sfo_style`, object events and the
  `zzzzsys_setup.set_header` HTML are executed. About 90 `nu*` JS functions are implemented (values, visibility,
  subforms, properties, lookups, formatting, calc, tabs, messages, save/delete/clone hooks, nuRunPHPHidden …);
  unsupported ones are harmless stubs that log a console warning. Script errors are listed for globeadmin (bug button).
- PHP API inside hooks: `nuRunQuery`, `db_fetch_row/array/object`, `db_num_rows`, `nuHash`, `nuDisplayError`,
  `nuAddJavascript`, `nuSetFormValue`, `nuLookupRecord`, `nuSetProperty`, `nuSubformObject`, `nuID`, `nuDebug`,
  `nuProcedure`, `nuCreateTableFromSelect`, `nuGetHttpOrigin` … Installation-specific helpers go into `$nuConfigIncludePHP`.
- Form pages allow inline scripts and eval (needed for admin-authored code); all other pages keep the strict CSP.

#### Form builder – `index.php?p=builder&f=<form id>` (rights on form `nuform`)
Object list (per tab, reorder), properties panel per object type, events, lookup AB code, form settings, browse
columns, tabs, JS/CSS and PHP hooks, live preview (click an object in the preview to select it).
"New form" works with an **existing table** (pick table and primary key; objects and browse columns are generated
from its columns) or a **new table** (column grid: name, label, type, length, required). New tables get a
`varchar(25)` primary key filled with nuBuilder IDs and, optionally, audit columns `created_at/by`, `updated_at/by`
that the server fills on every save. Column types map to MySQL and MSSQL (`text`→VARCHAR/NVARCHAR, `longtext`→LONGTEXT/NVARCHAR(MAX),
`bool`→TINYINT(1)/BIT, `datetime`→DATETIME/DATETIME2 …).
When an object is saved in the builder and the form's table has no column with its ID, the builder offers to add it
(`ALTER TABLE … ADD`) with a proposed type that can be changed. Changes are written to the live nuBuilder tables;
nuBuilder system forms (`nu…`) are read-only.

### 0.3 additions

#### Forms
- **Subforms in form layout** (`sob_subform_type = 'f'`): one card per record, fields arranged like the auto layout; add/delete like the grid.
- **Browse filters**: per column in the builder (Browse → "Filter") – a dropdown of the distinct values above the column;
  and nuBuilder's `nuAddBrowseFilter('<browse id>').nuSearchablePopup({items})`, which sets the property `<id>_filter` for `#<id>_filter#` in the browse SQL.
- **Searchable and multiple selects** (`sob_select_2`, `sob_select_multiple`) with Tom Select; multiple values are stored as JSON array like nuBuilder.
  `$('#x').val(...).change()` and option lists rebuilt by custom code stay in sync.
- **Files** (input type `file`): stored in the field in nuBuilder's format `{"file": base64(dataURL), "name", "size", "type"}`; preview, download, remove.
  Max size `$nuConfigFileMaxKB` (default 300); `nuOnFileLoad` / `nuOnFileLoaded` hooks work. **Image objects** show files from `zzzzsys_file`.
- **CSV export** (UTF-8 with BOM, `;` – `$nuConfigCSVSeparator`) and a **print view** of the current list (search, sort and filters apply; needs the Print right).

#### Form builder
- **Drag & drop in the preview**: absolute layout – move (5 px steps of movement, Alt = 1 px, arrow keys) and resize with the corner handle;
  auto/grid layout – drop an object before/after another, below it (new row) or into a content box, change the width (1–12 columns) with the side handle.
  Rearranging an auto-layout form converts it to grid first (after asking).
- **History & undo**: before every change the complete form definition is saved (`zzzzsys_nunext_form_history`, last 100 per form);
  "Undo" restores the last state, "History" lists all states for restoring. Table structures (DDL) are not part of it.
- **Code editors** with syntax highlighting (CodeMirror 5) for JavaScript, PHP, SQL, CSS and HTML.

#### Security & operation
- **Two-step login** for globeadmin (`$nuConfig2FAAdmin`) and for users whose access level has "Use 2FA" (`$nuConfig2FAUser`):
  authenticator app (TOTP, QR setup, replay protected) or a 6-digit code by e-mail; users without either set up an app at their next login.
  "Remember this device" (`$nuConfig2FATrustDays`, default 30). Users manage this under *Security* (user menu); admins can reset a user's 2FA.
- **Forgot password**: e-mailed single-use link (60 min), same answer for unknown users, rate-limited.
- **Log** (menu *Log*, globeadmin or rights on `nunextlog`): logins, failed logins, 2FA, password changes and resets,
  user/access-level changes, form changes and exports.
- **Audit trail** (menu *Log → Audit trail*, globeadmin or rights on `nunextaudit`): every change made in the forms, sub-form rows,
  clones and CSV imports, one row per column (who, when, table, record, form, old → new) in `zzzzsys_nunext_audit`; history per record
  (⋮ menu) with restore of a value or a deleted row; settings on/off, keep, not recorded tables/columns.
- **Shared login with nuBuilder** (`$nuConfigSharedLogin = true`, same domain and server): a user logged in to nuBuilder is logged in to nuBuilder Next
  automatically (nuBuilder's session is read, never changed). The nuBuilder Next session ends when the nuBuilder session ends.
  The other direction (nuBuilder Next → nuBuilder) is not possible without changing nuBuilder.
- **E-mail**: see 0.4 below.
- nuBuilder Next's own tables (`zzzzsys_nunext_log`, `zzzzsys_nunext_form_history`, `zzzzsys_nunext_user_2fa`, `zzzzsys_nunext_token`) are created automatically on first use.

### 0.4 additions – e-mail

#### Settings – menu *E-mail* (rights on nuBuilder's forms `nusetup` and `nuemaillog`)
- **Settings** edits the SMTP fields of `zzzzsys_setup` (`set_smtp_host/port/username/password/from_address/from_name/use_authentication/use_ssl`),
  the same row nuBuilder uses. The password is stored as in nuBuilder (plain text) and never shown again; leave the field empty to keep it.
- nuBuilder writes `1` into every SMTP field when the settings are reset; nuBuilder Next treats `1` as "not set" and says so.
- Encryption follows the port like nuBuilder: 465 = SSL/TLS, 587 = STARTTLS, otherwise STARTTLS if the server offers it.
  New: "Use SSL" selects SSL/TLS on non-standard ports (nuBuilder ignores the flag).
- `$nuConfigSMTPHost` (and the other `$nuConfigSMTP*`) in nuconfig.php still override `zzzzsys_setup` when set.
- **Test mail** sends with the active configuration and shows the SMTP dialogue (credentials hidden).
- **E-mail log** lists `zzzzsys_email_log` (filter, search, detail with the message in a sandboxed frame, delete old entries).

#### PHPMailer
Loaded from nuBuilder: `<nuBuilder>/third_party/phpmailer/` (`PHPMailer.php`, `SMTP.php`, `Exception.php`) – nuBuilder's
`core/nuemailer.php` requires `../third_party/phpmailer/…`. `<nuBuilder>` is the folder above nuBuilder Next, or `$nuConfigNuBuilderPath`;
`$nuConfigPHPMailerPath` points to another folder. If none is found, the bundled copy in `lib/PHPMailer` is used.

#### PHP functions (forms, procedures, `$nuConfigIncludePHP`) – same names, parameters and results as nuBuilder
| Function | Notes |
|---|---|
| `nuSendEmail($args)` / `nuSendEmail($to, $from, $fromName, $body, $subject, $attachments, $html, $cc, $bcc, $replyTo, $priority, $smtpOptions)` | `$args` keys: `to, from_email, from_name, cc, bcc, body, subject, reply_to, attachments, html` (default true), `priority, smtp_options`; new: `debug` (0–4), `method` (`SMTP`, `sendmail`, `mail`). |
| `nuSendEmail($args, $logOptions)` = `nuSendEmailEx($args, $logOptions)` | Sends and writes `zzzzsys_email_log`. `$logOptions`: `true` or `table_name, tag, form_id, user_id, record_id, json`; missing values come from the running form. |
| `nuEmail(...)` | nuBuilder's low-level function. Returns `[sent, message, ErrorInfo, debug output, skipped addresses]` (index 4 is new). |
| `nuMarshallEmailSettings()`, `nuEmailPHP()`, `nuUnescapeQuotes()`, `nuIsArrayAssociative()`, `db_setup()` | as in nuBuilder |
| `nuGetEmailTemplateData()`, `nuSendEmailFromTemplate()`, `nuReplaceHashVariables()`, `nuFormId()`, `nuRecordId()`, `nuUserId()`, `nuFormTable()`, `nuIsValidEmail()` | as in nuBuilder |

Improvements over nuBuilder, compatible with existing code:
- Recipients as a string (`,` or `;` separated, `Name <a@b.ch>` allowed) or as arrays (list or `address => name`); empty entries are ignored,
  invalid addresses are skipped and reported (result index 4 and `eml_error`). Without any valid recipient nothing is sent.
- Attachments: `['name' => '/path']` as in nuBuilder, plus a list of paths, `['name' => ['data' => …, 'type' => …]]`, data URLs and
  the JSON of a nuBuilder file field. A missing file stops the mail instead of sending it without the attachment.
- Priority 1/3/5 or `high`/`normal`/`low` (sets `X-Priority` and `Importance`).
- Timeouts of 20 s for connect and each server reply (PHPMailer default: 300 s), so a hanging server cannot block a save.
- An empty sender address gives a clear error; the log shows the sender actually used.
- `zzzzsys_email_log`: `eml_created_at` and `eml_sent_at` are set, values are shortened to the column sizes, errors are plain text,
  `eml_importance` is a number or NULL (MSSQL). The table is created when it is missing.
- `nuRunQuery()` accepts named parameters (`:name`) like nuBuilder.
- nuBuilder Next's own mails (2FA codes, password reset) use the same settings and are logged with tags `nunext_2fa` / `nunext_reset`,
  without the body (it contains codes and links).

#### Font Awesome (nuBuilder's icons)
Form pages and the builder load nuBuilder's Font Awesome (`<nuBuilder>/third_party/fontawesome/css/all.min.css` and its webfonts),
so `fa fa-…`, `fas`/`far`/`fab` and `fa-solid …` icons in existing forms keep working. The files are served through
`index.php?p=fa&f=…` (no session, long cache, only `css/` and `webfonts/` files), so this works under nuBuilder Next's strict CSP even when
nuBuilder has a different URL. `$nuConfigFontAwesomePath` points to another folder; without one, no Font Awesome is loaded.
nuBuilder Next's own screens use Bootstrap Icons.

### 0.5 additions – formats

Formats live in nuBuilder's table `zzzzsys_format`, so nuBuilder and nuBuilder Next share them. Objects keep referencing them like nuBuilder does,
as `<letter>|<format>` in `sob_input_format`, `sob_calc_format` and `sbr_format` (at most 30 characters in nuBuilder, so the format is at most 28).

| Type | Example | Notes |
|---|---|---|
| Date / time `D\|` | `dd.mm.yyyy hh:nn`, `dddd, dd.mm.yyyy`, `hh:nn` | tokens `dd mm yyyy yy mmm mmmm ddd dddd hh nn ss`; time-only values (`13:05:00`) are supported |
| Number `N\|` | `CHF 1'000.00`, `1'000.0 %`, `€ 1.000,00` | prefix, thousands and decimal separator, places, suffix. `srm_currency` is written as nuBuilder expects. New: negative numbers as `-1'234.50`, `(1'234.50)`, in red, or in red brackets (`srm_json`) |
| Text mask `T\|` (nuBuilder Next) | `CH99 9999 9999 9999 9999 9`, `+41 99 999 99 99`, `AAA-999` | `9` digit, `a` letter, `A` letter upper case, `*` letter or digit, `\` next character literally. Saved with or without the mask characters; optionally must be complete (checked in the browser and on the server). Existing values that don't match the mask are shown and saved unchanged. For inputs of type text, tel and search. |

- **Formats page** (*Forms → Formats*, rights on nuBuilder's form `nuformat`): all formats with an example and how often they are used.
  Click a format to edit it (objects and list columns using it are updated when the pattern changes) or delete it (only when unused).
  *New format* opens the designer: token buttons for dates, separators/places/negative style for numbers, mask legend and examples for text,
  with a live preview. "Default for this type" is nuBuilder's `srm_default`.
- **Builder**: the format fields of inputs, calculations and list columns are now lists (saved formats first, then built-ins) with
  **+** (new format, opens the designer and selects the result) and ✎ (edit). Inputs of type text/tel/search can get a text mask.
  A built-in format is added to `zzzzsys_format` when an object uses it, so nuBuilder knows it as well.
- nuBuilder ignores the nuBuilder Next extensions (suffix, negative style) and treats `T|` formats as plain text.

### 0.6 additions

#### Run objects (nuBuilder `run`)
Buttons (or iframes) that open a form or run a procedure, configured in the builder under *Type settings*:
- **Open form**: record ID empty = list (browse), `-1` = new record, otherwise that record; hash cookies (`#RECORD_ID#`, `#field#`) are replaced.
  *Filter* = search words always applied to the list (nuBuilder `sob_run_filter`, not shown to the user).
  *Open in*: new breadcrumb, current breadcrumb (replaces the current one), new browser tab, popup. Method button or iframe.
- **Run procedure**: procedures with `sph_run = 'hide'` run in the background (`nuRunPHPHidden`), others show their output in a new window (`nuRunPHP`).
  The list offers procedures like nuBuilder's run list (no system procedures, no form hooks).
- Reports (type R) are not supported yet (see `TODO.md`).
- **Breadcrumbs across forms**: forms opened from a run button, `nuForm()` or a list row keep the trail of the form they came from
  (stored in the session, `&bt=` in the URL). `nuForm(f, r, filter, search, target)` and `nuPopup(f, r, filter)` follow nuBuilder.

#### Notes (`nunotes`, categories `nunotescategroy`) and code snippets (`nucodesnippet`)
nuBuilder's own forms run unchanged in nuBuilder Next; menu *Notes*, and *Forms → Code snippets*. For a database without nuBuilder,
`install/notes_snippets_mysql.sql` creates the tables and forms (MSSQL: tables in `schema_mssql.sql`).
- New object type **WYSIWYG editor** (`editor`, nuBuilder's TinyMCE field), also available in the builder. `nuInitTinyMCE`,
  `nuSaveEditor`, `nuTinyMCESetContent/GetContent/SetBounds`, `nuOnEditorLoad`, `nuTinyMCEOnInit` work like in nuBuilder.
- **TinyMCE is not part of the package.** Copy the folder **`<nuBuilder>/third_party/tinymce/`** with its contents to
  **`<nuBuilder Next>/assets/vendor/tinymce/`**, so that `assets/vendor/tinymce/tinymce.min.js` exists (also `models/`, `plugins/`,
  `skins/`, `themes/`, `icons/`, `langs/`). Without it, the content is edited as HTML text and the globeadmin sees a hint.
- *Updated on* is set on every save of a note or snippet.
- Code snippets: language list JavaScript, PHP, SQL, CSS, HTML, Other; double-click the source code opens a code editor (CodeMirror,
  nuBuilder's `nuOpenAce`). "Selectable in" (`cot_scope`) follows later (`TODO.md`).
- New runtime functions: `nuDisableAllObjects`, `nuEnableAllObjects`, `nuInsertTextAtCaret`, `nuOpenAce`, `nuIsIframe`, `nuAttachFontAwesome`.
- New records no longer write NULL into empty date/number columns, so database defaults apply.

### 0.7 additions

#### Documentation – user menu → *Documentation* (`index.php?p=help`)
English documentation in `docs/nunext-docs.htm`, filtered on the server: every user sees only the chapters that apply to him
(`data-doc="admin"` = globeadmin, `data-acl="<form id>"` = view right on that form). Index on the left, full-text search with highlighting
(`/` focuses it, `&q=` in the URL), `#chapter` links. The globeadmin can switch to "As user" (`&doc=user`).
`docs/.htaccess` blocks direct access to the file.

#### E-mail templates, items, debug results
- **E-mail templates** (`zzzzsys_email_template`, rights on `nuemailtemplate`): *E-mail → Templates*. Choose a form and insert its objects as
  `#obj_id#` placeholders; preview and test with a record; clone; code + group + language unique.
- **Items** (`zzzzsys_item`, rights on `nuitem`): *Forms → Items*, Main and Additional tab like nuBuilder.
- **Debug results** (`zzzzsys_debug`, rights on `nudebug`): *Log → Debug*. `nuDebug()` in PHP writes there (nuBuilder format, `deb_added` = Unix time).

#### Files (`zzzzsys_file`, rights on nuBuilder's form `nufile`) – *Forms → Files*
Small images and documents in the database, stored in nuBuilder's format (`sfi_json` = `{"file": base64(data URL), "name", "size", "type"}`;
the MIME type is taken from the content). Grid with thumbnails, search and group filter; upload, drag & drop or paste an image; preview,
download (`?p=files&raw=<id>`, served with nosniff and a sandbox CSP), clone; code unique; files used by image objects cannot be deleted;
nuBuilder's system files only for the globeadmin. Maximum size `$nuConfigFileMaxKB` (default 300).

#### Logged-in users (globeadmin) – *Log → Logged-in users*
All nuBuilder Next sessions with IP, browser, login time and last activity (table `zzzzsys_nunext_session`, activity written at most every 30 s);
*End session* logs the user out with his next request. nuBuilder's sessions (`zzzzsys_session`) are listed for information.

#### phpMyAdmin and Tiny File Manager (globeadmin) – **not part of the package**
| Copy from | to |
|---|---|
| `<nuBuilder>/third_party/nudb/` | **`<nuBuilder Next>/third_party/nudb/`** |
| `<nuBuilder>/third_party/tinyfilemanager/` | **`<nuBuilder Next>/third_party/tinyfilemanager/`** |

Copy the folders with nuBuilder's config files: they include `../../nuconfig.php` (= nuBuilder Next's) and accept the cookie `nu_PMA` / `nu_TFM`.
User menu → *Database* (phpMyAdmin) / *File Manager* writes a `zzzzsys_session` row with `global_access = 1` for the current nuBuilder Next session,
sets the cookie and opens the tool in a new tab – like nuBuilder's `core/nuvendorlogin.php`. The row is removed at logout, when the session
is ended by the globeadmin or after the session timeout. `nuVendorLogin('PMA' | 'TFM', table)` works in form code.
`index.php?p=vendor` shows the status. Other locations: `$nuConfigPMAURL` / `$nuConfigTFMURL`. MySQL / MariaDB only.

#### Database
- nuBuilder Next's own tables are renamed from `nunext_*` to **`zzzzsys_nunext_*`** (primary key `<table>_id`, like nuBuilder's tables, so nuBuilder's
  app cloner and backup handle them). Existing tables are renamed automatically on the first request after the update – data is kept.
- Every table nuBuilder Next creates is **InnoDB** (`$nuConfigDBEngine` is ignored for that). *Admin tools → Storage engine* lists tables that are not
  InnoDB and converts them (`ALTER TABLE … ENGINE=InnoDB`, backup first). Keep `$nuConfigDBEngine = "InnoDB"` for nuBuilder's update.
- The user form's switch "Accessibility features" is hidden until its function is defined (the stored value is kept).

#### Forms
- The **Save** button turns red while there are unsaved changes (forms and builder).
- A **toast** confirms save, delete and clone (`nuToast(message, type)` for your own code).
- A record being **cloned** shows a yellow badge and a dashed frame until it is saved; the blank "new" sub-form row is no longer copied as edited.

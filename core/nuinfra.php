<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * nuBuilder Next's own tables (prefix zzzzsys_nunext_, primary key <table>_id like nuBuilder's tables), created on first use
 * on MySQL, MSSQL and SQLite. nuBuilder never reads them; its update keeps them (it only rebuilds the tables it knows),
 * and its app cloner / backup treat them as system tables.
 */
final class NuSchema
{
	public const VERSION = 40;

	private const TABLES = [
		'zzzzsys_nunext_log' => [
			'pk' => 'zzzzsys_nunext_log_id',
			'cols' => [['log_time', 'datetime'], ['user_id', 'text', '25'], ['login', 'text', '50'], ['ip', 'text', '45'],
				['event', 'text', '40'], ['object', 'text', '100'], ['record_id', 'text', '100'], ['details', 'longtext']],
			'index' => ['log_time', 'event', 'login', 'object'],   // + composite (object, record_id): ensureIndexes()
		],
		'zzzzsys_nunext_form_history' => [
			'pk' => 'zzzzsys_nunext_form_history_id',
			'cols' => [['form_id', 'text', '25'], ['created_at', 'datetime'], ['login', 'text', '50'], ['action', 'text', '60'], ['snapshot', 'longtext']],
			'index' => ['form_id'],
		],
		'zzzzsys_nunext_form_draft' => [                          // form drafts (core/form/nuformdraft.php)
			'pk' => 'zzzzsys_nunext_form_draft_id',
			'cols' => [['form_id', 'text', '25'], ['changeset_id', 'text', '25'], ['status', 'text', '12'], ['note', 'text', '1000'],
				['base_hash', 'text', '64'], ['base_snapshot', 'longtext'], ['snapshot', 'longtext'], ['undo_list', 'longtext'], ['redo_list', 'longtext'], ['rev', 'int'],
				['preview_saves', 'int'], ['testers', 'text', '4000'], ['ddl', 'longtext'],
				['created_at', 'datetime'], ['created_by', 'text', '50'], ['updated_at', 'datetime'], ['updated_by', 'text', '50'],
				['submitted_at', 'datetime'], ['submitted_by', 'text', '50'], ['review_note', 'text', '1000'],
				['published_at', 'datetime'], ['published_by', 'text', '50'], ['version', 'int'], ['history_id', 'text', '25']],
			'index' => ['form_id', 'status'],
		],
		'zzzzsys_nunext_page' => [                                // form type "page" (core/nupage.php)
			'pk' => 'zzzzsys_nunext_page_id',                  // = zzzzsys_form_id of the page form (one row per form)
			'cols' => [['open_mode', 'text', '10'], ['iframe_height', 'text', '10'], ['settings', 'longtext'], ['tables_json', 'longtext'],
				['csp', 'text', '2000'], ['note', 'longtext'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => [],
		],
		'zzzzsys_nunext_user_2fa' => [
			'pk' => 'zzzzsys_nunext_user_2fa_id',              // = zzzzsys_user_id or 'globeadmin'
			'cols' => [['totp_secret', 'text', '255'], ['created_at', 'datetime'], ['last_step', 'bigint']],
			'index' => [],
		],
		'zzzzsys_nunext_session' => [
			'pk' => 'zzzzsys_nunext_session_id',               // sha256 of the PHP session id
			'cols' => [['user_id', 'text', '25'], ['login', 'text', '50'], ['display', 'text', '100'], ['via', 'text', '20'], ['ip', 'text', '45'],
				['user_agent', 'text', '255'], ['login_at', 'datetime'], ['last_seen', 'datetime'],
				['seen_ts', 'int']],                               // last_seen as Unix time – read by nuexternal.php (no time zone needed)
			'index' => ['last_seen', 'user_id'],                 // user_id: "online" of the users list (review B1)
		],
		'zzzzsys_nunext_token' => [
			'pk' => 'zzzzsys_nunext_token_id',                 // sha256 of the token
			'cols' => [['kind', 'text', '20'], ['user_id', 'text', '25'], ['created_at', 'datetime'], ['expires_at', 'datetime'],
				['attempts', 'int'], ['data', 'text', '255']],
			'index' => ['user_id'],
		],
		'zzzzsys_nunext_api_client' => [                          // REST API clients (core/nuapi.php)
			'pk' => 'zzzzsys_nunext_api_client_id',
			'cols' => [['name', 'text', '100'], ['client_id', 'text', '64'], ['secret_hash', 'text', '64'], ['secret_hash_old', 'text', '64'],
				['secret_old_until', 'datetime'], ['scopes', 'text', '1000'], ['user_id', 'text', '25'], ['ip_allow', 'text', '1000'],
				['rate_limit', 'int'], ['active', 'text', '1'], ['expires_on', 'datetime'], ['created_at', 'datetime'], ['created_by', 'text', '50'],
				['last_used_at', 'datetime'], ['fails', 'int'], ['locked_until', 'datetime']],
			'index' => ['client_id', 'user_id'],
		],
		'zzzzsys_nunext_api_token' => [                           // access tokens: HMAC of the token, never the token itself
			'pk' => 'zzzzsys_nunext_api_token_id',
			'cols' => [['client_ref', 'text', '25'], ['scopes', 'text', '1000'], ['created_at', 'datetime'], ['expires_at', 'datetime']],
			'index' => ['client_ref', 'expires_at'],
		],
		'zzzzsys_nunext_api_rate' => [                            // requests per client and minute (rate limit)
			'pk' => 'zzzzsys_nunext_api_rate_id',                  // <client>|<YmdHi>
			'cols' => [['hits', 'int'], ['minute_at', 'datetime']],
			'index' => ['minute_at'],
		],
		'zzzzsys_nunext_setting' => [                             // settings of the installation as JSON (home_layout = globeadmin start page)
			'pk' => 'zzzzsys_nunext_setting_id',
			'cols' => [['setting_value', 'longtext'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => [],
		],
		'zzzzsys_nunext_dashboard' => [                           // dashboards: start page per access level and HTML objects of forms
			'pk' => 'zzzzsys_nunext_dashboard_id',
			'cols' => [['code', 'text', '50'], ['title', 'text', '200'], ['description', 'text', '1000'], ['on_home', 'text', '1'], ['access', 'text', '4000'],
				['date_range', 'text', '20'], ['sort_order', 'int'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_widget' => [                              // widgets of a dashboard: KPI tile, chart, small table
			'pk' => 'zzzzsys_nunext_widget_id',
			'cols' => [['dashboard_id', 'text', '25'], ['sort_order', 'int'], ['type', 'text', '10'], ['title', 'text', '200'], ['source', 'text', '10'],
				['query', 'longtext'], ['options', 'longtext']],
			'index' => ['dashboard_id'],
		],
		'zzzzsys_nunext_admin_role' => [                          // admin roles: a part of the globeadmin's rights (core/nuadmin.php)
			'pk' => 'zzzzsys_nunext_admin_role_id',
			'cols' => [['code', 'text', '50'], ['name', 'text', '100'], ['description', 'text', '1000'], ['rights', 'text', '4000'], ['sort_order', 'int'],
				['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_admin_user' => [                          // the admin role of a user (key = zzzzsys_user_id)
			'pk' => 'zzzzsys_nunext_admin_user_id',
			'cols' => [['role_id', 'text', '25'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['role_id'],
		],
		'zzzzsys_nunext_list_view' => [                           // list views: layouts of nuBuilder Next's own lists (core/nulistview.php)
			'pk' => 'zzzzsys_nunext_list_view_id',
			'cols' => [['list_key', 'text', '100'], ['scope', 'text', '10'], ['owner', 'text', '50'], ['name', 'text', '100'], ['access_ids', 'text', '4000'],
				['definition', 'longtext'], ['sort_order', 'int'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['list_key'],
		],
		'zzzzsys_nunext_audit' => [                               // audit trail (core/nuaudit.php): one row per changed column
			'pk' => 'zzzzsys_nunext_audit_id',
			'cols' => [['change_id', 'text', '25'], ['changed_at', 'datetime'], ['user_id', 'text', '25'], ['login', 'text', '50'], ['ip', 'text', '45'],
				['action', 'text', '10'], ['source', 'text', '10'], ['table_name', 'text', '100'], ['record_id', 'text', '100'], ['form_id', 'text', '25'],
				['form_code', 'text', '100'], ['parent_table', 'text', '100'], ['parent_id', 'text', '100'], ['column_name', 'text', '100'],
				['old_value', 'text', '4000'], ['new_value', 'text', '4000']],
			'index' => ['change_id', 'changed_at', 'table_name', 'record_id', 'parent_id', 'user_id', 'login'],
		],
		'zzzzsys_nunext_notification' => [                        // notification centre (core/nunotify.php)
			'pk' => 'zzzzsys_nunext_notification_id',
			'cols' => [['title', 'text', '200'], ['body', 'text', '4000'], ['format', 'text', '10'], ['level', 'text', '10'], ['link', 'text', '1000'], ['audience', 'text', '4000'],
				['mode', 'text', '10'], ['publish_at', 'datetime'], ['expires_at', 'datetime'], ['pinned', 'text', '1'], ['must_confirm', 'text', '1'], ['email', 'text', '1'],
				['sent_mail_at', 'datetime'], ['sent_push_at', 'datetime'], ['status', 'text', '10'], ['created_at', 'datetime'], ['created_by', 'text', '50'], ['created_by_id', 'text', '25'], ['updated_at', 'datetime'],
				// from form code (nuNextNotify): ref = one open notification per thing, actions = buttons that run a procedure, done_* = who settled it
				['ref', 'text', '200'], ['actions', 'text', '4000'], ['done_at', 'datetime'], ['done_by', 'text', '50'], ['done_by_id', 'text', '25'],
				['done_action', 'text', '60'], ['done_comment', 'text', '1000']],
			'index' => ['status', 'publish_at', 'created_by_id', 'ref'],
		],
		'zzzzsys_nunext_user_field' => [                          // custom user fields (core/nuuserfields.php); values: zzzzsys_nunext_user_ext
			'pk' => 'zzzzsys_nunext_user_field_id',
			'cols' => [['code', 'text', '64'], ['label', 'text', '200'], ['type', 'text', '20'], ['options', 'longtext'], ['required', 'text', '1'],
				['is_unique', 'text', '1'], ['default_value', 'text', '1000'], ['hint', 'text', '1000'], ['edit_by', 'text', '20'], ['in_list', 'text', '1'],
				['sort', 'int'], ['created_at', 'datetime'], ['created_by', 'text', '50'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_recent' => [                              // side bar (core/nusidebar.php): pages / forms a user used last
			'pk' => 'zzzzsys_nunext_recent_id',
			'cols' => [['user_id', 'text', '25'], ['item', 'text', '100'], ['used_at', 'datetime'], ['stamp', 'text', '20']],   // stamp: YmdHis + microseconds (order)
			'index' => ['user_id'],
		],
		'zzzzsys_nunext_webhook' => [                             // webhooks (core/nuwebhook.php): definitions
			'pk' => 'zzzzsys_nunext_webhook_id',
			'cols' => [['name', 'text', '100'], ['active', 'text', '1'], ['forms', 'text', '4000'], ['events', 'text', '100'], ['url', 'text', '2000'],
				['secret', 'text', '255'], ['fields', 'text', '2000'], ['template', 'longtext'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
		],
		'zzzzsys_nunext_webhook_call' => [                        // the outbox: one row per call (pending / sent / failed)
			'pk' => 'zzzzsys_nunext_webhook_call_id',
			'cols' => [['webhook_id', 'text', '25'], ['event', 'text', '10'], ['form_id', 'text', '25'], ['record_id', 'text', '100'], ['body', 'longtext'],
				['status', 'text', '10'], ['attempts', 'int'], ['next_at', 'datetime'], ['created_at', 'datetime'], ['created_by', 'text', '50'], ['source', 'text', '10'],
				['sent_at', 'datetime'], ['last_code', 'int'], ['last_error', 'text', '255']],
			'index' => ['webhook_id', 'status', 'created_at'],
		],
		'zzzzsys_nunext_webhook_try' => [                         // one row per attempt
			'pk' => 'zzzzsys_nunext_webhook_try_id',
			'cols' => [['call_id', 'text', '25'], ['tried_at', 'datetime'], ['attempt', 'int'], ['http_code', 'int'], ['ms', 'int'], ['error', 'text', '255'], ['response', 'text', '1000']],
			'index' => ['call_id'],
		],
		'zzzzsys_nunext_passkey' => [                             // passkeys (core/nupasskey.php): pk = sha256 of the raw credential id
			'pk' => 'zzzzsys_nunext_passkey_id',
			'cols' => [['user_id', 'text', '25'], ['cred_id', 'text', '1400'], ['public_key', 'longtext'], ['alg', 'int'], ['sign_count', 'bigint'],
				['user_handle', 'text', '100'], ['name', 'text', '100'], ['aaguid', 'text', '36'], ['transports', 'text', '100'], ['backed_up', 'text', '1'],
				['created_at', 'datetime'], ['last_used_at', 'datetime']],
			'index' => ['user_id'],
		],
		'zzzzsys_nunext_push' => [                                // devices that get notifications while closed (core/nupush.php): pk = sha256 of the address
			'pk' => 'zzzzsys_nunext_push_id',
			'cols' => [['user_id', 'text', '25'], ['endpoint', 'text', '1000'], ['p256dh', 'text', '100'], ['auth', 'text', '40'], ['scope', 'text', '10'],
				['lang', 'text', '10'], ['device', 'text', '100'], ['created_at', 'datetime']],
			'index' => ['user_id'],
		],
		'zzzzsys_nunext_permission_type' => [                     // types of permission items (core/nupermtype.php): pk = zzzzsys_permission_item_id
			'pk' => 'zzzzsys_nunext_permission_type_id',
			'cols' => [['type', 'text', '30'], ['settings', 'longtext'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
		],
		'zzzzsys_nunext_project' => [                             // projects (core/nuproject.php)
			'pk' => 'zzzzsys_nunext_project_id',
			'cols' => [['code', 'text', '60'], ['name', 'text', '200'], ['description', 'text', '2000'], ['status', 'text', '20'], ['created_at', 'datetime'],
				['created_by', 'text', '50'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_project_item' => [                        // members of a project: kind (form, procedure, …) + ref (id / table name)
			'pk' => 'zzzzsys_nunext_project_item_id',
			'cols' => [['project_id', 'text', '25'], ['kind', 'text', '20'], ['ref', 'text', '100'], ['note', 'text', '500'], ['added_at', 'datetime'], ['added_by', 'text', '50']],
			'index' => ['project_id', 'ref'],
		],
		'zzzzsys_nunext_project_note' => [                        // notes of a project (Markdown)
			'pk' => 'zzzzsys_nunext_project_note_id',
			'cols' => [['project_id', 'text', '25'], ['title', 'text', '200'], ['body', 'longtext'], ['pinned', 'text', '1'], ['created_at', 'datetime'],
				['created_by', 'text', '50'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['project_id'],
		],
		'zzzzsys_nunext_project_task' => [                        // to-dos of a project (assignee = user id or 'globeadmin')
			'pk' => 'zzzzsys_nunext_project_task_id',
			'cols' => [['project_id', 'text', '25'], ['title', 'text', '300'], ['body', 'text', '4000'], ['status', 'text', '10'], ['assignee', 'text', '25'], ['due', 'datetime'],
				['item', 'text', '130'], ['created_at', 'datetime'], ['created_by', 'text', '50'], ['updated_at', 'datetime'], ['updated_by', 'text', '50'],
				['done_at', 'datetime'], ['done_by', 'text', '50'], ['notified_at', 'datetime']],
			'index' => ['project_id', 'assignee'],
		],
		'zzzzsys_nunext_ai_provider' => [                         // AI providers (core/nuaiprovider.php): configurations of AI services
			'pk' => 'zzzzsys_nunext_ai_provider_id',
			'cols' => [['name', 'text', '100'], ['kind', 'text', '20'], ['base_url', 'text', '500'], ['api_key', 'longtext'], ['model', 'text', '200'], ['temperature', 'text', '10'],
				['max_tokens', 'int'], ['timeout', 'int'], ['system_text', 'longtext'], ['params', 'longtext'], ['active', 'text', '1'], ['access', 'text', '10'], ['levels', 'longtext'],
				['password', 'text', '255'], ['pw_salt', 'text', '64'], ['month_limit', 'int'], ['updated_at', 'datetime'], ['updated_by', 'text', '100']],
			'index' => [],
		],
		'zzzzsys_nunext_code_replace' => [                        // search and replace of the code search (core/nucodesearch.php): one row per run, undo data
			'pk' => 'zzzzsys_nunext_code_replace_id',
			'cols' => [['created_at', 'datetime'], ['login', 'text', '50'], ['search', 'text', '1000'], ['replace_with', 'text', '1000'], ['part_count', 'int'], ['line_count', 'int'],
				['changes', 'longtext'], ['undone_at', 'datetime'], ['undone_by', 'text', '50']],
			'index' => ['created_at'],
		],
		'zzzzsys_nunext_recycle' => [                             // recycle bin (core/nurecycle.php): deleted records of forms that keep them
			'pk' => 'zzzzsys_nunext_recycle_id',
			'cols' => [['form_id', 'text', '25'], ['form_code', 'text', '100'], ['table_name', 'text', '100'], ['record_id', 'text', '100'], ['title', 'text', '300'],
				['data', 'longtext'], ['sub_rows', 'int'], ['deleted_by', 'text', '25'], ['deleted_by_name', 'text', '100'], ['deleted_at', 'datetime'], ['expires_at', 'datetime']],
			'index' => ['form_id', 'expires_at'],
		],
		'zzzzsys_nunext_signup' => [                              // registration (core/nusignup.php): requests; the link's token is in zzzzsys_nunext_token
			'pk' => 'zzzzsys_nunext_signup_id',
			'cols' => [['email', 'text', '255'], ['name', 'text', '100'], ['status', 'text', '10'], ['access_id', 'text', '25'], ['invite_id', 'text', '25'], ['lang', 'text', '10'],
				['data', 'longtext'], ['pw_hash', 'text', '255'], ['ip', 'text', '45'], ['created_at', 'datetime'], ['confirmed_at', 'datetime'], ['decided_at', 'datetime'],
				['decided_by', 'text', '50'], ['user_id', 'text', '25']],
			'index' => ['status', 'created_at'],
		],
		'zzzzsys_nunext_signup_invite' => [                       // invitation links: only the hash of the token
			'pk' => 'zzzzsys_nunext_signup_invite_id',
			'cols' => [['label', 'text', '100'], ['token_hash', 'text', '64'], ['access_id', 'text', '25'], ['expires_at', 'datetime'], ['max_uses', 'int'], ['uses', 'int'],
				['created_at', 'datetime'], ['created_by', 'text', '50']],
			'index' => ['expires_at'],
		],
		'zzzzsys_nunext_opened' => [                              // "Last opened" of the code lists (core/nuopened.php): one row per person and object
			'pk' => 'zzzzsys_nunext_opened_id',
			'cols' => [['user_id', 'text', '50'], ['kind', 'text', '20'], ['ref', 'text', '60'], ['opened_at', 'datetime']],
			'index' => ['user_id', 'opened_at'],
		],
		'zzzzsys_nunext_ai_call' => [                             // one row per AI request: who, tokens, time – never the content
			'pk' => 'zzzzsys_nunext_ai_call_id',
			'cols' => [['provider_id', 'text', '25'], ['user_login', 'text', '100'], ['feature', 'text', '20'], ['model', 'text', '200'], ['tokens_in', 'int'], ['tokens_out', 'int'],
				['ms', 'int'], ['status', 'text', '10'], ['error', 'text', '300'], ['created_at', 'datetime']],
			'index' => ['provider_id', 'created_at'],
		],
		'zzzzsys_nunext_report_version' => [                      // earlier layouts of a report (NuReportSpec: kept before an AI change / a restore)
			'pk' => 'zzzzsys_nunext_report_version_id',
			'cols' => [['report_id', 'text', '25'], ['saved_at', 'datetime'], ['saved_by', 'text', '50'], ['reason', 'text', '20'], ['note', 'text', '200'],
				['source', 'text', '60'], ['layout', 'longtext']],
			'index' => ['report_id'],
		],
		'zzzzsys_nunext_help' => [                                // user help pages (core/nuuserhelp.php): lang '' = the page, else a translation
			'pk' => 'zzzzsys_nunext_help_id',
			'cols' => [['code', 'text', '60'], ['lang', 'text', '10'], ['title', 'text', '200'], ['body', 'longtext'], ['format', 'text', '10'], ['parent', 'text', '60'],
				['sort_order', 'int'], ['access', 'text', '2000'], ['keywords', 'text', '500'], ['active', 'text', '1'], ['created_at', 'datetime'],
				['updated_at', 'datetime'], ['updated_by', 'text', '50'], ['page_lang', 'text', '10']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_export' => [                              // data export (core/nudataexport.php): saved exports
			'pk' => 'zzzzsys_nunext_export_id',
			'cols' => [['code', 'text', '50'], ['name', 'text', '100'], ['description', 'text', '1000'], ['format', 'text', '10'], ['filename', 'text', '100'],
				['options', 'longtext'], ['datasets', 'longtext'], ['created_by', 'text', '50'], ['created_at', 'datetime'], ['updated_by', 'text', '50'],
				['updated_at', 'datetime'], ['last_run_at', 'datetime'], ['runs', 'int']],
			'index' => ['code'],
		],
		'zzzzsys_nunext_theme' => [                               // themes (core/nutheme.php): own themes; the five built-in ones are in the code
			'pk' => 'zzzzsys_nunext_theme_id',
			'cols' => [['name', 'text', '100'], ['base', 'text', '25'], ['vals', 'longtext'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
		],
		'zzzzsys_nunext_user_access' => [                         // additional access levels per user (core/nuuseraccess.php)
			'pk' => 'zzzzsys_nunext_user_access_id',
			'cols' => [['user_id', 'text', '25'], ['access_id', 'text', '25'], ['valid_until', 'text', '10'], ['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['user_id', 'access_id'],
		],
		'zzzzsys_nunext_object_access' => [                       // field data access (core/nufieldaccess.php): default mode + rules per object
			'pk' => 'zzzzsys_nunext_object_access_id',
			'cols' => [['noa_object_id', 'text', '25'], ['noa_form_id', 'text', '25'], ['noa_subject_type', 'text', '10'], ['noa_subject', 'text', '100'],
				['noa_mode', 'text', '4'], ['noa_mask', 'text', '50'], ['noa_condition', 'text', '1000'], ['noa_note', 'text', '500'],
				['updated_at', 'datetime'], ['updated_by', 'text', '50']],
			'index' => ['noa_object_id', 'noa_form_id'],
		],
		'zzzzsys_nunext_presence' => [                            // concurrent edits (core/form/nuconflict.php): who has which record open
			'pk' => 'zzzzsys_nunext_presence_id',
			'cols' => [['form_id', 'text', '25'], ['record_id', 'text', '100'], ['user_id', 'text', '25'], ['login', 'text', '50'], ['name', 'text', '100'],
				['edited', 'text', '1'], ['opened_at', 'datetime'], ['seen_at', 'datetime']],
			'index' => ['record_id', 'seen_at'],
		],
		'zzzzsys_nunext_notification_user' => [                   // per notification and user: on the fixed list, read / hidden / confirmed
			'pk' => 'zzzzsys_nunext_notification_user_id',
			'cols' => [['notification_id', 'text', '25'], ['user_id', 'text', '25'], ['recipient', 'text', '1'], ['read_at', 'datetime'], ['hidden_at', 'datetime'], ['confirmed_at', 'datetime']],
			'index' => ['notification_id', 'user_id'],
		],
		'zzzzsys_nunext_api_request' => [                         // API playground: saved requests (kind 'request') and settings per login (kind 'settings')
			'pk' => 'zzzzsys_nunext_api_request_id',
			'cols' => [['kind', 'text', '10'], ['name', 'text', '100'], ['folder', 'text', '100'], ['method', 'text', '10'], ['path', 'text', '1000'],
				['headers', 'text', '4000'], ['body', 'longtext'], ['settings', 'text', '4000'], ['created_by', 'text', '50'], ['created_at', 'datetime'],
				['updated_at', 'datetime']],
			'index' => ['kind', 'created_by'],
		],
	];

	/** Set by the globeadmin's sign-in and the installer: this request may create the own tables (gap analysis B2). */
	private static bool $allowed = false;
	private static ?bool $present = null;

	public static function allow(): void
	{
		self::$allowed = true;
	}

	/** nuBuilder Next's own tables exist (zzzzsys_nunext_migration is the first one of NuSchema::create). */
	public static function present(): bool
	{
		if (self::$present) return true;
		try {
			return self::$present = nu_db()->tableExists('zzzzsys_nunext_migration');
		} catch (Throwable) {
			return false;
		}
	}

	/**
	 * May this request change the database structure? (B2) Copying nuBuilder Next next to a live nuBuilder must not change
	 * its database: the own tables are created by the installer, nucron.php or the globeadmin's first sign-in – never by an anonymous
	 * request (login page, failed login, public links). Once
	 * they exist, signed-in requests apply the database steps of an update, as before.
	 */
	private static function mayChange(): bool
	{
		if (self::$allowed || PHP_SAPI === 'cli') return true;
		if (!self::present()) return false;
		return !empty($_SESSION[NuSess::AUTH]['id']);
	}

	public static function ensure(): void
	{
		static $done = false;
		if ($done) return;
		if (($_SESSION[NuSess::SCHEMA] ?? 0) === self::VERSION . '/' . NU_VERSION) { $done = true; return; }
		if (!self::mayChange()) return;                   // asked again later in this request (e.g. after the globeadmin's sign-in)
		$done = true;

		self::create();
		try {
			NuInstall::applyPending();                     // an installation that stopped before its last part
			NuMigrate::run();                              // database steps of an update (also after a manual one)
		} catch (Throwable $e) {
			error_log('nuBuilder Next migration: ' . $e->getMessage());
		}
		$_SESSION[NuSess::SCHEMA] = self::VERSION . '/' . NU_VERSION;
	}

	/** Definitions of nuBuilder Next's own tables (install/db_changes.json of a package). */
	public static function definitions(): array
	{
		return self::TABLES;
	}

	private const HASH_PK = ['zzzzsys_nunext_token', 'zzzzsys_nunext_session', 'zzzzsys_nunext_api_token', 'zzzzsys_nunext_api_rate', 'zzzzsys_nunext_passkey', 'zzzzsys_nunext_push'];

	/**
	 * Indexes added after a table existed (step 0031 and every create()): single columns of TABLES 'index' that are missing, and the
	 * composite (object, record_id) of the log – the record info (Created / Last changed) and the log's filters read it.
	 */
	public static function ensureIndexes(): void
	{
		$db = nu_db();
		$have = [];                                         // "table.column" that lead an index already
		if ($db->type === 'mysql') {
			foreach ($db->all("SELECT DISTINCT table_name AS t, column_name AS c FROM information_schema.statistics
				WHERE table_schema = DATABASE() AND seq_in_index = 1 AND table_name LIKE 'zzzzsys!_nunext!_%' ESCAPE '!'") as $r) $have[strtolower($r['t'] . '.' . $r['c'])] = true;
		}
		foreach (self::TABLES as $table => $def) {
			if (!$db->tableExists($table)) continue;
			foreach ((array)($def['index'] ?? []) as $col) { if (isset($have[strtolower($table . '.' . $col)])) continue; try { NuDDL::ensureIndex($table, (string)$col); } catch (Throwable $e) { error_log("nuBuilder Next: index $table.$col: " . $e->getMessage()); } }
		}
		// composite indexes: (object, record_id) – record info, log filters; (user_id, event, log_time) – "Last login" of the users list (review B1)
		foreach (['ix_zzzzsys_nunext_log_object_record' => 'object, record_id', 'ix_zzzzsys_nunext_log_user_event' => 'user_id, event, log_time'] as $ix => $cols) {
			try {
				if ($db->tableExists('zzzzsys_nunext_log') && !self::hasIndex('zzzzsys_nunext_log', $ix)) $db->run("CREATE INDEX $ix ON zzzzsys_nunext_log ($cols)");
			} catch (Throwable $e) {
				error_log("nuBuilder Next: log index $ix: " . $e->getMessage());
			}
		}
	}

	private static function hasIndex(string $table, string $name): bool
	{
		$db = nu_db();
		if ($db->type === 'sqlsrv') return (int)$db->value('SELECT COUNT(*) FROM sys.indexes WHERE object_id = OBJECT_ID(?) AND name = ?', [$table, $name]) > 0;
		if ($db->type === 'mysql') return (int)$db->value('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?', [$table, $name]) > 0;
		return (int)$db->value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = ?", [$name]) > 0;
	}

	/** CREATE TABLE (+ CREATE INDEX) statements of an own table for the current database. @return string[] */
	public static function createSql(string $table, array $def): array
	{
		$db = nu_db();
		NuDB::ident($table);
		$lines = [NuDB::ident((string)$def['pk']) . ' ' . (in_array($table, self::HASH_PK, true) ? NuDDL::sqlType('text', '64') : NuDDL::sqlType('id')) . ' NOT NULL PRIMARY KEY'];
		foreach ((array)$def['cols'] as $c) $lines[] = NuDB::ident((string)$c[0]) . ' ' . NuDDL::sqlType((string)$c[1], (string)($c[2] ?? '')) . ' NULL';
		$sql = "CREATE TABLE $table (\n  " . implode(",\n  ", $lines) . "\n)";
		if ($db->type === 'mysql') $sql .= NuDDL::mysqlTableOptions();
		$out = [$sql];
		foreach ((array)($def['index'] ?? []) as $col) $out[] = 'CREATE INDEX ix_' . $table . '_' . NuDB::ident((string)$col) . " ON $table ($col)";
		return $out;
	}

	/** ALTER TABLE … ADD for a column of an own table (always NULL, so existing rows keep working). */
	public static function addColumnSql(string $table, array $c): string
	{
		$t = NuDDL::sqlType((string)$c[1], (string)($c[2] ?? ''));
		$col = NuDB::ident((string)$c[0]);
		return nu_db()->addColumnSql(NuDB::ident($table), $col, "$t NULL");
	}

	/** Columns of $def that $table does not have yet. @return list<array> */
	public static function missingColumns(string $table, array $def): array
	{
		$have = array_change_key_case(nu_db()->columns($table));
		return array_values(array_filter((array)$def['cols'], static fn($c) => !isset($have[strtolower((string)$c[0])])));
	}

	/** Creates missing tables and,, adds missing columns to existing ones. Safe to repeat. */
	public static function create(): void
	{
		$db = nu_db();
		$db->primeColumns(array_filter(array_keys(self::TABLES), static fn($t) => $db->tableExists($t)));
		foreach (self::TABLES as $table => $def) {
			if ($db->tableExists($table)) {
				try {
					foreach (self::missingColumns($table, $def) as $c) { $db->run(self::addColumnSql($table, $c)); NuDB::forgetColumns($table); }
				} catch (Throwable $e) {
					error_log("nuBuilder Next: column of $table not added: " . $e->getMessage());
				}
				continue;
			}
			try {
				foreach (self::createSql($table, $def) as $sql) $db->run($sql);
			} catch (Throwable $e) {
				if (!$db->tableExists($table)) throw $e;   // created concurrently by another request
			}
		}
		self::ensureIndexes();                                     // indexes added later to existing tables
	}
}

/** Login and change log (zzzzsys_nunext_log). Never throws – logging must not break the action it records. */
final class NuLog
{
	/** Why the last write() is not in the log ('' = it is) – for who must say so (a run by cron). */
	public static string $failed = '';

	public static function write(string $event, string $object = '', string $recordId = '', array $details = [], ?array $user = null): void
	{
		self::$failed = '';
		if ($event === 'login' && class_exists('NuPlugin', true)) {   // plugins: every successful sign-in passes here
			$who = $user ?? NuAuth::user() ?? [];
			NuPlugin::emit('login', ['user_id' => (string)($who['id'] ?? ''), 'login' => (string)($who['login'] ?? ''), 'via' => (string)($details['via'] ?? 'password')]);
		}
		try {
			NuSchema::ensure();
			$u = $user ?? NuAuth::currentRaw();
			if ($user === null && class_exists('NuImpersonate', false) && ($by = NuImpersonate::by()) !== '') $details += ['acting_globeadmin' => $by];
			nu_db()->insert('zzzzsys_nunext_log', [
				'zzzzsys_nunext_log_id' => nu_id(),
				'log_time'      => date('Y-m-d H:i:s'),
				'user_id'       => mb_substr((string)($u['id'] ?? ''), 0, 25),
				'login'         => mb_substr((string)($u['login'] ?? ''), 0, 50),
				'ip'            => mb_substr(nu_client_ip(), 0, 45),
				'event'         => mb_substr($event, 0, 40),
				'object'        => mb_substr($object, 0, 100),
				'record_id'     => mb_substr($recordId, 0, 100),
				'details'       => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
			]);
		} catch (Throwable $e) {
			self::$failed = $e->getMessage();
			error_log('nuBuilder Next log: ' . $e->getMessage());
		}
	}

	/**
	 * Field changes between two rows: ['field' => [old, new]] (values shortened). Passwords, keys, tokens and password hashes
	 * are written as ••• – the log keeps that they changed, not the values.
	 */
	public static function diff(array $old, array $new): array
	{
		$out = [];
		foreach ($new as $k => $v) {
			$o = $old[$k] ?? null;
			if ((string)$o === (string)$v) continue;
			if (NuSecurity::secretName((string)$k) || NuSecurity::hashValue($o) || NuSecurity::hashValue($v)) {
				$out[$k] = [$o === null || $o === '' ? $o : '•••', $v === null || $v === '' ? $v : '•••'];
				continue;
			}
			$out[$k] = [self::short($o), self::short($v)];
		}
		return $out;
	}

	/** Deletes log rows older than the Security check setting "Keep the log" (days; 0 = keep). @return int rows deleted */
	public static function purge(): int
	{
		$days = (int)NuSecurity::get('log_keep_days');
		if ($days <= 0) return 0;
		try {
			return nu_db()->run('DELETE FROM zzzzsys_nunext_log WHERE log_time < ?', [date('Y-m-d H:i:s', time() - $days * 86400)])->rowCount();
		} catch (Throwable $e) {
			error_log('nuBuilder Next log purge: ' . $e->getMessage());
			return 0;
		}
	}

	private static function short(mixed $v): ?string
	{
		if ($v === null) return null;
		$v = (string)$v;
		if (str_starts_with($v, '{"file":')) return '[file]';
		return mb_strlen($v) > 200 ? mb_substr($v, 0, 200) . '…' : $v;
	}
}

/**
 * One-time tokens (zzzzsys_nunext_token): 2FA e-mail codes, password reset links, trusted devices.
 * Only a SHA-256 hash of the token is stored.
 */
final class NuToken
{
	public static function create(string $kind, string $userId, int $ttlSeconds, string $token = '', string $data = ''): string
	{
		NuSchema::ensure();
		$token = $token !== '' ? $token : bin2hex(random_bytes(32));
		nu_db()->insert('zzzzsys_nunext_token', [
			'zzzzsys_nunext_token_id' => hash('sha256', $kind . '|' . $userId . '|' . $token),
			'kind' => $kind, 'user_id' => $userId, 'created_at' => date('Y-m-d H:i:s'),
			'expires_at' => date('Y-m-d H:i:s', time() + $ttlSeconds), 'attempts' => 0, 'data' => $data,
		]);
		return $token;
	}

	/** Row of a valid (not expired) token, or null. */
	public static function find(string $kind, string $userId, string $token): ?array
	{
		NuSchema::ensure();
		$row = nu_db()->one('SELECT * FROM zzzzsys_nunext_token WHERE zzzzsys_nunext_token_id = ? AND kind = ?', [hash('sha256', $kind . '|' . $userId . '|' . $token), $kind]);
		if (!$row) return null;
		if (strtotime((string)$row['expires_at']) < time()) {
			self::delete($row['zzzzsys_nunext_token_id']);
			return null;
		}
		return $row;
	}

	/** Reset tokens are looked up without knowing the user: the token itself carries the user id ("<user>.<secret>"). */
	public static function delete(string $id): void
	{
		nu_db()->delete('zzzzsys_nunext_token', 'zzzzsys_nunext_token_id', $id);
	}

	public static function deleteFor(string $kind, string $userId): void
	{
		NuSchema::ensure();
		nu_db()->run('DELETE FROM zzzzsys_nunext_token WHERE kind = ? AND user_id = ?', [$kind, $userId]);
	}

	public static function latest(string $kind, string $userId): ?array
	{
		NuSchema::ensure();
		$rows = nu_db()->page('SELECT * FROM zzzzsys_nunext_token WHERE kind = ? AND user_id = ?', [$kind, $userId], 'created_at DESC', 1, 0);
		return $rows[0] ?? null;
	}

	public static function countSince(string $kind, string $userId, int $seconds): int
	{
		NuSchema::ensure();
		return (int)nu_db()->value('SELECT COUNT(*) FROM zzzzsys_nunext_token WHERE kind = ? AND user_id = ? AND created_at > ?',
			[$kind, $userId, date('Y-m-d H:i:s', time() - $seconds)]);
	}

}

/** Files that nuBuilder Next takes from the nuBuilder installation (PHPMailer, Font Awesome). */
final class NuBuilderLib
{
	/** nuBuilder's root folder: $nuConfigNuBuilderPath, or the parent folder of nuBuilder Next (nuBuilder Next installed as a subfolder). */
	public static function path(): string
	{
		$cfg = trim((string)nu_cfg('nuConfigNuBuilderPath'));
		return rtrim($cfg !== '' ? self::absPath($cfg) : dirname(NU_ROOT), '/\\');
	}

	public static function absPath(string $p): string
	{
		$p = rtrim($p, '/\\');
		return (str_starts_with($p, '/') || preg_match('~^[A-Za-z]:[/\\\\]~', $p)) ? $p : NU_ROOT . '/' . $p;
	}

	/**
	 * Folder with css/all.min.css: $nuConfigFontAwesomePath, else <nuBuilder>/third_party/fontawesome (the same icons as nuBuilder), else
	 * the copy bundled with nuBuilder Next (vendor/bundled/fontawesome-<version>).
	 */
	public static function fontAwesomeDir(): ?string
	{
		static $dir = false;
		if ($dir !== false) return $dir;
		$cfg = trim((string)nu_cfg('nuConfigFontAwesomePath'));
		foreach ([$cfg !== '' ? self::absPath($cfg) : '', self::path() . '/third_party/fontawesome', NU_ROOT . '/' . NU_FONTAWESOME] as $d) {
			if ($d !== '' && is_file("$d/css/all.min.css")) return $dir = $d;
		}
		return $dir = null;
	}

	/** <link> for Font Awesome: the bundled copy directly, nuBuilder's (maybe outside the web root) through ?p=fa; '' = none. */
	public static function fontAwesomeTag(): string
	{
		$dir = self::fontAwesomeDir();
		if ($dir === null) return '';
		if ($dir === NU_ROOT . '/' . NU_FONTAWESOME) return '<link rel="stylesheet" href="' . h(nu_asset(NU_FONTAWESOME . '/css/all.min.css')) . '">';
		$v = base_convert((string)(int)filemtime("$dir/css/all.min.css"), 10, 36);
		return '<link rel="stylesheet" href="index.php?p=fa&amp;f=css/all.min.css&amp;v=' . $v . '">';
	}
}

/**
 * Client IP: REMOTE_ADDR; with $nuConfigTrustProxy the *last* X-Forwarded-For entry – the one the proxy added. The first entries
 * come from the client and can be anything.
 */
function nu_client_ip(): string
{
	$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
	if (nu_cfg('nuConfigTrustProxy') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		$list = array_values(array_filter(array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])), static fn($s) => (string)$s !== ''));
		$last = $list ? (string)end($list) : '';
		if (filter_var($last, FILTER_VALIDATE_IP) !== false) $ip = $last;
	}
	return $ip;
}

/**
 * Request over HTTPS – also behind a proxy that ends TLS ($nuConfigTrustProxy and X-Forwarded-Proto: https).
 * Reads nuconfig.php directly (no settings table): it decides the cookie flags before the session starts.
 */
function nu_https(): bool
{
	if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
	if (strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))) !== 'https') return false;
	return is_file(nu_config_path()) && !empty(nu_config()['nuConfigTrustProxy']);
}

/** Absolute URL of this installation (links in pages and in e-mails sent by a logged-in user; see NuSecurity::mailBaseUrl()). */
function nu_base_url(): string
{
	$cfg = trim((string)nu_cfg('nuConfigBaseURL'));
	if ($cfg !== '') return rtrim($cfg, '/');
	$https = nu_https();
	$dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
	return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

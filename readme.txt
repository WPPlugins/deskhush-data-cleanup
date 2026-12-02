=== Deskhush Data Cleanup ===
Contributors: jasonmad
Tags: cleanup, orphaned, options, database, uninstall
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.2.14
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find leftover plugin options after uninstall. Complements — does not replace — full database optimizers.

== Description ==

For site owners and ops teams reviewing leftover plugin data after uninstalls or migrations — nothing is deleted on a schedule.

**Free**

* Scan WordPress options left by inactive or deleted plugins
* Scan snapshot compare (new / same / gone vs last scan)
* Filter and sort by autoload and size; download CSV
* Review and delete selected options
* Cleanup action log

**Pro**

* Table, transient, cron, and orphaned post/user meta detection
* Confidence and risk labels
* Ignore rules / allowlist (option names or table prefixes never suggested)
* Expanded signature pack for common plugins
* Heavy-autoload playbook with export-before-delete for large autoloaded options
* Duplicate-looking option keys queue (review only)
* Post-removal scan recipe checklist
* Export-before-delete JSON backup
* Scheduled scan report email (summary only — never auto-deletes)

Unknown-origin tables are review-only. Always review before delete.

This Free package is fully usable on its own. Pro is distributed separately via Freemius.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate through the Plugins screen
3. Open **Deskhush Cleanup** in the dashboard

== Frequently Asked Questions ==

= Does this lock paid features inside the free plugin? =

No. Everything shipped in this package works. Pro scan types and export live in the Pro package.

= Does this support WordPress Multisite? =

Not in v1. The plugin activates on Multisite without errors, then shows an admin notice and does not run scans or deletes. Use a single-site install for the supported experience.

= Will it auto-delete data? =

No. v1 never schedules automatic deletion. Unknown-risk / unknown-origin tables cannot be deleted through this plugin. Known leftover tables require typing DELETE to confirm.

= Is delete safe? =

Treat deletes as irreversible. Export or back up the site before removing tables or large option sets. If an item is marked unknown, leave it until you are sure it belongs to a removed plugin.

== Screenshots ==

1. Orphaned Data Scanner — snapshot compare, autoload/size filters, CSV
2. Cleanup Action Log — recent delete and export actions
3. Settings — safety policy and signature pack

== Changelog ==

= 0.2.14 =
* Improved: Scan snapshot compare (new / same / gone) on each run (Free)
* Improved: Filter by autoload and sort by size (Free)
* Pro: Heavy-autoload playbook with export-before-delete for large autoloaded options
* Pro: Duplicate-looking option keys queue (review only)
* Pro: Post-removal scan recipe checklist

= 0.2.13 =
* Improved: Filter scan results and download CSV (Free — no delete required)
* Pro: Orphaned postmeta and usermeta scanner with risk labels and export-before-delete

= 0.2.12 =
* Pro: Weekly scan report email (count only — never auto-deletes)

= 0.2.11 =
* Fixed: Activation completes cleanly on Multisite. Multisite remains unsupported in v1: an admin notice is shown and features do not run.

= 0.2.10 =
* Fixed: Risk and confidence labels are included only with Pro
* Fixed: Option delete runs only for a known leftover from an inactive plugin

= 0.2.9 =
* Fixed: Freemius init matches the integration snippet, so the Free package does not ask for a license key

= 0.2.8 =
* Fixed: Options, hooks, Ajax actions, and menu slugs use the dhdc prefix

= 0.2.7 =
* Fixed: Pro-only features are removed from the Free package. What remains works without a license.

= 0.2.6 =
* Note: Display name Deskhush Data Cleanup; folder and text domain deskhush-data-cleanup
* Fixed: Global prefix is dhdc (Plugin Check PrefixAllGlobals)

= 0.2.5 =
* Fixed: Admin fatal when Freemius Free strips `is__premium_only` — use `plugin_suite_fs_can_use_pro()`

= 0.2.4 =
* Fixed: Activation fatal when another suite plugin is already active (shared PHP redeclare guards)

= 0.2.3 =
* Fixed: Free ZIP activation fatal — Freemius strips `is__premium_only` methods; use safe stubs

= 0.2.2 =
* Fixed: Plugin Check i18n translators comments and ordered placeholders
* Improved: AJAX confirm input sanitization; cleanup log SQL uses escaped table name

= 0.2.1 =
* Improved: Consistent card/toolbar styling across Scan, Action Log, and Settings (doc 25)
* Fixed: Admin assets load via submenu ?page= router
* Fixed: Plugin headers for WordPress.org (Tested up to 7.1; remove example.com URI)
* Fixed: Multisite activation blocked with clear error (ADR-09)

= 0.2.0 =
* Pro: ignore rules / allowlist for options and table prefixes
* Pro: expanded signature pack (v2)

= 0.1.0 =
* Improved: Initial release

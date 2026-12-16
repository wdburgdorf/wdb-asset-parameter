=== WDB Asset Parameter ===
Contributors: wdburgdorf
Tags: cache busting, css, js, assets, performance
Requires at least: 6.0
Tested up to: 7.1.3
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Appends the file's modification time to every local CSS and JS URL on the frontend and in the block editor, so browsers fetch an asset again whenever it changes.

== Description ==

WDB Asset Parameter is a lightweight utility plugin that appends a `wap` query parameter with the file's modification time to all local enqueued stylesheet and script URLs on the frontend and in the block editor. Browsers keep caching assets normally, but fetch a fresh copy as soon as a file changes, which is especially useful after deploying theme/plugin updates.

**Features**

- Automatic cache busting for all local frontend CSS and JS assets.
- Also works in the block editor (post and page editor, site editor, widgets), including the editor canvas iframe.
- Other admin/dashboard screens are left untouched.
- Exclusion list to skip specific URLs (e.g. Formidable Forms, Dashicons), adjustable via the `wdb_asset_parameter_excludes` filter.
- Zero configuration required — activate and it works immediately.
- Supports automatic updates via GitHub releases.

== How It Works ==

The plugin hooks into WordPress's `style_loader_src`, `script_loader_src` and `script_module_loader_src` filters. For every enqueued asset URL on the frontend or in the block editor that points to a file on the site, it appends `wap=<modification time>` using `add_query_arg()`. The value only changes when the file changes, so browsers cache the asset until then. External URLs (e.g. CDNs) are left untouched.

== Excluded URLs ==

Certain URLs are excluded from modification to avoid breaking third-party services or admin assets. A URL is skipped if its path (not its domain) contains a folder or file with one of the following names (the file extension is optional, `*` is a wildcard):

- `formidableforms*`
- `dashicons`
- `admin-bar`
- `frm_fonts`

== Installation ==

1. Upload the `wdb-asset-parameter` folder to `wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. That's it — no settings page needed. All local frontend CSS and JS URLs will now include the cache-busting parameter.

== Frequently Asked Questions ==

= Does this affect admin/dashboard assets? =

Only on block editor screens, so the editor always shows the current theme and block styles. All other dashboard screens are left untouched.

= Will this hurt performance? =

No. The parameter only changes when a file is modified, so browsers and CDNs still cache assets normally. The plugin is safe to leave active on production sites.

= Can I customise the exclusion list? =

Yes, with the `wdb_asset_parameter_excludes` filter, e.g. in your theme's `functions.php`:

    add_filter( 'wdb_asset_parameter_excludes', function ( $excludes, $src, $handle ) {
        $excludes[] = 'my-plugin';
        return $excludes;
    }, 10, 3 );

Names are matched as a whole: `my-plugin` excludes the folder `my-plugin`, but not `my-plugin-pro`. Use `my-plugin*` to exclude both.

== Upgrade Notice ==

= 1.3.0 =
Exclusions now match whole folder or file names. If you use the `wdb_asset_parameter_excludes` filter with partial names, add `*` as a wildcard.

= 1.2.0 =
The block editor now loads the current version of changed CSS and JS files too.

= 1.1.0 =
Assets are now versioned by file modification time instead of the current time, so browsers cache them until they change.

== Changelog ==

= 1.3.0 =
- Exclusions match whole folder or file names instead of any part of the path; `*` can be used as a wildcard.
- Removed the exclusions `font`, `media`, `jquery` and `wpa`, which also skipped unrelated plugin and theme files.
- Script modules now get the parameter too (WordPress 6.5+).
- The update checker is only loaded in the admin, by cron and by WP-CLI.
- Values other than strings passed by other plugins no longer cause errors.
- Removed the unused file `wdb-asset-parameter.json`.

= 1.2.0 =
- The parameter is now also added in the block editor (post and page editor, site editor, widgets), so changed CSS and JS files load there without a hard refresh.

= 1.1.0 =
- Use the file's modification time instead of the current time, so assets stay cached until they change.
- External assets are no longer modified.
- Exclusions are matched against the URL path only; `query` replaced by `jquery`.
- New filter `wdb_asset_parameter_excludes` to change the exclusion list.
- Fixed relative require path, added direct access check, prefixed function names.

= 1.0.1 – 1.0.6 =
- Test releases for the update mechanism.

= 1.0.0 =
- Initial release.

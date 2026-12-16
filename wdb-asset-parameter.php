<?php
/*
 * Plugin Name:       WDB Asset Parameter
 * Plugin URI:        https://github.com/wdburgdorf/wdb-asset-parameter
 * Description:       Appends a parameter "wap" with the file's modification time to every local CSS and JS URL on frontend pages and in the block editor, so browsers fetch an asset again whenever it changes
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Ralf Longwitz, Webdesign Burgdorf
 * Author URI:        https://www.webdesign-burgdorf.ch/
 * License:           GPLv2
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wdb-asset-parameter
 */

defined('ABSPATH') || exit;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

// Updates are only looked up in the admin, by cron and by WP-CLI, so visitors don't pay for it
function wdb_ap_init_update_checker() {
	if (!is_admin() && !wp_doing_cron() && !(defined('WP_CLI') && WP_CLI)) {
		return;
	}

	require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

	$update_checker = PucFactory::buildUpdateChecker(
		'https://github.com/wdburgdorf/wdb-asset-parameter',
		__FILE__,
		'wdb-asset-parameter'
	);

	//Set the branch that contains the stable release.
	$update_checker->setBranch('main');
}
wdb_ap_init_update_checker();


// Map an asset URL to its file on disk, or return null if it is not a local file
function wdb_ap_local_path($src) {
	$url = strtok(set_url_scheme($src, 'https'), '?#');

	// Check the content directory first, it can live outside ABSPATH
	$roots = array(
		set_url_scheme(content_url('/'), 'https') => trailingslashit(WP_CONTENT_DIR),
		set_url_scheme(site_url('/'), 'https')    => ABSPATH,
	);

	foreach ($roots as $root_url => $root_dir) {
		if (strpos($url, $root_url) === 0) {
			$file = $root_dir . rawurldecode(substr($url, strlen($root_url)));
			return is_file($file) ? $file : null;
		}
	}

	return null;
}

// Frontend pages, and admin screens that run the block editor (posts, site editor, widgets)
function wdb_ap_is_target_request() {
	if (!is_admin()) {
		return true;
	}

	if (!function_exists('get_current_screen')) {
		return false;
	}

	$screen = get_current_screen();
	return $screen && method_exists($screen, 'is_block_editor') && $screen->is_block_editor();
}

// Check if a URL path contains one of the excluded names
function wdb_ap_is_excluded($path, $excludes) {
	// Surrounding slashes let every folder and the file name be matched as a whole
	$path = '/' . trim($path, '/') . '/';

	// The file name also matches without its extension: "admin-bar" finds "admin-bar.min.css"
	$path_without_extension = preg_replace('#(\.min)?\.(css|m?js)/$#i', '/', $path);

	foreach ($excludes as $exclude) {
		$exclude = is_string($exclude) ? trim($exclude, '/') : '';
		if ($exclude === '') {
			continue;
		}

		$pattern = '*/' . $exclude . '/*';
		if (fnmatch($pattern, $path) || fnmatch($pattern, $path_without_extension)) {
			return true;
		}
	}

	return false;
}

// Function to append the parameter
function wdb_ap_append_param($src, $handle = '') {
	// Other plugins may pass something other than a string through the filter
	if (!is_string($src) || $src === '') {
		return $src;
	}

	// Only modify URLs on the frontend and in the block editor
	if (!wdb_ap_is_target_request()) {
		return $src;
	}

	// Folder or file names in the URL path that should not get the parameter.
	// Only the path is checked, so the site's domain can't accidentally match.
	$excludes = array(
		'formidableforms*',
		'dashicons',
		'admin-bar',
		'frm_fonts'
	);

	/**
	 * Filter the list of excluded names.
	 *
	 * @param string[] $excludes Whole folder or file names, the extension is optional. "*" is a wildcard.
	 * @param string   $src      The asset URL.
	 * @param string   $handle   The asset's registered handle or script module ID.
	 */
	$excludes = (array) apply_filters('wdb_asset_parameter_excludes', $excludes, $src, $handle);

	if (wdb_ap_is_excluded((string) wp_parse_url($src, PHP_URL_PATH), $excludes)) {
		return $src;
	}

	// External assets have no local modification time, leave them untouched
	$file = wdb_ap_local_path($src);
	if (!$file) {
		return $src;
	}

	return add_query_arg('wap', filemtime($file), $src);
}

// Apply the filter for styles, scripts and script modules (WordPress 6.5+)
add_filter('style_loader_src', 'wdb_ap_append_param', 10, 2);
add_filter('script_loader_src', 'wdb_ap_append_param', 10, 2);
add_filter('script_module_loader_src', 'wdb_ap_append_param', 10, 2);

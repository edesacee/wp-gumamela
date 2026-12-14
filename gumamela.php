<?php
/**
 * Plugin Name: Gumamela
 * Description: Connect multiple WordPress sites to our web app and monitor all your SEO health on one unified dashboard.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * Author: Gumamela
 * Author URI: https://gumamela.app
 * Text Domain: gumamela
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html 
 */

defined( 'ABSPATH' ) || exit;

include_once('includes/class-helpers.php');
include_once('includes/class-reset-data.php');
include_once('includes/class-admin-menu.php');
include_once('includes/class-admin-hooks.php');
include_once('includes/class-restapi-hooks.php');

final class GMMLApp {
	const REST_NAMESPACE = 'gumamela/v1';
	const ORIGIN_FRONTEND = 'https://gumamela.com';
	const ORIGIN_BACKEND = 'https://my.gumamela.app';

	public function init() {
		new GMML_AdminHooks();
		new GMML_ResetData();
		new GMML_RestApiHooks();
	}

	// add_action('admin_enqueue_scripts', array($this, 'addAdminScripts'));

	// public function addAdminScripts() {
	// 	wp_enqueue_script('jquery');

	// 	$plugin_url		= plugin_dir_url(__FILE__);
	// 	$plugin_path	= plugin_dir_path(__FILE__);

	// 	$plugin_folder	= basename(dirname(__FILE__));

	// 	$scripts_ver = '1.0.0';

	// 	$admin_scripts = $plugin_url . 'assets/scripts/admin-scripts.js';
	// 	$admin_styles  = $plugin_url . 'assets/styles/admin-styles.css';

	// 	if (file_exists($plugin_path . 'assets/scripts/admin-scripts.js')) {
	// 		wp_enqueue_script($plugin_folder . '-admin-scripts', $admin_scripts, array('jquery'), $scripts_ver, array('in_footer' => true));
	// 	}

	// 	if (file_exists($plugin_path . 'assets/styles/admin-styles.css')) {
	// 		wp_enqueue_style($plugin_folder . '-admin-styles', $admin_styles, array(), $scripts_ver ? $scripts_ver : false);
	// 	}
	// }
}

add_action(
	'plugins_loaded',
	static function () {
		( new GMMLApp() )->init();
	}
);

// function log_last_post_update( $post_id, $post_after, $post_before ) {
//     // Avoid running on autosaves or revisions
//     if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
//         return;
//     }

//     // Save the current timestamp to post meta
//     // Save post type
//     update_post_meta( $post_id, '_last_custom_post_update_time', current_time( 'mysql' ) );
// }

// add_action( 'post_updated', 'log_last_post_update', 10, 3 );

// function log_last_post_meta_update( $meta_id, $post_id, $meta_key, $meta_value ) {
//     // Ignore internal or revision meta if needed
//     if ( wp_is_post_revision( $post_id ) ) {
//         return;
//     }

//     // Save the timestamp when any post meta changes
//     // Save post meta type
//     // update_post_meta( $post_id, '_last_custom_meta_update_time', current_time( 'mysql' ) );
// }

// add_action( 'updated_post_meta', 'log_last_post_meta_update', 10, 4 );
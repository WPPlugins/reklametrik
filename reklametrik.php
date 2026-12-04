<?php
/**
 * Plugin Name:       Reklametrik – Account Audit for Google Ads
 * Description:       Request a free preview audit of your Google Ads account from your WordPress dashboard: account score, category scores and the list of findings. The audit runs on the GDO Medya service at googleadskurulum.com.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            GDO Medya
 * Author URI:        https://googleadskurulum.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reklametrik
 * Domain Path:       /languages
 *
 * @package Go_Ads_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GOADSAUDIT_VERSION', '1.0.0' );
define( 'GOADSAUDIT_FILE', __FILE__ );
define( 'GOADSAUDIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'GOADSAUDIT_URL', plugin_dir_url( __FILE__ ) );
define( 'GOADSAUDIT_OPTION', 'goadsaudit_application' );
define( 'GOADSAUDIT_SERVICE_URL', 'https://googleadskurulum.com' );

require_once GOADSAUDIT_DIR . 'includes/class-go-ads-audit-api.php';
require_once GOADSAUDIT_DIR . 'includes/class-go-ads-audit-admin.php';

/**
 * Loads the bundled translations.
 */
function goadsaudit_load_textdomain() {
	load_plugin_textdomain( 'reklametrik', false, dirname( plugin_basename( GOADSAUDIT_FILE ) ) . '/languages' );
}
add_action( 'init', 'goadsaudit_load_textdomain' );

/**
 * Starts the admin screen. The plugin does nothing on the public site.
 */
function goadsaudit_boot() {
	if ( is_admin() ) {
		$admin = new Go_Ads_Audit_Admin( new Go_Ads_Audit_Api() );
		$admin->register();
	}
}
add_action( 'plugins_loaded', 'goadsaudit_boot' );

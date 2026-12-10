<?php
/**
 * Plugin Name:       App Passwords Overview
 * Description:       See every user's application passwords on one screen, spot the ones that are unused or stale, and revoke them in bulk.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            priyank57
 * Author URI:        https://profiles.wordpress.org/priyank57/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       app-passwords-overview
 *
 * @package AppPasswordsOverview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'APP_PASSWORDS_OVERVIEW_VERSION', '1.0.0' );
define( 'APP_PASSWORDS_OVERVIEW_DIR', plugin_dir_path( __FILE__ ) );

require_once APP_PASSWORDS_OVERVIEW_DIR . 'includes/class-app-passwords-overview.php';
require_once APP_PASSWORDS_OVERVIEW_DIR . 'includes/class-app-passwords-overview-site-health.php';

App_Passwords_Overview::init();
App_Passwords_Overview_Site_Health::init();

<?php
/**
 * Plugin Name:       LaunchYay Before You Launch
 * Description:       A walk around your site before you launch it. Finds menu items that lead to drafts, dead links, pictures from a staging address, "lorem ipsum" and a site that still hides from search engines.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            LaunchYay
 * Author URI:        https://launchyay.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       launchyay-before-you-launch
 *
 * @package LaunchYayBeforeYouLaunch
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once __DIR__ . '/includes/class-launchyay-prelaunch-check.php';
}

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-launchyay-prelaunch-page.php';
	LaunchYay_Prelaunch_Page::start( plugin_basename( __FILE__ ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/includes/class-launchyay-prelaunch-command.php';
	WP_CLI::add_command( 'launchyay-prelaunch', 'LaunchYay_Prelaunch_Command' );
}

<?php
/**
 * Plugin Name:       Launch Readiness
 * Description:       Looks at your site before you launch it and names what is easy to forget: a site that hides from search engines, starter pages, "lorem ipsum", links to a test address, drafts in the menu.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            LaunchYay
 * Author URI:        https://launchyay.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       launch-readiness
 *
 * @package LaunchReadiness
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once __DIR__ . '/includes/class-launch-readiness-check.php';
}

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-launch-readiness-page.php';
	Launch_Readiness_Page::start( plugin_basename( __FILE__ ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/includes/class-launch-readiness-command.php';
	WP_CLI::add_command( 'launch-readiness', 'Launch_Readiness_Command' );
}

<?php
/**
 * The page under Tools.
 *
 * @package LaunchReadiness
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows what the checks found.
 */
class Launch_Readiness_Page {

	const SLUG = 'launch-readiness';

	/** At most this many places are named under one line. */
	const PLACES = 10;

	/**
	 * Hooks it up.
	 *
	 * @param string $file Base name of the plugin.
	 */
	public static function start( $file ) {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . $file, array( __CLASS__, 'link' ) );
	}

	/**
	 * Adds the page.
	 */
	public static function menu() {
		add_management_page( __( 'Launch Readiness', 'launch-readiness' ), __( 'Launch Readiness', 'launch-readiness' ), 'manage_options', self::SLUG, array( __CLASS__, 'show' ) );
	}

	/**
	 * A link to it in the list of plugins.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Check the site', 'launch-readiness' ) . '</a>' );

		return $links;
	}

	/**
	 * The page itself.
	 */
	public static function show() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$outside = isset( $_POST['launch_readiness_outside'] ) && check_admin_referer( 'launch_readiness_outside' );
		$check   = new Launch_Readiness_Check();
		$found   = $check->run( $outside );
		$parts   = array(
			Launch_Readiness_Check::MEND => array( __( 'Mend before you launch', 'launch-readiness' ), 'dashicons-warning', '#b32d2e' ),
			Launch_Readiness_Check::LOOK => array( __( 'Look at these yourself', 'launch-readiness' ), 'dashicons-visibility', '#996800' ),
			Launch_Readiness_Check::OK   => array( __( 'Fine', 'launch-readiness' ), 'dashicons-yes-alt', '#008a20' ),
		);

		echo '<div class="wrap"><h1>' . esc_html__( 'Launch Readiness', 'launch-readiness' ) . '</h1>';
		echo '<p>' . esc_html__( 'What is easy to forget on the day itself. This page only reads, it changes nothing.', 'launch-readiness' ) . '</p>';
		echo '<form method="post">';
		wp_nonce_field( 'launch_readiness_outside' );
		submit_button( __( 'Look from outside too', 'launch-readiness' ), $outside ? 'secondary' : 'primary', 'launch_readiness_outside', false );
		echo ' <span class="description">' . esc_html__( 'Opens your own site as a visitor would, up to half a minute. Nothing is sent to anyone else.', 'launch-readiness' ) . '</span></form>';

		foreach ( $parts as $level => $part ) {
			$lines = wp_list_filter( $found, array( 'level' => $level ) );
			if ( ! $lines ) {
				continue;
			}
			echo '<h2><span class="dashicons ' . esc_attr( $part[1] ) . '" style="color:' . esc_attr( $part[2] ) . '" aria-hidden="true"></span> ' . esc_html( $part[0] ) . ' (' . esc_html( number_format_i18n( count( $lines ) ) ) . ')</h2>';
			echo '<table class="widefat striped" style="max-width:1000px"><tbody>';
			foreach ( $lines as $line ) {
				echo '<tr><th scope="row" style="width:220px">' . esc_html( $line['check'] ) . '</th><td>' . esc_html( $line['found'] );
				self::places( $line['where'] );
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}

	/**
	 * The places under one line.
	 *
	 * @param array[] $where Each with label and url.
	 */
	private static function places( $where ) {
		if ( ! $where ) {
			return;
		}
		echo '<ul style="margin:.5em 0 0 1.2em;list-style:disc">';
		foreach ( array_slice( $where, 0, self::PLACES ) as $place ) {
			echo '<li>';
			if ( $place['url'] ) {
				echo '<a href="' . esc_url( $place['url'] ) . '">' . esc_html( $place['label'] ) . '</a>';
			} else {
				echo esc_html( $place['label'] );
			}
			echo '</li>';
		}
		$more = count( $where ) - self::PLACES;
		if ( $more > 0 ) {
			/* translators: %s: a number. */
			echo '<li>' . esc_html( sprintf( _n( 'and %s more', 'and %s more', $more, 'launch-readiness' ), number_format_i18n( $more ) ) ) . '</li>';
		}
		echo '</ul>';
	}
}

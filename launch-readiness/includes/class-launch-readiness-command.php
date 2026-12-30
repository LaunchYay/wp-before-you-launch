<?php
/**
 * The same from the command line.
 *
 * @package LaunchReadiness
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks the site before you launch it.
 */
class Launch_Readiness_Command {

	/**
	 * Names what is easy to forget before a launch. Changes nothing.
	 *
	 * Ends with 1 when there is something to mend, so a deploy can stop on it.
	 *
	 * ## OPTIONS
	 *
	 * [--outside]
	 * : Open the site as a visitor too.
	 *
	 * [--format=<format>]
	 * : How to show it.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp launch-readiness check --outside
	 *
	 * @param array $args  Not used.
	 * @param array $assoc Options.
	 */
	public function check( $args, $assoc ) {
		$check = new Launch_Readiness_Check();
		$rows  = array();
		$mend  = 0;
		foreach ( $check->run( ! empty( $assoc['outside'] ) ) as $line ) {
			$mend  += Launch_Readiness_Check::MEND === $line['level'] ? 1 : 0;
			$rows[] = array(
				'level' => $line['level'],
				'check' => $line['check'],
				'found' => $line['found'],
				'where' => implode( '; ', wp_list_pluck( $line['where'], 'label' ) ),
			);
		}
		WP_CLI\Utils\format_items( isset( $assoc['format'] ) ? $assoc['format'] : 'table', $rows, array( 'level', 'check', 'found', 'where' ) );
		if ( $mend ) {
			WP_CLI::halt( 1 );
		}
	}
}

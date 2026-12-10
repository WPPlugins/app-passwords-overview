<?php
/**
 * Site Health test for App Passwords Overview.
 *
 * @package AppPasswordsOverview
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a Site Health test that flags stale or never-used application passwords.
 */
class App_Passwords_Overview_Site_Health {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_test' ) );
	}

	/**
	 * Registers the direct test.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public static function register_test( $tests ) {
		$tests['direct']['app_passwords_overview_stale'] = array(
			'label' => __( 'Unused application passwords', 'app-passwords-overview' ),
			'test'  => array( __CLASS__, 'run_test' ),
		);

		return $tests;
	}

	/**
	 * Runs the test.
	 *
	 * @return array
	 */
	public static function run_test() {
		$flagged = 0;

		foreach ( App_Passwords_Overview::get_items() as $item ) {
			if ( $item['needs_review'] ) {
				++$flagged;
			}
		}

		$result = array(
			'label'       => __( 'No unused application passwords were found', 'app-passwords-overview' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Security', 'app-passwords-overview' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html(
				sprintf(
					/* translators: %d: Number of days. */
					__( 'Every application password you can manage has been used in the last %d days.', 'app-passwords-overview' ),
					App_Passwords_Overview::stale_days()
				)
			) . '</p>',
			'actions'     => '',
			'test'        => 'app_passwords_overview_stale',
		);

		if ( $flagged ) {
			$result['status']      = 'recommended';
			$result['label']       = __( 'Some application passwords have not been used in a long time', 'app-passwords-overview' );
			$result['description'] = '<p>' . esc_html(
				sprintf(
					/* translators: 1: Number of application passwords, 2: Number of days. */
					_n(
						'%1$d application password has not been used in the last %2$d days. Unused passwords still grant access to the site if they leak, so revoke any that are no longer needed.',
						'%1$d application passwords have not been used in the last %2$d days. Unused passwords still grant access to the site if they leak, so revoke any that are no longer needed.',
						$flagged,
						'app-passwords-overview'
					),
					$flagged,
					App_Passwords_Overview::stale_days()
				)
			) . '</p>';
			$result['actions'] = sprintf(
				'<p><a href="%s">%s</a></p>',
				esc_url( App_Passwords_Overview::page_url( array( 'status' => 'review' ) ) ),
				esc_html__( 'Review application passwords', 'app-passwords-overview' )
			);
		}

		return $result;
	}
}

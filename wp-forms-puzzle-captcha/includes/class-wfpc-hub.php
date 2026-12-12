<?php
/**
 * Registers WP Forms Puzzle Captcha with the shared "Nitin Rathod" hub menu.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WFPC_Hub' ) ) {
	class WFPC_Hub {

		const PAGE   = 'wfpc-captcha';
		const LEGACY = 'wfpc_getting_started';

		public static function init() {
			add_action( 'nr_hub_register', array( __CLASS__, 'register' ) );
		}

		/** Tab key => label, in the original order. */
		public static function tabs() {
			return array(
				'wfpc-intro'         => __( 'Introduction', 'wp-forms-puzzle-captcha' ),
				'wfpc-login'         => __( 'WordPress Login Form', 'wp-forms-puzzle-captcha' ),
				'wfpc-register'      => __( 'WordPress Register Form', 'wp-forms-puzzle-captcha' ),
				'wfpc-comment'       => __( 'Comment Form', 'wp-forms-puzzle-captcha' ),
				'wfpc-lost-password' => __( 'Lost Password Form', 'wp-forms-puzzle-captcha' ),
				'wfpc-cf7'           => __( 'Contact Form 7', 'wp-forms-puzzle-captcha' ),
				'wfpc-appearance'    => __( 'Appearance', 'wp-forms-puzzle-captcha' ),
			);
		}

		public static function register() {
			$legacy = array();
			$tabs   = array();
			foreach ( self::tabs() as $key => $label ) {
				$legacy[ $key ] = 'admin.php?page=' . self::LEGACY . '&tab=' . $key;
				$tabs[ $key ]   = array(
					'label'    => $label,
					'callback' => array( __CLASS__, 'render' ),
					'cap'      => 'manage_options',
				);
			}
			NR_Hub::register_plugin(
				array(
					'id'          => 'wp-forms-puzzle-captcha',
					'name'        => __( 'WP Forms Puzzle Captcha', 'wp-forms-puzzle-captcha' ),
					'menu_title'  => __( 'WFP Captcha', 'wp-forms-puzzle-captcha' ),
					'page'        => self::PAGE,
					'version'     => WFPC_VERSION,
					'file'        => WFPC_FILE,
					'description' => __( 'Adds a drag-to-solve puzzle captcha to the login, register, lost password and comment forms, and to Contact Form 7.', 'wp-forms-puzzle-captcha' ),
					'icon'        => 'dashicons-shield',
					'color'       => 'grey',
					'cap'         => 'manage_options',
					'order'       => 50,
					'stats'       => array( __CLASS__, 'stats' ),
					'redirects'   => array( self::LEGACY => array( __CLASS__, 'legacy_tab' ) ),
					'legacy'      => $legacy,
				)
			);
			NR_Hub::register_tabs( self::PAGE, $tabs );
		}

		/** Old ?page=wfpc_getting_started&tab=x keeps its tab. */
		public static function legacy_tab( $q = array() ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			return array_key_exists( $tab, self::tabs() ) ? $tab : 'wfpc-intro';
		}

		/** Hub dashboard numbers: how many forms are protected. */
		public static function stats() {
			$on = 0;
			foreach ( array( 'login', 'register', 'lostpassword', 'comment' ) as $f ) {
				if ( get_option( 'is_captcha_enabled_for_' . $f . '_form' ) ) {
					++$on;
				}
			}
			return array(
				array(
					'label' => __( 'WordPress forms protected', 'wp-forms-puzzle-captcha' ),
					'value' => $on . ' / 4',
					'url'   => NR_Hub::tab_url( self::PAGE, 'wfpc-login' ),
				),
			);
		}

		/** Renders one tab using the plugin's existing tab file (same forms, nonces and options). */
		public static function render() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'wfpc-intro'; // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! array_key_exists( $tab, self::tabs() ) ) {
				$tab = 'wfpc-intro';
			}
			if ( isset( $_GET['from'] ) && 'active-wfpc' === sanitize_key( wp_unslash( $_GET['from'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				update_option( 'wfpc_check_welcome', 'yes' );
			}
			echo '<div class="wrap wfpc-hub-wrap">';
			require_once WFPC_DIR . 'includes/admin/tabs/' . $tab . '.php';
			echo '</div>';
		}
	}
	WFPC_Hub::init();
}

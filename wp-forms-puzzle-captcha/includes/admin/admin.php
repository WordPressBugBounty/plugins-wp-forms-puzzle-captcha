<?php

/*
 * Exit if accessed directly
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin 'WFPC' class.
 */
if ( ! class_exists( 'WFPC_Admin' ) ) {
	class WFPC_Admin {

		/**
		 * 'wfpc-plugin' constructor.
		 *
		 * The main plugin actions registered for WordPress
		 */
		public function __construct() {

			$this->hooks();
		}

		/**
		 * Initialize
		 */
		public function hooks() {
			add_filter( 'plugin_action_links_' . WFPC_BASENAME, array( $this, 'wfpc_plugin_links' ) );
			add_action( 'admin_menu', array( $this, 'wfpc_add_menu' ) );
			add_action( 'admin_head', array( $this, 'wfpc_plugin_active_tooltip' ) );
		}

		/**
		 * add menu in admin panel
		 */
		/** True when the shared "Nitin Rathod" hub menu is in charge. */
		public static function hub() {
			return function_exists( 'nr_hub_is_enabled' ) && nr_hub_is_enabled();
		}

		/** Settings screen URL (hub tab, or the plugin's own top-level page). */
		public static function settings_url( $tab = '', $args = array() ) {
			if ( self::hub() && class_exists( 'NR_Hub' ) ) {
				return NR_Hub::tab_url( WFPC_Hub::PAGE, $tab, $args );
			}
			$url = admin_url( 'admin.php?page=wfpc_getting_started' );
			if ( $tab ) {
				$url = add_query_arg( 'tab', $tab, $url );
			}
			return add_query_arg( $args, $url );
		}

		public function wfpc_add_menu() {
			if ( self::hub() ) {
				return; // The hub adds one "WFP Captcha" item with the same tabs.
			}
			add_menu_page( esc_html__( 'WFP Captcha Settings', 'wp-forms-puzzle-captcha' ), esc_html__( 'WFP Captcha', 'wp-forms-puzzle-captcha' ), 'manage_options', 'wfpc_getting_started', array( $this, 'wfpc_main_screen' ) );
		}

		/**
		 * Display links
		 */
		public function wfpc_plugin_links( $links ) {
			$links['settings'] = '<a href="' . esc_url( self::settings_url() ) . '" title="' . esc_html__( 'Gettting Started', 'wp-forms-puzzle-captcha' ) . '">' . esc_html__( 'Settings', 'wp-forms-puzzle-captcha' ) . '</a>';
			return $links;
		}

		/**
		 *
		 * Shows welcome message on plugin active.
		 */
		public function wfpc_plugin_active_tooltip() {
			global $pagenow;
			$check_welcome = get_option( 'wfpc_check_welcome', true );
			if ( $check_welcome == 'yes' ) {
				return;
			}
			if ( ! in_array( $pagenow, array( 'plugins.php' ) ) ) {
				return;
			}
			?>
			<div class="wfpc-activate-tooltip">
				<form method="post" action="<?php echo esc_url( self::settings_url( '', array( 'from' => 'active-wfpc' ) ) ); ?>">
					<div class="wfpc-tooltip-content">
						<div class="wfpc-tooltip-header">
							<h3><?php esc_html_e( 'WFP Captcha Settings', 'wp-forms-puzzle-captcha' ); ?></h3>
						</div>
						<div class="wfpc-tooltip-innercontent">
							<p><?php esc_html_e( 'Welcome to the WP Forms Puzzle Captcha', 'wp-forms-puzzle-captcha' ); ?></p>
						</div>
						<div class="wfpc-tooltip-footer wfpc-text-right">
							<button type="submit" name="wfpc-wlcm-submit" class="wfpc-welcm-btn button button-primary"><?php esc_html_e( 'Press here to start!', 'wp-forms-puzzle-captcha' ); ?></button>
						</div>
					</div>
				</form>
			</div>
			<?php
		}

		/**
		 *
		 * Shows setting page of the plugin.
		 */
		public function wfpc_main_screen() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$allowed_tabs = array( 'wfpc-intro', 'wfpc-login', 'wfpc-register', 'wfpc-comment', 'wfpc-lost-password', 'wfpc-cf7', 'wfpc-appearance' );
			$active_tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'wfpc-intro';
			if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
				$active_tab = 'wfpc-intro';
			}

			if ( isset( $_GET['from'] ) && 'active-wfpc' === sanitize_key( wp_unslash( $_GET['from'] ) ) ) {
				update_option( 'wfpc_check_welcome', 'yes' );
			}

			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php echo esc_html__( 'WFP Captcha Settings', 'wp-forms-puzzle-captcha' ); ?></h1>
				<h2 class="nav-tab-wrapper">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-intro' ) ); ?>" class="nav-tab<?php echo 'wfpc-intro' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Introduction', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-login' ) ); ?>" class="nav-tab<?php echo 'wfpc-login' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'WordPress Login Form', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-register' ) ); ?>" class="nav-tab<?php echo 'wfpc-register' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'WordPress Register Form', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-comment' ) ); ?>" class="nav-tab<?php echo 'wfpc-comment' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Comment Form', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-lost-password' ) ); ?>" class="nav-tab<?php echo 'wfpc-lost-password' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Lost Password Form', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-cf7' ) ); ?>" class="nav-tab<?php echo 'wfpc-cf7' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Contact Form 7', 'wp-forms-puzzle-captcha' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wfpc_getting_started&tab=wfpc-appearance' ) ); ?>" class="nav-tab<?php echo 'wfpc-appearance' === $active_tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html__( 'Appearance', 'wp-forms-puzzle-captcha' ); ?></a>
				</h2>
				<?php require_once WFPC_DIR . 'includes/admin/tabs/' . $active_tab . '.php'; ?>
			</div>
			<?php
		}
	}
}

/*
* Starts wp-admin action
*/
new WFPC_Admin();

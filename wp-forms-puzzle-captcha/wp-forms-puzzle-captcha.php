<?php
/**
 * Plugin Name: WP Forms Puzzle Captcha
 * Description: This plugin used to add Puzzle Captcha to WordPress login and Register form and comment form and various WordPress Forms Plugins. Currently, it support only Contact Form 7 plugin.
 * Version: 5.2.5
 * Requires at least: 5.6
 * Requires PHP: 7.0
 * Author: Nitin Rathod
 * Author URI: https://www.nitinrathod.info/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Text Domain: wp-forms-puzzle-captcha
 */

/**
 * Exit if accessed directly
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define constants
 */
define( 'WFPC_FILE', __FILE__ );
define( 'WFPC_DIR', plugin_dir_path( WFPC_FILE ) );
define( 'WFPC_URL', plugins_url( '/', WFPC_FILE ) );
define( 'WFPC_BASENAME', plugin_basename( __FILE__ ) );
define( 'WFPC_TEXT_DOMAIN', 'wp-forms-puzzle-captcha' );
define( 'WFPC_VERSION', '5.2.5' );

require_once WFPC_DIR . 'hub/nr-hub-loader.php'; // Shared "Nitin Rathod" admin menu (newest bundled copy loads).

/**
 * Main Plugin's 'WFPC_init' class.
 */
if ( ! class_exists( 'WFPC_init' ) ) {
	class WFPC_init {

		/**
		 * 'wfpc-plugin' constructor.
		 *
		 * The main plugin actions registered for WordPress
		 */
		public function __construct() {

			$this->hooks();
			$this->WFPC_include_files();
		}

		/**
		 * Initialize
		 */
		public function hooks() {
			register_activation_hook( __FILE__, array( $this, 'WFPC_deafult_options' ) );
			add_action( 'plugins_loaded', array( $this, 'WFPC_load_plugin_actions' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'WFPC_admin_scripts' ) );
			add_action( 'login_enqueue_scripts', array( $this, 'WFPC_login_scripts' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'WFPC_frontend_scripts' ) );

			$is_captcha_enabled_for_login_form = get_option( 'is_captcha_enabled_for_login_form' );
			if ( $is_captcha_enabled_for_login_form ) {
				add_action( 'login_form', 'wpfc_add_puzzle_to_login_form' );
			}

			$is_captcha_enabled_for_lostpassword_form = get_option( 'is_captcha_enabled_for_lostpassword_form' );
			if ( $is_captcha_enabled_for_lostpassword_form ) {
				add_action( 'lostpassword_form', 'wpfc_add_puzzle_to_lost_password_form' );
			}

			$is_captcha_enabled_for_register_form = get_option( 'is_captcha_enabled_for_register_form' );
			$users_can_register                   = get_option( 'users_can_register' );
			if ( $is_captcha_enabled_for_register_form && $users_can_register ) {
				add_action( 'register_form', 'wpfc_add_puzzle_to_register_form' );
			}

			$is_captcha_enabled_for_comment_form = get_option( 'is_captcha_enabled_for_comment_form' );
			if ( $is_captcha_enabled_for_comment_form ) {
				add_filter( 'comment_form_fields', 'wpfc_add_puzzle_catcha_to_comment_form', 10, 1 );
			}
		}

		/**
		 * Load required files
		 */
		public function WFPC_include_files() {
			include_once WFPC_DIR . 'includes/functions.php';
			include_once WFPC_DIR . 'includes/class-wfpc-puzzle-image.php';
			include_once WFPC_DIR . 'includes/admin/admin.php';
			include_once WFPC_DIR . 'includes/class-wfpc-hub.php';
		}

		/**
		 * Add default options
		 */
		public function WFPC_deafult_options() {
			update_option( 'WFPC_check_welcome', 'no' );
		}

		/**
		 * Load plugin actions
		 */
		public function WFPC_load_plugin_actions() {
			if ( function_exists( 'wpcf7_add_form_tag' ) ) {
				wpcf7_add_form_tag( 'puzzlecaptcha', array( $this, 'WFPC_puzzle_captcha_handler' ), true );
				add_action( 'admin_init', array( $this, 'WFPC_add_default_options' ), 25 );
				add_action( 'admin_init', array( $this, 'WFPC_add_puzzle_generator' ), 25 );
				add_filter( 'wpcf7_validate_puzzlecaptcha', array( $this, 'WFPC_puzzlecaptcha_validation_filter' ), 20, 2 );
				add_filter( 'wpcf7_messages', array( $this, 'WFPC_puzzle_captcha_error_messages' ) );
			}
		}

		/**
		 *
		 * Register custom field for contact form 7
		 */
		public function WFPC_puzzle_captcha_handler( $tag ) {
			$wfpc_cf7_form = get_option( 'wfpc_cf7_form' );
			if ( ! is_array( $wfpc_cf7_form ) ) {
				$wfpc_cf7_form = array();
			}
			$header_text = ! empty( $wfpc_cf7_form['header_text'] ) ? $wfpc_cf7_form['header_text'] : __( 'Drag To Verify', 'wp-forms-puzzle-captcha' );
			$slider_text = ! empty( $wfpc_cf7_form['slider_text'] ) ? $wfpc_cf7_form['slider_text'] : __( 'Drag to solve the Puzzle', 'wp-forms-puzzle-captcha' );
			$try_again   = ! empty( $wfpc_cf7_form['try_again_text'] ) ? $wfpc_cf7_form['try_again_text'] : __( 'Try It Again', 'wp-forms-puzzle-captcha' );
			$token       = function_exists( 'wfpc_create_challenge' ) ? wfpc_create_challenge( 'cf7' ) : '';
			$name        = isset( $tag->name ) ? $tag->name : 'puzzlecaptcha';

			$html  = '<span class="wpfc-slidercaptcha wpfc-card ' . esc_attr( wfpc_theme_class() ) . ' wpcf7-form-control-wrap ' . esc_attr( $name ) . '" data-name="' . esc_attr( $name ) . '"' . wfpc_theme_style_attr() . '>';
			$html .= '<span class="wpfc-card-header"><span>' . esc_html( $header_text ) . '</span></span>';
			$html .= '<span class="wpfc-card-body"><span class="wpfc-captcha"';
			$html .= ' data-heading="' . esc_attr( $header_text ) . '"';
			$html .= ' data-slider="' . esc_attr( $slider_text ) . '"';
			$html .= ' data-tryagain="' . esc_attr( $try_again ) . '"';
			$html .= ' data-form="cf7"';
			$html .= ' data-token="' . esc_attr( $token ) . '"';
			$html .= '></span></span>';
			$html .= '<input type="hidden" name="wfpc_token" value="' . esc_attr( $token ) . '" />';
			$html .= '</span>';

			return $html;
		}

		public function WFPC_add_default_options() {

			$wfpc_login_form         = get_option( 'wfpc_login_form' );
			$wfpc_register_form      = get_option( 'wfpc_register_form' );
			$wfpc_cf7_form           = get_option( 'wfpc_cf7_form' );
			$wfpc_lost_password_form = get_option( 'wfpc_lost_password_form' );
			$wfpc_comment_form       = get_option( 'wfpc_comment_form' );
			$default_form_array      = array(
				'header_text'    => 'Drag To Verify',
				'slider_text'    => 'Drag to solve the Puzzle',
				'try_again_text' => 'Try It Again',
			);

			if ( ! $wfpc_login_form ) {
				update_option( 'wfpc_login_form', $default_form_array );
			}

			if ( ! $wfpc_register_form ) {
				update_option( 'wfpc_register_form', $default_form_array );
			}

			if ( ! $wfpc_comment_form ) {
				update_option( 'wfpc_comment_form', $default_form_array );
			}

			if ( ! $wfpc_lost_password_form ) {
				update_option( 'wfpc_lost_password_form', $default_form_array );
			}

			if ( ! function_exists( 'wpcf7_add_tag_generator' ) ) {
				return;
			}

			if ( ! $wfpc_cf7_form ) {
				update_option( 'wfpc_cf7_form', $default_form_array );
			}
		}

		/**
		 *
		 * Register custom tag for contact form 7
		 */
		public function WFPC_add_puzzle_generator() {

			$name = 'puzzlecaptcha';
			// Contact Form 7 5.9+ : version 2 tag generator (older versions are deprecated there).
			if ( class_exists( 'WPCF7_TagGenerator' ) && class_exists( 'WPCF7_TagGeneratorGenerator' ) && method_exists( 'WPCF7_TagGenerator', 'get_instance' ) ) {
				WPCF7_TagGenerator::get_instance()->add(
					$name,
					__( 'puzzle captcha', 'wp-forms-puzzle-captcha' ),
					array( $this, 'WPFC_puzzlecaptcha_tag_callback_v2' ),
					array( 'version' => '2' )
				);
				return;
			}
			// Older Contact Form 7.
			if ( ! function_exists( 'wpcf7_add_tag_generator' ) ) {
				return;
			}
			$title    = esc_html( __( 'Puzzle Captcha Field', 'wp-forms-puzzle-captcha' ) );
			$elm_id   = 'wpcf7-tg-pane-puzzlecaptcha';
			$callback = array( $this, 'WPFC_puzzlecaptcha_tag_callback' );
			wpcf7_add_tag_generator( $name, $title, $elm_id, $callback );
		}

		/**
		 *
		 * Create custom tag's html for contact form 7
		 */
		public function WPFC_puzzlecaptcha_tag_callback( $form, $args = '' ) {
			$args = wp_parse_args( $args, array() );
			$desc = __( 'Generate a form-tag for a Puzzle Captcha field.', 'wp-forms-puzzle-captcha' );
			?>
			<div class="control-box">
				<fieldset>
					<legend><?php echo esc_html( $desc ); ?></legend>
					<table class="form-table">
						<tbody>
							<tr>
								<th scope="row">
									<label for="<?php echo esc_attr( $args['content'] . '-name' ); ?>"><?php echo esc_html__( 'Name', 'wp-forms-puzzle-captcha' ); ?>
									</label>
								</th>
								<td>
									<input type="text" name="name" class="tg-name oneline" id="<?php echo esc_attr( $args['content'] . '-name' ); ?>" />
								</td>
							</tr>
						</tbody>
					</table>
				</fieldset>
			</div>
			<div class="insert-box">
				<input type="text" name="puzzlecaptcha" class="tag code" readonly="readonly" onfocus="this.select()" />
				<div class="submitbox">
					<input type="button" class="button button-primary insert-tag" value="<?php echo esc_html__( 'Insert Tag', 'wp-forms-puzzle-captcha' ); ?>" />
				</div>
			</div>
			<?php
		}

		/**
		 * Tag generator panel for Contact Form 7 5.9+ (version 2 markup).
		 */
		public function WPFC_puzzlecaptcha_tag_callback_v2( $contact_form, $options = array() ) {
			$content = isset( $options['content'] ) ? $options['content'] : 'tag-generator-panel-puzzlecaptcha';
			$tgg     = new WPCF7_TagGeneratorGenerator( $content );
			?>
			<header class="description-box">
				<h3><?php echo esc_html__( 'Puzzle captcha form-tag generator', 'wp-forms-puzzle-captcha' ); ?></h3>
				<p><?php echo esc_html__( 'Generates a form-tag for a drag-to-solve puzzle captcha.', 'wp-forms-puzzle-captcha' ); ?></p>
			</header>
			<div class="control-box">
				<?php
				$tgg->print( 'field_type', array( 'select_options' => array( 'puzzlecaptcha' => __( 'Puzzle captcha', 'wp-forms-puzzle-captcha' ) ) ) );
				$tgg->print( 'field_name' );
				?>
			</div>
			<footer class="insert-box">
				<?php $tgg->print( 'insert_box_content' ); ?>
			</footer>
			<?php
		}

		/**
		 *
		 * Validate puzzle captcha plugin for Contact form 7
		 */
		public function WFPC_puzzlecaptcha_validation_filter( $result, $tag ) {
			if ( isset( $tag->type ) && 'puzzlecaptcha' === $tag->type ) {
				if ( ! function_exists( 'wfpc_consume_solved_token' ) || ! wfpc_consume_solved_token( 'cf7' ) ) {
					$result->invalidate( $tag, wpcf7_get_message( 'invalid_puzzle_captcha' ) );
				}
			}
			return $result;
		}

		public function WFPC_puzzle_captcha_error_messages( $messages ) {
			return array_merge(
				$messages,
				array(
					'invalid_puzzle_captcha' => array(
						'description' => esc_html__( "Puzzle Captcha error message when the sender doesn't solve it.", 'wp-forms-puzzle-captcha' ),
						'default'     => esc_html__( 'Please solve the puzzle for form processing.', 'wp-forms-puzzle-captcha' ),
					),
				)
			);
		}

		/**
		 *
		 * Enqueue admin panel required css/js
		 */
		public function WFPC_admin_scripts() {
			wp_enqueue_style( 'wfpc-admin-css', WFPC_URL . 'assets/admin/css/admin.css', array(), WFPC_VERSION );
			wp_enqueue_script( 'wfpc-admin-js', WFPC_URL . 'assets/admin/js/admin.js', array( 'jquery' ), WFPC_VERSION );
		}

		/**
		 *
		 * Enqueue required css/js for login page and frontend
		 */
		public function WFPC_login_scripts() {
			wp_enqueue_style( 'wfpc-admin-css', WFPC_URL . 'assets/css/wfpc-puzzle-captcha.css', array(), WFPC_VERSION );
			wp_enqueue_script( 'wfpc-admin-js', WFPC_URL . 'assets/js/wfpc-puzzle-captcha.js', array( 'jquery' ), WFPC_VERSION, true );
			wp_enqueue_script( 'wfpc-login-js', WFPC_URL . 'assets/js/wfpc-custom-script.js', array( 'wfpc-admin-js' ), WFPC_VERSION, true );

			$wfpc_custom_ajax_data = wfpc_script_data();
			wp_localize_script( 'wfpc-login-js', 'wfpc_ajax', $wfpc_custom_ajax_data );
		}

		/**
		 * Enqueue required CSS/JS only when the current frontend page
		 * actually contains a form using Puzzle Captcha.
		 */
		public function WFPC_frontend_scripts() {

			$comment_captcha_enabled = get_option( 'is_captcha_enabled_for_comment_form' );

			/*
			 * WordPress comment form.
			 * Assets are needed only when comments are open and
			 * the comment captcha option is enabled.
			 */
			$comment_captcha_needed = (
				$comment_captcha_enabled &&
				is_singular() &&
				comments_open()
			);

			/*
			 * Contact Form 7.
			 * Assets are needed only when the current page contains
			 * a CF7 form which has [puzzlecaptcha].
			 */
			$cf7_captcha_needed = false;

			if ( function_exists( 'wpcf7_contact_form' ) ) {

				global $post;

				if ( $post instanceof WP_Post ) {

					preg_match_all(
						'/' . get_shortcode_regex( array( 'contact-form-7' ) ) . '/',
						$post->post_content,
						$matches
					);

					if ( ! empty( $matches[2] ) ) {

						foreach ( $matches[2] as $index => $shortcode ) {

							if ( 'contact-form-7' !== $shortcode ) {
								continue;
							}

							$attributes = shortcode_parse_atts( $matches[3][ $index ] );

							if ( empty( $attributes['id'] ) ) {
								continue;
							}

							$contact_form = wpcf7_contact_form( $attributes['id'] );

							if ( ! $contact_form ) {
								continue;
							}

							$form_content = $contact_form->prop( 'form' );

							if ( strpos( $form_content, '[puzzlecaptcha' ) !== false ) {
								$cf7_captcha_needed = true;
								break;
							}
						}
					}
				}
			}

			/*
			 * Don't load Puzzle Captcha assets on unrelated pages.
			 */
			if ( ! $comment_captcha_needed && ! $cf7_captcha_needed ) {
				return;
			}

			wp_enqueue_style(
				'wfpc-puzzle-captcha-css',
				WFPC_URL . 'assets/css/wfpc-puzzle-captcha.css',
				array(),
				WFPC_VERSION
			);

			wp_enqueue_script(
				'wfpc-puzzle-captcha-js',
				WFPC_URL . 'assets/js/wfpc-puzzle-captcha.js',
				array( 'jquery' ),
				WFPC_VERSION,
				true
			);

			wp_enqueue_script(
				'wfpc-custom-script',
				WFPC_URL . 'assets/js/wfpc-custom-script.js',
				array( 'wfpc-puzzle-captcha-js' ),
				WFPC_VERSION,
				true
			);

			$wfpc_custom_ajax_data = wfpc_script_data();

			wp_localize_script(
				'wfpc-custom-script',
				'wfpc_ajax',
				$wfpc_custom_ajax_data
			);
		}

		/**
		 * Check whether the current frontend page contains
		 * a Contact Form 7 form using [puzzlecaptcha].
		 */
		private function WFPC_current_page_has_puzzle_captcha() {

			if ( is_admin() || ! function_exists( 'wpcf7_contact_form' ) ) {
				return false;
			}

			global $post;

			if ( ! $post instanceof WP_Post ) {
				return false;
			}

			$content = $post->post_content;

			/*
			 * Find Contact Form 7 shortcodes in the page content.
			 */
			preg_match_all(
				'/' . get_shortcode_regex( array( 'contact-form-7' ) ) . '/',
				$content,
				$matches
			);

			if ( empty( $matches[2] ) ) {
				return false;
			}

			foreach ( $matches[2] as $index => $shortcode ) {

				if ( 'contact-form-7' !== $shortcode ) {
					continue;
				}

				$attributes = shortcode_parse_atts( $matches[3][ $index ] );

				if ( empty( $attributes['id'] ) ) {
					continue;
				}

				$contact_form = wpcf7_contact_form( $attributes['id'] );

				if ( ! $contact_form ) {
					continue;
				}

				$form_content = $contact_form->prop( 'form' );

				if ( strpos( $form_content, '[puzzlecaptcha' ) !== false ) {
					return true;
				}
			}

			return false;
		}
	}
}

/*
 * Starts our plugin action!
 */
new WFPC_init();
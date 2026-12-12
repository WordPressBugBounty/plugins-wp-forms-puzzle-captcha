<?php
/**
 * Shared helpers and form integration for WP Forms Puzzle Captcha.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Allowed form contexts.
 *
 * @return string[]
 */
function wfpc_allowed_forms() {
	return array( 'login', 'register', 'comment', 'lostpassword', 'cf7' );
}

/**
 * Captcha box style chosen in the settings: 'light' (default) or 'dark'.
 *
 * @return string
 */
function wfpc_get_theme() {
	$opts  = get_option( 'wfpc_appearance' );
	$theme = ( is_array( $opts ) && isset( $opts['theme'] ) ) ? $opts['theme'] : 'light';
	$theme = in_array( $theme, array( 'light', 'dark' ), true ) ? $theme : 'light';
	return apply_filters( 'wfpc_theme', $theme );
}

/**
 * CSS class for the chosen style.
 *
 * @return string
 */
function wfpc_theme_class() {
	return 'wpfc-theme-' . wfpc_get_theme();
}

/**
 * Optional accent colour from the settings, printed as a CSS variable.
 *
 * @return string Attribute string (with leading space) or empty.
 */
function wfpc_theme_style_attr() {
	$opts   = get_option( 'wfpc_appearance' );
	$accent = ( is_array( $opts ) && ! empty( $opts['accent'] ) ) ? sanitize_hex_color( $opts['accent'] ) : '';
	if ( ! $accent ) {
		return '';
	}
	return ' style="--wfpc-accent:' . esc_attr( $accent ) . '"';
}

/**
 * Data passed to the front-end scripts.
 *
 * @return array
 */
function wfpc_script_data() {
	return array(
		'url'     => admin_url( 'admin-ajax.php' ),
		'img_url' => WFPC_URL . 'assets/',
		'nonce'   => wp_create_nonce( 'wfpc_captcha' ),
		'i18n'    => array(
			'verified' => __( 'Verified. You can submit the form.', 'wp-forms-puzzle-captcha' ),
			'refresh'  => __( 'Load a new puzzle', 'wp-forms-puzzle-captcha' ),
		),
	);
}

/**
 * Create a single-use captcha challenge.
 *
 * The target position is stored server-side and is never trusted from the browser.
 *
 * @param string $form Form context.
 * @return string Challenge token, or empty string on failure.
 */
function wfpc_create_challenge( $form ) {
	$form = sanitize_key( $form );
	if ( ! in_array( $form, wfpc_allowed_forms(), true ) ) {
		return '';
	}

	$token    = wp_generate_password( 32, false, false );
	$width    = 280;
	$slider_l = 42;
	$slider_r = 9;
	$piece    = $slider_l + ( $slider_r * 2 ) + 3;
	$min_x    = $piece + 10;
	$max_x    = $width - ( $piece + 10 );
	$target_x = wp_rand( $min_x, $max_x );
	$min_y    = 10 + ( $slider_r * 2 );
	$max_y    = 155 - ( $piece + 10 );
	$target_y = wp_rand( $min_y, $max_y );

	set_transient(
		'wfpc_ch_' . $token,
		array(
			'form'     => $form,
			'target_x' => $target_x,
			'target_y' => $target_y,
			'bg'       => wp_rand( 0, 2 ),
			'solved'   => false,
			'created'  => time(),
		),
		10 * MINUTE_IN_SECONDS
	);

	return $token;
}

/**
 * Read a challenge without exposing it to untrusted callers.
 *
 * @param string $token Challenge token.
 * @return array|false
 */
function wfpc_get_challenge( $token ) {
	$token = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $token );
	if ( strlen( $token ) < 16 ) {
		return false;
	}
	$challenge = get_transient( 'wfpc_ch_' . $token );
	return is_array( $challenge ) ? $challenge : false;
}

/**
 * Basic per-IP rate limit for public captcha endpoints.
 *
 * @param string $action Action name.
 * @return bool True when the request is allowed.
 */
function wfpc_rate_limit_ok( $action ) {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key  = 'wfpc_rl_' . md5( $action . '|' . $ip );
	$hits = (int) get_transient( $key );
	if ( $hits > 30 ) {
		return false;
	}
	set_transient( $key, $hits + 1, MINUTE_IN_SECONDS );
	return true;
}

/**
 * AJAX: return the puzzle images for a valid, unsolved challenge.
 *
 * The target position stays on the server. The browser only receives the
 * background with the hole already drawn, and the matching piece.
 */
function wfpc_ajax_get_challenge() {
	/*
	 * No nonce check here on purpose: pages served from a page cache carry an old
	 * nonce and token. This endpoint only hands out a fresh, single-use, rate-limited
	 * challenge (it grants nothing by itself), and returns a fresh nonce for the
	 * verify step, which is still nonce-checked.
	 */
	if ( ! wfpc_rate_limit_ok( 'get' ) ) {
		wp_send_json_error( array( 'message' => 'rate_limited' ), 429 );
	}

	$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$form  = isset( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	if ( ! in_array( $form, wfpc_allowed_forms(), true ) ) {
		wp_send_json_error( array( 'message' => 'invalid_form' ), 400 );
	}

	$challenge = wfpc_get_challenge( $token );
	if ( ! $challenge || $challenge['form'] !== $form || ! empty( $challenge['solved'] ) ) {
		// Expired, already used, or from a cached page: issue a new challenge.
		$token     = wfpc_create_challenge( $form );
		$challenge = wfpc_get_challenge( $token );
		if ( ! $challenge ) {
			wp_send_json_error( array( 'message' => 'invalid_challenge' ), 400 );
		}
	}

	$images = wfpc_render_puzzle_images( $challenge );
	if ( ! $images ) {
		wp_send_json_error( array( 'message' => 'image_unavailable' ), 500 );
	}

	nocache_headers();
	wp_send_json_success(
		array(
			'token'      => $token,
			'nonce'      => wp_create_nonce( 'wfpc_captcha' ),
			'background' => $images['background'],
			'piece'      => $images['piece'],
		)
	);
}
add_action( 'wp_ajax_wfpc_get_challenge', 'wfpc_ajax_get_challenge' );
add_action( 'wp_ajax_nopriv_wfpc_get_challenge', 'wfpc_ajax_get_challenge' );

/**
 * AJAX: verify a drag against the server-side target. Marks the token solved.
 */
function wfpc_ajax_verify_callback() {
	check_ajax_referer( 'wfpc_captcha', 'nonce' );

	if ( ! wfpc_rate_limit_ok( 'verify' ) ) {
		wp_send_json_error( array( 'message' => 'rate_limited' ), 429 );
	}

	$token    = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$form     = isset( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : '';
	$position = isset( $_POST['position'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['position'] ) ) : -1;

	if ( ! in_array( $form, wfpc_allowed_forms(), true ) ) {
		wp_send_json_error( array( 'message' => 'invalid_form' ), 400 );
	}

	$challenge = wfpc_get_challenge( $token );
	if ( ! $challenge || $challenge['form'] !== $form || ! empty( $challenge['solved'] ) ) {
		wp_send_json_error( array( 'message' => 'invalid_challenge' ), 400 );
	}

	$tolerance = 8;
	if ( abs( $position - (float) $challenge['target_x'] ) > $tolerance ) {
		wp_send_json_error( array( 'message' => 'incorrect' ), 400 );
	}

	$challenge['solved'] = true;
	set_transient( 'wfpc_ch_' . preg_replace( '/[^a-zA-Z0-9]/', '', $token ), $challenge, 10 * MINUTE_IN_SECONDS );

	wp_send_json_success( array( 'message' => 'verified' ) );
}
add_action( 'wp_ajax_wfpc_ajax_verify', 'wfpc_ajax_verify_callback' );
add_action( 'wp_ajax_nopriv_wfpc_ajax_verify', 'wfpc_ajax_verify_callback' );

/**
 * Confirm a submitted token was solved for the expected form, then consume it.
 *
 * @param string $form Expected form context.
 * @return bool
 */
function wfpc_consume_solved_token( $form ) {
	$form  = sanitize_key( $form );
	$token = isset( $_POST['wfpc_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wfpc_token'] ) ) : '';
	if ( '' === $token ) {
		return false;
	}

	$challenge = wfpc_get_challenge( $token );
	if ( ! $challenge || $challenge['form'] !== $form || empty( $challenge['solved'] ) ) {
		return false;
	}

	delete_transient( 'wfpc_ch_' . preg_replace( '/[^a-zA-Z0-9]/', '', $token ) );
	return true;
}

/**
 * Shared captcha markup.
 *
 * @param string $form Form context.
 * @return void
 */
function wfpc_render_captcha( $form ) {
	$form        = sanitize_key( $form );
	$option_keys = array(
		'login'        => 'wfpc_login_form',
		'register'     => 'wfpc_register_form',
		'comment'      => 'wfpc_comment_form',
		'lostpassword' => 'wfpc_lost_password_form',
		'cf7'          => 'wfpc_cf7_form',
	);
	$options     = isset( $option_keys[ $form ] ) ? get_option( $option_keys[ $form ] ) : array();
	if ( ! is_array( $options ) ) {
		$options = array();
	}

	$header = ! empty( $options['header_text'] ) ? $options['header_text'] : __( 'Drag To Verify', 'wp-forms-puzzle-captcha' );
	$slider = ! empty( $options['slider_text'] ) ? $options['slider_text'] : __( 'Drag to solve the Puzzle', 'wp-forms-puzzle-captcha' );
	$again  = ! empty( $options['try_again_text'] ) ? $options['try_again_text'] : __( 'Try It Again', 'wp-forms-puzzle-captcha' );
	$token  = wfpc_create_challenge( $form );

	echo '<div class="wpfc-slidercaptcha wpfc-card ' . esc_attr( wfpc_theme_class() ) . '"' . wfpc_theme_style_attr() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- attribute is escaped in wfpc_theme_style_attr().
	echo '<div class="wpfc-card-header"><span>' . esc_html( $header ) . '</span></div>';
	echo '<div class="wpfc-card-body"><div class="wpfc-captcha"';
	echo ' data-heading="' . esc_attr( $header ) . '"';
	echo ' data-slider="' . esc_attr( $slider ) . '"';
	echo ' data-tryagain="' . esc_attr( $again ) . '"';
	echo ' data-form="' . esc_attr( $form ) . '"';
	echo ' data-token="' . esc_attr( $token ) . '"';
	echo '></div></div>';
	echo '<input type="hidden" name="wfpc_token" value="' . esc_attr( $token ) . '" />';
	echo '</div>';
}

/**
 * Add puzzle captcha to the WordPress login form.
 */
function wpfc_add_puzzle_to_login_form() {
	wfpc_render_captcha( 'login' );
}

/**
 * Add puzzle captcha to the WordPress register form.
 */
function wpfc_add_puzzle_to_register_form() {
	wfpc_render_captcha( 'register' );
}

/**
 * Add puzzle captcha to the WordPress comment form.
 *
 * @param array $fields Comment form fields.
 * @return array
 */
function wpfc_add_puzzle_catcha_to_comment_form( $fields ) {
	ob_start();
	wfpc_render_captcha( 'comment' );
	$html = ob_get_clean();

	if ( is_user_logged_in() && isset( $fields['comment'] ) ) {
		$fields['comment'] .= $html;
	} elseif ( isset( $fields['cookies'] ) ) {
		$fields['cookies'] .= $html;
	} else {
		$fields['wfpc_captcha'] = $html;
	}

	return $fields;
}

/**
 * Add puzzle captcha to the WordPress lost-password form.
 */
function wpfc_add_puzzle_to_lost_password_form() {
	wfpc_render_captcha( 'lostpassword' );
}

/**
 * Block login until the captcha token has been solved.
 *
 * @param WP_User|WP_Error $user User object.
 * @return WP_User|WP_Error
 */
function wfpc_check_login_captcha( $user ) {
	if ( is_wp_error( $user ) || ! get_option( 'is_captcha_enabled_for_login_form' ) ) {
		return $user;
	}
	if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $user;
	}
	if ( ! wfpc_consume_solved_token( 'login' ) ) {
		return new WP_Error( 'wfpc_denied', esc_html__( 'Please solve the puzzle to login.', 'wp-forms-puzzle-captcha' ) );
	}
	return $user;
}
add_filter( 'wp_authenticate_user', 'wfpc_check_login_captcha' );

/**
 * Block registration until the captcha token has been solved.
 *
 * @param WP_Error $errors Registration errors.
 * @return WP_Error
 */
function wfpc_check_register_captcha( $errors ) {
	if ( ! get_option( 'is_captcha_enabled_for_register_form' ) ) {
		return $errors;
	}
	if ( ! wfpc_consume_solved_token( 'register' ) ) {
		$errors->add( 'wfpc_denied', esc_html__( 'Please solve the puzzle to register.', 'wp-forms-puzzle-captcha' ) );
	}
	return $errors;
}
add_filter( 'registration_errors', 'wfpc_check_register_captcha' );

/**
 * Block comments until the captcha token has been solved.
 *
 * @param array $commentdata Comment data.
 * @return array
 */
function wfpc_check_comment_captcha( $commentdata ) {
	if ( ! get_option( 'is_captcha_enabled_for_comment_form' ) || is_admin() ) {
		return $commentdata;
	}
	$type = isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '';
	if ( in_array( $type, array( 'trackback', 'pingback' ), true ) ) {
		return $commentdata;
	}
	if ( ! wfpc_consume_solved_token( 'comment' ) ) {
		wp_die(
			esc_html__( 'Please solve the puzzle to comment.', 'wp-forms-puzzle-captcha' ),
			esc_html__( 'Comment blocked', 'wp-forms-puzzle-captcha' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}
	return $commentdata;
}
add_filter( 'preprocess_comment', 'wfpc_check_comment_captcha' );

/**
 * Block lost-password requests until the captcha token has been solved.
 *
 * @param WP_Error $errors Validation errors.
 * @return WP_Error
 */
function wfpc_check_lostpassword_captcha( $errors ) {
	if ( ! get_option( 'is_captcha_enabled_for_lostpassword_form' ) ) {
		return $errors;
	}
	if ( ! $errors instanceof WP_Error ) {
		$errors = new WP_Error();
	}
	if ( ! wfpc_consume_solved_token( 'lostpassword' ) ) {
		$errors->add( 'wfpc_lostpassword_error', esc_html__( 'Please solve the puzzle to continue.', 'wp-forms-puzzle-captcha' ) );
	}
	return $errors;
}
add_action( 'lostpassword_post', 'wfpc_check_lostpassword_captcha' );

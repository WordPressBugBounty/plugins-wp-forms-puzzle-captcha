<?php
/**
 * Login form settings.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $_POST['wfpc_login_save'] ) ) {
	check_admin_referer( 'wfpc_save_login', 'wfpc_login_nonce' );
	$enabled = isset( $_POST['is_captcha_enabled_for_login_form'] ) ? '1' : '';
	$texts   = isset( $_POST['wfpc_login_form'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['wfpc_login_form'] ) ) : array();
	update_option( 'is_captcha_enabled_for_login_form', $enabled );
	update_option( 'wfpc_login_form', $texts );
	echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'wp-forms-puzzle-captcha' ) . '</p></div>';
}

$wfpc_login_form = get_option( 'wfpc_login_form' );
if ( ! is_array( $wfpc_login_form ) ) {
	$wfpc_login_form = array();
}
?>
<h2><?php echo esc_html__( 'Login Form Setting', 'wp-forms-puzzle-captcha' ); ?></h2>
<p><?php echo esc_html__( 'You can enable or disable the puzzle captcha for the WordPress login form below.', 'wp-forms-puzzle-captcha' ); ?></p>
<form method="post">
	<?php wp_nonce_field( 'wfpc_save_login', 'wfpc_login_nonce' ); ?>
	<table class="form-table">
		<tr valign="top">
			<th scope="row"><?php echo esc_html__( 'Is enable?', 'wp-forms-puzzle-captcha' ); ?></th>
			<td><label for="iceflf"><input <?php checked( (bool) get_option( 'is_captcha_enabled_for_login_form' ) ); ?> id="iceflf" type="checkbox" name="is_captcha_enabled_for_login_form" value="1" /> <?php echo esc_html__( 'Select this to enable the puzzle captcha on the login form.', 'wp-forms-puzzle-captcha' ); ?></label></td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbht"><?php echo esc_html__( 'Captcha Box Header Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_login_form['header_text'] ) ? $wfpc_login_form['header_text'] : '' ); ?>" id="wfpc_cbht" type="text" name="wfpc_login_form[header_text]" /></td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbst"><?php echo esc_html__( 'Captcha Box Slider Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_login_form['slider_text'] ) ? $wfpc_login_form['slider_text'] : '' ); ?>" id="wfpc_cbst" type="text" name="wfpc_login_form[slider_text]" /></td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbtat"><?php echo esc_html__( 'Captcha Box Try Again Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_login_form['try_again_text'] ) ? $wfpc_login_form['try_again_text'] : '' ); ?>" id="wfpc_cbtat" type="text" name="wfpc_login_form[try_again_text]" /></td>
		</tr>
	</table>
	<?php submit_button( __( 'Save Changes', 'wp-forms-puzzle-captcha' ), 'primary', 'wfpc_login_save' ); ?>
</form>

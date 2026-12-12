<?php
/**
 * Register form settings.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $_POST['wfpc_register_save'] ) ) {
	check_admin_referer( 'wfpc_save_register', 'wfpc_register_nonce' );
	$enabled = isset( $_POST['is_captcha_enabled_for_register_form'] ) ? '1' : '';
	$texts   = isset( $_POST['wfpc_register_form'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['wfpc_register_form'] ) ) : array();
	update_option( 'is_captcha_enabled_for_register_form', $enabled );
	update_option( 'wfpc_register_form', $texts );
	echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'wp-forms-puzzle-captcha' ) . '</p></div>';
}

$wfpc_register_form = get_option( 'wfpc_register_form' );
if ( ! is_array( $wfpc_register_form ) ) {
	$wfpc_register_form = array();
}
$users_can_register = get_option( 'users_can_register' );
?>
<h2><?php echo esc_html__( 'Register Form Setting', 'wp-forms-puzzle-captcha' ); ?></h2>
<?php if ( $users_can_register ) : ?>
	<p><?php echo esc_html__( 'You can enable or disable the puzzle captcha for the WordPress registration form below.', 'wp-forms-puzzle-captcha' ); ?></p>
	<form method="post">
		<?php wp_nonce_field( 'wfpc_save_register', 'wfpc_register_nonce' ); ?>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php echo esc_html__( 'Is enable?', 'wp-forms-puzzle-captcha' ); ?></th>
				<td><label for="icefrf"><input <?php checked( (bool) get_option( 'is_captcha_enabled_for_register_form' ) ); ?> id="icefrf" type="checkbox" name="is_captcha_enabled_for_register_form" value="1" /> <?php echo esc_html__( 'Select this to enable the puzzle captcha on the registration form.', 'wp-forms-puzzle-captcha' ); ?></label></td>
			</tr>
			<tr valign="top">
				<th scope="row"><label for="wfpc_cbht"><?php echo esc_html__( 'Captcha Box Header Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
				<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_register_form['header_text'] ) ? $wfpc_register_form['header_text'] : '' ); ?>" id="wfpc_cbht" type="text" name="wfpc_register_form[header_text]" /></td>
			</tr>
			<tr valign="top">
				<th scope="row"><label for="wfpc_cbst"><?php echo esc_html__( 'Captcha Box Slider Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
				<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_register_form['slider_text'] ) ? $wfpc_register_form['slider_text'] : '' ); ?>" id="wfpc_cbst" type="text" name="wfpc_register_form[slider_text]" /></td>
			</tr>
			<tr valign="top">
				<th scope="row"><label for="wfpc_cbtat"><?php echo esc_html__( 'Captcha Box Try Again Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
				<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_register_form['try_again_text'] ) ? $wfpc_register_form['try_again_text'] : '' ); ?>" id="wfpc_cbtat" type="text" name="wfpc_register_form[try_again_text]" /></td>
			</tr>
		</table>
		<?php submit_button( __( 'Save Changes', 'wp-forms-puzzle-captcha' ), 'primary', 'wfpc_register_save' ); ?>
	</form>
<?php else : ?>
	<p><?php echo esc_html__( 'You must enable registration in WordPress settings first.', 'wp-forms-puzzle-captcha' ); ?></p>
	<p><?php echo esc_html__( 'To enable registration, please', 'wp-forms-puzzle-captcha' ); ?> <a href="<?php echo esc_url( admin_url( 'options-general.php#users_can_register' ) ); ?>"><?php echo esc_html__( 'click here', 'wp-forms-puzzle-captcha' ); ?></a>.</p>
<?php endif; ?>

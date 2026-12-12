<?php
/**
 * Contact Form 7 settings.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $_POST['wfpc_cf7_save'] ) ) {
	check_admin_referer( 'wfpc_save_cf7', 'wfpc_cf7_nonce' );
	$texts = isset( $_POST['wfpc_cf7_form'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['wfpc_cf7_form'] ) ) : array();
	update_option( 'wfpc_cf7_form', $texts );
	echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'wp-forms-puzzle-captcha' ) . '</p></div>';
}

$wfpc_cf7_form = get_option( 'wfpc_cf7_form' );
if ( ! is_array( $wfpc_cf7_form ) ) {
	$wfpc_cf7_form = array();
}
?>
<h2><?php echo esc_html__( 'Contact Form 7 Texts Setting', 'wp-forms-puzzle-captcha' ); ?></h2>
<form method="post">
	<?php wp_nonce_field( 'wfpc_save_cf7', 'wfpc_cf7_nonce' ); ?>
	<table class="form-table">
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbht"><?php echo esc_html__( 'Captcha Box Header Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_cf7_form['header_text'] ) ? $wfpc_cf7_form['header_text'] : '' ); ?>" id="wfpc_cbht" type="text" name="wfpc_cf7_form[header_text]" /></td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbst"><?php echo esc_html__( 'Captcha Box Slider Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_cf7_form['slider_text'] ) ? $wfpc_cf7_form['slider_text'] : '' ); ?>" id="wfpc_cbst" type="text" name="wfpc_cf7_form[slider_text]" /></td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_cbtat"><?php echo esc_html__( 'Captcha Box Try Again Text', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td><input class="large-text" value="<?php echo esc_attr( isset( $wfpc_cf7_form['try_again_text'] ) ? $wfpc_cf7_form['try_again_text'] : '' ); ?>" id="wfpc_cbtat" type="text" name="wfpc_cf7_form[try_again_text]" /></td>
		</tr>
	</table>
	<?php submit_button( __( 'Save Changes', 'wp-forms-puzzle-captcha' ), 'primary', 'wfpc_cf7_save' ); ?>
</form>

<h2><?php echo esc_html__( 'Contact Form 7 Setting', 'wp-forms-puzzle-captcha' ); ?></h2>
<?php if ( function_exists( 'wpcf7_add_form_tag' ) ) : ?>
	<p><?php echo esc_html__( 'Add the puzzle captcha from the Contact Form 7 form builder. A custom tag is available next to the other form tags.', 'wp-forms-puzzle-captcha' ); ?></p>
	<p><?php echo esc_html__( 'Add the puzzle captcha field in Contact Form 7 as shown below:', 'wp-forms-puzzle-captcha' ); ?></p>
	<p><img src="<?php echo esc_url( WFPC_URL . 'assets/screen-shots/add-puzzle-captcha-to-cf7-1.png' ); ?>" alt="<?php echo esc_attr__( 'Contact Form 7 tag generator', 'wp-forms-puzzle-captcha' ); ?>" /></p>
	<p><img src="<?php echo esc_url( WFPC_URL . 'assets/screen-shots/add-puzzle-captcha-to-cf7-2.png' ); ?>" alt="<?php echo esc_attr__( 'Insert puzzle captcha tag', 'wp-forms-puzzle-captcha' ); ?>" /></p>
	<p><?php echo esc_html__( 'Then click Insert Tag to add that tag to the form.', 'wp-forms-puzzle-captcha' ); ?></p>
<?php else : ?>
	<p><?php echo esc_html__( 'Contact Form 7 is not installed or not active.', 'wp-forms-puzzle-captcha' ); ?></p>
<?php endif; ?>

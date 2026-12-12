<?php
/**
 * Appearance settings: captcha box style and accent colour.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( isset( $_POST['wfpc_appearance_save'] ) ) {
	check_admin_referer( 'wfpc_save_appearance', 'wfpc_appearance_nonce' );
	$theme  = isset( $_POST['wfpc_appearance']['theme'] ) ? sanitize_key( wp_unslash( $_POST['wfpc_appearance']['theme'] ) ) : 'light';
	$accent = isset( $_POST['wfpc_appearance']['accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['wfpc_appearance']['accent'] ) ) : '';
	update_option(
		'wfpc_appearance',
		array(
			'theme'  => in_array( $theme, array( 'light', 'dark' ), true ) ? $theme : 'light',
			'accent' => $accent ? $accent : '',
		)
	);
	echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'wp-forms-puzzle-captcha' ) . '</p></div>';
}

$wfpc_appearance = get_option( 'wfpc_appearance' );
if ( ! is_array( $wfpc_appearance ) ) {
	$wfpc_appearance = array();
}
$wfpc_theme  = isset( $wfpc_appearance['theme'] ) && 'dark' === $wfpc_appearance['theme'] ? 'dark' : 'light';
$wfpc_accent = isset( $wfpc_appearance['accent'] ) ? $wfpc_appearance['accent'] : '';
?>
<h2><?php echo esc_html__( 'Captcha Box Appearance', 'wp-forms-puzzle-captcha' ); ?></h2>
<p><?php echo esc_html__( 'Choose how the puzzle captcha box looks on all forms. Pick the style that suits the background it sits on.', 'wp-forms-puzzle-captcha' ); ?></p>
<form method="post">
	<?php wp_nonce_field( 'wfpc_save_appearance', 'wfpc_appearance_nonce' ); ?>
	<table class="form-table">
		<tr valign="top">
			<th scope="row"><?php echo esc_html__( 'Style', 'wp-forms-puzzle-captcha' ); ?></th>
			<td>
				<fieldset>
					<label><input type="radio" name="wfpc_appearance[theme]" value="light" <?php checked( 'light', $wfpc_theme ); ?> /> <?php echo esc_html__( 'Light', 'wp-forms-puzzle-captcha' ); ?></label><br />
					<label><input type="radio" name="wfpc_appearance[theme]" value="dark" <?php checked( 'dark', $wfpc_theme ); ?> /> <?php echo esc_html__( 'Dark', 'wp-forms-puzzle-captcha' ); ?></label>
					<p class="description"><?php echo esc_html__( 'Light suits light page backgrounds. Dark suits dark page backgrounds.', 'wp-forms-puzzle-captcha' ); ?></p>
				</fieldset>
			</td>
		</tr>
		<tr valign="top">
			<th scope="row"><label for="wfpc_accent"><?php echo esc_html__( 'Accent colour', 'wp-forms-puzzle-captcha' ); ?></label></th>
			<td>
				<input type="text" id="wfpc_accent" name="wfpc_appearance[accent]" value="<?php echo esc_attr( $wfpc_accent ); ?>" placeholder="#2563eb" pattern="#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3}" class="regular-text" />
				<p class="description"><?php echo esc_html__( 'Optional. A hex colour such as #2563eb for the slider handle and highlights. Leave empty to use the default.', 'wp-forms-puzzle-captcha' ); ?>
				<?php
				/* translators: %s: CSS variable name */
				printf( esc_html__( 'Themes can also set the %s CSS variable.', 'wp-forms-puzzle-captcha' ), '<code>--wfpc-accent</code>' );
				?>
				</p>
			</td>
		</tr>
	</table>
	<?php submit_button( __( 'Save Changes', 'wp-forms-puzzle-captcha' ), 'primary', 'wfpc_appearance_save' ); ?>
</form>

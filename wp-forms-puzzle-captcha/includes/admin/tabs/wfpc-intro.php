<?php
/**
 * Plugin introduction tab.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h2><?php echo esc_html__( 'Introduction', 'wp-forms-puzzle-captcha' ); ?></h2>
<p><?php echo esc_html__( 'WP Forms Puzzle Captcha adds a drag-to-solve puzzle on the WordPress login, registration, lost password and comment forms, and on Contact Form 7.', 'wp-forms-puzzle-captcha' ); ?></p>
<p><?php echo esc_html__( 'Use the tabs above to turn the captcha on for each form and to change the text visitors see.', 'wp-forms-puzzle-captcha' ); ?></p>
<p><?php echo esc_html__( 'The puzzle position is checked on the server. A visitor cannot skip it by calling the verify request directly.', 'wp-forms-puzzle-captcha' ); ?></p>

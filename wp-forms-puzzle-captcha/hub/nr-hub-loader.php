<?php
/**
 * Nitin Rathod Hub loader.
 *
 * Every Nitin Rathod plugin bundles a copy of the /hub/ folder and includes this
 * file from its main plugin file. Each copy announces its version; on
 * plugins_loaded (priority 1) only the NEWEST copy's class file is loaded, so all
 * plugins share one hub no matter which of them are active.
 *
 * Keep this file tiny and backwards compatible: an old copy of it may be the one
 * that defines these functions.
 *
 * @package NR_Hub
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'nr_hub_add_candidate' ) ) {

	/**
	 * Announce a bundled hub copy.
	 *
	 * @param string $version Hub version of this copy.
	 * @param string $dir     Absolute path of this copy's /hub/ folder.
	 */
	function nr_hub_add_candidate( $version, $dir ) {
		if ( ! isset( $GLOBALS['nr_hub_candidates'] ) || ! is_array( $GLOBALS['nr_hub_candidates'] ) ) {
			$GLOBALS['nr_hub_candidates'] = array();
		}
		$GLOBALS['nr_hub_candidates'][] = array(
			'version' => (string) $version,
			'dir'     => untrailingslashit( (string) $dir ),
		);
		if ( did_action( 'plugins_loaded' ) ) { // Late include (e.g. activation sandbox).
			nr_hub_boot();
		}
	}

	/** Load the newest hub copy once. */
	function nr_hub_boot() {
		if ( class_exists( 'NR_Hub', false ) || empty( $GLOBALS['nr_hub_candidates'] ) ) {
			return;
		}
		$list = $GLOBALS['nr_hub_candidates'];
		usort(
			$list,
			function ( $a, $b ) {
				return version_compare( $b['version'], $a['version'] );
			}
		);
		foreach ( $list as $c ) {
			$file = $c['dir'] . '/class-nr-hub.php';
			if ( is_readable( $file ) ) {
				require_once $file;
				if ( class_exists( 'NR_Hub', false ) ) {
					NR_Hub::boot( $c, $GLOBALS['nr_hub_candidates'] );
				}
				return;
			}
		}
	}
	add_action( 'plugins_loaded', 'nr_hub_boot', 1 );

	/**
	 * True when the hub is loaded and grouping is on. Plugins fall back to their
	 * own top-level menus when this returns false.
	 *
	 * @return bool
	 */
	function nr_hub_is_enabled() {
		return class_exists( 'NR_Hub', false ) && NR_Hub::enabled();
	}
}

nr_hub_add_candidate( '1.0.2', __DIR__ );

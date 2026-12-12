<?php
/**
 * Draw the puzzle on the server so the answer position is not sent to the browser.
 *
 * @package WP_Forms_Puzzle_Captcha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Points along a canvas-style arc.
 *
 * @param float $cx    Centre x.
 * @param float $cy    Centre y.
 * @param float $r     Radius.
 * @param float $start Start angle.
 * @param float $end   End angle.
 * @param bool  $ccw   Counter-clockwise when true.
 * @return array
 */
function wfpc_arc_points( $cx, $cy, $r, $start, $end, $ccw = false ) {
	$points = array();
	if ( ! $ccw ) {
		while ( $end < $start ) {
			$end += 2 * M_PI;
		}
		$sweep = $end - $start;
		$steps = max( 8, (int) ceil( $sweep / ( M_PI / 18 ) ) );
		for ( $i = 0; $i <= $steps; $i++ ) {
			$angle    = $start + ( $sweep * ( $i / $steps ) );
			$points[] = array( $cx + ( $r * cos( $angle ) ), $cy + ( $r * sin( $angle ) ) );
		}
	} else {
		while ( $end > $start ) {
			$end -= 2 * M_PI;
		}
		$sweep = $start - $end;
		$steps = max( 8, (int) ceil( $sweep / ( M_PI / 18 ) ) );
		for ( $i = 0; $i <= $steps; $i++ ) {
			$angle    = $start - ( $sweep * ( $i / $steps ) );
			$points[] = array( $cx + ( $r * cos( $angle ) ), $cy + ( $r * sin( $angle ) ) );
		}
	}
	return $points;
}

/**
 * Puzzle outline used by the slider.
 *
 * @param float $x Left of the piece body.
 * @param float $y Top of the piece body.
 * @return array
 */
function wfpc_piece_polygon( $x, $y ) {
	$l   = 42;
	$r   = 9;
	$pts = array();

	$pts[] = array( $x, $y );
	$pts   = array_merge( $pts, wfpc_arc_points( $x + ( $l / 2 ), $y - $r + 2, $r, 0.72 * M_PI, 2.26 * M_PI ) );
	$pts[] = array( $x + $l, $y );
	$pts   = array_merge( $pts, wfpc_arc_points( $x + $l + $r - 2, $y + ( $l / 2 ), $r, 1.21 * M_PI, 2.78 * M_PI ) );
	$pts[] = array( $x + $l, $y + $l );
	$pts[] = array( $x, $y + $l );
	$pts   = array_merge( $pts, wfpc_arc_points( $x + $r - 2, $y + ( $l / 2 ), $r + 0.4, 2.76 * M_PI, 1.24 * M_PI, true ) );
	$pts[] = array( $x, $y );

	return $pts;
}

/**
 * Flatten polygon points for GD.
 *
 * @param array $pts Points.
 * @param float $dx  Horizontal shift.
 * @param float $dy  Vertical shift.
 * @return int[]
 */
function wfpc_polygon_flat( $pts, $dx = 0, $dy = 0 ) {
	$flat = array();
	foreach ( $pts as $point ) {
		$flat[] = (int) round( $point[0] + $dx );
		$flat[] = (int) round( $point[1] + $dy );
	}
	return $flat;
}


/**
 * Draw a filled polygon on PHP 7 and PHP 8.
 *
 * @param GdImage|resource $image Image.
 * @param int[]            $points Points.
 * @param int              $color Color.
 * @return void
 */
function wfpc_filled_polygon( $image, $points, $color ) {
	if ( PHP_VERSION_ID >= 80000 ) {
		imagefilledpolygon( $image, $points, $color );
		return;
	}
	imagefilledpolygon( $image, $points, (int) ( count( $points ) / 2 ), $color );
}

/**
 * Draw a polygon outline on PHP 7 and PHP 8.
 *
 * @param GdImage|resource $image Image.
 * @param int[]            $points Points.
 * @param int              $color Color.
 * @return void
 */
function wfpc_polygon( $image, $points, $color ) {
	if ( PHP_VERSION_ID >= 80000 ) {
		imagepolygon( $image, $points, $color );
		return;
	}
	imagepolygon( $image, $points, (int) ( count( $points ) / 2 ), $color );
}

/**
 * Render the background hole and the draggable piece.
 *
 * @param array $challenge Challenge data.
 * @return array|false {
 *     @type string $background Data URI.
 *     @type string $piece      Data URI.
 * }
 */
function wfpc_render_puzzle_images( $challenge ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagepng' ) || ! function_exists( 'imagecreatefrompng' ) ) {
		return false;
	}

	$index = isset( $challenge['bg'] ) ? (int) $challenge['bg'] : 0;
	$index = max( 0, min( 2, $index ) );
	$path  = WFPC_DIR . 'assets/images/bg' . $index . '.png';
	if ( ! is_readable( $path ) ) {
		return false;
	}

	$src = imagecreatefrompng( $path );
	if ( ! $src ) {
		return false;
	}

	$width  = 278;
	$height = 155;
	$x      = isset( $challenge['target_x'] ) ? (int) $challenge['target_x'] : 0;
	$y      = isset( $challenge['target_y'] ) ? (int) $challenge['target_y'] : 40;
	$piece_w = 63;

	$bg = imagecreatetruecolor( $width, $height );
	imagecopyresampled( $bg, $src, 0, 0, 0, 0, $width, $height, imagesx( $src ), imagesy( $src ) );
	imagealphablending( $bg, true );

	$poly   = wfpc_polygon_flat( wfpc_piece_polygon( $x, $y ) );
	$count  = (int) ( count( $poly ) / 2 );
	$fill   = imagecolorallocatealpha( $bg, 0, 0, 0, 70 );
	$stroke = imagecolorallocatealpha( $bg, 255, 255, 255, 20 );
	wfpc_filled_polygon( $bg, $poly, $fill );
	imagesetthickness( $bg, 2 );
	wfpc_polygon( $bg, $poly, $stroke );

	$piece = imagecreatetruecolor( $piece_w, $height );
	imagealphablending( $piece, false );
	imagesavealpha( $piece, true );
	$transparent = imagecolorallocatealpha( $piece, 0, 0, 0, 127 );
	imagefilledrectangle( $piece, 0, 0, $piece_w, $height, $transparent );

	$mask = imagecreatetruecolor( $piece_w, $height );
	imagealphablending( $mask, false );
	imagesavealpha( $mask, true );
	imagefilledrectangle( $mask, 0, 0, $piece_w, $height, imagecolorallocatealpha( $mask, 0, 0, 0, 127 ) );
	imagealphablending( $mask, true );

	$shift = -( $x - 3 );
	$ppoly = wfpc_polygon_flat( wfpc_piece_polygon( $x, $y ), $shift, 1 );
	$pcount = (int) ( count( $ppoly ) / 2 );
	wfpc_filled_polygon( $mask, $ppoly, imagecolorallocatealpha( $mask, 255, 255, 255, 0 ) );

	$photo = imagecreatetruecolor( $piece_w, $height );
	imagealphablending( $photo, true );
	$scale_x = imagesx( $src ) / $width;
	imagecopyresampled(
		$photo,
		$src,
		0,
		0,
		(int) round( ( $x - 3 ) * $scale_x ),
		0,
		$piece_w,
		$height,
		(int) round( $piece_w * $scale_x ),
		imagesy( $src )
	);

	for ( $py = 0; $py < $height; $py++ ) {
		for ( $px = 0; $px < $piece_w; $px++ ) {
			$mask_alpha = ( imagecolorat( $mask, $px, $py ) >> 24 ) & 0x7F;
			if ( $mask_alpha > 100 ) {
				continue;
			}
			imagesetpixel( $piece, $px, $py, imagecolorat( $photo, $px, $py ) );
		}
	}

	imagealphablending( $piece, true );
	imagesetthickness( $piece, 2 );
	wfpc_polygon( $piece, $ppoly, imagecolorallocatealpha( $piece, 255, 255, 255, 20 ) );

	$background_uri = wfpc_png_data_uri( $bg );
	$piece_uri      = wfpc_png_data_uri( $piece );

	imagedestroy( $src );
	imagedestroy( $bg );
	imagedestroy( $piece );
	imagedestroy( $mask );
	imagedestroy( $photo );

	if ( ! $background_uri || ! $piece_uri ) {
		return false;
	}

	return array(
		'background' => $background_uri,
		'piece'      => $piece_uri,
	);
}

/**
 * Encode a GD image as a PNG data URI.
 *
 * @param GdImage|resource $image Image.
 * @return string
 */
function wfpc_png_data_uri( $image ) {
	ob_start();
	imagepng( $image );
	$png = ob_get_clean();
	if ( ! is_string( $png ) || '' === $png ) {
		return '';
	}
	return 'data:image/png;base64,' . base64_encode( $png ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

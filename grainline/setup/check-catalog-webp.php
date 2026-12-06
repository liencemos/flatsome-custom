<?php
/**
 * WP-CLI regression fixture for same-stem Woo thumbnails. Run on a local demo.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( ! function_exists( 'imagecreatetruecolor' ) || ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
	WP_CLI::error( 'The fixture needs GD and a WebP-capable WordPress image editor.' );
}

$uploads  = wp_upload_dir();
$relative = 'gl-catalog-test-' . wp_generate_uuid4();
$dir      = trailingslashit( $uploads['basedir'] ) . $relative;
if ( ! wp_mkdir_p( $dir ) ) {
	WP_CLI::error( 'Could not create the catalog fixture directory.' );
}

$attachments = array();
$products    = array();
$error       = '';
try {
	foreach ( array( 'jpg' => 0xe01014, 'png' => 0x1151c4 ) as $ext => $color ) {
		$file = 'cap.' . $ext;
		$path = $dir . '/' . $file;
		$type = 'jpg' === $ext ? 'image/jpeg' : 'image/png';
		$image = imagecreatetruecolor( 48, 48 );
		imagefill( $image, 0, 0, $color );
		if ( ! ( 'jpg' === $ext ? imagejpeg( $image, $path ) : imagepng( $image, $path ) ) ) {
			throw new RuntimeException( 'Could not create fixture ' . $file );
		}
		$attachment = wp_insert_attachment( array( 'post_mime_type' => $type, 'post_title' => 'Catalog fixture ' . $ext ), $path, 0, true );
		if ( is_wp_error( $attachment ) ) {
			throw new RuntimeException( $attachment->get_error_message() );
		}
		$attachments[] = $attachment;
		wp_update_attachment_metadata(
			$attachment,
			array(
				'file' => $relative . '/' . $file,
				'width' => 48,
				'height' => 48,
				'sizes' => array( 'woocommerce_thumbnail' => array( 'file' => $file, 'width' => 48, 'height' => 48, 'mime-type' => $type ) ),
			)
		);
		$fixture_product = new WC_Product_Simple();
		$fixture_product->set_name( 'Catalog fixture ' . $ext );
		$fixture_product->set_status( 'draft' );
		$fixture_product->set_image_id( $attachment );
		$products[] = $fixture_product->save();
	}

	( static function ( $args ) {
		require __DIR__ . '/regenerate-catalog-webp.php';
	} )( $products );

	$files = array();
	foreach ( $attachments as $attachment ) {
		$sizes = gl_catalog_webp_sizes( $attachment );
		if ( empty( $sizes[48]['file'] ) ) {
			throw new RuntimeException( 'Missing WebP fixture derivative.' );
		}
		$files[] = $dir . '/' . $sizes[48]['file'];
	}
	if ( $files[0] === $files[1] || hash_file( 'sha256', $files[0] ) === hash_file( 'sha256', $files[1] ) ) {
		throw new RuntimeException( 'Same-stem JPEG and PNG resolved to the same WebP photo.' );
	}
} catch ( Throwable $e ) {
	$error = $e->getMessage();
} finally {
	foreach ( $products as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $attachments as $id ) {
		wp_delete_attachment( $id, true );
	}
	foreach ( glob( $dir . '/*' ) as $file ) {
		wp_delete_file( $file );
	}
	rmdir( $dir );
}
if ( $error ) {
	WP_CLI::error( $error );
}
WP_CLI::success( 'Same-stem JPEG and PNG retain separate WebP paths and photo contents.' );

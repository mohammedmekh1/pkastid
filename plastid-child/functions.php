<?php
/**
 * Plastid Child: الخط والألوان المعتمدة فوق قالب جنة.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	// بعد ملفات جنة حتى تغلب ألواننا وخطنا.
	wp_enqueue_style( 'plastid-child', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}, 999 );

// الخط محلي، فلا حاجة لتحميل خطوط fontstatic الخارجية.
add_filter( 'style_loader_src', function ( $src ) {
	return ( false !== strpos( (string) $src, 'fontstatic.com' ) ) ? false : $src;
} );

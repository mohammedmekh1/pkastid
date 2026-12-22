<?php
/**
 * Plastid Child — قالب فرعي لجنة.
 * عناصر المقال "أنماط" من مكوّنات ووردبريس الأساسية، فيبقى محتواها سليماً لو تغيّر القالب.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	// بعد ملفات جنة حتى تغلب قواعدنا.
	wp_enqueue_style( 'plastid-child', get_stylesheet_uri(), array(), $v );
	wp_enqueue_style( 'plastid-blocks', get_stylesheet_directory_uri() . '/assets/blocks.css', array(), $v );
}, 999 );

// الخط أصبح محلياً، فلا حاجة لتحميل خطوط fontstatic الخارجية.
add_filter( 'style_loader_src', function ( $src ) {
	return ( false !== strpos( (string) $src, 'fontstatic.com' ) ) ? false : $src;
} );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/blocks.css' );
} );

add_action( 'init', function () {
	register_block_pattern_category( 'plastid', array( 'label' => 'Plastid' ) );

	$group = function ( $class, $inner ) {
		return '<!-- wp:group {"className":"pl-box ' . $class . '"} --><div class="wp-block-group pl-box ' . $class . '">' . $inner . '</div><!-- /wp:group -->';
	};
	$h = function ( $text ) {
		return '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">' . $text . '</h3><!-- /wp:heading -->';
	};
	$p = function ( $text ) {
		return '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->';
	};
	$list = function ( $item, $ordered = false ) {
		$tag  = $ordered ? 'ol' : 'ul';
		$attr = $ordered ? ' {"ordered":true}' : '';
		return '<!-- wp:list' . $attr . ' --><' . $tag . ' class="wp-block-list"><!-- wp:list-item --><li>' . $item . '</li><!-- /wp:list-item --></' . $tag . '><!-- /wp:list -->';
	};

	$patterns = array(
		'key-points' => array( 'أبرز النقاط', $group( 'pl-key', $h( 'أبرز النقاط' ) . $list( 'اكتب النقطة الأولى' ) ) ),
		'term'       => array( 'صندوق مصطلح', $group( 'pl-term', $h( 'ما معنى…؟' ) . $p( 'اكتب التعريف المبسط هنا.' ) ) ),
		'stat'       => array(
			'صندوق رقم',
			$group(
				'pl-stat',
				'<!-- wp:paragraph {"className":"pl-num"} --><p class="pl-num">00</p><!-- /wp:paragraph -->' . $p( 'ماذا يعني الرقم، ومصدره وتاريخه.' )
			),
		),
		'sources'    => array( 'المصادر', $group( 'pl-sources', $h( 'المصادر' ) . $list( 'اسم المصدر ورابطه وتاريخ الاطلاع', true ) ) ),
	);

	foreach ( $patterns as $slug => $pattern ) {
		register_block_pattern(
			'plastid/' . $slug,
			array(
				'title'      => $pattern[0],
				'categories' => array( 'plastid' ),
				'content'    => $pattern[1],
			)
		);
	}
} );

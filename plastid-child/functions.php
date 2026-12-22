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

/*
 * منع تكرار المواد بين أقسام الرئيسية: يعرض كل قسم ما لم يظهر أعلاه،
 * وإذا بقيت له أقل من مادتين يكمل بالأحدث حتى لا يبدو فارغاً.
 */
function plastid_block_ids( $block ) {
	if ( empty( $block['id'] ) ) {
		return array();
	}
	return get_posts(
		array(
			'category__in'     => array_map( 'intval', (array) $block['id'] ),
			'posts_per_page'   => 50,
			'fields'           => 'ids',
			'suppress_filters' => false,
		)
	);
}

function plastid_shown( $add = array() ) {
	static $shown = array();
	$shown = array_merge( $shown, $add );
	return $shown;
}

// الشريط العلوي لا يمر بمرشّح الأقسام، فنسجل مواده هنا.
add_action( 'TieLabs/Builder/before_block', function ( $block ) {
	if ( is_front_page() && isset( $block['style'] ) && 0 === strpos( $block['style'], 'slider' ) ) {
		plastid_shown( array_slice( plastid_block_ids( $block ), 0, max( 1, (int) $block['number'] ) ) );
	}
} );

add_filter( 'TieLabs/Builder/Block/args', function ( $block ) {
	if ( ! is_front_page() || ! empty( $block['posts'] ) || ! empty( $block['pagi'] ) ) {
		return $block;
	}
	$ids = plastid_block_ids( $block );
	if ( ! $ids ) {
		return $block;
	}
	$fresh = array_values( array_diff( $ids, plastid_shown() ) );
	if ( count( $fresh ) < 2 ) {
		$fresh = array_merge( $fresh, array_values( array_diff( $ids, $fresh ) ) );
	}
	$chosen = array_slice( $fresh, 0, empty( $block['number'] ) ? 3 : (int) $block['number'] );
	plastid_shown( $chosen );
	$block['posts'] = implode( ',', $chosen );
	return $block;
} );

/* فهرس تلقائي للمقالات التي فيها ثلاثة عناوين فرعية فأكثر. */
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	wp_print_inline_script_tag( <<<'JS'
(function () {
	var entry = document.querySelector('.entry-content');
	if (!entry) return;
	var heads = [].filter.call(entry.querySelectorAll('h2, h3'), function (h) {
		return h.textContent.trim() && !h.closest('.pl-box');
	});
	if (heads.length < 3) return;
	var box = document.createElement('nav');
	box.className = 'pl-box pl-term';
	var title = document.createElement('h3');
	title.textContent = document.documentElement.dir === 'rtl' ? 'في هذه المادة' : 'In this story';
	var list = document.createElement('ol');
	heads.forEach(function (h, i) {
		if (!h.id) h.id = 'sec-' + (i + 1);
		var link = document.createElement('a');
		link.href = '#' + h.id;
		link.textContent = h.textContent.trim();
		var item = document.createElement('li');
		item.appendChild(link);
		list.appendChild(item);
	});
	box.append(title, list);
	entry.prepend(box);
})();
JS
	);
}, 50 );

/* أزرار المشاركة أسفل المقال. */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$url   = get_permalink();
	$u     = rawurlencode( $url );
	$t     = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) );
	$ar    = is_rtl();
	$links = array(
		( $ar ? 'واتساب' : 'WhatsApp' ) => "https://wa.me/?text={$t}%20{$u}",
		( $ar ? 'تلغرام' : 'Telegram' ) => "https://t.me/share/url?url={$u}&text={$t}",
		'X'                              => "https://x.com/intent/post?url={$u}&text={$t}",
		( $ar ? 'فيسبوك' : 'Facebook' ) => "https://www.facebook.com/sharer/sharer.php?u={$u}",
	);
	$html = '<div class="pl-share"><strong>' . esc_html( $ar ? 'شارك:' : 'Share:' ) . '</strong>';
	foreach ( $links as $label => $href ) {
		$html .= '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $label ) . '</a>';
	}
	$html .= '<button type="button" data-url="' . esc_url( $url ) . '" data-done="' . esc_attr( $ar ? 'نُسخ ✓' : 'Copied ✓' ) . '" onclick="var b=this;navigator.clipboard.writeText(b.dataset.url).then(function(){b.textContent=b.dataset.done})">'
		. esc_html( $ar ? 'نسخ الرابط' : 'Copy link' ) . '</button></div>';
	return $content . $html;
}, 20 );

/* التعليقات على المقالات معطلة. */
add_filter( 'comments_open', function ( $open, $post_id ) {
	return 'post' === get_post_type( $post_id ) ? false : $open;
}, 20, 2 );
add_filter( 'comments_array', function ( $comments, $post_id ) {
	return 'post' === get_post_type( $post_id ) ? array() : $comments;
}, 20, 2 );
add_filter( 'get_comments_number', function ( $count, $post_id ) {
	return 'post' === get_post_type( $post_id ) ? 0 : $count;
}, 20, 2 );

/* خط العناوين. */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'plastid-headings', 'https://fonts.googleapis.com/css2?family=El+Messiri:wght@600;700&display=swap', array(), null );
}, 1000 );

/* صورة حساب plastid: شعار المنصة. */
add_filter( 'get_avatar_data', function ( $args, $id_or_email ) {
	$user = false;
	if ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', (int) $id_or_email );
	} elseif ( $id_or_email instanceof WP_User ) {
		$user = $id_or_email;
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}
	if ( $user && 'plastid' === $user->user_login ) {
		$args['url']          = content_url( 'uploads/2026/12/plastid-logo-header.png' );
		$args['found_avatar'] = true;
	}
	return $args;
}, 20, 2 );

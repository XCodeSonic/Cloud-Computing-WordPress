<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/projects.php';
require get_template_directory() . '/inc/people.php';
require get_template_directory() . '/inc/blocks.php';
require get_template_directory() . '/inc/tech.php';
require get_template_directory() . '/inc/contact.php';
require get_template_directory() . '/inc/extras.php';
require get_template_directory() . '/inc/social-icons.php';
require get_template_directory() . '/inc/embeds.php';
require get_template_directory() . '/inc/home-sections.php';

function pp_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array( 'primary' => __( 'Primary menu', 'wp-portfolio-theme' ) ) );
}
add_action( 'after_setup_theme', 'pp_setup' );

function pp_assets() {
	$dir = get_template_directory();
	$v   = wp_get_theme()->get( 'Version' );
	$vc  = $v . '.' . filemtime( $dir . '/assets/css/main.css' );
	$vj  = $v . '.' . filemtime( $dir . '/assets/js/main.js' );
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'pp-fonts', 'https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300..800&display=swap', array(), null );
	$font_css = pp_inline_font_css();
	if ( $font_css ) wp_enqueue_style( 'pp-font-inline', $uri . '/assets/fonts/inter-tight-inline.css', array( 'pp-fonts' ), $v . '.' . filemtime( $font_css ) );
	wp_enqueue_style( 'pp-loco', 'https://cdn.jsdelivr.net/npm/locomotive-scroll@4.1.3/dist/locomotive-scroll.min.css', array(), '4.1.3' );
	wp_enqueue_style( 'pp-main', $uri . '/assets/css/main.css', array( 'pp-fonts', 'pp-loco' ), $vc );
	wp_enqueue_style( 'pp-style', get_stylesheet_uri(), array( 'pp-main' ), $v );
	wp_enqueue_script( 'gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', array(), '3.12.5', true );
	wp_enqueue_script( 'gsap-st', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', true );
	wp_enqueue_script( 'locomotive', 'https://cdn.jsdelivr.net/npm/locomotive-scroll@4.1.3/dist/locomotive-scroll.min.js', array(), '4.1.3', true );
	wp_enqueue_script( 'pp-hero-net', $uri . '/assets/js/hero-network.js', array(), $v . '.' . filemtime( $dir . '/assets/js/hero-network.js' ), true ); /* hero network */
	wp_enqueue_script( 'pp-hero-tech', $uri . '/assets/js/hero-tech.js', array(), $v . '.' . filemtime( $dir . '/assets/js/hero-tech.js' ), true ); /* hero tech icons */
	wp_enqueue_script( 'pp-main', $uri . '/assets/js/main.js', array( 'gsap', 'gsap-st', 'locomotive', 'pp-hero-net', 'pp-hero-tech' ), $vj, true );
}
add_action( 'wp_enqueue_scripts', 'pp_assets' );

/**
 * Inter Tight (latin) embedded as a data URI in a small cached stylesheet.
 * An embedded font is ready on the very first frame, so text never flashes in a fallback
 * font between pages (this is what made the transition word jitter).
 * Downloaded once from Google Fonts by the server and saved in assets/fonts/.
 * Returns the file path, or '' if it isn't available (the normal Google font is still used).
 */
function pp_inline_font_css() {
	$dir  = get_template_directory() . '/assets/fonts';
	$file = $dir . '/inter-tight-inline.css';
	if ( file_exists( $file ) ) return $file;
	if ( get_transient( 'pp_font_inline_fail' ) ) return '';
	$ua  = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';
	$res = wp_remote_get( 'https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300..800&display=swap', array( 'timeout' => 8, 'user-agent' => $ua ) );
	$css = is_wp_error( $res ) ? '' : wp_remote_retrieve_body( $res );
	if ( $css && preg_match( '#/\*\s*latin\s*\*/\s*@font-face\s*\{[^}]*?url\((https://[^)]+?\.woff2)\)[^}]*?unicode-range:\s*([^;}]+)#s', $css, $m ) ) {
		$f   = wp_remote_get( $m[1], array( 'timeout' => 8, 'user-agent' => $ua ) );
		$bin = is_wp_error( $f ) ? '' : wp_remote_retrieve_body( $f );
		if ( strlen( $bin ) > 5000 && wp_mkdir_p( $dir ) ) {
			$out = "@font-face{font-family:'Inter Tight';font-style:normal;font-weight:300 800;font-display:block;"
				. 'src:url(data:font/woff2;base64,' . base64_encode( $bin ) . ") format('woff2');"
				. 'unicode-range:' . trim( $m[2] ) . ';}';
			if ( file_put_contents( $file, $out ) ) return $file;
		}
	}
	set_transient( 'pp_font_inline_fail', 1, HOUR_IN_SECONDS ); /* try again later, never slow every page */
	return '';
}

/** Image helper: uploaded image (theme_mod) or bundled placeholder. */
function pp_img( $mod, $fallback = 'placeholder-hero.svg' ) {
	$id = get_theme_mod( $mod );
	if ( $id ) {
		$url = is_numeric( $id ) ? wp_get_attachment_image_url( $id, 'full' ) : $id;
		if ( $url ) return $url;
	}
	return get_template_directory_uri() . '/assets/images/' . $fallback;
}

/** Menu items: assigned WP menu, otherwise sensible defaults. Each item: title, url, active. */
function pp_menu_items() {
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$items = wp_get_nav_menu_items( $locations['primary'] );
		if ( $items ) {
			$out = array();
			foreach ( $items as $i ) {
				if ( (int) $i->menu_item_parent === 0 ) $out[] = array( $i->title, $i->url, pp_is_active( $i->url ) );
			}
			return $out;
		}
	}
	$work = get_post_type_archive_link( 'pp_project' ) ?: home_url( '/work/' );
	$defaults = array( array( 'Work', $work ), array( 'About', home_url( '/about/' ) ), array( 'Contact', home_url( '/contact/' ) ) );
	foreach ( $defaults as &$d ) $d[] = pp_is_active( $d[1] );
	return $defaults;
}

/** Social links: each is array( label, url, icon attachment id (0 = automatic icon) ). */
function pp_socials() {
	$out  = array();
	$rows = get_option( 'pp_socials', array() );
	if ( is_array( $rows ) ) {
		foreach ( $rows as $r ) {
			if ( ! empty( $r['url'] ) ) $out[] = array( ! empty( $r['label'] ) ? $r['label'] : $r['url'], $r['url'], (int) ( $r['icon'] ?? 0 ) );
		}
	}
	if ( ! $out ) { // legacy Customizer values
		foreach ( array( 'instagram' => 'Instagram', 'twitter' => 'Twitter', 'linkedin' => 'LinkedIn', 'github' => 'GitHub' ) as $k => $label ) {
			$url = get_theme_mod( 'pp_social_' . $k, '' );
			if ( $url ) $out[] = array( $label, $url, 0 );
		}
	}
	return $out;
}

function pp_render_socials() {
	foreach ( pp_socials() as $s ) {
		$is_web = (bool) preg_match( '#^https?://#i', $s[1] ); ?>
		<li class="btn btn-link btn-link-external pp-soc">
			<a href="<?php echo esc_url( $s[1] ); ?>"<?php echo $is_web ? ' target="_blank" rel="noopener"' : ''; ?> class="btn-click magnetic" data-strength="20" data-strength-text="10">
				<span class="btn-text"><span class="btn-text-inner"><?php echo pp_social_icon_html( $s[1], $s[0], $s[2] ); // phpcs:ignore ?><span class="pp-soc-label"><?php echo esc_html( $s[0] ); ?></span></span></span>
			</a>
		</li>
	<?php }
}

function pp_arrow() {
	return '<svg width="14" height="14" viewBox="0 0 14 14" xmlns="http://www.w3.org/2000/svg"><g transform="translate(7 7) rotate(90) translate(-6 -6)" fill="none" stroke="#FFFFFF" stroke-width="1.5"><polyline points="2.76923077 0 12 0 12 9.23076923"/><line x1="12" y1="0" x2="0" y2="12"/></g></svg>';
}

/** Link helper: "/about/" style values become full site URLs. */
function pp_url( $v ) {
	return ( strpos( $v, '/' ) === 0 ) ? home_url( $v ) : $v;
}


/* ---------- Brand / location / menu helpers ---------- */
/** Dark version of the logo (shown on light headers). Customizer upload, else the bundled file. */
function pp_logo_dark_url() {
	$id = get_theme_mod( 'pp_logo_dark' );
	if ( $id ) {
		$url = is_numeric( $id ) ? wp_get_attachment_image_url( $id, 'full' ) : $id;
		if ( $url ) return $url;
	}
	return get_template_directory_uri() . '/assets/images/logo-dark.png';
}

function pp_brand() {
	return array(
		'first'  => get_theme_mod( 'pp_brand_first', 'Your' ),
		'last'   => get_theme_mod( 'pp_brand_last', 'Name' ),
	);
}

function pp_location_lines() {
	$t     = trim( str_replace( "\r", '', (string) get_theme_mod( 'pp_location', "Located\nin the\nPhilippines" ) ) );
	$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $t ) ), 'strlen' ) );
	if ( count( $lines ) === 1 ) {
		$w = preg_split( '/\s+/', $lines[0] );
		if ( count( $w ) >= 3 ) {
			$first = array_shift( $w );
			$last  = array_pop( $w );
			$lines = array( $first, implode( ' ', $w ), $last );
		}
	}
	return $lines;
}

function pp_current_path() {
	$p = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH );
	return untrailingslashit( (string) $p );
}

function pp_home_path() {
	return untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
}

function pp_is_active( $url ) {
	$u = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$c = pp_current_path();
	if ( $u === '' || $u === pp_home_path() ) return false;
	return $c === $u || strpos( $c, $u . '/' ) === 0;
}

function pp_archive_url() {
	return home_url( '/archive/' );
}


/** Words shown one after another in the intro loader (editable in Customizer). */
function pp_loading_words() {
	$t     = (string) get_theme_mod( 'pp_loading_words', "Hello\nBonjour\nCiao\nHola\nOlá\nHallo" );
	$words = array_values( array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", '', $t ) ) ), 'strlen' ) );
	return $words ? $words : array( get_bloginfo( 'name' ) );
}


/** CSS classes ("by-slug") that tie a project to its people, used by the Work page filter. */
function pp_people_classes( $p ) {
	$c = array();
	foreach ( (array) ( $p['people'] ?? array() ) as $pe ) $c[] = 'by-' . $pe['slug'];
	return implode( ' ', $c );
}

/* ---------- Allow WebP uploads (logos, icons, photos) ----------
 * WordPress can refuse WebP when the server's image library can't resize it
 * ("This image cannot be processed by the web server"). We allow the upload anyway;
 * the original WebP file is then used as-is (browsers all display WebP). */
add_filter( 'upload_mimes', function ( $m ) { $m['webp'] = 'image/webp'; return $m; } );
add_filter( 'wp_prevent_unsupported_mime_type_uploads', '__return_false' );
add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename ) {
	if ( empty( $data['type'] ) && preg_match( '/\.webp$/i', (string) $filename ) ) {
		$data['ext'] = 'webp'; $data['type'] = 'image/webp'; $data['proper_filename'] = false;
	}
	return $data;
}, 10, 3 );


/** Name shown on the opening curtain when a page is loaded or refreshed (matches the nav labels). */
function pp_page_label() {
	if ( is_front_page() ) return 'Home';
	if ( is_singular( 'pp_project' ) ) return wp_strip_all_tags( get_the_title() );
	foreach ( pp_menu_items() as $m ) { if ( ! empty( $m[2] ) ) return wp_strip_all_tags( $m[0] ); }
	if ( get_query_var( 'pp_about' ) ) return 'About';
	if ( get_query_var( 'pp_archive' ) ) return 'Archive';
	if ( is_post_type_archive( 'pp_project' ) || is_tax( 'pp_type' ) ) return 'Work';
	if ( is_singular() ) return wp_strip_all_tags( get_the_title() );
	return wp_strip_all_tags( get_bloginfo( 'name' ) );
}

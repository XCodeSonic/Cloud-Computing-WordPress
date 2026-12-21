<?php
/**
 * Extras: SEO (page title + meta description), social share image, and testimonials.
 * Everything is editable from Appearance > Customize > Portfolio homepage
 * and from the "SEO" box on each page / project.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =====================================================================
   1. CUSTOMIZER: "SEO & sharing" and "Testimonials"
   ===================================================================== */
add_action( 'customize_register', function ( $wp ) {

	/* --- SEO & sharing --- */
	$wp->add_section( 'pp_seo', array( 'title' => 'SEO & sharing', 'panel' => 'pp_panel', 'priority' => 95 ) );

	$wp->add_setting( 'pp_seo_desc', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp->add_control( 'pp_seo_desc', array(
		'label'       => 'Default meta description (shown on Google when a page has no description of its own, ~150 characters)',
		'section'     => 'pp_seo',
		'type'        => 'textarea',
	) );

	$wp->add_setting( 'pp_share_image', array( 'sanitize_callback' => 'absint' ) );
	$wp->add_control( new WP_Customize_Media_Control( $wp, 'pp_share_image', array(
		'label'       => 'Share image (1200×630) — the picture shown when your link is posted on Facebook, Messenger, LinkedIn, X…',
		'section'     => 'pp_seo',
		'mime_type'   => 'image',
	) ) );

	/* --- Testimonials --- */
	$wp->add_section( 'pp_testimonials', array( 'title' => 'Testimonials', 'panel' => 'pp_panel', 'priority' => 45 ) );

	$wp->add_setting( 'pp_testi_title', array( 'default' => 'Kind words', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp->add_control( 'pp_testi_title', array( 'label' => 'Section title', 'section' => 'pp_testimonials', 'type' => 'text' ) );

	$wp->add_setting( 'pp_testi_list', array( 'default' => '', 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp->add_control( 'pp_testi_list', array(
		'label'       => 'One testimonial per line, written as: Quote | Name | Role or organization   (up to 9). Leave empty to hide the section.',
		'description' => 'Example: Fast, clean and exactly what we needed. | Maria Santos | Registrar, Opol Community College',
		'section'     => 'pp_testimonials',
		'type'        => 'textarea',
	) );
} );

/* =====================================================================
   2. SEO: per-page title + description box
   ===================================================================== */
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'page', 'pp_project' ) as $pt ) {
		add_meta_box( 'pp_seo_box', 'SEO (Google & social share)', function ( $post ) {
			wp_nonce_field( 'pp_seo_save', 'pp_seo_nonce' );
			printf( '<p><label><strong>Page title</strong> (optional, leave empty to use the normal title)<br><input type="text" name="pp_seo_title" class="widefat" value="%s" maxlength="70"></label></p>', esc_attr( get_post_meta( $post->ID, '_pp_seo_title', true ) ) );
			printf( '<p><label><strong>Meta description</strong> (about 120–155 characters)<br><textarea name="pp_seo_desc" class="widefat" rows="3" maxlength="200">%s</textarea></label></p>', esc_textarea( get_post_meta( $post->ID, '_pp_seo_desc', true ) ) );
			echo '<p class="description">The share image is the page\'s Featured image. If there is none, the site-wide share image from Appearance &gt; Customize &gt; SEO &amp; sharing is used.</p>';
		}, $pt, 'normal', 'low' );
	}
} );

add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['pp_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pp_seo_nonce'] ) ), 'pp_seo_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	update_post_meta( $id, '_pp_seo_title', sanitize_text_field( wp_unslash( $_POST['pp_seo_title'] ?? '' ) ) );
	update_post_meta( $id, '_pp_seo_desc', sanitize_textarea_field( wp_unslash( $_POST['pp_seo_desc'] ?? '' ) ) );
} );

/* Custom page title (only when one was typed in the SEO box) */
add_filter( 'pre_get_document_title', function ( $title ) {
	if ( is_singular() ) {
		$t = trim( (string) get_post_meta( get_queried_object_id(), '_pp_seo_title', true ) );
		if ( $t !== '' ) return $t;
	}
	return $title;
}, 20 );

/* Meta description + Open Graph / Twitter tags */
function pp_seo_description() {
	$d = '';
	if ( is_singular() ) {
		$id = get_queried_object_id();
		$d  = trim( (string) get_post_meta( $id, '_pp_seo_desc', true ) );
		if ( $d === '' ) $d = trim( (string) get_the_excerpt( $id ) );
		if ( $d === '' ) $d = wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ) ), 26, '…' );
	}
	if ( $d === '' ) $d = trim( (string) get_theme_mod( 'pp_seo_desc', '' ) );
	if ( $d === '' ) $d = trim( (string) get_theme_mod( 'pp_hero_intro', '' ) );
	if ( $d === '' ) $d = get_bloginfo( 'description' );
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $d ) ) );
}

function pp_seo_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$u = get_the_post_thumbnail_url( null, 'large' );
		if ( $u ) return $u;
	}
	foreach ( array( 'pp_share_image', 'pp_hero_image' ) as $mod ) {
		$id = get_theme_mod( $mod );
		if ( $id ) {
			$u = is_numeric( $id ) ? wp_get_attachment_image_url( $id, 'large' ) : $id;
			if ( $u ) return $u;
		}
	}
	return '';
}

add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) return; /* an SEO plugin is handling this */
	$title = wp_get_document_title();
	$desc  = pp_seo_description();
	$img   = pp_seo_image();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	if ( is_front_page() ) $url = home_url( '/' );

	if ( $desc !== '' ) echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc !== '' ) echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( $img !== '' ) echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
	echo '<meta name="twitter:card" content="' . ( $img !== '' ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc !== '' ) echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	if ( $img !== '' ) echo '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n";
}, 2 );

/* =====================================================================
   3. TESTIMONIALS: bento cards in scrolling columns (pause on hover)
   ===================================================================== */
function pp_testimonials_items() {
	$raw   = str_replace( "\r", '', (string) get_theme_mod( 'pp_testi_list', '' ) );
	$items = array();
	foreach ( explode( "\n", $raw ) as $line ) {
		$line = trim( $line );
		if ( $line === '' ) continue;
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( $p[0] === '' ) continue;
		$items[] = array( 'q' => $p[0], 'n' => $p[1] ?? '', 'r' => $p[2] ?? '' );
		if ( count( $items ) >= 9 ) break;
	}
	return $items;
}

function pp_testi_card( $t, $k ) {
	$big  = mb_strlen( $t['q'] ) < 95 ? ' is-big' : '';
	$init = $t['n'] !== '' ? mb_strtoupper( mb_substr( $t['n'], 0, 1 ) ) : '“';
	$col  = abs( crc32( $t['n'] !== '' ? $t['n'] : $t['q'] ) ) % 5; /* same person = same color */
	ob_start(); ?>
<li class="pp-card c<?php echo (int) $col; ?><?php echo esc_attr( $big ); ?>">
	<span class="pp-card-q" aria-hidden="true">“</span>
	<blockquote><p><?php echo esc_html( $t['q'] ); ?></p></blockquote>
	<?php if ( $t['n'] !== '' || $t['r'] !== '' ) : ?>
	<div class="pp-card-who">
		<span class="pp-card-av"><?php echo esc_html( $init ); ?></span>
		<span class="pp-card-id"><?php if ( $t['n'] !== '' ) : ?><strong><?php echo esc_html( $t['n'] ); ?></strong><?php endif; ?><?php if ( $t['r'] !== '' ) : ?><em><?php echo esc_html( $t['r'] ); ?></em><?php endif; ?></span>
	</div>
	<?php endif; ?>
</li>
	<?php
	return ob_get_clean();
}

function pp_testimonials() {
	$items = pp_testimonials_items();
	if ( ! $items ) return;
	$title = trim( (string) get_theme_mod( 'pp_testi_title', 'Kind words' ) );
	$ncols = min( 3, count( $items ) );
	$cols  = array_fill( 0, $ncols, array() );
	foreach ( $items as $i => $t ) $cols[ $i % $ncols ][] = $t;
	?>
<section class="section pp-testi" data-scroll-section>
	<div class="container">
		<?php if ( $title !== '' ) pp_sec_head( $title ); ?>
		<div class="pp-bento pp-cols-<?php echo (int) $ncols; ?>">
			<?php foreach ( $cols as $ci => $list ) :
				while ( count( $list ) < 4 ) $list = array_merge( $list, $cols[ $ci ] ); /* enough cards to fill the column */
				$dur = count( $list ) * 9 + $ci * 5;
			?>
			<div class="pp-col <?php echo $ci % 2 ? 'is-up' : 'is-down'; ?>" style="--dur:<?php echo (int) $dur; ?>s">
				<div class="pp-track">
					<ul class="pp-set"><?php foreach ( $list as $k => $t ) echo pp_testi_card( $t, $k + $ci * 2 ); // phpcs:ignore ?></ul>
					<ul class="pp-set" aria-hidden="true"><?php foreach ( $list as $k => $t ) echo pp_testi_card( $t, $k + $ci * 2 ); // phpcs:ignore ?></ul>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
	<?php
}

/* Styles (added after the main stylesheet) */
add_action( 'wp_enqueue_scripts', function () {
	$css = '
.pp-testi{background:var(--color-white);padding-top:calc(var(--section-padding)*.3);margin-top:0;padding-bottom:calc(var(--section-padding)*.9)}
.pp-bento{--g:1.2em;--h:40em;display:grid;gap:var(--g);margin-top:2.2em}
.pp-bento.pp-cols-1{grid-template-columns:minmax(0,34em)}
.pp-bento.pp-cols-2{grid-template-columns:repeat(2,1fr)}
.pp-bento.pp-cols-3{grid-template-columns:repeat(3,1fr)}
.pp-col{height:var(--h);overflow:hidden;padding:0 .8em;margin:0 -.8em;-webkit-mask-image:linear-gradient(to bottom,transparent,#000 10%,#000 90%,transparent);mask-image:linear-gradient(to bottom,transparent,#000 10%,#000 90%,transparent)}
.pp-track{display:flex;flex-direction:column;gap:var(--g);animation:pp-marquee var(--dur,40s) linear infinite;will-change:transform}
.pp-col.is-up .pp-track{animation-direction:reverse}
.pp-col:hover .pp-track,.pp-col:focus-within .pp-track{animation-play-state:paused}
.pp-set{display:flex;flex-direction:column;gap:var(--g);margin:0;padding:0;list-style:none}
@keyframes pp-marquee{from{transform:translateY(0)}to{transform:translateY(calc(-50% - var(--g)/2))}}
.pp-card{--c:#4552fe;display:flex;flex-direction:column;gap:1em;padding:1.7em 1.7em 1.4em;border-radius:0;background:#fff;border:1px solid #d9dce1;color:var(--color-dark);transition:transform .35s cubic-bezier(.2,.7,.2,1),box-shadow .35s ease,border-color .25s ease}
.pp-card.c0{--c:#4552fe}.pp-card.c1{--c:#0f9d77}.pp-card.c2{--c:#e8590c}.pp-card.c3{--c:#c2255c}.pp-card.c4{--c:#7048e8}
.pp-card:hover{transform:translateY(-6px);border-color:var(--c);box-shadow:0 18px 36px -12px rgba(0,0,0,.25)}
.pp-card-q{display:block;height:.5em;font-family:Georgia,"Times New Roman",serif;font-size:3.6em;line-height:1;color:var(--c)}
.pp-card blockquote{margin:0;padding:0;border:0}
.pp-card blockquote p{margin:0;font-size:1.05em;line-height:1.6;font-weight:450;color:#1c1d20}
.pp-card.is-big{min-height:16em}
.pp-card.is-big blockquote p{font-size:1.4em;line-height:1.35;letter-spacing:-.018em;font-weight:500}
.pp-card-who{display:flex;align-items:center;gap:.85em;margin-top:auto;padding-top:1.1em;border-top:1px solid #e3e5e9}
.pp-card-av{flex:0 0 auto;width:2.8em;height:2.8em;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:600;font-size:1em;color:#fff;background:var(--c)}
.pp-card-id{display:flex;flex-direction:column;line-height:1.3;min-width:0}
.pp-card-id strong{font-size:.98em;font-weight:600;color:#1c1d20}
.pp-card-id em{font-style:normal;font-size:.82em;color:#1c1d20;opacity:.58}
@media screen and (max-width:900px){.pp-bento.pp-cols-3{grid-template-columns:repeat(2,1fr)}.pp-bento.pp-cols-3 .pp-col:nth-child(3){grid-column:1/-1}}
@media screen and (max-width:640px){.pp-bento{--h:30em}.pp-bento.pp-cols-2,.pp-bento.pp-cols-3{grid-template-columns:1fr}}
@media (prefers-reduced-motion:reduce){.pp-col{height:auto;-webkit-mask-image:none;mask-image:none}.pp-track{animation:none}.pp-set[aria-hidden]{display:none}}
';
	wp_add_inline_style( 'pp-style', $css );
}, 30 );
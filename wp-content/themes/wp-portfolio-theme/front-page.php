<?php if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$name     = get_theme_mod( 'pp_name', 'Your Name' );
$projects = pp_get_projects( 'featured', 4 );
$heading  = get_theme_mod( 'pp_intro_heading', 'Helping brands stand out online. Clean design, solid code, no nonsense.' );
$more     = pp_count( 'work' );
$work_url = get_post_type_archive_link( 'pp_project' ) ?: home_url( '/work/' );
$intro_p  = trim( (string) get_theme_mod( 'pp_intro_text', '' ) );
if ( $intro_p === '' || $intro_p === 'Write a short sentence about what makes your work unique.' ) $intro_p = 'We combine a passion for design, code & interaction — that puts us in a unique place in the web design world.';
$about_lbl = trim( (string) get_theme_mod( 'pp_about_label', '' ) );
if ( $about_lbl === '' || $about_lbl === 'About me' ) $about_lbl = 'About us';
$status   = trim( (string) get_theme_mod( 'pp_hero_status', 'Available for new projects' ) );
$intro    = trim( (string) get_theme_mod( 'pp_hero_intro', 'For schools, organizations and growing businesses: we turn your ideas into websites, brands and photos that people trust and love to use.' ) );
$cta1_lbl = trim( (string) get_theme_mod( 'pp_hero_cta1_label', 'Start a project' ) );
$cta2_lbl = trim( (string) get_theme_mod( 'pp_hero_cta2_label', 'See our work' ) );
$trust    = pp_trust_items();
$trust_lbl = trim( (string) get_option( 'pp_trust_label', 'Trusted by' ) );
?>
<header class="section home-header theme-dark" data-scroll-section>
	<?php if ( get_theme_mod( 'pp_hero_net', true ) ) : /* hero network */ ?><canvas class="pp-hero-net" aria-hidden="true"></canvas><?php endif; ?>
	<?php
	/* hero tech icons: every tech + tool from the team (same list as the About page), plus HTML, each shown once */
	if ( get_theme_mod( 'pp_hero_tech', true ) ) :
		$ht = array(); $ht_seen = array();
		$ht_src = array();
		foreach ( pp_get_people() as $hp ) $ht_src = array_merge( $ht_src, (array) $hp['stack'], (array) $hp['tools'] );
		$ht_src[] = array( 'name' => 'HTML', 'icon' => 0 );
		$ht_src[] = array( 'name' => 'VS Code', 'icon' => 0 );
		foreach ( $ht_src as $it ) {
			$k = preg_replace( '/^(adobe|microsoft|google)/', '', strtolower( preg_replace( '/[^a-z0-9+#]+/i', '', (string) $it['name'] ) ) );
			if ( $k === 'html5' ) $k = 'html';
			if ( $k === '' || isset( $ht_seen[ $k ] ) ) continue;
			$ht_seen[ $k ] = 1; $ht[] = $it;
		}
		if ( $ht ) : ?>
	<div class="pp-hero-tech" aria-hidden="true">
		<?php foreach ( $ht as $it ) : ?><span class="pp-ht-item" title="<?php echo esc_attr( $it['name'] ); ?>"><span class="pp-ht-in"><?php echo pp_tech_icon_html( $it['name'], $it['icon'] ); // phpcs:ignore ?></span></span><?php endforeach; ?>
	</div>
		<?php endif;
	endif; ?>
	<div class="overlay personal-image no-select" data-pp-speed="-3" data-scroll data-scroll-speed="-3" data-scroll-position="top">
		<?php $zoom = max( 40, min( 120, (int) get_theme_mod( 'pp_hero_zoom', 100 ) ) ); ?>
		<img src="<?php echo esc_url( pp_img( 'pp_hero_image' ) ); ?>" alt="" style="<?php echo $zoom < 100 ? 'top:auto;bottom:0;' : ''; ?>height:<?php echo (int) $zoom; ?>%">
	</div>
	<div class="overlay get-height">
		<div class="hanger">
			<p><?php foreach ( pp_location_lines() as $line ) echo '<span>' . esc_html( $line ) . ' </span>'; ?></p>
			<svg width="300px" height="121px" viewBox="0 0 300 121" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
    
    <g id="Page-1" stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
        <g id="Artboard" transform="translate(0.000000, -366.000000)" fill="#1C1D20">
            <g id="Group" transform="translate(149.816828, 426.633657) rotate(90.000000) translate(-149.816828, -426.633657) translate(89.816828, 276.816828)">
                <g id="Hanger" transform="translate(60.000000, 149.816828) rotate(-90.000000) translate(-60.000000, -149.816828) translate(-89.816828, 89.816828)">
                    <path d="M239.633657,0 C272.770742,1.0182436e-15 299.633657,26.862915 299.633657,60 C299.633657,93.137085 272.770742,120 239.633657,120 L0,120 L0,0 L239.633657,0 Z M239.633657,18.7755102 C216.866,18.7755102 198.409167,37.232343 198.409167,60 C198.409167,82.767657 216.866,101.22449 239.633657,101.22449 C262.401314,101.22449 280.858147,82.767657 280.858147,60 C280.858147,37.232343 262.401314,18.7755102 239.633657,18.7755102 Z" id="Combined-Shape"></path>
                </g>
            </g>
        </g>
    </g>
</svg>
			<div class="digital-ball">
				<div class="overlay"></div>
				<div class="globe"><div class="globe-wrap">
					<div class="circle"></div><div class="circle"></div><div class="circle"></div>
					<div class="circle-hor"></div><div class="circle-hor-middle"></div>
				</div></div>
			</div>
		</div>
	</div>
	<?php get_template_part( 'template-parts/nav-bar' ); ?>
	<div class="pp-hero-shade"></div>
	<div class="container pp-hero">
		<div class="row">
			<div class="flex-col pp-hero-main">
				<h1 class="pp-hero-title"><span><?php echo esc_html( get_theme_mod( 'pp_role_first', 'Web, design & photo' ) ); ?></span><span><?php echo esc_html( get_theme_mod( 'pp_role_rest', 'studio in the Philippines' ) ); ?></span></h1>
			</div>
			<div class="flex-col pp-hero-side">
				<div class="arrow big"><?php echo pp_arrow(); // phpcs:ignore ?></div>
				<?php if ( $intro !== '' ) : ?><p class="pp-hero-intro"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
				<div class="pp-hero-ctas">
					<?php if ( $cta1_lbl !== '' ) : ?><a href="<?php echo esc_url( pp_url( get_theme_mod( 'pp_cta_url', '/contact/' ) ) ); ?>" class="pp-cta pp-cta--primary"><span><?php echo esc_html( $cta1_lbl ); ?></span><i class="pp-cta-ico"><svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.5 7h11M8 2.5L12.5 7 8 11.5"/></svg></i></a><?php endif; ?>
					<?php if ( $cta2_lbl !== '' ) : ?><a href="#work" class="pp-cta pp-cta--ghost"><span><?php echo esc_html( $cta2_lbl ); ?></span><svg width="12" height="12" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 1.5v11M2.5 8L7 12.5 11.5 8"/></svg></a><?php endif; ?>
				</div>
			</div>
		</div>
		<?php if ( $trust ) : ?>
		<div class="pp-hero-bar">
			<div class="pp-trust">
				<?php if ( $trust_lbl !== '' ) : ?><span class="pp-trust-label"><?php echo esc_html( $trust_lbl ); ?></span><?php endif; ?>
				<ul class="pp-trust-list">
					<?php foreach ( $trust as $t ) : ?>
					<li><?php
						if ( $t['logo'] ) echo '<img class="pp-trust-logo" src="' . esc_url( $t['logo'] ) . '" alt="' . esc_attr( $t['name'] ) . '" loading="lazy">'; // phpcs:ignore
						if ( $t['name'] !== '' ) echo '<span class="pp-trust-name">' . esc_html( $t['name'] ) . '</span>'; // phpcs:ignore
					?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php endif; ?>
	</div>
	<div class="white-block"></div>
</header>

<section class="section home-intro" data-scroll-section>
	<div class="container medium">
		<div class="row">
			<div class="flex-col">
				<h4 class="span-lines animate" data-pp-lines><?php
					foreach ( preg_split( '/\s+/', trim( $heading ) ) as $w ) {
						echo '<span class="span-line"><span class="span-line-inner">' . esc_html( $w ) . '</span></span> ';
					}
				?></h4>
			</div>
			<div class="flex-col">
				<div class="text-wrap fade-in animate"><p><?php echo esc_html( $intro_p ); ?></p></div>
				<div class="btn btn-round" data-pp-speed="2" data-scroll data-scroll-speed="2">
					<a href="<?php echo esc_url( pp_url( get_theme_mod( 'pp_about_url', '/about/' ) ) ); ?>" class="btn-click magnetic" data-strength="100" data-strength-text="50">
						<div class="btn-fill"></div>
						<span class="btn-text"><span class="btn-text-inner"><?php echo esc_html( $about_lbl ); ?></span></span>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>

<?php
/* The order of these blocks is set in Appearance > Portfolio settings > Homepage sections */
$pp_blocks = array(
	'work'         => function () use ( $projects, $work_url, $more ) { ?>
<section class="section work-grid large-work-grid" id="work" data-scroll-section>
	<div class="container">
		<?php pp_sec_head( get_theme_mod( 'pp_work_title', 'Recent work' ) ); ?>
		<?php if ( ! $projects && current_user_can( 'edit_theme_options' ) ) : ?>
			<p style="padding:2em 0;opacity:.6">No featured projects yet. Edit a project and tick “Featured” to show it here (only you see this note).</p>
		<?php endif; ?>
		<ul class="work-items mouse-pos-list-image-wrap">
			<?php foreach ( $projects as $p ) : ?>
			<li class="visible <?php echo esc_attr( $p['slugs'] ); ?>">
				<div class="stripe animate"></div>
				<a href="<?php echo esc_url( $p['url'] ); ?>" class="row">
					<div class="flex-col"><h4><span><?php echo esc_html( $p['title'] ); ?></span></h4></div>
					<div class="flex-col animate"><p><?php echo esc_html( $p['services'] ); ?></p></div>
				</a>
			</li>
			<?php endforeach; ?>
			<div class="stripe last animate"></div>
		</ul>
	</div>
</section>

<section class="section work-tiles work-tiles-home" data-scroll-section>
	<div class="container">
		<ul>
			<?php foreach ( $projects as $p ) : ?>
			<li class="visible">
				<div class="single-tile-wrap">
					<a href="<?php echo esc_url( $p['url'] ); ?>" class="row">
						<div class="flex-col"><div class="tile-image"><div class="overlay overlay-image" style="background-image:url('<?php echo esc_url( $p['img'] ); ?>')"></div></div></div>
						<div class="flex-col"><h4><span><?php echo esc_html( $p['title'] ); ?></span></h4><div class="stripe"></div></div>
						<div class="flex-col"><p><?php echo esc_html( $p['services'] ); ?></p></div>
						<div class="flex-col"><p><?php echo esc_html( $p['year'] ); ?></p></div>
					</a>
				</div>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<section class="section center-grid-btn center-grid-btn-home" data-scroll-section>
	<div class="container">
		<div class="grid-after-btn">
			<div class="btn btn-normal">
				<a href="<?php echo esc_url( $work_url ); ?>" class="btn-click magnetic" data-strength="25" data-strength-text="15">
					<div class="btn-fill"></div>
					<span class="btn-text"><span class="btn-text-inner change"><?php echo esc_html( get_theme_mod( 'pp_more_label', 'More work' ) ); ?><?php if ( $more ) : ?><div class="count-nr"><?php echo (int) $more; ?></div><?php endif; ?></span></span>
				</a>
			</div>
		</div>
	</div>
</section>
<?php },
	'services'     => 'pp_services_section',
	'process'      => 'pp_process_section',
	'testimonials' => 'pp_testimonials',
	'team'         => 'pp_team_section',
);
foreach ( pp_home_order() as $pp_key ) if ( isset( $pp_blocks[ $pp_key ] ) ) call_user_func( $pp_blocks[ $pp_key ] );
?>
<?php get_footer();

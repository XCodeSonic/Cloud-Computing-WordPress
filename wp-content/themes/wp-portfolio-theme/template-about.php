<?php if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
$people   = pp_get_people();
$p1       = trim( (string) get_theme_mod( 'pp_about_p1', '' ) );
$p2       = trim( (string) get_theme_mod( 'pp_about_p2', '' ) );
$img_id   = (int) get_theme_mod( 'pp_about_image' );
$img      = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : '';
/* Team-wide "What we can offer" heading. Old per-person headings (with a first name, %s) fall back to the team default. */
$offers_t = trim( (string) get_theme_mod( 'pp_offers_title', '' ) );
if ( $offers_t === '' || strpos( $offers_t, 'http' ) !== false || strpos( $offers_t, '%' ) !== false || $offers_t === 'I can help you with' ) $offers_t = 'What we can offer';
$certs_t  = (string) get_theme_mod( 'pp_certs_title', 'Certifications' );
$team_t   = (string) get_theme_mod( 'pp_team_title', 'Meet the team' );
?>
<header class="section default-header about-header" data-scroll-section>
	<?php get_template_part( 'template-parts/nav-bar' ); ?>
	<div class="container medium once-in">
		<div class="row"><div class="flex-col">
			<h1><span><?php echo esc_html( get_theme_mod( 'pp_about_h1_a', 'We are a team' ) ); ?> </span><span><?php echo esc_html( get_theme_mod( 'pp_about_h1_b', 'of creative people' ) ); ?></span></h1>
		</div></div>
	</div>
</header>

<section class="section no-padding line-globe once-in" data-scroll-section>
	<div class="container medium"><div class="row"><div class="flex-col">
		<div class="stripe"></div>
		<div class="digital-ball">
			<div class="overlay"></div>
			<div class="globe"><div class="globe-wrap">
				<div class="circle"></div><div class="circle"></div><div class="circle"></div>
				<div class="circle-hor"></div><div class="circle-hor-middle"></div>
			</div></div>
		</div>
	</div></div></div>
</section>

<?php if ( $p1 !== '' || $p2 !== '' || $img ) : ?>
<section class="section about-image once-in" data-scroll-section>
	<div class="container"><div class="row">
		<div class="flex-col">
			<div class="arrow"><?php echo pp_arrow(); // phpcs:ignore ?></div>
			<?php if ( $p1 !== '' ) : ?><p data-scroll data-scroll-speed="-1" data-scroll-position="top" data-scroll-offset="0%, -50%"><?php echo esc_html( $p1 ); ?></p><?php endif; ?>
			<?php if ( $p2 !== '' ) : ?><p data-scroll data-scroll-speed="-1" data-scroll-position="top" data-scroll-offset="0%, -50%"><span><?php echo esc_html( $p2 ); ?><span class="animate-dot">.</span><span class="animate-dot">.</span><span class="animate-dot">.</span></span></p><?php endif; ?>
		</div>
		<div class="flex-col">
			<div class="single-about-image">
				<div class="overlay overlay-image" data-scroll data-scroll-speed="-2" data-scroll-position="top" style="<?php echo $img ? 'background:url(\'' . esc_url( $img ) . '\') center center no-repeat;background-size:cover;' : ''; ?>top:-10%;height:110%"></div>
				<div class="overlay"></div>
			</div>
		</div>
	</div></div>
</section>
<?php endif; ?>

<?php if ( $people ) : ?>
<section class="section team-intro" data-scroll-section>
	<div class="container medium">
		<h2><?php echo esc_html( $team_t ); ?></h2>
		<div class="team-nav">
			<?php foreach ( $people as $p ) : ?>
			<div class="btn btn-normal">
				<a href="#<?php echo esc_attr( $p['slug'] ); ?>" class="btn-click magnetic pp-anchor" data-strength="25" data-strength-text="15">
					<div class="btn-fill"></div>
					<span class="btn-text"><span class="btn-text-inner change"><?php echo esc_html( $p['name'] ); ?></span></span>
				</a>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php elseif ( current_user_can( 'edit_theme_options' ) ) : ?>
<section class="section team-intro" data-scroll-section><div class="container medium"><p style="opacity:.6">No people yet. Go to People → Add New to add your first team member (only you see this note).</p></div></section>
<?php endif; ?>

<?php
$pp_work_url = get_post_type_archive_link( 'pp_project' ) ?: home_url( '/work/' );
foreach ( $people as $i => $p ) :
	$alt   = $i % 2 === 1;
	$works = pp_person_project_count( $p['id'] );
?>
<section class="section person<?php echo $alt ? ' alt rev' : ''; ?>" id="<?php echo esc_attr( $p['slug'] ); ?>" data-scroll-section>
	<div class="container">
		<div class="pp-prof">
			<div class="pp-prof-head">
				<?php if ( $p['role'] ) : ?><span class="pp-role"><?php echo esc_html( $p['role'] ); ?></span><?php endif; ?>
				<h2><?php echo esc_html( $p['name'] ); ?></h2>
				<?php if ( $p['tagline'] ) : ?><p class="pp-prof-tag"><?php echo esc_html( $p['tagline'] ); ?></p><?php endif; ?>
			</div>
			<div class="pp-prof-photo">
				<div class="person-photo-wrap">
					<div class="overlay" data-pp-parallax="9" style="<?php echo $p['photo'] ? 'background-image:url(\'' . esc_url( $p['photo'] ) . '\')' : ''; ?>"></div>
					<?php if ( ! $p['photo'] ) : ?><b class="pp-prof-initial"><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $p['name'], 0, 1 ) ) : strtoupper( substr( $p['name'], 0, 1 ) ) ); ?></b><?php endif; ?>
				</div>
			</div>
			<div class="pp-prof-main">
				<?php if ( trim( wp_strip_all_tags( $p['about'] ) ) !== '' ) : ?>
				<div class="pp-prof-about"><?php echo $p['about']; // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php
				$pp_links = array();
				foreach ( $p['links'] as $l ) if ( ! empty( $l['url'] ) ) $pp_links[] = $l;
				if ( $works || $p['cv'] || $p['email'] || $pp_links ) : ?>
				<div class="pp-prof-actions">
					<?php if ( $works ) : ?><a class="pp-pill is-solid" href="<?php echo esc_url( add_query_arg( 'by', $p['slug'], $pp_work_url ) ); ?>">View works <sup><?php echo (int) $works; ?></sup> <span class="pp-pill-arrow" aria-hidden="true">&#8599;</span></a><?php endif; ?>
					<?php if ( $p['cv'] ) : ?><a class="pp-pill" href="<?php echo esc_url( $p['cv'] ); ?>" download="<?php echo esc_attr( sanitize_file_name( $p['name'] . ' CV.pdf' ) ); ?>">Download CV <svg class="cv-ico" width="12" height="14" viewBox="0 0 12 14" aria-hidden="true"><path d="M6 1v9M2 6.5L6 10.5 10 6.5M1 13h10" stroke="currentColor" stroke-width="1.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg></a><?php endif; ?>
					<?php if ( $p['email'] ) : ?><a class="pp-spec-link" href="mailto:<?php echo esc_attr( $p['email'] ); ?>"><?php echo esc_html( $p['email'] ); ?> <span aria-hidden="true">&#8599;</span></a><?php endif; ?>
					<?php foreach ( $pp_links as $l ) : ?><a class="pp-spec-link" href="<?php echo esc_url( $l['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $l['label'] ?: $l['url'] ); ?> <span aria-hidden="true">&#8599;</span></a><?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $p['edu'] ) : ?>
		<div class="person-sub person-edu">
			<div class="pp-tl-head">
				<h5>Education</h5>
				<div class="pp-tl-nav"><button type="button" class="pp-tl-prev" aria-label="Previous">&larr;</button><button type="button" class="pp-tl-next" aria-label="Next">&rarr;</button></div>
			</div>
			<div class="stripe"></div>
			<div class="pp-tl-scroller">
				<ol class="pp-timeline">
					<?php foreach ( $p['edu'] as $e ) :
						$yrs = trim( $e['from'] . ( $e['from'] && $e['to'] ? ' — ' : '' ) . $e['to'] );
						$ini = $e['school'] !== '' ? ( function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $e['school'], 0, 1 ) ) : strtoupper( substr( $e['school'], 0, 1 ) ) ) : '';
					?>
					<li class="pp-tl-item">
						<div class="pp-tl-years">
							<?php if ( $e['from'] !== '' && $e['to'] !== '' ) : ?><em><?php echo esc_html( $e['from'] ); ?> &rarr;</em><?php endif; ?>
							<b><?php echo esc_html( $e['to'] !== '' ? $e['to'] : ( $e['from'] !== '' ? $e['from'] : '' ) ); ?></b>
						</div>
						<div class="pp-tl-axis"><div class="pp-tl-logo"><?php if ( $e['logo'] ) : ?><img src="<?php echo esc_url( $e['logo'] ); ?>" alt="<?php echo esc_attr( $e['school'] ); ?>" loading="lazy" draggable="false"><?php else : ?><span><?php echo esc_html( $ini ); ?></span><?php endif; ?></div></div>
						<div class="pp-tl-card">
							<div class="pp-tl-text">
								<h4><?php echo esc_html( $e['school'] ); ?></h4>
								<?php if ( $e['course'] ) : ?><p><?php echo esc_html( $e['course'] ); ?></p><?php endif; ?>
							</div>
						</div>
					</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $p['certs'] ) : ?>
		<div class="person-sub person-certs">
			<h5><?php echo esc_html( $certs_t ); ?></h5>
			<div class="stripe"></div>
			<?php $cert_max = 6; $cert_total = count( $p['certs'] ); $cert_more = max( 0, $cert_total - $cert_max ); ?>
			<div class="person-certs-grid" data-cert-group="<?php echo esc_attr( $p['slug'] ); ?>">
				<?php foreach ( array_values( $p['certs'] ) as $ci => $c ) :
					$href  = $c['full'] ?: ( $c['link'] ?: '#' );
					$blank = ( ! $c['full'] && $c['link'] ) ? ' target="_blank" rel="noopener"' : '';
					$meta  = trim( ( $c['issuer'] ?: '' ) . ( $c['issuer'] && $c['date'] ? ' · ' : '' ) . ( $c['date'] ?: '' ) );
				?>
				<a class="pp-cert<?php echo $ci >= $cert_max ? ' pp-cert-extra' : ''; ?>" href="<?php echo esc_url( $href ); ?>"<?php echo $ci >= $cert_max ? ' hidden' : ''; ?><?php echo $blank; // phpcs:ignore ?>
					<?php if ( $c['full'] ) : ?> data-pp-view data-full="<?php echo esc_url( $c['full'] ); ?>" data-title="<?php echo esc_attr( $c['title'] ); ?>" data-meta="<?php echo esc_attr( $meta ); ?>" data-link="<?php echo esc_url( $c['link'] ); ?>"<?php endif; ?>>
					<div class="thumb"><?php if ( $c['thumb'] ) : ?><img src="<?php echo esc_url( $c['thumb'] ); ?>" alt="<?php echo esc_attr( $c['title'] ); ?>" loading="lazy"><?php else : ?><span class="ph">↗</span><?php endif; ?></div>
					<div class="cap">
						<h4><?php echo esc_html( $c['title'] ); ?></h4>
						<?php if ( $meta ) : ?><p><?php echo esc_html( $meta ); ?></p><?php endif; ?>
					</div>
				</a>
				<?php endforeach; ?>
			</div>
			<?php if ( $cert_more > 0 ) : ?>
			<div class="pp-certs-more-wrap">
				<button type="button" class="pp-certs-more" aria-expanded="false" data-more="<?php echo esc_attr( '+' . $cert_more ); ?>" data-less="<?php echo esc_attr__( 'Show less', 'wp-portfolio' ); ?>">
					<span class="n">+<?php echo (int) $cert_more; ?></span><span class="t"><?php echo esc_html__( 'Show all certificates', 'wp-portfolio' ); ?></span>
				</button>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</section>
<?php endforeach; ?>
<?php
/* Team-wide "What we can offer": every person's offers combined, each one shown once */
$team_offers = array(); $offer_seen = array();
foreach ( $people as $p ) {
	foreach ( (array) $p['offers'] as $o ) {
		if ( ! is_array( $o ) ) continue;
		$k = strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) ( $o['title'] ?? '' ) ) );
		if ( $k === '' ) continue;
		if ( isset( $offer_seen[ $k ] ) ) { /* same service from another person: fill in a missing text or symbol */
			$j = $offer_seen[ $k ];
			if ( empty( $team_offers[ $j ]['text'] ) && ! empty( $o['text'] ) ) $team_offers[ $j ]['text'] = $o['text'];
			if ( empty( $team_offers[ $j ]['symbol'] ) && ! empty( $o['symbol'] ) ) $team_offers[ $j ]['symbol'] = $o['symbol'];
			continue;
		}
		$offer_seen[ $k ] = count( $team_offers );
		$team_offers[] = $o;
	}
}
if ( $team_offers ) : ?>
<section class="section pp-team-offers" data-scroll-section>
	<div class="container">
		<div class="person-sub person-offers">
			<h3 class="offers-heading"><?php echo esc_html( rtrim( $offers_t, ' .' ) ); ?><span class="offers-dots"><span class="animate-dot">.</span><span class="animate-dot">.</span><span class="animate-dot">.</span></span></h3>
			<div class="person-offers-grid">
				<?php foreach ( $team_offers as $n => $o ) : ?>
				<div class="person-offer pp-ri">
					<h5><?php echo esc_html( str_pad( (string) ( $n + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></h5>
					<div class="stripe"></div>
					<h4><?php if ( ! empty( $o['symbol'] ) ) : ?><span class="offer-symbol"><?php echo esc_html( $o['symbol'] ); ?></span><?php endif; ?><?php echo esc_html( $o['title'] ?? '' ); ?></h4>
					<?php if ( ! empty( $o['text'] ) ) : ?><p><?php echo esc_html( $o['text'] ); ?></p><?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>
<?php
/* Company-wide tech stack + tools: everything the team entered, each one shown once */
$stk = array(); $seen = array();
foreach ( $people as $p ) {
	foreach ( array_merge( (array) $p['stack'], (array) $p['tools'] ) as $it ) {
		$k = strtolower( preg_replace( '/[^a-z0-9+#]+/i', '', (string) $it['name'] ) );
		$k = preg_replace( '/^(adobe|microsoft|google)/', '', $k );
		if ( $k === '' ) continue;
		if ( isset( $seen[ $k ] ) ) { /* same tech from another person: keep one, prefer the one with a custom icon */
			if ( empty( $stk[ $seen[ $k ] ]['icon'] ) && ! empty( $it['icon'] ) ) $stk[ $seen[ $k ] ] = $it;
			continue;
		}
		$seen[ $k ] = count( $stk );
		$stk[] = $it;
	}
}
$stk_n = count( $stk );
if ( $stk_n ) :
	$stk_cols  = $stk_n >= 16 ? 4 : ( $stk_n >= 9 ? 3 : 2 );
	$stk_lists = array_fill( 0, $stk_cols, array() );
	foreach ( $stk as $i => $it ) $stk_lists[ $i % $stk_cols ][] = $it;
	$stk_label = (string) get_theme_mod( 'pp_stack_label', 'Our tech stack' );
	$stk_title = (string) get_theme_mod( 'pp_stack_title', 'Tools and technologies we build with' );
	$stk_text  = (string) get_theme_mod( 'pp_stack_text', 'The languages, frameworks and creative tools our team uses every day to design, build and ship your project.' );
	$stk_btn   = (string) get_theme_mod( 'pp_stack_btn', 'Start a project' );
?>
<section class="section pp-stack" data-scroll-section>
	<div class="container">
		<div class="pp-stack-wrap">
			<div class="pp-stack-text">
				<?php if ( $stk_label !== '' ) : ?><span class="pp-stack-label"><i></i><?php echo esc_html( $stk_label ); ?></span><?php endif; ?>
				<h2><?php echo esc_html( $stk_title ); ?></h2>
				<?php if ( $stk_text !== '' ) : ?><p><?php echo esc_html( $stk_text ); ?></p><?php endif; ?>
				<?php if ( $stk_btn !== '' ) : ?><a class="pp-pill is-solid" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html( $stk_btn ); ?> <span class="pp-pill-arrow" aria-hidden="true">&#8599;</span></a><?php endif; ?>
			</div>
			<div class="pp-stack-panel" role="list" aria-label="<?php echo esc_attr( $stk_label ); ?>">
				<?php foreach ( $stk_lists as $c => $list ) :
					$fill = $list;
					while ( count( $fill ) < 6 ) $fill = array_merge( $fill, $list ); /* enough tiles to fill the panel before it loops */
					$dur  = max( 18, count( $fill ) * 3.4 ) + ( $c * 3 ); /* each column a little different speed */
				?>
				<div class="pp-stack-col<?php echo $c % 2 ? ' is-down' : ''; ?>" style="--dur:<?php echo esc_attr( round( $dur, 1 ) ); ?>s;--delay:-<?php echo esc_attr( round( $dur * ( .17 + .23 * $c ), 1 ) ); ?>s">
					<div class="pp-stack-track">
						<?php for ( $r = 0; $r < 2; $r++ ) : /* two identical halves so the loop has no seam */ ?>
						<div class="pp-stack-set"<?php echo $r ? ' aria-hidden="true"' : ''; ?>>
							<?php foreach ( $fill as $it ) : ?>
							<div class="pp-stack-tile"<?php echo $r ? '' : ' role="listitem"'; ?> title="<?php echo esc_attr( $it['name'] ); ?>"><?php echo pp_tech_icon_html( $it['name'], $it['icon'] ); // phpcs:ignore ?><span class="pp-stack-name"><?php echo esc_html( $it['name'] ); ?></span></div>
							<?php endforeach; ?>
						</div>
						<?php endfor; ?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>
<?php get_footer();

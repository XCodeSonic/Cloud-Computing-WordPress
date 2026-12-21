<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Homepage sections: Services, Team, Process
 * Edit them in the dashboard under Appearance > Portfolio settings.
 *  - Services and Process: lists of items (title + short text)
 *  - Team: pulled from the People menu (name, role, photo); its position is a setting
 * Until you save your own, friendly sample content is shown.
 * ========================================================= */

/* ---------- Defaults ---------- */
function pp_home_defaults() {
	return array(
		'services_on'    => 1,
		'services_title' => 'What we do',
		'services_text'  => '',
		'process_on'     => 1,
		'process_title'  => 'How we work',
		'process_text'   => '',
		'team_on'        => 1,
		'team_title'     => 'Our team',
		'team_text'      => '',
		'order'          => 'work,services,process,testimonials,team',
	);
}

function pp_services_defaults() {
	return array(
		array( 'title' => 'Web design',            'text' => 'Layouts and interfaces that look sharp and are easy to use on any screen.' ),
		array( 'title' => 'Web & app development', 'text' => 'Fast, clean code for websites and apps that are simple to maintain.' ),
		array( 'title' => 'Branding',              'text' => 'Logos, colors and type that give your business a look people remember.' ),
	);
}

function pp_process_defaults() {
	return array(
		array( 'title' => 'Discover', 'text' => 'We learn your goals, audience and deadline before we design anything.' ),
		array( 'title' => 'Design',   'text' => 'You see layouts and prototypes early and tell us what to change.' ),
		array( 'title' => 'Build',    'text' => 'We build it and show progress at every milestone.' ),
		array( 'title' => 'Launch',   'text' => 'We test, publish, and stay available for fixes after go-live.' ),
	);
}

/* ---------- Section order ---------- */
function pp_order_labels() {
	return array( 'work' => 'Recent work', 'services' => 'What we do', 'process' => 'How we work', 'testimonials' => 'Testimonials', 'team' => 'Our team' );
}
/** Keeps only known sections, once each, and appends any that are missing. */
function pp_clean_order( $v ) {
	$known = array_keys( pp_order_labels() );
	$list  = array();
	foreach ( explode( ',', (string) $v ) as $k ) { $k = trim( $k ); if ( in_array( $k, $known, true ) && ! in_array( $k, $list, true ) ) $list[] = $k; }
	foreach ( $known as $k ) if ( ! in_array( $k, $list, true ) ) $list[] = $k;
	return implode( ',', $list );
}
function pp_home_order() { return explode( ',', pp_clean_order( pp_home_opt( 'order' ) ) ); }

/* ---------- Getters ---------- */
function pp_home_opt( $key ) {
	static $o = null;
	if ( $o === null ) {
		$saved = get_option( 'pp_home', null );
		$o     = wp_parse_args( is_array( $saved ) ? $saved : array(), pp_home_defaults() );
	}
	return $o[ $key ] ?? '';
}

/** Saved list, or the sample list if nothing has ever been saved. Empty rows are dropped. */
function pp_home_rows( $option, $defaults ) {
	$rows = get_option( $option, false );
	if ( $rows === false ) $rows = $defaults;
	$out = array();
	foreach ( (array) $rows as $r ) {
		if ( ! is_array( $r ) ) continue;
		$title = trim( (string) ( $r['title'] ?? '' ) );
		$text  = trim( (string) ( $r['text'] ?? '' ) );
		$sym   = trim( (string) ( $r['symbol'] ?? '' ) );
		if ( $title !== '' || $text !== '' ) $out[] = array( 'title' => $title, 'text' => $text, 'symbol' => $sym );
	}
	return $out;
}

/* ---------- Sanitizing ---------- */
function pp_sanitize_home( $raw ) {
	$raw = is_array( $raw ) ? $raw : array();
	$out = array();
	foreach ( array( 'services_on', 'process_on', 'team_on' ) as $k ) $out[ $k ] = empty( $raw[ $k ] ) ? 0 : 1;
	foreach ( array( 'services_title', 'process_title', 'team_title' ) as $k ) $out[ $k ] = sanitize_text_field( (string) ( $raw[ $k ] ?? '' ) );
	foreach ( array( 'services_text', 'process_text', 'team_text' ) as $k ) $out[ $k ] = sanitize_textarea_field( (string) ( $raw[ $k ] ?? '' ) );
	$out['order'] = pp_clean_order( $raw['order'] ?? '' );
	return $out;
}

function pp_sanitize_text_rows( $raw, $max ) {
	if ( is_string( $raw ) ) $raw = json_decode( $raw, true );
	$out = array();
	if ( ! is_array( $raw ) ) return $out;
	foreach ( array_slice( $raw, 0, $max ) as $r ) {
		if ( ! is_array( $r ) ) continue;
		$title = sanitize_text_field( (string) ( $r['title'] ?? '' ) );
		$text  = sanitize_textarea_field( (string) ( $r['text'] ?? '' ) );
		$sym   = sanitize_text_field( (string) ( $r['symbol'] ?? '' ) );
		$sym   = function_exists( 'mb_substr' ) ? mb_substr( $sym, 0, 4 ) : substr( $sym, 0, 4 );
		if ( $title !== '' || $text !== '' ) $out[] = array( 'title' => $title, 'text' => $text, 'symbol' => $sym );
	}
	return $out;
}

add_action( 'admin_init', function () {
	register_setting( 'pp_settings', 'pp_home', array( 'sanitize_callback' => 'pp_sanitize_home' ) );
	register_setting( 'pp_settings', 'pp_services', array( 'sanitize_callback' => function ( $r ) { return pp_sanitize_text_rows( $r, 8 ); } ) );
	register_setting( 'pp_settings', 'pp_process', array( 'sanitize_callback' => function ( $r ) { return pp_sanitize_text_rows( $r, 6 ); } ) );
} );

/* The settings screen uses the media picker (social icons) */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( $hook === 'appearance_page_pp-settings' ) wp_enqueue_media();
} );

/* ---------- Admin screen fragment (printed inside the Portfolio settings form) ---------- */
function pp_admin_rep( $id, $rows, $fields, $add ) {
	echo '<div id="pp-rep-' . esc_attr( $id ) . '" class="pp-rep"></div><input type="hidden" name="pp_' . esc_attr( $id ) . '" id="pp-rep-' . esc_attr( $id ) . '-json" value="">';
	echo '<script>window.ppRep=window.ppRep||[];window.ppRep.push(' . wp_json_encode( array( 'root' => '#pp-rep-' . $id, 'input' => '#pp-rep-' . $id . '-json', 'data' => array_values( $rows ), 'fields' => $fields, 'add' => $add ) ) . ');</script>'; // phpcs:ignore
}

function pp_home_settings_fields() {
	$o = array();
	foreach ( array_keys( pp_home_defaults() ) as $k ) $o[ $k ] = pp_home_opt( $k );
	$f_process  = array(
		array( 'k' => 'title', 'label' => 'Step title', 'type' => 'text' ),
		array( 'k' => 'text', 'label' => 'Short description', 'type' => 'textarea' ),
	);
	$f_services = array(
		array( 'k' => 'symbol', 'label' => 'Small icon / symbol (optional, one character or emoji, e.g. ✦ ◐ ⚙)', 'type' => 'text', 'ph' => '✦' ),
		array( 'k' => 'title', 'label' => 'Service name', 'type' => 'text' ),
		array( 'k' => 'text', 'label' => 'Short description', 'type' => 'textarea' ),
	);
	?>
	<h2>Homepage sections</h2>
	<p>Everything on these homepage sections is edited here (and the team members under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pp_person' ) ); ?>">People</a>). Reorder or remove items with the arrows, or switch a section off.</p>

	<h3>Order of the sections</h3>
	<p>The intro with the “About us” button always comes first. Use the arrows to arrange the rest. A section that is switched off or empty is skipped.</p>
	<ul id="pp-order" style="max-width:26em;margin:0 0 1em">
		<?php foreach ( pp_home_order() as $k ) : ?>
		<li data-k="<?php echo esc_attr( $k ); ?>" style="display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:6px 12px;margin:0 0 6px"><strong><?php echo esc_html( pp_order_labels()[ $k ] ); ?></strong><span><button type="button" class="button-link pp-o-up" aria-label="Move up">↑</button> &nbsp; <button type="button" class="button-link pp-o-down" aria-label="Move down">↓</button></span></li>
		<?php endforeach; ?>
	</ul>
	<input type="hidden" name="pp_home[order]" id="pp-order-input" value="<?php echo esc_attr( implode( ',', pp_home_order() ) ); ?>">
	<script>
	jQuery(function ($) {
		var $ul = $('#pp-order'), $in = $('#pp-order-input');
		function sync() { $in.val($ul.children().map(function () { return $(this).data('k'); }).get().join(',')); }
		$ul.on('click', '.pp-o-up', function () { var li = $(this).closest('li'); li.prev().before(li); sync(); });
		$ul.on('click', '.pp-o-down', function () { var li = $(this).closest('li'); li.next().after(li); sync(); });
	});
	</script>

	<h3>Team</h3>
	<table class="form-table" role="presentation">
		<tr><th>Show on homepage</th><td><label><input type="checkbox" name="pp_home[team_on]" value="1" <?php checked( (int) $o['team_on'], 1 ); ?>> Show the Team section</label></td></tr>
		<tr><th><label for="pp_home_team_title">Heading</label></th><td><input type="text" class="regular-text" id="pp_home_team_title" name="pp_home[team_title]" value="<?php echo esc_attr( $o['team_title'] ); ?>"></td></tr>
		<tr><th><label for="pp_home_team_text">Line under the heading</label></th><td><textarea class="large-text" rows="2" id="pp_home_team_text" name="pp_home[team_text]"><?php echo esc_textarea( $o['team_text'] ); ?></textarea><p class="description">Optional. Leave empty for no line.</p></td></tr>
		<tr><th>Team members</th><td><p class="description" style="margin-top:0">Each person comes from <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pp_person' ) ); ?>">People</a> (name, role and photo). Use the Order box there to arrange them. Clicking a person opens their profile on the About page; the round “About us” button in the intro leads there too.</p></td></tr>
	</table>

	<h3>Services</h3>
	<table class="form-table" role="presentation">
		<tr><th>Show on homepage</th><td><label><input type="checkbox" name="pp_home[services_on]" value="1" <?php checked( (int) $o['services_on'], 1 ); ?>> Show the Services section</label></td></tr>
		<tr><th><label for="pp_home_services_title">Heading</label></th><td><input type="text" class="regular-text" id="pp_home_services_title" name="pp_home[services_title]" value="<?php echo esc_attr( $o['services_title'] ); ?>"></td></tr>
		<tr><th><label for="pp_home_services_text">Line under the heading</label></th><td><textarea class="large-text" rows="2" id="pp_home_services_text" name="pp_home[services_text]"><?php echo esc_textarea( $o['services_text'] ); ?></textarea><p class="description">Optional.</p></td></tr>
	</table>
	<?php pp_admin_rep( 'services', pp_home_rows( 'pp_services', pp_services_defaults() ), $f_services, '+ Add a service' ); ?>
	<p class="description">Up to 8 services. Three or four look best. Remove them all to hide the section.</p>

	<h3>Process</h3>
	<table class="form-table" role="presentation">
		<tr><th>Show on homepage</th><td><label><input type="checkbox" name="pp_home[process_on]" value="1" <?php checked( (int) $o['process_on'], 1 ); ?>> Show the Process section</label></td></tr>
		<tr><th><label for="pp_home_process_title">Heading</label></th><td><input type="text" class="regular-text" id="pp_home_process_title" name="pp_home[process_title]" value="<?php echo esc_attr( $o['process_title'] ); ?>"></td></tr>
		<tr><th><label for="pp_home_process_text">Line under the heading</label></th><td><textarea class="large-text" rows="2" id="pp_home_process_text" name="pp_home[process_text]"><?php echo esc_textarea( $o['process_text'] ); ?></textarea><p class="description">Optional.</p></td></tr>
	</table>
	<?php pp_admin_rep( 'process', pp_home_rows( 'pp_process', pp_process_defaults() ), $f_process, '+ Add a step' ); ?>
	<p class="description">Steps are numbered automatically in the order shown here. Up to 6 steps; four is ideal.</p>
	<hr>
	<?php
}

/* =========================================================
 * Front-end sections
 * ========================================================= */
function pp_section_label( $text ) {
	$text = trim( (string) $text );
	if ( $text === '' ) return;
	echo '<div class="grid-sub-title"><div class="flex-col"><h5>' . esc_html( $text ) . '</h5></div></div>';
}

/** Section heading: small grey label (like "Recent work"), with an optional line under it. */
function pp_sec_head( $title, $text = '' ) {
	$title = trim( (string) $title );
	$text  = trim( (string) $text );
	if ( $title === '' && $text === '' ) return;
	echo '<div class="grid-sub-title pp-sec-head"><div class="flex-col">';
	if ( $title !== '' ) echo '<h5>' . esc_html( $title ) . '</h5>';
	if ( $text !== '' ) echo '<p class="pp-sec-text">' . esc_html( $text ) . '</p>';
	echo '</div></div>';
}

/** Team: faces, names and roles from the People menu, linking to the About page. */
function pp_team_section() {
	if ( ! pp_home_opt( 'team_on' ) ) return;
	$people = array_slice( pp_get_people(), 0, 12 );
	if ( ! $people ) {
		if ( current_user_can( 'edit_theme_options' ) ) echo '<section class="section pp-team-home" data-scroll-section><div class="container"><p style="opacity:.6">No people yet. Go to People → Add New to show your team here (only you see this note).</p></div></section>';
		return;
	}
	?>
<section class="section pp-team-home" data-scroll-section>
	<div class="container">
		<?php pp_sec_head( pp_home_opt( 'team_title' ), pp_home_opt( 'team_text' ) ); ?>
		<ul class="pp-team-grid">
			<?php foreach ( $people as $p ) : ?>
			<li class="pp-pc pp-ri">
				<a href="<?php echo esc_url( home_url( '/about/#' . $p['slug'] ) ); ?>">
					<div class="pp-pc-photo">
						<?php if ( $p['photo'] ) : ?><span style="background-image:url('<?php echo esc_url( $p['photo'] ); ?>')"></span><?php else : ?><b><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $p['name'], 0, 1 ) ) : strtoupper( substr( $p['name'], 0, 1 ) ) ); ?></b><?php endif; ?>
						<i class="pp-pc-go" aria-hidden="true">&#8599;</i>
					</div>
					<h4><?php echo esc_html( $p['name'] ); ?></h4>
					<?php if ( $p['role'] ) : ?><p><?php echo esc_html( $p['role'] ); ?></p><?php endif; ?>
				</a>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
	<?php
}

/** What we do: cards. */
function pp_services_section() {
	if ( ! pp_home_opt( 'services_on' ) ) return;
	$items = pp_home_rows( 'pp_services', pp_services_defaults() );
	if ( ! $items ) return;
	?>
<section class="section pp-services" data-scroll-section>
	<div class="container">
		<?php pp_sec_head( pp_home_opt( 'services_title' ), pp_home_opt( 'services_text' ) ); ?>
		<ul class="pp-svc-grid">
			<?php foreach ( $items as $it ) : ?>
			<li class="pp-svc pp-ri">
				<span class="pp-svc-ico<?php echo $it['symbol'] === '' ? ' is-dot' : ''; ?>" aria-hidden="true"><?php echo esc_html( $it['symbol'] ); ?></span>
				<div class="pp-svc-body">
					<?php if ( $it['title'] !== '' ) : ?><h4><?php echo esc_html( $it['title'] ); ?></h4><?php endif; ?>
					<?php if ( $it['text'] !== '' ) : ?><p><?php echo esc_html( $it['text'] ); ?></p><?php endif; ?>
				</div>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
	<?php
}

/** How we work: numbered steps joined by a line, on a dark panel. */
function pp_process_section() {
	if ( ! pp_home_opt( 'process_on' ) ) return;
	$items = pp_home_rows( 'pp_process', pp_process_defaults() );
	if ( ! $items ) return;
	?>
<section class="section pp-process" data-scroll-section>
	<div class="container">
		<div class="pp-process-panel theme-dark">
			<?php pp_sec_head( pp_home_opt( 'process_title' ), pp_home_opt( 'process_text' ) ); ?>
			<ol class="pp-steps" style="--cols:<?php echo (int) min( 4, count( $items ) ); ?>">
				<?php foreach ( $items as $n => $it ) : ?>
				<li class="pp-step pp-ri">
					<span class="pp-step-n"><?php echo esc_html( str_pad( (string) ( $n + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<?php if ( $it['title'] !== '' ) : ?><h4><?php echo esc_html( $it['title'] ); ?></h4><?php endif; ?>
					<?php if ( $it['text'] !== '' ) : ?><p><?php echo esc_html( $it['text'] ); ?></p><?php endif; ?>
				</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
	<?php
}

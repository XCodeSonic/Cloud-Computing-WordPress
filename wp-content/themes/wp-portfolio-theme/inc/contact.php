<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Contact page route, form handling, saved messages,
 * and the "Portfolio settings" screen (social links)
 * ========================================================= */

add_action( 'init', function () {
	add_rewrite_rule( '^contact/?$', 'index.php?pp_contact=1', 'top' );
	register_post_type( 'pp_message', array(
		'labels' => array( 'name' => 'Messages', 'singular_name' => 'Message', 'menu_name' => 'Messages', 'edit_item' => 'Message' ),
		'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email', 'menu_position' => 7,
		'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true,
		'capabilities' => array( 'create_posts' => 'do_not_allow' ),
	) );
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'pp_contact'; return $v; } );
add_filter( 'template_include', function ( $tpl ) {
	if ( get_query_var( 'pp_contact' ) ) {
		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_home = false;
		status_header( 200 );
		return get_theme_file_path( 'template-contact.php' );
	}
	return $tpl;
} );
add_filter( 'pre_get_document_title', function ( $t ) {
	return get_query_var( 'pp_contact' ) ? 'Contact – ' . get_bloginfo( 'name' ) : $t;
} );

/* ---------- Form submit ---------- */
function pp_contact_redirect( $flag ) {
	wp_safe_redirect( add_query_arg( 'msg', $flag, home_url( '/contact/' ) ) );
	exit;
}

/* ---------- Cloudflare Turnstile (anti-spam check) ----------
 * Demo modes use Cloudflare's public test keys, which work on localhost
 * without an account. "Live" uses your own keys from dash.cloudflare.com > Turnstile.
 */
function pp_turnstile_modes() {
	return array(
		'off'            => 'Off',
		'demo_pass'      => 'Demo: always passes (shows the check box)',
		'demo_challenge' => 'Demo: visitor must tick the checkbox',
		'demo_block'     => 'Demo: always fails (what a bot gets)',
		'live'           => 'Live: use my own keys below (invisible unless Cloudflare is unsure)',
	);
}

function pp_turnstile_mode() {
	$m = get_option( 'pp_ts_mode', '' );
	if ( $m === '' || $m === false ) $m = wp_get_environment_type() === 'local' ? 'demo_pass' : 'off';
	if ( ! isset( pp_turnstile_modes()[ $m ] ) ) $m = 'off';
	if ( $m === 'live' && ( trim( (string) get_option( 'pp_ts_site', '' ) ) === '' || trim( (string) get_option( 'pp_ts_secret', '' ) ) === '' ) ) $m = 'off';
	return $m;
}

/** Keys + look for the current mode, or null when the check is off. */
function pp_turnstile_config() {
	$mode = pp_turnstile_mode();
	if ( $mode === 'off' ) return null;
	if ( $mode === 'live' ) {
		return array( 'mode' => $mode, 'site' => trim( (string) get_option( 'pp_ts_site' ) ), 'secret' => trim( (string) get_option( 'pp_ts_secret' ) ), 'appearance' => 'interaction-only' );
	}
	$test = array( /* Cloudflare's published test keys */
		'demo_pass'      => array( '1x00000000000000000000AA', '1x0000000000000000000000000000000AA' ),
		'demo_challenge' => array( '3x00000000000000000000FF', '1x0000000000000000000000000000000AA' ),
		'demo_block'     => array( '2x00000000000000000000AB', '2x0000000000000000000000000000000AA' ),
	);
	return array( 'mode' => $mode, 'site' => $test[ $mode ][0], 'secret' => $test[ $mode ][1], 'appearance' => 'always' );
}

/** Ask Cloudflare whether this visitor passed. Returns 'ok', 'fail' or 'down'. */
function pp_turnstile_verify( $ip ) {
	$cfg = pp_turnstile_config();
	if ( ! $cfg ) return 'ok';
	$token = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) );
	if ( $token === '' || strlen( $token ) > 2048 ) return 'fail';
	$res = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
		'timeout' => 10,
		'body'    => array( 'secret' => $cfg['secret'], 'response' => $token, 'remoteip' => $ip ),
	) );
	if ( is_wp_error( $res ) || (int) wp_remote_retrieve_response_code( $res ) !== 200 ) return 'down';
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	return ! empty( $body['success'] ) ? 'ok' : 'fail';
}

function pp_handle_contact() {
	if ( ! isset( $_POST['pp_contact_nonce'] ) || ! wp_verify_nonce( $_POST['pp_contact_nonce'], 'pp_contact' ) ) pp_contact_redirect( 'error' );
	if ( ! empty( $_POST['website'] ) ) pp_contact_redirect( 'sent' ); // honeypot: pretend success

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-fA-F:.]/', '', wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
	$key = 'pp_cf_' . md5( $ip );
	if ( get_transient( $key ) ) pp_contact_redirect( 'wait' );

	$ts = pp_turnstile_verify( $ip );
	if ( $ts === 'fail' ) pp_contact_redirect( 'captcha' );
	if ( $ts === 'down' ) pp_contact_redirect( 'captcha_down' );

	$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$company = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
	$service = sanitize_text_field( wp_unslash( $_POST['service'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	if ( $name === '' || ! is_email( $email ) || $message === '' ) pp_contact_redirect( 'invalid' );

	set_transient( $key, 1, 30 );
	$id = wp_insert_post( array(
		'post_type' => 'pp_message', 'post_status' => 'publish',
		'post_title' => $name . ( $company ? ' — ' . $company : '' ), 'post_content' => $message,
		'meta_input' => array( '_pp_m_name' => $name, '_pp_m_email' => $email, '_pp_m_company' => $company, '_pp_m_service' => $service ),
	) );
	$to      = sanitize_email( (string) get_option( 'pp_contact_to', '' ) ) ?: get_option( 'admin_email' );
	$body    = "Name: $name\nEmail: $email\nOrganization: $company\nServices: $service\n\n$message\n";
	$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
	wp_mail( $to, 'New message from ' . $name, $body, $headers );
	pp_contact_redirect( $id ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_pp_contact', 'pp_handle_contact' );
add_action( 'admin_post_pp_contact', 'pp_handle_contact' );

/* ---------- Messages in the dashboard ---------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pp_message_view', 'Message', function ( $post ) {
		$rows = array( 'Name' => '_pp_m_name', 'Email' => '_pp_m_email', 'Organization' => '_pp_m_company', 'Services' => '_pp_m_service' );
		echo '<table class="form-table"><tbody>';
		foreach ( $rows as $label => $k ) printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( get_post_meta( $post->ID, $k, true ) ) );
		printf( '<tr><th>Message</th><td>%s</td></tr>', nl2br( esc_html( $post->post_content ) ) );
		printf( '<tr><th>Received</th><td>%s</td></tr>', esc_html( get_the_date( 'F j, Y g:i a', $post ) ) );
		echo '</tbody></table>';
		$email = get_post_meta( $post->ID, '_pp_m_email', true );
		if ( $email ) printf( '<p><a class="button button-primary" href="mailto:%s">Reply by email</a></p>', esc_attr( $email ) );
	}, 'pp_message', 'normal', 'high' );
} );
add_filter( 'manage_pp_message_posts_columns', function ( $cols ) {
	return array( 'cb' => $cols['cb'], 'title' => 'From', 'pp_email' => 'Email', 'pp_service' => 'Services', 'date' => 'Date' );
} );
add_action( 'manage_pp_message_posts_custom_column', function ( $col, $id ) {
	if ( $col === 'pp_email' ) echo esc_html( get_post_meta( $id, '_pp_m_email', true ) );
	if ( $col === 'pp_service' ) echo esc_html( get_post_meta( $id, '_pp_m_service', true ) );
}, 10, 2 );

/* ---------- Portfolio settings (social links, mail address) ---------- */
add_action( 'admin_menu', function () {
	add_theme_page( 'Portfolio settings', 'Portfolio settings', 'manage_options', 'pp-settings', 'pp_settings_page' );
} );

function pp_sanitize_socials( $raw ) {
	if ( is_string( $raw ) ) $raw = json_decode( $raw, true );
	$out = array();
	if ( ! is_array( $raw ) ) return $out;
	foreach ( array_slice( $raw, 0, 30 ) as $r ) {
		if ( ! is_array( $r ) ) continue;
		$url   = esc_url_raw( (string) ( $r['url'] ?? '' ), array( 'http', 'https', 'mailto', 'tel', 'sms' ) );
		$label = sanitize_text_field( (string) ( $r['label'] ?? '' ) );
		$icon  = isset( $r['icon'] ) ? ( is_array( $r['icon'] ) ? (int) ( $r['icon']['id'] ?? 0 ) : (int) $r['icon'] ) : 0;
		if ( $icon && get_post_type( $icon ) !== 'attachment' ) $icon = 0;
		if ( $url ) $out[] = array( 'label' => $label, 'url' => $url, 'icon' => max( 0, $icon ) );
	}
	return $out;
}

/** "Trusted by" clients shown under the homepage hero: rows of name + optional logo. */
function pp_sanitize_trust( $raw ) {
	if ( is_string( $raw ) ) $raw = json_decode( $raw, true );
	$out = array();
	if ( ! is_array( $raw ) ) return $out;
	foreach ( array_slice( $raw, 0, 12 ) as $r ) {
		if ( ! is_array( $r ) ) continue;
		$name = sanitize_text_field( (string) ( $r['name'] ?? '' ) );
		$logo = isset( $r['logo'] ) ? ( is_array( $r['logo'] ) ? (int) ( $r['logo']['id'] ?? 0 ) : (int) $r['logo'] ) : 0;
		if ( $logo && get_post_type( $logo ) !== 'attachment' ) $logo = 0;
		if ( $name !== '' || $logo ) $out[] = array( 'name' => $name, 'logo' => max( 0, $logo ) );
	}
	return $out;
}

function pp_trust_items() {
	$rows = get_option( 'pp_trust', null );
	if ( ! is_array( $rows ) ) $rows = array( array( 'name' => 'Opol Community College', 'logo' => 0 ) ); /* sample until you save your own */
	$out = array();
	foreach ( $rows as $r ) {
		$url = ! empty( $r['logo'] ) ? (string) wp_get_attachment_url( (int) $r['logo'] ) : '';
		$name = (string) ( $r['name'] ?? '' );
		if ( $name === '' && $url === '' ) continue;
		$out[] = array( 'name' => $name, 'logo' => $url );
	}
	return $out;
}

add_action( 'admin_init', function () {
	register_setting( 'pp_settings', 'pp_trust', array( 'sanitize_callback' => 'pp_sanitize_trust' ) );
	register_setting( 'pp_settings', 'pp_trust_label', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'pp_settings', 'pp_socials', array( 'sanitize_callback' => 'pp_sanitize_socials', 'default' => array() ) );
	register_setting( 'pp_settings', 'pp_contact_to', array( 'sanitize_callback' => 'sanitize_email', 'default' => '' ) );
	register_setting( 'pp_settings', 'pp_ts_mode', array( 'sanitize_callback' => function ( $v ) { $v = sanitize_key( (string) $v ); return isset( pp_turnstile_modes()[ $v ] ) ? $v : 'off'; } ) );
	register_setting( 'pp_settings', 'pp_ts_site', array( 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
	register_setting( 'pp_settings', 'pp_ts_secret', array( 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
} );

function pp_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$rows = get_option( 'pp_socials', array() );
	$rows = is_array( $rows ) ? $rows : array();
	foreach ( $rows as &$row ) $row['icon'] = pp_media_info( $row['icon'] ?? 0 ); /* picker needs the image details */
	unset( $row );
	?>
	<div class="wrap">
		<h1>Portfolio settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'pp_settings' ); ?>
			<?php pp_home_settings_fields(); ?>
			<h2>Trusted by (homepage hero)</h2>
			<p>The clients shown on their own line under the buttons in the homepage hero. Add a name, a logo, or both: if there is a logo it is shown (turned white to suit the dark photo), otherwise the name is shown as text. Reorder with the arrows. Remove them all to hide the line.</p>
			<table class="form-table"><tr><th><label for="pp_trust_label">Line label</label></th><td><input type="text" class="regular-text" id="pp_trust_label" name="pp_trust_label" value="<?php echo esc_attr( get_option( 'pp_trust_label', 'Trusted by' ) ); ?>" placeholder="Trusted by"><p class="description">Leave empty to hide the label.</p></td></tr></table>
			<?php
			$trust_rows = get_option( 'pp_trust', null );
			if ( ! is_array( $trust_rows ) ) $trust_rows = array( array( 'name' => 'Opol Community College', 'logo' => 0 ) );
			foreach ( $trust_rows as &$tr ) $tr['logo'] = pp_media_info( $tr['logo'] ?? 0 );
			unset( $tr );
			pp_admin_rep( 'trust', $trust_rows, array(
				array( 'k' => 'name', 'label' => 'Client name', 'type' => 'text', 'ph' => 'Opol Community College' ),
				array( 'k' => 'logo', 'label' => 'Logo (optional — a transparent PNG or SVG works best)', 'type' => 'media' ),
			), '+ Add a client' );
			?>
			<h2>Social links</h2>
			<p>Add as many as you like. They appear in the footer, the full-screen menu and the Contact page, and open in a new tab. Each one gets its icon automatically from the link (Facebook, Instagram, LinkedIn, GitHub, YouTube, TikTok, Behance and more). Upload your own only if you want something different — a transparent PNG works best, and it is shown in the same color as the text.</p>
			<div id="pp-rep-socials" class="pp-rep"></div>
			<input type="hidden" name="pp_socials" id="pp-rep-socials-json" value="">
			<script>window.ppRep=window.ppRep||[];window.ppRep.push(<?php echo wp_json_encode( array( 'root' => '#pp-rep-socials', 'input' => '#pp-rep-socials-json', 'data' => $rows, 'add' => '+ Add a social link', 'fields' => array(
				array( 'k' => 'label', 'label' => 'Name (e.g. Instagram)', 'type' => 'text', 'ph' => 'Instagram' ),
				array( 'k' => 'url', 'label' => 'Link', 'type' => 'url', 'ph' => 'https://' ),
				array( 'k' => 'icon', 'label' => 'Custom icon (optional — leave empty to use the automatic icon)', 'type' => 'media' ),
			) ) ); ?>);</script>
			<h2>Contact form</h2>
			<table class="form-table"><tr><th><label for="pp_contact_to">Send messages to</label></th>
				<td><input type="email" class="regular-text" id="pp_contact_to" name="pp_contact_to" value="<?php echo esc_attr( get_option( 'pp_contact_to', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
				<p class="description">Leave empty to use the site admin email. Every message is also saved under <strong>Messages</strong> in the dashboard, so nothing is lost even if email is not set up (common on a local XAMPP site).</p></td></tr>
				<tr><th>Spam check (Cloudflare Turnstile)</th><td><fieldset>
					<?php $ts_mode = pp_turnstile_mode(); foreach ( pp_turnstile_modes() as $val => $lbl ) : ?>
					<label style="display:block;margin-bottom:.35em"><input type="radio" name="pp_ts_mode" value="<?php echo esc_attr( $val ); ?>" <?php checked( $ts_mode, $val ); ?>> <?php echo esc_html( $lbl ); ?></label>
					<?php endforeach; ?>
					</fieldset>
					<p class="description">The Demo options use Cloudflare's test keys, so they work on LocalWP with no account. Before going live, create a free widget at dash.cloudflare.com &gt; Turnstile for your domain, paste the keys below and choose <strong>Live</strong>. If Live is chosen without both keys, the check stays off.</p></td></tr>
				<tr><th><label for="pp_ts_site">Site key</label></th><td><input type="text" class="regular-text code" id="pp_ts_site" name="pp_ts_site" value="<?php echo esc_attr( get_option( 'pp_ts_site', '' ) ); ?>" autocomplete="off"></td></tr>
				<tr><th><label for="pp_ts_secret">Secret key</label></th><td><input type="text" class="regular-text code" id="pp_ts_secret" name="pp_ts_secret" value="<?php echo esc_attr( get_option( 'pp_ts_secret', '' ) ); ?>" autocomplete="off"><p class="description">Keep this one private. It is only used by the server.</p></td></tr>
				</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

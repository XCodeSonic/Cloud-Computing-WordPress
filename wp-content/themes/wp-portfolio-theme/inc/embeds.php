<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Video embeds for project pages (YouTube, Vimeo, and anything WordPress can embed)
 * The admin pastes a normal link; this turns it into a responsive player.
 * YouTube uses the privacy-friendly youtube-nocookie.com address.
 * ========================================================= */

/** "90", "1m30s", "1h2m3s" -> seconds. */
function pp_embed_seconds( $t ) {
	$t = strtolower( trim( (string) $t ) );
	if ( $t === '' ) return 0;
	if ( ctype_digit( $t ) ) return (int) $t;
	if ( preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $t, $m ) ) return ( (int) ( $m[1] ?? 0 ) ) * 3600 + ( (int) ( $m[2] ?? 0 ) ) * 60 + (int) ( $m[3] ?? 0 );
	return 0;
}

/** YouTube settings: autoplay (muted, as browsers require), looping, no controls, no related clips. */
function pp_embed_yt_args() {
	return 'autoplay=1&mute=1&controls=0&rel=0&playsinline=1&modestbranding=1&disablekb=1&fs=0&iv_load_policy=3';
}

/**
 * Link -> array( 'kind' => youtube|vimeo, 'src' => iframe address, 'ratio' => '16 / 9', 'portrait' => bool ) or null.
 * Works with watch, share (youtu.be), Shorts, live, embed and playlist links.
 */
function pp_embed_parse( $url ) {
	$u = trim( (string) $url );
	if ( $u === '' ) return null;
	if ( ! preg_match( '#^https?://#i', $u ) ) $u = 'https://' . $u;
	$p = wp_parse_url( $u );
	if ( empty( $p['host'] ) ) return null;
	$host = preg_replace( '/^(www|m|music)\./', '', strtolower( $p['host'] ) );
	$path = isset( $p['path'] ) ? $p['path'] : '';
	$q    = array();
	if ( ! empty( $p['query'] ) ) parse_str( $p['query'], $q );

	/* YouTube */
	if ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be' ), true ) ) {
		$id = '';
		$portrait = false;
		$seg = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
		if ( $host === 'youtu.be' ) {
			$id = $seg[0] ?? '';
		} elseif ( ( $seg[0] ?? '' ) === 'watch' ) {
			$id = (string) ( $q['v'] ?? '' );
		} elseif ( in_array( $seg[0] ?? '', array( 'embed', 'shorts', 'live', 'v' ), true ) ) {
			$id = $seg[1] ?? '';
			$portrait = ( $seg[0] === 'shorts' );
		} elseif ( ( $seg[0] ?? '' ) === 'playlist' && ! empty( $q['list'] ) ) {
			$list = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $q['list'] );
			if ( $list === '' ) return null;
			return array( 'kind' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/videoseries?' . pp_embed_yt_args() . '&loop=1&list=' . $list, 'ratio' => '16 / 9', 'portrait' => false );
		}
		if ( ! preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) return null;
		$args  = pp_embed_yt_args() . '&loop=1&playlist=' . $id;
		$start = pp_embed_seconds( $q['t'] ?? ( $q['start'] ?? '' ) );
		if ( $start > 0 ) $args .= '&start=' . $start;
		return array( 'kind' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $id . '?' . $args, 'ratio' => $portrait ? '9 / 16' : '16 / 9', 'portrait' => $portrait );
	}

	/* Vimeo */
	if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) ) {
		if ( preg_match( '#/(?:video/)?(\d{5,12})(?:/([A-Za-z0-9]+))?#', $path, $m ) ) {
			$src = 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&background=1&autoplay=1&muted=1&loop=1&controls=0&title=0&byline=0&portrait=0';
			$h   = $m[2] ?? ( $q['h'] ?? '' );
			if ( $h !== '' && preg_match( '/^[A-Za-z0-9]+$/', (string) $h ) ) $src .= '&h=' . $h;
			return array( 'kind' => 'vimeo', 'src' => $src, 'ratio' => '16 / 9', 'portrait' => false );
		}
	}
	return null;
}

/** Responsive player for a link. Returns '' when the link cannot be embedded. */
function pp_embed_html( $url, $title = '' ) {
	$e = pp_embed_parse( $url );
	if ( $e ) {
		return '<div class="pp-embed pp-embed--' . esc_attr( $e['kind'] ) . ( $e['portrait'] ? ' pp-embed--portrait' : '' ) . '" style="--pp-ratio:' . esc_attr( $e['ratio'] ) . '">'
			. '<iframe src="' . esc_url( $e['src'] ) . '" title="' . esc_attr( $title !== '' ? $title : 'Video' ) . '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
	}

	/* Any other site WordPress knows how to embed (Dailymotion, SoundCloud, Spotify, TikTok…) */
	$u = trim( (string) $url );
	if ( $u === '' ) return '';
	if ( ! preg_match( '#^https?://#i', $u ) ) $u = 'https://' . $u;
	$key  = 'pp_oe_' . md5( $u );
	$html = get_transient( $key );
	if ( $html === false ) {
		$html = wp_oembed_get( $u, array( 'width' => 1280 ) );
		$html = is_string( $html ) ? $html : '';
		set_transient( $key, $html, $html !== '' ? 12 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	}
	if ( $html === '' ) return '';
	$ratio = '16 / 9';
	if ( preg_match( '/\bwidth=["\']?(\d+)/i', $html, $w ) && preg_match( '/\bheight=["\']?(\d+)/i', $html, $h ) && (int) $w[1] > 0 && (int) $h[1] > 0 ) $ratio = (int) $w[1] . ' / ' . (int) $h[1];
	return '<div class="pp-embed pp-embed--oembed" style="--pp-ratio:' . esc_attr( $ratio ) . '">' . $html . '</div>'; // phpcs:ignore -- markup from WordPress' own oEmbed providers
}

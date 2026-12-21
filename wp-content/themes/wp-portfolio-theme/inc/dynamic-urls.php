<?php
/**
 * Dynamic URLs: uploads, theme files and scripts work on any address (Local, live link, real domain)
 * and on both http and https, with no search-replace.
 *
 * WordPress / the database may hold absolute URLs with an old host or http:// (e.g. http://site.local/wp-content/...).
 * On an https page the browser blocks those ("mixed content"), so images disappear.
 * Here every absolute URL that points into this site's wp-content / wp-includes folder is turned into a
 * root-relative path (/wp-content/...). The browser then uses whatever host and scheme the page is on.
 * Nothing about the site address itself is changed, so links, the admin and settings are untouched.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'template_redirect', function () {
	if ( is_feed() || is_robots() || is_trackback() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;
	ob_start( function ( $html ) {
		if ( $html === '' || stripos( $html, '<html' ) === false ) return $html;
		$paths = array();
		foreach ( array( content_url(), includes_url() ) as $u ) {
			$p = trim( (string) wp_parse_url( $u, PHP_URL_PATH ), '/' );
			if ( $p !== '' ) $paths[] = $p;
		}
		$paths = array_unique( $paths );
		if ( ! $paths ) return $html;
		$alt = implode( '|', array_map( function ( $p ) { return preg_quote( $p, '#' ); }, $paths ) );
		/* normal URLs:  https://any-host[:port]/wp-content/  ->  /wp-content/ */
		$out = preg_replace( '#https?://[A-Za-z0-9\.\-]+(?::\d+)?/(' . $alt . ')/#', '/$1/', $html );
		/* JSON-escaped URLs inside inline scripts:  https:\/\/any-host\/wp-content\/  ->  \/wp-content\/ */
		$alt2 = implode( '|', array_map( function ( $p ) { return preg_quote( str_replace( '/', '\\/', $p ), '#' ); }, $paths ) );
		$out  = preg_replace( '#https?:\\\\/\\\\/[A-Za-z0-9\.\-]+(?::\d+)?\\\\/(' . $alt2 . ')\\\\/#', '\\\\/$1\\\\/', (string) $out );
		return $out === null ? $html : $out;
	} );
}, 0 );

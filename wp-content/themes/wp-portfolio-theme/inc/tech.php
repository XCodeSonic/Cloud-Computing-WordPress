<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Tech stack & tools with icons (projects + people)
 * Icons: an uploaded icon if the admin picked one, otherwise an automatic
 * icon by name (Devicon, then Simple Icons), otherwise the first letter.
 * ========================================================= */

/** The two lists, used by projects and people (name + optional icon). */
function pp_tech_rep_defs() {
	$fields = array(
		array( 'k' => 'name', 'label' => 'Name', 'type' => 'text', 'ph' => 'React' ),
		array( 'k' => 'icon', 'label' => 'Icon (optional — leave empty to use the automatic icon)', 'type' => 'media' ),
	);
	return array(
		'_pp_stack' => array( 'title' => 'Tech stack (with icons)', 'add' => '+ Add technology', 'fields' => $fields ),
		'_pp_tools' => array( 'title' => 'Tools (with icons)', 'add' => '+ Add tool', 'fields' => $fields ),
	);
}

/** Normalise a name to an icon slug: "React JS" -> react, "C#" -> csharp, "Node.js" -> nodejs */
function pp_tech_slug( $name ) {
	$s = strtolower( (string) $name );
	$s = str_replace( array( '#', '+' ), array( 'sharp', 'plus' ), $s );
	$s = preg_replace( '/[^a-z0-9]/', '', $s );
	$alias = array(
		'reactjs' => 'react', 'reactnative' => 'react', 'node' => 'nodejs', 'vue' => 'vuejs', 'next' => 'nextjs',
		'js' => 'javascript', 'ts' => 'typescript', 'html' => 'html5', 'css' => 'css3', 'tailwind' => 'tailwindcss',
		'visualstudiocode' => 'vscode', 'adobephotoshop' => 'photoshop', 'ps' => 'photoshop', 'adobeillustrator' => 'illustrator',
		'ai' => 'illustrator', 'adobexd' => 'xd', 'adobeaftereffects' => 'aftereffects', 'ae' => 'aftereffects',
		'premiere' => 'premierepro', 'adobepremierepro' => 'premierepro', 'adobepremiere' => 'premierepro', 'three' => 'threejs',
		'golang' => 'go', 'postgres' => 'postgresql', 'mongo' => 'mongodb', 'vite' => 'vitejs', 'angularjs' => 'angular',
		'expressjs' => 'express', 'scss' => 'sass', 'wp' => 'wordpress', 'greensock' => 'gsap', 'mui' => 'materialui',
	);
	return $alias[ $s ] ?? $s;
}

/** Simple Icons uses some different slugs. */
function pp_tech_simple_slug( $slug ) {
	$map = array(
		'nodejs' => 'nodedotjs', 'vuejs' => 'vuedotjs', 'nextjs' => 'nextdotjs', 'threejs' => 'threedotjs', 'gsap' => 'greensock',
		'vitejs' => 'vite', 'materialui' => 'mui', 'vscode' => 'visualstudiocode', 'xd' => 'adobexd', 'photoshop' => 'adobephotoshop',
		'illustrator' => 'adobeillustrator', 'aftereffects' => 'adobeaftereffects', 'premierepro' => 'adobepremierepro',
	);
	return $map[ $slug ] ?? $slug;
}

/** One icon (uploaded icon, or automatic icon with fallbacks, finally the first letter). */
function pp_tech_icon_html( $name, $icon_id = 0 ) {
	$first  = trim( (string) $name );
	$first  = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $first, 0, 1 ) ) : strtoupper( substr( $first, 0, 1 ) );
	$letter = '<span class="pp-tech-letter">' . esc_html( $first ) . '</span>';
	$custom = $icon_id ? wp_get_attachment_image_url( (int) $icon_id, 'thumbnail' ) : '';
	if ( $custom ) return '<span class="pp-tech-ico"><img src="' . esc_url( $custom ) . '" alt="" loading="lazy">' . $letter . '</span>';
	$slug = pp_tech_slug( $name );
	if ( $slug === '' ) return '<span class="pp-tech-ico no-img">' . $letter . '</span>';
	$dev    = 'https://cdn.jsdelivr.net/gh/devicons/devicon/icons/' . rawurlencode( $slug ) . '/' . rawurlencode( $slug ) . '-original.svg';
	$simple = 'https://cdn.simpleicons.org/' . rawurlencode( pp_tech_simple_slug( $slug ) );
	$onerr  = "var a=this.getAttribute('data-alt');if(a){this.removeAttribute('data-alt');this.src=a;}else{this.onerror=null;this.parentNode.className+=' no-img';}";
	return '<span class="pp-tech-ico"><img src="' . esc_url( $dev ) . '" data-alt="' . esc_url( $simple ) . '" alt="" loading="lazy" onerror="' . esc_attr( $onerr ) . '">' . $letter . '</span>';
}

/** Rows saved by the repeater -> clean list of [name, icon]. */
function pp_tech_items( $rows ) {
	$out = array();
	foreach ( (array) $rows as $r ) {
		$n = trim( (string) ( $r['name'] ?? '' ) );
		if ( $n !== '' ) $out[] = array( 'name' => $n, 'icon' => (int) ( $r['icon'] ?? 0 ) );
	}
	return $out;
}

/** "One per line" text -> list of [name, icon]. */
function pp_tech_from_lines( $text ) {
	$out = array();
	foreach ( pp_lines( $text ) as $l ) $out[] = array( 'name' => $l, 'icon' => 0 );
	return $out;
}

/** The icon chips. */
function pp_tech_chips( $items ) {
	if ( ! $items ) return '';
	$h = '<ul class="pp-tech-list">';
	foreach ( $items as $it ) $h .= '<li class="pp-tech">' . pp_tech_icon_html( $it['name'], $it['icon'] ) . '<span class="pp-tech-name">' . esc_html( $it['name'] ) . '</span></li>';
	return $h . '</ul>';
}

/** Is this Details-list column a tech/tools list (gets icon chips) rather than plain text like credits? */
function pp_tech_is_label( $label ) {
	return (bool) preg_match( '/tech|stack|tool|software|built with|technolog|framework|language|platform|program/i', (string) $label );
}

/** "Tech stack" + "Tools" columns for a project or a person. */
function pp_tech_groups_html( $stack, $tools, $stack_label = 'Tech stack', $tools_label = 'Tools' ) {
	$h = '';
	foreach ( array( array( $stack_label, $stack ), array( $tools_label, $tools ) ) as $g ) {
		if ( ! $g[1] ) continue;
		$h .= '<div class="flex-col pp-tech-group"><h5>' . esc_html( $g[0] ) . '</h5><div class="stripe"></div>' . pp_tech_chips( $g[1] ) . '</div>';
	}
	return $h;
}

/* ---------- Project meta boxes (same repeater UI as People) ---------- */
add_action( 'add_meta_boxes', function () {
	foreach ( pp_tech_rep_defs() as $key => $def ) {
		add_meta_box( 'pp_rep' . $key, 'Project — ' . $def['title'], function ( $post ) use ( $key, $def ) {
			if ( $key === '_pp_stack' ) wp_nonce_field( 'pp_project_tech', 'pp_project_tech_nonce' );
			$id = 'pp-rep-' . ltrim( $key, '_' );
			echo '<div id="' . esc_attr( $id ) . '" class="pp-rep"></div><input type="hidden" name="pp_rep[' . esc_attr( $key ) . ']" id="' . esc_attr( $id ) . '-json" value="">';
			echo '<script>window.ppRep=window.ppRep||[];window.ppRep.push(' . wp_json_encode( array( 'root' => '#' . $id, 'input' => '#' . $id . '-json', 'data' => pp_rep_for_admin( $post->ID, $key ), 'fields' => $def['fields'], 'add' => $def['add'] ) ) . ');</script>';
			echo '<p class="description">Type the name (e.g. React, Laravel, MySQL, Figma) — the icon is added automatically for well-known tools. Upload an icon only if you want a custom one.</p>';
		}, 'pp_project', 'normal', 'default' );
	}
} );

add_action( 'save_post_pp_project', function ( $id ) {
	if ( ! isset( $_POST['pp_project_tech_nonce'] ) || ! wp_verify_nonce( $_POST['pp_project_tech_nonce'], 'pp_project_tech' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	$rep = isset( $_POST['pp_rep'] ) && is_array( $_POST['pp_rep'] ) ? $_POST['pp_rep'] : array();
	foreach ( array_keys( pp_tech_rep_defs() ) as $key ) {
		$raw = json_decode( wp_unslash( $rep[ $key ] ?? '[]' ), true );
		update_post_meta( $id, $key, pp_rep_sanitize( $key, $raw ) );
	}
}, 13 );

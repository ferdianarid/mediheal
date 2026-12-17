<?php
/** Pembantu untuk skrip pembuat halaman: blok isi, penyimpanan yang tidak menimpa suntingan admin, dan menu footer. */
function b_h( $t ) { return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$t</h2>\n<!-- /wp:heading -->\n\n"; }
function b_p( $t ) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n"; }
function b_sc( $t ) { return "<!-- wp:shortcode -->\n$t\n<!-- /wp:shortcode -->\n\n"; }
function b_list( $a, $num = false ) {
	$tag = $num ? 'ol' : 'ul';
	return '<!-- wp:list' . ( $num ? ' {"ordered":true}' : '' ) . " -->\n<$tag class=\"wp-block-list\">" . implode( '', array_map( fn( $t ) => "<!-- wp:list-item -->\n<li>$t</li>\n<!-- /wp:list-item -->", $a ) ) . "</$tag>\n<!-- /wp:list -->\n\n";
}
function b_table( $head, $rows ) {
	$o = '<thead><tr>' . implode( '', array_map( fn( $t ) => "<th>$t</th>", $head ) ) . '</tr></thead><tbody>';
	foreach ( $rows as $r ) { $o .= '<tr>' . implode( '', array_map( fn( $t ) => "<td>$t</td>", $r ) ) . '</tr>'; }
	return "<!-- wp:table {\"hasFixedLayout\":false} -->\n<figure class=\"wp-block-table\"><table>$o</tbody></table></figure>\n<!-- /wp:table -->\n\n";
}
function b_qa( $q, $a ) { return "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>$q</summary>" . b_p( $a ) . "</details>\n<!-- /wp:details -->\n\n"; }

/** Simpan dan terbitkan. Halaman yang isinya sudah diubah lewat admin tidak ditimpa. */
function page_save( $id, $slug, $title, $content, $kind ) {
	$page = $id ? get_post( $id ) : get_page_by_path( $slug );
	if ( ! $page || 'trash' === $page->post_status ) {
		$page = get_post( wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $title ) ) );
	}
	$id = $page->ID;
	update_post_meta( $id, '_mh_doc', $kind );
	if ( 'publish' === $page->post_status && get_post_meta( $id, '_mh_hash', true ) !== md5( $page->post_content ) ) {
		echo "$title: isinya sudah diubah lewat admin, jadi tidak ditimpa.\n";
		return $id;
	}
	$new = trim( $content );
	if ( 'publish' !== $page->post_status || $new !== $page->post_content ) {
		wp_update_post( wp_slash( array( 'ID' => $id, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $new ) ) );
		clean_post_cache( $id );
		update_post_meta( $id, '_mh_hash', md5( get_post( $id )->post_content ) );
	}
	echo get_permalink( $id ), "\n";
	return $id;
}

/** Tambahkan halaman ke menu footer Informasi (dibuat bila belum ada). */
function footer_info_add( $id, $label ) {
	$loc = get_theme_mod( 'nav_menu_locations', array() );
	if ( empty( $loc['footer_info'] ) || ! wp_get_nav_menu_object( $loc['footer_info'] ) ) {
		$m = wp_get_nav_menu_object( 'Footer Informasi' );
		$loc['footer_info'] = $m ? $m->term_id : wp_create_nav_menu( 'Footer Informasi' );
		set_theme_mod( 'nav_menu_locations', $loc );
	}
	foreach ( wp_get_nav_menu_items( $loc['footer_info'] ) ?: array() as $i ) {
		if ( 'page' === $i->object && (int) $i->object_id === $id ) { return; }
	}
	wp_update_nav_menu_item( $loc['footer_info'], 0, array( 'menu-item-title' => $label, 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
}

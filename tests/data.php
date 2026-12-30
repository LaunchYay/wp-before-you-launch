<?php
// wp eval-file tests/data.php : a small site with known mistakes. Then: wp launchyay-prelaunch check --outside
$post = static function ( $title, $text, $status = 'publish', $type = 'page' ) {
	return wp_insert_post( array( 'post_title' => $title, 'post_content' => $text, 'post_status' => $status, 'post_type' => $type ), true );
};
update_option( 'blog_public', '0' );
update_option( 'blogdescription', 'Just another WordPress site' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
$offer = $post( 'Opening offer', '<p>Half price in the first week.</p>', 'draft' );
$post( 'Our prices', '<p>Lorem ipsum dolor sit amet.</p>' );
$post( 'How we work', '<p>We write <code>lorem ipsum</code> in our examples.</p>' );
$post( 'Team', '<p><img src="http://my-shop.local/wp-content/uploads/team.jpg"> <a href="/our-prices/">Prices</a> <a href="/prices-old/">Old prices</a></p>' );
$post( 'Team', '<p>Another page with the same name.</p>' );
$post( 'Contact', '' );
$post( '', '<p>No title here.</p>' );
$menu = wp_create_nav_menu( 'Main' );
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Offer', 'menu-item-object' => 'page', 'menu-item-object-id' => $offer, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Header', 'post_content' => '<!-- wp:navigation-submenu {"label":"More","url":"#"} --><!-- wp:navigation-link {"label":"Offer","type":"page","id":' . $offer . ',"url":"/opening-offer/","kind":"post-type"} /--><!-- /wp:navigation-submenu -->' ) );
echo "offer is $offer\n";

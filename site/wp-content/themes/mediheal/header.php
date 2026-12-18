<?php
defined( 'ABSPATH' ) || exit;
$mh_cats = class_exists( 'WooCommerce' ) ? mh_header_categories() : array();
$mh_core = function_exists( 'mh_cart_count' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'mediheal' ); ?></a>
<?php if ( $mh_core ) : // phpcs:disable WordPress.Security.EscapeOutput ?>
<header class="mh-header">
	<div class="mh-bar">
		<a class="mh-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo has_custom_logo() ? wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium' ) : mh_logo_mark() . '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>'; ?></a>

		<form class="mh-search<?php echo is_search() ? ' is-open' : ''; ?>" id="mh-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'mediheal' ); ?>"><?php echo mh_icon( 'search' ); ?></button>
			<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search for medicines, health products', 'mediheal' ); ?>" aria-label="<?php esc_attr_e( 'Search for medicines, health products', 'mediheal' ); ?>">
			<input type="hidden" name="post_type" value="product">
		</form>

		<button type="button" class="mh-find" data-mh-find aria-controls="mh-search" aria-expanded="<?php echo is_search() ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Search', 'mediheal' ); ?>"><?php echo mh_icon( 'search' ), mh_icon( 'close' ); ?></button>
		<div class="mh-menu mh-acc" data-mh-menu>
			<button type="button" class="mh-menu__btn" aria-expanded="false" aria-controls="mh-acc" aria-label="<?php echo esc_attr( is_user_logged_in() ? sprintf( /* translators: %s: name */ __( 'Account menu, %s', 'mediheal' ), mh_user_name() ) : __( 'Log in or sign up', 'mediheal' ) ); ?>"><?php echo mh_icon( 'user' ); ?><span><?php echo esc_html( is_user_logged_in() ? mh_user_name() : __( 'Log in', 'mediheal' ) ); ?></span></button>
			<ul class="mh-pop" id="mh-acc" hidden>
				<?php foreach ( mh_account_links() as $l ) : ?><li><a href="<?php echo esc_url( $l[0] ); ?>"><?php echo esc_html( $l[1] ); ?></a></li><?php endforeach; ?>
			</ul>
		</div>
		<a class="mh-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Cart', 'mediheal' ); ?>"><?php echo mh_icon( 'basket' ), mh_cart_count(); ?></a>
		<a class="mh-rx" href="<?php echo esc_url( mh_page_url( 'upload-prescription' ) ); ?>"><?php esc_html_e( 'Upload Prescription', 'mediheal' ); ?><span><?php echo mh_icon( 'rx' ); ?></span></a>
		<button type="button" class="mh-burger" data-mh-open="mh-drawer" aria-label="<?php esc_attr_e( 'Menu', 'mediheal' ); ?>"><?php echo mh_icon( 'menu' ); ?></button>
	</div>
	<nav class="mh-sub" aria-label="<?php esc_attr_e( 'Main menu', 'mediheal' ); ?>">
		<div class="mh-menu" data-mh-menu>
			<button type="button" class="mh-menu__btn" aria-expanded="false" aria-controls="mh-cats"><?php esc_html_e( 'All Categories', 'mediheal' ); echo mh_icon( 'chevron' ); ?></button>
			<ul class="mh-pop" id="mh-cats" hidden>
				<?php foreach ( $mh_cats as $t ) : ?><li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li><?php endforeach; ?>
				<li><a class="mh-pop__all" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'View all products', 'mediheal' ); ?></a></li>
			</ul>
		</div>
		<?php
		// Pembeli yang sudah masuk melihat semua pesanannya; tamu melacak dengan nomor pesanan.
		$mh_orders = is_user_logged_in() ? array( wc_get_account_endpoint_url( 'orders' ), __( 'My orders', 'mediheal' ), 'orders' ) : array( mh_track_url(), __( 'Track order', 'mediheal' ), 'lacak-pesanan' );
		foreach ( array( array( mh_deals_url(), __( 'Promo', 'mediheal' ), 'promo' ), array( mh_voucher_url(), __( 'Vouchers', 'mediheal' ), 'voucher' ), $mh_orders, array( function_exists( 'mh_blog_url' ) ? mh_blog_url() : home_url( '/blog/' ), __( 'Blog', 'mediheal' ), 'blog' ), array( mh_page_url( 'kontak' ), __( 'Contact us', 'mediheal' ), 'kontak' ) ) as $l ) :
			$mh_on = 'orders' === $l[2] ? mh_is_orders_page() : ( is_page( $l[2] ) || ( 'blog' === $l[2] && function_exists( 'mh_is_blog' ) && mh_is_blog() ) );
			$mh_n  = 'orders' === $l[2] ? mh_active_order_count() : 0;
			?><a href="<?php echo esc_url( $l[0] ); ?>"<?php echo $mh_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $l[1] ); ?><?php if ( $mh_n ) : ?><span class="mh-sub__n" aria-label="<?php /* translators: %d: number of orders */ echo esc_attr( sprintf( _n( '%d order in progress', '%d orders in progress', $mh_n, 'mediheal' ), $mh_n ) ); ?>"><?php echo (int) $mh_n; ?></span><?php endif; ?></a><?php endforeach; ?>
		<div class="mh-menu mh-loc" data-mh-menu>
			<button type="button" class="mh-menu__btn" aria-expanded="false" aria-controls="mh-city"><?php echo mh_icon( 'pin' ); ?><span><?php esc_html_e( 'Deliver to', 'mediheal' ); ?> <b data-mh-city-name><?php echo esc_html( mh_current_city() ); ?></b></span><?php echo mh_icon( 'chevron' ); ?></button>
			<ul class="mh-pop" id="mh-city" hidden>
				<?php foreach ( mh_cities() as $c ) : ?><li><button type="button" data-mh-city="<?php echo esc_attr( $c ); ?>" aria-current="<?php echo mh_current_city() === $c ? 'true' : 'false'; ?>"><?php echo esc_html( $c ); ?></button></li><?php endforeach; ?>
			</ul>
		</div>
	</nav>
</header>
<dialog class="mh-drawer" id="mh-drawer" aria-label="<?php esc_attr_e( 'Menu', 'mediheal' ); ?>">
	<div class="mh-drawer__top"><span class="mh-logo"><?php echo mh_logo_mark(); ?><span><?php bloginfo( 'name' ); ?></span></span><button type="button" data-mh-close aria-label="<?php esc_attr_e( 'Close', 'mediheal' ); ?>"><?php echo mh_icon( 'close' ); ?></button></div>
	<a class="mh-rx" href="<?php echo esc_url( mh_page_url( 'upload-prescription' ) ); ?>"><?php esc_html_e( 'Upload Prescription', 'mediheal' ); ?><span><?php echo mh_icon( 'rx' ); ?></span></a>
	<div class="mh-drawer__acc">
		<?php if ( is_user_logged_in() ) : ?>
		<a href="<?php echo esc_url( mh_login_url() ); ?>"><?php echo mh_icon( 'user' ); ?><span><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Hi, %s', 'mediheal' ), mh_user_name() ) ); ?></span></a>
		<?php else : ?>
		<a href="<?php echo esc_url( mh_login_url() ); ?>"><?php esc_html_e( 'Log in', 'mediheal' ); ?></a>
		<a href="<?php echo esc_url( mh_register_url() ); ?>"><?php esc_html_e( 'Sign up', 'mediheal' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="mh-drawer__deals"><a class="mh-drawer__promo" href="<?php echo esc_url( mh_deals_url() ); ?>"><?php echo mh_icon( 'tag' ); esc_html_e( 'Promo', 'mediheal' ); ?></a><a class="mh-drawer__promo" href="<?php echo esc_url( mh_voucher_url() ); ?>"><?php echo mh_icon( 'card' ); esc_html_e( 'Vouchers', 'mediheal' ); ?></a></div>
	<ul class="mh-drawer__info">
		<?php if ( is_user_logged_in() ) : ?><li><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php echo mh_icon( 'basket' ); esc_html_e( 'My orders', 'mediheal' ); ?><?php if ( mh_active_order_count() ) : ?><span class="mh-sub__n"><?php echo (int) mh_active_order_count(); ?></span><?php endif; ?></a></li><?php endif; ?>
		<li><a href="<?php echo esc_url( mh_track_url() ); ?>"><?php echo mh_icon( 'truck' ); esc_html_e( 'Track order', 'mediheal' ); ?></a></li>
		<li><a href="<?php echo esc_url( function_exists( 'mh_blog_url' ) ? mh_blog_url() : home_url( '/blog/' ) ); ?>"><?php echo mh_icon( 'book' ); esc_html_e( 'Blog', 'mediheal' ); ?></a></li>
		<li><a href="<?php echo esc_url( mh_page_url( 'kontak' ) ); ?>"><?php echo mh_icon( 'phone' ); esc_html_e( 'Contact us', 'mediheal' ); ?></a></li>
	</ul>
	<h2><?php esc_html_e( 'All Categories', 'mediheal' ); ?></h2>
	<ul>
		<?php foreach ( $mh_cats as $t ) : ?><li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li><?php endforeach; ?>
	</ul>
	<h2><?php esc_html_e( 'Your account', 'mediheal' ); ?></h2>
	<ul>
		<li><a href="<?php echo esc_url( mh_page_url( 'wishlist' ) ); ?>"><?php esc_html_e( 'Wishlist', 'mediheal' ); ?></a></li>
		<?php foreach ( mh_account_links() as $l ) : ?><li><a href="<?php echo esc_url( $l[0] ); ?>"><?php echo esc_html( $l[1] ); ?></a></li><?php endforeach; ?>
	</ul>
	<h2><?php esc_html_e( 'Select location', 'mediheal' ); ?></h2>
	<ul>
		<?php foreach ( mh_cities() as $c ) : ?><li><button type="button" data-mh-city="<?php echo esc_attr( $c ); ?>" aria-current="<?php echo mh_current_city() === $c ? 'true' : 'false'; ?>"><?php echo esc_html( $c ); ?></button></li><?php endforeach; ?>
	</ul>
</dialog>
<?php endif; // phpcs:enable ?>

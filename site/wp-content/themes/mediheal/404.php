<?php
/**
 * Halaman tidak ditemukan: jelaskan singkat, beri kolom cari yang sudah berisi tebakan dari alamatnya,
 * lalu produk, kategori, dan bantuan supaya pengunjung tidak berhenti di sini.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$mh_ok    = function_exists( 'mh_404_terms' ) && function_exists( 'WC' );
$mh_terms = $mh_ok ? mh_404_terms() : '';
$mh_guess = $mh_terms ? mh_spell_guess( $mh_terms ) : '';
$mh_q     = $mh_guess ? $mh_guess : $mh_terms;
$mh_found = $mh_q ? mh_products_for( $mh_q, 4 ) : array();
$mh_found = $mh_found ? mh_fill_related( $mh_found, 4 ) : array();
$mh_list  = $mh_found ? $mh_found : ( $mh_ok ? mh_query_products( 'best', 4 ) : array() );
$mh_shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<main id="content" class="mh-nf">
	<div class="mh-wrap">
		<section class="mh-nf__hero" aria-labelledby="mh-nf-title">
			<div class="mh-nf__text">
				<p class="mh-nf__code"><?php esc_html_e( 'Error 404', 'mediheal' ); ?></p>
				<h1 id="mh-nf-title"><?php esc_html_e( 'We can’t find this page', 'mediheal' ); ?></h1>
				<p class="mh-nf__lead"><?php esc_html_e( 'The link may have a typo, or the page has moved. Search for what you need, or start from one of the options below.', 'mediheal' ); ?></p>
				<form class="mh-nf__search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="mh-nf-q"><?php esc_html_e( 'Search products', 'mediheal' ); ?></label>
					<?php echo mh_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<input id="mh-nf-q" type="search" name="s" value="<?php echo esc_attr( $mh_found ? $mh_q : '' ); ?>" placeholder="<?php esc_attr_e( 'Search medicines and health products', 'mediheal' ); ?>" autocomplete="off">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" class="mh-btn mh-btn--lime"><?php esc_html_e( 'Search', 'mediheal' ); ?></button>
				</form>
				<div class="mh-nf__links">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo mh_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Back to home', 'mediheal' ); ?></a>
					<a href="<?php echo esc_url( $mh_shop ); ?>"><?php esc_html_e( 'All products', 'mediheal' ); ?></a>
					<?php if ( function_exists( 'mh_deals_url' ) ) : ?><a href="<?php echo esc_url( mh_deals_url() ); ?>"><?php esc_html_e( 'Promo', 'mediheal' ); ?></a><?php endif; ?>
				</div>
			</div>
			<svg class="mh-nf__art" viewBox="0 0 320 260" aria-hidden="true">
				<circle cx="160" cy="130" r="118" fill="#fff" opacity=".06"/>
				<circle cx="160" cy="130" r="84" fill="#fff" opacity=".06"/>
				<g transform="rotate(-35 150 120)">
					<rect x="58" y="86" width="184" height="68" rx="34" fill="#fff"/>
					<path d="M150 86h58a34 34 0 0 1 0 68h-58Z" fill="#e4ff3d"/>
					<rect x="76" y="100" width="54" height="10" rx="5" fill="#006953" opacity=".12"/>
				</g>
				<circle cx="226" cy="168" r="38" fill="#006953" stroke="#fff" stroke-width="11"/>
				<path d="M253 195l30 30" stroke="#fff" stroke-width="14" stroke-linecap="round"/>
				<path d="M213 157l26 22M239 157l-26 22" stroke="#e4ff3d" stroke-width="8" stroke-linecap="round"/>
				<text x="84" y="236" fill="#e4ff3d" font-family="Inter, Arial, sans-serif" font-size="44" font-weight="700" letter-spacing="-1">404</text>
			</svg>
		</section>

		<?php if ( $mh_list ) : ?>
		<section class="mh-nf__sec" aria-labelledby="mh-nf-prod">
			<div class="mh-nf__head">
				<h2 id="mh-nf-prod"><?php echo esc_html( $mh_found ? __( 'Maybe you were looking for', 'mediheal' ) : __( 'Often bought', 'mediheal' ) ); ?></h2>
				<a href="<?php echo esc_url( $mh_found ? mh_search_url( $mh_q ) : $mh_shop ); ?>"><?php echo esc_html( $mh_found ? __( 'See all results', 'mediheal' ) : __( 'See all products', 'mediheal' ) ); ?><?php echo mh_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
			<div class="mh-grid"><?php array_map( 'mh_product_card', $mh_list ); ?></div>
		</section>
		<?php endif; ?>

		<?php $mh_cats = $mh_ok ? mh_category_tiles( 6 ) : ''; ?>
		<?php if ( $mh_cats ) : ?>
		<section class="mh-nf__sec" aria-labelledby="mh-nf-cat">
			<div class="mh-nf__head"><h2 id="mh-nf-cat"><?php esc_html_e( 'Browse by category', 'mediheal' ); ?></h2></div>
			<?php echo $mh_cats; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</section>
		<?php endif; ?>

		<section class="mh-nf__help" aria-label="<?php esc_attr_e( 'Need help?', 'mediheal' ); ?>">
			<button type="button" class="mh-nf__card" data-mh-chat-open>
				<i><?php echo mh_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i>
				<span><b><?php esc_html_e( 'Ask a pharmacist', 'mediheal' ); ?></b><?php esc_html_e( 'Can’t find a medicine? We can help you find the right one.', 'mediheal' ); ?></span>
			</button>
			<?php if ( is_user_logged_in() && function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
			<a class="mh-nf__card" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">
				<i><?php echo mh_icon( 'basket' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i>
				<span><b><?php esc_html_e( 'My orders', 'mediheal' ); ?></b><?php esc_html_e( 'See the status of every order.', 'mediheal' ); ?></span>
			</a>
			<?php else : ?>
			<a class="mh-nf__card" href="<?php echo esc_url( mh_track_url() ); ?>">
				<i><?php echo mh_icon( 'truck' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i>
				<span><b><?php esc_html_e( 'Track order', 'mediheal' ); ?></b><?php esc_html_e( 'Check your order with its number and email.', 'mediheal' ); ?></span>
			</a>
			<?php endif; ?>
			<a class="mh-nf__card" href="<?php echo esc_url( mh_page_url( 'bantuan' ) ); ?>">
				<i><?php echo mh_icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></i>
				<span><b><?php esc_html_e( 'Help centre', 'mediheal' ); ?></b><?php esc_html_e( 'Answers about payment, delivery and returns.', 'mediheal' ); ?></span>
			</a>
		</section>
	</div>
</main>
<?php
get_footer();

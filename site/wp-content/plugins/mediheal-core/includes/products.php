<?php
defined( 'ABSPATH' ) || exit;

/* Keterangan isi ("25 pieces") di tab General produk. */
add_action( 'woocommerce_product_options_general_product_data', function () {
	woocommerce_wp_text_input( array(
		'id'          => '_mh_pack',
		'label'       => __( 'Pack size', 'mediheal' ),
		'placeholder' => __( '25 pieces', 'mediheal' ),
		'desc_tip'    => true,
		'description' => __( 'Shown next to the price on product cards.', 'mediheal' ),
	) );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	// Nonce sudah diperiksa WooCommerce sebelum hook ini.
	if ( isset( $_POST['_mh_pack'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( '_mh_pack', sanitize_text_field( wp_unslash( $_POST['_mh_pack'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
} );

/** "Save $5" untuk produk sederhana, "Sale" bila selisihnya bervariasi. */
function mh_save_badge( $product ) {
	if ( ! $product->is_on_sale() ) {
		return '';
	}
	$text = __( 'Sale', 'mediheal' );
	if ( $product->is_type( 'simple' ) ) {
		$d = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) - (float) wc_get_price_to_display( $product );
		if ( $d > 0 ) {
			$amount = wp_strip_all_tags( wc_price( $d, array( 'decimals' => floor( $d ) === $d ? 0 : wc_get_price_decimals(), 'price_format' => '%1$s%2$s' ) ) );
			/* translators: %s: saved amount */
			$text = sprintf( __( 'Save %s', 'mediheal' ), $amount );
		}
	}
	return '<span class="mh-badge">' . esc_html( html_entity_decode( $text ) ) . '</span>';
}

/** Angka dan satuannya tidak terpisah baris: "500 mg". */
function mh_keep_units( $s ) {
	return preg_replace( '/(\d\+?) (mg|ml|g|mcg|iu)\b/iu', "$1\u{00A0}$2", $s );
}

function mh_card_price( $product ) {
	if ( $product->is_type( 'simple' ) && '' !== $product->get_price() ) {
		$html = wc_price( wc_get_price_to_display( $product ) );
		if ( $product->is_on_sale() ) {
			$html .= ' <del><span class="screen-reader-text">' . esc_html__( 'Regular price:', 'mediheal' ) . ' </span>' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</del>';
		}
		return $html;
	}
	return $product->get_price_html();
}

function mh_wish_button( $product ) {
	/* translators: %s: product name */
	$l = sprintf( __( 'Save %s to wishlist', 'mediheal' ), $product->get_name() );
	return '<button type="button" class="mh-wish" data-mh-wish="' . esc_attr( $product->get_id() ) . '" aria-pressed="false" aria-label="' . esc_attr( $l ) . '">' . mh_icon( 'heart' ) . '</button>';
}

function mh_product_card( $product, $tag = 'article' ) {
	$url    = $product->get_permalink();
	$id     = $product->get_id();
	$name   = $product->get_name();
	$pack   = $product->get_meta( '_mh_pack' );
	$stock  = $product->is_in_stock();
	$buy    = $stock && $product->is_purchasable();
	$simple = $buy && $product->is_type( 'simple' ) && $product->supports( 'ajax_add_to_cart' );
	$max    = $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity();
	$low    = $stock && $product->managing_stock() && ! $product->backorders_allowed() && $product->get_stock_quantity() <= max( 5, (int) wc_get_low_stock_amount( $product ) );
	$cls    = 'mh-btn mh-btn--sm product_type_' . $product->get_type() . ( $simple ? ' mh-btn--green add_to_cart_button ajax_add_to_cart' : ' mh-btn--line' );
	$label  = $simple ? __( 'Add to Cart', 'mediheal' ) : ( $buy ? $product->add_to_cart_text() : __( 'View product', 'mediheal' ) );
	?>
	<<?php echo tag_escape( $tag ); ?> class="mh-card<?php echo $stock ? '' : ' is-gone'; ?>" data-product="<?php echo esc_attr( $id ); ?>">
		<a class="mh-card__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $stock ? mh_save_badge( $product ) : '<span class="mh-badge mh-badge--gone">' . esc_html__( 'Out of stock', 'mediheal' ) . '</span>', $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</a>
		<h3 class="mh-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( mh_keep_units( $name ) ); ?></a></h3>
		<p class="mh-card__meta">
			<?php echo function_exists( 'mh_cashback_tag' ) ? mh_cashback_tag( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( $product->get_review_count() ) : ?><span class="mh-card__rate"><?php echo mh_icon( 'star' ), esc_html( wc_format_localized_decimal( round( (float) $product->get_average_rating(), 1 ) ) ), ' (', (int) $product->get_review_count(), ')'; // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
			<?php if ( $pack ) : ?><span class="mh-card__pack"><?php echo esc_html( $pack ); ?></span><?php endif; ?>
			<?php if ( $low ) : ?><span class="mh-card__low"><?php /* translators: %d: stock */ echo esc_html( sprintf( __( 'Only %d left', 'mediheal' ), $product->get_stock_quantity() ) ); ?></span><?php endif; ?>
		</p>
		<p class="mh-card__price"><?php echo wp_kses_post( mh_card_price( $product ) ); ?></p>
		<div class="mh-card__actions">
			<a href="<?php echo esc_url( $simple ? $product->add_to_cart_url() : $url ); ?>" class="<?php echo esc_attr( $cls ); ?>" data-quantity="1" data-product_id="<?php echo esc_attr( $id ); ?>" data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>" aria-label="<?php echo esc_attr( $simple ? $product->add_to_cart_description() : $label . ': ' . $name ); ?>"<?php echo $simple ? ' rel="nofollow"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php if ( $simple ) : ?>
			<div class="mh-card__qty" role="group" aria-label="<?php echo esc_attr( $name ); ?>" data-max="<?php echo esc_attr( $max > 0 ? $max : '' ); ?>" hidden>
				<button type="button" data-mh-card="-1" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Reduce quantity of %s', 'mediheal' ), $name ) ); ?>"><?php echo mh_icon( 'trash' ), mh_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<output aria-live="polite">1</output>
				<button type="button" data-mh-card="1" aria-label="<?php /* translators: %s: product name */ echo esc_attr( sprintf( __( 'Increase quantity of %s', 'mediheal' ), $name ) ); ?>"><?php echo mh_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
			<?php endif; ?>
		</div>
		<?php echo mh_wish_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</<?php echo tag_escape( $tag ); ?>>
	<?php
}

/** Sumber produk untuk widget. */
function mh_query_products( $source, $limit, $ids = array(), $category = '' ) {
	$a = array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC' );
	if ( 'featured' === $source ) {
		$a['featured'] = true;
	} elseif ( 'sale' === $source ) {
		$a['include'] = wc_get_product_ids_on_sale() ?: array( 0 );
	} elseif ( 'best' === $source ) {
		$a['orderby']  = 'meta_value_num';
		$a['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
	} elseif ( 'manual' === $source ) {
		$a['include'] = $ids ?: array( 0 );
		$a['orderby'] = 'include';
		$a['order']   = 'ASC';
	} elseif ( 'category' === $source && $category ) {
		$a['category'] = array( $category );
	}
	return wc_get_products( $a );
}

/* Badge keranjang ikut diperbarui lewat AJAX. */
function mh_cart_count() {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="mh-cart-count" data-count="' . esc_attr( $n ) . '" data-items="' . esc_attr( wp_json_encode( (object) mh_cart_items() ) ) . '">' . esc_html( $n > 99 ? '99+' : $n ) . '</span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['span.mh-cart-count'] = mh_cart_count();
	return $f;
} );
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'wc-add-to-cart' );
	wp_enqueue_script( 'wc-cart-fragments' );
}, 20 );

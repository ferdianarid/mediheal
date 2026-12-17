<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;

defined( 'ABSPATH' ) || exit;

class Categories extends Base {
	public function get_name() {
		return 'mh-categories';
	}
	public function get_title() {
		return __( 'Shop by Category', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-product-categories';
	}

	protected function register_controls() {
		$opt = wp_list_pluck( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ), 'name', 'slug' );
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'mediheal' ) ) );
		$this->heading_controls( __( 'Shop by Category', 'mediheal' ), __( 'View Category', 'mediheal' ) );
		$this->add_control( 'cats', array(
			'label'       => __( 'Categories', 'mediheal' ),
			'description' => __( 'Leave empty to show the first categories. Pictures come from Products > Categories.', 'mediheal' ),
			'type'        => C::SELECT2,
			'multiple'    => true,
			'options'     => $opt,
			'label_block' => true,
		) );
		$this->add_control( 'limit', array( 'label' => __( 'Number of categories', 'mediheal' ), 'type' => C::NUMBER, 'default' => 6, 'min' => 2, 'max' => 12 ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$args = array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => (int) $s['limit'] );
		if ( ! empty( $s['cats'] ) ) {
			$args['slug'] = $s['cats'];
		} else {
			$args['exclude'] = array( (int) get_option( 'default_product_cat' ) );
			$args['orderby'] = 'menu_order';
		}
		$terms = get_terms( $args );
		if ( ! empty( $s['cats'] ) ) {
			$order = array_flip( $s['cats'] );
			usort( $terms, fn( $a, $b ) => $order[ $a->slug ] <=> $order[ $b->slug ] );
		}
		echo '<section class="mh-sec"><div class="mh-wrap">';
		$this->head( $s );
		echo '<div class="mh-cats">';
		foreach ( $terms as $t ) {
			$id  = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$img = $id ? wp_get_attachment_image( $id, 'woocommerce_thumbnail', false, array( 'alt' => '' ) ) : wc_placeholder_img();
			echo '<a class="mh-cat" href="' . esc_url( get_term_link( $t ) ) . '"><span class="mh-cat__img">' . $img . '</span><span class="mh-cat__name">' . esc_html( $t->name ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></div></section>';
	}
}

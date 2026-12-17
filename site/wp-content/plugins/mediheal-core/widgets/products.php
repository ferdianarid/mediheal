<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;

defined( 'ABSPATH' ) || exit;

class Products extends Base {
	public function get_name() {
		return 'mh-products';
	}
	public function get_title() {
		return __( 'Product Grid', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-products';
	}

	protected function register_controls() {
		$cats = wp_list_pluck( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ), 'name', 'slug' );
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'mediheal' ) ) );
		$this->heading_controls( __( 'Recent products', 'mediheal' ), __( 'View all products', 'mediheal' ) );
		$this->add_control( 'source', array(
			'label'   => __( 'Show', 'mediheal' ),
			'type'    => C::SELECT,
			'default' => 'recent',
			'options' => array(
				'recent'   => __( 'Newest products', 'mediheal' ),
				'featured' => __( 'Featured products (star in product list)', 'mediheal' ),
				'sale'     => __( 'Products on sale', 'mediheal' ),
				'best'     => __( 'Best sellers', 'mediheal' ),
				'category' => __( 'One category', 'mediheal' ),
				'manual'   => __( 'Specific product IDs', 'mediheal' ),
			),
		) );
		$this->add_control( 'category', array( 'label' => __( 'Category', 'mediheal' ), 'type' => C::SELECT, 'options' => $cats, 'condition' => array( 'source' => 'category' ) ) );
		$this->text( 'ids', __( 'Product IDs, separated by commas', 'mediheal' ), '', C::TEXT, array( 'condition' => array( 'source' => 'manual' ) ) );
		$this->add_control( 'limit', array( 'label' => __( 'Number of products', 'mediheal' ), 'type' => C::NUMBER, 'default' => 8, 'min' => 1, 'max' => 24 ) );
		$this->add_control( 'columns', array( 'label' => __( 'Columns on desktop', 'mediheal' ), 'type' => C::SELECT, 'default' => '4', 'options' => array( '3' => '3', '4' => '4', '5' => '5' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$ids   = array_filter( array_map( 'absint', explode( ',', (string) ( $s['ids'] ?? '' ) ) ) );
		$items = mh_query_products( $s['source'], (int) $s['limit'], $ids, $s['category'] ?? '' );
		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="mh-wrap mh-muted">' . esc_html__( 'No products match this selection.', 'mediheal' ) . '</p>';
			}
			return;
		}
		echo '<section class="mh-sec"><div class="mh-wrap">';
		$this->head( $s );
		echo '<div class="mh-grid mh-grid--' . esc_attr( $s['columns'] ) . '">';
		foreach ( $items as $p ) {
			mh_product_card( $p );
		}
		echo '</div></div></section>';
	}
}

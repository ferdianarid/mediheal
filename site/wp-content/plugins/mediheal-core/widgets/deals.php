<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;

defined( 'ABSPATH' ) || exit;

/** Diskon yang paling cepat berakhir, dengan hitung mundur dari jadwal harga promo produk. */
class Deals extends Base {
	public function get_name() {
		return 'mh-deals';
	}
	public function get_title() {
		return __( 'Today\'s discounts', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-countdown';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'mediheal' ) ) );
		$this->text( 'title', __( 'Title (empty: follows the end date)', 'mediheal' ) );
		$this->text( 'link_text', __( 'Link text', 'mediheal' ), __( 'See all promos', 'mediheal' ) );
		$this->add_control( 'limit', array( 'label' => __( 'Number of products', 'mediheal' ), 'type' => C::NUMBER, 'default' => 4, 'min' => 1, 'max' => 12 ) );
		$this->add_control( 'columns', array( 'label' => __( 'Columns on desktop', 'mediheal' ), 'type' => C::SELECT, 'default' => '4', 'options' => array( '3' => '3', '4' => '4', '5' => '5' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		list( $items, $end ) = mh_deals_soon();
		if ( ! $items ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="mh-wrap mh-muted">' . esc_html__( 'No discounted products right now. Set a sale price, and a schedule for a countdown.', 'mediheal' ) . '</p>';
			}
			return;
		}
		echo '<section class="mh-sec mh-dl-home" data-mh-deal><div class="mh-wrap">';
		mh_deals_block( array_slice( $items, 0, max( 1, (int) $s['limit'] ) ), $end, (string) $s['title'], $s['link_text'] ? array( $s['link_text'], mh_deals_url() ) : array(), $s['columns'] );
		echo '</div></section>';
	}
}

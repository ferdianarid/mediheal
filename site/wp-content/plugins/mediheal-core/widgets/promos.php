<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

class Promos extends Base {
	public function get_name() {
		return 'mh-promos';
	}
	public function get_title() {
		return __( 'Promo Banners', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-call-to-action';
	}

	protected function register_controls() {
		$r = new Repeater();
		$r->add_control( 'title', array( 'label' => __( 'Title', 'mediheal' ), 'type' => C::TEXTAREA, 'default' => __( 'Promo title', 'mediheal' ) ) );
		$r->add_control( 'button', array( 'label' => __( 'Button', 'mediheal' ), 'type' => C::TEXT, 'default' => __( 'Shop Now', 'mediheal' ) ) );
		$r->add_control( 'link', array( 'label' => __( 'Link', 'mediheal' ), 'type' => C::URL ) );
		$r->add_control( 'value', array( 'label' => __( 'Number', 'mediheal' ), 'type' => C::TEXT, 'default' => '15%' ) );
		$r->add_control( 'label', array( 'label' => __( 'Number label', 'mediheal' ), 'type' => C::TEXT, 'default' => 'Cashback' ) );
		$r->add_control( 'image', array( 'label' => __( 'Background image', 'mediheal' ), 'type' => C::MEDIA ) );
		$this->start_controls_section( 'content', array( 'label' => __( 'Banners', 'mediheal' ) ) );
		$this->add_control( 'items', array( 'label' => __( 'Banners', 'mediheal' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => array() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<section class="mh-sec"><div class="mh-wrap mh-promos">';
		// phpcs:disable WordPress.Security.EscapeOutput
		foreach ( $s['items'] ?: array() as $i ) {
			echo '<article class="mh-promo">' . $this->img( $i['image'], 'full', array( 'alt' => '', 'class' => 'mh-promo__bg', 'loading' => 'lazy' ) );
			echo '<div class="mh-promo__top"><h3>' . nl2br( esc_html( $i['title'] ) ) . '</h3>';
			if ( $i['button'] ) {
				echo '<a class="mh-btn mh-btn--green mh-btn--sm"' . $this->href( $i['link'] ) . '>' . esc_html( $i['button'] ) . mh_icon( 'arrow' ) . '</a>';
			}
			echo '</div>';
			if ( $i['value'] ) {
				echo '<p class="mh-promo__n"><strong>' . esc_html( $i['value'] ) . '</strong>' . esc_html( $i['label'] ) . '</p>';
			}
			echo '</article>';
		}
		// phpcs:enable
		echo '</div></section>';
	}
}

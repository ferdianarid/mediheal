<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

class Testimonials extends Base {
	public function get_name() {
		return 'mh-testimonials';
	}
	public function get_title() {
		return __( 'Customer Testimonials', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-testimonial-carousel';
	}

	protected function register_controls() {
		$r = new Repeater();
		$r->add_control( 'layout', array(
			'label'   => __( 'Card', 'mediheal' ),
			'type'    => C::SELECT,
			'default' => 'wide',
			'options' => array( 'wide' => __( 'Wide, product photo', 'mediheal' ), 'tall' => __( 'Narrow, photo on top', 'mediheal' ) ),
		) );
		$fields = array(
			'title'  => array( __( 'Title', 'mediheal' ), '' ),
			'name'   => array( __( 'Name', 'mediheal' ), '' ),
			'badge'  => array( __( 'Badge', 'mediheal' ), '' ),
			'score'  => array( __( 'Rating (1-5)', 'mediheal' ), '5' ),
			'count'  => array( __( 'Number of reviews', 'mediheal' ), '' ),
			'source' => array( __( 'Review source', 'mediheal' ), '' ),
		);
		foreach ( $fields as $k => $f ) {
			$r->add_control( $k, array( 'label' => $f[0], 'type' => C::TEXT, 'default' => $f[1] ) );
		}
		$r->add_control( 'text', array( 'label' => __( 'Review', 'mediheal' ), 'type' => C::TEXTAREA ) );
		$r->add_control( 'image', array( 'label' => __( 'Photo', 'mediheal' ), 'type' => C::MEDIA ) );
		$r->add_control( 'avatar', array( 'label' => __( 'Customer photo', 'mediheal' ), 'type' => C::MEDIA ) );

		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'mediheal' ) ) );
		$this->text( 'title', __( 'Title', 'mediheal' ), __( 'What our Customers say', 'mediheal' ) );
		$this->text( 'link_text', __( 'Next button', 'mediheal' ), __( 'Next', 'mediheal' ) );
		$this->add_control( 'items', array( 'label' => __( 'Reviews', 'mediheal' ), 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ name }}}', 'default' => array() ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<section class="mh-say"><div class="mh-wrap">';
		$this->head( $s, 'data-mh-next' );
		echo '<div class="mh-say__track" data-mh-track tabindex="0" role="region" aria-label="' . esc_attr( $s['title'] ) . '">';
		// phpcs:disable WordPress.Security.EscapeOutput
		foreach ( $s['items'] ?: array() as $i ) {
			$tall  = 'tall' === $i['layout'];
			$stars = '<div class="mh-rev__rate">' . mh_stars( (float) $i['score'], 'box' ) . '<span>' . esc_html( $i['score'] . ( $i['count'] ? ' (' . $i['count'] . ')' : '' ) ) . '</span>';
			if ( $i['source'] ) {
				$stars .= '<span class="mh-rev__src">' . mh_icon( 'star' ) . esc_html( $i['source'] ) . '</span>';
			}
			$stars .= '</div>';
			$who    = '<footer class="mh-rev__who">' . $this->img( $i['avatar'], 'thumbnail', array( 'alt' => '' ) ) . '<cite>' . esc_html( $i['name'] ) . '</cite>';
			$who   .= ( $i['badge'] ? '<span class="mh-rev__ok">' . mh_icon( 'verified' ) . esc_html( $i['badge'] ) . '</span>' : '' ) . '</footer>';
			$pic    = '<div class="mh-rev__pic">' . $this->img( $i['image'], 'large', array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>';
			$body   = '<h3>' . esc_html( $i['title'] ) . '</h3><blockquote>' . esc_html( $i['text'] ) . '</blockquote>';
			if ( $tall ) {
				echo '<article class="mh-rev mh-rev--tall">' . $pic . '<div class="mh-rev__b">' . $body . $stars . $who . '</div></article>';
			} else {
				echo '<article class="mh-rev mh-rev--wide"><div class="mh-rev__b">' . $stars . $body . $who . '</div>' . $pic . '</article>';
			}
		}
		// phpcs:enable
		echo '</div></div></section>';
	}
}

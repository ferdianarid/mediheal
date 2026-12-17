<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

abstract class Base extends Widget_Base {
	public function get_categories() {
		return array( 'mediheal' );
	}
	public function get_style_depends(): array {
		return array( 'mediheal-core' );
	}
	public function get_script_depends(): array {
		return array( 'mediheal-core' );
	}
	public function has_widget_inner_wrapper(): bool {
		return false;
	}
	/** Harga dan stok berubah, jadi jangan simpan hasil render. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function text( $id, $label, $default = '', $type = C::TEXT, $extra = array() ) {
		$this->add_control( $id, array( 'label' => $label, 'type' => $type, 'default' => $default, 'label_block' => true ) + $extra );
	}
	protected function link( $id, $label, $url = '' ) {
		$this->add_control( $id, array( 'label' => $label, 'type' => C::URL, 'default' => array( 'url' => $url ) ) );
	}
	protected function heading_controls( $title, $link_text ) {
		$this->text( 'title', __( 'Title', 'mediheal' ), $title );
		$this->text( 'link_text', __( 'Link text', 'mediheal' ), $link_text );
		$this->link( 'link', __( 'Link', 'mediheal' ) );
	}

	protected function href( $link ) {
		$o   = ' href="' . esc_url( ! empty( $link['url'] ) ? $link['url'] : '#' ) . '"';
		$ext = ! empty( $link['is_external'] );
		$rel = array_filter( array( ! empty( $link['nofollow'] ) ? 'nofollow' : '', $ext ? 'noopener' : '' ) );
		return $o . ( $ext ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' );
	}
	protected function img( $img, $size = 'large', $attr = array() ) {
		if ( ! empty( $img['id'] ) && wp_attachment_is_image( $img['id'] ) ) {
			return wp_get_attachment_image( $img['id'], $size, false, $attr );
		}
		if ( empty( $img['url'] ) ) {
			return '';
		}
		$a = '';
		foreach ( $attr + array( 'alt' => '' ) as $k => $v ) {
			$a .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		return '<img src="' . esc_url( $img['url'] ) . '"' . $a . '>';
	}
	protected function head( $s, $button_attr = '' ) {
		// phpcs:disable WordPress.Security.EscapeOutput
		echo '<div class="mh-head"><h2>' . esc_html( $s['title'] ) . '</h2>';
		if ( $s['link_text'] ) {
			$in = esc_html( $s['link_text'] ) . mh_icon( 'arrow' );
			echo $button_attr ? "<button type=\"button\" class=\"mh-more\" $button_attr>$in</button>" : '<a class="mh-more"' . $this->href( $s['link'] ) . ">$in</a>";
		}
		echo '</div>';
		// phpcs:enable
	}
}

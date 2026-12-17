<?php
namespace MediHeal\Widgets;

use Elementor\Controls_Manager as C;

defined( 'ABSPATH' ) || exit;

class Hero extends Base {
	public function get_name() {
		return 'mh-hero';
	}
	public function get_title() {
		return __( 'Pharmacy Hero', 'mediheal' );
	}
	public function get_icon() {
		return 'eicon-banner';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'mediheal' ) ) );
		$this->text( 'title', __( 'Title', 'mediheal' ), __( "Your Trusted\nOnline Pharmacy\nfor Every Need", 'mediheal' ), C::TEXTAREA );
		$this->text( 'text', __( 'Text', 'mediheal' ), __( 'Order medicines, consult doctors online, and get doorstep delivery within 24 hours.', 'mediheal' ), C::TEXTAREA );
		$this->text( 'btn1', __( 'Primary button', 'mediheal' ), __( 'Shop Now', 'mediheal' ) );
		$this->link( 'btn1_link', __( 'Primary link', 'mediheal' ) );
		$this->text( 'btn2', __( 'Secondary button', 'mediheal' ), __( 'Explore More', 'mediheal' ) );
		$this->link( 'btn2_link', __( 'Secondary link', 'mediheal' ) );
		$this->add_control( 'image', array( 'label' => __( 'Person photo (transparent background)', 'mediheal' ), 'type' => C::MEDIA ) );
		$this->text( 'watermark', __( 'Background word', 'mediheal' ), __( 'PHARMACY', 'mediheal' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'proof', array( 'label' => __( 'Rating', 'mediheal' ) ) );
		$this->add_control( 'avatars', array( 'label' => __( 'Customer photos', 'mediheal' ), 'type' => C::GALLERY, 'default' => array() ) );
		$this->text( 'rating', __( 'Rating', 'mediheal' ), '4.9/5' );
		$this->text( 'rating_text', __( 'Rating text', 'mediheal' ), __( 'Rated by 2,400+ families', 'mediheal' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'card', array( 'label' => __( 'Product card', 'mediheal' ) ) );
		$this->add_control( 'card_image', array( 'label' => __( 'Image', 'mediheal' ), 'type' => C::MEDIA ) );
		$this->text( 'card_title', __( 'Title', 'mediheal' ), 'Quantra nutrition acid' );
		$this->link( 'card_link', __( 'Link', 'mediheal' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => __( 'Colors', 'mediheal' ), 'tab' => C::TAB_STYLE ) );
		$this->add_control( 'bg', array( 'label' => __( 'Background', 'mediheal' ), 'type' => C::COLOR, 'selectors' => array( '{{WRAPPER}} .mh-hero' => 'background-color: {{VALUE}}' ) ) );
		$this->add_control( 'accent', array( 'label' => __( 'Accent', 'mediheal' ), 'type' => C::COLOR, 'selectors' => array( '{{WRAPPER}} .mh-hero' => '--mh-lime: {{VALUE}}' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		// phpcs:disable WordPress.Security.EscapeOutput
		?>
		<section class="mh-hero">
			<div class="mh-hero__in">
				<?php if ( $s['watermark'] ) : ?>
					<div class="mh-hero__word" aria-hidden="true"><?php echo '<span>' . implode( '</span><span>', array_map( 'esc_html', mb_str_split( $s['watermark'] ) ) ) . '</span>'; ?></div>
				<?php endif; ?>
				<div class="mh-hero__copy">
					<h1><?php echo nl2br( esc_html( $s['title'] ) ); ?></h1>
					<p><?php echo esc_html( $s['text'] ); ?></p>
					<div class="mh-hero__cta">
						<?php if ( $s['btn1'] ) : ?><a class="mh-btn mh-btn--lime"<?php echo $this->href( $s['btn1_link'] ); ?>><?php echo esc_html( $s['btn1'] ); ?></a><?php endif; ?>
						<?php if ( $s['btn2'] ) : ?><a class="mh-btn mh-btn--ghost"<?php echo $this->href( $s['btn2_link'] ); ?>><?php echo esc_html( $s['btn2'] ); ?></a><?php endif; ?>
					</div>
					<?php if ( $s['rating'] ) : ?>
						<div class="mh-proof">
							<?php if ( $s['avatars'] ) : ?>
								<div class="mh-proof__av">
									<?php
									foreach ( $s['avatars'] as $a ) {
										echo $this->img( $a, 'thumbnail', array( 'alt' => '' ) );
									}
									?>
								</div>
							<?php endif; ?>
							<div>
								<span class="mh-proof__r"><?php echo mh_icon( 'star' ), esc_html( $s['rating'] ); ?></span>
								<span><?php echo esc_html( $s['rating_text'] ); ?></span>
							</div>
						</div>
					<?php endif; ?>
				</div>
				<div class="mh-hero__pic">
					<?php echo $this->img( $s['image'], 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:740px) 112vw, 61vw' ) ); ?>
					<?php if ( $s['card_title'] ) : ?>
						<a class="mh-spot"<?php echo $this->href( $s['card_link'] ); ?>>
							<span class="mh-spot__img"><?php echo $this->img( $s['card_image'], 'medium', array( 'alt' => '' ) ); ?></span>
							<span class="mh-spot__t"><i></i><?php echo esc_html( $s['card_title'] ); ?></span>
							<span class="mh-spot__go"><?php echo mh_icon( 'arrow-up' ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		// phpcs:enable
	}
}

<?php defined( 'ABSPATH' ) || exit; ?>
<footer class="mh-footer">
	<div class="mh-wrap">
		<div class="mh-footer__grid">
			<div>
				<a class="mh-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo function_exists( 'mh_logo_mark' ) ? mh_logo_mark() : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php bloginfo( 'name' ); ?></span></a>
				<p><?php echo esc_html( get_theme_mod( 'mh_about', __( 'Medicines, health products and advice from licensed pharmacists, delivered to your door.', 'mediheal' ) ) ); ?></p>
			</div>
			<?php
			foreach ( array( 'footer_shop' => __( 'Shop', 'mediheal' ), 'footer_help' => __( 'Help', 'mediheal' ), 'footer_info' => __( 'Information', 'mediheal' ) ) as $mh_loc => $mh_title ) {
				if ( has_nav_menu( $mh_loc ) ) {
					echo '<nav aria-label="' . esc_attr( $mh_title ) . '"><h2>' . esc_html( $mh_title ) . '</h2>';
					wp_nav_menu( array( 'theme_location' => $mh_loc, 'container' => false, 'depth' => 1 ) );
					echo '</nav>';
				}
			}
			$mh_info = array_filter( array( get_theme_mod( 'mh_phone' ), get_theme_mod( 'mh_address' ), get_theme_mod( 'mh_license' ) ? __( 'Licence', 'mediheal' ) . ': ' . get_theme_mod( 'mh_license' ) : '' ) );
			if ( $mh_info ) {
				echo '<div><h2>' . esc_html__( 'Contact', 'mediheal' ) . '</h2>';
				foreach ( $mh_info as $mh_line ) {
					echo '<p>' . nl2br( esc_html( $mh_line ) ) . '</p>';
				}
				echo '</div>';
			}
			?>
		</div>
		<p class="mh-footer__end">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>

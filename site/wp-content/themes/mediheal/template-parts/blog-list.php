<?php
/** Daftar artikel: dipakai halaman Blog (home.php) dan halaman kategori (archive.php). */
defined( 'ABSPATH' ) || exit;
$mh_cat   = is_category() ? get_queried_object() : null;
$mh_first = ! $mh_cat && ! is_paged();
// phpcs:disable WordPress.Security.EscapeOutput
?>
<main id="content" class="mh-wrap mh-blog">
	<header class="mh-blog__head">
		<p class="mh-blog__kick"><?php esc_html_e( 'MediHeal Blog', 'mediheal' ); ?></p>
		<h1 class="mh-title"><?php echo esc_html( $mh_cat ? $mh_cat->name : __( 'Health reads', 'mediheal' ) ); ?></h1>
		<p class="mh-blog__lead"><?php echo esc_html( $mh_cat && $mh_cat->description ? $mh_cat->description : __( 'Practical tips on medicines, skin care and everyday health, in plain language.', 'mediheal' ) ); ?></p>
		<?php mh_blog_chips(); ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<?php
		if ( $mh_first ) {
			the_post();
			mh_post_card( get_post(), true );
		}
		?>
		<div class="mh-blog__grid">
			<?php
			while ( have_posts() ) {
				the_post();
				mh_post_card( get_post() );
			}
			?>
		</div>
		<?php
		the_posts_pagination( array(
			'mid_size'  => 1,
			'prev_text' => mh_icon( 'arrow', 'mh-flip' ) . '<span class="screen-reader-text">' . __( 'Previous page', 'mediheal' ) . '</span>',
			'next_text' => '<span class="screen-reader-text">' . __( 'Next page', 'mediheal' ) . '</span>' . mh_icon( 'arrow' ),
		) );
		?>
	<?php else : ?>
		<div class="mh-empty"><p><?php esc_html_e( 'No articles yet. Check back soon.', 'mediheal' ); ?></p></div>
	<?php endif; ?>
	<aside class="mh-blog__ask">
		<?php echo mh_icon( 'chat' ); ?>
		<div><h2><?php esc_html_e( 'Still unsure about a medicine?', 'mediheal' ); ?></h2><p><?php esc_html_e( 'Our pharmacists can explain dosage, interactions and which product fits you.', 'mediheal' ); ?></p></div>
		<button type="button" class="mh-btn mh-btn--lime" data-mh-chat-open><?php esc_html_e( 'Chat a pharmacist', 'mediheal' ); ?></button>
	</aside>
</main>

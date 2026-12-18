<?php
/** Satu artikel blog: judul, sampul, isi dengan daftar isi, produk terkait, dan artikel lain. */
defined( 'ABSPATH' ) || exit;
get_header();
// phpcs:disable WordPress.Security.EscapeOutput
while ( have_posts() ) :
	the_post();
	$mh_cat = mh_post_cat();
	?>
	<main id="content" class="mh-art">
		<header class="mh-wrap mh-art__head">
			<nav class="mh-art__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'mediheal' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'mediheal' ); ?></a><span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( mh_blog_url() ); ?>"><?php esc_html_e( 'Blog', 'mediheal' ); ?></a>
				<?php if ( $mh_cat ) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url( get_category_link( $mh_cat ) ); ?>"><?php echo esc_html( $mh_cat->name ); ?></a><?php endif; ?>
			</nav>
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="mh-art__lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			<div class="mh-art__bar"><p class="mh-pc__meta"><?php echo mh_post_meta_line(); ?></p><?php echo mh_post_share(); ?></div>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="mh-wrap mh-art__cover"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 1440px) 1344px, 100vw' ) ); ?></figure>
		<?php endif; ?>
		<div class="mh-wrap"><?php the_content(); ?></div>
		<?php
		$mh_items = mh_post_products( get_the_ID() );
		if ( $mh_items ) :
			?>
			<section class="mh-sec mh-art__shop"><div class="mh-wrap">
				<div class="mh-head"><h2><?php esc_html_e( 'Products in this article', 'mediheal' ); ?></h2></div>
				<div class="mh-grid mh-grid--4"><?php array_map( 'mh_product_card', array_slice( $mh_items, 0, 4 ) ); ?></div>
			</div></section>
		<?php endif; ?>
		<?php
		$mh_more = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'ignore_sticky_posts' => true ) );
		if ( $mh_more ) :
			?>
			<section class="mh-sec mh-art__more"><div class="mh-wrap">
				<div class="mh-head"><h2><?php esc_html_e( 'More to read', 'mediheal' ); ?></h2><a class="mh-more" href="<?php echo esc_url( mh_blog_url() ); ?>"><?php esc_html_e( 'All articles', 'mediheal' ); ?><?php echo mh_icon( 'arrow' ); ?></a></div>
				<div class="mh-blog__grid"><?php foreach ( $mh_more as $mh_p ) { mh_post_card( $mh_p, false, 'h3' ); } ?></div>
			</div></section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();

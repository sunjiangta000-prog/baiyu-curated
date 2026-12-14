<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="by-main" class="by-wrap by-page"><?php while (have_posts()) : the_post(); ?><article><h1><?php the_title(); ?></h1><div class="by-content"><?php the_content(); wp_link_pages(); ?></div></article><?php endwhile; ?></main>
<?php get_footer(); ?>

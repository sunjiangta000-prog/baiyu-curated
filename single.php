<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="by-main" class="by-wrap">
<?php while (have_posts()) : the_post(); $by_id = get_the_ID(); $by_section = by_section($by_id); ?>
    <nav class="by-breadcrumb" aria-label="当前位置"><a href="<?php echo esc_url(home_url('/')); ?>">首页</a><?php if ($by_section) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url(get_term_link($by_section)); ?>"><?php echo esc_html($by_section->name); ?></a><?php endif; ?><span aria-hidden="true">/</span><span><?php the_title(); ?></span></nav>
    <?php if (post_password_required()) : ?>
        <article class="by-protected"><h1><?php the_title(); ?></h1><?php echo get_the_password_form(); ?></article>
    <?php else : ?>
        <article data-by-resource-id="<?php echo (int) $by_id; ?>" data-by-section-slug="<?php echo esc_attr($by_section ? $by_section->slug : ''); ?>">
            <header class="by-article-hero">
                <div class="by-article-cover"><img src="<?php echo esc_url(by_image_url($by_id)); ?>" alt="<?php echo esc_attr(get_post_meta((int) get_post_thumbnail_id($by_id), "_wp_attachment_image_alt", true) ?: wp_strip_all_tags(get_the_title())); ?>" width="960" height="600" fetchpriority="high"></div>
                <div class="by-article-intro"><?php if ($by_section) : ?><a class="by-kicker" href="<?php echo esc_url(get_term_link($by_section)); ?>"><?php echo esc_html($by_section->name); ?></a><?php endif; ?><h1><?php the_title(); ?></h1><?php if (has_excerpt()) : ?><p><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p><?php endif; ?><?php if (by_downloads($by_id)) : ?><a class="by-btn by-btn-primary" href="#dl">查看下载地址 <?php echo by_icon('arrow'); ?></a><?php endif; ?></div>
            </header>
            <div class="by-article-layout">
                <div class="by-article-body"><h2 class="by-section-title">资源介绍</h2><div class="by-content"><?php the_content(); wp_link_pages(array('before' => '<nav class="by-pagination" aria-label="文章分页">', 'after' => '</nav>')); ?></div></div>
                <?php if (by_is_resource($by_id)) { by_render_downloads($by_id); } ?>
            </div>
        </article>
        <?php if ($by_section && by_is_resource($by_id)) :
            // Keep adjacent links public and inside this resource's displayed section.
            $by_neighbor_where = static function ($where) use ($by_section) {
                global $wpdb;
                return $where . $wpdb->prepare(" AND p.post_status = %s AND p.post_password = '' AND tt.term_id = %d AND (p.post_type = %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS by_neighbor_meta WHERE by_neighbor_meta.post_id = p.ID AND by_neighbor_meta.meta_key = %s AND by_neighbor_meta.meta_value = %s))", 'publish', (int) $by_section->term_id, 'zy_resource', '_zy_kc_resource', '1');
            };
            add_filter('get_previous_post_where', $by_neighbor_where);
            add_filter('get_next_post_where', $by_neighbor_where);
            $by_older_resource = get_adjacent_post(true, '', true, 'zy_section');
            $by_newer_resource = get_adjacent_post(true, '', false, 'zy_section');
            remove_filter('get_previous_post_where', $by_neighbor_where);
            remove_filter('get_next_post_where', $by_neighbor_where);
            $by_resource_neighbors = array('上一篇' => $by_older_resource, '下一篇' => $by_newer_resource);
            foreach ($by_resource_neighbors as $by_neighbor_label => $by_neighbor_post) {
                if (!$by_neighbor_post instanceof WP_Post || $by_neighbor_post->post_status !== 'publish' || $by_neighbor_post->post_password !== '' || !by_is_resource($by_neighbor_post->ID)) {
                    unset($by_resource_neighbors[$by_neighbor_label]);
                }
            }
            if ($by_resource_neighbors) : ?>
                <nav class="by-related by-resource-neighbors" aria-label="同分类前后资源">
                    <div class="by-section-head"><h2 class="by-section-title">继续浏览</h2><a class="by-text-link" href="<?php echo esc_url(get_term_link($by_section)); ?>">全部<?php echo esc_html($by_section->name); ?> <?php echo by_icon('arrow'); ?></a></div>
                    <div style="display:flex;flex-wrap:wrap;gap:12px">
                        <?php foreach ($by_resource_neighbors as $by_neighbor_label => $by_neighbor_post) : ?>
                            <a class="by-btn" style="flex:1 1 260px;min-width:0;white-space:normal;overflow-wrap:anywhere;justify-content:flex-start;text-align:left" href="<?php echo esc_url(get_permalink($by_neighbor_post)); ?>"><?php echo esc_html($by_neighbor_label . '：' . get_the_title($by_neighbor_post)); ?></a>
                        <?php endforeach; ?>
                    </div>
                </nav>
            <?php endif;
        endif; ?>
        <section id="comments" class="by-board by-article-notes" aria-labelledby="by-comments-heading">
            <h2 class="by-section-title" id="by-comments-heading">留言</h2>
            <?php by_discuss_thread($by_id, '写下你对这条资源的情况', '谈谈这条资源', '还没有留言', '关于这条的第一句，可以从这里开始。'); ?>
        </section>
        <?php if ($by_section) : $by_related = new WP_Query(array('post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 3, 'post__not_in' => array($by_id), 'tax_query' => array(array('taxonomy' => 'zy_section', 'field' => 'term_id', 'terms' => $by_section->term_id)), 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'by_resources_only' => true)); if ($by_related->have_posts()) : ?>
            <section class="by-related"><div class="by-section-head"><h2 class="by-section-title">同类资源</h2><a href="<?php echo esc_url(get_term_link($by_section)); ?>">浏览分类 <?php echo by_icon('arrow'); ?></a></div><div class="by-grid"><?php while ($by_related->have_posts()) : $by_related->the_post(); by_render_card(get_the_ID()); endwhile; ?></div></section>
        <?php endif; wp_reset_postdata(); endif; ?>
    <?php endif; ?>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>

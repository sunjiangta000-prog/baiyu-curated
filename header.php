<?php defined('ABSPATH') || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('by-site'); ?>>
<?php wp_body_open(); ?>
<a class="by-skip-link screen-reader-text" href="#by-main">跳到主要内容</a>
<header class="by-header">
    <div class="by-wrap by-header-inner">
        <a class="by-brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home"><?php echo esc_html(by_option('brand', '白屿')); ?><span>RESOURCE LIBRARY</span></a>
        <nav class="by-nav" id="by-navigation" aria-label="主导航">
            <span class="by-nav-marker" aria-hidden="true"></span>
            <a href="<?php echo esc_url(home_url('/')); ?>" <?php if (is_front_page()) { echo 'aria-current="page"'; } ?>>首页</a>
            <?php foreach (by_sections() as $by_term) : $by_current = is_tax('zy_section', $by_term->slug) || (is_singular() && ($by_single_section = by_section(get_queried_object_id())) && $by_single_section->term_id === $by_term->term_id); ?>
                <a href="<?php echo esc_url(get_term_link($by_term)); ?>" <?php if ($by_current) { echo 'aria-current="page"'; } ?>><?php echo esc_html($by_term->name); ?></a>
                <?php /* grokbot 2026-11-20: 剧集分类入口（category 20，挂在影视后面） */
                if ($by_term->slug === 'films' && ($by_series_cat = get_term(20, 'category')) && $by_series_cat && !is_wp_error($by_series_cat)) : ?>
                <a href="<?php echo esc_url(get_category_link($by_series_cat)); ?>" <?php if (is_category($by_series_cat->term_id)) { echo 'aria-current="page"'; } ?>><?php echo esc_html($by_series_cat->name); ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="by-header-actions">
            <button class="by-btn by-header-search-toggle" type="button" aria-label="展开搜索" aria-controls="by-header-search" aria-expanded="false" hidden><?php echo by_icon('search'); ?><span>搜索</span></button>
            <button class="by-btn by-btn-icon by-nav-toggle" type="button" aria-controls="by-navigation" aria-expanded="false" aria-label="展开导航" hidden><?php echo by_icon('menu'); ?></button>
        </div>
        <div class="by-header-search" id="by-header-search">
            <div class="by-header-search-heading"><span>发现值得收藏的资源</span><button class="by-btn by-btn-icon by-header-search-close" type="button" aria-label="收起搜索" hidden><?php echo by_icon('close'); ?></button></div>
            <?php by_search_form(); ?>
            <p>输入资源名称，搜索全部四个分类。</p>
        </div>
    </div>
</header>

<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="by-main" class="by-wrap"><div class="by-empty"><p class="by-kicker">404</p><h1>这个页面暂时找不到了</h1><p>可以搜索资源名称，或回首页继续浏览。</p><?php by_search_form(); ?><a class="by-btn by-btn-secondary" href="<?php echo esc_url(home_url('/')); ?>">回到首页</a></div></main>
<?php get_footer(); ?>

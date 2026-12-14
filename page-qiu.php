<?php defined('ABSPATH') || exit; get_header();
$by_linked = by_board_linked_resource();
?>
<main id="by-main" class="by-wrap by-board">
    <nav class="by-breadcrumb" aria-label="当前位置"><a href="<?php echo esc_url(home_url('/')); ?>">首页</a><span aria-hidden="true">/</span><span><?php echo esc_html(by_board_label()); ?></span></nav>
    <header class="by-board-head">
        <h1><?php echo esc_html(by_board_label()); ?></h1>
        <?php if ($by_linked) : ?><p class="by-board-context">《<?php echo esc_html(get_the_title($by_linked)); ?>》已经有页面，请到 <a href="<?php echo esc_url(get_permalink($by_linked) . '#comments'); ?>">这条下面</a> 留言。</p><?php endif; ?>
    </header>
    <?php by_discuss_thread(by_board_id(), '', '', '还没有留言', ''); ?>
</main>
<?php get_footer();

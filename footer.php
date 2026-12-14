<?php defined('ABSPATH') || exit; ?>
<footer class="by-footer"><div class="by-wrap by-footer-inner">
    <div><a class="by-brand" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(by_option('brand', '白屿')); ?></a><p>好资源，让生活更丰富。</p></div>
    <nav aria-label="页脚"><?php foreach (by_sections() as $by_term) : ?><a href="<?php echo esc_url(get_term_link($by_term)); ?>"><?php echo esc_html($by_term->name); ?></a><?php endforeach; ?><a href="<?php echo esc_url(by_board_url()); ?>" <?php if (by_board_is()) { echo 'aria-current="page"'; } ?>><?php echo esc_html(by_board_label()); ?></a></nav>
</div><p class="by-wrap by-disclaimer"><?php echo by_disclaimer_html(); ?></p></footer>
<dialog id="by-preview" class="by-preview" aria-labelledby="by-preview-heading">
    <div class="by-preview-shell">
        <div class="by-preview-header"><h2 id="by-preview-heading">快速预览</h2><button class="by-btn by-btn-icon" type="button" data-preview-close aria-label="关闭预览"><?php echo by_icon('close'); ?></button></div>
        <div id="by-preview-content" aria-live="polite"></div>
    </div>
</dialog>
<div id="by-status" class="by-status" role="status" aria-live="polite" aria-atomic="true"></div>
<?php wp_footer(); ?>
</body></html>

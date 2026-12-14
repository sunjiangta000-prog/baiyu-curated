<?php defined('ABSPATH') || exit; get_header();
$by_term = is_tax('zy_section') ? get_queried_object() : null;
$by_title = is_search() ? '搜索资源' : ($by_term instanceof WP_Term ? $by_term->name : ((is_category() || is_tag()) ? single_term_title('', false) : '全部资源')); // grokbot ui-fix 2026-11-30: category/tag name
$by_scope = $by_term instanceof WP_Term ? $by_term->slug : sanitize_title((string) get_query_var('zy_section'));
$by_is_category = !is_search() && $by_term instanceof WP_Term && (int) $by_term->parent === 0 && (bool) by_category_pin_key($by_term->slug);
$by_featured_only = $by_is_category && by_category_featured_only();
$by_order = $by_is_category ? by_category_current_order() : by_current_order();
?>
<main id="by-main" class="by-wrap">
    <nav class="by-breadcrumb" aria-label="当前位置"><a href="<?php echo esc_url(home_url('/')); ?>">首页</a><span aria-hidden="true">/</span><span><?php echo esc_html($by_title); ?></span></nav>
    <section class="by-archive-head"><div><p class="by-kicker">RESOURCE LIBRARY</p><h1><?php echo esc_html($by_title); ?></h1><p><?php echo is_search() ? esc_html('搜索关键词：“' . get_search_query(false) . '”') : '按名称搜索，找到想看的内容。'; ?></p></div><?php by_search_form($by_scope); ?></section>
    <?php $by_recommendation_count = $by_is_category ? by_render_category_recommendations($by_term) : 0; ?>
    <section id="by-resource-list" aria-labelledby="by-resource-list-heading">
    <div class="by-section-head by-resource-list-head">
        <div class="by-resource-list-label"><h2 class="by-archive-list-title" id="by-resource-list-heading"><?php echo is_search() ? '搜索结果' : ($by_featured_only ? '分类精选' : '全部资源'); ?></h2><p class="by-resource-list-count"><?php echo esc_html(sprintf('共 %s 篇', number_format_i18n((int) $wp_query->found_posts))); ?></p></div>
        <?php if ($by_is_category) : ?><nav class="by-resource-tabs" aria-label="资源筛选"><a href="<?php echo esc_url(add_query_arg('by_sort', $by_order, get_term_link($by_term)) . '#by-resource-list'); ?>"<?php echo !$by_featured_only ? ' aria-current="page"' : ''; ?>>全部</a><a href="<?php echo esc_url(add_query_arg(array('by_curated' => '1', 'by_sort' => $by_order), get_term_link($by_term)) . '#by-resource-list'); ?>"<?php echo $by_featured_only ? ' aria-current="page"' : ''; ?>>仅看精选 <span><?php echo esc_html(number_format_i18n($by_recommendation_count)); ?></span></a></nav><?php endif; ?>
        <form class="by-filter-form" method="get" action="<?php echo esc_url($by_is_category ? get_term_link($by_term) : (is_search() ? home_url('/') : get_post_type_archive_link('zy_resource'))); ?>#by-resource-list">
            <?php if (is_search()) : ?><input type="hidden" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>"><?php endif; ?>
            <?php if ($by_scope) : ?><input type="hidden" name="zy_section" value="<?php echo esc_attr($by_scope); ?>"><?php endif; ?>
            <?php if ($by_featured_only) : ?><input type="hidden" name="by_curated" value="1"><?php endif; ?>
            <label for="by-order">排序</label><select name="<?php echo $by_is_category ? 'by_sort' : 'by_order'; ?>" id="by-order"><option value="new" <?php selected($by_order, 'new'); ?>>最新发布</option><option value="updated" <?php selected($by_order, 'updated'); ?>>最近更新</option><?php if ($by_is_category) : ?><option value="pinned" <?php selected($by_order, 'pinned'); ?>>置顶优先</option><?php endif; ?></select><button class="by-btn by-btn-secondary" type="submit">应用</button>
        </form>
        <?php by_view_controls(); ?>
    </div>
    <?php if (have_posts()) : ?>
        <div class="by-grid<?php echo in_array($by_scope, array('films', 'ziliao'), true) ? ' by-poster-grid' : ''; ?>" data-resource-grid>
            <?php while (have_posts()) : the_post(); by_render_card(get_the_ID()); endwhile; ?>
        </div>
        <?php by_render_pagination(); ?>
    <?php else : ?><div class="by-empty"><h2><?php echo $by_featured_only ? '本分类暂未设置精选' : '暂时没有找到资源'; ?></h2><p><?php echo $by_featured_only ? '其他资源仍在全部列表中，可以继续浏览。' : '试试更短的关键词，或到其他分类看看。'; ?></p><a class="by-btn by-btn-secondary" href="<?php echo esc_url($by_is_category ? get_term_link($by_term) : get_post_type_archive_link('zy_resource')); ?>">浏览全部资源</a></div><?php endif; ?>
    </section>
</main>
<?php get_footer(); ?>

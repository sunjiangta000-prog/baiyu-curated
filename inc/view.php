<?php
/** Shared, escaped presentation helpers. */
defined('ABSPATH') || exit;

function by_icon($name, $class = '') {
    $paths = array(
        'search' => '<circle cx="10.7" cy="10.7" r="6.7"/><path d="m16 16 4.5 4.5"/>',
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'gamepad' => '<path d="M6 12h4m-2-2v4m7-1h.01M18 11h.01M6.5 5h11c2 0 3 2 3.5 5l1 7c.3 2-1.7 3-3 1l-2-3H7l-2 3c-1.3 2-3.3 1-3-1l1-7c.5-3 1.5-5 3.5-5Z"/>',
        'film' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 3v18M17 3v18M3 8h4M3 16h4M17 8h4M17 16h4M7 12h10"/>',
        'laptop' => '<rect x="5" y="4" width="14" height="12" rx="2"/><path d="m5 16-3 4h20l-3-4"/>',
        'folder' => '<path d="M3 9V6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v2M3 9h5l2 3h10a1 1 0 0 1 1 1.3L19 20H3l-1-9a2 2 0 0 1 1-2Z"/>',
        'chevron' => '<path d="m9 5 7 7-7 7"/>',
        'grid' => '<rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><rect x="15" y="15" width="6" height="6" rx="1"/>',
        'list' => '<path d="M8 5h13M8 12h13M8 19h13M3 5h.1M3 12h.1M3 19h.1"/>',
        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'cloud' => '<path d="M7 18a5 5 0 0 1-1-9.9A6.5 6.5 0 0 1 18.5 9 4.5 4.5 0 0 1 18 18Z"/>',
        'external' => '<path d="M14 3h7v7m0-7L10 14M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V4H4v12h4"/>',
    );
    if (!isset($paths[$name])) { $name = 'arrow'; }
    return '<svg class="by-icon ' . esc_attr($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

function by_section_icon($slug) {
    $icons = array('games' => 'gamepad', 'films' => 'film', 'software' => 'laptop', 'ziliao' => 'folder');
    return by_icon(isset($icons[$slug]) ? $icons[$slug] : 'folder');
}

function by_search_form($section = '', $compact = false) {
    $input_id = wp_unique_id('by-search-');
    $label = $section ? '搜索当前分类' : '搜索资源名称';
    ?>
    <form class="by-search<?php echo $compact ? ' by-search-compact' : ''; ?>" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
        <label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($label); ?></label>
        <?php echo by_icon('search'); ?>
        <input id="<?php echo esc_attr($input_id); ?>" type="search" name="s" placeholder="<?php echo esc_attr($label); ?>" value="<?php echo esc_attr(get_search_query(false)); ?>" maxlength="200">
        <?php if ($section) : ?><input type="hidden" name="zy_section" value="<?php echo esc_attr($section); ?>"><?php endif; ?>
        <button class="by-btn by-btn-primary" type="submit">搜索</button>
    </form>
    <?php
}

function by_view_controls() { ?>
    <div class="by-view-toggle" role="group" aria-label="资源显示方式">
        <button class="by-btn by-btn-icon" type="button" data-view="grid" aria-label="卡片视图" aria-pressed="true"><?php echo by_icon('grid'); ?></button>
        <button class="by-btn by-btn-icon" type="button" data-view="list" aria-label="列表视图" aria-pressed="false"><?php echo by_icon('list'); ?></button>
    </div>
<?php }

function by_render_card($post_id) {
    $data = by_card_data((int) $post_id);
    if (!$data) { return; }
    $section = $data['section'];
    ?>
    <article class="by-card">
        <a class="by-card-cover" href="<?php echo esc_url($data['url']); ?>" tabindex="-1" aria-hidden="true">
            <img src="<?php echo esc_url($data["image"]); ?>" alt="<?php echo esc_attr($data["title"]); ?>" width="640" height="400" loading="lazy" decoding="async">
        </a>
        <div class="by-card-content">
            <?php if (function_exists('by_is_category_pinned_card') && by_is_category_pinned_card($post_id)) : ?><span class="by-category-pin">精选</span><?php endif; ?>
            <?php if (function_exists('by_is_category_list_pinned_card') && by_is_category_list_pinned_card($post_id)) : ?><span class="by-category-pin by-list-pin">置顶</span><?php endif; ?>
            <h3 class="by-card-title"><a href="<?php echo esc_url($data['url']); ?>" title="<?php echo esc_attr($data['title']); ?>"><?php echo esc_html($data['title']); ?></a></h3>
            <div class="by-card-meta">
                <?php if ($section) : ?><span><?php echo esc_html($section['name']); ?></span><span aria-hidden="true">·</span><?php endif; ?>
                <span><?php echo esc_html($data['provider']); ?></span>
            </div>
            <div class="by-card-actions">
                <button type="button" class="by-btn by-btn-ghost by-preview-trigger" data-preview-id="<?php echo esc_attr((string) $data['id']); ?>" data-url="<?php echo esc_url($data['url']); ?>" aria-label="<?php echo esc_attr('快速预览：' . $data['title']); ?>">快速预览</button>
                <a class="by-card-link" href="<?php echo esc_url($data['url']); ?>">查看资源 <?php echo by_icon('arrow'); ?></a>
            </div>
        </div>
    </article>
    <?php
}

function by_render_downloads($post_id) {
    $rows = by_downloads((int) $post_id);
    ?>
    <aside class="by-download-panel" id="dl" aria-labelledby="by-download-title">
        <h2 class="by-section-title" id="by-download-title">下载地址</h2>
        <?php if (!$rows) : ?>
            <p class="by-empty">暂未添加下载地址。</p>
        <?php else : ?>
            <div class="by-download-list">
            <?php foreach ($rows as $i => $row) : ?>
                <div class="by-download-row" data-by-download-url="<?php echo esc_attr($row['url']); ?>">
                    <div class="by-download-head">
                        <span class="by-provider"><?php echo by_icon('cloud'); ?><span><?php echo esc_html(($row['source'] === '资源链接' && $row['name'] !== '') ? $row['name'] : ($row['source'] ?: ($row['name'] ?: '资源链接'))); ?></span></span>
                        <a class="by-btn <?php echo $i === 0 ? 'by-btn-primary' : 'by-btn-secondary'; ?>" href="<?php echo esc_url($row['url'], array('http', 'https', 'magnet', 'ed2k', 'thunder')); ?>" target="_blank" rel="noopener noreferrer nofollow">打开链接 <?php echo by_icon('external'); ?><span class="screen-reader-text">（新窗口）</span></a>
                    </div>
                    <?php foreach (array('code' => '提取码', 'pass' => '解压密码') as $key => $label) : if (!empty($row[$key])) : ?>
                        <div class="by-code"><span><?php echo esc_html($label); ?>：<code><?php echo esc_html($row[$key]); ?></code></span><button class="by-btn by-btn-ghost by-copy" type="button" data-copy="<?php echo esc_attr($row[$key]); ?>" aria-label="<?php echo esc_attr('复制' . $label); ?>"><?php echo by_icon('copy'); ?>复制</button></div>
                    <?php endif; endforeach; ?>
                    <?php if (!empty($row['size'])) : ?><p class="by-download-size"><?php echo esc_html($row['size']); ?></p><?php endif; ?>
                    <?php if (function_exists('by_render_download_report')) { by_render_download_report((int) $post_id, $row); } ?>
                </div>
            <?php endforeach; ?>
            </div>
            <p class="by-download-hint">按需选择地址，提取码可直接复制。</p>
            <?php if (isset($_GET['by_report']) && $_GET['by_report'] === 'received') : ?><p class="by-download-hint" role="status">已收到反馈，管理员会核对下载地址。</p><?php endif; ?>
        <?php endif; ?>
        <p class="by-download-hint"><a href="<?php echo esc_url(get_permalink((int) $post_id) . '#comments'); ?>">在下面留言</a></p>
        <p class="by-disclaimer"><?php echo by_disclaimer_html(); ?></p>
    </aside>
    <?php
}

function by_render_pagination() {
    $links = paginate_links(array('type' => 'list', 'prev_text' => '上一页', 'next_text' => '下一页'));
    if ($links) { echo '<nav class="by-pagination" aria-label="资源分页">' . wp_kses_post($links) . '</nav>'; }
}

/** Compact text links keep new resources discoverable without loading extra cover images. */
function by_render_latest_resources() {
    $latest = by_latest_resources_query(12);
    if (!$latest->posts) { return; }
    ?>
    <section class="by-latest" aria-labelledby="by-latest-heading">
        <div class="by-section-head"><div><h2 class="by-section-title" id="by-latest-heading">最新上架</h2><p>按发布时间浏览，发现新加入的资源</p></div><a class="by-text-link" href="<?php echo esc_url(get_post_type_archive_link('zy_resource')); ?>">查看全部 <?php echo by_icon('arrow'); ?></a></div>
        <ul class="by-latest-list">
            <?php foreach ($latest->posts as $post) : if (!by_public_resource($post->ID)) { continue; } $section = by_section($post->ID); ?>
                <li class="by-latest-item">
                    <?php if ($section) : ?><a class="by-latest-category" href="<?php echo esc_url(get_term_link($section)); ?>"><?php echo esc_html($section->name); ?></a><?php else : ?><span class="by-latest-category">资源</span><?php endif; ?>
                    <a class="by-latest-title" href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html(get_the_title($post)); ?></a>
                    <time datetime="<?php echo esc_attr(get_the_date('c', $post)); ?>" title="<?php echo esc_attr(get_the_date('Y-m-d', $post)); ?>"><?php echo esc_html(get_the_date('m-d', $post)); ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}

/** Compact editorial tiles do not change the full resource cards or their actions. */
function by_render_category_curated_tile($post_id) {
    $data = by_card_data((int) $post_id);
    if (!$data) { return; }
    ?>
    <article class="by-curated-tile">
        <a class="by-curated-tile-link" href="<?php echo esc_url($data['url']); ?>" title="<?php echo esc_attr($data['title']); ?>">
            <span class="by-curated-thumb"><img src="<?php echo esc_url($data["image"]); ?>" alt="<?php echo esc_attr($data["title"]); ?>" width="320" height="180" loading="lazy" decoding="async"><span class="by-curated-badge" aria-hidden="true">精选</span></span>
            <h3 class="by-curated-title"><?php echo esc_html($data['title']); ?></h3>
        </a>
    </article>
    <?php
}

/** More small tiles, never a disclosure; the complete selection stays in the main list. */
function by_render_category_recommendations($section, $open = true) {
    $query = by_category_recommendations_query($section);
    if (!$query || !$query->posts) { return 0; }
    $posts = array_filter($query->posts, function ($post) { return by_public_resource($post->ID); });
    $count = count($posts);
    if (!$count) { return 0; }
    $all_selected_url = add_query_arg('by_curated', '1', get_term_link($section)) . '#by-resource-list';
    if (by_category_featured_only()) { return $count; }
    if ((int) get_query_var('paged') > 1) {
        echo '<p class="by-recommendations-back"><a class="by-text-link" href="' . esc_url($all_selected_url) . '">查看全部精选（' . esc_html(number_format_i18n($count)) . '） ' . by_icon('arrow') . '</a></p>';
        return $count;
    }
    ?>
    <section class="by-category-curated" id="by-category-recommendations" aria-labelledby="by-category-curated-heading">
        <div class="by-curated-head"><div><h2 class="by-section-title" id="by-category-curated-heading">分类精选 <span class="by-recommendations-count"><?php echo esc_html(number_format_i18n($count)); ?></span></h2><p>值得先看的好资源，也能在下方全部资源中找到</p></div><a class="by-text-link" href="<?php echo esc_url($all_selected_url); ?>">查看全部精选（<?php echo esc_html(number_format_i18n($count)); ?>） <?php echo by_icon('arrow'); ?></a></div>
        <div class="by-grid by-curated-grid<?php echo in_array($section->slug, array('films', 'ziliao'), true) ? ' by-poster-grid' : ''; ?>">
            <?php foreach (array_slice(array_values($posts), 0, 12) as $post) { by_render_category_curated_tile($post->ID); } ?>
        </div>
    </section>
    <?php
    return $count;
}

<?php
/** Deliberate homepage curation and theme settings. @package BaiyuCurated */
if (!defined('ABSPATH')) { exit; }

function by_add_featured_metabox() {
    foreach (array('post', 'zy_resource') as $post_type) {
        add_meta_box('by-featured', '白屿 · 首页精选', 'by_featured_metabox', $post_type, 'side', 'high');
    }
}
add_action('add_meta_boxes', 'by_add_featured_metabox');

function by_featured_metabox($post) {
    wp_nonce_field('by_featured_' . $post->ID, 'by_featured_nonce');
    if (!by_is_resource($post->ID)) {
        echo '<p>此文章尚未标记为资源，不会出现在资源列表或首页精选中。采集器识别的资源文章、以及“资源”栏目中的内容可加入精选。</p>';
        return;
    }
    echo '<p><label><input type="checkbox" name="by_featured" value="1" ' . checked('1', (string) get_post_meta($post->ID, '_by_featured', true), false) . '> 加入首页精选</label></p>';
    echo '<p><label for="by-featured-order">排序号（小数值优先）</label><br><input id="by-featured-order" type="number" name="by_featured_order" value="' . esc_attr((string) (int) get_post_meta($post->ID, '_by_featured_order', true)) . '" min="0" max="99999" step="1"></p>';
    echo '<p class="description">只有已发布、无文章密码的资源会在首页展示。新资源默认不加入。</p>';
}

function by_order_number($value) { return max(0, min(99999, (int) $value)); }

function by_save_featured_metabox($post_id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) { return; }
    if (!isset($_POST['by_featured_nonce']) || !is_string($_POST['by_featured_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['by_featured_nonce'])), 'by_featured_' . $post_id)) { return; }
    if (!current_user_can('edit_post', $post_id) || !by_is_resource($post_id)) { return; }
    if (isset($_POST['by_featured']) && is_scalar($_POST['by_featured']) && (string) $_POST['by_featured'] === '1') {
        update_post_meta($post_id, '_by_featured', '1');
        $order = isset($_POST['by_featured_order']) && is_scalar($_POST['by_featured_order']) ? by_order_number(wp_unslash($_POST['by_featured_order'])) : 0;
        update_post_meta($post_id, '_by_featured_order', $order);
    } else {
        delete_post_meta($post_id, '_by_featured');
    }
}
add_action('save_post', 'by_save_featured_metabox');

function by_featured_columns($columns) {
    $columns['by_featured'] = '首页精选';
    return $columns;
}
add_filter('manage_post_posts_columns', 'by_featured_columns');
add_filter('manage_zy_resource_posts_columns', 'by_featured_columns');

function by_featured_column($column, $post_id) {
    if ($column !== 'by_featured') { return; }
    if ((string) get_post_meta($post_id, '_by_featured', true) === '1' && by_is_resource($post_id)) {
        echo '已选 · ' . esc_html((string) (int) get_post_meta($post_id, '_by_featured_order', true));
        if (!by_public_resource($post_id)) { echo '<br><span class="description">尚未公开展示</span>'; }
    } else { echo '—'; }
}
add_action('manage_post_posts_custom_column', 'by_featured_column', 10, 2);
add_action('manage_zy_resource_posts_custom_column', 'by_featured_column', 10, 2);

function by_bulk_featured_actions($actions) {
    $actions['by_featured_add'] = '加入首页精选';
    $actions['by_featured_remove'] = '移出首页精选';
    return $actions;
}
add_filter('bulk_actions-edit-post', 'by_bulk_featured_actions');
add_filter('bulk_actions-edit-zy_resource', 'by_bulk_featured_actions');

function by_handle_bulk_featured($redirect, $action, $post_ids) {
    if (!in_array($action, array('by_featured_add', 'by_featured_remove'), true)) { return $redirect; }
    $nonce = isset($_REQUEST['_wpnonce']) && is_string($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'bulk-posts')) { return $redirect; }
    $changed = 0;
    foreach (array_unique(array_map('absint', (array) $post_ids)) as $post_id) {
        if (!$post_id || !current_user_can('edit_post', $post_id) || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || !by_is_resource($post_id)) { continue; }
        if ($action === 'by_featured_add') {
            update_post_meta($post_id, '_by_featured', '1');
            if (!metadata_exists('post', $post_id, '_by_featured_order')) { update_post_meta($post_id, '_by_featured_order', 0); }
        } else { delete_post_meta($post_id, '_by_featured'); }
        $changed++;
    }
    return add_query_arg('by_featured_changed', $changed, $redirect);
}
add_filter('handle_bulk_actions-edit-post', 'by_handle_bulk_featured', 10, 3);
add_filter('handle_bulk_actions-edit-zy_resource', 'by_handle_bulk_featured', 10, 3);

function by_featured_notice() {
    if (!isset($_GET['by_featured_changed']) || !is_scalar($_GET['by_featured_changed']) || !current_user_can('edit_posts')) { return; }
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(sprintf('已处理 %d 项资源的精选设置。未识别为资源的文章已跳过。', absint($_GET['by_featured_changed']))) . '</p></div>';
}
add_action('admin_notices', 'by_featured_notice');

function by_admin_menu() {
    add_menu_page('首页精选', '首页精选', 'edit_others_posts', 'by-featured', 'by_featured_admin_page', 'dashicons-star-filled', 6);
}
add_action('admin_menu', 'by_admin_menu');

function by_featured_admin_page() {
    if (!current_user_can('edit_others_posts')) { return; }
    $page = isset($_GET['paged']) && is_scalar($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
    $selected = new WP_Query(array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
        'posts_per_page' => 100, 'paged' => $page, 'by_resources_only' => true, 'by_featured_order' => true,
        'meta_query' => array(array('key' => '_by_featured', 'value' => '1', 'compare' => '=')),
    ));
    echo '<div class="wrap"><h1>首页精选</h1>';
    echo '<p>首页只展示手动选中的公开资源，最多 ' . esc_html((string) by_featured_limit(by_option('featured_count', 8))) . ' 项。排序号较小的在前，相同排序号按发布日期由新到旧排列。</p>';
    echo '<p><a class="button" href="' . esc_url(admin_url('edit.php')) . '">搜索文章并批量加入</a> <a class="button" href="' . esc_url(admin_url('edit.php?post_type=zy_resource')) . '">搜索资源并批量加入</a> <a class="button" href="' . esc_url(admin_url('customize.php')) . '">品牌与首页设置</a></p>';
    if (!$selected->posts) {
        echo '<div class="notice notice-info inline"><p>还没有精选资源。到文章或资源列表中搜索，勾选目标内容，再选择“加入首页精选”。</p></div></div>';
        return;
    }
    echo '<form id="by-featured-form" action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
    wp_nonce_field('by_save_featured', 'by_featured_page_nonce');
    echo '<input type="hidden" name="action" value="by_save_featured"><input type="hidden" name="paged" value="' . esc_attr((string) $page) . '">';
    echo '<table class="widefat striped"><thead><tr><th scope="col">移出</th><th scope="col">标题</th><th scope="col">展示状态</th><th scope="col">排序号</th></tr></thead><tbody>';
    foreach ($selected->posts as $post) {
        if (!current_user_can('edit_post', $post->ID)) { continue; }
        $id = (int) $post->ID;
        echo '<tr><td><input type="checkbox" name="by_remove[]" value="' . esc_attr((string) $id) . '" aria-label="' . esc_attr('移出 ' . get_the_title($post)) . '"></td>';
        echo '<td><a href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html(get_the_title($post) ?: '（无标题）') . '</a></td>';
        echo '<td>' . esc_html(by_public_resource($id) ? '可公开展示' : '草稿、私密或密码保护：不公开展示') . '</td>';
        echo '<td><input type="number" min="0" max="99999" step="1" name="by_orders[' . esc_attr((string) $id) . ']" value="' . esc_attr((string) (int) get_post_meta($id, '_by_featured_order', true)) . '" aria-label="' . esc_attr(get_the_title($post) . ' 排序号') . '"></td></tr>';
    }
    echo '</tbody></table><p><button type="submit" class="button button-primary">保存排序与移出操作</button> <span id="by-featured-status" role="status" aria-live="polite"></span></p></form>';
    if ($selected->max_num_pages > 1) {
        $links = paginate_links(array('base' => add_query_arg('paged', '%#%', admin_url('admin.php?page=by-featured')), 'format' => '', 'current' => $page, 'total' => (int) $selected->max_num_pages));
        echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post($links) . '</div></div>';
    }
    echo '</div>';
}

function by_save_featured_page() {
    if (!current_user_can('edit_others_posts')) { wp_die('无权管理首页精选。', '', array('response' => 403)); }
    check_admin_referer('by_save_featured', 'by_featured_page_nonce');
    $orders = isset($_POST['by_orders']) && is_array($_POST['by_orders']) ? wp_unslash($_POST['by_orders']) : array();
    $remove = isset($_POST['by_remove']) && is_array($_POST['by_remove']) ? array_map('absint', $_POST['by_remove']) : array();
    $changed = 0;
    foreach ($orders as $raw_id => $value) {
        $id = absint($raw_id);
        if (!is_scalar($value) || !current_user_can('edit_post', $id) || !by_is_resource($id) || wp_is_post_revision($id) || wp_is_post_autosave($id) || (string) get_post_meta($id, '_by_featured', true) !== '1') { continue; }
        if (in_array($id, $remove, true)) { delete_post_meta($id, '_by_featured'); }
        else { update_post_meta($id, '_by_featured_order', by_order_number($value)); }
        $changed++;
    }
    $page = isset($_POST['paged']) && is_scalar($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
    wp_safe_redirect(add_query_arg(array('page' => 'by-featured', 'by_featured_changed' => $changed, 'paged' => $page), admin_url('admin.php')));
    exit;
}
add_action('admin_post_by_save_featured', 'by_save_featured_page');

function by_admin_assets($hook) {
    if ($hook === 'toplevel_page_by-featured') { wp_enqueue_script('by-admin', get_theme_file_uri('/assets/js/admin.js'), array(), BY_VERSION, true); }
}
add_action('admin_enqueue_scripts', 'by_admin_assets');

function by_customize_register($customizer) {
    $customizer->add_section('by_home', array('title' => '白屿 · 品牌与首页', 'priority' => 30));
    $fields = array(
        'brand' => array('品牌名称', '白屿', 'text', 'sanitize_text_field'),
        'hero_heading' => array('首页标题', '发现值得收藏的好资源', 'text', 'sanitize_text_field'),
        'hero_subtitle' => array('首页副标题', '游戏、影视、软件与短剧，一站查找。', 'textarea', 'sanitize_textarea_field'),
        'seo_description' => array('首页搜索描述（留空则用品牌、站点副标题和首页副标题生成）', '', 'textarea', 'sanitize_textarea_field'),
        'featured_count' => array('首页精选数量（4–24）', 8, 'number', 'by_featured_limit'),
        'show_section_counts' => array('分类入口显示资源数量', true, 'checkbox', 'rest_sanitize_boolean'),
    );
    foreach ($fields as $name => $field) {
        $customizer->add_setting('by_' . $name, array('default' => $field[1], 'sanitize_callback' => $field[3], 'transport' => 'refresh'));
        $args = array('label' => $field[0], 'section' => 'by_home', 'type' => $field[2]);
        if ($name === 'featured_count') { $args['input_attrs'] = array('min' => 4, 'max' => 24, 'step' => 1); }
        $customizer->add_control('by_' . $name, $args);
    }
    $customizer->add_setting('by_hero_image', array('default' => get_theme_file_uri('/assets/images/hero.png'), 'sanitize_callback' => 'esc_url_raw', 'transport' => 'refresh'));
    $customizer->add_control(new WP_Customize_Image_Control($customizer, 'by_hero_image', array('label' => '首页主视觉', 'section' => 'by_home')));
}
add_action('customize_register', 'by_customize_register');

<?php
/** Per-section editorial selections and independent optional list pins. */
defined('ABSPATH') || exit;

/** A separate numeric meta row per root keeps one category's order independent. */
function by_category_pin_key($slug) {
    return is_string($slug) && array_key_exists($slug, by_section_defaults()) ? '_by_category_pin_' . $slug : '';
}

/** Legacy editorial pin keys remain the source of truth for category selections. */
function by_category_list_pin_key($slug) {
    return by_category_pin_key($slug) ? '_by_category_list_pin_' . $slug : '';
}

/** Null is invalid; 0 is a valid order. Never clamp malformed submitted values. */
function by_category_pin_valid_order($value) {
    return (is_string($value) || is_int($value)) && preg_match('/\A[0-9]{1,5}\z/', (string) $value) ? (int) $value : null;
}

/** @return WP_Term[] Assigned resource roots, including legacy descendant terms. */
function by_category_pin_sections($post_id) {
    if (!by_is_resource($post_id)) { return array(); }
    $terms = wp_get_post_terms((int) $post_id, 'zy_section');
    if (is_wp_error($terms)) { return array(); }
    $assigned = array();
    foreach ($terms as $term) {
        $root = by_root_section($term);
        if ($root) { $assigned[$root->slug] = $root; }
    }
    return $assigned;
}

/** Null means unpinned; zero is a valid first-priority order. */
function by_category_pin_order($post_id, $slug) {
    $key = by_category_pin_key($slug);
    if (!$key) { return null; }
    $value = get_post_meta((int) $post_id, $key, true);
    return by_category_pin_valid_order($value);
}

function by_category_list_pin_order($post_id, $slug) {
    $key = by_category_list_pin_key($slug);
    return $key ? by_category_pin_valid_order(get_post_meta((int) $post_id, $key, true)) : null;
}

function by_add_category_pin_metabox() {
    foreach (array('post', 'zy_resource') as $type) {
        add_meta_box('by-category-pins', '白屿 · 分类精选与列表置顶', 'by_category_pin_metabox', $type, 'side', 'high');
    }
}
add_action('add_meta_boxes', 'by_add_category_pin_metabox');

function by_category_pin_metabox($post) {
    if (!by_is_resource($post->ID)) {
        echo '<p>仅资源文章可设置分类精选与列表置顶。采集器识别的资源文章及“资源”栏目中的内容可设置。</p>';
        return;
    }
    wp_nonce_field('by_category_pins_' . $post->ID, 'by_category_pins_nonce');
    $assigned = by_category_pin_sections($post->ID);
    echo '<p class="description">精选在分类顶部额外展示，文章仍保留在全部资源中；列表置顶只在选择“置顶优先”排序时生效。两者独立设置，数值越小越靠前，0 最优先。</p>';
    foreach (by_sections() as $section) {
        $slug = $section->slug;
        $order = isset($assigned[$slug]) ? by_category_pin_order($post->ID, $slug) : null;
        $prefix = 'by_category_pins[' . $slug . ']';
        $list_order = isset($assigned[$slug]) ? by_category_list_pin_order($post->ID, $slug) : null;
        $list_prefix = 'by_category_list_pins[' . $slug . ']';
        echo '<fieldset style="margin:12px 0;padding:8px 0;border-top:1px solid #dcdcde">';
        echo '<strong>' . esc_html($section->name) . '</strong><p style="margin:8px 0 0"><label><input type="checkbox" name="' . esc_attr($prefix . '[enabled]') . '" value="1" ' . checked($order !== null, true, false) . '> 分类精选</label></p>';
        echo '<p style="margin:8px 0 0"><label for="by-pin-order-' . esc_attr($slug) . '">精选排序 </label><input style="width:90px" id="by-pin-order-' . esc_attr($slug) . '" type="number" min="0" max="99999" step="1" required name="' . esc_attr($prefix . '[order]') . '" value="' . esc_attr((string) ($order === null ? 0 : $order)) . '"></p>';
        echo '<p style="margin:12px 0 0"><label><input type="checkbox" name="' . esc_attr($list_prefix . '[enabled]') . '" value="1" ' . checked($list_order !== null, true, false) . '> 列表置顶（独立）</label></p>';
        echo '<p style="margin:8px 0 0"><label for="by-list-pin-order-' . esc_attr($slug) . '">置顶排序 </label><input style="width:90px" id="by-list-pin-order-' . esc_attr($slug) . '" type="number" min="0" max="99999" step="1" required name="' . esc_attr($list_prefix . '[order]') . '" value="' . esc_attr((string) ($list_order === null ? 0 : $list_order)) . '"></p>';
        if (!isset($assigned[$slug])) { echo '<p class="description" style="margin:6px 0 0">需同时在“资源分类”中选中此分类后保存。</p>'; }
        echo '</fieldset>';
    }
    echo '<p class="description">现有分类推荐及顺序会作为分类精选继续保留；不会自动变成列表置顶，不改发布时间、网址或首页精选。草稿、私密或密码保护资源不会公开显示。</p>';
}

function by_save_category_pin_metabox($post_id) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) { return; }
    $nonce = isset($_POST['by_category_pins_nonce']) && is_string($_POST['by_category_pins_nonce']) ? sanitize_text_field(wp_unslash($_POST['by_category_pins_nonce'])) : '';
    if (!$nonce || !wp_verify_nonce($nonce, 'by_category_pins_' . $post_id) || !current_user_can('edit_post', $post_id) || !by_is_resource($post_id)) { return; }
    $assigned = by_category_pin_sections($post_id);
    $values = isset($_POST['by_category_pins']) && is_array($_POST['by_category_pins']) ? wp_unslash($_POST['by_category_pins']) : array();
    $list_values = isset($_POST['by_category_list_pins']) && is_array($_POST['by_category_list_pins']) ? wp_unslash($_POST['by_category_list_pins']) : null;
    foreach (array_keys(by_section_defaults()) as $slug) {
        $row = isset($values[$slug]) && is_array($values[$slug]) ? $values[$slug] : array();
        $enabled = isset($row['enabled']) && is_scalar($row['enabled']) && (string) $row['enabled'] === '1';
        if (isset($assigned[$slug]) && $enabled) {
            $order = isset($row['order']) ? by_category_pin_valid_order($row['order']) : 0;
            if ($order !== null) { update_post_meta($post_id, by_category_pin_key($slug), $order); }
        } else {
            delete_post_meta($post_id, by_category_pin_key($slug));
        }
        // An older editor can still submit the legacy box without clearing new settings.
        if ($list_values === null) { continue; }
        $row = isset($list_values[$slug]) && is_array($list_values[$slug]) ? $list_values[$slug] : array();
        $enabled = isset($row['enabled']) && is_scalar($row['enabled']) && (string) $row['enabled'] === '1';
        if (isset($assigned[$slug]) && $enabled) {
            $order = isset($row['order']) ? by_category_pin_valid_order($row['order']) : 0;
            if ($order !== null) { update_post_meta($post_id, by_category_list_pin_key($slug), $order); }
        } else {
            delete_post_meta($post_id, by_category_list_pin_key($slug));
        }
    }
}
add_action('save_post', 'by_save_category_pin_metabox', 30);

function by_category_pin_columns($columns) {
    $columns['by_category_pins'] = '分类精选';
    return $columns;
}
add_filter('manage_post_posts_columns', 'by_category_pin_columns');
add_filter('manage_zy_resource_posts_columns', 'by_category_pin_columns');

function by_category_pin_column($column, $post_id) {
    if ($column !== 'by_category_pins') { return; }
    $labels = array();
    foreach (by_category_pin_sections($post_id) as $slug => $section) {
        $order = by_category_pin_order($post_id, $slug);
        if ($order !== null) { $labels[] = $section->name . ' · ' . $order; }
    }
    if (!$labels) { echo '—'; return; }
    echo implode('<br>', array_map('esc_html', $labels));
    if (!by_public_resource($post_id)) { echo '<br><span class="description">尚未公开展示</span>'; }
    echo '<br><a href="' . esc_url(get_edit_post_link($post_id)) . '#by-category-pins">调整精选与排序</a>';
}
add_action('manage_post_posts_custom_column', 'by_category_pin_column', 10, 2);
add_action('manage_zy_resource_posts_custom_column', 'by_category_pin_column', 10, 2);

function by_category_pin_bulk_actions($actions) {
    foreach (by_sections() as $section) {
        $actions['by_curated_add_' . $section->slug] = '精选到' . $section->name;
        $actions['by_curated_remove_' . $section->slug] = '取消' . $section->name . '精选';
    }
    return $actions;
}
add_filter('bulk_actions-edit-post', 'by_category_pin_bulk_actions');
add_filter('bulk_actions-edit-zy_resource', 'by_category_pin_bulk_actions');

function by_handle_bulk_category_pins($redirect, $action, $post_ids) {
    // Accept existing queued/bookmarked bulk action values as well as the clearer new ones.
    if (!is_string($action) || !preg_match('/\Aby_(?:pin|curated)_(add|remove)_(games|films|software|ziliao)\z/', $action, $match)) { return $redirect; }
    $nonce = isset($_REQUEST['_wpnonce']) && is_string($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'bulk-posts')) { return $redirect; }
    $changed = 0;
    $skipped = 0;
    $slug = $match[2];
    foreach (array_unique(array_map('absint', (array) $post_ids)) as $post_id) {
        if (!$post_id || !current_user_can('edit_post', $post_id) || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || !by_is_resource($post_id)) { $skipped++; continue; }
        $key = by_category_pin_key($slug);
        if ($match[1] === 'remove') {
            if (metadata_exists('post', $post_id, $key)) { delete_post_meta($post_id, $key); $changed++; }
            else { $skipped++; }
            continue;
        }
        $assigned = by_category_pin_sections($post_id);
        if (!isset($assigned[$slug])) { $skipped++; continue; }
        if (by_category_pin_order($post_id, $slug) === null) { update_post_meta($post_id, $key, 0); $changed++; }
        else { $skipped++; }
    }
    return add_query_arg(array('by_pins_changed' => $changed, 'by_pins_skipped' => $skipped), $redirect);
}
add_filter('handle_bulk_actions-edit-post', 'by_handle_bulk_category_pins', 10, 3);
add_filter('handle_bulk_actions-edit-zy_resource', 'by_handle_bulk_category_pins', 10, 3);

function by_category_pin_notice() {
    if (!current_user_can('edit_posts') || !isset($_GET['by_pins_changed']) || !is_scalar($_GET['by_pins_changed'])) { return; }
    $skipped = isset($_GET['by_pins_skipped']) && is_scalar($_GET['by_pins_skipped']) ? absint($_GET['by_pins_skipped']) : 0;
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(sprintf('已更新 %d 项分类精选，跳过 %d 项（未属此分类、非资源、无编辑权限或设置未变化）。新精选默认排序号为 0，可进入编辑页调整；文章仍保留在全部资源中。', absint($_GET['by_pins_changed']), $skipped)) . '</p></div>';
}
add_action('admin_notices', 'by_category_pin_notice');

/** Only these two public inputs are exposed; internal SQL markers remain private. */
function by_category_public_query_vars($vars) {
    foreach (array('by_curated', 'by_sort') as $name) {
        if (!in_array($name, $vars, true)) { $vars[] = $name; }
    }
    return $vars;
}
add_filter('query_vars', 'by_category_public_query_vars');

/** Return only the exact root queried by a normal category archive, never a search. */
function by_category_pin_query_section($query) {
    if (!$query instanceof WP_Query || is_admin() || !$query->is_main_query() || !$query->is_tax('zy_section') || $query->is_search() || $query->is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || !$query->get('by_resources_only')) { return null; }
    $term = $query->get_queried_object();
    return $term instanceof WP_Term && $term->taxonomy === 'zy_section' && (int) $term->parent === 0 && by_category_pin_key($term->slug) ? $term : null;
}

/** Safe whitelist; the older by_order links continue to work. */
function by_category_query_order($query) {
    if (!$query instanceof WP_Query) { return 'new'; }
    $order = $query->get('by_sort');
    if ($order === '' || $order === null || $order === false) { $order = $query->get('by_order'); }
    return is_string($order) && in_array($order, array('new', 'updated', 'pinned'), true) ? $order : 'new';
}

function by_category_current_order($query = null) {
    if ($query === null) { global $wp_query; $query = $wp_query; }
    return by_category_pin_query_section($query) ? by_category_query_order($query) : 'new';
}

function by_category_featured_only($query = null) {
    if ($query === null) { global $wp_query; $query = $wp_query; }
    if (!by_category_pin_query_section($query)) { return false; }
    $value = $query->get('by_curated');
    return $value === '1' || $value === 1;
}

/** First meta row matches by_category_pin_order(); no JOIN can duplicate resources. */
function by_category_pin_sql_rank($slug, $list_pin = false) {
    global $wpdb;
    $key = $list_pin ? by_category_list_pin_key($slug) : by_category_pin_key($slug);
    return $key ? $wpdb->prepare("(SELECT CASE WHEN by_pin_meta.meta_value REGEXP '^[0-9]{1,5}$' THEN CAST(by_pin_meta.meta_value AS UNSIGNED) ELSE NULL END FROM {$wpdb->postmeta} AS by_pin_meta WHERE by_pin_meta.post_id = {$wpdb->posts}.ID AND by_pin_meta.meta_key = %s ORDER BY by_pin_meta.meta_id ASC LIMIT 1)", $key) : '';
}

/** Validate trusted secondary query markers against their actual category scope. */
function by_category_internal_query_slug($query, $marker) {
    if (!$query instanceof WP_Query || $query->is_main_query() || is_admin() || $query->is_search() || $query->is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || !$query->get('by_resources_only')) { return ''; }
    $slug = $query->get($marker);
    if (!is_string($slug) || !by_category_pin_key($slug)) { return ''; }
    $section = get_term_by('slug', $slug, 'zy_section');
    if (!$section instanceof WP_Term || (int) $section->parent !== 0) { return ''; }
    $tax_query = $query->get('tax_query');
    if (!is_array($tax_query)) { return ''; }
    foreach ($tax_query as $clause) {
        if (!is_array($clause) || !isset($clause['taxonomy'], $clause['field'], $clause['terms']) || $clause['taxonomy'] !== 'zy_section' || $clause['field'] !== 'term_id' || (isset($clause['operator']) && (!is_string($clause['operator']) || strtoupper($clause['operator']) !== 'IN'))) { continue; }
        $terms = (array) $clause['terms'];
        $term_id = reset($terms);
        if (count($terms) === 1 && (is_string($term_id) || is_int($term_id)) && (string) $term_id === (string) $section->term_id) { return $slug; }
    }
    return '';
}

function by_category_pin_where($where, $query) {
    $slug = by_category_internal_query_slug($query, 'by_category_recommendations');
    $rank = $slug ? by_category_pin_sql_rank($slug) : '';
    if ($rank) { return $where . " AND {$rank} IS NOT NULL"; }
    $section = by_category_pin_query_section($query);
    return $section && by_category_featured_only($query) ? $where . ' AND ' . by_category_pin_sql_rank($section->slug) . ' IS NOT NULL' : $where;
}
add_filter('posts_where', 'by_category_pin_where', 40, 2);

function by_category_pin_orderby($orderby, $query) {
    global $wpdb;
    $slug = by_category_internal_query_slug($query, 'by_category_recommendations');
    $rank = $slug ? by_category_pin_sql_rank($slug) : '';
    if ($rank) { return "{$rank} ASC, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC"; }
    $section = by_category_pin_query_section($query);
    $slug = $section ? $section->slug : by_category_internal_query_slug($query, 'by_category_ordinary');
    if (!$slug) { return $orderby; }
    $order = by_category_query_order($query);
    if ($order === 'pinned') {
        $rank = by_category_pin_sql_rank($slug, true);
        return "({$rank} IS NULL) ASC, {$rank} ASC, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC";
    }
    $date_column = $order === 'updated' ? 'post_modified' : 'post_date';
    return "{$wpdb->posts}.{$date_column} DESC, {$wpdb->posts}.ID DESC";
}
add_filter('posts_orderby', 'by_category_pin_orderby', 40, 2);

function by_category_ordinary_query_args($section, $page = 1, $order = 'new') {
    if (!$section instanceof WP_Term || $section->taxonomy !== 'zy_section' || (int) $section->parent !== 0 || !by_category_pin_key($section->slug)) { return array(); }
    $order = is_string($order) && in_array($order, array('new', 'updated', 'pinned'), true) ? $order : 'new';
    return array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => 20, 'paged' => max(1, absint($page)), 'ignore_sticky_posts' => true,
        'by_resources_only' => true, 'by_category_ordinary' => $section->slug, 'by_sort' => $order, 'by_order' => $order,
        'tax_query' => array(array('taxonomy' => 'zy_section', 'field' => 'term_id', 'terms' => array((int) $section->term_id), 'include_children' => true)),
        'orderby' => array($order === 'updated' ? 'modified' : 'date' => 'DESC', 'ID' => 'DESC'),
    );
}

function by_category_main_ordinary_scope($query) {
    $section = by_category_pin_query_section($query);
    if (!$section) { return; }
    $query->set('by_category_ordinary', $section->slug);
    $query->set('posts_per_page', 20);
    $query->set('ignore_sticky_posts', true);
    $order = by_category_query_order($query);
    $query->set('orderby', array($order === 'updated' ? 'modified' : 'date' => 'DESC', 'ID' => 'DESC'));
}
add_action('pre_get_posts', 'by_category_main_ordinary_scope', 35);

/** Same public resource/taxonomy scope as the list; all existing pin metadata stays untouched. */
function by_category_recommendations_query($section) {
    if (!$section instanceof WP_Term || $section->taxonomy !== 'zy_section' || (int) $section->parent !== 0 || !by_category_pin_key($section->slug)) { return null; }
    return new WP_Query(array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => -1, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
        'by_resources_only' => true, 'by_category_recommendations' => $section->slug,
        'tax_query' => array(array('taxonomy' => 'zy_section', 'field' => 'term_id', 'terms' => array((int) $section->term_id), 'include_children' => true)),
        'orderby' => array('date' => 'DESC', 'ID' => 'DESC'),
    ));
}

/** The badge shares the exact archive scope used for ordering. */
function by_is_category_pinned_card($post_id) {
    global $wp_query;
    if (!$wp_query instanceof WP_Query || !by_public_resource($post_id)) { return false; }
    $section = by_category_pin_query_section($wp_query);
    if (!$section || by_category_pin_order($post_id, $section->slug) === null) { return false; }
    $assigned = by_category_pin_sections($post_id);
    return isset($assigned[$section->slug]);
}

function by_is_category_list_pinned_card($post_id) {
    global $wp_query;
    if (!$wp_query instanceof WP_Query || !by_public_resource($post_id)) { return false; }
    $section = by_category_pin_query_section($wp_query);
    if (!$section || by_category_list_pin_order($post_id, $section->slug) === null) { return false; }
    $assigned = by_category_pin_sections($post_id);
    return isset($assigned[$section->slug]);
}

/** Alternative list views are useful to visitors, not additional index targets. */
function by_category_filtered_robots($robots) {
    global $wp_query;
    if (!by_category_pin_query_section($wp_query)) { return $robots; }
    $order = by_category_current_order($wp_query);
    if (by_category_featured_only($wp_query) || in_array($order, array('updated', 'pinned'), true)) {
        unset($robots['index']);
        $robots['noindex'] = true;
        // Respect an explicit site-wide privacy/security nofollow directive.
        if (empty($robots['nofollow'])) { $robots['follow'] = true; }
    }
    return $robots;
}
add_filter('wp_robots', 'by_category_filtered_robots', 40);

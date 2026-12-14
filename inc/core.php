<?php
/** Resource compatibility and public data. @package BaiyuCurated */
if (!defined('ABSPATH')) { exit; }

function by_option($name, $default = '') {
    return get_theme_mod('by_' . $name, $default);
}

function by_setup() {
    load_theme_textdomain('baiyu-curated', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('responsive-embeds');
    add_theme_support('custom-logo', array('height' => 96, 'width' => 320, 'flex-width' => true, 'flex-height' => true));
}
add_action('after_setup_theme', 'by_setup');

function by_register_types() {
    register_post_type('zy_resource', array(
        'labels' => array('name' => '资源', 'singular_name' => '资源', 'add_new_item' => '新增资源', 'edit_item' => '编辑资源', 'all_items' => '全部资源'),
        'public' => true, 'show_in_rest' => true, 'has_archive' => 'resources',
        'rewrite' => array('slug' => 'resource', 'with_front' => false),
        'menu_icon' => 'dashicons-download', 'menu_position' => 5,
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions'),
        'taxonomies' => array('zy_section', 'category'),
    ));
    register_taxonomy('zy_section', array('post', 'zy_resource'), array(
        'labels' => array('name' => '资源分类', 'singular_name' => '资源分类', 'all_items' => '全部资源分类', 'edit_item' => '编辑资源分类'),
        'hierarchical' => true, 'public' => true, 'show_admin_column' => true, 'show_in_rest' => true,
        'rewrite' => array('slug' => 'section', 'with_front' => false, 'hierarchical' => true),
    ));
    register_taxonomy_for_object_type('category', 'zy_resource');
}
add_action('init', 'by_register_types', 5);

function by_section_defaults() {
    return array('games' => '游戏资源', 'films' => '影视资源', 'software' => '软件资源', 'ziliao' => '短剧合集');
}

/** Activation creates only missing roots. It never renames terms or edits posts. */
function by_activate() {
    by_register_types();
    foreach (by_section_defaults() as $slug => $name) {
        $section = get_term_by('slug', $slug, 'zy_section');
        if (!$section) {
            $created = wp_insert_term($name, 'zy_section', array('slug' => $slug, 'parent' => 0));
            if (!is_wp_error($created)) { $section = get_term($created['term_id'], 'zy_section'); }
        }
        if (!$section || is_wp_error($section)) { continue; }
        // An existing non-root is left untouched; the admin can resolve that conflict.
        $category = by_category_for_section($section);
        if (!$category) {
            wp_insert_term($section->name, 'category', array('slug' => $slug, 'parent' => 0));
        }
    }
    flush_rewrite_rules(false);
}
add_action('after_switch_theme', 'by_activate');

function by_category_for_section($section) {
    if (!$section || is_wp_error($section)) { return null; }
    foreach (array($section->slug, $section->slug . '-cat') as $slug) {
        $term = get_term_by('slug', $slug, 'category');
        if ($term && !is_wp_error($term)) { return $term; }
    }
    $term = get_term_by('name', $section->name, 'category');
    return $term && !is_wp_error($term) ? $term : null;
}

/** @return WP_Term[] Exactly the existing four roots in the navigation order. */
function by_sections() {
    $out = array();
    foreach (array_keys(by_section_defaults()) as $slug) {
        $term = get_term_by('slug', $slug, 'zy_section');
        if ($term && !is_wp_error($term) && (int) $term->parent === 0) { $out[] = $term; }
    }
    return $out;
}

function by_root_section($term) {
    $seen = array();
    while ($term && !is_wp_error($term)) {
        if (isset($seen[$term->term_id])) { return null; }
        $seen[$term->term_id] = true;
        if (!(int) $term->parent) {
            return array_key_exists($term->slug, by_section_defaults()) ? $term : null;
        }
        $term = get_term((int) $term->parent, 'zy_section');
    }
    return null;
}

/** @return WP_Term|null Existing descendants are projected to their root, never rewritten. */
function by_section($post_id) {
    $terms = wp_get_post_terms((int) $post_id, 'zy_section');
    $roots = array();
    if (!is_wp_error($terms)) {
        foreach ($terms as $term) {
            $root = by_root_section($term);
            if ($root) { $roots[$root->slug] = $root; }
        }
    }
    foreach (by_sections() as $section) {
        if (isset($roots[$section->slug])) { return $roots[$section->slug]; }
    }
    // Older collector posts may have the ordinary category but no resource taxonomy.
    $categories = wp_get_post_terms((int) $post_id, 'category', array('fields' => 'ids'));
    if (!is_wp_error($categories)) {
        foreach (by_sections() as $section) {
            $category = by_category_for_section($section);
            if (!$category) { continue; }
            foreach ($categories as $category_id) {
                if ((int) $category_id === (int) $category->term_id || term_is_ancestor_of($category->term_id, $category_id, 'category')) { return $section; }
            }
        }
    }
    return null;
}

function by_is_resource($post_id) {
    $post = get_post($post_id);
    return $post && ($post->post_type === 'zy_resource' || ($post->post_type === 'post' && (string) get_post_meta($post->ID, '_zy_kc_resource', true) === '1'));
}

/** Public helpers never expose protected content, even to a logged-in editor. */
function by_public_resource($post_id) {
    $post = get_post($post_id);
    return $post && $post->post_status === 'publish' && $post->post_password === '' && by_is_resource($post->ID);
}

if (!function_exists('ziyuan_kc_is_singular')) {
    function ziyuan_kc_is_singular() {
        return is_singular(array('post', 'zy_resource')) && by_is_resource(get_queried_object_id());
    }
}

/** URLs are local metadata only: no HTTP requests, redirects or availability probes. */
function by_clean_download_url($value) {
    if (!is_string($value)) { return ''; }
    $url = trim($value);
    if ($url === '' || strlen($url) > 8192 || preg_match('/[\x00-\x20\x7f<>"\'\\\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url)) { return ''; }
    $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
    if (in_array($scheme, array('http', 'https'), true)) {
        $parts = wp_parse_url($url);
        if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) { return ''; }
        return esc_url_raw($url, array('http', 'https'));
    }
    if ($scheme === 'magnet' && preg_match('/^magnet:\?/i', $url)) {
        $query = substr($url, strpos($url, '?') + 1);
        foreach (explode('&', $query) as $part) {
            $pair = explode('=', $part, 2);
            if (strtolower(rawurldecode($pair[0])) === 'xt' && isset($pair[1]) && preg_match('/^urn:(?:btih:(?:[a-f0-9]{40}|[a-z2-7]{32})|btmh:1220[a-f0-9]{64})$/i', rawurldecode($pair[1]))) {
                return esc_url_raw($url, array('magnet'));
            }
        }
    }
    if ($scheme === 'ed2k' && preg_match('~\Aed2k://\|file\|[^|]+\|[1-9][0-9]*\|[a-f0-9]{32}(?:\|[^|]*)*\|/\z~i', $url)) {
        return esc_url_raw($url, array('ed2k'));
    }
    // Match Collector Receiver's validated AA + public HTTP(S) URL + ZZ envelope.
    if ($scheme === 'thunder' && preg_match('~\Athunder://([a-z0-9+/]+={0,2})\z~i', $url, $match)) {
        $decoded = base64_decode($match[1], true);
        if ($decoded === false || substr($decoded, 0, 2) !== 'AA' || substr($decoded, -2) !== 'ZZ') { return ''; }
        $inner = substr($decoded, 2, -2);
        $parts = wp_parse_url($inner);
        $host = is_array($parts) ? strtolower(isset($parts['host']) ? $parts['host'] : '') : '';
        if (!is_array($parts) || !in_array(strtolower(isset($parts['scheme']) ? $parts['scheme'] : ''), array('http', 'https'), true)
            || isset($parts['user']) || isset($parts['pass']) || !preg_match('/\A[a-z0-9.-]+\.[a-z]{2,}\z/i', $host)
            || filter_var($host, FILTER_VALIDATE_IP) || preg_match('/(?:\A|\.)(?:localhost|local|internal|test|invalid)\z/i', $host)
            || (isset($parts['port']) && !in_array((int) $parts['port'], array(80, 443), true))
            || preg_match('/[\x00-\x20\x7f<>"\'\\\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $inner)) { return ''; }
        return esc_url_raw($url, array('thunder'));
    }
    return '';
}

function by_clean_download_rows($post_id, $visible_only = true) {
    if (!by_public_resource($post_id)) { return array(); }
    $rows = get_post_meta((int) $post_id, '_zy_downloads', true);
    if (!is_array($rows)) { return array(); }
    $out = array();
    foreach ($rows as $index => $row) {
        if (!is_array($row) || ($visible_only && isset($row['show']) && (int) $row['show'] === 0)) { continue; }
        $url = by_clean_download_url(isset($row['url']) ? $row['url'] : '');
        if (!$url) { continue; }
        $clean = array();
        foreach (array('name', 'source', 'code', 'pass', 'size') as $field) {
            $clean[$field] = isset($row[$field]) && is_scalar($row[$field]) ? sanitize_text_field((string) $row[$field]) : '';
        }
        $clean['url'] = $url;
        $clean['show'] = isset($row['show']) ? (int) ((int) $row['show'] !== 0) : 1;
        $clean['blank'] = isset($row['blank']) ? (int) ((int) $row['blank'] !== 0) : 1;
        $out[(int) $index] = $clean;
    }
    return $out;
}

if (!function_exists('ziyuan_get_downloads')) {
    /** Preserve original row indexes and show/blank flags for Collector compatibility. */
    function ziyuan_get_downloads($post_id, $visible_only = true) {
        return by_clean_download_rows($post_id, $visible_only);
    }
}

function by_downloads($post_id) {
    $rows = by_clean_download_rows($post_id, true);
    foreach ($rows as &$row) { unset($row['show'], $row['blank']); }
    unset($row);
    return array_values($rows);
}

function by_safe_image_url($url) {
    if (!is_string($url) || !in_array(strtolower((string) wp_parse_url(trim($url), PHP_URL_SCHEME)), array('http', 'https'), true)) { return ''; }
    return by_clean_download_url($url);
}

function by_image_url($post_id) {
    $placeholder = get_theme_file_uri('/assets/images/placeholder.svg');
    if (!by_public_resource($post_id)) { return $placeholder; }
    $image = by_safe_image_url(get_the_post_thumbnail_url($post_id, 'full'));
    if ($image) { return $image; }
    $post = get_post($post_id);
    // Parse saved markup only. Do not run shortcodes, content filters or remote requests.
    if ($post && class_exists('WP_HTML_Tag_Processor')) {
        $html = new WP_HTML_Tag_Processor((string) $post->post_content);
        while ($html->next_tag('IMG')) {
            $image = by_safe_image_url($html->get_attribute('src'));
            if ($image) { return $image; }
        }
    }
    return $placeholder;
}

function by_card_data($post_id) {
    if (!by_public_resource($post_id)) { return array(); }
    $post = get_post($post_id);
    $section = by_section($post_id);
    $section_url = $section ? get_term_link($section) : '';
    $downloads = by_downloads($post_id);
    $excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
    return array(
        'id' => (int) $post->ID, 'title' => wp_strip_all_tags(get_the_title($post)),
        'url' => get_permalink($post), 'image' => by_image_url($post_id),
        'section' => $section ? array('id' => (int) $section->term_id, 'name' => $section->name, 'slug' => $section->slug, 'url' => is_wp_error($section_url) ? '' : $section_url) : null,
        'provider' => !empty($downloads[0]['source']) ? $downloads[0]['source'] : '资源链接',
        'excerpt' => wp_trim_words(wp_strip_all_tags(strip_shortcodes($excerpt)), 42, '…'),
        'downloads' => $downloads,
    );
}

function by_featured_limit($value) { return max(4, min(24, absint($value))); }

function by_featured_query() {
    return new WP_Query(array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => by_featured_limit(by_option('featured_count', 8)), 'ignore_sticky_posts' => true,
        'no_found_rows' => true, 'by_resources_only' => true, 'by_featured_order' => true,
        'meta_query' => array(array('key' => '_by_featured', 'value' => '1', 'compare' => '=')),
        'orderby' => array('date' => 'DESC', 'ID' => 'DESC'),
    ));
}

/** Public HTML links for newly published resources, independent of manual featured choices. */
function by_latest_resources_query_args($limit = 12) {
    return array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => max(1, min(24, absint($limit))), 'ignore_sticky_posts' => true,
        'no_found_rows' => true, 'by_resources_only' => true,
        'orderby' => array('date' => 'DESC', 'ID' => 'DESC'),
    );
}

function by_latest_resources_query($limit = 12) {
    return new WP_Query(by_latest_resources_query_args($limit));
}

/** Conditional SQL prevents unmarked announcements from entering resource lists. */
function by_resource_where($where, $query) {
    if (!$query->get('by_resources_only')) { return $where; }
    global $wpdb;
    return $where . $wpdb->prepare(" AND ({$wpdb->posts}.post_type = %s OR ({$wpdb->posts}.post_type = %s AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS by_resource_meta WHERE by_resource_meta.post_id = {$wpdb->posts}.ID AND by_resource_meta.meta_key = %s AND by_resource_meta.meta_value = %s)))", 'zy_resource', 'post', '_zy_kc_resource', '1');
}
add_filter('posts_where', 'by_resource_where', 20, 2);

function by_featured_orderby($orderby, $query) {
    if (!$query->get('by_featured_order')) { return $orderby; }
    global $wpdb;
    // COALESCE includes selected items without an order meta row; no automatic selection.
    return "COALESCE((SELECT CAST(by_order_meta.meta_value AS SIGNED) FROM {$wpdb->postmeta} AS by_order_meta WHERE by_order_meta.post_id = {$wpdb->posts}.ID AND by_order_meta.meta_key = '_by_featured_order' ORDER BY by_order_meta.meta_id ASC LIMIT 1), 0) ASC, {$wpdb->posts}.post_date DESC, {$wpdb->posts}.ID DESC";
}
add_filter('posts_orderby', 'by_featured_orderby', 20, 2);

function by_query_vars($vars) { $vars[] = 'by_order'; return $vars; }
add_filter('query_vars', 'by_query_vars');

function by_current_order() {
    $value = get_query_var('by_order', 'new');
    return in_array($value, array('new', 'updated'), true) ? $value : 'new';
}

function by_main_query($query) {
    if (is_admin() || !$query->is_main_query() || (defined('REST_REQUEST') && REST_REQUEST)) { return; }
    if (!$query->is_search() && !$query->is_category() && !$query->is_tax('zy_section') && !$query->is_post_type_archive('zy_resource')) { return; }
    $query->set('post_type', array('post', 'zy_resource'));
    $query->set('post_status', 'publish');
    $query->set('has_password', false);
    $query->set('ignore_sticky_posts', true);
    $query->set('by_resources_only', true);
    $order = in_array($query->get('by_order'), array('new', 'updated'), true) ? $query->get('by_order') : 'new';
    $query->set('by_order', $order);
    $query->set('orderby', array($order === 'updated' ? 'modified' : 'date' => 'DESC', 'ID' => 'DESC'));
    $query->set('order', 'DESC');
}
add_action('pre_get_posts', 'by_main_query', 30);

function by_use_theme_site_icon() {
    remove_action('wp_head', 'wp_site_icon', 99);
    remove_action('admin_head', 'wp_site_icon', 99);
    remove_action('login_head', 'wp_site_icon', 99);
}
add_action('init', 'by_use_theme_site_icon');

function by_site_icon_tags() {
    $base = get_theme_file_uri('/assets/icons/');
    $icons = array(
        array('icon', 'favicon.svg', 'image/svg+xml', ''),
        array('icon', 'favicon-32.png', 'image/png', '32x32'),
        array('icon', 'favicon-16.png', 'image/png', '16x16'),
        array('apple-touch-icon', 'apple-touch-icon.png', '', ''),
    );
    echo "\n";
    foreach ($icons as $icon) {
        $href = add_query_arg('ver', BY_VERSION, $base . $icon[1]);
        $attrs = 'rel="' . esc_attr($icon[0]) . '" href="' . esc_url($href) . '"';
        if ($icon[2] !== '') { $attrs .= ' type="' . esc_attr($icon[2]) . '"'; }
        if ($icon[3] !== '') { $attrs .= ' sizes="' . esc_attr($icon[3]) . '"'; }
        echo '<link ' . $attrs . '>' . "\n";
    }
}
add_action('wp_head', 'by_site_icon_tags', 99);
add_action('admin_head', 'by_site_icon_tags', 99);
add_action('login_head', 'by_site_icon_tags', 99);

function by_enqueue_assets() {
    wp_enqueue_style('by-site', get_theme_file_uri('/assets/css/site.css'), array(), BY_VERSION);
    wp_enqueue_script('by-site', get_theme_file_uri('/assets/js/site.js'), array(), BY_VERSION, true);
    wp_localize_script('by-site', 'BY', array(
        'restUrl' => rest_url('baiyu/v1/preview/'), 'homeUrl' => home_url('/'),
        'copySuccess' => '已复制', 'copyError' => '复制失败，请手动复制', 'previewError' => '暂时无法打开预览，请进入详情页。',
    ));
}
add_action('wp_enqueue_scripts', 'by_enqueue_assets');

function by_enqueue_pet() {
    wp_enqueue_style('by-pet', get_theme_file_uri('/assets/css/pet.css'), array('by-site'), BY_VERSION);
    wp_enqueue_script('by-pet', get_theme_file_uri('/assets/js/pet.js'), array(), BY_VERSION, true);
}
add_action('wp_enqueue_scripts', 'by_enqueue_pet', 20);

/** Five public indexes only; credentials, query variants and existing privacy headers fail closed. */
function by_public_index_cache_headers($server, $cookies, $context, $response_headers) {
    $paths = array('/', '/section/games/', '/section/films/', '/section/software/', '/section/ziliao/');
    $uri = isset($server['REQUEST_URI']) && is_string($server['REQUEST_URI']) ? $server['REQUEST_URI'] : '';
    if (!isset($server['REQUEST_METHOD']) || $server['REQUEST_METHOD'] !== 'GET'
        || !in_array($uri, $paths, true) || !empty($cookies)
        || (isset($server['HTTP_COOKIE']) && $server['HTTP_COOKIE'] !== '')
        || (isset($server['QUERY_STRING']) && $server['QUERY_STRING'] !== '')
        || empty($context['https']) || !isset($context['status']) || (int) $context['status'] !== 200) { return array(); }
    foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'PHP_AUTH_USER', 'PHP_AUTH_PW', 'HTTP_X_COLLECTOR_TOKEN', 'REDIRECT_HTTP_X_COLLECTOR_TOKEN') as $key) {
        if (isset($server[$key]) && $server[$key] !== '') { return array(); }
    }
    foreach (array('logged_in', 'admin', 'ajax', 'rest', 'not_found', 'feed', 'embed', 'preview', 'search', 'has_query', 'password_protected', 'do_not_cache', 'headers_sent') as $flag) {
        if (!empty($context[$flag])) { return array(); }
    }
    if (($uri === '/' && empty($context['front_page'])) || ($uri !== '/' && empty($context['section_archive']))) { return array(); }
    $vary = array();
    foreach ($response_headers as $line) {
        $parts = explode(':', $line, 2);
        $name = strtolower(trim($parts[0]));
        // Preserve any upstream cache policy, including private/no-cache/no-store, rather than force caching.
        if (in_array($name, array('set-cookie', 'cache-control', 'cdn-cache-control', 'cloudflare-cdn-cache-control', 'surrogate-control', 'expires', 'pragma'), true)) { return array(); }
        if ($name === 'vary' && isset($parts[1])) {
            foreach (explode(',', $parts[1]) as $field) {
                $field = trim($field);
                if ($field === '*') { return array(); }
                if ($field !== '') { $vary[strtolower($field)] = $field; }
            }
        }
    }
    $vary['cookie'] = 'Cookie';
    $vary['authorization'] = 'Authorization';
    return array('Cache-Control' => 'public, max-age=0, s-maxage=300', 'Vary' => implode(', ', array_values($vary)));
}

function by_public_index_cache_response() {
    $status = http_response_code();
    $context = array(
        'https' => is_ssl(), 'status' => $status === false ? 200 : $status,
        'logged_in' => is_user_logged_in(), 'admin' => is_admin(), 'ajax' => wp_doing_ajax(),
        'rest' => defined('REST_REQUEST') && REST_REQUEST,
        'not_found' => is_404(), 'feed' => is_feed(), 'embed' => is_embed(), 'preview' => is_preview(), 'search' => is_search(),
        'has_query' => !empty($_GET), 'do_not_cache' => defined('DONOTCACHEPAGE') && DONOTCACHEPAGE,
        'password_protected' => is_singular() && post_password_required(get_queried_object()),
        'headers_sent' => headers_sent(), 'front_page' => is_front_page(),
        'section_archive' => is_tax('zy_section', array('games', 'films', 'software', 'ziliao')),
    );
    foreach (by_public_index_cache_headers($_SERVER, $_COOKIE, $context, headers_list()) as $name => $value) {
        header($name . ': ' . $value, true);
    }
}
// Run after canonical/login redirects, before templates emit any page content.
add_action('template_redirect', 'by_public_index_cache_response', 99);

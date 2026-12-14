<?php
/**
 * Kaninai 2.3.0 / RiPro-V5 data bridge. No importer or legacy UI files are loaded.
 *
 * Original cao_* metadata and ordinary categories remain unchanged. A post is
 * recognized only by an existing resource marker or an actual Kaninai save
 * request; activation does not scan, classify, or rewrite historical articles.
 * @package BaiyuCurated
 */
if (!defined('ABSPATH')) { exit; }

function by_kc_request() {
    // Kaninai authenticates its endpoint before calling WordPress's save API.
    return function_exists('kaninai_plugin') && (isset($_GET['zck_plugin_post']) || isset($_GET['zck_plugin_update']));
}

function by_kc_marked_post($post_id) {
    return get_post_type($post_id) === 'post' && (string) get_post_meta($post_id, '_zy_kc_resource', true) === '1';
}

function by_kc_deleting($post_id, $mark = false) {
    static $deleting = array();
    if ($mark) { $deleting[(int) $post_id] = true; }
    return isset($deleting[(int) $post_id]);
}

function by_kc_before_delete($post_id) { by_kc_deleting($post_id, true); }
add_action('before_delete_post', 'by_kc_before_delete');

/** Mutations run during normal save/meta hooks, including the importer's draft stage. */
function by_kc_accept_post($post_id) {
    if (by_kc_deleting($post_id) || get_post_type($post_id) !== 'post' || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) { return false; }
    if (!by_kc_marked_post($post_id) && by_kc_request()) { update_post_meta($post_id, '_zy_kc_resource', 1); }
    return by_kc_marked_post($post_id);
}

/** Match existing legacy IDs first, then the four existing root categories/ancestors. */
function by_kc_category_root($category, $roots) {
    $seen = array();
    while ($category && !is_wp_error($category)) {
        $category_id = (int) $category->term_id;
        if (isset($seen[$category_id])) { return null; }
        $seen[$category_id] = true;
        $legacy_id = (int) get_term_meta($category_id, '_zy_kc_section_id', true);
        if ($legacy_id) {
            $root = by_root_section(get_term($legacy_id, 'zy_section'));
            if ($root) { return $root; }
        }
        foreach ($roots as $root) {
            $legacy_category_id = (int) get_term_meta($root->term_id, '_zy_kc_category_id', true);
            $mirror = by_category_for_section($root);
            if ($legacy_category_id === $category_id || ($mirror && (int) $mirror->term_id === $category_id)) { return $root; }
        }
        if (!(int) $category->parent) { break; }
        $category = get_term((int) $category->parent, 'category');
    }
    return null;
}

function by_kc_sync_sections($post_id) {
    if (!by_kc_marked_post($post_id) || !taxonomy_exists('zy_section')) { return; }
    $categories = wp_get_object_terms($post_id, 'category');
    if (is_wp_error($categories)) { return; }
    $roots = by_sections();
    if (!$roots) { return; }
    $mapped = array();
    foreach ($categories as $category) {
        $root = by_kc_category_root($category, $roots);
        if ($root) { $mapped[(int) $root->term_id] = (int) $root->term_id; }
    }
    $ids = array_values($mapped);
    sort($ids, SORT_NUMERIC);
    // Do not erase a Collector-assigned section merely because it has no category
    // mirror. An empty assignment is authoritative only after this bridge mapped it.
    if (!$ids && !metadata_exists('post', $post_id, '_by_kc_section_ids')) { return; }
    $current = wp_get_object_terms($post_id, 'zy_section', array('fields' => 'ids'));
    if (is_wp_error($current)) { return; }
    $current = array_map('intval', $current);
    sort($current, SORT_NUMERIC);
    if ($current !== $ids) {
        $result = wp_set_object_terms($post_id, $ids, 'zy_section', false);
        if (is_wp_error($result)) { return; }
    }
    update_post_meta($post_id, '_by_kc_section_ids', $ids);
}

function by_kc_source($url) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $providers = array(
        'pan.quark.cn' => '夸克网盘', 'pan.baidu.com' => '百度网盘',
        'alipan.com' => '阿里云盘', 'aliyundrive.com' => '阿里云盘',
        'pan.xunlei.com' => '迅雷云盘', '123pan.com' => '123云盘',
        '123865.com' => '123云盘', 'drive.uc.cn' => 'UC网盘',
    );
    foreach ($providers as $domain => $label) {
        if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) { return $label; }
    }
    return '';
}

/** Official import shape: [{name, url, pwd}], also accepted as JSON or one row. */
function by_kc_download_rows($raw) {
    if (is_string($raw)) { $raw = json_decode($raw, true); }
    if (!is_array($raw)) { return array(); }
    if (isset($raw['url'])) { $raw = array($raw); }
    $out = array();
    foreach ($raw as $row) {
        if (!is_array($row)) { continue; }
        $url = by_clean_download_url(isset($row['url']) ? $row['url'] : '');
        if (!$url) { continue; }
        $name = isset($row['name']) && is_scalar($row['name']) ? sanitize_text_field((string) $row['name']) : '';
        $code = isset($row['pwd']) && is_scalar($row['pwd']) ? sanitize_text_field((string) $row['pwd']) : '';
        $out[] = array(
            'name' => $name !== '' ? $name : '下载地址', 'source' => by_kc_source($url),
            'url' => $url, 'code' => $code, 'pass' => '', 'size' => '', 'show' => 1, 'blank' => 1,
        );
    }
    return $out;
}

/** Keep only the old bridge's descriptive facts; price/VIP/access fields are ignored. */
function by_kc_sync_info($post_id, $raw) {
    if (is_string($raw)) { $raw = json_decode($raw, true); }
    $map = array('大小' => '_zy_size', '文件大小' => '_zy_size', '格式' => '_zy_format', '版本' => '_zy_version', '年份' => '_zy_year', '语言' => '_zy_language', '平台' => '_zy_platform', '清晰度' => '_zy_quality');
    $facts = array();
    if (is_array($raw)) {
        foreach ($raw as $row) {
            if (!is_array($row) || !isset($row['title'], $row['desc']) || !is_string($row['title']) || !is_scalar($row['desc'])) { continue; }
            $label = trim($row['title']);
            if (isset($map[$label])) { $facts[$map[$label]] = sanitize_text_field((string) $row['desc']); }
        }
    }
    $previous = get_post_meta($post_id, '_by_kc_info_values', true);
    if (is_array($previous)) {
        foreach ($previous as $key => $value) {
            // Clear only values last written by this bridge, preserving manual edits.
            if (in_array($key, $map, true) && !array_key_exists($key, $facts) && is_scalar($value) && (string) get_post_meta($post_id, $key, true) === (string) $value) {
                delete_post_meta($post_id, $key);
            }
        }
    }
    foreach ($facts as $key => $value) { update_post_meta($post_id, $key, $value); }
    update_post_meta($post_id, '_by_kc_info_values', $facts);
}

function by_kc_saved($post_id, $post, $update) {
    if (!by_kc_accept_post($post_id)) { return; }
    by_kc_sync_sections($post_id);
    // Repair a known marked legacy import only when its derived downloads are
    // missing. Never overwrite newer Collector/manual rows on an unrelated save.
    if (!metadata_exists('post', $post_id, '_zy_downloads') && metadata_exists('post', $post_id, 'cao_downurl_new')) {
        update_post_meta($post_id, '_zy_downloads', by_kc_download_rows(get_post_meta($post_id, 'cao_downurl_new', true)));
    }
}
add_action('save_post_post', 'by_kc_saved', 30, 3);

function by_kc_terms_changed($object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids) {
    if ($taxonomy === 'category' && by_kc_marked_post($object_id)) { by_kc_sync_sections($object_id); }
}
add_action('set_object_terms', 'by_kc_terms_changed', 30, 6);

function by_kc_meta_changed($meta_id, $post_id, $key, $value) {
    if (!in_array($key, array('cao_downurl_new', 'cao_info'), true) || !by_kc_accept_post($post_id)) { return; }
    if ($key === 'cao_downurl_new') {
        // Replacement, not merge: removed/invalid rows cannot leave old live links.
        update_post_meta($post_id, '_zy_downloads', by_kc_download_rows($value));
    } else {
        by_kc_sync_info($post_id, $value);
    }
    by_kc_sync_sections($post_id);
}
add_action('added_post_meta', 'by_kc_meta_changed', 30, 4);
add_action('updated_post_meta', 'by_kc_meta_changed', 30, 4);

function by_kc_meta_deleted($meta_ids, $post_id, $key, $value) {
    if (by_kc_deleting($post_id) || !in_array($key, array('cao_downurl_new', 'cao_info'), true) || !by_kc_marked_post($post_id)) { return; }
    // Reading after deletion also handles the rare case of multiple meta rows.
    $remaining = get_post_meta($post_id, $key, true);
    if ($key === 'cao_downurl_new') {
        update_post_meta($post_id, '_zy_downloads', by_kc_download_rows($remaining));
    } else {
        by_kc_sync_info($post_id, $remaining);
    }
}
add_action('deleted_post_meta', 'by_kc_meta_deleted', 30, 4);

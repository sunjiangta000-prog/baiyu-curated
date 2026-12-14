<?php
/** Search descriptions and share cards (Open Graph). Read-only: never writes posts or meta. @package BaiyuCurated */
defined('ABSPATH') || exit;

/** SEO plugins print their own tags; the theme steps aside so nothing is duplicated. */
function by_seo_enabled() {
    $plugin = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION')
        || defined('THE_SEO_FRAMEWORK_VERSION') || defined('SLIM_SEO_VER') || class_exists('All_in_One_SEO_Pack');
    return (bool) apply_filters('by_seo_enabled', !$plugin);
}

/** Plain text of at most $limit characters. Download blocks, links and codes are cut. */
function by_seo_text($html, $limit = 120) {
    $text = wp_strip_all_tags(strip_shortcodes((string) $html), true);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach (array('下载地址', '下载链接', '网盘链接', '网盘地址', '提取码', '访问码', '解压密码') as $marker) {
        $at = function_exists('mb_strpos') ? mb_strpos($text, $marker, 0, 'UTF-8') : strpos($text, $marker);
        if ($at !== false) { $text = function_exists('mb_substr') ? mb_substr($text, 0, $at, 'UTF-8') : substr($text, 0, $at); }
    }
    $text = preg_replace('~(?:https?|magnet|ed2k|thunder):\S+~iu', '', $text);
    $text = preg_replace('/^[\s:：|·\-—]+|[\s:：|·\-—]+$/u', '', preg_replace('/\s+/u', ' ', $text));
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length > $limit) {
        $text = rtrim(function_exists('mb_substr') ? mb_substr($text, 0, $limit - 1, 'UTF-8') : substr($text, 0, $limit - 1)) . '…';
    }
    return $text;
}

function by_seo_brand() {
    return (string) by_option('brand', '白屿');
}

function by_seo_home_description() {
    $custom = trim((string) by_option('seo_description', ''));
    if ($custom !== '') { return by_seo_text($custom, 160); }
    $tagline = trim((string) get_bloginfo('description'));
    $subtitle = trim((string) by_option('hero_subtitle', '游戏、影视、软件与短剧，一站查找。'));
    $parts = array_filter(array(by_seo_brand() . ($tagline !== '' ? '：' . rtrim($tagline, '。') . '。' : ''), $subtitle));
    return by_seo_text(implode('', $parts), 160);
}

function by_seo_share_image() {
    return by_safe_image_url((string) by_option('hero_image', get_theme_file_uri('/assets/images/hero.png')));
}

/**
 * @return array|null type, title, description, url, image, published, modified; null when nothing should be printed.
 */
function by_seo_data() {
    if (is_404() || is_search() || is_feed() || is_embed() || is_preview()) { return null; }
    $robots = apply_filters('wp_robots', array());
    if (!empty($robots['noindex'])) { return null; }

    $data = array('type' => 'website', 'title' => wp_get_document_title(), 'description' => '', 'url' => '', 'image' => '', 'published' => '', 'modified' => '');
    $paged = max(1, (int) get_query_var('paged'));

    if (is_singular()) {
        $post = get_queried_object();
        if (!($post instanceof WP_Post) || $post->post_password !== '' || $post->post_status !== 'publish') { return null; }
        $resource = by_public_resource($post->ID);
        $data['type'] = 'article';
        $data['title'] = wp_strip_all_tags(get_the_title($post));
        $data['url'] = (string) wp_get_canonical_url($post);
        $data['description'] = by_seo_text($post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content);
        if ($data['description'] === '' && $resource) {
            $section = by_section($post->ID);
            $data['description'] = $data['title'] . ($section ? '，' . $section->name : '') . '，' . by_seo_brand() . '提供网盘下载。';
        }
        $image = $resource ? by_image_url($post->ID) : by_safe_image_url((string) get_the_post_thumbnail_url($post, 'large'));
        $data['image'] = $image && $image !== get_theme_file_uri('/assets/images/placeholder.svg') ? $image : by_seo_share_image();
        $data['published'] = get_post_time('c', true, $post);
        $data['modified'] = get_post_modified_time('c', true, $post);
    } elseif (is_front_page() || is_home()) {
        $data['description'] = by_seo_home_description();
        $data['url'] = $paged > 1 ? get_pagenum_link($paged) : home_url('/');
        $data['image'] = by_seo_share_image();
    } elseif (is_tax('zy_section') || is_category() || is_tag()) {
        $term = get_queried_object();
        if (!($term instanceof WP_Term)) { return null; }
        $own = by_seo_text(term_description($term), 160);
        if ($own !== '') {
            $data['description'] = $own;
        } else {
            $count = $term->taxonomy === 'zy_section' && function_exists('by_section_resource_count') ? by_section_resource_count($term) : 0;
            $data['description'] = by_seo_brand() . $term->name . '：按最新发布浏览' . $term->name . ($count > 0 ? '，共 ' . number_format_i18n($count) . ' 项' : '') . '，每项提供网盘下载，持续更新。';
        }
        $link = get_term_link($term);
        $data['url'] = $paged > 1 ? get_pagenum_link($paged) : (is_wp_error($link) ? '' : $link);
        $data['image'] = by_seo_share_image();
    } elseif (is_post_type_archive()) {
        $data['description'] = by_seo_brand() . '全部资源：游戏、影视、软件与短剧，按最新发布排列，每项提供网盘下载。';
        $data['url'] = $paged > 1 ? get_pagenum_link($paged) : (string) get_post_type_archive_link('zy_resource');
        $data['image'] = by_seo_share_image();
    } else {
        return null;
    }
    return apply_filters('by_seo_data', $data);
}

function by_seo_head() {
    if (!by_seo_enabled()) { return; }
    $data = by_seo_data();
    if (!$data) { return; }
    $tags = array();
    if ($data['description'] !== '') { $tags[] = array('name', 'description', $data['description']); }
    $tags[] = array('property', 'og:site_name', by_seo_brand());
    $tags[] = array('property', 'og:locale', 'zh_CN');
    $tags[] = array('property', 'og:type', $data['type']);
    $tags[] = array('property', 'og:title', $data['title']);
    if ($data['description'] !== '') { $tags[] = array('property', 'og:description', $data['description']); }
    if ($data['url'] !== '') { $tags[] = array('property', 'og:url', $data['url']); }
    if ($data['image'] !== '') { $tags[] = array('property', 'og:image', $data['image']); }
    if ($data['published'] !== '') { $tags[] = array('property', 'article:published_time', $data['published']); }
    if ($data['modified'] !== '') { $tags[] = array('property', 'article:modified_time', $data['modified']); }
    $tags[] = array('name', 'twitter:card', $data['image'] !== '' ? 'summary_large_image' : 'summary');
    echo "\n";
    foreach ($tags as $tag) {
        $value = $tag[1] === 'og:url' || $tag[1] === 'og:image' ? esc_url($tag[2]) : esc_attr($tag[2]);
        printf('<meta %s="%s" content="%s">' . "\n", $tag[0], esc_attr($tag[1]), $value);
    }
}
add_action('wp_head', 'by_seo_head', 2);

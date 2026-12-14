<?php
/** Public resource counts for the section entrance tiles. @package BaiyuCurated */
defined('ABSPATH') || exit;

/** One bounded, expiring cache for the existing section tiles, scoped by WP to this site. */
function by_section_count_cache_key() {
    return 'by_section_counts_v1';
}

/**
 * Count the same public resources as /section/, including descendant terms.
 * Native term counts also include ordinary announcements and password-protected
 * posts, so they cannot represent this theme's visible resource collection.
 */
function by_section_resource_count($term) {
    if (!($term instanceof WP_Term) || $term->taxonomy !== 'zy_section' || (int) $term->term_id < 1) { return 0; }
    $counts = get_transient(by_section_count_cache_key());
    if (!is_array($counts)) { $counts = array(); }
    $term_id = (int) $term->term_id;
    if (isset($counts[$term_id]) && is_int($counts[$term_id]) && $counts[$term_id] >= 0) { return $counts[$term_id]; }

    $query = new WP_Query(array(
        'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true,
        'by_resources_only' => true, 'by_section_count_query' => true,
        'no_found_rows' => false, 'cache_results' => false,
        'update_post_meta_cache' => false, 'update_post_term_cache' => false, 'orderby' => 'none',
        'tax_query' => array(array('taxonomy' => 'zy_section', 'field' => 'term_id', 'terms' => array($term_id), 'include_children' => true)),
    ));
    $count = max(0, (int) $query->found_posts);
    // Only the four entrance tiles normally call this helper. Bound other callers.
    if (count($counts) >= 64) { $counts = array(); }
    $counts[$term_id] = $count;
    set_transient(by_section_count_cache_key(), $counts, HOUR_IN_SECONDS);
    return $count;
}

function by_invalidate_section_resource_counts() {
    delete_transient(by_section_count_cache_key());
}

/** Publishing, withdrawing, password changes and resource post edits. */
function by_section_counts_post_saved($post_id, $post) {
    if ($post instanceof WP_Post && in_array($post->post_type, array('post', 'zy_resource'), true)) {
        by_invalidate_section_resource_counts();
    }
}
add_action('save_post', 'by_section_counts_post_saved', 100, 2);
add_action('deleted_post', 'by_section_counts_post_saved', 100, 2);

/** Also invalidate when an existing resource changes to a different post type. */
function by_section_counts_post_updated($post_id, $post_after, $post_before) {
    if ($post_after->post_type !== $post_before->post_type && in_array($post_before->post_type, array('post', 'zy_resource'), true)) {
        by_invalidate_section_resource_counts();
    }
}
add_action('post_updated', 'by_section_counts_post_updated', 100, 3);

/** Collector and other bridges may update the resource marker after save_post. */
function by_section_counts_meta_changed($meta_id, $post_id, $meta_key) {
    if ($meta_key === '_zy_kc_resource') { by_invalidate_section_resource_counts(); }
}
add_action('added_post_meta', 'by_section_counts_meta_changed', 100, 3);
add_action('updated_post_meta', 'by_section_counts_meta_changed', 100, 3);
add_action('deleted_post_meta', 'by_section_counts_meta_changed', 100, 3);

function by_section_counts_terms_set($object_id, $terms, $tt_ids, $taxonomy) {
    if ($taxonomy === 'zy_section') { by_invalidate_section_resource_counts(); }
}
add_action('set_object_terms', 'by_section_counts_terms_set', 100, 4);

function by_section_counts_terms_removed($object_id, $tt_ids, $taxonomy) {
    if ($taxonomy === 'zy_section') { by_invalidate_section_resource_counts(); }
}
add_action('deleted_term_relationships', 'by_section_counts_terms_removed', 100, 3);

// Moving a child section can change two root totals without changing any post.
add_action('created_zy_section', 'by_invalidate_section_resource_counts', 100, 0);
add_action('edited_zy_section', 'by_invalidate_section_resource_counts', 100, 0);
add_action('delete_zy_section', 'by_invalidate_section_resource_counts', 100, 0);
add_action('after_switch_theme', 'by_invalidate_section_resource_counts', 100, 0);

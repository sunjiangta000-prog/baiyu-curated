<?php
/** Public resource previews. @package BaiyuCurated */
if (!defined('ABSPATH')) { exit; }

function by_register_rest_routes() {
    register_rest_route('baiyu/v1', '/preview/(?P<id>\d+)', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => 'by_rest_preview',
        'permission_callback' => 'by_rest_preview_permission',
        'args' => array('id' => array('required' => true, 'sanitize_callback' => 'absint', 'validate_callback' => function ($value) { return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0; })),
    ));
}
add_action('rest_api_init', 'by_register_rest_routes');

function by_rest_preview_permission($request) {
    // Do not let logged-in users, passwords or preview nonces widen this public route.
    if (!by_public_resource(absint($request['id']))) {
        return new WP_Error('by_resource_not_found', '资源不存在或未公开。', array('status' => 404));
    }
    return true;
}

function by_rest_preview($request) {
    $allowed = by_rest_preview_permission($request);
    if (is_wp_error($allowed)) { return $allowed; }
    $data = by_card_data(absint($request['id']));
    if (!$data) { return new WP_Error('by_resource_not_found', '资源不存在或未公开。', array('status' => 404)); }
    $response = rest_ensure_response($data);
    // Resource visibility can change immediately after publication.
    $response->header('Cache-Control', 'no-store, max-age=0');
    return $response;
}

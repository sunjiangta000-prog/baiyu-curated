<?php
/** Visitor reports are local, unverified observations; this module never fetches URLs. */
defined('ABSPATH') || exit;

function by_download_report_hash($url) { return hash('sha256', $url); }
function by_download_report_store() {
    $rows = get_option('by_download_reports', array());
    return is_array($rows) ? $rows : array();
}
function by_download_report_lock() {
    $key = 'by_download_reports_lock';
    $value = array('token' => wp_generate_uuid4(), 'expires' => time() + 30);
    if (add_option($key, $value, '', false)) { return $value; }
    $old = get_option($key);
    if (is_array($old) && ($old['expires'] ?? 0) < time()) {
        global $wpdb;
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, maybe_serialize($old)));
        wp_cache_delete($key, 'options');
        if (add_option($key, $value, '', false)) { return $value; }
    }
    return false;
}
function by_download_report_unlock($lock) {
    global $wpdb;
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", 'by_download_reports_lock', maybe_serialize($lock)));
    wp_cache_delete('by_download_reports_lock', 'options');
}
function by_download_report_error($message, $status = 400) { return new WP_Error('by_download_report', $message, array('status' => $status)); }

function by_render_download_report($post_id, $row) {
    if (!by_public_resource($post_id)) { return; }
    $hash = by_download_report_hash($row['url']);
    echo '<form class="by-report-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) . '">';
    echo '<input type="hidden" name="action" value="by_download_report"><input type="hidden" name="post_id" value="' . (int) $post_id . '"><input type="hidden" name="url_hash" value="' . esc_attr($hash) . '">';
    wp_nonce_field('by_download_report_' . $post_id . '_' . $hash, 'report_nonce', false);
    echo '<label class="by-report-trap" aria-hidden="true">请留空<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>';
    echo '<button class="by-report-button" type="submit">链接失效</button><span class="by-report-status" role="status" aria-live="polite"></span></form>';
}

/** Only a visible, current download row can be reported, never an arbitrary submitted URL. */
function by_download_report_submit($data) {
    if (!is_array($data) || !is_scalar($data['post_id'] ?? null) || !preg_match('/\A[1-9][0-9]*\z/', (string) $data['post_id'])
        || !is_string($data['url_hash'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/', $data['url_hash'])
        || !is_string($data['report_nonce'] ?? null) || !is_string($data['website'] ?? '') || ($data['website'] ?? '') !== '') {
        return by_download_report_error('反馈格式无效。');
    }
    $id = (int) $data['post_id']; $hash = $data['url_hash'];
    if (!by_public_resource($id) || !wp_verify_nonce($data['report_nonce'], 'by_download_report_' . $id . '_' . $hash)) {
        return by_download_report_error('页面已过期，请刷新后重试。', 403);
    }
    $match = null;
    foreach (by_downloads($id) as $row) { if (hash_equals($hash, by_download_report_hash($row['url']))) { $match = $row; break; } }
    if (!$match) { return by_download_report_error('下载地址已更新，请刷新页面。', 409); }
    // REMOTE_ADDR is server supplied. Never trust forwarded headers or retain raw IPs.
    $visitor = hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), wp_salt('nonce'));
    $dedup_key = 'by_dr_seen_' . hash('sha256', $visitor . '|' . $id . '|' . $hash);
    $rate_key = 'by_dr_rate_' . $visitor;
    $lock = by_download_report_lock();
    if (!$lock) { return by_download_report_error('反馈正在保存，请稍后再试。', 503); }
    try {
        if (get_transient($dedup_key)) { return array('ok' => true, 'message' => '已收到反馈，管理员会核对下载地址。'); }
        $rate = get_transient($rate_key);
        $rate = is_array($rate) && ($rate['until'] ?? 0) > time() ? $rate : array('count' => 0, 'until' => time() + 600);
        if ($rate['count'] >= 6) { return by_download_report_error('提交较频繁，请稍后再试。', 429); }
        $records = by_download_report_store();
        $report_id = hash('sha256', $id . '|' . $hash);
        if (!isset($records[$report_id]) && count($records) >= 500) {
            uasort($records, function ($a, $b) { return strcmp($a['last_reported_at'], $b['last_reported_at']); });
            foreach ($records as $key => $record) { if ($record['status'] !== 'open') { unset($records[$key]); break; } }
            if (count($records) >= 500) { return by_download_report_error('待处理反馈较多，请稍后再试。', 503); }
        }
        $old = $records[$report_id] ?? array();
        $now = gmdate('c');
        $records[$report_id] = array('id' => $report_id, 'post_id' => $id, 'download_url' => $match['url'], 'url_hash' => $hash,
            'provider' => $match['source'], 'status' => 'open', 'availability' => 'untested', 'evidence' => 'visitor_report',
            'first_reported_at' => $old['first_reported_at'] ?? $now, 'last_reported_at' => $now,
            'count' => min(99999, (int) ($old['count'] ?? 0) + 1));
        if (!update_option('by_download_reports', $records, false) && by_download_report_store() !== $records) {
            return by_download_report_error('反馈保存失败，请重试。', 500);
        }
        $rate['count']++;
        set_transient($rate_key, $rate, max(1, $rate['until'] - time()));
        set_transient($dedup_key, 1, DAY_IN_SECONDS);
        return array('ok' => true, 'message' => '已收到反馈，管理员会核对下载地址。');
    } finally { by_download_report_unlock($lock); }
}

function by_download_report_ajax() {
    $result = by_download_report_submit(wp_unslash($_POST));
    if (is_wp_error($result)) { wp_send_json_error(array('message' => $result->get_error_message()), (int) ($result->get_error_data()['status'] ?? 400)); }
    wp_send_json_success($result);
}
add_action('wp_ajax_by_download_report', 'by_download_report_ajax');
add_action('wp_ajax_nopriv_by_download_report', 'by_download_report_ajax');
function by_download_report_post() {
    $result = by_download_report_submit(wp_unslash($_POST));
    if (is_wp_error($result)) { wp_die(esc_html($result->get_error_message()), '下载反馈', array('response' => (int) ($result->get_error_data()['status'] ?? 400))); }
    wp_safe_redirect(add_query_arg('by_report', 'received', get_permalink((int) $_POST['post_id'])) . '#dl');
    exit;
}
add_action('admin_post_by_download_report', 'by_download_report_post');
add_action('admin_post_nopriv_by_download_report', 'by_download_report_post');

/** Inspect raw stored rows so hiding a broken row alone cannot masquerade as repair. */
function by_download_report_link_changed($record) {
    if (!by_is_resource($record['post_id'])) { return false; }
    $rows = get_post_meta($record['post_id'], '_zy_downloads', true);
    if (!is_array($rows)) { return false; }
    foreach ($rows as $row) {
        $url = is_array($row) ? by_clean_download_url($row['url'] ?? '') : '';
        if ($url && hash_equals($record['url_hash'], by_download_report_hash($url))) { return false; }
    }
    return true;
}
function by_download_report_list($status = 'open', $post_id = 0) {
    $out = array();
    foreach (by_download_report_store() as $row) {
        if (($status !== 'all' && $row['status'] !== $status) || ($post_id && (int) $row['post_id'] !== (int) $post_id)) { continue; }
        $row['title'] = get_the_title($row['post_id']);
        $row['link'] = get_permalink($row['post_id']);
        $row['link_changed'] = by_download_report_link_changed($row);
        $out[] = $row;
    }
    usort($out, function ($a, $b) { return strcmp($b['last_reported_at'], $a['last_reported_at']); });
    return $out;
}

function by_download_report_decide($data, $user_id) {
    if (!is_array($data) || !is_string($data['report_id'] ?? null) || !is_int($data['post_id'] ?? null)
        || !in_array($data['action'] ?? '', array('resolve', 'ignore'), true) || ($data['confirm'] ?? false) !== true) {
        return by_download_report_error('请明确确认处理的反馈和资源。');
    }
    if (!user_can($user_id, 'edit_post', $data['post_id'])) { return by_download_report_error('无权处理此资源反馈。', 403); }
    $lock = by_download_report_lock();
    if (!$lock) { return by_download_report_error('反馈正在处理中，请稍后再试。', 503); }
    try {
        $records = by_download_report_store();
        $record = $records[$data['report_id']] ?? null;
        if (!$record || (int) $record['post_id'] !== $data['post_id']) { return by_download_report_error('反馈与资源不匹配。', 409); }
        if ($data['action'] === 'resolve' && !by_download_report_link_changed($record)) {
            return by_download_report_error('原下载地址仍在，请先更换或移除，再确认修复。', 409);
        }
        $record['status'] = $data['action'] === 'resolve' ? 'resolved' : 'ignored';
        $record['resolved_at'] = gmdate('c');
        $record['resolved_by'] = (int) $user_id;
        $records[$data['report_id']] = $record;
        if (!update_option('by_download_reports', $records, false) && by_download_report_store() !== $records) { return by_download_report_error('处理结果保存失败。', 500); }
        return array('ok' => true, 'status' => $record['status'], 'availability' => 'untested', 'message' => '已记录处理结果；网盘可用性仍需人工核对。');
    } finally { by_download_report_unlock($lock); }
}

/** Replace only the exact reported row. A stale queue can never overwrite a newer edit. */
function by_download_report_repair($data, $user_id) {
    $records = by_download_report_store();
    $record = is_string($data['report_id'] ?? null) ? ($records[$data['report_id']] ?? null) : null;
    if (!$record || $record['status'] !== 'open' || (int) $record['post_id'] !== (int) ($data['post_id'] ?? 0) || !user_can($user_id, 'edit_post', $record['post_id']) || !by_is_resource($record['post_id'])) {
        return by_download_report_error('无权修改此资源下载地址。', 403);
    }
    if (($data['confirm'] ?? false) !== true) { return by_download_report_error('请确认替换所选下载地址。'); }
    $url = by_clean_download_url($data['new_url'] ?? '');
    if (!$url || hash_equals($record['url_hash'], by_download_report_hash($url))) { return by_download_report_error('请填写不同的有效下载地址。'); }
    if (!is_string($data['new_code'] ?? '')) { return by_download_report_error('提取码格式无效。'); }
    $code = sanitize_text_field($data['new_code'] ?? '');
    if (strlen($code) > 64) { return by_download_report_error('提取码过长。'); }
    $id = (int) $record['post_id'];
    $original = get_post_meta($id, '_zy_downloads', true);
    if (!is_array($original)) { return by_download_report_error('下载地址已变化，请刷新队列。', 409); }
    $next = $original; $matched = 0;
    foreach ($next as &$row) {
        $old_url = is_array($row) ? by_clean_download_url($row['url'] ?? '') : '';
        if ($old_url && hash_equals($record['url_hash'], by_download_report_hash($old_url))) {
            $row['url'] = $url; $row['code'] = $code;
            $row['source'] = by_kc_source($url) ?: '资源链接';
            $matched++;
        }
    }
    unset($row);
    if (!$matched) { return by_download_report_error('原地址已更新，请刷新后确认修复。', 409); }
    $written = update_post_meta($id, '_zy_downloads', wp_slash($next), $original);
    if (!$written || get_post_meta($id, '_zy_downloads', true) !== $next) { return by_download_report_error('下载地址发生并发修改，请刷新后重试。', 409); }
    // Suppress this old collector URL during future sync; other owned/manual rows keep their rules.
    $retired = get_post_meta($id, '_by_replaced_download_hashes', true);
    $retired = is_array($retired) ? $retired : array();
    $retired[$record['url_hash']] = gmdate('c');
    update_post_meta($id, '_by_replaced_download_hashes', array_slice($retired, -100, null, true));
    return array('ok' => true, 'message' => '下载地址已保存。请人工核对新地址，再点击“确认已修复”。');
}

add_action('admin_menu', function () { add_submenu_page('by-featured', '下载反馈', '下载反馈', 'edit_others_posts', 'by-download-reports', 'by_download_reports_admin'); });
function by_download_reports_admin() {
    if (!current_user_can('edit_others_posts')) { return; }
    echo '<div class="wrap"><h1>下载反馈</h1><p>访客报告仅为待核对线索，不代表网盘已确认失效。更换地址后，请人工检查新地址，再确认已修复。</p>';
    if (isset($_POST['by_report_action'])) {
        check_admin_referer('by_download_reports_admin');
        $data = wp_unslash($_POST);
        $data['post_id'] = absint($data['post_id'] ?? 0);
        $data['confirm'] = isset($data['confirm']) && $data['confirm'] === '1';
        $data['action'] = $data['by_report_action'];
        $result = $data['action'] === 'repair' ? by_download_report_repair($data, get_current_user_id()) : by_download_report_decide($data, get_current_user_id());
        echo '<div class="notice ' . (is_wp_error($result) ? 'notice-error' : 'notice-success') . '"><p>' . esc_html(is_wp_error($result) ? $result->get_error_message() : $result['message']) . '</p></div>';
    }
    $status = isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], array('open', 'resolved', 'ignored', 'all'), true) ? $_GET['status'] : 'open';
    echo '<p>';
    foreach (array('open' => '待核对', 'resolved' => '已处理', 'ignored' => '已忽略', 'all' => '全部') as $key => $label) { echo '<a class="button" href="' . esc_url(add_query_arg(array('page' => 'by-download-reports', 'status' => $key), admin_url('admin.php'))) . '">' . esc_html($label) . '</a> '; }
    echo '</p><table class="widefat striped"><thead><tr><th>资源 / 报告地址</th><th>时间 / 次数</th><th>状态 / 处理</th></tr></thead><tbody>';
    $visible = 0;
    foreach (by_download_report_list($status) as $record) {
        $id = (int) $record['post_id']; if (!current_user_can('edit_post', $id)) { continue; }
        $visible++;
        echo '<tr><td><a href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html($record['title']) . '</a><br><code style="overflow-wrap:anywhere">' . esc_html($record['download_url']) . '</code><br>' . esc_html($record['provider']) . '</td><td>' . esc_html($record['last_reported_at']) . '<br>' . (int) $record['count'] . ' 次</td><td>' . esc_html(array('open' => '待核对', 'resolved' => '已处理', 'ignored' => '已忽略')[$record['status']]) . ($record['link_changed'] ? ' · 地址已更换或移除' : ' · 原地址仍在');
        if ($record['status'] === 'open') {
            echo '<form method="post">'; wp_nonce_field('by_download_reports_admin');
            echo '<input type="hidden" name="report_id" value="' . esc_attr($record['id']) . '"><input type="hidden" name="post_id" value="' . $id . '">';
            if (!$record['link_changed']) {
                echo '<p><label>新下载地址 <input class="large-text" type="text" name="new_url" maxlength="8192" placeholder="https://…"></label><br><label>新提取码 <input type="text" name="new_code" maxlength="64"></label></p><button class="button" name="by_report_action" value="repair">保存新地址</button> ';
            }
            echo '<p><label><input type="checkbox" name="confirm" value="1" required> 我已核对并确认本次操作</label></p><button class="button button-primary" name="by_report_action" value="resolve">确认已修复</button> <button class="button" name="by_report_action" value="ignore">忽略此反馈</button></form>';
        }
        echo '</td></tr>';
    }
    if (!$visible) { echo '<tr><td colspan="3">暂无该状态的反馈。</td></tr>'; }
    echo '</tbody></table></div>';
}

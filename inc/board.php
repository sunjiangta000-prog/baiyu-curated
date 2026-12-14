<?php
/** Disclaimer and the registered-user request board. @package BaiyuCurated */
defined('ABSPATH') || exit;

function by_disclaimer_email() {
    // Set the contact email for your own site, e.g. in a child theme or small plugin:
    // add_filter('by_disclaimer_email', fn() => 'you@example.com');
    return (string) apply_filters('by_disclaimer_email', '');
}

function by_disclaimer_html() {
    $email = sanitize_email(by_disclaimer_email());
    $contact = $email !== ''
        ? '请联系 <a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a>'
        : '请联系本站';
    return '本站资源仅供学习交流，内容来源于网络。如有侵权，' . $contact . '，核实后删除。';
}

function by_board_label() {
    return '讨论区';
}

function by_board_id() {
    return (int) get_option('by_board_page_id');
}

function by_board_url($resource_id = 0) {
    $id = by_board_id();
    $url = $id ? (string) get_permalink($id) : home_url('/qiu/');
    if (!$url) { $url = home_url('/qiu/'); }
    $resource_id = (int) $resource_id;
    return $resource_id > 0 ? add_query_arg('resource', $resource_id, $url) : $url;
}

function by_board_is() {
    return is_page() && by_board_id() > 0 && (int) get_queried_object_id() === by_board_id();
}

function by_board_ensure_page() {
    if (wp_installing()) { return; }
    $id = by_board_id();
    $post = $id ? get_post($id) : null;
    if ($post instanceof WP_Post && $post->post_type === 'page' && $post->post_status === 'publish') {
        $update = array('ID' => $id);
        if ($post->comment_status !== 'open' || $post->ping_status !== 'closed') {
            $update['comment_status'] = 'open';
            $update['ping_status'] = 'closed';
        }
        if (in_array($post->post_title, array('资源求更新', '想更新什么'), true)) { $update['post_title'] = by_board_label(); }
        if (count($update) > 1) { wp_update_post($update); }
        return;
    }
    $found = get_posts(array(
        'post_type' => 'page', 'name' => 'qiu', 'post_status' => array('publish', 'draft', 'pending', 'private'),
        'numberposts' => 1, 'suppress_filters' => true,
    ));
    if ($found) {
        $page_id = (int) $found[0]->ID;
        wp_update_post(array('ID' => $page_id, 'post_status' => 'publish', 'comment_status' => 'open', 'ping_status' => 'closed'));
        update_option('by_board_page_id', $page_id, false);
        return;
    }
    $created = wp_insert_post(array(
        'post_type' => 'page', 'post_status' => 'publish', 'post_title' => by_board_label(), 'post_name' => 'qiu',
        'post_content' => '', 'comment_status' => 'open', 'ping_status' => 'closed',
    ), true);
    if (!is_wp_error($created) && $created) { update_option('by_board_page_id', (int) $created, false); }
}
add_action('init', 'by_board_ensure_page', 20);

function by_board_template($template) {
    if (!by_board_is()) { return $template; }
    $board = get_template_directory() . '/page-qiu.php';
    return file_exists($board) ? $board : $template;
}
add_filter('template_include', 'by_board_template');

function by_discuss_post($post_id) {
    $post_id = (int) $post_id;
    if ($post_id > 0 && $post_id === by_board_id()) { return true; }
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') { return false; }
    return $post->post_type === 'post' || $post->post_type === 'zy_resource';
}

function by_board_comments_open($open, $post_id) {
    return by_discuss_post($post_id) ? true : $open;
}
add_filter('comments_open', 'by_board_comments_open', 10, 2);

function by_board_robots($robots) {
    if (by_board_is()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
}
add_filter('wp_robots', 'by_board_robots');

function by_board_require_login($post_id) {
    if (!by_discuss_post($post_id) || is_user_logged_in()) { return; }
    wp_die('请先登录后再留言。', '需要登录', array('response' => 403, 'back_link' => true));
}
add_action('pre_comment_on_post', 'by_board_require_login');

function by_board_preprocess($commentdata) {
    if (!by_discuss_post($commentdata['comment_post_ID'])) { return $commentdata; }
    if (!is_user_logged_in()) {
        wp_die('请先登录后再留言。', '需要登录', array('response' => 403, 'back_link' => true));
    }
    $text = trim(wp_strip_all_tags((string) $commentdata['comment_content']));
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length < 4) { wp_die('再写具体一点，至少四个字。', '留言太短', array('back_link' => true)); }
    if ($length > 500) { wp_die('一条留言最多 500 字。', '留言太长', array('back_link' => true)); }
    $commentdata['comment_content'] = $text;
    return $commentdata;
}
add_filter('preprocess_comment', 'by_board_preprocess');

function by_board_approve($approved, $commentdata) {
    $post_id = isset($commentdata['comment_post_ID']) ? (int) $commentdata['comment_post_ID'] : 0;
    if (by_discuss_post($post_id) && is_user_logged_in() && $approved !== 'spam') { return 1; }
    return $approved;
}
add_filter('pre_comment_approved', 'by_board_approve', 20, 2);

function by_discuss_return_url($post_id = 0) {
    $post_id = (int) $post_id;
    $target = $post_id ? (string) get_permalink($post_id) : by_board_url();
    if (!$target) { $target = home_url('/'); }
    return strpos($target, '#') === false ? $target . '#comments' : $target;
}

function by_board_login_url($post_id = 0) {
    $target = by_discuss_return_url($post_id);
    if (function_exists('byu_url')) { return byu_url('login', array('redirect_to' => rawurlencode($target))); }
    return wp_login_url($target);
}

function by_board_register_url($post_id = 0) {
    if (!function_exists('byu_url') || !function_exists('byu_registration_open') || !byu_registration_open()) { return ''; }
    return byu_url('register', array('redirect_to' => rawurlencode(by_discuss_return_url($post_id))));
}

function by_board_linked_resource() {
    $resource_id = isset($_GET['resource']) ? absint(wp_unslash($_GET['resource'])) : 0;
    if ($resource_id < 1 || $resource_id === by_board_id() || !by_discuss_post($resource_id)) { return null; }
    return get_post($resource_id);
}

function by_board_reply_link($comment, $depth) {
    if (!is_user_logged_in() || $depth >= 3) { return ''; }
    $author = get_comment_author($comment);
    $href = get_permalink($comment->comment_post_ID);
    $href = $href ? add_query_arg('replytocom', $comment->comment_ID, $href) . '#respond' : '#respond';
    return '<a class="comment-reply-link" rel="nofollow" href="' . esc_url($href) . '" data-commentid="' . (int) $comment->comment_ID . '" data-postid="' . (int) $comment->comment_post_ID . '" data-belowelement="comment-' . (int) $comment->comment_ID . '" data-respondelement="respond" data-replyto="' . esc_attr('回复 ' . $author) . '">回复</a>';
}

function by_board_children($parent_id) {
    return get_comments(array(
        'parent' => (int) $parent_id, 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'ASC', 'hierarchical' => false,
    ));
}

function by_board_render_note($comment, $depth) {
    ?>
    <li id="comment-<?php echo (int) $comment->comment_ID; ?>" class="by-note">
        <article>
            <header><?php echo get_avatar($comment, 36); ?><strong><?php echo esc_html(get_comment_author($comment)); ?></strong><time datetime="<?php echo esc_attr(get_comment_date('c', $comment)); ?>"><?php echo esc_html(get_comment_date('Y-m-d H:i', $comment)); ?></time></header>
            <div class="by-note-body"><?php echo wp_kses_post(wpautop(esc_html(get_comment_text($comment)))); ?></div>
            <?php
            $reply = by_board_reply_link($comment, $depth);
            if ($reply !== '') {
                echo $reply;
            } elseif (!is_user_logged_in() && $depth < 3) {
                echo '<a class="by-note-login" href="' . esc_url(by_board_login_url($comment->comment_post_ID)) . '">登录后回复</a>';
            }
            ?>
        </article>
        <?php $children = by_board_children($comment->comment_ID); if ($children) : ?>
            <ol class="by-notes">
                <?php foreach ($children as $child) { by_board_render_note($child, $depth + 1); } ?>
            </ol>
        <?php endif; ?>
    </li>
    <?php
}

function by_discuss_thread($post_id, $placeholder, $form_title, $empty_title, $empty_text) {
    $post_id = (int) $post_id;
    $page = isset($_GET['pg']) ? max(1, absint(wp_unslash($_GET['pg']))) : 1;
    $per = 20;
    $total = (int) get_comments(array('post_id' => $post_id, 'parent' => 0, 'status' => 'approve', 'count' => true));
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    $notes = get_comments(array(
        'post_id' => $post_id, 'parent' => 0, 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'DESC',
        'number' => $per, 'offset' => ($page - 1) * $per, 'hierarchical' => false,
    ));
    wp_enqueue_script('comment-reply');
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        comment_form(array(
            'title_reply' => $form_title,
            'title_reply_to' => '回复 %s',
            'cancel_reply_link' => '取消回复',
            'label_submit' => '发布留言',
            'class_submit' => 'by-btn by-btn-primary',
            'class_form' => 'by-board-form',
            'comment_notes_before' => '',
            'comment_notes_after' => '',
            'logged_in_as' => '<p class="by-board-as">以 ' . esc_html($user->display_name ? $user->display_name : $user->user_login) . ' 的身份留言。<a href="' . esc_url(wp_logout_url(get_permalink($post_id) ? get_permalink($post_id) : home_url('/'))) . '">退出</a></p>',
            'comment_field' => '<p class="by-board-field"><label for="comment">留言</label><textarea id="comment" name="comment" maxlength="500" required' . ($placeholder !== '' ? ' placeholder="' . esc_attr($placeholder) . '"' : '') . '></textarea></p>',
            'submit_field' => '<p class="by-board-submit">%1$s %2$s</p>',
        ), $post_id);
    } else {
        echo '<div class="by-board-gate"><p>看得到全部留言。要参与讨论，先登录。</p>';
        echo '<a class="by-btn by-btn-primary" href="' . esc_url(by_board_login_url($post_id)) . '">登录后留言</a>';
        $register = by_board_register_url($post_id);
        if ($register !== '') { echo '<a class="by-btn by-btn-secondary" href="' . esc_url($register) . '">注册</a>'; }
        echo '</div>';
    }
    if (!$notes) {
        echo '<div class="by-empty"><h2>' . esc_html($empty_title) . '</h2>' . ($empty_text !== '' ? '<p>' . esc_html($empty_text) . '</p>' : '') . '</div>';
        return;
    }
    echo '<ol class="by-notes">';
    foreach ($notes as $note) { by_board_render_note($note, 1); }
    echo '</ol>';
    if ($pages < 2) { return; }
    $base = remove_query_arg('pg', get_permalink($post_id));
    $base .= (strpos($base, '?') === false ? '?' : '&') . 'pg=%#%';
    echo '<nav class="by-pagination" aria-label="留言分页">';
    echo wp_kses_post(paginate_links(array(
        'base' => $base, 'format' => '', 'current' => $page, 'total' => $pages,
        'prev_text' => '上一页', 'next_text' => '下一页', 'type' => 'list',
    )));
    echo '</nav>';
}

<?php
/** Theme bootstrap. @package BaiyuCurated */
if (!defined('ABSPATH')) { exit; }

define('BY_VERSION', '1.2.37'); // grokbot ui-fix 2026-11-30 (was 1.2.36, bump busts 30d asset cache)
// Collector Receiver uses this constant only as a compatibility marker.
if (!defined('ZIYUAN_VERSION')) { define('ZIYUAN_VERSION', BY_VERSION); }

require_once get_template_directory() . '/inc/core.php';
require_once get_template_directory() . '/inc/section-counts.php';
require_once get_template_directory() . '/inc/kaninai.php';
require_once get_template_directory() . '/inc/admin.php';
require_once get_template_directory() . '/inc/category-pins.php';
require_once get_template_directory() . '/inc/download-reports.php';
require_once get_template_directory() . '/inc/rest.php';
require_once get_template_directory() . '/inc/view.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/motion.php';
require_once get_template_directory() . '/inc/board.php';

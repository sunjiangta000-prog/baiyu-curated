<?php
/** Optional site-wide motion styles. "off" leaves the 1.1 look untouched. @package BaiyuCurated */
if (!defined('ABSPATH')) { exit; }

function by_motion_styles() {
    return array(
        'off'  => '关闭（保持现有动效）',
        'tide' => '潮汐：整页水光与海浪、涟漪、潮水漫过换页',
        'beam' => '灯塔：扫过全页的光柱、卡片随指针倾斜、光扇换页',
        'star' => '星图：流动星云与银河、稀疏星群，指针会牵动附近的星',
        'ink'  => '水墨：墨晕背景、笔刷显字、朱印回顶',
    );
}

function by_motion_sanitize($value) {
    return array_key_exists($value, by_motion_styles()) ? $value : 'off';
}

function by_motion_style() {
    return by_motion_sanitize((string) apply_filters('by_motion_style', (string) by_option('motion_style', 'off')));
}

function by_motion_customize($customizer) {
    $customizer->add_setting('by_motion_style', array('default' => 'off', 'sanitize_callback' => 'by_motion_sanitize', 'transport' => 'refresh'));
    $customizer->add_control('by_motion_style', array(
        'label' => '全站动效方案',
        'description' => '在网址后加 ?motion-lab=1 可在前台临时对比各方案，只影响当前浏览器。',
        'section' => 'by_home',
        'type' => 'select',
        'choices' => by_motion_styles(),
    ));
}
add_action('customize_register', 'by_motion_customize', 20);

/*
 * Runs before first paint. The lab override lives in localStorage, so cached HTML is identical
 * for every visitor. Image load events are captured here because they can fire before the
 * deferred motion.js runs.
 */
function by_motion_head() {
    $styles = wp_json_encode(array_keys(by_motion_styles()));
    $default = wp_json_encode(by_motion_style());
    ?>
<script id="by-motion-boot">
(function (d, w) {
  var styles = <?php echo $styles; ?>, motion = <?php echo $default; ?>, lab = false, h = d.documentElement;
  try {
    var q = /[?&]motion-lab=([01])/.exec(w.location.search);
    if (q && q[1] === '1') localStorage.setItem('by-motion-lab', '1');
    if (q && q[1] === '0') { localStorage.removeItem('by-motion-lab'); localStorage.removeItem('by-motion-pick'); }
    lab = localStorage.getItem('by-motion-lab') === '1';
    var pick = lab && localStorage.getItem('by-motion-pick');
    if (pick && styles.indexOf(pick) > -1) motion = pick;
  } catch (e) {}
  h.setAttribute('data-motion', motion);
  if (lab) h.setAttribute('data-motion-lab', '');
  if (motion === 'off' || (w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  h.classList.add('by-mo');
  /* Phones snapshot backdrop-filter and masks as a black rectangle, so page transitions stay on desktop. */
  var fine = w.matchMedia && w.matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (fine) {
    var rule = d.createElement('style');
    rule.textContent = '@view-transition{navigation:auto}';
    d.head.appendChild(rule);
  }
  function loaded(e) { var i = e.target; if (i && i.tagName === 'IMG') i.classList.add('is-loaded'); }
  d.addEventListener('load', loaded, true);
  d.addEventListener('error', loaded, true);
  w.addEventListener('pagereveal', function (e) {
    if (!e.viewTransition) return;
    var p = null;
    try { p = (sessionStorage.getItem('by-mo-xy') || '').split(','); sessionStorage.removeItem('by-mo-xy'); } catch (x) {}
    var from = w.navigation && w.navigation.activation && w.navigation.activation.navigationType;
    if (p && p.length === 2 && from !== 'traverse') { h.style.setProperty('--by-vt-x', p[0] + '%'); h.style.setProperty('--by-vt-y', p[1] + '%'); }
    else { h.style.removeProperty('--by-vt-x'); h.style.removeProperty('--by-vt-y'); }
  });
})(document, window);
</script>
    <?php
}
add_action('wp_head', 'by_motion_head', 1);

function by_motion_assets() {
    wp_enqueue_style('by-motion', get_theme_file_uri('/assets/css/motion.css'), array('by-site'), BY_VERSION);
    wp_enqueue_script('by-motion', get_theme_file_uri('/assets/js/motion.js'), array('by-site'), BY_VERSION, array('in_footer' => true, 'strategy' => 'async'));
    wp_localize_script('by-motion', 'BY_MOTION', array('styles' => by_motion_styles(), 'default' => by_motion_style()));
}
add_action('wp_enqueue_scripts', 'by_motion_assets', 20);

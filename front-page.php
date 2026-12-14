<?php defined('ABSPATH') || exit; add_action('wp_head', static function () {
    ?><style id="byh-home-layout">
/* White Island: layout overrides stay inside the front-page main element. */
#by-main.byh-layout { --byh-gap:clamp(12px,1.3vw,20px); --byh-edge:clamp(16px,2.35vw,36px); }
.byh-layout .byh-top { position:relative; }
.byh-layout .by-hero { min-height:142px; }
.byh-layout .by-hero-content {
    padding-block:12px; display:grid; align-content:center; align-items:center;
    grid-template-columns:minmax(0,43fr) minmax(0,45fr) minmax(172px,18fr);
    grid-template-rows:auto auto auto; column-gap:clamp(16px,3vw,58px); row-gap:4px;
}
.byh-layout .by-hero .by-kicker { grid-area:1/1; margin:0; font-size:11px; letter-spacing:.19em; }
.byh-layout .by-hero .by-hero-title { grid-area:2/1; margin:0; font-size:clamp(22px,2.8vw,38px); letter-spacing:.02em; max-width:none; text-wrap:balance; }
.byh-layout .by-hero p:not(.by-kicker):not(.by-hero-ask) { grid-area:3/1; margin:0; color:var(--by-muted); font-size:12px; }
.byh-layout .by-hero .by-search { grid-area:1/2/3/3; min-width:0; min-height:48px; background:#101b22e6; align-self:end; }
.byh-layout .by-hero .by-search input { height:46px; font-size:14px; }
.byh-layout .by-hero .by-search button { min-width:82px; padding:8px 16px; }
.byh-layout .by-hero .by-hero-ask { grid-area:3/2; width:fit-content; margin:0; }
.byh-layout .by-hero .by-hero-ask a { display:inline-flex; align-items:center; color:#d4dde2; min-height:23px; }
.byh-layout .by-hero .by-hero-ask a:hover { color:var(--by-gold-light); }

/* The companion still creates and owns the dock, menu, sprite and hit targets. */
.byh-top .byp-site-slot-home { position:absolute; inset:0 0 auto; pointer-events:none; margin-bottom:0; }
.byh-top #pet-dock.byp-site-dock[data-layout=flow] { height:141px; max-width:168px; }
.byh-top #pet-dock button { pointer-events:auto; }
.byh-top #pet-dock .byp-site-intro { left:auto; right:0; top:6px; max-width:68px; text-align:center; }
.byh-top #pet-dock .byp-site-intro :is(strong,.byp-site-kicker) { display:none; }
.byh-top #pet-dock .byp-site-loading { margin:0; flex-direction:column; }
.byh-top #pet-dock #pet-home { right:77px; bottom:1px; }
.byh-top #pet-dock .byp-site-platform { right:70px; width:98px; bottom:35px; }
.byh-top #pet-dock .byp-site-platform::after { right:82px; }
.byh-top #pet-dock .byp-site-controls { left:auto; right:0; bottom:18px; max-width:none; }

/* Preserve all links, term counts and theme hover/focus effects. */
#by-main.byh-layout .by-section-tiles { grid-template-columns:repeat(5,minmax(0,1fr)); margin:6px 0 var(--byh-gap); gap:clamp(8px,1vw,15px); }
#by-main.byh-layout .by-section-tiles:not(.by-tiles-5) { grid-template-columns:repeat(4,minmax(0,1fr)); }
#by-main.byh-layout .by-section-tiles > .by-section-tile {
    grid-column:auto; flex-direction:row; align-items:center; justify-content:flex-start;
    min-height:76px; padding:10px clamp(10px,1.3vw,19px); gap:clamp(8px,.9vw,13px);
}
.byh-layout .by-tile-icon { width:38px; height:38px; }
.byh-layout .by-tile-icon .by-icon { width:22px; height:22px; }
.byh-layout .by-tile-arrow { position:absolute; right:6%; width:16px; height:16px; }
.byh-layout .by-tile-copy strong { font-size:15px; line-height:1.45; }
.byh-layout .by-tile-count { margin-top:3px; font-size:12px; }

/* Editorial carousel and recent releases */
.byh-focus { display:grid; grid-template-columns:minmax(0,64fr) minmax(0,36fr); gap:var(--byh-gap); }
.byh-focus.byh-solo { grid-template-columns:minmax(0,1fr); }
.byh-spot,.byh-latest { border-radius:calc(var(--by-radius) + 2px); overflow:hidden; min-width:0; }
.byh-spot { position:relative; display:grid; min-height:clamp(315px,31vw,430px); background:var(--by-surface); box-shadow:0 9px 28px #070c1036; }
.byh-slide { position:relative; isolation:isolate; display:flex; flex-direction:column; align-items:flex-start; justify-content:flex-end; padding:76px var(--byh-edge) var(--byh-edge); min-width:0; }
.byh-slide>img { position:absolute; inset:0; z-index:-2; width:100%; height:100%; object-fit:cover; object-position:66% 42%; }
.byh-slide::after { content:""; position:absolute; z-index:-1; inset:0; pointer-events:none; border-radius:calc(var(--by-radius) + 2px); box-shadow:inset 0 0 0 1px #ffffff24;
    background:linear-gradient(0deg,#060c10ea,transparent 67%),linear-gradient(90deg,#0a1219ed,#0b141986 36%,transparent 71%); }
.byh-slide.byh-portrait { background:linear-gradient(120deg,#172034,#574037); }
.byh-slide.byh-portrait>img { object-fit:contain; object-position:92% center; padding:12px 0; }
.byh-slide.byh-portrait::after { background:linear-gradient(0deg,#080e18a8,transparent 44%),linear-gradient(90deg,#090e17ba,#1817255e 52%,transparent 77%); }
.byh-badge { position:absolute; top:18px; left:20px; display:flex; gap:6px; align-items:center; padding:5px 9px; background:#131715ec;
    border:1px solid #edbd704d; color:#ffcf8b; border-radius:7px; letter-spacing:.07em; font-size:12px; font-weight:600; }
.byh-badge .by-icon { width:15px; height:15px; }
.byh-slide h2 { margin:0; font-size:clamp(24px,2.8vw,40px); font-weight:700; letter-spacing:.02em; line-height:1.3; color:#fffaf3; text-shadow:0 3px 9px #0009; max-width:90%; }
.byh-slide.byh-portrait h2 { max-width:60%; }
.byh-slide h2 a { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; overflow-wrap:anywhere; }
.byh-slide h2 a:hover { color:var(--by-gold-light); }
.byh-slide p { font-size:13px; margin:7px 0 17px; color:#e5e6e1; text-shadow:0 1px 4px #000b; }
.byh-slide .by-btn-primary { padding:0 18px; gap:10px; min-height:42px; font-size:13px; }
.byh-slide .by-btn-primary .by-icon { width:16px; }
.byh-pager { display:flex; align-items:center; gap:7px; font:12px/1.3 var(--by-font); font-variant-numeric:tabular-nums; color:var(--by-muted); white-space:nowrap; }
.byh-spot .byh-pager { position:absolute; right:20px; bottom:var(--byh-edge); height:42px; color:#f1f3f5; text-shadow:0 1px 3px #000; }
.byh-pager button { display:grid; place-items:center; width:39px; height:39px; padding:0; border-radius:50%; color:inherit; border:1px solid var(--by-border-strong); background:#0c161ac7; }
.byh-pager button:hover { border-color:var(--by-gold); color:var(--by-gold-light); }
.byh-pager .by-icon { width:17px; height:17px; }
.byh-pager [data-byh-step="-1"] .by-icon { transform:rotate(180deg); }
.byh-focus .byh-latest { display:flex; flex-direction:column; margin:0; border:1px solid var(--by-border); padding:12px 17px 7px; background:#161f24f0; }
.byh-head { display:flex; align-items:center; gap:10px; margin-bottom:5px; }
.byh-layout .by-section-title { gap:9px; font-size:21px; letter-spacing:.02em; }
.byh-layout .by-section-title::before { width:4px; height:19px; }
.byh-head .by-section-title { font-size:17px; white-space:nowrap; }
.byh-head .by-section-title::before { height:16px; width:3px; }
.byh-layout .byh-more { display:inline-flex; align-items:center; margin-left:auto; gap:3px; min-height:34px; color:var(--by-muted); font-size:12px; white-space:nowrap; }
.byh-layout .byh-more:hover { color:var(--by-gold-light); }
.byh-more .by-icon,.byh-latest .by-icon { width:14px; height:14px; }
.byh-head .byh-pager { margin-left:auto; gap:4px; font-size:11px; }
.byh-head .byh-pager button { width:29px; height:29px; }
.byh-head .byh-more { margin-left:6px; }
.byh-head .by-section-title:first-child { margin-right:auto; }
.byh-latest .by-latest-list { flex:1; grid-template-columns:minmax(0,1fr); grid-auto-rows:1fr; gap:0; }
.byh-latest .by-latest-item { gap:12px; padding-block:8px; border:0; border-top:1px solid var(--by-border); }
.byh-latest .by-latest-item>div { min-width:0; }
.byh-latest .by-latest-title { display:block; white-space:nowrap; text-overflow:ellipsis; padding:0; line-height:1.6; font-weight:600; }
.byh-thumb { display:block; width:clamp(36px,3.45vw,50px); aspect-ratio:2/3; border-radius:6px; overflow:hidden; background:var(--by-bg); }
.byh-thumb img { width:100%; height:100%; object-fit:cover; }
.byh-meta { display:flex; align-items:center; gap:9px; margin-top:5px; }
.byh-meta a::after { content:"·"; color:var(--by-subtle); margin-left:9px; }
.byh-latest .by-latest-item .by-icon { color:var(--by-subtle); }

/* The original card markup/preview and list style are shared with the theme. */
.byh-layout .by-section-head { gap:16px; margin:22px 0 13px; min-height:38px; }
.byh-layout .by-section-head .by-section-title { margin-right:auto; }
.byh-layout .by-grid:not(.is-list) { gap:clamp(10px,1vw,16px); grid-template-columns:repeat(4,minmax(0,1fr)); }
.byh-layout .by-grid.by-poster-grid:not(.is-list) { grid-template-columns:repeat(6,minmax(0,1fr)); }
.byh-layout .by-grid:not(.is-list) .by-card-content { padding:12px; }
.byh-layout .by-grid:not(.is-list) .by-card-title { font-size:15px; margin-bottom:5px; }
.byh-layout .by-grid:not(.is-list) .by-card-meta { gap:4px 7px; }
.byh-layout .by-grid:not(.is-list) .by-card-actions { padding-top:11px; gap:4px; }
.byh-layout .by-grid:not(.is-list) .by-card-link { white-space:nowrap; }
.byh-layout .by-grid:not(.is-list) .by-card { container-type:inline-size; }
@container (max-width:174px) {
    .byh-layout .by-grid:not(.is-list) .by-card-content { padding:8px; }
    .byh-layout .by-grid:not(.is-list) .by-card-title { font-size:13px; }
    .byh-layout .by-grid:not(.is-list) .by-card-link { font-size:0; gap:0; justify-content:center; width:31px; min-height:34px; }
    .byh-layout .by-grid:not(.is-list) .by-card-link svg { width:17px; }
    .byh-layout .by-grid:not(.is-list) .by-preview-trigger { padding-inline:5px; min-height:34px; font-size:11px; }
}
@container (max-width:129px) {
    .byh-layout .by-grid:not(.is-list) .by-card-content { padding:6px; }
    .byh-layout .by-grid:not(.is-list) .by-card-meta span:not(:last-child) { display:none; }
    .byh-layout .by-grid:not(.is-list) .by-card-actions { flex-wrap:wrap; }
    .byh-layout .by-grid:not(.is-list) .by-preview-trigger { padding:3px; font-size:10px; }
    .byh-layout .by-grid:not(.is-list) .by-card-link { width:24px; }
}
.byh-expand,.byh-extra>summary { margin:10px auto 0; color:var(--by-muted); font-size:12px; display:flex; align-items:center; justify-content:center; gap:5px; min-height:36px; padding:4px 10px; background:transparent; border:0; cursor:pointer; }
.byh-expand:hover,.byh-extra>summary:hover { color:var(--by-gold-light); }
.byh-expand svg,.byh-extra>summary svg { width:14px; height:14px; transform:rotate(90deg); }
.byh-expand[aria-expanded=true] svg,.byh-extra[open]>summary svg { transform:rotate(-90deg); }
.byh-extra>summary { margin-top:26px; min-height:46px; border:1px solid var(--by-border); border-radius:var(--by-radius); background:var(--by-surface); font-size:14px; }
.byh-extra>summary::-webkit-details-marker { display:none; }
.byh-layout .by-browse-all { padding:24px 0 42px; }
@media(max-width:1100px) {
    .byh-layout .by-tile-arrow { display:none; }
    .byh-layout .by-hero-content { column-gap:16px; }
    .byh-layout .by-hero .by-search input { padding-inline:10px; }
    .byh-head { gap:6px; }
    .byh-focus .byh-latest { padding:10px 12px 4px; }
    .byh-head .byh-pager>span { position:absolute; clip-path:inset(50%); }
    .byh-head .byh-more { margin-left:2px; }
    .byh-latest .by-latest-item { gap:9px; padding-block:7px; }
}
@media(max-width:920px) {
    .byh-layout .by-hero-content { grid-template-columns:minmax(0,1fr) minmax(0,1fr) 168px; gap:4px 12px; }
    .byh-layout .by-hero .by-hero-title { font-size:clamp(18px,2.6vw,23px); }
    .byh-layout .by-hero .by-search button { min-width:60px; padding-inline:10px; }
    .byh-layout .by-tile-icon { width:32px; height:32px; }
    .byh-layout .by-tile-copy strong { font-size:14px; }
    .byh-layout .by-grid.by-poster-grid:not(.is-list) { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .byh-layout .by-grid:not(.is-list) { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .byh-focus { grid-template-columns:minmax(0,60fr) minmax(0,40fr); }
    .byh-latest .by-latest-item>.by-icon { display:none; }
    .byh-latest .by-latest-item { grid-template-columns:auto minmax(0,1fr); }
}
@media(max-width:760px) {
    .byh-layout .by-hero-content { grid-template-columns:minmax(0,1fr) 96px; grid-template-rows:auto auto auto auto auto; padding:0; gap:0 5px; }
    .byh-layout .by-hero .by-kicker { align-self:end; min-height:37px; display:flex; align-items:flex-end; }
    .byh-layout .by-hero .by-hero-title { font-size:clamp(18px,5.6vw,28px); line-height:1.4; align-self:start; padding-top:3px; }
    .byh-layout .by-hero p:not(.by-kicker):not(.by-hero-ask) { grid-area:3/1; font-size:11px; margin:4px 0 12px; }
    .byh-layout .by-hero .by-search { grid-area:4/1/5/3; min-height:46px; margin-top:0; }
    .byh-layout .by-hero-content::before { content:""; grid-area:1/2/4/3; min-height:123px; pointer-events:none; }
    .byh-layout .by-hero .by-search input { height:44px; font-size:16px; }
    .byh-layout .by-hero .by-search input::placeholder { font-size:13px; }
    .byh-layout .by-hero .by-search button { min-width:76px; }
    .byh-layout .by-hero .by-hero-ask { grid-area:5/1; min-height:44px; display:flex; }
    .byh-top .byp-site-slot-home { height:100%; }
    .byh-top #pet-dock.byp-site-dock[data-layout=flow] { height:100%; max-width:94px; }
    .byh-top #pet-dock #pet-home { right:5px; bottom:97px; height:48px; min-height:48px; }
    .byh-top #pet-dock #pet-home>span { line-height:12px; font-size:10px; }
    .byh-top #pet-dock .byp-site-platform { right:1px; bottom:122px; width:92px; }
    .byh-top #pet-dock .byp-site-controls { bottom:4px; top:auto; }
    .byh-top #pet-dock .byp-site-actions { min-height:34px; padding:5px 10px; }
    .byh-top #pet-dock .byp-site-intro { max-width:94px; left:0; }
    #by-main.byh-layout .by-section-tiles { margin-top:8px; gap:6px; }
    #by-main.byh-layout .by-section-tiles > .by-section-tile { flex-direction:column; justify-content:center; min-height:80px; padding:7px 0; gap:3px; text-align:center; border-radius:10px; }
    .byh-layout .by-tile-icon { width:26px; height:22px; border:none; box-shadow:none; background:none; }
    .byh-layout .by-tile-copy strong { font-size:clamp(11px,3vw,14px); white-space:nowrap; }
    .byh-layout .by-tile-count { font-size:clamp(10px,2.45vw,12px); margin:0; line-height:1.55; letter-spacing:0; }
    .byh-focus { grid-template-columns:minmax(0,1fr); }
    .byh-spot { min-height:clamp(205px,58vw,305px); }
    .byh-slide { padding:58px 15px 15px; }
    .byh-slide h2 { font-size:22px; }
    .byh-badge { top:13px; left:14px; font-size:11px; padding:4px 8px; }
    .byh-slide p { font-size:12px; margin:4px 0 10px; }
    .byh-slide .by-btn-primary { min-height:44px; padding-inline:14px; }
    .byh-spot .byh-pager { bottom:15px; right:12px; height:44px; gap:4px; }
    .byh-spot .byh-pager button { width:44px; height:44px; }
    .byh-focus .byh-latest { padding:4px 10px 10px; }
    .byh-head { min-height:44px; margin-bottom:3px; }
    .byh-head .byh-pager button { width:34px; height:34px; }
    .byh-head .byh-pager>span { position:static; clip-path:none; }
    .byh-latest .by-latest-list { grid-template-columns:repeat(4,minmax(0,1fr)); gap:9px; }
    .byh-latest .by-latest-item { display:flex; flex-direction:column; gap:5px; align-items:stretch; padding:0; border:0; min-width:0; }
    .byh-latest .byh-thumb { width:100%; }
    .byh-latest .by-latest-title { font-size:12px; }
    .byh-latest .byh-meta { display:none; }
    .byh-layout .by-section-title { font-size:17px; gap:7px; }
    .byh-layout .by-section-head { gap:8px; margin:12px 0 9px; }
    .byh-layout .by-grid:not(.is-list) { gap:9px; }
    .byh-layout .by-view-toggle button { width:34px; height:34px; }
}
@media(max-width:375px) {
    body.home.by-site:has(#by-main.byh-layout) { min-width:0; }
    .byh-layout .by-tile-count { font-size:9px; }
    .byh-layout .by-hero .by-hero-title { font-size:clamp(16px,5vw,19px); }
    .byh-layout .by-hero p:not(.by-kicker):not(.by-hero-ask) { display:none; }
    .byh-head .byh-pager>span { position:absolute; clip-path:inset(50%); }
    .byh-slide .by-btn-primary { padding-inline:9px; font-size:12px; }
    .byh-spot .byh-pager { font-size:11px; }
    .byh-layout .by-grid:not(.is-list) .by-card-actions { gap:0; }
}
@media(max-width:340px) {
    #by-main.byh-layout .by-section-tiles { gap:4px; }
    .byh-spot .byh-pager>span { position:absolute; clip-path:inset(50%); }
    .byh-layout .by-grid.by-poster-grid:not(.is-list) { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .byh-layout .by-grid.is-list .by-card { grid-template-columns:90px minmax(0,1fr); }
    .byh-layout .by-grid.is-list .by-card-actions { gap:6px; }
}
@media(min-width:761px) and (max-width:1010px) {
    .byh-layout .by-hero .by-hero-title { font-size:2.5vw; }
    .byh-layout .by-hero .by-search button { min-width:60px; padding-inline:10px; }
}
@media(prefers-reduced-motion:no-preference) {
    .byh-slide:not([hidden]) { animation:byh-enter .23s ease-out; }
    @keyframes byh-enter { from { opacity:.6 } to { opacity:1 } }
}
    </style><?php
}, 99);
get_header(); ?>
<main id="by-main" class="byh-layout">
    <div class="byh-top">
    <section class="by-hero" style="--by-hero-image:url('<?php echo esc_url(by_option('hero_image', get_template_directory_uri() . '/assets/images/hero.png')); ?>')">
        <div class="by-wrap by-hero-content">
            <p class="by-kicker">白屿 · 资源精选</p>
            <h1 class="by-hero-title"><?php echo esc_html(by_option('hero_heading', '发现值得收藏的好资源')); ?></h1>
            <p><?php echo esc_html(by_option('hero_subtitle', '游戏、影视、软件与短剧，一站查找。')); ?></p>
            <?php by_search_form(); ?>
            <p class="by-hero-ask"><a href="<?php echo esc_url(by_board_url()); ?>">没找到？去讨论区</a></p>
        </div>
    </section>
    </div>
    <div class="by-wrap">
        <?php /* grokbot 2026-11-20: 第5个入口「剧集」(category 20) */
        $by_series_cat = get_term(20, 'category'); $by_series_ok = $by_series_cat && !is_wp_error($by_series_cat); ?>
        <?php if ($by_series_ok) : ?><style id="by-series-tile-css">
        @media (min-width: 821px) { .by-section-tiles.by-tiles-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 16px; } .by-tiles-5 .by-section-tile { padding-inline: 18px; } }
        @media (max-width: 820px) { .by-section-tiles.by-tiles-5 > .by-section-tile:last-child { grid-column: 1 / -1; min-height: 112px; } }
        .by-mo .by-section-tiles.by-tiles-5 .by-section-tile:nth-child(5) { --by-mo-i: 4; }
        </style><?php endif; ?>
        <nav class="by-section-tiles<?php echo $by_series_ok ? ' by-tiles-5' : ''; ?>" aria-label="浏览资源分类">
            <?php $by_show_counts = by_option('show_section_counts', true); foreach (by_sections() as $by_term) : ?>
                <a class="by-section-tile" href="<?php echo esc_url(get_term_link($by_term)); ?>" data-section="<?php echo esc_attr($by_term->slug); ?>">
                    <span class="by-tile-top"><span class="by-tile-icon" aria-hidden="true"><?php echo by_section_icon($by_term->slug); ?></span><?php echo by_icon('arrow-up-right', 'by-tile-arrow'); ?></span>
                    <span class="by-tile-copy"><strong><?php echo esc_html($by_term->name); ?></strong><?php if ($by_show_counts) : $by_resource_count = by_section_resource_count($by_term); ?><small class="by-tile-count"><?php echo esc_html($by_resource_count > 0 ? number_format_i18n($by_resource_count) . ' 项资源' : '持续更新'); ?></small><?php endif; ?></span>
                    <span class="by-tile-track" aria-hidden="true"></span>
                </a>
                <?php if ($by_series_ok && $by_term->slug === 'films') : $by_series_count = (int) $by_series_cat->count; ?>
                <a class="by-section-tile" href="<?php echo esc_url(get_category_link($by_series_cat)); ?>" data-section="series">
                    <span class="by-tile-top"><span class="by-tile-icon" aria-hidden="true"><svg class="by-icon " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="m8 2 4 4 4-4M10 10.5v5l4-2.5Z"/></svg></span><?php echo by_icon('arrow-up-right', 'by-tile-arrow'); ?></span>
                    <span class="by-tile-copy"><strong><?php echo esc_html($by_series_cat->name); ?></strong><?php if ($by_show_counts) : ?><small class="by-tile-count"><?php echo esc_html($by_series_count > 0 ? number_format_i18n($by_series_count) . ' 项资源' : '持续更新'); ?></small><?php endif; ?></span>
                    <span class="by-tile-track" aria-hidden="true"></span>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php
/** Only the resource blocks below the original homepage category links. */
defined('ABSPATH') || exit;
(static function ($series_term) {
    $archive = get_post_type_archive_link('zy_resource');
    $groups = array('films' => array(), 'games' => array());
    $selected = array();
    $wide = array();
    $latest = array();
    $urls = array();
    $labels = array(
        'films' => '影视', 'games' => '游戏', 'series' => '剧集',
        'software' => '软件', 'ziliao' => '资料', 'other' => '资源',
    );
    $read = static function ($post) {
        if (empty($post->ID) || !by_public_resource($post->ID)) { return null; }
        $data = by_card_data($post->ID);
        if (empty($data['id']) || empty($data['url'])) { return null; }
        return $data;
    };

    // Homepage selections keep their order within each shelf, even beyond one row.
    foreach (by_featured_query()->posts as $post) {
        $data = $read($post);
        if (!$data) { continue; }
        $id = $data['id'];
        $slug = $data['section']['slug'] ?? 'other';
        if (!isset($labels[$slug])) { $slug = 'other'; }
        $selected[$id] = $data;
        $groups[$slug][$id] = $id;
        if ($slug !== 'other' && !empty($data['section']['url'])) { $urls[$slug] = $data['section']['url']; }
        if ($slug === 'games') { $wide[$id] = $data; }
    }
    $slides = array_values(array_slice($wide + $selected, 0, 4, true));
    // Only use actual editorial category recommendations to fill short rows.
    if ($selected && function_exists('by_category_recommendations_query')) {
        foreach (array('films' => 6, 'games' => 4) as $slug => $size) {
            if (count($groups[$slug]) >= $size) { continue; }
            $term = get_term_by('slug', $slug, 'zy_section');
            if (!$term || is_wp_error($term)) { continue; }
            $query = by_category_recommendations_query($term);
            if (empty($query->posts)) { continue; }
            foreach ($query->posts as $post) {
                if (isset($selected[$post->ID])) { continue; }
                $data = $read($post);
                if (!$data || ($data['section']['slug'] ?? '') !== $slug) { continue; }
                $groups[$slug][$data['id']] = $data['id'];
                if (!empty($data['section']['url'])) { $urls[$slug] = $data['section']['url']; }
                if (count($groups[$slug]) >= $size) { break; }
            }
        }
    }
    foreach (by_latest_resources_query(12)->posts as $post) {
        $data = $read($post);
        if ($data) { $latest[] = $data; }
    }
    $pages = array_chunk($latest, 4);
    // Secondary shelves are never mixed into hand-picked homepage selections.
    $extra = array();
    $seen = array();
    foreach ($groups as $ids) { $seen += $ids; }
    foreach (array('series','software','ziliao') as $slug) {
        $series = $slug === 'series';
        $term = $series ? $series_term : get_term_by('slug', $slug, 'zy_section');
        if (!$term || is_wp_error($term)) { continue; }
        $link = $series ? get_category_link($term->term_id) : get_term_link($term);
        if (!$link || is_wp_error($link)) { continue; }
        $args = array(
            'post_type' => array('post', 'zy_resource'), 'post_status' => 'publish',
            'has_password' => false, 'posts_per_page' => 4, 'ignore_sticky_posts' => true,
            'by_resources_only' => true, 'no_found_rows' => true,
            'post__not_in' => array_values($seen),
            'orderby' => array('date' => 'DESC', 'ID' => 'DESC'),
        );
        if ($series) {
            $args['cat'] = (int) $term->term_id;
        } else {
            $args['tax_query'] = array(array('taxonomy' => 'zy_section', 'field' => 'term_id',
                'terms' => array((int) $term->term_id), 'include_children' => true));
        }
        $items = array();
        $other_query = new WP_Query($args);
        foreach ($other_query->posts as $post) {
            if (!isset($seen[$post->ID]) && by_public_resource($post->ID)) {
                $items[] = $post->ID;
                $seen[$post->ID] = $post->ID;
            }
        }
        $extra[$slug] = array('url' => $link, 'items' => $items);
    }
    $pager = static function ($total, $name) {
        if ($total < 2) { return; } ?>
        <div class="byh-pager" data-byh-pager hidden>
            <span aria-live="polite" aria-atomic="true"><span class="screen-reader-text"><?php echo esc_html($name); ?></span><span data-byh-position>01</span> / <?php echo (int) $total < 10 ? '0' . (int) $total : (int) $total; ?></span>
            <button type="button" data-byh-step="-1" aria-label="<?php echo esc_attr('上一组' . $name); ?>"><?php echo by_icon('chevron'); ?></button>
            <button type="button" data-byh-step="1" aria-label="<?php echo esc_attr('下一组' . $name); ?>"><?php echo by_icon('chevron'); ?></button>
        </div>
    <?php };
    if ($slides || $latest) : ?>
    <div class="byh-focus<?php echo (!$slides || !$latest) ? ' byh-solo' : ''; ?>">
        <?php if ($slides) : ?>
        <section class="byh-spot" aria-label="编辑推荐" data-byh-pages data-perch>
            <?php foreach ($slides as $i => $data) :
                $portrait = in_array($data['section']['slug'] ?? '', array('films','series'), true); ?>
                <article class="byh-slide<?php echo $portrait ? ' byh-portrait' : ''; ?>" data-byh-page <?php if ($i) { echo 'hidden'; } ?>>
                    <?php if (!empty($data['image'])) : ?>
                    <img src="<?php echo esc_url($data['image']); ?>" alt="" width="960" height="540" <?php echo $i ? 'loading="lazy"' : 'fetchpriority="high"'; ?> decoding="async" data-pet-art-surface data-pet-cover>
                    <?php endif; ?>
                    <span class="byh-badge" data-pet-obstacle><svg class="by-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.5 2 12 9l7 2.5-7 2.5-2.5 7L7 14l-7-2.5L7 9zM19 1l1 3 3 1-3 1-1 3-1-3-3-1 3-1z"/></svg>编辑推荐</span>
                    <h2 data-pet-obstacle><a href="<?php echo esc_url($data['url']); ?>" title="<?php echo esc_attr($data['title']); ?>"><?php echo esc_html($data['title']); ?></a></h2>
                    <p data-pet-obstacle><?php echo esc_html(implode(' · ', array_filter(array($data['section']['name'] ?? '资源', $data['provider'] ?? '')))); ?></p>
                    <a class="by-btn by-btn-primary" href="<?php echo esc_url($data['url']); ?>" aria-label="<?php echo esc_attr('查看资源：' . $data['title']); ?>">查看资源 <?php echo by_icon('arrow'); ?></a>
                </article>
            <?php endforeach; ?>
            <?php $pager(count($slides), '编辑推荐'); ?>
        </section>
        <?php endif; ?>
        <?php if ($pages) : ?>
        <section class="by-latest byh-latest" aria-labelledby="by-latest-heading" data-byh-pages data-perch>
            <div class="byh-head">
                <h2 class="by-section-title" id="by-latest-heading" data-pet-obstacle>最新上架</h2>
                <?php $pager(count($pages), '最新上架'); ?>
                <a class="byh-more" href="<?php echo esc_url($archive); ?>">查看全部 <?php echo by_icon('arrow-up-right'); ?></a>
            </div>
            <?php foreach ($pages as $page) : ?>
            <ul class="by-latest-list" data-byh-page>
                <?php foreach ($page as $data) : $id = $data['id']; $info = $data['section']; ?>
                <li class="by-latest-item">
                    <a class="byh-thumb" href="<?php echo esc_url($data['url']); ?>" tabindex="-1" aria-hidden="true" data-pet-cover>
                        <?php if (!empty($data['image'])) : ?><img src="<?php echo esc_url($data['image']); ?>" width="64" height="90" loading="lazy" decoding="async" alt=""><?php endif; ?>
                    </a>
                    <div>
                        <a class="by-latest-title" href="<?php echo esc_url($data['url']); ?>" title="<?php echo esc_attr($data['title']); ?>"><?php echo esc_html($data['title']); ?></a>
                        <div class="byh-meta">
                            <?php if (!empty($info['url'])) : ?><a class="by-latest-category" href="<?php echo esc_url($info['url']); ?>"><?php echo esc_html($info['name']); ?></a><?php endif; ?>
                            <time datetime="<?php echo esc_attr(get_the_date('c', $id)); ?>" title="<?php echo esc_attr(get_the_date('Y-m-d', $id)); ?>"><?php echo esc_html(get_the_date('m-d', $id)); ?></time>
                        </div>
                    </div>
                    <?php echo by_icon('chevron'); ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <section class="by-featured" aria-labelledby="by-featured-heading">
        <h2 id="by-featured-heading" class="screen-reader-text">精选资源</h2>
        <?php if (!$selected) : ?>
        <div class="by-empty"><h2>精选资源正在整理</h2><p>先到上方分类，发现更多内容。</p>
            <?php if (current_user_can('edit_others_posts')) : ?><a class="by-btn by-btn-secondary" href="<?php echo esc_url(admin_url('admin.php?page=by-featured')); ?>">管理首页精选</a><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php $first = true; foreach (array_filter($groups) as $slug => $ids) :
            $poster = in_array($slug, array('films','series'), true);
            $limit = $poster ? 6 : 4; ?>
        <section class="byh-shelf" aria-labelledby="byh-<?php echo esc_attr($slug); ?>">
            <div class="by-section-head">
                <h2 class="by-section-title" id="byh-<?php echo esc_attr($slug); ?>">精选<?php echo esc_html($labels[$slug]); ?></h2>
                <?php if (!empty($urls[$slug])) : ?><a class="byh-more" href="<?php echo esc_url($urls[$slug]); ?>">更多<?php echo esc_html($labels[$slug]); ?> <?php echo by_icon('arrow-up-right'); ?></a><?php endif; ?>
                <?php if ($first) { by_view_controls(); $first = false; } ?>
            </div>
            <div class="by-grid<?php echo $poster ? ' by-poster-grid' : ''; ?>" data-resource-grid data-byh-limit="<?php echo (int) $limit; ?>">
                <?php foreach ($ids as $id) { by_render_card($id); } ?>
            </div>
            <?php if (count($ids) > $limit) : ?>
            <button type="button" class="byh-expand" data-byh-count="<?php echo (int) (count($ids) - $limit); ?>" aria-expanded="false" hidden>展开其余 <?php echo (int) (count($ids) - $limit); ?> 篇 <?php echo by_icon('chevron'); ?></button>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
        <?php if ($extra) : ?>
        <details class="byh-extra">
            <summary>继续浏览剧集、软件与资料 <?php echo by_icon('chevron'); ?></summary>
            <?php foreach ($extra as $slug => $row) : ?>
            <section class="byh-shelf">
                <div class="by-section-head">
                    <h2 class="by-section-title"><?php echo esc_html($labels[$slug]); ?></h2>
                    <a class="byh-more" href="<?php echo esc_url($row['url']); ?>">更多<?php echo esc_html($labels[$slug]); ?> <?php echo by_icon('arrow-up-right'); ?></a>
                </div>
                <?php if ($row['items']) : ?>
                    <div class="by-grid" data-resource-grid>
                        <?php foreach ($row['items'] as $id) { by_render_card($id); } ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php endforeach; ?>
        </details>
        <?php endif; ?>
        <div class="by-browse-all">
            <a class="by-btn by-btn-secondary" href="<?php echo esc_url($archive); ?>">浏览全部资源 <?php echo by_icon('arrow'); ?></a>
        </div>
    </section>
    <?php
})($by_series_cat ?? null); ?>
    </div>
</main>
<script id="byh-home-events">
/* Home only. Keep the theme's view preferences, search, preview and cat controllers. */
(() => {
    'use strict';
    const home = document.querySelector('#by-main.byh-layout');
    if (!home) return;
    const changed = () => document.dispatchEvent(new Event('demo-layout-change'));
    home.querySelectorAll('[data-byh-pages]').forEach(group => {
        const pages = Array.from(group.querySelectorAll('[data-byh-page]'));
        const nav = group.querySelector('[data-byh-pager]');
        if (!nav || pages.length < 2) return;
        const position = nav.querySelector('[data-byh-position]');
        let active = 0;
        function show(index) {
            active = (index + pages.length) % pages.length;
            pages.forEach((page, i) => { page.hidden = i !== active; });
            position.textContent = String(active + 1).padStart(2, '0');
        }
        nav.addEventListener('click', event => {
            const button = event.target.closest('[data-byh-step]');
            if (!button) return;
            show(active + Number(button.dataset.byhStep));
            changed();
        });
        show(0);
        nav.hidden = false;
    });
    home.querySelectorAll('.byh-expand').forEach(button => {
        const grid = button.previousElementSibling;
        const more = Array.from(grid.children).slice(Number(grid.dataset.byhLimit));
        if (!more.length) return;
        const label = button.firstChild;
        const collapsed = label.textContent;
        const update = open => {
            button.setAttribute('aria-expanded', String(open));
            label.textContent = open ? '收起 ' : collapsed;
            more.forEach(card => { card.hidden = !open; });
        };
        button.addEventListener('click', () => {
            const expand = button.getAttribute('aria-expanded') !== 'true';
            update(expand);
            changed();
            if (!expand) button.scrollIntoView({block:'nearest'});
        });
        update(false);
        button.hidden = false;
    });
    home.querySelectorAll('.by-grid .by-card-link').forEach(link => {
        const title = link.closest('.by-card').querySelector('.by-card-title');
        if (title) link.setAttribute('aria-label', '查看资源：' + title.textContent.trim());
    });
    const extra = home.querySelector('.byh-extra');
    if (extra) extra.addEventListener('toggle', changed);
    changed();
})();
</script>
<?php get_footer(); ?>

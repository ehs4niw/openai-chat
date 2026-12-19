<?php
defined('ABSPATH') || exit;
add_filter('template_include', static function ($file) {
    if (!function_exists('sn_course_content_file') || !function_exists('wc_get_product') ||
        !empty($_GET['spinach_signin']) || is_feed() || is_embed()) return $file;
    $view = '';
    if (($_GET['spinach_panel'] ?? '') === '1') {
        if (is_user_logged_in() && spinach_system_panel() === 'student' && spinach_system_tab() === 'learning') {
            $id = absint($_GET['course'] ?? 0);
            if ($id && sn_catalog_kind($id)==='course' && spinach_catalog_student_course($id, wp_get_current_user())) {
                $view = 'learning';
                nocache_headers();
            }
        }
    } elseif (sn_view()==='shop') {
        $view='shop';
    } elseif (is_product() && !post_password_required()) {
        $id=get_queried_object_id();
        $kind=sn_catalog_kind($id);
        $p=wc_get_product($id);
        if ($p && $p->is_type('simple') && in_array($kind,['book','course','package'],true)) $view=$kind;
    }
    if (!$view || !is_readable(__DIR__."/$view.css")) return $file;
    $GLOBALS['sn_priority_view']=$view;
    add_action('wp_enqueue_scripts',static function () use ($view) {
        foreach (wp_styles()->queue as $key) {
            if ($key==='rtl-studiare-front' || preg_match('/^(spinach-|sn[-0-9]|woocommerce-(layout|general|smallscreen))/', $key)) wp_dequeue_style($key);
        }
        $styles=['base'];
        if ($view!=='learning' && $view!=='shop') $styles[]='product';
        if ($view==='package') $styles[]='course';
        $styles[]=$view;
        foreach ($styles as $style) {
            wp_enqueue_style('sp-'.$style,get_theme_file_uri("priority/$style.css"),[],filemtime(__DIR__."/$style.css"));
        }
        wp_enqueue_script('sp-front',get_theme_file_uri('priority/front.js'),[],filemtime(__DIR__.'/front.js'),true);
    },PHP_INT_MAX);
    return __DIR__.'/shell.php';
}, 140);

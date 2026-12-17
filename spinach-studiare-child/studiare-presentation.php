<?php
defined('ABSPATH') || exit;

function sn_child_uses_spinach_layout() {
    if (($_GET['spinach_panel'] ?? '') === '1' || ($_GET['spinach_signin'] ?? '') === '1') return true;
    if (!did_action('wp')) return false;
    return sn_view() !== '' || is_front_page() || is_singular('post') ||
        (function_exists('is_woocommerce') && (is_woocommerce() || is_cart() || is_checkout()));
}

add_action('wp', static function () {
    if (!sn_child_uses_spinach_layout()) return;

    // These callbacks render the parent chrome or initialize its UI. Keep vendor data and commerce hooks.
    remove_action('wp_enqueue_scripts', 'studiare_wp_enqueue_scripts');
    remove_action('wp_enqueue_scripts', 'studiare_comment_votes_scripts');
    remove_action('wp_enqueue_scripts', 'enqueue_scplayer_assets', 20);
    remove_action('wp_enqueue_scripts', 'disable_mejs_late', 1000);
});

add_action('wp_enqueue_scripts', static function () {
    if (!sn_child_uses_spinach_layout()) return;
    foreach (['studiare-main', 'studiare-header-style', 'studiare-style', 'studiare-woo', 'codebean-google-fonts', 'sc-hr-menu-style'] as $handle) {
        wp_dequeue_style($handle);
    }
    foreach (['studiare-header', 'studiare-theme', 'sc-hr-menu-script'] as $handle) {
        wp_dequeue_script($handle);
    }
}, 11000);

add_filter('template_include', static function ($template) {
    if (!sn_child_uses_spinach_layout()) return $template;
    if (is_singular('post')) return __DIR__ . '/index.php';
    return $template;
}, 30);

add_filter('theme_mod_nav_menu_locations', static function ($locations) {
    $locations = (array) $locations;
    if (empty($locations['primary'])) {
        $legacy = (array) get_option('theme_mods_spinach-navy', []);
        $primary = (int) ($legacy['nav_menu_locations']['primary'] ?? 0);
        if ($primary && wp_get_nav_menu_object($primary)) $locations['primary'] = $primary;
    }
    return $locations;
});

add_filter('theme_mod_custom_logo', static function ($logo) {
    if ($logo) return $logo;
    $legacy = (array) get_option('theme_mods_spinach-navy', []);
    $attachment = (int) ($legacy['custom_logo'] ?? 0);
    return $attachment && wp_attachment_is_image($attachment) ? $attachment : $logo;
});

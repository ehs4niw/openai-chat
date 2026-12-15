<?php
defined('ABSPATH') || exit;

function spinach_consultation_settings() {
    return wp_parse_args(get_option('spinach_consultation_page', []), [
        'title' => 'مرکز مشاورهٔ تحصیلی',
        'intro' => 'مشاور مناسب خود را پیدا کنید و برای جلسه درخواست بدهید.',
        'benefits' => "برنامه‌ریزی شخصی\nپیگیری و ارزیابی مداوم\nهدف‌گذاری و مسیر قبولی",
        'guide' => "انتخاب مشاور\nانتخاب زمان جلسه\nورود و ثبت درخواست\nتأیید و برگزاری جلسه",
        'image' => 0,
        'free' => false,
    ]);
}

function spinach_consultation_lines($value) {
    return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $value))), 'strlen'));
}

function spinach_consultation_profile($id) {
    return wp_parse_args(get_user_meta($id, 'spinach_public_profile', true), [
        'intro' => '', 'grades' => '', 'streams' => '', 'specialties' => '',
        'image' => 0, 'order' => 0, 'published' => false,
    ]);
}

function spinach_consultation_reservation_url($args = []) {
    $url = add_query_arg($args, spinach_system_panel_url('advice')) . '#sn-advice-request';
    return is_user_logged_in() ? $url : wp_login_url($url);
}

add_action('template_redirect', static function () {
    if (!function_exists('sn_view') || sn_view() !== 'booking' || ($_GET['booking_login'] ?? '') !== '1') {
        return;
    }
    $args = [
        'advisor' => is_string($_GET['advisor'] ?? null) ? absint($_GET['advisor']) : 0,
        'slots' => array_slice(array_map('absint', array_filter((array) ($_GET['slots'] ?? []), 'is_scalar')), 0, 3),
    ];
    if (($_GET['intro_session'] ?? '') === '1') {
        $args['intro_session'] = 1;
    }
    $return = add_query_arg($args, sn_url('booking'));
    wp_safe_redirect(is_user_logged_in() ? $return : wp_login_url($return));
    exit;
}, 2);

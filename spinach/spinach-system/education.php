<?php
defined('ABSPATH') || exit;

function spinach_system_admin_icon($icon) {
    if (function_exists('sn_home_icon')) {
        sn_home_icon($icon);
    } elseif (in_array($icon,['edit','trash'],true)) {
        echo $icon === 'edit' ? 'ویرایش' : 'حذف';
    }
}

function spinach_system_education_link($key, $label, $icon = '') {
    if (!function_exists('sn_url')) {
        return;
    }
    $url = $key === 'spinach-recorded' ? sn_url('shop') : sn_url($key);
    if ($key === 'spinach-recorded' && function_exists('get_term_by')) {
        $term = get_term_by('name', 'پکیج خط ویژه', 'product_cat');
        if ($term) {
            $url = add_query_arg('sp_category', $term->slug, $url);
        }
    }
    echo '<a href="' . esc_url($url) . '">';
    if ($icon) {
        spinach_system_admin_icon($icon);
    }
    echo esc_html($label) . '</a>';
}

function spinach_system_admin_study() {
    $today = current_datetime();
    $totals = [];
    for ($offset = 0; $offset < 7; $offset++) {
        $totals[$today->modify("-$offset days")->format('Y-m-d')] = 0;
    }
    if (!current_user_can('list_users')) {
        return $totals;
    }
    $keys = array_map(function ($date) { return 'spinach_minutes_' . $date; }, array_keys($totals));
    $keys = array_merge($keys, array_map(static function ($date) { return 'spinach_study_entry_' . $date; }, array_keys($totals)));
    $ids = get_users([
        'role' => 'spinach_student',
        'fields' => 'ID',
        'meta_query' => [['key' => $keys, 'compare_key' => 'IN', 'compare' => 'EXISTS']],
    ]);
    update_meta_cache('user', $ids);
    foreach ($ids as $id) {
        foreach (array_keys($totals) as $date) {
            $totals[$date] += spinach_planner_minutes($id, $date);
        }
    }
    return $totals;
}

add_action('admin_post_spinach_save_schedule', function () {
    if (spinach_system_panel() !== 'admin') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_save_schedule');
    $raw = isset($_POST['schedule']) && is_string($_POST['schedule']) ? trim(wp_unslash($_POST['schedule'])) : '';
    $rows = $raw === '' ? [] : preg_split('/\R/u', $raw);
    if ($rows === false || count($rows) > 30) {
        wp_die('حداکثر ۳۰ ردیف وارد کنید.', '', ['response' => 400]);
    }
    $schedule = [];
    foreach ($rows as $row) {
        if (trim($row) === '') {
            continue;
        }
        $parts = array_map('sanitize_text_field', explode('|', $row));
        if (count($parts) !== 3 || in_array('', $parts, true) || strlen($row) > 600) {
            wp_die('هر سطر باید روز، نام کلاس و ساعت داشته باشد که با | جدا شده‌اند.', '', ['response' => 400]);
        }
        $schedule[] = $parts;
    }
    update_option('spinach_weekly_schedule', $schedule, false);
    wp_safe_redirect(spinach_system_panel_url() . '#sn-admin-classes', 303);
    exit;
});

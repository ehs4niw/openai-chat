<?php
defined('ABSPATH') || exit;

function spinach_system_student_courses($user_id) {
    if (!function_exists('wc_get_orders')) {
        return [];
    }
    $orders = wc_get_orders([
        'customer_id' => $user_id,
        'status' => wc_get_is_paid_statuses(),
        'limit' => 20,
    ]);
    $courses = [];
    foreach ($orders as $order) {
        foreach ($order->get_items() as $item) {
            $id = $item->get_product_id();
            $course = wc_get_product($id);
            if (!$course || $course->get_status() !== 'publish' || isset($courses[$id])) {
                continue;
            }
            $is_course = has_term(['spinach-free-courses', 'spinach-courses', 'دوره‌های آموزشی', 'دوره رایگان'], 'product_cat', $id);
            if (apply_filters('spinach_system_is_course', $is_course, $course)) {
                $courses[$id] = $course;
                if (count($courses) === 3) {
                    return $courses;
                }
            }
        }
    }
    return $courses;
}

add_action('admin_post_spinach_student_plan', function () {
    if (spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_student_plan');
    $items = isset($_POST['task']) && is_array($_POST['task']) ? array_slice(wp_unslash($_POST['task']), 0, 12, true) : [];
    $done = isset($_POST['done']) && is_array($_POST['done']) ? $_POST['done'] : [];
    $key = 'spinach_plan_' . wp_date('Y-m-d');
    $previous = (array) (get_user_meta(get_current_user_id(), $key, true) ?: []);
    $plan = [];
    foreach ($items as $index => $raw) {
        $text = is_string($raw) ? wp_html_excerpt(sanitize_text_field($raw), 140) : '';
        if ($text !== '') {
            $plan[] = ['text' => $text, 'done' => isset($done[$index]) && $done[$index] === 'on'] + ($previous[$index] ?? []);
        }
    }
    update_user_meta(get_current_user_id(), $key, wp_slash($plan));
    wp_safe_redirect(spinach_system_panel_url() . '#sn-student-plan', 303);
    exit;
});

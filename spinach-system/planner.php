<?php
defined('ABSPATH') || exit;

function spinach_planner_date($value) {
    $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone()) : false;
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}

function spinach_planner_week($date) {
    $offset = ((int) $date->format('w') + 1) % 7;
    return $date->modify("-$offset days");
}

function spinach_planner_entries($user_id, $date) {
    return get_user_meta($user_id, 'spinach_study_entry_' . $date, false);
}

function spinach_planner_minutes($user_id, $date) {
    $entries = spinach_planner_entries($user_id, $date);
    return (int) get_user_meta($user_id, 'spinach_minutes_' . $date, true) + array_sum(array_column($entries, 'minutes'));
}

add_action('admin_post_spinach_planner_update', function () {
    check_admin_referer('spinach_planner_update');
    $field = static function ($key) {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
    };
    $operation = $field('operation');
    $date = spinach_planner_date($field('date'));
    $today = current_datetime()->setTime(0, 0);
    $role = spinach_system_panel();
    $user_id = get_current_user_id();
    $is_advisor_edit = $operation === 'advisor';
    if ($is_advisor_edit) {
        $user_id = absint($field('student'));
        $student = get_userdata($user_id);
        $advisor_id = absint(get_user_meta($user_id, 'spinach_advisor_id', true));
        $permitted = $student && in_array('spinach_student', $student->roles, true)
            && ($role === 'admin' || ($role === 'advisor' && $advisor_id === get_current_user_id()));
    } else {
        $permitted = $role === 'student';
    }
    if (!$permitted) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    if (!$date || $date < $today->modify('-1 year') || $date > $today->modify('+1 year')) {
        wp_die('تاریخ معتبر انتخاب کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    $key = $date->format('Y-m-d');
    if ($operation === 'log') {
        $subject = sanitize_text_field(wp_html_excerpt($field('subject'), 80));
        $topic = sanitize_text_field(wp_html_excerpt($field('topic'), 140));
        $minutes = absint($field('hours')) * 60 + absint($field('minutes'));
        $token = $field('entry');
        if (!$subject || $date != $today || $minutes < 1 || $minutes > 1440 || !wp_is_uuid($token, 4)) {
            wp_die('درس و مدت مطالعهٔ امروز را درست وارد کنید.', '', ['response' => 400, 'back_link' => true]);
        }
        $entry = ['subject' => $subject, 'topic' => $topic, 'minutes' => $minutes, 'entry' => $token];
        if (!in_array($token, array_column(spinach_planner_entries($user_id, $key), 'entry'), true)) {
            if (spinach_planner_minutes($user_id, $key) + $minutes > 1440) {
                wp_die('مجموع مطالعهٔ روز نمی‌تواند از ۲۴ ساعت بیشتر شود.', '', ['response' => 400, 'back_link' => true]);
            }
            if (!add_user_meta($user_id, 'spinach_study_entry_' . $key, wp_slash($entry))) {
                wp_die('ثبت مطالعه انجام نشد.', '', ['response' => 500, 'back_link' => true]);
            }
        }
    } elseif (in_array($operation, ['personal', 'advisor', 'toggle'], true)) {
        $advisor_plan = $is_advisor_edit || ($operation === 'toggle' && $field('source') === 'advisor');
        $meta = ($advisor_plan ? 'spinach_advisor_plan_' : 'spinach_plan_') . $key;
        $tasks = (array) (get_user_meta($user_id, $meta, true) ?: []);
        if ($operation === 'toggle') {
            $index = absint($field('index'));
            if (!isset($tasks[$index]) || $tasks[$index]['text'] !== $field('task_text')) {
                wp_die('برنامه تغییر کرده است. صفحه را دوباره باز کنید.', '', ['response' => 409, 'back_link' => true]);
            }
            $tasks[$index]['done'] = $field('done') === '1';
        } else {
            $text = sanitize_text_field(wp_html_excerpt($field('task'), 140));
            if (!$text || count($tasks) >= 12) {
                wp_die('عنوان کار را وارد کنید. ظرفیت روز ۱۲ کار است.', '', ['response' => 400, 'back_link' => true]);
            }
            $tasks[] = ['text' => $text, 'done' => false,
                'subject' => sanitize_text_field(wp_html_excerpt($field('subject'), 80)),
                'minutes' => min(1440, absint($field('target_minutes')))];
        }
        update_user_meta($user_id, $meta, wp_slash($tasks));
    } else {
        wp_die('عملیات نامعتبر است.', '', ['response' => 400]);
    }
    $source = ($field('source') === 'advisor' && $operation !== 'personal') ? 'advisor' : 'personal';
    $return = $is_advisor_edit ? spinach_system_advisor_url($role === 'admin' ? $advisor_id : 0) . '#advisor-students'
        : add_query_arg(['week' => spinach_planner_week($date)->format('Y-m-d'), 'source' => $source], spinach_system_panel_url('plan'));
    wp_safe_redirect(add_query_arg('saved', '1', $return), 303);
    exit;
});

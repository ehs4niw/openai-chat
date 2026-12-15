<?php
defined('ABSPATH') || exit;

function spinach_system_workspace_tabs() {
    return [
        'learning' => ['play', 'محیط یادگیری'], 'courses' => ['archive', 'دوره‌های من'],
        'exams' => ['clipboard', 'آزمون‌های من'], 'mock-archive' => ['archive', 'آرشیو آزمون‌های آزمایشی'],
        'builder' => ['edit', 'آزمون‌ساز شخصی'], 'reports' => ['list', 'کارنامه و تحلیل'],
        'plan' => ['calendar-alt', 'برنامه و مطالعه'], 'study' => ['clock', 'ثبت ساعت مطالعه'],
        'notebook' => ['media-document', 'دفترچهٔ شخصی'], 'live' => ['video-alt3', 'کلاس آنلاین'],
        'library' => ['book', 'کتابخانه'], 'advice' => ['format-audio', 'مشاوره و جلسات'],
        'settings' => ['groups', 'تنظیمات حساب'], 'advisor-overview' => ['groups', 'داشبورد مشاور'], 'assign' => ['clipboard', 'اختصاص آزمون'],
    ] + spinach_system_admin_tabs();
}

function spinach_system_workspace_user($tab) {
    $role = spinach_system_panel();
    return isset(spinach_system_workspace_tabs()[$tab]) &&
        (($role === 'teacher' && $tab === 'live') || ($role === 'admin' && !in_array($tab, ['exams', 'reports', 'builder'], true)) || ($role === 'advisor' && $tab === 'advisor-overview') || ($role === 'student' && !in_array($tab, ['assign', 'advisor-overview'], true) && !isset(spinach_system_admin_tabs()[$tab])));
}

add_action('init', function () {
    register_post_type('spinach_mock_exam', [
        'label' => 'آزمون‌های اسپیناچ', 'public' => false, 'show_ui' => true,
        'supports' => ['title', 'editor', 'excerpt'], 'menu_icon' => 'dashicons-clipboard',
        'capabilities' => array_fill_keys([
            'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
            'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
            'delete_published_posts', 'delete_others_posts', 'edit_private_posts',
            'edit_published_posts', 'create_posts',
        ], 'manage_options'),
    ]);
    register_taxonomy('spinach_exam_source', 'spinach_mock_exam', [
        'label' => 'منبع آزمون', 'public' => false, 'show_ui' => true,
        'capabilities' => array_fill_keys(['manage_terms', 'edit_terms', 'delete_terms', 'assign_terms'], 'manage_options'),
    ]);
});

function spinach_system_assigned_exams($user_id) {
    $exams = [];
    foreach (get_user_meta($user_id) as $key => $values) {
        if (preg_match('/^spinach_assigned_(\d+)$/D', $key, $match)) {
            $exam = get_post((int) $match[1]);
            if ($exam && $exam->post_type === 'spinach_mock_exam' && $exam->post_status === 'private') {
                $exams[] = [$exam, (int) reset($values)];
            }
        }
    }
    usort($exams, static function ($a, $b) { return $a[1] <=> $b[1]; });
    return $exams;
}

function spinach_assignment_settings($student, $exam) {
    return wp_parse_args(get_user_meta($student, 'spinach_assignment_settings_' . $exam, true), [
        'active' => true, 'duration' => 0, 'deadline' => 0, 'answers' => false, 'video' => false,
    ]);
}

function spinach_assignment_defaults() {
    return wp_parse_args(get_option('spinach_assignment_defaults', []), [
        'active' => true, 'answers' => true, 'video' => true,
    ]);
}

add_action('admin_post_spinach_assignment_defaults', function () {
    spinach_quiz_guard('admin', 'spinach_assignment_defaults');
    $defaults = [];
    foreach (['active', 'answers', 'video'] as $key) {
        $defaults[$key] = isset($_POST[$key]);
    }
    update_option('spinach_assignment_defaults', $defaults);
    spinach_quiz_redirect('assign', ['section' => 'settings', 'saved' => 1]);
});

add_action('admin_post_spinach_assignment_access', function () {
    $student_id = absint($_POST['student'] ?? 0);
    $exam_id = absint($_POST['exam'] ?? 0);
    spinach_quiz_guard('admin', 'spinach_access_' . $student_id . '_' . $exam_id);
    $student = get_userdata($student_id);
    if (!$student || !in_array('spinach_student', $student->roles, true)
        || get_post_type($exam_id) !== 'spinach_mock_exam' || get_post_status($exam_id) !== 'private'
        || !get_user_meta($student_id, 'spinach_assigned_' . $exam_id, true)) {
        wp_die('اختصاص آزمون پیدا نشد.', '', ['response' => 404]);
    }
    $settings = spinach_assignment_settings($student_id, $exam_id);
    $settings['active'] = ($_POST['enabled'] ?? '') === '1';
    update_user_meta($student_id, 'spinach_assignment_settings_' . $exam_id, $settings);
    spinach_quiz_redirect('assign', ['section' => 'permissions', 'saved' => 1]);
});

add_action('admin_post_spinach_assign_exam', function () {
    if (spinach_system_panel() !== 'admin') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_assign_exam');
    $exam = get_post(absint($_POST['exam_id'] ?? 0));
    $selected = isset($_POST['students']) && is_array($_POST['students']) ? $_POST['students'] : [$_POST['student_id'] ?? ''];
    if (count($selected) > 250) {
        wp_die('در هر نوبت حداکثر ۲۵۰ دانش‌آموز انتخاب کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    $students = [];
    foreach (array_slice($selected, 0, 250) as $value) {
        $student = is_string($value) && ctype_digit($value) ? get_userdata((int) $value) : false;
        if (!$student || !in_array('spinach_student', $student->roles, true)) {
            wp_die('حساب دانش‌آموز نامعتبر است.', '', ['response' => 400]);
        }
        $students[$student->ID] = $student;
    }
    $date = isset($_POST['start']) && is_string($_POST['start']) ? wp_unslash($_POST['start']) : '';
    $new_form = isset($_POST['start_date']);
    if ($new_form) {
        $date = spinach_quiz_text('start_date', 10) . 'T' . spinach_quiz_text('start_time', 5);
    }
    $deadline_value = spinach_quiz_text('deadline', 16);
    $deadline = $deadline_value ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $deadline_value, wp_timezone()) : null;
    $duration = absint($_POST['duration'] ?? 0);
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date, wp_timezone());
    if (!$exam || $exam->post_type !== 'spinach_mock_exam' || $exam->post_status !== 'private' ||
        !$students ||
        !$start || $start->format('Y-m-d\TH:i') !== $date) {
        wp_die('آزمون خصوصی، دانش‌آموز و زمان شروع معتبر را انتخاب کنید.', '', ['response' => 400]);
    }
    if ($duration > 1440 || ($deadline_value && (!$deadline || $deadline->format('Y-m-d\TH:i') !== $deadline_value || $deadline <= $start))) {
        wp_die('مدت و مهلت آزمون را بررسی کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    foreach ($students as $student) {
        if ($new_form) {
            update_user_meta($student->ID, 'spinach_assignment_settings_' . $exam->ID, [
                'active' => isset($_POST['active']), 'duration' => $duration,
                'deadline' => $deadline ? $deadline->getTimestamp() : 0,
                'answers' => isset($_POST['answers']), 'video' => isset($_POST['video']),
            ]);
        }
        update_user_meta($student->ID, 'spinach_assigned_' . $exam->ID, $start->getTimestamp());
    }
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('assign')), 303);
    exit;
});

add_action('admin_post_spinach_account', function () {
    if (spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_account');
    $name = isset($_POST['display_name']) && is_string($_POST['display_name']) ? sanitize_text_field(wp_unslash($_POST['display_name'])) : '';
    if ($name === '' || strlen($name) > 250 || is_wp_error(wp_update_user(['ID' => get_current_user_id(), 'display_name' => $name]))) {
        wp_die('نام نمایشی معتبر وارد کنید.', '', ['response' => 400]);
    }
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('settings')), 303);
    exit;
});

add_action('admin_post_spinach_builder_preset', function () {
    if (spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_builder_preset');
    $preset = spinach_quiz_preset();
    update_user_meta(get_current_user_id(), 'spinach_builder_preset', wp_slash($preset));
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('builder')), 303);
    exit;
});

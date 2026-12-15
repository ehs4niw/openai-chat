<?php
defined('ABSPATH') || exit;

add_action('init', function () {
    foreach (['spinach_question', 'spinach_attempt'] as $type) {
        register_post_type($type, ['public' => false, 'show_ui' => false, 'rewrite' => false, 'query_var' => false]);
    }
});

function spinach_quiz_text($field, $length) {
    $value = $_POST[$field] ?? '';
    return is_string($value) ? wp_html_excerpt(sanitize_text_field(wp_unslash($value)), $length) : '';
}

function spinach_quiz_redirect($tab, $query) {
    wp_safe_redirect(add_query_arg($query, spinach_system_panel_url($tab)), 303);
    exit;
}

function spinach_quiz_guard($role, $nonce) {
    if (spinach_system_panel() !== $role) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer($nonce);
}

add_action('admin_post_spinach_save_question', function () {
    spinach_quiz_guard('admin', 'spinach_save_question');
    $id = absint($_POST['question_id'] ?? 0);
    if ($id && (get_post_type($id) !== 'spinach_question' || get_post_status($id) !== 'private')) {
        wp_die('سؤال پیدا نشد.', '', ['response' => 404]);
    }
    $question = [
        'prompt' => spinach_quiz_text('prompt', 500),
        'grade' => spinach_quiz_text('grade', 20),
        'lesson' => spinach_quiz_text('lesson', 120),
        'topic' => spinach_quiz_text('topic', 200),
        'difficulty' => spinach_quiz_text('difficulty', 20),
        'correct' => spinach_quiz_text('correct', 1),
        'options' => [],
    ];
    foreach (range(0, 3) as $index) {
        $question['options'][] = spinach_quiz_text('option_' . $index, 240);
    }
    if (!$question['prompt'] || !$question['lesson'] || !$question['topic']
        || !in_array($question['grade'], ['دهم', 'یازدهم', 'دوازدهم'], true)
        || !in_array($question['difficulty'], ['متوسط', 'دشوار'], true)
        || !in_array($question['correct'], ['0', '1', '2', '3'], true)
        || count(array_unique(array_filter($question['options'], 'strlen'))) !== 4) {
        wp_die('مشخصات سؤال، چهار گزینهٔ متمایز و پاسخ صحیح را وارد کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    $question['correct'] = (int) $question['correct'];
    $saved = wp_insert_post(wp_slash([
        'ID' => $id, 'post_type' => 'spinach_question', 'post_status' => 'private',
        'post_title' => $question['prompt'], 'post_content' => wp_json_encode($question),
    ]), true);
    if (is_wp_error($saved)) {
        wp_die('ذخیرهٔ سؤال انجام نشد.', '', ['response' => 500, 'back_link' => true]);
    }
    spinach_quiz_redirect('question-bank', ['saved' => 1]);
});

function spinach_quiz_questions() {
    return get_posts(['post_type' => 'spinach_question', 'post_status' => 'private', 'numberposts' => -1]);
}

function spinach_quiz_attempt($id, $user_id) {
    $post = $id ? get_post($id) : null;
    return $post && $post->post_type === 'spinach_attempt' && $post->post_status === 'private'
        && (int) $post->post_author === (int) $user_id ? $post : null;
}

function spinach_quiz_preset() {
    $preset = [];
    foreach (['grade' => 20, 'lesson' => 120, 'difficulty' => 20] as $field => $length) {
        $preset[$field] = spinach_quiz_text($field, $length);
    }
    $preset['count'] = min(200, max(1, absint($_POST['count'] ?? 0)));
    $preset['minutes'] = min(240, max(1, absint($_POST['minutes'] ?? 0)));
    $preset['topics'] = [];
    foreach (array_slice((array) ($_POST['topics'] ?? $_POST['topic'] ?? []), 0, 200) as $topic) {
        if (is_string($topic) && trim($topic) !== '') {
            $preset['topics'][] = wp_html_excerpt(sanitize_text_field(wp_unslash($topic)), 200);
        }
    }
    return $preset;
}

function spinach_quiz_matching_questions($preset) {
    $questions = [];
    foreach (spinach_quiz_questions() as $post) {
        $question = json_decode($post->post_content, true);
        if ($question && $question['grade'] === $preset['grade'] && $question['lesson'] === $preset['lesson']
            && (!$preset['topics'] || in_array($question['topic'], $preset['topics'], true))
            && ($preset['difficulty'] === 'ترکیبی' || $question['difficulty'] === $preset['difficulty'])) {
            $questions[] = $question;
        }
    }
    return $questions;
}

add_action('admin_post_spinach_create_quiz', function () {
    spinach_quiz_guard('student', 'spinach_builder_preset');
    $preset = spinach_quiz_preset();
    update_user_meta(get_current_user_id(), 'spinach_builder_preset', wp_slash($preset));

    $questions = spinach_quiz_matching_questions($preset);
    if (count($questions) < $preset['count']) {
        spinach_quiz_redirect('builder', ['available' => count($questions)]);
    }
    shuffle($questions);
    $attempt = wp_insert_post(wp_slash([
        'post_type' => 'spinach_attempt', 'post_status' => 'private',
        'post_author' => get_current_user_id(), 'post_title' => $preset['lesson'],
        'post_content' => wp_json_encode(['settings' => $preset, 'questions' => array_slice($questions, 0, $preset['count'])]),
        'meta_input' => ['_sn_quiz_result' => 'pending'],
    ]), true);
    if (is_wp_error($attempt)) {
        wp_die('ساخت آزمون انجام نشد.', '', ['response' => 500, 'back_link' => true]);
    }
    spinach_quiz_redirect('builder', ['attempt' => $attempt]);
});

function spinach_quiz_remaining($attempt, $minutes) {
    $end = get_post_time('U', true, $attempt) + $minutes * MINUTE_IN_SECONDS;
    $exam = (int) get_post_meta($attempt->ID, '_sn_assigned_exam', true);
    if ($exam) {
        $window = spinach_built_exam_window($attempt->post_author, $exam, $minutes);
        $end = $window ? min($end, $window) : 0;
    }
    return max(0, $end - time());
}

add_action('admin_post_spinach_grade_quiz', function () {
    $id = absint($_POST['attempt'] ?? 0);
    spinach_quiz_guard('student', 'spinach_grade_quiz_' . $id);
    $attempt = spinach_quiz_attempt($id, get_current_user_id());
    if (!$attempt) {
        wp_die('آزمون پیدا نشد.', '', ['response' => 404]);
    }
    $quiz = json_decode($attempt->post_content, true);
    $exam_id = (int) get_post_meta($id, '_sn_assigned_exam', true);
    if ($exam_id && !spinach_built_exam_window($attempt->post_author, $exam_id, $quiz['settings']['minutes'])) {
        wp_die('این آزمون اکنون در دسترس نیست.', '', ['response' => 403]);
    }
    $answers = $_POST['answer'] ?? [];
    $result = ['correct' => 0, 'wrong' => 0, 'blank' => 0, 'expired' => !spinach_quiz_remaining($attempt, $quiz['settings']['minutes'])];
    foreach ($quiz['questions'] as $index => $question) {
        $answer = is_array($answers) ? ($answers[$index] ?? null) : null;
        if ($result['expired'] || !in_array($answer, ['0', '1', '2', '3'], true)) {
            ++$result['blank'];
        } elseif ((int) $answer === $question['correct']) {
            ++$result['correct'];
        } else {
            ++$result['wrong'];
        }
    }
    update_post_meta($id, '_sn_quiz_result', $result, 'pending');
    spinach_quiz_redirect($exam_id ? 'exams' : 'builder', ['attempt' => $id]);
});

add_action('admin_post_spinach_build_exam', function () {
    spinach_quiz_guard('admin', 'spinach_builder_preset');
    $preset = spinach_quiz_preset();
    $title = spinach_quiz_text('exam_title', 160);
    if (!$title) {
        wp_die('عنوان آزمون را وارد کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    $questions = spinach_quiz_matching_questions($preset);
    update_user_meta(get_current_user_id(), 'spinach_admin_builder_preset', wp_slash($preset + ['title' => $title]));
    if (count($questions) < $preset['count']) {
        spinach_quiz_redirect('admin-builder', ['available' => count($questions)]);
    }
    shuffle($questions);
    $exam = wp_insert_post(wp_slash([
        'post_type' => 'spinach_mock_exam', 'post_status' => 'private', 'post_title' => $title,
        'meta_input' => [
            '_sn_built_exam' => ['settings' => $preset, 'questions' => array_slice($questions, 0, $preset['count'])],
            'sn_exam_grade' => $preset['grade'], 'sn_exam_count' => $preset['count'],
            'sn_exam_minutes' => $preset['minutes'], 'sn_exam_type' => 'آزمون آنلاین',
        ],
    ]), true);
    if (is_wp_error($exam)) {
        wp_die('ساخت آزمون انجام نشد.', '', ['response' => 500, 'back_link' => true]);
    }
    spinach_quiz_redirect('assign', ['exam' => $exam, 'built' => 1]);
});

function spinach_built_exam_window($student, $exam, $minutes) {
    $start = (int) get_user_meta($student, 'spinach_assigned_' . $exam, true);
    $rules = spinach_assignment_settings($student, $exam);
    if (!$start || $start > time() || !$rules['active'] || get_post_type($exam) !== 'spinach_mock_exam'
        || get_post_status($exam) !== 'private' || !get_post_meta($exam, '_sn_built_exam', true)) {
        return 0;
    }
    return (int) ($rules['deadline'] ?: ($start + ($rules['duration'] ?: $minutes) * MINUTE_IN_SECONDS));
}

function spinach_built_exam_attempt($student, $exam) {
    $attempts = get_posts([
        'post_type' => 'spinach_attempt', 'post_status' => 'private', 'author' => $student,
        'numberposts' => 1, 'meta_key' => '_sn_assigned_exam', 'meta_value' => $exam,
    ]);
    return $attempts[0] ?? null;
}

add_action('admin_post_spinach_start_assigned_exam', function () {
    $exam = absint($_POST['exam'] ?? 0);
    spinach_quiz_guard('student', 'spinach_start_exam_' . $exam);
    $student = get_current_user_id();
    $quiz = get_post_meta($exam, '_sn_built_exam', true);
    $window = $quiz ? spinach_built_exam_window($student, $exam, $quiz['settings']['minutes']) : 0;
    if (!$window) {
        wp_die('این آزمون اکنون در دسترس نیست.', '', ['response' => 403]);
    }
    $existing = spinach_built_exam_attempt($student, $exam);
    if ($existing) {
        spinach_quiz_redirect('exams', ['attempt' => $existing->ID]);
    }
    if (time() >= $window) {
        wp_die('مهلت آزمون پایان یافته است.', '', ['response' => 403]);
    }
    $lock = 'spinach_exam_start_' . $student . '_' . $exam;
    if (!add_option($lock, '1', '', false)) {
        wp_die('آزمون در حال آماده شدن است. دوباره تلاش کنید.', '', ['response' => 409, 'back_link' => true]);
    }
    try {
        $existing = spinach_built_exam_attempt($student, $exam);
        $rules = spinach_assignment_settings($student, $exam);
        $quiz['settings']['minutes'] = $rules['duration'] ?: $quiz['settings']['minutes'];
        $attempt = $existing ? $existing->ID : wp_insert_post(wp_slash([
            'post_type' => 'spinach_attempt', 'post_status' => 'private', 'post_author' => $student,
            'post_title' => get_the_title($exam), 'post_content' => wp_json_encode($quiz),
            'meta_input' => ['_sn_quiz_result' => 'pending', '_sn_assigned_exam' => $exam],
        ]), true);
    } finally {
        delete_option($lock);
    }
    if (is_wp_error($attempt)) {
        wp_die('شروع آزمون انجام نشد.', '', ['response' => 500, 'back_link' => true]);
    }
    spinach_quiz_redirect('exams', ['attempt' => $attempt]);
});

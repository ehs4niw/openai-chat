<?php
defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_type('spinach_note_entry', ['public' => false, 'show_ui' => false]);
    register_post_type('spinach_class', [
        'label' => 'جلسات کلاس اسپیناچ', 'public' => false, 'show_ui' => true,
        'supports' => ['title', 'editor'], 'menu_icon' => 'dashicons-video-alt3',
        'capabilities' => array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'], 'manage_options'),
    ]);
});

add_action('add_meta_boxes_spinach_class', function () {
    add_meta_box('spinach_class_details', 'برنامه و لینک جلسه', function ($post) {
        wp_nonce_field('spinach_class_details', 'spinach_class_nonce');
        foreach (['start' => ['datetime-local', 'زمان شروع'], 'teacher' => ['text', 'مدرس'], 'join' => ['url', 'لینک کلاس زنده'], 'recording' => ['url', 'لینک ویدیوی ضبط‌شده']] as $key => [$type, $label]) {
            printf('<p><label>%s <input class="widefat" dir="auto" type="%s" name="spinach_class[%s]" value="%s"></label></p>', esc_html($label), esc_attr($type), esc_attr($key), esc_attr(get_post_meta($post->ID, 'spinach_class_' . $key, true)));
        }
    }, 'spinach_class');
});

add_action('save_post_spinach_class', function ($id) {
    $nonce = $_POST['spinach_class_nonce'] ?? '';
    if (!current_user_can('manage_options') || !is_string($nonce) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'spinach_class_details') ||
        wp_is_post_autosave($id) || wp_is_post_revision($id)) {
        return;
    }
    $fields = isset($_POST['spinach_class']) && is_array($_POST['spinach_class']) ? wp_unslash($_POST['spinach_class']) : [];
    foreach (['start', 'teacher', 'join', 'recording'] as $key) {
        $value = isset($fields[$key]) && is_string($fields[$key]) ? $fields[$key] : '';
        $value = in_array($key, ['join', 'recording'], true) ? esc_url_raw($value, ['http','https']) : sanitize_text_field($value);
        if ($key === 'join' && $value !== get_post_meta($id, 'spinach_class_join', true) && get_post_meta($id, '_sn_oc_teacher', true)) {
            update_post_meta($id, '_sn_oc_approval', 'pending');
            update_post_meta($id, '_sn_oc_active', 0);
            delete_post_meta($id, '_sn_oc_approved_at');
            delete_post_meta($id, '_sn_oc_approved_by');
        }
        update_post_meta($id, 'spinach_class_' . $key, $value);
    }
});

// A report card belongs to the student. Never create a public uploads URL.
function spinach_private_report_upload() {
    $file = $_FILES['report_card'] ?? null;
    if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || ($file['error'] ?? null) !== UPLOAD_ERR_OK ||
        !is_uploaded_file($tmp) || !filesize($tmp) || filesize($tmp) > 2 * MB_IN_BYTES) {
        wp_die('فایل معتبر تا دو مگابایت انتخاب کنید.', '', ['response'=>400]);
    }
    $bytes = file_get_contents($tmp);
    $image_header = strncmp($bytes, "\xff\xd8\xff", 3) === 0 || strncmp($bytes, "\x89PNG\r\n\x1a\n", 8) === 0;
    $mime = $image_header && strlen($bytes) > 24 ? wp_get_image_mime($tmp) : false;
    $types = ['image/jpeg'=>'jpg', 'image/png'=>'png'];
    if (strncmp($bytes, '%PDF-', 5) === 0 && strpos(substr($bytes, -1024), '%%EOF') !== false) {
        $type = 'pdf';
    } elseif (isset($types[$mime]) && wp_getimagesize($tmp)) {
        $type = $types[$mime];
    } else {
        wp_die('کارنامه باید از نوع PDF، JPG یا PNG باشد.', '', ['response'=>400]);
    }
    return ['type'=>$type, 'data'=>base64_encode($bytes)];
}

add_action('admin_post_spinach_note_report', function () {
    $id = absint($_GET['entry'] ?? 0);
    $note = $id ? get_post($id) : null;
    if (!$note || $note->post_type !== 'spinach_note_entry' || $note->post_status !== 'private' ||
        (int)$note->post_author !== get_current_user_id() || spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response'=>403]);
    }
    check_admin_referer('spinach_note_report_'.$id);
    $report = get_post_meta($id, '_sn_private_report', true);
    if (!is_array($report) || !in_array($report['type'] ?? '', ['pdf','jpg','png'], true)) {
        wp_die('فایل در دسترس نیست.', '', ['response'=>404]);
    }
    nocache_headers();
    send_nosniff_header();
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="report-'.$id.'.'.$report['type'].'"');
    echo base64_decode($report['data'], true);
    exit;
});

add_action('admin_post_spinach_add_note_entry', function () {
    if (spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_add_note_entry');
    $fields = [];
    foreach (['title' => 120, 'subject' => 80, 'date' => 10, 'score' => 30, 'percent' => 6, 'question_count' => 6, 'body' => 4000] as $key => $limit) {
        $value = isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        $fields[$key] = wp_html_excerpt($key === 'body' ? sanitize_textarea_field($value) : sanitize_text_field($value), $limit);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fields['date'], wp_timezone());
    if (!$fields['title'] || !$date || $date->format('Y-m-d') !== $fields['date'] ||
        ($fields['percent'] !== '' && (!is_numeric($fields['percent']) || (float) $fields['percent'] < 0 || (float) $fields['percent'] > 100))) {
        wp_die('عنوان، تاریخ و درصد معتبر وارد کنید.', '', ['response' => 400]);
    }
    $report = spinach_private_report_upload();
    $id = wp_insert_post(wp_slash([
        'post_type' => 'spinach_note_entry', 'post_status' => 'private',
        'post_author' => get_current_user_id(), 'post_title' => $fields['title'], 'post_content' => $fields['body'],
        'meta_input' => [
            'sn_entry_date' => $fields['date'], 'sn_entry_subject' => $fields['subject'],
            'sn_entry_score' => $fields['score'], 'sn_entry_percent' => $fields['percent'],
            'sn_entry_question_count' => (string) absint($fields['question_count']),
            'sn_entry_type' => ($fields['score'] !== '' || $fields['percent'] !== '') ? 'score' : 'note',
        ],
    ]), true);
    if (is_wp_error($id)) {
        wp_die('یادداشت ذخیره نشد.', '', ['response' => 500]);
    }
    if ($report && !add_post_meta($id, '_sn_private_report', $report, true)) {
        wp_delete_post($id, true);
        wp_die('ذخیرهٔ کارنامه انجام نشد. دوباره تلاش کنید.', '', ['response'=>500]);
    }
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('notebook')), 303);
    exit;
});

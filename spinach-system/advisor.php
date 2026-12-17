<?php
defined('ABSPATH') || exit;

function spinach_system_advisor_url($advisor_id = 0) {
    $url = spinach_system_panel_url('advisor-overview');
    return $advisor_id ? add_query_arg('advisor_id', $advisor_id, $url) : $url;
}

function spinach_system_advisor_students($advisor_id) {
    return get_users([
        'role' => 'spinach_student', 'meta_key' => 'spinach_advisor_id',
        'meta_value' => $advisor_id, 'orderby' => 'display_name',
    ]);
}

function spinach_system_advisor_request_owner($request) {
    $requested = (int) get_post_meta($request->ID, 'spinach_requested_advisor', true);
    if ($requested) {
        return $requested;
    }
    $student = get_userdata((int) $request->post_author);
    if (!$student || !in_array('spinach_student', $student->roles, true)) {
        return 0;
    }
    return (int) get_user_meta($student->ID, 'spinach_advisor_id', true);
}

function spinach_system_advisor_datetime($raw) {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, wp_timezone());
    return $date && $date->format('Y-m-d\TH:i') === $raw ? $date->getTimestamp() : 0;
}

function spinach_public_advisor_times($advisor_id) {
    $times = array_values(array_filter((array) get_user_meta($advisor_id, 'spinach_public_advisor_times', true), static function ($time) {
        return is_numeric($time) && (int) $time > time();
    }));
    if (!$times) {
        return [];
    }
    $booked = get_posts([
        'post_type' => 'spinach_advice_req', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids',
        'meta_query' => [
            ['key' => 'spinach_requested_advisor', 'value' => $advisor_id],
            ['key' => 'spinach_advice_status', 'value' => ['accepted', 'completed'], 'compare' => 'IN'],
            ['key' => 'spinach_advice_appointment', 'value' => $times, 'compare' => 'IN', 'type' => 'NUMERIC'],
        ],
    ]);
    return array_values(array_diff($times, array_map(static function ($id) {
        return (int) get_post_meta($id, 'spinach_advice_appointment', true);
    }, $booked)));

}

add_action('admin_post_spinach_advisor_times', function () {
    $id = isset($_POST['advisor_id']) && is_string($_POST['advisor_id']) ? absint($_POST['advisor_id']) : 0;
    $advisor = get_userdata($id);
    if (!current_user_can('manage_options') || !$advisor || !in_array('spinach_advisor', $advisor->roles, true)) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_advisor_times_' . $id);
    $raw = isset($_POST['public_times']) && is_string($_POST['public_times']) ? trim(wp_unslash($_POST['public_times'])) : '';
    $lines = $raw === '' ? [] : preg_split('/\R/', $raw);
    if (count($lines) > 20) {
        wp_die('حداکثر ۲۰ زمان وارد کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    $times = [];
    foreach ($lines as $line) {
        $timestamp = spinach_system_advisor_datetime(str_replace(' ', 'T', trim($line)));
        if (!$timestamp) {
            wp_die('تاریخ را با قالب YYYY-MM-DD HH:MM وارد کنید.', '', ['response' => 400, 'back_link' => true]);
        }
        if ($timestamp > time()) {
            $times[] = $timestamp;
        }
    }
    sort($times);
    update_user_meta($id, 'spinach_public_advisor_times', array_values(array_unique($times)));
    wp_safe_redirect(add_query_arg('times_saved', '1', spinach_system_advisor_url($id)), 303);
    exit;
});

add_action('admin_post_spinach_schedule_advice', function () {
    $role = spinach_system_panel();
    if (!in_array($role, ['advisor', 'admin'], true)) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    $id = isset($_POST['request_id']) && is_string($_POST['request_id']) ? absint($_POST['request_id']) : 0;
    check_admin_referer('spinach_schedule_advice_' . $id);
    $request = $id ? get_post($id) : null;
    if (!$request || $request->post_type !== 'spinach_advice_req' || $request->post_status !== 'private') {
        wp_die('درخواست معتبر نیست.', '', ['response' => 400]);
    }
    $owner = spinach_system_advisor_request_owner($request);
    if ($role === 'advisor' && $owner !== get_current_user_id()) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    $raw = isset($_POST['appointment']) && is_string($_POST['appointment']) ? wp_unslash($_POST['appointment']) : '';
    $appointment = spinach_system_advisor_datetime($raw);
    $choice = isset($_POST['proposal_choice']) && is_string($_POST['proposal_choice']) ? absint($_POST['proposal_choice']) : 0;
    if ($choice && in_array($choice, array_map('intval', (array) get_post_meta($id, 'spinach_advice_proposals', true)), true)) {
        $appointment = $choice;
    }
    $link = isset($_POST['meeting_url']) && is_string($_POST['meeting_url']) ? esc_url_raw(wp_unslash($_POST['meeting_url']), ['https','http']) : '';
    if (!$appointment || $appointment <= time()) {
        wp_die('یک تاریخ و ساعت معتبر در آینده وارد کنید.', '', ['response' => 400]);
    }
    $current_appointment = (int) get_post_meta($id, 'spinach_advice_appointment', true);
    if (get_post_meta($id, 'spinach_public_booking', true) && $choice && $choice !== $current_appointment && $owner && !in_array($choice, array_map('intval', spinach_public_advisor_times($owner)), true)) {
        wp_die('این زمان دیگر آزاد نیست. زمان دیگری انتخاب کنید.', '', ['response' => 409]);
    }
    if($owner){
        $conflicts=get_posts(['post_type'=>'spinach_advice_req','post_status'=>'private','numberposts'=>-1,'post__not_in'=>[$id],'meta_query'=>[
            ['key'=>'spinach_advice_status','value'=>['accepted','completed'],'compare'=>'IN'],
            ['key'=>'spinach_advice_appointment','value'=>$appointment,'compare'=>'=','type'=>'NUMERIC'],
        ]]);
        foreach($conflicts as $other)if(spinach_system_advisor_request_owner($other)===$owner)wp_die('این زمان برای مشاور رزرو شده است. زمان دیگری انتخاب کنید.','',['response'=>409,'back_link'=>true]);
    }
    update_post_meta($id, 'spinach_advice_appointment', $appointment);
    update_post_meta($id, 'spinach_advice_meeting_url', $link);
    update_post_meta($id, 'spinach_advice_status', 'accepted');
    update_post_meta($id, 'spinach_advice_updated_at', time());
    $return = $role === 'admin' && ($_POST['from_advice'] ?? '') === '1'
        ? spinach_system_panel_url('advice')
        : spinach_system_advisor_url($role === 'admin' ? $owner : 0);
    wp_safe_redirect(add_query_arg('saved', '1', $return), 303);
    exit;
});

add_action('admin_post_spinach_advice_report', static function () {
    $id = isset($_POST['request_id']) && is_string($_POST['request_id']) ? absint($_POST['request_id']) : 0;
    $request = get_post($id);
    $role = spinach_system_panel();
    if (!$request || $request->post_type !== 'spinach_advice_req' || $request->post_status !== 'private' ||
        !in_array($role, ['admin', 'advisor'], true) ||
        ($role === 'advisor' && spinach_system_advisor_request_owner($request) !== get_current_user_id())) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_advice_report_' . $id);
    $status = get_post_meta($id, 'spinach_advice_status', true);
    if (!in_array($status, ['accepted', 'completed'], true)) {
        wp_die('جلسه ابتدا باید تأیید شود.', '', ['response' => 400]);
    }
    $report = isset($_POST['report']) && is_string($_POST['report']) ? trim(sanitize_textarea_field(wp_unslash($_POST['report']))) : '';
    if ($report === '') {
        wp_die('متن گزارش جلسه را وارد کنید.', '', ['response' => 400]);
    }
    update_post_meta($id, 'spinach_advice_report', wp_slash(wp_html_excerpt($report, 3000)));
    update_post_meta($id, 'spinach_advice_status', 'completed');
    $url = $role === 'admin' ? spinach_system_panel_url('advice') : spinach_system_advisor_url();
    wp_safe_redirect(add_query_arg('saved', 1, $url), 303);
    exit;
});

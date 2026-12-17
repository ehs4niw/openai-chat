<?php
defined('ABSPATH') || exit;

function spinach_system_upcoming_assignments() {
    $now = time();
    $students = get_users([
        'role' => 'spinach_student',
        'meta_query' => [['key' => 'spinach_assigned_', 'compare_key' => 'LIKE', 'value' => $now, 'compare' => '>=', 'type' => 'NUMERIC']],
    ]);
    $rows = [];
    foreach ($students as $student) {
        foreach (spinach_system_assigned_exams($student->ID) as [$exam, $start]) {
            if ($start < $now) {
                continue;
            }
            $key = $exam->ID . ':' . $start;
            if (!isset($rows[$key])) {
                $rows[$key] = ['exam' => $exam, 'start' => $start, 'count' => 0];
            }
            $rows[$key]['count']++;
        }
    }
    usort($rows, static function ($a, $b) { return $a['start'] <=> $b['start']; });
    return $rows;
}

add_action('init', function () {
    register_post_type('spinach_advice_req', [
        'public' => false, 'show_ui' => false,
    ]);
});

function spinach_system_advice_requests($user_id = 0, $limit = 15) {
    $args = [
        'post_type' => 'spinach_advice_req',
        'post_status' => 'private',
        'posts_per_page' => $limit,
    ];
    if (spinach_system_panel() !== 'admin') {
        if (!is_user_logged_in()) {
            return [];
        }
        $user_id = get_current_user_id();
    }
    if ($user_id) {
        $args['author'] = $user_id;
    }
    return get_posts($args);
}

function spinach_system_advice_statuses() {
    return ['pending' => 'در انتظار بررسی', 'accepted' => 'تأیید شده', 'completed' => 'برگزار شده', 'closed' => 'لغو یا بسته شده'];
}

add_action('admin_post_spinach_submit_advice', function () {
    if (spinach_system_panel() !== 'student') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_submit_advice');
    $raw = isset($_POST['request']) && is_string($_POST['request']) ? wp_unslash($_POST['request']) : '';
    $request = trim(sanitize_textarea_field($raw));
    $public_booking = ($_POST['public_booking'] ?? '') === '1';
    if ($public_booking && $request === '') {
        $request = 'درخواست رزرو جلسهٔ مشاوره';
    }
    if ($request === '' || strlen($request) > 4000) {
        wp_die('متن درخواست معتبر وارد کنید.', '', ['response' => 400]);
    }
    $existing = spinach_system_advice_requests(get_current_user_id(), 1);
    if ($existing && (int) get_post_time('U', true, $existing[0]) > time() - MINUTE_IN_SECONDS) {
        wp_die('برای ثبت درخواست بعدی یک دقیقه صبر کنید.', '', ['response' => 429]);
    }
    $proposals = [];
    foreach ((array) ($_POST['proposal'] ?? []) as $option) {
        if (is_string($option) && $option !== '') {
            $timestamp = spinach_system_advisor_datetime(wp_unslash($option));
            if ($timestamp <= time() || count($proposals) >= 3) {
                wp_die('حداکثر سه زمان معتبر در آینده وارد کنید.', '', ['response' => 400]);
            }
            $proposals[] = $timestamp;
        }
    }
    $advisor_id = isset($_POST['advisor']) && is_string($_POST['advisor']) ? absint($_POST['advisor']) : 0;
    $advisor = $advisor_id ? get_userdata($advisor_id) : null;
    if ($advisor_id && (!$advisor || !in_array('spinach_advisor', $advisor->roles, true))) {
        wp_die('مشاور انتخاب‌شده معتبر نیست.', '', ['response' => 400]);
    }
    if ($public_booking) {
        $proposals = array_values(array_unique(array_map('absint', array_filter((array) ($_POST['slots'] ?? []), 'is_scalar'))));
        if (!$advisor || !spinach_consultation_profile($advisor_id)['published'] || !$proposals ||
            count($proposals) > 3 || array_diff($proposals, spinach_public_advisor_times($advisor_id)) ||
            (($_POST['intro_session'] ?? '') === '1' && !spinach_consultation_settings()['free'])) {
            wp_die('یک تا سه زمان آزاد از این مشاور انتخاب کنید و دوباره تلاش کنید.', '', ['response' => 400]);
        }
    }
    $id = wp_insert_post(wp_slash([
        'post_type' => 'spinach_advice_req',
        'post_status' => 'private',
        'post_author' => get_current_user_id(),
        'post_title' => 'درخواست مشاوره',
        'post_content' => $request,
        'meta_input' => ['spinach_advice_status' => 'pending', 'spinach_requested_advisor' => $advisor_id, 'spinach_public_booking' => $public_booking ? 1 : 0, 'spinach_advice_intro' => (($_POST['intro_session'] ?? '') === '1' && spinach_consultation_settings()['free']) ? 1 : 0, 'spinach_advice_proposals' => array_values(array_unique($proposals))],
    ]), true);
    if (is_wp_error($id)) {
        wp_die('درخواست ذخیره نشد.', '', ['response' => 500]);
    }
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('advice')), 303);
    exit;
});

add_action('admin_post_spinach_review_advice', function () {
    if (spinach_system_panel() !== 'admin') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    $id = isset($_POST['request_id']) && is_string($_POST['request_id']) ? absint($_POST['request_id']) : 0;
    check_admin_referer('spinach_review_advice_' . $id);
    $request = $id ? get_post($id) : null;
    $status = isset($_POST['status']) && is_string($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
    if (!$request || $request->post_type !== 'spinach_advice_req' || $request->post_status !== 'private' || !isset(spinach_system_advice_statuses()[$status])) {
        wp_die('درخواست یا وضعیت معتبر نیست.', '', ['response' => 400]);
    }
    update_post_meta($id, 'spinach_advice_status', $status);
    if(isset($_POST['advice_mode'])){ $mode=sn_oc_text('advice_mode'); if(in_array($mode,['','online','in-person'],true))update_post_meta($id,'spinach_advice_mode',$mode); }
    wp_safe_redirect(add_query_arg('saved', '1', spinach_system_panel_url('advice')), 303);
    exit;
});

// Administrators may register a pending request on behalf of an existing student.
add_action('admin_post_sn_advice_manual',function(){
 if(!current_user_can('manage_options'))sn_oc_fail();check_admin_referer('sn_advice_manual');
 $student=absint($_POST['student']??0);$advisor=absint($_POST['advisor']??0);$person=get_userdata($advisor);
 $raw=is_string($_POST['request']??null)?wp_unslash($_POST['request']):'';$request=trim(sanitize_textarea_field($raw));
 if(!sn_oc_student($student)||!$person||!in_array('spinach_advisor',$person->roles,true)||$request===''||strlen($request)>4000)wp_die('دانش‌آموز، مشاور و موضوع معتبر الزامی است.','',['back_link'=>true]);
 $proposal=sn_oc_text('proposal');$time=$proposal!==''?spinach_system_advisor_datetime($proposal):0;
 if($proposal!==''&&$time<=time())wp_die('زمان پیشنهادی باید در آینده باشد.','',['back_link'=>true]);
 $mode=sn_oc_text('mode');if(!in_array($mode,['','online','in-person'],true))$mode='';
 $id=wp_insert_post(wp_slash(['post_type'=>'spinach_advice_req','post_status'=>'private','post_author'=>$student,'post_title'=>'درخواست رزرو دستی','post_content'=>$request,'meta_input'=>['spinach_advice_status'=>'pending','spinach_requested_advisor'=>$advisor,'spinach_advice_proposals'=>$time?[$time]:[],'spinach_advice_mode'=>$mode,'spinach_public_booking'=>0]]),true);
 if(is_wp_error($id)||!$id)wp_die('ذخیره درخواست انجام نشد.');
 wp_safe_redirect(add_query_arg('saved',1,spinach_system_panel_url('advice')).'#sn-request-'.$id,303);exit;
});

<?php
defined('ABSPATH') || exit;
$is_admin = spinach_system_panel() === 'admin';
$request_page = isset($_GET['request_page']) && is_string($_GET['request_page']) ? max(1, absint($_GET['request_page'])) : 1;
$query_args = ['post_type'=>'spinach_advice_req','post_status'=>'private','posts_per_page'=>12,'paged'=>$request_page];
if (!$is_admin) {
    $query_args['author'] = $user->ID;
}
$request_status = isset($_GET['request_state']) && is_string($_GET['request_state']) ? sanitize_key($_GET['request_state']) : '';
$request_advisor = isset($_GET['request_advisor']) && is_string($_GET['request_advisor']) ? absint($_GET['request_advisor']) : 0;
$request_name = isset($_GET['request_name']) && is_string($_GET['request_name']) ? sanitize_text_field(wp_unslash($_GET['request_name'])) : '';
if ($is_admin) {
    if (isset(spinach_system_advice_statuses()[$request_status])) {
        $query_args['meta_query'][] = ['key'=>'spinach_advice_status','value'=>$request_status];
    }
    if ($request_advisor) {
        $query_args['meta_query'][] = ['key'=>'spinach_requested_advisor','value'=>$request_advisor];
    }
    if ($request_name !== '') {
        $query_args['author__in'] = get_users(['search'=>'*' . $request_name . '*','search_columns'=>['display_name'],'fields'=>'ID']) ?: [0];
    }
}
$query = new WP_Query($query_args);
$statuses = spinach_system_advice_statuses();
if ($is_admin) { require __DIR__.'/advice-admin.php'; return; }
?>
<section class="sn-student-card sn-advice-sessions" id="sn-advice-request">
    <h2><?php echo $is_admin ? 'مدیریت درخواست‌های مشاوره' : 'درخواست مشاوره'; ?></h2>
    <?php if ($is_admin) :
        $start = current_datetime()->setTime(0, 0);
        $base = ['post_type'=>'spinach_advice_req','post_status'=>'private','posts_per_page'=>1,'fields'=>'ids'];
        $pending_count = new WP_Query($base + ['meta_query'=>[['key'=>'spinach_advice_status','value'=>'pending']]]);
        $today_count = new WP_Query($base + ['meta_query'=>[
            ['key'=>'spinach_advice_status','value'=>'accepted'],
            ['key'=>'spinach_advice_appointment','value'=>[$start->getTimestamp(), $start->modify('+1 day')->getTimestamp() - 1],'compare'=>'BETWEEN','type'=>'NUMERIC'],
        ]]);
        $future_count = new WP_Query($base + ['meta_query'=>[
            ['key'=>'spinach_advice_status','value'=>'accepted'],
            ['key'=>'spinach_advice_appointment','value'=>time(),'compare'=>'>=','type'=>'NUMERIC'],
        ]]);
        ?>
        <div class="sn-advisor-metrics">
            <?php foreach (['در انتظار بررسی'=>$pending_count,'جلسات امروز'=>$today_count,'جلسات پیش‌رو'=>$future_count] as $label => $metric) : ?>
                <div class="sn-student-card sn-advisor-metric"><strong><?php echo esc_html(number_format_i18n($metric->found_posts)); ?></strong> <?php echo esc_html($label); ?></div>
            <?php endforeach; ?>
        </div>
        <form class="sn-admin-filter" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="advice">
            <input name="request_name" aria-label="نام دانش‌آموز" placeholder="نام دانش‌آموز" value="<?php echo esc_attr($request_name); ?>">
            <?php wp_dropdown_users(['name'=>'request_advisor','role'=>'spinach_advisor','selected'=>$request_advisor,'show_option_none'=>'همهٔ مشاوران','option_none_value'=>0]); ?>
            <select name="request_state" aria-label="وضعیت درخواست"><option value="">همهٔ وضعیت‌ها</option>
                <?php foreach ($statuses as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($request_status, $key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
            </select><button class="sn-student-button">فیلتر</button>
        </form>
    <?php endif; ?>
    <?php if (!$is_admin && spinach_system_panel() === 'student') : ?>
        <form class="sn-workspace-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('spinach_submit_advice'); ?>
            <input type="hidden" name="action" value="spinach_submit_advice">
            <?php $selected_advisor = isset($_GET['advisor']) && is_string($_GET['advisor']) ? absint($_GET['advisor']) : 0; ?>
            <label>مشاور <select name="advisor"><option value="0">انتخاب مشاور (اختیاری)</option>
                <?php foreach (get_users(['role' => 'spinach_advisor', 'orderby' => 'display_name']) as $person) : ?>
                    <option value="<?php echo esc_attr($person->ID); ?>" <?php selected($selected_advisor, $person->ID); ?>><?php echo esc_html($person->display_name); ?></option>
                <?php endforeach; ?>
            </select></label>
            <?php if (($_GET['intro_session'] ?? '') === '1' && spinach_consultation_settings()['free']) : ?>
                <p>درخواست جلسهٔ معارفهٔ رایگان</p>
                <input type="hidden" name="intro_session" value="1">
            <?php endif; ?>
            <label>موضوع یا توضیحات <textarea rows="3" name="request" maxlength="900" required></textarea></label>
            <fieldset><legend>زمان‌های پیشنهادی جلسه (اختیاری)</legend>
                <?php
                $picked = isset($_GET['slot']) && is_string($_GET['slot']) ? absint($_GET['slot']) : 0;
                $prefill = $selected_advisor && in_array($picked, array_map('intval', spinach_public_advisor_times($selected_advisor)), true)
                    ? wp_date('Y-m-d\TH:i', $picked) : '';
                for ($slot = 1; $slot <= 3; $slot++) : ?>
                    <label>زمان <?php echo esc_html(number_format_i18n($slot)); ?><input type="datetime-local" name="proposal[]" value="<?php echo esc_attr($slot === 1 ? $prefill : ''); ?>"></label>
                <?php endfor; ?>
            </fieldset>
            <button class="sn-workspace-primary">ثبت درخواست</button>
        </form>
    <?php endif; ?>
    <?php if (!$query->posts) : ?><p class="sn-student-empty">درخواستی برای نمایش وجود ندارد.</p><?php endif; ?>
    <?php foreach ($query->posts as $request) :
        $status = get_post_meta($request->ID, 'spinach_advice_status', true);
        $sender = $is_admin ? get_userdata($request->post_author) : null;
        ?>
        <article class="sn-student-card sn-request-row" id="sn-request-<?php echo esc_attr($request->ID); ?>">
            <h3><?php echo esc_html($sender ? $sender->display_name : 'درخواست مشاوره'); ?></h3>
            <small><?php echo esc_html(get_the_date('j F Y', $request)); ?> · <?php echo esc_html($statuses[$status] ?? $statuses['pending']); ?></small>
            <?php $requested_advisor = get_userdata((int) get_post_meta($request->ID, 'spinach_requested_advisor', true)); ?>
            <?php if ($requested_advisor) : ?><p>مشاور انتخاب‌شده: <?php echo esc_html($requested_advisor->display_name); ?></p><?php endif; ?>
            <p><?php echo nl2br(esc_html($request->post_content)); ?></p>
            <?php $appointment = (int) get_post_meta($request->ID, 'spinach_advice_appointment', true); ?>
            <?php if ($appointment && $status === 'accepted') : ?>
                <p>زمان جلسه: <?php echo esc_html(wp_date('l j F، H:i', $appointment)); ?></p>
                <?php $meeting = get_post_meta($request->ID, 'spinach_advice_meeting_url', true); if ($meeting) : ?><a class="sn-student-button" href="<?php echo esc_url($meeting); ?>">ورود به جلسه</a><?php endif; ?>
            <?php endif; ?>
            <?php $report = get_post_meta($request->ID, 'spinach_advice_report', true); if ($report) : ?><details><summary>گزارش جلسه</summary><p><?php echo nl2br(esc_html($report)); ?></p></details><?php endif; ?>
            <?php if (get_post_meta($request->ID, 'spinach_advice_intro', true)) : ?><p>جلسهٔ معارفهٔ رایگان</p><?php endif; ?>
            <?php if ($is_admin) : ?>
                <form class="sn-workspace-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('spinach_review_advice_' . $request->ID); ?>
                    <input type="hidden" name="action" value="spinach_review_advice">
                    <input type="hidden" name="request_id" value="<?php echo esc_attr($request->ID); ?>">
                    <label>وضعیت <select name="status"><?php foreach ($statuses as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
                    <button class="sn-workspace-primary">ذخیرهٔ وضعیت</button>
                </form>
                <form class="sn-workspace-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('spinach_schedule_advice_' . $request->ID); ?>
                    <input type="hidden" name="action" value="spinach_schedule_advice">
                    <input type="hidden" name="request_id" value="<?php echo esc_attr($request->ID); ?>">
                    <input type="hidden" name="from_advice" value="1">
                    <?php foreach ((array) get_post_meta($request->ID, 'spinach_advice_proposals', true) as $time) : if ((int) $time > 0) : ?>
                        <small>زمان پیشنهادی: <?php echo esc_html(wp_date('l j F، H:i', (int) $time)); ?></small>
                    <?php endif; endforeach; ?>
                    <label>زمان جلسه <input type="datetime-local" name="appointment" required value="<?php echo esc_attr($appointment ? wp_date('Y-m-d\TH:i', $appointment) : ''); ?>"></label>
                    <label>پیوند جلسه <input type="url" name="meeting_url" value="<?php echo esc_attr(get_post_meta($request->ID, 'spinach_advice_meeting_url', true)); ?>"></label>
                    <button class="sn-workspace-primary">تأیید زمان جلسه</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($query->max_num_pages > 1) : ?>
        <nav class="sn-workspace-nav" aria-label="صفحه‌های درخواست‌ها">
            <?php if ($request_page > 1) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['request_page'=>$request_page - 1,'request_name'=>$request_name,'request_state'=>$request_status,'request_advisor'=>$request_advisor], spinach_system_panel_url('advice'))); ?>">قبلی</a><?php endif; ?>
            <?php if ($request_page < $query->max_num_pages) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['request_page'=>$request_page + 1,'request_name'=>$request_name,'request_state'=>$request_status,'request_advisor'=>$request_advisor], spinach_system_panel_url('advice'))); ?>">بعدی</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php
defined('ABSPATH') || exit;
$manager = spinach_system_panel() === 'admin';
$advisor_id = $manager ? (isset($_GET['advisor_id']) && is_string($_GET['advisor_id']) ? absint($_GET['advisor_id']) : 0) : get_current_user_id();
$advisor = $advisor_id ? get_userdata($advisor_id) : false;
if ($advisor_id && (!$advisor || !in_array('spinach_advisor', $advisor->roles, true))) {
    wp_die('مشاور انتخاب‌شده پیدا نشد.', '', ['response' => 404]);
}
$students = $advisor ? spinach_system_advisor_students($advisor_id) : [];
$ids = array_map('intval', wp_list_pluck($students, 'ID'));
$request_page = isset($_GET['request_page']) && is_string($_GET['request_page']) ? max(1, absint($_GET['request_page'])) : 1;
$request_base = ['post_type' => 'spinach_advice_req', 'post_status' => 'private', 'fields' => 'ids', 'numberposts' => -1];
$direct = $advisor ? get_posts($request_base + ['meta_key' => 'spinach_requested_advisor', 'meta_value' => $advisor_id]) : [];
$legacy = $ids ? get_posts($request_base + ['author__in' => $ids, 'meta_query' => ['relation' => 'OR',
    ['key' => 'spinach_requested_advisor', 'compare' => 'NOT EXISTS'],
    ['key' => 'spinach_requested_advisor', 'value' => '0'],
]]) : [];
$scope = ['post_type' => 'spinach_advice_req', 'post_status' => 'private', 'post__in' => array_merge($direct, $legacy) ?: [0]];
$request_filter = isset($_GET['request_state']) && is_string($_GET['request_state']) ? sanitize_key($_GET['request_state']) : '';
$request_search = isset($_GET['request_name']) && is_string($_GET['request_name']) ? sanitize_text_field(wp_unslash($_GET['request_name'])) : '';
$filtered = $scope;
if (isset(spinach_system_advice_statuses()[$request_filter])) {
    $filtered['meta_query'] = [['key'=>'spinach_advice_status','value'=>$request_filter]];
}
if ($request_search !== '') {
    $filtered['author__in'] = get_users(['search'=>'*' . $request_search . '*','search_columns'=>['display_name'],'fields'=>'ID']) ?: [0];
}
$request_query = new WP_Query($filtered + ['posts_per_page' => 12, 'paged' => $request_page]);
$requests = $request_query->posts;
$pending = new WP_Query($scope + ['meta_key'=>'spinach_advice_status','meta_value'=>'pending','fields'=>'ids','posts_per_page'=>1]);
$session_query = new WP_Query($scope + ['posts_per_page' => 12, 'meta_key' => 'spinach_advice_appointment', 'orderby' => 'meta_value_num', 'order' => 'ASC',
    'meta_query' => [
        ['key'=>'spinach_advice_appointment','value'=>current_datetime()->setTime(0,0)->getTimestamp(),'compare'=>'>=','type'=>'NUMERIC'],
        ['key'=>'spinach_advice_status','value'=>'accepted'],
    ],
]);
$sessions = $session_query ? $session_query->posts : [];
$today = wp_date('Y-m-d');
$today_count = 0;
$done = $tasks = 0;
$totals = [];
$student_minutes = [];
foreach ($students as $student) {
    $days = spinach_system_study_days($student->ID);
    $student_minutes[$student->ID] = array_sum($days);
    foreach ($days as $date => $minutes) {
        $totals[$date] = ($totals[$date] ?? 0) + $minutes;
    }
    $plan = get_user_meta($student->ID, 'spinach_plan_' . $today, true);
    foreach (is_array($plan) ? $plan : [] as $item) {
        $tasks++;
        $done += empty($item['done']) ? 0 : 1;
    }
}
foreach ($sessions as $session) {
    $start = (int) get_post_meta($session->ID, 'spinach_advice_appointment', true);
    if (wp_date('Y-m-d', $start) === $today) $today_count++;
}
$progress = $tasks ? round(100 * $done / $tasks) : null;
$locale_status = spinach_system_advice_statuses();
$request_view = isset($_GET['request_page']) || isset($_GET['request_state']) || ($_GET['sn_section'] ?? '') === 'requests';
$tab = $request_view ? 'advisor-requests' : 'advisor-overview';
$overview_url = $manager ? add_query_arg('advisor_id', $advisor_id, spinach_system_panel_url('advisor-overview')) : spinach_system_advisor_url();
$request_url = add_query_arg('sn_section','requests',$overview_url);
$links = [
    'advisor-overview' => [spinach_system_advisor_url(), 'laptop', 'داشبورد'],
    'advisor-requests' => [$request_url, 'calendar-alt', 'درخواست‌های معارفه'],
    'advisor-students' => ['#advisor-students', 'groups', 'دانش‌آموزان من'],
    'advisor-plan' => ['#advisor-study', 'list', 'برنامه و گزارش مطالعه'],
    'advisor-sessions' => ['#advisor-sessions', 'video-alt3', 'جلسات مشاوره'],
    'advisor-results' => ['#advisor-results', 'clipboard', 'تحلیل آزمون‌ها'],
];
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('spinach-student-body spinach-advisor-body'); ?>>
<?php wp_body_open(); ?>
<?php require __DIR__ . '/panel-header.php'; ?>
<div class="sn-student-layout">
    <aside class="sn-student-sidebar"><?php require __DIR__ . '/workspace-menu.php'; ?></aside>
    <main class="sn-student-main sn-advisor-main <?php if ($request_view) echo 'sn-request-view'; ?>">
        <header class="sn-advisor-heading">
            <div><h1><?php echo $request_view ? 'درخواست‌های جلسهٔ معارفه' : 'داشبورد مشاور'; ?></h1><?php if ($advisor) : ?><p><?php echo esc_html($advisor->display_name); ?></p><?php endif; ?></div>
            <time datetime="<?php echo esc_attr($today); ?>"><?php spinach_system_admin_icon('calendar-alt'); ?> <?php echo esc_html(wp_date('l j F Y')); ?></time>
        </header>
        <?php if ($manager) : ?>
            <section class="sn-student-card sn-advisor-switch"><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('manage-advisors')); ?>">فهرست مشاوران</a>
                <form method="get" action="<?php echo esc_url(home_url('/')); ?>">
                    <input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="advisor-overview"><input type="hidden" name="sn_section" value="requests">
                    <label for="advisor_id">انتخاب مشاور</label>
                    <?php wp_dropdown_users(['role'=>'spinach_advisor','name'=>'advisor_id','show_option_none'=>'انتخاب کنید','option_none_value'=>0,'selected'=>$advisor_id]); ?>
                    <button class="sn-student-button">نمایش</button>
                </form>
            </section>
        <?php endif; ?>
        <?php if (!$advisor) : ?><p class="sn-student-empty">برای دیدن فعالیت‌ها، یک مشاور انتخاب کن.</p>
        <?php else : ?>
            <?php if (($_GET['saved'] ?? '') === '1') : ?><p class="sn-workspace-status" role="status">زمان جلسه ذخیره شد.</p><?php endif; ?>
            <?php if ($manager) : ?>
                <section class="sn-student-card"><h2>زمان‌های قابل رزرو در سایت</h2>
                    <?php if (($_GET['times_saved'] ?? '') === '1') : ?><p role="status">زمان‌ها ذخیره شدند.</p><?php endif; ?>
                    <form class="sn-workspace-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('spinach_advisor_times_' . $advisor_id); ?>
                        <input type="hidden" name="action" value="spinach_advisor_times">
                        <input type="hidden" name="advisor_id" value="<?php echo esc_attr($advisor_id); ?>">
                        <label>هر زمان در یک خط (YYYY-MM-DD HH:MM)
                            <textarea name="public_times" dir="ltr" rows="3"><?php echo esc_textarea(implode("\n", array_map(static function ($time) { return wp_date('Y-m-d H:i', (int) $time); }, (array) get_user_meta($advisor_id, 'spinach_public_advisor_times', true)))); ?></textarea>
                        </label>
                        <button class="sn-workspace-primary">ذخیرهٔ زمان‌ها</button>
                    </form>
                </section>
            <?php endif; ?>
            <div class="sn-advisor-metrics">
                <?php foreach ([
                    ['calendar-alt', 'انجام برنامهٔ امروز', $progress === null ? '—' : number_format_i18n($progress) . '٪', '#advisor-study'],
                    ['groups', 'دانش‌آموزان مرتبط', number_format_i18n(count($students)), '#advisor-students'],
                    ['video-alt3', 'جلسات امروز', number_format_i18n($today_count), '#advisor-sessions'],
                    ['comment', 'درخواست‌های در انتظار', number_format_i18n($pending ? $pending->found_posts : 0), $request_url],
                ] as [$icon, $label, $value, $anchor]) : ?>
                    <a class="sn-student-card sn-advisor-metric" href="<?php echo esc_url($anchor); ?>"><span><?php spinach_system_admin_icon($icon); ?></span><div><strong><?php echo esc_html($value); ?></strong><small><?php echo esc_html($label); ?></small></div></a>
                <?php endforeach; ?>
            </div>
            <div class="sn-advisor-pair sn-request-pair">
                <section class="sn-student-card" id="advisor-requests">
                    <h2><?php spinach_system_admin_icon('comment'); ?> درخواست‌های جلسهٔ معارفه</h2>
                    <form class="sn-admin-filter" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                        <input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="advisor-overview"><input type="hidden" name="sn_section" value="requests">
                        <?php if ($manager) : ?><input type="hidden" name="advisor_id" value="<?php echo esc_attr($advisor_id); ?>"><?php endif; ?>
                        <input name="request_name" aria-label="نام دانش‌آموز" placeholder="جست‌وجوی نام دانش‌آموز" value="<?php echo esc_attr($request_search); ?>">
                        <select name="request_state" aria-label="وضعیت درخواست"><option value="">همهٔ درخواست‌ها</option>
                            <?php foreach ($locale_status as $value => $label) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected($request_filter, $value); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                        </select><button class="sn-student-button">فیلتر</button>
                    </form>
                    <?php if (!$requests) : ?><p class="sn-student-empty">درخواستی برای نمایش پیدا نشد.</p><?php endif; ?>
                    <?php foreach ($requests as $request) :
                        $student = get_userdata($request->post_author);
                        $state = get_post_meta($request->ID, 'spinach_advice_status', true) ?: 'pending';
                        $appointment = (int) get_post_meta($request->ID, 'spinach_advice_appointment', true);
                        $meeting = get_post_meta($request->ID, 'spinach_advice_meeting_url', true);
                        ?>
                        <article class="sn-advisor-request">
                            <div class="sn-request-person"><?php if ($student) echo get_avatar($student->ID, 48); ?><strong><?php echo esc_html($student ? $student->display_name : 'دانش‌آموز'); ?></strong></div>
                            <div><span class="sn-advisor-state"><?php echo esc_html($locale_status[$state] ?? $locale_status['pending']); ?></span>
                                <?php if ($appointment) : ?><p><?php echo esc_html(wp_date('l j F، H:i', $appointment)); ?></p><?php endif; ?>
                                <?php if ($meeting && $state === 'accepted') : ?><a class="sn-student-button" href="<?php echo esc_url($meeting); ?>">ورود به جلسه</a><?php endif; ?>
                            </div>
                            <?php if (in_array($state, ['pending','accepted'], true)) : ?>
                            <form method="post" class="sn-workspace-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('spinach_schedule_advice_' . $request->ID); ?>
                                <input type="hidden" name="action" value="spinach_schedule_advice"><input type="hidden" name="request_id" value="<?php echo esc_attr($request->ID); ?>">
                                <div class="sn-advisor-proposals">
                                <?php foreach ((array) get_post_meta($request->ID, 'spinach_advice_proposals', true) as $time) : if ((int) $time <= time()) continue; ?>
                                    <label><input type="radio" name="proposal_choice" value="<?php echo esc_attr((int) $time); ?>"><?php echo esc_html(wp_date('j F، H:i', (int) $time)); ?></label>
                                <?php endforeach; ?>
                                </div>
                                <details><summary>تنظیم زمان و لینک جلسه</summary>
                                    <label>زمان جلسه <input name="appointment" type="datetime-local" value="<?php echo esc_attr($appointment ? wp_date('Y-m-d\TH:i', $appointment) : ''); ?>"></label>
                                    <label>لینک جلسه <input name="meeting_url" type="url" value="<?php echo esc_attr($meeting); ?>"></label>
                                </details>
                                <button class="sn-workspace-primary">تأیید زمان</button>
                            </form>
                            <?php endif; ?>
                            <?php if (in_array($state, ['accepted','completed'], true)) : ?>
                                <details><summary><?php echo $state === 'completed' ? 'مشاهدهٔ گزارش جلسه' : 'ثبت گزارش جلسه'; ?></summary>
                                    <form method="post" class="sn-workspace-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <?php wp_nonce_field('spinach_advice_report_' . $request->ID); ?>
                                        <input type="hidden" name="action" value="spinach_advice_report"><input type="hidden" name="request_id" value="<?php echo esc_attr($request->ID); ?>">
                                        <textarea name="report" maxlength="3000" aria-label="گزارش جلسه" required><?php echo esc_textarea(get_post_meta($request->ID, 'spinach_advice_report', true)); ?></textarea>
                                        <button class="sn-workspace-primary">ذخیرهٔ گزارش و پایان جلسه</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    <?php if ($request_query && $request_query->max_num_pages > 1) : ?><nav class="sn-workspace-nav" aria-label="صفحه‌های درخواست‌ها">
                        <?php foreach ([-1 => 'قبلی', 1 => 'بعدی'] as $delta => $label) : $target = $request_page + $delta; if ($target < 1 || $target > $request_query->max_num_pages) continue; ?>
                            <a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['request_page' => $target, 'request_name' => $request_search, 'request_state' => $request_filter], spinach_system_advisor_url($manager ? $advisor_id : 0)) . '#advisor-requests'); ?>"><?php echo esc_html($label); ?></a>
                        <?php endforeach; ?>
                    </nav><?php endif; ?>
                </section>
                <section class="sn-student-card" id="advisor-sessions">
                    <h2><?php spinach_system_admin_icon('video-alt3'); ?> جلسات امروز و پیش‌رو</h2>
                    <?php if (!$sessions) : ?><p class="sn-student-empty">جلسهٔ زمان‌بندی‌شده‌ای وجود ندارد.</p><?php endif; ?>
                    <?php foreach ($sessions as $session) :
                        $start = (int) get_post_meta($session->ID, 'spinach_advice_appointment', true);
                        $meeting_url = get_post_meta($session->ID, 'spinach_advice_meeting_url', true);
                        $student = get_userdata($session->post_author);
                        ?>
                        <div class="sn-advisor-session"><strong><?php echo esc_html($student ? $student->display_name : 'دانش‌آموز'); ?></strong><time><?php echo esc_html(wp_date('l j F، H:i', $start)); ?></time>
                        <?php if ($meeting_url) : ?><a class="sn-student-button" href="<?php echo esc_url($meeting_url); ?>">ورود به جلسه</a><?php endif; ?></div>
                    <?php endforeach; ?>
                </section>
            </div>
            <div class="sn-advisor-pair">
                <section class="sn-student-card" id="advisor-study"><h2><?php spinach_system_admin_icon('list'); ?> روند مطالعهٔ دانش‌آموزان</h2>
                    <?php if ($totals) : ?><?php spinach_system_study_history($totals); ?><?php else : ?><p class="sn-student-empty">گزارشی برای این مشاور وجود ندارد.</p><?php endif; ?>
                </section>
                <section class="sn-student-card"><h2>وضعیت برنامهٔ امروز</h2>
                    <div class="sn-analysis-ring" style="--sn-score:<?php echo esc_attr($progress ?? 0); ?>%"><?php echo esc_html($progress === null ? '—' : number_format_i18n($progress) . '٪'); ?></div>
                    <p class="sn-report-caption"><?php echo esc_html(number_format_i18n($done) . ' از ' . number_format_i18n($tasks) . ' کار انجام شده'); ?></p>
                </section>
            </div>
            <div class="sn-advisor-pair">
                <section class="sn-student-card" id="advisor-students"><h2><?php spinach_system_admin_icon('groups'); ?> دانش‌آموزان و گزارش فردی</h2>
                    <?php foreach ($students as $student) : ?><details class="sn-advisor-session"><summary><?php echo esc_html($student->display_name); ?> · <?php echo esc_html(number_format_i18n($student_minutes[$student->ID])); ?> دقیقه</summary><?php spinach_system_study_history(spinach_system_study_days($student->ID)); require __DIR__ . '/planner-advisor.php'; ?></details><?php endforeach; ?>
                    <?php if (!$students) : ?><p class="sn-student-empty">هنوز دانش‌آموزی به این مشاور متصل نشده است.</p><?php endif; ?>
                </section>
                <section class="sn-student-card" id="advisor-results"><h2><?php spinach_system_admin_icon('clipboard'); ?> آخرین نتایج آزمون‌ها</h2><p class="sn-student-empty">نتیجهٔ نمره‌گذاری‌شده‌ای برای نمایش وجود ندارد.</p></section>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php wp_footer(); ?>
</body>
</html>

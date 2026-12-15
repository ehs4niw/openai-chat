<?php
defined('ABSPATH') || exit;
$today_date = current_datetime()->setTime(0, 0);
$requested_week = spinach_planner_date($_GET['week'] ?? null);
$week = spinach_planner_week($requested_week && $requested_week >= $today_date->modify('-1 year') && $requested_week <= $today_date->modify('+1 year') ? $requested_week : $today_date);
$week_start = $week->format('Y-m-d');
$source = ($_GET['source'] ?? '') === 'advisor' ? 'advisor' : 'personal';
$plan_key = $source === 'advisor' ? 'spinach_advisor_plan_' : 'spinach_plan_';
$planner_url = static function ($date, $plan_source) {
    return add_query_arg(['week' => $date, 'source' => $plan_source], spinach_system_panel_url('plan'));
};
$calendar = $subjects = $events = [];
$tasks_total = $done_total = 0;
for ($offset = 0; $offset < 7; $offset++) {
    $day = $week->modify("+$offset days");
    $key = $day->format('Y-m-d');
    $tasks = (array) (get_user_meta($user->ID, $plan_key . $key, true) ?: []);
    $calendar[] = [$day, spinach_planner_minutes($user->ID, $key), $tasks];
    $tasks_total += count($tasks);
    $done_total += count(array_filter(array_column($tasks, 'done')));
    foreach (spinach_planner_entries($user->ID, $key) as $entry) {
        $subject = $entry['subject'];
        $subjects[$subject] = ($subjects[$subject] ?? 0) + $entry['minutes'];
    }
}
$weekly_minutes = array_column($calendar, 1);
$weekly_total = array_sum($weekly_minutes);
$scale = max(60, max($weekly_minutes));
$completion = $tasks_total ? round(100 * $done_total / $tasks_total) : 0;
$unclassified = $weekly_total - array_sum($subjects);
if ($unclassified > 0) {
    $subjects['بدون درس مشخص'] = ($subjects['بدون درس مشخص'] ?? 0) + $unclassified;
}
arsort($subjects);
$monthly = [];
$month_days = 30;
for ($offset = 0; $offset < $month_days; $offset++) {
    $monthly[] = spinach_planner_minutes($user->ID, $today_date->modify("-$offset days")->format('Y-m-d'));
}
foreach (spinach_system_assigned_exams($user->ID) as [$exam, $start]) {
    if ($start >= time() && spinach_assignment_settings($user->ID, $exam->ID)['active']) {
        $events[] = [$start, $exam->post_title, spinach_system_panel_url('exams')];
    }
}
$sessions = get_posts([
    'post_type' => 'spinach_advice_req', 'post_status' => 'private', 'author' => $user->ID,
    'numberposts' => 5, 'meta_key' => 'spinach_advice_appointment', 'orderby' => 'meta_value_num', 'order' => 'ASC',
    'meta_query' => [
        ['key' => 'spinach_advice_status', 'value' => 'accepted'],
        ['key' => 'spinach_advice_appointment', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC'],
    ],
]);
foreach ($sessions as $session) {
    $events[] = [(int) get_post_meta($session->ID, 'spinach_advice_appointment', true), 'جلسهٔ مشاوره', spinach_system_panel_url('advice')];
}
usort($events, static function ($a, $b) { return $a[0] <=> $b[0]; });
$events_by_day = [];
foreach ($events as $event) {
    $events_by_day[wp_date('Y-m-d', $event[0])][] = $event;
}
$today_key = $today_date->format('Y-m-d');
?>
<div class="sn-planner">
    <header class="sn-planner-header">
        <h1><?php spinach_system_admin_icon('calendar-alt'); ?> <?php echo $tab==="study"?"دفتر برنامه‌ریزی رایگان":"برنامه و مطالعه"; ?></h1>
        <p>برنامهٔ هفتگی، ثبت و تحلیل ساعت مطالعه</p>
    </header>
    <div class="sn-planner-layout">
        <div class="sn-planner-main">
            <div class="sn-planner-toolbar">
                <nav aria-label="انتخاب هفته">
                    <a class="sn-student-button" aria-label="هفتهٔ قبل" href="<?php echo esc_url($planner_url($week->modify('-7 days')->format('Y-m-d'), $source)); ?>">›</a>
                    <time datetime="<?php echo esc_attr($week_start); ?>"><?php echo esc_html(wp_date('j F', $week->getTimestamp()) . ' تا ' . wp_date('j F', $week->modify('+6 days')->getTimestamp())); ?></time>
                    <a class="sn-student-button" aria-label="هفتهٔ بعد" href="<?php echo esc_url($planner_url($week->modify('+7 days')->format('Y-m-d'), $source)); ?>">‹</a>
                </nav>
                <nav aria-label="نوع برنامه">
                    <?php foreach (['personal' => 'برنامهٔ من', 'advisor' => 'برنامهٔ مشاور'] as $key => $label) : ?>
                        <a class="sn-student-button" <?php if ($key === $source) echo 'aria-current="page"'; ?> href="<?php echo esc_url($planner_url($week_start, $key)); ?>"><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                    <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('notebook')); ?>">دفترچهٔ شخصی</a>
                </nav>
            </div>
            <section class="sn-student-card sn-planner-calendar" aria-label="تقویم هفتگی">
                <?php foreach ($calendar as [$day, $minutes, $tasks]) : $key = $day->format('Y-m-d'); ?>
                    <article class="sn-planner-day<?php if ($key === $today_key) echo ' is-today'; ?>">
                        <h2><?php echo esc_html(wp_date('l', $day->getTimestamp())); ?></h2>
                        <time datetime="<?php echo esc_attr($key); ?>"><?php echo esc_html(wp_date('j F', $day->getTimestamp())); ?></time>
                        <div class="sn-planner-tasks">
                            <?php foreach ($tasks as $index => $task) : ?>
                                <form method="post" action="<?php echo esc_url($action); ?>">
                                    <?php wp_nonce_field('spinach_planner_update'); ?>
                                    <input type="hidden" name="action" value="spinach_planner_update"><input type="hidden" name="operation" value="toggle">
                                    <input type="hidden" name="date" value="<?php echo esc_attr($key); ?>"><input type="hidden" name="source" value="<?php echo esc_attr($source); ?>">
                                    <input type="hidden" name="index" value="<?php echo esc_attr($index); ?>"><input type="hidden" name="task_text" value="<?php echo esc_attr($task['text']); ?>">
                                    <input type="hidden" name="done" value="<?php echo empty($task['done']) ? '1' : '0'; ?>">
                                    <button class="sn-planner-task" aria-pressed="<?php echo empty($task['done']) ? 'false' : 'true'; ?>">
                                        <span aria-hidden="true"><?php echo empty($task['done']) ? '□' : '✓'; ?></span>
                                        <span><?php if (!empty($task['subject'])) : ?><strong><?php echo esc_html($task['subject']); ?></strong><?php endif; ?><?php echo esc_html($task['text']); ?>
                                        <?php if (!empty($task['minutes'])) : ?><small>هدف <?php echo esc_html(number_format_i18n($task['minutes'])); ?> دقیقه</small><?php endif; ?></span>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                            <?php foreach ($events_by_day[$key] ?? [] as [$timestamp, $title, $href]) : ?>
                                <a class="sn-planner-task" href="<?php echo esc_url($href); ?>"><?php echo esc_html($title . ' · ' . wp_date('H:i', $timestamp)); ?></a>
                            <?php endforeach; ?>
                            <?php if (!$tasks && empty($events_by_day[$key])) : ?><small>فعالیتی ثبت نشده</small><?php endif; ?>
                        </div>
                        <strong class="sn-planner-minutes"><?php echo esc_html(number_format_i18n($minutes)); ?> دقیقه مطالعه</strong>
                    </article>
                <?php endforeach; ?>
            </section>
            <?php if ($source === 'personal') : ?>
                <details class="sn-student-card sn-planner-add"><summary>افزودن فعالیت به برنامهٔ من</summary>
                    <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>">
                        <?php wp_nonce_field('spinach_planner_update'); ?>
                        <input type="hidden" name="action" value="spinach_planner_update"><input type="hidden" name="operation" value="personal">
                        <label>روز <input type="date" name="date" required value="<?php echo esc_attr(max($week_start, min($today_key, $week->modify('+6 days')->format('Y-m-d')))); ?>"></label>
                        <label>درس <input name="subject" maxlength="80"></label>
                        <label>مبحث یا فعالیت <input name="task" maxlength="140" required></label>
                        <label>مدت هدف (دقیقه) <input name="target_minutes" type="number" min="0" max="1440"></label>
                        <button class="sn-workspace-primary">افزودن</button>
                    </form>
                </details>
            <?php endif; ?>
            <div class="sn-planner-reports">
                <section class="sn-student-card"><h2>میزان انجام برنامه</h2>
                    <div class="sn-planner-completion"><div class="sn-planner-ring" style="--completion:<?php echo esc_attr($completion); ?>%"><strong><?php echo $tasks_total ? esc_html(number_format_i18n($completion) . '٪') : '—'; ?></strong></div>
                        <div><p>انجام‌شده: <?php echo esc_html(number_format_i18n($done_total)); ?></p><p>باقی‌مانده: <?php echo esc_html(number_format_i18n($tasks_total - $done_total)); ?></p><p>کل فعالیت‌ها: <?php echo esc_html(number_format_i18n($tasks_total)); ?></p></div>
                    </div>
                </section>
                <section class="sn-student-card"><h2>نمودار ساعت مطالعه</h2>
                    <div class="sn-planner-bars">
                        <?php foreach ($calendar as [$day, $minutes]) : ?>
                            <div><small><?php echo esc_html(number_format_i18n($minutes)); ?></small><div><i style="--height:<?php echo esc_attr(round(100 * $minutes / $scale)); ?>%"></i></div><small><?php echo esc_html(wp_date('D', $day->getTimestamp())); ?></small></div>
                        <?php endforeach; ?>
                    </div><small>مجموع هفته: <?php echo esc_html(number_format_i18n($weekly_total)); ?> دقیقه</small>
                </section>
                <section class="sn-student-card"><h2>برنامه‌های پیش‌رو</h2>
                    <?php if (!$events) : ?><p>آزمون یا جلسهٔ پیش‌رویی ثبت نشده است.</p><?php endif; ?>
                    <?php foreach (array_slice($events, 0, 5) as [$timestamp, $title, $href]) : ?>
                        <a class="sn-planner-event" href="<?php echo esc_url($href); ?>"><strong><?php echo esc_html($title); ?></strong><time><?php echo esc_html(wp_date('l j F، H:i', $timestamp)); ?></time></a>
                    <?php endforeach; ?>
                </section>
                <section class="sn-student-card"><h2>درس‌ها و سهم مطالعه</h2>
                    <?php if (!$subjects) : ?><p>هنوز برای این هفته مطالعه‌ای ثبت نشده است.</p><?php endif; ?>
                    <?php foreach ($subjects as $subject => $minutes) : ?>
                        <label class="sn-planner-share"><?php echo esc_html($subject); ?><meter min="0" max="<?php echo esc_attr($weekly_total); ?>" value="<?php echo esc_attr($minutes); ?>"></meter><span><?php echo esc_html(number_format_i18n(round(100 * $minutes / $weekly_total)) . '٪'); ?></span></label>
                    <?php endforeach; ?>
                </section>
            </div>
        </div>
        <aside class="sn-planner-side">
            <section class="sn-planner-timer" data-study-timer hidden><h2><?php spinach_system_admin_icon('clock'); ?> تایمر مطالعه</h2>
                <output dir="ltr">00:00:00</output>
                <div><button type="button" data-timer-toggle>شروع</button><button type="button" data-timer-use>انتقال مدت</button><button type="button" data-timer-reset>صفرکردن</button></div>
            </section>
            <section class="sn-student-card"><h2>ثبت ساعت مطالعه</h2>
                <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>" id="sn-planner-log">
                    <?php wp_nonce_field('spinach_planner_update'); ?>
                    <input type="hidden" name="action" value="spinach_planner_update"><input type="hidden" name="operation" value="log">
                    <input type="hidden" name="date" value="<?php echo esc_attr($today_key); ?>"><input type="hidden" name="entry" value="<?php echo esc_attr(wp_generate_uuid4()); ?>">
                    <label>درس <input name="subject" maxlength="80" required></label>
                    <label>مبحث <input name="topic" maxlength="140"></label>
                    <div class="sn-planner-duration"><label>ساعت <input name="hours" type="number" min="0" max="24" value="0" required></label><label>دقیقه <input name="minutes" type="number" min="0" max="59" value="0" required></label></div>
                    <button class="sn-workspace-primary">ثبت مطالعه</button>
                </form>
            </section>
            <section class="sn-student-card"><h2>آمار ۳۰ روز گذشته</h2>
                <dl class="sn-planner-month"><dt>مجموع</dt><dd><?php echo esc_html(number_format_i18n(array_sum($monthly) / 60, 1)); ?> ساعت</dd><dt>میانگین روزانه</dt><dd><?php echo esc_html(number_format_i18n(array_sum($monthly) / $month_days / 60, 1)); ?> ساعت</dd><dt>بیشترین مطالعه</dt><dd><?php echo esc_html(number_format_i18n(max($monthly) / 60, 1)); ?> ساعت</dd></dl>
            </section>
        </aside>
    </div>
</div>

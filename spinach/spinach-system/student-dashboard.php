<?php
defined('ABSPATH') || exit;
$user = wp_get_current_user();
$days = spinach_system_study_days($user->ID);
$today = reset($days);
$total = array_sum($days);
$maximum = max(1, max($days));
$courses = spinach_system_student_courses($user->ID);
$tab = spinach_system_tab();
$tab_info = spinach_system_workspace_tabs();
$dashboard = $tab === 'dashboard';
$dashboard_layout = isset($_GET['sn_dashboard_layout']) && is_string($_GET['sn_dashboard_layout']) && in_array($_GET['sn_dashboard_layout'],['student-alt','student-third'],true) ? $_GET['sn_dashboard_layout'] : 'student';
$last_course = (int) get_user_meta($user->ID, 'spinach_last_course', true);
$resume = '';
if ($dashboard) {
    foreach ($courses as $course) {
        $id = $course->get_id();
        $lesson = get_user_meta($user->ID, 'spinach_course_last_' . $id, true);
        if ($lesson && isset(spinach_catalog_lessons($course)[$lesson]) && (!$resume || $id === $last_course)) {
            $resume = add_query_arg(['course' => $id, 'lesson' => $lesson], spinach_system_panel_url('learning'));
        }
    }
}
$upcoming = $dashboard ? array_values(array_filter(spinach_system_assigned_exams($user->ID), static function ($entry) { return $entry[1] > time(); })) : [];

$links = ['dashboard' => [spinach_system_panel_url(), 'laptop', 'داشبورد']];
foreach ($tab_info as $key => [$icon, $label]) {
    if (spinach_system_workspace_user($key)) {
        $links[$key] = [spinach_system_panel_url($key), $icon, $label];
    }
}
$shortcuts = array_intersect_key($links, array_flip(['plan', 'study', 'builder', 'library', 'advice', 'notebook']));
if (isset($shortcuts['library']) && function_exists('sn_url')) {
    $shortcuts['library'][0] = sn_url('reader');
}
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(['spinach-student-body', 'sn-panel-' . ($tab === 'admin-builder' ? 'builder' : $tab), 'sn-layout-' . $dashboard_layout]); ?>>
<?php wp_body_open(); ?>
<?php require __DIR__ . '/panel-header.php'; ?>
<div class="sn-student-layout">
    <aside class="sn-student-sidebar">
            <a class="sn-exam-sidebar-brand" href="<?php echo esc_url(spinach_system_panel_url()); ?>">
                <?php if (function_exists('sn_asset')) : ?><img src="<?php echo esc_url(sn_asset('logo.webp')); ?>" width="44" height="44" alt=""><?php endif; ?>
                <strong>آکادمی اسپیناچ</strong>
            </a>
        <?php require __DIR__ . '/workspace-menu.php'; ?>
    </aside>
    <main class="sn-student-main">
        <?php if (!$dashboard) : require __DIR__ . '/workspace-view.php'; else : ?>
        <header class="sn-student-welcome">
            <div><h1>سلام <?php echo esc_html($user->first_name ?: $user->display_name); ?>!</h1><p>برنامه و مطالعه‌ات را از همین‌جا دنبال کن.</p></div>
            <time datetime="<?php echo esc_attr(wp_date('Y-m-d')); ?>"><?php spinach_system_admin_icon('calendar-alt'); ?> <?php echo esc_html(wp_date('l j F Y')); ?></time>
        </header>
        <div class="sn-student-workspace">
            <div class="sn-student-core">
                <div class="sn-student-row">
                    <section class="sn-student-card sn-student-last" aria-labelledby="sn-student-last-title">
                        <h2 id="sn-student-last-title"><?php spinach_system_admin_icon('play'); ?> ادامهٔ آخرین درس</h2>
                        <?php if (!$resume) : ?><p>هنوز آخرین درس برای این حساب ثبت نشده است.</p><?php endif; ?>
                        <a class="sn-student-button" href="<?php echo esc_url($resume ?: $links['courses'][0]); ?>"><?php echo $resume ? 'ادامهٔ مطالعه' : 'دوره‌های من'; ?></a>
                    </section>
                    <section class="sn-student-card sn-student-exam">
                        <h2><?php spinach_system_admin_icon('clipboard'); ?> آزمون بعدی</h2>
                        <p><?php echo esc_html($upcoming ? $upcoming[0][0]->post_title . ' · ' . wp_date('j F، H:i', $upcoming[0][1]) : 'آزمون زمان‌بندی‌شده‌ای برای نمایش وجود ندارد.'); ?></p>
                        <a class="sn-student-button" href="<?php echo esc_url($links['exams'][0]); ?>">مشاهدهٔ آزمون‌ها</a>
                    </section>
                    <section class="sn-student-card sn-student-clock">
                        <h2><?php spinach_system_admin_icon('clock'); ?> ساعت مطالعهٔ امروز</h2>
                        <div class="sn-student-clock-value"><span><?php spinach_system_admin_icon('clock'); ?></span><strong><?php echo esc_html(number_format_i18n($today)); ?> دقیقه</strong></div>
                        <a class="sn-student-button" href="<?php echo esc_url($links['study'][0]); ?>">ثبت مطالعه</a>
                    </section>
                </div>
                <div class="sn-student-row">
                    <section class="sn-student-card" id="sn-student-plan">
                        <h2><?php spinach_system_admin_icon('calendar-alt'); ?> برنامهٔ امروز</h2>
                        <?php $plan = get_user_meta($user->ID, 'spinach_plan_' . wp_date('Y-m-d'), true); $plan = is_array($plan) ? $plan : []; ?>
                        <form class="sn-student-plan" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('spinach_student_plan'); ?>
                            <input type="hidden" name="action" value="spinach_student_plan">
                            <?php foreach (count($plan) < 12 ? array_merge($plan, [['text' => '', 'done' => false]]) : $plan as $i => $task) : ?>
                                <div class="sn-student-task">
                                    <input type="checkbox" name="done[<?php echo esc_attr($i); ?>]" aria-label="انجام شد" <?php checked($task['done']); ?>>
                                    <input type="text" name="task[<?php echo esc_attr($i); ?>]" value="<?php echo esc_attr($task['text']); ?>" maxlength="140" aria-label="کار مطالعاتی" placeholder="افزودن کار مطالعاتی">
                                </div>
                            <?php endforeach; ?>
                            <button class="sn-student-button">ذخیرهٔ برنامه</button>
                        </form>
                    </section>
                    <section class="sn-student-card" id="sn-student-history">
                        <h2><?php spinach_system_admin_icon('list'); ?> نمودار مطالعهٔ هفتگی</h2>
                        <p class="sn-student-total">مجموع <strong><?php echo esc_html(number_format_i18n($total)); ?> دقیقه</strong></p>
                        <div class="sn-student-chart" aria-label="مدت مطالعه در هفت روز گذشته">
                            <?php foreach (array_reverse($days, true) as $date => $minutes) : $timestamp = strtotime($date . 'T12:00:00+00:00'); ?>
                                <div><span><?php echo esc_html(number_format_i18n($minutes)); ?></span><i style="--level:<?php echo esc_attr(round(100 * $minutes / $maximum)); ?>%"></i><time datetime="<?php echo esc_attr($date); ?>"><?php echo esc_html(wp_date('D', $timestamp)); ?></time></div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <section class="sn-student-card">
                        <h2><?php spinach_system_admin_icon('clipboard'); ?> عملکرد دروس</h2>
                        <p class="sn-student-empty">پس از انتشار نتیجهٔ آزمون، عملکرد درس‌ها اینجا نمایش داده می‌شود.</p>
                        <?php if (function_exists('sn_url')) : ?><a class="sn-student-button" href="<?php echo esc_url($links['reports'][0]); ?>">کارنامه و تحلیل</a><?php endif; ?>
                    </section>
                </div>
            </div>
            <div class="sn-student-rail">
                <section class="sn-student-card">
                    <h2><?php spinach_system_admin_icon('comment'); ?> اعلان‌ها</h2>
                    <p class="sn-student-empty">اعلانی برای نمایش وجود ندارد.</p>
                </section>
                <section class="sn-student-card">
                    <h2>میانبرهای سریع</h2>
                    <nav class="sn-student-shortcuts" aria-label="میانبرهای سریع">
                        <?php foreach ($shortcuts as [$href, $icon, $label]) : if (!$href) continue; ?>
                            <a href="<?php echo esc_url($href); ?>"><?php spinach_system_admin_icon($icon); ?><span><?php echo esc_html($label); ?></span></a>
                        <?php endforeach; ?>
                    </nav>
                </section>
            </div>
        </div>
        <div class="sn-student-bottom">
            <section class="sn-student-card" id="sn-student-courses">
                <h2><?php spinach_system_admin_icon('archive'); ?> دوره‌های خریداری‌شده</h2>
                <?php if ($courses) : ?>
                    <div class="sn-student-course-list">
                        <?php foreach ($courses as $course) : ?>
                            <a href="<?php echo esc_url(add_query_arg('course', $course->get_id(), spinach_system_panel_url('learning'))); ?>">
                                <?php echo wp_kses_post($course->get_image('woocommerce_thumbnail')); ?>
                                <strong><?php echo esc_html($course->get_name()); ?></strong>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?><p class="sn-student-empty">دوره‌ای برای نمایش در خریدهای این حساب پیدا نشد.</p><?php endif; ?>
            </section>
            <section class="sn-student-card sn-student-library">
                <h2><?php spinach_system_admin_icon('book'); ?> کتاب‌خوان و منابع درسی</h2>
                <p>جزوه‌ها، کتاب‌خوان و آموزش‌های رایگان را ببین.</p>
                <?php foreach (['reader' => 'کتابخانه', 'free-videos' => 'ویدیوهای رایگان'] as $key => $label) : ?>
                    <?php if (function_exists('sn_url')) : ?><a class="sn-student-button" href="<?php echo esc_url(sn_url($key)); ?>"><?php echo esc_html($label); ?></a><?php endif; ?>
                <?php endforeach; ?>
            </section>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php wp_footer(); ?>
</body>
</html>

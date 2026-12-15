<?php
defined('ABSPATH') || exit;
if (spinach_system_panel() !== 'admin') {
    wp_die('به این پیشخوان دسترسی ندارید.', '', ['response' => 403]);
}

$resources = [
    'manage-courses' => ['play', 'دوره‌ها و ویدیوهای رایگان'],
    'manage-handouts' => ['file', 'مدیریت جزوات'],
    'manage-books' => ['book', 'مدیریت کتاب‌ها'],
    'manage-products' => ['archive', 'مدیریت محصولات فروشگاه'],
];
$schedule = get_option('spinach_weekly_schedule', []);
$week = spinach_system_admin_study();
$upcoming = array_slice(spinach_system_upcoming_assignments(), 0, 4);
$requests = spinach_system_advice_requests(0, 3);
$statuses = spinach_system_advice_statuses();
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('spinach-admin-body'); ?>>
<?php wp_body_open(); ?>
<?php require __DIR__ . '/panel-header.php'; ?>
<div class="spinach-admin-layout">
    <aside class="spinach-admin-side sn-student-sidebar">
        <?php $tab = 'dashboard'; require __DIR__ . '/workspace-menu.php'; ?>
    </aside>
    <main class="spinach-admin-main">
        <header class="spinach-admin-hero">
            <div><h1>پیشخوان آموزشی مدیرکل</h1><p>مدیریت کلاس‌ها، آزمون‌ها، مشاوره و منابع آموزشی</p></div>
            <time datetime="<?php echo esc_attr(wp_date('Y-m-d')); ?>"><?php echo esc_html(wp_date('l j F Y')); ?></time>
        </header>
        <div class="spinach-admin-overview">
            <section class="spinach-admin-card spinach-admin-schedule" id="sn-admin-classes">
                <header><h2><?php spinach_system_admin_icon('calendar-alt'); ?> برنامهٔ هفتگی کلاس‌ها</h2><a href="<?php echo esc_url(spinach_system_panel_url('manage-classes')); ?>">مدیریت جلسات</a></header>
                <?php if ($schedule) : ?>
                    <div class="spinach-admin-table"><table>
                        <thead><tr><th scope="col">روز هفته</th><th scope="col">کلاس</th><th scope="col">ساعت</th></tr></thead>
                        <tbody><?php foreach ($schedule as [$day, $name, $time]) : ?>
                            <tr><th scope="row"><?php echo esc_html($day); ?></th><td><?php echo esc_html($name); ?></td><td><span class="spinach-admin-time"><?php echo esc_html($time); ?></span></td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                <?php else : ?><p class="spinach-admin-empty">هنوز کلاسی در برنامهٔ هفتگی ثبت نشده است.</p><?php endif; ?>
                <details class="spinach-admin-edit">
                    <summary>ویرایش برنامهٔ هفتگی</summary>
                    <form class="spinach-system-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="spinach_save_schedule">
                        <?php wp_nonce_field('spinach_save_schedule'); ?>
                        <label for="spinach-schedule-text">در هر خط، روز، نام کلاس و ساعت را با | جدا کن.</label>
                        <textarea id="spinach-schedule-text" name="schedule" rows="6" dir="rtl" placeholder="شنبه | زیست دهم | ۱۶:۰۰ تا ۱۷:۳۰"><?php
                        echo esc_textarea(implode("\n", array_map(function ($row) { return implode(' | ', $row); }, $schedule)));
                        ?></textarea>
                        <button>ذخیرهٔ برنامه</button>
                    </form>
                </details>
            </section>
            <div class="spinach-admin-stack">
                <section class="spinach-admin-card" id="sn-admin-exams">
                    <h2><?php spinach_system_admin_icon('file'); ?> آزمون‌های پیش‌رو</h2>
                    <?php if (!$upcoming) : ?><p class="spinach-admin-empty">آزمون زمان‌بندی‌شده‌ای ثبت نشده است.</p><?php endif; ?>
                    <?php foreach ($upcoming as $assignment) : ?>
                        <a class="sn-admin-summary-row" href="<?php echo esc_url(spinach_system_panel_url('assign')); ?>">
                            <strong><?php echo esc_html($assignment['exam']->post_title); ?></strong>
                            <small><?php echo esc_html(wp_date('l j F، H:i', $assignment['start'])); ?> · <?php echo esc_html(number_format_i18n($assignment['count'])); ?> دانش‌آموز</small>
                        </a>
                    <?php endforeach; ?>
                    <div class="spinach-admin-actions">
                        <a href="<?php echo esc_url(spinach_system_panel_url('assign')); ?>">اختصاص آزمون</a>
                        <a href="<?php echo esc_url(spinach_system_panel_url('simulators')); ?>">مدیریت آرشیو</a>
                        <a href="<?php echo esc_url(spinach_system_panel_url('question-bank')); ?>">بانک سؤال</a>
                    </div>
                </section>
                <section class="spinach-admin-card" id="sn-admin-advice">
                    <h2><?php spinach_system_admin_icon('users'); ?> درخواست‌های مشاوره</h2>
                    <?php if (!$requests) : ?><p class="spinach-admin-empty">هنوز درخواست مشاوره‌ای ثبت نشده است.</p><?php endif; ?>
                    <?php foreach ($requests as $request) : $sender = get_userdata($request->post_author); ?>
                        <a class="sn-admin-summary-row" href="<?php echo esc_url(spinach_system_panel_url('advice') . '#sn-request-' . $request->ID); ?>">
                            <strong><?php echo esc_html($sender ? $sender->display_name : 'حساب حذف‌شده'); ?></strong>
                            <small><?php echo esc_html($statuses[get_post_meta($request->ID, 'spinach_advice_status', true)] ?? $statuses['pending']); ?></small>
                        </a>
                    <?php endforeach; ?>
                    <div class="spinach-admin-actions"><a href="<?php echo esc_url(spinach_system_panel_url('advice')); ?>">مدیریت درخواست‌ها</a></div>
                </section>
            </div>
        </div>
        <div class="spinach-admin-columns">
            <section class="spinach-admin-card" id="sn-admin-resources">
                <h2><?php spinach_system_admin_icon('archive'); ?> منابع آموزشی</h2>
                <div class="spinach-admin-resources">
                    <?php foreach ($resources as $key => [$icon, $label]) : ?>
                        <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url($key)); ?>"><?php spinach_system_admin_icon($icon); ?> <?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="spinach-admin-card" id="sn-admin-study">
                <h2><?php spinach_system_admin_icon('clock'); ?> گزارش مطالعهٔ هفتگی</h2>
                <?php if (array_sum($week) > 0) : ?><?php spinach_system_study_history($week); ?>
                <?php else : ?><p class="spinach-admin-empty">هنوز دانش‌آموزان زمانی برای مطالعه در هفت روز گذشته ثبت نکرده‌اند.</p><?php endif; ?>
                <p>مجموع مطالعهٔ ثبت‌شده: <strong><?php echo esc_html(number_format_i18n(array_sum($week))); ?> دقیقه</strong></p>
            </section>
        </div>
    </main>
</div>
<?php wp_footer(); ?>
</body>
</html>

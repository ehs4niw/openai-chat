<?php
defined('ABSPATH') || exit;
$panel = spinach_system_panel();
$titles = [
    'admin' => 'پیشخوان مدیرکل',
    'advisor' => 'پیشخوان مشاور',
    'parent' => 'پنل اولیا',
    'student' => 'پیشخوان دانش‌آموز',
];
$tabs = ['dashboard' => 'پیشخوان', 'study' => 'دفتر برنامه‌ریزی', 'notebook' => 'دفترچهٔ شخصی', 'builder' => 'آزمون‌ساز شخصی'];
$tab = isset($_GET['sn_tab']) && is_string($_GET['sn_tab']) ? sanitize_key(wp_unslash($_GET['sn_tab'])) : '';
$tab = in_array($panel, ['student', 'admin'], true) ? spinach_system_tab() : 'dashboard';
$title = $tab === 'dashboard' ? ($titles[$panel] ?? 'پنل من') : $tabs[$tab];
$user = wp_get_current_user();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('spinach-student-body'); ?>><?php wp_body_open(); ?>
<?php require __DIR__ . '/panel-header.php'; ?>
<div class="sn-student-layout spinach-role-<?php echo esc_attr($panel ?: 'guest'); ?>">
    <aside class="sn-student-sidebar">
        <?php
        $links = ['dashboard' => [spinach_system_panel_url(), 'laptop', 'پیشخوان']];
        if ($panel === 'parent') {
            $links['report'] = ['#sn-family-week', 'list', 'گزارش مطالعه'];
            $links['results'] = ['#sn-family-results', 'clipboard', 'نتایج آزمون‌ها'];
            $links['plan'] = ['#sn-family-plan', 'calendar-alt', 'برنامهٔ هفتگی'];
        }
        require __DIR__ . '/workspace-menu.php';
        ?>
    </aside>
    <main class="spinach-system-main">
        <header class="spinach-system-banner">
            <h1><?php echo esc_html($title); ?></h1>
            <p><?php echo esc_html(wp_get_current_user()->display_name); ?>، خوش آمدید.</p>
        </header>
        <?php if ($panel === 'student' || $panel === 'admin') :
            $days = spinach_system_study_days(get_current_user_id());
            $today = reset($days);
            ?>
            <?php if (isset($_GET['saved']) && $_GET['saved'] === '1') : ?><p role="status">تغییرات ذخیره شد.</p><?php endif; ?>
            <?php if ($tab === 'builder') : ?>
                <section class="spinach-system-card">
                    <h2>تنظیمات آزمون شخصی</h2>
                    <p>هنوز بانک سؤال برای ساخت آزمون شخصی منتشر نشده است.</p>
                </section>
            <?php elseif ($tab === 'notebook') : ?>
                <form class="spinach-system-card spinach-system-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="spinach_save_study">
                    <input type="hidden" name="tab" value="notebook">
                    <?php wp_nonce_field('spinach_study'); ?>
                    <label for="spinach-note">یادداشت شخصی</label>
                    <textarea id="spinach-note" name="note" maxlength="4000" rows="10"><?php echo esc_textarea(get_user_meta(get_current_user_id(), 'spinach_note', true)); ?></textarea>
                    <button>ذخیرهٔ یادداشت</button>
                </form>
            <?php else : ?>
                <?php if ($tab === 'dashboard') : ?>
                    <div class="spinach-system-grid">
                        <section class="spinach-system-card spinach-feature-dark"><h2>ادامهٔ آخرین درس</h2><p>هنوز درسی برای ادامه ثبت نشده است.</p></section>
                        <section class="spinach-system-card spinach-feature-purple"><h2>آزمون بعدی</h2><p>هنوز آزمونی برای شما تعیین نشده است.</p></section>
                        <a class="spinach-system-card spinach-feature-green" href="<?php echo esc_url(spinach_system_panel_url('study')); ?>"><h2>ساعت مطالعهٔ امروز</h2><strong><?php echo esc_html(number_format_i18n($today)); ?> دقیقه</strong></a>
                    </div>
                <?php endif; ?>
                <div class="spinach-system-grid">
                    <div class="spinach-system-card">مطالعهٔ امروز <strong><?php echo esc_html(number_format_i18n($today)); ?> دقیقه</strong></div>
                    <div class="spinach-system-card">مجموع هفت روز <strong><?php echo esc_html(number_format_i18n(array_sum($days))); ?> دقیقه</strong></div>
                </div>
                <section class="spinach-system-card">
                    <h2>ثبت مطالعهٔ امروز</h2>
                    <form class="spinach-system-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="spinach_save_study">
                        <?php wp_nonce_field('spinach_study'); ?>
                        <label for="spinach-minutes">مجموع دقیقه‌های مطالعهٔ امروز</label>
                        <input id="spinach-minutes" type="number" name="minutes" min="0" max="1440" step="1" required value="<?php echo esc_attr($today); ?>">
                        <button>ذخیرهٔ مدت مطالعه</button>
                    </form>
                </section>
                <section class="spinach-system-card"><h2>مطالعهٔ هفت روز گذشته</h2><?php spinach_system_study_history($days); ?></section>
            <?php endif; ?>
        <?php elseif (in_array($panel, ['parent', 'advisor'], true)) :
            $students = get_users(['role' => 'spinach_student', 'meta_key' => 'spinach_' . $panel . '_id', 'meta_value' => get_current_user_id()]);
            ?>
            <?php require __DIR__.'/parent-report.php'; ?>
        <?php else : ?>
            <p>هنوز نقشی برای حساب شما تعیین نشده است. برای فعال‌شدن پنل با مدیر سایت تماس بگیرید.</p>
        <?php endif; ?>
    </main>
</div>
<?php wp_footer(); ?></body></html>

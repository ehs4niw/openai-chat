<?php
defined('ABSPATH') || exit;
$panel_role = spinach_system_panel();
$panel_user = wp_get_current_user();
$panel_titles = ['admin'=>'پنل مدیرکل', 'student'=>'پنل دانش‌آموز', 'advisor'=>'پنل مشاور', 'parent'=>'پنل والد', 'teacher'=>'پنل استاد'];
$panel_title = $panel_titles[$panel_role] ?? 'پنل کاربری';
$panel_links = [
    'teacher' => [[spinach_system_panel_url('live'), 'video-alt3', 'کلاس‌های من']],
    'admin' => [[spinach_system_panel_url('advice'), 'comment', 'رزروها'], [spinach_system_panel_url('manage-classes'), 'calendar-alt', 'جلسات']],
    'advisor' => [['#advisor-requests', 'comment', 'درخواست‌ها'], ['#advisor-sessions', 'calendar-alt', 'جلسات']],
    'student' => [[spinach_system_panel_url('advice'), 'comment', 'مشاوره و جلسات'], [spinach_system_panel_url('plan'), 'calendar-alt', 'برنامه و مطالعه']],
];
$panel_profile = $panel_role === 'advisor' ? spinach_consultation_profile($panel_user->ID) : [];
?>
<header class="sn-student-top sn-role-top">
    <a class="sn-role-brand" href="<?php echo esc_url(home_url('/')); ?>">
        <img src="<?php echo esc_url(function_exists('sn_asset') ? sn_asset('logo.webp') : plugins_url('panel-assets/logo.webp', __FILE__)); ?>" width="40" height="40" alt="">
        <strong>اسپیناچ</strong>
    </a>
    <div class="sn-role-title"><?php if ($panel_role==='student' && spinach_system_tab()==='learning' && !empty($_GET['course'])): ?><label class="sn-learning-search"><input type="search" data-sn-lesson-search aria-label="جستجوی درس و فصل" placeholder="جستجوی درس و فصل…"><?php spinach_system_admin_icon('search'); ?></label><?php elseif (in_array(spinach_system_tab(),['assign','builder','admin-builder','exams','manage-books','manage-courses','reports'],true)): ?>
        <form class="sn-panel-search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <input type="search" name="s" aria-label="جستجو در سایت" placeholder="جستجو در اسپیناچ…" required>
            <button aria-label="جستجو"><?php spinach_system_admin_icon('search'); ?></button>
        </form>
    <?php else: ?><strong><?php echo esc_html($panel_title); ?></strong><?php endif; ?></div>
    <div class="sn-role-tools">
        <?php foreach ($panel_links[$panel_role] ?? [] as [$href, $icon, $label]) : ?>
            <a href="<?php echo esc_url($href); ?>" aria-label="<?php echo esc_attr($label); ?>" title="<?php echo esc_attr($label); ?>"><?php spinach_system_admin_icon($icon); ?></a>
        <?php endforeach; ?>
        <div class="sn-student-user">
            <?php echo !empty($panel_profile['image']) ? wp_get_attachment_image($panel_profile['image'], 'thumbnail', false, ['alt'=>'']) : get_avatar($panel_user->ID, 42); ?>
            <span><?php echo esc_html($panel_user->display_name); ?><small><?php echo esc_html($panel_title); ?></small></span>
        </div>
    </div>
</header>

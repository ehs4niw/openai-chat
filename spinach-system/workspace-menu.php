<?php
defined('ABSPATH') || exit;

$admin_menu = spinach_system_panel() === 'admin';
$groups = [];
$active = $tab;
$tabs = spinach_system_workspace_tabs();
if ($admin_menu) {
    $active = ['manage-books' => 'manage-handouts', 'mock-archive' => 'simulators', 'advisor-overview' => 'manage-advisors', 'class-members'=>'manage-classes'][$tab] ?? $tab;
    $menu = [
        'dashboard' => ['laptop', 'داشبورد'],
        'manage-students' => $tabs['manage-students'],
        'educational-content' => ['archive', 'آموزش و فروشگاه'],
        'online-management' => ['video-alt3','کلاس‌های آنلاین'],
        'exam-management' => ['clipboard', 'آزمون‌ها'],
        'consultation-management' => ['groups', 'مشاوره'],
        'homepage-content' => ['media-document', 'صفحهٔ اصلی'],
        'manage-articles' => $tabs['manage-articles'],
        'manage-reports' => $tabs['manage-reports'],
        'manage-settings' => $tabs['manage-settings'],
    ];
    $groups = [
        'educational-content' => ['add-resource','manage-courses', 'manage-products', 'manage-handouts','library-featured','manage-textbooks','shop-facets'],
        'online-management' => ['manage-classes','class-new','class-teachers','class-attendance'],
        'exam-management' => ['question-bank', 'admin-builder', 'assign', 'simulators'],
        'consultation-management' => ['manage-consultation', 'manage-advisors', 'advice'],
        'homepage-content' => ['manage-ranks', 'manage-testimonials', 'home-images'],
    ];
    $tabs['assign'][1] = 'زمان‌بندی آزمون';
    $tabs['simulators'][1] = 'مدیریت آرشیو';
    $tabs['advice'][1] = 'رزروها و پیامک‌ها';
    $tabs['home-images'] = ['format-image', 'تصاویر صفحهٔ اصلی'];
    $menu = array_map(static function ($entry) { return array_merge([''], $entry); }, $menu);
} elseif (spinach_system_panel() === 'student') {
    $menu = array_intersect_key($links, array_flip(['dashboard', 'courses','library', 'live', 'exams', 'builder', 'reports', 'plan', 'advice', 'settings']));
    $active = ['learning' => 'courses', 'mock-archive' => 'exams', 'study' => 'plan', 'notebook' => 'plan'][$tab] ?? $tab;
} else {
    $menu = $links;
}
?>
<button class="sn-panel-menu-toggle" type="button" aria-label="منوی پنل" aria-expanded="false" aria-controls="sn-panel-menu" aria-haspopup="dialog">
    <span class="sn-menu-bars" aria-hidden="true"></span>
</button>
<div class="sn-panel-menu-content" id="sn-panel-menu">
<nav class="sn-assignment-menu<?php if ($admin_menu) echo ' sn-manager-menu'; elseif (spinach_system_panel() === 'student') echo ' sn-student-menu'; ?>" aria-label="<?php echo $admin_menu ? 'منوی مدیریت اسپیناچ' : 'منوی پیشخوان دانش‌آموز'; ?>">
    <?php foreach ($menu as $key => [$href, $icon, $label]) : ?>
        <?php if (isset($groups[$key])) : ?>
            <details class="sn-exam-menu" name="spinach-admin-navigation" <?php if (($active === $key || in_array($active, $groups[$key], true))) echo 'open'; ?>>
                <summary><?php spinach_system_admin_icon($icon); ?><span><?php echo esc_html($label); ?></span></summary>
                <div class="sn-admin-submenu"><?php if($key === 'educational-content'): ?><a href="<?php echo esc_url(spinach_system_panel_url($key)); ?>" <?php if($active===$key) echo 'aria-current="page"'; ?>>نمای کلی</a><?php endif; ?><?php foreach ($groups[$key] as $target) : ?>
                    <a href="<?php echo esc_url(($target === 'home-images' ? spinach_system_panel_url('manage-settings') . '#sn-home-images' : spinach_system_panel_url($target))); ?>" <?php if ($active === $target) echo 'aria-current="page"'; ?>><?php echo esc_html($tabs[$target][1]); ?></a>
                <?php endforeach; ?></div>
            </details>
        <?php else : ?>
            <a href="<?php echo esc_url($admin_menu ? spinach_system_panel_url($key) : $href); ?>" <?php if ($key === $active) echo 'aria-current="page"'; ?>>
                <?php spinach_system_admin_icon($icon); ?><span><?php echo esc_html($label); ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<a class="sn-sidebar-logout" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">خروج از حساب</a>
</div>

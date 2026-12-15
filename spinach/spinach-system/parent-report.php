<?php
defined('ABSPATH') || exit;
// Only IDs in the list resolved for this account can be selected.
$family = [];
foreach ($students as $child) $family[$child->ID] = $child;
if (!$family) : ?>
    <p class="sn-student-empty">مدیر سامانه هنوز دانش‌آموزی به این حساب متصل نکرده است.</p>
<?php return; endif;
$selected = isset($_GET['child']) && is_scalar($_GET['child']) ? absint($_GET['child']) : 0;
$student = $family[$selected] ?? reset($family);
$week = spinach_system_study_days($student->ID);
$tasks = [];
foreach (array_keys($week) as $date) {
    foreach (['spinach_plan_', 'spinach_advisor_plan_'] as $prefix) {
        $entries = get_user_meta($student->ID, $prefix.$date, true);
        if (is_array($entries)) $tasks = array_merge($tasks, $entries);
    }
}
$done_tasks = count(array_filter(array_column($tasks, 'done')));
$progress = $tasks ? round(100 * $done_tasks / count($tasks)) : null;
$attempts = get_posts(['post_type'=>'spinach_attempt', 'post_status'=>'private', 'author'=>$student->ID, 'numberposts'=>50]);
$marks = [];
foreach ($attempts as $attempt) {
    $result = get_post_meta($attempt->ID, '_sn_quiz_result', true);
    if (!is_array($result) || !empty($result['expired'])) continue;
    $all = (int) ($result['correct'] ?? 0) + (int) ($result['wrong'] ?? 0) + (int) ($result['blank'] ?? 0);
    if ($all) $marks[] = [$attempt->post_title, round(100 * (int) ($result['correct'] ?? 0) / $all)];
}
$average = $marks ? round(array_sum(array_column($marks, 1)) / count($marks)) : null;
$next = array_filter(spinach_system_assigned_exams($student->ID), static function($pair) use ($student){
    return $pair[1] > time() && !empty(spinach_assignment_settings($student->ID, $pair[0]->ID)['active']);
});
$percentage = static function($value){return $value === null ? '—' : number_format_i18n($value).'٪';};
$family_stats = [
    ['clipboard', 'آزمون‌های اخیر',number_format_i18n(count($marks))],
    ['clock','مطالعهٔ هفتگی',number_format_i18n(array_sum($week)).' دقیقه'],
    ['list','تکمیل برنامهٔ هفتگی',$percentage($progress)],
    ['chart','میانگین پاسخ صحیح',$percentage($average)]
];
?>
<div class="sn-family" id="spinach-student-report">
    <section class="sn-student-card sn-parent-profile">
        <?php echo get_avatar($student->ID,56); ?>
        <h2><?php echo esc_html($student->display_name); ?></h2>
        <div><?php echo esc_html('مطالعهٔ امروز '.number_format_i18n(reset($week)).' دقیقه'); ?></div>
        <?php if (count($family)>1): ?>
        <form action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <input type="hidden" name="spinach_panel" value="1">
            <select name="child" aria-label="دانش‌آموز"><?php foreach ($family as $id=>$child): ?>
                <option value="<?php echo esc_attr($id); ?>" <?php selected($id,$student->ID); ?>><?php echo esc_html($child->display_name); ?></option>
            <?php endforeach; ?></select><button class="sn-student-button">نمایش</button>
        </form><?php endif; ?>
    </section>
    <div class="sn-parent-kpis"><?php foreach ($family_stats as [$icon,$label,$value]): ?>
        <section class="sn-student-card"><?php spinach_system_admin_icon($icon); ?><strong><?php echo esc_html($value); ?></strong><span><?php echo esc_html($label); ?></span></section>
    <?php endforeach; ?></div>
    <div class="sn-family-grid">
        <section class="sn-student-card" id="sn-family-plan">
            <h2><?php spinach_system_admin_icon('calendar-alt'); ?> اجرای برنامهٔ هفتگی</h2>
            <div class="sn-analysis-ring" style="--sn-score:<?php echo esc_attr($progress ?? 0); ?>%"><?php echo esc_html($percentage($progress)); ?></div>
            <p><?php echo esc_html($tasks ? number_format_i18n($done_tasks).' از '.number_format_i18n(count($tasks)).' فعالیت انجام شده' : 'برنامه‌ای ثبت نشده است.'); ?></p>
        </section>
        <section class="sn-student-card" id="sn-family-results">
            <h2><?php spinach_system_admin_icon('clipboard'); ?> آخرین آزمون‌ها</h2>
            <?php if (!$marks): ?><p>هنوز نتیجه‌ای ثبت نشده است.</p><?php endif; ?>
            <?php foreach (array_slice($marks,0,5) as [$name,$value]): ?>
                <p class="sn-family-line"><span><?php echo esc_html($name); ?></span><b><?php echo esc_html($percentage($value)); ?></b></p>
            <?php endforeach; ?>
        </section>
        <section class="sn-student-card">
            <h2><?php spinach_system_admin_icon('chart'); ?> روند پاسخ‌های صحیح</h2>
            <?php if (count($marks)>1):
                $trend = array_reverse(array_column(array_slice($marks,0,8),1));
                $points = [];
                foreach ($trend as $i=>$mark) $points[] = round(300*$i/(count($trend)-1)).','.(103-$mark);
                ?>
                <svg viewBox="-4 -4 308 118" class="sn-family-trend" role="img" aria-label="<?php echo esc_attr(implode('، ',$trend)); ?>">
                    <polygon fill="#def3e9" points="0,110 <?php echo esc_attr(implode(' ',$points)); ?> 300,110"/>
                    <polyline stroke="#168850" stroke-width="3" fill="none" points="<?php echo esc_attr(implode(' ',$points)); ?>"/>
                </svg>
            <?php else: ?><p>روند پس از دو آزمون نمایش داده می‌شود.</p><?php endif; ?>
        </section>
        <section class="sn-student-card" id="sn-family-week">
            <h2><?php spinach_system_admin_icon('clock'); ?> مطالعه در هفت روز گذشته</h2>
            <div class="sn-student-chart"><?php foreach (array_reverse($week,true) as $date=>$minutes): ?>
                <div><span><?php echo esc_html(number_format_i18n($minutes)); ?></span>
                    <i style="--level:<?php echo esc_attr(round(100*$minutes/max(1,max($week)))); ?>%"></i>
                    <time><?php echo esc_html(wp_date('D',strtotime($date.'T12:00:00+00:00'))); ?></time>
                </div>
            <?php endforeach; ?></div>
            <details><summary>جزئیات مطالعه</summary><?php spinach_system_study_history($week); ?></details>
        </section>
        <section class="sn-student-card"><h2><?php spinach_system_admin_icon('calendar-alt'); ?> آزمون‌های پیش رو</h2>
            <?php if (!$next): ?><p>آزمونی در برنامه نیست.</p><?php endif; ?>
            <?php foreach ($next as [$exam,$start]): ?><p class="sn-family-line"><?php echo esc_html($exam->post_title); ?><time><?php echo esc_html(wp_date('j F، H:i',$start)); ?></time></p><?php endforeach; ?>
        </section>
        <section class="sn-student-card"><h2><?php spinach_system_admin_icon('groups'); ?> مشاور تحصیلی</h2>
            <?php $person = get_userdata(absint(get_user_meta($student->ID,'spinach_advisor_id',true)));
            if ($person && in_array('spinach_advisor',$person->roles,true)): ?>
                <div class="sn-parent-profile"><?php echo get_avatar($person->ID,48); echo esc_html($person->display_name); ?></div>
            <?php else: ?><p>مشاوری تخصیص داده نشده است.</p><?php endif; ?>
        </section>
    </div>
</div>

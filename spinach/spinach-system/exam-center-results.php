<?php
defined('ABSPATH') || exit;
$records = [];
$attempts = get_posts(['post_type'=>'spinach_attempt','post_status'=>'private','author'=>get_current_user_id(),'numberposts'=>30]);
foreach ($attempts as $entry) {
    $result = get_post_meta($entry->ID,'_sn_quiz_result',true);
    if (!is_array($result) || !empty($result['expired'])) continue;
    $total = (int)($result['correct']??0) + (int)($result['wrong']??0) + (int)($result['blank']??0);
    if (!$total) continue;
    $records[] = [$entry, $total, round(100 * $result['correct'] / $total,1)];
    if (count($records)===6) break;
}
$mean = $records ? number_format_i18n(array_sum(array_column($records,2))/count($records),1).'٪' : '—';
?>
<section class="sn-card">
    <h2><?php spinach_system_admin_icon('clipboard'); ?> آخرین آزمون‌های من</h2>
    <?php if (!$records): ?><p>هنوز آزمونی به پایان نرسیده است.</p><?php endif; ?>
    <div class="sn-exam-published">
        <?php foreach ($records as [$entry,$total,$percent]): ?>
            <article><strong><?php echo esc_html($entry->post_title); ?></strong>
                <time><?php echo esc_html(get_the_date('j F Y',$entry)); ?></time>
                <span><?php echo esc_html(number_format_i18n($total)); ?> سؤال</span>
                <b><?php echo esc_html(number_format_i18n($percent,1)); ?>٪</b>
                <a class="sn-button sn-light" href="<?php echo esc_url(add_query_arg('attempt',$entry->ID,spinach_system_panel_url('exams'))); ?>">مشاهده نتیجه</a>
            </article>
        <?php endforeach; ?>
    </div>
    <a href="<?php echo esc_url(spinach_system_panel_url('reports')); ?>">کارنامه و تحلیل همهٔ آزمون‌ها</a>
</section></div>
<aside>
    <section class="sn-card"><h2>آمار آزمون‌ها</h2>
        <div class="sn-exam-summary">
            <?php foreach (['اختصاص‌یافته'=>number_format_i18n(count($items)),'پیش رو'=>number_format_i18n(count($next)),'نتایج اخیر'=>number_format_i18n(count($records)),'میانگین اخیر'=>$mean] as $title=>$value): ?>
                <div><strong><?php echo esc_html($value); ?></strong><?php echo esc_html($title); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="sn-card">
        <h2>روند پاسخ‌های صحیح</h2>
        <?php if (count($records)>1):
            $points = [];
            foreach (array_reverse($records) as $i=>$row) $points[] = round(300*$i/(count($records)-1)).','.(103-$row[2]);
            ?>
            <svg viewBox="-4 -4 308 118" class="sn-family-trend" role="img" aria-label="درصد پاسخ صحیح به ترتیب زمان">
                <polygon fill="#def3e9" points="0,110 <?php echo esc_attr(implode(' ',$points)); ?> 300,110"/>
                <polyline stroke="#168850" stroke-width="3" fill="none" points="<?php echo esc_attr(implode(' ',$points)); ?>"/>
            </svg>
        <?php else: ?><p>برای مشاهدهٔ روند، دو آزمون را کامل کنید.</p><?php endif; ?>
    </section>
    <section class="sn-card"><h2>نزدیک‌ترین آزمون</h2>
        <?php if ($next): ?><p><?php echo esc_html($next[0][0]->post_title); ?></p><time><?php echo esc_html(wp_date('j F، H:i',$next[0][1])); ?></time>
        <?php else: ?><p>آزمون آینده‌ای ثبت نشده است.</p><?php endif; ?>
        <a class="sn-button" href="<?php echo esc_url(spinach_system_panel_url('exams')); ?>">آزمون‌های من</a>
    </section>
</aside></div></div>

<?php defined('ABSPATH') || exit;
$attempts=get_posts(['post_type'=>'spinach_attempt','post_status'=>'private','author'=>$user->ID,'numberposts'=>50,'orderby'=>'date','order'=>'DESC']);
$results=[]; foreach($attempts as $attempt){$result=get_post_meta($attempt->ID,'_sn_quiz_result',true);if(!is_array($result)||!empty($result['expired']))continue;$q=json_decode($attempt->post_content,true);$total=(int)($result['correct']??0)+(int)($result['wrong']??0)+(int)($result['blank']??0);if(!$total)continue;$results[]=['name'=>$attempt->post_title,'date'=>$attempt->post_date,'subject'=>$q['settings']['lesson']??'بدون درس مشخص','correct'=>(int)$result['correct'],'wrong'=>(int)$result['wrong'],'blank'=>(int)$result['blank'],'total'=>$total,'percent'=>round(100*$result['correct']/$total,1)];}
$totals=['correct'=>0,'wrong'=>0,'blank'=>0,'total'=>0];$subjects=[];foreach($results as $r){foreach($totals as $k=>$v)$totals[$k]+=$r[$k];$subject=$r['subject'];if(!isset($subjects[$subject]))$subjects[$subject]=['correct'=>0,'total'=>0];$subjects[$subject]['correct']+=$r['correct'];$subjects[$subject]['total']+=$r['total'];}
$percent=$totals['total']?round(100*$totals['correct']/$totals['total'],1):null;
$ordered = [];
foreach ($subjects as $name=>$score) $ordered[$name] = round(100*$score['correct']/max(1,$score['total']),1);
arsort($ordered);
?>
<div class="sn-report-v22"><div class="sn-report-kpis"><?php foreach(['آزمون تکمیل‌شده'=>count($results),'پاسخ صحیح'=>$totals['correct'],'پاسخ غلط'=>$totals['wrong'],'بی‌پاسخ'=>$totals['blank'],'درصد پاسخ صحیح'=>$percent===null?'—':number_format_i18n($percent,1).'٪'] as $label=>$value):?><article class="sn-student-card"><span><?php echo esc_html($label);?></span><strong><?php echo esc_html(is_int($value)?number_format_i18n($value):$value);?></strong></article><?php endforeach;?></div>
<div class="sn-report-grid"><section class="sn-student-card"><h2>عملکرد کلی</h2><div class="sn-analysis-ring" style="--sn-score:<?php echo esc_attr($percent??0);?>%"><strong><?php echo esc_html($percent===null?'—':number_format_i18n($percent,1).'٪');?></strong></div><p>درصد پاسخ صحیح در آزمون‌های ثبت‌شده</p></section><section class="sn-student-card"><h2>نمودار عملکرد دروس</h2><div class="sn-subject-plot"><?php if(!$subjects):?><p class="sn-student-empty">هنوز نتیجه آزمونی ثبت نشده است.</p><?php endif;foreach($subjects as $name=>$score):$value=round(100*$score['correct']/max(1,$score['total']),1);?><div class="sn-report-bar"><span><?php echo esc_html($name);?></span><meter min="0" max="100" value="<?php echo esc_attr($value);?>"></meter><b><?php echo esc_html(number_format_i18n($value,1));?>٪</b></div><?php endforeach;?></div></section><section class="sn-student-card">
    <h2><?php spinach_system_admin_icon('chart'); ?> نقاط قوت و قابل بهبود</h2>
    <?php if (!$subjects): ?><p>پس از ثبت نتیجه، درس‌ها به ترتیب درصد پاسخ صحیح نمایش داده می‌شوند.</p><?php endif; ?>
    <?php foreach (array_slice($ordered,0,5,true) as $name=>$score): ?>
        <p class="sn-family-line"><?php echo esc_html($name); ?><strong><?php echo esc_html(number_format_i18n($score,1)); ?>٪</strong></p>
    <?php endforeach; ?>
</section>
</div>
<div class="sn-report-bottom">
    <section class="sn-student-card">
        <h2><?php spinach_system_admin_icon('target'); ?> پیشنهاد مرور</h2>
        <?php if ($ordered) : ?>
            <p>کمترین درصد پاسخ صحیح مربوط به درس <strong><?php echo esc_html(array_key_last($ordered)); ?></strong> است.</p>
            <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('builder')); ?>">ساخت آزمون تمرینی</a>
        <?php else: ?><p>برای دریافت پیشنهاد یک آزمون را کامل کنید.</p><?php endif; ?>
    </section>
    <section class="sn-student-card">
        <h2><?php spinach_system_admin_icon('chart'); ?> روند پیشرفت</h2>
        <?php if (count($results)>1): ?>
            <div class="sn-trend-bars">
            <?php foreach (array_reverse(array_slice($results,0,7)) as $entry): ?>
                <div title="<?php echo esc_attr($entry['name']); ?>"><b><?php echo esc_html(number_format_i18n($entry['percent'])); ?>٪</b>
                    <i style="height:<?php echo esc_attr($entry['percent']); ?>%"></i><small><?php echo esc_html(mysql2date('m/d',$entry['date'])); ?></small>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?><p>برای نمایش روند، دست‌کم دو آزمون لازم است.</p><?php endif; ?>
    </section>
    <section class="sn-student-card">
        <h2><?php spinach_system_admin_icon('clipboard'); ?> تحلیل پاسخ‌ها</h2>
        <?php foreach (['correct'=>'صحیح','wrong'=>'غلط','blank'=>'بی‌پاسخ'] as $key=>$label): ?>
            <label class="sn-report-bar"><?php echo esc_html($label); ?>
            <meter min="0" max="<?php echo esc_attr(max(1,$totals['total'])); ?>" value="<?php echo esc_attr($totals[$key]); ?>"></meter>
            <b><?php echo esc_html(number_format_i18n($totals[$key])); ?></b></label>
        <?php endforeach; ?>
    </section>
</div>
<section class="sn-student-card"><h2>روند آزمون‌های تکمیل‌شده</h2><div class="sn-report-history" role="region" tabindex="0"><table><thead><tr><th>آزمون</th><th>تاریخ</th><th>صحیح</th><th>غلط</th><th>بی‌پاسخ</th><th>درصد</th></tr></thead><tbody><?php foreach($results as $r):?><tr><td><?php echo esc_html($r['name']);?></td><td><?php echo esc_html($r['date']);?></td><?php foreach(['correct','wrong','blank','percent'] as $k):?><td><?php echo esc_html(number_format_i18n($r[$k],$k==='percent'?1:0));?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table><?php if(!$results):?><p>هنوز داده‌ای برای نمایش وجود ندارد.</p><?php endif;?></div></section></div>

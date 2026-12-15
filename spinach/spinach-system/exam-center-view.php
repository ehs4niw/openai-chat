<?php defined('ABSPATH') || exit;
$student = is_user_logged_in() && spinach_system_panel() === 'student';
$guest = !is_user_logged_in();
$items = $student ? spinach_system_assigned_exams(get_current_user_id()) : [];
$now = time();
$next = array_values(array_filter($items, static function($item) use($now){ return $item[1] >= $now; }));
$archive = get_posts(['post_type'=>'spinach_mock_exam','post_status'=>'publish','numberposts'=>4,'orderby'=>'date','order'=>'DESC']);
$tools = [['clipboard','آرشیو آزمون‌ها','دفترچه‌های منتشرشده و پاسخ‌نامه',sn_url('mock-exams')]];
if ($student || $guest) {
    foreach ([['calendar-alt','آزمون‌های من','برنامه و آزمون‌های اختصاص‌یافته','exams'],['edit','آزمون‌ساز شخصی','تنظیم و ساخت آزمون از بانک سؤال','builder'],['chart','کارنامه و تحلیل','نتایج آزمون‌های ثبت‌شده','reports']] as $tool) {
        $tools[]=[$tool[0],$tool[1],$tool[2],$student?spinach_system_panel_url($tool[3]):spinach_system_login_url($tool[3])];
    }
}
?>
<div class="sn-exam-center-v22"><header class="sn-public-exam-hero"><div><h1>مرکز آزمون اسپیناچ</h1><p>آزمون‌های اختصاصی، آرشیو و تحلیل عملکرد</p></div><?php if($student||$guest):?><a class="sn-button" href="<?php echo esc_url($student?spinach_system_panel_url('exams'):spinach_system_login_url('exams'));?>">آزمون‌های من</a><?php endif;?></header>
<div class="sn-exam-center-layout"><div><section class="sn-card"><h2>ابزارهای آزمون</h2><div class="sn-exam-tools"><?php foreach($tools as [$icon,$title,$text,$url]):?><a href="<?php echo esc_url($url);?>" class="sn-exam-tool"><span class="sn-exam-tool-icon"><?php spinach_system_admin_icon($icon);?></span><h3><?php echo esc_html($title);?></h3><p><?php echo esc_html($text);?></p><span class="sn-button">مشاهده</span></a><?php endforeach;?></div></section>
<section class="sn-card"><h2>آزمون‌های منتشرشده</h2><?php if(!$archive):?><p>هنوز آزمونی منتشر نشده است.</p><?php else:?><div class="sn-exam-published"><?php foreach($archive as $exam):?><article><strong><?php echo esc_html($exam->post_title);?></strong><small><?php echo esc_html(get_the_date('', $exam));?></small><a class="sn-button sn-light" href="<?php echo esc_url(sn_url('mock-exams'));?>">آرشیو</a></article><?php endforeach;?></div><?php endif;?><a href="<?php echo esc_url(sn_url('mock-exams'));?>">مشاهده همه آزمون‌ها</a></section></div>
<aside><?php if($student):?><section class="sn-card"><h2>وضعیت آزمون‌های من</h2><div class="sn-exam-summary"><div><strong><?php echo esc_html(number_format_i18n(count($items)));?></strong>اختصاص‌یافته</div><div><strong><?php echo esc_html(number_format_i18n(count($next)));?></strong>پیش رو</div></div><h3>نزدیک‌ترین آزمون</h3><?php if($next):?><p><?php echo esc_html($next[0][0]->post_title);?></p><p><?php echo esc_html(wp_date('Y/m/d H:i',$next[0][1]));?></p><?php else:?><p>آزمون آینده‌ای ثبت نشده است.</p><?php endif;?><a class="sn-button" href="<?php echo esc_url(spinach_system_panel_url('reports'));?>">کارنامه و تحلیل</a></section><?php elseif($guest):?><section class="sn-card"><h2>حساب دانش‌آموزی</h2><p>برای مشاهده آزمون‌های اختصاصی و کارنامه وارد شوید.</p><a class="sn-button" href="<?php echo esc_url(spinach_system_login_url('exams'));?>">ورود</a></section><?php endif;?></aside></div></div>

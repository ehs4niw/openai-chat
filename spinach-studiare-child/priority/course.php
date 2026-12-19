<?php
defined('ABSPATH') || exit;
// The plugin has already restricted $samples to available public previews.
$posters=(array)$course->get_meta('_sn_ui_posters');
$teacher_photo=absint($course->get_meta('_sn_ui_teacher_image'));
$gift=$course->get_meta('_sn_ui_gift');
$audience=$course->get_meta('_sn27_course_0');
$preview=$sample?'watch-'.$sample_key:($trailer?'trailer':'');
$info=[
 ['clock','مدت دوره',$duration?$duration_label:''],
 ['layers','تعداد جلسات',$fa(count($lessons)).' جلسه'],
 ['video','نوع آموزش',$resource_count?'ویدیو و جزوه':'ویدیو'],
 ['list-checks','ارزیابی',$exam_count?$fa($exam_count).' آزمون':$course->get_meta('_sn27_course_2')],
 ['headphones','پشتیبانی',$course->get_meta('_sn_ui_support')],
 ['infinity','دسترسی',$free?'رایگان':($course->get_meta('_sn_catalog_access')?:'با خرید دوره')]
];
$bundle=$view==='package';
if($bundle)require __DIR__.'/package-data.php';
?>
<div class="course-top">
<section class="box hero">
<?php if($preview): ?><button class="course-cover" data-open="<?php echo esc_attr($preview); ?>" aria-label="پخش نمونه"><?php else: ?><div class="course-cover"><?php endif; ?>
<?php echo $hero?wp_get_attachment_image($hero,'full',false,['fetchpriority'=>'high','alt'=>$title]):$course->get_image('large'); ?>
<?php echo $preview?'</button>':'</div>'; ?>
<div class="course-copy">
<span><?php echo $bundle?sn_course_icon('layers',16).' پکیج آموزشی':sn_course_icon('circle-play',16).' دوره آموزشی ویدیویی'; ?></span>
<h1><?php echo esc_html($title); ?></h1>
<?php if($bundle && $subjects): ?><strong class="subjects"><?php echo esc_html(implode("، ",array_keys($subjects))); ?></strong><?php elseif($teacher && !$bundle): ?><div class="teacher"><?php if($teacher_photo)echo wp_get_attachment_image($teacher_photo,'thumbnail'); ?> مدرس دوره <strong><?php echo esc_html($teacher); ?></strong></div><?php endif; ?>
<p><?php echo esc_html(wp_strip_all_tags($course->get_short_description())); ?></p>
<?php if($card_message) echo '<p>'.esc_html($card_message).'</p>'; ?>
<?php if($bundle): ?><div class="bundle-stats"><?php foreach(array_slice($info,3) as [$icon,$label,$value]) if($value)echo '<span>'.sn_course_icon($icon,17).' '.esc_html($value).'</span>'; ?></div><?php endif; ?>
<div class="enroll">
<?php if(!$available && $can_learn): ?><div class="price"><?php echo wp_kses_post(sn_store_price($course,true)); ?></div><?php endif; ?>
<?php if($preview): ?><button class="btn" data-open="<?php echo esc_attr($preview); ?>"><?php echo sn_course_icon('circle-play'); ?><?php echo $bundle?'معرفی پکیج':'پیش‌نمایش رایگان'; ?></button><?php elseif($bundle): ?><a href="#sn-detail-intro" class="btn">معرفی پکیج</a><?php endif; ?>
<?php if($manage_url): ?><a href="<?php echo esc_url($manage_url); ?>" class="btn dark">ویرایش <?php echo esc_html($subject); ?></a>
<?php elseif($can_learn && $available): ?><a href="<?php echo esc_url($learning); ?>" class="btn dark"><?php echo esc_html($card_button); ?></a>
<?php elseif($can_learn && $course->is_purchasable() && $course->is_in_stock()): ?>
<form method="post" action="<?php echo esc_url($course->get_permalink()); ?>"><?php do_action('woocommerce_before_add_to_cart_button'); ?>
<button class="btn dark" name="add-to-cart" value="<?php echo $id; ?>"><?php echo sn_course_icon('shopping-cart').esc_html($card_button); ?></button><?php do_action('woocommerce_after_add_to_cart_button'); ?></form>
<?php elseif($can_learn): ?><span>ثبت‌نام بسته است</span><?php endif; ?>
</div></div></section>
<aside>
<section class="box course-info"><h2>اطلاعات <?php echo esc_html($subject); ?></h2><dl>
<?php foreach($info as [$icon,$label,$value]): if(!$value)continue; ?>
<div><dt><?php echo sn_course_icon($icon).esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div>
<?php endforeach; ?></dl></section>
<section class="box course-rating"><h2><?php echo sn_course_icon('star'); ?> امتیاز کاربران</h2><?php $rating(); ?></section>
<?php if($gift): ?><section class="box gift"><div><strong>هدیه همراه خرید</strong><p><?php echo esc_html($gift); ?></p></div>
<?php $image=absint($course->get_meta('_sn_ui_gift_image')); echo $image?wp_get_attachment_image($image,'medium'):sn_course_icon('gift',68); ?></section><?php endif; ?>
</aside>
<nav class="box jump">
<a href="#sn-detail-intro" class="btn dark"><?php echo sn_course_icon('info'); ?>معرفی <?php echo esc_html($subject); ?></a>
<a href="#sn-detail-lessons"><?php echo sn_course_icon('list'); ?><?php echo $bundle?'دوره‌های پکیج':'سرفصل‌ها'; ?></a>
<?php if($bundle && $lessons && !$preview): ?><button data-open="bundle-outline"><?php echo sn_course_icon('list-video'); ?>جلسات همراه</button><?php endif; ?>
<?php if($bundle && $resources): ?><a href="#bundle-resources"><?php echo sn_course_icon('files'); ?>منابع همراه</a><?php endif; ?>
<?php if($preview): ?><a href="#sn-detail-sample"><?php echo sn_course_icon('circle-play'); ?>نمونه جلسات</a><?php endif; ?>
<button data-open="feedback"><?php echo sn_course_icon('message-square'); ?>نظرات کاربران</button></nav>
<div class="about" id="sn-detail-intro">
<section class="box"><h2>درباره <?php echo esc_html($subject); ?></h2><div><?php echo wp_kses_post(wpautop($course->get_description())); ?></div>
<?php if($audience): ?><div class="target"><?php echo sn_course_icon('target',35); ?><div><strong>مناسب برای</strong><?php echo esc_html($audience); ?></div></div><?php endif; ?></section>
<section class="box"><h2>ویژگی‌های <?php echo esc_html($subject); ?></h2><?php $render_features(); ?></section></div></div>
<?php if($bundle) require __DIR__.'/package-list.php'; ?>
<?php if(!$bundle || $preview || $lessons): ?>
<?php if($bundle && !$preview): ?><dialog id="bundle-outline" aria-label="جلسات همراه"><?php echo $close; endif; ?>
<div class="curriculum">
<?php if($preview): ?>
<section class="box previews" id="sn-detail-sample"><h2><?php echo sn_course_icon('circle-play'); ?> نمونه جلسات <small>تماشای رایگان</small></h2>
<?php $n=0; foreach($samples as $key=>$row): $n++; ?>
<button data-open="watch-<?php echo esc_attr($key); ?>" class="clip">
<span><?php echo wp_get_attachment_image(absint($posters[$key]??$hero),'large'); if(empty($posters[$key]))echo sn_course_icon('circle-play',36); ?></span>
<div><strong><?php echo esc_html($row['title']); ?></strong><p>فصل <?php echo esc_html($fa(1+(int)array_search($row['chapter'],array_keys($chapters),true))); ?>　 <?php echo esc_html($fa($row['duration']??0)); ?> دقیقه</p></div>
<?php echo sn_course_icon('arrow-left'); ?></button>
<dialog id="watch-<?php echo esc_attr($key); ?>" aria-label="نمونه جلسه"><?php echo $close; spinach_course_video($row['video'],$posters[$key]??$hero,'sample-'.$key,true); ?></dialog>
<?php endforeach; if($trailer): ?><button class="btn" data-open="trailer">ویدیوی معرفی <?php echo esc_html($subject); ?></button>
<dialog id="trailer" aria-label="معرفی <?php echo esc_html($subject); ?>"><?php echo $close; spinach_course_video($trailer,$hero,'trailer-video',true); ?></dialog><?php endif; ?>
</section>
<?php endif; ?>
<?php if(!$bundle || $lessons): ?><section class="box chapters" id="<?php echo $bundle?'bundle-lessons':'sn-detail-lessons'; ?>"><h2><?php echo sn_course_icon('list'); ?>سرفصل‌های دوره<small><?php echo $fa(count($lessons)); ?> جلسه</small></h2>
<?php foreach($chapters as $chapter=>$items): ?>
<details <?php if($chapter===array_key_first($chapters))echo 'open'; ?>><summary><?php echo esc_html($chapter); ?><small><?php echo $fa(count($items)); ?> جلسه</small><?php echo sn_course_icon('chevron-down',17); ?></summary>
<?php $j=0; foreach($items as $key=>$row): $can_play=$available&&$can_learn&&sn_lesson_is_available($row,$id,$user->ID);
if($can_play)echo '<a href="'.esc_url(add_query_arg('lesson',$key,$learning)).'"';
elseif(isset($samples[$key]))echo '<button data-open="watch-'.esc_attr($key).'"';
else echo '<div'; ?>
 class="lesson" <?php if(++$j>3)echo 'hidden'; ?>><?php echo sn_course_icon($can_play||isset($samples[$key])?'circle-play':'lock',16).esc_html($row['title']); ?><small><?php echo esc_html($fa($row['duration']??0)); ?> دقیقه</small>
<?php echo $can_play?'</a>':(isset($samples[$key])?'</button>':'</div>'); endforeach; ?>
<?php if(count($items)>3): ?><button class="expand">نمایش <?php echo $fa(count($items)-3); ?> جلسه دیگر</button><?php endif; ?></details>
<?php endforeach; if(!$chapters)echo '<p>هنوز جلسه‌ای منتشر نشده است.</p>'; ?>
</section><?php endif; ?>
</div>
<?php if($bundle && !$preview)echo '</dialog>'; endif; if($links): ?><section class="box more"><h2>منابع مرتبط</h2>
<div class="steps"><?php $arrows(true);$arrows(false); ?></div><div class="related"><?php $related(); ?></div></section><?php endif; ?>

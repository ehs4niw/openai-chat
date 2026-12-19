<?php defined('ABSPATH') || exit; ?>
<section class="box bundle-list" id="sn-detail-lessons">
<h2><?php echo sn_course_icon('layers',22); ?> دوره‌های داخل پکیج</h2>
<div class="members">
<?php foreach($courses as [$item,$total,$length]):
    $member_id=$item->get_id();
    $can_open=$access && spinach_catalog_student_course($member_id,$user);
    $url=$can_open?add_query_arg('course',$member_id,$learning):$item->get_permalink();
?>
<a href="<?php echo esc_url($url); ?>">
<?php echo $item->get_image('medium_large'); ?>
<strong><?php echo esc_html($item->get_name()); ?></strong>
<small><?php echo esc_html($fa($total).' جلسه　 '.$time_label($length)); ?></small>
<div><?php echo $can_open?'ادامه یادگیری':wp_kses_post(sn_store_price($item)); ?><?php echo sn_course_icon('arrow-left'); ?></div>
</a>
<?php endforeach; ?>
</div>
<?php if(!$courses): ?><p>هنوز دوره‌ای برای نمایش در این پکیج ثبت نشده است.</p><?php endif; ?>
</section>
<?php if($resources): ?>
<section class="box more" id="bundle-resources"><h2>منابع همراه</h2><div class="related">
<?php foreach($resources as $item): ?>
<a href="<?php echo esc_url($item->get_permalink()); ?>"><?php echo $item->get_image('thumbnail'); ?><strong><?php echo esc_html($item->get_name()); ?></strong></a>
<?php endforeach; ?></div></section>
<?php endif; ?>

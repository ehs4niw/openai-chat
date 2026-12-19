<?php
defined('ABSPATH') || exit;
global $product;
if ($view==='book') the_post();
$product=wc_get_product(get_queried_object_id());
$id=$product->get_id();
$title=$product->get_name();
$feature_lines=spinach_catalog_lines($product->get_meta('_sn_catalog_features') ?: '');
$render_features=static function()use($feature_lines){
    echo '<ul class="benefits">';
    foreach($feature_lines as $line)echo '<li>'.sn_course_icon('check',22).esc_html($line).'</li>';
    echo '</ul>';
};
$rating=static function()use($product){
    $count=$product->get_review_count();
    $avg=$product->get_average_rating();
    echo '<button class="ratings" data-open="feedback">';
    echo '<span>'.esc_html(str_repeat('★',round($avg)).str_repeat('☆',5-round($avg))).'</span>';
    if($avg>0) echo '<b>'.esc_html(sn_course_num(number_format_i18n($avg,1))).' از ۵</b>';
    echo '<small>'.esc_html(sn_course_num($count)).' دیدگاه</small></button>';
};
$links=$product->get_upsell_ids() ?: wc_get_related_products($id,6);
$related=static function()use($links){
    foreach($links as $other){
        $p=wc_get_product($other);
        if(!$p||!$p->is_visible()||$p->get_status()!=='publish'||post_password_required($other))continue;
        echo '<a href="'.esc_url($p->get_permalink()).'">'.$p->get_image('medium').'<div><strong>'.esc_html($p->get_name()).'</strong><small>'.wp_kses_post(sn_store_price($p)).'</small></div>'.sn_course_icon('arrow-left').'</a>';
    }
};
$close='<button type="button" data-close>'.sn_course_icon('x').' بستن</button>';
$arrows=static function($prev){
    printf('<button type="button" class="round" data-shift="%d" aria-label="%s">%s</button>',$prev?-1:1,$prev?'قبلی':'بعدی',sn_course_icon($prev?'chevron-right':'chevron-left',18));
};
$facet=$view==='package'?['package','پکیج‌های کنکور']:
    ($view==='book'?['book','کتاب‌های چاپی']:['course','دوره‌های ویدیویی']);
?>
<main class="wrap detail" data-source="<?php echo esc_attr($view); ?>">
<nav class="crumb"><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo sn_course_icon('house'); ?> خانه</a>
<?php echo sn_course_icon('chevron-left',15); ?><a href="<?php echo esc_url(sn_url('shop')); ?>">فروشگاه</a>
<?php echo sn_course_icon('chevron-left',15); ?><a href="<?php echo esc_url(add_query_arg('sp_type',$facet[0],sn_url('shop'))); ?>"><?php echo esc_html($facet[1]); ?></a>
<?php echo sn_course_icon('chevron-left',15); ?><strong><?php echo esc_html($title); ?></strong>
<button data-favorite="<?php echo absint($id); ?>" aria-pressed="false" aria-label="ذخیره در این مرورگر"><?php echo sn_course_icon('bookmark'); ?></button>
<button data-share aria-label="اشتراک‌گذاری"><?php echo sn_course_icon('share-2'); ?></button></nav>
<?php wc_print_notices();
if ($view==='course'||$view==='package') {
    require sn_course_content_file('detail');
} else require __DIR__.'/book.php'; ?>
<dialog id="feedback" aria-label="دیدگاه‌ها"><?php echo $close; sn_render_product_reviews($product); ?></dialog>
</main>

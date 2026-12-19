<?php
defined('ABSPATH') || exit;
$images=array_values(array_unique(array_filter(array_merge([$product->get_image_id()],$product->get_gallery_image_ids()),'wp_attachment_is_image')));
$pages=array_values(array_filter((array)$product->get_meta('_sn_book_samples'),'wp_attachment_is_image'));
$meta=static fn($k)=>$product->get_meta('_sn_catalog_'.$k);
$subject=trim($meta('subject'));
$parts=$subject?explode($subject,$title,2):[$title];
?>
<section class="book-top">
<div class="gallery" data-strip>
<div class="cover"><?php echo $images?wp_get_attachment_image($images[0],'full',false,['fetchpriority'=>'high','alt'=>$title]):$product->get_image('large'); ?></div>
<?php if(count($images)>1): ?><div class="rail"><?php $arrows(true); ?><div>
<?php foreach($images as $i=>$mid): ?><button data-select="<?php echo esc_url(wp_get_attachment_image_url($mid,'full')); ?>" aria-current="<?php echo $i?'false':'true'; ?>" aria-label="تصویر <?php echo $i+1; ?>"><?php echo wp_get_attachment_image($mid,'medium'); ?></button><?php endforeach; ?>
</div><?php $arrows(false); ?></div><?php endif; ?>
</div>
<div class="book-copy">
<div class="book-name"><h1><?php echo esc_html($parts[0]); if(isset($parts[1]))echo '<em>'.esc_html($subject).'</em>'.esc_html($parts[1]); ?></h1><b><?php echo sn_course_icon('book-open',16); ?> کتاب چاپی</b></div>
<?php $rating(); $render_features(); if(!$feature_lines)echo wp_kses_post($product->get_short_description()); ?>
<form method="post" class="box purchase" action="<?php echo esc_url($product->get_permalink()); ?>">
<div class="price"><?php echo wp_kses_post(sn_store_price($product,true)); ?>
<?php if($product->needs_shipping() && $product->get_meta('_sn_free_shipping')==='yes'): ?>
<div class="shipping"><?php echo sn_course_icon('truck',47); ?><div>ارسال رایگان<small>به سراسر ایران</small></div></div><?php endif; ?></div>
<?php if($product->is_purchasable() && $product->is_in_stock()):
$min=max(1,$product->get_min_purchase_quantity()); $max=$product->get_max_purchase_quantity();
do_action('woocommerce_before_add_to_cart_button'); ?>
<div class="order">
<button class="btn dark" name="add-to-cart" value="<?php echo $id; ?>" formaction="<?php echo esc_url(add_query_arg('sn_buy_now','1',$product->get_permalink())); ?>"><?php echo sn_course_icon('zap'); ?>خرید فوری</button>
<button class="btn" name="add-to-cart" value="<?php echo $id; ?>"><?php echo sn_course_icon('shopping-cart'); ?>افزودن به سبد</button>
<?php if(!$product->is_sold_individually()): ?>
<div class="count">تعداد <div><button type="button" data-step="1" aria-label="افزایش تعداد">+</button>
<input name="quantity" type="number" aria-label="تعداد کتاب" required step="1" min="<?php echo (int)$min; ?>" value="<?php echo (int)$min; ?>" <?php if($max>0)echo 'max="'.(int)$max.'"'; ?>>
<button type="button" data-step="-1" aria-label="کاهش تعداد">−</button></div></div>
<?php endif; ?></div><?php do_action('woocommerce_after_add_to_cart_button'); else: ?><p>در حال حاضر امکان خرید وجود ندارد.</p><?php endif; ?>
<?php if($pages): ?><a href="#sn-book-samples" class="btn"><?php echo sn_course_icon('book-open'); ?>مشاهده نمونه کتاب</a><?php endif; ?>
</form></div></section>
<?php if($pages): ?>
<section class="box sample" id="sn-book-samples" data-strip>
<div><h2>نمونه صفحات کتاب</h2><strong><?php echo sn_course_icon('eye'); ?> پیش‌نمایش عمومی</strong><p>پیش از خرید، چند صفحه از بخش‌های مختلف کتاب را ورق بزنید</p></div>
<div class="rail"><?php $arrows(true); ?><div>
<?php foreach($pages as $i=>$mid): ?><button data-select="<?php echo esc_url(wp_get_attachment_image_url($mid,'full')); ?>">
<?php echo wp_get_attachment_image($mid,'medium',false,['alt'=>'']); echo esc_html(get_post_meta($mid,'_wp_attachment_image_alt',true)?:'صفحه '.sn_course_num($i+1)); ?></button><?php endforeach; ?>
</div><?php $arrows(false); ?></div>
<dialog id="pages" aria-label="کتاب‌خوان نمونه"><?php echo $close; ?><div><?php $arrows(true); ?><img alt="نمونه صفحه"><?php $arrows(false); ?></div></dialog>
</section>
<?php endif;
$quotes=get_posts(['post_type'=>'spinach_review','post_status'=>'publish','has_password'=>false,'numberposts'=>-1,'meta_key'=>'_sn_catalog_related_product','meta_value'=>$id,'orderby'=>['menu_order'=>'ASC','date'=>'DESC']]);
$illustrations=[
 ['مرور نکات کلیدی','خلاصه انتهای فصل‌ها باعث شد برای مرور سریع مجبور نباشم کل درس‌نامه رو دوباره بخونم'],
 ['تست‌های طبقه‌بندی‌شده','اول سؤال‌های ساده‌تر رو حل کردم و بعد از تسلط روی هر مبحث سراغ تست‌های ترکیبی رفتم'],
 ['پاسخ‌های تشریحی','بررسی علت رد هر گزینه کمکم کرد اشتباه‌های تکراری توی آزمون‌هام کمتر بشه']];
$render_quotes=static function($entries)use($illustrations){
    foreach($entries?:$illustrations as $entry){
        $example=is_array($entry);
        [$name,$copy]=$example?$entry:[$entry->post_title,$entry->post_content];
        echo '<blockquote class="box">'.sn_course_icon('quote',25).'<strong>'.esc_html($name).'</strong><small>'.esc_html($example?'نمونه':get_post_meta($entry->ID,'_sn_catalog_context',true)).'</small><p>'.esc_html(wp_strip_all_tags($copy)).'</p></blockquote>';
    }
};
?>
<section class="box experiences"><h2><?php echo sn_course_icon('trophy',31); ?>تجربه مطالعه <?php echo esc_html($title); ?></h2>
<p><?php echo $quotes?'تجربه خوانندگان این کتاب':'روایت‌های نمونه برای نمایش طرح'; ?></p>
<div class="quotes"><?php $render_quotes(array_slice($quotes,0,3)); ?></div>
<button class="btn" data-open="experiences">مشاهده همه تجربه‌ها <?php echo sn_course_icon('arrow-left',16); ?></button>
<dialog id="experiences" aria-label="همه تجربه‌ها"><?php echo $close; $render_quotes($quotes); ?></dialog></section>
<section class="book-info">
<div class="box"><h2>معرفی کتاب</h2><div class="text"><?php echo wp_kses_post(wpautop($product->get_description())); ?></div>
<div class="types"><?php foreach(['book-open'=>'درس‌نامه','target'=>'بانک تست','check'=>'جمع‌بندی'] as $icon=>$label) echo '<span>'.sn_course_icon($icon,23).$label.'</span>'; ?></div></div>
<div class="box"><h2>مشخصات نشر</h2><dl>
<?php foreach(['author'=>['user-round','نویسنده'],'publisher'=>['book-open','ناشر'],'format'=>['scan','قطع'],'pages'=>['files','تعداد صفحات'],'edition'=>['printer','نوبت چاپ'],'year'=>['calendar','سال چاپ'],'isbn'=>['bookmark','شابک']] as $key=>[$icon,$label]):
$value=$meta($key); if(!$value)continue; ?>
<div><dt><?php echo sn_course_icon($icon,19).' '.$label; ?></dt><dd><?php echo esc_html($key==='isbn'?$value:sn_course_num($value)); ?></dd></div>
<?php endforeach; ?></dl></div>
<div class="box"><h2>دیدگاه کاربران</h2>
<?php $reviews=get_comments(['post_id'=>$id,'status'=>'approve','type'=>'review','number'=>2]);
foreach($reviews as $r): ?>
<article><?php echo sn_course_icon('user-round').' '.esc_html($r->comment_author); ?><span><?php echo str_repeat('★',min(5,absint(get_comment_meta($r->comment_ID,'rating',true)))); ?></span>
<p><?php echo esc_html(wp_trim_words($r->comment_content,16)); ?></p></article>
<?php endforeach; if(!$reviews)echo '<p>هنوز دیدگاهی ثبت نشده است.</p>'; ?>
<button class="btn" data-open="feedback"><?php echo sn_course_icon('message-square'); ?>مشاهده همه دیدگاه‌ها</button></div>
<div class="box"><h2>محصولات مرتبط</h2><div class="related"><?php $related(); ?></div></div>
</section>

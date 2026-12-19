<?php
defined('ABSPATH') || exit;
$tab='manage-courses';
$edit_id=absint($_GET['edit']??0);
$item=$edit_id?wc_get_product($edit_id):null;
$record_status=$item?$item->get_status():'draft';
$teacher_ids=$item?wp_parse_id_list($item->get_meta('_studiare_course_teachers')):[];
$meta=static function($key,$default='') use($item){return $item && $item->meta_exists($key)?$item->get_meta($key):$default;};
$val=static function($key,$default='') use($meta){return esc_attr($meta('_sn_catalog_'.$key,$default));};
$ico='sn_course_icon';
$link=static function($target){return esc_url(spinach_system_panel_url($target));};
$user=wp_get_current_user();
$ready=sn244_core_ready();
$steps=['مشخصات دوره','محتوا و آزمون‌ها','فروش و انتشار'];
$teachers=get_posts(['post_type'=>'teacher','post_status'=>'publish','numberposts'=>-1]);
$cover=$item?wp_get_attachment_image_url($item->get_image_id(),'full'):'';
$poster=$item?wp_get_attachment_image_url((int)$meta('_sn_course_hero'),'medium'):'';
$price=$item?$meta('_sn_paid_regular',$item->get_regular_price()):'';
$sale=$item?$meta('_sn_paid_sale',$item->get_sale_price()):'';
$visibility=$item?$item->get_catalog_visibility():'visible';
$money=get_woocommerce_currency()==='IRT'?'تومان':get_woocommerce_currency_symbol();
sn_course_ui_start('editor');
?>
<aside class="sc-side">
<a class="sc-brand" href="<?=esc_url(home_url('/'))?>"><img src="<?=esc_url(plugins_url('../panel-assets/logo.webp',__FILE__))?>" alt=""><div>آکادمی اسپیناچ<small>پنل مدیرکل</small></div></a>
<nav><small>مدیریت</small>
<?php foreach(['dashboard'=>['layout-dashboard','داشبورد'],'manage-students'=>['users','دانش‌آموزان'],'educational-content'=>['layers','آموزش و فروشگاه'],'manage-classes'=>['video','کلاس‌های آنلاین'],'question-bank'=>['clipboard-list','آزمون‌ها'],'manage-consultation'=>['headphones','مشاوره'],'manage-reports'=>['chart-column','گزارش‌ها'],'manage-settings'=>['settings','تنظیمات']] as $key=>[$icon,$title]):?>
<a class="<?=$key==='educational-content'?'sc-active':''?>" href="<?=$link($key)?>"><?=$ico($icon,22).$title?></a>
<?php if($key==='educational-content'):?><div class="sc-sub">
<?php foreach(['add-resource'=>'افزودن منبع جدید','manage-courses'=>'دوره‌ها و پکیج‌ها','manage-products'=>'محصولات فروشگاه','manage-handouts'=>'جزوات کتابخانه','manage-textbooks'=>'کتاب‌های درسی','shop-facets'=>'منابع پیشنهادی'] as $sub=>$label):?>
<a href="<?=$link($sub==='shop-facets'?'library-featured':$sub)?>"><?=$label?><?=$sub==='add-resource'?$ico('plus',18):''?></a>
<?php endforeach;?></div><?php endif;endforeach;?>
<a class="sc-home" href="<?=esc_url(home_url('/'))?>"><?=$ico('external-link')?> مشاهده سایت</a>
</nav></aside>
<div class="sc-desk">
<header class="sc-bar"><button type="button" data-menu aria-label="منو"><?=$ico('panel-right',23)?></button>
<nav><a href="<?=$link('dashboard')?>">داشبورد</a><?=$ico('chevron-left',16)?><a href="<?=$link('educational-content')?>">آموزش و فروشگاه</a><?=$ico('chevron-left',16)?><strong>افزودن منبع جدید</strong></nav>
<a class="sc-push" href="<?=$link('manage-products')?>" title="جستجوی محصولات"><?=$ico('search',22)?></a><a href="<?=$link('advice')?>" title="پیام‌ها"><?=$ico('bell',22)?></a>
<a href="<?=esc_url(get_edit_profile_url())?>"><?=$ico('chevron-down',16)?><span><?=esc_html($user->display_name)?><small>مدیرکل</small></span><?=get_avatar($user->ID,44)?:$ico('user-round',36)?></a></header>
<main><form data-studio="course" method="post" enctype="multipart/form-data" action="<?=esc_url(admin_url('admin-post.php?action=spinach_admin_save'))?>">
<?php wp_nonce_field('spinach_admin_save_manage-courses_'.$edit_id);
$hidden=['action'=>'spinach_admin_save','tab'=>$tab,'id'=>$edit_id,'sn_editor'=>1,'sn_ui_course'=>1,'sn_kind'=>'course','sn_ui_request'=>wp_generate_uuid4()];
if($ready){$hidden['sn244_native_teacher_present']=1;$hidden['sn244_native_present']=1;}
if($item && $item->get_meta('_sn244_native_lesson_map'))$hidden['sn_native_revision']=sn_native_curriculum_revision($item);
foreach($hidden as $key=>$v):?><input type="hidden" name="<?=$key?>" value="<?=esc_attr($v)?>"><?php endforeach;?>
<div class="sc-top"><h1><i><?=$ico('monitor-play',30)?></i><?=$item?'ویرایش':'افزودن'?> دوره آموزشی</h1>
<span role="status" class="sc-push"><?=$ico('cloud-check')?> <span data-state><?=($_GET['sn244_sync']??'')==='failed'?'خطای اتصال جلسات':(isset($_GET['saved'])?'تغییرات ذخیره شد':'')?></span></span>
<button class="sc-btn" name="status" value="draft" formnovalidate><?=$ico('save')?> <?=$record_status==='publish'?'انتقال به پیش‌نویس':'ذخیره پیش‌نویس'?></button></div>
<nav class="sc-card sc-steps"><?php foreach($steps as $idx=>$step):?>
<button type="button" data-step="<?=$idx?>"><i><?=$ico(['pencil','layers','send'][$idx],28)?><?=$ico('check',28)?></i><span><small>مرحله <?=['اول','دوم','سوم'][$idx]?></small><?=$step?></span></button>
<?php if($idx<2):?><span><?=$ico('arrow-left')?></span><?php endif;endforeach;?></nav>
<div class="sc-grid">
<div class="sc-stages">
<section data-stage>
<div class="sc-card sc-base">
<h2><i><?=$ico('book-open')?></i>اطلاعات پایه<button type="button" class="sc-pill sc-push" data-popup="extra"><?=$ico('monitor-play',15)?> دوره آموزشی</button></h2>
<div class="sc-fields">
<label>عنوان دوره آموزشی<span><?=$ico('pencil',17)?><input name="title" required value="<?=esc_attr($item?$item->get_name():'')?>"></span></label>
<label>نامک صفحه<span><?=$ico('link',17)?><input dir="ltr" name="sn_slug" value="<?=esc_attr($item?rawurldecode($item->get_slug()):'')?>"></span></label>
</div><div class="sc-fields sc-three">
<?php foreach(['grade'=>'graduation-cap','subject'=>'book-open','category'=>'folder'] as $facet=>$icon):?>
<div class="sc-pick"><?=$ico($icon,18)?><?php sn_shop_facet_field($facet,$edit_id,$meta('_sn_catalog_'.$facet));?></div>
<?php endforeach;?>
<div>مدرس دوره<button type="button" class="sc-field" data-popup="teachers"><span data-teacher></span><?=$ico('chevron-down',16)?></button></div>
<?php foreach(['format'=>['نوع آموزش','monitor',['ویدیوی ضبط‌شده','حضوری','ترکیبی']],'level'=>['سطح دوره','chart-no-axes-combined',['متوسط تا پیشرفته','مقدماتی','متوسط','پیشرفته']]] as $key=>[$label,$icon,$opts]):?>
<label><?=$label?><span><?=$ico($icon,18)?><select name="sn_ui_<?=$key?>"><?php foreach($opts as $opt):?><option <?php selected($meta('_sn_ui_'.$key),$opt);?>><?=$opt?></option><?php endforeach;?></select><?=$ico('chevron-down',16)?></span></label>
<?php endforeach;?></div></div>
<div class="sc-card sc-desc"><h2><i><?=$ico('align-right')?></i>معرفی و ویژگی‌ها<button type="button" data-popup="extra" class="sc-push">نمایش در صفحه محصول</button></h2>
<div class="sc-rich"><div><?php foreach(['bold','italic','underline','align-right','list','link'] as $cmd):?><button type="button" data-format="<?=$cmd?>" aria-label="<?=$cmd?>"><?=$ico($cmd,17)?></button><?php endforeach;?><span class="sc-push">معرفی کوتاه</span></div>
<div contenteditable="true" role="textbox" aria-label="معرفی کوتاه" data-rich><?=wp_kses_post($item?$item->get_short_description():'')?></div><textarea name="sn_summary" hidden></textarea></div>
<strong>ویژگی‌های برجسته</strong><div class="sc-chips"><div data-chips></div><button type="button" data-popup="features" aria-label="افزودن ویژگی"><?=$ico('plus',22)?></button></div>
</div></section>
<?php require __DIR__.'/stages.php';?>
</div>
<aside class="sc-preview">
<div class="sc-card"><h2 class="sc-lined">پیش‌نمایش محصول<button type="button" class="sc-push" data-preview aria-label="پیش‌نمایش"><?=$ico('eye',22)?></button></h2>
<label class="sc-cover"><img data-cover <?=$cover?'src="'.esc_url($cover).'"':'hidden'?> alt=""><span><?=$ico('image-up',40)?> انتخاب تصویر</span><input type="file" name="sn_cover[]" accept="image/png,image/jpeg,image/webp" hidden></label>
<div><span class="sc-pill"><?=$ico('monitor-play',15)?> دوره آموزشی</span><button type="button" data-image class="sc-btn sc-push"><?=$ico('image-up',16)?>تغییر تصویر</button></div>
<h3 data-title></h3><span data-by></span><div class="sc-cost"><b data-cost></b><small class="sc-push" data-count></small></div></div>
<div class="sc-card sc-progress"><h2 class="sc-lined">وضعیت تکمیل<small class="sc-push"></small></h2>
<div><i></i><i></i><i></i></div><?php foreach($steps as $n=>$caption):?><button type="button" data-go="<?=$n?>"><i><?=$ico('check',15)?></i><?=$caption?></button><?php endforeach;?></div>
</aside></div>
<footer class="sc-card"><button class="sc-btn" type="button" data-back><?=$ico('arrow-right')?>مرحله قبل</button><a href="<?=$link('manage-courses')?>" data-return><?=$ico('arrow-right')?>بازگشت به فهرست</a>
<button class="sc-btn sc-push" type="button" data-preview><?=$ico('eye')?>پیش‌نمایش</button>
<button type="button" class="sc-btn sc-dark" data-next>مرحله بعد <?=$ico('arrow-left')?></button>
<button class="sc-btn sc-green" name="status" value="publish" hidden><?=$ico('send')?><?=$item&&$record_status==='publish'?'به‌روزرسانی':'انتشار دوره آموزشی'?></button></footer>
<?php require __DIR__.'/dialogs.php';?>
<input type="hidden" name="sn244_complete" value="1">
</form></main></div>
<?php wp_footer(); ?></body></html>

<?php defined('ABSPATH') || exit;
if($tab==='manage-handouts'){require __DIR__.'/library-admin.php';return;}
$official=$tab==='manage-textbooks'; $type=$official?'spinach_textbook':'spinach_handout'; $url=spinach_system_panel_url($tab);
$id=absint($_GET['edit']??0); $record=$id?get_post($id):null;
if($id&&(!$record||$record->post_type!==$type||!current_user_can('edit_post',$id))) wp_die('دسترسی محدود است.');
$meta=static function($key)use($id){return $id?get_post_meta($id,'_sn_catalog_'.$key,true):'';};
$search=sanitize_text_field(wp_unslash(is_string($_GET['manage_search']??null)?$_GET['manage_search']:''));
$page=max(1,absint($_GET['manage_page']??1));
$view=!$official && ($_GET['resource_view']??'')==='books'?'books':'resources';
$show_form=$official||$id||isset($_GET['new'])||$view==='resources';
$args=['post_type'=>$view==='books'?'product':$type,'post_status'=>['publish','draft','private'],'posts_per_page'=>12,'paged'=>$page,'s'=>$search];
if($view==='books') $args['tax_query']=[['taxonomy'=>'product_cat','field'=>'slug','terms'=>array_map('sanitize_title',['spinach-books','کتاب‌ها'])]];
$filters=[]; foreach(['grade','track','subject'] as $k){$v=sanitize_text_field(wp_unslash(is_string($_GET['resource_'.$k]??null)?$_GET['resource_'.$k]:'')); if($v!==''){$filters['resource_'.$k]=$v;$args['meta_query'][]=['key'=>'_sn_catalog_'.$k,'value'=>$v];}}
$q=new WP_Query($args);
?>
<div class="sn-resource-admin sn-resource-v21 <?php echo $official?'sn-ministry':'sn-handouts'; ?>">
<header class="sn-oc-hero sn-resource-hero"><div class="sn-hero-symbol"><?php spinach_system_admin_icon($official?'book':'media-document'); ?></div><h2><?php echo $official?'کتاب‌های درسی وزارت آموزش‌وپرورش':'جزوات و کتابخانه اسپیناچ'; ?></h2><p>مدیریت منابع آموزشی، فایل‌ها و وضعیت انتشار</p></header>
<?php if(!$official): ?><nav class="sn-workspace-nav"><a class="sn-student-button" href="<?php echo esc_url($url); ?>">جزوه، PDF و کتاب رایگان</a><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('resource_view','books',$url)); ?>">کتاب‌های اسپیناچ</a><a class="sn-workspace-primary" href="<?php echo esc_url(spinach_system_panel_url('add-resource')); ?>">＋ افزودن منبع</a></nav><?php endif; ?>
<div class="sn-resource-columns <?php echo !$show_form?'sn-resource-list-only':''; ?>"><?php if($show_form): ?><section class="sn-student-card"><h2><?php echo $id?'ویرایش':'افزودن'; ?> <?php echo $official?'کتاب وزارتی':'منبع کتابخانه'; ?></h2>

<form data-sn-product-editor data-sn-workflow data-studio="textbook" id="sn-resource-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<?php wp_nonce_field('spinach_resource_save'); ?><input type="hidden" name="action" value="spinach_resource_save"><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="kind" value="<?php echo $official?'textbook':'handout'; ?>">
<?php sn27_steps("textbook"); ?><div class="sn-workflow-grid"><div><section data-sn-stage><label>عنوان <input required name="title" value="<?php echo esc_attr($record->post_title??''); ?>"></label>
<?php if(!$official): ?><label>نوع محتوا <select name="resource_kind"><?php foreach(['handout'=>'جزوه','pdf'=>'PDF','free-book'=>'کتاب رایگان'] as $k=>$label): ?><option value="<?php echo esc_attr($k); ?>" <?php selected(($meta('resource_kind') ?: sanitize_key(is_string($_GET['resource_kind']??null)?$_GET['resource_kind']:'')),$k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label><?php endif; ?>
<div class="sn-resource-fields"><?php foreach(['year'=>'سال تحصیلی'] as $k=>$label): ?><label><?php echo esc_html($label); ?><input name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($meta($k)); ?>"></label><?php endforeach; ?></div>
<div class="sn-resource-fields"><?php foreach(sn_shop_facets() as $facet=>$label) sn_shop_facet_field($facet,$id,$meta($facet)); ?></div><?php sn27_inputs("textbook",$id); ?></section><section data-sn-stage><?php sn27_outline_input($id); ?><div class="sn-resource-fields sn-resource-uploads"><label><?php spinach_system_admin_icon('upload'); ?> تصویر جلد <?php if($id) echo get_the_post_thumbnail($id,'thumbnail'); ?><input data-sn-local-cover type="file" name="sn_cover[]" accept="image/jpeg,image/png,image/webp"></label><label><?php spinach_system_admin_icon('media-document'); ?> فایل PDF <input data-sn-local-pdf type="file" name="resource_pdf" accept="application/pdf"><?php if($meta('file')): ?><a href="<?php echo esc_url($meta('file')); ?>">فایل فعلی</a><?php endif; ?></label></div>
<label>یا نشانی PDF <input type="url" name="file" placeholder="https://…"></label><label>توضیحات<textarea name="content" rows="3"><?php echo esc_textarea($record->post_content??''); ?></textarea></label></section><section data-sn-stage><h3>انتشار در کتاب‌های وزارتی</h3><p>برای انتشار، فایل PDF یا نشانی معتبر آن را وارد کنید.</p><label>وضعیت انتشار<select name="status"><option value="draft">پیش‌نویس</option><option value="publish" <?php selected($record->post_status??'','publish'); ?>>منتشرشده</option></select></label>
</section></div><aside class="sn-workflow-preview"><h3>پیش‌نمایش کتاب</h3><img data-sn-workflow-image="sn_cover[]" src="<?php echo esc_url(get_the_post_thumbnail_url($id,'medium')?:''); ?>" alt=""><strong data-sn-workflow-value="title"></strong><p data-sn-workflow-value="year"></p></aside></div><div class="sn-workflow-footer"><button type="button" class="sn-student-button" data-sn-back>مرحله قبل</button><button type="button" class="sn-student-button" data-sn-forward>مرحله بعد</button><button data-sn-publish class="sn-workspace-primary">ذخیره و ثبت</button> <a class="sn-student-button"  href="<?php echo esc_url($url); ?>">افزودن مورد جدید</a></div></form></section><?php endif; ?>
<section class="sn-student-card"><h2>فهرست <?php echo $official?'کتاب‌های وزارتی':'منابع کتابخانه'; ?> (<?php echo esc_html($q->found_posts); ?>)</h2><form method="get" class="sn-workspace-nav"><input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="<?php echo esc_attr($tab); ?>"><input type="hidden" name="resource_view" value="<?php echo esc_attr($view); ?>"><input name="manage_search" value="<?php echo esc_attr($search); ?>" placeholder="جست‌وجو"><button class="sn-student-button">جست‌وجو</button><div class="sn-resource-filter-row"><?php foreach(['grade'=>'همه پایه‌ها','track'=>'همه رشته‌ها','subject'=>'همه درس‌ها'] as $k=>$label): global $wpdb; $opts=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type=%s AND p.post_status IN ('publish','draft','private') AND m.meta_key=%s AND m.meta_value<>'' ORDER BY m.meta_value",$args['post_type'],'_sn_catalog_'.$k)); ?><select aria-label="<?php echo esc_attr($label); ?>" name="resource_<?php echo esc_attr($k); ?>"><option value=""><?php echo esc_html($label); ?></option><?php foreach($opts as $opt): ?><option <?php selected($filters['resource_'.$k]??'',$opt); ?>><?php echo esc_html($opt); ?></option><?php endforeach; ?></select><?php endforeach; ?></div></form>
<div class="sn-resource-table">
    <div class="sn-resource-table-head"><span>جلد</span><span>عنوان</span><span>پایه و درس</span><span>وضعیت</span><span>عملیات</span></div>
    <?php foreach ($q->posts as $item):
        $labels = array_filter([get_post_meta($item->ID,'_sn_catalog_grade',true),get_post_meta($item->ID,'_sn_catalog_subject',true)]);
        $target = add_query_arg('edit',$item->ID,$view==='books' ? spinach_system_panel_url('manage-books') : $url);
        $state = get_post_status_object($item->post_status);
        ?>
        <article class="sn-resource-row">
            <div><?php echo get_the_post_thumbnail($item->ID,'thumbnail'); ?></div>
            <strong><?php echo esc_html($item->post_title); ?></strong>
            <div class="sn-resource-chips"><?php foreach ($labels as $caption): ?><span><?php echo esc_html($caption); ?></span><?php endforeach; ?></div>
            <span class="sn-resource-state <?php echo $item->post_status==='publish'?'published':''; ?>"><?php echo esc_html($state ? $state->label : $item->post_status); ?></span>
            <div class="sn-resource-actions">
                <a class="sn-student-button" aria-label="<?php echo esc_attr('ویرایش '.$item->post_title); ?>" title="ویرایش" href="<?php echo esc_url($target); ?>"><?php spinach_system_admin_icon('edit'); ?></a>
                <?php if ($view!=='books' && current_user_can('delete_post',$item->ID)): ?>
                <form class="sn-resource-delete" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('این مورد به زباله‌دان منتقل شود؟')">
                    <?php wp_nonce_field('spinach_resource_delete_'.$item->ID); ?>
                    <input type="hidden" name="action" value="spinach_resource_delete">
                    <input type="hidden" name="id" value="<?php echo esc_attr($item->ID); ?>">
                    <button type="submit" aria-label="<?php echo esc_attr('حذف '.$item->post_title); ?>" title="حذف" class="sn-resource-trash"><?php spinach_system_admin_icon('trash'); ?></button>
                </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div><?php if(!$q->posts): ?><p>موردی ثبت نشده است.</p><?php endif; ?><?php if($q->max_num_pages>1) for($i=max(1,$page-2);$i<=min($q->max_num_pages,$page+2);$i++): ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['manage_page'=>$i,'manage_search'=>$search,'resource_view'=>$view]+$filters,$url)); ?>"><?php echo $i; ?></a> <?php endfor; ?></section></div></div>

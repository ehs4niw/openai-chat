<?php defined('ABSPATH')||exit;
// Native WooCommerce product fields. This partial is intentionally local to the product editor.
$sn244_item=$item??($product_detail??null);
$sn244_simple=!$sn244_item||$sn244_item->is_type('simple');
$sn244_id=$sn244_item?$sn244_item->get_id():0;
$sn244_system=sn244_system_category_ids();
$sn244_cats=$sn244_item?$sn244_item->get_category_ids():[];
$sn244_tags=$sn244_item?$sn244_item->get_tag_ids():[];
?>
<fieldset class="sn244-commerce-fields"><legend>تنظیمات فروش و دسته‌بندی ووکامرس</legend>
<p class="sn244-commerce-help">اطلاعات این بخش مستقیماً روی همین محصول ووکامرس ذخیره می‌شود؛ سفارش‌ها و شناسه محصول تغییر نمی‌کنند.</p>
<input type="hidden" name="sn244_commerce" value="1">
<div class="sn-note-fields sn-workflow-field-grid">
<?php if(current_user_can('assign_product_terms')): ?>
<input type="hidden" name="sn244_categories_present" value="1"><label>دسته‌بندی‌های فروشگاه (چند انتخاب)<select name="sn244_categories[]" multiple size="5"><?php foreach(get_terms(['taxonomy'=>'product_cat','hide_empty'=>false])?:[] as $term): if(!is_object($term)||empty($term->term_id)||in_array((int)$term->term_id,$sn244_system,true))continue; ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected(in_array((int)$term->term_id,$sn244_cats,true)); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select><small>دسته اصلی کتاب یا دوره به‌صورت خودکار حفظ می‌شود.</small></label>
<input type="hidden" name="sn244_tags_present" value="1"><label>برچسب‌های محصول<select name="sn244_tags[]" multiple size="5"><?php $sn244_terms=get_terms(['taxonomy'=>'product_tag','hide_empty'=>false]);foreach(is_wp_error($sn244_terms)?[]:$sn244_terms as $term): ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected(in_array((int)$term->term_id,$sn244_tags,true)); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<?php endif; ?>
<?php if($sn244_simple): ?>
<?php if($tab==='manage-products'): ?><label>قیمت تخفیف<input type="number" min="0" step="any" name="sn_sale_price" value="<?php echo esc_attr($sn244_item?$sn244_item->get_sale_price():''); ?>"></label><label>نمایش در فروشگاه<select name="sn_visibility"><?php foreach(['visible'=>'عمومی','catalog'=>'فقط فهرست','search'=>'فقط جست‌وجو','hidden'=>'پنهان'] as $v=>$label): ?><option value="<?php echo esc_attr($v); ?>" <?php selected($sn244_item?$sn244_item->get_catalog_visibility():'visible',$v); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label><label class="sn244-check"><input type="checkbox" name="sn_reviews_enabled" <?php checked(!$sn244_item||$sn244_item->get_reviews_allowed()); ?>> فعال بودن دیدگاه</label><?php endif; ?>
<label>شروع تخفیف (به وقت سایت)<input type="datetime-local" name="sn244_sale_from" value="<?php echo esc_attr(sn244_date_text($sn244_item?$sn244_item->get_date_on_sale_from():null)); ?>"></label>
<label>پایان تخفیف (به وقت سایت)<input type="datetime-local" name="sn244_sale_to" value="<?php echo esc_attr(sn244_date_text($sn244_item?$sn244_item->get_date_on_sale_to():null)); ?>"></label>
<?php if($tab!=='manage-books'): ?><label>شناسه کالا (SKU)<input name="sn244_sku" value="<?php echo esc_attr($sn244_item?$sn244_item->get_sku():''); ?>"></label><?php endif; ?>
<label>وضعیت مالیات<select name="sn244_tax_status"><?php foreach(['taxable'=>'مشمول مالیات','shipping'=>'فقط ارسال','none'=>'بدون مالیات'] as $k=>$label): ?><option value="<?php echo esc_attr($k); ?>" <?php selected($sn244_item?$sn244_item->get_tax_status():'taxable',$k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
<label>کلاس مالیات<select name="sn244_tax_class"><option value="">استاندارد</option><?php foreach(WC_Tax::get_tax_classes() as $name): $slug=sanitize_title($name); ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($sn244_item?$sn244_item->get_tax_class():'',$slug); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?></select></label>
<label class="sn244-check"><input type="checkbox" name="sn244_sold_individually" <?php checked($sn244_item?$sn244_item->is_sold_individually():($tab==='manage-courses'||!empty($sn244_pdf))); ?>> تنها یک عدد در هر سفارش</label>
<?php if($tab==='manage-books'||!empty($sn244_pdf)): ?><input type="hidden" name="sn244_download_controls" value="1"><label>سقف دانلود (خالی = نامحدود)<input type="number" min="0" name="sn244_download_limit" value="<?php echo esc_attr($sn244_item&&$sn244_item->get_download_limit()>=0?$sn244_item->get_download_limit():''); ?>"></label><label>انقضای دانلود، روز (خالی = نامحدود)<input type="number" min="0" name="sn244_download_expiry" value="<?php echo esc_attr($sn244_item&&$sn244_item->get_download_expiry()>=0?$sn244_item->get_download_expiry():''); ?>"></label><?php endif; ?>
<input type="hidden" name="sn244_cross_present" value="1"><label>محصولات مکمل سبد خرید<select name="sn244_cross[]" multiple size="4"><?php $selected_cross=$sn244_item?$sn244_item->get_cross_sell_ids():[];foreach(wc_get_products(['status'=>'publish','limit'=>-1,'orderby'=>'name']) as $p):if($p->get_id()===$sn244_id)continue; ?><option value="<?php echo esc_attr($p->get_id()); ?>" <?php selected(in_array($p->get_id(),$selected_cross,true)); ?>><?php echo esc_html($p->get_name()); ?></option><?php endforeach; ?></select></label>
<label>یادداشت پس از خرید<textarea name="sn244_purchase_note" rows="3"><?php echo esc_textarea($sn244_item?$sn244_item->get_purchase_note():''); ?></textarea></label>
<?php endif; ?></div></fieldset>

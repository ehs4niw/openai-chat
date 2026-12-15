<?php
defined('ABSPATH') || exit;
$product_detail = $type === 'product' && $record ? wc_get_product($record->ID) : null;
?>
<fieldset class="sn-catalog-editor">
    <legend><?php echo $type === 'product' ? 'اطلاعات صفحهٔ محصول' : ($tab === 'manage-handouts' ? 'اطلاعات جزوه' : 'اطلاعات قابل نمایش در صفحهٔ اصلی'); ?></legend>
    <div class="sn-note-fields sn-workflow-field-grid">
        <?php if($type==='product') foreach(sn_shop_facets() as $facet=>$caption) sn_shop_facet_field($facet,$record->ID??0,$record?get_post_meta($record->ID,'_sn_catalog_'.$facet,true):''); ?>
        <?php foreach (spinach_catalog_fields($tab) as $key => [$label, $input]) : if($type==='product'&&in_array($key,['grade','subject'],true)) continue; ?>
            <label><?php echo esc_html($label); ?>
                <input type="<?php echo esc_attr($input); ?>" name="sn_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($record ? get_post_meta($record->ID, '_sn_catalog_' . $key, true) : ''); ?>" <?php if ($input === 'number') echo 'min="1"'; ?> <?php if ($key === 'rank') echo 'required'; ?>>
            </label>
        <?php endforeach; ?>
    </div>
    <?php if ($tab === 'manage-testimonials' && function_exists('wc_get_products')) : ?>
        <label>کتاب یا محصول مرتبط
            <select name="sn_related_product">
                <option value="0">فقط صفحهٔ اصلی</option>
                <?php foreach (wc_get_products(['status' => ['publish', 'draft'], 'limit' => -1, 'orderby' => 'name']) as $related_product) : ?>
                    <option value="<?php echo esc_attr($related_product->get_id()); ?>" <?php selected($record ? get_post_meta($record->ID, '_sn_catalog_related_product', true) : 0, $related_product->get_id()); ?>><?php echo esc_html($related_product->get_name()); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endif; ?>
    <?php if ($tab !== 'manage-handouts') : ?><label><?php echo $type === 'product' ? 'تصویر اصلی یا جلد' : 'عکس دانش‌آموز'; ?>
        <input type="file" name="sn_cover[]" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if ($record && has_post_thumbnail($record)) echo get_the_post_thumbnail($record, 'thumbnail'); endif; ?>
    <?php if ($type === 'product') : ?>
        <?php if ($tab === 'manage-products') : ?><label>نوع محصول <select name="sn_kind"><option value="product">محصول</option><option value="pdf" <?php selected($product_detail && $product_detail->get_meta('_sn_catalog_kind') === 'pdf'); ?>>جزوه و PDF</option></select></label><?php endif; ?>
        <label>معرفی کوتاه <textarea name="sn_summary" rows="2"><?php echo esc_textarea($product_detail ? $product_detail->get_short_description() : ''); ?></textarea></label>
        <label>ویژگی‌ها، هر ویژگی در یک خط <textarea name="sn_features" rows="3"><?php echo esc_textarea($product_detail ? $product_detail->get_meta('_sn_catalog_features') : ''); ?></textarea></label>
        <label>تصاویر گالری <input type="file" name="sn_gallery[]" accept="image/jpeg,image/png,image/webp" multiple></label>
        <?php if ($product_detail && $product_detail->get_gallery_image_ids()) : ?><label><input type="checkbox" name="sn_clear_gallery"> حذف تصاویر فعلی گالری</label><?php endif; ?>
    <?php endif; ?>
    <?php if ($tab === 'manage-books') : ?>
        <label>تصاویر صفحات نمونه <input type="file" name="sn_samples[]" accept="image/jpeg,image/png,image/webp" multiple></label>
        <?php if ($product_detail && $product_detail->get_meta('_sn_book_samples')) : ?><label><input type="checkbox" name="sn_clear_samples"> حذف نمونه‌های فعلی</label><?php endif; ?>
    <?php elseif ($tab === 'manage-courses') : ?>
        <label><input type="checkbox" name="sn_free_course" <?php checked($record && has_term(['spinach-free-courses', 'دوره رایگان'], 'product_cat', $record->ID)); ?>> نمایش در ویدیوهای رایگان</label>
        <h3>فصل‌ها و جلسات دوره</legend>
        <div data-sn-lessons>
            <?php foreach (($product_detail ? spinach_catalog_lessons($product_detail) : []) + ['new-0' => []] as $key => $lesson) : ?>
                <fieldset class="sn-note-fields sn-workflow-field-grid" data-sn-lesson>
                    <?php foreach (['chapter' => ['فصل', 'text'], 'title' => ['عنوان جلسه', 'text'], 'video' => ['لینک ویدیو', 'url'], 'resource' => ['لینک درسنامه یا جزوه', 'url'], 'notes' => ['تمرین یا توضیح جلسه', 'text']] as $field => [$caption, $kind]) : ?>
                        <label><?php echo esc_html($caption); ?><input type="<?php echo esc_attr($kind); ?>" name="sn_lessons[<?php echo esc_attr($key); ?>][<?php echo esc_attr($field); ?>]" value="<?php echo esc_attr($lesson[$field] ?? ''); ?>"></label>
                    <?php endforeach; ?>
                    <button type="button" class="sn-student-button" data-sn-remove-lesson>حذف جلسه</button>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <button type="button" class="sn-student-button" data-sn-add-lesson>افزودن جلسه</button>
    <?php endif; ?>
</fieldset>

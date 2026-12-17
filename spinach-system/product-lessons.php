<?php
defined('ABSPATH') || exit;
$exams = get_posts(['post_type'=>'spinach_mock_exam','post_status'=>'private','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
if (sn_unmanaged_curriculum($item)) : ?>
    <p>برای ویرایش یا افزودن جلسه، ابتدا اتصال دورهٔ بومی را در ابتدای فرم بررسی و تأیید کنید.</p>
    <?php return;
endif;
?>
<input type="hidden" name="sn244_lessons_present" value="1">
<div class="sn-course-builder">
    <aside class="sn-product-preview-block">
        <h4>ساختار دوره</h4>
        <button type="button" class="sn-student-button" data-sn-add-chapter>افزودن فصل</button>
        <button type="button" class="sn-student-button" data-sn-add-lesson>افزودن جلسه</button>
        <div data-sn-course-tree></div>
    </aside>
    <div>
<div data-sn-lessons data-sn-ordered>
    <?php foreach (($item ? spinach_catalog_lessons($item) : []) + ['new-0' => []] as $key => $lesson) : ?>
        <fieldset class="sn-note-fields" data-sn-lesson data-sn-order-item><legend>ویرایش جلسه</legend>
            <?php foreach ([
                'chapter'=>['فصل','text'], 'title'=>['عنوان جلسه','text'], 'video'=>['نشانی ویدیو','url'],
                'resource'=>['نشانی درسنامه یا جزوه','url'], 'duration'=>['مدت جلسه به دقیقه','number'],
                'notes'=>['تمرین یا توضیح','text'], 'markers'=>['زمان‌ها، هر خط ثانیه | عنوان','textarea'],
                'resources'=>['جزوه‌های بیشتر، هر خط یک نشانی','textarea'],
                'reader_pages'=>['تصاویر صفحات درسنامه، هر خط یک نشانی تصویر به ترتیب صفحات','textarea'],
                'checklist'=>['چک‌لیست، هر کار در یک خط','textarea'],
                'preview'=>['نمایش عمومی نمونهٔ این جلسه','checkbox'],
                'available_date'=>['تاریخ دسترسی (به وقت سایت)','date'],
                'available_after_days'=>['دسترسی چند روز پس از خرید','number'],
                'practice'=>['تمرین','exam'], 'exam'=>['آزمون مبحثی','exam'],
                'stage_exam'=>['آزمون مرحله‌ای','exam'],
            ] as $field => [$label, $type]) :
                $name = 'sn_lessons[' . $key . '][' . $field . ']';
                ?>
                <label><?php echo esc_html($label); ?>
                    <?php if ($type === 'textarea') : ?><textarea rows="2" name="<?php echo esc_attr($name); ?>"><?php echo esc_textarea($lesson[$field] ?? ''); ?></textarea>
                    <?php elseif ($type === 'exam') : ?>
                        <select name="<?php echo esc_attr($name); ?>"><option value="">انتخاب آزمون</option>
                            <?php foreach ($exams as $exam) : ?><option value="<?php echo esc_attr($exam->ID); ?>" <?php selected($lesson[$field] ?? '', $exam->ID); ?>><?php echo esc_html($exam->post_title); ?></option><?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'checkbox') : ?><input type="checkbox" name="<?php echo esc_attr($name); ?>" value="1" <?php checked($lesson[$field] ?? '', '1'); ?>>
                    <?php else : ?><input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($lesson[$field] ?? ''); ?>"><?php endif; ?>
                </label>
            <?php endforeach; ?>
            <button type="button" class="sn-student-button" data-sn-up>انتقال به بالا</button>
            <button type="button" class="sn-student-button" data-sn-remove>حذف جلسه</button>
        </fieldset>
    <?php endforeach; ?>
</div>
</div></div>
<label>دوره‌های داخل پکیج <select name="sn_package_courses[]" multiple>
    <?php $members = $item ? array_map('intval', (array) $item->get_meta('_sn_package_courses')) : [];
    foreach (wc_get_products(['status'=>'publish','limit'=>-1,'orderby'=>'name']) as $option) :
        if ($option->get_id() === $edit_id || $option->get_meta('_sn_catalog_kind') === 'package' || !has_term(['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان'],'product_cat',$option->get_id())) continue;
        ?><option value="<?php echo esc_attr($option->get_id()); ?>" <?php selected(in_array($option->get_id(), $members, true)); ?>><?php echo esc_html($option->get_name()); ?></option>
    <?php endforeach; ?>
</select></label>

<input type="hidden" name="sn244_package_present" value="1">
<label>منابع دیجیتال همراه پکیج (اختیاری)<select name="sn244_package_resources[]" multiple size="5">
<?php $sn244_members=$item?array_map('absint',(array)$item->get_meta('_sn244_package_resources')):[];foreach(wc_get_products(['status'=>'publish','limit'=>-1,'orderby'=>'name']) as $option):if($option->get_id()===$edit_id||!sn244_bundle_eligible($option))continue; ?>
<option value="<?php echo esc_attr($option->get_id()); ?>" <?php selected(in_array($option->get_id(),$sn244_members,true)); ?>><?php echo esc_html($option->get_name().' — '.wp_strip_all_tags($option->get_price_html())); ?></option><?php endforeach; ?>
</select><small>خریداران سفارش‌های جدیدِ پکیج به منابع انتخاب‌شده در کتاب‌خوان دسترسی خواهند داشت. قیمت خود پکیج مستقل تنظیم می‌شود.</small></label>

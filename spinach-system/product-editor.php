<?php
defined('ABSPATH') || exit;
$item = $record ? wc_get_product($record->ID) : null;
$book = $tab === 'manage-books';
$meta = static function ($key) use ($item) { return $item ? $item->get_meta('_sn_catalog_' . $key) : ''; };
$steps = $book ? ['معرفی و مشخصات', 'تصاویر و نمونه‌صفحات', 'فروش و انتشار'] : ['مشخصات', 'محتوا و آزمون‌ها', 'فروش و انتشار'];
$kind = $meta('kind') ?: ($book ? (($_GET['sn_kind']??'')==='digital-book'?'digital-book':'book') : (($_GET['sn_kind']??'')==='package'?'package':'course'));
$steps=sn27_types()[$kind]['steps']??$steps;
$linked = $item ? $item->get_upsell_ids() : [];
$sn244_ready = sn244_core_ready();
?>
<section id="sn-admin-editor" class="sn-editor-wizard sn-workflow sn-product-workflow <?php echo $book ? 'sn-book-workflow' : ''; ?>">
    <?php if (!$book && sn_unmanaged_curriculum($item)) :
        $plan = sn_studiare_can_import($item) ? sn_studiare_curriculum_plan($item, true) : new WP_Error('conflict','این دوره دارای دادهٔ مستقلی در اسپیناچ است و نیاز به بررسی دستی دارد.'); ?>
        <section class="sn-student-card">
            <h2>پیش‌نمایش اتصال دوره به استادیار</h2>
            <?php if (is_wp_error($plan)) : ?><p role="status"><?php echo esc_html($plan->get_error_message()); ?></p>
            <?php else : ?>
                <p>شناسهٔ محصول <?php echo esc_html($edit_id); ?> و شناسه‌های درس در اتصال حفظ می‌شوند.</p>
                <ol><?php foreach ($plan['lessons'] as $key => $row) : ?>
                    <li><?php echo esc_html($row['chapter'] . ' · ' . $row['title'] . ' · ' . $plan['map'][$key]); ?></li>
                <?php endforeach; ?></ol>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('sn_studiare_import_' . $edit_id); ?>
                    <input type="hidden" name="action" value="sn_studiare_import">
                    <input type="hidden" name="product_id" value="<?php echo esc_attr($edit_id); ?>">
                    <button type="submit" class="sn-workspace-primary">اتصال فصل‌ها و جلسات موجود استادیار</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <form action="<?php echo esc_url(add_query_arg('action', 'spinach_admin_save', $action)); ?>" class="sn-workspace-form" method="post" enctype="multipart/form-data" data-studio="<?php echo esc_attr($kind); ?>" data-sn-product-editor data-sn-workflow data-upload-max-files="<?php echo esc_attr((int) ini_get('max_file_uploads')); ?>" data-upload-max-size="<?php echo esc_attr(wp_max_upload_size()); ?>" data-post-max-size="<?php echo esc_attr(wp_convert_hr_to_bytes(ini_get('post_max_size'))); ?>" data-has-cover="<?php echo $item && $item->get_image_id() ? '1' : '0'; ?>">
        <?php wp_nonce_field('spinach_admin_save_' . $tab . '_' . $edit_id); ?>
        <input type="hidden" name="action" value="spinach_admin_save"><input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>"><input type="hidden" name="id" value="<?php echo esc_attr($edit_id); ?>"><input type="hidden" name="sn_editor" value="1">
        <header class="sn-workflow-heading"><div><?php spinach_system_admin_icon($book ? 'book' : 'archive'); ?><h1><?php echo esc_html(($record ? 'ویرایش ' : 'افزودن ') . (sn27_types()[$kind]['name']??'محصول')); ?></h1></div>
            <a class="sn-student-button" href="<?php echo esc_url($book?add_query_arg('resource_view','books',spinach_system_panel_url('manage-handouts')):$url); ?>">بازگشت به فهرست</a>
        </header>
        <?php if (!$book && $item && $item->get_meta('_sn244_native_lesson_map')) : ?>
            <input type="hidden" name="sn_native_revision" value="<?php echo esc_attr(sn_native_curriculum_revision($item)); ?>">
        <?php endif; ?>
        <nav class="sn-design-tabs sn-workflow-steps" aria-label="مراحل ثبت محصول"><?php foreach ($steps as $step => $caption) : ?>
            <button type="button" class="sn-student-button" data-sn-step="<?php echo esc_attr($step); ?>"><?php echo esc_html(number_format_i18n($step + 1) . '. ' . $caption); ?></button>
        <?php endforeach; ?></nav>
        <div class="sn-workflow-grid sn-product-editor-layout">
            <div>
                <section class="sn-student-card" data-sn-stage>
                    <?php if(!$book): ?><div class="sn244-bridge-box"><strong>زیرساخت دوره: ووکامرس و استادیار</strong><p>شناسه محصول، سفارش‌ها و پیشرفت دانش‌آموز حفظ می‌شوند.</p><?php if($sn244_ready): ?>
                    <input type="hidden" name="sn244_native_present" value="1">
                    <?php if (!$item || $item->get_meta('_sn244_native_lesson_map')) : ?>
                        <input type="hidden" name="sn244_enable_native" value="1">
                        <p>فصل‌ها و جلسات با ساختار بومی استادیار ذخیره می‌شوند.</p>
                    <?php elseif (!sn_unmanaged_curriculum($item)) : ?>
                        <label class="sn244-check"><input type="checkbox" name="sn244_enable_native" value="1" <?php checked($item->get_meta('_sn244_native_enabled') !== 'no'); ?>> اتصال فصل‌ها و درس‌ها به Studiare Core هنگام ذخیره</label>
                    <?php endif; ?>
                    <?php if($item&&$item->get_meta('_sn244_native_ready')==='yes'): ?><p class="sn244-native-status">اتصال درس‌ها ثبت شده است.</p><?php endif; ?>
                    <?php if(isset($_GET['sn244_sync'])): ?><p class="sn244-native-status <?php echo $_GET['sn244_sync']==='ok'?'':'is-error'; ?>"><?php echo $_GET['sn244_sync']==='ok'?'همگام‌سازی درس‌های استادیار انجام شد.':'همگام‌سازی کامل نشد؛ اطلاعات اصلی اسپیناچ محفوظ است.'; ?></p><?php endif; ?>
                    <?php else: ?><p>Studiare Core در این نصب فعال نیست؛ ثبت دوره با ووکامرس و منطق قبلی اسپیناچ انجام می‌شود.</p><?php endif; ?></div><?php endif; ?>
                    <fieldset><legend><?php echo $book ? 'هویت کتاب' : 'نوع محصول و هویت دوره'; ?></legend>
                    <div class="sn-note-fields sn-workflow-field-grid">
                        <div class="sn-choice"><strong>نوع محصول</strong><?php foreach ($book ? ['book'=>'کتاب چاپی','digital-book'=>'کتاب دیجیتال'] : ['course'=>'دوره','package'=>'پکیج'] as $value => $caption) : ?>
                            <label><input type="radio" name="sn_kind" value="<?php echo esc_attr($value); ?>" data-caption="<?php echo esc_attr($caption); ?>" <?php checked($kind, $value); ?>><?php echo esc_html($caption); ?></label>
                        <?php endforeach; ?></div>
                        <label>عنوان <input name="title" value="<?php echo esc_attr($record->post_title ?? ''); ?>" required></label>
                        <label>نامک <input name="sn_slug" dir="ltr" value="<?php echo esc_attr($record ? rawurldecode($record->post_name) : ''); ?>"></label>
                        <?php foreach(sn_shop_facets() as $facet=>$caption) sn_shop_facet_field($facet,$edit_id,$meta($facet)); ?>
                        <?php foreach (spinach_catalog_fields($tab) as $key => [$label, $input]) : if(in_array($key,['grade','subject'],true)) continue; ?>
                            <?php if ($book && $key === 'author') : ?></div></fieldset><fieldset><legend>مشخصات نشر</legend><div class="sn-note-fields sn-workflow-field-grid"><?php endif; ?>
                            <label><?php echo esc_html($label); ?><input name="sn_<?php echo esc_attr($key); ?>" type="<?php echo esc_attr($input); ?>" value="<?php echo esc_attr($meta($key)); ?>"></label>
                        <?php endforeach; ?>
                        <?php if(!$book&&$sn244_ready&&post_type_exists('teacher')): $native_teachers=$item?(array)$item->get_meta('_studiare_course_teachers'):[]; ?>
                        <input type="hidden" name="sn244_native_teacher_present" value="1"><label>مدرس ثبت‌شده در استادیار<select name="sn244_native_teacher[]" multiple size="3"><?php foreach(get_posts(['post_type'=>'teacher','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']) as $native_teacher): ?><option value="<?php echo esc_attr($native_teacher->ID); ?>" <?php selected(in_array((string)$native_teacher->ID,array_map('strval',$native_teachers),true)); ?>><?php echo esc_html($native_teacher->post_title); ?></option><?php endforeach; ?></select></label><?php endif; ?>
                    </div>
                    </fieldset><fieldset><legend><?php echo $book ? 'معرفی و ویژگی‌ها' : 'توضیحات و جلد'; ?></legend>
                    <?php if (!$book) : ?>
                        <label>تصویر عریض بالای صفحه (اختیاری)
                            <?php if ($item && ($hero = absint($item->get_meta('_sn_course_hero')))) echo wp_get_attachment_image($hero, 'thumbnail'); ?>
                            <input type="file" name="sn_course_hero[]" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <?php if (!empty($hero)) : ?><label><input type="checkbox" name="sn_remove_course_hero" value="1"> استفاده از جلد دوره در بالای صفحه</label><?php endif; ?>
                    <?php endif; ?>
                    <?php if (!$book) : ?><label>تصویر جلد <input data-sn-image-input type="file" name="sn_cover[]" accept="image/jpeg,image/png,image/webp"></label><?php endif; ?>
                    <label>معرفی کوتاه <textarea rows="2" name="sn_summary"><?php echo esc_textarea($item ? $item->get_short_description() : ''); ?></textarea></label>
                    <label>توضیحات کامل <textarea rows="4" name="content"><?php echo esc_textarea($record->post_content ?? ''); ?></textarea></label>
                    <label>ویژگی‌ها، هر ویژگی در یک خط <textarea rows="3" name="sn_features"><?php echo esc_textarea($meta('features')); ?></textarea></label>
                    </fieldset>
                <?php sn27_inputs($kind,$edit_id); if($book)sn27_outline_input($edit_id); ?></section>
                <section class="sn-student-card <?php echo $book ? 'sn-book-media-stage' : ''; ?>" data-sn-stage>
                    <?php if ($book) : ?>
                        <div class="sn-media-title"><span>تصاویر و نمونه‌صفحات</span><?php spinach_system_admin_icon('book'); ?></div>
                        <nav class="sn-media-tabs" aria-label="تصاویر کتاب">
                            <button type="button" class="sn-student-button" data-sn-media-tab="samples" aria-pressed="true">نمونه‌صفحات <span data-sn-media-count></span></button>
                            <button type="button" class="sn-student-button" data-sn-media-tab="gallery" aria-pressed="false">گالری کتاب <span data-sn-media-count></span></button>
                        </nav>
                        <div class="sn-media-workspace">
                            <div class="sn-media-manager">
                    <?php
                        $samples = $item ? array_filter((array) $item->get_meta('_sn_book_samples')) : [];
                        ?>
                        <fieldset data-sn-media-panel="samples"><div class="sn-media-heading"><h3>فهرست نمونه‌صفحات</h3><label class="sn-media-picker"><span>＋ افزودن نمونه‌صفحه</span><input type="file" name="sn_samples[]" accept="image/jpeg,image/png,image/webp" multiple></label></div>
                        <div class="sn-media-gallery" data-sn-new-media="sn_samples[]"></div>
                        
                            <div class="sn-sample-editor" data-sn-ordered data-sn-sample-order aria-label="ترتیب نمونه‌صفحات کتاب">
                                <?php foreach ($samples as $sample) : ?><div data-sn-order-item>
                                    <?php echo wp_get_attachment_image($sample, 'thumbnail', false, ['data-full' => wp_get_attachment_image_url($sample, 'large')]); ?>
                                    <input type="hidden" name="sn_sample_ids[]" value="<?php echo esc_attr($sample); ?>">
                                    <button type="button" class="sn-student-button" data-sn-up aria-label="انتقال تصویر به ردیف قبلی">↑</button>
                                    <button type="button" class="sn-student-button" data-sn-remove aria-label="حذف تصویر از فهرست">حذف</button>
                                </div><?php endforeach; ?>
                            </div>
                        <label>بارگذاری فایل کتاب دیجیتال <input type="file" name="sn244_pdf_upload" accept="application/pdf"></label>
                        <?php if ($item && $item->get_downloads()) : ?><p>فایل قبلی تا زمان بارگذاری فایل جایگزین حفظ می‌شود.</p><?php endif; ?>
                        </fieldset>
                    <fieldset data-sn-media-panel="gallery" hidden><legend>جلد و گالری کتاب</legend>
                    <label>تصویر جلد <input data-sn-image-input type="file" name="sn_cover[]" accept="image/jpeg,image/png,image/webp"></label>
                    <label class="sn-media-picker"><span>＋ افزودن تصویر</span><input type="file" name="sn_gallery[]" accept="image/jpeg,image/png,image/webp" multiple></label>
                    <div class="sn-media-gallery" data-sn-new-media="sn_gallery[]"></div>
                    
                        <div class="sn-sample-editor" data-sn-ordered data-sn-gallery-order>
                            <?php foreach ($item ? $item->get_gallery_image_ids() : [] as $image) : ?><div data-sn-order-item>
                                <?php echo wp_get_attachment_image($image, 'thumbnail', false, ['data-full' => wp_get_attachment_image_url($image, 'large')]); ?>
                                <input type="hidden" name="sn_gallery_ids[]" value="<?php echo esc_attr($image); ?>">
                                <button type="button" class="sn-student-button" data-sn-up aria-label="انتقال تصویر به ردیف قبلی">↑</button>
                                <button type="button" class="sn-student-button" data-sn-remove aria-label="حذف تصویر از فهرست">حذف</button>
                            </div><?php endforeach; ?>
                        </div>
                    </fieldset>
                            </div>
                            <section class="sn-product-preview-block" data-sn-media-panel="samples">
                                <div data-sn-reader>
                                    <div class="sn-reader-stage">
                                        <div class="sn-reader-spread" dir="rtl"><img alt="صفحهٔ اول" hidden><img alt="صفحهٔ دوم" hidden></div><p class="sn-reader-empty" data-sn-reader-empty>برای نمایش کتاب، نمونه‌صفحات را اضافه کنید.</p><span class="sn-reader-counter" data-sn-reader-caption aria-live="polite"></span>
                                        <button type="button" class="sn-student-button" data-sn-page="-1" aria-label="قبلی">›</button>
                                        <button type="button" class="sn-student-button" data-sn-page="1" aria-label="بعدی">‹</button>
                                    </div>
                                    <div class="sn-reader-navigation">
                                        <button type="button" class="sn-student-button" data-sn-zoom aria-pressed="false">▤ نمونه‌خوان</button>
                                    </div>
                                </div>
                            </section>
                            <section class="sn-product-preview-block" data-sn-media-panel="gallery" hidden>
                                <div class="sn-gallery-stage"><img alt="" data-sn-gallery-feature hidden><p data-sn-gallery-empty>هنوز تصویری به گالری اضافه نشده است.</p></div><div class="sn-media-gallery" data-sn-gallery-preview></div>
                            </section>
                        </div>
                        <input type="hidden" name="sn_media_tab" value="samples">
                        <p class="sn-media-error" data-sn-upload-error role="alert" hidden></p><div class="sn-media-actions">
                            <button type="submit" class="sn-student-button" name="sn_save_media" value="1">✓ ذخیره</button>
                        </div>
                    <?php else : ?>
                    <fieldset><legend>تصاویر دوره</legend>
                    <label>تصاویر گالری <input type="file" name="sn_gallery[]" accept="image/jpeg,image/png,image/webp" multiple></label>
                    
                        <div class="sn-sample-editor" data-sn-ordered data-sn-gallery-order>
                            <?php foreach ($item ? $item->get_gallery_image_ids() : [] as $image) : ?><div data-sn-order-item>
                                <?php echo wp_get_attachment_image($image, 'thumbnail'); ?>
                                <input type="hidden" name="sn_gallery_ids[]" value="<?php echo esc_attr($image); ?>">
                                <button type="button" class="sn-student-button" data-sn-up aria-label="انتقال تصویر به ردیف قبلی">↑</button>
                                <button type="button" class="sn-student-button" data-sn-remove aria-label="حذف تصویر از فهرست">حذف</button>
                            </div><?php endforeach; ?>
                        </div>
                    </fieldset>
                        <?php require __DIR__ . '/product-lessons.php'; ?>
                    <?php endif; ?>
                </section>
                <section class="sn-student-card" data-sn-stage>
                    <fieldset><legend><?php echo $book ? 'قیمت، موجودی و شناسه' : 'قیمت و دسترسی'; ?></legend>
                    <div class="sn-note-fields sn-workflow-field-grid">
                        <?php if (!$item || $item->is_type('simple')) : ?>
                            <label>قیمت عادی <input name="price" type="number" min="0" step="any" value="<?php echo esc_attr($item ? (!$book && $item->meta_exists('_sn_paid_regular') ? $item->get_meta('_sn_paid_regular') : $item->get_regular_price()) : ''); ?>"></label>
                            <label>قیمت تخفیف <input name="sn_sale_price" type="number" min="0" step="any" value="<?php echo esc_attr($item ? (!$book && $item->meta_exists('_sn_paid_sale') ? $item->get_meta('_sn_paid_sale') : $item->get_sale_price()) : ''); ?>"></label>
                        <?php endif; ?>
                        <?php if ($book) : ?>
                            <label>شناسهٔ کالا <input name="sn_sku" value="<?php echo esc_attr($item ? $item->get_sku() : ''); ?>"></label>
                            <label>موجودی (خالی یعنی بدون شمارش) <input name="sn_stock" type="number" min="0" value="<?php echo esc_attr($item && $item->get_manage_stock() ? $item->get_stock_quantity() : ''); ?>"></label>
                            </div></fieldset><fieldset><legend>ارسال و ارتباط با محصولات</legend><div class="sn-note-fields sn-workflow-field-grid"><label>کلاس ارسال <select name="sn_shipping_class"><option value="0">پیش‌فرض فروشگاه</option>
                                <?php $shipping_classes = get_terms(['taxonomy'=>'product_shipping_class','hide_empty'=>false]);
                                foreach (is_wp_error($shipping_classes) ? [] : $shipping_classes as $shipping_class) : ?>
                                    <option value="<?php echo esc_attr($shipping_class->term_id); ?>" <?php selected($item ? $item->get_shipping_class_id() : 0, $shipping_class->term_id); ?>><?php echo esc_html($shipping_class->name); ?></option>
                                <?php endforeach; ?>
                            </select></label>
                            <label><input type="checkbox" name="sn_free_shipping" <?php checked($item && $item->get_meta('_sn_free_shipping') === 'yes'); ?>> ارسال رایگان</label><label>وزن (<?php echo esc_html(get_option('woocommerce_weight_unit')); ?>) <input name="sn_weight" type="number" min="0" step="any" value="<?php echo esc_attr($item ? $item->get_weight() : ''); ?>"></label>
                        <?php endif; ?>
                    </div></fieldset><fieldset><legend>نمایش در فروشگاه و انتشار</legend><div class="sn-note-fields sn-workflow-field-grid">
                        <label>نمایش در فروشگاه <select name="sn_visibility"><option value="visible">نمایش عمومی</option>
                        <?php foreach (['catalog'=>'فقط فهرست','search'=>'فقط جستجو'] as $mode=>$label): ?>
                            <option value="<?php echo esc_attr($mode); ?>" <?php selected($item && $item->get_catalog_visibility() === $mode); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?><option value="hidden" <?php selected($item && $item->get_catalog_visibility() === 'hidden'); ?>>پنهان از فهرست</option></select></label>
                    </div>
                    <?php if (!$book) : ?>
                        <p>وضعیت فعلی: <?php echo esc_html(get_post_status_object($record_status)->label); ?></p>
                        <label>زمان انتشار (اختیاری، به وقت سایت) <input type="datetime-local" name="sn_publish_at" value="<?php echo esc_attr($record_status === 'future' && $record ? str_replace(' ', 'T', substr($record->post_date, 0, 16)) : ''); ?>"></label>
                    <?php endif; ?>
                    <?php if (!$book) : ?><label><input type="checkbox" name="sn_free_course" <?php checked($record && has_term(['spinach-free-courses','دوره رایگان'], 'product_cat', $record->ID)); ?>> دسترسی رایگان و نمایش در ویدیوهای رایگان</label><?php endif; ?>
                    <?php if ($book) : ?>
                        <label><input type="checkbox" name="sn_reviews_enabled" <?php checked(!$item || $item->get_reviews_allowed()); ?>> فعال بودن دیدگاه خریداران</label>
                        <label>محصولات مرتبط <select name="sn_related[]" multiple>
                            <?php foreach (wc_get_products(['status'=>'publish','limit'=>-1,'orderby'=>'name']) as $option) : if ($option->get_id() === $edit_id) continue; ?>
                                <option value="<?php echo esc_attr($option->get_id()); ?>" <?php selected(in_array($option->get_id(), $linked, true)); ?>><?php echo esc_html($option->get_name()); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                        <?php if($edit_id): ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('book',$edit_id,spinach_system_panel_url('book-experiences'))); ?>">مدیریت تجربه مطالعه کتاب</a><?php else: ?><p>پس از ذخیره کتاب، امکان مدیریت تجربه مطالعه فعال می‌شود.</p><?php endif; ?>
                        <label>تجربه‌های مرتبط <select name="sn_experiences[]" multiple>
                            <?php foreach (get_posts(['post_type'=>'spinach_review','post_status'=>['publish','draft'],'numberposts'=>-1]) as $review) :
                                $owner = (int) get_post_meta($review->ID, '_sn_catalog_related_product', true);
                                if ($owner && $owner !== $edit_id) continue;
                                ?><option value="<?php echo esc_attr($review->ID); ?>" <?php selected($edit_id > 0 && $owner === $edit_id); ?>><?php echo esc_html($review->post_title); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <?php endif; ?>
                    </fieldset>
                    <?php if (!$book) : ?>
                        <fieldset><legend>کارت قبل از خرید</legend>
                            <label>عنوان کارت <input name="sn_before_title" value="<?php echo esc_attr($meta('before_title')); ?>" placeholder="ثبت‌نام دوره"></label>
                            <label>توضیح کوتاه <textarea rows="2" name="sn_before_message"><?php echo esc_textarea($meta('before_message')); ?></textarea></label>
                            <label>متن دکمهٔ خرید <input name="sn_before_button" value="<?php echo esc_attr($meta('before_button')); ?>" placeholder="خرید دوره"></label>
                        </fieldset>
                        <fieldset><legend>کارت بعد از خرید یا برای دورهٔ رایگان</legend>
                            <label>عنوان کارت <input name="sn_after_title" value="<?php echo esc_attr($meta('after_title')); ?>"></label>
                            <label>توضیح کوتاه <textarea rows="2" name="sn_after_message"><?php echo esc_textarea($meta('after_message')); ?></textarea></label>
                            <label>متن دکمهٔ ورود <input name="sn_after_button" value="<?php echo esc_attr($meta('after_button')); ?>" placeholder="ورود به دوره"></label>
                        </fieldset>
                    <?php endif; ?>
                    <?php require __DIR__.'/commerce-fields-244.php'; ?>
                </section>
            </div>
            <aside class="sn-workflow-preview sn-workflow-product-preview">
                <h3 data-sn-stage-caption
                    data-caption-0="<?php echo $book ? 'پیش‌نمایش صفحهٔ کتاب' : 'پیش‌نمایش صفحهٔ دوره'; ?>"
                    data-caption-1="<?php echo $book ? 'گالری فروشگاه و کتاب‌خوان' : 'نمای دانش‌آموز'; ?>"
                    data-caption-2="<?php echo $book ? 'پیش‌نمایش خرید کتاب' : 'نمای فروشگاه و محیط یادگیری'; ?>"></h3>
                <img data-sn-current-image src="<?php echo esc_url($item && $item->get_image_id() ? wp_get_attachment_image_url($item->get_image_id(), 'medium') : wc_placeholder_img_src()); ?>" alt="">
                <strong data-sn-workflow-value="title" data-sn-placeholder="عنوان محصول">عنوان محصول</strong>
                <p data-sn-workflow-value="sn_summary"></p>
                <dl class="sn-preview-details">
                    <div><dt>نوع محصول</dt><dd data-sn-workflow-value="sn_kind"></dd></div>
                    <?php if ($book) : ?>
                        <div><dt>نویسنده</dt><dd data-sn-workflow-value="sn_author"></dd></div>
                        <div><dt>ناشر</dt><dd data-sn-workflow-value="sn_publisher"></dd></div>
                        <div><dt>شابک</dt><dd data-sn-workflow-value="sn_isbn"></dd></div>
                        <div><dt>پایه</dt><dd data-sn-workflow-value="sn_grade"></dd></div>
                        <div><dt>موضوع</dt><dd data-sn-workflow-value="sn_subject"></dd></div>
                        <div><dt>تعداد صفحات</dt><dd data-sn-workflow-value="sn_pages" data-sn-placeholder="—">—</dd></div>
                        <div><dt>موجودی</dt><dd data-sn-workflow-value="sn_stock" data-sn-placeholder="—">—</dd></div>
                    <?php else : ?>
                        <div><dt>مدرس</dt><dd data-sn-workflow-value="sn_teacher" data-sn-placeholder="—">—</dd></div>
                        <div><dt>پایه</dt><dd data-sn-workflow-value="sn_grade" data-sn-placeholder="—">—</dd></div>
                    <?php endif; ?>
                    <div data-sn-preview-stage="2"><dt>قیمت عادی</dt><dd data-sn-workflow-value="price" data-sn-placeholder="—">—</dd></div>
                    <div data-sn-preview-stage="2"><dt>قیمت تخفیف</dt><dd data-sn-workflow-value="sn_sale_price" data-sn-placeholder="—">—</dd></div>
                </dl>
                <section data-sn-preview-stage="0" class="sn-product-preview-block">
                    <h4>آمادگی مرحلهٔ مشخصات</h4>
                    <ul data-sn-ready></ul>
                </section>
                <?php if (!$book) : ?>
                    <section data-sn-preview-stage="1" class="sn-product-preview-block" data-sn-lesson-view></section>
                    <ol data-sn-preview-stage="2" class="sn-workflow-lessons" data-sn-lesson-preview></ol>
                <?php endif; ?>
                <section data-sn-preview-stage="2" class="sn-product-preview-block">
                    <div class="sn-purchase-price"><strong data-sn-effective-price></strong><del data-sn-original-price hidden></del></div>
                    <?php if ($book) : ?><label>تعداد در پیش‌نمایش خرید <input type="number" min="1" value="1" data-sn-preview-quantity></label><p data-sn-preview-total></p><?php endif; ?>
                    <h4>بررسی پیش از انتشار</h4><ul data-sn-ready></ul>
                    <?php if ($book) : ?><button type="button" class="sn-student-button" data-sn-open-reader>مشاهدهٔ نمونه</button><?php endif; ?>
                </section>
                <?php if ($item && $record_status === 'publish') : ?><a class="sn-student-button" href="<?php echo esc_url($item->get_permalink()); ?>">مشاهدهٔ صفحهٔ محصول</a><?php endif; ?>
            </aside>
        </div>
        <input type="hidden" name="sn244_complete" value="1">
        <div class="sn-editor-actions sn-workflow-footer">
            <button type="button" data-sn-back class="sn-student-button">مرحلهٔ قبل</button>
            <button type="button" data-sn-forward class="sn-student-button">مرحلهٔ بعد</button>
            <button name="status" value="draft" class="sn-student-button"><?php echo $record_status === 'publish' ? 'انتقال به پیش‌نویس' : 'ذخیرهٔ پیش‌نویس'; ?></button>
            <button data-sn-publish name="status" value="publish" class="sn-workspace-primary"><?php echo $record_status === 'publish' ? 'به‌روزرسانی' : 'انتشار'; ?></button>
        </div>
    </form>
</section>

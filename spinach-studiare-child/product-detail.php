<?php
defined('ABSPATH') || exit;
global $product;
$is_pdf=sn_catalog_kind($product->get_id())==='pdf';
$is_book = in_array(sn_catalog_kind($product->get_id()), ['book','digital-book','pdf'], true);
$is_course = in_array(sn_catalog_kind($product->get_id()), ['course','package'], true);
$free_course = $is_course && ($product->get_price() !== '' && (float) $product->get_price() === 0.0);
$images = array_values(array_unique(array_filter(array_merge([$product->get_image_id()], $product->get_gallery_image_ids()), 'wp_attachment_is_image')));
$features = preg_split('/\R/u', $product->get_meta('_sn_catalog_features') ?: '', -1, PREG_SPLIT_NO_EMPTY);
$samples = $is_book ? array_values(array_filter((array) $product->get_meta('_sn_book_samples'), 'wp_attachment_is_image')) : [];
if ($is_book) $images = array_values(array_unique(array_filter($images, 'wp_attachment_is_image')));
$format_price = static function ($amount, $item = null) use ($product) {
    $scale = get_woocommerce_currency() === 'IRR' ? 10 : 1;
    $value = wc_get_price_to_display($item ?: $product, ['price'=>(float) $amount]) / $scale;
    return esc_html(sn_fa_display(number_format_i18n($value, floor($value) === $value ? 0 : 1)) . ' تومان');
};
$book_title = $product->get_name();
$subject = trim((string) $product->get_meta('_sn_catalog_subject'));
$title_parts = $is_book && $subject !== '' && $subject !== $book_title ? explode($subject, $book_title, 2) : [$book_title];
$spec_icons = ['author'=>'groups','publisher'=>'archive','format'=>'clipboard','pages'=>'book','edition'=>'media-document','year'=>'calendar-alt','isbn'=>'list'];
$specs = $is_pdf ? ['author'=>'تهیه‌کننده','pages'=>'تعداد صفحات','grade'=>'پایه','subject'=>'درس'] : ($is_book
    ? ['author' => 'نویسنده', 'publisher' => 'ناشر', 'format' => 'قطع', 'pages' => 'تعداد صفحات', 'edition' => 'نوبت چاپ', 'year' => 'سال چاپ', 'isbn' => 'شابک']
    : ['teacher' => 'مدرس', 'grade' => 'پایه']);
if($is_pdf) $spec_icons+=['grade'=>'graduate','subject'=>'book'];
$specs = array_filter($specs, static function ($key) use ($product) { return $product->get_meta('_sn_catalog_' . $key) !== ''; }, ARRAY_FILTER_USE_KEY);
?>
<?php $sn27_type=$is_pdf?($product->get_meta('_sn244_resource_type')?:'pdf'):sn_catalog_kind($product->get_id()); ?>
<article data-source="<?php echo esc_attr($sn27_type); ?>" class="sn-product-detail <?php echo $is_book ? 'sn-book-detail' : ($is_course ? 'sn-course-detail' : ''); ?>">
    <?php woocommerce_breadcrumb(); wc_print_notices(); ?>
    <div class="sn-product-hero">
        <div class="sn-card sn-product-visual">
            <?php if ($is_book) : ?><div class="sn-book-cover-stage"><?php endif; ?>
            <?php echo $is_book && $images ? wp_get_attachment_image($images[0], 'large', false, ['data-sn-product-image'=>'1', 'fetchpriority'=>'high']) : $product->get_image('large', ['data-sn-product-image' => '1']); ?>
            <?php if ($is_book) : ?></div><?php endif; ?>
            <?php if (count($images) > 1) : ?><div class="sn-product-thumbs <?php if ($is_book) echo 'sn-book-gallery'; ?>" data-sn-product-gallery>
                <?php if ($is_book) : ?><button type="button" class="sn-book-arrow" data-sn-gallery-prev aria-label="تصویر قبلی">›</button><?php endif; ?>
                <div class="sn-book-thumb-strip"><?php foreach ($images as $index => $id) : ?>
                    <a href="<?php echo esc_url(wp_get_attachment_image_url($id, 'large')); ?>" aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr('تصویر ' . number_format_i18n($index + 1)); ?>"><?php echo wp_get_attachment_image($id, 'thumbnail', false, ['alt'=>'']); ?></a>
                <?php endforeach; ?></div>
                <?php if ($is_book) : ?><button type="button" class="sn-book-arrow" data-sn-gallery-next aria-label="تصویر بعدی">‹</button><?php endif; ?>
            </div><?php endif; ?>
        </div>
        <section class="sn-product-summary">
            <?php if ($is_book) : ?><div class="sn-book-title-row"><?php endif; ?>
            <h1><?php echo esc_html($title_parts[0]); ?><?php if (isset($title_parts[1])) : ?><em><?php echo esc_html($subject); ?></em><?php echo esc_html($title_parts[1]); ?><?php endif; ?></h1>
            <?php if ($is_book) : ?><span class="sn-detail-tag"><?php sn_home_icon('book'); echo $is_pdf ? (['free-book'=>'کتاب دیجیتال رایگان','handout'=>'جزوه آموزشی','pdf'=>'فایل PDF'][$sn27_type]??'فایل PDF') : ($product->is_virtual() ? 'کتاب دیجیتال' : 'کتاب چاپی'); ?></span></div><?php endif; ?>
            <?php if ($is_book && $product->get_rating_count() && wc_review_ratings_enabled()) : ?>
                <a class="sn-book-rating" href="#sn-product-reviews"><?php echo wp_kses_post(wc_get_rating_html($product->get_average_rating(), $product->get_rating_count())); ?> <strong><?php echo esc_html(sn_fa_display(number_format_i18n((float) $product->get_average_rating(), 1))); ?> از ۵</strong> <small>(<?php echo esc_html(sn_fa_display(number_format_i18n($product->get_review_count()))); ?> نظر)</small></a>
            <?php elseif (!$is_book) : woocommerce_template_single_rating(); endif; ?>
            <?php if ($product->get_short_description()) : ?><p><?php echo esc_html($product->get_short_description()); ?></p><?php endif; ?>
            <?php if ($features) : ?><ul class="sn-product-features">
                <?php foreach ($features as $feature) : ?><li><?php echo esc_html($feature); ?></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <div class="sn-card sn-product-buy">
                <div class="sn-book-buy-top"><div class="sn-book-cost">
                <?php
                if ($is_book && $product->is_type('simple') && in_array(get_woocommerce_currency(), ['IRR','IRT'], true) && $product->get_price() !== '') {
                    printf('<strong class="sn-book-price">%s</strong>', str_replace(' تومان', ' <small class="sn-book-price-unit">تومان</small>', $format_price($product->get_price())));
                    if ($product->is_on_sale()) printf('<del>%s</del>', $format_price($product->get_regular_price()));
                } elseif (!$free_course) {
                    woocommerce_template_single_price();
                }
                ?></div>
                <?php if ($is_book && $product->needs_shipping() && $product->get_meta('_sn_free_shipping') === 'yes') : ?><span class="sn-book-shipping"><?php sn_home_icon('truck'); ?><span>ارسال رایگان<small>هزینه ارسال صفر</small></span></span><?php endif; ?>
                </div>
                <?php
                $buy_now = static function () use ($product) {
                    ?>
                    <button type="submit" class="sn-button sn-book-buy-now" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>" formaction="<?php echo esc_url(add_query_arg('sn_buy_now','1',$product->get_permalink())); ?>">
                        <?php sn_home_icon('bolt'); ?> خرید فوری
                    </button>
                    <?php
                };
                $library_resource=($is_pdf||sn_catalog_kind($product->get_id())==='digital-book')&&function_exists('sn242_resource')?sn242_resource($product->get_id(),true):null;
                if($library_resource&&((!empty($library_resource['owned'])&&sn243_is_student())||sn243_claimable($library_resource))){[$label,$href]=sn243_action($library_resource);?><a class="sn-button" href="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a><?php }else{
                    if ($is_book && $product->is_type('simple')) add_action('woocommerce_after_add_to_cart_button', $buy_now);
                    if (!$free_course) woocommerce_template_single_add_to_cart();
                    remove_action('woocommerce_after_add_to_cart_button', $buy_now);
                }
                ?>
                <?php if ($samples) : ?><a class="sn-button sn-light" href="#sn-book-samples"><?php sn_home_icon('book'); ?> مشاهدهٔ نمونهٔ کتاب</a><?php endif; ?>
                <?php if (($free_course || ($is_course && is_user_logged_in() && wc_customer_bought_product('', get_current_user_id(), $product->get_id()))) && function_exists('spinach_system_panel_url')) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg('course', $product->get_id(), spinach_system_panel_url('learning'))); ?>">ورود به دوره</a><?php endif; ?>
            </div>
        </section>
    </div>
    <?php if(function_exists('sn27_details'))sn27_details($product->get_id(),$sn27_type); if(function_exists('sn27_outline'))sn27_outline($product->get_id(),$sn27_type); ?>
    <?php if ($samples) : ?><section class="sn-card sn-book-samples" id="sn-book-samples"><header><h2>نمونه‌صفحات کتاب</h2><div class="sn-book-sample-guide">
        <strong><?php sn_home_icon('visibility'); ?> نمایش درون سایت</strong><p>فقط برای آشنایی با محتوای کتاب؛ بدون دکمهٔ دانلود.</p>
    </div></header>
        <div class="sn-book-reader" data-sn-reader data-sn-public-reader>
            <div class="sn-book-reader-track">
                <?php if (count($samples) > 1) : ?><button class="sn-book-arrow" type="button" data-sn-reader-prev aria-label="نمونهٔ قبلی" disabled>›</button><?php endif; ?>
                <div class="sn-book-reader-pages" style="--sn-sample-count:<?php echo esc_attr(min(4, count($samples))); ?>">
                    <?php foreach (array_values($samples) as $index => $sample) : ?>
                        <figure><button type="button" class="sn-sample-open" data-sn-open-sample="<?php echo esc_attr($index); ?>" aria-label="<?php echo esc_attr('بزرگ‌نمایی نمونهٔ '.($index+1)); ?>"><?php echo wp_get_attachment_image($sample, 'large', false, ['alt'=>'نمونهٔ صفحهٔ ' . ($index + 1), 'data-sn-sample-full'=>wp_get_attachment_image_url($sample, 'full')]); ?></button></figure>
                    <?php endforeach; ?>
                </div>
                <?php if (count($samples) > 1) : ?><button class="sn-book-arrow" type="button" data-sn-reader-next aria-label="نمونهٔ بعدی">‹</button><?php endif; ?>
            </div>
            <div class="sn-reader-controls">
                <span data-sn-reader-count aria-live="polite"></span>
                <?php if (count($samples) > 1) : ?><div class="sn-book-sample-dots" aria-label="انتخاب نمونه‌صفحه">
                    <?php foreach ($samples as $index => $image) : ?><button type="button" data-sn-sample-index="<?php echo esc_attr($index); ?>" aria-label="<?php echo esc_attr('نمونهٔ ' . number_format_i18n($index + 1)); ?>"></button><?php endforeach; ?>
                </div><?php endif; ?>
                <button class="sn-button sn-light" type="button" data-sn-reader-zoom aria-pressed="false">بزرگ‌نمایی</button>
            </div>
        </div>
    </section><?php endif; ?>
    <?php if ($is_course) : ?><div class="sn-course-media"><?php endif; ?>
    <?php if ($is_course && ($trailer = $product->get_meta('_sn_catalog_trailer'))) : ?>
        <section class="sn-card"><h2>معرفی ویدیویی دوره</h2><a href="<?php echo esc_url($trailer); ?>">مشاهدهٔ ویدیوی معرفی</a></section>
    <?php endif; ?>
    <?php $lessons = function_exists('spinach_catalog_lessons')?spinach_catalog_lessons($product):$product->get_meta('_sn_course_lessons');
    if ($is_course && is_array($lessons)) :
        foreach ($lessons as $lesson) :
            if (empty($lesson['preview']) || empty($lesson['video']) || (function_exists('sn_lesson_is_available') && !sn_lesson_is_available($lesson))) continue;
            $preview_url = esc_url($lesson['video']);
            if (!$preview_url) continue;
            ?>
            <section class="sn-card sn-course-public-sample">
                <h2><?php echo esc_html('نمونهٔ جلسه · ' . $lesson['title']); ?></h2>
                <?php if (preg_match('/\.(mp4|webm|ogv)$/i', wp_parse_url($preview_url, PHP_URL_PATH) ?: '')) : ?>
                    <video controls preload="metadata" src="<?php echo $preview_url; ?>"></video>
                <?php else : ?><a class="sn-button" href="<?php echo $preview_url; ?>">تماشای نمونه</a><?php endif; ?>
            </section>
        <?php endforeach;
    endif; ?>
    <?php if ($is_course) : ?></div><?php endif; ?>
    <?php if ($is_book) : require __DIR__ . '/book-experiences.php'; else : ?>
    <?php $experiences = get_posts([
        'post_type' => 'spinach_review', 'post_status' => 'publish', 'numberposts' => 6,
        'meta_key' => '_sn_catalog_related_product', 'meta_value' => $product->get_id(),
    ]);
    if ($experiences) : ?>
        <section class="sn-card <?php if ($is_book) echo 'sn-book-experience'; ?>"><h2><?php echo $is_book ? 'تجربهٔ مطالعهٔ کتاب' : 'تجربهٔ دانش‌آموزان'; ?></h2>
            <div class="sn-product-experiences"><?php foreach ($experiences as $experience) : ?>
                <blockquote class="sn-card">
                    <?php echo get_the_post_thumbnail($experience, 'thumbnail', ['class' => 'sn-proof-avatar', 'alt' => '']); ?>
                    <strong><?php echo esc_html($experience->post_title); ?></strong>
                    <small><?php echo esc_html(get_post_meta($experience->ID, '_sn_catalog_context', true)); ?></small><p><?php echo esc_html(wp_strip_all_tags($experience->post_content)); ?></p>
                </blockquote>
            <?php endforeach; ?></div>
        </section>
    <?php endif; ?>
    <?php endif; ?>
    <div class="sn-product-info">
        <section class="sn-card"><h2><?php echo $is_pdf ? 'معرفی منبع' : ($is_book ? 'معرفی کتاب' : 'معرفی محصول'); ?></h2><?php echo wp_kses_post(wpautop($product->get_description())); ?>
            <?php if ($is_book && $features) : ?><ul class="sn-book-feature-chips"><?php foreach (array_slice($features,0,3) as $index=>$feature) : ?><li title="<?php echo esc_attr($feature); ?>"><?php sn_home_icon(['book','clipboard','yes'][$index]); echo esc_html(wp_trim_words($feature,3)); ?></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
        <?php if ($specs || $is_book) : ?><section class="sn-card"><h2>مشخصات</h2><?php if (!$specs): ?><p>هنوز مشخصات تکمیلی ثبت نشده است.</p><?php endif; ?><dl>
            <?php foreach ($specs as $key => $label) : ?><div><dt><?php if ($is_book) sn_home_icon($spec_icons[$key]); ?><?php echo esc_html($label); ?></dt><dd><?php echo esc_html(in_array($key,['pages','year','edition'],true) ? sn_fa_display($product->get_meta('_sn_catalog_' . $key)) : $product->get_meta('_sn_catalog_' . $key)); ?></dd></div><?php endforeach; ?>
        </dl></section><?php endif; ?>
    <?php if (!$is_book) : ?></div><?php endif; ?>
    <?php if ($is_book) : ?>
        <section class="sn-card sn-book-opinions"><h2>نظرات کاربران <?php if ($product->get_review_count()) : ?><small>(<?php echo esc_html(sn_fa_display(number_format_i18n($product->get_review_count()))); ?>)</small><?php endif; ?></h2>
            <?php foreach (get_comments(['post_id'=>$product->get_id(), 'status'=>'approve', 'type'=>'review', 'number'=>2]) as $review) : ?>
                <blockquote><strong><?php echo esc_html($review->comment_author); ?></strong>
                    <?php echo wp_kses_post(wc_get_rating_html((float) get_comment_meta($review->comment_ID, 'rating', true))); ?>
                    <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags($review->comment_content), 25)); ?></p></blockquote>
            <?php endforeach; ?>
            <?php if (comments_open() || $product->get_review_count()) : ?><a href="#sn-product-reviews">همهٔ نظرات و ثبت دیدگاه</a><?php else : ?><p>دیدگاه‌ها غیرفعال‌اند.</p><?php endif; ?>
        </section>
        <section class="sn-card sn-book-related"><h2>محصولات مرتبط</h2>
            <?php $related = $product->get_upsell_ids() ?: wc_get_related_products($product->get_id(), 4);
            foreach (array_slice($related, 0, 4) as $related_id) :
                $related_product = wc_get_product($related_id);
                if (!$related_product || !$related_product->is_visible()) continue; ?>
                <div class="sn-book-related-item"><a href="<?php echo esc_url($related_product->get_permalink()); ?>"><?php echo $related_product->get_image('thumbnail'); ?><span><?php echo esc_html($related_product->get_name()); ?><small><?php echo $related_product->is_type('simple') && in_array(get_woocommerce_currency(), ['IRR','IRT'], true) && $related_product->get_price() !== '' ? $format_price($related_product->get_price(), $related_product) : wp_kses_post($related_product->get_price_html()); ?></small></span></a>
                <?php if ($related_product->is_type('simple') && $related_product->is_purchasable() && $related_product->is_in_stock() &&
                    ($related_product->get_price() === '' || (float) $related_product->get_price() > 0)) : ?>
                    <a class="sn-book-related-cart" href="<?php echo esc_url($related_product->add_to_cart_url()); ?>" aria-label="<?php echo esc_attr('افزودن به سبد: ' . $related_product->get_name()); ?>"><?php sn_home_icon('cart'); ?></a>
                <?php endif; ?></div>
            <?php endforeach; ?>
        </section></div>
    <?php endif; ?>
    <?php if (comments_open() || $product->get_review_count()) : ?>
        <section id="sn-product-reviews" class="sn-card sn-product-reviews">
            <?php if ($is_book) : ?><details class="sn-book-review-panel" <?php if (isset($_GET['unapproved'])) echo 'open'; ?>><summary>دیدگاه شما <small><?php echo $product->get_review_count() ? esc_html(number_format_i18n($product->get_review_count()) . ' دیدگاه') : 'ثبت نخستین دیدگاه'; ?></small></summary><?php endif; ?>
            <?php if(function_exists('sn_render_product_reviews')) sn_render_product_reviews($product); else comments_template(); ?>
            <?php if ($is_book) : ?></details><?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($is_book) : elseif ($product->get_upsell_ids()) : woocommerce_upsell_display(4,4); else : woocommerce_output_related_products(); endif; ?>
</article>

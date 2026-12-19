<?php
defined('ABSPATH') || exit;

function sn_fa_display($value) {
    return strtr((string) $value, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

function sn_catalog_param($key) {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}

function sn_catalog_form_route($key) {
    $query = wp_parse_url(sn_url($key), PHP_URL_QUERY);
    parse_str($query ?: '', $params);
    foreach ($params as $name => $value) {
        printf('<input type="hidden" name="%s" value="%s">', esc_attr($name), esc_attr($value));
    }
}

function sn_catalog_options($meta) {
    global $wpdb;
    return $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key=%s AND m.meta_value<>'' AND p.post_type='product' AND p.post_status='publish' ORDER BY m.meta_value",
        $meta
    ));
}

function sn_catalog_kind($id) {
    $kind = get_post_meta($id, '_sn_catalog_kind', true);
    if ($kind) return $kind;
    if (get_post_meta($id, '_studiare_course', true) === 'yes') return 'course';
    if (has_term(['spinach-books','کتاب‌ها'], 'product_cat', $id)) return 'book';
    if (has_term(['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان'], 'product_cat', $id)) return 'course';
    return 'product';
}

function sn_catalog_card($record, $view) {
    $product = wc_get_product($record->ID);
    if (!$product) return;
    $kind = sn_catalog_kind($record->ID);
    $labels = ['course'=>'دوره','package'=>'پکیج','book'=>'کتاب','digital-book'=>'کتاب دیجیتال','pdf'=>'جزوه','product'=>'محصول'];
    $teacher = $product->get_meta('_sn_catalog_teacher');
    $grade = $product->get_meta('_sn_catalog_grade');
    $subject = $product->get_meta('_sn_catalog_subject');
    $lessons = function_exists('spinach_catalog_lessons')?spinach_catalog_lessons($product):$product->get_meta('_sn_course_lessons');
    $duration = 0;
    foreach (is_array($lessons) ? $lessons : [] as $lesson) {
        $duration += max(0, (int) ($lesson['duration'] ?? 0));
    }
    $summary = wp_trim_words(wp_strip_all_tags($product->get_short_description()), 22);
    $href = $product->get_permalink();
    ?>
    <article class="sn-card sn-listing-card sn-kind-<?php echo esc_attr($kind); ?>">
        <a class="sn-listing-cover <?php if (in_array($kind, ['book','digital-book','pdf'], true)) echo 'sn-listing-book'; ?>" href="<?php echo esc_url($href); ?>">
            <?php
            $art = $view==='shop' ? absint($product->get_meta('_sn_ui_catalog_image')) : 0;
            echo $art && wp_attachment_is_image($art)
                ? wp_get_attachment_image($art,'medium_large',false,['loading'=>'lazy','alt'=>$product->get_name()])
                : $product->get_image('medium_large', ['loading'=>'lazy']);
            ?>
            <?php if ($view === 'free-videos') : ?><span class="sn-listing-play"><?php sn_home_icon('play'); ?></span><?php if ($duration) : ?><span class="sn-listing-duration"><?php echo esc_html(sn_fa_display(number_format_i18n($duration)) . ' دقیقه'); ?></span><?php endif; ?><?php endif; ?>
            <?php if (in_array($view, ['shop','courses'], true)) : ?><span class="sn-listing-kind"><?php sn_home_icon(in_array($kind,['book','digital-book'],true)?'book':($kind==='course'?'play':($kind==='package'?'archive':'media-document'))); echo esc_html($labels[$kind] ?? 'محصول'); ?></span><?php endif; ?>
        </a>
        <div class="sn-listing-details">
            <h2><a href="<?php echo esc_url($href); ?>"><?php echo esc_html($product->get_name()); ?></a></h2>
            <?php if ($summary) : ?><p class="sn-listing-description"><?php echo esc_html($summary); ?></p><?php endif; ?>
            <?php $facts = [];
                if (in_array($kind,['book','digital-book','pdf'],true) && ($pages=$product->get_meta('_sn_catalog_pages'))) $facts[]=['book',sn_fa_display($pages).' صفحه'];
                if ($duration && $view !== 'shop') $facts[]=['clock',sn_fa_display(number_format_i18n($duration)).' دقیقه آموزش'];
                if ($duration && $view === 'shop' && $kind === 'course') $facts[]=['clock',sn_fa_display(number_format_i18n($duration >= 60 ? $duration / 60 : $duration, $duration >= 60 && $duration % 60 ? 1 : 0)).($duration >= 60 ? ' ساعت آموزش' : ' دقیقه آموزش')];
                if ($kind==='package' && ($members=array_filter((array)$product->get_meta('_sn_package_courses')))) $facts[]=['archive',sn_fa_display(count($members)).' دوره آموزشی'];
                if (!$duration && is_array($lessons) && $lessons) $facts[]=['play',sn_fa_display(count($lessons)).' جلسه آموزشی'];
                if ($view === 'shop' && in_array($kind,['book','digital-book','course','package'],true)) {
                    $catalog_features=preg_split('/\R/u',(string)$product->get_meta('_sn_catalog_features'),-1,PREG_SPLIT_NO_EMPTY);
                    if ($kind === 'course' && is_array($lessons)) { $resources=0; foreach($lessons as $lesson) $resources+=(int)!empty($lesson['resource'])+count(array_filter(preg_split('/\R/u',(string)($lesson['resources']??'')))); if($resources) $facts[]=['media-document',sn_fa_display($resources).' جزوه و درسنامه']; }
                    elseif ($kind === 'book' && ($sample_count=count(array_filter((array)$product->get_meta('_sn_book_samples'))))) $facts[]=['media-document',sn_fa_display($sample_count).' نمونه‌صفحه'];
                    elseif ($catalog_features) $facts[]=['yes',wp_trim_words(wp_strip_all_tags($catalog_features[0]),4)];
                }
                if ($teacher) $facts[]=['person',$teacher];
                if ($grade) $facts[]=['book',$grade];
                if ($subject) $facts[]=['list',$subject];
            if ($facts): ?><ul class="sn-listing-facts"><?php foreach(($view === 'shop' ? array_slice($facts,0,2) : $facts) as [$icon,$fact]): ?><li><?php sn_home_icon($icon); ?><span><?php echo esc_html($fact); ?></span></li><?php endforeach; ?></ul><?php endif; ?>
            <div class="sn-listing-actions">
                <?php if ($view !== 'free-videos') : ?><span class="sn-collection-price" dir="rtl"><?php echo (string) $product->get_price() === '0' ? 'رایگان' : wp_kses_post(sn_store_price($product, $view === 'shop')); ?></span><?php endif; ?>
                <?php if ($view === 'shop' && !($kind === 'course' || $kind === 'package' ? (float) $product->get_price() === 0.0 : false) && $product->is_purchasable() && $product->is_in_stock() && $product->is_type('simple')) : ?>
                    <form method="post" action="<?php echo esc_url(sn_url('shop')); ?>">
                        <button class="sn-button" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>"><?php sn_home_icon('cart'); ?> افزودن به سبد</button>
                    </form>
                <?php endif; ?>
                <a aria-label="مشاهده جزئیات" class="sn-button <?php if ($view === 'shop') echo 'sn-light'; ?>" href="<?php echo esc_url($view === 'free-videos' && function_exists('spinach_system_panel_url') ? add_query_arg('course', $record->ID, spinach_system_panel_url('learning')) : $href); ?>">
                    <?php if ($view === 'shop') { sn_home_icon('visibility'); if (!$product->is_purchasable() || !$product->is_in_stock() || !$product->is_type('simple') || (in_array($kind,['course','package'],true) && (float)$product->get_price()===0.0)) echo 'مشاهده جزئیات'; } else echo esc_html(['shop'=>'مشاهده جزئیات','spinach-books'=>'مشاهدهٔ کتاب','free-videos'=>'تماشا','courses'=>$kind === 'package' ? 'مشاهدهٔ پکیج' : 'مشاهدهٔ دوره'][$view]); ?>
                </a>
            </div>
        </div>
    </article>
    <?php
}

function sn_catalog_pagination($key, $query, $page, $params) {
    if (!$query || $query->max_num_pages < 2) return;
    ?>
    <nav class="sn-collection-pagination" aria-label="صفحه‌های فهرست">
        <?php if ($page > 1) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_catalog_page'=>$page - 1]), sn_url($key))); ?>">صفحهٔ قبل</a><?php endif; ?>
        <?php if ($page < $query->max_num_pages) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg(array_merge($params,['sn_catalog_page'=>$page + 1]), sn_url($key))); ?>">صفحهٔ بعد</a><?php endif; ?>
    </nav>
    <?php
}

function sn_store_price($product, $split_unit = false) {
 if (!in_array(get_woocommerce_currency(), ['IRR','IRT'], true) || !$product->is_type('simple') || $product->get_price() === '') return $product->get_price_html();
 $format = static function($v) use ($product, $split_unit) { $value=wc_get_price_to_display($product,['price'=>(float)$v])/(get_woocommerce_currency()==='IRR'?10:1);  $number=esc_html(sn_fa_display(number_format_i18n($value, floor($value) == $value ? 0 : 1))); return $split_unit ? '<span class="sn-price-number">'.$number.'</span> <span class="sn-price-unit">تومان</span>' : $number.' تومان';};
 $current=$format($product->get_price()); $regular=(float)$product->get_regular_price();
 if ($product->is_on_sale() && $regular>0) return '<del>'.$format($regular).'</del><span class="sn-sale-tag">'.esc_html(sn_fa_display(number_format_i18n(round(100*(1-(float)$product->get_price()/$regular))))).'٪ تخفیف</span><ins>'.$current.'</ins>';
 return $current;
}

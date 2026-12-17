<?php defined('ABSPATH') || exit; ?>
<main class="sn-frame sn-content sn-store">
    <section class="sn-shop-banner sn-listing-banner" style="--shop-image:url('<?php echo esc_url(sn_asset('shop-education-banner.webp')); ?>')">
        <span class="sn-shop-banner-icon"><?php sn_home_icon('bag'); ?></span><h1>فروشگاه آکادمی اسپیناچ</h1><p>دوره‌های آموزشی، کتاب‌ها، پکیج‌ها و منابع مطالعاتی کنکور</p>
    </section>
    <?php if (!function_exists('wc_get_product')) : ?><p class="sn-card">فروشگاه در دسترس نیست.</p><?php else :
    $types = [''=>'همهٔ محصولات','course'=>'دوره‌های آموزشی','book'=>'کتاب‌ها','package'=>'پکیج‌ها','pdf'=>'جزوات و PDF'];
    $sorts = ['date'=>'جدیدترین','price'=>'کمترین قیمت','popularity'=>'محبوب‌ترین'];
    $facets = static function($key) { return array_values(array_unique(array_filter(array_map('sanitize_text_field', array_filter((array) wp_unslash($_GET[$key] ?? []), 'is_string'))))); };
    $selected_types = array_values(array_intersect($facets('sp_type'), array_keys($types)));
    $type = count($selected_types) === 1 ? $selected_types[0] : ''; 
    $grade = $facets('sp_grade');
    $subject = $facets('sp_subject');
    $track = $facets('sp_track');
    $sort = sn_catalog_param('sp_sort');
    $category = sanitize_title(sn_catalog_param('sp_category'));
    $official_category=$facets('sp_facet_category');
    $page = max(1, absint(sn_catalog_param('sn_catalog_page')));
    $args = ['post_type'=>'product','post_status'=>'publish','posts_per_page'=>12,'paged'=>$page,
        'tax_query'=>[['taxonomy'=>'product_visibility','field'=>'slug','terms'=>'exclude-from-catalog','operator'=>'NOT IN']]];
    if ($category) $args['tax_query'][] = ['taxonomy'=>'product_cat','field'=>'slug','terms'=>[$category]];
    if ($sort === 'price' || $sort === 'popularity') {
        $args['meta_key'] = $sort === 'price' ? '_price' : 'total_sales';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = $sort === 'price' ? 'ASC' : 'DESC';
    }
    foreach (['grade'=>$grade,'track'=>$track,'subject'=>$subject,'category'=>$official_category] as $facet=>$value) {
        if ($value) $args['tax_query'][] = ['taxonomy'=>'sn_shop_'.$facet,'field'=>'term_id','terms'=>array_map('absint',$value),'operator'=>'IN'];
    }
    if ($selected_types) {
        $matching = [];
        foreach ($selected_types as $selected_type) {
            $kinds = $selected_type === 'book' ? ['book','digital-book'] : [$selected_type];
            $matching = array_merge($matching, get_posts(['post_type'=>'product','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_sn_catalog_kind','value'=>$kinds,'compare'=>'IN']]]));
            if ($selected_type === 'course') {
                $matching = array_merge($matching, get_posts(['post_type'=>'product','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids',
                    'meta_query'=>[['key'=>'_studiare_course','value'=>'yes'], ['relation'=>'OR',
                        ['key'=>'_sn_catalog_kind','compare'=>'NOT EXISTS'], ['key'=>'_sn_catalog_kind','value'=>'']]]]));
            }
            $legacy = ['book'=>['spinach-books','کتاب‌ها'],'course'=>['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان']];
            if (isset($legacy[$selected_type])) $matching = array_merge($matching,get_posts(['post_type'=>'product','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_sn_catalog_kind','compare'=>'NOT EXISTS']],'tax_query'=>[['taxonomy'=>'product_cat','field'=>'slug','terms'=>array_map('sanitize_title',$legacy[$selected_type])]]]));
        }
        $args['post__in'] = array_unique($matching) ?: [0];
    }
    $products = new WP_Query($args);
    $params = ['sp_type'=>$selected_types,'sp_grade'=>$grade,'sp_track'=>$track,'sp_subject'=>$subject,'sp_sort'=>$sort,'sp_category'=>$category,'sp_facet_category'=>$official_category];
    ?>
    <div class="sn-store-layout">
        <aside class="sn-card sn-store-filters" id="sn-store-filters" aria-label="فیلتر محصولات">
            <h2><?php sn_home_icon('filter'); ?> فیلتر محصولات <button type="button" class="sn-filter-close" aria-label="بستن فیلتر">×</button></h2>
            <form id="sn-filter-form" method="get" action="<?php echo esc_url(sn_url('shop')); ?>">
                <?php sn_catalog_form_route('shop'); ?>
                <?php foreach (['sp_grade'=>['grade','پایه تحصیلی',$grade],'sp_track'=>['track','رشته تحصیلی',$track],'sp_subject'=>['subject','درس',$subject],'sp_facet_category'=>['category','دسته‌بندی',$official_category]] as $key=>[$facet,$caption,$value]) : $options=function_exists('sn_shop_facet_terms')?sn_shop_facet_terms($facet):[]; if(!$options && $facet==='category' && !$value) continue; ?>
                    <details class="sn-shop-facet"<?php if ($value) echo ' open'; ?>><summary><?php sn_home_icon(['grade'=>'graduate','track'=>'list','subject'=>'book','category'=>'list'][$facet]); ?> <?php echo esc_html($caption); ?></summary><fieldset aria-label="<?php echo esc_attr($caption); ?>">
                    <?php foreach ($options as $option) : ?><label><input type="checkbox" name="<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($option->term_id); ?>" <?php checked(in_array((string)$option->term_id,$value,true)); ?>> <?php echo esc_html($option->name); ?></label><?php endforeach; ?>
                    <?php if (!$options) : ?><small>هنوز گزینه‌ای ثبت نشده است.</small><?php endif; ?></fieldset></details>
                <?php endforeach; ?>
                <details class="sn-shop-facet"<?php if ($selected_types) echo ' open'; ?>><summary><?php sn_home_icon('archive'); ?> نوع محصول</summary><fieldset aria-label="نوع محصول">
                <?php foreach (array_filter($types, static function($key){return $key !== '';}, ARRAY_FILTER_USE_KEY) as $key=>$label): ?><label><input type="checkbox" name="sp_type[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key,$selected_types,true)); ?>> <?php echo esc_html($label); ?></label><?php endforeach; ?></fieldset></details>
                <?php if ($category) : ?><input type="hidden" name="sp_category" value="<?php echo esc_attr($category); ?>"><?php endif; ?>
                <button class="sn-button"><?php sn_home_icon('filter'); ?> اعمال فیلتر</button><a href="<?php echo esc_url(sn_url('shop')); ?>"><?php sn_home_icon('update'); ?> پاک‌کردن فیلترها</a>
            </form>
        </aside>
        <section>
            <nav class="sn-store-tabs" aria-label="دسته‌بندی محصولات">
                <?php foreach ($types as $key=>$label) : ?><a class="sn-button <?php if ($key !== $type || count($selected_types)>1) echo 'sn-light'; ?>" <?php if ($key === $type && count($selected_types)<=1) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg(array_merge($params,['sp_type'=>$key,'sp_category'=>'']),sn_url('shop'))); ?>"><?php sn_home_icon([''=>'list','course'=>'play','book'=>'book','package'=>'archive','pdf'=>'media-document'][$key]); echo esc_html($label); ?></a><?php endforeach; ?>
            </nav>
            <?php wc_print_notices(); ?>
            <div class="sn-store-toolbar"><button type="button" class="sn-filter-open sn-button sn-light" aria-expanded="false" aria-controls="sn-store-filters">فیلتر محصولات (<?php echo esc_html(sn_fa_display(count($grade)+count($subject)+count($official_category)+count($selected_types))); ?>)</button><span>نمایش <?php echo esc_html(sn_fa_display(number_format_i18n($products->found_posts))); ?> محصول</span><label>مرتب‌سازی: <select form="sn-filter-form" name="sp_sort" onchange="this.form.submit()"><?php foreach ($sorts as $k=>$label) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($sort,$k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label></div>
            <?php if ($products->posts) : ?><div class="sn-listing-grid">
                <?php foreach ($products->posts as $record) sn_catalog_card($record, 'shop'); ?>
            </div><?php else : ?><p class="sn-card">محصولی با این فیلترها پیدا نشد.</p><?php endif; ?>
            <?php sn_catalog_pagination('shop',$products,$page,$params); ?>
        </section>
    </div>
    <?php endif; ?>
</main>

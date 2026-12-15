<?php
defined('ABSPATH') || exit;

function sn_collections() {
    return array(
        'courses' => array('category' => 'spinach-courses', 'name' => 'دوره‌های آموزشی', 'title' => 'دوره‌ها و پکیج‌های رایگان اسپیناچ', 'icon' => 'archive', 'empty' => 'هنوز دوره یا پکیجی منتشر نشده است.'),
        'free-videos' => array('category' => 'spinach-free-courses', 'name' => 'دوره رایگان', 'title' => 'ویدیوهای رایگان', 'icon' => 'play', 'empty' => 'هنوز دورهٔ رایگانی منتشر نشده است.'),
        'spinach-books' => array('category' => 'spinach-books', 'name' => 'کتاب‌ها', 'title' => 'کتاب‌های اسپیناچ', 'icon' => 'book', 'empty' => 'هنوز کتابی منتشر نشده است.'),
    );
}

function sn_collection_term($collection) {
    return get_term_by('slug', $collection['category'], 'product_cat')
        ?: get_term_by('name', $collection['name'], 'product_cat');
}

function sn_register_collection_terms() {
    if (!taxonomy_exists('product_cat') || !current_user_can('manage_product_terms')) {
        return;
    }
    foreach (sn_collections() as $collection) {
        if (!sn_collection_term($collection)) {
            wp_insert_term($collection['name'], 'product_cat', array('slug' => $collection['category']));
        }
    }
}
add_action('admin_init', 'sn_register_collection_terms');

function sn_collection_cards($key, $preview = false) {
    $collection = sn_collections()[$key];
    $groups = $key === 'courses' && !$preview ? [sn_collections()['free-videos']] : [$collection];
    $term_ids = [];
    foreach ($groups as $group) {
        foreach ([get_term_by('slug', $group['category'], 'product_cat'), get_term_by('name', $group['name'], 'product_cat')] as $term) {
            if ($term && !is_wp_error($term)) {
                $term_ids[] = $term->term_id;
            }
        }
    }
    $paged = !$preview && isset($_GET['sn_catalog_page']) && is_scalar($_GET['sn_catalog_page'])
        ? max(1, absint($_GET['sn_catalog_page'])) : 1;
    $args = array(
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => $preview ? 3 : 12,
        'paged' => $paged,
        'no_found_rows' => $preview,
        'tax_query' => array(
            array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => array_unique($term_ids)),
            array('taxonomy' => 'product_visibility', 'field' => 'slug', 'terms' => 'exclude-from-catalog', 'operator' => 'NOT IN'),
        ),
    );

    $search = $preview ? '' : sn_catalog_param('catalog_search');
    $grade = !$preview && in_array($key, ['free-videos','courses'], true) ? sn_catalog_param('catalog_grade') : '';
    $sort = $preview ? '' : sn_catalog_param('catalog_sort');
    $args['s'] = $search;
    if ($grade !== '') {
        $args['meta_query'][] = ['key'=>'_sn_catalog_grade','value'=>$grade];
    }
    $subject = !$preview && $key === 'courses' ? sn_catalog_param('catalog_subject') : '';
    $kind = !$preview && $key === 'courses' ? sn_catalog_param('catalog_kind') : '';
    if (!$preview && $key === 'courses') {
        $args['meta_query'][] = ['key'=>'_price', 'value'=>0, 'compare'=>'=', 'type'=>'DECIMAL'];
        if ($subject !== '') $args['meta_query'][] = ['key'=>'_sn_catalog_subject','value'=>$subject];
        if ($kind === 'package') $args['meta_query'][] = ['key'=>'_sn_catalog_kind','value'=>'package'];
        if ($kind === 'course') $args['meta_query'][] = ['relation'=>'OR', ['key'=>'_sn_catalog_kind','value'=>['package','book','digital-book','pdf'],'compare'=>'NOT IN'], ['key'=>'_sn_catalog_kind','compare'=>'NOT EXISTS']];
    }
    if ($sort === 'title') {
        $args['orderby'] = 'title';
        $args['order'] = 'ASC';
    }
    $products = $term_ids ? new WP_Query($args) : null;
    if (!$preview && function_exists('wc_get_product')) {
        require __DIR__ . '/collection-listing.php';
        return;
    }
    ?>
    <div class="sn-collection-grid sn-collection-<?php echo esc_attr($collection['icon']); ?>">
        <?php if ($products && $products->posts) : ?>
            <?php foreach ($products->posts as $product) : ?>
                <a class="sn-collection-card" href="<?php echo esc_url(get_permalink($product)); ?>">
                    <span class="sn-collection-cover">
                        <?php if (has_post_thumbnail($product)) { echo get_the_post_thumbnail($product, 'medium', array('alt' => '', 'loading' => 'lazy')); } else { sn_home_icon($collection['icon']); } ?>
                    </span>
                    <strong><?php echo esc_html(get_the_title($product)); ?></strong>
                    <?php if ($key === 'courses' && function_exists('wc_get_product') && ($item = wc_get_product($product->ID))) : ?>
                        <span class="sn-collection-price"><?php echo (string) $item->get_price() === '0' ? 'رایگان' : wp_kses_post($item->get_price_html()); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php else : ?>
            <p class="sn-collection-empty"><?php echo esc_html(($key === 'courses' && $preview ? 'هنوز دورهٔ فروشگاهی منتشر نشده است.' : $collection['empty'])); ?></p>
        <?php endif; ?>
        <?php if ($preview && in_array($key, ['free-videos', 'spinach-books'], true)) :
            $filled = $products ? count($products->posts) : 0;
            for ($slot = $filled; $slot < 3; $slot++) : ?>
                <div class="sn-collection-cover sn-collection-placeholder" aria-hidden="true"><?php sn_home_icon($collection['icon']); ?></div>
            <?php endfor;
        endif; ?>
    </div>
    <?php if ($products && $products->max_num_pages > 1) : ?>
        <nav class="sn-collection-pagination" aria-label="صفحه‌های فهرست">
            <?php if ($paged > 1) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg('sn_catalog_page', $paged - 1, sn_url($key))); ?>">صفحهٔ قبل</a><?php endif; ?>
            <?php if ($paged < $products->max_num_pages) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg('sn_catalog_page', $paged + 1, sn_url($key))); ?>">صفحهٔ بعد</a><?php endif; ?>
        </nav>
    <?php endif;
}

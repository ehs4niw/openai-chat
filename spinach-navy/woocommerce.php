<?php get_header(); ?>
<main class="sn-frame sn-content sn-commerce">
<?php if (is_product() && (in_array(sn_catalog_kind(get_queried_object_id()), ['book','digital-book','course','package','pdf'], true))) :
    while (have_posts()) : the_post();
        require __DIR__ . '/product-detail.php';
    endwhile;
else :
    woocommerce_content();
endif; ?>
</main>
<?php get_footer(); ?>

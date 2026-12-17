<?php
if (is_page() && get_post_meta(get_queried_object_id(), '_sn_view', true) !== 'home') {
    require __DIR__ . '/index.php';
    return;
}
get_header();
require __DIR__ . '/home-content.php';
get_footer();

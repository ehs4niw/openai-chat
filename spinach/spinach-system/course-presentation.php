<?php
defined('ABSPATH') || exit;

function spinach_course_video($url, $cover, $id) {
    $url = esc_url($url, ['http', 'https']);
    $path = wp_parse_url($url, PHP_URL_PATH) ?: '';
    $host = strtolower(wp_parse_url($url, PHP_URL_HOST) ?: '');
    if (preg_match('/\.(mp4|webm|ogv)$/i', $path)) {
        printf('<video id="%s" controls preload="metadata" poster="%s" src="%s"></video>', esc_attr($id), esc_url(wp_get_attachment_image_url($cover, 'large') ?: ''), $url);
    } elseif (in_array($host, ['www.aparat.com','aparat.com'], true) && preg_match('~^/(?:v/|video/video/embed/videohash/)([a-zA-Z0-9]+)(?:/|$)~', $path, $match)) {
        printf('<iframe class="sn-aparat-player" src="%s" title="ویدیوی دوره" allowfullscreen loading="lazy"></iframe>', esc_url('https://www.aparat.com/video/video/embed/videohash/' . $match[1] . '/vt/frame'));
    } elseif ($url) {
        printf('<a class="sn-button sn-detail-button" href="%s">تماشای ویدیو</a>', $url);
    }
}

function spinach_is_course_detail() {
    if (!function_exists('is_product') || !is_product()) return false;
    $id = get_queried_object_id();
    $kind = get_post_meta($id, '_sn_catalog_kind', true);
    if ($kind !== '') return in_array($kind, ['course','package'], true);
    return has_term(['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان'], 'product_cat', $id);
}

add_filter('template_include', function ($template) {
    return spinach_is_course_detail() && empty($_GET['spinach_panel']) && empty($_GET['spinach_signin']) ? __DIR__ . '/course-detail.php' : $template;
}, 110);

add_action('wp_enqueue_scripts', function () {
    $learning = ($_GET['spinach_panel'] ?? '') === '1' && spinach_system_tab() === 'learning' && isset($_GET['course']);
    if (!spinach_is_course_detail() && !$learning) return;
    wp_enqueue_style('spinach-course-presentation', plugins_url('course-presentation.css', __FILE__), [], '2.23.2');
    wp_enqueue_style('spinach-course-approved', plugins_url('course-approved-layout.css', __FILE__), array_merge(['spinach-course-presentation'], $learning ? ['spinach-workspace','spinach-panel-layout-v22'] : []), '2.23.3');
    if (apply_filters('spinach_reference_webfont', true)) wp_enqueue_style('spinach-reference-font', 'https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;500;600;700;800;900&display=swap', [], null);
    wp_enqueue_style('spinach-course-fidelity', plugins_url('course-fidelity.css', __FILE__), ['spinach-course-approved'], '2.23.4');
    wp_enqueue_script('spinach-course-presentation', plugins_url('course-presentation.js', __FILE__), [], '2.23.3', true);
});

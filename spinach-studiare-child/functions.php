<?php
defined('ABSPATH') || exit;
require_once __DIR__ . '/studiare-presentation.php';
require_once __DIR__ . '/homepage-icons.php';
require_once __DIR__ . '/collections.php';

require_once __DIR__ . '/product-cards.php';
require_once __DIR__ . '/reviews-v242.php';

// The academy interface is Persian, including when the site's default locale differs.
add_filter('language_attributes', static function ($attrs) {
    if (is_admin() || !sn_child_uses_spinach_layout() || strpos($attrs, 'dir=') !== false) return $attrs;
    return $attrs . ' dir="rtl"';
});
function sn_pages() {
    static $pages = null;
    if ($pages === null) {
        $pages = json_decode(file_get_contents(__DIR__ . '/pages.json'), true);
    }
    return $pages;
}

function sn_public_catalog_routes() {
    return ['courses'=>'courses', 'shop'=>'shop', 'exams'=>'exam-center', 'live-classes'=>'live', 'library'=>'reader', 'books' => 'spinach-books', 'free-videos' => 'free-videos', 'exam-archive' => 'mock-exams', 'consultation' => 'counseling', 'consultation/booking' => 'booking'];
}

add_action('init', function () {
    foreach (sn_public_catalog_routes() as $slug => $view) {
        add_rewrite_rule('^' . $slug . '/?$', 'index.php?sn_catalog=' . $view, 'top');
    }
    if (get_option('sn_catalog_rewrite_version') !== '4') {
        flush_rewrite_rules(false);
        update_option('sn_catalog_rewrite_version', '4');
    }
});
add_filter('query_vars', function ($vars) {
    $vars[] = 'sn_catalog';
    return $vars;
});
add_filter('redirect_canonical', function ($redirect) {
    return get_query_var('sn_catalog') ? false : $redirect;
});

function sn_url($key) {
    if ($key === 'exam-center' && function_exists('spinach_system_panel') && spinach_system_panel()==='student') {
        return add_query_arg('sn_center','1',spinach_system_panel_url('exams'));
    }
    if ($key === 'book') {
        $key = 'spinach-books';
    }
    $slug = array_search($key, sn_public_catalog_routes(), true);
    if ($slug !== false) {
        if (get_option('permalink_structure') && apply_filters('sn_pretty_catalog_urls', false)) {
            return home_url('/' . $slug . '/');
        }
        return add_query_arg('sn_catalog', $key, home_url('/'));
    }
    if ($key === 'home') {
        return home_url('/');
    }
    if ($key === 'login') {
        $fallback = is_user_logged_in() ? sn_url('student') : wp_login_url(sn_url('student'));
        return apply_filters('spinach_login_url', $fallback);
    }
    if ($key === 'checkout' && function_exists('wc_get_cart_url') && wc_get_page_id('cart') > 0) {
        return wc_get_cart_url();
    }
    $ids = get_option('sn_page_ids', array());
    return !empty($ids[$key]) && get_post_status($ids[$key]) === 'publish'
        ? get_permalink($ids[$key])
        : add_query_arg('spinach_view', $key, home_url('/'));
}

function sn_asset($file) {
    return get_theme_file_uri('/assets/' . $file);
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('woocommerce');
    register_nav_menus(array('primary' => 'منوی اصلی اسپیناچ'));
});
add_action('wp_enqueue_scripts', function () {
    if (!sn_child_uses_spinach_layout()) return;
    wp_enqueue_style('spinach-layout', sn_asset('style.css'), array(), '3.1.0');
    wp_enqueue_style('spinach-navy', sn_asset('navy.css'), array('spinach-layout'), '3.1.0');
    wp_enqueue_style('spinach-typography', sn_asset('typography.css'), array('spinach-navy'), '3.1.0');
    wp_enqueue_style('spinach-catalog', sn_asset('catalog.css'), array('spinach-typography'), '3.1.0');
    if (in_array(sn_view(), ['shop','school-textbooks'], true)) wp_enqueue_style('spinach-store-reference', sn_asset('store-reference.css'), array('spinach-catalog'), '3.1.0');
    if (function_exists('is_product') && is_product()) wp_enqueue_style('spinach-book-reference', sn_asset('book-reference.css'), array('spinach-catalog'), '3.1.0');
    if (in_array(sn_view(), ['shop','school-textbooks'], true) || (function_exists('is_product') && is_product() && in_array(sn_catalog_kind(get_queried_object_id()), ['book','digital-book','course','package'], true))) {
        wp_enqueue_style('spinach-reference-chrome', sn_asset('reference-chrome.css'), ['spinach-commerce-layout'], '3.1.0');
    }
    wp_enqueue_style('spinach-commerce-layout', sn_asset('commerce-layout.css'), ['spinach-catalog'], '3.1.0');
    if ((!sn_view() && is_front_page()) || sn_view() === 'home') wp_enqueue_style('spinach-home', sn_asset('home-layout.css'), ['spinach-commerce-layout'], '3.1.0');
    if (sn_view() === 'reader' && isset($_GET['sn_read'])) {
        wp_enqueue_style('spinach-reader', sn_asset('reader.css'), ['spinach-commerce-layout'], '3.1.0');
        wp_enqueue_script('spinach-reader', sn_asset('reader.js'), [], '3.1.0', true);
    }
    // Load the header layout after page-specific chrome, to avoid earlier wrap rules.
    $header_deps = ['spinach-commerce-layout'];
    foreach (['spinach-store-reference','spinach-book-reference','spinach-reference-chrome','spinach-home'] as $handle) {
        if (wp_style_is($handle, 'enqueued')) $header_deps[] = $handle;
    }
    wp_enqueue_style('spinach-header-v211', sn_asset('header-v211.css'), $header_deps, '3.1.0');
    if(function_exists('is_product') && is_product()) wp_enqueue_style('sn242-reviews',sn_asset('reviews-v242.css'),['spinach-commerce-layout'],'3.1.0');
    if(sn_view()==='reader') wp_enqueue_style('sn242-library',sn_asset('library-v242.css'),['spinach-commerce-layout'],'3.1.0');
    wp_enqueue_script('spinach-ui', sn_asset('interface.js'), array(), '3.1.0', true);
});

add_action('admin_menu', function () {
    add_theme_page('راه‌اندازی اسپیناچ', 'راه‌اندازی اسپیناچ', 'manage_options', 'spinach-setup', 'sn_setup_screen');
});

function sn_setup_screen() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $created = isset($_GET['created']) ? absint($_GET['created']) : null;
    ?>
    <div class="wrap"><h1>راه‌اندازی اسپیناچ</h1>
    <?php if ($created !== null) : ?>
        <div class="notice notice-info"><p><?php echo esc_html($created); ?> برگه ساخته شد. مسیرها را از جدول زیر باز کنید.</p></div>
    <?php endif; ?>
    <p>۲۶ طرح در بسته وجود دارد. اجرا برگه‌های لازم را می‌سازد و صفحهٔ اسپیناچ را به‌عنوان خانه تنظیم می‌کند. برگه‌های موجود بازنویسی نمی‌شوند.</p>
    <p>برای پنل‌ها و آزمون‌ها، افزونه سامانه اسپیناچ را فعال کنید. برای خرید واقعی، ووکامرس را نصب و برگه‌های سبد و تسویه و درگاه را تنظیم کنید.</p>
    <p>برای نمایش خودکار در خانه، محصول ووکامرس را در دستهٔ «کتاب‌ها» یا «دوره رایگان» منتشر کنید. تصویر محصول به‌عنوان کاور نمایش داده می‌شود.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="sn_setup">
        <?php wp_nonce_field('sn_setup'); submit_button('ساخت برگه‌ها و تنظیم صفحهٔ اصلی'); ?>
    </form>
    <table class="widefat striped"><thead><tr><th>صفحه</th><th>مسیر</th><th>تصویر مرجع</th></tr></thead><tbody>
    <?php foreach (sn_pages() as $key => $page) : ?>
        <tr><td><?php echo esc_html($page['title']); ?></td>
            <td><a href="<?php echo esc_url(sn_url($key)); ?>">باز کردن</a></td>
            <td><?php echo esc_html($page['reference']); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php
}

add_action('admin_post_sn_setup', function () {
    if (!current_user_can('manage_options')) {
        wp_die('دسترسی ندارید', '', array('response' => 403));
    }
    check_admin_referer('sn_setup');
    $ids = get_option('sn_page_ids', array());
    $created = 0;
    foreach (sn_pages() as $key => $page) {
        if (!empty($ids[$key]) && get_post_meta($ids[$key], '_sn_view', true) === $key && get_post_status($ids[$key]) === 'publish') {
            continue;
        }
        $existing = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_sn_view', 'meta_value' => $key));
        if ($existing) {
            $ids[$key] = $existing[0];
            continue;
        }
        $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $page['title'], 'post_name' => 'spinach-' . $key, 'meta_input' => array('_sn_view' => $key)), true);
        if (!is_wp_error($id) && $id) {
            $ids[$key] = $id;
            $created++;
        }
    }
    update_option('sn_page_ids', $ids);
    if (!empty($ids['home'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['home']);
    }
    wp_safe_redirect(add_query_arg(array('page' => 'spinach-setup', 'created' => $created), admin_url('themes.php')));
    exit;
});

function sn_view() {
    $path = trim((string) $GLOBALS['wp']->request, '/');
    if (isset(sn_public_catalog_routes()[$path])) return sn_public_catalog_routes()[$path];
    $catalog = get_query_var('sn_catalog');
    if (in_array($catalog, sn_public_catalog_routes(), true)) {
        return $catalog;
    }
    if (isset($_GET['spinach_view']) && is_string($_GET['spinach_view'])) {
        return sanitize_key(wp_unslash($_GET['spinach_view']));
    }
    return is_page() ? get_post_meta(get_queried_object_id(), '_sn_view', true) : '';
}

add_filter('template_include', function ($template) {
    $key = sn_view();
    if ($key && (isset(sn_pages()[$key]) || in_array($key, array('courses', 'free-videos', 'spinach-books', 'school-textbooks'), true))) {
        return __DIR__ . '/spinach-page.php';
    }
    return $template;
});

function sn_link($key, $text, $class = '') {
    printf('<a class="%s" href="%s">%s</a>', esc_attr($class), esc_url(sn_url($key)), esc_html($text));
}

add_filter('woocommerce_add_to_cart_redirect', function ($url) {
    return ($_GET['sn_buy_now'] ?? '') === '1' && isset($_POST['add-to-cart']) ? wc_get_checkout_url() : $url;
});

add_action('template_redirect', function () {
    if (get_query_var('sn_catalog') || !is_page() || !in_array(sn_view(), ['counseling', 'booking'], true) || !function_exists('spinach_system_public_view')) {
        return;
    }
    if (get_option('permalink_structure') && !isset($_GET['booking_login'])) {
        wp_safe_redirect(sn_url(sn_view()), 302);
        exit;
    }
});

add_filter('wp_nav_menu_objects', function ($items, $args) {
    if (($args->theme_location ?? '') !== 'primary') {
        return $items;
    }
    $legacy_id = (int) (get_option('sn_page_ids', [])['counseling'] ?? 0);
    foreach ($items as $item) {
        if (($legacy_id && (int) $item->object_id === $legacy_id && $item->object === 'page')
            || wp_strip_all_tags($item->title) === 'مشاوره') {
            $item->url = sn_url('counseling');
        }
    }
    return $items;
}, 10, 2);

add_filter('nav_menu_item_title', function ($title, $item, $args) {
    if (($args->theme_location ?? '') !== 'primary') {
        return $title;
    }
    $icons = ['خانه'=>'home','دوره‌ها'=>'book','آموزش‌ها'=>'book','کلاس‌ها'=>'video-alt3','کلاس آنلاین'=>'video-alt3','فروشگاه'=>'archive','آزمون‌ها'=>'clipboard','مشاوره'=>'format-audio','کتابخانه'=>'book-alt'];
    $label = wp_strip_all_tags($title);
    ob_start();
    sn_home_icon($icons[$label] ?? 'media-document');
    return ob_get_clean() . '<span>' . esc_html($label) . '</span>';
}, 10, 3);

add_filter('nav_menu_link_attributes', function ($attributes, $item, $args) {
    if (($args->theme_location ?? '') === 'primary' && wp_strip_all_tags($item->title) === 'مشاوره' &&
        in_array(sn_view(), ['counseling', 'booking'], true)) {
        $attributes['aria-current'] = 'page';
    }
    return $attributes;
}, 10, 3);

add_action('template_redirect', function () {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true) || get_query_var('sn_catalog')) return;
    if (!isset($_GET['page_id']) && !isset($_GET['spinach_view'])) return;
    $key = sn_view();
    if (!in_array($key, sn_public_catalog_routes(), true)) return;
    $params = wp_unslash($_GET);
    unset($params['page_id'], $params['spinach_view']);
    wp_safe_redirect(add_query_arg($params, sn_url($key)), 302);
    exit;
}, 1);

add_action('parse_request', function ($request) {
    $route = trim($request->request, '/');
    if (!isset(sn_public_catalog_routes()[$route]) || !empty($request->query_vars['sn_catalog'])) return;
    unset($request->query_vars['error']);
    $request->query_vars['sn_catalog'] = sn_public_catalog_routes()[$route];
});

add_action('wp_enqueue_scripts',static function(){
 if(sn_child_uses_spinach_layout() && ($_GET['spinach_panel']??'')!=='1')
  wp_enqueue_style('sn31-studio',sn_asset('studio.css'),[],'3.1.0');
},12000);
require_once __DIR__ . '/priority/routes.php';

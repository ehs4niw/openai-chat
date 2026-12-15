<?php
$key = sn_view();
$sn_catalog = sn_pages();
if ($key === 'home') {
    require __DIR__ . '/front-page.php';
    return;
}
$sn_entry = $sn_catalog[$key] ?? null;
$can_view = !$sn_entry || !$sn_entry['private'] || is_user_logged_in();
if ($key !== 'reader' && $sn_entry && $sn_entry['private']) {
    nocache_headers();
}
get_header();
if ($key === 'shop') {
    require __DIR__ . '/shop-content.php';
} elseif (in_array($key, ['mock-exams', 'counseling', 'booking', 'live', 'exam-center'], true) && function_exists('spinach_system_public_view')) {
    spinach_system_public_view($key);
} elseif ($key === 'reader') {
    require __DIR__ . '/library-content.php';
} elseif ($key === 'book' || isset(sn_collections()[$key])) {
    $key = $key === 'book' ? 'spinach-books' : $key;
    ?>
    <main class="sn-frame sn-content">
    <?php sn_collection_cards($key); ?>
    </main>
    <?php
} elseif ($key === 'school-textbooks') {
    require __DIR__.'/textbooks.php';
 } elseif ($sn_entry) {
    $target = $key === 'checkout' && function_exists('wc_get_cart_url') ? wc_get_cart_url()
        : ($key === 'product' ? sn_url('shop') : sn_url('login'));
    ?>
    <main class="sn-frame sn-content">
        <h1><?php echo esc_html($sn_entry['title']); ?></h1>
        <a class="sn-button" href="<?php echo esc_url($target); ?>"><?php
            echo esc_html($key === 'checkout' ? 'سبد خرید' : ($key === 'product' ? 'فروشگاه' : 'ورود به پنل'));
        ?></a>
    </main>
    <?php
}
get_footer();

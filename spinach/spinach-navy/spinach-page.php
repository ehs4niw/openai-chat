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
    ?>
    <main class="sn-frame sn-content">
    <div class="sn-page-head"><h1><?php echo esc_html($sn_entry['title']); ?></h1>
        <?php if ($can_view) : ?><a href="<?php echo esc_url(get_theme_file_uri('/references/' . $key . '.webp')); ?>">مشاهدهٔ تصویر مرجع</a><?php endif; ?>
    </div>
    <?php if (!$can_view) : ?>
        <div class="sn-card"><p>برای دیدن این بخش وارد حساب وردپرس شوید.</p><a class="sn-button" href="<?php echo esc_url(wp_login_url(sn_url($key))); ?>">ورود</a></div>
    <?php else : ?>
        <?php if ($key === 'checkout' && function_exists('wc_get_cart_url') && wc_get_page_id('cart') > 0 && wc_get_page_id('checkout') > 0) : ?>
            <div class="sn-card"><?php sn_link('checkout','رفتن به سبد واقعی','sn-button'); ?> <a class="sn-button" href="<?php echo esc_url(wc_get_checkout_url()); ?>">تسویه‌حساب</a></div>
        <?php else : ?>
            <p class="sn-message">پیش‌نمایش با داده‌های نمونه. عملیات آزمایشی در این مرورگر انجام می‌شوند.</p>
            <?php if ($key === 'lesson') : ?>
                <?php require __DIR__ . '/lesson-content.php'; ?>
            <?php elseif ($sn_entry['template']) : ?>
                <div class="sn-fragment"><?php sn_fragment($key); ?></div>
            <?php elseif ($key === 'notebook') : ?>
                <div class="sn-card"><form id="sn-note"><label for="sn-note-text">یادداشت شخصی</label><textarea id="sn-note-text" maxlength="4000" required></textarea><button class="sn-button" type="submit">ذخیرهٔ آزمایشی</button><p role="status" id="sn-note-status"></p></form></div>
            <?php else : ?>
                <div class="sn-card"><h2>خلاصهٔ کارنامهٔ نمونه</h2><div class="sn-columns"><p>درصد کل · ۶۸٪</p><p>پاسخ درست · ۲۷</p><p>پاسخ نادرست · ۶</p></div><?php sn_link('exam-center','مرکز آزمون','sn-button'); ?></div>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?></main>
    <?php
}
get_footer();

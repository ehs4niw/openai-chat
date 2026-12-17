<?php
defined('ABSPATH') || exit;
$reading_label = $reading['title'] ?? get_the_title($reader);
$state = is_user_logged_in() && isset($reading) ? sn242_reader_state($reading) : [];
$tools = [
    'highlight' => ['edit','هایلایت'], 'notes'=>['comment','یادداشت'],
    'mark'=>['bookmark','نشانک'], 'pen'=>['edit','ترسیم'],
    'night'=>['visibility','حالت مطالعه'], 'undo'=>['update','بازگردانی']
];
?>
<section class="sn-reader-layout" data-sn-reader data-file="<?php echo esc_url($reader_file); ?>"
    data-library="<?php echo esc_url(sn_asset('pdfjs/')); ?>"
    data-key="<?php echo esc_attr(get_current_blog_id().'-'.get_current_user_id().'-'.($reading['key']??$reader_id)); ?>" <?php if(is_user_logged_in()&&isset($reading)): ?>data-sync="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('sn242_reader')); ?>" data-resource-id="<?php echo esc_attr($reader_id); ?>" data-source="<?php echo esc_attr($source); ?>" data-lesson="<?php echo esc_attr($lesson); ?>" data-index="<?php echo esc_attr($index); ?>" data-saved="<?php echo esc_attr(wp_json_encode($state)); ?>"<?php endif; ?>>
    <aside>
        <header><?php echo get_the_post_thumbnail($reader, 'thumbnail'); ?><h1><?php echo esc_html($reading_label); ?></h1></header>
        <h2><?php sn_home_icon('book'); ?> فهرست کتاب</h2>
        <div class="sn-reader-chapters"></div>
        <details open><summary>نشانک‌ها</summary><div class="sn-reader-marks"></div></details>
        <details class="sn-reader-note"><summary>یادداشت این صفحه</summary>
            <textarea rows="4" maxlength="5000" aria-label="یادداشت این صفحه"></textarea>
        </details>
        <small data-reader-sync><?php echo is_user_logged_in()?'یادداشت‌ها در حساب شما و مرورگر ذخیره می‌شوند.':'یادداشت‌ها، ترسیم‌ها و نشانک‌ها در همین مرورگر ذخیره می‌شوند.'; ?></small>
        <a href="<?php echo esc_url($reading['back']??sn242_library_url()); ?>">بازگشت به منابع</a>
    </aside>
    <div class="sn-reader-paper">
        <nav aria-label="ابزار صفحه">
            <form role="search"><input aria-label="جستجو در کتاب" type="search" placeholder="جستجو در کتاب…" required>
                <button aria-label="جستجوی بعدی"><?php sn_home_icon('search'); ?></button></form>
            <div><button data-do="prev" aria-label="صفحه قبل"><?php sn_home_icon('next'); ?></button>
                <input type="number" min="1" value="1" aria-label="شماره صفحه"> از <output>…</output>
                <button data-do="next" aria-label="صفحه بعد"><?php sn_home_icon('prev'); ?></button></div>
            <div><button data-do="plus" aria-label="بزرگ‌نمایی">+</button><span data-scale>۱۰۰٪</span>
                <button data-do="minus" aria-label="کوچک‌نمایی">−</button></div>
            <button data-do="full" aria-label="تمام صفحه"><?php sn_home_icon('maximize'); ?></button>
            <a href="<?php echo esc_url($reader_file); ?>" target="_blank" rel="noopener">فایل PDF</a>
        </nav>
        <p role="status">در حال آماده‌سازی کتاب…</p>
        <div class="sn-reader-scroll"><div class="sn-reader-sheet">
            <canvas aria-label="<?php echo esc_attr($reading_label); ?>"></canvas><canvas aria-label="ترسیم"></canvas>
        </div></div>
    </div>
    <div class="sn-reader-tools">
        <?php foreach ($tools as $key=>[$icon,$title]): ?>
            <button data-do="<?php echo esc_attr($key); ?>"><?php sn_home_icon($icon); echo esc_html($title); ?></button>
        <?php endforeach; ?>
        <input type="color" value="#ffc329" aria-label="رنگ">
    </div>
</section>

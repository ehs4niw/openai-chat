<?php
defined('ABSPATH') || exit;
$page = isset($_GET['sn_library_page']) && is_scalar($_GET['sn_library_page']) ? max(1, absint($_GET['sn_library_page'])) : 1;
$handouts = new WP_Query(['post_type' => 'spinach_handout', 'post_status' => 'publish', 'posts_per_page' => 12, 'paged' => $page]);
?>
<main class="sn-frame sn-content sn-library">
    <div class="sn-catalog-heading"><h1><?php sn_home_icon('book'); ?> کتابخانهٔ اسپیناچ</h1>
        <nav aria-label="منابع کتابخانه"><a class="sn-button" href="#sn-library-notes">جزوات</a>
            <a class="sn-button sn-light" href="#sn-library-books">کتاب‌های اسپیناچ</a>
            <?php sn_link('school-textbooks', 'کتاب‌های درسی', 'sn-button sn-light'); ?>
        </nav>
    </div>
    <?php $reader_id=isset($_GET['sn_read'])&&is_scalar($_GET['sn_read'])?absint($_GET['sn_read']):0;$reader=$reader_id?get_post($reader_id):null;if($reader&&$reader->post_type==='spinach_handout'&&$reader->post_status==='publish'&&($reader_file=get_post_meta($reader_id,'_sn_catalog_file',true))):?>
    <section class="sn-card sn-reader-panel"><header><h2><?php echo esc_html($reader->post_title);?></h2><a class="sn-button" href="<?php echo esc_url($reader_file);?>" target="_blank" rel="noopener">باز کردن فایل</a></header><object data="<?php echo esc_url($reader_file);?>" type="application/pdf" aria-label="<?php echo esc_attr($reader->post_title);?>"><a href="<?php echo esc_url($reader_file);?>">مشاهده فایل PDF</a></object></section><?php endif;?>
    <section class="sn-card" id="sn-library-notes">
        <h2>جزوات منتشرشده</h2>
        <?php if (!$handouts->posts) : ?><p>هنوز جزوه‌ای منتشر نشده است.</p><?php endif; ?>
        <div class="sn-library-grid">
        <?php foreach ($handouts->posts as $handout) :
            $file = get_post_meta($handout->ID, '_sn_catalog_file', true);
            if (!$file) continue;
            ?>
            <article class="sn-card"><?php echo get_the_post_thumbnail($handout->ID,'medium',['loading'=>'lazy']); ?><h3><?php echo esc_html($handout->post_title); ?></h3>
                <p><?php echo esc_html(get_post_meta($handout->ID, '_sn_catalog_subject', true)); ?></p>
                <?php echo wp_kses_post(wpautop($handout->post_content)); ?>
                <a class="sn-button" href="<?php echo esc_url(add_query_arg('sn_read',$handout->ID,sn_url('reader'))); ?>">مشاهده فایل</a> <a class="sn-button sn-light" download href="<?php echo esc_url($file); ?>">دانلود رایگان</a>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($page > 1) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg('sn_library_page', $page - 1, sn_url('reader'))); ?>">صفحهٔ قبل</a><?php endif; ?>
        <?php if ($page < $handouts->max_num_pages) : ?><a class="sn-button" href="<?php echo esc_url(add_query_arg('sn_library_page', $page + 1, sn_url('reader'))); ?>">صفحهٔ بعد</a><?php endif; ?>
    </section>
    <section class="sn-card" id="sn-library-books">
        <div class="sn-catalog-heading"><h2>کتاب‌های اسپیناچ</h2><?php sn_link('spinach-books', 'همهٔ کتاب‌ها', 'sn-button sn-light'); ?></div>
        <?php sn_collection_cards('spinach-books', true); ?>
    </section>
</main>

<?php defined('ABSPATH') || exit; ?>
<header class="sn-shop-banner sn-listing-banner" style="--shop-image:url('<?php echo esc_url(sn_asset($key === 'free-videos' ? 'teacher.webp' : 'shop-banner.webp')); ?>')">
    <h1><?php echo esc_html($collection['title']); ?></h1>
</header>
<?php if ($key === 'courses') : ?><div class="sn-shop-layout sn-free-courses"><?php endif; ?>
<form class="<?php echo $key === 'courses' ? 'sn-card sn-shop-filters' : 'sn-listing-toolbar'; ?>"  method="get" action="<?php echo esc_url(sn_url($key)); ?>">
    <?php sn_catalog_form_route($key); ?>
    <?php if ($key === 'courses') : ?><h2>فیلتر آموزش‌ها</h2><?php endif; ?>
    <label>جست‌وجو <input type="search" name="catalog_search" value="<?php echo esc_attr($search); ?>"></label>
    <?php if (in_array($key, ['free-videos','courses'], true)) : ?><label>پایه <select name="catalog_grade"><option value="">همه</option>
        <?php foreach (sn_catalog_options('_sn_catalog_grade') as $option) : ?><option <?php selected($grade, $option); ?>><?php echo esc_html($option); ?></option><?php endforeach; ?>
    </select></label><?php endif; ?>
    <?php if ($key === 'courses') : ?>
        <label>درس <select name="catalog_subject"><option value="">همه</option><?php foreach (sn_catalog_options('_sn_catalog_subject') as $option) : ?><option <?php selected($subject, $option); ?>><?php echo esc_html($option); ?></option><?php endforeach; ?></select></label>
        <label>نوع آموزش <select name="catalog_kind"><option value="">همه</option><option value="course" <?php selected($kind,'course'); ?>>دوره</option><option value="package" <?php selected($kind,'package'); ?>>پکیج</option></select></label>
    <?php endif; ?>
    <label>مرتب‌سازی <select name="catalog_sort"><option value="">جدیدترین</option><option value="title" <?php selected($sort, 'title'); ?>>نام</option></select></label>
    <button class="sn-button">اعمال فیلتر</button>
    <?php if ($key === 'courses') : ?><a href="<?php echo esc_url(sn_url($key)); ?>">پاک کردن فیلترها</a><?php endif; ?>
</form>
<?php if ($key === 'courses') : ?><div><?php endif; ?>
<?php if ($products && $products->posts) : ?>
    <div class="sn-listing-grid">
        <?php foreach ($products->posts as $record) sn_catalog_card($record, $key); ?>
    </div>
    <?php sn_catalog_pagination($key, $products, $paged, ['catalog_search'=>$search,'catalog_grade'=>$grade,'catalog_sort'=>$sort,'catalog_subject'=>$subject,'catalog_kind'=>$kind]); ?>
<?php else : ?>
    <p class="sn-card"><?php echo esc_html($search || $grade ? 'موردی با این فیلترها پیدا نشد.' : $collection['empty']); ?></p>
<?php endif; ?>

<?php if ($key === 'courses') : ?></div></div><?php endif; ?>

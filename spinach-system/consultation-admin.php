<?php
defined('ABSPATH') || exit;
$settings = spinach_consultation_settings();
$banner = wp_get_attachment_image_url($settings['image'], 'medium');
if (!$banner && function_exists('sn_asset')) {
    $banner = sn_asset('consultation-office.webp');
}
?>
<section class="sn-student-card">
    <form class="sn-workspace-form sn-consult-editor" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-sn-editor>
        <?php wp_nonce_field('spinach_admin_save_manage-consultation_0'); ?>
        <input type="hidden" name="action" value="spinach_admin_save"><input type="hidden" name="tab" value="manage-consultation">
        <div class="sn-editor-tools"><h2>محتوای صفحهٔ مشاوره</h2>
            <?php if (function_exists('sn_url')) : ?><a class="sn-student-button" href="<?php echo esc_url(sn_url('counseling')); ?>">مشاهدهٔ صفحهٔ عمومی</a><?php endif; ?>
            <button class="sn-workspace-primary">ذخیرهٔ تنظیمات</button>
        </div>
        <div class="sn-editor-grid">
            <div class="sn-editor-fields">
                <fieldset><legend>بنر و معرفی</legend>
                    <label>عنوان بنر <input name="consult_title" data-sn-copy="title" required value="<?php echo esc_attr($settings['title']); ?>"></label>
                    <label>معرفی کوتاه <textarea name="consult_intro" data-sn-copy="intro" rows="3"><?php echo esc_textarea($settings['intro']); ?></textarea></label>
                    <label>تغییر عکس بنر <input type="file" name="consult_image[]" data-sn-preview-file accept="image/jpeg,image/png,image/webp"></label>
                </fieldset>
                <fieldset><legend>مزایا و مراحل رزرو</legend>
                    <?php foreach (['benefits'=>'مزایا','guide'=>'مراحل رزرو'] as $key => $label) : ?>
                        <label><?php echo esc_html($label); ?> <textarea name="consult_<?php echo esc_attr($key); ?>" rows="4" data-sn-list><?php echo esc_textarea($settings[$key]); ?></textarea></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset><legend>جلسهٔ معارفه</legend>
                    <label class="sn-editor-switch"><input name="consult_free" type="checkbox" value="1" <?php checked($settings['free']); ?> data-sn-free> فعال‌سازی رزرو جلسهٔ معارفهٔ رایگان</label>
                </fieldset>
            </div>
            <aside class="sn-editor-preview">
                <h3>پیش‌نمایش صفحهٔ عمومی</h3>
                <img data-sn-preview-image <?php if (!$banner) echo 'hidden'; ?> src="<?php echo esc_url($banner); ?>" alt="">
                <strong data-sn-preview="title"><?php echo esc_html($settings['title']); ?></strong>
                <p data-sn-preview="intro"><?php echo esc_html($settings['intro']); ?></p>
                <span>رزرو مشاورهٔ سریع</span>
                <small data-sn-free-preview><?php echo $settings['free'] ? 'معارفهٔ رایگان فعال است' : 'معارفهٔ رایگان فعلاً در دسترس نیست'; ?></small>
            </aside>
        </div>
    </form>
</section>

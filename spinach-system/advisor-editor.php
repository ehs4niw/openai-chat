<?php
defined('ABSPATH') || exit;
$profile = spinach_consultation_profile($edit_id);
$photo = wp_get_attachment_image_url($profile['image'], 'thumbnail') ?: '';
?>
<section class="sn-workflow" id="sn-admin-editor">
    <form class="sn-workspace-form sn-consult-editor" method="post" enctype="multipart/form-data" action="<?php echo esc_url($action); ?>" data-sn-workflow>
        <?php wp_nonce_field('spinach_admin_save_' . $tab . '_' . $edit_id); ?>
        <input type="hidden" name="action" value="spinach_admin_save"><input type="hidden" name="tab" value="manage-advisors"><input type="hidden" name="id" value="<?php echo esc_attr($edit_id); ?>">
        <div class="sn-workflow-heading"><div><?php spinach_system_admin_icon('groups'); ?><h2><?php echo $record ? 'ویرایش مشاور' : 'افزودن مشاور'; ?></h2></div>
            <a class="sn-student-button" href="<?php echo esc_url($url); ?>">بازگشت به مشاوران</a>
        </div>
        <div class="sn-workflow-grid">
            <div class="sn-workflow-fields">
                <fieldset><legend>اطلاعات حساب</legend>
                    <?php if (!$record) : ?><label>نام کاربری <input name="login" dir="ltr" required></label><?php endif; ?>
                    <label>نام نمایشی <input name="name" value="<?php echo esc_attr($record->display_name ?? ''); ?>" required></label>
                    <label>ایمیل <input type="email" name="email" dir="ltr" value="<?php echo esc_attr($record->user_email ?? ''); ?>" required></label>
                </fieldset>
                <fieldset><legend>پروفایل عمومی</legend>
                    <label>معرفی <textarea name="profile_intro" rows="3"><?php echo esc_textarea($profile['intro']); ?></textarea></label>
                    <?php foreach (['grades'=>'پایه‌ها','streams'=>'رشته‌ها','specialties'=>'تخصص‌ها'] as $key => $label) : ?>
                        <label><?php echo esc_html($label); ?>، هر مورد در یک خط <textarea name="profile_<?php echo esc_attr($key); ?>" rows="2"><?php echo esc_textarea($profile[$key]); ?></textarea></label>
                    <?php endforeach; ?>
                    <label>انتخاب عکس پروفایل <input type="file" name="profile_image[]" accept="image/jpeg,image/png,image/webp"></label>
                </fieldset>
                <fieldset><legend>انتشار و رزرو</legend>
                    <label>ترتیب نمایش <input type="number" name="profile_order" min="0" value="<?php echo esc_attr($profile['order']); ?>"></label>
                    <label class="sn-editor-switch"><input type="checkbox" name="profile_published" value="1" <?php checked($profile['published']); ?>> انتشار پروفایل در سایت</label>
                    <?php if ($record) : ?><a class="sn-student-button" href="<?php echo esc_url(spinach_system_advisor_url($record->ID)); ?>">تنظیم زمان‌های رزرو</a><?php endif; ?>
                </fieldset>
            </div>
            <?php
            require_once __DIR__ . '/workflow-preview.php';
            spinach_workflow_preview('پیش‌نمایش پروفایل عمومی', 'name', 'نام مشاور', 'profile_intro', [
                'profile_specialties'=>'تخصص‌ها', 'profile_grades'=>'پایه‌ها', 'profile_streams'=>'رشته‌ها', 'profile_published'=>'انتشار',
            ], 'groups', $photo, 'profile_image[]');
            ?>
        </div>
        <div class="sn-workflow-footer"><a class="sn-student-button" href="<?php echo esc_url($url); ?>">انصراف</a><button class="sn-workspace-primary">ذخیرهٔ مشاور</button></div>
    </form>
</section>

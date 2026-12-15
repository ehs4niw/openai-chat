<?php
defined('ABSPATH') || exit;
$teachers = get_users(['role'=>'spinach_teacher','orderby'=>'display_name']);
$roster = get_users(['role'=>'spinach_student','orderby'=>'display_name']);
$class_field = static function ($key) use ($edit) {
    return $edit ? get_post_meta($edit, $key, true) : '';
};
?>
<div class="sn-class-create-layout">
    <section class="sn-student-card sn-oc-form">
        <h2><?php spinach_system_admin_icon('video-alt3'); echo $edit ? 'ویرایش و تخصیص کلاس' : 'تعریف کلاس آنلاین جدید'; ?></h2>
        <p>اطلاعات کلاس، استاد و دانش‌آموزان را مشخص کنید.</p>
        <?php sn_oc_form('sn_oc_save',$edit); ?>
        <label>عنوان کلاس<input name="title" required value="<?php echo esc_attr($p->post_title ?? ''); ?>"></label>
        <div class="sn-oc-fields">
            <label>درس<input name="subject" value="<?php echo esc_attr($class_field('_sn_oc_subject')); ?>"></label>
            <label>پایه تحصیلی<input name="grade" value="<?php echo esc_attr($class_field('_sn_oc_grade')); ?>"></label>
            <label>استاد کلاس
                <select name="teacher" required>
                    <option value="">انتخاب استاد</option>
                    <?php foreach ($teachers as $u): ?>
                        <option value="<?php echo esc_attr($u->ID); ?>" <?php selected($class_field('_sn_oc_teacher'),$u->ID); ?>><?php echo esc_html($u->display_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>زمان شروع کلاس<input type="datetime-local" name="start" value="<?php echo esc_attr($class_field('spinach_class_start')); ?>"></label>
        </div>
        <?php if (!$teachers): ?><a href="<?php echo esc_url(admin_url('user-new.php')); ?>">افزودن کاربر با نقش استاد اسپیناچ</a><?php endif; ?>
        <label>لینک ورود کلاس در فنوتک<input type="url" dir="ltr" name="join" required placeholder="https://" value="<?php echo esc_attr($class_field('spinach_class_join')); ?>"></label>
        <fieldset class="sn-roster-box"><legend><?php spinach_system_admin_icon('groups'); ?> تخصیص دانش‌آموزان</legend>
            <label>جستجو<input type="search" data-oc-search placeholder="نام دانش‌آموز"></label>
            <div class="sn-oc-roster">
                <?php foreach ($roster as $u): ?>
                    <label><input type="checkbox" name="students[]" value="<?php echo esc_attr($u->ID); ?>" <?php checked(in_array($u->ID,$members,true)); ?>><?php echo esc_html($u->display_name); ?></label>
                <?php endforeach; ?>
            </div>
            <small><b data-oc-count-selected><?php echo esc_html(number_format_i18n(count($members))); ?></b> دانش‌آموز انتخاب شده</small>
        </fieldset>
        <footer><button class="sn-workspace-primary">ذخیره و تخصیص کلاس</button><a class="sn-student-button" href="<?php echo esc_url($base); ?>">انصراف</a></footer>
        </form>
    </section>
    <aside class="sn-student-card sn-class-preview">
        <h2><?php spinach_system_admin_icon('visibility'); ?> پیش‌نمایش کلاس</h2>
        <div class="sn-class-cover"><?php spinach_system_admin_icon('video-alt3'); ?></div>
        <strong><?php echo esc_html($p->post_title ?? 'کلاس جدید'); ?></strong>
        <dl>
            <div><dt>استاد</dt><dd><?php echo esc_html($class_field('spinach_class_teacher') ?: 'انتخاب نشده'); ?></dd></div>
            <div><dt>دانش‌آموزان</dt><dd><?php echo esc_html(number_format_i18n(count($members))); ?></dd></div>
            <div><dt>پایه و درس</dt><dd><?php echo esc_html(implode(' · ',array_filter([$class_field('_sn_oc_grade'),$class_field('_sn_oc_subject')]))); ?></dd></div>
            <div><dt>زمان شروع</dt><dd><?php echo esc_html(str_replace('T',' ',$class_field('spinach_class_start'))); ?></dd></div>
            <div><dt>لینک فنوتک</dt><dd dir="auto"><?php echo esc_html($class_field('spinach_class_join')); ?></dd></div>
        </dl>
        <p>کلاس جدید و تغییر استاد یا لینک، پیش از فعال شدن به تأیید استاد نیاز دارد.</p>
    </aside>
</div>

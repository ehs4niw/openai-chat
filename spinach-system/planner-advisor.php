<?php defined('ABSPATH') || exit; ?>
<form class="sn-workspace-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('spinach_planner_update'); ?>
    <input type="hidden" name="action" value="spinach_planner_update">
    <input type="hidden" name="operation" value="advisor">
    <input type="hidden" name="student" value="<?php echo esc_attr($student->ID); ?>">
    <h3>افزودن به برنامهٔ مشاور</h3>
    <label>روز <input type="date" name="date" value="<?php echo esc_attr(wp_date('Y-m-d')); ?>" required></label>
    <label>درس <input name="subject" maxlength="80"></label>
    <label>مبحث یا فعالیت <input name="task" maxlength="140" required></label>
    <label>مدت هدف (دقیقه) <input name="target_minutes" type="number" min="0" max="1440"></label>
    <button class="sn-workspace-primary">افزودن فعالیت</button>
</form>

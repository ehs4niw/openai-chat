<?php
defined('ABSPATH') || exit;

function spinach_system_study_days($student_id) {
    $today = current_datetime()->setTime(0, 0);
    $days = [];
    for ($offset = 0; $offset < 7; $offset++) {
        $date = $today->modify("-$offset days")->format('Y-m-d');
        $days[$date] = spinach_planner_minutes($student_id, $date);
    }
    return $days;
}

add_action('admin_post_spinach_save_study', function () {
    if (!in_array(spinach_system_panel(), ['student', 'admin'], true)) {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    check_admin_referer('spinach_study');
    $id = get_current_user_id();
    $tab = isset($_POST['tab']) && $_POST['tab'] === 'notebook' ? 'notebook' : 'study';
    if ($tab === 'notebook') {
        $note = isset($_POST['note']) && is_string($_POST['note']) ? wp_unslash($_POST['note']) : '';
        update_user_meta($id, 'spinach_note', wp_slash(sanitize_textarea_field(wp_html_excerpt($note, 4000))));
    } else {
        $minutes = filter_var($_POST['minutes'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1440]]);
        if ($minutes === false) {
            wp_die('مدت مطالعه را بین صفر تا ۱۴۴۰ دقیقه وارد کنید.', '', ['response' => 400]);
        }
        update_user_meta($id, 'spinach_minutes_' . wp_date('Y-m-d'), $minutes);
    }
    wp_safe_redirect(add_query_arg(['sn_tab' => $tab, 'saved' => '1'], spinach_system_panel_url()), 303);
    exit;
});

add_action('edit_user_profile', function ($user) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user', $user->ID)) {
        return;
    }
    if (!in_array('spinach_student', $user->roles, true)) {
        return;
    }
    ?>
    <h2>ارتباط‌های سامانه اسپیناچ</h2>
    <?php wp_nonce_field('spinach_links_' . $user->ID, 'spinach_links_nonce'); ?>
    <table class="form-table">
        <?php foreach (['parent' => 'والد', 'advisor' => 'مشاور'] as $role => $label) : ?>
            <tr><th><label for="spinach_<?php echo esc_attr($role); ?>_id"><?php echo esc_html($label); ?></label></th><td>
            <?php wp_dropdown_users([
                'name' => 'spinach_' . $role . '_id',
                'role' => 'spinach_' . $role,
                'selected' => get_user_meta($user->ID, 'spinach_' . $role . '_id', true),
                'show_option_none' => 'انتخاب نشده',
                'option_none_value' => 0,
            ]); ?>
            </td></tr>
        <?php endforeach; ?>
    </table>
    <?php
});

add_action('edit_user_profile_update', function ($student_id) {
    if (!current_user_can('manage_options') || !current_user_can('edit_user', $student_id) ||
        empty($_POST['spinach_links_nonce']) || !is_string($_POST['spinach_links_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['spinach_links_nonce'])), 'spinach_links_' . $student_id)) {
        return;
    }
    $student = get_userdata($student_id);
    if (!$student || !in_array('spinach_student', $student->roles, true)) {
        return;
    }
    foreach (['parent', 'advisor'] as $role) {
        $key = 'spinach_' . $role . '_id';
        $id = isset($_POST[$key]) && is_string($_POST[$key]) ? absint($_POST[$key]) : 0;
        $related = $id ? get_userdata($id) : false;
        if ($related && in_array('spinach_' . $role, $related->roles, true)) {
            update_user_meta($student_id, $key, $id);
        } elseif ($id === 0) {
            delete_user_meta($student_id, $key);
        }
    }
});

function spinach_system_study_history($days) {
    ?>
    <div class="spinach-study-history">
        <table><thead><tr><th scope="col">تاریخ</th><th scope="col">دقیقه مطالعه</th><th scope="col">مدت نسبت به بیشترین روز هفته</th></tr></thead><tbody>
        <?php $max = max(1, max($days)); foreach ($days as $date => $minutes) : ?>
            <tr><td dir="ltr"><?php echo esc_html($date); ?></td><td><?php echo esc_html(number_format_i18n($minutes)); ?></td><td><meter min="0" max="<?php echo esc_attr($max); ?>" value="<?php echo esc_attr($minutes); ?>" aria-label="مدت مطالعه"></meter></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
    <?php
}

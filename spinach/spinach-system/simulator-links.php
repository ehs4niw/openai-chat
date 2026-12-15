<?php
defined('ABSPATH') || exit;
foreach (['questions'=>['دفترچهٔ سؤال','media-document'],'answers'=>['پاسخ‌نامهٔ تشریحی','book'],'video'=>['پاسخ‌نامهٔ ویدیویی','play']] as $kind => [$caption, $symbol]) :
    if (isset($resource_kinds) && !in_array($kind, $resource_kinds, true)) {
        continue;
    }
    $resource_url = get_post_meta($row->ID, 'sn_exam_' . $kind, true);
    if (!$resource_url) {
        continue;
    }
    ?>
    <a class="sn-student-button sn-exam-file sn-exam-file-<?php echo esc_attr($kind); ?>" href="<?php echo esc_url($resource_url); ?>"><?php spinach_system_admin_icon($symbol); ?> <?php echo esc_html($caption); ?></a>
<?php endforeach; ?>

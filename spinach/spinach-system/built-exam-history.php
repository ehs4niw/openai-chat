<?php
defined('ABSPATH') || exit;
$built_exams = get_posts([
    'post_type' => 'spinach_mock_exam', 'post_status' => 'private', 'numberposts' => -1,
    'meta_query' => [['key' => '_sn_built_exam', 'compare' => 'EXISTS']],
]);
$selected_exam = absint($_GET['analysis'] ?? 0);
if (!$selected_exam && $built_exams) {
    $selected_exam = $built_exams[0]->ID;
}
?>
<section class="sn-student-card sn-quiz-history" id="sn-quiz-history">
    <h2><?php spinach_system_admin_icon('clipboard'); ?> آزمون‌های ساخته‌شده</h2>
    <?php if (!$built_exams) : ?><p class="sn-student-empty">هنوز آزمونی نساخته‌اید.</p><?php else : ?>
    <div class="sn-history-layout">
        <div class="sn-quiz-table"><table>
            <thead><tr><th>عنوان آزمون</th><th>تاریخ ساخت</th><th>تعداد سؤال</th><th>مدت</th><th>اختصاص</th></tr></thead>
            <tbody><?php foreach ($built_exams as $built_exam) :
                $settings = get_post_meta($built_exam->ID, '_sn_built_exam', true)['settings'];
                ?>
                <tr <?php if ($selected_exam === $built_exam->ID) echo 'class="sn-result-selected"'; ?>>
                    <td><a href="<?php echo esc_url(add_query_arg('analysis', $built_exam->ID, $builder_url) . '#sn-quiz-history'); ?>"><?php echo esc_html($built_exam->post_title); ?></a></td>
                    <td><time data-sn-quiz-date datetime="<?php echo esc_attr(get_post_time('c', true, $built_exam)); ?>"><?php echo esc_html(get_the_date('Y/m/d', $built_exam)); ?></time></td>
                    <td><?php echo esc_html(number_format_i18n($settings['count'])); ?></td>
                    <td><?php echo esc_html(number_format_i18n($settings['minutes'])); ?> دقیقه</td>
                    <td><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('exam', $built_exam->ID, spinach_system_panel_url('assign'))); ?>">اختصاص آزمون</a></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <aside class="sn-analysis-card">
            <h3><?php spinach_system_admin_icon('list'); ?> نتیجهٔ آزمون منتخب</h3>
            <?php
            $attempts = get_posts([
                'post_type' => 'spinach_attempt', 'post_status' => 'private', 'numberposts' => -1,
                'meta_key' => '_sn_assigned_exam', 'meta_value' => $selected_exam,
            ]);
            $completed = 0;
            $total_percent = 0;
            foreach ($attempts as $attempt) {
                $result = get_post_meta($attempt->ID, '_sn_quiz_result', true);
                if (is_array($result) && !$result['expired']) {
                    $completed++;
                    $total_percent += 100 * $result['correct'] / max(1, $result['correct'] + $result['wrong'] + $result['blank']);
                }
            }
            if ($completed) :
                $average = round($total_percent / $completed, 1); ?>
                <div class="sn-analysis-body">
                    <div class="sn-analysis-ring" style="--sn-score:<?php echo esc_attr($average); ?>%"><strong><?php echo esc_html(number_format_i18n($average, 1)); ?>٪</strong></div>
                    <p>میانگین پاسخ صحیح<br><?php echo esc_html(number_format_i18n($completed)); ?> آزمون تکمیل‌شده</p>
                </div>
            <?php else : ?><p class="sn-student-empty">هنوز نتیجه‌ای ثبت نشده است.</p><?php endif; ?>
        </aside>
    </div>
    <?php endif; ?>
</section>

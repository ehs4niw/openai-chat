<?php
defined('ABSPATH') || exit;
$admin_builder = $tab === 'admin-builder';
$assigned_view = $tab === 'exams';
$builder_url = spinach_system_panel_url($tab);
$attempt_id = $admin_builder ? 0 : absint($_GET['attempt'] ?? 0);
$attempt = spinach_quiz_attempt($attempt_id, $user->ID);
$exam_id = $attempt ? (int) get_post_meta($attempt->ID, '_sn_assigned_exam', true) : 0;
if ($attempt && ($assigned_view !== (bool) $exam_id || ($exam_id && !spinach_built_exam_window($user->ID, $exam_id, 1)))) {
    $attempt = null;
}
if (($attempt_id || $assigned_view) && !$attempt) : ?>
    <p class="sn-student-empty" role="alert">آزمون پیدا نشد. <a href="<?php echo esc_url($builder_url); ?>"><?php echo $assigned_view ? 'بازگشت به مرکز آزمون' : 'بازگشت به آزمون‌ساز'; ?></a></p>
<?php return; endif;
if ($attempt) :
    $quiz = json_decode($attempt->post_content, true);
    $result = get_post_meta($attempt_id, '_sn_quiz_result', true);
    $remaining = spinach_quiz_remaining($attempt, $quiz['settings']['minutes']);
    ?>
    <section class="sn-student-card sn-quiz-run">
        <a class="sn-student-button" href="<?php echo esc_url($builder_url); ?>"><?php echo $assigned_view ? 'بازگشت به مرکز آزمون' : 'بازگشت به آزمون‌ساز'; ?></a>
        <h2><?php echo esc_html($attempt->post_title); ?></h2>
        <?php if (is_array($result) && !$result['expired']) : ?>
            <p class="sn-student-empty" role="status"><?php echo esc_html(sprintf('درصد پاسخ صحیح: %s٪ · %s درست · %s غلط · %s بی‌پاسخ',
                number_format_i18n(100 * $result['correct'] / count($quiz['questions']), 1),
                number_format_i18n($result['correct']), number_format_i18n($result['wrong']), number_format_i18n($result['blank']))); ?></p>
        <?php elseif (!$remaining || is_array($result)) : ?>
            <p class="sn-student-empty" role="status">مهلت پاسخ‌گویی پایان یافته است.</p>
        <?php else : ?>
            <p>زمان باقی‌مانده <strong data-sn-quiz-seconds="<?php echo esc_attr($remaining); ?>"><?php echo esc_html(gmdate('H:i:s', $remaining)); ?></strong></p>
            <form method="post" action="<?php echo esc_url($action); ?>">
                <?php wp_nonce_field('spinach_grade_quiz_' . $attempt_id); ?>
                <input type="hidden" name="action" value="spinach_grade_quiz">
                <input type="hidden" name="attempt" value="<?php echo esc_attr($attempt_id); ?>">
                <?php foreach ($quiz['questions'] as $index => $question) : ?>
                    <fieldset><legend><?php echo esc_html(number_format_i18n($index + 1) . '٫ ' . $question['prompt']); ?></legend>
                        <?php foreach ($question['options'] as $option => $label) : ?>
                            <label><input type="radio" name="answer[<?php echo esc_attr($index); ?>]" value="<?php echo esc_attr($option); ?>"> <?php echo esc_html($label); ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
                <button class="sn-workspace-primary">ثبت پاسخ‌ها</button>
            </form>
        <?php endif; ?>
    </section>
<?php return; endif;
$preset = (array) get_user_meta($user->ID, $admin_builder ? 'spinach_admin_builder_preset' : 'spinach_builder_preset', true);
$catalog = [];
foreach (spinach_quiz_questions() as $item) {
    $question = json_decode($item->post_content, true);
    $catalog[$question['grade']][$question['lesson']][$question['topic']] = true;
}
$history = get_posts(['post_type' => 'spinach_attempt', 'post_status' => 'private', 'author' => $user->ID, 'numberposts' => -1, 'meta_query' => [['key' => '_sn_assigned_exam', 'compare' => 'NOT EXISTS']]]);
?>
<?php if (isset($_GET['available'])) : ?>
    <p class="sn-student-empty" role="alert"><?php echo esc_html(sprintf('با این تنظیمات %s سؤال موجود است. تعداد سؤال یا مباحث را تغییر بده.', number_format_i18n(absint($_GET['available'])))); ?></p>
<?php endif; ?>
<?php if (!$catalog) : ?><p class="sn-student-empty">پس از افزودن سؤال به بانک، می‌توانی آزمون بسازی.</p><?php endif; ?>
<div class="sn-workspace-split sn-builder-view">
    <section class="sn-student-card">
        <form id="sn-personal-quiz" class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>" data-catalog="<?php echo esc_attr(wp_json_encode($catalog)); ?>">
            <?php wp_nonce_field('spinach_builder_preset'); ?>
            <nav class="sn-builder-steps" aria-label="مراحل آزمون‌ساز">
                <a href="#sn-quiz-subject" aria-current="step"><b>۱</b> انتخاب پایه و درس</a><a href="#sn-quiz-topic"><b>۲</b> انتخاب فصل و مبحث</a><a href="#sn-quiz-settings"><b>۳</b> تنظیمات آزمون</a>
            </nav>
            <?php if ($admin_builder) : ?><label>عنوان آزمون <input name="exam_title" required maxlength="160" value="<?php echo esc_attr($preset['title'] ?? ''); ?>"></label><?php endif; ?>
            <div class="sn-quiz-grid" id="sn-quiz-subject">
                <label>پایهٔ تحصیلی <select name="grade"><?php foreach (['دهم', 'یازدهم', 'دوازدهم'] as $grade) : ?>
                    <option <?php selected($preset['grade'] ?? 'دوازدهم', $grade); ?>><?php echo esc_html($grade); ?></option>
                <?php endforeach; ?></select></label>
                <label>درس <select name="lesson" data-selected="<?php echo esc_attr($preset['lesson'] ?? ''); ?>"><option value="">انتخاب درس</option></select></label>
            </div>
            <fieldset id="sn-quiz-topic" class="sn-quiz-topics" data-selected="<?php echo esc_attr(wp_json_encode($preset['topics'] ?? array_filter([$preset['topic'] ?? '']))); ?>">
                <legend>فصل و مبحث</legend>
                <small>اگر مبحثی انتخاب نکنی، سؤال‌ها از همهٔ مباحث درس انتخاب می‌شوند.</small>
                <div data-sn-topics></div>
            </fieldset>
            <div class="sn-quiz-grid sn-quiz-settings" id="sn-quiz-settings">
                <label>تعداد سؤال <input name="count" type="number" required min="1" max="200" value="<?php echo esc_attr($preset['count'] ?? 30); ?>"></label>
                <label>مدت آزمون (دقیقه) <input name="minutes" type="number" required min="1" max="240" value="<?php echo esc_attr($preset['minutes'] ?? 45); ?>"></label>
                <label>دشواری سؤال‌ها <select name="difficulty"><?php foreach (['ترکیبی', 'متوسط', 'دشوار'] as $difficulty) : ?>
                    <option <?php selected($preset['difficulty'] ?? 'ترکیبی', $difficulty); ?>><?php echo esc_html($difficulty); ?></option>
                <?php endforeach; ?></select></label>
            </div>
            <?php if (!$admin_builder) : ?><button class="sn-student-button" name="action" value="spinach_builder_preset">ذخیرهٔ قالب آزمون</button><?php endif; ?>
        </form>
    </section>
    <section class="sn-student-card sn-builder-summary"><h2><?php spinach_system_admin_icon('clipboard'); ?> خلاصهٔ تنظیمات آزمون</h2>
        <dl><?php foreach (['grade' => 'پایه', 'lesson' => 'درس', 'topic' => 'مبحث', 'count' => 'تعداد سؤال', 'minutes' => 'مدت (دقیقه)', 'difficulty' => 'دشواری'] as $field => $label) : ?>
            <div><dt><?php echo esc_html($label); ?></dt><dd data-sn-summary="<?php echo esc_attr($field); ?>">—</dd></div>
        <?php endforeach; ?></dl>
        <button class="sn-workspace-primary" form="sn-personal-quiz" name="action" value="<?php echo $admin_builder ? 'spinach_build_exam' : 'spinach_create_quiz'; ?>" <?php disabled(!$catalog); ?>>ساخت آزمون</button>
    </section>
</div>
<?php
if ($admin_builder) {
    require __DIR__ . '/built-exam-history.php';
    return;
}
$analysis = null;
$analysis_attempt = null;
$analysis_id = absint($_GET['analysis'] ?? 0);
foreach ($history as $item) {
    if ($analysis_id && $item->ID !== $analysis_id) {
        continue;
    }
    $candidate = get_post_meta($item->ID, '_sn_quiz_result', true);
    if (is_array($candidate) && !$candidate['expired']) {
        $analysis = $candidate;
        $analysis_attempt = $item;
        break;
    }
}
?>
<section class="sn-student-card sn-quiz-history" id="sn-quiz-history"><h2><?php spinach_system_admin_icon('clipboard'); ?> آزمون‌های ساخته‌شدهٔ من</h2>
    <p class="sn-quiz-history-caption">وضعیت و نتیجهٔ آزمون‌های شخصی‌ات را اینجا ببین.</p>
    <div class="sn-history-layout">
    <?php if (!$history) : ?><p class="sn-student-empty">هنوز آزمونی نساخته‌ای.</p><?php else : ?>
        <div class="sn-quiz-table"><table><thead><tr><th>آزمون</th><th>تاریخ ساخت</th><th>تعداد سؤال</th><th>مدت</th><th>وضعیت</th><th>نتیجه</th></tr></thead><tbody>
        <?php foreach ($history as $item) :
            $settings = json_decode($item->post_content, true)['settings'];
            $result = get_post_meta($item->ID, '_sn_quiz_result', true);
            $complete = is_array($result) && !$result['expired'];
            $status = $complete ? 'انجام‌شده' : (spinach_quiz_remaining($item, $settings['minutes']) ? 'در حال اجرا' : 'پایان مهلت');
            ?>
            <tr <?php if ($analysis_attempt && $item->ID === $analysis_attempt->ID) echo 'class="sn-result-selected"'; ?>><td><a href="<?php echo esc_url(add_query_arg('attempt', $item->ID, $builder_url)); ?>"><?php echo esc_html($item->post_title); ?></a></td>
            <td><time data-sn-quiz-date datetime="<?php echo esc_attr(get_post_time('c', true, $item)); ?>"><?php echo esc_html(get_the_date('Y/m/d', $item)); ?></time></td><td><?php echo esc_html(number_format_i18n($settings['count'])); ?></td>
            <td><?php echo esc_html(number_format_i18n($settings['minutes'])); ?> دقیقه</td><td><?php echo esc_html($status); ?></td>
            <td><?php if ($complete) : ?><a class="sn-quiz-score" href="<?php echo esc_url(add_query_arg('analysis', $item->ID, $builder_url) . '#sn-quiz-history'); ?>" aria-label="<?php echo esc_attr('تحلیل ' . $item->post_title); ?>"><?php echo esc_html(number_format_i18n(100 * $result['correct'] / $settings['count'], 1) . '٪'); ?></a><?php else : ?>—<?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
    <aside class="sn-analysis-card"><h3><?php spinach_system_admin_icon('list'); ?> تحلیل نتیجهٔ آزمون منتخب</h3>
        <?php if ($analysis) :
            $total = $analysis['correct'] + $analysis['wrong'] + $analysis['blank'];
            $percent = $total ? round(100 * $analysis['correct'] / $total, 1) : 0; ?>
            <strong><?php echo esc_html($analysis_attempt->post_title); ?></strong>
            <div class="sn-analysis-body">
                <div class="sn-analysis-ring" style="--sn-score:<?php echo esc_attr($percent); ?>%"><strong><?php echo esc_html(number_format_i18n($percent, 1)); ?>٪</strong></div>
                <dl><?php foreach (['correct' => 'پاسخ صحیح', 'wrong' => 'پاسخ غلط', 'blank' => 'بدون پاسخ'] as $key => $label) : ?>
                    <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html(number_format_i18n($analysis[$key])); ?></dd></div>
                <?php endforeach; ?></dl>
            </div>
        <?php else : ?><p class="sn-student-empty">پس از تکمیل آزمون، نتیجه اینجا نمایش داده می‌شود.</p><?php endif; ?>
    </aside>
    </div>
</section>

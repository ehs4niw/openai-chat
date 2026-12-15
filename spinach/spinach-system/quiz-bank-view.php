<?php
defined('ABSPATH') || exit;
$questions = spinach_quiz_questions();
$edit_id = absint($_GET['question'] ?? 0);
$editing = $edit_id ? get_post($edit_id) : null;
$question = $editing && $editing->post_type === 'spinach_question' && $editing->post_status === 'private'
    ? json_decode($editing->post_content, true) : [];
?>
<div class="sn-workflow">
    <section>
        <form class="sn-workspace-form" data-sn-workflow method="post" action="<?php echo esc_url($action); ?>">
            <?php wp_nonce_field('spinach_save_question'); ?>
            <input type="hidden" name="action" value="spinach_save_question">
            <input type="hidden" name="question_id" value="<?php echo esc_attr($question ? $edit_id : 0); ?>">
            <header class="sn-workflow-heading"><div><?php spinach_system_admin_icon('clipboard'); ?><h2><?php echo $question ? 'ویرایش سؤال' : 'افزودن سؤال'; ?></h2></div>
                <a class="sn-student-button" href="#sn-workflow-questions">سؤال‌های بانک</a>
            </header>
            <div class="sn-workflow-grid">
                <div class="sn-workflow-fields">
                    <fieldset><legend>متن و مشخصات سؤال</legend>
            <label>متن سؤال <textarea required maxlength="500" name="prompt"><?php echo esc_textarea($question['prompt'] ?? ''); ?></textarea></label>
            <div class="sn-quiz-grid">
                <label>پایهٔ تحصیلی <select name="grade"><?php foreach (['دهم', 'یازدهم', 'دوازدهم'] as $grade) : ?>
                    <option <?php selected($question['grade'] ?? '', $grade); ?>><?php echo esc_html($grade); ?></option>
                <?php endforeach; ?></select></label>
                <label>درس <input required name="lesson" maxlength="120" value="<?php echo esc_attr($question['lesson'] ?? ''); ?>"></label>
                <label>فصل یا مبحث <input required name="topic" maxlength="200" value="<?php echo esc_attr($question['topic'] ?? ''); ?>"></label>
                <label>دشواری <select name="difficulty"><option>متوسط</option><option <?php selected($question['difficulty'] ?? '', 'دشوار'); ?>>دشوار</option></select></label>
            </div></fieldset>
            <fieldset><legend>گزینه‌ها و پاسخ صحیح</legend><div class="sn-workflow-field-grid">
                <?php foreach (range(0, 3) as $index) : ?>
                    <label>گزینهٔ <?php echo esc_html(number_format_i18n($index + 1)); ?>
                        <input required name="option_<?php echo esc_attr($index); ?>" maxlength="240" value="<?php echo esc_attr($question['options'][$index] ?? ''); ?>">
                    </label>
                <?php endforeach; ?>
            </div>
            <label>گزینهٔ صحیح <select name="correct"><?php foreach (range(0, 3) as $index) : ?>
                <option value="<?php echo esc_attr($index); ?>" <?php selected($question['correct'] ?? '', $index); ?>><?php echo esc_html(number_format_i18n($index + 1)); ?></option>
            <?php endforeach; ?></select></label>
            </fieldset></div>
            <aside class="sn-workflow-preview sn-workflow-question">
                <h3>پیش‌نمایش سؤال</h3>
                <p data-sn-workflow-value="prompt" data-sn-placeholder="متن سؤال"></p>
                <ol><?php foreach (range(0, 3) as $index) : ?>
                    <li data-sn-answer="<?php echo esc_attr($index); ?>"><span data-sn-workflow-value="option_<?php echo esc_attr($index); ?>" data-sn-placeholder="متن گزینه"></span><small hidden>پاسخ صحیح</small></li>
                <?php endforeach; ?></ol>
            </aside></div>
            <div class="sn-workflow-footer">
            <button class="sn-workspace-primary">ذخیرهٔ سؤال</button>
            <?php if ($question) : ?><a href="<?php echo esc_url(spinach_system_panel_url('question-bank')); ?>">افزودن سؤال جدید</a><?php endif; ?>
            </div>
        </form>
    </section>
    <section id="sn-workflow-questions" class="sn-student-card"><h2>سؤال‌های بانک</h2>
        <?php if (!$questions) : ?><p class="sn-student-empty">بانک سؤال هنوز خالی است.</p><?php endif; ?>
        <?php foreach ($questions as $item) : $data = json_decode($item->post_content, true); ?>
            <p><a href="<?php echo esc_url(add_query_arg('question', $item->ID, spinach_system_panel_url('question-bank'))); ?>"><?php echo esc_html($item->post_title); ?></a>
            <small><?php echo esc_html(implode(' · ', [$data['grade'], $data['lesson'], $data['topic'], $data['difficulty']])); ?></small></p>
        <?php endforeach; ?>
    </section>
</div>

<?php
defined('ABSPATH') || exit;
$url = spinach_system_panel_url('assign');
$sections = [
    'assign' => ['اختصاص آزمون', 'clipboard'],
    'assigned' => ['آزمون‌های اختصاص داده‌شده', 'archive'],
    'permissions' => ['مدیریت مجوز آزمون', 'groups'],
    'settings' => ['تنظیمات آزمون‌ها', 'edit'],
];
$section = isset($_GET['section']) && is_string($_GET['section']) ? sanitize_key($_GET['section']) : '';
$section = isset($sections[$section]) ? $section : 'assign';
$defaults = spinach_assignment_defaults();
$students = get_users(['role' => 'spinach_student', 'orderby' => 'display_name']);
?>
<nav class="sn-design-tabs sn-assign-tabs" aria-label="مدیریت آزمون‌ها">
    <?php foreach ($sections as $key => [$label, $icon]) : ?>
        <a href="<?php echo esc_url(add_query_arg('section', $key, $url)); ?>" <?php if ($key === $section) echo 'aria-current="page"'; ?>><?php spinach_system_admin_icon($icon); ?> <?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($section === 'settings') : ?>
    <section class="sn-student-card"><h2>پیش‌فرض اختصاص آزمون</h2>
        <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>">
            <?php wp_nonce_field('spinach_assignment_defaults'); ?>
            <input type="hidden" name="action" value="spinach_assignment_defaults">
            <div class="sn-assign-toggles">
                <?php foreach (['active' => 'دسترسی فعال', 'answers' => 'پاسخ‌نامهٔ تشریحی', 'video' => 'پاسخ‌نامهٔ ویدیویی'] as $key => $label) : ?>
                    <label><input type="checkbox" name="<?php echo esc_attr($key); ?>" value="1" <?php checked($defaults[$key]); ?>> <?php echo esc_html($label); ?></label>
                <?php endforeach; ?>
            </div>
            <button class="sn-workspace-primary">ذخیرهٔ پیش‌فرض‌ها</button>
        </form>
        <div class="sn-workspace-nav">
        <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('simulators')); ?>">مدیریت آزمون‌ها و فایل‌ها</a>
        <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('question-bank')); ?>">مدیریت بانک سؤال</a>
    </div></section>
<?php elseif ($section !== 'assign') : ?>
    <section class="sn-student-card"><h2><?php echo esc_html($sections[$section][0]); ?></h2>
        <div class="sn-quiz-table"><table><thead><tr><th>آزمون</th><th>دانش‌آموز</th><th>زمان شروع</th><th>دسترسی</th></tr></thead><tbody>
        <?php $has_rows = false; foreach ($students as $student) : foreach (spinach_system_assigned_exams($student->ID) as [$exam, $start]) :
            $has_rows = true;
            $settings = spinach_assignment_settings($student->ID, $exam->ID); ?>
            <tr><td><?php echo esc_html($exam->post_title); ?></td><td><?php echo esc_html($student->display_name); ?></td><td><?php echo esc_html(wp_date('j F Y، H:i', $start)); ?></td>
            <td><?php if ($section === 'permissions') : ?>
                <form method="post" action="<?php echo esc_url($action); ?>">
                    <?php wp_nonce_field('spinach_access_' . $student->ID . '_' . $exam->ID); ?>
                    <input type="hidden" name="action" value="spinach_assignment_access">
                    <input type="hidden" name="student" value="<?php echo esc_attr($student->ID); ?>">
                    <input type="hidden" name="exam" value="<?php echo esc_attr($exam->ID); ?>">
                    <button class="sn-student-button" name="enabled" value="<?php echo $settings['active'] ? '0' : '1'; ?>"><?php echo $settings['active'] ? 'غیرفعال کردن' : 'فعال کردن'; ?></button>
                </form>
            <?php else : echo $settings['active'] ? 'فعال' : 'غیرفعال'; endif; ?></td></tr>
        <?php endforeach; endforeach; ?>
        <?php if (!$has_rows) : ?><tr><td colspan="4">هنوز آزمونی اختصاص داده نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
<?php else :
    $exams = get_posts(['post_type' => 'spinach_mock_exam', 'post_status' => 'private', 'posts_per_page' => -1]);
    $preselected = absint($_GET['exam'] ?? 0);
    if (isset($_GET['built']) && $preselected && get_post_meta($preselected, '_sn_built_exam', true)) : ?>
        <p class="sn-workspace-status" role="status">آزمون ساخته شد. دانش‌آموزان و زمان برگزاری را انتخاب کنید.</p>
    <?php endif;
    $modes = ['individual' => ['انتخاب فردی', 'groups'], 'group' => ['انتخاب گروهی', 'groups'], 'class' => ['انتخاب کلاس', 'book'], 'tag' => ['براساس برچسب', 'archive']];
    ?>
    <div class="sn-workspace-split sn-assignment-grid">
        <form class="sn-workspace-form sn-assignment-form" id="sn-assign-form" method="post" action="<?php echo esc_url($action); ?>">
            <?php wp_nonce_field('spinach_assign_exam'); ?><input type="hidden" name="action" value="spinach_assign_exam">
            <section class="sn-student-card"><h2><b>۱</b> انتخاب آزمون</h2>
                <?php if ($exams) : ?>
                    <div class="sn-assign-exams">
                        <?php foreach (array_slice($exams, 0, 3) as $exam) : ?>
                            <button type="button" class="sn-assign-choice" data-exam="<?php echo esc_attr($exam->ID); ?>" aria-pressed="false"><?php spinach_system_admin_icon('book'); ?><strong><?php echo esc_html($exam->post_title); ?></strong></button>
                        <?php endforeach; ?>
                        <button type="button" class="sn-assign-choice" data-exam-other><?php spinach_system_admin_icon('edit'); ?> انتخاب آزمون دیگر</button>
                    </div>
                <?php else : ?><p class="sn-student-empty">هنوز آزمون خصوصی ثبت نشده است. <a href="<?php echo esc_url(spinach_system_panel_url('admin-builder')); ?>">ساخت آزمون</a></p><?php endif; ?>
                <select name="exam_id" aria-label="آزمون" required><option value="">انتخاب آزمون خصوصی</option>
                    <?php foreach ($exams as $exam) : ?>
                        <option value="<?php echo esc_attr($exam->ID); ?>" <?php selected($preselected, $exam->ID); ?> data-count="<?php echo esc_attr(get_post_meta($exam->ID, 'sn_exam_count', true)); ?>" data-minutes="<?php echo esc_attr(get_post_meta($exam->ID, 'sn_exam_minutes', true)); ?>" data-type="<?php echo esc_attr(get_post_meta($exam->ID, 'sn_exam_type', true)); ?>"><?php echo esc_html($exam->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
            </section>
            <section class="sn-student-card"><h2><b>۲</b> انتخاب دانش‌آموزان</h2>
                <div class="sn-assign-modes" aria-label="روش انتخاب">
                    <?php foreach ($modes as $key => [$label, $icon]) : ?>
                        <button class="sn-assign-choice" type="button" data-mode="<?php echo esc_attr($key); ?>" aria-pressed="<?php echo $key === 'individual' ? 'true' : 'false'; ?>"><?php spinach_system_admin_icon($icon); ?> <?php echo esc_html($label); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="sn-assign-people">
                    <div>
                        <input type="search" aria-label="جست‌وجوی دانش‌آموز" data-student-search placeholder="جست‌وجو با نام یا نام کاربری…">
                        <div class="sn-assignment-students" data-student-list>
                            <?php foreach ($students as $student) : ?>
                                <label data-login="<?php echo esc_attr($student->user_login); ?>" <?php foreach (['group', 'class', 'tag'] as $field) : ?>data-<?php echo esc_attr($field); ?>="<?php echo esc_attr(get_user_meta($student->ID, 'spinach_exam_' . $field, true)); ?>" <?php endforeach; ?>><input type="checkbox" name="students[]" value="<?php echo esc_attr($student->ID); ?>"><span><?php echo esc_html($student->display_name); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <div data-bulk-list hidden></div>
                        <p data-no-students class="sn-student-empty" <?php if ($students) echo 'hidden'; ?>>دانش‌آموزی برای نمایش وجود ندارد.</p>
                    </div>
                    <div class="sn-assign-selected"><strong>دانش‌آموزان انتخاب‌شده <span data-selected-count>۰</span></strong><div data-selected-list></div></div>
                </div>
            </section>
            <section class="sn-student-card"><h2><b>۳</b> تنظیمات برگزاری</h2>
                <div class="sn-assign-schedule">
                    <label>تاریخ برگزاری <input type="date" name="start_date" required></label>
                    <label>ساعت شروع <input type="time" name="start_time" required></label>
                    <label>مدت آزمون (دقیقه) <input type="number" name="duration" min="1" max="1440"></label>
                    <label>مهلت شرکت تا <input type="datetime-local" name="deadline"></label>
                </div>
                <div class="sn-assign-toggles">
                    <label><input type="checkbox" name="active" value="1" <?php checked($defaults['active']); ?>> دسترسی فعال</label>
                    <label><input type="checkbox" name="answers" value="1" <?php checked($defaults['answers']); ?>> پاسخ‌نامهٔ تشریحی</label>
                    <label><input type="checkbox" name="video" value="1" <?php checked($defaults['video']); ?>> پاسخ‌نامهٔ ویدیویی</label>
                </div>
                <div class="sn-assign-actions"><button class="sn-workspace-primary">اختصاص آزمون به دانش‌آموزان</button><a class="sn-student-button" href="<?php echo esc_url($url); ?>">انصراف</a></div>
            </section>
        </form>
        <aside class="sn-student-card sn-assignment-summary"><h2><?php spinach_system_admin_icon('clipboard'); ?> خلاصهٔ تنظیمات آزمون</h2>
            <strong class="sn-assign-summary-title" data-assign-summary="title">آزمونی انتخاب نشده</strong>
            <dl>
                <?php foreach (['type' => 'نوع آزمون', 'count' => 'تعداد سؤال', 'students' => 'دانش‌آموزان', 'start' => 'زمان برگزاری', 'duration' => 'مدت آزمون', 'access' => 'وضعیت دسترسی', 'key' => 'نمایش پاسخ‌نامه'] as $field => $label) : ?>
                    <div><dt><?php echo esc_html($label); ?></dt><dd data-assign-summary="<?php echo esc_attr($field); ?>">—</dd></div>
                <?php endforeach; ?>
            </dl>
        </aside>
    </div>
<?php endif; ?>

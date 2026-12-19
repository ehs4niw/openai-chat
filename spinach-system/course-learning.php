<?php
defined('ABSPATH') || exit;
$course_id = absint($_GET['course'] ?? 0);
$course = spinach_catalog_student_course($course_id, $user);
if (!$course) : ?>
    <p class="sn-student-empty">این دوره برای حساب شما در دسترس نیست.</p>
<?php return; endif;
$all_lessons = spinach_catalog_lessons($course);
$lessons = array_filter($all_lessons, static function ($lesson) use ($course_id, $user) {
    return sn_lesson_is_available($lesson, $course_id, $user->ID);
});
$chapters = [];
$complete = 0;
foreach ($lessons as $key => $lesson) {
    $chapters[$lesson['chapter'] ?: 'جلسات دوره'][$key] = $lesson;
    $complete += (bool) get_user_meta($user->ID, 'spinach_lesson_done_' . $course_id . '_' . $key, true);
}
$selected = isset($_GET['lesson']) && is_string($_GET['lesson']) ? sanitize_key($_GET['lesson']) : '';
if (isset($all_lessons[$selected]) && !isset($lessons[$selected])) : ?>
    <section class="sn-student-card"><h2>این جلسه هنوز در دسترس نیست</h2>
        <a class="sn-student-button" href="<?php echo esc_url(add_query_arg('course', $course_id, spinach_system_panel_url('learning'))); ?>">بازگشت به جلسات فعال</a>
    </section>
<?php return; endif;
if (!isset($lessons[$selected])) {
    $last = get_user_meta($user->ID, 'spinach_course_last_' . $course_id, true);
    $selected = isset($lessons[$last]) ? $last : array_key_first($lessons);
}
$link = add_query_arg('course', $course_id, spinach_system_panel_url('learning'));
$fa=static function($v){return strtr((string)$v,['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);};
$course_hero=absint($course->get_meta('_sn_course_hero'));
$priority_study = ($GLOBALS['sn_priority_view'] ?? '') === 'learning';
$lesson_posters = (array)$course->get_meta('_sn_ui_posters');
$assigned=spinach_system_assigned_exams($user->ID);
$upcoming=array_values(array_filter($assigned,static function($entry)use($user){return $entry[1]>time() && !empty(spinach_assignment_settings($user->ID,$entry[0]->ID)['active']);}));
?>
<div class="sn-learning-layout sn-learning-design-five"><div class="sn-workspace-split sn-course-overview">
    <section class="sn-student-card sn-course-heading">
        <?php echo wp_kses_post($course_hero ? wp_get_attachment_image($course_hero,'medium',false,['alt'=>'']) : $course->get_image('medium')); ?>
        <div><h2><?php echo esc_html($course->get_name()); ?></h2>
            <p><?php echo esc_html(wp_strip_all_tags($course->get_short_description())); ?></p>
            <?php if ($course->get_meta('_sn_catalog_teacher')) : ?><p><?php if ($priority_study && $photo=absint($course->get_meta('_sn_ui_teacher_image'))) echo wp_get_attachment_image($photo,'thumbnail'); ?> مدرس <?php echo esc_html($course->get_meta('_sn_catalog_teacher')); ?></p><?php endif; ?>
            </div><div class="sn-learning-badges"><span><?php spinach_system_admin_icon('play'); ?><?php echo esc_html($fa(number_format_i18n(count($lessons)))); ?> جلسه آموزشی</span><span><?php spinach_system_admin_icon('media-document'); ?><?php echo esc_html($fa(array_sum(array_map(static function($l){return (int)!empty($l['resource'])+count(spinach_catalog_lines($l['resources']??''));},$lessons)))); ?> جزوه PDF</span><?php $exam_total=0; foreach($lessons as $l) foreach(['practice','exam','stage_exam'] as $f) $exam_total+=(int)!empty($l[$f]); if($exam_total): ?><span><?php spinach_system_admin_icon('clipboard'); ?><?php echo esc_html($fa(number_format_i18n($exam_total))); ?> تمرین و آزمون</span><?php endif; ?></div>
    </section>
    <section class="sn-student-card sn-learning-progress" aria-label="پیشرفت دوره"><h2>پیشرفت دوره</h2><div class="sn-progress-row">
        <strong class="sn-learning-percent" style="--sn-progress:<?php echo esc_attr($lessons?round(100*$complete/count($lessons)):0); ?>%"><?php echo esc_html($fa(number_format_i18n($lessons ? round(100 * $complete / count($lessons)) : 0))); ?>٪</strong>
        <div><progress max="<?php echo esc_attr(max(1, count($lessons))); ?>" value="<?php echo esc_attr($complete); ?>"></progress>
        <p><?php echo esc_html($fa($complete)); ?> از <?php echo esc_html($fa(count($lessons))); ?> جلسه تکمیل شده</p>
        <?php if($priority_study): ?><p>تمرین و آزمون <?php echo esc_html($fa($exam_total)); ?></p><?php endif; ?></div></div>
    </section>
</div>
<?php if ($course->get_meta('_sn_catalog_kind') === 'package') :
    $members = sn_package_entitlements('course', $user->ID, (int) $course_id);
    $is_free_package = $course->get_price() !== '' && (float) $course->get_price() === 0.0
        && has_term(['spinach-free-courses', 'دوره رایگان'], 'product_cat', $course_id);
    if ($is_free_package) $members = array_unique(array_merge($members, sn_package_course_ids($course)));
    $members = array_filter($members, static function ($member) { return get_post_status($member) === 'publish'; });
    if ($members) : ?>
        <section class="sn-student-card"><h2>دوره‌های داخل پکیج</h2><div class="sn-workspace-nav">
            <?php foreach ($members as $member) : ?>
                <a class="sn-student-button" href="<?php echo esc_url(add_query_arg('course', $member, spinach_system_panel_url('learning'))); ?>"><?php echo esc_html(get_the_title($member)); ?></a>
            <?php endforeach; ?>
        </div></section>
    <?php endif; ?>
<?php endif; ?>
<?php if ($selected === null || $selected === '') : ?><p class="sn-student-empty">هنوز جلسه‌ای برای مطالعه در دسترس نیست.</p></div><?php return; endif;
$current = $lessons[$selected];
if(get_user_meta($user->ID,'spinach_course_last_'.$course_id,true)!==$selected) update_user_meta($user->ID,'spinach_course_last_'.$course_id,$selected);
if((int)get_user_meta($user->ID,'spinach_last_course',true)!==$course_id) update_user_meta($user->ID,'spinach_last_course',$course_id);
$tasks = spinach_catalog_lines($current['checklist'] ?? '');
$checked_tasks = (array) get_user_meta($user->ID, 'spinach_lesson_tasks_' . $course_id . '_' . $selected, true);
$related_exam_ids = array_map(static function ($entry) { return $entry[0]->ID; }, $assigned);

?>
<nav class="sn-workspace-nav" aria-label="محتوای دوره">
    <a class="sn-student-button" href="#sn-course-video"><?php spinach_system_admin_icon('book'); ?>درس‌ها و محتوا</a>
    <a class="sn-student-button" href="#sn-course-resources"><?php spinach_system_admin_icon('book-alt'); ?><?php echo $priority_study?'کتاب‌خوان و جزوه':'درسنامه و جزوه'; ?></a>
    <a class="sn-student-button" href="#sn-course-check"><?php spinach_system_admin_icon('clipboard'); ?>چک‌لیست</a><a class="sn-student-button" href="#sn-course-exams"><?php spinach_system_admin_icon('target'); ?>تمرین و آزمون</a><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('reports')); ?>"><?php spinach_system_admin_icon('chart'); ?>تحلیل عملکرد</a>
</nav>
<div class="sn-course-lesson-grid">
    <section class="sn-student-card sn-learning-chapters">
        <h2>فهرست فصل‌ها</h2>
        <?php foreach ($chapters as $chapter => $items) : ?>
            <details class="sn-workspace-record" <?php if (isset($items[$selected])) echo 'open'; ?>>
                <summary><?php $chapter_done=true; foreach($items as $k=>$l) if(!get_user_meta($user->ID,'spinach_lesson_done_'.$course_id.'_'.$k,true)){$chapter_done=false;break;} ?><span><?php echo esc_html($chapter); ?></span><?php if($chapter_done): ?><span class="sn-chapter-status" aria-label="تکمیل شده">✓</span><?php endif; ?></summary>
                <?php foreach ($items as $key => $lesson) : ?>
                    <a class="sn-course-lesson-link" <?php if ((string)$key === (string)$selected) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg('lesson', $key, $link)); ?>"><?php if($priority_study) echo sn_course_icon((string)$key===(string)$selected?'circle-play':'monitor-play',15); echo esc_html($lesson['title']); ?>
                    <?php if (get_user_meta($user->ID, 'spinach_lesson_done_' . $course_id . '_' . $key, true)) : ?><small class="sn-learning-done">✓ تکمیل شده</small><?php endif; ?></a>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
    </section>
    <section class="sn-student-card sn-learning-video" id="sn-course-video"><h2 <?php if ($priority_study && !empty($lesson_posters[$selected])) echo 'class="sn-visually-hidden"'; ?>><?php if($priority_study)echo 'جلسه '.$fa(1+(int)array_search((string)$selected,array_map('strval',array_keys($chapters[$current['chapter']?:'جلسات دوره'])),true)).'، '; echo esc_html($current['title']); ?></h2>
        <?php if ($current['video']) :
            $path = wp_parse_url($current['video'], PHP_URL_PATH);
            if (preg_match('/\.(mp4|webm|ogv)$/i', $path ?: '')) : ?>
                <video controls preload="metadata" poster="<?php echo esc_url(wp_get_attachment_image_url(absint($lesson_posters[$selected] ?? $course->get_image_id()), 'large') ?: ''); ?>" data-sn-resume="<?php echo esc_attr($user->ID . '-' . $course_id . '-' . $selected); ?>" src="<?php echo esc_url($current['video']); ?>"></video>
            <?php else : spinach_course_video($current['video'], $course->get_image_id(), 'sn-lesson-embed'); endif; ?>
        <?php else : ?><p class="sn-student-empty">برای این جلسه ویدیو ثبت نشده است.</p><?php endif; ?>
    </section>
</div>
<?php if (!empty($current['video']) && preg_match('/\.(mp4|webm|ogv)$/i',wp_parse_url($current['video'],PHP_URL_PATH) ?: '') && !empty($current['markers'])) : ?>
                <div class="sn-learning-markers sn-workspace-nav"><strong><?php spinach_system_admin_icon('film'); ?> بخش‌های ویدیو</strong>
                    <?php foreach (spinach_catalog_lines($current['markers'] ?? '') as $line) :
                        $parts = array_map('trim', explode('|', $line, 2));
                        if (count($parts) !== 2 || !ctype_digit($parts[0])) continue; ?>
                        <button class="sn-student-button" type="button" data-sn-video-time="<?php echo esc_attr($parts[0]); ?>"><?php echo esc_html($fa(gmdate((int) $parts[0] >= 3600 ? 'H:i:s' : 'i:s', (int) $parts[0])) . ' · ' . $parts[1]); ?></button>
                    <?php endforeach; ?>
                </div>
<?php endif; ?>
<section class="sn-student-card sn-course-section" id="sn-course-resources"><h2><?php spinach_system_admin_icon('book'); ?> منابع این بخش</h2><div class="sn-learning-resource-grid"><div class="sn-learning-reader"><h3><?php spinach_system_admin_icon('book-alt'); ?> درسنامه اسپیناچ</h3><?php $pages=array_values(array_filter(array_map(static function($v){return esc_url_raw($v,['http','https']);},spinach_catalog_lines($current['reader_pages']??'')))); if($pages): ?><div class="sn-lesson-spread" data-sn-lesson-spread data-sn-reader-key="<?php echo esc_attr($user->ID.'-'.$course_id.'-'.$selected); ?>"><div class="sn-lesson-pages"><?php foreach($pages as $i=>$url): ?><img src="<?php echo esc_url($url); ?>" loading="lazy" alt="صفحه <?php echo $i+1; ?>" <?php if($i>1)echo 'hidden'; ?>><?php endforeach; ?></div><div class="sn-lesson-spread-controls"><button type="button" data-reader-prev aria-label="صفحات قبلی"><?php echo sn_course_icon('chevron-right',15); ?> قبلی</button><span data-reader-count aria-live="polite"></span><button type="button" data-reader-next aria-label="صفحات بعدی">بعدی <?php echo sn_course_icon('chevron-left',15); ?></button><div class="sn-reader-tools"><button type="button" data-reader-larger aria-label="بزرگ‌نمایی">＋</button><button type="button" data-reader-smaller aria-label="کوچک‌نمایی">−</button><button type="button" data-reader-bookmark aria-label="ذخیره موقعیت مطالعه در این مرورگر" aria-pressed="false"><?php spinach_system_admin_icon('bookmark'); ?></button><button type="button" data-reader-full aria-label="تمام صفحه"><?php spinach_system_admin_icon('maximize'); ?></button></div></div></div><?php elseif(!empty($current['resource'])): ?><p>نسخه درسنامه در فایل ثبت‌شده قرار دارد.</p><a class="sn-student-button" href="<?php echo esc_url(sn242_course_resource_link($course_id,$selected,0,$current['resource'])); ?>" target="_blank" rel="noopener">مطالعه فایل</a><?php else: ?><p>هنوز درسنامه‌ای ثبت نشده است.</p><?php endif; ?></div><div class="sn-learning-resource-list"><h3><?php spinach_system_admin_icon('archive'); ?> جزوه‌های این بخش <?php $resource_total=(int)!empty($current['resource'])+count(spinach_catalog_lines($current['resources']??'')); if($resource_total) echo '('.esc_html($fa($resource_total)).')'; ?></h3>
    <?php if ($current['resource']) : ?><a class="sn-student-button sn-lesson-resource" href="<?php echo esc_url(sn242_course_resource_link($course_id,$selected,0,$current['resource'])); ?>"><?php spinach_system_admin_icon('media-document'); ?><span>درسنامه یا جزوه</span><small>مطالعه</small></a><?php endif; ?>
    <?php echo wp_kses_post(wpautop(esc_html($current['notes']))); ?>
    <?php foreach (spinach_catalog_lines($current['resources'] ?? '') as $index=>$resource) :
        $url = esc_url(sn242_course_resource_link($course_id,$selected,$index+1,$resource));
        if (!$url) continue; ?>
        <a class="sn-student-button sn-lesson-resource" href="<?php echo $url; ?>"><?php spinach_system_admin_icon('media-document'); ?><span><?php echo esc_html('جزوهٔ ' . $fa($index+1)); ?></span><small>مطالعه</small></a>
    <?php endforeach; ?>
    </div></div></section><section class="sn-student-card sn-course-section" id="sn-course-check"><h2><?php spinach_system_admin_icon('clipboard'); ?> چک‌لیست این بخش از درس</h2>
    <?php if (get_user_meta($user->ID, 'spinach_lesson_done_' . $course_id . '_' . $selected, true)) : ?><p>این جلسه تکمیل شده است.</p><?php endif; ?>
    <form action="<?php echo esc_url($action); ?>" method="post">
        <?php wp_nonce_field('spinach_finish_lesson_' . $course_id); ?>
        <input type="hidden" name="action" value="spinach_finish_lesson">
        <input type="hidden" name="course" value="<?php echo esc_attr($course_id); ?>">
        <input type="hidden" name="lesson" value="<?php echo esc_attr($selected); ?>">
        <?php if ($tasks) : ?>
            <div class="sn-check-progress"><progress max="<?php echo esc_attr(max(1,count($tasks))); ?>" value="<?php echo esc_attr(count(array_intersect(array_keys($tasks),$checked_tasks))); ?>"></progress><span data-sn-check-count><?php echo esc_html($fa(count(array_intersect(array_keys($tasks),$checked_tasks)))); ?> از <?php echo esc_html($fa(count($tasks))); ?> کار انجام شده</span></div><fieldset class="sn-lesson-checklist" style="--rows:<?php echo (int)ceil(count($tasks)/2); ?>"><legend>چک‌لیست جلسه</legend>
                <?php foreach ($tasks as $index=>$task) : ?><label><input type="checkbox" name="lesson_task[]" value="<?php echo esc_attr($index); ?>" <?php checked(in_array($index, $checked_tasks, true)); ?>> <?php echo esc_html($task); ?></label><?php endforeach; ?>
            </fieldset>
            <button name="save_checklist" value="1" class="sn-student-button">ذخیرهٔ چک‌لیست</button>
        <?php endif; ?>
        <?php if (!get_user_meta($user->ID, 'spinach_lesson_done_' . $course_id . '_' . $selected, true)) : ?><button class="sn-workspace-primary">علامت‌گذاری جلسه به‌عنوان تکمیل‌شده</button><?php endif; ?>
    </form>
</section><section class="sn-learning-exams" id="sn-course-exams"><h2 class="sn-visually-hidden">تمرین و آزمون مبحثی</h2><?php foreach (['practice'=>'تمرین همین مبحث','exam'=>'آزمون مبحثی','stage_exam'=>'آزمون مرحله‌ای'] as $field=>$label) : $exam_id=(int)($current[$field]??0); ?>
<section class="sn-student-card sn-learning-exam sn-learning-exam-<?php echo esc_attr($field); ?>"><h2><?php spinach_system_admin_icon($field==='stage_exam'?'awards':'target'); ?> <?php echo esc_html($label); ?></h2><?php if (in_array($exam_id,$related_exam_ids,true) && !empty(spinach_assignment_settings($user->ID,$exam_id)['active'])) : ?><p><?php echo esc_html(get_post_field('post_title',$exam_id,'raw')); ?>
<?php if($priority_study && $limit=absint(get_post_meta($exam_id,'sn_exam_minutes',true))): ?>
<small> (<?php echo $fa(absint(get_post_meta($exam_id,'sn_exam_count',true))); ?> سؤال، <?php echo $fa($limit); ?> دقیقه)</small>
<?php endif; ?></p><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('exams').'#sn-assigned-'.$exam_id); ?>">شروع <?php echo $field==='practice'?'تمرین':'آزمون'; ?> ←</a><?php else : ?><p>هنوز برای این جلسه موردی در دسترس نیست.</p><?php endif; ?></section><?php endforeach; ?><section class="sn-student-card"><h2><?php spinach_system_admin_icon('chart'); ?> تحلیل عملکرد</h2><?php if($priority_study): ?><p>بررسی نتایج آزمون‌ها، نقاط قوت و ضعف و پیشنهاد مطالعه</p><?php endif; ?><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('reports')); ?>">مشاهده تحلیل</a></section></section><div class="sn-learning-footer"><section class="sn-student-card sn-learning-related"><h2><?php spinach_system_admin_icon('book'); ?> درس‌های مرتبط</h2><?php foreach(array_slice(array_diff_key($lessons,[$selected=>true]),$priority_study ? min(max(0,count($lessons)-3),(int)array_search((string)$selected,array_map('strval',array_keys($lessons)),true)) : 0,$priority_study?2:3,true) as $key=>$item): ?><a class="sn-course-lesson-link" href="<?php echo esc_url(add_query_arg('lesson',$key,$link)); ?>"><?php echo esc_html($item['title']); ?></a><?php endforeach; ?></section><section class="sn-student-card sn-learning-resume"><h2><?php spinach_system_admin_icon('play'); ?> ادامه از آخرین موقعیت</h2><p><?php echo esc_html($current['title']); ?></p><?php if($priority_study): ?><progress data-resume-progress value="0" max="1"></progress><?php endif; ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('lesson',$selected,$link).'#sn-course-video'); ?>">ادامه مطالعه</a></section><section class="sn-student-card sn-learning-next"><h2><?php spinach_system_admin_icon('calendar-alt'); ?> آزمون بعدی</h2><?php if($upcoming): ?><p><?php echo esc_html($upcoming[0][0]->post_title); ?></p><p><?php echo esc_html($fa(wp_date('Y/m/d، H:i',$upcoming[0][1]))); ?></p><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('exams').'#sn-assigned-'.$upcoming[0][0]->ID); ?>">مشاهده و شرکت</a><?php else: ?><p>آزمون زمان‌بندی‌شده‌ای برای نمایش وجود ندارد.</p><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('exams')); ?>">مشاهده آزمون‌ها</a><?php endif; ?></section></div>
</div>

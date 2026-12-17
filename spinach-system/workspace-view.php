<?php
defined('ABSPATH') || exit;
[$view_icon, $view_title] = spinach_system_workspace_tabs()[$tab];
$action = admin_url('admin-post.php');
$subtitles = [
    'learning' => 'درس‌ها، ویدیوها، منابع و چک‌لیست یادگیری',
    'reports' => 'کارنامه، عملکرد دروس و روند پیشرفت',
    'advice' => 'انتخاب مشاور و ثبت درخواست جلسه',
    'mock-archive' => 'آزمون‌های سال‌های گذشته، دفترچهٔ سؤال و پاسخ‌نامه',
    'assign' => 'مدیریت و تخصیص آزمون‌های آنلاین به دانش‌آموزان، کلاس‌ها و گروه‌های آموزشی',
    'admin-builder' => 'با انتخاب پایه، درس، فصل و مبحث، آزمون بساز و آن را به دانش‌آموزان اختصاص بده.',
    'builder' => 'پایه، مبحث، تعداد سؤال و زمان آزمون شخصی را تنظیم کن.',
    'plan' => 'برنامهٔ هفتگی، ثبت مطالعه و تاریخچه',
    'study' => 'زمان مطالعهٔ امروز و سابقهٔ هفت روز گذشته',
    'live' => 'برنامهٔ کلاس‌های زنده و آرشیو جلسات',
];
if ($tab === 'exams' && ($_GET['sn_center'] ?? '') === '1' && spinach_system_panel()==='student' && function_exists('sn_url')) {
    require __DIR__.'/exam-center-view.php';
    return;
}
?>
<?php $planner = spinach_system_panel() === 'student' && in_array($tab, ['plan', 'study'], true); ?>
<?php if (!(spinach_system_panel()==='admin' && $tab==='advice') && !$planner && !($tab === 'learning' && isset($_GET['course'])) && !($tab==='library'&&spinach_system_panel()==='student') && !in_array($tab,['library-featured','notebook','manage-handouts','manage-textbooks','manage-classes','class-new','class-teachers','class-members','class-attendance','educational-content','add-resource','shop-facets','live'],true) && !(spinach_system_panel() === 'admin' && (in_array($tab, ['manage-courses', 'manage-books'], true) || ($tab==='manage-products' && ((isset($_GET['edit']) && is_string($_GET['edit']) && get_post_meta(absint($_GET['edit']),'_sn_catalog_kind',true)==='pdf') || (($_GET['new']??'')==='1' && in_array($_GET['sn_kind']??'',['pdf','handout','free-book'],true))))) && (isset($_GET['edit']) || ($_GET['new'] ?? '') === '1'))) : ?>
<header class="sn-workspace-banner sn-workspace-<?php echo esc_attr($tab); ?>">
    <div><h1><?php spinach_system_admin_icon($view_icon); ?> <?php echo esc_html($tab === 'assign' ? 'اختصاص آزمون به دانش‌آموزان' : ($tab === 'advice' && spinach_system_panel() === 'admin' ? 'مدیریت رزروهای مشاوره' : $view_title)); ?></h1>
    <?php if (isset($subtitles[$tab]) && !($tab === 'advice' && spinach_system_panel() === 'admin')) : ?><p><?php echo esc_html($subtitles[$tab]); ?></p><?php endif; ?></div>

</header>
<?php endif; ?>
<?php if (($_GET['saved'] ?? '') === '1') : ?><p class="sn-workspace-status" role="status">تغییرات ذخیره شد.</p><?php endif; ?>

<?php if (!$planner && in_array($tab, ['plan', 'study', 'notebook'], true)) : ?>
<?php if ($tab === 'notebook'): ?><h1 class="sn-notebook-title"><?php spinach_system_admin_icon('media-document'); ?> دفترچهٔ شخصی من</h1><?php endif; ?>
<nav class="sn-workspace-nav" aria-label="برنامه و مطالعه">
    <?php foreach (['plan', 'study', 'notebook'] as $target) : ?>
        <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url($target)); ?>" <?php if ($target === $tab) echo 'aria-current="page"'; ?>><?php echo esc_html($tab_info[$target][1]); ?></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if ($tab === 'question-bank') : require __DIR__ . '/quiz-bank-view.php'; ?>
<?php elseif ($tab === 'admin-builder') : require __DIR__ . '/personal-quiz-view.php'; ?>
<?php elseif (isset(spinach_system_admin_tabs()[$tab])) : require __DIR__ . '/admin-workspace-view.php'; ?>
<?php elseif ($tab === 'library' && spinach_system_panel()==='student') : require __DIR__.'/my-library.php'; ?>
<?php elseif ($tab === 'learning' && isset($_GET['course'])) : require __DIR__ . '/course-learning.php'; ?>
<?php elseif ($tab === 'courses' || $tab === 'learning') : ?>
    <div class="sn-workspace-split">
        <section class="sn-student-card">
            <h2><?php spinach_system_admin_icon('archive'); ?> دوره‌های فعال من</h2>
            <?php if (!$courses) : ?><p class="sn-student-empty">هنوز دوره‌ای برای این حساب پیدا نشد.</p><?php endif; ?>
            <div class="sn-student-course-list">
                <?php foreach ($courses as $course) : ?><a href="<?php echo esc_url(add_query_arg('course', $course->get_id(), spinach_system_panel_url('learning'))); ?>"><?php echo wp_kses_post($course->get_image('woocommerce_thumbnail')); ?><strong><?php echo esc_html($course->get_name()); ?></strong></a><?php endforeach; ?>
            </div>
        </section>
        <section class="sn-student-card"><h2>پیشرفت دوره</h2><p class="sn-student-empty">هنوز سابقهٔ مشاهدهٔ درس یا نتیجهٔ تمرین ثبت نشده است.</p></section>
    </div>
    <?php if ($tab === 'learning') : ?>
        <nav class="sn-workspace-nav sn-learning-tabs" aria-label="بخش‌های درس">
            <?php foreach (['lesson-player'=>'درس‌ها و محتوا','lesson-resources'=>'منابع و جزوات','lesson-checklist'=>'چک‌لیست یادگیری'] as $target => $label) : ?>
                <a class="sn-student-button" href="#<?php echo esc_attr($target); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
            <?php if (spinach_system_workspace_user('exams')) : ?><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('exams')); ?>">آزمون‌ها</a><?php endif; ?>
        </nav>
        <div class="sn-learning-view" id="lesson-player">
            <section class="sn-student-card sn-learning-chapters">
                <h2><?php spinach_system_admin_icon('list'); ?> فهرست فصل‌ها</h2>
                <p class="sn-student-empty">هنوز جلسه‌ای برای این دوره در پنل منتشر نشده است.</p>
            </section>
            <section class="sn-student-card sn-learning-player">
                <h2><?php spinach_system_admin_icon('play'); ?> ویدیوی جلسه</h2>
                <div class="sn-learning-screen"><?php spinach_system_admin_icon('play'); ?><span>ویدیویی برای پخش موجود نیست.</span></div>
            </section>
        </div>
        <section class="sn-student-card sn-learning-resources" id="lesson-resources">
            <h2><?php spinach_system_admin_icon('book'); ?> منابع این بخش</h2>
            <div class="sn-workspace-split sn-refined-split">
                <div class="sn-learning-book"><h3>درسنامه و کتاب‌خوان</h3><p class="sn-student-empty">هنوز درسنامه‌ای به این جلسه اضافه نشده است.</p><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('library')); ?>">باز کردن کتابخانه</a></div>
                <div><h3>جزوه‌های این بخش</h3><p class="sn-student-empty">جزوه‌ای برای نمایش وجود ندارد.</p></div>
            </div>
        </section>
        <section class="sn-student-card sn-learning-checklist" id="lesson-checklist"><h2><?php spinach_system_admin_icon('clipboard'); ?> چک‌لیست این بخش</h2>
            <p class="sn-student-empty">فعالیت‌های جلسه پس از انتشار در اینجا دیده می‌شوند.</p>
            <?php if (spinach_system_workspace_user('builder')) : ?><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('builder')); ?>">رفتن به آزمون‌ساز</a><?php endif; ?>
        </section>
    <?php endif; ?>

<?php elseif ($tab === 'exams' && isset($_GET['attempt'])) : require __DIR__ . '/personal-quiz-view.php'; ?>
<?php elseif ($tab === 'exams' || $tab === 'reports') : ?>
    <div class="sn-workspace-nav">
        <?php if ($tab==='exams' && function_exists('sn_url')): ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('sn_center','1',spinach_system_panel_url('exams'))); ?>">مرکز آزمون</a><?php endif; ?>
        <?php foreach (['exams', 'mock-archive', 'builder', 'reports'] as $target) : ?><a class="sn-student-button" href="<?php echo esc_url($target === 'mock-archive' && function_exists('sn_url') ? sn_url('mock-exams') : spinach_system_panel_url($target)); ?>"><?php echo esc_html($tab_info[$target][1]); ?></a><?php endforeach; ?>
    </div>
    <?php if ($tab === 'exams') : ?>
        <?php $assigned = spinach_system_assigned_exams($user->ID); ?>
        <div class="sn-exam-hub">
            <div class="sn-exam-content">
                <section class="sn-student-card"><h2><?php spinach_system_admin_icon('clipboard'); ?> آزمون‌های اختصاص‌یافته</h2>
                    <?php if (!$assigned) : ?><p class="sn-student-empty">هنوز آزمونی به این حساب اختصاص داده نشده است.</p><?php endif; ?>
                    <?php foreach ($assigned as [$exam, $start]) :
                        $rules = spinach_assignment_settings($user->ID, $exam->ID);
                        $end = $rules['deadline'] ?: ($rules['duration'] ? $start + $rules['duration'] * MINUTE_IN_SECONDS : 0);
                        $closed = $end && time() >= $end;
                        ?>
                        <details class="sn-workspace-record" id="sn-assigned-<?php echo esc_attr($exam->ID); ?>"><summary><?php echo esc_html($exam->post_title . ' · ' . wp_date('j F، H:i', $start)); ?></summary>
                            <?php $built = get_post_meta($exam->ID, '_sn_built_exam', true); ?>
                            <?php if (!$rules['active']) : ?><p>دسترسی آزمون غیرفعال است.</p>
                            <?php elseif (time() < $start) : ?><p>آزمون از زمان تعیین‌شده در دسترس خواهد بود.</p>
                            <?php elseif ($built) :
                                $previous = spinach_built_exam_attempt($user->ID, $exam->ID);
                                if ($previous) : ?>
                                    <a class="sn-student-button" href="<?php echo esc_url(add_query_arg('attempt', $previous->ID, spinach_system_panel_url('exams'))); ?>">ادامه یا مشاهدهٔ نتیجه</a>
                                <?php elseif (time() < spinach_built_exam_window($user->ID, $exam->ID, $built['settings']['minutes'])) : ?>
                                    <form method="post" action="<?php echo esc_url($action); ?>">
                                        <?php wp_nonce_field('spinach_start_exam_' . $exam->ID); ?>
                                        <input type="hidden" name="action" value="spinach_start_assigned_exam">
                                        <input type="hidden" name="exam" value="<?php echo esc_attr($exam->ID); ?>">
                                        <button class="sn-workspace-primary">شروع آزمون</button>
                                    </form>
                                <?php else : ?><p>مهلت شرکت پایان یافته است.</p><?php endif; ?>
                            <?php else :
                                if ($closed) : ?><p>مهلت شرکت پایان یافته است.</p><?php else :
                                    if ($rules['duration']) : ?><p>مدت آزمون <?php echo esc_html(number_format_i18n($rules['duration'])); ?> دقیقه</p><?php endif;
                                    echo wp_kses_post(wpautop($exam->post_content));
                                endif;
                                $row = $exam;
                                $resource_kinds = $closed || !$end
                                    ? array_filter([$closed ? '' : 'questions', $rules['answers'] ? 'answers' : '', $rules['video'] ? 'video' : ''])
                                    : ['questions'];
                                require __DIR__ . '/simulator-links.php';
                                unset($resource_kinds);
                            endif; ?>
                        </details>
                    <?php endforeach; ?>
                </section>
                <section class="sn-student-card"><h2>آزمون‌های قبلی من</h2><div class="sn-refined-table"><table><thead><tr><th>عنوان آزمون</th><th>زمان برگزاری</th><th>درصد</th><th>وضعیت</th></tr></thead><tbody><tr><td colspan="4">هنوز نتیجه‌ای برای نمایش ثبت نشده است.</td></tr></tbody></table></div></section>
            </div>
            <aside class="sn-exam-rail">
                <section class="sn-student-card"><h2>آمار آزمون‌های من</h2><div class="sn-exam-metrics">
                    <div>اختصاص‌یافته <strong><?php echo esc_html(number_format_i18n(count($assigned))); ?></strong></div>
                    <div>میانگین درصد <strong>—</strong></div><div>بهترین رتبه <strong>—</strong></div><div>کارنامهٔ منتشرشده <strong>—</strong></div>
                </div></section>
                <section class="sn-student-card"><h2>روند عملکرد آزمون‌ها</h2><div class="sn-workspace-chart-empty">نتیجه‌ای برای رسم نمودار ثبت نشده است.</div></section>
                <section class="sn-student-card"><h2>آزمون بعدی من</h2>
                    <?php $upcoming = array_values(array_filter($assigned, static function ($entry) { return $entry[1] > time(); })); ?>
                    <p class="sn-student-empty"><?php echo esc_html($upcoming ? $upcoming[0][0]->post_title . ' · ' . wp_date('j F، H:i', $upcoming[0][1]) : 'آزمون پیش‌رویی ثبت نشده است.'); ?></p>
                </section>
            </aside>
        </div>
    <?php else : ?>
        <?php require __DIR__ . '/exam-report-view.php'; ?>
    <?php endif; ?>

<?php elseif ($tab === 'mock-archive') : ?>
    <?php require __DIR__ . '/public-exam-archive.php'; ?>

<?php elseif ($tab === 'assign') : require __DIR__ . '/assignment-view.php'; ?>

<?php elseif ($planner) : require __DIR__ . '/planner-view.php'; ?>
<?php elseif ($tab === 'plan' || $tab === 'study') : ?>
    <div class="sn-workspace-split">
        <section class="sn-student-card sn-refined-week"><h2>برنامهٔ هفتگی شخصی</h2>
            <div class="sn-workspace-week">
                <?php foreach ($days as $date => $minutes) :
                    $tasks = get_user_meta($user->ID, 'spinach_plan_' . $date, true);
                    ?>
                    <div <?php if ($date === wp_date('Y-m-d')) echo 'class="sn-workspace-today"'; ?>><strong><?php echo esc_html(wp_date('l', strtotime($date . 'T12:00:00Z'))); ?></strong>
                        <small><?php echo esc_html(number_format_i18n($minutes)); ?> دقیقه</small>
                        <?php foreach ((array) ($tasks ?: []) as $task) : ?><span><?php echo esc_html(($task['done'] ? '✓ ' : '') . $task['text']); ?></span><?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url() . '#sn-student-plan'); ?>">ویرایش برنامهٔ امروز</a>
        </section>
        <section class="sn-student-card"><h2>ثبت ساعت مطالعه</h2>
            <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>">
                <?php wp_nonce_field('spinach_study'); ?><input type="hidden" name="action" value="spinach_save_study">
                <label>مجموع دقیقه‌های امروز <input id="spinach-minutes" name="minutes" type="number" min="0" max="1440" required value="<?php echo esc_attr($today); ?>"></label>
                <button class="sn-workspace-primary">ثبت مطالعه</button>
            </form>
        </section>
    </div>
    <div class="sn-study-lower">
        <section class="sn-student-card"><h2>نمودار ساعت مطالعهٔ هفتگی</h2>
            <div class="sn-student-chart sn-study-chart" aria-label="نمودار مدت مطالعه به دقیقه">
                <?php foreach (array_reverse($days, true) as $date => $minutes) : ?>
                    <div><span><?php echo esc_html(number_format_i18n($minutes)); ?></span><i style="--level:<?php echo esc_attr(round(100 * $minutes / $maximum)); ?>%"></i><time datetime="<?php echo esc_attr($date); ?>"><?php echo esc_html(wp_date('D', strtotime($date . 'T12:00:00Z'))); ?></time></div>
                <?php endforeach; ?>
            </div>
            <p class="sn-study-total">مجموع هفت روز: <?php echo esc_html(number_format_i18n($total)); ?> دقیقه</p>
        </section>
        <section class="sn-student-card"><h2>سوابق ثبت مطالعه</h2><?php spinach_system_study_history($days); ?></section>
        <section class="sn-student-card"><h2>دفتر برنامه‌ریزی من</h2><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('notebook')); ?>">باز کردن دفترچهٔ شخصی</a></section>
    </div>

<?php elseif ($tab === 'notebook') : require __DIR__ . '/workspace-notebook.php'; ?>

<?php elseif ($tab === 'builder') : require __DIR__ . '/personal-quiz-view.php'; ?>

<?php elseif ($tab === 'live') : require __DIR__ . '/workspace-live.php'; ?>

<?php elseif ($tab === 'settings') : ?>
    <div class="sn-workspace-split">
    <section class="sn-student-card"><h2>پروفایل من</h2>
    <?php if (spinach_system_panel() === 'student') : ?>
        <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>">
            <?php wp_nonce_field('spinach_account'); ?><input type="hidden" name="action" value="spinach_account">
            <label>نام نمایشی <input name="display_name" maxlength="100" required value="<?php echo esc_attr($user->display_name); ?>"></label>
            <button class="sn-workspace-primary">ذخیرهٔ نام نمایشی</button>
        </form>
    <?php endif; ?>
    </section>
    <aside class="sn-student-card sn-profile-summary"><?php echo get_avatar($user->ID, 78); ?><h2><?php echo esc_html($user->display_name); ?></h2><p><?php echo esc_html($user->user_email); ?></p><a class="sn-student-button" href="<?php echo esc_url(wp_lostpassword_url(spinach_system_login_url())); ?>">بازیابی رمز</a></aside>
    </div>
<?php elseif ($tab === 'advice') : ?>
    <?php if (spinach_system_panel() === 'admin') :
        require __DIR__ . '/workspace-advice-requests.php';
    else : ?>
    <?php
    $advisor = get_userdata((int) get_user_meta($user->ID,'spinach_advisor_id',true));
    $advisors = get_users(['role'=>'spinach_advisor','number'=>12,'orderby'=>'display_name']);
    ?>
    <div class="sn-advice-layout">
        <section class="sn-student-card"><h2><?php spinach_system_admin_icon('groups'); ?> مشاوران اسپیناچ</h2>
            <div class="sn-advice-directory">
                <?php if (!$advisors) : ?><p class="sn-student-empty">هنوز حساب مشاور در سامانه ثبت نشده است.</p><?php endif; ?>
                <?php foreach ($advisors as $person) : ?><article class="sn-student-card sn-advice-person">
                    <?php echo get_avatar($person->ID, 65); ?>
                    <h3><?php echo esc_html($person->display_name); ?></h3><span><?php echo $advisor && $advisor->ID === $person->ID ? 'مشاور من' : 'مشاور تحصیلی'; ?></span>
                    <a class="sn-student-button" href="<?php echo esc_url(add_query_arg('advisor', $person->ID, spinach_system_panel_url('advice')) . '#sn-advice-request'); ?>">انتخاب مشاور</a>
                </article><?php endforeach; ?>
            </div>
        </section>
        <aside><section class="sn-student-card sn-advice-booking"><h2>رزرو مشاوره</h2>
            <a class="sn-student-button" href="#sn-advice-request">درخواست رزرو جلسه</a>
        </section>
        <section class="sn-student-card"><h2>مشاور تحصیلی من</h2><p><?php echo esc_html($advisor && in_array('spinach_advisor',$advisor->roles,true) ? $advisor->display_name : 'هنوز مشاوری برای این حساب تعیین نشده است.'); ?></p></section></aside>
    </div>
    <?php require __DIR__ . '/workspace-advice-requests.php'; ?>
    <?php endif; ?>
<?php else : ?>
    <div class="sn-reader-layout">
        <aside class="sn-student-card"><h2>فهرست منابع</h2><nav class="sn-library-links" aria-label="منابع کتابخانه">
            <?php foreach (['reader'=>'کتاب‌خوان و جزوات','spinach-books'=>'کتاب‌های اسپیناچ','free-videos'=>'ویدیوهای رایگان'] as $key=>$label) : ?><?php spinach_system_education_link($key,$label,$view_icon); ?><?php endforeach; ?>
        </nav></aside>
        <section class="sn-student-card sn-reader-stage">
            <header><h2><?php spinach_system_admin_icon('book'); ?> جزوات منتشرشده</h2><?php spinach_system_education_link('reader','مشاهدهٔ کتابخانه','book'); ?></header>
            <div class="sn-reader-paper"><p>جزوه‌ها و نسخه‌های نمونهٔ کتاب‌ها در کتابخانه در دسترس‌اند.</p></div>
        </section>
    </div>
    <?php if (function_exists('sn_collection_cards') && taxonomy_exists('product_cat')) : ?>
        <section class="sn-student-card sn-reader-catalog"><h2>کتاب‌های اسپیناچ</h2><?php sn_collection_cards('spinach-books', true); ?></section>
    <?php endif; ?>
<?php endif; ?>

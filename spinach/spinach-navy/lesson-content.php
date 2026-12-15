<?php
$course_links = array('home'=>'خانه','lesson'=>'دوره‌های من','reader'=>'کتابخانه','exam-center'=>'آزمون‌ها','live'=>'کلاس آنلاین','counseling'=>'مشاوره','planner'=>'برنامه مطالعه','exam-report'=>'پیشرفت من');
?>
<div class="sn-lesson-layout">
    <aside class="sn-lesson-nav">
        <strong>اسپیناچ</strong>
        <nav aria-label="پیشخوان یادگیری">
        <?php foreach ($course_links as $path=>$title) { sn_link($path,$title,$path === 'lesson' ? 'is-selected' : ''); } ?>
        </nav>
        <?php sn_link('counseling','پشتیبانی و مشاوره','sn-button sn-light'); ?>
    </aside>
    <div class="sn-lesson-main">
        <div class="sn-lesson-overview">
            <section class="sn-card sn-course-intro"><img src="<?php echo esc_url(sn_asset('lesson-cover.webp')); ?>" alt=""><div><h2>زیست‌شناسی دوازدهم</h2><p>آموزش کامل، تمرین و آزمون</p><p>مدرس: دکتر الهام طالبی</p></div></section>
            <section class="sn-card sn-progress-card"><h2>پیشرفت دوره</h2><strong>۶۴٪</strong><progress value="64" max="100">۶۴٪</progress><small>پیشرفت نمونه</small></section>
        </div>
        <nav class="sn-lesson-tabs" aria-label="بخش‌های درس">
            <a href="#sn-lesson-video" class="sn-button">درس‌ها و محتوا</a>
            <a href="#sn-lesson-book">کتاب‌خوان مبحثی</a>
            <a href="#sn-lesson-practice">تمرین و تست</a>
            <?php sn_link('exam-center','آزمون‌ها'); sn_link('exam-report','تحلیل عملکرد'); ?>
        </nav>
        <div class="sn-lesson-video-row" id="sn-lesson-video">
            <section class="sn-card sn-chapters"><h2>فهرست فصل‌ها</h2>
                <details><summary>فصل ۱ · مولکول‌های اطلاعاتی</summary><p>مرور فصل</p></details>
                <details><summary>فصل ۲ · جریان اطلاعات</summary><p>مرور مفاهیم</p></details>
                <details open><summary>فصل ۳ · انتقال اطلاعات در یاخته</summary>
                    <ul><li>مرور مفاهیم و مقدمه</li><li class="is-current">رونویسی و تنظیم بیان ژن</li><li>ترجمه و ساخت پروتئین</li></ul>
                </details>
                <details><summary>فصل ۴ · تغییر در اطلاعات</summary><p>مرور فصل</p></details>
            </section>
            <figure class="sn-lesson-player"><img src="<?php echo esc_url(sn_asset('lesson-teacher.webp')); ?>" alt="پیش‌نمایش درس رونویسی"><figcaption>جلسهٔ ۲ · رونویسی و تنظیم بیان ژن <small>پیش‌نمایش</small></figcaption></figure>
        </div>
        <div class="sn-card sn-segments"><strong>بخش‌های ویدیو</strong><span>۰۰:۰۰ · مقدمه</span><span class="is-current">۱۴:۴۰ · رونویسی</span><span>۲۶:۱۰ · تنظیم بیان ژن</span></div>
        <section class="sn-card sn-lesson-resources" id="sn-lesson-book">
            <h2>منابع بخش رونویسی</h2>
            <div class="sn-lesson-book-grid">
                <section><h3>درسنامهٔ اسپیناچ</h3><img src="<?php echo esc_url(sn_asset('lesson-spread.webp')); ?>" alt="دو صفحهٔ نمونهٔ درسنامه دربارهٔ RNA و رونویسی"><?php sn_link('reader','باز کردن کتاب‌خوان','sn-button'); ?></section>
                <aside><h3>جزوه‌های این بخش</h3><?php foreach (array('خلاصه رونویسی','نکات و شکل‌ها','تمرین‌های تکمیلی') as $title) { sn_link('reader',$title); } ?></aside>
            </div>
        </section>
        <section class="sn-card" data-sn-checklist><h2>چک‌لیست این بخش</h2><p><strong data-sn-check-count></strong></p><div class="sn-check-grid">
            <?php foreach (array('دیدن ویدیو','مطالعهٔ خلاصهٔ رونویسی','مطالعهٔ نکات و شکل‌ها','مطالعهٔ تمرین‌های تکمیلی','خواندن درسنامه','حل تمرین','شرکت در آزمون مبحثی') as $index=>$title) : ?>
            <label><input type="checkbox" <?php checked($index < 3); ?>><?php echo esc_html($title); ?></label>
            <?php endforeach; ?>
        </div></section>
        <section class="sn-card sn-lesson-action" id="sn-lesson-practice"><h2>تمرین همین مبحث</h2><?php sn_link('personal-builder','شروع تست‌زنی','sn-button'); ?></section>
        <div class="sn-columns">
            <?php foreach (array('exam-center'=>'آزمون مبحثی','mock-exams'=>'آزمون مرحله‌ای','exam-report'=>'تحلیل عملکرد') as $path=>$title) : ?>
                <section class="sn-card"><h3><?php echo esc_html($title); ?></h3><?php sn_link($path,'مشاهده','sn-button'); ?></section>
            <?php endforeach; ?>
        </div>
    </div>
</div>

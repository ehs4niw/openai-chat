<?php
$home_images = (array) get_option('spinach_home_images', []);
$hero_image = wp_get_attachment_image_url((int) ($home_images['hero'] ?? 0), 'full') ?: sn_asset('teacher.webp');
$mentor_image = wp_get_attachment_image_url((int) ($home_images['mentor'] ?? 0), 'large') ?: sn_asset('mentor.webp');
$shortcuts = array(
    array('live','laptop','کلاس آنلاین زیست کنکور'), array('courses','video-alt3','پکیج ضبط‌شدهٔ خط ویژه'),
    array('book','book-alt','کتاب‌های اسپیناچ'), array('counseling','format-audio','مشاوره'),
    array('live','groups','همایش‌ها و کلاس‌های حضوری'), array('exam-center','clipboard','آزمون‌ها')
);
$tools = array(
    array('planner','clock','دفتر برنامه‌ریزی (ثبت ساعت مطالعه)'), array('notebook','calendar-alt','دفترچه و پلنر شخصی'),
    array('personal-builder','list','آزمون‌ساز شخصی'), array('reader','book-alt','جزوات رایگان'),
    array('free-videos','play','آموزش رایگان'), array('mock-exams','archive','آرشیو آزمون‌های آزمایشی'),
    array('school-textbooks','book','دانلود کتاب‌های درسی وزارت آموزش‌وپرورش')
);
?>
<main>
<section class="sn-dark">
    <div class="sn-frame sn-home-top">
        <aside class="sn-rail" aria-label="میان‌برها">
            <?php foreach (array(
                array('#sn-schedule','calendar-alt','برنامه کلاس‌ها'), array('#sn-videos','play','ویدیوهای رایگان'),
                array(sn_url('reader'),'media-document','جزوات'), array(sn_url('spinach-books'),'book-alt','کتاب‌ها'),
                array(sn_url('exam-center'),'edit','آزمون‌ها'), array(sn_url('counseling'),'format-audio','مشاوره')
            ) as list($url, $icon, $label)) : ?>
                <a href="<?php echo esc_url($url); ?>"><?php sn_home_icon($icon); ?><span><?php echo esc_html($label); ?></span></a>
            <?php endforeach; ?>
        </aside>
        <div>
            <div class="sn-hero" style="<?php echo esc_attr('--hero-image:url(' . wp_json_encode($hero_image, JSON_UNESCAPED_SLASHES) . ')'); ?>">
                <div class="sn-hero-copy"><h1>از برنامهٔ کلاس<br>تا آزمون کنکور</h1><p>منظم بخون، با آمادگی آزمون بده</p></div>
            </div>
            <nav class="sn-shortcuts" aria-label="خدمات اسپیناچ">
              <?php foreach ($shortcuts as list($path,$icon,$label)) : ?>
                <a href="<?php echo esc_url(sn_url($path)); ?>"><?php sn_home_icon($icon); ?><?php echo esc_html($label); ?></a>
              <?php endforeach; ?>
            </nav>
            <div id="sn-schedule" class="sn-class sn-weekly">
                <section class="sn-weekly-schedule">
                    <h2><?php sn_home_icon('calendar-alt'); ?> برنامهٔ هفتگی کلاس‌های آنلاین زنده</h2>
                    <?php $schedule = get_option('spinach_weekly_schedule', []); ?>
                    <table aria-label="برنامهٔ هفتگی کلاس‌ها"><tbody>
                    <?php foreach ($schedule as [$day, $subject, $hours]) : ?>
                        <tr><th scope="row"><?php echo esc_html($day); ?></th><td><?php echo esc_html($subject); ?></td><td class="sn-weekly-time"><bdi><?php echo esc_html($hours); ?></bdi><?php sn_home_icon('live'); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$schedule) : ?><tr><td colspan="3">هنوز برنامه‌ای برای کلاس‌ها ثبت نشده است.</td></tr><?php endif; ?>
                    </tbody></table>
                </section>
                <section class="sn-mentor sn-weekly-mentor">
                    <img src="<?php echo esc_url($mentor_image); ?>" alt="استاد سینا اسپیناچ">
                    <div class="sn-mentor-copy">
                        <h2>استاد سینا اسپیناچ</h2><p>مدرس زیست‌شناسی کنکور</p>
                        <ul><li>بیش از ۱۳ سال سابقه تخصصی</li><li>مؤلف منابع زیست کنکور</li><li>آموزش مفهومی، تحلیلی و آزمون‌محور</li></ul>
                        <?php sn_link('courses','ثبت‌نام در دوره','sn-button sn-light'); ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</section>
<section class="sn-frame sn-band sn-tools">
    <h2>ابزارهای رایگان دانش‌آموزی</h2>
    <div class="sn-tool-grid"><?php foreach ($tools as list($path,$icon,$label)) : ?>
        <a href="<?php echo esc_url(sn_url($path)); ?>"><?php sn_home_icon($icon); ?><?php echo esc_html($label); ?></a>
    <?php endforeach; ?></div>
</section>
<section id="sn-videos" class="sn-dark"><div class="sn-frame sn-band sn-video-band">
    <div><h2><?php sn_home_icon('play'); ?> ویدیوهای رایگان</h2><p>دوره‌های رایگان اسپیناچ</p><?php sn_link('free-videos','مشاهدهٔ همهٔ ویدیوها','sn-button sn-light'); ?></div>
    <?php sn_collection_cards('free-videos', true); ?>
</div></section>
<?php foreach ([
    'spinach_rank' => ['رتبه‌های برتر کنکور', 'trophy', 'sn-top-ranks', 'رتبه'],
    'spinach_review' => ['نظرات دانش‌آموزان', 'comment', 'sn-reviews', 'نظر'],
] as $type => [$heading, $icon, $class, $label]) :
    $entries = get_posts(['post_type' => $type, 'post_status' => 'publish', 'numberposts' => 30]);
    $rank = $type === 'spinach_rank';
    ?>
<section class="sn-frame sn-band sn-proof <?php echo esc_attr($class); ?>">
    <h2><?php sn_home_icon($icon); ?> <?php echo esc_html($heading); ?></h2>
    <?php if (!$entries) : ?>
        <p class="sn-proof-empty sn-review-empty"><?php echo $rank ? 'هنوز رتبه‌ای منتشر نشده است.' : 'هنوز نظری منتشر نشده است.'; ?></p>
    <?php else :
        $pages = array_chunk($entries, $rank ? 3 : 1);
        $show_controls = count($pages) > 1;
        ?>
    <div class="sn-slider<?php if (!$show_controls) echo ' sn-slider-static'; ?>" <?php if ($show_controls) echo 'data-sn-slider data-single'; ?>>
        <?php if ($show_controls) : ?>
        <button type="button" data-sn-prev aria-label="<?php echo esc_attr($label . ' قبلی'); ?>"><?php sn_home_icon('next'); ?></button>
        <?php endif; ?>
        <div class="sn-slides">
            <?php foreach ($pages as $index => $page) : ?>
                <?php if ($rank) : ?>
                    <div class="sn-ranks sn-rank-page" data-sn-slide <?php if ($index) echo 'hidden'; ?>>
                        <?php foreach ($page as $entry) : ?>
                            <div class="sn-card">
                                <img class="sn-laurel sn-laurel-flip" src="<?php echo esc_url(sn_asset('laurel.webp')); ?>" alt="">
                                <div><strong><?php echo esc_html('رتبهٔ ' . get_post_meta($entry->ID, '_sn_catalog_rank', true)); ?></strong>
                                <p><?php echo esc_html($entry->post_title); ?></p>
                                <small><?php echo esc_html(implode(' · ', array_filter([get_post_meta($entry->ID, '_sn_catalog_track', true), get_post_meta($entry->ID, '_sn_catalog_year', true)]))); ?></small></div>
                                <img class="sn-laurel" src="<?php echo esc_url(sn_asset('laurel.webp')); ?>" alt="">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : $entry = $page[0]; ?>
                    <blockquote data-sn-slide <?php if ($index) echo 'hidden'; ?>>
                        <div class="sn-quote-person"><?php echo get_the_post_thumbnail($entry, 'thumbnail', ['alt' => '']); ?>
                            <div><strong><?php echo esc_html($entry->post_title); ?></strong><small><?php echo esc_html(get_post_meta($entry->ID, '_sn_catalog_context', true)); ?></small></div>
                        </div>
                        <div class="sn-quote-copy">
                            <span class="sn-quote-mark" aria-hidden="true">❞</span>
                            <p><?php echo esc_html(wp_strip_all_tags($entry->post_content)); ?></p>
                        </div>
                    </blockquote>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($show_controls) : ?>
        <button type="button" data-sn-next aria-label="<?php echo esc_attr($label . ' بعدی'); ?>"><?php sn_home_icon('prev'); ?></button>
        <?php endif; ?>
    </div>
    <?php if ($show_controls) : ?><div class="sn-dots" aria-hidden="true"><?php foreach ($pages as $page) echo '<i></i>'; ?></div><?php endif; ?>
    <?php endif; ?>
</section>
<?php endforeach; ?>
<section class="sn-dark"><div class="sn-frame sn-band sn-book"><div><h2><?php sn_home_icon('book'); ?> کتاب‌های اسپیناچ</h2><p>منابع آموزشی و جمع‌بندی زیست کنکور</p><?php sn_link('spinach-books','مشاهدهٔ کتاب‌ها','sn-button sn-light'); ?></div><?php sn_collection_cards('spinach-books', true); ?></div></section>
<div class="sn-frame sn-band sn-home-bottom"><section class="sn-card sn-faq" id="sn-faq"><h2>سوالات متداول</h2>
  <details><summary>کلاس‌های آنلاین چگونه برگزار می‌شوند؟</summary><p>برنامهٔ جلسات را در بخش کلاس‌های آنلاین ببینید.</p></details>
  <details><summary>چگونه در آزمون‌ها شرکت کنم؟</summary><p>آزمون‌های آزمایشی و آزمون‌ساز از مرکز آزمون در دسترس‌اند.</p></details>
  <details><summary>پکیج خط ویژه مناسب چه کسانی است؟</summary><p>اطلاعات دوره و محتوای آن در صفحهٔ محصول آمده است.</p></details>
</section><section class="sn-card sn-consultation"><div><h2>مشاوره و برنامه‌ریزی تخصصی</h2><p>دریافت مشاورهٔ تحصیلی، برنامهٔ مطالعه و همراهی در مسیر کنکور</p><?php sn_link('counseling','دریافت مشاوره','sn-button'); ?></div><img src="<?php echo esc_url(sn_asset('consultation.webp')); ?>" alt=""></section></div>
</main>

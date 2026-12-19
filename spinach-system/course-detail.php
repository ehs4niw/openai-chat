<?php
defined('ABSPATH') || exit;
$sp_detail = in_array($GLOBALS['sn_priority_view'] ?? '', ['course','package'], true);
if (!$sp_detail) get_header();
the_post();
$course = wc_get_product(get_the_ID());
$id = $course->get_id();
$user = wp_get_current_user();
$learning = add_query_arg('course', $id, spinach_system_panel_url('learning'));
$free = has_term(['spinach-free-courses','دوره رایگان'], 'product_cat', $id) && $course->get_price() !== '' && (float) $course->get_price() === 0.0;
$access = $user->exists() && spinach_catalog_student_course($id, $user);
$lessons = spinach_catalog_lessons($course);
$chapters = [];
$duration = 0;
$resource_count = 0;
$exam_count = 0;
$samples = [];
foreach ($lessons as $key => $lesson) {
    $chapters[$lesson['chapter'] ?: 'جلسات دوره'][$key] = $lesson;
    $duration += max(0, (int) ($lesson['duration'] ?? 0));
    $resource_count += (int) !empty($lesson['resource']) + count(spinach_catalog_lines($lesson['resources'] ?? ''));
    foreach (['practice','exam','stage_exam'] as $field) $exam_count += (int) !empty($lesson[$field]);
    if (!empty($lesson['preview']) && !empty($lesson['video']) && sn_lesson_is_available($lesson)) $samples[$key] = $lesson;
}
$requested = isset($_GET['sample']) && is_string($_GET['sample']) ? sanitize_key($_GET['sample']) : '';
$sample_key = isset($samples[$requested]) ? $requested : array_key_first($samples);
$sample = $samples[$sample_key] ?? null;
$trailer = $course->get_meta('_sn_catalog_trailer');
$members = $course->get_meta('_sn_catalog_kind') === 'package' ? (array) $course->get_meta('_sn_package_courses') : [];
$can_learn = !$user->exists() || spinach_system_panel() === 'student';
$manage_url = spinach_system_panel() === 'admin' && current_user_can('edit_post', $id)
    ? add_query_arg('edit', $id, spinach_system_panel_url('manage-courses')) . '#sn-admin-editor' : '';
$available = $free || $access;
$state = $available ? 'after' : 'before';
$subject = $course->get_meta('_sn_catalog_kind') === 'package' ? 'پکیج' : 'دوره';
$card_title = $course->get_meta('_sn_catalog_' . $state . '_title') ?: ($free ? 'دسترسی رایگان' : ($access ? 'ادامهٔ یادگیری' : 'ثبت‌نام ' . $subject));
$card_message = $course->get_meta('_sn_catalog_' . $state . '_message');
$card_button = $course->get_meta('_sn_catalog_' . $state . '_button') ?: ($available ? ($access ? 'ادامهٔ یادگیری' : 'ورود به ' . $subject) : 'خرید ' . $subject);
$banner = absint($course->get_meta('_sn_course_hero'));
$hero = $banner ?: $course->get_image_id();
$teacher = $course->get_meta('_sn_catalog_teacher');
$fa = static function($v){return strtr((string)$v,['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);};
$duration_label = $duration >= 60 ? $fa(intdiv($duration,60)).' ساعت'.($duration%60?' و '.$fa($duration%60).' دقیقه':'') : $fa($duration).' دقیقه';
// Reuse the same ownership, schedule and preview decisions in the child layout.
if ($sp_detail) {
    require get_stylesheet_directory() . '/priority/course.php';
    return;
}
$details = array_filter([
    'نوع محتوا' => $resource_count ? 'ویدیو + جزوه' : 'ویدیو آموزشی',
    'مدرس' => $teacher,
    'پایه' => $course->get_meta('_sn_catalog_grade'),
    'درس' => $course->get_meta('_sn_catalog_subject'),
    'مدت آموزش' => $duration ? $duration_label : '',
], 'strlen');
$price_display = $course->get_price_html();
if ($course->is_type('simple') && $course->get_price() !== '' && in_array(get_woocommerce_currency(), ['IRR','IRT'], true)) {
    $in_toman = static function ($amount) use ($course) {
        $toman = (float) wc_get_price_to_display($course, ['price'=>(float) $amount]) / (get_woocommerce_currency() === 'IRR' ? 10 : 1);
        return esc_html(strtr(number_format_i18n($toman, floor($toman) === $toman ? 0 : 1), ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']) . ' تومان');
    };
    $current_price = $in_toman($course->get_price());
    $price_display = $course->is_on_sale() && $course->get_regular_price() !== ''
        ? '<del>'.$in_toman($course->get_regular_price()).'</del><span class="sn-course-sale">'.esc_html(strtr(number_format_i18n(round(100*(1-(float)$course->get_price()/max(1,(float)$course->get_regular_price())))),['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹'])).'٪ تخفیف</span><ins>'.$current_price.'</ins>'
        : $current_price;
}
?>
<main data-source="<?php echo esc_attr($course->get_meta('_sn_catalog_kind')); ?>" class="sn-frame sn-content sn-detail-course sn-course-purchase" dir="rtl">
    <?php woocommerce_breadcrumb(); wc_print_notices(); ?>
    <div class="sn-course-design-three"><div class="sn-course-main"><div class="sn-detail-top sn-detail-cover sn-course-reference <?php echo $banner ? 'has-banner' : 'has-cover'; ?>">
        <div class="sn-course-cover-wrap"><?php if ($hero) echo wp_get_attachment_image($hero, 'full', false, ['class'=>'sn-detail-cover-photo','alt'=>'','fetchpriority'=>'high']); ?><?php if ($sample || $trailer): ?><a href="#sn-detail-sample" class="sn-course-cover-play" aria-label="تماشای نمونه"><?php spinach_system_admin_icon('play'); ?></a><?php endif; ?></div>
        <section class="sn-detail-title">
            <div class="sn-detail-title-copy"><span class="sn-detail-access-label"><?php echo esc_html($subject === 'پکیج' ? 'پکیج آموزشی' : 'دوره آموزشی ویدیویی'); ?></span><h1><?php echo esc_html($course->get_name()); ?></h1>
                <?php if ($course->get_meta('_sn_catalog_teacher')) : ?><p class="sn-detail-teacher"><?php spinach_system_admin_icon('person'); ?> مدرس: <strong><?php echo esc_html($teacher); ?></strong></p><?php endif; ?>
                <?php if ($course->get_short_description()) : ?><p><?php echo esc_html(wp_strip_all_tags($course->get_short_description())); ?></p><?php endif; ?>
            </div>
        </section>
        <section class="sn-detail-box sn-detail-action">
            <span class="sn-detail-access-label"><?php echo esc_html($card_title); ?></span>
            <?php if ($card_message !== '') : ?><p class="sn-detail-card-message"><?php echo esc_html($card_message); ?></p><?php endif; ?>
            <?php if ($manage_url) : ?>
                <a class="sn-button sn-detail-button" href="<?php echo esc_url($manage_url); ?>">ویرایش <?php echo esc_html($subject); ?></a>
            <?php elseif ($available && $can_learn) : ?>
                <a class="sn-button sn-detail-button" href="<?php echo esc_url($learning); ?>"><?php echo esc_html($card_button); ?></a>
            <?php elseif (!$available && $can_learn) : ?>
                <div class="sn-detail-price"><?php echo wp_kses_post($price_display); ?></div>
                <?php
                $purchase_label = static function ($label, $product) use ($id, $card_button) {
                    return (int) $product->get_id() === $id ? $card_button : $label;
                };
                add_filter('woocommerce_product_single_add_to_cart_text', $purchase_label, 20, 2);
                woocommerce_template_single_add_to_cart();
                remove_filter('woocommerce_product_single_add_to_cart_text', $purchase_label, 20);
                ?>
            <?php endif; ?>
            <?php if ($sample || $trailer) : ?><a class="sn-detail-secondary" href="#sn-detail-sample"><?php spinach_system_admin_icon('play'); ?> مشاهده پیش‌نمایش رایگان</a><?php endif; ?>
        </section>
        </div><?php ob_start(); ?>
        <aside class="sn-detail-box sn-course-facts"><h2>اطلاعات دوره</h2><dl class="sn-detail-facts">
            <?php $side_facts=array_filter([
                'مدت دوره'=>[$duration?$duration_label:'','clock'], 'تعداد جلسات'=>[$fa(count($lessons)).' جلسه','archive'],
                'نوع محتوا'=>[$details['نوع محتوا']??'','book'], 'مدرس'=>[$teacher,'person'], 'پایه'=>[$details['پایه']??'','clipboard'], 'درس'=>[$details['درس']??'','book'],
                'تعداد دوره‌ها'=>[$members?$fa(count($members)).' دوره':'','archive']
            ],static function($row){return $row[0]!=='';}); foreach($side_facts as $label=>[$value,$icon]): ?><div><dt><?php spinach_system_admin_icon($icon); ?><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div><?php endforeach; ?>
        </dl></aside>
        <section class="sn-detail-box sn-course-rating"><h2><?php spinach_system_admin_icon('star-filled'); ?> امتیاز کاربران</h2><?php if($course->get_review_count()): ?><div class="sn-course-rating-row"><?php echo wp_kses_post(wc_get_rating_html($course->get_average_rating(),$course->get_rating_count())); ?><span><?php echo esc_html($fa($course->get_average_rating()).' از ۵ · '.$fa($course->get_review_count()).' نظر'); ?></span></div><?php else: ?><p>هنوز نظری ثبت نشده است.</p><?php endif; ?></section>
        <?php if($resource_count || $exam_count): ?><section class="sn-detail-box sn-course-bonus"><?php spinach_system_admin_icon('gift'); ?><div><?php if($resource_count): ?><strong><?php echo esc_html($fa($resource_count)); ?> درسنامه و جزوه</strong><?php endif; ?><?php if($exam_count): ?><strong><?php echo esc_html($fa($exam_count)); ?> تمرین و آزمون</strong><?php endif; ?></div></section><?php endif; ?>
        <?php $course_sidebar=ob_get_clean(); ?>
    <?php if(function_exists('sn27_details'))sn27_details($course->get_id(),$course->get_meta('_sn_catalog_kind')); ?>
    <nav class="sn-detail-nav"  data-sn-course-tabs aria-label="جزئیات دوره"><a href="#sn-detail-intro"><?php spinach_system_admin_icon('info'); ?>معرفی دوره</a><a href="#sn-detail-lessons"><?php spinach_system_admin_icon('list'); ?>سرفصل‌ها</a><?php if($sample||$trailer): ?><a href="#sn-detail-sample"><?php spinach_system_admin_icon('video-alt3'); ?>نمونه جلسات</a><?php endif; ?><?php if($members): ?><a href="#sn-detail-members"><?php spinach_system_admin_icon('archive'); ?>دوره‌های پکیج</a><?php endif; ?><?php if(comments_open() || $course->get_review_count()): ?><a href="#sn-course-review-panel"><?php spinach_system_admin_icon('comment'); ?>نظرات کاربران</a><?php endif; ?></nav>
    <div class="sn-detail-intro" id="sn-detail-intro" data-sn-course-tab-panel>
        <section class="sn-detail-box sn-course-intro-copy"><h2>درباره <?php echo esc_html($subject); ?></h2><?php echo wp_kses_post(wpautop($course->get_description())); ?><?php if($course->get_meta('_sn_catalog_grade')): ?><p class="sn-course-audience"><?php spinach_system_admin_icon('target'); ?> <span>مناسب برای: <?php echo esc_html($course->get_meta('_sn_catalog_grade')); ?></span></p><?php endif; ?>
        </section>
        <div class="sn-detail-resources"><section class="sn-detail-box"><h2>ویژگی‌های دوره</h2><?php $features=spinach_catalog_lines($course->get_meta('_sn_catalog_features')); if($features): ?><ul class="sn-course-feature-list"><?php foreach($features as $feature): ?><li><span class="sn-feature-check" aria-hidden="true">✓</span><?php echo esc_html($feature); ?></li><?php endforeach; ?></ul><?php else: ?><p>ویژگی دیگری ثبت نشده است.</p><?php endif; ?></section>
            <details class="sn-detail-box sn-course-extra"><summary>جزوه‌ها و منابع <?php echo esc_html($subject); ?></summary>
                <p><?php echo esc_html($resource_count ? number_format_i18n($resource_count) . ' درسنامه و جزوه' : 'هنوز جزوه‌ای ثبت نشده است.'); ?></p>
                <?php if ($can_learn && $available && $resource_count) : ?><a href="<?php echo esc_url($learning . '#sn-course-resources'); ?>">مشاهدهٔ منابع</a><?php endif; ?>
            </details>
            <details class="sn-detail-box sn-course-extra"><summary>تمرین‌ها و آزمون‌ها</summary>
                <p><?php echo esc_html($exam_count ? number_format_i18n($exam_count) . ' تمرین و آزمون متصل به جلسه‌ها' : 'هنوز تمرین یا آزمونی ثبت نشده است.'); ?></p>
                <?php if ($can_learn && $available && $exam_count) : ?><a href="<?php echo esc_url($learning . '#sn-course-exams'); ?>">مشاهدهٔ فعالیت‌ها</a><?php endif; ?>
            </details>
        </div>
    </div>
    <div class="sn-detail-lessons" id="sn-detail-lessons" data-sn-course-tab-panel>
        <section class="sn-detail-box sn-detail-tree"><h2>فهرست فصل‌ها</h2>
            <?php if (!$chapters) : ?><p><?php echo $members ? 'سرفصل هر دوره را در بخش دوره‌های پکیج ببینید.' : 'هنوز جلسه‌ای به این دوره اضافه نشده است.'; ?></p><?php endif; ?>
            <?php foreach ($chapters as $chapter => $items) : ?>
                <details <?php if (isset($items[$sample_key]) || !$sample_key) echo 'open'; ?>>
                    <summary><span><?php echo esc_html($chapter); ?></span><small><?php echo esc_html(number_format_i18n(count($items))); ?> جلسه</small></summary>
                    <?php foreach ($items as $key => $lesson) : $can_open = $access && sn_lesson_is_available($lesson, $id, $user->ID); ?>
                        <div class="sn-detail-row" <?php if ($key === $sample_key) echo 'aria-current="true"'; ?>>
                            <span><?php spinach_system_admin_icon(($can_open || isset($samples[$key])) ? 'play' : 'lock'); ?> <?php echo esc_html($lesson['title']); ?> <?php if(!empty($lesson['duration'])): ?><small><?php echo esc_html($fa($lesson['duration'])); ?> دقیقه</small><?php endif; ?></span>
                            <?php if ($can_open) : ?><a href="<?php echo esc_url(add_query_arg('lesson', $key, $learning)); ?>">باز کردن</a>
                            <?php elseif (isset($samples[$key])) : ?><a href="<?php echo esc_url(add_query_arg('sample', $key, $course->get_permalink()) . '#sn-detail-sample'); ?>">تماشای نمونه</a>
                            <?php else : ?><small><?php echo $access ? 'هنوز در دسترس نیست' : ($free ? 'پس از ورود' : 'پس از ثبت‌نام'); ?></small><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </section>
    </div>
    <?php if($samples || $trailer): ?><div class="sn-detail-lessons sn-sample-panel" id="sn-detail-sample" data-sn-course-tab-panel>
        <section class="sn-detail-box sn-detail-tree"><h2>جلسات نمونه رایگان</h2><?php foreach($samples as $key=>$entry): ?><a class="sn-detail-row" <?php if($key===$sample_key) echo 'aria-current="true"'; ?> href="<?php echo esc_url(add_query_arg('sample',$key,$course->get_permalink()).'#sn-detail-sample'); ?>"><span><?php spinach_system_admin_icon('play'); ?> <?php echo esc_html($entry['title']); ?></span><small><?php echo esc_html($fa($entry['duration']??0)); ?> دقیقه</small></a><?php endforeach; ?><?php if(!$samples): ?><p>ویدیوی معرفی دوره</p><?php endif; ?></section>
        <section class="sn-detail-box sn-detail-player">
            <?php $media = $sample['video'] ?? $trailer; ?>
            <h2><?php echo esc_html($sample ? 'نمونهٔ جلسه · ' . $sample['title'] : ($media ? 'معرفی ویدیویی' : 'تصویر دوره')); ?></h2>
            <?php
            if ($media) {
                spinach_course_video($media, $course->get_image_id(), 'sn-public-course-video');
            } else {
                echo $course->get_image('large');
            }
            if ($sample && !empty($sample['markers'])) : ?>
                <div class="sn-detail-stats">
                    <?php foreach (spinach_catalog_lines($sample['markers']) as $row) :
                        $parts = array_map('trim', explode('|', $row, 2));
                        if (count($parts) !== 2 || !ctype_digit($parts[0]) || $parts[1] === '') continue; ?>
                        <button type="button" class="sn-detail-marker" data-sn-seek="<?php echo esc_attr($parts[0]); ?>"><?php echo esc_html(gmdate('H:i:s', (int) $parts[0]) . ' · ' . $parts[1]); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div><?php endif; ?>
    <?php if(comments_open() || $course->get_review_count()): ?><section class="sn-detail-box sn-product-reviews sn-course-reviews" id="sn-course-review-panel" data-sn-course-tab-panel><?php if(function_exists('sn_render_product_reviews')) sn_render_product_reviews($course); else comments_template(); ?></section><?php endif; ?>
    </div><div class="sn-course-side"><?php echo $course_sidebar; ?></div></div>
    <?php if ($members) : ?><section class="sn-detail-box" id="sn-detail-members"><h2>دوره‌های داخل پکیج</h2><div class="sn-detail-members">
        <?php foreach ($members as $member_id) :
            $member = wc_get_product(absint($member_id));
            if (!$member || $member->get_status() !== 'publish') continue; ?>
            <a href="<?php echo esc_url($access ? add_query_arg('course', $member->get_id(), $learning) : $member->get_permalink()); ?>"><?php echo $member->get_image('thumbnail'); ?><span><?php echo esc_html($member->get_name()); ?><small><?php echo esc_html(number_format_i18n(count(spinach_catalog_lessons($member)))); ?> جلسه</small></span></a>
        <?php endforeach; ?>
    </div></section><?php endif; ?>
    <?php $bundle_resources=sn244_bundle_members($course);if($bundle_resources): ?><section class="sn-detail-box"><h2>منابع دیجیتال همراه پکیج</h2><div class="sn-detail-members"><?php foreach($bundle_resources as $rid):$resource=wc_get_product($rid);if(!$resource)continue; ?><a href="<?php echo esc_url($resource->get_permalink()); ?>"><?php echo $resource->get_image('thumbnail'); ?><span><?php echo esc_html($resource->get_name()); ?><small>همراه پکیج</small></span></a><?php endforeach; ?></div><?php if(sn243_is_student()&&array_intersect($bundle_resources,sn244_bundle_entitlements())): ?><a class="sn-button" href="<?php echo esc_url(sn243_my_url()); ?>">مشاهده منابع من</a><?php endif; ?></section><?php endif; ?>
    <?php $related=wc_get_related_products($id,3); if($related): ?><section class="sn-detail-box"><h2>مطالب آموزشی مرتبط</h2><div class="sn-detail-members"><?php foreach($related as $rid): $rp=wc_get_product($rid); if(!$rp||$rp->get_status()!=='publish')continue; ?><a href="<?php echo esc_url($rp->get_permalink()); ?>"><?php echo $rp->get_image('thumbnail'); ?><span><?php echo esc_html($rp->get_name()); ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
    <?php $experiences = get_posts([
        'post_type'=>'spinach_review', 'post_status'=>'publish', 'numberposts'=>3,
        'meta_key'=>'_sn_catalog_related_product', 'meta_value'=>$id,
    ]);
    if ($experiences) : ?><details class="sn-detail-box sn-course-experiences"><summary>تجربهٔ دانش‌آموزان</summary><div class="sn-detail-members">
        <?php foreach ($experiences as $experience) : ?><blockquote class="sn-detail-box"><strong><?php echo esc_html($experience->post_title); ?></strong><p><?php echo esc_html(wp_strip_all_tags($experience->post_content)); ?></p></blockquote><?php endforeach; ?>
    </div></details><?php endif; ?>
</main>
<?php get_footer(); ?>

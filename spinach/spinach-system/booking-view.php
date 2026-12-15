<?php
defined('ABSPATH') || exit;
$advisor_id = isset($_GET['advisor']) && is_string($_GET['advisor']) ? absint($_GET['advisor']) : 0;
$person = $advisor_id ? get_userdata($advisor_id) : false;
$profile = $person && in_array('spinach_advisor', $person->roles, true) ? spinach_consultation_profile($advisor_id) : [];
if (empty($profile['published'])) {
    $person = false;
}
$intro = ($_GET['intro_session'] ?? '') === '1';
$enabled = !$intro || spinach_consultation_settings()['free'];
$times = $person && $enabled ? array_map('intval', spinach_public_advisor_times($advisor_id)) : [];
$selected = array_intersect($times, array_slice(array_map('intval', array_filter((array) ($_GET['slots'] ?? []), 'is_scalar')), 0, 3));
$url = sn_url('booking');
$available = [];
foreach ($times as $time) {
    $available[wp_date('Y-m-d', $time)][] = $time;
}
$student = spinach_system_panel() === 'student';
$can_book = $student || !is_user_logged_in();
$profile_fields = ['specialties'=>'تخصص‌ها','grades'=>'پایه‌ها','streams'=>'رشته‌ها'];
$steps = [['calendar-alt','انتخاب زمان','تا سه زمان از تقویم'], ['clipboard','بررسی و تأیید','توسط مشاور'], ['video-alt3','برگزاری جلسه','دریافت لینک پس از تأیید']];
?>
<div class="sn-booking-layout">
    <article class="sn-card sn-booking-profile">
        <?php if ($person) : ?>
            <div class="sn-booking-profile-top">
                <?php echo $profile['image'] ? wp_get_attachment_image($profile['image'], 'thumbnail', false, ['alt' => '']) : get_avatar($advisor_id, 96); ?>
                <h2><?php echo esc_html($person->display_name); ?></h2>
                <?php if ($profile['specialties'] !== '') : ?><p><?php echo esc_html(implode('، ', spinach_consultation_lines($profile['specialties']))); ?></p><?php endif; ?>
            </div>
            <div class="sn-booking-profile-details">
                <?php if ($profile['intro'] !== '') : ?><h3><?php sn_home_icon('clipboard'); ?> دربارهٔ مشاور</h3><p><?php echo nl2br(esc_html($profile['intro'])); ?></p><?php endif; ?>
                <?php foreach ($profile_fields as $key => $label) : if ($profile[$key] !== '') : ?>
                    <h3><?php echo esc_html($label); ?></h3>
                    <ul><?php foreach (spinach_consultation_lines($profile[$key]) as $value) : ?><li><?php echo esc_html($value); ?></li><?php endforeach; ?></ul>
                <?php endif; endforeach; ?>
            </div>
        <?php else : ?>
            <div class="sn-booking-profile-details">
                <h2>انتخاب مشاور</h2>
                <?php if ($enabled) : ?>
                    <div class="sn-booking-advisor-list">
                    <?php $found = false; foreach (get_users(['role'=>'spinach_advisor','orderby'=>'display_name']) as $advisor) :
                        $item = spinach_consultation_profile($advisor->ID);
                        if (!$item['published']) continue;
                        $found = true;
                        $href = add_query_arg(['advisor'=>$advisor->ID] + ($intro ? ['intro_session'=>1] : []), $url);
                        ?>
                        <a href="<?php echo esc_url($href); ?>">
                            <?php echo $item['image'] ? wp_get_attachment_image($item['image'], 'thumbnail', false, ['alt'=>'']) : get_avatar($advisor->ID, 42); ?>
                            <span><strong><?php echo esc_html($advisor->display_name); ?></strong><small><?php echo esc_html(implode('، ', spinach_consultation_lines($item['specialties']))); ?></small></span>
                            <?php sn_home_icon('prev'); ?>
                        </a>
                    <?php endforeach; if (!$found) : ?><p>هنوز مشاوری منتشر نشده است.</p><?php endif; ?>
                    </div>
                <?php else : ?><p>جلسهٔ معارفهٔ رایگان فعلاً در دسترس نیست.</p><?php endif; ?>
            </div>
        <?php endif; ?>
    </article>
    <section class="sn-card sn-booking-main">
        <header class="sn-booking-heading">
            <h1><?php sn_home_icon('calendar-alt'); ?> <?php echo $intro ? 'رزرو جلسهٔ معارفه' : 'رزرو جلسهٔ مشاوره'; ?><?php if ($intro) : ?><small>رایگان</small><?php endif; ?></h1>
            <a class="sn-button sn-light" href="<?php echo esc_url(sn_url('counseling') . '#sn-consult-advisors'); ?>">بازگشت به مشاوران</a>
        </header>
        <p>با انتخاب حداکثر سه زمان آزاد، درخواست جلسهٔ خود را ثبت کنید.</p>
        <ol class="sn-booking-steps"><?php foreach ($steps as $index => [$icon,$title,$text]) : ?>
            <li><span><?php echo esc_html(number_format_i18n($index + 1)); ?></span><?php sn_home_icon($icon); ?><div><strong><?php echo esc_html($title); ?></strong><small><?php echo esc_html($text); ?></small></div></li>
        <?php endforeach; ?></ol>
        <form class="sn-booking-form" data-sn-booking method="<?php echo $student ? 'post' : 'get'; ?>" action="<?php echo esc_url($student ? admin_url('admin-post.php') : $url); ?>">
            <?php if ($student) : ?>
                <?php wp_nonce_field('spinach_submit_advice'); ?>
                <input type="hidden" name="action" value="spinach_submit_advice"><input type="hidden" name="public_booking" value="1">
            <?php else : sn_catalog_form_route('booking'); ?><input type="hidden" name="booking_login" value="1"><?php endif; ?>
            <input type="hidden" name="advisor" value="<?php echo esc_attr($person ? $advisor_id : 0); ?>">
            <?php if ($intro) : ?><input type="hidden" name="intro_session" value="1"><?php endif; ?>
            <div class="sn-booking-grid">
                <div class="sn-booking-selection">
                    <div class="sn-booking-selection-title"><h2>زمان‌های پیشنهادی شما</h2><span data-booking-count>۰ از ۳</span></div>
                    <ol data-booking-selection aria-live="polite">
                        <?php foreach (['اول','دوم','سوم'] as $label) : ?><li><strong>زمان پیشنهادی <?php echo esc_html($label); ?></strong><small>انتخاب نشده</small></li><?php endforeach; ?>
                    </ol>
                    <p class="sn-booking-hint">
                        <?php if (!$enabled) : ?>جلسهٔ معارفهٔ رایگان فعلاً در دسترس نیست.
                        <?php elseif (!$person) : ?>برای دیدن زمان‌های آزاد ابتدا مشاور را انتخاب کنید.
                        <?php elseif (!$available) : ?>این مشاور هنوز زمان آزادی اعلام نکرده است.
                        <?php elseif (!$can_book) : ?>ثبت درخواست از حساب دانش‌آموز انجام می‌شود.
                        <?php else : ?>مشاور پس از بررسی، یکی از زمان‌های پیشنهادی شما را تأیید می‌کند.<?php endif; ?>
                    </p>
                    <?php if ($student && $available) : ?><label>توضیحات (اختیاری) <textarea name="request" maxlength="900"></textarea></label><?php endif; ?>
                    <button class="sn-button" type="submit" <?php disabled(!$can_book || !$available); ?> data-booking-submit><?php echo $student ? 'ثبت درخواست جلسه' : 'ورود و ثبت درخواست'; ?></button>
                </div>
                <fieldset class="sn-booking-date-picker"><legend>تقویم زمان‌های آزاد</legend>
                    <div data-booking-persian data-today="<?php echo esc_attr(wp_date('Y-m-d')); ?>" hidden></div>
                    <div class="sn-booking-days">
                    <?php foreach ($available as $date => $day_times) : ?>
                        <details data-booking-date="<?php echo esc_attr($date); ?>" <?php if (array_intersect($selected, $day_times)) echo 'open'; ?>>
                            <summary><?php echo esc_html(wp_date('l j F Y', reset($day_times))); ?></summary>
                            <div><?php foreach ($day_times as $time) : ?>
                                <label><input type="checkbox" name="slots[]" value="<?php echo esc_attr($time); ?>" data-caption="<?php echo esc_attr(wp_date('l j F، H:i', $time)); ?>" data-clock="<?php echo esc_attr(wp_date('H:i', $time)); ?>" <?php checked(in_array($time, $selected, true)); ?>><?php echo esc_html(wp_date('H:i', $time)); ?></label>
                            <?php endforeach; ?></div>
                        </details>
                    <?php endforeach; ?>
                    </div>
                    <p class="sn-booking-legend"><span>روز قابل انتخاب</span><span>روز بدون وقت آزاد</span></p>
                </fieldset>
            </div>
        </form>
        <aside class="sn-booking-online"><?php sn_home_icon('video-alt3'); ?><div><strong>دسترسی به جلسهٔ آنلاین</strong><p>پس از تأیید زمان و ثبت لینک جلسه توسط مشاور، لینک ورود را در بخش «مشاوره و جلسات» پنل خود می‌بینید.</p></div></aside>
    </section>
</div>

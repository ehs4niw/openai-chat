<?php
defined('ABSPATH') || exit;
$settings = spinach_consultation_settings();
$banner = wp_get_attachment_image_url($settings['image'], 'large') ?: sn_asset(is_file(get_theme_file_path('assets/consultation-office.webp')) ? 'consultation-office.webp' : 'consultation.webp');
$facets = ['grades' => 'پایهٔ تحصیلی', 'streams' => 'رشته', 'specialties' => 'تخصص'];
$options = array_fill_keys(array_keys($facets), []);
$filters = [];
foreach ($facets as $key => $label) {
    $filters[$key] = isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}
$search = isset($_GET['advisor_search']) && is_string($_GET['advisor_search']) ? sanitize_text_field(wp_unslash($_GET['advisor_search'])) : '';
$cards = [];

foreach (get_users(['role' => 'spinach_advisor', 'orderby' => 'display_name']) as $person) {
    $profile = spinach_consultation_profile($person->ID);
    if (!$profile['published']) {
        continue;
    }
    $matches = $search === '' || stripos($person->display_name, $search) !== false;
    foreach ($facets as $key => $label) {
        $values = spinach_consultation_lines($profile[$key]);
        $options[$key] = array_unique(array_merge($options[$key], $values));
        $matches = $matches && ($filters[$key] === '' || in_array($filters[$key], $values, true));
    }
    if ($matches) {
        $cards[] = [$person, $profile];
    }
}
usort($cards, static function ($a, $b) { return $a[1]['order'] <=> $b[1]['order'] ?: strcasecmp($a[0]->display_name, $b[0]->display_name); });
$public_url = sn_url('counseling');
$benefits = spinach_consultation_lines($settings['benefits']);
$benefit_icons = ['calendar-alt', 'list', 'trophy'];
$guide_icons = ['groups', 'calendar-alt', 'clipboard', 'format-audio'];
$highlights = ['برنامه‌ریزی متناسب با شرایط شما', 'پیگیری روند مطالعه', 'تحلیل آزمون‌ها', 'هدف‌گذاری برای مسیر قبولی'];
?>
<section class="sn-consult-banner">
    <div class="sn-consult-banner-copy">
        <h1><?php sn_home_icon('format-audio'); ?><?php echo esc_html($settings['title']); ?></h1>
        <p><?php echo esc_html($settings['intro']); ?></p>
        <ul><?php foreach ($benefits as $index => $benefit) : ?>
            <li><?php sn_home_icon($benefit_icons[$index % count($benefit_icons)]); ?><strong><?php echo esc_html($benefit); ?></strong></li>
        <?php endforeach; ?></ul>
    </div>
    <img src="<?php echo esc_url($banner); ?>" alt="">
</section>
<div class="sn-consult-layout">
    <section id="sn-consult-advisors">
        <h2>مشاوران ما</h2>
        <form class="sn-card sn-consult-filters" method="get" action="<?php echo esc_url($public_url . '#sn-consult-advisors'); ?>">
            <?php sn_catalog_form_route('counseling'); ?>
            <?php foreach ($facets as $key => $label) : ?>
                <label><?php echo esc_html($label); ?><select name="<?php echo esc_attr($key); ?>">
                    <option value="">همه</option>
                    <?php foreach ($options[$key] as $value) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected($filters[$key], $value); ?>><?php echo esc_html($value); ?></option><?php endforeach; ?>
                </select></label>
            <?php endforeach; ?>
            <label>نام مشاور <input type="search" name="advisor_search" value="<?php echo esc_attr($search); ?>"></label>
            <button class="sn-button">جست‌وجو</button>
        </form>
        <div class="sn-advice-directory">
            <?php if (!$cards) : ?><p class="sn-card sn-consult-empty">مشاوری برای نمایش پیدا نشد.</p><?php endif; ?>
            <?php foreach ($cards as [$person, $profile]) : ?>
                <article class="sn-card sn-advice-person">
                    <?php echo $profile['image'] ? wp_get_attachment_image($profile['image'], 'thumbnail', false, ['alt' => '']) : get_avatar($person->ID, 80); ?>
                    <h3><?php echo esc_html($person->display_name); ?></h3>
                    <div class="sn-consult-tags"><?php foreach (spinach_consultation_lines($profile['specialties']) as $item) : ?><span><?php echo esc_html($item); ?></span><?php endforeach; ?></div>
                    <a class="sn-button sn-light" href="<?php echo esc_url(add_query_arg('advisor', $person->ID, sn_url('booking'))); ?>"><?php sn_home_icon('groups'); ?> مشاهدهٔ پروفایل</a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <aside class="sn-consult-sidebar">
        <div class="sn-card sn-consult-actions">
            <a class="sn-button" href="<?php echo esc_url(sn_url('booking')); ?>"><?php sn_home_icon('calendar-alt'); ?> رزرو مشاورهٔ سریع</a>
            <a class="sn-button sn-light" href="<?php echo esc_url(add_query_arg('intro_session', 1, sn_url('booking'))); ?>"><?php sn_home_icon('format-audio'); ?> مشاورهٔ رایگان اولیه</a>
            <?php if (!$settings['free']) : ?><small>معارفهٔ رایگان فعلاً در دسترس نیست.</small><?php endif; ?>
        </div>
        <section class="sn-consult-highlight">
            <h2><?php sn_home_icon('trophy'); ?> همراهی تا روز کنکور</h2>
            <ul><?php foreach ($highlights as $highlight) : ?><li><?php echo esc_html($highlight); ?></li><?php endforeach; ?></ul>
        </section>
    </aside>
</div>
<div class="sn-consult-bottom">
    <section class="sn-card sn-consult-guide">
        <h2><?php sn_home_icon('calendar-alt'); ?> راهنمای رزرو جلسه</h2>
        <ol><?php foreach (spinach_consultation_lines($settings['guide']) as $index => $step) : ?>
            <li><span class="sn-consult-step"><?php echo esc_html(number_format_i18n($index + 1)); ?></span>
                <?php sn_home_icon($guide_icons[$index % count($guide_icons)]); ?><strong><?php echo esc_html($step); ?></strong></li>
        <?php endforeach; ?></ol>
    </section>
    <section class="sn-card sn-consult-benefits">
        <h2><?php sn_home_icon('trophy'); ?> مزایای مشاوره در اسپیناچ</h2>
        <ul><?php foreach ($benefits as $index => $benefit) : ?>
            <li><?php sn_home_icon($benefit_icons[$index % count($benefit_icons)]); ?><strong><?php echo esc_html($benefit); ?></strong></li>
        <?php endforeach; ?></ul>
    </section>
</div>

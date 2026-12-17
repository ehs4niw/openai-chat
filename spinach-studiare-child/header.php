<?php
if (!sn_child_uses_spinach_layout()) {
    require get_parent_theme_file_path('/header.php');
    return;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<?php $sn_purchase_kind = function_exists('is_product') && is_product() && function_exists('sn_catalog_kind') ? sn_catalog_kind(get_queried_object_id()) : ''; $sn_purchase_header = in_array($sn_purchase_kind,['book','digital-book'],true) ? 'book' : (in_array($sn_purchase_kind,['course','package'],true) ? 'course' : ''); $sn_visual_page = $sn_purchase_header ?: (in_array(sn_view(), ['shop','school-textbooks'], true) ? 'store' : ''); ?>
<body <?php body_class(array_filter(['sn-site', is_front_page() && !sn_view() || sn_view() === 'home' ? 'sn-academy-home' : '', $sn_visual_page ? 'sn-visual-'.$sn_visual_page : ''])); ?>><?php wp_body_open(); ?>
<header class="sn-header<?php if($sn_purchase_header) echo ' sn-purchase-header sn-purchase-header-'.esc_attr($sn_purchase_header); ?>">
    <div class="sn-frame sn-nav">
        <a class="sn-brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(sn_asset('logo.webp')); ?>" alt="" width="34" height="32"> آکادمی اسپیناچ</a>
        <button type="button" class="sn-menu-toggle" aria-label="منوی اصلی" aria-haspopup="dialog" aria-controls="sn-links" aria-expanded="false"><span class="sn-menu-bars" aria-hidden="true"></span></button>
        <nav id="sn-links" aria-label="منوی اصلی">
        <?php if (has_nav_menu('primary')) {
            wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'depth' => 2));
        } else {
            foreach ([
                'home'=>['خانه','home'], 'courses'=>['آموزش‌ها','book'], 'exam-center'=>['آزمون‌ها','clipboard'],
                'live'=>['کلاس آنلاین','video-alt3'], 'counseling'=>['مشاوره','format-audio'], 'shop'=>['فروشگاه','archive'],
                'reader'=>['کتابخانه','book-alt'],
            ] as $key => [$label, $icon]) {
                $active = ($key === 'shop' && ($sn_purchase_header || sn_view()==='school-textbooks')) || sn_view() === $key || ($key === 'home' && is_front_page() && !sn_view()) || ($key === 'counseling' && sn_view() === 'booking');
                ?>
                <a href="<?php echo esc_url(sn_url($key)); ?>" <?php if ($active) echo 'aria-current="page"'; ?>><?php sn_home_icon($icon); ?><span><?php echo esc_html($label); ?></span></a>
                <?php
            }
        } ?>
        </nav>
        <?php if ($sn_purchase_header || (!sn_view() && is_front_page()) || sn_view()==='home'): ?><form class="sn-purchase-search" method="get" action="<?php echo esc_url(home_url('/')); ?>" role="search"><input type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" aria-label="جستجو در سایت" placeholder="جستجو در دوره‌ها، کتاب‌ها و آزمون‌ها…"><button type="submit" aria-label="جستجو"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="21" height="21" aria-hidden="true"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 6 6"/></svg></button></form><?php endif; ?>
        <div class="sn-public-tools">
            <?php if (function_exists('WC') && function_exists('wc_get_cart_url')) : ?>
                <a class="sn-public-action" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="سبد خرید"><?php sn_home_icon('cart'); ?>
                    <?php if (WC()->cart && WC()->cart->get_cart_contents_count()) : ?><small><?php echo esc_html(number_format_i18n(WC()->cart->get_cart_contents_count())); ?></small><?php endif; ?>
                </a>
            <?php endif; ?>
            <a class="sn-public-account" href="<?php echo esc_url(sn_url('login')); ?>">
                <?php if (is_user_logged_in()) : echo get_avatar(get_current_user_id(), 30); ?><span><?php echo esc_html(wp_get_current_user()->display_name); ?></span>
                <?php else : sn_home_icon('groups'); ?><span>ورود / ثبت‌نام</span><?php endif; ?>
            </a>
        </div>
    </div>
</header>

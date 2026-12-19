<?php
defined('ABSPATH') || exit;
$view=$GLOBALS['sn_priority_view'];
$user=wp_get_current_user();
$account=$user->exists()?spinach_system_panel_url():sn_url('login');
$brand=get_bloginfo('name');
$nav=['home'=>['خانه','house'],'courses'=>['آموزش‌ها','book-open'],'exam-center'=>['آزمون','clipboard-list'],'live'=>['کلاس آنلاین','monitor-play'],'counseling'=>['مشاوره','headphones'],'shop'=>['فروشگاه','layers'],'reader'=>['کتابخانه','book-open']];
if($view!=='shop'){unset($nav['courses']);$nav=['home'=>$nav['home'],'shop'=>$nav['shop']]+$nav;}
$logo=sn_asset('logo.webp');
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('sp-front sp-'.$view); ?>><?php wp_body_open(); ?>
<header class="sp-header" id="sp-top"><div class="wrap">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img alt="" src="<?php echo esc_url($logo); ?>"><span><?php echo esc_html($brand); ?><?php if($view!=='shop'): ?><small><?php echo esc_html($view==='learning'?'Spinach':get_bloginfo('description')); ?></small><?php endif; ?></span></a>
<button class="nav-toggle" aria-label="منو" aria-expanded="false" aria-controls="sp-nav"><?php echo sn_course_icon('menu'); ?></button>
<nav id="sp-nav">
<?php if($view==='learning'):
 foreach(['dashboard'=>['خانه','house'],'courses'=>['دوره‌های من','monitor-play'],'library'=>['کتابخانه','book-open'],'exams'=>['آزمون‌ها','clipboard-list'],'live'=>['کلاس آنلاین','video'],'advice'=>['مشاوره','users'],'plan'=>['برنامه مطالعه','calendar'],'reports'=>['پیشرفت من','chart-no-axes-combined']] as $key=>[$label,$icon]): ?>
<a href="<?php echo esc_url(spinach_system_panel_url($key)); ?>" <?php if($key==='courses')echo 'aria-current="page"'; ?>><?php echo sn_course_icon($icon).esc_html($label); ?></a>
<?php endforeach; ?>
<a class="support" href="<?php echo esc_url(spinach_system_panel_url('advice')); ?>"><?php echo sn_course_icon('headphones'); ?>پشتیبانی آنلاین</a>
<?php elseif(has_nav_menu('primary')): wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1,'items_wrap'=>'<ul>%3$s</ul>']);
else: foreach($nav as $key=>[$label,$icon]): ?>
<a href="<?php echo esc_url(sn_url($key)); ?>" <?php if($key==='shop')echo 'aria-current="page"'; ?>><?php echo ($view==='shop'?sn_course_icon($icon,25):'').esc_html($label); ?></a>
<?php endforeach; endif; ?></nav>
<?php if($view!=='shop'): ?>
<form class="search" action="<?php echo esc_url(home_url('/')); ?>" role="search">
<?php if($view==='learning'): ?><input data-sn-lesson-search type="search" aria-label="جستجوی درس" placeholder="جستجوی درس و مبحث…">
<?php else: ?><input type="search" name="s" aria-label="جستجو" placeholder="جستجو در دوره‌ها، کتاب‌ها و آزمون‌ها"><?php endif; ?>
<button aria-label="جستجو"><?php echo sn_course_icon('search',23); ?></button></form>
<?php endif; ?>
<div class="tools"><a href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="سبد خرید"><?php echo sn_course_icon('shopping-cart',25); if(WC()->cart && $qty=WC()->cart->get_cart_contents_count()) echo '<small>'.esc_html(sn_course_num($qty)).'</small>'; ?></a>
<?php if($view!=='shop'): ?><a href="<?php echo esc_url($user->exists()?spinach_system_panel_url('advice'):$account); ?>" aria-label="پیام‌ها"><?php echo sn_course_icon('bell',23); ?></a><?php endif; ?>
<a class="account" href="<?php echo esc_url($account); ?>" aria-label="حساب من"><?php if($view==='shop')echo esc_html($user->exists()?$user->display_name:'ورود / ثبت‌نام'); ?><?php echo sn_course_icon('user-round',24); ?></a></div>
</div></header>
<?php if($view==='shop') require dirname(__DIR__).'/shop-content.php';
elseif($view==='learning'){
    $action=admin_url('admin-post.php');
    echo '<main class="study">';
    require sn_course_content_file('learning');
    echo '</main>';
} else {
    require __DIR__.'/product.php';
}
if($view!=='learning'): ?>
<footer class="sp-footer"><div class="wrap">
<div><strong><img alt="" src="<?php echo esc_url($logo); ?>"><?php echo esc_html($brand); ?></strong>آموزش زیست‌شناسی و آمادگی کنکور تجربی</div>
<div><strong>دسترسی سریع</strong><a href="<?php echo esc_url(sn_url('courses')); ?>">دوره‌ها</a><a href="<?php echo esc_url(sn_url('shop')); ?>">فروشگاه</a><a href="<?php echo esc_url(sn_url('reader')); ?>">کتابخانه</a></div>
<div><strong>راهنمای دانش‌آموز</strong><a href="<?php echo esc_url(wc_get_cart_url()); ?>">راهنمای خرید</a><a href="<?php echo esc_url(sn_url('counseling')); ?>">پشتیبانی</a><a href="<?php echo esc_url($account); ?>">حساب من</a></div>
<small>تمام حقوق برای <?php echo esc_html($brand); ?> محفوظ است<a href="#sp-top"><?php echo sn_course_icon('chevron-up',16); ?> بازگشت به بالای صفحه</a></small>
</div></footer><?php endif; wp_footer(); ?></body></html>

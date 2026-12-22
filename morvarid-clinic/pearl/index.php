<?php
defined('ABSPATH') || exit;
if (!current_user_can('manage_options')) {
 wp_die('این پیش‌نمایش فقط برای مدیر سایت در دسترس است.');
}
wp_enqueue_style('pearl',get_stylesheet_uri());
wp_enqueue_script('pearl',get_template_directory_uri().'/app.js',array(),'1.0',true);
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>عمارت مروارید</title><?php wp_head(); ?></head><body><?php wp_body_open(); ?><header></header><main></main><footer></footer><?php wp_footer(); ?></body></html>

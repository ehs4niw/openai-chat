<?php
defined('ABSPATH') || exit;

function sn_course_icon($name, $size = 20) {
    return sprintf('<svg class="sc-icon" aria-hidden="true" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><use href="%2$s"/></svg>',
        $size, esc_url(plugins_url('icons.svg', __FILE__).'#'.$name));
}
function sn_course_num($v) {
    return strtr((string)$v,array_combine(range(0,9),preg_split('//u','۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY)));
}
function sn_course_ui_start($mode) {
    wp_enqueue_style('sn-course-ui',plugins_url('ui.css',__FILE__),[],filemtime(__DIR__.'/ui.css'));
    wp_enqueue_script('sn-course-ui',plugins_url($mode.'.js',__FILE__),[],filemtime(__DIR__.'/'.$mode.'.js'),true);
    ?><!doctype html><html dir="rtl" lang="fa"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body <?php body_class('sc-ui sc-'.$mode); ?>><?php wp_body_open();
}
add_filter('template_include',static function ($template) {
    if (!function_exists('wc_get_product')) return $template;
    // Leave the existing editor in service until the entire new wizard is available.
    foreach (['stages.php','dialogs.php','editor.js','ui.css'] as $required) {
        if (!is_readable(__DIR__ . '/' . $required)) return $template;
    }
    if (($_GET['spinach_panel']??'')==='1' && spinach_system_panel()==='admin' && spinach_system_tab()==='manage-courses' && empty($_GET['spinach_signin'])) {
        $id = is_string($_GET['edit']??null) ? absint($_GET['edit']) : 0;
        if ($id && current_user_can('edit_post',$id)) {
            $p=wc_get_product($id);
            if ($p && $p->is_type('simple') && $p->get_meta('_sn_catalog_kind')==='course' && !sn_unmanaged_curriculum($p)) return __DIR__.'/editor.php';
        } elseif (!isset($_GET['edit']) && ($_GET['new']??'')==='1' && ($_GET['sn_kind']??'course')==='course' && current_user_can('edit_products')) {
            return __DIR__.'/editor.php';
        }
    }
    return $template;
},130);

function sn_course_ui_apply($product,$status) {
    if (sn244_text('sn_kind')!=='course' || !$product->is_type('simple')) throw new WC_Data_Exception('course_type','نوع دوره معتبر نیست.');
    if ($status!=='draft' && !isset($_POST['sn_free_course']) && (float)sn244_text('price')<=0) throw new WC_Data_Exception('course_price','قیمت دوره را وارد کنید یا دسترسی رایگان را انتخاب کنید.');
    if (count((array)($_POST['sn_lessons']??[]))>100) throw new WC_Data_Exception('course_size','بیش از ۱۰۰ جلسه در فرم ثبت شده است.');
    $product->set_reviews_allowed(isset($_POST['sn_reviews_enabled']));
    $product->set_upsell_ids(array_values(array_filter(sn244_ids('sn_related'), static function ($id) use ($product) {
        return $id!==$product->get_id() && get_post_type($id)==='product' && get_post_status($id)==='publish';
    })));
    foreach (['format','level','support','gift','subtitle'] as $field) $product->update_meta_data('_sn_ui_'.$field,sanitize_text_field(sn244_text('sn_ui_'.$field)));
    if (!isset($_POST['sn_ui_search'])) $product->set_catalog_visibility($product->get_catalog_visibility()==='search'?'hidden':($product->get_catalog_visibility()==='visible'?'catalog':$product->get_catalog_visibility()));
    elseif ($product->get_catalog_visibility()==='catalog') $product->set_catalog_visibility('visible');
}

// Resolve only the two plugin templates the child can present within its own chrome.
function sn_course_content_file($view) {
    return dirname(__DIR__) . ($view === 'learning' ? '/course-learning.php' : '/course-detail.php');
}

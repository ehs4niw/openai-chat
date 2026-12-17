<?php
/** Native WooCommerce product editor extensions; no duplicated order/price tables. */
defined('ABSPATH') || exit;
function sn244_is_pdf_editor($tab) {return $tab==='manage-products'&&sn244_text('sn244_pdf_editor')==='1';}
function sn244_ids($key) {return array_values(array_unique(array_filter(array_map('absint',array_filter((array)($_POST[$key]??[]),'is_scalar')))));}
function sn244_date($key) {
    $raw=sn244_text($key); if($raw==='')return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,wp_timezone());
    if(!$date||$date->format('Y-m-d\TH:i')!==$raw) throw new WC_Data_Exception('sn244_date','زمان‌بندی تخفیف معتبر نیست.');
    return $date->getTimestamp();
}
function sn244_date_text($date){return $date?wp_date('Y-m-d\TH:i',$date->getTimestamp()):'';}
function sn244_commerce_validate($product,$tab,$status) {
    if(sn244_text('sn244_commerce')!=='1')return;
    if(sn244_text('sn244_complete')!=='1')throw new WC_Data_Exception('sn244_incomplete','اطلاعات فرم ناقص به سرور رسیده است.');
    if(sn244_is_pdf_editor($tab)&&(!$product->is_type('simple')||($product->get_id()&&$product->get_meta('_sn_catalog_kind')!=='pdf')))throw new WC_Data_Exception('sn244_kind','نوع محصول قابل تبدیل به PDF نیست.');
    if(!$product->is_type('simple'))return;
    $regular=wc_format_decimal(sn244_text('price'));$sale=wc_format_decimal(sn244_text('sn_sale_price'));
    if($regular!==''&&(!is_numeric($regular)||(float)$regular<0))throw new WC_Data_Exception('sn244_price','قیمت عادی معتبر نیست.');
    if($sale!==''&&($regular===''||(float)$sale<0||(float)$sale>=(float)$regular))throw new WC_Data_Exception('sn244_sale','قیمت تخفیف باید کمتر از قیمت عادی باشد.');
    $start=sn244_date('sn244_sale_from');$end=sn244_date('sn244_sale_to');
    if($start&&$end&&$start>=$end)throw new WC_Data_Exception('sn244_dates','پایان تخفیف باید بعد از شروع باشد.');
    if(($start||$end)&&$sale==='')throw new WC_Data_Exception('sn244_dates','برای زمان‌بندی، قیمت تخفیف را وارد کنید.');
    if(sn244_is_pdf_editor($tab)&&sn244_text('sn244_resource_type')==='free-book'&&$regular!=='0'&&$regular!=='0.0'&&(float)$regular!==0.0)throw new WC_Data_Exception('sn244_price','قیمت کتاب رایگان باید صفر باشد.');
    if(sn244_is_pdf_editor($tab)&&$status==='publish'){
        if($regular==='')throw new WC_Data_Exception('sn244_price','قیمت را وارد کنید؛ برای منبع رایگان صفر وارد کنید.');
        if(!sn244_text('sn_digital_file')&&!$product->get_downloads()&&empty($_FILES['sn244_pdf_upload']['name']))throw new WC_Data_Exception('sn244_file','فایل PDF الزامی است.');
    }
}
function sn244_valid_terms($ids,$taxonomy){$result=[];foreach($ids as $id){$term=get_term($id,$taxonomy);if($term&&!is_wp_error($term))$result[]=$id;}return $result;}
function sn244_system_category_ids() {
    $ids=[];foreach(['spinach-books','spinach-courses','spinach-free-courses','کتاب‌ها','دوره‌های آموزشی','دوره رایگان'] as $name){$term=get_term_by('slug',$name,'product_cat')?:get_term_by('name',$name,'product_cat');if($term&&!is_wp_error($term))$ids[]=(int)$term->term_id;}return array_unique($ids);
}
function sn244_pdf_file($product) {
    $old=array_values($product->get_downloads());$file=$old?$old[0]->get_file():'';
    $url=sn244_text('sn_digital_file');
    if($url!==''){
        $file=esc_url_raw($url,['http','https']);
        if(!$file||!preg_match('/\.pdf$/i',(string)wp_parse_url($file,PHP_URL_PATH)))throw new WC_Data_Exception('sn244_pdf','نشانی فایل PDF معتبر نیست.');
    }
    if(!empty($_FILES['sn244_pdf_upload']['name'])){
        if(!current_user_can('upload_files'))throw new WC_Data_Exception('sn244_upload','مجوز بارگذاری ندارید.');
        require_once ABSPATH.'wp-admin/includes/file.php';
        $incoming=$_FILES['sn244_pdf_upload'];
        if(!is_array($incoming)||!is_string($incoming['tmp_name']??null)||($incoming['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($incoming['tmp_name']))throw new WC_Data_Exception('sn244_upload','بارگذاری فایل ناقص است.');
        $fp=fopen($incoming['tmp_name'],'rb');$magic=$fp?fread($fp,5):'';if($fp)fclose($fp);
        if($magic!=='%PDF-')throw new WC_Data_Exception('sn244_upload','فایل PDF معتبر نیست.');
        // WooCommerce's protected downloads directory; server configuration must deny direct HTTP access.
        $filter=static function($dirs){$dirs['subdir']='/woocommerce_uploads/spinach';$dirs['path']=$dirs['basedir'].$dirs['subdir'];$dirs['url']=$dirs['baseurl'].$dirs['subdir'];return $dirs;};
        add_filter('upload_dir',$filter);
        try{$uploaded=wp_handle_upload($incoming,['test_form'=>false,'mimes'=>['pdf'=>'application/pdf'],'unique_filename_callback'=>static function($dir,$name,$ext){return wp_generate_uuid4().'.pdf';}]);}
        finally{remove_filter('upload_dir',$filter);}
        if(isset($uploaded['error'])||empty($uploaded['url']))throw new WC_Data_Exception('sn244_upload','ذخیره فایل PDF انجام نشد.');
        $file=$uploaded['url'];
    }
    if($file==='')return '';
    // Preserve download ID, hence existing WC permissions. Do not remove any other downloads from an existing product.
    $downloads=$product->get_downloads();$download=new WC_Product_Download();
    $download->set_id($old?$old[0]->get_id():wp_generate_uuid4());$download->set_name($product->get_name());$download->set_file($file);
    $downloads[$download->get_id()]=$download;
    $product->set_downloadable(true);$product->set_virtual(true);$product->set_downloads($downloads);
    return $file;
}
function sn244_commerce_apply($product,$tab,$system_term) {
    if(sn244_text('sn244_commerce')!=='1')return;
    if(isset($_POST['sn244_categories_present'])&&current_user_can('assign_product_terms')){
        $system=array_intersect($product->get_category_ids(),sn244_system_category_ids());
        $cats=sn244_valid_terms(sn244_ids('sn244_categories'),'product_cat');
        // Managed categories must not be changed by this multi-selector.
        $cats=array_diff($cats,sn244_system_category_ids());
        $product->set_category_ids(array_values(array_unique(array_merge($cats,$system,[$system_term]))));
    }
    if(isset($_POST['sn244_tags_present'])&&current_user_can('assign_product_terms'))$product->set_tag_ids(sn244_valid_terms(sn244_ids('sn244_tags'),'product_tag'));
    if(!$product->is_type('simple'))return;
    if($tab==='manage-products'){
        $product->set_sale_price(wc_format_decimal(sn244_text('sn_sale_price')));
        $vis=sn244_text('sn_visibility');if(in_array($vis,['visible','catalog','search','hidden'],true))$product->set_catalog_visibility($vis);
        $product->set_reviews_allowed(isset($_POST['sn_reviews_enabled']));
    }
    $free=$tab==='manage-courses'&&isset($_POST['sn_free_course']);
    $sale=$product->get_sale_price();
    $product->set_date_on_sale_from(!$free&&$sale!==''?sn244_date('sn244_sale_from'):null);
    $product->set_date_on_sale_to(!$free&&$sale!==''?sn244_date('sn244_sale_to'):null);
    $tax=sn244_text('sn244_tax_status');if(in_array($tax,['taxable','shipping','none'],true))$product->set_tax_status($tax);
    $tax_class=sn244_text('sn244_tax_class');$classes=array_merge([''],WC_Tax::get_tax_class_slugs());if(in_array($tax_class,$classes,true))$product->set_tax_class($tax_class);
    $product->set_purchase_note(wp_kses_post(wp_unslash(is_string($_POST['sn244_purchase_note']??null)?$_POST['sn244_purchase_note']:'')));
    $product->set_sold_individually(isset($_POST['sn244_sold_individually']));
    if($tab!=='manage-books'){
        $sku=sn244_text('sn244_sku');$owner=$sku?wc_get_product_id_by_sku($sku):0;
        if($owner&&$owner!==$product->get_id())throw new WC_Data_Exception('sn244_sku','شناسه کالا تکراری است.');
        $product->set_sku($sku);
    }
    if(isset($_POST['sn244_cross_present']))$product->set_cross_sell_ids(array_values(array_filter(sn244_ids('sn244_cross'),static function($id)use($product){return $id!==$product->get_id()&&get_post_type($id)==='product'&&get_post_status($id)==='publish';})));
    if(sn244_is_pdf_editor($tab)){
        $product->update_meta_data('_sn_catalog_kind','pdf');
        $product->update_meta_data('_sn244_resource_type',in_array(sn244_text('sn244_resource_type'),['handout','pdf','free-book'],true)?sn244_text('sn244_resource_type'):'pdf');
        $product->update_meta_data('_sn_catalog_author',sn244_text('sn_author'));
        $product->update_meta_data('_sn_catalog_pages',absint(sn244_text('sn_pages')));
        $product->set_virtual(true);$product->set_manage_stock(false);
        $product->set_slug(sanitize_title(sn244_text('sn_slug'))?:$product->get_slug());
        $file=sn244_pdf_file($product);
        if($product->get_status()==='publish'&&!$file)throw new WC_Data_Exception('sn244_file','فایل PDF برای انتشار الزامی است.');
    }
    if($product->get_downloadable()&&isset($_POST['sn244_download_controls'])){
        foreach(['limit','expiry'] as $k){$raw=sn244_text('sn244_download_'.$k);if($raw!==''&&!ctype_digit($raw))throw new WC_Data_Exception('sn244_download','محدودیت دانلود باید عدد مثبت یا خالی باشد.');$method='set_download_'.$k;$product->$method($raw===''?-1:(int)$raw);}
    }
    if($tab==='manage-courses'&&isset($_POST['sn244_package_present'])){
        $ids=sn244_text('sn_kind')==='package'?array_values(array_filter(sn244_ids('sn244_package_resources'),static function($id)use($product){return $id!==$product->get_id()&&sn244_bundle_eligible(wc_get_product($id));})):[];
        $product->update_meta_data('_sn244_package_resources',$ids);
    }
    if($tab==='manage-courses'&&sn244_core_ready()&&isset($_POST['sn244_native_teacher_present'])){
        $teachers=array_values(array_filter(sn244_ids('sn244_native_teacher'),static function($id){return get_post_type($id)==='teacher'&&get_post_status($id)==='publish';}));
        $previous=(array)$product->get_meta('_studiare_course_teachers');
        // Preserve previously assigned teachers that are not available in the selector.
        $unlisted=array_filter($previous,static function($id){return get_post_type($id)!=='teacher'||get_post_status($id)!=='publish';});
        $product->update_meta_data('_studiare_course_teachers',array_values(array_unique(array_merge(array_map('strval',$teachers),$unlisted))));
        if($teachers)$product->update_meta_data('_sn_catalog_teacher',implode('، ',array_map('get_the_title',$teachers)));
    }
}

/** Digital package contents are immutable per new order line, not inferred from later edits. */
function sn244_bundle_eligible($p){return $p&&$p->is_type('simple')&&$p->get_status()==='publish'&&$p->is_virtual()&&$p->is_downloadable()&&$p->get_downloads()&&sn243_is_library_product($p);}
function sn244_bundle_members($p){if(!$p||$p->get_meta('_sn_catalog_kind')!=='package')return [];return array_values(array_unique(array_filter(array_map('absint',(array)$p->get_meta('_sn244_package_resources')),static function($id)use($p){return $id&&$id!==$p->get_id()&&sn244_bundle_eligible(wc_get_product($id));})));}
function sn244_line_bundle_ids($item){if(!is_object($item)||!method_exists($item,'get_meta'))return [];return array_values(array_unique(array_filter(array_map('absint',(array)$item->get_meta('_sn244_bundle_snapshot',true)))));}
function sn244_snapshot_bundle($item, $product) {
    if (!$product || $product->get_meta('_sn_catalog_kind') !== 'package' || $item->meta_exists('_sn244_bundle_snapshot')) {
        return;
    }
    $item->add_meta_data('_sn244_bundle_snapshot', sn244_bundle_members($product), true);
    $item->add_meta_data('_sn_package_course_snapshot', sn_package_course_ids($product), true);
}

function sn_package_course_ids($package) {
    return array_values(array_filter(wp_parse_id_list($package->get_meta('_sn_package_courses')), static function ($id) use ($package) {
        return $id !== $package->get_id() && get_post_type($id) === 'product';
    }));
}

add_action('woocommerce_checkout_create_order_line_item', static function ($item, $key, $values) {
    sn244_snapshot_bundle($item, $values['data'] ?? null);
}, 10, 3);

add_action('woocommerce_new_order_item', static function ($item_id, $item) {
    if (!$item instanceof WC_Order_Item_Product || $item->meta_exists('_sn244_bundle_snapshot')) return;
    sn244_snapshot_bundle($item, $item->get_product());
    if ($item->meta_exists('_sn244_bundle_snapshot')) $item->save_meta_data();
}, 10, 2);

function sn_paid_line_is_active($order, $item) {
    $item_id = $item->get_id();
    if ((float) $item->get_quantity() + (float) $order->get_qty_refunded_for_item($item_id) <= 0) return false;
    $total = (float) $item->get_total();
    return $total <= 0 || (float) $order->get_total_refunded_for_item($item_id) < $total;
}

function sn244_bundle_entitlements($uid = 0) {
    return sn_package_entitlements('digital', $uid);
}

function sn_package_entitlements($kind, $uid = 0, $package_id = 0) {
    static $cache = [];
    $uid = $uid ?: get_current_user_id();
    if (!$uid) return [];
    if (isset($cache[$uid][$kind][$package_id])) return $cache[$uid][$kind][$package_id];

    $ids = [];
    foreach (sn243_paid_orders($uid) as $order) {
        if (!$order->is_paid() || (int) $order->get_customer_id() !== $uid) continue;
        if ($kind === 'digital' && !$order->is_download_permitted()) continue;
        foreach ($order->get_items() as $item) {
            if ($package_id && $package_id !== (int) $item->get_product_id()) continue;
            if (!sn_paid_line_is_active($order, $item)) continue;
            if ($kind === 'digital') {
                $ids = array_merge($ids, sn244_line_bundle_ids($item));
            } elseif ($item->meta_exists('_sn_package_course_snapshot')) {
                $ids = array_merge($ids, wp_parse_id_list($item->get_meta('_sn_package_course_snapshot', true)));
            } else {
                // Older order lines have no immutable list. Retain their former package membership behavior.
                $package = $item->get_product();
                if ($package && $package->get_status() === 'publish' && $package->get_meta('_sn_catalog_kind') === 'package') {
                    $ids = array_merge($ids, sn_package_course_ids($package));
                }
            }
        }
    }
    return $cache[$uid][$kind][$package_id] = array_values(array_unique($ids));
}

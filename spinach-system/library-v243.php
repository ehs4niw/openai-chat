<?php
defined('ABSPATH') || exit;

// Ownership is independent of the catalogue and its presentation.
function sn243_my_url($args=[]){return add_query_arg($args,spinach_system_panel_url('library'));}
function sn243_detail_url($id){return sn242_library_url(['sn_detail'=>absint($id)]);}
function sn243_claimed($id,$uid=0){$uid=$uid?:get_current_user_id();return $uid>0 && (bool)get_user_meta($uid,'_sn243_claim_'.absint($id),true);}
function sn243_claimed_ids($uid=0){$uid=$uid?:get_current_user_id();$ids=[];if(!$uid)return $ids;foreach(get_user_meta($uid) as $key=>$values){if(preg_match('/^_sn243_claim_(\d+)$/D',$key,$m)&&!empty($values[0]))$ids[]=(int)$m[1];}return array_values(array_unique($ids));}
function sn243_paid_orders($uid=0){
 static $cache=[];$uid=$uid?:get_current_user_id();if(!$uid||!function_exists('wc_get_orders'))return [];
 if(!isset($cache[$uid]))$cache[$uid]=wc_get_orders(['customer_id'=>$uid,'status'=>wc_get_is_paid_statuses(),'limit'=>-1,'orderby'=>'date','order'=>'DESC']);
 return $cache[$uid];
}
function sn243_paid_items($uid = 0) {
    static $cache = [];
    $uid = $uid ?: get_current_user_id();
    if (!$uid) return [];
    if (isset($cache[$uid])) return $cache[$uid];
    $items = [];
    foreach (sn243_paid_orders($uid) as $order) {
        if (!$order->is_paid() || (int) $order->get_customer_id() !== $uid) continue;
        foreach ($order->get_items() as $item) {
            $id = (int) $item->get_product_id();
            if (!$id || !sn_paid_line_is_active($order, $item)) continue;
            if (!isset($items[$id])) $items[$id] = ['order' => $order, 'item' => $item, 'order_ids' => []];
            $items[$id]['order_ids'][] = (int) $order->get_id();
        }
    }
    return $cache[$uid] = $items;
}
function sn243_is_library_product($product){
 return $product && (in_array($product->get_meta('_sn_catalog_kind'),['book','digital-book','pdf'],true)||has_term(['spinach-books','کتاب‌ها'],'product_cat',$product->get_id()));
}
// Do not change privileged users or replace existing roles.
function sn243_student_account($uid){
 $u=$uid===get_current_user_id()?wp_get_current_user():get_userdata($uid);if(!$u)return false;if(in_array('spinach_student',$u->roles,true))return true;
 if(!$u->roles||array_diff($u->roles,['customer','subscriber']))return false;
 $u->add_role('spinach_student');return true;
}
function sn243_is_student(){return is_user_logged_in() && spinach_system_panel()==='student';}
function sn243_claimable($r){return !empty($r['free'])&&!empty($r['digital'])&& !empty($r['claimable']);}
function sn243_action($r){
 if(!empty($r['owned'])&&!empty($r['digital'])&&empty($r['physical'])&&sn243_is_student())return ['مشاهده در منابع من',sn243_my_url(['my_kind'=>$r['kind']==='book'?'digital':$r['kind']])];
 if(sn243_claimable($r))return ['مشاهده و دریافت رایگان',sn243_detail_url($r['id'])];
 return ['مشاهده و خرید',get_permalink($r['id'])];
}
add_action('admin_post_sn243_claim',function(){
 if(!is_user_logged_in())wp_die('ابتدا وارد حساب شوید.','',['response'=>403]);$id=absint($_POST['id']??0);check_admin_referer('sn243_claim_'.$id);
 $r=sn242_resource($id);if(!$r||!sn243_claimable($r))wp_die('دریافت رایگان این منبع امکان‌پذیر نیست.','',['response'=>403]);
 if(!sn243_student_account(get_current_user_id())||spinach_system_panel()!=='student')wp_die('این عملیات فقط در حساب دانش‌آموز انجام می‌شود.','',['response'=>403]);
 $uid = get_current_user_id();
 if (!sn243_claimed($id, $uid)) {
     $lock = 'sn_claim_lock_' . $uid . '_' . $id;
     if (add_option($lock, time(), '', 'no')) {
         try {
             if (!sn243_claimed($id, $uid)) add_user_meta($uid, '_sn243_claim_' . $id, time(), true);
         } finally {
             delete_option($lock);
         }
     } elseif (!sn243_claimed($id, $uid)) {
         wp_die('درخواست دیگری در حال ثبت این منبع است. چند لحظه بعد دوباره بررسی کنید.', '', ['response'=>409]);
     }
 }
 if(!sn243_claimed($id))wp_die('ثبت منبع انجام نشد. دوباره تلاش کنید.','',['response'=>500]);
 wp_safe_redirect(sn243_my_url(['received'=>1]),303);exit;
});
// Preserve the requested free resource through the existing sign-in flow.
add_action('template_redirect',function(){
 if(($_GET['spinach_panel']??'')==='1'&&($_GET['sn_tab']??'')==='library'&&is_user_logged_in()&&spinach_system_panel()==='' ){foreach(sn243_paid_items() as $id=>$row){if(sn243_is_library_product(wc_get_product($id))||sn244_line_bundle_ids($row['item'])){sn243_student_account(get_current_user_id());break;}}}
 if(($_GET['spinach_panel']??'')==='1'&&($_GET['sn_tab']??'')==='library'&&!empty($_GET['sn_claim'])&&is_user_logged_in()){
  $id=absint($_GET['sn_claim']);$r=sn242_resource($id);wp_safe_redirect($r&&sn243_claimable($r)?sn243_detail_url($id):sn243_my_url());exit;
 }
},0);
function sn243_requires_resource_account($product) {
    return $product && (sn243_is_library_product($product) || sn244_course_kind($product));
}
function sn243_cart_has_resources(){if(!function_exists('WC')||!WC()->cart)return false;foreach(WC()->cart->get_cart() as $line){if(sn243_requires_resource_account($line['data']??null))return true;}return false;}
add_filter('woocommerce_checkout_registration_required',function($required){return $required||sn243_cart_has_resources();});
add_filter('woocommerce_checkout_registration_enabled',function($enabled){return $enabled||sn243_cart_has_resources();});
function sn243_order_enroll($order_id){if(!function_exists('wc_get_order'))return;$order=wc_get_order($order_id);if(!$order||!$order->is_paid()||!$order->get_customer_id())return;foreach($order->get_items() as $item){if(sn243_requires_resource_account($item->get_product())||sn244_line_bundle_ids($item)){sn243_student_account((int)$order->get_customer_id());break;}}}
add_action('woocommerce_payment_complete','sn243_order_enroll',20);add_action('woocommerce_order_status_processing','sn243_order_enroll',20);add_action('woocommerce_order_status_completed','sn243_order_enroll',20);
// Redirect only the authenticated owner of a paid, resource-only order. Retain the receipt for mixed orders.
add_action('template_redirect',function(){
 if(!function_exists('is_order_received_page')||!is_order_received_page()||!is_user_logged_in()||!function_exists('wc_get_order'))return;
 $id=absint(get_query_var('order-received'));$key=sn242_text($_GET['key']??'');$order=$id?wc_get_order($id):null;
 if(!$order||!$key||!hash_equals($order->get_order_key(),$key)||(int)$order->get_customer_id()!==get_current_user_id()||!$order->is_paid()||!$order->get_items()||($_GET['sn_receipt']??'')==='1')return;
 foreach($order->get_items() as $item)if(!sn243_is_library_product($item->get_product()))return;
 sn243_order_enroll($id);if(spinach_system_panel()==='student'){wp_safe_redirect(sn243_my_url(['paid_order'=>$id]),303);exit;}
},5);
add_action('woocommerce_thankyou',function($id){if(!is_user_logged_in()||!function_exists('wc_get_order'))return;$order=wc_get_order($id);if(!$order||!$order->is_paid()||(int)$order->get_customer_id()!==get_current_user_id())return;foreach($order->get_items() as $item){if(sn243_requires_resource_account($item->get_product())||sn244_line_bundle_ids($item)){echo '<p><a class="sn-button" href="'.esc_url(sn243_my_url()).'">مشاهده منابع من</a></p>';break;}}},20);

function sn243_slider_settings(){return wp_parse_args((array)get_option('sn243_slider_settings',[]),['seconds'=>5,'auto'=>true,'loop'=>true,'hover'=>true]);}
function sn243_feature_selection(){
 $rows=(array)get_option('sn242_library_featured',[]);uasort($rows,static function($a,$b){return (int)($a['order']??0)<=>(int)($b['order']??0);});$out=[];
 foreach($rows as $row){$id=absint($row['id']??0);if(!$id||isset($out[$id]))continue;$now=current_time('Y-m-d\TH:i');$active=!empty($row['active'])&&(empty($row['start'])||$row['start']<=$now)&&(empty($row['end'])||$row['end']>=$now);$out[$id]=['id'=>$id,'active'=>$active,'order'=>count($out)+1];}return $out;
}
add_action('admin_post_sn243_featured_save',function(){
 if(!current_user_can('manage_options'))wp_die('دسترسی محدود','',['response'=>403]);check_admin_referer('sn243_featured_save');
 if(($_POST['form_complete']??'')!=='1')wp_die('فرم ناقص دریافت شد. دوباره تلاش کنید.','',['response'=>400]);
 $selected=array_values(array_unique(array_filter(array_map('absint',array_filter((array)($_POST['selected']??[]),'is_scalar')))));$old=sn243_feature_selection();$rows=[];
 foreach($selected as $id){if(!sn242_feature_resource($id)&&!isset($old[$id]))continue;$rows[(string)$id]=['id'=>$id,'active'=>isset($_POST['active'][$id]),'order'=>count($rows)+1,'title'=>'','description'=>'','image'=>0,'start'=>'','end'=>''];}
 // Preserve legacy overrides for rollback only; do not use them in the new renderer.
 if(get_option('sn243_feature_backup',null)===null)add_option('sn243_feature_backup',get_option('sn242_library_featured',[]),'',false);
 update_option('sn242_library_featured',$rows,false);
 $seconds=max(2,min(60,absint($_POST['seconds']??5)));update_option('sn243_slider_settings',['seconds'=>$seconds,'auto'=>isset($_POST['auto']),'loop'=>isset($_POST['loop']),'hover'=>isset($_POST['hover'])],false);
 wp_safe_redirect(add_query_arg('saved',1,spinach_system_panel_url('library-featured')),303);exit;
});

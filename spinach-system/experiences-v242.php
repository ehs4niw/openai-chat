<?php defined('ABSPATH')||exit;
function sn242_book_product($id){if(!function_exists('wc_get_product'))return null;$p=wc_get_product($id);return $p&&(in_array($p->get_meta('_sn_catalog_kind'),['book','digital-book'],true)||has_term(['spinach-books','کتاب‌ها'],'product_cat',$id))?$p:null;}
add_action('admin_post_sn242_experience',function(){
 if(!current_user_can('manage_options'))wp_die('دسترسی محدود.','',['response'=>403]);$book=absint($_POST['book']??0);$id=absint($_POST['id']??0);check_admin_referer('sn242_experience_'.$book.'_'.$id);
 if(!sn242_book_product($book)||($id&&(get_post_type($id)!=='spinach_review'||(int)get_post_meta($id,'_sn_catalog_related_product',true)!==$book)))wp_die('کتاب یا تجربه معتبر نیست.');
 if(isset($_POST['delete'])&&$id){wp_trash_post($id);}else{
 $name=sn242_text($_POST['name']??'');$body=sanitize_textarea_field(wp_unslash(is_string($_POST['body']??null)?$_POST['body']:''));if(!$name||!$body)wp_die('نام و متن الزامی هستند.');
 $status=isset($_POST['publish'])?'publish':'draft';$rank=sn242_text($_POST['rank']??'');$track=sn242_text($_POST['track']??'');$year=sn242_text($_POST['year']??'');$rating=min(5,absint($_POST['rating']??0));
 $cover=spinach_catalog_uploads('sn_experience_cover',1);$args=['post_type'=>'spinach_review','post_title'=>$name,'post_content'=>$body,'post_status'=>$status,'menu_order'=>absint($_POST['order']??0)];if($id)$args['ID']=$id;$id=wp_insert_post(wp_slash($args),true);if(is_wp_error($id)||!$id)wp_die('ذخیره تجربه ناموفق بود.');
 update_post_meta($id,'_sn_catalog_related_product',$book);foreach(['rank'=>$rank,'track'=>$track,'year'=>$year,'rating'=>$rating] as $k=>$v)update_post_meta($id,'_sn_experience_'.$k,$v);if($rank||$track||$year||!get_post_meta($id,'_sn_catalog_context',true))update_post_meta($id,'_sn_catalog_context',wp_slash(implode(' · ',array_filter([$rank?'رتبه '.$rank:'',$track,$year]))));if($cover)set_post_thumbnail($id,$cover[0]);if(isset($_POST['clear_cover']))delete_post_thumbnail($id);
 }wp_safe_redirect(add_query_arg(['book'=>$book,'saved'=>1],spinach_system_panel_url('book-experiences')),303);exit;
});

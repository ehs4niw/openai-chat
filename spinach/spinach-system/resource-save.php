<?php
defined('ABSPATH') || exit;
add_action('admin_post_spinach_resource_save', function(){
 if(spinach_system_panel() !== 'admin' || !current_user_can('edit_posts')) wp_die('دسترسی محدود است.', '', ['response'=>403]);
 check_admin_referer('spinach_resource_save');
 $val=static function($k){return sanitize_text_field(wp_unslash(is_string($_POST[$k]??null)?$_POST[$k]:''));};
 $id=absint($val('id')); $type=$val('kind')==='textbook'?'spinach_textbook':'spinach_handout';
 if($id && (get_post_type($id)!==$type || !current_user_can('edit_post',$id))) wp_die('دسترسی محدود است.');
 sn_shop_facet_validate(); $legacy_facets=[]; foreach(sn_shop_facets() as $facet=>$label) $legacy_facets[$facet]=$id?get_post_meta($id,'_sn_catalog_'.$facet,true):'';
 $status=$val('status')==='publish'?'publish':'draft';
 if($status==='publish'&&!current_user_can('publish_posts')) wp_die('دسترسی انتشار ندارید.');
 if(!$val('title')) wp_die('عنوان را وارد کنید.', '', ['back_link'=>true]);
 $file=$id?get_post_meta($id,'_sn_catalog_file',true):'';
 if(!empty($_FILES['resource_pdf']['name'])){
  if(!current_user_can('upload_files')) wp_die('دسترسی آپلود ندارید.');
  require_once ABSPATH.'wp-admin/includes/file.php';
  $upload=wp_handle_upload($_FILES['resource_pdf'],['test_form'=>false,'mimes'=>['pdf'=>'application/pdf']]);
  if(isset($upload['error'])) wp_die(esc_html($upload['error']),'',['back_link'=>true]);
  $file=$upload['url'];
 }
 if($val('file')) $file=esc_url_raw($val('file'),['http','https']);
 if($status==='publish'&&!$file) wp_die('فایل PDF یا نشانی آن الزامی است.','',['back_link'=>true]);
 if(!empty($_FILES['sn_cover']['name'][0])&&!current_user_can('upload_files')) wp_die('دسترسی آپلود ندارید.');
 $cover=spinach_catalog_uploads('sn_cover',1);
 $result=wp_insert_post(wp_slash(['ID'=>$id,'post_type'=>$type,'post_title'=>$val('title'),'post_content'=>sanitize_textarea_field(wp_unslash($_POST['content']??'')),'post_status'=>$status]),true);
 if(is_wp_error($result)||!$result) wp_die('ذخیره انجام نشد.');
 sn_shop_facet_save($result,$legacy_facets);
 foreach(['track','year','resource_kind'] as $k) update_post_meta($result,'_sn_catalog_'.$k,$val($k));
 update_post_meta($result,'_sn_catalog_file',$file); if($cover) set_post_thumbnail($result,$cover[0]);
 wp_safe_redirect(add_query_arg(['saved'=>1,'edit'=>$result],spinach_system_panel_url($type==='spinach_textbook'?'manage-textbooks':'manage-handouts')),303); exit;
});

add_action('admin_post_spinach_resource_delete',function(){
 $id=absint($_POST['id']??0); $type=get_post_type($id);
 if(spinach_system_panel()!=='admin'||!in_array($type,['spinach_textbook','spinach_handout'],true)||!current_user_can('delete_post',$id)) wp_die('دسترسی محدود است.', '', ['response'=>403]);
 check_admin_referer('spinach_resource_delete_'.$id);
 if(!wp_trash_post($id)) wp_die('حذف انجام نشد.');
 wp_safe_redirect(add_query_arg('saved',1,spinach_system_panel_url($type==='spinach_textbook'?'manage-textbooks':'manage-handouts')),303); exit;
});

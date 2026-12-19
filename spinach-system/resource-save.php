<?php
defined('ABSPATH') || exit;
add_action('admin_post_spinach_resource_save', function(){
 if(spinach_system_panel() !== 'admin' || !current_user_can('edit_posts')) wp_die('دسترسی محدود است.', '', ['response'=>403]);
 check_admin_referer('spinach_resource_save');
 $val=static function($k){return sanitize_text_field(wp_unslash(is_string($_POST[$k]??null)?$_POST[$k]:''));};
 $id=absint($val('id')); $type=$val('kind')==='textbook'?'spinach_textbook':'spinach_handout';
 if($id && (get_post_type($id)!==$type || !current_user_can('edit_post',$id))) wp_die('دسترسی محدود است.');
 sn_shop_facet_validate(); $legacy_facets=[]; foreach(sn_shop_facets() as $facet=>$label) $legacy_facets[$facet]=$id?get_post_meta($id,'_sn_catalog_'.$facet,true):'';
 $status=$type==='spinach_handout' && in_array($val('status'),['publish','draft','private','pending'],true)?$val('status'):($val('status')==='publish'?'publish':'draft');
 if(in_array($status,['publish','private'],true)&&!current_user_can('publish_posts')) wp_die('دسترسی انتشار ندارید.');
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
 sn_shop_facet_save($result,$legacy_facets); if($type==='spinach_textbook')sn27_save_specs($result,'textbook');
 foreach(['year','resource_kind'] as $k) update_post_meta($result,'_sn_catalog_'.$k,$val($k));
 if($type==='spinach_handout'&&isset($_POST['resource_author']))update_post_meta($result,'_sn_catalog_author',$val('resource_author'));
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

// Download-request telemetry: only published, unprotected library resources; no user data is collected.
function sn_library_count_download(){
 $id=absint($_POST['resource']??0);
 if(!wp_verify_nonce(sn_oc_text('token'),'sn_library_download_'.$id))wp_send_json_error(null,403);
 $p=get_post($id);if(!$p||$p->post_type!=='spinach_handout'||$p->post_status!=='publish'||post_password_required($p)||!get_post_meta($id,'_sn_catalog_file',true))wp_send_json_error(null,404);
 $key='_sn_catalog_download_requests';
 // Increment the real counter (best effort; a direct PDF download still works without JavaScript).
 for($n=0;$n<3;$n++){
  $old=get_post_meta($id,$key,true);
  if($old===''){if(add_post_meta($id,$key,1,true))break;}
  elseif(update_post_meta($id,$key,(int)$old+1,$old))break;
 }
 wp_send_json_success();
}
add_action('wp_ajax_sn_library_download','sn_library_count_download');
add_action('wp_ajax_nopriv_sn_library_download','sn_library_count_download');

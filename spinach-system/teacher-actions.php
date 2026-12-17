<?php defined('ABSPATH')||exit;
function sn_oc_save_teacher_account(){
    $id=absint($_POST['teacher_id']??0);
    if(!current_user_can('manage_options') || !current_user_can($id?'edit_user':'create_users',$id)) return new WP_Error('permission','دسترسی کافی ندارید.');
    if(!wp_verify_nonce(sn_oc_text('_wpnonce'),'sn_oc_teacher_save_'.$id)) return new WP_Error('nonce','اعتبار فرم پایان یافته است.');
    if($id){ $u=get_userdata($id); if(!$u||!in_array('spinach_teacher',$u->roles,true)||in_array('administrator',$u->roles,true)) return new WP_Error('role','حساب استاد معتبر نیست.'); }
    $first=sn_oc_text('first_name');$last=sn_oc_text('last_name');$email=sanitize_email(sn_oc_text('email'));$login=sanitize_user(sn_oc_text('login'),true);$password=is_string($_POST['password']??null)?wp_unslash($_POST['password']):'';
    if(!$first||!$last||!is_email($email)||(!$id&&(!$login||strlen($password)<12))||($password!==''&&strlen($password)<12)) return new WP_Error('validation','نام، نام خانوادگی، ایمیل معتبر و رمز حداقل ۱۲ کاراکتری لازم است.');
    $photo=isset($_FILES['teacher_photo'])&&is_array($_FILES['teacher_photo'])?$_FILES['teacher_photo']:null;
    $has_photo=$photo&&($photo['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if($has_photo){
        if(!current_user_can('upload_files')||($photo['error']??null)!==UPLOAD_ERR_OK||!is_string($photo['tmp_name']??null)||!is_uploaded_file($photo['tmp_name'])||($photo['size']??0)>5*MB_IN_BYTES||!in_array(wp_get_image_mime($photo['tmp_name']),['image/jpeg','image/png','image/webp'],true))return new WP_Error('photo','تصویر معتبر JPG، PNG یا WebP تا ۵ مگابایت انتخاب کنید.');
    }
    $data=['first_name'=>$first,'last_name'=>$last,'display_name'=>$first.' '.$last,'user_email'=>$email];
    if($password!=='')$data['user_pass']=$password;
    if($id){$data['ID']=$id;$result=wp_update_user($data);}else{$data['user_login']=$login;$data['role']='spinach_teacher';$result=wp_insert_user($data);}
    if(is_wp_error($result))return $result;
    update_user_meta($result,'billing_phone',sn_oc_text('phone'));update_user_meta($result,'_sn_oc_subjects',sn_oc_text('subjects'));
    if($id)update_user_meta($result,'_sn_oc_teacher_disabled',sn_oc_text('disabled')==='1'?1:0);
    $warning='';
    if($has_photo){
        require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
        $uploaded=media_handle_upload('teacher_photo',0,[],['test_form'=>false,'mimes'=>['jpg|jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp']]);
        if(is_wp_error($uploaded))$warning='حساب استاد ذخیره شد، ولی تصویر بارگذاری نشد؛ از مدیریت استادان دوباره بارگذاری کنید.';else update_user_meta($result,'_sn_oc_teacher_photo',$uploaded);
    }
    if (sn_oc_text('sn_studiare_profile') === '1') {
        $profile = sn_studiare_sync_teacher((int) $result);
        if (is_wp_error($profile)) $warning = trim($warning . ' ' . $profile->get_error_message());
    }
    return ['id'=>(int)$result,'name'=>$first.' '.$last,'warning'=>$warning];
}
add_action('wp_ajax_sn_oc_teacher_save',function(){ $result=sn_oc_save_teacher_account(); if(is_wp_error($result))wp_send_json_error(['message'=>$result->get_error_message()],400);wp_send_json_success($result); });
add_action('admin_post_sn_oc_teacher_save',function(){ $result=sn_oc_save_teacher_account(); if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true,'response'=>400]);wp_safe_redirect(add_query_arg(['saved'=>1,'teacher_warning'=>$result['warning']?1:0],spinach_system_panel_url('class-teachers')),303);exit; });

function sn_oc_teacher_avatar($id,$size=36){$photo=(int)get_user_meta($id,'_sn_oc_teacher_photo',true);if($photo){$img=wp_get_attachment_image($photo,[$size,$size],false,['class'=>'avatar','alt'=>'']);if($img)return $img;}return get_avatar($id,$size);}

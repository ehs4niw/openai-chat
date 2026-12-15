<?php
defined('ABSPATH') || exit;
add_action('init',function(){ if(!get_role('spinach_teacher')) add_role('spinach_teacher','استاد اسپیناچ',['read'=>true]); });
function sn_oc_student($id){$u=get_userdata($id);return $u && in_array('spinach_student',$u->roles,true);}
function sn_oc_teacher($id){$u=get_userdata($id);return $u && in_array('spinach_teacher',$u->roles,true);}
function sn_oc_class($id){$p=get_post($id);return $p && $p->post_type==='spinach_class' && $p->post_status==='publish'?$p:null;}
function sn_oc_members($id){return array_values(array_unique(array_filter(array_map('absint',(array)get_post_meta($id,'_sn_oc_students',true)))));}
function sn_oc_manage($id){return current_user_can('manage_options') || (sn_oc_teacher(get_current_user_id()) && (int)get_post_meta($id,'_sn_oc_teacher',true)===get_current_user_id());}
function sn_oc_access($id){return sn_oc_manage($id) || (sn_oc_student(get_current_user_id()) && in_array(get_current_user_id(),sn_oc_members($id),true));}
function sn_oc_fail(){wp_die('دسترسی محدود یا اطلاعات نامعتبر است.','',['response'=>403]);}
function sn_oc_text($k){return sanitize_text_field(wp_unslash(is_string($_POST[$k]??null)?$_POST[$k]:''));}
function sn_oc_back($id=0,$args=[]){wp_safe_redirect(add_query_arg($args+($id?['class_id'=>$id]:[]),spinach_system_panel_url(current_user_can('manage_options')?'manage-classes':'live')),303);exit;}
function sn_oc_form($action,$id=0){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field($action.'_'.$id);echo '<input type="hidden" name="action" value="'.esc_attr($action).'"><input type="hidden" name="id" value="'.esc_attr($id).'">';}
add_action('admin_post_sn_oc_save',function(){
 if(!current_user_can('manage_options'))sn_oc_fail();$id=absint($_POST['id']??0);check_admin_referer('sn_oc_save_'.$id);if($id&&!sn_oc_class($id))sn_oc_fail();
 if (sn_oc_text('roster_complete') !== '1') wp_die('فهرست ناقص دریافت شد. محدودیت تعداد ورودی‌های سرور را بررسی کنید.', '', ['response'=>400]);
 $title=sn_oc_text('title');$teacher=absint($_POST['teacher']??0);$link=esc_url_raw(sn_oc_text('join'),['https','http']);if(!$title||!sn_oc_teacher($teacher)||!wp_http_validate_url($link))wp_die('عنوان، استاد و لینک معتبر الزامی است.');
 $start=sn_oc_text('start'); if($start!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D',$start) || strtotime($start)===false)) wp_die('زمان شروع معتبر نیست.');
 $needs_approval = !$id || (int) get_post_meta($id, '_sn_oc_teacher', true) !== $teacher
    || get_post_meta($id, 'spinach_class_join', true) !== $link;
 $p=['post_type'=>'spinach_class','post_status'=>'publish','post_title'=>$title];if($id)$p['ID']=$id;$id=wp_insert_post($p,true);if(is_wp_error($id))wp_die(esc_html($id->get_error_message()));
 $students=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['students']??[])),'sn_oc_student')));
 if ($needs_approval) {
    update_post_meta($id, '_sn_oc_active', 0);
    update_post_meta($id, '_sn_oc_approval', 'pending');
    delete_post_meta($id, '_sn_oc_approved_at');
    delete_post_meta($id, '_sn_oc_approved_by');
 }
 update_post_meta($id,'_sn_oc_students',$students);update_post_meta($id,'_sn_oc_teacher',$teacher);update_post_meta($id,'spinach_class_teacher',get_userdata($teacher)->display_name);update_post_meta($id,'spinach_class_join',$link);
 if(isset($_POST['start'])) update_post_meta($id,'spinach_class_start',$start);
 foreach(['subject','grade'] as $k)update_post_meta($id,'_sn_oc_'.$k,sn_oc_text($k));sn_oc_back(0,['saved'=>1]);
});
add_action('admin_post_sn_oc_toggle',function(){ $id=absint($_POST['id']??0);check_admin_referer('sn_oc_toggle_'.$id);if(!sn_oc_class($id)||!sn_oc_manage($id)||sn_oc_pending($id))sn_oc_fail();update_post_meta($id,'_sn_oc_active',empty(get_post_meta($id,'_sn_oc_active',true))?1:0);sn_oc_back(); });
add_action('admin_post_sn_oc_join',function(){ $id=absint($_POST['id']??0);check_admin_referer('sn_oc_join_'.$id);if(!sn_oc_class($id)||!sn_oc_access($id)||sn_oc_pending($id)||(!sn_oc_manage($id)&&!get_post_meta($id,'_sn_oc_active',true)))sn_oc_fail();$url=get_post_meta($id,'spinach_class_join',true);if(!wp_http_validate_url($url))wp_die('لینک معتبر ثبت نشده است.');nocache_headers();wp_redirect($url,303);exit; });
function sn_oc_statuses(){return ['present'=>'حاضر','absent'=>'غایب','late'=>'تأخیر','excused'=>'غیبت موجه'];}
function sn_oc_sessions($id){$sessions=[];foreach(get_post_meta($id) as $key=>$value){if(preg_match('/^_sn_oc_att_(\d+)$/D',$key,$m))$sessions[]=(int)$m[1];}sort($sessions,SORT_NUMERIC);return $sessions;}
function sn_oc_valid_date($date){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d && $d->format('Y-m-d')===$date;}
function sn_oc_record($id,$session){$r=get_post_meta($id,'_sn_oc_att_'.$session,true);return is_array($r)?$r:[];}
add_action('admin_post_sn_oc_att',function(){ $id=absint($_POST['id']??0);check_admin_referer('sn_oc_att_'.$id);if(!sn_oc_class($id)||!sn_oc_manage($id))sn_oc_fail();$n=absint($_POST['session']??0);$date=sn_oc_text('date');if(!$n||$n>9999||!sn_oc_valid_date($date))wp_die('شماره و تاریخ جلسه را وارد کنید.');$old=sn_oc_record($id,$n);$members=array_unique(array_merge(sn_oc_members($id),array_map('absint',array_keys($old['rows']??[]))));$rows=[];foreach($members as $u){$s=$_POST['status'][$u]??'';if(is_string($s)&&isset(sn_oc_statuses()[$s]))$rows[$u]=$s;elseif(isset($old['rows'][$u]))$rows[$u]=$old['rows'][$u];else wp_die('وضعیت همه دانش‌آموزان را مشخص کنید.');}update_post_meta($id,'_sn_oc_att_'.$n,['date'=>$date,'by'=>get_current_user_id(),'rows'=>$rows]);sn_oc_back($id,['attendance'=>1,'session'=>$n,'saved'=>1]); });

require_once __DIR__.'/attendance-export.php';

// Existing classes predate the approval workflow. Preserve their access settings.
function sn_oc_pending($id) {
    return get_post_meta($id, '_sn_oc_approval', true) === 'pending';
}

add_action('admin_post_sn_oc_approve', function () {
    $id = absint($_POST['id'] ?? 0);
    check_admin_referer('sn_oc_approve_'.$id);
    if (!sn_oc_class($id) || !sn_oc_teacher(get_current_user_id()) ||
        (int) get_post_meta($id, '_sn_oc_teacher', true) !== get_current_user_id()) sn_oc_fail();
    if (sn_oc_pending($id)) {
        update_post_meta($id, '_sn_oc_approval', 'approved', 'pending');
        update_post_meta($id, '_sn_oc_approved_by', get_current_user_id());
        update_post_meta($id, '_sn_oc_approved_at', time());
    }
    sn_oc_back(0, ['saved'=>1]);
});


// Expand a selection once. The normal save handler verifies each student again.
add_action('wp_ajax_sn_oc_buyers', function () {
    if (!current_user_can('manage_options')) sn_oc_fail();
    check_ajax_referer('sn_oc_buyers');
    $course = absint(sn_oc_text('course'));
    if (!function_exists('wc_customer_bought_product') || !$course ||
        get_post_type($course) !== 'product' || get_post_status($course) !== 'publish' ||
        (!in_array(get_post_meta($course, '_sn_catalog_kind', true), ['course','package'], true) &&
        !has_term(['spinach-courses','spinach-free-courses'], 'product_cat', $course))) sn_oc_fail();
    $ids = [];
    foreach (get_users(['role'=>'spinach_student','fields'=>['ID','user_email']]) as $student) {
        if (wc_customer_bought_product($student->user_email, $student->ID, $course)) $ids[] = (int)$student->ID;
    }
    wp_send_json_success($ids);
});

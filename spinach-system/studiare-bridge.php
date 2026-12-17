<?php
/** Integration against Studiare 13.4 / Studiare Core 13.4, inspected in the supplied archive.
 * No vendor theme functions, demo database, or global option import. WooCommerce owns products and orders.
 * Spinach retains its own access rules, stable lesson keys, and specialized metadata.
 */
defined('ABSPATH') || exit;

function sn244_core_ready() {
    return class_exists('Studiare_Core') && class_exists('Studiare_Studi_Lesson') && post_type_exists('studi_lesson');
}
function sn244_course_kind($p) {
    return in_array($p->get_meta('_sn_catalog_kind'), ['course','package'], true);
}
function sn244_text($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
}
function sn244_native_lesson_valid($id,$product_id,$key) {
    $p = get_post($id);
    return $p && $p->post_type === 'studi_lesson' && $p->post_status === 'private' && (int)$p->post_parent === (int)$product_id && (string)get_post_meta($id,'_sn244_lesson_key',true) === (string)$key && (int)get_post_meta($id,'_sn244_owner',true) === (int)$product_id;
}
function sn244_native_lesson_payload($row,$previous=[]) {
    $video=esc_url_raw($row['video']??'', ['http','https']);
    $resource=esc_url_raw($row['resource']??'', ['http','https']);
    // Do not publish a lesson post. Only the explicitly approved sample video is public in Spinach.
    return array_replace(is_array($previous)?$previous:[],[
        'lesson_title'=>sanitize_text_field($row['title']??''),
        'lesson_subtitle'=>sanitize_text_field($row['duration']??''),
        'badge'=>$video?'video':'lecture', 'lesson_video'=>$video,
        'preview_video'=>!empty($row['preview'])?$video:'',
        'private_lesson'=>'lesson_protected', 'sc_file_type'=>$resource?'external':'none',
        'sc_simple_link'=>$resource, 'sc_download_access'=>'protected_dl','sc_pls'=>'on',
        'enable_lesson_schedule'=>'',
    ]);
}
function sn244_bridge_group_ids($groups) {
    $ids=[]; foreach((array)$groups as $g) if(is_array($g)) foreach((array)($g['lessons_list']??[]) as $id) if(absint($id)) $ids[]=absint($id);
    return array_values(array_unique($ids));
}
function sn244_sync_studiare($product) {
    if (!sn244_core_ready() || !sn244_course_kind($product)) return new WP_Error('core','Studiare Core فعال نیست یا محصول دوره نیست.');
    $pid=$product->get_id();
    if (!$pid || !current_user_can('manage_options') || !current_user_can('edit_post',$pid) || !current_user_can('edit_posts')) return new WP_Error('permission','دسترسی همگام‌سازی وجود ندارد.');
    $lock='sn244_sync_lock_'.$pid;
    if (!add_option($lock,time(),'','no')) return new WP_Error('locked','همگام‌سازی دیگری در جریان است. اگر اجرای قبلی قطع شده، مدیر فنی قفل را بررسی کند.');
    try {
        $raw_map=$product->get_meta('_sn244_native_lesson_map');$map=is_array($raw_map)?$raw_map:[];
        $old_groups=$product->get_meta('lessons_group');
        $owned_ids=array_map('absint',array_values($map));
        // Never overwrite an independent Studiare curriculum.
        if (array_diff(sn244_bridge_group_ids($old_groups),$owned_ids)) return new WP_Error('foreign','این محصول از قبل فصل‌بندی مستقل استادیار دارد؛ برای جلوگیری از حذف محتوا همگام‌سازی متوقف شد.');
        foreach ($map as $key=>$id) {
            if (!sn244_native_lesson_valid($id,$pid,$key) || !current_user_can('edit_post',$id)) return new WP_Error('foreign','یکی از درس‌های متصل تغییر مالکیت یا وضعیت داده است.');
        }
        $product->update_meta_data('_sn244_native_ready','no'); $product->save_meta_data();
        $rows=(array)$product->get_meta('_sn_course_lessons'); $groups=[]; $count=0;
        foreach ($rows as $key=>$row) {
            if (!is_array($row) || empty($row['title'])) continue;
            $key=(string)$key; $id=absint($map[$key]??0);
            if (!$id) {
                // Recover a previously inserted owned record after an interrupted request.
                $found=get_posts(['post_type'=>'studi_lesson','post_status'=>'private','post_parent'=>$pid,'numberposts'=>2,'fields'=>'ids','meta_query'=>[['key'=>'_sn244_owner','value'=>$pid],['key'=>'_sn244_lesson_key','value'=>$key]]]);
                if (count($found)>1) return new WP_Error('duplicate','بیش از یک رکورد برای یک درس یافت شد.');
                $id=absint($found[0]??0);
                if ($id && (!sn244_native_lesson_valid($id,$pid,$key)||!current_user_can('edit_post',$id))) return new WP_Error('permission','رکورد بازیابی‌شده قابل ویرایش نیست.');
            }
            $post=['post_type'=>'studi_lesson','post_status'=>'private','post_parent'=>$pid,'post_title'=>sanitize_text_field($row['title']),'post_content'=>sanitize_textarea_field($row['notes']??'')];
            if($id) $post['ID']=$id; else $post['meta_input']=['_sn244_owner'=>$pid,'_sn244_lesson_key'=>$key];
            $result=wp_insert_post(wp_slash($post),true);
            if (is_wp_error($result)||!$result) return new WP_Error('save','ذخیره درس استادیار انجام نشد. داده اسپیناچ محفوظ است.');
            $id=(int)$result;
            $old=(array)get_post_meta($id,'lesson_data',true);
            $payload=[sn244_native_lesson_payload($row,$old[0]??[])];
            update_post_meta($id,'lesson_data',wp_slash($payload));
            if (get_post_meta($id,'lesson_data',true)!=$payload) return new WP_Error('meta','ذخیره اطلاعات درس استادیار تایید نشد.');
            $map[$key]=$id;
            $product->update_meta_data('_sn244_native_lesson_map',$map); $product->save_meta_data();
            $chapter=trim((string)($row['chapter']??''));
            // Preserve consecutive order, including repeated chapter names.
            $last=count($groups)-1;
            if ($last<0 || $groups[$last]['title']!==$chapter) {
                $groups[]=['title'=>$chapter,'lessons_list'=>[],'section_number'=>(string)(count($groups)+1),'section_num_title'=>'فصل','list_open_situ'=>'','sc_course_section_unique_id'=>'sn244_'.substr(hash('sha256',$pid.':'.$key),0,16)];
                $last=count($groups)-1;
            }
            $groups[$last]['lessons_list'][]=(string)$id; $count++;
        }
        $product->update_meta_data('lessons_group',$groups);
        $product->update_meta_data('_studiare_course','yes');
        $duration=0;foreach($rows as $row) $duration+=max(0,(int)($row['duration']??0));
        if ($duration) $product->update_meta_data('_studiare_course_duration',$duration.' دقیقه');
        else $product->delete_meta_data('_studiare_course_duration');
        $product->update_meta_data('_sn244_native_ready','yes');
        $product->update_meta_data('_sn244_native_synced_at',time());
        $product->save_meta_data();
        return $count;
    } catch (Throwable $e) {
        return new WP_Error('save','خطا در اتصال استادیار؛ اطلاعات اصلی اسپیناچ محفوظ است.');
    } finally { delete_option($lock); }
}
// Mapped native records supply shared content; stable Spinach keys, specialized fields and the access guard remain unchanged.
function sn244_native_lessons($product,$fallback) {
    if (!sn244_core_ready() || $product->get_meta('_sn244_native_ready')!=='yes') return $fallback;
    $raw_map=$product->get_meta('_sn244_native_lesson_map');$map=is_array($raw_map)?$raw_map:[];
    $groups=(array)$product->get_meta('lessons_group'); $result=[]; $seen=[];
    foreach($groups as $g) {
        if(!is_array($g)) return $fallback;
        foreach((array)($g['lessons_list']??[]) as $id) {
            $id=absint($id);$key=array_search($id,array_map('absint',$map),true);
            if($key===false||isset($seen[$key])||!isset($fallback[$key])||!sn244_native_lesson_valid($id,$product->get_id(),$key)) return $fallback;
            $data=get_post_meta($id,'lesson_data',true);$native=$data[0]??null;
            // The supported subset is the private lesson model managed by Spinach. Unsupported external schedules remain outside this bridge.
            if(!is_array($native)||!in_array($native['private_lesson']??'',['lesson_protected','on'],true)||!empty($native['enable_lesson_schedule'])) return $fallback;
            $row=$fallback[$key];
            $row['chapter']=sanitize_text_field($g['title']??'');
            $row['title']=sanitize_text_field($native['lesson_title']??$row['title']);
            $row['video']=esc_url_raw($native['lesson_video']??'', ['http','https']);
            $row['resource']=($native['sc_file_type']??'')==='external'?esc_url_raw($native['sc_simple_link']??'', ['http','https']):'';
            // Never elevate an exclusive lesson to a public sample through native metadata.
            $row['preview']=!empty($row['preview'])&&$row['video']!==''&&($native['preview_video']??'')===$row['video']?'1':'';
            $row['notes']=get_post_field('post_content',$id);
            $result[$key]=$row;$seen[$key]=true;
        }
    }
    return count($result)===count($fallback)?$result:$fallback;
}
function sn244_after_product_save($p,$tab) {
    if($tab!=='manage-courses'||!sn244_course_kind($p))return '';
    if(!sn244_core_ready())return '';
    // Existing native courses with independent content are never adopted silently.
    if(isset($_POST['sn244_native_present'])&&sn244_text('sn244_enable_native')!=='1'){$p->update_meta_data('_sn244_native_enabled','no');$p->update_meta_data('_sn244_native_ready','no');$p->save_meta_data();return '';}
    if(sn244_text('sn244_enable_native')!=='1'&&$p->get_meta('_sn244_native_enabled')!=='yes')return '';
    $p->update_meta_data('_sn244_native_enabled','yes');$p->save_meta_data();
    $r=sn244_sync_studiare($p);
    return is_wp_error($r)?'failed':'ok';
}
add_action('admin_post_sn244_sync_course',function(){
    $id=absint($_POST['product_id']??0);
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id))wp_die('دسترسی محدود است.','',['response'=>403]);
    check_admin_referer('sn244_sync_course_'.$id);
    $p=function_exists('wc_get_product')?wc_get_product($id):false;
    if(!$p||!sn244_course_kind($p))wp_die('دوره معتبر نیست.','',['response'=>400]);
    $r=sn244_sync_studiare($p);
    if(!is_wp_error($r)){$p->update_meta_data('_sn244_native_enabled','yes');$p->save_meta_data();}
    $url=add_query_arg(['edit'=>$id,'sn244_sync'=>is_wp_error($r)?'failed':'ok'],spinach_system_panel_url('manage-courses'));
    wp_safe_redirect($url,303);exit;
});

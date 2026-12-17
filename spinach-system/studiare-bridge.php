<?php
/** Integration against Studiare 13.4 / Studiare Core 13.4, inspected in the supplied archive.
 * No vendor theme functions, demo database, or global option import. WooCommerce owns products and orders.
 * Spinach retains its own access rules, stable lesson keys, and specialized metadata.
 */
defined('ABSPATH') || exit;

function sn244_core_ready() {
    return class_exists('Studiare_Core') && class_exists('Studiare_Studi_Lesson') && post_type_exists('studi_lesson');
}
function sn_is_native_course($id) {
    return get_post_meta($id, '_studiare_course', true) === 'yes' && get_post_type($id) === 'product';
}

function sn244_course_kind($p) {
    $kind = $p->get_meta('_sn_catalog_kind');
    return $kind === '' ? sn_is_native_course($p->get_id()) : in_array($kind, ['course','package'], true);
}

function sn_unmanaged_curriculum($product) {
    return $product && sn244_core_ready() && sn_is_native_course($product->get_id()) &&
        $product->get_meta('lessons_group') && !$product->get_meta('_sn244_native_lesson_map');
}

function sn_native_curriculum_revision($product) {
    $groups = $product->get_meta('lessons_group');
    $revision = [$groups, $product->get_meta('_studiare_course_teachers')];
    foreach (sn244_bridge_group_ids($groups) as $id) {
        $revision[] = [get_post_status($id), wp_get_post_parent_id($id), get_post_field('post_title',$id,'raw'),
            get_post_field('post_content',$id,'raw'), get_post_meta($id,'lesson_data',true)];
    }
    return hash('sha256', serialize($revision));
}
function sn244_text($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
}
function sn244_native_lesson_valid($id,$product_id,$key) {
    $p = get_post($id);
    return $p && $p->post_type === 'studi_lesson' && in_array($p->post_status, ['private', 'publish'], true) && (int)$p->post_parent === (int)$product_id && (string)get_post_meta($id,'_sn244_lesson_key',true) === (string)$key && (int)get_post_meta($id,'_sn244_owner',true) === (int)$product_id;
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
        'enable_lesson_schedule'=>!empty($row['available_date']) || !empty($row['available_after_days']) ? 'on' : '',
        'lesson_available_date'=>$row['available_date'] ?? '',
        'lesson_available_after_days'=>(string) ($row['available_after_days'] ?? ''),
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
        $previous_sections = [];
        foreach ((array) $old_groups as $group) {
            if (!is_array($group)) continue;
            $first = absint($group['lessons_list'][0] ?? 0);
            if ($first) $previous_sections[$first] = $group;
        }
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
            $post=['post_type'=>'studi_lesson','post_status'=>$id ? get_post_status($id) : 'private','post_parent'=>$pid,'post_title'=>sanitize_text_field($row['title']),'post_content'=>sanitize_textarea_field($row['notes']??'')];
            if($id) $post['ID']=$id; else $post['meta_input']=['_sn244_owner'=>$pid,'_sn244_lesson_key'=>$key];
            $result=$id ? wp_update_post(wp_slash($post), true) : wp_insert_post(wp_slash($post), true);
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
                $section = $previous_sections[$id] ?? ['section_num_title'=>'فصل','list_open_situ'=>'','sc_course_section_unique_id'=>'sn244_'.substr(hash('sha256',$pid.':'.$key),0,16)];
                $groups[] = array_replace($section, ['title'=>$chapter,'lessons_list'=>[],'section_number'=>(string)(count($groups)+1)]);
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
    if (!sn244_core_ready()) return $fallback;
    if (sn_unmanaged_curriculum($product)) {
        $plan = sn_studiare_curriculum_plan($product, false);
        return is_wp_error($plan) ? [] : $plan['lessons'];
    }
    if ($product->get_meta('_sn244_native_ready') !== 'yes') return $fallback;
    $raw_map=$product->get_meta('_sn244_native_lesson_map');$map=is_array($raw_map)?$raw_map:[];
    $groups=(array)$product->get_meta('lessons_group'); $result=[]; $seen=[];
    foreach($groups as $g) {
        if(!is_array($g)) return [];
        foreach((array)($g['lessons_list']??[]) as $id) {
            $id=absint($id);$key=array_search($id,array_map('absint',$map),true);
            if($key===false||isset($seen[$key])||!isset($fallback[$key])||!sn244_native_lesson_valid($id,$product->get_id(),$key)) continue;
            $data=get_post_meta($id,'lesson_data',true);$native=$data[0]??null;
            // The connected lesson still uses the native buyer-only privacy setting.
            if(!is_array($native)||!in_array($native['private_lesson']??'',['lesson_protected','on'],true)) continue;
            $schedule = sn_studiare_lesson_schedule($native);
            // Invalid native values must never turn a scheduled session into an unlocked one.
            $row = array_replace($fallback[$key], $schedule ?? ['available_date'=>'invalid']);
            $row['chapter']=sanitize_text_field($g['title']??'');
            $row['title']=sanitize_text_field($native['lesson_title']??$row['title']);
            $row['video']=esc_url_raw($native['lesson_video']??'', ['http','https']);
            $row['resource']=($native['sc_file_type']??'')==='external'?esc_url_raw($native['sc_simple_link']??'', ['http','https']):'';
            // Never elevate an exclusive lesson to a public sample through native metadata.
            $row['preview']=!empty($row['preview'])&&$row['video']!==''&&($native['preview_video']??'')===$row['video']?'1':'';
            $row['notes']=get_post_field('post_content',$id,'raw');
            $result[$key]=$row;$seen[$key]=true;
        }
    }
    return $result;
}
function sn244_after_product_save($p,$tab) {
    if($tab!=='manage-courses'||!sn244_course_kind($p))return '';
    if(!sn244_core_ready() || sn_unmanaged_curriculum($p))return '';
    // Existing native courses with independent content are never adopted silently.
    $connected = (bool) $p->get_meta('_sn244_native_lesson_map');
    $new = absint(sn244_text('id')) === 0;
    $selected = sn244_text('sn244_enable_native') === '1';
    if (!$connected && !$new && !$selected && isset($_POST['sn244_native_present'])) {
        $p->update_meta_data('_sn244_native_enabled','no');
        $p->save_meta_data();
        return '';
    }
    if (!$connected && !$new && !$selected && $p->get_meta('_sn244_native_enabled') !== 'yes') return '';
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
    if (sn_unmanaged_curriculum($p)) wp_die('ابتدا پیش‌نمایش انتقال را بررسی و تأیید کنید.', '', ['response'=>409]);
    $r=sn244_sync_studiare($p);
    if(!is_wp_error($r)){$p->update_meta_data('_sn244_native_enabled','yes');$p->save_meta_data();}
    $url=add_query_arg(['edit'=>$id,'sn244_sync'=>is_wp_error($r)?'failed':'ok'],spinach_system_panel_url('manage-courses'));
    wp_safe_redirect($url,303);exit;
});

function sn_studiare_can_import($product) {
    return sn244_core_ready() && $product && $product->get_type() === 'simple' &&
        $product->get_meta('_studiare_course') === 'yes' &&
        in_array($product->get_meta('_sn_catalog_kind'), ['', 'course'], true) &&
        !$product->get_meta('_sn_course_lessons') && !$product->get_meta('_sn244_native_lesson_map') &&
        is_array($product->get_meta('lessons_group')) && $product->get_meta('lessons_group');
}

function sn_studiare_curriculum_plan($product, $check_permissions) {
    $product_id = $product->get_id();
    $lessons = [];
    $map = [];
    $previous_chapter = null;
    $unsupported = new WP_Error('unsupported', 'ساختار یا دسترسی یکی از جلسات با فرم اسپیناچ سازگار نیست. ');
    $groups = $product->get_meta('lessons_group');
    foreach ($groups as $group) {
        if (!is_array($group) || empty($group['lessons_list']) || !is_array($group['lessons_list'])) return $unsupported;
        $chapter = sanitize_text_field($group['title'] ?? '');
        if ($chapter === $previous_chapter) return $unsupported;
        $previous_chapter = $chapter;
        foreach ($group['lessons_list'] as $value) {
            $id = absint($value);
            $key = 'studi-' . $id;
            $post = get_post($id);
            if (!$post || $post->post_type !== 'studi_lesson' || !in_array($post->post_status, ['private','publish'], true) ||
                (int) $post->post_parent !== $product_id || isset($map[$key]) ||
                ($check_permissions && !current_user_can('edit_post', $id))) return $unsupported;
            $owner = (int) get_post_meta($id, '_sn244_owner', true);
            if ($owner && ($owner !== $product_id || get_post_meta($id, '_sn244_lesson_key', true) !== $key)) return $unsupported;
            $data = get_post_meta($id, 'lesson_data', true);
            $row = $data[0] ?? null;
            if (!is_array($row) || count($data) !== 1 ||
                !in_array($row['private_lesson'] ?? '', ['lesson_protected','on'], true) ||
                !in_array($row['sc_file_type'] ?? 'none', ['external','none',''], true)) return $unsupported;
            if (($row['sc_file_type'] ?? '') === 'external' && ($row['sc_download_access'] ?? '') !== 'protected_dl') return $unsupported;
            $video = esc_url_raw($row['lesson_video'] ?? '', ['http','https']);
            $preview = esc_url_raw($row['preview_video'] ?? '', ['http','https']);
            $subtitle = $row['lesson_subtitle'] ?? '';
            if (($preview !== '' && $preview !== $video) || ($subtitle !== '' && !ctype_digit((string) $subtitle))) return $unsupported;
            $title = sanitize_text_field($row['lesson_title'] ?? $post->post_title);
            if ($title === '' || count($map) >= 100) return $unsupported;
            $schedule = sn_studiare_lesson_schedule($row);
            if ($schedule === null) return $unsupported;
            $lessons[$key] = $schedule + [
                'title'=>$title, 'chapter'=>$chapter, 'video'=>$video, 'duration'=>(string) $subtitle,
                'notes'=>$post->post_content, 'preview'=>$preview !== '' ? '1' : '',
                'resource'=>($row['sc_file_type'] ?? '') === 'external' ? esc_url_raw($row['sc_simple_link'] ?? '', ['http','https']) : '',
            ];
            $map[$key] = $id;
        }
    }
    if (!$map) return $unsupported;
    return ['lessons'=>$lessons, 'map'=>$map];
}

function sn_studiare_import_curriculum($product) {
    if (!sn_studiare_can_import($product) || !current_user_can('manage_options') ||
        !current_user_can('edit_post', $product->get_id())) {
        return new WP_Error('unavailable', 'این دوره شرایط انتقال را ندارد.');
    }
    $product_id = $product->get_id();
    $lock = 'sn244_sync_lock_' . $product_id;
    if (!add_option($lock, time(), '', 'no')) return new WP_Error('busy', 'ویرایش دیگری برای این دوره در جریان است.');
    try {
        $plan = sn_studiare_curriculum_plan($product, true);
        if (is_wp_error($plan)) return $plan;
        $lessons = $plan['lessons'];
        $map = $plan['map'];
        $category = spinach_system_admin_catalog_term('manage-courses');
        if (!$category) return new WP_Error('category', 'دستهٔ دوره‌های اسپیناچ در دسترس نیست.');
        foreach ($map as $key => $id) {
            update_post_meta($id, '_sn244_lesson_key', $key);
            update_post_meta($id, '_sn244_owner', $product_id);
            if (!sn244_native_lesson_valid($id, $product_id, $key)) {
                return new WP_Error('write', 'ثبت اتصال کامل نشد. امکان تلاش مجدد وجود دارد.');
            }
        }
        $product->set_category_ids(array_unique(array_merge($product->get_category_ids(), [$category])));
        $product->update_meta_data('_sn_catalog_kind', 'course');
        $teacher_titles = [];
        foreach (wp_parse_id_list($product->get_meta('_studiare_course_teachers')) as $teacher_id) {
            if (get_post_type($teacher_id) === 'teacher' && get_post_status($teacher_id) === 'publish') $teacher_titles[] = get_the_title($teacher_id);
        }
        if ($teacher_titles && !$product->get_meta('_sn_catalog_teacher')) $product->update_meta_data('_sn_catalog_teacher', implode('، ', $teacher_titles));
        $product->update_meta_data('_sn_course_lessons', $lessons);
        $product->update_meta_data('_sn244_native_lesson_map', $map);
        $product->update_meta_data('_sn244_native_ready', 'yes');
        $product->update_meta_data('_sn244_native_enabled', 'yes');
        $product->save();
        return count($map);
    } catch (Throwable $e) {
        return new WP_Error('write', 'انتقال جلسه کامل نشد. وضعیت دوره را بررسی کنید.');
    } finally {
        delete_option($lock);
    }
}

add_action('admin_post_sn_studiare_import', static function () {
    $id = absint($_POST['product_id'] ?? 0);
    check_admin_referer('sn_studiare_import_' . $id);
    $product = function_exists('wc_get_product') ? wc_get_product($id) : false;
    $result = sn_studiare_import_curriculum($product);
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()), '', ['response'=>400,'back_link'=>true]);
    wp_safe_redirect(add_query_arg(['edit'=>$id,'sn244_sync'=>'ok'], spinach_system_panel_url('manage-courses')), 303);
    exit;
});

function sn_studiare_sync_teacher($user_id) {
    $user = get_userdata($user_id);
    $type = get_post_type_object('teacher');
    if (!sn244_core_ready() || !$type || !$user || !in_array('spinach_teacher', $user->roles, true) ||
        !current_user_can('manage_options') || !current_user_can('edit_user', $user_id)) {
        return new WP_Error('profile', 'حساب استاد ذخیره شد. پیوند استادیار در دسترس نیست.');
    }
    $lock = 'sn_studiare_teacher_lock_' . $user_id;
    if (!add_option($lock, time(), '', 'no')) return new WP_Error('busy', 'پروفایل استاد در حال ذخیره است.');
    try {
        $linked = get_posts([
            'post_type'=>'teacher', 'post_status'=>['publish','private','draft','pending','future','trash'],
            'numberposts'=>2, 'fields'=>'ids', 'meta_key'=>'_studiare_studiare_teacher_user', 'meta_value'=>$user_id,
        ]);
        if (count($linked) > 1) return new WP_Error('duplicate', 'چند پروفایل استادیار با این حساب مرتبط‌اند.');
        $id = (int) ($linked[0] ?? 0);
        if ($id && !current_user_can('edit_post', $id)) return new WP_Error('profile', 'مجوز ویرایش پروفایل استادیار وجود ندارد.');
        if (!$id && (!current_user_can($type->cap->create_posts) || !current_user_can($type->cap->publish_posts))) {
            return new WP_Error('profile', 'مجوز ایجاد پروفایل استادیار وجود ندارد.');
        }
        if (!$id || (int) get_post_meta($id, '_sn_studiare_managed_teacher', true) === $user_id) {
            $post = ['post_title'=>$user->display_name, 'post_type'=>'teacher'];
            if ($id) {
                if (get_post_status($id) === 'trash') return new WP_Error('profile', 'پروفایل استادیار در زباله‌دان است.');
                $post['ID'] = $id;
            } else {
                $post['post_status'] = 'publish';
                $post['meta_input'] = ['_studiare_studiare_teacher_user'=>$user_id, '_sn_studiare_managed_teacher'=>$user_id];
            }
            $id = $id ? wp_update_post(wp_slash($post), true) : wp_insert_post(wp_slash($post), true);
            if (is_wp_error($id) || !$id) return new WP_Error('profile', 'پروفایل مدرس استادیار ذخیره نشد.');
            $photo = (int) get_user_meta($user_id, '_sn_oc_teacher_photo', true);
            if ($photo) set_post_thumbnail($id, $photo);
        }
        update_user_meta($user_id, '_sn_studiare_profile', $id);
        return $id;
    } finally {
        delete_option($lock);
    }
}

// Core 13.4 registers its roadmap metabox on all wp-admin requests, including admin-post.
add_action('after_setup_theme', static function () {
    if (!class_exists('Studiare_Studi_Roadmap') || function_exists('st_get_products_list')) return;

    function st_get_products_list() {
        $products = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        return wp_list_pluck($products, 'post_title', 'ID');
    }
});

function sn_studiare_lesson_schedule($native) {
    if (empty($native['enable_lesson_schedule'])) return sn_lesson_schedule('', '');
    return sn_lesson_schedule($native['lesson_available_date'] ?? '', $native['lesson_available_after_days'] ?? '');
}

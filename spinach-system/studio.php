<?php
defined('ABSPATH') || exit;
function sn27_types(){
 static $types;
 return $types ?? ($types=json_decode(file_get_contents(__DIR__.'/studio/types.json'),true));
}
function sn27_tab($kind){
 return ['course'=>'manage-courses','package'=>'manage-courses','book'=>'manage-books','digital-book'=>'manage-books','textbook'=>'manage-textbooks'][$kind]??'manage-products';
}
function sn27_steps($kind){
 echo '<nav class="sn-workflow-steps" aria-label="مراحل ثبت">';
 foreach(sn27_types()[$kind]['steps'] as $i=>$label) echo '<button type="button" class="sn-student-button" data-sn-step="'.intval($i).'">'.esc_html($label).'</button>';
 echo '</nav>';
}
// Resolve only the dashboard path, including installations under a subdirectory.
add_action('init', static function () {
    if (is_admin()) return;
    add_rewrite_rule('^dashboard/?$', 'index.php?spinach_panel=1', 'top');
    if (get_option('sn_dashboard_route_rev') !== '1' && get_option('permalink_structure')) {
        flush_rewrite_rules(false);
        update_option('sn_dashboard_route_rev', '1', false);
    }
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (!is_string($path) || untrailingslashit($path) !== untrailingslashit(wp_parse_url(home_url('/dashboard/'), PHP_URL_PATH))) return;
    $_GET['spinach_panel'] = '1';
    $_GET['sn_tab'] = $_GET['sn_tab'] ?? 'dashboard';
    add_filter('redirect_canonical', '__return_false');
    add_filter('request', static function ($query) {
        unset($query['error'], $query['pagename'], $query['name']);
        return $query;
    });
    add_filter('pre_handle_404', '__return_true');
}, 1);
add_filter('query_vars', static function ($vars) {
    $vars[] = 'spinach_panel';
    return $vars;
});
add_filter('pre_get_document_title',static function($title){return ($_GET['spinach_panel']??'')==='1'?'Dashboard | اسپیناچ':$title;},100);
add_action('template_redirect',static function(){
 if(is_user_logged_in() && spinach_system_panel()!=='' && !is_admin() && !is_preview() && function_exists('is_account_page') && is_account_page() && !is_wc_endpoint_url() && $_SERVER['REQUEST_METHOD']==='GET' && !array_diff(array_keys($_GET),['page_id','utm_source']) && !isset($_GET['spinach_panel'])){
  wp_safe_redirect(spinach_system_panel_url());exit;
 }
},-5);
add_action('wp_enqueue_scripts',static function(){
 if(($_GET['spinach_panel']??'')!=='1'||spinach_system_panel()!=='admin')return;
 wp_enqueue_style('sn27',plugins_url('studio.css',__FILE__),[],'2.27.0');
 wp_enqueue_script('sn27',plugins_url('studio.js',__FILE__),[],'2.27.0',true);
 $types=sn27_types();foreach($types as $key=>$row)$types[$key]['fields']=sn27_fields($key);wp_localize_script('sn27','snStudioTypes',$types);
},2000);
function sn27_allowed(){
 return current_user_can('manage_options')&&current_user_can('publish_products')&&current_user_can('publish_posts')&&current_user_can('upload_files');
}
function sn27_ids(){
 return get_posts(['post_type'=>['product','spinach_textbook'],'post_status'=>['draft','publish','private','pending','future','trash'],'numberposts'=>-1,'fields'=>'ids','meta_key'=>'_sn27_demo','meta_compare'=>'EXISTS']);
}
function sn27_controls(){
 if(!sn27_allowed()) return;
 echo '<details class="sn27-demos"'.(isset($_GET['sn27_done'])?' open':'').'><summary>محصولات نمونه • مدیریت و انتشار</summary><p>برای هر نوع دو نمونه ساخته می‌شود. فایل تمرین عمومی است. کتاب چاپی ناموجود و سایر نمونه‌ها رایگان هستند. موارد موجود تغییر نمی‌کنند.</p>';
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sn27_seed">';
 wp_nonce_field('sn27_seed');
 echo '<button class="sn-workspace-primary" name="mode" value="seed">ساخت و انتشار نمونه‌های جدید</button> <button class="sn-student-button" name="mode" value="hide">انتقال نمونه‌های منتشرشده به پیش‌نویس</button></form>';
 foreach(sn27_ids() as $id){
  $kind=substr(get_post_meta($id,'_sn27_demo',true),0,-1);
  echo '<p>'.esc_html(get_the_title($id).' • '.get_post_status($id)).' ';
  if(get_post_status($id)!=='trash')echo '<a href="'.esc_url(add_query_arg('edit',$id,spinach_system_panel_url(sn27_tab($kind)))).'">ویرایش</a>';
  if(get_post_status($id)==='publish')echo ' · <a href="'.esc_url($kind==='textbook'?sn243_detail_url($id):get_permalink($id)).'">نمایش محصول</a>';
  echo '</p>';
 }
 echo '</details>';
}
function sn27_media($name,$id){
 if (!preg_match('/^[a-z-]+[01](?:-page)?\.(?:jpg|pdf)$/D',$name)) throw new Exception('نام فایل نمونه معتبر نیست.');
 $file=__DIR__.'/studio/'.$name;
 $upload=wp_upload_bits('spinach-'.$name,null,file_get_contents($file));
 if($upload['error']) throw new Exception($upload['error']);
 $media=wp_insert_attachment(['post_mime_type'=>$upload['type'],'post_title'=>'نمونه اسپیناچ '.$name,'post_status'=>'inherit'],$upload['file'],$id,true);
 if(is_wp_error($media))throw new Exception($media->get_error_message());
 wp_update_attachment_metadata($media,wp_generate_attachment_metadata($media,$upload['file']));
 return $media;
}
function sn27_create($k,$n,$row,$course){
 $key=$k.$n;
 $title='[نمونه] '.($n?'کاربرگ ':'درس‌نامه ').$row['title'];
 $desc='نمونه آموزشی شامل تمرین مرور و بازیابی. این محصول نسخه کامل تجاری یا کتاب رسمی نیست.';
 $tab=sn27_tab($k);
 $info=[
 'course'=>[$row['purpose'],'آشنایی با ژنتیک','خودارزیابی'],
 'package'=>[$row['purpose'],'درس‌نامه سپس کاربرگ','تمرین مرور'],
 'book'=>[$row['purpose'],'نمونه بدون صحافی','نسخه نمایشی'],
 'digital-book'=>[$row['purpose'],'ویرایش اول','مرور فعال'],
 'handout'=>['گردش خون','تمرینی','چهار فعالیت'],
 'pdf'=>['تمرین','۴','خودارزیابی'],
 'free-book'=>[$row['purpose'],'تمرین بازیابی','یک مبحث در روز'],
 'textbook'=>['','متوسطه دوم','']
 ][$k];
 $meta=['grade'=>$row['grade'],'subject'=>$row['subject'],'author'=>'آکادمی اسپیناچ','pages'=>1,'features'=>implode("\n",array_slice($row['topics'],0,4))];
 if($k==='textbook'){
  $id=wp_insert_post(['post_type'=>'spinach_textbook','post_title'=>$title,'post_content'=>$desc,'post_status'=>'draft','meta_input'=>['_sn27_demo'=>$key]],true);
  if(is_wp_error($id))throw new Exception($id->get_error_message());
  foreach($info as $i=>$v)update_post_meta($id,'_sn27_'.$k.'_'.$i,$v);
  update_post_meta($id,'_sn27_outline',implode("\n",array_slice($row['topics'],0,4)));
  foreach($meta as $m=>$v)update_post_meta($id,'_sn_catalog_'.$m,$v);
  update_post_meta($id,'_sn_catalog_file',wp_get_attachment_url(sn27_media($key.'.pdf',$id)));
  set_post_thumbnail($id,sn27_media($key.'.jpg',$id));
  $saved=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
  if(is_wp_error($saved))throw new Exception($saved->get_error_message());
  return $id;
 }
 $p=new WC_Product_Simple();
 $p->set_name($title);$p->set_status('draft');$p->set_regular_price('0');$p->set_price('0');
 $p->set_description($desc."\n".implode("\n",$row['topics']));$p->set_short_description($desc);
 $p->set_virtual($k!=='book');
 if($k==='book')$p->set_stock_status('outofstock');
 $before=$_POST;
 try{
  $_POST=$tab==='manage-courses'?['sn_free_course'=>'1']:[];
  $cat=spinach_system_admin_catalog_term($tab);
 }finally{$_POST=$before;}
 if(!$cat)throw new Exception('دسته محصول در دسترس نیست');
 $p->set_category_ids([$cat]);
 $p->update_meta_data('_sn27_demo',$key);
 foreach($info as $i=>$v)$p->update_meta_data('_sn27_'.$k.'_'.$i,$v);
 if($tab!=='manage-courses')$p->update_meta_data('_sn27_outline',implode("\n",array_slice($row['topics'],0,4)));
 $p->update_meta_data('_sn_catalog_kind',$tab==='manage-products'?'pdf':$k);
 if($tab==='manage-products')$p->update_meta_data('_sn244_resource_type',$k);
 foreach($meta as $m=>$v)$p->update_meta_data('_sn_catalog_'.$m,$v);
 $id=$p->save();
 if(!$id)throw new Exception('ثبت اولیه انجام نشد');
 $p->set_image_id(sn27_media($key.'.jpg',$id));
 $page=sn27_media($key.'-page.jpg',$id);
 $p->update_meta_data('_sn_book_samples',[$page]);
 $url=wp_get_attachment_url(sn27_media($key.'.pdf',$id));
 if(!$url)throw new Exception('فایل تمرین پیدا نشد');
 // Use the same validators, product editor, downloads and native bridge as the dashboard.
 $orig=$_POST;$uploads=$_FILES;
 try{
  $_FILES=[];
  $_POST=['price'=>'0','sn_kind'=>$k,'sn_visibility'=>'visible','sn244_commerce'=>'1','sn244_complete'=>'1','sn_summary'=>$desc,'sn_reviews_enabled'=>'1','sn_sample_ids'=>[$page],'sn27_specs'=>$info];
  foreach($meta as $m=>$v)$_POST['sn_'.$m]=(string)$v;
  if($tab==='manage-products'){
   $_POST['sn244_pdf_editor']='1';$_POST['sn244_resource_type']=$k;$_POST['sn_kind']='pdf';
  }else $_POST['sn_editor']='1';
  if($tab==='manage-products'||$k==='digital-book')$_POST['sn_digital_file']=$url;
  if($k==='book')$_POST['sn_stock']='0';
  if($tab==='manage-courses'){
   $_POST['sn_free_course']='1';
   if($k==='package'){
    if(!$course || get_post_status($course)!=='publish')throw new Exception('دوره مرتبط آماده نیست');
    $_POST['sn_package_courses']=[$course];
   }
   foreach(array_slice($row['topics'],0,3) as $topic)$_POST['sn_lessons'][]=['chapter'=>'تمرین و مرور','title'=>$topic,'notes'=>'مفهوم اصلی را به زبان خود توضیح دهید و یک سؤال طرح کنید.','resource'=>$url,'duration'=>'10'];
  }
  sn244_commerce_validate($p,$tab,'publish');
  spinach_catalog_save_product($p,$tab);
  sn244_commerce_apply($p,$tab,$cat);
  if($k==='package'&&!in_array($course,(array)$p->get_meta('_sn_package_courses'),true))throw new Exception('دوره در پکیج ثبت نشد');
  if(isset($_POST['sn_digital_file'])&&!$p->get_downloads())throw new Exception('ثبت فایل تأیید نشد');
  $p->save();
  sn27_save_specs($id,$k);
  if($tab==='manage-courses'&&(sn244_after_product_save($p,$tab)!=='ok'||count((array)get_post_meta($id,'_sn244_native_lesson_map',true))!==3))throw new Exception('اتصال سه درس استادیار تأیید نشد');
 }finally{$_POST=$orig;$_FILES=$uploads;}
 $check=wc_get_product($id);
 if(!$check || !$check->get_image_id() || $check->get_meta('_sn27_demo')!==$key || $check->get_status()!=='draft')throw new Exception('بازخوانی پیش‌نویس تأیید نشد');
 if($tab==='manage-courses'){
  foreach((array)$check->get_meta('_sn244_native_lesson_map') as $lesson_key=>$lesson_id){
   if(!sn244_native_lesson_valid($lesson_id,$id,(string)$lesson_key))throw new Exception('مالکیت درس تأیید نشد');
  }
 }elseif($k==='book'){
  if($check->is_in_stock())throw new Exception('موجودی نمونه چاپی باید صفر باشد');
 }elseif(!$check->is_downloadable()||!$check->get_downloads())throw new Exception('بازخوانی دانلود ووکامرس ناموفق بود');
 $p->set_status('publish');$p->save();
 if(get_post_status($id)!=='publish')throw new Exception('انتشار تأیید نشد');
 return $id;
}
add_action('admin_post_sn27_seed',static function(){
 check_admin_referer('sn27_seed');
 if(!sn27_allowed()||!class_exists('WC_Product_Simple')||!empty($_FILES))wp_die('دسترسی مدیر و ووکامرس الزامی است.');
 $mode=sn244_text('mode');
 if(!in_array($mode,['seed','hide'],true))wp_die('درخواست نامعتبر');
 if($mode==='seed'&&!sn244_core_ready())wp_die('ابتدا هسته استادیار را فعال کنید.');
 if($mode==='seed'){
  foreach(array_keys(sn27_types()) as $type)foreach([0,1] as $n)foreach(['.jpg','-page.jpg','.pdf'] as $ext){
   $source=__DIR__.'/studio/'.$type.$n.$ext;
   if(!is_readable($source)||!filesize($source))wp_die('فایل‌های نمونه ناقص هستند. پیش از ساخت، بسته را بررسی کنید.','',['response'=>400]);
  }
 }
 require_once ABSPATH.'wp-admin/includes/image.php';
 if(!add_option('sn27_demo_lock',time(),'','no'))wp_die('عملیات دیگری در حال اجراست.');
 register_shutdown_function(static function(){delete_option('sn27_demo_lock');});
 $known=[];$errors=[];
 foreach(sn27_ids() as $id){
  $key=get_post_meta($id,'_sn27_demo',true);
  if(!is_string($key)||!preg_match('/^([a-z-]+)[01]$/D',$key,$matches)||!isset(sn27_types()[$matches[1]]))continue;
  if(get_post_type($id)!==($matches[1]==='textbook'?'spinach_textbook':'product'))continue;
  $known[$key]=$id;
  if($mode==='hide'&&get_post_status($id)==='publish'&&current_user_can('edit_post',$id)){
   $hidden=wp_update_post(['ID'=>$id,'post_status'=>'draft'],true);
   if(is_wp_error($hidden))$errors[]=$hidden->get_error_message();
  }
 }
 if($mode==='seed')foreach(sn27_types() as $k=>$row)foreach([0,1] as $n){
  if(isset($known[$k.$n]))continue;
  try{$known[$k.$n]=sn27_create($k,$n,$row,$known['course'.$n]??0);}
  catch(Throwable $e){$errors[]=$row['name'].' — '.$e->getMessage();}
 }
 if($errors)wp_die(esc_html(implode(' | ',$errors)),'',['back_link'=>true]);
 wp_safe_redirect(add_query_arg('sn27_done','1',spinach_system_panel_url('add-resource')));exit;
});
function sn27_fields($kind){
 return [
 'course'=>['مخاطب دوره','پیش‌نیاز','روش ارزیابی'],
 'package'=>['مخاطب پکیج','ترتیب پیشنهادی مطالعه','خدمات همراه'],
 'book'=>['مخاطب کتاب','نوع صحافی','نوع کاغذ'],
 'digital-book'=>['مخاطب کتاب','ویرایش دیجیتال','راهنمای مطالعه'],
 'handout'=>['فصل و مبحث','نوع جزوه','تمرین‌های همراه'],
 'pdf'=>['نوع فایل','تعداد پرسش‌ها','نوع پاسخ‌نامه'],
 'free-book'=>['مخاطب کتاب','هدف مطالعه','برنامه پیشنهادی'],
 'textbook'=>['کد کتاب درسی','دوره تحصیلی','سال چاپ']
 ][$kind]??[];
}
function sn27_inputs($kind,$id){
 echo '<fieldset class="sn27-spec"><legend>جزئیات صفحه محصول</legend><div class="sn-workflow-field-grid">';
 foreach(sn27_fields($kind) as $i=>$label){
  echo '<label><span>'.esc_html($label).'</span><input maxlength="180" name="sn27_specs['.intval($i).']" value="'.esc_attr(get_post_meta($id,'_sn27_'.$kind.'_'.$i,true)).'"></label>';
 }
 echo '</div></fieldset>';
}
function sn27_save_specs($id,$kind){
 if(is_string($_POST['sn27_outline']??null))update_post_meta($id,'_sn27_outline',wp_slash(sanitize_textarea_field(wp_unslash($_POST['sn27_outline']))));
 foreach(sn27_fields($kind) as $i=>$label){
  $v=$_POST['sn27_specs'][$i]??null;
  if(is_string($v))update_post_meta($id,'_sn27_'.$kind.'_'.$i,wp_slash(sanitize_text_field(wp_unslash($v))));
 }
}
function sn27_details($id,$kind){
 $html='';
 foreach(sn27_fields($kind) as $i=>$label){
  $v=get_post_meta($id,'_sn27_'.$kind.'_'.$i,true);
  if($v!=='')$html.='<div><dt>'.esc_html($label).'</dt><dd>'.esc_html($v).'</dd></div>';
 }
 if($html)echo '<dl dir="rtl" class="sn27-facts" style="--accent:'.esc_attr(sn27_types()[$kind]['accent']).'">'.$html.'</dl>';
}
function sn27_outline($id,$kind){
 $topics=trim((string)get_post_meta($id,'_sn27_outline',true));
 if($topics==='')return;
 $label=['pdf'=>'ساختار فایل','handout'=>'مباحث جزوه','textbook'=>'فصل‌های کتاب درسی','free-book'=>'مسیر مطالعه','digital-book'=>'فهرست کتاب دیجیتال','book'=>'فهرست کتاب'][$kind]??'محتوای منبع';
 echo '<section class="sn27-outline"><h2>'.esc_html($label).'</h2><ol>';
 foreach(preg_split('/\R/u',$topics,-1,PREG_SPLIT_NO_EMPTY) as $topic)echo '<li>'.esc_html($topic).'</li>';
 echo '</ol></section>';
}
function sn27_outline_input($id){
 echo '<label>فهرست مباحث • هر عنوان در یک خط<textarea name="sn27_outline" rows="5">'.esc_textarea(get_post_meta($id,'_sn27_outline',true)).'</textarea></label>';
}

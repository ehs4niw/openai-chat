<?php
defined('ABSPATH') || exit;
function sn242_fa($v){return strtr((string)$v,['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);}
function sn242_text($v){return is_string($v)?sanitize_text_field(wp_unslash($v)):'';}
function sn242_library_url($args=[]){return add_query_arg($args,add_query_arg('sn_catalog','reader',home_url('/')));}
function sn242_read_url($id,$args=[]){return sn242_library_url(['sn_read'=>absint($id)]+$args);}
function sn242_resource($id,$owned_view=false){
 $id=absint($id);if(!$id)return null;$p=get_post($id);if(!$p||$p->post_status!=='publish'||$p->post_password!=='')return null;
 $type=$p->post_type;$kind='';$price='';$access=false;$file='';$free=false;$digital=false;$owned=false;$claimable=false;
 if(in_array($type,['spinach_handout','spinach_textbook'],true)){
  $kind=$type==='spinach_handout'?'handout':'textbook';$file=esc_url_raw(get_post_meta($id,'_sn_catalog_file',true),['http','https']);if(!$file)return null;
  $digital=$free=$claimable=true;$owned=sn243_claimed($id);$access=$owned&&sn243_is_student();
 }elseif($type==='product'&&function_exists('wc_get_product')){
  $product=wc_get_product($id);if(!sn243_is_library_product($product))return null;
  $paid_orders=sn243_paid_items()[$id]['order_ids']??[];$paid=(bool)$paid_orders;$bundle=in_array($id,sn244_bundle_entitlements(),true)&&sn244_bundle_eligible($product);$owned=$paid||sn243_claimed($id)||$bundle;
  if(!in_array($product->get_catalog_visibility(),['visible','catalog'],true)&&!($owned_view&&$owned))return null;
  $kind=$product->get_meta('_sn_catalog_kind')==='pdf'&&$product->get_meta('_sn244_resource_type')!=='free-book'?'handout':'book';$price=$product->get_price();$free=$price!==''&&(float)$price===0.0;$digital=$product->is_downloadable();
  if($digital){$downloads=$product->get_downloads();$first=$downloads?reset($downloads):null;$candidate=$first?(sn_private_pdf_path($first->get_file()) ?: esc_url_raw($first->get_file(),['http','https'])):'';
   $claimable=$free&&$product->is_virtual()&&$candidate!==''&&$product->is_type('simple')&&$product->is_purchasable()&&$product->is_in_stock();
   $user=wp_get_current_user();$allowed=false;
   if($user->exists()&&function_exists('wc_get_customer_available_downloads')){static $cache=[];if(!isset($cache[$user->ID]))$cache[$user->ID]=wc_get_customer_available_downloads($user->ID);foreach($cache[$user->ID] as $d){if((int)$d['product_id']===$id&&in_array((int)$d['order_id'],$paid_orders,true)&&isset($downloads[$d['download_id']])){$file=$downloads[$d['download_id']]->get_file();$allowed=true;$owned=true;break;}}}
   if(sn243_claimed($id)||$bundle){$file=$candidate;$allowed=true;}
   $file=sn_private_pdf_path($file) ?: (sn_product_requires_private_pdf($product,$file) ? '' : esc_url_raw($file,['http','https']));$access=sn243_is_student()&&$allowed&&$file!=='';
  }
 }else return null;
 $r=['id'=>$id,'post'=>$p,'kind'=>$kind,'title'=>$p->post_title,'description'=>wp_strip_all_tags($type==='product'?$product->get_short_description():$p->post_content),'grade'=>get_post_meta($id,'_sn_catalog_grade',true),'track'=>get_post_meta($id,'_sn_catalog_track',true),'subject'=>get_post_meta($id,'_sn_catalog_subject',true),'free'=>$free,'access'=>$access,'owned'=>$owned,'digital'=>$digital,'physical'=>$type==='product'&&!$product->is_virtual(),'claimable'=>$claimable,'file'=>$access?$file:'','price'=>$price];
 $r['url']=sn243_action($r)[1];return $r;
}
function sn242_library_items(){static $rows=null;if($rows!==null)return $rows;$rows=[];
 $ids=get_posts(['post_type'=>['spinach_handout','spinach_textbook'],'post_status'=>'publish','fields'=>'ids','numberposts'=>-1,'has_password'=>false]);
 if(function_exists('wc_get_product')){
  $ids=array_merge($ids,get_posts(['post_type'=>'product','post_status'=>'publish','fields'=>'ids','numberposts'=>-1,'meta_query'=>[['key'=>'_sn_catalog_kind','value'=>['book','digital-book','pdf'],'compare'=>'IN']]]),get_posts(['post_type'=>'product','post_status'=>'publish','fields'=>'ids','numberposts'=>-1,'tax_query'=>[['taxonomy'=>'product_cat','field'=>'slug','terms'=>['spinach-books']]]]));
 }
 foreach(array_unique($ids) as $id){$r=sn242_resource($id);if($r)$rows[$id]=$r;}return $rows;
}
function sn242_reader_resource($id,$source='',$lesson='',$index=0){
 if(!is_user_logged_in())return null;
 if($source==='class'){
  $class=sn_oc_class($id);if(!$class||!sn_oc_access($id))return null;if(!in_array($index,array_map('absint',(array)get_post_meta($id,'_sn_oc_handouts',true)),true))return null;$p=get_post($index);if(!$p||$p->post_type!=='spinach_handout'||!in_array($p->post_status,['publish','private'],true)||$p->post_password!=='')return null;$file=esc_url_raw(get_post_meta($index,'_sn_catalog_file',true),['http','https']);if(!$file)return null;return ['id'=>$id,'title'=>$p->post_title,'file'=>$file,'access'=>true,'free'=>false,'key'=>'class-'.$id.'-'.$index,'back'=>spinach_system_panel_url('live')];
 }
 if($source==='course'){
  $course=spinach_catalog_student_course($id,wp_get_current_user());if(!$course)return null;$lessons=spinach_catalog_lessons($course);if(!isset($lessons[$lesson])||!sn_lesson_is_available($lessons[$lesson],$id,get_current_user_id()))return null;$l=$lessons[$lesson];
  $urls=array_merge([$l['resource']??''],spinach_catalog_lines($l['resources']??''));$file=esc_url_raw($urls[$index]??'',['http','https']);if(!$file)return null;
  return ['id'=>$id,'title'=>$course->get_name().' · '.$l['title'].' · جزوه '.sn242_fa($index+1),'file'=>$file,'access'=>true,'free'=>false,'key'=>'course-'.$id.'-'.$lesson.'-'.$index,'back'=>add_query_arg(['course'=>$id,'lesson'=>$lesson],spinach_system_panel_url('learning')).'#sn-course-resources'];
 }
 $r=sn242_resource($id,true);if(!sn243_is_student()||!$r||!$r['access'])return null;$r['key']=(string)$id;$r['back']=sn243_my_url();return $r;
}
function sn242_class_read_url($class,$resource){return sn242_read_url($class,['sn_source'=>'class','sn_resource'=>$resource]);}
function sn242_course_read_url($course,$lesson,$index){return sn242_read_url($course,['sn_source'=>'course','sn_lesson'=>$lesson,'sn_resource'=>$index]);}
function sn242_course_resource_link($course,$lesson,$index,$original){$path=wp_parse_url($original,PHP_URL_PATH);return is_string($path)&&preg_match('/\.(docx?|pptx?|xlsx?|zip|jpe?g|png|webp|mp4)$/i',$path)?$original:sn242_course_read_url($course,$lesson,$index);}
function sn242_state_key($resource){return '_sn242_read_'.hash('sha256',$resource['key']);}
function sn242_reader_state($resource){$state=get_user_meta(get_current_user_id(),sn242_state_key($resource),true);return is_array($state)?$state:[];}
function sn242_clean_state($raw){
 if(!is_array($raw))return [];$out=['last'=>max(1,min(100000,(int)($raw['last']??1))),'total'=>max(0,min(100000,(int)($raw['total']??0)))];
 foreach($raw as $n=>$page){if(!ctype_digit((string)$n)||$n<1||$n>100000||!is_array($page))continue;$p=[];
 if(isset($page['note'])&&is_string($page['note']))$p['note']=wp_html_excerpt(sanitize_textarea_field($page['note']),5000,'');if(!empty($page['mark']))$p['mark']=true;
 if(isset($page['strokes'])&&is_array($page['strokes'])){foreach(array_slice($page['strokes'],0,500) as $st){if(!is_array($st)||!is_array($st['path']??null)||!is_string($st['color']??null)||!preg_match('/^#[0-9a-f]{6}$/i',$st['color']))continue;$path=[];foreach(array_slice($st['path'],0,3000) as $pt){if(is_array($pt)&&count($pt)===2&&is_numeric($pt[0]??null)&&is_numeric($pt[1]??null))$path[]=[max(0,min(1,(float)$pt[0])),max(0,min(1,(float)$pt[1]))];}if($path)$p['strokes'][]=['color'=>$st['color'],'highlight'=>!empty($st['highlight']),'path'=>$path];}}
 $out[(int)$n]=$p;
 }return $out;
}
add_action('wp_ajax_sn242_reader_save',function(){
 if(!is_user_logged_in()||!check_ajax_referer('sn242_reader','nonce',false))wp_send_json_error('دسترسی نامعتبر',403);
 $r=sn242_reader_resource(absint($_POST['id']??0),sn242_text($_POST['source']??''),sanitize_key(sn242_text($_POST['lesson']??'')),absint($_POST['index']??0));if(!$r)wp_send_json_error('دسترسی محدود',403);
 $raw=isset($_POST['state'])&&is_string($_POST['state'])?wp_unslash($_POST['state']):'';if(strlen($raw)>512000)wp_send_json_error('حجم یادداشت بیش از حد مجاز است',413);
 $data=json_decode($raw,true);if(!is_array($data))wp_send_json_error('داده نامعتبر',400);$previous=sn242_reader_state($r);$rev=(int)($previous['revision']??0);$expected=absint($_POST['revision']??0);if($expected!==$rev)wp_send_json_error('نسخه جدیدتری در حساب شما وجود دارد.',409);$clean=sn242_clean_state($data);$clean['updated']=time();$clean['revision']=$rev+1;$uid=get_current_user_id();$key=sn242_state_key($r);$ok=$previous?update_user_meta($uid,$key,wp_slash($clean),$previous):add_user_meta($uid,$key,wp_slash($clean),true);if(!$ok)wp_send_json_error('ذخیره همزمان یا ناموفق بود.',409);wp_send_json_success(['updated'=>$clean['updated'],'revision'=>$clean['revision']]);
});
function sn242_feature_resource($id){
 $r=sn242_resource($id);if($r)return $r;$id=absint($id);if(!$id||!function_exists('wc_get_product'))return null;$p=get_post($id);if(!$p||$p->post_type!=='product'||$p->post_status!=='publish'||$p->post_password!=='')return null;$product=wc_get_product($id);if(!$product||!in_array($product->get_catalog_visibility(),['visible','catalog'],true))return null;$price=$product->get_price();return ['id'=>$id,'post'=>$p,'kind'=>'product','title'=>$p->post_title,'description'=>wp_strip_all_tags($product->get_short_description()),'grade'=>get_post_meta($id,'_sn_catalog_grade',true),'track'=>get_post_meta($id,'_sn_catalog_track',true),'subject'=>get_post_meta($id,'_sn_catalog_subject',true),'free'=>$price!==''&&(float)$price===0.0,'access'=>false,'file'=>'','url'=>$product->get_permalink(),'price'=>$price];
}
function sn242_feature_items(){ $rows=sn242_library_items();if(function_exists('wc_get_product'))foreach(get_posts(['post_type'=>'product','post_status'=>'publish','fields'=>'ids','numberposts'=>-1,'has_password'=>false]) as $id){if(isset($rows[$id]))continue;$r=sn242_feature_resource($id);if($r)$rows[$id]=$r;}return $rows;}
function sn242_featured(){ $out=[];foreach(sn243_feature_selection() as $row){if(empty($row['active']))continue;$r=sn242_feature_resource($row['id']);if($r)$out[]=$row+['resource'=>$r];}return $out;}
add_action('admin_post_sn242_favorite',function(){if(!is_user_logged_in())wp_die('ابتدا وارد حساب شوید.','',['response'=>403]);$id=absint($_POST['id']??0);check_admin_referer('sn242_favorite_'.$id);if(!sn242_feature_resource($id))wp_die('منبع معتبر نیست.');$ids=array_map('absint',(array)get_user_meta(get_current_user_id(),'_sn242_favorites',true));$ids=in_array($id,$ids,true)?array_diff($ids,[$id]):array_merge($ids,[$id]);update_user_meta(get_current_user_id(),'_sn242_favorites',array_values(array_unique($ids)));wp_safe_redirect(wp_get_referer()?:sn242_library_url(),303);exit;});

// Reader HTML contains per-account annotations; it must not be cached publicly.
add_action('template_redirect',function(){if(function_exists('sn_view')&&sn_view()==='reader'&&(isset($_GET['sn_read'])||is_user_logged_in())){nocache_headers();}},1);
function sn242_local_pdf_path($url){
 if($private=sn_private_pdf_path($url))return $private;
 if(!is_string($url)||$url==='')return null;$u=wp_upload_dir();if(empty($u['basedir'])||empty($u['baseurl']))return null;
 $base=untrailingslashit($u['baseurl']).'/';if(strpos($url,$base)!==0)return null;
 $relative=rawurldecode(explode('?',substr($url,strlen($base)),2)[0]);if(strpos($relative,chr(0))!==false)return null;$root=realpath($u['basedir']);$file=realpath($u['basedir'].'/'.$relative);
 if(!$root||!$file||strpos($file,$root.DIRECTORY_SEPARATOR)!==0||!is_file($file)||!is_readable($file)||strtolower(pathinfo($file,PATHINFO_EXTENSION))!=='pdf')return null;
 return $file;
}
function sn242_protected_reader_url($r,$source,$lesson,$index){
 if(!sn242_local_pdf_path($r['file']))return $r['file'];
 return add_query_arg(['action'=>'sn242_reader_pdf','id'=>$r['id'],'source'=>$source,'lesson'=>$lesson,'index'=>$index,'nonce'=>wp_create_nonce('sn242_reader_pdf')],admin_url('admin-ajax.php'));
}
add_action('wp_ajax_sn242_reader_pdf',function(){
 if(!is_user_logged_in()||!check_ajax_referer('sn242_reader_pdf','nonce',false))wp_die('دسترسی محدود.','',['response'=>403]);
 $r=sn242_reader_resource(absint($_GET['id']??0),sn242_text($_GET['source']??''),sanitize_key(sn242_text($_GET['lesson']??'')),absint($_GET['index']??0));$path=$r?sn242_local_pdf_path($r['file']):null;
 if(!$path)wp_die('فایل در دسترس نیست.','',['response'=>404]);$fp=fopen($path,'rb');if(!$fp||fread($fp,5)!=='%PDF-'){if($fp)fclose($fp);wp_die('فایل PDF معتبر نیست.','',['response'=>415]);}rewind($fp);
 nocache_headers();header('Content-Type: application/pdf');header('X-Content-Type-Options: nosniff');header('Content-Disposition: inline; filename="resource.pdf"');header('Content-Length: '.filesize($path));fpassthru($fp);fclose($fp);exit;
});

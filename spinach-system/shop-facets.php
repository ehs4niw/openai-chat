<?php
defined('ABSPATH') || exit;
function sn_shop_facets(){return ['grade'=>'پایه تحصیلی','track'=>'رشته تحصیلی','subject'=>'درس','category'=>'دسته‌بندی'];}
add_action('init',function(){foreach(sn_shop_facets() as $key=>$label) register_taxonomy('sn_shop_'.$key,['product','spinach_handout','spinach_textbook'],['label'=>$label,'public'=>false,'show_ui'=>false,'hierarchical'=>false,'rewrite'=>false,'query_var'=>false]);},20);
function sn_shop_facet_terms($key){$terms=get_terms(['taxonomy'=>'sn_shop_'.$key,'hide_empty'=>false]);return is_wp_error($terms)?[]:$terms;}
function sn_shop_facet_field($key,$id=0,$legacy=''){
 $ids=$id?wp_get_object_terms($id,'sn_shop_'.$key,['fields'=>'ids']):[]; if(is_wp_error($ids))$ids=[];
 $name = 'sn_facet_'.$key;
 $terms = sn_shop_facet_terms($key);
 $selected = array_map('intval', $ids);
 $labels = array_map(static function($term){return $term->name;}, array_filter($terms, static function($term)use($selected){return in_array($term->term_id,$selected,true);}));
 ?>
 <div class="sn-facet-field">
    <details><summary><?php echo esc_html(sn_shop_facets()[$key]); ?>
        <span data-sn-facet-summary><?php echo esc_html(implode('، ', $labels) ?: ($legacy ?: 'انتخاب کنید')); ?></span>
    </summary>
    <div class="sn-facet-options">
        <?php foreach ($terms as $term): ?>
            <label><input type="checkbox" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($term->term_id); ?>"
                data-caption="<?php echo esc_attr($term->name); ?>" <?php checked(in_array($term->term_id,$selected,true)); ?>><?php echo esc_html($term->name); ?></label>
        <?php endforeach; ?>
        <?php if (!$terms): ?><a href="<?php echo esc_url(spinach_system_panel_url('shop-facets')); ?>">تعریف گزینه‌ها</a><?php endif; ?>
    </div></details>
    <input type="hidden" name="sn_facet_present_<?php echo esc_attr($key); ?>" value="1">
    <?php if ($selected): ?><input type="hidden" name="sn_facet_mapped_<?php echo esc_attr($key); ?>" value="1"><?php endif; ?>
 </div>
 <?php
}
function sn_shop_facet_validate(){foreach(sn_shop_facets() as $key=>$label){if(!isset($_POST['sn_facet_present_'.$key]))continue;foreach((array)($_POST['sn_facet_'.$key]??[]) as $id){if(!is_scalar($id)||!term_exists(absint($id),'sn_shop_'.$key))wp_die('گزینه نامعتبر: '.esc_html($label),'',['response'=>400,'back_link'=>true]);}}}
function sn_shop_facet_save($id,$legacy=[]){foreach(sn_shop_facets() as $key=>$label){if(!isset($_POST['sn_facet_present_'.$key]))continue;$ids=array_values(array_unique(array_map('absint',(array)($_POST['sn_facet_'.$key]??[]))));$result=wp_set_object_terms($id,$ids,'sn_shop_'.$key);if(is_wp_error($result))wp_die(esc_html($result->get_error_message()));$names=[];foreach($ids as $term_id){$term=get_term($term_id,'sn_shop_'.$key);if($term&&!is_wp_error($term))$names[]=$term->name;}if($names)update_post_meta($id,'_sn_catalog_'.$key,implode('، ',$names));elseif(empty($_POST['sn_facet_mapped_'.$key])&&isset($legacy[$key])&&$legacy[$key]!=='')update_post_meta($id,'_sn_catalog_'.$key,$legacy[$key]);else delete_post_meta($id,'_sn_catalog_'.$key);}}
add_action('admin_post_sn_shop_facet_edit',function(){if(spinach_system_panel()!=='admin'||!current_user_can('manage_options'))wp_die('دسترسی محدود است.','',['response'=>403]);check_admin_referer('sn_shop_facet_edit');$key=sanitize_key($_POST['facet']??'');if(!isset(sn_shop_facets()[$key]))wp_die('گروه نامعتبر');$tax='sn_shop_'.$key;$id=absint($_POST['term_id']??0);$name=sanitize_text_field(wp_unslash($_POST['name']??''));$op=sanitize_key($_POST['operation']??'');if($id&&!term_exists($id,$tax))wp_die('گزینه نامعتبر');if($op==='delete'&&$id)$result=wp_delete_term($id,$tax);elseif($name!=='')$result=$id?wp_update_term($id,$tax,['name'=>$name]):wp_insert_term($name,$tax);else wp_die('عنوان را وارد کنید.');if(is_wp_error($result))wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);wp_safe_redirect(add_query_arg('saved',1,spinach_system_panel_url('shop-facets')),303);exit;});

<?php defined('ABSPATH')||exit;
$admin=current_user_can('manage_options');$teacher=sn_oc_teacher(get_current_user_id());$base=spinach_system_panel_url($admin?'manage-classes':'live');$id=absint($_GET['class_id']??0);$session=max(1,min(9999,absint($_GET['session']??1)));$classes=get_posts(['post_type'=>'spinach_class','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);$classes=array_values(array_filter($classes,function($c){return sn_oc_access($c->ID);}));$active=count(array_filter($classes,function($c){return get_post_meta($c->ID,'_sn_oc_active',true);}));
?>
<?php
$creating = $admin && ($tab==='class-new'||isset($_GET['new'])||isset($_GET['edit_class']));
$pending = count(array_filter($classes, static function($class){ return sn_oc_pending($class->ID); }));
?>
<div class="sn-oc">
<?php if ($admin && !isset($_GET['attendance'])): ?>
<nav class="sn-class-crumb" aria-label="مسیر">
    <a href="<?php echo esc_url(spinach_system_panel_url()); ?>">داشبورد مدیرکل</a>
    <a href="<?php echo esc_url($base); ?>">کلاس‌های آنلاین</a>
    <?php if ($creating): ?><span><?php echo isset($_GET['edit_class'])?'ویرایش کلاس':'تعریف کلاس جدید'; ?></span><?php endif; ?>
</nav>
<?php endif; ?>
<?php if(!$creating && !isset($_GET['attendance'])): ?>
<header class="sn-oc-hero"><span class="sn-hero-symbol"><?php spinach_system_admin_icon('video-alt3'); ?></span><h2><?php echo $admin?'مدیریت کلاس‌های آنلاین':($teacher?'پنل استاد — کلاس‌های من':'کلاس‌های آنلاین من'); ?></h2><p>کلاس‌های اختصاصی، استاد و جلسات آموزشی</p></header>
<div class="sn-oc-stats"><div><?php spinach_system_admin_icon('archive'); ?> کل کلاس‌ها <b><?php echo esc_html(number_format_i18n(count($classes))); ?></b></div><div><?php spinach_system_admin_icon('play'); ?> فعال <b><?php echo $active; ?></b></div><div><?php spinach_system_admin_icon('lock'); ?> غیرفعال <b><?php echo count($classes)-$active-$pending; ?></b></div>
<?php if($admin || $pending): ?><div><?php spinach_system_admin_icon('calendar-alt'); ?> در انتظار تأیید استاد <b><?php echo $pending; ?></b></div><?php endif; ?></div>
<?php endif; ?>

<?php if($creating): $edit=absint($_GET['edit_class']??0);$p=$edit?sn_oc_class($edit):null;if($edit&&!$p)sn_oc_fail();$members=sn_oc_members($edit); ?>
<?php require __DIR__.'/class-editor.php'; ?>
<?php echo '</div>'; return; endif; ?>
<?php if($id&&isset($_GET['attendance'])): require __DIR__.'/attendance-view.php'; echo '</div>'; return; endif; ?>
<?php if($admin && $tab==='class-teachers'): require __DIR__.'/teacher-admin.php'; echo '</div>'; return; endif; ?>
<?php if($admin && $tab==='class-attendance'): ?><section class="sn-student-card"><h2>انتخاب کلاس برای حضور و غیاب</h2><?php foreach($classes as $c): ?><p><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['class_id'=>$c->ID,'attendance'=>1],$base)); ?>"><?php echo esc_html($c->post_title); ?></a></p><?php endforeach; ?></section><?php endif; ?>
<?php if($admin): ?>
<section class="sn-student-card sn-class-list"><header class="sn-class-list-header"><h2><?php echo esc_html(['class-members'=>'تخصیص دانش‌آموزان','class-attendance'=>'گزارش حضور و غیاب'][$tab]??'فهرست کلاس‌های آنلاین'); ?></h2>
<a class="sn-workspace-primary" href="<?php echo esc_url(spinach_system_panel_url('class-new')); ?>">＋ تعریف کلاس جدید</a>
<select data-sn-class-teacher aria-label="فیلتر استاد">
    <option value="">همهٔ استادان</option>
    <?php foreach (get_users(['role'=>'spinach_teacher','orderby'=>'display_name']) as $person): ?>
        <option value="<?php echo esc_attr($person->ID); ?>"><?php echo esc_html($person->display_name); ?></option>
    <?php endforeach; ?>
</select>
<select data-sn-class-state aria-label="وضعیت کلاس"><option value="">همه وضعیت‌ها</option><option value="on">فعال</option><option value="off">غیرفعال</option><option value="pending">در انتظار تأیید</option></select><label>جستجوی کلاس <input type="search" data-sn-class-filter placeholder="عنوان، استاد، درس یا پایه"></label></header>
<div class="sn-class-table-scroll" tabindex="0" role="region" aria-label="جدول کلاس‌ها"><table class="sn-class-table"><thead><tr><th>عنوان کلاس</th><th>پایه و درس</th><th>استاد</th><th>زمان شروع</th><th>دانش‌آموزان</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
<?php foreach($classes as $c): $cid=$c->ID;$on=(bool)get_post_meta($cid,'_sn_oc_active',true); ?>
<tr data-sn-class-row data-teacher="<?php echo esc_attr(get_post_meta($cid,'_sn_oc_teacher',true)); ?>" data-state="<?php echo sn_oc_pending($cid)?'pending':($on?'on':'off'); ?>"><td><strong><?php echo esc_html($c->post_title); ?></strong></td><td><?php echo esc_html(implode(' · ',array_filter([get_post_meta($cid,'_sn_oc_grade',true),get_post_meta($cid,'_sn_oc_subject',true)]))); ?></td><td><span class="sn-class-instructor"><?php
$teacher_id = absint(get_post_meta($cid,'_sn_oc_teacher',true));
if ($teacher_id) echo sn_oc_teacher_avatar($teacher_id,34);
echo esc_html(get_post_meta($cid,'spinach_class_teacher',true)); ?></span></td><td><?php echo esc_html(str_replace('T',' ',get_post_meta($cid,'spinach_class_start',true)?:'تعیین نشده')); ?></td><td><?php echo esc_html(number_format_i18n(count(sn_oc_members($cid)))); ?></td><td><span class="sn-oc-state <?php echo $on?'on':''; ?>"><?php echo sn_oc_pending($cid)?'در انتظار تأیید':($on?'فعال':'غیرفعال'); ?></span></td><td><div class="sn-class-actions">
<a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['edit_class'=>$cid,'class_step'=>$tab==='class-members'?3:1],$base)); ?>"><?php spinach_system_admin_icon('edit'); ?> ویرایش و تخصیص</a>
<a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['class_id'=>$cid,'attendance'=>1],$base)); ?>">حضور و غیاب</a>
<?php if(!sn_oc_pending($cid)): sn_oc_form('sn_oc_toggle',$cid); ?><button class="sn-student-button"><?php echo $on?'پایان دسترسی':'فعال‌سازی ورود'; ?></button></form>
<?php sn_oc_form('sn_oc_join',$cid); ?><button class="sn-oc-join">ورود</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div><p data-sn-class-empty hidden>کلاسی با این عبارت پیدا نشد.</p></section>
<?php else: ?>
<div class="sn-oc-grid sn-oc-student-grid"><?php foreach($classes as $c): $cid=$c->ID;$on=(bool)get_post_meta($cid,'_sn_oc_active',true); ?><?php
$subject = get_post_meta($cid,'_sn_oc_subject',true);
$grade = get_post_meta($cid,'_sn_oc_grade',true);
$symbol = 'book';
foreach (['زیست'=>'dna','شیمی'=>'flask','ریاضی'=>'calculator','فیزیک'=>'atom'] as $word=>$glyph) {
    if (strpos($subject.' '.$c->post_title,$word)!==false) { $symbol=$glyph; break; }
}
?>
<article class="sn-student-card sn-oc-card">
    <header class="sn-live-heading">
        <span class="sn-oc-icon"><?php spinach_system_admin_icon($symbol); ?></span>
        <div>
            <h2><?php echo esc_html($c->post_title); ?></h2>
            <p><?php echo esc_html(get_post_meta($cid,'spinach_class_teacher',true)); ?></p>
        </div>
        <span class="sn-oc-state <?php echo $on?'on':''; ?>"><?php echo sn_oc_pending($cid)?'در انتظار تأیید':($on?'فعال':'غیرفعال'); ?></span>
    </header>
    <p class="sn-live-time">
        <?php if ($start=get_post_meta($cid,'spinach_class_start',true)): ?>
            <?php spinach_system_admin_icon('calendar-alt'); ?> <?php echo esc_html(str_replace('T',' ',$start)); ?>
        <?php endif; ?>
        <?php echo esc_html(implode(' · ',array_filter([$subject,$grade]))); ?>
    </p>
<?php $planned=get_post_meta($cid,'_sn_oc_schedule',true); if(is_array($planned)&&$planned): ?><details class="sn-class-session-list"><summary>برنامه جلسات (<?php echo count($planned); ?> جلسه)</summary><?php foreach($planned as $i=>$slot): ?><p><?php echo esc_html('جلسه '.($i+1).' · '.$slot['date'].' · '.$slot['begin'].' تا '.$slot['end']); ?></p><?php endforeach; ?></details><?php endif; ?>
<?php foreach(array_map('absint',(array)get_post_meta($cid,'_sn_oc_handouts',true)) as $rid):$resource=sn242_reader_resource($cid,'class','',$rid);if(!$resource)continue; ?><a class="sn-student-button" href="<?php echo esc_url(sn242_class_read_url($cid,$rid)); ?>"><?php spinach_system_admin_icon('book'); ?> <?php echo esc_html($resource['title']); ?></a><?php endforeach; ?>
<?php if(!sn_oc_pending($cid)&&($on||$teacher||$admin)&&($recording=get_post_meta($cid,'spinach_class_recording',true))): ?><a class="sn-student-button" href="<?php echo esc_url($recording); ?>" target="_blank" rel="noopener noreferrer">مشاهده جلسه ضبط‌شده</a><?php endif; ?>
<?php if($admin||$teacher): ?><p><?php echo count(sn_oc_members($cid)); ?> دانش‌آموز</p><?php if($admin): ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['edit_class'=>$cid,'class_step'=>$tab==='class-members'?3:1],$base)); ?>">ویرایش و تخصیص دانش‌آموزان</a><?php endif; ?><?php if(!sn_oc_pending($cid)): sn_oc_form('sn_oc_toggle',$cid); ?><button class="sn-student-button"><?php echo $on?'پایان دسترسی':'فعال‌سازی ورود'; ?></button></form>
<?php elseif($teacher): sn_oc_form('sn_oc_approve',$cid); ?><button class="sn-workspace-primary">تأیید کلاس</button></form><?php endif; ?>
<a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['class_id'=>$cid,'attendance'=>1],$base)); ?>">حضور و غیاب</a><?php endif; ?><?php if(!sn_oc_pending($cid)&&($on||$admin||$teacher)): sn_oc_form('sn_oc_join',$cid); ?><button class="sn-oc-join"><?php spinach_system_admin_icon('play'); ?> ورود به کلاس آنلاین</button></form><?php else: ?><p class="sn-oc-locked"><?php spinach_system_admin_icon('lock'); ?> کلاس هنوز فعال نیست</p><?php endif; ?><?php if(!$admin&&!$teacher): ?><details><summary>سوابق حضور من</summary><?php foreach(get_post_meta($cid) as $key=>$val): if(!preg_match('/^_sn_oc_att_(\d+)$/D',$key,$m))continue;$r=sn_oc_record($cid,(int)$m[1]);$s=$r['rows'][get_current_user_id()]??'';if($s): ?><p><?php echo esc_html('جلسه '.$m[1].' · '.($r['date']??'').' · '.(sn_oc_statuses()[$s]??'')); ?></p><?php endif; endforeach; ?></details><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
<?php if(!$classes): ?><p><?php echo $admin?'هنوز کلاسی تعریف نشده است.':'هنوز کلاسی برای شما اختصاص داده نشده است.'; ?></p><?php endif; ?></div>

<?php defined('ABSPATH') || exit;
$targets=[
 ['دوره آموزشی','جلسات، ویدیو و منابع','play','manage-courses','course'],
 ['پکیج آموزشی','مجموعه دوره‌ها و محصولات','archive','manage-courses','package'],
 ['کتاب چاپی','مشخصات نشر و ارسال','book','manage-books','book'],
 ['کتاب دیجیتال','فایل و نمونه صفحات','book','manage-books','digital-book'],
 ['جزوه آموزشی','درسنامه و منابع تکمیلی','media-document','manage-handouts','handout'],
 ['فایل PDF','فایل مطالعه','media-document','manage-handouts','pdf'],
 ['کتاب رایگان','دانلود رایگان','book','manage-handouts','free-book'],
 ['کتاب وزارتی','کتاب‌های رسمی آموزش‌وپرورش','book','manage-textbooks','textbook'] ];
$sections=['manage-courses'=>['دوره‌ها و پکیج‌ها','archive'],'manage-products'=>['محصولات فروشگاه','archive'],'manage-handouts'=>['جزوات کتابخانه','media-document'],'manage-textbooks'=>['کتاب‌های وزارتی','book']];
?>
<div class="sn-center"><header class="sn-oc-hero"><span class="sn-hero-symbol"><?php spinach_system_admin_icon($tab==='add-resource'?'plus':'archive'); ?></span><h2><?php echo $tab==='add-resource'?'افزودن منبع جدید':'آموزش و فروشگاه'; ?></h2><p>مدیریت دوره‌ها، محصولات و منابع آموزشی</p></header>
<?php if($tab==='educational-content'): ?><div class="sn-oc-stats"><?php foreach($sections as $k=>[$label,$icon]): $args=['post_type'=>['manage-courses'=>'product','manage-products'=>'product','manage-handouts'=>'spinach_handout','manage-textbooks'=>'spinach_textbook'][$k],'post_status'=>['publish','draft','private','pending'],'posts_per_page'=>1,'fields'=>'ids','update_post_meta_cache'=>false,'update_post_term_cache'=>false]; if($k==='manage-courses') $args['tax_query']=[['taxonomy'=>'product_cat','field'=>'slug','terms'=>array_map('sanitize_title',['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان'])]]; if($k==='manage-products') $args['tax_query']=[['taxonomy'=>'product_cat','field'=>'slug','terms'=>array_map('sanitize_title',['spinach-books','کتاب‌ها','spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان']),'operator'=>'NOT IN']]; $count=new WP_Query($args); ?><div><?php spinach_system_admin_icon($icon); ?> <?php echo esc_html($label); ?><b><?php echo esc_html(number_format_i18n($count->found_posts)); ?></b></div><?php endforeach; ?></div><section class="sn-center-call"><h2>افزودن منبع جدید</h2><p>ثبت و انتشار دوره، پکیج، کتاب یا جزوه از یک مسیر</p><a class="sn-workspace-primary" href="<?php echo esc_url(spinach_system_panel_url('add-resource')); ?>">＋ افزودن منبع جدید</a></section><div class="sn-center-grid"><?php foreach($sections as $k=>[$label,$icon]): ?><a class="sn-center-card" href="<?php echo esc_url(spinach_system_panel_url($k)); ?>"><?php spinach_system_admin_icon($icon); ?><strong><?php echo esc_html($label); ?></strong><span>مدیریت ←</span></a><?php endforeach; ?></div><nav class="sn-center-extra"><a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('manage-classes')); ?>">مدیریت جلسات کلاس آنلاین</a><a class="sn-workspace-primary" href="<?php echo esc_url(spinach_system_panel_url('shop-facets')); ?>">دسته‌بندی و فیلترهای فروشگاه</a></nav>
<?php else: ?>
<form class="sn-resource-picker" data-sn-resource-picker>
    <div class="sn-center-grid">
    <?php foreach($targets as $i=>[$title,$desc,$icon,$dest,$kind]):
        $params = ['new'=>1];
        $params[$dest==='manage-handouts'?'resource_kind':'sn_kind'] = $kind;
        $target = add_query_arg($params,spinach_system_panel_url($dest));
        $place = $dest==='manage-textbooks' ? 'کتاب‌های درسی وزارت آموزش‌وپرورش' : ($sections[$dest][0] ?? 'کتاب‌های اسپیناچ');
    ?>
        <label class="sn-center-card sn-center-type-<?php echo $i; ?>">
            <input type="radio" name="resource" value="<?php echo esc_url($target); ?>"
                data-destination="<?php echo esc_attr($place); ?>" <?php checked($i,0); ?>>
            <?php spinach_system_admin_icon($icon); ?><strong><?php echo esc_html($title); ?></strong>
            <span><?php echo esc_html($desc); ?></span>
        </label>
        <noscript><a href="<?php echo esc_url($target); ?>"><?php echo esc_html($title); ?></a></noscript>
    <?php endforeach; ?>
    </div>
    <section class="sn-student-card sn-center-next" aria-label="مراحل افزودن منبع">
        <ol><li>۱. معرفی و مشخصات</li><li>۲. تصاویر و محتوا</li><li>۳. دسترسی و انتشار</li></ol>
        <div class="sn-destination"><h2>محل نمایش پس از انتشار</h2>
        <p aria-live="polite">آموزش و فروشگاه ← <strong data-sn-destination>دوره‌ها و پکیج‌ها</strong></p></div>
        <footer><button type="submit" class="sn-workspace-primary">ادامه و تکمیل اطلاعات ←</button>
        <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('educational-content')); ?>">انصراف</a></footer>
    </section>
</form>
<?php endif; ?></div>

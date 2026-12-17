<?php
defined('ABSPATH') || exit;
if (spinach_system_panel() !== 'admin') {
    return;
}
if ($tab==='library-featured') {require __DIR__.'/featured-library-admin.php';return;}
if ($tab==='book-experiences') {require __DIR__.'/experiences-admin.php';return;}
if ($tab==='shop-facets') {require __DIR__.'/shop-facets-admin.php';return;}
if (in_array($tab,['educational-content','add-resource'],true)) { require __DIR__.'/resource-center.php'; return; }
if (in_array($tab,['manage-classes','class-new','class-teachers','class-members','class-attendance'],true)) { require __DIR__.'/online-classes-view.php'; return; }
if (in_array($tab, ['manage-handouts','manage-textbooks'],true)) { require __DIR__.'/resource-admin.php'; return; }
$url = spinach_system_panel_url($tab);
$edit_id = isset($_GET['edit']) && is_string($_GET['edit']) ? absint($_GET['edit']) : 0;
$edit_mode = isset($_GET['edit']) || ($_GET['new'] ?? '') === '1';
$search = isset($_GET['manage_search']) && is_string($_GET['manage_search']) ? sanitize_text_field(wp_unslash($_GET['manage_search'])) : '';
$page_number = isset($_GET['manage_page']) && is_string($_GET['manage_page']) ? max(1, absint($_GET['manage_page'])) : 1;
$type = spinach_system_admin_content($tab);
$role = ['manage-students' => 'spinach_student', 'manage-advisors' => 'spinach_advisor'][$tab] ?? '';
$fields = spinach_system_admin_fields($tab);
$max_pages = 1;
$rows = [];
$record = null;
$record_status = 'draft';
$source = isset($_GET['source']) && is_string($_GET['source']) ? sanitize_title(wp_unslash($_GET['source'])) : '';
$filters = [];
if ($role) {
    $args = ['role' => $role, 'number' => 15, 'paged' => $page_number, 'orderby' => ['display_name' => 'ASC', 'ID' => 'ASC'], 'cache_results' => false];
    if ($search !== '') {
        $args['search'] = '*' . $search . '*';
        $args['search_columns'] = ['display_name', 'user_login', 'user_email'];
    }
    $query = new WP_User_Query($args);
    $rows = $query->get_results();
    $max_pages = (int) ceil($query->get_total() / 15);
    $record = $edit_id ? get_userdata($edit_id) : null;
    if ($edit_id && (!$record || !in_array($role, $record->roles, true) || !current_user_can('edit_user', $edit_id))) {
        wp_die('حساب انتخاب‌شده در این بخش قابل ویرایش نیست.', '', ['response' => 403]);
    }
} elseif ($type && post_type_exists($type)) {
    $args = ['post_type' => $type, 'post_status' => $type === 'product' ? ['publish', 'draft', 'private', 'pending', 'future'] : ['publish', 'draft', 'private', 'pending'], 'posts_per_page' => 12, 'paged' => $page_number, 's' => $search];
    if ($type === 'product') {
        $groups = [
            'manage-books' => ['spinach-books', 'کتاب‌ها'],
            'manage-courses' => ['spinach-courses', 'spinach-free-courses', 'دوره‌های آموزشی', 'دوره رایگان'],
        ];
        $args['tax_query'] = [[
            'taxonomy' => 'product_cat', 'field' => 'slug',
            'terms' => array_map('sanitize_title', $groups[$tab] ?? array_merge(...array_values($groups))),
            'operator' => $tab === 'manage-products' ? 'NOT IN' : 'IN',
        ]];
    }
    if ($tab === 'manage-courses' && sn244_core_ready() && ($_GET['sn_native_courses'] ?? '') === '1') {
        unset($args['tax_query']);
        $args['meta_query'][] = ['key'=>'_studiare_course','value'=>'yes'];
    }
    if ($tab === 'simulators') {
        $args['meta_query'][] = ['key' => '_sn_built_exam', 'compare' => 'NOT EXISTS'];
        if ($source !== '') {
            $args['tax_query'] = [['taxonomy' => 'spinach_exam_source', 'field' => 'slug', 'terms' => $source]];
        }
        foreach (['sn_exam_year' => 'سال برگزاری', 'sn_exam_grade' => 'پایهٔ تحصیلی', 'sn_exam_type' => 'نوع آزمون'] as $key => $label) {
            $value = isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
            $filters[$key] = [$label, $value];
            if ($value !== '') {
                $args['meta_query'][] = ['key' => $key, 'value' => $value];
            }
        }
    }
    $query = new WP_Query($args);
    $rows = $query->posts;
    $max_pages = (int) $query->max_num_pages;
    $record = $edit_id ? get_post($edit_id) : null;
    if ($edit_id && (!$record || $record->post_type !== $type || !current_user_can('edit_post', $edit_id))) {
        wp_die('این مورد در این بخش قابل ویرایش نیست.', '', ['response' => 403]);
    }
    $record_status = $record ? $record->post_status : 'draft';
}
?>
<?php if ($tab === 'manage-consultation') : require __DIR__ . '/consultation-admin.php';
elseif ($tab === 'manage-reports') :
    $week = spinach_system_admin_study();
    $assignments = spinach_system_upcoming_assignments();
    ?>
    <div class="sn-workspace-split">
        <section class="sn-student-card"><h2>مطالعهٔ ثبت‌شدهٔ هفتگی</h2><?php spinach_system_study_history($week); ?></section>
        <section class="sn-student-card"><h2>آزمون‌های پیش‌رو</h2>
            <?php if (!$assignments) : ?><p class="sn-student-empty">آزمون زمان‌بندی‌شده‌ای ثبت نشده است.</p><?php endif; ?>
            <?php foreach ($assignments as $assignment) : ?>
                <p class="sn-workspace-record"><?php echo esc_html($assignment['exam']->post_title . ' · ' . wp_date('j F، H:i', $assignment['start']) . ' · ' . number_format_i18n($assignment['count']) . ' دانش‌آموز'); ?></p>
            <?php endforeach; ?>
        </section>
    </div>
<?php elseif ($tab === 'manage-settings') : ?>
    <section class="sn-student-card"><h2>مشخصات سایت</h2>
        <form class="sn-workspace-form" action="<?php echo esc_url($action); ?>" method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('spinach_admin_save_' . $tab . '_0'); ?>
            <input type="hidden" name="action" value="spinach_admin_save"><input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">
            <label>عنوان سایت <input name="site_title" value="<?php echo esc_attr(get_option('blogname')); ?>" required></label>
            <label>توضیح کوتاه سایت <input name="site_description" value="<?php echo esc_attr(get_option('blogdescription')); ?>"></label>
            <?php if (function_exists('wc_get_product')) : ?>
                <label>نمایش فروشگاه <select name="store_visibility">
                    <option value="no" <?php selected(get_option('woocommerce_coming_soon'), 'no'); ?>>عمومی</option>
                    <option value="yes" <?php selected(get_option('woocommerce_coming_soon'), 'yes'); ?>>به‌زودی</option>
                </select></label>
            <?php endif; ?>
            <fieldset class="sn-note-fields" id="sn-home-images"><legend>تصاویر صفحهٔ اصلی</legend>
                <?php $images = (array) get_option('spinach_home_images', []);
                foreach (['hero' => ['عکس بنر بالا', 'teacher.webp'], 'mentor' => ['عکس معرفی استاد', 'mentor.webp']] as $slot => [$caption, $fallback]) :
                    $image = wp_get_attachment_image_url((int) ($images[$slot] ?? 0), 'medium') ?: get_theme_file_uri('assets/' . $fallback);
                    ?>
                    <div class="sn-home-image-field"><strong><?php echo esc_html($caption); ?></strong>
                        <img src="<?php echo esc_url($image); ?>" alt="" data-sn-current-image>
                        <label>انتخاب عکس <input data-sn-image-input type="file" name="sn_home_<?php echo esc_attr($slot); ?>[]" accept="image/jpeg,image/png,image/webp"></label>
                        <?php if (!empty($images[$slot])) : ?><label><input type="checkbox" name="sn_reset_<?php echo esc_attr($slot); ?>"> بازگشت به تصویر پیش‌فرض</label><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <button class="sn-workspace-primary">ذخیرهٔ تنظیمات</button>
        </form>
    </section>
<?php elseif ($type === 'product' && !function_exists('wc_get_product')) : ?>
    <section class="sn-student-card"><p class="sn-student-empty">برای مدیریت این بخش، ووکامرس باید فعال باشد.</p></section>
<?php else : ?>
    <?php if($edit_mode&&$tab==='manage-products'&&(($record&&get_post_meta($record->ID,'_sn_catalog_kind',true)==='pdf')||(!$record&&in_array(($_GET['sn_kind']??''),['handout','pdf','free-book'],true)))) {
        if(!$record) $_GET['sn_resource_type']=$_GET['sn_kind'];
        require __DIR__.'/pdf-editor-244.php'; return;
    } ?>
    <?php if ($edit_mode && in_array($tab, ['manage-courses', 'manage-books'], true)) {
        require __DIR__ . '/product-editor.php';
        return;
    } ?>
    <?php if ($tab === 'manage-courses' && function_exists('sn_url')) : ?>
        <div class="sn-workspace-nav"><a class="sn-student-button" href="<?php echo esc_url(sn_url('courses')); ?>">فهرست عمومی دوره‌ها</a>
        <?php if (sn244_core_ready()) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg('sn_native_courses', '1', $url)); ?>">دوره‌های ثبت‌شده در استادیار</a><?php endif; ?>
        <?php if (get_option('woocommerce_coming_soon') === 'yes') : ?>
            <a class="sn-student-button" href="<?php echo esc_url(spinach_system_panel_url('manage-settings')); ?>">فروشگاه در حالت «به‌زودی» است</a>
        <?php endif; ?></div>
    <?php endif; ?>
    <?php if ($tab === 'simulators') : ?>
        <?php if (function_exists('sn_url')) : ?><a class="sn-student-button" href="<?php echo esc_url(sn_url('mock-exams')); ?>">مشاهدهٔ آرشیو عمومی</a><?php endif; ?>
        <nav class="sn-design-tabs" aria-label="منبع آزمون">
            <?php
            $sources = get_terms(['taxonomy' => 'spinach_exam_source', 'hide_empty' => false]);
            $links = ['قلمچی' => sanitize_title('قلمچی'), 'ماز' => sanitize_title('ماز'), 'خیلی‌سبز' => sanitize_title('خیلی‌سبز')];
            if (!is_wp_error($sources)) {
                foreach ($sources as $term) {
                    $links[$term->name] = $term->slug;
                }
            }
            foreach (['همهٔ منابع' => ''] + $links as $label => $slug) :
            ?>
                <a href="<?php echo esc_url(add_query_arg('source', $slug, $url)); ?>" <?php if ($source === $slug) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <section class="sn-student-card sn-admin-catalog">
        <form class="sn-admin-filter" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="<?php echo esc_attr($tab); ?>">
            <?php if ($tab === 'manage-courses' && ($_GET['sn_native_courses'] ?? '') === '1') : ?><input type="hidden" name="sn_native_courses" value="1"><?php endif; ?>
            <?php if ($source !== '') : ?><input type="hidden" name="source" value="<?php echo esc_attr($source); ?>"><?php endif; ?>
            <?php foreach ($filters as $key => [$label, $value]) : ?><input name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($label); ?>" aria-label="<?php echo esc_attr($label); ?>"><?php endforeach; ?>
            <input type="search" name="manage_search" aria-label="جست‌وجو" placeholder="جست‌وجو…" value="<?php echo esc_attr($search); ?>">
            <button class="sn-student-button">جست‌وجو</button>
            <a class="sn-workspace-primary" href="<?php echo esc_url(add_query_arg('new', '1', $url) . '#sn-admin-editor'); ?>">افزودن <?php echo $tab === 'simulators' ? 'آزمون' : 'مورد جدید'; ?></a>
        </form>
    </section>
    <?php if ($edit_mode && $tab === 'manage-advisors') : require __DIR__ . '/advisor-editor.php'; ?>
    <?php elseif ($edit_mode) : ?>
        <?php
        $workflow = [
            'manage-students' => ['دانش‌آموز', 'خلاصهٔ پرونده', ['email'=>'ایمیل', 'advisor'=>'مشاور', 'parent'=>'والد', 'exam_group'=>'گروه آزمون', 'exam_class'=>'کلاس']],
            'manage-ranks' => ['رتبهٔ برتر', 'کارت رتبه در صفحهٔ اصلی', ['sn_rank'=>'رتبه', 'sn_track'=>'رشته', 'sn_year'=>'سال کنکور', 'status'=>'وضعیت']],
            'manage-testimonials' => ['نظر دانش‌آموز', 'پیش‌نمایش نظر', ['sn_context'=>'پایه یا دوره', 'sn_related_product'=>'محل نمایش', 'status'=>'وضعیت']],
            'manage-articles' => ['مقاله', 'پیش‌نمایش مقاله', ['status'=>'وضعیت انتشار']],
            'manage-products' => ['محصول فروشگاه', 'پیش‌نمایش فروشگاه', ['price'=>'قیمت', 'sn_kind'=>'نوع محصول', 'sn_subject'=>'درس', 'status'=>'وضعیت']],
            'manage-handouts' => ['جزوه', 'پیش‌نمایش کتابخانه', ['sn_subject'=>'درس یا پایه', 'sn_file'=>'فایل مطالعه', 'status'=>'وضعیت']],
            'manage-classes' => ['جلسهٔ آنلاین', 'خلاصهٔ جلسه', array_map(static function ($field) { return $field[0]; }, $fields) + ['status'=>'وضعیت']],
            'simulators' => ['آزمون آرشیوی', 'پیش‌نمایش کارت آزمون', ['source'=>'منبع', 'sn_exam_year'=>'سال', 'sn_exam_grade'=>'پایه', 'sn_exam_type'=>'نوع', 'sn_exam_count'=>'تعداد سؤال', 'sn_exam_minutes'=>'مدت به دقیقه', 'sn_exam_questions'=>'دفترچه', 'sn_exam_answers'=>'پاسخ‌نامه', 'sn_exam_video'=>'ویدیو']],
        ][$tab] ?? ['مورد', 'پیش‌نمایش', ['status'=>'وضعیت']];
        require_once __DIR__ . '/workflow-preview.php';
        ?>
        <section class="sn-admin-editor sn-workflow" id="sn-admin-editor">
            <form class="sn-workspace-form" data-sn-workflow action="<?php echo esc_url($action); ?>" method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('spinach_admin_save_' . $tab . '_' . $edit_id); ?>
                <input type="hidden" name="action" value="spinach_admin_save"><input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>"><input type="hidden" name="id" value="<?php echo esc_attr($edit_id); ?>">
                <header class="sn-workflow-heading">
                    <div><?php spinach_system_admin_icon($view_icon); ?><h2><?php echo esc_html(($record ? 'ویرایش ' : 'افزودن ') . $workflow[0]); ?></h2></div>
                    <a class="sn-student-button" href="<?php echo esc_url($url); ?>">بازگشت به فهرست</a>
                </header>
                <div class="sn-workflow-grid">
                    <div class="sn-workflow-fields">
                    <fieldset><legend><?php echo $role ? 'اطلاعات حساب' : 'معرفی و محتوا'; ?></legend>
                <?php if ($role) : ?>
                    <?php if (!$record) : ?><label>نام کاربری <input name="login" dir="ltr" required></label><?php endif; ?>
                    <label>نام نمایشی <input name="name" value="<?php echo esc_attr($record->display_name ?? ''); ?>" required></label>
                    <label>ایمیل <input type="email" name="email" dir="ltr" value="<?php echo esc_attr($record->user_email ?? ''); ?>" required></label>
                    </fieldset>
                    <?php if ($role === 'spinach_student') : ?>
                        <fieldset><legend>ارتباطات آموزشی</legend><div class="sn-workflow-field-grid">
                        <?php foreach (['advisor' => 'مشاور', 'parent' => 'والد'] as $key => $label) : ?>
                        <label><?php echo esc_html($label); ?><?php wp_dropdown_users(['name' => $key, 'role' => 'spinach_' . $key, 'selected' => $record ? get_user_meta($record->ID, 'spinach_' . $key . '_id', true) : 0, 'show_option_none' => 'انتخاب نشده', 'option_none_value' => 0]); ?></label>
                    <?php endforeach;
                        foreach (['group' => 'گروه آزمون', 'class' => 'کلاس', 'tag' => 'برچسب'] as $key => $label) : ?>
                            <label><?php echo esc_html($label); ?><input name="exam_<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($record ? get_user_meta($record->ID, 'spinach_exam_' . $key, true) : ''); ?>"></label>
                        <?php endforeach; ?></div></fieldset><?php endif; ?>
                <?php else : ?>
                    <label><?php echo in_array($tab, ['manage-ranks', 'manage-testimonials'], true) ? 'نام نمایشی دانش‌آموز' : 'عنوان'; ?> <input name="title" value="<?php echo esc_attr($record->post_title ?? ''); ?>" required></label>
                    <label><?php echo $tab === 'manage-testimonials' ? 'متن نظر' : 'توضیحات کامل'; ?> <textarea name="content" rows="5"><?php echo esc_textarea($record->post_content ?? ''); ?></textarea></label>
                    </fieldset>
                    <?php if ($tab === 'manage-articles') : ?>
                        <fieldset><legend>تصویر شاخص و خلاصه</legend>
                            <label>تصویر شاخص <input type="file" name="sn_cover[]" accept="image/jpeg,image/png,image/webp"></label>
                            <label>خلاصهٔ مقاله <textarea name="article_excerpt" rows="3"><?php echo esc_textarea($record->post_excerpt ?? ''); ?></textarea></label>
                        </fieldset>
                    <?php endif; ?>
                    <?php if ($type === 'product' || in_array($tab, ['manage-ranks', 'manage-testimonials', 'manage-handouts'], true)) : require __DIR__ . '/catalog-fields.php'; endif; ?>
                    <fieldset><legend><?php echo $tab === 'simulators' ? 'مشخصات آزمون و پیوندها' : ($tab === 'manage-classes' ? 'زمان‌بندی و دسترسی' : 'انتشار'); ?></legend><div class="sn-workflow-field-grid">
                        <?php if ($tab === 'simulators') :
                            $terms = $record ? wp_get_object_terms($record->ID, 'spinach_exam_source', ['fields' => 'names']) : [];
                            ?>
                            <label>منبع آزمون <input name="source" list="sn-exam-sources" value="<?php echo esc_attr(is_array($terms) ? ($terms[0] ?? '') : ''); ?>"><datalist id="sn-exam-sources"><option value="قلمچی"><option value="ماز"><option value="خیلی‌سبز"></datalist></label>
                        <?php endif; ?>
                        <?php foreach ($fields as $key => [$label, $input]) : ?>
                            <label><?php echo esc_html($label); ?><input type="<?php echo esc_attr($input); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($record ? get_post_meta($record->ID, $key, true) : ''); ?>"></label>
                        <?php endforeach; ?>
                        <?php if ($type === 'product' && (!$record || wc_get_product($record->ID)->is_type('simple'))) : ?>
                            <label>قیمت <input name="price" type="number" min="0" step="any" value="<?php echo esc_attr($record ? wc_get_product($record->ID)->get_regular_price() : ''); ?>"></label>
                        <?php endif; ?>
                        <?php if ($tab === 'manage-articles') : ?>
                            <label>نامک <input name="article_slug" dir="ltr" value="<?php echo esc_attr($record ? rawurldecode($record->post_name) : ''); ?>"></label>
                        <?php endif; ?>
                        <label>وضعیت <select name="status"><option value="draft" <?php selected($record_status, 'draft'); ?>>پیش‌نویس</option><option value="publish" <?php selected($record_status, 'publish'); ?>>منتشرشده</option><?php if ($tab === 'simulators') : ?><option value="private" <?php selected($record_status, 'private'); ?>>خصوصی برای تخصیص</option><?php endif; ?></select></label>
                    </div></fieldset>
                    <?php if($type==='product') { $item=$record?wc_get_product($record->ID):null; require __DIR__.'/commerce-fields-244.php'; } ?>
                <?php endif; ?>
                    </div>
                    <?php
                    $image = !$role && $record ? get_the_post_thumbnail_url($record, 'medium') : '';
                    spinach_workflow_preview($workflow[1], $role ? 'name' : 'title', 'نام ' . $workflow[0], $role ? '' : ($tab === 'manage-articles' ? 'article_excerpt' : 'content'), $workflow[2], $view_icon, $image ?: '', !$role ? 'sn_cover[]' : '');
                    ?>
                </div>
                <input type="hidden" name="sn244_complete" value="1"><div class="sn-workflow-footer"><a class="sn-student-button" href="<?php echo esc_url($url); ?>">انصراف</a><button class="sn-workspace-primary">ذخیرهٔ تغییرات</button></div>
            </form>
        </section>
    <?php endif; ?>
    <?php if (!$rows) : ?><p class="sn-student-card sn-student-empty">موردی برای نمایش پیدا نشد.</p><?php endif; ?>
    <?php foreach ($rows as $row) :
        $advisor_profile = $tab === 'manage-advisors' ? spinach_consultation_profile($row->ID) : null;
        $photo = $advisor_profile && $advisor_profile['image'] ? wp_get_attachment_image($advisor_profile['image'], 'thumbnail', false, ['alt' => '']) : '';
        ?>
        <article class="sn-student-card sn-admin-record">
            <div class="sn-admin-record-icon"><?php if ($photo) echo $photo; else spinach_system_admin_icon($view_icon); ?></div>
            <div class="sn-admin-record-title">
                <h2><?php echo esc_html($role ? $row->display_name : $row->post_title); ?></h2>
                <small><?php echo esc_html($role ? $row->user_email : get_post_status_object($row->post_status)->label); ?></small>
                <?php if ($advisor_profile) : ?><div class="sn-admin-chips"><span><?php echo $advisor_profile['published'] ? 'منتشرشده' : 'پیش‌نویس'; ?></span></div><?php endif; ?>
                <?php if ($tab === 'simulators') : ?>
                    <div class="sn-admin-chips">
                        <?php foreach (['year','grade','type','count','minutes'] as $part) : $value = get_post_meta($row->ID, 'sn_exam_' . $part, true); if ($value !== '') : ?><span><?php echo esc_html($value . (['count'=>' سؤال','minutes'=>' دقیقه'][$part] ?? '')); ?></span><?php endif; endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="sn-admin-record-actions">
                <?php if ($tab === 'simulators') : require __DIR__ . '/simulator-links.php'; endif; ?>
                <?php if ($tab === 'manage-advisors') : ?><a class="sn-student-button" href="<?php echo esc_url(spinach_system_advisor_url($row->ID)); ?>">مشاهدهٔ پنل مشاور</a><?php endif; ?>
                <?php if ($type === 'product' && $row->post_status === 'publish') : ?><a class="sn-student-button" href="<?php echo esc_url(get_permalink($row)); ?>">مشاهدهٔ صفحهٔ محصول</a><?php endif; ?>
                <a class="sn-student-button" href="<?php echo esc_url(add_query_arg('edit', $row->ID, $url) . '#sn-admin-editor'); ?>">ویرایش</a>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if ($max_pages > 1) :
        $paging = ['manage_search'=>$search,'source'=>$source] + array_map(static function ($filter) { return $filter[1]; }, $filters);
        ?>
        <nav class="sn-workspace-nav" aria-label="صفحه‌ها">
            <?php if ($tab === 'manage-courses' && ($_GET['sn_native_courses'] ?? '') === '1') $paging['sn_native_courses'] = '1'; ?>
            <?php if ($page_number > 1) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg($paging + ['manage_page'=>$page_number-1],$url)); ?>">قبلی</a><?php endif; ?>
            <?php if ($page_number < $max_pages) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg($paging + ['manage_page'=>$page_number+1],$url)); ?>">بعدی</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

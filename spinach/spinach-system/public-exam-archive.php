<?php
defined('ABSPATH') || exit;
$panel_archive = ($_GET['spinach_panel'] ?? '') === '1' || !function_exists('sn_url');
$archive_url = $panel_archive ? spinach_system_panel_url('mock-archive') : sn_url('mock-exams');
?>
    <?php
    $source = isset($_GET['source']) && is_string($_GET['source']) ? sanitize_title(wp_unslash($_GET['source'])) : '';
    $search = isset($_GET['exam_search']) && is_string($_GET['exam_search']) ? sanitize_text_field(wp_unslash($_GET['exam_search'])) : '';
    $page = isset($_GET['sn_page']) && is_string($_GET['sn_page']) ? max(1, absint($_GET['sn_page'])) : 1;
    $sources = get_terms(['taxonomy' => 'spinach_exam_source', 'hide_empty' => true]);
    $args = ['post_type' => 'spinach_mock_exam', 'post_status' => 'publish', 's' => $search, 'posts_per_page' => 10, 'paged' => $page,
        'meta_query' => [['key' => '_sn_built_exam', 'compare' => 'NOT EXISTS']]];
    if ($source !== '') {
        $args['tax_query'] = [['taxonomy' => 'spinach_exam_source', 'field' => 'slug', 'terms' => $source]];
    }
    $archive = new WP_Query($args);
    ?>
    <nav class="sn-archive-sources" aria-label="منابع آزمون">
        <?php
        $labels = [];
        if (!is_wp_error($sources)) {
            $labels = array_unique(array_merge($labels, wp_list_pluck($sources, 'name')));
        }
        foreach ($labels as $label) : $slug = sanitize_title($label);
            if (!is_wp_error($sources)) {
                foreach ($sources as $term) {
                    if ($term->name === $label) { $slug = $term->slug; break; }
                }
            }
        ?>
            <a class="sn-student-button" <?php if ($source === $slug) echo 'aria-current="page"'; ?> href="<?php echo esc_url(add_query_arg('source', $slug, $archive_url)); ?>"><?php spinach_system_admin_icon('archive'); ?> <?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
        <a class="sn-student-button" <?php if ($source === '') echo 'aria-current="page"'; ?> href="<?php echo esc_url($archive_url); ?>">همهٔ منابع</a>
    </nav>
    <section class="sn-student-card">
        <form class="sn-workspace-filter" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <?php if (!$panel_archive) : ?>
                <input type="hidden" name="spinach_view" value="mock-exams">
            <?php else : ?>
                <input type="hidden" name="spinach_panel" value="1"><input type="hidden" name="sn_tab" value="mock-archive">
            <?php endif; ?><input type="hidden" name="source" value="<?php echo esc_attr($source); ?>">
            <strong>فیلتر و جست‌وجوی آزمون‌ها</strong><input type="search" name="exam_search" value="<?php echo esc_attr($search); ?>" placeholder="جست‌وجو در آزمون‌ها…" aria-label="جست‌وجو در آزمون‌ها">
            <button class="sn-student-button">جست‌وجو</button>
        </form>
    </section>
    <?php if (!$archive->posts) : ?><section class="sn-student-card"><p class="sn-student-empty">آزمون منتشرشده‌ای برای نمایش پیدا نشد.</p></section><?php endif; ?>
    <?php foreach ($archive->posts as $exam) : ?>
        <article class="sn-student-card sn-archive-row">
            <header>
                <?php spinach_system_admin_icon('clipboard'); ?>
                <div><h2><?php echo esc_html($exam->post_title); ?></h2>
                    <time><?php echo esc_html(get_the_date('j F Y',$exam)); ?></time>
                    <?php foreach (['sn_exam_grade'=>'پایه','sn_exam_year'=>'سال','sn_exam_count'=>'سؤال','sn_exam_minutes'=>'دقیقه'] as $meta=>$caption):
                        $v = get_post_meta($exam->ID,$meta,true);
                        if ($v!==''): ?><small><?php echo esc_html($v.' '.$caption); ?></small><?php endif; endforeach; ?>
                </div>
            </header>
            <div class="sn-workspace-nav"><?php $row = $exam; require __DIR__ . '/simulator-links.php'; ?></div>
            <?php if (trim($exam->post_content)!==''): ?>
                <details><summary>توضیحات آزمون</summary><?php echo wp_kses_post(wpautop($exam->post_content)); ?></details>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <nav class="sn-workspace-nav" aria-label="صفحه‌های آزمون‌ها">
        <?php if ($page > 1) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['sn_page' => $page - 1, 'source' => $source, 'exam_search' => $search], $archive_url)); ?>">قبلی</a><?php endif; ?>
        <?php if ($page < $archive->max_num_pages) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['sn_page' => $page + 1, 'source' => $source, 'exam_search' => $search], $archive_url)); ?>">بعدی</a><?php endif; ?>
    </nav>

<?php
defined('ABSPATH') || exit;
$note = get_user_meta($user->ID, 'spinach_note', true);
$kind = ($_GET['kind'] ?? '') === 'score' ? 'score' : (($_GET['kind'] ?? '') === 'note' ? 'note' : '');
$page = isset($_GET['sn_page']) && is_string($_GET['sn_page']) ? max(1, absint($_GET['sn_page'])) : 1;
$args = ['post_type'=>'spinach_note_entry','post_status'=>'private','author'=>$user->ID,'posts_per_page'=>10,'paged'=>$page];
if ($kind !== '') {
    $args['meta_key'] = 'sn_entry_type';
    $args['meta_value'] = $kind;
}
$entries = new WP_Query($args);
?>
<div class="sn-notebook-frame">
    <section class="sn-notebook-timeline">
        <nav class="sn-design-tabs" aria-label="نوع یادداشت">
            <?php foreach (['' => 'همه','note'=>'یادداشت‌ها','score'=>'نمره و درصد'] as $filter => $label) : ?>
                <a href="<?php echo esc_url(add_query_arg('kind', $filter, spinach_system_panel_url('notebook'))); ?>" <?php if ($filter === $kind) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($page === 1 && $kind !== 'score' && $note) : ?>
            <article class="sn-student-card sn-note-record"><h2>یادداشت ذخیره‌شده</h2><p><?php echo nl2br(esc_html($note)); ?></p></article>
        <?php endif; ?>
        <?php foreach ($entries->posts as $entry) : ?>
            <article class="sn-student-card sn-note-record">
                <div class="sn-note-line"><span><?php echo get_post_meta($entry->ID, 'sn_entry_type', true) === 'score' ? 'نمره و درصد' : 'یادداشت'; ?></span><time><?php echo esc_html(get_post_meta($entry->ID,'sn_entry_date',true)); ?></time></div>
                <h2><?php echo esc_html($entry->post_title); ?></h2>
                <div class="sn-note-stats">
                    <?php foreach (['subject'=>'درس','score'=>'نمره','percent'=>'درصد','question_count'=>'تعداد تست'] as $key=>$label) :
                        $value = get_post_meta($entry->ID,'sn_entry_'.$key,true);
                        if ($value === '' || ($key === 'question_count' && $value === '0')) continue;
                    ?>
                        <span><?php echo esc_html($label); ?> <strong><?php echo esc_html($value); ?></strong></span>
                    <?php endforeach; ?>
                </div>
                <p><?php echo nl2br(esc_html($entry->post_content)); ?></p>
            </article>
        <?php endforeach; ?>
        <?php if (!$entries->posts && (!$note || $kind === 'score' || $page > 1)) : ?>
            <div class="sn-student-card sn-note-empty"><?php spinach_system_admin_icon('media-document'); ?><p>هنوز موردی در این بخش دفترچه ثبت نشده است.</p></div>
        <?php endif; ?>
        <?php if ($entries->max_num_pages > 1) : ?>
            <nav class="sn-workspace-nav" aria-label="صفحه‌های دفترچه">
                <?php if ($page > 1) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['kind'=>$kind,'sn_page'=>$page-1],spinach_system_panel_url('notebook'))); ?>">قبلی</a><?php endif; ?>
                <?php if ($page < $entries->max_num_pages) : ?><a class="sn-student-button" href="<?php echo esc_url(add_query_arg(['kind'=>$kind,'sn_page'=>$page+1],spinach_system_panel_url('notebook'))); ?>">بعدی</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
    <section class="sn-student-card sn-note-editor">
        <h2><?php spinach_system_admin_icon('edit'); ?> ثبت یادداشت یا نمرهٔ جدید</h2>
        <?php if (spinach_system_panel() === 'student') : ?>
        <form class="sn-workspace-form" method="post" action="<?php echo esc_url($action); ?>">
            <?php wp_nonce_field('spinach_add_note_entry'); ?><input type="hidden" name="action" value="spinach_add_note_entry">
            <div class="sn-note-fields">
                <label>عنوان <input name="title" maxlength="120" required></label>
                <label>تاریخ <input name="date" type="date" value="<?php echo esc_attr(wp_date('Y-m-d')); ?>" required></label>
                <label>درس <input name="subject" maxlength="80"></label>
                <label>درصد آزمون <input name="percent" type="number" min="0" max="100" step=".01"></label>
                <label>نمره <input name="score" maxlength="30"></label>
                <label>تعداد تست <input name="question_count" type="number" min="0" max="999999"></label>
            </div>
            <label>یادداشت من <textarea name="body" rows="6" maxlength="4000"></textarea></label>
            <button class="sn-workspace-primary">ذخیره در دفترچه</button>
        </form>
        <?php endif; ?>
    </section>
</div>

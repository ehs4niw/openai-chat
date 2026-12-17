<?php
defined('ABSPATH') || exit;
$book_experiences = get_posts([
    'post_type' => 'spinach_review',
    'post_status' => 'publish',
    'numberposts' => -1,
    'meta_key' => '_sn_catalog_related_product',
    'meta_value' => $product->get_id(), 'orderby'=>['menu_order'=>'ASC','date'=>'DESC'],
]);

if (!$book_experiences) return;
$ranked_experiences = array_filter($book_experiences, static function ($experience) {
    $context = get_post_meta($experience->ID, '_sn_catalog_context', true);
    return preg_match('/رتبه\s*[:：]?\s*[1-9۱-۹١-٩](?!\p{N})/u', $context);
});
$featured_experiences = array_slice($ranked_experiences ?: $book_experiences, 0, 3);

$render_experience = static function ($experience, $excerpt) {
    $context = get_post_meta($experience->ID, '_sn_catalog_context', true);
    $quote = trim(wp_strip_all_tags($experience->post_content));
    ?>
    <blockquote class="sn-book-quote">
        <div class="sn-book-quote-person">
            <?php if (has_post_thumbnail($experience)) : ?>
                <?php echo get_the_post_thumbnail($experience, 'thumbnail', ['alt'=>'']); ?>
            <?php else : ?>
                <span class="sn-book-quote-avatar"><?php sn_home_icon('person'); ?></span>
            <?php endif; ?>
            <div><strong><?php echo esc_html($experience->post_title); ?></strong>
            <?php if ($context !== '') : ?><small><?php echo esc_html($context); ?></small><?php endif; ?></div>
        </div>
        <?php $rating=(int)get_post_meta($experience->ID,'_sn_experience_rating',true); if($rating>=1&&$rating<=5): ?><span class="sn-review-stars" aria-label="<?php echo esc_attr($rating.' از ۵'); ?>"><?php echo esc_html(str_repeat('★',$rating).str_repeat('☆',5-$rating)); ?></span><?php endif; ?>
        <p><?php echo esc_html($excerpt ? wp_trim_words($quote, 36) : $quote); ?></p>
    </blockquote>
    <?php
};
?>
<section class="sn-card sn-book-experience" aria-labelledby="sn-book-experience-title">
    <h2 id="sn-book-experience-title"><?php sn_home_icon('trophy'); ?>
        تجربهٔ مطالعهٔ کتاب
    </h2>
    <?php if ($featured_experiences) : ?>
        <p class="sn-book-experience-intro"><?php echo $ranked_experiences ? 'تجربهٔ رتبه‌های برتر از مطالعهٔ این کتاب' : 'دیدگاه‌های ثبت‌شده دربارهٔ مطالعهٔ این کتاب'; ?></p>
        <div class="sn-product-experiences">
            <?php foreach ($featured_experiences as $experience) $render_experience($experience, true); ?>
        </div>
    <?php else : ?>
        <p class="sn-book-experience-intro">هنوز تجربه‌ای برای این کتاب منتشر نشده است.</p>
    <?php endif; ?>
    <details class="sn-book-all-experiences" id="sn-book-experiences">
        <summary>مشاهدهٔ همه تجربه‌ها <span aria-hidden="true">←</span></summary>
        <?php if ($book_experiences) : ?>
            <div class="sn-product-experiences" aria-label="همهٔ تجربه‌های کتاب">
                <?php foreach ($book_experiences as $experience) $render_experience($experience, false); ?>
            </div>
        <?php else : ?><p>هنوز تجربه‌ای برای این کتاب منتشر نشده است.</p><?php endif; ?>
    </details>
</section>

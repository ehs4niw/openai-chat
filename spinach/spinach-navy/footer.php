<?php $sn_footer_book = function_exists('is_product') && is_product() && function_exists('sn_catalog_kind') && in_array(sn_catalog_kind(get_queried_object_id()), ['book','digital-book'], true); ?>
<footer class="sn-footer sn-footer-framed"><div class="sn-frame sn-columns">
    <section><h2><img src="<?php echo esc_url(sn_asset('logo.webp')); ?>" alt=""> آکادمی اسپیناچ</h2><p>مجموعهٔ آموزشی اسپیناچ، مرجع تخصصی زیست‌شناسی کنکور، با کلاس آنلاین، کتاب، آزمون و مشاورهٔ تحصیلی.</p></section>
    <?php if ($sn_footer_book): ?><div class="sn-book-footer-links"><?php endif; ?>
    <section><h2>دسترسی‌های مهم</h2><?php sn_link('free-videos','ویدیوهای رایگان'); sn_link('reader','جزوات رایگان'); sn_link('school-textbooks','دانلود کتاب‌های درسی'); ?><a href="<?php echo esc_url(home_url('/#sn-faq')); ?>">سوالات متداول</a></section>
    <section><h2>دسترسی سریع</h2><?php sn_link('live','کلاس‌های آنلاین'); sn_link('shop','فروشگاه'); sn_link('mock-exams','آزمون‌های آزمایشی'); sn_link('free-videos','آموزش رایگان'); ?></section>
    <?php if ($sn_footer_book): ?></div><?php endif; ?>
    <section><h2>ارتباط با ما</h2><a href="tel:+984133344408" dir="ltr">041-33344408</a><a href="mailto:spinach@gmail.com">spinach@gmail.com</a><p>آذربایجان شرقی، تبریز، محله آبرسان، خیابان فارابی، پلاک یک، ساختمان پزشکان برتر</p></section>
</div><div class="sn-frame sn-copyright">تمامی حقوق برای مجموعهٔ آموزشی اسپیناچ محفوظ است · ۱۴۰۵</div></footer>
<?php wp_footer(); ?></body></html>

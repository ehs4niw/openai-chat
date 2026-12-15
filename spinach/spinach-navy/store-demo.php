<?php
$products = array(
    array('آموزش شیمی دوازدهم','دوره‌های آموزشی','دوازدهم','شیمی',1690000,'product'),
    array('پکیج جامع کنکور تجربی','پکیج‌ها','دوازدهم','زیست‌شناسی',6390000,'product'),
    array('آموزش جامع زیست دوازدهم','دوره‌های آموزشی','دوازدهم','زیست‌شناسی',1990000,'product'),
    array('پاور تست زیست دوازدهم','کتاب‌ها','دوازدهم','زیست‌شناسی',349000,'book'),
    array('پکیج ویژه یازدهم','پکیج‌ها','یازدهم','زیست‌شناسی',0,'product'),
    array('آموزش فیزیک یازدهم','دوره‌های آموزشی','یازدهم','فیزیک',0,'product'),
    array('جزوه جمع‌بندی فیزیک','جزوات و PDF','دوازدهم','فیزیک',0,'product'),
    array('توربو تست شیمی یازدهم','کتاب‌ها','یازدهم','شیمی',0,'book'),
);
$filters = array('grade'=>array('پایه تحصیلی','دهم','یازدهم','دوازدهم'),'subject'=>array('درس','زیست‌شناسی','شیمی','فیزیک','ریاضی'),'type'=>array('نوع محصول','دوره‌های آموزشی','کتاب‌ها','پکیج‌ها','جزوات و PDF'));
?>
<div class="sn-shop-grid" data-sn-store>
    <aside class="sn-card"><h2>فیلتر محصولات</h2><form data-sn-filters>
      <?php foreach ($filters as $key => $values) : ?>
        <fieldset><legend><?php echo esc_html(array_shift($values)); ?></legend>
          <?php foreach ($values as $value) : ?><label><input type="checkbox" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>"><?php echo esc_html($value); ?></label><?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="sn-button" type="submit">اعمال فیلتر</button> <button type="reset">پاک‌کردن</button>
    </form></aside>
    <section>
      <nav class="sn-category" aria-label="دسته‌بندی محصولات">
        <?php foreach (array('همه محصولات','دوره‌های آموزشی','کتاب‌ها','پکیج‌ها','جزوات و PDF') as $index => $label) : ?>
          <button type="button" class="sn-button <?php echo $index ? 'sn-light' : ''; ?>" data-sn-category="<?php echo $index ? esc_attr($label) : ''; ?>" aria-pressed="<?php echo $index ? 'false' : 'true'; ?>"><?php echo esc_html($label); ?></button>
        <?php endforeach; ?>
      </nav>
      <p data-sn-count aria-live="polite">نمایش ۸ محصول نمونه</p>
      <div class="sn-products">
      <?php foreach ($products as $i => list($title,$type,$grade,$subject,$price,$path)) : ?>
        <article class="sn-card" data-grade="<?php echo esc_attr($grade); ?>" data-subject="<?php echo esc_attr($subject); ?>" data-type="<?php echo esc_attr($type); ?>">
          <img src="<?php echo esc_url(sn_asset('product-' . ($i+1) . '.webp')); ?>" alt="" loading="lazy">
          <h3><?php echo esc_html($title); ?></h3>
          <p><?php echo esc_html($price ? number_format_i18n($price) . ' تومان' : 'محصول نمونه'); ?></p>
          <?php sn_link($path,'مشاهدهٔ طرح محصول','sn-button'); ?>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
</div>

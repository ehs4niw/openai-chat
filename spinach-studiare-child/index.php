<?php get_header(); ?>
<main class="sn-frame sn-content<?php if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) echo ' sn-commerce'; ?>">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article <?php post_class('sn-card'); ?>>
        <h1><?php if (is_singular()) { the_title(); } else { ?><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php } ?></h1>
        <?php if (function_exists('is_cart') && (is_cart() || is_checkout())) :
            $stage = is_cart() ? 1 : (is_order_received_page() ? 3 : 2); ?>
            <ol class="sn-purchase-stages" aria-label="مراحل خرید">
            <?php foreach ([1=>['cart','سبد خرید'],2=>['clipboard','تکمیل اطلاعات'],3=>['check-circle','ثبت سفارش']] as $i=>[$icon,$title]): ?>
                <li <?php if ($i===$stage) echo 'aria-current="step"'; ?>><?php sn_home_icon($icon); echo esc_html($title); ?></li>
            <?php endforeach; ?></ol>
        <?php endif; ?>
        <?php if (is_singular()) { the_content(); } else { the_excerpt(); } ?>
    </article>
<?php endwhile; the_posts_pagination(); else : ?><p>محتوایی یافت نشد.</p><?php endif; ?>
</main>
<?php get_footer(); ?>

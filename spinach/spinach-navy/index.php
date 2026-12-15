<?php get_header(); ?>
<main class="sn-frame sn-content<?php if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) echo ' sn-commerce'; ?>">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article <?php post_class('sn-card'); ?>>
        <h1><?php if (is_singular()) { the_title(); } else { ?><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php } ?></h1>
        <?php if (is_singular()) { the_content(); } else { the_excerpt(); } ?>
    </article>
<?php endwhile; the_posts_pagination(); else : ?><p>محتوایی یافت نشد.</p><?php endif; ?>
</main>
<?php get_footer(); ?>

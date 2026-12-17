<?php defined('ABSPATH') || exit; ?>
            <section class="sn-student-card" id="sn-student-courses">
                <h2><?php spinach_system_admin_icon('archive'); ?> دوره‌های خریداری‌شده</h2>
                <?php if ($courses) : ?>
                    <div class="sn-student-course-list">
                        <?php foreach ($courses as $course) : ?>
                            <a href="<?php echo esc_url(add_query_arg('course', $course->get_id(), spinach_system_panel_url('learning'))); ?>">
                                <?php echo wp_kses_post($course->get_image('woocommerce_thumbnail')); ?>
                                <strong><?php echo esc_html($course->get_name()); ?></strong>
                                <?php if (isset($course_progress[$course->get_id()])): ?>
                                    <progress max="100" value="<?php echo esc_attr($course_progress[$course->get_id()]); ?>" aria-label="پیشرفت دوره"></progress>
                                    <small><?php echo esc_html(number_format_i18n($course_progress[$course->get_id()])); ?>٪</small>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?><p class="sn-student-empty">دوره‌ای برای نمایش در خریدهای این حساب پیدا نشد.</p><?php endif; ?>
            </section>

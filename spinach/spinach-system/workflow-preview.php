<?php
defined('ABSPATH') || exit;

function spinach_workflow_preview($heading, $title_field, $placeholder, $body_field, $details, $icon, $image = '', $file_field = '') {
    ?>
    <aside class="sn-workflow-preview">
        <h3><?php echo esc_html($heading); ?></h3>
        <div class="sn-workflow-preview-card">
            <div class="sn-workflow-preview-art">
                <?php spinach_system_admin_icon($icon); ?>
                <?php if ($file_field) : ?><img data-sn-workflow-image="<?php echo esc_attr($file_field); ?>" <?php if ($image) : ?>src="<?php echo esc_url($image); ?>"<?php else : ?>hidden<?php endif; ?> alt=""><?php endif; ?>
            </div>
            <div class="sn-workflow-preview-copy">
                <strong data-sn-workflow-value="<?php echo esc_attr($title_field); ?>" data-sn-placeholder="<?php echo esc_attr($placeholder); ?>"><?php echo esc_html($placeholder); ?></strong>
                <?php if ($body_field) : ?><p data-sn-workflow-value="<?php echo esc_attr($body_field); ?>"></p><?php endif; ?>
                <dl>
                    <?php foreach ($details as $name => $label) : ?>
                        <div>
                            <dt><?php echo esc_html($label); ?></dt>
                            <dd>
                                <span data-sn-workflow-value="<?php echo esc_attr($name); ?>" data-sn-placeholder="—">—</span>
                                <?php if (in_array($name, ['sn_file', 'sn_exam_questions', 'sn_exam_answers', 'sn_exam_video', 'spinach_class_join', 'spinach_class_recording'], true)) : ?>
                                    <a data-sn-workflow-link="<?php echo esc_attr($name); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr('بررسی ' . $label . ' در زبانهٔ جدید'); ?>" hidden>بررسی پیوند</a>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </aside>
    <?php
}

<?php
defined('ABSPATH') || exit;

add_action('init', function () {
    foreach (['spinach_rank', 'spinach_review', 'spinach_handout', 'spinach_textbook'] as $type) {
        register_post_type($type, ['public' => false, 'show_ui' => false, 'rewrite' => false, 'supports'=>['title','editor','thumbnail']]);
    }
});

function spinach_catalog_validate_uploads($field, $limit) {
    $names = (array) ($_FILES[$field]['name'] ?? []);
    $count = $_POST['sn_count_' . $field] ?? null;
    $received = count(array_filter($names, 'strlen'));
    if (is_string($count) && absint($count) !== $received) {
        wp_die('سرور همهٔ تصاویر انتخاب‌شده را دریافت نکرد. تصاویر را در تعداد کمتر ذخیره کنید.', '', ['response' => 400, 'back_link' => true]);
    }
    if ($received > $limit) {
        wp_die('تعداد تصاویر بیش از حد مجاز هر ذخیره است.', '', ['response' => 400, 'back_link' => true]);
    }
    foreach ($names as $index => $name) {
        if (!$name) continue;
        $errors = (array) ($_FILES[$field]['error'] ?? []);
        if (($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            wp_die(esc_html('آپلود فایل «' . $name . '» ناموفق بود. حجم فایل و محدودیت سرور را بررسی کنید.'), '', ['response' => 400, 'back_link' => true]);
        }
    }
    return $received;
}

function spinach_catalog_uploads($field, $limit) {
    if (!spinach_catalog_validate_uploads($field, $limit)) return [];
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $files = $_FILES[$field];
    $uploaded = [];
    foreach (array_slice((array) $files['name'], 0, $limit, true) as $index => $name) {
        if (!$name) {
            continue;
        }
        $_FILES['spinach_catalog_image'] = array_map(static function ($values) use ($index) {
            return is_array($values) ? ($values[$index] ?? null) : $values;
        }, array_intersect_key($files, array_flip(['name', 'type', 'tmp_name', 'error', 'size'])));
        $id = media_handle_upload('spinach_catalog_image', 0, [], [
            'test_form' => false, 'mimes' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
        ]);
        unset($_FILES['spinach_catalog_image']);
        if (is_wp_error($id)) {
            wp_die(esc_html($name . ' — ' . $id->get_error_message()), '', ['response' => 400, 'back_link' => true]);
        }
        $uploaded[] = $id;
    }
    return $uploaded;
}

function spinach_catalog_fields($tab) {
    $fields = [
        'manage-handouts' => ['file' => ['نشانی فایل جزوه (PDF یا لینک مطالعه)', 'url'], 'subject' => ['درس یا پایه', 'text']],
        'manage-ranks' => ['rank' => ['رتبه', 'number'], 'track' => ['رشته', 'text'], 'year' => ['سال کنکور', 'number']],
        'manage-testimonials' => ['context' => ['پایه، درس یا دورهٔ مرتبط', 'text']],
        'manage-books' => [
            'grade' => ['پایه', 'text'], 'subject' => ['درس', 'text'],
            'author' => ['نویسنده', 'text'], 'publisher' => ['ناشر', 'text'],
            'format' => ['قطع', 'text'], 'pages' => ['تعداد صفحات', 'number'],
            'edition' => ['نوبت چاپ', 'text'], 'year' => ['سال چاپ', 'number'], 'isbn' => ['شابک', 'text'],
        ],
        'manage-products' => ['grade' => ['پایه', 'text'], 'subject' => ['درس', 'text']],
        'manage-courses' => ['subject' => ['درس', 'text'], 'teacher' => ['مدرس', 'text'], 'grade' => ['پایه', 'text'], 'trailer' => ['لینک ویدیوی معرفی', 'url']],
    ];
    return $fields[$tab] ?? [];
}

function spinach_catalog_value($type, $key) {
    $value = $_POST['sn_' . $key] ?? '';
    $value = is_string($value) ? wp_unslash($value) : '';
    return $type === 'url' ? esc_url_raw($value, ['http', 'https']) : sanitize_text_field($value);
}

function spinach_catalog_lessons($course) {
    $lessons = $course->get_meta('_sn_course_lessons');
    return sn244_native_lessons($course,is_array($lessons) ? $lessons : []);
}

function spinach_catalog_save_product($product, $tab) {
    if ($tab === 'manage-books') {
        foreach (['sn_cover' => 1, 'sn_gallery' => 12, 'sn_samples' => 12] as $field => $limit) {
            spinach_catalog_validate_uploads($field, $limit);
        }
    }
    $only_media = $tab === 'manage-books' && $product->get_id() && ($_POST['sn_save_media'] ?? '') === '1';
    if (!$only_media) {
        spinach_catalog_save_details($product, $tab);
    }
    spinach_catalog_save_images($product, $tab);
    if ($tab === 'manage-courses') spinach_catalog_save_lessons($product);
}

function spinach_catalog_save_details($product, $tab) {
    if (isset($_POST['sn_editor'])) {
        spinach_catalog_save_editor($product, $tab);
    } elseif ($tab === 'manage-products' && isset($_POST['sn_kind'])) {
        $product->update_meta_data('_sn_catalog_kind', spinach_catalog_value('text', 'kind') === 'pdf' ? 'pdf' : 'product');
    }
    foreach (spinach_catalog_fields($tab) as $key => [$label, $type]) {
        $product->update_meta_data('_sn_catalog_' . $key, spinach_catalog_value($type, $key));
    }
    $product->set_short_description(sanitize_textarea_field(wp_unslash($_POST['sn_summary'] ?? '')));
    $product->update_meta_data('_sn_catalog_features', sanitize_textarea_field(wp_unslash($_POST['sn_features'] ?? '')));
}

function spinach_catalog_save_images($product, $tab) {
    $cover = spinach_catalog_uploads('sn_cover', 1);
    if ($cover) {
        $product->set_image_id($cover[0]);
    }
    $gallery = spinach_catalog_uploads('sn_gallery', 12);
    if (isset($_POST['sn_editor'])) {
        $retained = array_intersect(array_map('absint', (array) ($_POST['sn_gallery_ids'] ?? [])), $product->get_gallery_image_ids());
        $product->set_gallery_image_ids(array_values(array_unique(array_merge($retained, $gallery))));
    } elseif ($gallery || isset($_POST['sn_clear_gallery'])) {
        $product->set_gallery_image_ids(array_merge(isset($_POST['sn_clear_gallery']) ? [] : $product->get_gallery_image_ids(), $gallery));
    }
    if ($tab === 'manage-books') {
        $samples = spinach_catalog_uploads('sn_samples', 12);
        $existing = array_filter((array) $product->get_meta('_sn_book_samples'));
        $selected = isset($_POST['sn_editor']) ? array_values(array_intersect(
            array_map('absint', (array) ($_POST['sn_sample_ids'] ?? [])), array_map('absint', $existing)
        )) : (isset($_POST['sn_clear_samples']) ? [] : $existing);
        $product->update_meta_data('_sn_book_samples', array_values(array_unique(array_merge($selected, $samples))));
    }
}

function spinach_catalog_save_lessons($product) {
        if (!isset($_POST['sn_lessons']) && !isset($_POST['sn244_lessons_present'])) return;
        $product->update_meta_data('_sn244_native_ready','no');
        $lessons = [];
        $submitted = isset($_POST['sn_lessons']) && is_array($_POST['sn_lessons']) ? wp_unslash($_POST['sn_lessons']) : [];
        $existing = (array)$product->get_meta('_sn_course_lessons');
        foreach (array_slice($submitted, 0, 100, true) as $key => $lesson) {
            if (!is_array($lesson) || !isset($lesson['title']) || !is_string($lesson['title']) || !trim($lesson['title'])) {
                continue;
            }
            $key = isset($existing[$key]) ? $key : wp_generate_uuid4();
            foreach (['chapter', 'title', 'video', 'resource', 'notes', 'duration', 'markers', 'resources', 'reader_pages', 'checklist', 'preview', 'practice', 'exam', 'stage_exam'] as $field) {
                $value = isset($lesson[$field]) && is_string($lesson[$field]) ? $lesson[$field] : '';
                $lessons[$key][$field] = in_array($field, ['video', 'resource'], true) ? esc_url_raw($value, ['http', 'https']) : sanitize_textarea_field($value);
            }
        }
        $product->update_meta_data('_sn_course_lessons', $lessons);
}

function spinach_catalog_student_course($id, $user) {
    if (!$id || !function_exists('wc_get_product') || spinach_system_panel() !== 'student') {
        return null;
    }
    $product = wc_get_product($id);
    if (!$product || $product->get_status() !== 'publish' || (!in_array($product->get_meta('_sn_catalog_kind'), ['course','package'], true) && !has_term([
        'spinach-courses', 'spinach-free-courses', 'دوره‌های آموزشی', 'دوره رایگان',
    ], 'product_cat', $id))) {
        return null;
    }
    $free = $product->get_price() !== '' && has_term(['spinach-free-courses', 'دوره رایگان'], 'product_cat', $id) && (float) $product->get_price() === 0.0;
    if ($free || isset(sn243_paid_items($user->ID)[$id]) || in_array((int) $id, sn_package_entitlements('course', $user->ID), true)) {
        return $product;
    }
    $packages = get_posts(['post_type'=>'product','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids',
        'meta_key'=>'_sn_catalog_kind','meta_value'=>'package']);
    foreach ($packages as $package_id) {
        $package = wc_get_product($package_id);
        if ($package && in_array($id, array_map('intval', (array) $package->get_meta('_sn_package_courses')), true)
            && $package->get_price() !== '' && (float) $package->get_price() === 0.0
            && has_term(['spinach-free-courses','دوره رایگان'], 'product_cat', $package->get_id())) {
            return $product;
        }
    }
    return null;
}

add_action('admin_post_spinach_finish_lesson', function () {
    $id = absint($_POST['course'] ?? 0);
    spinach_quiz_guard('student', 'spinach_finish_lesson_' . $id);
    $user = wp_get_current_user();
    $course = spinach_catalog_student_course($id, $user);
    $lesson = isset($_POST['lesson']) && is_string($_POST['lesson']) ? sanitize_key($_POST['lesson']) : '';
    if (!$course || !isset(spinach_catalog_lessons($course)[$lesson])) {
        wp_die('جلسه در دسترس نیست.', '', ['response' => 403]);
    }
    if (isset($_POST['save_checklist'])) {
        $lesson_data = spinach_catalog_lessons($course)[$lesson];
        $tasks = spinach_catalog_lines($lesson_data['checklist'] ?? '');
        $selected = array_intersect(array_keys($tasks), array_map('absint', (array) ($_POST['lesson_task'] ?? [])));
        update_user_meta($user->ID, 'spinach_lesson_tasks_' . $id . '_' . $lesson, array_values($selected));
    } else {
        update_user_meta($user->ID, 'spinach_lesson_done_' . $id . '_' . $lesson, 1);
    }
    update_user_meta($user->ID, 'spinach_course_last_' . $id, $lesson);
    update_user_meta($user->ID, 'spinach_last_course', $id);
    spinach_quiz_redirect('learning', ['course' => $id, 'lesson' => $lesson]);
});

function spinach_catalog_save_editor($product, $tab) {
    $book = $tab === 'manage-books';
    $kind = spinach_catalog_value('text', 'kind');
    if (!in_array($kind, $book ? ['book','digital-book'] : ['course','package'], true)) {
        $kind = $book ? 'book' : 'course';
    }
    $product->update_meta_data('_sn_catalog_kind', $kind);
    $slug = spinach_catalog_value('text', 'slug');
    if ($slug !== '') {
        $product->set_slug(sanitize_title($slug));
    }
    if (!$book) {
        foreach (['before', 'after'] as $state) {
            foreach (['title', 'message', 'button'] as $part) {
                $key = $state . '_' . $part;
                if (!isset($_POST['sn_' . $key]) || !is_string($_POST['sn_' . $key])) continue;
                $value = wp_unslash($_POST['sn_' . $key]);
                $product->update_meta_data('_sn_catalog_' . $key, $part === 'message'
                    ? sanitize_textarea_field($value) : sanitize_text_field($value));
            }
        }
        $hero = spinach_catalog_uploads('sn_course_hero', 1);
        if ($hero) {
            $product->update_meta_data('_sn_course_hero', $hero[0]);
        } elseif (isset($_POST['sn_remove_course_hero'])) {
            $product->delete_meta_data('_sn_course_hero');
        }
    }
    $visibility = spinach_catalog_value('text', 'visibility');
    if (in_array($visibility, ['visible','hidden','catalog','search'], true)) $product->set_catalog_visibility($visibility);
    if ($product->is_type('simple')) {
        $sale = wc_format_decimal(spinach_catalog_value('text', 'sale_price'));
        $regular = wc_format_decimal(isset($_POST['price']) && is_string($_POST['price']) ? wp_unslash($_POST['price']) : '');
        if ($sale !== '' && ($regular === '' || (float) $sale >= (float) $regular || (float) $sale < 0)) {
            wp_die('قیمت تخفیف باید کمتر از قیمت عادی باشد.', '', ['response'=>400,'back_link'=>true]);
        }
        $product->set_sale_price(!isset($_POST['sn_free_course']) ? $sale : '');
    }
    if ($book) {
        $product->update_meta_data('_sn_free_shipping', isset($_POST['sn_free_shipping']) ? 'yes' : 'no');
        $sku = spinach_catalog_value('text', 'sku');
        $owner = $sku ? wc_get_product_id_by_sku($sku) : 0;
        if ($owner && $owner !== $product->get_id()) {
            wp_die('شناسهٔ کالا قبلاً ثبت شده است.', '', ['response'=>400,'back_link'=>true]);
        }
        $product->set_sku($sku);
        $stock = spinach_catalog_value('text', 'stock');
        $product->set_manage_stock($stock !== '');
        if ($stock !== '') {
            $product->set_stock_quantity(max(0, (int) $stock));
        }
        $shipping_class = absint(spinach_catalog_value('text', 'shipping_class'));
        $product->set_shipping_class_id($shipping_class && term_exists($shipping_class, 'product_shipping_class') ? $shipping_class : 0);
        $product->set_weight(wc_format_decimal(spinach_catalog_value('text', 'weight')));
        $product->set_reviews_allowed(isset($_POST['sn_reviews_enabled']));
        $product->set_upsell_ids(array_values(array_filter(array_map('absint', (array) ($_POST['sn_related'] ?? [])), static function ($id) use ($product) {
            return $id !== $product->get_id() && get_post_type($id) === 'product' && get_post_status($id) === 'publish';
        })));
        $file = spinach_catalog_value('url', 'digital_file');
        if($kind==='digital-book' && $file==='' && $product->get_downloads()) { $downloads=array_values($product->get_downloads()); $file=$downloads[0]->get_file(); }
        $product->set_virtual($kind === 'digital-book');
        $product->set_downloadable($kind === 'digital-book' && $file !== '');
        if ($product->get_downloadable()) {
            $download = new WC_Product_Download();
            $existing = array_values($product->get_downloads());
            $download->set_id($existing ? $existing[0]->get_id() : wp_generate_uuid4());
            $download->set_name($product->get_name());
            $download->set_file($file);
            $downloads=$product->get_downloads(); $downloads[$download->get_id()]=$download; $product->set_downloads($downloads);
        }
    } else {
        $product->set_virtual(true);
        $members = $kind === 'package' ? array_values(array_filter(array_map('absint', (array) ($_POST['sn_package_courses'] ?? [])), static function ($id) use ($product) {
            return $id !== $product->get_id() && get_post_type($id) === 'product' && get_post_status($id) === 'publish'
                && has_term(['spinach-courses','spinach-free-courses','دوره‌های آموزشی','دوره رایگان'], 'product_cat', $id)
                && get_post_meta($id, '_sn_catalog_kind', true) !== 'package';
        })) : [];
        $product->update_meta_data('_sn_package_courses', array_values(array_unique($members)));
    }
}

function spinach_catalog_link_experiences($product_id) {
    $wanted = array_map('absint', (array) ($_POST['sn_experiences'] ?? []));
    $current = get_posts(['post_type'=>'spinach_review','post_status'=>['publish','draft'],'numberposts'=>-1,'fields'=>'ids',
        'meta_key'=>'_sn_catalog_related_product','meta_value'=>$product_id]);
    // Existing experiences are managed in the dedicated editor; media saves must not unlink them.
    foreach ($wanted as $review) {
        if (get_post_type($review) === 'spinach_review' && !(int) get_post_meta($review, '_sn_catalog_related_product', true)) {
            update_post_meta($review, '_sn_catalog_related_product', $product_id);
        }
    }
}

function spinach_catalog_lines($text) {
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), 'strlen'));
}

add_filter('woocommerce_package_rates', function ($rates, $package) {
    $items = $package['contents'] ?? [];
    if (!$items) return $rates;
    foreach ($items as $item) {
        if ($item['data']->get_meta('_sn_free_shipping') !== 'yes') return $rates;
    }
    foreach ($rates as $rate) {
        $rate->set_cost(0);
        $rate->set_taxes(array_fill_keys(array_keys($rate->get_taxes()), 0));
    }
    return $rates;
}, 20, 2);

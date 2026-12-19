<?php
defined('ABSPATH') || exit;

function spinach_system_admin_tabs() {
    return [
        'manage-students' => ['groups', 'دانش‌آموزان'],
        'manage-consultation' => ['format-audio', 'تنظیمات صفحهٔ مشاوره'],
        'manage-advisors' => ['groups', 'مشاوران'],
        'manage-courses' => ['archive', 'دوره‌ها و پکیج‌ها'],
        'manage-products' => ['archive', 'محصولات فروشگاه'],
        'manage-handouts' => ['media-document', 'جزوات کتابخانه'],
        'library-featured'=>['star-filled','منابع پیشنهادی کتابخانه'], 'book-experiences'=>['comment','تجربه مطالعه کتاب'],
        'manage-textbooks' => ['book', 'کتاب‌های درسی وزارت آموزش‌وپرورش'],
        'manage-ranks' => ['trophy', 'رتبه‌های برتر'],
        'manage-testimonials' => ['comment', 'نظرات دانش‌آموزان'],
        'manage-books' => ['book', 'کتاب‌ها'],
        'manage-articles' => ['media-document', 'مقالات'],
        'manage-reports' => ['list', 'گزارش‌ها'],
        'manage-settings' => ['edit', 'تنظیمات'],
        'manage-classes' => ['video-alt3', 'مدیریت کلاس‌ها'],
        'educational-content' => ['archive','آموزش و فروشگاه'],
        'add-resource' => ['plus','افزودن منبع جدید'],
        'shop-facets' => ['list','دسته‌بندی و فیلترهای فروشگاه'],
        'class-new' => ['video-alt3','تعریف کلاس جدید'],
        'class-teachers' => ['groups','مدیریت استادان'],
        'class-members' => ['groups','تخصیص دانش‌آموزان'],
        'class-attendance' => ['clipboard','گزارش حضور و غیاب'],
        'admin-builder' => ['archive', 'آزمون‌ساز'],
        'question-bank' => ['list', 'بانک سؤال'],
        'simulators' => ['clipboard', 'مدیریت آرشیو آزمون‌های آزمایشی'],
    ];
}

function spinach_system_admin_content($tab) {
    $choices = [
        'manage-handouts' => 'spinach_handout', 'manage-ranks' => 'spinach_rank', 'manage-testimonials' => 'spinach_review', 'manage-products' => 'product',
        'manage-articles' => 'post', 'manage-classes' => 'spinach_class',
        'manage-courses' => 'product', 'manage-books' => 'product', 'simulators' => 'spinach_mock_exam',
    ];
    return $choices[$tab] ?? '';
}

function spinach_system_admin_fields($tab) {
    if ($tab === 'simulators') {
        return [
            'sn_exam_year' => ['سال برگزاری', 'number'], 'sn_exam_grade' => ['پایهٔ تحصیلی', 'text'],
            'sn_exam_type' => ['نوع آزمون', 'text'], 'sn_exam_count' => ['تعداد سؤال', 'number'],
            'sn_exam_minutes' => ['مدت آزمون (دقیقه)', 'number'], 'sn_exam_questions' => ['لینک دفترچهٔ سؤال (PDF)', 'url'],
            'sn_exam_answers' => ['لینک پاسخ‌نامهٔ تشریحی (PDF)', 'url'], 'sn_exam_video' => ['لینک پاسخ‌نامهٔ ویدیویی', 'url'],
        ];
    }
    if ($tab === 'manage-classes') {
        return [
            'spinach_class_start' => ['زمان شروع', 'datetime-local'], 'spinach_class_teacher' => ['مدرس', 'text'],
            'spinach_class_join' => ['لینک کلاس زنده', 'url'], 'spinach_class_recording' => ['لینک جلسهٔ ضبط‌شده', 'url'],
        ];
    }
    return [];
}

function spinach_system_admin_catalog_term($tab) {
    if ($tab === 'manage-products') {
        return (int) get_option('default_product_cat');
    }
    if ($tab === 'manage-courses' && isset($_POST['sn_free_course'])) {
        $term = get_term_by('slug', 'spinach-free-courses', 'product_cat') ?: get_term_by('name', 'دوره رایگان', 'product_cat');
        $created = $term ?: wp_insert_term('دوره رایگان', 'product_cat', ['slug' => 'spinach-free-courses']);
        return is_wp_error($created) ? 0 : (int) ($term ? $term->term_id : $created['term_id']);
    }
    $slug = $tab === 'manage-books' ? 'spinach-books' : 'spinach-courses';
    $name = $tab === 'manage-books' ? 'کتاب‌ها' : 'دوره‌های آموزشی';
    $term = get_term_by('slug', $slug, 'product_cat') ?: get_term_by('name', $name, 'product_cat');
    if ($term) {
        return $term->term_id;
    }
    $created = wp_insert_term($name, 'product_cat', ['slug' => $slug]);
    return is_wp_error($created) ? 0 : (int) $created['term_id'];
}

add_action('admin_post_spinach_admin_save', function () {
    if (spinach_system_panel() !== 'admin') {
        wp_die('دسترسی محدود است.', '', ['response' => 403]);
    }
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        wp_die('درخواست ذخیره به سرور نرسید؛ احتمالاً حجم فایل‌ها از post_max_size بیشتر است. تصاویر را در چند نوبت ذخیره کنید.', '', ['response' => 413, 'back_link' => true]);
    }
    $field = static function ($key) {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
    };
    $tab = sanitize_key($field('tab'));
    if (!isset(spinach_system_admin_tabs()[$tab])) {
        wp_die('بخش نامعتبر است.', '', ['response' => 400]);
    }
    $id = absint($field('id'));
    check_admin_referer('spinach_admin_save_' . $tab . '_' . $id);
    $return = spinach_system_panel_url($tab);
    $type = spinach_system_admin_content($tab);

    if ($tab === 'manage-consultation') {
        $settings = spinach_consultation_settings();
        $settings['title'] = sanitize_text_field($field('consult_title')) ?: 'مرکز مشاورهٔ تحصیلی';
        foreach (['intro', 'benefits', 'guide'] as $key) {
            $settings[$key] = sanitize_textarea_field($field('consult_' . $key));
        }
        $image = spinach_catalog_uploads('consult_image', 1);
        $settings['image'] = $image[0] ?? $settings['image'];
        $settings['free'] = $field('consult_free') === '1';
        update_option('spinach_consultation_page', $settings);
    } elseif ($tab === 'manage-settings') {
        $title = sanitize_text_field($field('site_title'));
        if ($title === '') {
            wp_die('عنوان سایت را وارد کنید.', '', ['response' => 400]);
        }
        $images = (array) get_option('spinach_home_images', []);
        foreach (['hero', 'mentor'] as $slot) {
            $upload = spinach_catalog_uploads('sn_home_' . $slot, 1);
            if ($upload) {
                $images[$slot] = $upload[0];
            } elseif (isset($_POST['sn_reset_' . $slot])) {
                unset($images[$slot]);
            }
        }
        update_option('spinach_home_images', $images);
        do_action('litespeed_purge_url', home_url('/'));
        update_option('blogname', $title);
        update_option('blogdescription', sanitize_text_field($field('site_description')));
        $visibility = $field('store_visibility');
        if (function_exists('wc_get_product') && in_array($visibility, ['yes', 'no'], true)) {
            update_option('woocommerce_coming_soon', $visibility);
        }
    } elseif (in_array($tab, ['manage-students', 'manage-advisors'], true)) {
        $role = $tab === 'manage-students' ? 'spinach_student' : 'spinach_advisor';
        $existing = $id ? get_userdata($id) : false;
        if (($id && (!$existing || !in_array($role, $existing->roles, true) || !current_user_can('edit_user', $id))) ||
            (!$id && !current_user_can('create_users'))) {
            wp_die('دسترسی محدود است.', '', ['response' => 403]);
        }
        $name = sanitize_text_field($field('name'));
        $email = sanitize_email($field('email'));
        if ($name === '' || !is_email($email)) {
            wp_die('نام و ایمیل معتبر وارد کنید.', '', ['response' => 400]);
        }
        $data = ['display_name' => $name, 'user_email' => $email];
        if ($existing) {
            $result = wp_update_user(['ID' => $id] + $data);
        } else {
            $login = sanitize_user($field('login'), true);
            $result = $login === '' ? new WP_Error('login', 'نام کاربری معتبر وارد کنید.') :
                wp_insert_user($data + ['user_login' => $login, 'user_pass' => wp_generate_password(), 'role' => $role]);
            if (!is_wp_error($result)) {
                wp_new_user_notification($result, null, 'user');
            }
        }
        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()), '', ['response' => 400]);
        }
        if ($role === 'spinach_advisor') {
            $profile = spinach_consultation_profile($result);
            foreach (['intro', 'grades', 'streams', 'specialties'] as $key) {
                $profile[$key] = sanitize_textarea_field($field('profile_' . $key));
            }
            $image = spinach_catalog_uploads('profile_image', 1);
            $profile['image'] = $image[0] ?? $profile['image'];
            $profile['order'] = absint($field('profile_order'));
            $profile['published'] = $field('profile_published') === '1';
            update_user_meta($result, 'spinach_public_profile', $profile);
        }
        if ($role === 'spinach_student') {
            foreach (['group', 'class', 'tag'] as $key) {
                if (isset($_POST['exam_' . $key])) {
                    update_user_meta($result, 'spinach_exam_' . $key, wp_slash(sanitize_text_field($field('exam_' . $key))));
                }
            }
            foreach (['advisor', 'parent'] as $related_role) {
                $choice = absint($field($related_role));
                $related = $choice ? get_userdata($choice) : false;
                if (!$choice) {
                    delete_user_meta($result, 'spinach_' . $related_role . '_id');
                } elseif ($related && in_array('spinach_' . $related_role, $related->roles, true)) {
                    update_user_meta($result, 'spinach_' . $related_role . '_id', $choice);
                }
            }
        }
    } elseif ($type) {
        $existing = $id ? get_post($id) : null;
        if ($tab === 'simulators' && $existing && get_post_meta($existing->ID, '_sn_built_exam', true)) {
            wp_die('این آزمون در آزمون‌ساز مدیریت می‌شود.', '', ['response' => 400, 'back_link' => true]);
        }
        $type_object = get_post_type_object($type);
        $status = $field('status');
        $allowed = $type === 'spinach_mock_exam' ? ['draft', 'publish', 'private'] : ['draft', 'publish'];
        $save_media = $tab === 'manage-books' && $field('sn_save_media') === '1';
        if ($save_media) {
            $allowed = ['draft', 'publish', 'private', 'pending', 'future'];
            $status = $existing ? $existing->post_status : 'draft';
        }
        if (!$type_object || ($id && (!$existing || $existing->post_type !== $type || !current_user_can('edit_post', $id))) ||
            (!$id && !current_user_can($type_object->cap->create_posts)) ||
            (in_array($status, ['publish','private'], true) && !current_user_can($type_object->cap->publish_posts))) {
            wp_die('دسترسی محدود است.', '', ['response' => 403]);
        }
        $title = sanitize_text_field($field('title'));
        if ($title === '' || !in_array($status, $allowed, true)) {
            wp_die('عنوان و وضعیت معتبر وارد کنید.', '', ['response' => 400]);
        }
        if (($tab === 'manage-ranks' && !preg_match('/^[1-9][0-9]*$/D', $field('sn_rank')))
            || ($tab === 'manage-testimonials' && $status === 'publish' && !trim(wp_strip_all_tags($field('content'))))) {
            wp_die('رتبه یا متن نظر را وارد کنید.', '', ['response' => 400, 'back_link' => true]);
        }
        if ($tab === 'manage-handouts' && $status === 'publish' && !spinach_catalog_value('url', 'file')) {
            wp_die('برای انتشار جزوه، نشانی فایل را وارد کنید.', '', ['response' => 400, 'back_link' => true]);
        }
        $content = wp_kses_post($field('content'));

        if ($type === 'product') {
            sn_shop_facet_validate();
            $legacy_facets=[]; foreach(sn_shop_facets() as $facet=>$label) $legacy_facets[$facet]=$id?get_post_meta($id,'_sn_catalog_'.$facet,true):'';
            $product = $id ? wc_get_product($id) : new WC_Product_Simple();
            if (!$product || !taxonomy_exists('product_cat')) {
                wp_die('محصول یا ووکامرس در دسترس نیست.', '', ['response' => 400]);
            }
            if ($tab === 'manage-courses' && $id && $product->get_meta('_sn244_native_lesson_map') && isset($_POST['sn_editor'])) {
                $revision = $field('sn_native_revision');
                if (!sn244_core_ready() || !$revision || !hash_equals(sn_native_curriculum_revision($product), $revision)) {
                    wp_die('سرفصل بومی از زمان باز شدن فرم تغییر کرده یا افزونهٔ استادیار در دسترس نیست. فرم را دوباره باز کنید.', '', ['response'=>409,'back_link'=>true]);
                }
            }
            if ($save_media && $id) {
                if ($product->get_meta('_sn_catalog_kind') &&
                    !in_array($product->get_meta('_sn_catalog_kind'), ['book','digital-book'], true)) {
                    wp_die('این محصول کتاب نیست.', '', ['response'=>400]);
                }
                spinach_catalog_save_product($product, $tab);
                $product->save();
                $media = $field('sn_media_tab') === 'gallery' ? 'gallery' : 'samples';
                wp_safe_redirect(add_query_arg(['edit'=>$id,'sn_media'=>$media], $return).'#sn-admin-editor',303);
                exit;
            }
            $term_id = spinach_system_admin_catalog_term($tab);
            if (!$term_id) {
                wp_die('دستهٔ محصول ساخته نشد.', '', ['response' => 500]);
            }
            $product->set_name($title);
            $product->set_description($content);
            if ($tab === 'manage-courses' && isset($_POST['sn_editor']) && $status === 'publish') {
                $requested = $field('sn_publish_at');
                if ($requested !== '') {
                    $publish_at = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $requested, wp_timezone());
                    if (!$publish_at || $publish_at->format('Y-m-d\TH:i') !== $requested || $publish_at->getTimestamp() < time() + MINUTE_IN_SECONDS) {
                        wp_die('زمان انتشار باید دست‌کم یک دقیقه بعد از زمان فعلی باشد.', '', ['response'=>400, 'back_link'=>true]);
                    }
                    $product->set_date_created($publish_at->getTimestamp());
                    $status = 'future';
                } elseif ($product->get_status() === 'future') {
                    $product->set_date_created(time());
                }
            }
            $product->set_status($status);
            $categories = $product->get_category_ids();
            if ($tab === 'manage-courses') {
                foreach (['spinach-free-courses', 'دوره رایگان'] as $name) {
                    $term = get_term_by('slug', $name, 'product_cat') ?: get_term_by('name', $name, 'product_cat');
                    if ($term) {
                        $categories = array_diff($categories, [(int) $term->term_id]);
                    }
                }
            }
            $product->set_category_ids(array_unique(array_merge($categories, [$term_id])));
            try {
                sn244_commerce_validate($product,$tab,$status);
                if ($tab === 'manage-courses' && isset($_POST['sn_ui_course'])) {
                    sn_course_ui_apply($product,$status);
                }
                spinach_catalog_save_product($product, $tab);
                if ($product->is_type('simple')) {
                    $price = $tab === 'manage-courses' && isset($_POST['sn_free_course']) ? '0' : wc_format_decimal($field('price'));
                    if ($tab === 'manage-courses' && isset($_POST['sn_editor'])) {
                        $product->update_meta_data('_sn_paid_regular', wc_format_decimal($field('price')));
                        $product->update_meta_data('_sn_paid_sale', wc_format_decimal($field('sn_sale_price')));
                    }
                    $product->set_regular_price($price);
                    if ($price === '0') {
                        $product->set_sale_price('');
                    }
                }
                sn244_commerce_apply($product,$tab,$term_id);
                $product->save();
                sn_shop_facet_save($product->get_id(),$legacy_facets);
                $sn27_kind=$product->get_meta('_sn_catalog_kind');
                sn27_save_specs($product->get_id(),$sn27_kind==='pdf'?($product->get_meta('_sn244_resource_type')?:'pdf'):$sn27_kind);
                if (sn244_text('sn244_commerce')==='1') {
                    $sync=sn244_after_product_save($product,$tab);
                    $return=add_query_arg(['edit'=>$product->get_id()],$return);
                    if ($sync) $return=add_query_arg('sn244_sync',$sync,$return);
                }
                if ($save_media) {
                    $media_tab = $field('sn_media_tab') === 'gallery' ? 'gallery' : 'samples';
                    $return = add_query_arg(['edit' => $product->get_id(), 'sn_media' => $media_tab], $return) . '#sn-admin-editor';
                }
                if ($tab === 'manage-books' && isset($_POST['sn_editor'])) {
                    spinach_catalog_link_experiences($product->get_id());
                }
            } catch (WC_Data_Exception $error) {
                wp_die(esc_html($error->getMessage()), '', ['response' => 400, 'back_link' => true]);
            }
        } else {
            $data = ['ID' => $id, 'post_type' => $type, 'post_title' => $title, 'post_content' => $content, 'post_status' => $status];
            if ($tab === 'manage-articles' && isset($_POST['article_excerpt'], $_POST['article_slug'])) {
                $data['post_excerpt'] = sanitize_textarea_field($field('article_excerpt'));
                $data['post_name'] = sanitize_title($field('article_slug'));
            }
            $cover = in_array($tab, ['manage-ranks', 'manage-testimonials', 'manage-articles'], true)
                ? spinach_catalog_uploads('sn_cover', 1) : [];
            $result = wp_insert_post(wp_slash($data), true);
            if (!$result || is_wp_error($result)) {
                wp_die('ذخیره انجام نشد.', '', ['response' => 500]);
            }
            foreach (spinach_catalog_fields($tab) as $key => [$label, $input]) {
                update_post_meta($result, '_sn_catalog_' . $key, wp_slash(spinach_catalog_value($input, $key)));
            }
            if ($tab === 'manage-testimonials' && isset($_POST['sn_related_product'])) {
                $related = absint($field('sn_related_product'));
                update_post_meta($result, '_sn_catalog_related_product', get_post_type($related) === 'product' ? $related : 0);
            }
            if ($cover) {
                set_post_thumbnail($result, $cover[0]);
            }
            foreach (spinach_system_admin_fields($tab) as $key => [$label, $input]) {
                $value = $field($key);
                if ($input === 'url') {
                    $value = esc_url_raw($value, ['https','http']);
                } else {
                    $value = sanitize_text_field($value);
                }
                update_post_meta($result, $key, wp_slash($value));
            }
            if ($tab === 'simulators') {
                $source = sanitize_text_field($field('source'));
                $terms = wp_set_object_terms($result, $source === '' ? [] : [$source], 'spinach_exam_source');
                if (is_wp_error($terms)) {
                    wp_die('ذخیرهٔ منبع آزمون انجام نشد.', '', ['response' => 500]);
                }
            }
        }
    } else {
        wp_die('این بخش فرم ذخیره ندارد.', '', ['response' => 400]);
    }
    wp_safe_redirect(add_query_arg('saved', '1', $return), 303);
    exit;
});

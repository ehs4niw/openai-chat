<?php
defined('ABSPATH') || exit;

function sn_private_pdf_directory() {
    if (!defined('SPINACH_PRIVATE_PDF_DIR') || !is_string(SPINACH_PRIVATE_PDF_DIR)) return '';
    $folder = realpath(SPINACH_PRIVATE_PDF_DIR);
    $document_root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$folder || !is_dir($folder) || (!$document_root && PHP_SAPI !== 'cli')) return '';

    $uploads = wp_get_upload_dir();
    foreach ([$document_root, ABSPATH, WP_CONTENT_DIR, $uploads['basedir']] as $root) {
        if (!$root || !($root = realpath($root))) continue;
        $prefix = trailingslashit(wp_normalize_path($root));
        if (strpos(trailingslashit(wp_normalize_path($folder)), $prefix) === 0) return '';
    }
    return $folder;
}

function sn_private_pdf_path($reference) {
    $directory = sn_private_pdf_directory();
    if (!$directory || !is_string($reference) || strpos($reference, $directory . DIRECTORY_SEPARATOR) !== 0) return '';
    $path = realpath($reference);
    return $path && dirname($path) === $directory && preg_match('/^[a-f0-9-]{36}\.pdf$/D', basename($path)) &&
        is_file($path) && is_readable($path) ? $path : '';
}

function sn_store_uploaded_pdf($upload) {
    if (!current_user_can('upload_files') || !is_array($upload) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK ||
        !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
        throw new WC_Data_Exception('sn244_upload', 'بارگذاری PDF ناموفق بود.');
    }
    $directory = sn_private_pdf_directory();
    if (!$directory || !is_writable($directory)) {
        throw new WC_Data_Exception('sn_pdf_storage', 'پوشهٔ خصوصی PDF خارج از مسیر وب پیکربندی نشده است.');
    }
    $handle = fopen($upload['tmp_name'], 'rb');
    $valid = $handle && fread($handle, 5) === '%PDF-';
    if ($handle) fclose($handle);
    if (!$valid) throw new WC_Data_Exception('sn244_pdf', 'فایل PDF معتبر نیست.');

    $target = $directory . DIRECTORY_SEPARATOR . wp_generate_uuid4() . '.pdf';
    if (!move_uploaded_file($upload['tmp_name'], $target)) {
        throw new WC_Data_Exception('sn244_upload', 'ذخیره فایل در پوشهٔ خصوصی انجام نشد.');
    }
    chmod($target, 0600);
    return $target;
}

function sn_product_requires_private_pdf($product, $path) {
    $price = $product->get_price();
    $is_pdf = $product->get_meta('_sn_catalog_kind') === 'pdf' ||
        strtolower(pathinfo((string) wp_parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'pdf';
    return $is_pdf && sn243_is_library_product($product) && $product->is_downloadable() &&
        ($price === '' || (float) $price !== 0.0 || (float) $product->get_regular_price() > 0);
}

add_filter('woocommerce_download_product_filepath', static function ($path, $email, $order, $product) {
    if (!sn_product_requires_private_pdf($product, $path)) return $path;
    $user = get_current_user_id();
    $orders = $user ? (sn243_paid_items($user)[$product->get_id()]['order_ids'] ?? []) : [];
    if (!$order || !in_array((int) $order->get_id(), $orders, true) || !sn_private_pdf_path($path)) {
        wp_die('فایل خصوصی برای این حساب یا سفارش در دسترس نیست.', '', ['response'=>403]);
    }
    return $path;
}, 10, 4);

add_filter('woocommerce_file_download_method', static function ($method, $product_id, $path) {
    return sn_private_pdf_path($path) ? 'force' : $method;
}, 10, 3);

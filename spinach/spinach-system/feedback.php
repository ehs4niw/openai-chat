<?php
defined('ABSPATH') || exit;

add_filter('wp_die_handler', static function ($handler) {
    $action = $_POST['action'] ?? '';
    if (!is_string($action) || strpos($action, 'spinach_') !== 0 ||
        ($_SERVER['HTTP_X_SPINACH_FORM'] ?? '') !== '1' || !is_admin()) {
        return $handler;
    }
    return static function ($message, $title = '', $args = []) {
        $message = is_wp_error($message) ? $message->get_error_message() : $message;
        $status = is_int($args) ? $args : ($args['response'] ?? 400);
        wp_send_json_error(['message' => trim(wp_strip_all_tags((string) $message))], $status >= 400 && $status <= 599 ? $status : 400);
    };
});

add_filter('wp_redirect', static function ($location) {
    $action = $_POST['action'] ?? '';
    if (is_admin() && is_string($action) && strpos($action, 'spinach_') === 0 &&
        ($_SERVER['HTTP_X_SPINACH_FORM'] ?? '') === '1') {
        wp_send_json_success(['location' => $location]);
    }
    return $location;
});

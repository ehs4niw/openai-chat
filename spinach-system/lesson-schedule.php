<?php
defined('ABSPATH') || exit;

function sn_lesson_schedule($date, $days) {
    $date = is_string($date) ? trim($date) : '';
    $days = is_scalar($days) ? (string) $days : '';
    $fixed = $date === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    if (($date !== '' && (!$fixed || $fixed->format('Y-m-d') !== $date)) ||
        ($days !== '' && (!ctype_digit($days) || (int) $days > 36500))) {
        return null;
    }
    return ['available_date' => $date, 'available_after_days' => (int) $days];
}

function sn_lesson_purchase_timestamp($product_id, $user_id) {
    static $cache = [];
    if (isset($cache[$user_id][$product_id])) return $cache[$user_id][$product_id];
    $latest = 0;
    foreach (sn243_paid_orders($user_id) as $order) {
        if (!$order->is_paid() || (int) $order->get_customer_id() !== $user_id) continue;
        foreach ($order->get_items() as $item) {
            if (!sn_paid_line_is_active($order, $item)) continue;
            if ((int) $item->get_product_id() !== $product_id &&
                !in_array($product_id, sn_order_line_course_members($item), true)) continue;
            $date = $order->get_date_created();
            if ($date) $latest = max($latest, $date->getTimestamp());
        }
    }
    return $cache[$user_id][$product_id] = $latest;
}

function sn_lesson_is_available($lesson, $product_id = 0, $user_id = 0) {
    $schedule = sn_lesson_schedule($lesson['available_date'] ?? '', $lesson['available_after_days'] ?? '');
    if ($schedule === null) return false;

    $now = current_datetime();
    if ($schedule['available_date'] !== '' && $now->format('Y-m-d') < $schedule['available_date']) return false;
    $days = $schedule['available_after_days'];
    if ($days === 0) return true;
    if (!$product_id || !$user_id) return false;

    $date = sn_lesson_purchase_timestamp((int) $product_id, (int) $user_id);
    return $date && $now >= (new DateTimeImmutable('@' . $date))->setTimezone(wp_timezone())->modify('+' . $days . ' days');
}

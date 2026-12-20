<?php
/**
 * Shared steps of the resident order -> vendor job flow.
 *
 *   pending -> accepted (vendor claims it, completion OTP created)
 *           -> technician_on_the_way -> service_started (before photo)
 *           -> service_completed (after photo + resident's OTP)
 *
 * Used by respond-to-job.php and update-job-status.php.
 */
require_once __DIR__ . '/push-notification-helper.php';

// Order statuses a vendor can still claim.
const CLAIMABLE_ORDER_STATUSES = ['pending', 'requested'];

function generateCompletionOtp(): string {
    return (string) random_int(100000, 999999);
}

// Loads an order by its public order_id (ORD...). Returns null if missing.
function findOrder(mysqli $conn, string $orderId): ?array {
    $stmt = $conn->prepare('SELECT * FROM orders WHERE order_id = ? LIMIT 1');
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $order ?: null;
}

function findVendorName(mysqli $conn, string $vendorId): ?string {
    $stmt = $conn->prepare('SELECT name FROM vendors WHERE id = ? LIMIT 1');
    $stmt->bind_param('s', $vendorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? $row['name'] : null;
}

// Appends to the order_status history table. Never fails the request.
function logOrderStatus(mysqli $conn, int $orderNumericId, string $status, string $changedBy, ?string $remarks = null): void {
    try {
        $stmt = $conn->prepare('INSERT INTO order_status (order_id, status, changed_by, remarks, changed_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->bind_param('isss', $orderNumericId, $status, $changedBy, $remarks);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('logOrderStatus failed: ' . $e->getMessage());
    }
}

// In-app notification (bell / notifications screen) plus a push, for the
// resident who placed the order. Best effort: never fails the request.
function notifyResident(mysqli $conn, array $order, string $title, string $body, string $type): void {
    $phone = $order['phone_number'] ?? '';
    if ($phone === '') {
        return;
    }
    try {
        $stmt = $conn->prepare('INSERT INTO notifications (phone_number, title, body, type, reference_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $phone, $title, $body, $type, $order['order_id']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('notifyResident insert failed: ' . $e->getMessage());
    }
    try {
        sendPushToPhone($conn, $phone, $title, $body, ['type' => $type, 'order_id' => $order['order_id']]);
    } catch (Throwable $e) {
        error_log('notifyResident push failed: ' . $e->getMessage());
    }
}

// Saves one uploaded photo under photos/<folder>/ and returns its public URL,
// or null when no valid image was uploaded in $field.
function saveUploadedPhoto(string $field, string $folder, string $orderId, string $label): ?string {
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || @getimagesize($file['tmp_name']) === false) {
        return null;
    }
    $dir = __DIR__ . '/photos/' . $folder . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $safeOrderId = preg_replace('/[^A-Za-z0-9_-]/', '', $orderId);
    $name = $safeOrderId . '_' . $label . '_' . time() . '.jpg';
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        return null;
    }
    return 'https://' . $_SERVER['HTTP_HOST'] . '/mahamaintainpro/api/photos/' . $folder . '/' . $name;
}
?>

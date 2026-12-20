<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Resident's orders for the My Bookings screen, including the completion OTP
// once a vendor has accepted. The phone number comes from the login session,
// never from the request, so a resident only ever sees their own OTPs.
require_once __DIR__ . '/jwt-auth.php';
$session = verifyJWTToken();

// The OTP is shown while the vendor is working; it is the resident's sign-off.
const OTP_VISIBLE_STATUSES = ['accepted', 'technician_on_the_way', 'service_started'];

try {
    $phone = substr(preg_replace('/\D/', '', $session['phone_number'] ?? ''), -10);
    if (strlen($phone) !== 10) {
        throw new Exception('Session has no phone number');
    }

    $stmt = $pdo->prepare("SELECT
            o.order_id, o.total_amount, o.order_status, o.payment_status, o.created_at, o.scheduled_at,
            o.completion_otp, o.before_photo_url, o.after_photo_url,
            v.name AS vendor_name, v.phone AS vendor_phone,
            a.full_address,
            GROUP_CONCAT(oi.service_name SEPARATOR ', ') AS services
        FROM orders o
        LEFT JOIN vendors v ON v.id = o.vendor_id
        LEFT JOIN addresses a ON a.id = o.address_id
        LEFT JOIN order_items oi ON oi.order_id = o.order_id
        WHERE RIGHT(o.phone_number, 10) = ?
        GROUP BY o.order_id
        ORDER BY o.created_at DESC
        LIMIT 50");
    $stmt->execute([$phone]);

    $orders = [];
    foreach ($stmt->fetchAll() as $row) {
        $showOtp = in_array($row['order_status'], OTP_VISIBLE_STATUSES, true);
        $orders[] = [
            'order_id' => $row['order_id'],
            'services' => $row['services'],
            'total_amount' => (float) $row['total_amount'],
            'order_status' => $row['order_status'],
            'payment_status' => $row['payment_status'],
            'created_at' => $row['created_at'],
            'scheduled_at' => $row['scheduled_at'],
            'address' => $row['full_address'],
            'vendor_name' => $row['vendor_name'],
            'vendor_phone' => $row['vendor_phone'],
            'completion_otp' => $showOtp ? $row['completion_otp'] : null,
            'before_photo_url' => $row['before_photo_url'],
            'after_photo_url' => $row['after_photo_url'],
        ];
    }

    echo json_encode(['success' => true, 'orders' => $orders, 'count' => count($orders)]);

} catch (Exception $e) {
    http_response_code(400);
    error_log('Get my orders error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not load your bookings']);
}
?>

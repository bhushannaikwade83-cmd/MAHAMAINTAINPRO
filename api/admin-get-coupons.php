<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/jwt-auth.php';
requireAdminRole();

try {
    $conn = new mysqli('localhost', 'digitrix_maha_user', 'maha_user@70', 'digitrix_maha_maintain_pro');
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    $result = $conn->query(
        "SELECT c.id, c.code, c.description, c.service_id, s.name AS service_name,
                c.discount_type, c.discount_value, c.min_amount, c.max_discount,
                c.usage_limit, c.usage_count, c.is_active, c.valid_from, c.valid_until
         FROM coupons c
         LEFT JOIN services s ON s.id = c.service_id
         ORDER BY c.is_active DESC, c.id DESC"
    );
    $coupons = [];
    while ($row = $result->fetch_assoc()) {
        $coupons[] = $row;
    }

    echo json_encode(['success' => true, 'coupons' => $coupons, 'total' => count($coupons)]);
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal error occurred. Please try again.']);
}
?>

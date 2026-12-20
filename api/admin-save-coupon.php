<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/jwt-auth.php';
requireAdminRole();

try {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        throw new Exception('Invalid input');
    }

    $id = isset($data['id']) ? (int) $data['id'] : 0;
    $code = strtoupper(trim((string) ($data['code'] ?? '')));
    $type = $data['discount_type'] ?? 'percentage';
    $value = isset($data['discount_value']) ? (float) $data['discount_value'] : 0;

    if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
        throw new Exception('Code must be 3 to 50 letters or numbers (no spaces)');
    }
    if (!in_array($type, ['percentage', 'fixed'], true)) {
        throw new Exception('Discount type must be percentage or fixed');
    }
    if ($value <= 0) {
        throw new Exception('Discount value must be more than 0');
    }
    if ($type === 'percentage' && $value > 100) {
        throw new Exception('Percentage cannot be more than 100');
    }

    $serviceId = !empty($data['service_id']) ? (int) $data['service_id'] : null;
    $description = trim((string) ($data['description'] ?? '')) ?: null;
    $minAmount = (float) ($data['min_amount'] ?? 0);
    $maxDiscount = isset($data['max_discount']) && $data['max_discount'] !== '' ? (float) $data['max_discount'] : null;
    $usageLimit = isset($data['usage_limit']) && $data['usage_limit'] !== '' ? (int) $data['usage_limit'] : null;
    $validFrom = !empty($data['valid_from']) ? date('Y-m-d H:i:s', strtotime($data['valid_from'])) : null;
    $validUntil = !empty($data['valid_until']) ? date('Y-m-d H:i:s', strtotime($data['valid_until'])) : null;
    $isActive = !empty($data['is_active']) ? 1 : 0;

    $conn = new mysqli('localhost', 'digitrix_maha_user', 'maha_user@70', 'digitrix_maha_maintain_pro');
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    // Codes must be unique
    $check = $conn->prepare('SELECT id FROM coupons WHERE code = ? AND id <> ? LIMIT 1');
    $check->bind_param('si', $code, $id);
    $check->execute();
    if ($check->get_result()->fetch_assoc()) {
        throw new Exception("The code $code is already used by another offer");
    }
    $check->close();

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE coupons SET code = ?, description = ?, service_id = ?, discount_type = ?, discount_value = ?,
                 min_amount = ?, max_discount = ?, usage_limit = ?, valid_from = ?, valid_until = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->bind_param('ssisdddissii', $code, $description, $serviceId, $type, $value,
            $minAmount, $maxDiscount, $usageLimit, $validFrom, $validUntil, $isActive, $id);
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO coupons (code, description, service_id, discount_type, discount_value, min_amount, max_discount,
                 usage_limit, valid_from, valid_until, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('ssisdddissi', $code, $description, $serviceId, $type, $value,
            $minAmount, $maxDiscount, $usageLimit, $validFrom, $validUntil, $isActive);
    }
    $stmt->execute();
    $savedId = $id > 0 ? $id : $stmt->insert_id;
    $stmt->close();
    $conn->close();

    echo json_encode(['success' => true, 'message' => $id > 0 ? 'Offer updated' : 'Offer created', 'id' => $savedId]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

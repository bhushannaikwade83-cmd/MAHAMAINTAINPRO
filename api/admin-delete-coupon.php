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
    $id = (int) ($data['id'] ?? 0);
    if ($id <= 0) {
        throw new Exception('id is required');
    }

    $conn = new mysqli('localhost', 'digitrix_maha_user', 'maha_user@70', 'digitrix_maha_maintain_pro');
    if ($conn->connect_error) {
        throw new Exception('Database connection failed');
    }

    if (!empty($data['permanent'])) {
        // Permanent delete. Orders keep the code text they used, so their history is not affected.
        $stmt = $conn->prepare('DELETE FROM coupons WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $removed = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        if ($removed === 0) {
            throw new Exception('Offer not found');
        }
        echo json_encode(['success' => true, 'message' => 'Offer deleted']);
        exit;
    }

    // Switch the offer off (it stops working but stays in the list)
    $stmt = $conn->prepare('UPDATE coupons SET is_active = 0 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();

    echo json_encode(['success' => true, 'message' => 'Offer switched off']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

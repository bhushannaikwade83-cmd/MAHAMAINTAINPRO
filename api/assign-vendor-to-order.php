<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/config.php'; // $servername, $db_username, $db_password, $database

$conn = new mysqli($servername, $db_username, $db_password, $database);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Called by the resident app right after an order is placed. The order is
// NOT locked to one vendor here: every vendor serving the order's pincode
// sees it in get-matching-jobs.php, and the first to accept it in
// respond-to-job.php gets it. This only makes sure the order has a pincode
// and reports how many vendors can see it.
try {
    $input = json_decode(file_get_contents('php://input'), true);
    $orderId = $input['order_id'] ?? null;

    if (!$orderId) {
        throw new Exception('order_id required');
    }

    $stmt = $conn->prepare("SELECT o.pincode, a.pincode AS address_pincode
        FROM orders o LEFT JOIN addresses a ON a.id = o.address_id
        WHERE o.order_id = ?");
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        throw new Exception('Order not found');
    }

    $pincode = trim((string) ($order['pincode'] ?: $order['address_pincode']));
    if (!$order['pincode'] && $pincode) {
        $stmt = $conn->prepare("UPDATE orders SET pincode = ? WHERE order_id = ? AND pincode IS NULL");
        $stmt->bind_param('ss', $pincode, $orderId);
        $stmt->execute();
        $stmt->close();
    }

    $vendorCount = 0;
    if ($pincode) {
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT vendor_id) AS n FROM vendor_pincodes WHERE TRIM(pincode) = ? AND is_active = 1");
        $stmt->bind_param('s', $pincode);
        $stmt->execute();
        $vendorCount = (int) $stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'message' => $vendorCount > 0
            ? "Order sent to $vendorCount vendor(s) for pincode $pincode"
            : 'No vendors serve pincode ' . ($pincode ?: 'unknown') . ' yet',
        'order_id' => $orderId,
        'pincode' => $pincode,
        'vendors_notified' => $vendorCount,
        'vendor_assigned' => false,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    error_log("Assign vendor error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

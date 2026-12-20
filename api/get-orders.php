<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Cache-Control, Pragma');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servername = "localhost";
$db_username = "digitrix_maha_user";
$db_password = "maha_user@70";
$database = "digitrix_maha_maintain_pro";

$conn = new mysqli($servername, $db_username, $db_password, $database);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

try {
    $userId = $_GET['user_id'] ?? $_POST['user_id'] ?? null;
    $phone = $_GET['phone_number'] ?? $_POST['phone_number'] ?? null;

    if (!$userId && !$phone) {
        throw new Exception('user_id or phone_number required');
    }

    // Create orders table if not exists
    $createTable = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id VARCHAR(50) UNIQUE NOT NULL,
        user_id VARCHAR(100),
        phone_number VARCHAR(20),
        address_id INT,
        pincode VARCHAR(20),
        category_id INT,
        service_type VARCHAR(100),
        total_amount DECIMAL(10, 2),
        service_count INT,
        payment_status VARCHAR(50) DEFAULT 'pending',
        order_status VARCHAR(50) DEFAULT 'pending',
        payment_id VARCHAR(100),
        payment_method VARCHAR(50),
        completion_otp VARCHAR(10),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    $conn->query($createTable);

    // Fetch orders
    if ($phone) {
        // Search by phone number (for MahaMaintain Pro)
        $query = "SELECT * FROM orders WHERE phone_number = ? OR user_id = ? ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ss", $phone, $phone);
    } else {
        // Search by user_id
        $query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $userId);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        // Fetch items for this order
        $itemQuery = "SELECT * FROM order_items WHERE order_id = ? ORDER BY id";
        $itemStmt = $conn->prepare($itemQuery);
        if ($itemStmt) {
            $itemStmt->bind_param("s", $row['order_id']);
            $itemStmt->execute();
            $itemResult = $itemStmt->get_result();

            $items = [];
            while ($itemRow = $itemResult->fetch_assoc()) {
                $items[] = $itemRow;
            }
            $row['items'] = $items;
            $itemStmt->close();
        } else {
            $row['items'] = [];
        }

        // The completion OTP is only needed until the job is done; hide it after that
        if (in_array($row['order_status'], ['service_completed', 'cancelled'], true)) {
            $row['completion_otp'] = null;
        }

        // Vendor name and phone, so the resident sees who is doing the job
        $row['vendor_name'] = null;
        $row['vendor_phone'] = null;
        if (!empty($row['vendor_id'])) {
            $vendorStmt = $conn->prepare("SELECT name, phone FROM vendors WHERE id = ? LIMIT 1");
            if ($vendorStmt) {
                $vendorStmt->bind_param("s", $row['vendor_id']);
                $vendorStmt->execute();
                $vendor = $vendorStmt->get_result()->fetch_assoc();
                if ($vendor) {
                    $row['vendor_name'] = $vendor['name'];
                    $row['vendor_phone'] = $vendor['phone'];
                }
                $vendorStmt->close();
            }
        }

        $orders[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'total_orders' => count($orders),
    ]);

    $stmt->close();

} catch (Exception $e) {
    http_response_code(400);
    error_log("Get orders error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

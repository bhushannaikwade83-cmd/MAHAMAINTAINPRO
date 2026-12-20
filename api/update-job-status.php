<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/config.php'; // $servername, $db_username, $db_password, $database
require_once __DIR__ . '/order-flow-helpers.php';

$conn = new mysqli($servername, $db_username, $db_password, $database);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Actions (multipart POST: vendor_id, booking_id, action):
//   on_the_way -> accepted job, tells the resident the vendor is coming
//   start      -> requires before_photo; vendor has arrived and starts work
//   complete   -> requires after_photo and completion_otp (the OTP the resident sees in My Bookings)
//   cancel     -> vendor drops an unfinished job; it goes back to other vendors
try {
    $vendor_id = isset($_POST['vendor_id']) ? (string) $_POST['vendor_id'] : null;
    $booking_id = $_POST['booking_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if (!$vendor_id || !$booking_id || !$action) {
        throw new Exception('Missing required: vendor_id, booking_id, action');
    }

    $order = findOrder($conn, $booking_id);
    if (!$order || $order['vendor_id'] !== $vendor_id) {
        throw new Exception("Order not found or not assigned to this vendor");
    }
    $orderId = (int) $order['id'];
    $status = $order['order_status'];
    $vendorName = findVendorName($conn, $vendor_id) ?? 'Your vendor';

    if ($action === 'on_the_way') {
        if ($status !== 'accepted') {
            throw new Exception('Only an accepted job can be marked on the way');
        }
        $stmt = $conn->prepare("UPDATE orders SET order_status = 'technician_on_the_way', current_status = 'technician_on_the_way' WHERE order_id = ?");
        $stmt->bind_param('s', $booking_id);
        $stmt->execute();
        $stmt->close();

        logOrderStatus($conn, $orderId, 'technician_on_the_way', 'vendor');
        notifyResident($conn, $order, 'Vendor on the way', "$vendorName is on the way to you.", 'order_on_the_way');
        $message = 'Customer notified';

    } elseif ($action === 'start') {
        if (!in_array($status, ['accepted', 'technician_on_the_way'], true)) {
            throw new Exception('This job cannot be started from its current status');
        }
        $beforeUrl = saveUploadedPhoto('before_photo', 'job_photos', $booking_id, 'before');
        if ($beforeUrl === null) {
            throw new Exception('Take a before photo to start the job');
        }
        $stmt = $conn->prepare("UPDATE orders SET before_photo_url = ?, order_status = 'service_started', current_status = 'service_started', vendor_status = 'in_progress' WHERE order_id = ?");
        $stmt->bind_param('ss', $beforeUrl, $booking_id);
        $stmt->execute();
        $stmt->close();

        logOrderStatus($conn, $orderId, 'service_started', 'vendor');
        notifyResident($conn, $order, 'Work started', "$vendorName has arrived and started the work.", 'order_started');
        $message = 'Job started';

    } elseif ($action === 'complete') {
        if ($status !== 'service_started') {
            throw new Exception('Start the job with a before photo first');
        }

        // The resident's OTP proves they are satisfied; check it before saving anything
        $completion_otp = trim($_POST['completion_otp'] ?? '');
        if ($completion_otp === '') {
            throw new Exception('OTP is required to complete the job');
        }
        $storedOtp = (string) ($order['completion_otp'] ?? '');
        if ($storedOtp === '' || !hash_equals($storedOtp, $completion_otp)) {
            throw new Exception('Invalid OTP. Ask the customer for the OTP shown in their My Bookings.');
        }

        $afterUrl = saveUploadedPhoto('after_photo', 'job_photos', $booking_id, 'after');
        if ($afterUrl === null) {
            throw new Exception('Take an after photo to complete the job');
        }
        $signatureUrl = saveUploadedPhoto('customer_signature', 'signatures', $booking_id, 'signature');
        $paymentUrl = saveUploadedPhoto('payment_screenshot', 'payments', $booking_id, 'payment');

        $updateFields = [
            "order_status = 'service_completed'",
            "current_status = 'service_completed'",
            "vendor_status = 'completed'",
            'after_photo_url = ?',
        ];
        $params = [$afterUrl];

        if ($signatureUrl !== null) {
            $updateFields[] = 'customer_signature_url = ?';
            $params[] = $signatureUrl;
        }
        if ($paymentUrl !== null) {
            $updateFields[] = 'payment_screenshot_url = ?';
            $params[] = $paymentUrl;
        }
        foreach (['work_description', 'parts_used', 'technician_remarks'] as $field) {
            if (isset($_POST[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $_POST[$field];
            }
        }
        if (isset($_POST['additional_charges'])) {
            $updateFields[] = 'additional_charges = ?';
            $params[] = (string) floatval($_POST['additional_charges']);
        }

        $params[] = $booking_id;
        $updateQuery = "UPDATE orders SET " . implode(", ", $updateFields) . ", updated_at = NOW() WHERE order_id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param(str_repeat('s', count($params)), ...$params);
        $updateStmt->execute();
        $updateStmt->close();

        logOrderStatus($conn, $orderId, 'service_completed', 'vendor', $_POST['technician_remarks'] ?? null);
        notifyResident($conn, $order, 'Service completed', "$vendorName has completed your service.", 'order_completed');
        $message = 'Job completed';

    } elseif ($action === 'cancel') {
        if ($status === 'service_completed') {
            throw new Exception('A completed job cannot be cancelled');
        }
        // Back to the pool so another vendor can accept it; the old OTP is void
        $stmt = $conn->prepare("UPDATE orders SET vendor_id = NULL, vendor_status = 'pending', order_status = 'pending', current_status = 'requested', completion_otp = NULL, updated_at = NOW() WHERE order_id = ? AND vendor_id = ?");
        $stmt->bind_param('ss', $booking_id, $vendor_id);
        $stmt->execute();
        $stmt->close();

        logOrderStatus($conn, $orderId, 'requested', 'vendor', 'Cancelled by vendor ' . $vendor_id);
        notifyResident($conn, $order, 'Finding another vendor', "$vendorName cancelled. We're finding another vendor for your order.", 'order_released');
        $message = 'Job cancelled';

    } else {
        throw new Exception('Invalid action');
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => $message,
        'order_id' => $booking_id
    ]);

} catch (Exception $e) {
    http_response_code(400);
    error_log("Update job status error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

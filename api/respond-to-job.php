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

try {
    $input = json_decode(file_get_contents('php://input'), true);

    $vendorId = isset($input['vendor_id']) ? (string) $input['vendor_id'] : null;
    $bookingId = $input['booking_id'] ?? null; // This is order_id
    $action = $input['action'] ?? null; // 'accept' or 'reject'

    if (!$vendorId || !$bookingId || !$action) {
        throw new Exception('Missing required fields: vendor_id, booking_id, action');
    }

    if (!in_array($action, ['accept', 'reject'])) {
        throw new Exception('Action must be "accept" or "reject"');
    }

    $vendorName = findVendorName($conn, $vendorId);
    if ($vendorName === null) {
        throw new Exception('Vendor not found');
    }

    $order = findOrder($conn, $bookingId);
    if (!$order) {
        throw new Exception('Order not found');
    }

    if ($action === 'accept') {
        // First vendor to accept gets the order. The completion OTP is created
        // now and shown to the resident in My Bookings; the vendor needs it
        // to complete the job.
        $otp = generateCompletionOtp();
        $claimQuery = "UPDATE orders
            SET vendor_id = ?, vendor_status = 'accepted', order_status = 'accepted',
                current_status = 'accepted', completion_otp = ?, updated_at = NOW()
            WHERE order_id = ? AND (vendor_id IS NULL OR vendor_id = ?)
            AND order_status IN ('" . implode("','", CLAIMABLE_ORDER_STATUSES) . "')";
        $stmt = $conn->prepare($claimQuery);
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('ssss', $vendorId, $otp, $bookingId, $vendorId);
        $stmt->execute();
        $claimed = $stmt->affected_rows === 1;
        $stmt->close();

        if (!$claimed) {
            // A repeated tap on an order this vendor already holds is fine
            if ($order['vendor_id'] === $vendorId && $order['vendor_status'] === 'accepted') {
                echo json_encode(['success' => true, 'message' => 'Order already accepted', 'order_id' => $bookingId, 'status' => 'accepted']);
                $conn->close();
                exit();
            }
            throw new Exception('This order was already accepted by another vendor');
        }

        logOrderStatus($conn, (int) $order['id'], 'accepted', 'vendor', 'Accepted by vendor ' . $vendorId);
        notifyResident(
            $conn,
            $order,
            'Vendor assigned',
            "$vendorName accepted your order. Your completion OTP is in My Bookings - share it only after the work is done.",
            'order_accepted'
        );

        echo json_encode([
            'success' => true,
            'message' => 'Order accepted successfully',
            'order_id' => $bookingId,
            'status' => 'accepted',
        ]);
    } else {
        // Rejecting an order this vendor had accepted puts it back for other
        // vendors. Rejecting an unclaimed order changes nothing.
        if ($order['vendor_id'] === $vendorId && in_array($order['order_status'], ['accepted', 'technician_on_the_way'], true)) {
            $releaseQuery = "UPDATE orders
                SET vendor_id = NULL, vendor_status = 'pending', order_status = 'pending',
                    current_status = 'requested', completion_otp = NULL, updated_at = NOW()
                WHERE order_id = ? AND vendor_id = ?";
            $stmt = $conn->prepare($releaseQuery);
            $stmt->bind_param('ss', $bookingId, $vendorId);
            $stmt->execute();
            $stmt->close();

            logOrderStatus($conn, (int) $order['id'], 'requested', 'vendor', 'Released by vendor ' . $vendorId);
            notifyResident($conn, $order, 'Finding another vendor', "$vendorName can't take your order. We're finding another vendor.", 'order_released');
        }

        echo json_encode([
            'success' => true,
            'message' => 'Order rejected',
            'order_id' => $bookingId,
            'status' => 'rejected',
        ]);
    }

} catch (Exception $e) {
    http_response_code(400);
    error_log("Respond to job error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

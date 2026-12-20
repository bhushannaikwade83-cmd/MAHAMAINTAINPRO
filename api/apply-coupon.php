<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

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
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input');
    }

    $code = trim(strtoupper($input['code'] ?? ''));
    if ($code === '') {
        throw new Exception('Coupon code required');
    }

    // Cart items as [{service_id, price, quantity}]. An offer only discounts the
    // items for its own service. Older apps send only cart_total, which is
    // accepted for offers that are not tied to one service.
    $items = is_array($input['items'] ?? null) ? $input['items'] : [];
    $cartTotal = (float) ($input['cart_total'] ?? 0);
    if (!$items && $cartTotal <= 0) {
        throw new Exception('Cart is empty');
    }

    $stmt = $conn->prepare(
        "SELECT id, code, description, service_id, discount_type, discount_value, min_amount, max_discount,
                usage_limit, usage_count
         FROM coupons
         WHERE code = ? AND is_active = 1
           AND (valid_from IS NULL OR valid_from <= NOW())
           AND (valid_until IS NULL OR valid_until > NOW())
         LIMIT 1"
    );
    if (!$stmt) {
        throw new Exception('Could not check the offer');
    }
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $coupon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$coupon) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon']);
        exit();
    }

    if ($coupon['usage_limit'] && $coupon['usage_count'] >= $coupon['usage_limit']) {
        throw new Exception('This offer has been used up');
    }

    // Work out which part of the cart the offer applies to
    $serviceId = $coupon['service_id'] !== null ? (int) $coupon['service_id'] : null;
    if ($items) {
        $eligible = 0.0;
        foreach ($items as $item) {
            $lineTotal = (float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1);
            if ($serviceId === null || (int) ($item['service_id'] ?? 0) === $serviceId) {
                $eligible += $lineTotal;
            }
        }
    } else {
        if ($serviceId !== null) {
            throw new Exception('This offer is for a specific service. Add that service to your cart.');
        }
        $eligible = $cartTotal;
    }

    if ($eligible <= 0) {
        $name = 'a specific service';
        if ($serviceId !== null) {
            $sn = $conn->prepare('SELECT name FROM services WHERE id = ? LIMIT 1');
            $sn->bind_param('i', $serviceId);
            $sn->execute();
            $row = $sn->get_result()->fetch_assoc();
            $sn->close();
            if ($row) {
                $name = $row['name'];
            }
        }
        throw new Exception("This offer is only for $name. Add it to your cart to use this code.");
    }

    if ($eligible < (float) $coupon['min_amount']) {
        throw new Exception('Minimum order for this offer is Rs ' . (float) $coupon['min_amount']);
    }

    $discount = $coupon['discount_type'] === 'percentage'
        ? ($eligible * (float) $coupon['discount_value']) / 100
        : (float) $coupon['discount_value'];

    if ($coupon['max_discount'] !== null && $discount > (float) $coupon['max_discount']) {
        $discount = (float) $coupon['max_discount'];
    }
    if ($discount > $eligible) {
        $discount = $eligible;
    }

    $cartValue = $items
        ? array_sum(array_map(fn($i) => (float) ($i['price'] ?? 0) * (int) ($i['quantity'] ?? 1), $items))
        : $cartTotal;

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'coupon_code' => $coupon['code'],
        'description' => $coupon['description'],
        'service_id' => $serviceId,
        'discount_type' => $coupon['discount_type'],
        'discount_value' => $coupon['discount_value'],
        'eligible_total' => round($eligible, 2),
        'discount_amount' => round($discount, 2),
        'original_total' => round($cartValue, 2),
        'final_total' => round($cartValue - $discount, 2),
        'savings' => round($discount, 2),
    ]);
} catch (Exception $e) {
    http_response_code(400);
    error_log('Coupon apply error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

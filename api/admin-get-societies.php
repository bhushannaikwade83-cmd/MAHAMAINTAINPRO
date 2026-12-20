<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Cache-Control, Pragma');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/jwt-auth.php';
requireAdminRole();

require_once 'config.php';

try {
    $stmt = $pdo->prepare("
        SELECT id, name, address, city, postal_code, contact_phone, contact_email, created_at, updated_at
        FROM societies
        ORDER BY name ASC
    ");

    $stmt->execute();
    $societies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'societies' => $societies
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

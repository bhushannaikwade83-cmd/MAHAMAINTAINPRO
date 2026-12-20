<?php
// UPDATED 2026-11-05 - SIMPLIFIED VERSION
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: *');
header('Access-Control-Allow-Headers: *');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

require 'config.php';

$sql = "SELECT id, name, address, postal_code, city FROM societies LIMIT 100";
try {
    $result = $pdo->query($sql);
    $societies = $result ? $result->fetchAll(PDO::FETCH_ASSOC) : [];
    echo json_encode(['success' => true, 'societies' => $societies, 'total' => count($societies), 'version' => '2026-11-05']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'version' => '2026-11-05']);
}
?>

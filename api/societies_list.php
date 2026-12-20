<?php
declare(strict_types=1);

require __DIR__ . '/vendor_config.php';

// Browsers only read this response if it allows cross-origin requests.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

$stmt = db()->query('SELECT * FROM vendor_society_directory WHERE is_active = 1 ORDER BY name ASC');
$rows = $stmt->fetchAll();

json_response([
    'societies' => array_map(function ($row) {
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'phase' => $row['phase'],
            'area' => $row['area'],
            'units' => (int)$row['units'],
            'contact_name' => $row['contact_name'],
            'contact_phone' => $row['contact_phone'],
            'has_amc' => (bool)$row['has_amc'],
            'access_notes' => $row['access_notes'],
            'latitude' => $row['latitude'] !== null ? (float)$row['latitude'] : null,
            'longitude' => $row['longitude'] !== null ? (float)$row['longitude'] : null,
        ];
    }, $rows),
]);

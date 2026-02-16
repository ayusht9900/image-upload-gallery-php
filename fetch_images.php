<?php
require 'db.php';

$stmt = $pdo->query("SELECT id, images, created_at FROM image_uploads ORDER BY id DESC");
$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $row['images'] = json_decode($row['images'], true);
    $data[] = $row;
}

echo json_encode([
    "status" => true,
    "total_records" => count($data),
    "data" => $data
]);

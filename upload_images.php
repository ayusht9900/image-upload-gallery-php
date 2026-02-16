<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => false, "message" => "POST method required"]);
    exit;
}

if (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
    echo json_encode(["status" => false, "message" => "No images selected"]);
    exit;
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
$uploadDir = "uploads/";
$imagePaths = [];

foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {

    if (!in_array($_FILES['images']['type'][$key], $allowedTypes)) {
        echo json_encode(["status" => false, "message" => "Invalid file type"]);
        exit;
    }

    $fileName = time() . "_" . uniqid() . "_" . basename($_FILES['images']['name'][$key]);
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($tmpName, $filePath)) {
        $imagePaths[] = $filePath;
    }
}

$stmt = $pdo->prepare("INSERT INTO image_uploads (images) VALUES (?)");
$stmt->execute([json_encode($imagePaths)]);

echo json_encode([
    "status" => true,
    "count" => count($imagePaths),
    "message" => count($imagePaths) . " images uploaded successfully"
]);

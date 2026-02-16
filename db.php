
<?php
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=test_db",
        "root",
        "123456"
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(["status" => false, "message" => "DB Connection Failed"]);
    exit;
}

<?php
require 'db.php';
$path = $_POST['path'] ?? '';

if (!$path || !file_exists($path)) {
    echo json_encode(["status"=>false,"message"=>"File not found"]);
    exit;
}

unlink($path);

$stmt=$pdo->query("SELECT id,images FROM image_uploads");
foreach($stmt as $r){
 $imgs=json_decode($r['images'],true);
 if(in_array($path,$imgs)){
   $imgs=array_values(array_diff($imgs,[$path]));
   $pdo->prepare("UPDATE image_uploads SET images=? WHERE id=?")
       ->execute([json_encode($imgs),$r['id']]);
 }
}

echo json_encode(["status"=>true,"message"=>"Image deleted"]);

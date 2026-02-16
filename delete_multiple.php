<?php
require 'db.php';
$data=json_decode(file_get_contents("php://input"),true);
$imgs=$data['images']??[];

foreach($imgs as $img) if(file_exists($img)) unlink($img);

$stmt=$pdo->query("SELECT id,images FROM image_uploads");
foreach($stmt as $r){
 $db=json_decode($r['images'],true);
 $new=array_values(array_diff($db,$imgs));
 if(count($new)!=count($db)){
   $pdo->prepare("UPDATE image_uploads SET images=? WHERE id=?")
       ->execute([json_encode($new),$r['id']]);
 }
}

echo json_encode(["status"=>true,"message"=>count($imgs)." images deleted"]);

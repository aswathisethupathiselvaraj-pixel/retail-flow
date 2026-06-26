<?php
header("Content-Type: application/json");
require '../../config/db.php';
require '../../middleware/auth.php';

$user = authenticate();

$product_id = $_GET['product_id'] ?? '';
if(!$product_id || !is_numeric($product_id)){
    echo json_encode(["status"=>"error", "message"=>"Valid product_id required"]);
    exit;
}

$res = mysqli_query($conn, "SELECT barcode FROM stock_items WHERE product_id=".(int)$product_id." AND status='available'");
$barcodes = [];
while($row = mysqli_fetch_assoc($res)){
    $barcodes[] = $row['barcode'];
}

echo json_encode(["status"=>"success", "barcodes"=>$barcodes]);
?>

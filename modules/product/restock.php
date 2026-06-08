<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

// ======================================================
// 🔥 AUTH
// ======================================================
require '../../middleware/auth.php';
$user = authenticate();

// OPTIONAL: ADMIN CHECK
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Admin access only"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT (FORM-DATA + JSON)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);

if(!$data){
    $data = $_POST;
}

$product_id = trim($data['product_id'] ?? '');
$quantity   = trim($data['quantity'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($product_id === '' || !is_numeric($product_id)){
    $errors[] = "Valid product_id required";
}

if($quantity === '' || !is_numeric($quantity) || $quantity <= 0){
    $errors[] = "Valid quantity required";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 UPDATE STOCK
// ======================================================
mysqli_query($conn,"
UPDATE product 
SET min_stock = min_stock + $quantity
WHERE id = $product_id
");

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Stock updated successfully",
    "data"=>[
        "product_id"=>$product_id,
        "added_quantity"=>$quantity
    ]
]);
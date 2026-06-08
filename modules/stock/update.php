<?php
header("Content-Type: application/json");

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';

$user = authenticate();

// OPTIONAL ROLE CHECK
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Admin only access"
    ]);
    exit;
}

// ======================================================
// INPUT (JSON + FORM-DATA)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data) $data = $_POST;

$product_id = $data['product_id'] ?? '';
$quantity   = $data['quantity'] ?? '';
$mode       = $data['mode'] ?? 'set'; // set | add

// ======================================================
// VALIDATION
// ======================================================
$errors = [];

if($product_id === '' || !is_numeric($product_id)){
    $errors[] = "Valid product_id required";
}

if($quantity === '' || !is_numeric($quantity)){
    $errors[] = "Valid quantity required";
}

$product_id = (int)$product_id;
$quantity   = (int)$quantity;

if($quantity < 0){
    $errors[] = "Quantity cannot be negative";
}

if(!in_array($mode, ['set','add'])){
    $errors[] = "Mode must be 'set' or 'add'";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// CHECK PRODUCT
// ======================================================
$res = mysqli_query($conn,"SELECT id FROM product WHERE id=$product_id");

if(mysqli_num_rows($res) == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Product not found"
    ]);
    exit;
}

// ======================================================
// GET CURRENT STOCK
// ======================================================
$res = mysqli_query($conn,"SELECT quantity FROM stock WHERE product_id=$product_id");
$row = mysqli_fetch_assoc($res);

$current = $row ? (int)$row['quantity'] : 0;

// ======================================================
// CALCULATE NEW STOCK
// ======================================================
if($mode === 'add'){
    $new_quantity = $current + $quantity;
} else {
    $new_quantity = $quantity;
}

// prevent negative
if($new_quantity < 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Stock cannot go below 0"
    ]);
    exit;
}

// ======================================================
// INSERT OR UPDATE
// ======================================================
if($row){
    mysqli_query($conn,"
    UPDATE stock 
    SET quantity=$new_quantity
    WHERE product_id=$product_id
    ");
} else {
    mysqli_query($conn,"
    INSERT INTO stock (product_id, quantity)
    VALUES ($product_id, $new_quantity)
    ");
}

// ======================================================
// RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Stock updated successfully",
    "data"=>[
        "product_id"=>$product_id,
        "previous"=>$current,
        "updated"=>$new_quantity,
        "mode"=>$mode
    ]
]);
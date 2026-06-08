<?php
header("Content-Type: application/json");

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';

$user = authenticate();

// ADMIN ONLY
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Access denied - Admin only"
    ]);
    exit;
}

// ======================================================
// INPUT (JSON + FORM-DATA)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data) $data = $_POST;

$product_id = $data['product_id'] ?? '';
$status     = trim($data['status'] ?? '');

// ======================================================
// VALIDATION
// ======================================================
$errors = [];

if($product_id === '' || !is_numeric($product_id)){
    $errors[] = "Valid product_id required";
}

$allowed = ['active','inactive'];

if($status === ''){
    $errors[] = "Status required";
}elseif(!in_array($status, $allowed)){
    $errors[] = "Status must be active or inactive";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

$product_id = (int)$product_id;
$status_safe = mysqli_real_escape_string($conn, $status);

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
// CHECK STOCK ROW
// ======================================================
$res = mysqli_query($conn,"SELECT product_id FROM stock WHERE product_id=$product_id");

if(mysqli_num_rows($res) == 0){
    // create stock row if missing
    mysqli_query($conn,"
    INSERT INTO stock (product_id, quantity, status)
    VALUES ($product_id, 0, '$status_safe')
    ");
} else {
    // update existing
    mysqli_query($conn,"
    UPDATE stock 
    SET status='$status_safe'
    WHERE product_id=$product_id
    ");
}

// ======================================================
// RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Stock status updated successfully",
    "data"=>[
        "product_id"=>$product_id,
        "status"=>$status
    ]
]);
<?php
header("Content-Type: application/json");

require '../../config/db.php';
require '../../middleware/auth.php';

$user = authenticate();

// OPTIONAL ROLE CHECK
if(!in_array(($user['role'] ?? ''), ['admin','staff'])){
    echo json_encode([
        "status"=>"error",
        "message"=>"Unauthorized"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT (JSON + FORM-DATA SUPPORT)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data){
    $data = $_POST;
}

$sale_id     = $data['sale_id'] ?? '';
$customer_id = $data['customer_id'] ?? '';
$amount_input= $data['amount'] ?? '';
$method      = trim($data['method'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($sale_id === '' || !is_numeric($sale_id)){
    $errors[] = "Valid sale_id required";
}

if($amount_input === '' || !is_numeric($amount_input)){
    $errors[] = "Valid amount required";
}

if($method === ''){
    $errors[] = "Payment method required";
}

$amount = (float)$amount_input;

if($amount <= 0){
    $errors[] = "Amount must be greater than 0";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 FETCH SALE
// ======================================================
$res = mysqli_query($conn,"
SELECT id, customer_id, total, paid 
FROM sales 
WHERE id=$sale_id
");

$sale = mysqli_fetch_assoc($res);

if(!$sale){
    echo json_encode([
        "status"=>"error",
        "message"=>"Sale not found"
    ]);
    exit;
}

$total   = (float)$sale['total'];
$oldPaid = (float)$sale['paid'];

// ======================================================
// 🔥 CALCULATE NEW PAYMENT
// ======================================================
$newPaid = $oldPaid + $amount;

if($newPaid > $total){
    echo json_encode([
        "status"=>"error",
        "message"=>"Payment exceeds total"
    ]);
    exit;
}

$newBalance = $total - $newPaid;

// status logic
$status = "pending";
if($newBalance == 0){
    $status = "paid";
}elseif($newPaid > 0){
    $status = "partial";
}

// ======================================================
// 🔥 INSERT PAYMENT HISTORY
// ======================================================
$method_safe = mysqli_real_escape_string($conn, $method);

mysqli_query($conn,"
INSERT INTO payments (sale_id, customer_id, amount, method)
VALUES (
    '".$sale_id."',
    '".$sale['customer_id']."',
    '".$amount."',
    '".$method_safe."'
)
");

// ======================================================
// 🔥 UPDATE SALES TABLE
// ======================================================
mysqli_query($conn,"
UPDATE sales 
SET 
    paid='".$newPaid."',
    balance='".$newBalance."',
    status='".$status."'
WHERE id=".$sale_id."
");

// ======================================================
// 🔥 RESPONSE (CLEAN)
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Payment recorded successfully",
    "data"=>[
        "sale_id"=>$sale_id,
        "total"=>$total,
        "paid"=>$newPaid,
        "balance"=>$newBalance,
        "status"=>$status
    ]
]);
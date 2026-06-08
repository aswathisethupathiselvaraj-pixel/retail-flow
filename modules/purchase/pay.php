<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// INPUT
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);

$purchase_id = $data['purchase_id'] ?? '';
$amount      = $data['amount'] ?? '';
$method      = trim($data['method'] ?? '');

// ======================================================
// VALIDATION
// ======================================================
$errors = [];

if($purchase_id === '' || !is_numeric($purchase_id)){
    $errors[] = "Valid purchase_id required";
}

if($amount === '' || !is_numeric($amount) || $amount <= 0){
    $errors[] = "Valid amount required";
}

if($method === ''){
    $errors[] = "Payment method required";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// CHECK PURCHASE
// ======================================================
$res = mysqli_query($conn,"SELECT * FROM purchase WHERE id=$purchase_id");

if(mysqli_num_rows($res) == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Purchase not found"
    ]);
    exit;
}

$purchase = mysqli_fetch_assoc($res);

// ======================================================
// INSERT PAYMENT
// ======================================================
mysqli_query($conn,"
INSERT INTO purchase_payments (purchase_id, supplier_id, amount, method)
VALUES (
    '$purchase_id',
    '".$purchase['supplier_id']."',
    '$amount',
    '$method'
)
");

// ======================================================
// UPDATE PURCHASE
// ======================================================
$new_paid = $purchase['paid'] + $amount;
$new_balance = max(0, $purchase['total'] - $new_paid);

$status = ($new_balance == 0) ? 'paid' : 'partial';

mysqli_query($conn,"
UPDATE purchase 
SET paid='$new_paid', balance='$new_balance', status='$status'
WHERE id=$purchase_id
");

// ======================================================
// RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Purchase payment recorded",
    "data"=>[
        "purchase_id"=>$purchase_id,
        "paid"=>$new_paid,
        "balance"=>$new_balance,
        "status"=>$status
    ]
]);
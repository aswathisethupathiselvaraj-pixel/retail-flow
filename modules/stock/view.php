<?php
header("Content-Type: application/json");

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';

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
// INPUT
// ======================================================
$product_id = $_GET['product_id'] ?? '';

if($product_id === '' || !is_numeric($product_id)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Valid product_id required"
    ]);
    exit;
}

$product_id = (int)$product_id;

// ======================================================
// FETCH STOCK
// ======================================================
$query = "
SELECT 
    s.product_id,
    p.name AS product_name,
    s.quantity
FROM stock s
LEFT JOIN product p ON s.product_id = p.id
WHERE s.product_id = $product_id
";

$res = mysqli_query($conn, $query);

if(!$res){
    echo json_encode([
        "status"=>"error",
        "message"=>"Query failed",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

if(mysqli_num_rows($res) == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Stock not found"
    ]);
    exit;
}

$row = mysqli_fetch_assoc($res);

// ======================================================
// RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "data"=>[
        "product_id"   => (int)$row['product_id'],
        "product_name" => $row['product_name'],
        "quantity"     => (int)$row['quantity']
    ]
]);
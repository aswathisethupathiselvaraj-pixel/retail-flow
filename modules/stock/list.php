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
// 🔥 INPUT (FILTER)
// ======================================================
$low_stock = $_GET['low_stock'] ?? ''; // e.g. ?low_stock=10

$where = "WHERE 1=1";

if($low_stock !== '' && is_numeric($low_stock)){
    $where .= " AND s.quantity <= ".(int)$low_stock;
}

// ======================================================
// 🔥 FETCH STOCK
// ======================================================
$query = "
SELECT 
    s.product_id,
    p.name AS product_name,
    s.quantity
FROM stock s
LEFT JOIN product p ON s.product_id = p.id
$where
ORDER BY s.quantity ASC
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

// ======================================================
// 🔥 FORMAT
// ======================================================
$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = [
        "product_id"   => (int)$row['product_id'],
        "product_name" => $row['product_name'],
        "quantity"     => (int)$row['quantity']
    ];
}

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "count"=>count($data),
    "data"=>$data
]);
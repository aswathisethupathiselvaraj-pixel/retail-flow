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
// 🔥 GET FILTERS
// ======================================================
$sale_id     = $_GET['sale_id'] ?? '';
$customer_id = $_GET['customer_id'] ?? '';

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($sale_id !== '' && !is_numeric($sale_id)){
    $errors[] = "Invalid sale_id";
}

if($customer_id !== '' && !is_numeric($customer_id)){
    $errors[] = "Invalid customer_id";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 BUILD WHERE
// ======================================================
$where = "WHERE 1=1";

if($sale_id !== ''){
    $where .= " AND p.sale_id=".(int)$sale_id;
}

if($customer_id !== ''){
    $where .= " AND p.customer_id=".(int)$customer_id;
}

// ======================================================
// 🔥 QUERY (JOIN CUSTOMER)
// ======================================================
$query = "
SELECT 
    p.id,
    p.sale_id,
    p.customer_id,
    p.amount,
    p.method,
    p.created_at,
    c.name AS customer_name
FROM payments p
LEFT JOIN customers c ON p.customer_id = c.id
$where
ORDER BY p.id DESC
";

$result = mysqli_query($conn, $query);

if(!$result){
    echo json_encode([
        "status"=>"error",
        "message"=>"Query failed",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

// ======================================================
// 🔥 FETCH
// ======================================================
$data = [];

while($row = mysqli_fetch_assoc($result)){
    $data[] = [
        "id" => (int)$row['id'],
        "sale_id" => (int)$row['sale_id'],
        "customer_id" => $row['customer_id'] ? (int)$row['customer_id'] : null,
        "customer" => $row['customer_name'],
        "amount" => (float)$row['amount'],
        "method" => $row['method'],
        "date" => $row['created_at']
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
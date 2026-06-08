<?php
header("Content-Type: application/json");

require '../../config/db.php';
require '../../middleware/auth.php';

$user = authenticate();

// OPTIONAL ROLE CHECK
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Access denied - Admin only"
    ]);
    exit;
}

// ======================================================
// 🔥 FILTERS (OPTIONAL)
// ======================================================
$from_date   = $_GET['from_date'] ?? '';
$to_date     = $_GET['to_date'] ?? '';
$customer_id = $_GET['customer_id'] ?? '';
$sale_id     = $_GET['sale_id'] ?? '';

// ======================================================
// 🔥 BUILD WHERE
// ======================================================
$where = "WHERE 1=1";

if($from_date !== ''){
    $where .= " AND DATE(created_at) >= '$from_date'";
}

if($to_date !== ''){
    $where .= " AND DATE(created_at) <= '$to_date'";
}

if($customer_id !== '' && is_numeric($customer_id)){
    $where .= " AND customer_id = ".(int)$customer_id;
}

if($sale_id !== '' && is_numeric($sale_id)){
    $where .= " AND sale_id = ".(int)$sale_id;
}

// ======================================================
// 🔥 TOTAL SUMMARY
// ======================================================
$total_res = mysqli_query($conn, "
SELECT 
    COUNT(*) as total_count, 
    COALESCE(SUM(amount),0) as total_amount 
FROM payments
$where
");

$total = mysqli_fetch_assoc($total_res);

// ======================================================
// 🔥 METHOD-WISE SUMMARY
// ======================================================
$method_res = mysqli_query($conn, "
SELECT method, COALESCE(SUM(amount),0) as total 
FROM payments 
$where
GROUP BY method
");

$methods = [];

while($row = mysqli_fetch_assoc($method_res)){
    $methods[$row['method']] = (float)$row['total'];
}

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "data"=>[
        "total_payments" => (int)$total['total_count'],
        "total_amount"   => (float)$total['total_amount'],
        "methods"        => $methods
    ]
]);
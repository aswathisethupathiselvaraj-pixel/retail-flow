<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// 🔥 INPUT (FILTERS)
// ======================================================
$search      = $_GET['search'] ?? '';
$customer_id = $_GET['customer_id'] ?? '';
$status      = $_GET['status'] ?? '';
$from_date   = $_GET['from_date'] ?? '';
$to_date     = $_GET['to_date'] ?? '';

// ======================================================
// 🔥 BUILD WHERE
// ======================================================
$where = "WHERE 1=1";

// search by sale id
if($search !== ''){
    $search = mysqli_real_escape_string($conn,$search);
    $where .= " AND s.id LIKE '%$search%'";
}

// customer filter
if($customer_id !== '' && is_numeric($customer_id)){
    $where .= " AND s.customer_id = $customer_id";
}

// status filter
if($status !== ''){
    $status = mysqli_real_escape_string($conn,$status);
    $where .= " AND s.status = '$status'";
}

// date filter
if($from_date !== ''){
    $where .= " AND DATE(s.created_at) >= '$from_date'";
}

if($to_date !== ''){
    $where .= " AND DATE(s.created_at) <= '$to_date'";
}

// ======================================================
// 🔥 FETCH DATA
// ======================================================
$query = "
SELECT 
    s.id,
    s.total,
    s.paid,
    s.balance,
    s.status,
    s.created_at,
    c.name AS customer_name
FROM sales s
LEFT JOIN customers c ON s.customer_id = c.id
$where
ORDER BY s.id DESC
";

$res = mysqli_query($conn,$query);

$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = [
        "id"=>$row['id'],
        "customer"=>$row['customer_name'],
        "total"=>$row['total'],
        "paid"=>$row['paid'],
        "balance"=>$row['balance'],
        "status"=>$row['status'],
        "date"=>$row['created_at']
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
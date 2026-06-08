<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// 🔥 INPUT (FILTERS)
// ======================================================
$search      = $_GET['search'] ?? '';
$supplier_id = $_GET['supplier_id'] ?? '';
$status      = $_GET['status'] ?? '';
$from_date   = $_GET['from_date'] ?? '';
$to_date     = $_GET['to_date'] ?? '';

// ======================================================
// 🔥 BUILD WHERE
// ======================================================
$where = "WHERE 1=1";

// search by purchase id
if($search !== ''){
    $search = mysqli_real_escape_string($conn,$search);
    $where .= " AND p.id LIKE '%$search%'";
}

// supplier filter
if($supplier_id !== '' && is_numeric($supplier_id)){
    $where .= " AND p.supplier_id = $supplier_id";
}

// status filter
if($status !== ''){
    $status = mysqli_real_escape_string($conn,$status);
    $where .= " AND p.status = '$status'";
}

// date range
if($from_date !== ''){
    $where .= " AND DATE(p.created_at) >= '$from_date'";
}

if($to_date !== ''){
    $where .= " AND DATE(p.created_at) <= '$to_date'";
}

// ======================================================
// 🔥 FETCH DATA (JOIN SUPPLIER)
// ======================================================
$query = "
SELECT 
    p.id,
    p.total,
    p.paid,
    p.balance,
    p.status,
    p.created_at,
    s.name AS supplier_name
FROM purchase p
LEFT JOIN supplier s ON p.supplier_id = s.id
$where
ORDER BY p.id DESC
";

$res = mysqli_query($conn,$query);

$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = [
        "id"=>$row['id'],
        "supplier"=>$row['supplier_name'],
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
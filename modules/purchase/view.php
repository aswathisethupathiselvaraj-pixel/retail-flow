<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

// 🔥 AUTH
require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// INPUT
// ======================================================
$id = $_GET['id'] ?? '';

if(!$id || !is_numeric($id)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Valid purchase id required"
    ]);
    exit;
}

// ======================================================
// FETCH
// ======================================================
$res = mysqli_query($conn,"
SELECT id, supplier_id, total, paid, balance
FROM purchase
WHERE id=$id
");

$data = mysqli_fetch_assoc($res);

if(!$data){
    echo json_encode([
        "status"=>"error",
        "message"=>"Purchase not found"
    ]);
    exit;
}

// ======================================================
// RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "data"=>$data
]);
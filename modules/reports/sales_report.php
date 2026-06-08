<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

require '../../config/constants.php';
require BASE_PATH . '/config/db.php';

// ---------------- AUTH ---------------- //
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if(!$authHeader){
    echo json_encode([
        "status"=>"error",
        "message"=>"Authorization header missing"
    ]);
    exit;
}

if(strpos($authHeader, 'Bearer ') !== 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid Authorization format"
    ]);
    exit;
}

$token = trim(substr($authHeader, 7));
$token_safe = mysqli_real_escape_string($conn, $token);

$res = mysqli_query($conn, "SELECT * FROM users WHERE token='$token_safe'");
$user = mysqli_fetch_assoc($res);

if(!$user){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid or expired token"
    ]);
    exit;
}

// ---------------- FILTERS ---------------- //
$from_date = $_GET['from_date'] ?? '';
$to_date   = $_GET['to_date'] ?? '';

$errors = [];

if($from_date !== '' && !strtotime($from_date)){
    $errors[] = "Invalid from_date";
}

if($to_date !== '' && !strtotime($to_date)){
    $errors[] = "Invalid to_date";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ---------------- QUERY BUILD ---------------- //
$where = "1";

if($from_date !== ''){
    $from_date_safe = mysqli_real_escape_string($conn, $from_date);
    $where .= " AND DATE(created_at) >= '$from_date_safe'";
}

if($to_date !== ''){
    $to_date_safe = mysqli_real_escape_string($conn, $to_date);
    $where .= " AND DATE(created_at) <= '$to_date_safe'";
}

// ---------------- FETCH SALES ---------------- //
$query = "
SELECT id, customer_id, total, paid, balance, created_at
FROM sales
WHERE $where
ORDER BY id DESC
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

// ---------------- FORMAT ---------------- //
$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = [
        "sale_id" => (int)$row['id'],
        "customer_id" => (int)$row['customer_id'],
        "total_amount" => (float)$row['total'],
        "paid" => (float)$row['paid'],
        "balance" => (float)$row['balance'],
        "created_at" => $row['created_at']
    ];
}

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "count"=>count($data),
    "data"=>$data
]);
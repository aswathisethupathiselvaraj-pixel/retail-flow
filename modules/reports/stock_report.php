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

// optional admin check
if($user['role'] !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Access denied - Admin only"
    ]);
    exit;
}

// ---------------- FETCH STOCK ---------------- //
$query = "
SELECT 
    s.product_id,
    p.name AS product_name,
    s.quantity
FROM stock s
LEFT JOIN product p ON s.product_id = p.id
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

// ---------------- FORMAT ---------------- //
$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = [
        "product_id" => (int)$row['product_id'],
        "product_name" => $row['product_name'],
        "quantity" => (int)$row['quantity']
    ];
}

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "count"=>count($data),
    "data"=>$data
]);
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
$res = mysqli_query($conn, "SELECT * FROM users WHERE token='$token'");
$user = mysqli_fetch_assoc($res);

if(!$user){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid or expired token"
    ]);
    exit;
}

// ---------------- DASHBOARD DATA ---------------- //

// total customers (FIXED)
$customers = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total FROM customers
"));

// total products
$products = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total FROM product
"));

// total purchases
$purchases = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(total_amount) as total FROM purchase
"));

// total sales
$sales = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(total) as total FROM sales
"));

// low stock
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total FROM stock WHERE quantity < 5
"));

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "data"=>[
        "total_customers" => (int)$customers['total'],
        "total_products" => (int)$products['total'],
        "total_purchases" => (float)($purchases['total'] ?? 0),
        "total_sales" => (float)($sales['total'] ?? 0),
        "low_stock_items" => (int)$low_stock['total']
    ]
]);
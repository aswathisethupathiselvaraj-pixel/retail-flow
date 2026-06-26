<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

require '../../config/constants.php';
require BASE_PATH . '/config/db.php';
require BASE_PATH . '/middleware/auth.php';
require BASE_PATH . '/middleware/role.php';

// 🔐 AUTH
$user = authenticate();
requireAdmin();

// ---------------- DASHBOARD DATA ---------------- //

// total customers
$customers = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total FROM customers
"));

// total products
$products = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total FROM product
"));

// total purchases
$purchases = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(total) as total FROM purchase
"));

// total sales
$sales = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(total) as total FROM sales
"));

// low stock items (available count < 5, including 0)
$low_stock = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT COUNT(*) as total 
FROM product p
WHERE (SELECT COUNT(*) FROM stock_items WHERE product_id = p.id AND status = 'available') < 5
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
?>
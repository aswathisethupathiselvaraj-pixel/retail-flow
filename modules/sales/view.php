<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// 🔥 INPUT
// ======================================================
$id = $_GET['id'] ?? '';

if(!$id || !is_numeric($id)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Valid sale id required"
    ]);
    exit;
}

// ======================================================
// 🔥 FETCH SALE + CUSTOMER
// ======================================================
$saleQuery = "
SELECT 
    s.id,
    s.total,
    s.paid,
    s.balance,
    s.status,
    s.created_at,
    c.name AS customer_name,
    c.email,
    c.phone
FROM sales s
LEFT JOIN customers c ON s.customer_id = c.id
WHERE s.id = $id
";

$saleRes = mysqli_query($conn,$saleQuery);
$sale = mysqli_fetch_assoc($saleRes);

if(!$sale){
    echo json_encode([
        "status"=>"error",
        "message"=>"Sale not found"
    ]);
    exit;
}

// ======================================================
// 🔥 FETCH ITEMS (WITH PRODUCT NAME)
// ======================================================
$itemQuery = "
SELECT 
    si.product_id,
    p.name AS product_name,
    si.quantity,
    si.price,
    si.gst_percent,
    si.gst_amount,
    si.total
FROM sales_items si
LEFT JOIN product p ON si.product_id = p.id
WHERE si.sale_id = $id
";

$itemRes = mysqli_query($conn,$itemQuery);

$items = [];

while($row = mysqli_fetch_assoc($itemRes)){
    $items[] = [
        "product_id"=>$row['product_id'],
        "product"=>$row['product_name'],
        "quantity"=>$row['quantity'],
        "price"=>$row['price'],
        "gst_percent"=>$row['gst_percent'],
        "gst_amount"=>$row['gst_amount'],
        "total"=>$row['total']
    ];
}

// ======================================================
// 🔥 RESPONSE (FULL INVOICE)
// ======================================================
echo json_encode([
    "status"=>"success",
    "data"=>[
        "sale"=>[
            "id"=>$sale['id'],
            "customer"=>$sale['customer_name'],
            "email"=>$sale['email'],
            "phone"=>$sale['phone'],
            "total"=>$sale['total'],
            "paid"=>$sale['paid'],
            "balance"=>$sale['balance'],
            "status"=>$sale['status'],
            "date"=>$sale['created_at']
        ],
        "items"=>$items
    ]
]);
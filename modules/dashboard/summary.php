<?php

$conn = mysqli_connect("localhost","root","","retailflow_engine");

// ================= FETCH DATA =================
$sales = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total_sales, SUM(total) as total_sales_amount FROM sales
"));

$purchase = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total_purchase, SUM(total) as total_purchase_amount FROM purchase
"));

$profit = ($sales['total_sales_amount'] ?? 0) - ($purchase['total_purchase_amount'] ?? 0);

$stock = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as available_stock FROM stock_items WHERE status='available'
"));

$customer_due = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT SUM(balance) as total_due FROM sales WHERE balance > 0
"));

$supplier_due = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT SUM(balance) as total_due FROM purchase WHERE balance > 0
"));

// ================= JSON MODE =================
if(isset($_GET['type']) && $_GET['type'] == 'json'){
    header("Content-Type: application/json");
    echo json_encode([
        "status"=>"success",
        "data"=>[
            "sales"=>$sales,
            "purchase"=>$purchase,
            "profit"=>$profit,
            "stock"=>$stock['available_stock'],
            "customer_due"=>$customer_due['total_due'],
            "supplier_due"=>$supplier_due['total_due']
        ]
    ]);
    exit;
}

// ================= HTML DASHBOARD =================
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body {
            background: #0f172a;
            color: white;
            font-family: Arial;
        }
        .container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            padding: 20px;
        }
        .card {
            background: #1e293b;
            padding: 20px;
            border-radius: 10px;
        }
        h2 {
            margin: 0;
            color: #95f838;
        }
        p {
            font-size: 22px;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<h1 style="text-align:center;">RetailFlow Dashboard</h1>

<div class="container">
    <div class="card">
        <h2>Total Sales</h2>
        <p><?= $sales['total_sales_amount'] ?? 0 ?></p>
    </div>

    <div class="card">
        <h2>Total Purchase</h2>
        <p><?= $purchase['total_purchase_amount'] ?? 0 ?></p>
    </div>

    <div class="card">
        <h2>Profit</h2>
        <p><?= $profit ?></p>
    </div>

    <div class="card">
        <h2>Stock Available</h2>
        <p><?= $stock['available_stock'] ?></p>
    </div>

    <div class="card">
        <h2>Customer Due</h2>
        <p><?= $customer_due['total_due'] ?? 0 ?></p>
    </div>

    <div class="card">
        <h2>Supplier Due</h2>
        <p><?= $supplier_due['total_due'] ?? 0 ?></p>
    </div>
</div>

</body>
</html>
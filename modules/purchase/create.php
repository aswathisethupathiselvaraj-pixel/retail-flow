<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ================= INPUT =================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data) $data = $_POST;

$supplier_id = $data['supplier_id'] ?? '';
$paid_input  = $data['paid'] ?? 0;
$items       = $data['items'] ?? [];

// ================= VALIDATION =================
$errors = [];

if($supplier_id === '' || !is_numeric($supplier_id)){
    $errors[] = "Valid supplier_id required";
}

if(empty($items)){
    $errors[] = "Items required";
}

// ================= CALCULATION =================
$total = 0;
$processed = [];

foreach($items as $item){

    $product_id = $item['product_id'] ?? '';
    $qty = (int)($item['qty'] ?? 0);

    if(!is_numeric($product_id) || $qty <= 0){
        $errors[] = "Invalid product or qty";
        continue;
    }

    $res = mysqli_query($conn,"SELECT price FROM product WHERE id=$product_id");
    $prod = mysqli_fetch_assoc($res);

    if(!$prod){
        $errors[] = "Product not found: $product_id";
        continue;
    }

    $cost = (float)$prod['price'];

    for($i=0; $i<$qty; $i++){

        $price = $cost;
        $gst_percent = 18;
        $gst_amount = ($price * $gst_percent)/100;
        $item_total = $price + $gst_amount;

        $total += $item_total;

        $processed[] = [
            "product_id"=>$product_id,
            "cost"=>$cost,
            "price"=>$price,
            "gst"=>$gst_percent,
            "gst_amount"=>$gst_amount,
            "total"=>$item_total
        ];
    }
}

// ================= PAYMENT =================
$paid = (float)$paid_input;

if($paid > $total){
    $errors[] = "Paid cannot exceed total";
}

// ================= SUPPLIER CHECK =================
$supplier_id = (int)$supplier_id;

$check = mysqli_query($conn,"SELECT id FROM supplier WHERE id=$supplier_id");
if(mysqli_num_rows($check) == 0){
    $errors[] = "Supplier not found";
}

if(!empty($errors)){
    echo json_encode(["status"=>"error","errors"=>$errors]);
    exit;
}

$balance = $total - $paid;

// ================= INSERT PURCHASE =================
mysqli_query($conn,"
INSERT INTO purchase (supplier_id,total,paid,balance,status)
VALUES ($supplier_id,'$total','$paid','$balance','pending')
");

$purchase_id = mysqli_insert_id($conn);

// ================= INSERT ITEMS =================
foreach($processed as $item){

    $barcode = "BC".uniqid();

    // 🔥 INSERT INTO stock_items (FIXED)
    mysqli_query($conn,"
    INSERT INTO stock_items 
    (product_id, barcode, status, supplier_id, gst_percent)
    VALUES (
        ".$item['product_id'].",
        '".$barcode."',
        'available',
        ".$supplier_id.",
        ".$item['gst']."
    )
    ");

    // 🔥 INSERT INTO purchase_items
    mysqli_query($conn,"
    INSERT INTO purchase_items 
    (purchase_id, product_id, barcode, quantity, cost, price, gst_percent, gst_amount, total)
    VALUES (
        $purchase_id,
        ".$item['product_id'].",
        '".$barcode."',
        1,
        '".$item['cost']."',
        '".$item['price']."',
        '".$item['gst']."',
        '".$item['gst_amount']."',
        '".$item['total']."'
    )
    ");
}

// ================= RESPONSE =================
echo json_encode([
    "status"=>"success",
    "message"=>"Purchase created with supplier_id stored",
    "data"=>[
        "purchase_id"=>$purchase_id,
        "supplier_id"=>$supplier_id,
        "total"=>$total,
        "paid"=>$paid,
        "balance"=>$balance
    ]
]);
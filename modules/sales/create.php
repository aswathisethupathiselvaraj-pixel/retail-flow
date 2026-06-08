<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ROLE CHECK
if(!in_array(($user['role'] ?? ''), ['admin','staff'])){
    echo json_encode([
        "status"=>"error",
        "message"=>"Unauthorized"
    ]);
    exit;
}

// ================= INPUT =================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data) $data = $_POST;

$customer_id = $data['customer_id'] ?? '';
$paid_input  = $data['paid'] ?? 0;
$items       = $data['items'] ?? [];

// ================= VALIDATION =================
$errors = [];

if($customer_id === '' || !is_numeric($customer_id)){
    $errors[] = "Valid customer_id required";
}

if(empty($items)){
    $errors[] = "Items required";
}

// ================= PROCESS =================
$total = 0;
$processed = [];

foreach($items as $item){

    $barcode = trim($item['barcode'] ?? '');

    if($barcode == ''){
        $errors[] = "Barcode required";
        continue;
    }

    // 🔥 STEP 1: CHECK BARCODE EXISTS
    $check = mysqli_query($conn,"
    SELECT * FROM stock_items WHERE barcode='$barcode'
    ");

    $checkRow = mysqli_fetch_assoc($check);

    if(!$checkRow){
        $errors[] = "Barcode NOT FOUND: $barcode";
        continue;
    }

    // 🔥 STEP 2: CHECK STATUS
    if($checkRow['status'] !== 'available'){
        $errors[] = "Barcode already SOLD or DAMAGED: $barcode";
        continue;
    }

    // 🔥 STEP 3: GET PRICE
    $res = mysqli_query($conn,"
    SELECT price FROM product WHERE id=".$checkRow['product_id']."
    ");

    $prod = mysqli_fetch_assoc($res);

    if(!$prod){
        $errors[] = "Product not found for barcode: $barcode";
        continue;
    }

    $price = (float)$prod['price'];
    $gst_percent = 18;
    $gst_amount = ($price * $gst_percent)/100;
    $item_total = $price + $gst_amount;

    $total += $item_total;

    $processed[] = [
        "barcode"=>$barcode,
        "product_id"=>$checkRow['product_id'],
        "price"=>$price,
        "gst"=>$gst_percent,
        "gst_amount"=>$gst_amount,
        "total"=>$item_total
    ];
}

// ================= PAYMENT =================
$paid = (float)$paid_input;

if($paid > $total){
    $errors[] = "Paid cannot exceed total";
}

// customer check
$check = mysqli_query($conn,"SELECT id FROM customers WHERE id=$customer_id");
if(mysqli_num_rows($check) == 0){
    $errors[] = "Customer not found";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ================= BALANCE =================
$balance = $total - $paid;

$status = ($balance==0) ? "paid" : (($paid>0) ? "partial" : "pending");

// ================= INSERT SALE =================
mysqli_query($conn,"
INSERT INTO sales (customer_id,total,paid,balance,status)
VALUES ('$customer_id','$total','$paid','$balance','$status')
");

$sale_id = mysqli_insert_id($conn);

// ================= INSERT ITEMS =================
foreach($processed as $item){

    mysqli_query($conn,"
    INSERT INTO sales_items 
    (sale_id,product_id,barcode,quantity,price,gst_percent,gst_amount,total)
    VALUES (
        '$sale_id',
        '".$item['product_id']."',
        '".$item['barcode']."',
        1,
        '".$item['price']."',
        '".$item['gst']."',
        '".$item['gst_amount']."',
        '".$item['total']."'
    )
    ");

    // 🔥 MARK SOLD
    mysqli_query($conn,"
    UPDATE stock_items 
    SET status='sold'
    WHERE barcode='".$item['barcode']."'
    ");
}

// ================= RESPONSE =================
echo json_encode([
    "status"=>"success",
    "message"=>"Sale completed",
    "data"=>[
        "sale_id"=>$sale_id,
        "total"=>$total,
        "paid"=>$paid,
        "balance"=>$balance,
        "status"=>$status
    ]
]);
<?php
include '../../config/db.php';
require '../../middleware/role.php';
requireAdmin();

$id = $_GET['id'] ?? '';

$errors = [];

if($id=='' || !is_numeric($id)){
    $errors[]="Invalid ID";
}

// EXISTS
$res = mysqli_query($conn,"SELECT id FROM product WHERE id=$id");
if(mysqli_num_rows($res)==0){
    $errors[]="Product not found";
}

// USED IN SALES
$res = mysqli_query($conn,"
SELECT id FROM sales_items WHERE product_id=$id
");
if(mysqli_num_rows($res)>0){
    $errors[]="Product used in sales";
}

// USED IN PURCHASE
$res = mysqli_query($conn,"
SELECT id FROM purchase_items WHERE product_id=$id
");
if(mysqli_num_rows($res)>0){
    $errors[]="Product used in purchase";
}

if(!empty($errors)){
    echo json_encode(["status"=>"error","errors"=>$errors]);
    exit;
}

// DELETE STOCK FIRST
mysqli_query($conn,"DELETE FROM stock WHERE product_id=$id");

// DELETE PRODUCT
mysqli_query($conn,"DELETE FROM product WHERE id=$id");

echo json_encode(["status"=>"success"]);
?>
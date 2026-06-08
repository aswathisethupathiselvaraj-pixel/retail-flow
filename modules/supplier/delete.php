<?php
include '../../config/db.php';
require '../../middleware/role.php';
requireAdmin();

$id = $_GET['id'] ?? '';

$errors = [];

// VALIDATION
if($id == '' || !is_numeric($id)){
    $errors[]="Invalid ID";
}

// EXISTS
$res = mysqli_query($conn,"SELECT id FROM supplier WHERE id=$id");
if(mysqli_num_rows($res)==0){
    $errors[]="Supplier not found";
}

// CHECK USED IN PURCHASE
$res = mysqli_query($conn,"
SELECT id FROM purchase WHERE supplier_id=$id
");

if(mysqli_num_rows($res)>0){
    $errors[]="Supplier used in purchase";
}

// FINAL
if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// DELETE
mysqli_query($conn,"DELETE FROM supplier WHERE id=$id");

echo json_encode([
    "status"=>"success",
    "message"=>"Supplier deleted"
]);
?>
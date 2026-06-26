<?php
include '../../config/db.php';
require '../../middleware/role.php';
requireAdmin();

$id = $_GET['id'] ?? '';

$errors = [];

// VALIDATION
if($id == '') $errors[]="ID required";
if(!is_numeric($id)) $errors[]="Invalid ID";

// CHECK EXISTS
$res = mysqli_query($conn,"SELECT id FROM customers WHERE id=$id");
if(mysqli_num_rows($res)==0){
    $errors[]="Customer not found";
}

// CHECK USED IN SALES
$res = mysqli_query($conn,"
SELECT id FROM sales WHERE customer_id=$id
");

if(mysqli_num_rows($res)>0){
    $errors[]="Customer used in sales";
}

// FINAL
if(!empty($errors)){
    echo json_encode(["status"=>"error","errors"=>$errors]);
    exit;
}

// DELETE
mysqli_query($conn,"DELETE FROM customers WHERE id=$id");

echo json_encode([
    "status"=>"success",
    "message"=>"Customer deleted"
]);
?>
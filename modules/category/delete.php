<?php
include '../../config/db.php';
require '../../middleware/role.php';
requireAdmin();

$id = $_GET['id'] ?? '';

$errors = [];

// ---------------- VALIDATION ---------------- //
if($id == '') $errors[]="ID required";
if(!is_numeric($id)) $errors[]="Invalid ID";

// ---------------- CHECK EXIST ---------------- //
$res = mysqli_query($conn,"SELECT id FROM category WHERE id=$id");

if(mysqli_num_rows($res)==0){
    $errors[]="Category not found";
}

// ---------------- CHECK USED IN PRODUCT ---------------- //
$res = mysqli_query($conn,"
SELECT id FROM product WHERE category_id=$id
");

if(mysqli_num_rows($res)>0){
    $errors[]="Category used in products";
}

// ---------------- FINAL ---------------- //
if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ---------------- DELETE ---------------- //
mysqli_query($conn,"DELETE FROM category WHERE id=$id");

echo json_encode([
    "status"=>"success",
    "message"=>"Category deleted"
]);
?>
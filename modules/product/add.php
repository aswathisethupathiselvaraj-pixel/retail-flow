<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

require '../../middleware/auth.php';
$user = authenticate();

// ======================================================
// 🔥 INPUT
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data){
    $data = $_POST;
}

$name        = trim($data['name'] ?? '');
$category_id = trim($data['category_id'] ?? '');
$price       = trim($data['price'] ?? '');

$min_stock = isset($data['min_stock']) && is_numeric($data['min_stock'])
    ? $data['min_stock']
    : 5;

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($name === ''){
    $errors[] = "Product name required";
}

if($category_id === '' || !is_numeric($category_id)){
    $errors[] = "Valid category_id required";
}

if($price === '' || !is_numeric($price)){
    $errors[] = "Valid price required";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 SANITIZE
// ======================================================
$name_safe = mysqli_real_escape_string($conn, $name);
$category_id = (int)$category_id;
$price = (float)$price;
$min_stock = (int)$min_stock;

// ======================================================
// 🔥 DUPLICATE CHECK
// ======================================================
// same name in same category
$check = mysqli_query($conn,"
SELECT id FROM product 
WHERE name='$name_safe' AND category_id=$category_id
");

if(mysqli_num_rows($check) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Product already exists in this category"
    ]);
    exit;
}

// ======================================================
// 🔥 IMAGE UPLOAD
// ======================================================
$imageName = null;

if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
    $imageName = time() . "_" . $_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "../../uploads/".$imageName);
}

// ======================================================
// 🔥 INSERT
// ======================================================
$insert = mysqli_query($conn,"
INSERT INTO product (name, category_id, price, image, min_stock)
VALUES ('$name_safe','$category_id','$price','$imageName','$min_stock')
");

if(!$insert){
    echo json_encode([
        "status"=>"error",
        "message"=>"Insert failed",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

$id = mysqli_insert_id($conn);

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Product added successfully",
    "data"=>[
        "id"=>$id,
        "name"=>$name,
        "category_id"=>$category_id,
        "price"=>$price,
        "image"=>$imageName,
        "min_stock"=>$min_stock
    ]
]);
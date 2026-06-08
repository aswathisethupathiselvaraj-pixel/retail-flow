<?php
header("Content-Type: application/json");

// ======================================================
// 🔥 DB
// ======================================================
$conn = mysqli_connect("localhost","root","","retailflow_engine");

// ======================================================
// 🔥 AUTH (STABLE)
// ======================================================
$auth = $_SERVER['HTTP_AUTHORIZATION'] 
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] 
    ?? '';

if(!$auth && function_exists('getallheaders')){
    $headers = getallheaders();
    $auth = $headers['Authorization'] ?? '';
}

if(!$auth){
    echo json_encode([
        "status"=>"error",
        "message"=>"Token missing"
    ]);
    exit;
}

// support Bearer + normal
if(strpos($auth, 'Bearer ') === 0){
    $token = trim(substr($auth, 7));
}else{
    $token = trim($auth);
}

$decoded = base64_decode($token, true);

if(!$decoded){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid token"
    ]);
    exit;
}

$user = json_decode($decoded, true);

if(!$user){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid token"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT (FORM-DATA + JSON)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data){
    $data = $_POST;
}

$id          = trim($data['id'] ?? '');
$name        = trim($data['name'] ?? '');
$category_id = trim($data['category_id'] ?? '');
$price       = trim($data['price'] ?? '');

// auto min_stock
$min_stock = isset($data['min_stock']) && is_numeric($data['min_stock'])
    ? $data['min_stock']
    : 5;

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($id === '' || !is_numeric($id)){
    $errors[] = "Valid product id required";
}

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
// 🔥 IMAGE (OPTIONAL)
// ======================================================
$imageQuery = "";

if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
    $imageName = time() . "_" . $_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "../../uploads/".$imageName);

    $imageQuery = ", image='$imageName'";
}

// ======================================================
// 🔥 UPDATE
// ======================================================
mysqli_query($conn,"
UPDATE product 
SET 
    name='$name',
    category_id='$category_id',
    price='$price',
    min_stock='$min_stock'
    $imageQuery
WHERE id=$id
");

// ======================================================
// 🔥 MINIMAL RESPONSE
// ======================================================
$res = mysqli_query($conn,"
SELECT id, name, price 
FROM product 
WHERE id=$id
");

$product = mysqli_fetch_assoc($res);

echo json_encode([
    "status"=>"success",
    "message"=>"Product updated successfully",
    "data"=>$product
]);
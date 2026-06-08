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

// ADMIN ONLY
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Admin access only"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);
if(!$data){
    $data = $_POST;
}

$name  = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($name === ''){
    $errors[] = "Supplier name required";
}

if($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Valid email required";
}

if($phone === '' || !is_numeric($phone)){
    $errors[] = "Valid phone required";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 DUPLICATE CHECK
// ======================================================
$name_safe  = mysqli_real_escape_string($conn, $name);
$email_safe = mysqli_real_escape_string($conn, $email);
$phone_safe = mysqli_real_escape_string($conn, $phone);

$check = mysqli_query($conn,"
SELECT id FROM supplier 
WHERE email='$email_safe' OR phone='$phone_safe'
");

if(mysqli_num_rows($check) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Supplier with same email or phone already exists"
    ]);
    exit;
}

// ======================================================
// 🔥 INSERT
// ======================================================
$insert = mysqli_query($conn,"
INSERT INTO supplier (name, email, phone)
VALUES ('$name_safe','$email_safe','$phone_safe')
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
    "message"=>"Supplier added successfully",
    "data"=>[
        "id"=>$id,
        "name"=>$name,
        "email"=>$email,
        "phone"=>$phone
    ]
]);
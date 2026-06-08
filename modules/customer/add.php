<?php
header("Content-Type: application/json");

// ---------------- INCLUDE ---------------- //
require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';
require __DIR__ . '/../../middleware/role.php';

// ---------------- AUTH ---------------- //
$user = authenticate();
requireUser();

// ---------------- INPUT ---------------- //
$data = json_decode(file_get_contents("php://input"), true);

$name    = trim($data['name'] ?? '');
$phone   = trim($data['phone'] ?? '');
$email   = trim($data['email'] ?? '');
$address = trim($data['address'] ?? '');

$errors = [];

// ---------------- VALIDATION ---------------- //
if($name === '') $errors[] = "Name required";
if($phone === '') $errors[] = "Phone required";

if(!preg_match('/^[0-9]{10}$/', $phone)){
    $errors[] = "Phone must be 10 digits";
}

if($email && !filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ---------------- SANITIZE ---------------- //
$name_safe    = mysqli_real_escape_string($conn, $name);
$phone_safe   = mysqli_real_escape_string($conn, $phone);
$email_safe   = mysqli_real_escape_string($conn, $email);
$address_safe = mysqli_real_escape_string($conn, $address);

// ---------------- DUPLICATE CHECK ---------------- //
$dup = mysqli_query($conn,"
SELECT id FROM customers WHERE phone='$phone_safe'
");

if(!$dup){
    echo json_encode([
        "status"=>"error",
        "message"=>"DB error",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

if(mysqli_num_rows($dup) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Customer already exists"
    ]);
    exit;
}

// ---------------- INSERT ---------------- //
$insert = mysqli_query($conn,"
INSERT INTO customers(name,phone,email,address)
VALUES('$name_safe','$phone_safe','$email_safe','$address_safe')
");

if(!$insert){
    echo json_encode([
        "status"=>"error",
        "message"=>"Insert failed",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

// ---------------- FETCH ---------------- //
$customer_id = mysqli_insert_id($conn);

$res = mysqli_query($conn,"
SELECT * FROM customers WHERE id='$customer_id'
");

$customer = mysqli_fetch_assoc($res);

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "message"=>"Customer added successfully",
    "data"=>$customer
]);
?>
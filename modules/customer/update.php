<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

require '../../config/constants.php';
require BASE_PATH . '/config/db.php';
require BASE_PATH . '/middleware/auth.php';
require BASE_PATH . '/middleware/role.php';

// ---------------- AUTH ---------------- //
$user = authenticate();
requireAdmin();

// ---------------- HELPER ---------------- //
function safeTrim($val){
    return trim((string)($val ?? ''));
}

// ---------------- INPUT ---------------- //
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// DEBUG (remove later)
// echo json_encode(["received"=>$data]); exit;

if(!$data){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid JSON input",
        "raw"=>$raw
    ]);
    exit;
}

// ---------------- EXTRACT ---------------- //
$id      = $data['id'] ?? '';
$name    = safeTrim($data['name'] ?? '');
$phone   = safeTrim($data['phone'] ?? '');
$email   = safeTrim($data['email'] ?? '');
$address = safeTrim($data['address'] ?? '');

// ---------------- VALIDATION ---------------- //
$errors = [];

// ID validation
if($id === '' || !is_numeric($id)){
    $errors[] = "Valid ID required";
} elseif((int)$id <= 0){
    $errors[] = "ID must be greater than 0";
}

// name validation
if($name === ''){
    $errors[] = "Name required";
} elseif(strlen($name) < 2){
    $errors[] = "Name too short";
} elseif(strlen($name) > 100){
    $errors[] = "Name too long";
}

// phone validation
if($phone === ''){
    $errors[] = "Phone required";
} elseif(!preg_match('/^[0-9]{10}$/', $phone)){
    $errors[] = "Phone must be 10 digits";
}

// email validation (optional)
if($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email format";
}

// address validation
if(strlen($address) > 255){
    $errors[] = "Address too long";
}

// ---------------- ERROR CHECK ---------------- //
if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "errors"=>$errors
    ]);
    exit;
}

// ---------------- SANITIZE ---------------- //
$id = (int)$id;
$name_safe    = mysqli_real_escape_string($conn, $name);
$phone_safe   = mysqli_real_escape_string($conn, $phone);
$email_safe   = mysqli_real_escape_string($conn, $email);
$address_safe = mysqli_real_escape_string($conn, $address);

// ---------------- CHECK CUSTOMER EXISTS ---------------- //
$res = mysqli_query($conn, "
SELECT * FROM customers WHERE id=$id
");

if(!$res){
    echo json_encode([
        "status"=>"error",
        "message"=>"DB error",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

if(mysqli_num_rows($res) == 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Customer not found"
    ]);
    exit;
}

$current = mysqli_fetch_assoc($res);

// ---------------- DUPLICATE CHECK ---------------- //
$dup = mysqli_query($conn, "
SELECT id FROM customers 
WHERE phone='$phone_safe' AND id != $id
");

if(mysqli_num_rows($dup) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Phone already used by another customer"
    ]);
    exit;
}

// ---------------- CHECK NO CHANGE ---------------- //
if(
    strtolower($current['name']) === strtolower($name) &&
    $current['phone'] === $phone &&
    $current['email'] === $email &&
    $current['address'] === $address
){
    echo json_encode([
        "status"=>"error",
        "message"=>"No changes detected"
    ]);
    exit;
}

// ---------------- UPDATE ---------------- //
$query = "
UPDATE customers SET
    name='$name_safe',
    phone='$phone_safe',
    email='$email_safe',
    address='$address_safe'
WHERE id=$id
";

$update = mysqli_query($conn, $query);

if(!$update){
    echo json_encode([
        "status"=>"error",
        "message"=>"Update failed",
        "error"=>mysqli_error($conn),
        "query"=>$query
    ]);
    exit;
}

// ---------------- SUCCESS ---------------- //
echo json_encode([
    "status"=>"success",
    "message"=>"Customer updated successfully",
    "data"=>[
        "id"=>$id,
        "name"=>$name,
        "phone"=>$phone,
        "email"=>$email,
        "address"=>$address
    ]
]);
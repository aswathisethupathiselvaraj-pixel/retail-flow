<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

// ---------------- REQUIRED FILES ---------------- //
require '../../config/constants.php';
require BASE_PATH . '/config/db.php';
require BASE_PATH . '/middleware/auth.php';
require BASE_PATH . '/middleware/role.php';

// ---------------- AUTH ---------------- //
$user = authenticate();
requireAdmin();

// ---------------- HELPER ---------------- //
function safeTrim($value){
    return trim((string)($value ?? ''));
}

// ---------------- DB CHECK ---------------- //
if(!$conn){
    echo json_encode([
        "status"=>"error",
        "message"=>"Database connection failed"
    ]);
    exit;
}

// ---------------- GET PARAMS ---------------- //
$search = $_GET['search'] ?? '';
$phone  = $_GET['phone'] ?? '';
$email  = $_GET['email'] ?? '';
$sort   = $_GET['sort'] ?? 'DESC';

// ---------------- VALIDATION ---------------- //
$errors = [];

// search validation
if($search !== '' && strlen($search) > 100){
    $errors[] = "Search too long";
}

// phone validation
if($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)){
    $errors[] = "Invalid phone (must be 10 digits)";
}

// email validation
if($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email format";
}

// sort validation
$sort = strtoupper($sort);
if(!in_array($sort, ['ASC','DESC'])){
    $errors[] = "Sort must be ASC or DESC";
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
$search_safe = mysqli_real_escape_string($conn, $search);
$phone_safe  = mysqli_real_escape_string($conn, $phone);
$email_safe  = mysqli_real_escape_string($conn, $email);

// ---------------- BUILD QUERY ---------------- //
$where = "1";

// search filter
if($search !== ''){
    $where .= " AND (
        name LIKE '%$search_safe%' OR
        phone LIKE '%$search_safe%' OR
        email LIKE '%$search_safe%'
    )";
}

// phone filter
if($phone !== ''){
    $where .= " AND phone = '$phone_safe'";
}

// email filter
if($email !== ''){
    $where .= " AND email = '$email_safe'";
}

// ---------------- FINAL QUERY ---------------- //
$query = "
SELECT id, name, phone, email, address
FROM customers
WHERE $where
ORDER BY id $sort
";

$result = mysqli_query($conn, $query);

// ---------------- QUERY ERROR ---------------- //
if(!$result){
    echo json_encode([
        "status"=>"error",
        "message"=>"Query failed",
        "error"=>mysqli_error($conn),
        "query"=>$query
    ]);
    exit;
}

// ---------------- FETCH ---------------- //
$data = [];

while($row = mysqli_fetch_assoc($result)){

    $data[] = [
        "id"      => (int)$row['id'],
        "name"    => safeTrim($row['name']),
        "phone"   => safeTrim($row['phone']),
        "email"   => safeTrim($row['email']),
        "address" => safeTrim($row['address'])
    ];
}

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "count"=>count($data),
    "data"=>$data
]);
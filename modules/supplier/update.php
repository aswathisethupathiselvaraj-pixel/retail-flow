<?php
header("Content-Type: application/json");

// ======================================================
// 🔥 DATABASE CONNECTION
// ======================================================
$conn = mysqli_connect("localhost","root","","retailflow_engine");

if(!$conn){
    echo json_encode([
        "status"=>"error",
        "message"=>"Database connection failed"
    ]);
    exit;
}

// ======================================================
// 🔥 AUTH FUNCTIONS
// ======================================================
function getAuthHeader(){
    $auth = $_SERVER['HTTP_AUTHORIZATION'] 
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] 
        ?? '';

    if(!$auth && function_exists('getallheaders')){
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? '';
    }

    return $auth;
}

function validateToken($auth){

    if(!$auth){
        return ["error"=>"Token missing"];
    }

    // support Bearer / normal
    if(strpos($auth,'Bearer ') === 0){
        $token = trim(substr($auth,7));
    }else{
        $token = trim($auth);
    }

    $decoded = base64_decode($token,true);

    if(!$decoded){
        return ["error"=>"Invalid token"];
    }

    $user = json_decode($decoded,true);

    if(!$user){
        return ["error"=>"Invalid token"];
    }

    return ["user"=>$user];
}

// ======================================================
// 🔥 AUTH EXECUTION
// ======================================================
$authHeader = getAuthHeader();
$authResult = validateToken($authHeader);

if(isset($authResult['error'])){
    echo json_encode([
        "status"=>"error",
        "message"=>$authResult['error']
    ]);
    exit;
}

$user = $authResult['user'];

// OPTIONAL ADMIN CHECK
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Admin access only"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT (JSON + FORM-DATA)
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);

if(!$data){
    $data = $_POST;
}

$id    = trim($data['id'] ?? '');
$name  = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($id === '' || !is_numeric($id)){
    $errors[] = "Valid supplier id required";
}

if($name === ''){
    $errors[] = "Supplier name required";
}elseif(strlen($name) < 3){
    $errors[] = "Name must be at least 3 characters";
}

if($email === ''){
    $errors[] = "Email required";
}elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email format";
}

if($phone === ''){
    $errors[] = "Phone required";
}elseif(!is_numeric($phone)){
    $errors[] = "Phone must be numeric";
}

// ======================================================
// 🔥 CHECK EXISTENCE
// ======================================================
$check = mysqli_query($conn,"SELECT id FROM supplier WHERE id=$id");

if(mysqli_num_rows($check) === 0){
    $errors[] = "Supplier not found";
}

// ======================================================
// 🔥 VALIDATION RESPONSE
// ======================================================
if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Validation failed",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 UPDATE QUERY
// ======================================================
mysqli_query($conn,"
UPDATE supplier 
SET 
    name='$name',
    email='$email',
    phone='$phone'
WHERE id=$id
");

// ======================================================
// 🔥 FETCH UPDATED DATA (MINIMAL)
// ======================================================
$res = mysqli_query($conn,"
SELECT id, name, email 
FROM supplier 
WHERE id=$id
");

$supplier = mysqli_fetch_assoc($res);

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Supplier updated successfully",
    "data"=>$supplier
]);
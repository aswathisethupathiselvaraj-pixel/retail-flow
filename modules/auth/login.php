<?php
header("Content-Type: application/json");

// ======================================================
// 🔥 DB CONNECTION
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
// 🔥 INPUT
// ======================================================
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
$errors = [];

if($email === ''){
    $errors[] = "Email is required";
}elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email format";
}

if($password === ''){
    $errors[] = "Password is required";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Validation failed",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 CHECK USER
// ======================================================
$res = mysqli_query($conn,"SELECT * FROM users WHERE email='$email'");

if(!$res || mysqli_num_rows($res) === 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid credentials"
    ]);
    exit;
}

$user = mysqli_fetch_assoc($res);

// verify password
if(!password_verify($password, $user['password'])){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid credentials"
    ]);
    exit;
}

// ======================================================
// 🔥 TOKEN GENERATION (UPDATED)
// ======================================================
$payload = [
    "id"=>$user['id'],
    "name"=>$user['name'],
    "email"=>$user['email'],
    "role"=>$user['role'],
    "exp"=>time() + (60 * 60 * 24) // ✅ 24 hours
];

$token = base64_encode(json_encode($payload));

// ======================================================
// 🔥 RESPONSE (SAFE)
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Login successful",
    "data"=>[
        "token"=>$token,
        "user"=>[
            "id"=>$user['id'],
            "name"=>$user['name'],
            "email"=>$user['email'],
            "role"=>$user['role']
        ]
    ]
]);
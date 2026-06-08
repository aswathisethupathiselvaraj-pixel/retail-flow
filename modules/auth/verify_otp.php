<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

// ---------- INPUT ----------
$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? '';
$otp   = $data['otp'] ?? '';

// ---------- VALIDATION ----------
if($email == '' || $otp == ''){
    echo json_encode([
        "status"=>"error",
        "message"=>"Email & OTP required"
    ]);
    exit;
}

// ---------- FETCH TEMP USER ----------
$email_safe = mysqli_real_escape_string($conn, $email);

$res = mysqli_query($conn,"SELECT * FROM temp_users WHERE email='$email_safe'");
$user = mysqli_fetch_assoc($res);

if(!$user || !password_verify($otp, $user['otp'])){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid OTP"
    ]);
    exit;
}

// ---------- INSERT INTO USERS (FIXED) ----------
$role = 'user'; // ✅ default role

mysqli_query($conn,"
INSERT INTO users (name,email,password,role)
VALUES (
    '".mysqli_real_escape_string($conn,$user['name'])."',
    '".$email_safe."',
    '".$user['password']."',
    '$role'
)
");

$user_id = mysqli_insert_id($conn);

// ---------- DELETE TEMP ----------
mysqli_query($conn,"DELETE FROM temp_users WHERE email='$email_safe'");

// ---------- RESPONSE ----------
echo json_encode([
    "status"=>"success",
    "message"=>"Account verified successfully",
    "data"=>[
        "user_id"=>$user_id,
        "name"=>$user['name'],
        "email"=>$user['email'],
        "role"=>$role, // optional but useful
        "next_step"=>"login"
    ]
]);
<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

// ======================================================
// 🔥 AUTH BLOCK (FIXED)
// ======================================================
$headers = getallheaders();
$auth = $headers['Authorization'] ?? '';

if(strpos($auth,'Bearer ') !== 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Unauthorized"
    ]);
    exit;
}

$token = trim(substr($auth,7));

// decode token
$data = json_decode(base64_decode($token), true);

// validate token
if(!$data || !isset($data['exp']) || $data['exp'] < time()){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid token"
    ]);
    exit;
}

// ======================================================
// 🔥 INPUT
// ======================================================
$id = $_GET['id'] ?? '';

// ======================================================
// 🔥 VALIDATION
// ======================================================
if($id == '' || !is_numeric($id)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Valid ID required"
    ]);
    exit;
}

// ======================================================
// 🔥 LOGIC
// ======================================================
$res = mysqli_query($conn,"SELECT * FROM supplier WHERE id=$id");
$row = mysqli_fetch_assoc($res);

if(!$row){
    echo json_encode([
        "status"=>"error",
        "message"=>"Supplier not found"
    ]);
    exit;
}

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "data"=>$row
]);
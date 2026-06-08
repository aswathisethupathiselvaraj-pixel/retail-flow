<?php
header("Content-Type: application/json");

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../middleware/auth.php';

$user = authenticate();

// ======================================================
// 🔥 ROLE CHECK
// ======================================================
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
if(!$data) $data = $_POST;

$name = trim($data['name'] ?? '');

// ======================================================
// 🔥 VALIDATION
// ======================================================
if($name === ''){
    echo json_encode([
        "status"=>"error",
        "message"=>"Category name required"
    ]);
    exit;
}

// sanitize
$name_safe = mysqli_real_escape_string($conn, $name);

// ======================================================
// 🔥 CHECK DUPLICATE
// ======================================================
$check = mysqli_query($conn,"
SELECT id FROM category WHERE name='$name_safe'
");

if(mysqli_num_rows($check) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Category already exists"
    ]);
    exit;
}

// ======================================================
// 🔥 INSERT
// ======================================================
$insert = mysqli_query($conn,"
INSERT INTO category (name) VALUES ('$name_safe')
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
    "message"=>"Category added successfully",
    "data"=>[
        "id"=>$id,
        "name"=>$name
    ]
]);
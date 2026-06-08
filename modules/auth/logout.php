<?php
include '../../config/db.php';

// ---------------- GET HEADERS ---------------- //
$headers = getallheaders();

$errors = [];

// ---------------- TOKEN CHECK ---------------- //
if(!isset($headers['Authorization'])){
    $errors[] = "Authorization header missing";
}else{
    $authHeader = $headers['Authorization'];

    // FORMAT CHECK
    if(strpos($authHeader, 'Bearer ') !== 0){
        $errors[] = "Invalid token format";
    }else{
        $token = trim(str_replace('Bearer ', '', $authHeader));

        // LENGTH CHECK
        if(strlen($token) < 20){
            $errors[] = "Invalid token length";
        }

        // ALPHANUMERIC CHECK
        if(!preg_match('/^[a-f0-9]+$/', $token)){
            $errors[] = "Invalid token characters";
        }
    }
}

// ---------------- FINAL ERROR ---------------- //
if(!empty($errors)){
    echo json_encode([
        "status" => "error",
        "errors" => $errors
    ]);
    exit;
}

// ---------------- CHECK USER ---------------- //
$token_safe = mysqli_real_escape_string($conn, $token);

$res = mysqli_query($conn,"
SELECT id FROM users WHERE token='$token_safe'
");

$user = mysqli_fetch_assoc($res);

if(!$user){
    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid or already logged out"
    ]);
    exit;
}

// ---------------- LOGOUT (IMPORTANT) ---------------- //
// Remove token
mysqli_query($conn,"
UPDATE users SET token=NULL WHERE id=".$user['id']
);

// OPTIONAL: LOG LOGOUT TIME (if you add column later)
// mysqli_query($conn,"UPDATE users SET last_logout=NOW() WHERE id=".$user['id']");

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "message"=>"Logged out successfully"
]);
?>
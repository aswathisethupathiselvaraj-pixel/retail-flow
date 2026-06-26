<?php
header("Content-Type: application/json");

require '../../config/constants.php';
require BASE_PATH . '/config/db.php';
require BASE_PATH . '/middleware/auth.php';

// 🔐 AUTH
$user = authenticate();

if (isset($user['id'])) {
    $user_id = (int)$user['id'];
    mysqli_query($conn, "UPDATE users SET token=NULL WHERE id=$user_id");
}

echo json_encode([
    "status" => "success",
    "message" => "Logged out successfully"
]);
?>
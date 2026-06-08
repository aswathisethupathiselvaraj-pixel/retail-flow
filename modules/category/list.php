<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

require '../../config/constants.php';
require BASE_PATH . '/config/db.php';
require BASE_PATH . '/middleware/auth.php';
require BASE_PATH . '/middleware/role.php';

// 🔐 AUTH
$user = authenticate();
requireAdmin();

// ---------------- FETCH ---------------- //
$res = mysqli_query($conn, "
SELECT id, name FROM category ORDER BY id DESC
");

$data = [];

while($row = mysqli_fetch_assoc($res)){
    $data[] = $row;
}

// ---------------- RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "data"=>$data
]);
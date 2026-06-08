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

// ---------------- READ INPUT ---------------- //
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// ---------------- VALIDATE JSON ---------------- //
if(!$data){
    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON input",
        "raw" => $raw
    ]);
    exit;
}

// ---------------- EXTRACT INPUT ---------------- //
$id   = $data['id'] ?? '';
$name = trim($data['name'] ?? '');

// ---------------- ERROR COLLECTION ---------------- //
$errors = [];

// ---------------- ID VALIDATION ---------------- //
if($id === ''){
    $errors[] = "Category ID is required";
} elseif(!is_numeric($id)){
    $errors[] = "Category ID must be numeric";
} elseif((int)$id <= 0){
    $errors[] = "Category ID must be greater than 0";
}

// ---------------- NAME VALIDATION ---------------- //
if($name === ''){
    $errors[] = "Category name is required";
} elseif(strlen($name) < 2){
    $errors[] = "Category name must be at least 2 characters";
} elseif(strlen($name) > 100){
    $errors[] = "Category name must not exceed 100 characters";
}

// Allow only letters, numbers, spaces
if(!preg_match("/^[a-zA-Z0-9 ]+$/", $name)){
    $errors[] = "Category name contains invalid characters";
}

// ---------------- FINAL VALIDATION CHECK ---------------- //
if(!empty($errors)){
    echo json_encode([
        "status" => "error",
        "errors" => $errors
    ]);
    exit;
}

// ---------------- SANITIZE ---------------- //
$id = (int)$id;
$name_safe = mysqli_real_escape_string($conn, $name);

// ---------------- CHECK DB CONNECTION ---------------- //
if(!$conn){
    echo json_encode([
        "status"=>"error",
        "message"=>"Database connection failed"
    ]);
    exit;
}

// ---------------- CHECK CATEGORY EXISTS ---------------- //
$checkCategory = mysqli_query($conn, "
SELECT id, name FROM category WHERE id = $id
");

if(!$checkCategory){
    echo json_encode([
        "status"=>"error",
        "message"=>"DB error while checking category",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

if(mysqli_num_rows($checkCategory) === 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Category not found"
    ]);
    exit;
}

$currentCategory = mysqli_fetch_assoc($checkCategory);

// ---------------- CHECK DUPLICATE NAME ---------------- //
$checkDuplicate = mysqli_query($conn, "
SELECT id FROM category 
WHERE name = '$name_safe' AND id != $id
");

if(!$checkDuplicate){
    echo json_encode([
        "status"=>"error",
        "message"=>"DB error while checking duplicates",
        "error"=>mysqli_error($conn)
    ]);
    exit;
}

if(mysqli_num_rows($checkDuplicate) > 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"Category with this name already exists"
    ]);
    exit;
}

// ---------------- CHECK IF SAME NAME ---------------- //
if(strtolower($currentCategory['name']) === strtolower($name)){
    echo json_encode([
        "status"=>"error",
        "message"=>"No changes detected (same name)"
    ]);
    exit;
}

// ---------------- PERFORM UPDATE ---------------- //
$updateQuery = "
UPDATE category 
SET name = '$name_safe' 
WHERE id = $id
";

$update = mysqli_query($conn, $updateQuery);

if(!$update){
    echo json_encode([
        "status"=>"error",
        "message"=>"Update failed",
        "error"=>mysqli_error($conn),
        "query"=>$updateQuery
    ]);
    exit;
}

// ---------------- CHECK AFFECTED ROWS ---------------- //
if(mysqli_affected_rows($conn) === 0){
    echo json_encode([
        "status"=>"error",
        "message"=>"No rows updated"
    ]);
    exit;
}

// ---------------- SUCCESS RESPONSE ---------------- //
echo json_encode([
    "status"=>"success",
    "message"=>"Category updated successfully",
    "data"=>[
        "id"=>$id,
        "old_name"=>$currentCategory['name'],
        "new_name"=>$name
    ]
]);
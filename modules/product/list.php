<?php
include '../../config/db.php';

$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$status = $_GET['status'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = $_GET['limit'] ?? 10;
$sort = $_GET['sort'] ?? 'DESC';

$errors = [];

// VALIDATION
if(!is_numeric($page) || $page<=0) $errors[]="Invalid page";
if(!is_numeric($limit) || $limit<=0 || $limit>100) $errors[]="Invalid limit";
if(!in_array(strtoupper($sort),['ASC','DESC'])) $errors[]="Invalid sort";

if($category_id!='' && !is_numeric($category_id)){
    $errors[]="Invalid category";
}

if(!empty($errors)){
    echo json_encode(["status"=>"error","errors"=>$errors]);
    exit;
}

$offset = ($page-1)*$limit;
$search_safe = mysqli_real_escape_string($conn,$search);

$where = "1";

if($search!=''){
    $where .= " AND p.name LIKE '%$search_safe%'";
}

if($category_id!=''){
    $where .= " AND p.category_id=$category_id";
}

if($status!=''){
    $where .= " AND s.status='$status'";
}

// COUNT
$count = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total 
FROM product p
LEFT JOIN stock s ON p.id=s.product_id
WHERE $where
"));

// DATA
$res = mysqli_query($conn,"
SELECT p.*, s.quantity, s.barcode, s.status
FROM product p
LEFT JOIN stock s ON p.id=s.product_id
WHERE $where
ORDER BY p.id $sort
LIMIT $limit OFFSET $offset
");

$data = [];
while($row=mysqli_fetch_assoc($res)){
    $data[]=$row;
}

echo json_encode([
    "status"=>"success",
    "data"=>$data,
    "pagination"=>[
        "page"=>$page,
        "limit"=>$limit,
        "total"=>$count['total'],
        "pages"=>ceil($count['total']/$limit)
    ]
]);
?>
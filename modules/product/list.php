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
    if($status === 'available'){
        $where .= " AND (SELECT COUNT(*) FROM stock_items WHERE product_id = p.id AND status = 'available') > 0";
    } else {
        $where .= " AND (SELECT COUNT(*) FROM stock_items WHERE product_id = p.id AND status = 'available') = 0";
    }
}

// COUNT
$count = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT COUNT(*) as total 
FROM product p
WHERE $where
"));

// DATA
$res = mysqli_query($conn,"
SELECT p.*, 
       COALESCE((SELECT COUNT(*) FROM stock_items WHERE product_id = p.id AND status = 'available'), 0) AS quantity,
       (SELECT barcode FROM stock_items WHERE product_id = p.id AND status = 'available' LIMIT 1) AS barcode,
       IF((SELECT COUNT(*) FROM stock_items WHERE product_id = p.id AND status = 'available') > 0, 'available', 'out of stock') AS status
FROM product p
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
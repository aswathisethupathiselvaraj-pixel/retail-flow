<?php
header("Content-Type: application/json");

// ======================================================
// 🔥 DATABASE CONNECTION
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
// 🔥 AUTH FUNCTIONS
// ======================================================
function getAuthHeader(){
    $auth = $_SERVER['HTTP_AUTHORIZATION'] 
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] 
        ?? '';

    if(!$auth && function_exists('getallheaders')){
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? '';
    }

    return $auth;
}

function validateToken($auth){

    if(!$auth){
        return ["error"=>"Token missing"];
    }

    // support Bearer and non-Bearer
    if(strpos($auth,'Bearer ') === 0){
        $token = trim(substr($auth,7));
    }else{
        $token = trim($auth);
    }

    $decoded = base64_decode($token,true);

    if(!$decoded){
        return ["error"=>"Invalid token"];
    }

    $user = json_decode($decoded,true);

    if(!$user){
        return ["error"=>"Invalid token"];
    }

    return ["user"=>$user];
}

// ======================================================
// 🔥 AUTH EXECUTION
// ======================================================
$authHeader = getAuthHeader();
$authResult = validateToken($authHeader);

if(isset($authResult['error'])){
    echo json_encode([
        "status"=>"error",
        "message"=>$authResult['error']
    ]);
    exit;
}

$user = $authResult['user'];

// OPTIONAL ROLE CHECK
if(($user['role'] ?? '') !== 'admin'){
    echo json_encode([
        "status"=>"error",
        "message"=>"Admin access only"
    ]);
    exit;
}

// ======================================================
// 🔥 FILTERS + PAGINATION
// ======================================================
$search = $_GET['search'] ?? '';
$page   = $_GET['page'] ?? 1;
$limit  = $_GET['limit'] ?? 10;

$page  = is_numeric($page) ? (int)$page : 1;
$limit = is_numeric($limit) ? (int)$limit : 10;

$offset = ($page - 1) * $limit;

// ======================================================
// 🔥 BUILD QUERY
// ======================================================
$where = "WHERE 1=1";

if($search !== ''){
    $search = mysqli_real_escape_string($conn,$search);
    $where .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}

// ======================================================
// 🔥 TOTAL COUNT
// ======================================================
$countQuery = "SELECT COUNT(*) as total FROM supplier $where";
$countRes = mysqli_query($conn,$countQuery);
$countRow = mysqli_fetch_assoc($countRes);

$total = $countRow['total'] ?? 0;

// ======================================================
// 🔥 FETCH DATA
// ======================================================
$query = "
SELECT id, name, email, phone
FROM supplier
$where
ORDER BY id DESC
LIMIT $limit OFFSET $offset
";

$result = mysqli_query($conn,$query);

$data = [];

while($row = mysqli_fetch_assoc($result)){
    $data[] = [
        "id"=>$row['id'],
        "name"=>$row['name'],
        "email"=>$row['email'],
        "phone"=>$row['phone']
    ];
}

// ======================================================
// 🔥 PAGINATION META
// ======================================================
$total_pages = ceil($total / $limit);

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"Supplier list fetched",
    "data"=>$data,
    "meta"=>[
        "total"=>$total,
        "page"=>$page,
        "limit"=>$limit,
        "total_pages"=>$total_pages
    ]
]);
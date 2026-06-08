<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

if(!$conn){
    echo json_encode([
        "status"=>"error",
        "message"=>"Database connection failed"
    ]);
    exit;
}

date_default_timezone_set("Asia/Kolkata");
?>
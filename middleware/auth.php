<?php

function authenticate(){

    // ======================================================
    // 🔥 GET AUTH HEADER (ALL METHODS)
    // ======================================================
    $auth = '';

    if(isset($_SERVER['HTTP_AUTHORIZATION'])){
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
    }
    elseif(isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])){
        $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    elseif(function_exists('getallheaders')){
        $headers = getallheaders();
        if(isset($headers['Authorization'])){
            $auth = $headers['Authorization'];
        }
    }

    // DEBUG (REMOVE AFTER TEST)
    // echo $auth; exit;

    if(!$auth){
        echo json_encode([
            "status"=>"error",
            "message"=>"Authorization header not received"
        ]);
        exit;
    }

    // ======================================================
    // 🔥 EXTRACT TOKEN
    // ======================================================
    if(strpos($auth, 'Bearer ') === 0){
        $token = trim(substr($auth, 7));
    } else {
        $token = trim($auth);
    }

    // ======================================================
    // 🔥 DECODE TOKEN
    // ======================================================
    $decoded = base64_decode($token, true);

    if(!$decoded){
        echo json_encode([
            "status"=>"error",
            "message"=>"Token decode failed"
        ]);
        exit;
    }

    $data = json_decode($decoded, true);

    if(!$data){
        echo json_encode([
            "status"=>"error",
            "message"=>"Invalid token structure"
        ]);
        exit;
    }

    // OPTIONAL EXP CHECK
    if(isset($data['exp']) && $data['exp'] < time()){
        echo json_encode([
            "status"=>"error",
            "message"=>"Token expired"
        ]);
        exit;
    }

    return $data;
}
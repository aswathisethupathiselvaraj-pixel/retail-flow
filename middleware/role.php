<?php

function requireAdmin(){
    global $user;

    if(!$user){
        echo json_encode([
            "status"=>"error",
            "message"=>"Unauthorized"
        ]);
        exit;
    }

    if($user['role'] !== 'admin'){
        echo json_encode([
            "status"=>"error",
            "message"=>"Access denied"
        ]);
        exit;
    }
}

function requireUser(){
    global $user;

    if(!$user){
        echo json_encode([
            "status"=>"error",
            "message"=>"Unauthorized"
        ]);
        exit;
    }

    // user + admin allowed
}
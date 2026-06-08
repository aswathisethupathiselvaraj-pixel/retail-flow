<?php

// ======================================================
// 🔥 CONFIG
// ======================================================
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USER', 'aswathi8683@mountzion.ac.in');
define('MAIL_PASS', 'qqoylnmhnpieolhb'); // ⚠️ change after testing
define('MAIL_PORT', 587);
define('MAIL_SECURE', 'tls');

// ======================================================
// 🔥 UI (GET REQUEST)
// ======================================================
if($_SERVER['REQUEST_METHOD'] === 'GET'){
?>
<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<style>
body {
    background: linear-gradient(135deg,#0f172a,#1e293b);
    color:white;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    font-family:Arial;
}
.container {
    background:rgba(255,255,255,0.05);
    padding:30px;
    border-radius:15px;
    width:350px;
    text-align:center;
}
input {
    width:100%;
    padding:10px;
    margin:10px 0;
    border-radius:8px;
    border:none;
}
button {
    width:100%;
    padding:12px;
    background:#38bdf8;
    border:none;
    border-radius:10px;
    cursor:pointer;
}
.otp {
    font-size:40px;
    letter-spacing:10px;
    margin-top:20px;
    color:#22c55e;
    animation:pop 0.5s ease;
}
@keyframes pop {
    0%{transform:scale(0);}
    100%{transform:scale(1);}
}
</style>
</head>

<body>

<div class="container">
    <h2>Register</h2>

    <input id="name" placeholder="Name">
    <input id="email" placeholder="Email">
    <input id="password" type="password" placeholder="Password">

    <button onclick="register()">Get OTP</button>

    <div id="otpBox" class="otp"></div>
</div>

<script>
function register(){
    fetch("", {
        method:"POST",
        headers:{"Content-Type":"application/json"},
        body:JSON.stringify({
            name:document.getElementById("name").value,
            email:document.getElementById("email").value,
            password:document.getElementById("password").value
        })
    })
    .then(res=>res.json())
    .then(data=>{
        if(data.status==="success"){
            document.getElementById("otpBox").innerText = data.data.otp;
        }else{
            alert(data.errors ? data.errors.join(", ") : data.message);
        }
    });
}
</script>

</body>
</html>
<?php
exit;
}

// ======================================================
// 🔥 API (POST REQUEST)
// ======================================================

header("Content-Type: application/json");

$conn = mysqli_connect("localhost","root","","retailflow_engine");

$data = json_decode(file_get_contents("php://input"), true);

// ======================================================
// 🔥 VALIDATION
// ======================================================
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');

$errors = [];

if($name === ''){
    $errors[] = "Name is required";
}elseif(strlen($name) < 3){
    $errors[] = "Name must be at least 3 characters";
}

if($email === ''){
    $errors[] = "Email is required";
}elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    $errors[] = "Invalid email format";
}else{
    $check = mysqli_query($conn,"SELECT id FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        $errors[] = "Email already registered";
    }
}

if($password === ''){
    $errors[] = "Password is required";
}elseif(strlen($password) < 6){
    $errors[] = "Password must be at least 6 characters";
}

if(!empty($errors)){
    echo json_encode([
        "status"=>"error",
        "message"=>"Validation failed",
        "errors"=>$errors
    ]);
    exit;
}

// ======================================================
// 🔥 LOGIC
// ======================================================
$password_hash = password_hash($password,PASSWORD_DEFAULT);

$otp = rand(100000,999999);
$otp_hash = password_hash($otp,PASSWORD_DEFAULT);

mysqli_query($conn,"DELETE FROM temp_users WHERE email='$email'");

mysqli_query($conn,"
INSERT INTO temp_users (name,email,password,otp)
VALUES ('$name','$email','$password_hash','$otp_hash')
");

// ======================================================
// 🔥 MAIL (PHPMailer)
// ======================================================
use PHPMailer\PHPMailer\PHPMailer;
require '../../vendor/autoload.php';

$mail = new PHPMailer(true);

try{
    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USER;
    $mail->Password = MAIL_PASS;
    $mail->SMTPSecure = MAIL_SECURE;
    $mail->Port = MAIL_PORT;

    $mail->setFrom(MAIL_USER,'RetailFlow');
    $mail->addAddress($email,$name);

    $mail->isHTML(true);
    $mail->Subject = "Your OTP Code";

    // 🔥 STYLED EMAIL TEMPLATE
    $mail->Body = "
    <div style='background:#f4f4f4;padding:30px;font-family:Arial'>
        <div style='max-width:500px;margin:auto;background:white;padding:25px;border-radius:10px;text-align:center;box-shadow:0 5px 15px rgba(0,0,0,0.1)'>

            <h2 style='color:#4a90e2;'>Email OTP</h2>
            <hr>

            <p style='text-align:left;'>Dear <b>$name</b>,</p>

            <p style='text-align:left;'>Your One-Time Password (OTP) is:</p>

            <h1 style='color:#22c55e;font-size:36px;letter-spacing:6px;margin:20px 0;'>$otp</h1>

            <p style='text-align:left;font-size:14px;color:#555;'>
            Please use this OTP to complete your login process. Do not share this code with anyone.
            </p>

            <p style='text-align:left;'>Thank you for using our service.</p>

            <hr>

            <p style='font-size:12px;color:#999;'>© ".date('Y')." RetailFlow</p>

        </div>
    </div>
    ";

    $mail->send();

}catch(Exception $e){
    echo json_encode([
        "status"=>"error",
        "message"=>"Mail sending failed"
    ]);
    exit;
}

// ======================================================
// 🔥 RESPONSE
// ======================================================
echo json_encode([
    "status"=>"success",
    "message"=>"OTP sent successfully",
    "data"=>[
        "name"=>$name,
        "email"=>$email,
        "otp"=>$otp
    ]
]);
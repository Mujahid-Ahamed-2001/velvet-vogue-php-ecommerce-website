<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

$action = $_GET["action"] ?? "";

if ($action === "register") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $pass = $_POST["password"] ?? "";

    if ($name==="" || $email==="" || strlen($pass)<6) {
        echo json_encode(["ok"=>false, "message"=>"Fill all fields (password min 6 chars)."]);
        exit;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users(full_name,email,password_hash,role) VALUES (?,?,?,'customer')");
    $stmt->bind_param("sss",$name,$email,$hash);
    $stmt->execute();

    echo json_encode(["ok"=>true, "message"=>"Registered успешно. Please login."]);
    exit;
}

if ($action === "login") {
    $email = trim($_POST["email"] ?? "");
    $pass = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id,full_name,email,password_hash,role FROM users WHERE email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();

    if (!$u || !password_verify($pass, $u["password_hash"])) {
        echo json_encode(["ok"=>false, "message"=>"Invalid email or password"]);
        exit;
    }

    $_SESSION["user"] = [
        "id"=>$u["id"],
        "name"=>$u["full_name"],
        "email"=>$u["email"],
        "role"=>$u["role"]
    ];

    echo json_encode(["ok"=>true, "user"=>$_SESSION["user"]]);
    exit;
}

if ($action === "logout") {
    unset($_SESSION["user"]);
    echo json_encode(["ok"=>true]);
    exit;
}

echo json_encode(["ok"=>false,"message"=>"Invalid action"]);

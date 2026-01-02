<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

$action = $_GET["action"] ?? "";

function out($arr){ echo json_encode($arr); exit; }

if ($action === "register") {
    $name  = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $pass  = $_POST["password"] ?? "";

    if ($name === "" || $email === "" || strlen($pass) < 6) {
        out(["ok"=>false, "message"=>"Fill all required fields (password min 6 chars)."]);
    }

    // Basic email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        out(["ok"=>false, "message"=>"Invalid email address."]);
    }

    // Check duplicate email
    $chk = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $chk->bind_param("s", $email);
    $chk->execute();
    if ($chk->get_result()->fetch_assoc()) {
        out(["ok"=>false, "message"=>"This email is already registered."]);
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(full_name,email,phone,password_hash,role) VALUES (?,?,?,?, 'customer')");
    $stmt->bind_param("ssss", $name, $email, $phone, $hash);
    $stmt->execute();

    out(["ok"=>true, "message"=>"Registered successfully. Please login."]);
}

if ($action === "login") {
    $email = trim($_POST["email"] ?? "");
    $pass  = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();

    if (!$u || !password_verify($pass, $u["password_hash"])) {
        out(["ok"=>false, "message"=>"Invalid email or password."]);
    }

    $_SESSION["user"] = [
        "id"    => (int)$u["id"],
        "name"  => $u["full_name"],
        "email" => $u["email"],
        "role"  => $u["role"]
    ];

    // Optional: redirect back to page user tried to access
    $redirect = $_SESSION["redirect_after_login"] ?? "profile.php";
    unset($_SESSION["redirect_after_login"]);

    out(["ok"=>true, "user"=>$_SESSION["user"], "redirect"=>$redirect]);
}

if ($action === "logout") {
    unset($_SESSION["user"]);
    out(["ok"=>true]);
}

out(["ok"=>false, "message"=>"Invalid action"]);

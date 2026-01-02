<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

$action = $_GET["action"] ?? "";

function out($arr){ echo json_encode($arr); exit; }

if ($action !== "checkout") {
    out(["ok"=>false, "message"=>"Invalid action"]);
}

$user = $_SESSION["user"] ?? null;
if (!$user) {
    out(["ok"=>false, "message"=>"Login required to place an order."]);
}

$shipping = trim($_POST["shipping_address"] ?? "");
$payment  = trim($_POST["payment_method"] ?? "card_mock");

if ($shipping === "") {
    out(["ok"=>false, "message"=>"Shipping address is required."]);
}

if (!in_array($payment, ["cod","card_mock"], true)) {
    out(["ok"=>false, "message"=>"Invalid payment method"]);
}

// Get cart id (user or guest)
function getCartId(mysqli $conn){
    $userId = $_SESSION["user"]["id"] ?? null;
    $sessionId = session_id();

    if ($userId) {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE user_id=? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row["id"];

        $ins = $conn->prepare("INSERT INTO carts(user_id) VALUES(?)");
        $ins->bind_param("i", $userId);
        $ins->execute();
        return (int)$conn->insert_id;
    } else {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE session_id=? LIMIT 1");
        $stmt->bind_param("s", $sessionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row["id"];

        $ins = $conn->prepare("INSERT INTO carts(session_id) VALUES(?)");
        $ins->bind_param("s", $sessionId);
        $ins->execute();
        return (int)$conn->insert_id;
    }
}

$cartId = getCartId($conn);

// Read cart items
$stmt = $conn->prepare("
    SELECT ci.product_id, ci.variant_id, ci.qty, ci.unit_price
    FROM cart_items ci
    WHERE ci.cart_id=?
");
$stmt->bind_param("i", $cartId);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (count($items) === 0) {
    out(["ok"=>false, "message"=>"Cart is empty."]);
}

// Calculate total
$total = 0.0;
foreach ($items as $it) {
    $total += ((float)$it["unit_price"] * (int)$it["qty"]);
}

// Create order number
$orderNo = "VV" . date("ymd") . rand(1000, 9999);

$conn->begin_transaction();
try {
    // Insert order
    $uid = (int)$user["id"];
    $status = ($payment === "card_mock") ? "paid" : "pending";

    $ins = $conn->prepare("
        INSERT INTO orders(user_id, order_no, total, status, payment_method, shipping_address)
        VALUES(?,?,?,?,?,?)
    ");
    $ins->bind_param("isdsss", $uid, $orderNo, $total, $status, $payment, $shipping);
    $ins->execute();
    $orderId = (int)$conn->insert_id;

    // Insert order items
    $insItem = $conn->prepare("
        INSERT INTO order_items(order_id, product_id, variant_id, qty, unit_price, line_total)
        VALUES(?,?,?,?,?,?)
    ");

    foreach ($items as $it) {
        $pid  = (int)$it["product_id"];
        $vid  = (int)$it["variant_id"];
        $qty  = (int)$it["qty"];
        $unit = (float)$it["unit_price"];
        $line = $unit * $qty;

        $insItem->bind_param("iiiidd", $orderId, $pid, $vid, $qty, $unit, $line);
        $insItem->execute();
    }

    // Clear cart
    $clr = $conn->prepare("DELETE FROM cart_items WHERE cart_id=?");
    $clr->bind_param("i", $cartId);
    $clr->execute();

    $conn->commit();
    out(["ok"=>true, "order_no"=>$orderNo]);

} catch (Exception $e) {
    $conn->rollback();
    out(["ok"=>false, "message"=>"Checkout failed: " . $e->getMessage()]);
}

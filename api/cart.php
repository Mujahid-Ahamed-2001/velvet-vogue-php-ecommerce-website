<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

function getCartId($conn) {
    $userId = $_SESSION["user"]["id"] ?? null;
    $sessionId = session_id();

    if ($userId) {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE user_id=? LIMIT 1");
        $stmt->bind_param("i",$userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row["id"];

        $ins = $conn->prepare("INSERT INTO carts(user_id) VALUES(?)");
        $ins->bind_param("i",$userId);
        $ins->execute();
        return (int)$conn->insert_id;
    } else {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE session_id=? LIMIT 1");
        $stmt->bind_param("s",$sessionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row["id"];

        $ins = $conn->prepare("INSERT INTO carts(session_id) VALUES(?)");
        $ins->bind_param("s",$sessionId);
        $ins->execute();
        return (int)$conn->insert_id;
    }
}

$action = $_GET["action"] ?? "view";
$cartId = getCartId($conn);

if ($action === "add") {
    $productId = (int)($_POST["product_id"] ?? 0);
    $variantId = (int)($_POST["variant_id"] ?? 0);
    $qty = max(1, (int)($_POST["qty"] ?? 1));

    $p = $conn->prepare("SELECT price FROM products WHERE id=? AND status='active'");
    $p->bind_param("i",$productId);
    $p->execute();
    $prod = $p->get_result()->fetch_assoc();
    if (!$prod) { echo json_encode(["ok"=>false,"message"=>"Product not found"]); exit; }

    $unit = (float)$prod["price"];

    // merge if same product+variant exists
    $chk = $conn->prepare("SELECT id, qty FROM cart_items WHERE cart_id=? AND product_id=? AND variant_id=?");
    $chk->bind_param("iii",$cartId,$productId,$variantId);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing) {
        $newQty = (int)$existing["qty"] + $qty;
        $up = $conn->prepare("UPDATE cart_items SET qty=? WHERE id=?");
        $up->bind_param("ii",$newQty,$existing["id"]);
        $up->execute();
    } else {
        $ins = $conn->prepare("INSERT INTO cart_items(cart_id,product_id,variant_id,qty,unit_price) VALUES(?,?,?,?,?)");
        $ins->bind_param("iiiid",$cartId,$productId,$variantId,$qty,$unit);
        $ins->execute();
    }

    echo json_encode(["ok"=>true]);
    exit;
}

if ($action === "update") {
    $itemId = (int)($_POST["item_id"] ?? 0);
    $qty = max(1,(int)($_POST["qty"] ?? 1));
    $up = $conn->prepare("UPDATE cart_items SET qty=? WHERE id=? AND cart_id=?");
    $up->bind_param("iii",$qty,$itemId,$cartId);
    $up->execute();
    echo json_encode(["ok"=>true]);
    exit;
}

if ($action === "remove") {
    $itemId = (int)($_POST["item_id"] ?? 0);
    $del = $conn->prepare("DELETE FROM cart_items WHERE id=? AND cart_id=?");
    $del->bind_param("ii",$itemId,$cartId);
    $del->execute();
    echo json_encode(["ok"=>true]);
    exit;
}

if ($action === "view") {
    $stmt = $conn->prepare("
        SELECT ci.id AS item_id, ci.qty, ci.unit_price,
               p.title, p.main_image,
               v.size, v.color
        FROM cart_items ci
        JOIN products p ON p.id=ci.product_id
        LEFT JOIN product_variants v ON v.id=ci.variant_id
        WHERE ci.cart_id=?
        ORDER BY ci.id DESC
    ");
    $stmt->bind_param("i",$cartId);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $total = 0.0;
    foreach ($items as $it) $total += ((float)$it["unit_price"] * (int)$it["qty"]);

    echo json_encode(["ok"=>true, "items"=>$items, "total"=>round($total,2)]);
    exit;
}

echo json_encode(["ok"=>false,"message"=>"Invalid action"]);

<?php
/**
 * Common helper functions for Velvet Vogue
 * Include AFTER config/db.php (session already started)
 */

/* =========================
   SECURITY & SANITIZATION
========================= */

/**
 * Escape output for HTML
 */
function h($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user is logged in
 */
function isLoggedIn(){
    return isset($_SESSION['user']);
}

/**
 * Get logged-in user (or null)
 */
function currentUser(){
    return $_SESSION['user'] ?? null;
}

/**
 * Check if current user is admin
 */
function isAdmin(){
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Redirect helper
 */
function redirect($path){
    header("Location: $path");
    exit;
}

/* =========================
   DATE / FORMAT HELPERS
========================= */

/**
 * Format currency (LKR)
 */
function money($amount){
    return 'LKR ' . number_format((float)$amount, 2);
}

/**
 * Format date for display
 */
function prettyDate($date){
    return date('d M Y, H:i', strtotime($date));
}

/* =========================
   CART HELPERS
========================= */

/**
 * Get or create cart ID for user or guest
 */
function getCartId(mysqli $conn){
    $userId = $_SESSION['user']['id'] ?? null;
    $sessionId = session_id();

    if ($userId) {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE user_id=? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row['id'];

        $stmt = $conn->prepare("INSERT INTO carts(user_id) VALUES(?)");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return (int)$conn->insert_id;
    } else {
        $stmt = $conn->prepare("SELECT id FROM carts WHERE session_id=? LIMIT 1");
        $stmt->bind_param("s", $sessionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return (int)$row['id'];

        $stmt = $conn->prepare("INSERT INTO carts(session_id) VALUES(?)");
        $stmt->bind_param("s", $sessionId);
        $stmt->execute();
        return (int)$conn->insert_id;
    }
}

/**
 * Get cart items + total
 */
function getCartSummary(mysqli $conn){
    $cartId = getCartId($conn);

    $stmt = $conn->prepare("
        SELECT ci.id AS item_id, ci.qty, ci.unit_price,
               p.title, p.main_image,
               v.size, v.color
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        LEFT JOIN product_variants v ON v.id = ci.variant_id
        WHERE ci.cart_id=?
    ");
    $stmt->bind_param("i", $cartId);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $total = 0;
    foreach ($items as $it) {
        $total += ((float)$it['unit_price'] * (int)$it['qty']);
    }

    return [
        'cart_id' => $cartId,
        'items'   => $items,
        'total'   => round($total, 2)
    ];
}

/* =========================
   PRODUCT HELPERS
========================= */

/**
 * Get product by ID (safe)
 */
function getProductById(mysqli $conn, int $id){
    $stmt = $conn->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id=p.category_id
        WHERE p.id=? AND p.status='active'
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get product variants
 */
function getProductVariants(mysqli $conn, int $productId){
    $stmt = $conn->prepare("
        SELECT id, size, color, stock
        FROM product_variants
        WHERE product_id=?
    ");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* =========================
   ORDER HELPERS
========================= */

/**
 * Generate order number
 */
function generateOrderNo(){
    return 'VV' . date('ymd') . rand(1000, 9999);
}

/**
 * Get orders for current user
 */
function getUserOrders(mysqli $conn, int $userId){
    $stmt = $conn->prepare("
        SELECT *
        FROM orders
        WHERE user_id=?
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* =========================
   ACCESS GUARDS (OPTIONAL)
========================= */

/**
 * Require login
 */
function requireLogin(){
    if (!isLoggedIn()) {
        redirect('auth.php');
    }
}

/**
 * Require admin role
 */
function requireAdmin(){
    if (!isAdmin()) {
        redirect('index.php');
    }
}

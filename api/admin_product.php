<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

// Admin only
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    echo json_encode(["ok" => false, "message" => "Admin access required."]);
    exit;
}

$action = $_GET["action"] ?? "list";

function s($v) { return trim((string)$v); }
function out($arr){ echo json_encode($arr); exit; }

/**
 * GET: action=list
 */
if ($action === "list") {
    try {
        $stmt = $conn->prepare("
            SELECT p.id, p.title, p.price, p.gender, p.clothing_type, p.status,
                   p.is_new_arrival, p.promo_label, p.created_at,
                   c.name AS category_name
            FROM products p
            JOIN categories c ON c.id = p.category_id
            ORDER BY p.created_at DESC
            LIMIT 500
        ");
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        out(["ok" => true, "data" => $rows]);
    } catch (Exception $e) {
        out(["ok" => false, "message" => "List failed: " . $e->getMessage()]);
    }
}

/**
 * POST: action=add
 * Required: category_id, title, clothing_type, price
 * Optional: gender, description, is_new_arrival, promo_label, main_image
 * Optional JSON:
 *  - variants_json: [{size,color,stock}]
 *  - images_json: ["path1","path2"]
 */
if ($action === "add") {
    $category_id   = (int)($_POST["category_id"] ?? 0);
    $title         = s($_POST["title"] ?? "");
    $gender        = s($_POST["gender"] ?? "unisex");
    $clothing_type = s($_POST["clothing_type"] ?? "");
    $description   = s($_POST["description"] ?? "");
    $price         = (float)($_POST["price"] ?? 0);
    $is_new        = (int)($_POST["is_new_arrival"] ?? 0);
    $promo_label   = s($_POST["promo_label"] ?? "");
    $main_image    = s($_POST["main_image"] ?? "");

    $variants_json = s($_POST["variants_json"] ?? "[]");
    $images_json   = s($_POST["images_json"] ?? "[]");

    if ($category_id <= 0 || $title === "" || $clothing_type === "" || $price <= 0) {
        out(["ok" => false, "message" => "Missing required fields (category, title, type, price)."]);
    }

    if (!in_array($gender, ["men", "women", "unisex"], true)) {
        $gender = "unisex";
    }

    $variants = json_decode($variants_json, true);
    if (!is_array($variants)) $variants = [];

    $images = json_decode($images_json, true);
    if (!is_array($images)) $images = [];

    $conn->begin_transaction();
    try {
        // Insert product
        $stmt = $conn->prepare("
            INSERT INTO products
              (category_id, title, gender, clothing_type, description, price, is_new_arrival, promo_label, main_image, status)
            VALUES
              (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        // i s s s s d i s s => "issssdis s" but without spaces => "issssdiss"
        $stmt->bind_param(
            "issssdiss",
            $category_id,
            $title,
            $gender,
            $clothing_type,
            $description,
            $price,
            $is_new,
            $promo_label,
            $main_image
        );
        $stmt->execute();
        $product_id = (int)$conn->insert_id;

        // Insert variants (optional)
        if (count($variants) > 0) {
            $vstmt = $conn->prepare("
                INSERT INTO product_variants (product_id, size, color, stock)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($variants as $v) {
                $size  = s($v["size"] ?? "");
                $color = s($v["color"] ?? "");
                $stock = (int)($v["stock"] ?? 0);

                if ($size === "" || $color === "") continue;

                $vstmt->bind_param("issi", $product_id, $size, $color, $stock);
                $vstmt->execute();
            }
        }

        // Insert extra images (optional)
        if (count($images) > 0) {
            $istmt = $conn->prepare("
                INSERT INTO product_images (product_id, image_path)
                VALUES (?, ?)
            ");
            foreach ($images as $imgPath) {
                $imgPath = s($imgPath);
                if ($imgPath === "") continue;

                $istmt->bind_param("is", $product_id, $imgPath);
                $istmt->execute();
            }
        }

        $conn->commit();
        out(["ok" => true, "product_id" => $product_id]);

    } catch (Exception $e) {
        $conn->rollback();
        out(["ok" => false, "message" => "Add failed: " . $e->getMessage()]);
    }
}

/**
 * POST: action=toggle_status, product_id
 */
if ($action === "toggle_status") {
    $product_id = (int)($_POST["product_id"] ?? 0);
    if ($product_id <= 0) out(["ok" => false, "message" => "Invalid product_id"]);

    try {
        $stmt = $conn->prepare("SELECT status FROM products WHERE id=? LIMIT 1");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) out(["ok" => false, "message" => "Product not found"]);

        $newStatus = ($row["status"] === "active") ? "inactive" : "active";

        $up = $conn->prepare("UPDATE products SET status=? WHERE id=?");
        $up->bind_param("si", $newStatus, $product_id);
        $up->execute();

        out(["ok" => true, "status" => $newStatus]);

    } catch (Exception $e) {
        out(["ok" => false, "message" => "Toggle failed: " . $e->getMessage()]);
    }
}

out(["ok" => false, "message" => "Invalid action"]);

<?php
require_once __DIR__ . "/../config/db.php";
header("Content-Type: application/json");

$action = $_GET["action"] ?? "list";

if ($action === "list") {
    $where = ["p.status='active'"];
    $params = [];
    $types = "";

    $gender = $_GET["gender"] ?? "";
    if ($gender !== "") { $where[] = "p.gender=?"; $params[] = $gender; $types.="s"; }

    $type = $_GET["type"] ?? "";
    if ($type !== "") { $where[] = "p.clothing_type=?"; $params[] = $type; $types.="s"; }

    $category = $_GET["category_id"] ?? "";
    if ($category !== "") { $where[] = "p.category_id=?"; $params[] = (int)$category; $types.="i"; }

    $min = $_GET["min_price"] ?? "";
    if ($min !== "") { $where[] = "p.price>=?"; $params[] = (float)$min; $types.="d"; }

    $max = $_GET["max_price"] ?? "";
    if ($max !== "") { $where[] = "p.price<=?"; $params[] = (float)$max; $types.="d"; }

    // Optional size/color filter through variants
    $size = $_GET["size"] ?? "";
    $color = $_GET["color"] ?? "";

    $joinVariant = ($size !== "" || $color !== "");
    $sql = "SELECT DISTINCT p.id, p.title, p.price, p.main_image, p.promo_label, p.is_new_arrival
            FROM products p ";
    if ($joinVariant) $sql .= " JOIN product_variants v ON v.product_id=p.id ";
    $sql .= " WHERE " . implode(" AND ", $where);

    if ($size !== "") { $sql .= " AND v.size=?"; $params[]=$size; $types.="s"; }
    if ($color !== "") { $sql .= " AND v.color=?"; $params[]=$color; $types.="s"; }

    $sql .= " ORDER BY p.created_at DESC LIMIT 60";

    $stmt = $conn->prepare($sql);
    if ($types !== "") $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode(["ok"=>true, "data"=>$rows]);
    exit;
}

else if ($action === "detail") {
    $id = (int)($_GET["id"] ?? 0);

    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name
                            FROM products p
                            JOIN categories c ON c.id=p.category_id
                            WHERE p.id=? AND p.status='active'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if (!$product) {
        echo json_encode(["ok"=>false, "message"=>"Product not found"]);
        exit;
    }

    $imgs = $conn->prepare("SELECT image_path FROM product_images WHERE product_id=?");
    $imgs->bind_param("i",$id);
    $imgs->execute();
    $images = $imgs->get_result()->fetch_all(MYSQLI_ASSOC);

    $vars = $conn->prepare("SELECT id,size,color,stock FROM product_variants WHERE product_id=?");
    $vars->bind_param("i",$id);
    $vars->execute();
    $variants = $vars->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode(["ok"=>true, "product"=>$product, "images"=>$images, "variants"=>$variants]);
    exit;
}

echo json_encode(["ok"=>false, "message"=>"Invalid action"]);

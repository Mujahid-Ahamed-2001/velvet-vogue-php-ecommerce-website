<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/auth_guard.php";
// require_once __DIR__ . "/includes/functions.php";



$user = $_SESSION["user"] ?? null;
if (!$user) {
  header("Location: auth.php");
  exit;
}

$uid = (int)$user["id"];

// Fetch orders
$stmt = $conn->prepare("SELECT id, order_no, total, status, payment_method, shipping_address, created_at
                        FROM orders
                        WHERE user_id=?
                        ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch all order items for these orders (single query)
$orderItemsByOrder = [];
if (count($orders) > 0) {
  $orderIds = array_map(fn($o) => (int)$o["id"], $orders);
  $in = implode(",", $orderIds);

  $sql = "
    SELECT oi.order_id, oi.qty, oi.unit_price, oi.line_total,
           p.title, p.main_image,
           v.size, v.color
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    LEFT JOIN product_variants v ON v.id = oi.variant_id
    WHERE oi.order_id IN ($in)
    ORDER BY oi.order_id DESC, oi.id ASC
  ";
  $res = $conn->query($sql);
  while ($row = $res->fetch_assoc()) {
    $orderItemsByOrder[(int)$row["order_id"]][] = $row;
  }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Profile | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .wrap{max-width:1100px;margin:18px auto;padding:0 14px}
    .grid{display:grid;grid-template-columns:340px 1fr;gap:16px}
    .kv{display:flex;justify-content:space-between;gap:10px;margin:8px 0}
    .kv span{opacity:.75}
    .orders .order{padding:12px 0;border-bottom:1px solid #eee}
    .order-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap}
    .tag{display:inline-block;padding:6px 10px;border-radius:999px;border:1px solid #ddd;background:#fff;font-size:12px}
    .tag.paid{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08)}
    .tag.pending{border-color:rgba(245,158,11,.35);background:rgba(245,158,11,.08)}
    .tag.cancelled{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)}
    .tag.shipped{border-color:rgba(59,130,246,.35);background:rgba(59,130,246,.08)}
    .items{display:none;margin-top:10px}
    .item-row{display:grid;grid-template-columns:70px 1fr 90px 110px;gap:12px;align-items:center;padding:10px 0;border-top:1px dashed #eee}
    .item-row img{width:70px;height:70px;object-fit:cover;border-radius:12px;border:1px solid #eee}
    .btn.outline{background:transparent;color:#111;border:1px solid #ddd}
    .muted{opacity:.75}
    @media (max-width:900px){ .grid{grid-template-columns:1fr} }
  </style>
</head>

<body>
<?php 
include "./includes/header.php";
?>

<main class="wrap">
  <div class="section-title" style="margin-top:0">
    <h2>Your Profile</h2>
    <span class="muted">Account & order history</span>
  </div>

  <section class="grid">
    <!-- LEFT: ACCOUNT CARD -->
    <aside class="card">
      <h3 style="margin-top:0">Account Details</h3>

      <div class="kv"><span>Name</span><strong><?php echo h($user["name"]); ?></strong></div>
      <div class="kv"><span>Email</span><strong><?php echo h($user["email"]); ?></strong></div>
      <div class="kv"><span>Role</span><strong><?php echo h($user["role"]); ?></strong></div>

      <hr style="border:none;border-top:1px solid #eee;margin:12px 0">

      <a class="btn" href="shop.php" style="width:100%">Continue Shopping</a>

      <?php if (($user["role"] ?? "") === "admin"): ?>
        <div style="margin-top:10px">
          <a class="btn outline" href="admin/dashboard.php" style="width:100%">Admin Dashboard</a>
        </div>
      <?php endif; ?>

      <div class="muted" style="margin-top:12px">
      </div>
    </aside>

    <!-- RIGHT: ORDERS -->
    <section class="card orders">
      <h3 style="margin-top:0">Order History</h3>

      <?php if (count($orders) === 0): ?>
        <div class="muted">No orders yet. <a href="shop.php">Start shopping →</a></div>
      <?php else: ?>
        <?php foreach ($orders as $o): 
          $status = strtolower($o["status"]);
          $tagClass = in_array($status, ["paid","pending","cancelled","shipped"], true) ? $status : "";
          $orderId = (int)$o["id"];
          $items = $orderItemsByOrder[$orderId] ?? [];
        ?>
          <div class="order">
            <div class="order-head">
              <div>
                <div><strong>Order #<?php echo h($o["order_no"]); ?></strong></div>
                <div class="muted" style="margin-top:4px">
                  Date: <?php echo h($o["created_at"]); ?> · Payment: <?php echo h($o["payment_method"]); ?>
                </div>
                <div class="muted" style="margin-top:4px">
                  Ship to: <?php echo h($o["shipping_address"]); ?>
                </div>
              </div>

              <div style="text-align:right;min-width:240px">
                <div><strong>LKR <?php echo number_format((float)$o["total"], 2); ?></strong></div>
                <div style="margin-top:6px">
                  <span class="tag <?php echo h($tagClass); ?>"><?php echo h(strtoupper($o["status"])); ?></span>
                </div>
                <div style="margin-top:10px">
                  <button class="btn outline btnToggle" data-order="<?php echo $orderId; ?>">
                    View Items (<?php echo count($items); ?>)
                  </button>
                </div>
              </div>
            </div>

            <div class="items" id="items-<?php echo $orderId; ?>">
              <?php if (count($items) === 0): ?>
                <div class="muted">No items found for this order.</div>
              <?php else: ?>
                <?php foreach ($items as $it): 
                  $img = $it["main_image"] ?: "assets/images/placeholder.jpg";
                  $variantTxt = ($it["size"] || $it["color"]) ? ("Variant: " . trim(($it["size"] ?? "") . " " . ($it["color"] ?? ""))) : "Variant: N/A";
                ?>
                  <div class="item-row">
                    <img src="<?php echo h($img); ?>" alt="<?php echo h($it["title"]); ?>">
                    <div>
                      <strong><?php echo h($it["title"]); ?></strong>
                      <div class="muted"><?php echo h($variantTxt); ?></div>
                      <div class="muted">Unit: LKR <?php echo number_format((float)$it["unit_price"], 2); ?></div>
                    </div>
                    <div>
                      <div class="muted">Qty</div>
                      <strong><?php echo (int)$it["qty"]; ?></strong>
                    </div>
                    <div style="text-align:right">
                      <div class="muted">Line total</div>
                      <strong>LKR <?php echo number_format((float)$it["line_total"], 2); ?></strong>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </section>

  
</main>
<?php include __DIR__ . "/includes/footer.php"; ?>
<script>
$('#btnLogout').on('click', function(e){
  e.preventDefault();
  $.getJSON('api/auth.php?action=logout', function(res){
    if(res.ok) window.location.href = 'index.php';
  });
});

$('.btnToggle').on('click', function(){
  const id = $(this).data('order');
  const box = $('#items-' + id);

  if(box.is(':visible')){
    box.slideUp(150);
    $(this).text('View Items (' + box.find('.item-row').length + ')');
  } else {
    box.slideDown(150);
    $(this).text('Hide Items');
  }
});
</script>

</body>
</html>

<?php
require_once __DIR__ . "/config/db.php";

// Get categories for featured section (server-side)
$cats = [];
$stmt = $conn->prepare("SELECT id, name, description FROM categories ORDER BY name ASC LIMIT 6");
$stmt->execute();
$cats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// If user is logged in
$user = $_SESSION["user"] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Velvet Vogue | Trendy Casual & Formal Wear</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Basic SEO -->
  <meta name="description" content="Velvet Vogue offers trendy casual wear, formal wear and accessories for young adults. Discover new arrivals, promotions and must-have styles.">
  <meta name="keywords" content="Velvet Vogue, casual wear, formal wear, accessories, fashion, Sri Lanka, shopping">
  <meta name="author" content="Velvet Vogue">

  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    /* Small page-specific styles (keeps your main CSS clean) */
    .hero{
      border-radius:18px;
      padding:26px 18px;
      background: linear-gradient(135deg, rgba(124,58,237,.12), rgba(17,17,17,.06));
      border: 1px solid #eee;
    }
    .hero h1{margin:0 0 8px;font-size:34px;line-height:1.1}
    .hero p{margin:0 0 16px;max-width:60ch;opacity:.85}
    .hero-actions{display:flex;gap:10px;flex-wrap:wrap}
    .btn.outline{background:transparent;color:#111;border:1px solid #ddd}
    .section-title{display:flex;justify-content:space-between;align-items:end;gap:12px;margin:18px 0 10px}
    .section-title h2{margin:0}
    .muted{opacity:.75}
    .promo-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
    .promo{padding:14px;border-radius:16px;border:1px solid #eee;background:#fff}
    .promo strong{display:block;margin-bottom:6px}
    .cat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
    .cat a{text-decoration:none;color:inherit}
    .cat .name{font-weight:800}
    .topbar .right{display:flex;align-items:center;gap:12px}
    .pill{display:inline-block;padding:6px 10px;border-radius:999px;background:#111;color:#fff;font-size:12px}
    .grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
    .product img{height:180px}
    footer{margin-top:28px;padding:18px 0;color:#666}
    @media (max-width:900px){
      .promo-grid,.cat-grid{grid-template-columns:repeat(2,1fr)}
      .grid4{grid-template-columns:repeat(2,1fr)}
    }
    @media (max-width:520px){
      .promo-grid,.cat-grid,.grid4{grid-template-columns:1fr}
      .hero h1{font-size:28px}
    }
  </style>
</head>

<body>
<header class="topbar">
  <div class="brand">Velvet Vogue</div>

  <nav>
    <a href="index.php" class="active">Home</a>
    <a href="shop.php">Shop</a>
    <a href="cart.php">Cart</a>
    <a href="contact.php">Support</a>
  </nav>

  <div class="right">
    <?php if ($user): ?>
      <span class="pill">Hi, <?php echo htmlspecialchars($user["name"]); ?></span>
      <a href="profile.php">Profile</a>
      <a href="#" id="btnLogout">Logout</a>
    <?php else: ?>
      <a href="auth.php">Login</a>
    <?php endif; ?>
  </div>
</header>

<main class="container">

  <!-- HERO -->
  <section class="hero">
    <div class="section-title" style="margin-top:0">
      <h1>Dress Bold. Feel Velvet.</h1>
      <span class="pill">New Season</span>
    </div>
    <p>
      Explore trendy casual wear, formal essentials, and accessories crafted for young adults who express identity through style.
      Shop new arrivals, limited promos, and standout looks.
    </p>
    <div class="hero-actions">
      <a class="btn" href="shop.php">Shop Now</a>
      <a class="btn outline" href="#newArrivals">View New Arrivals</a>
    </div>
  </section>

  <!-- PROMOTIONS -->
  <div class="section-title">
    <h2>Promotions</h2>
    <span class="muted">Limited time offers</span>
  </div>

  <section class="promo-grid">
    <div class="promo">
      <strong>🎁 Welcome Offer</strong>
      <div class="muted">Get exclusive deals when you create an account.</div>
      <div style="margin-top:10px"><a class="btn small" href="auth.php">Create Account</a></div>
    </div>
    <div class="promo">
      <strong>🔥 Trend Picks</strong>
      <div class="muted">Hand-picked looks updated weekly.</div>
      <div style="margin-top:10px"><a class="btn small" href="shop.php">Browse Picks</a></div>
    </div>
    <div class="promo">
      <strong>🚚 Fast Delivery</strong>
      <div class="muted">Smooth checkout experience with order tracking-ready setup.</div>
      <div style="margin-top:10px"><a class="btn small" href="cart.php">Go to Cart</a></div>
    </div>
  </section>

  <!-- FEATURED CATEGORIES -->
  <div class="section-title">
    <h2>Shop by Category</h2>
    <a class="muted" href="shop.php">View all →</a>
  </div>

  <section class="cat-grid">
    <?php if (count($cats) === 0): ?>
      <div class="card">No categories found. Add categories in the database.</div>
    <?php else: ?>
      <?php foreach ($cats as $c): ?>
        <div class="card cat">
          <a href="shop.php?category_id=<?php echo (int)$c["id"]; ?>">
            <div class="name"><?php echo htmlspecialchars($c["name"]); ?></div>
            <div class="muted" style="margin-top:6px">
              <?php echo htmlspecialchars($c["description"] ?? "Explore styles in this category."); ?>
            </div>
            <div style="margin-top:10px"><span class="btn small">Explore</span></div>
          </a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- NEW ARRIVALS -->
  <div class="section-title" id="newArrivals">
    <h2>New Arrivals</h2>
    <span class="muted">Fresh drops just landed</span>
  </div>

  <section>
    <div id="newArrivalsGrid" class="grid4"></div>
  </section>

  <!-- FEATURED (PROMO LABEL) -->
  <div class="section-title">
    <h2>Featured Deals</h2>
    <span class="muted">Items with active promotions</span>
  </div>

  <section>
    <div id="featuredGrid" class="grid4"></div>
  </section>

  <footer>
    <div class="muted">
      © <?php echo date("Y"); ?> Velvet Vogue. All rights reserved.
      <br>Designed for a coursework e-commerce showcase using HTML, CSS, JavaScript (AJAX) and PHP (MySQLi).
    </div>
  </footer>
</main>

<script>
function productCard(p){
  const img = p.main_image ? p.main_image : 'assets/images/placeholder.jpg';
  const badge = p.promo_label ? `<span class="badge">${p.promo_label}</span>` : (p.is_new_arrival == 1 ? `<span class="badge">New</span>` : '');
  return `
    <div class="card product">
      <img src="${img}" alt="${escapeHtml(p.title)}">
      <div class="p-2">
        <div class="row-between">
          <strong>${escapeHtml(p.title)}</strong>
          <span class="price">LKR ${Number(p.price).toFixed(2)}</span>
        </div>
        ${badge}
        <div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap">
          <a class="btn small" href="product.php?id=${p.id}">View</a>
          <a class="btn small outline" href="shop.php">More</a>
        </div>
      </div>
    </div>
  `;
}

function escapeHtml(str){
  return String(str).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[s]));
}

function loadNewArrivals(){
  $.getJSON('api/products.php', {action:'list'}, function(res){
    if(!res.ok) return;

    // New arrivals = filter from returned list (simple for demo)
    const newItems = res.data.filter(x => String(x.is_new_arrival) === "1").slice(0, 8);
    const grid = $('#newArrivalsGrid').empty();

    if(newItems.length === 0){
      grid.append(`<div class="card">No new arrivals yet. Mark products as new arrivals in the database.</div>`);
      return;
    }

    newItems.forEach(p => grid.append(productCard(p)));
  });
}

function loadFeaturedDeals(){
  $.getJSON('api/products.php', {action:'list'}, function(res){
    if(!res.ok) return;

    const featured = res.data.filter(x => x.promo_label && x.promo_label.trim() !== "").slice(0, 8);
    const grid = $('#featuredGrid').empty();

    if(featured.length === 0){
      grid.append(`<div class="card">No featured deals yet. Add promo_label to products in the database.</div>`);
      return;
    }

    featured.forEach(p => grid.append(productCard(p)));
  });
}

<?php if ($user): ?>
$('#btnLogout').on('click', function(e){
  e.preventDefault();
  $.getJSON('api/auth.php?action=logout', function(res){
    if(res.ok) location.href = 'index.php';
  });
});
<?php endif; ?>

$(function(){
  loadNewArrivals();
  loadFeaturedDeals();
});
</script>

</body>
</html>

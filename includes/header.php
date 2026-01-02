<?php
// header.php
// Requires: session started in config/db.php
  $currentUrl = $_SERVER['REQUEST_URI'];
$user = $_SESSION["user"] ?? null;

function h($v){
  return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Detect active page
$current = basename($_SERVER['PHP_SELF']);
function isActive($name, $current){
  return $name === $current ? 'active' : '';
}
$index = strpos($currentUrl, '/admin') !== false ? "../" :"./";
?>
<header class="topbar">
  <div class="brand">
    <a href="<?=$index?>" style="color:#fff;text-decoration:none">Velvet Vogue</a>
  </div>
  <?php 
  // echo $currentUrl;
  if (strpos($currentUrl, '/admin') !== false)
  {
    ?>
    <nav>
    <a href="../index.php" class="<?php echo isActive('index.php',$current); ?>">Home</a>
    <a href="../shop.php" class="<?php echo isActive('shop.php',$current); ?>">Shop</a>
    <a href="../cart.php" class="<?php echo isActive('cart.php',$current); ?>">Cart</a>
    <a href="../contact.php" class="<?php echo isActive('contact.php',$current); ?>">Support</a>
  </nav>

  <div class="right" style="display:flex;align-items:center;gap:12px">
    <?php if ($user): ?>
      <span class="pill">Hi, <?php echo h($user["name"]); ?></span>
      <a href="../profile.php" class="<?php echo isActive('profile.php',$current); ?>">Profile</a>
      <a href="#" id="btnLogout">Logout</a>
    <?php else: ?>
      <a href="../auth.php" class="<?php echo isActive('auth.php',$current); ?>">Login</a>
    <?php endif; ?>
  </div>
    <?php
  }
  else
  {
    ?>
    <nav>
    <a href="index.php" class="<?php echo isActive('index.php',$current); ?>">Home</a>
    <a href="shop.php" class="<?php echo isActive('shop.php',$current); ?>">Shop</a>
    <a href="cart.php" class="<?php echo isActive('cart.php',$current); ?>">Cart</a>
    <a href="contact.php" class="<?php echo isActive('contact.php',$current); ?>">Support</a>
  </nav>

  <div class="right" style="display:flex;align-items:center;gap:12px">
    <?php if ($user): ?>
      <span class="pill">Hi, <?php echo h($user["name"]); ?></span>
      <a href="profile.php" class="<?php echo isActive('profile.php',$current); ?>">Profile</a>
      <a href="#" id="btnLogout">Logout</a>
    <?php else: ?>
      <a href="auth.php" class="<?php echo isActive('auth.php',$current); ?>">Login</a>
    <?php endif; ?>
  </div>
    <?php
  }
  ?>
  
</header>

<script>
// AJAX logout (works everywhere header is included)
if (document.getElementById('btnLogout')) {
  document.getElementById('btnLogout').addEventListener('click', function(e){
    e.preventDefault();
    <?php 
    if (strpos($currentUrl, '/admin') !== false)
    {
    ?>
    fetch('../api/auth.php?action=logout')
      .then(r => r.json())
      .then(d => {
        if (d.ok) window.location.href = '../index.php';
      });
      <?php 
      
    }
    else 
    {
    ?>
    fetch('api/auth.php?action=logout')
      .then(r => r.json())
      .then(d => {
        if (d.ok) window.location.href = 'index.php';
      });
      <?php 
      
    }
      ?>
  });
}
</script>

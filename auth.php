<?php
require_once __DIR__ . "/config/db.php";

$user = $_SESSION["user"] ?? null;
if ($user) {
  // Already logged in → go to profile
  header("Location: profile.php");
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login / Register | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .auth-wrap{max-width:980px;margin:24px auto;padding:0 14px}
    .auth-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .panel h2{margin:0 0 8px}
    .hint{opacity:.75;margin:0 0 12px}
    .msg{margin-top:10px;padding:10px 12px;border-radius:12px;border:1px solid #eee;background:#fff}
    .msg.ok{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08)}
    .msg.err{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .link{color:#7c3aed;text-decoration:none}
    @media (max-width:900px){ .auth-grid{grid-template-columns:1fr} }
  </style>
</head>

<body>
<header class="topbar">
  <div class="brand">Velvet Vogue</div>
  <nav>
    <a href="index.php">Home</a>
    <a href="shop.php">Shop</a>
    <a href="cart.php">Cart</a>
    <a href="auth.php" class="active">Login</a>
  </nav>
</header>

<main class="auth-wrap">
  <section class="hero" style="margin-bottom:16px">
    <h1 style="margin:0 0 8px">Account Access</h1>
    <p class="muted" style="margin:0;max-width:70ch">
      Login to manage your profile and orders, or create a new account to enjoy a smoother checkout experience.
    </p>
  </section>

  <section class="auth-grid">

    <!-- LOGIN -->
    <div class="card panel">
      <h2>Login</h2>
      <p class="hint">Access your Velvet Vogue account.</p>

      <form id="loginForm" autocomplete="on">
        <label>Email
          <input type="email" name="email" id="login_email" required placeholder="you@example.com">
        </label>

        <label>Password
          <input type="password" name="password" id="login_password" required placeholder="Your password">
        </label>

        <button class="btn" type="submit" id="btnLogin">Login</button>

        <div id="loginMsg"></div>
      </form>

      <div style="margin-top:12px" class="muted">
        Admin login? Use an account with role <code>admin</code>.
      </div>
    </div>

    <!-- REGISTER -->
    <div class="card panel">
      <h2>Create Account</h2>
      <p class="hint">Register in seconds (password must be at least 6 characters).</p>

      <form id="registerForm" autocomplete="on">
        <label>Full Name
          <input type="text" name="full_name" id="reg_name" required placeholder="John Finlo">
        </label>

        <div class="row">
          <label>Email
            <input type="email" name="email" id="reg_email" required placeholder="you@example.com">
          </label>
          <label>Phone (optional)
            <input type="text" name="phone" id="reg_phone" placeholder="07X XXX XXXX">
          </label>
        </div>

        <div class="row">
          <label>Password
            <input type="password" name="password" id="reg_password" required placeholder="Min 6 characters">
          </label>
          <label>Confirm Password
            <input type="password" id="reg_confirm" required placeholder="Repeat password">
          </label>
        </div>

        <button class="btn" type="submit" id="btnRegister">Register</button>

        <div id="registerMsg"></div>
      </form>

      <div style="margin-top:12px">
        <a class="link" href="shop.php">Continue shopping →</a>
      </div>
    </div>

  </section>

  <footer style="margin-top:18px" class="muted">
    © <?php echo date("Y"); ?> Velvet Vogue
  </footer>
</main>

<script>
function showMsg(targetId, ok, text){
  const cls = ok ? 'msg ok' : 'msg err';
  $(targetId).html(`<div class="${cls}">${escapeHtml(text)}</div>`);
}

function escapeHtml(str){
  return String(str).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[s]));
}

// LOGIN
$('#loginForm').on('submit', function(e){
  e.preventDefault();

  const email = $('#login_email').val().trim();
  const password = $('#login_password').val();

  if(!email || !password){
    showMsg('#loginMsg', false, 'Please enter email and password.');
    return;
  }

  $('#btnLogin').prop('disabled', true).text('Logging in...');

  $.ajax({
    url: 'api/auth.php?action=login',
    method: 'POST',
    data: { email, password },
    dataType: 'json'
  }).done(function(res){
    if(res.ok){
      showMsg('#loginMsg', true, 'Login successful! Redirecting...');
      setTimeout(() => window.location.href = 'profile.php', 700);
    }else{
      showMsg('#loginMsg', false, res.message || 'Login failed.');
    }
  }).fail(function(){
    showMsg('#loginMsg', false, 'Server error. Please try again.');
  }).always(function(){
    $('#btnLogin').prop('disabled', false).text('Login');
  });
});

// REGISTER
$('#registerForm').on('submit', function(e){
  e.preventDefault();

  const full_name = $('#reg_name').val().trim();
  const email = $('#reg_email').val().trim();
  const phone = $('#reg_phone').val().trim();
  const password = $('#reg_password').val();
  const confirm = $('#reg_confirm').val();

  if(!full_name || !email || !password || !confirm){
    showMsg('#registerMsg', false, 'Please fill all required fields.');
    return;
  }
  if(password.length < 6){
    showMsg('#registerMsg', false, 'Password must be at least 6 characters.');
    return;
  }
  if(password !== confirm){
    showMsg('#registerMsg', false, 'Passwords do not match.');
    return;
  }

  $('#btnRegister').prop('disabled', true).text('Creating...');

  $.ajax({
    url: 'api/auth.php?action=register',
    method: 'POST',
    data: { full_name, email, phone, password },
    dataType: 'json'
  }).done(function(res){
    if(res.ok){
      showMsg('#registerMsg', true, res.message || 'Registered successfully! Now login.');
      $('#registerForm')[0].reset();
    }else{
      showMsg('#registerMsg', false, res.message || 'Registration failed.');
    }
  }).fail(function(xhr){
    // Common duplicate email error handling
    let msg = 'Server error. Please try again.';
    if(xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
    showMsg('#registerMsg', false, msg);
  }).always(function(){
    $('#btnRegister').prop('disabled', false).text('Register');
  });
});
</script>

</body>
</html>

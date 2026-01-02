<?php
require_once __DIR__ . "/config/db.php";
$user = $_SESSION["user"] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Cart | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .wrap{max-width:1100px;margin:18px auto;padding:0 14px}
    .cart-grid{display:grid;grid-template-columns:1fr 340px;gap:16px}
    .cart-row{display:grid;grid-template-columns:80px 1fr 130px 120px 50px;gap:12px;align-items:center}
    .cart-row img{width:80px;height:80px;object-fit:cover;border-radius:12px;border:1px solid #eee}
    .qty{display:flex;gap:8px;align-items:center}
    .qty input{width:70px}
    .right{text-align:right}
    .danger{background:#111;color:#fff;border:none;border-radius:10px;padding:10px 12px;cursor:pointer}
    .ghost{background:transparent;border:1px solid #ddd;border-radius:10px;padding:10px 12px;cursor:pointer}
    .sumline{display:flex;justify-content:space-between;margin:10px 0}
    .modal-backdrop{
      position:fixed;inset:0;background:rgba(0,0,0,.5);
      display:none;align-items:center;justify-content:center;padding:16px;
    }
    .modal{max-width:560px;width:100%}
    .modal h3{margin:0 0 8px}
    @media (max-width:900px){ .cart-grid{grid-template-columns:1fr} .cart-row{grid-template-columns:80px 1fr} .right{text-align:left} }
  </style>
</head>

<body>
<?php 
include "./includes/header.php";
?>

<main class="wrap">
  <div class="section-title" style="margin-top:0">
    <h2>Your Cart</h2>
    <span class="muted">Review and proceed to checkout</span>
  </div>

  <section class="cart-grid">
    <!-- ITEMS -->
    <div class="card">
      <div id="cartEmpty" class="muted" style="display:none">
        Your cart is empty. <a href="shop.php">Go to Shop →</a>
      </div>

      <div id="cartList"></div>
    </div>

    <!-- SUMMARY -->
    <aside class="card">
      <h3 style="margin-top:0">Order Summary</h3>

      <div class="sumline"><span class="muted">Subtotal</span><strong id="subTotal">LKR 0.00</strong></div>
      <div class="sumline"><span class="muted">Delivery</span><strong id="delivery">LKR 0.00</strong></div>
      <hr style="border:none;border-top:1px solid #eee;margin:12px 0">
      <div class="sumline"><span>Total</span><strong id="grandTotal">LKR 0.00</strong></div>

      <button class="btn" id="btnCheckout" style="width:100%;margin-top:12px">Proceed to Checkout</button>

      <div class="muted" style="margin-top:10px">
        Payment method: <strong>Mock checkout</strong> 
      </div>

      <?php if(!$user): ?>
        <div class="msg err" style="margin-top:12px;border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)">
          You are not logged in. You can still add items as a guest, but you must <a href="auth.php">login</a> to place an order.
        </div>
      <?php endif; ?>
    </aside>
  </section>
</main>

<!-- CHECKOUT MODAL -->
<div class="modal-backdrop" id="checkoutBackdrop">
  <div class="card modal">
    <div class="row-between">
      <h3>Checkout</h3>
      <button class="ghost" id="btnCloseModal">Close</button>
    </div>
    <p class="muted" style="margin-top:0">Enter your delivery details and confirm.</p>

    <form id="checkoutForm">
      <label>Shipping Address
        <input type="text" name="shipping_address" id="shipping_address" required placeholder="No 12, Galle Road, Colombo">
      </label>

      <label>Payment Method
        <select name="payment_method" id="payment_method">
          <option value="card_mock">Card (Mock)</option>
          <option value="cod">Cash on Delivery</option>
        </select>
      </label>

      <button type="submit" class="btn" id="btnPlaceOrder" style="width:100%">Place Order</button>
      <div id="checkoutMsg"></div>
    </form>
  </div>
</div>

<script>
function escapeHtml(str){
  return String(str).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[s]));
}

function showMsg(targetId, ok, text){
  const cls = ok ? 'msg ok' : 'msg err';
  $(targetId).html(`<div class="${cls}">${escapeHtml(text)}</div>`);
}

function money(n){ return 'LKR ' + Number(n).toFixed(2); }

let CART_TOTAL = 0;

function renderCart(items){
  const list = $('#cartList').empty();

  if(!items || items.length === 0){
    $('#cartEmpty').show();
    $('#btnCheckout').prop('disabled', true);
    return;
  }

  $('#cartEmpty').hide();
  $('#btnCheckout').prop('disabled', false);

  items.forEach(it => {
    const img = it.main_image ? it.main_image : 'assets/images/placeholder.jpg';
    const variantText = (it.size || it.color) ? `<div class="muted">Variant: ${escapeHtml(it.size||'')} ${escapeHtml(it.color||'')}</div>` : '';
    const line = (Number(it.unit_price) * Number(it.qty));

    list.append(`
      <div class="cart-row" style="padding:12px 0;border-bottom:1px solid #eee">
        <img src="${img}" alt="${escapeHtml(it.title)}">
        <div>
          <strong>${escapeHtml(it.title)}</strong>
          ${variantText}
          <div class="muted">Unit: ${money(it.unit_price)}</div>
        </div>

        <div class="qty">
          <input type="number" min="1" value="${it.qty}" data-item="${it.item_id}" class="qtyInput">
          <button class="ghost btnUpdate" data-item="${it.item_id}">Update</button>
        </div>

        <div class="right">
          <strong>${money(line)}</strong>
        </div>

        <div class="right">
          <button class="danger btnRemove" data-item="${it.item_id}">X</button>
        </div>
      </div>
    `);
  });
}

function loadCart(){
  $.getJSON('api/cart.php', {action:'view'}, function(res){
    if(!res.ok){ alert('Failed to load cart'); return; }

    CART_TOTAL = Number(res.total || 0);

    renderCart(res.items);

    const delivery = (CART_TOTAL > 0) ? 450 : 0;
    const grand = CART_TOTAL + delivery;

    $('#subTotal').text(money(CART_TOTAL));
    $('#delivery').text(money(delivery));
    $('#grandTotal').text(money(grand));
  });
}

// Update quantity
$(document).on('click', '.btnUpdate', function(){
  const itemId = $(this).data('item');
  const qty = $(`.qtyInput[data-item="${itemId}"]`).val();

  $.ajax({
    url:'api/cart.php?action=update',
    method:'POST',
    data:{ item_id:itemId, qty:qty },
    dataType:'json'
  }).done(function(res){
    if(res.ok) loadCart();
  });
});

// Remove item
$(document).on('click', '.btnRemove', function(){
  const itemId = $(this).data('item');
  if(!confirm('Remove this item from cart?')) return;

  $.ajax({
    url:'api/cart.php?action=remove',
    method:'POST',
    data:{ item_id:itemId },
    dataType:'json'
  }).done(function(res){
    if(res.ok) loadCart();
  });
});

// Checkout modal
$('#btnCheckout').on('click', function(){
  // if guest, block
  <?php if(!$user): ?>
    alert('Please login to place an order.');
    window.location.href='auth.php';
    return;
  <?php endif; ?>

  if(CART_TOTAL <= 0){
    alert('Cart is empty.');
    return;
  }

  $('#checkoutMsg').empty();
  $('#checkoutBackdrop').css('display','flex');
});

$('#btnCloseModal').on('click', function(){
  $('#checkoutBackdrop').hide();
});

// Place order
$('#checkoutForm').on('submit', function(e){
  e.preventDefault();

  const shipping_address = $('#shipping_address').val().trim();
  const payment_method = $('#payment_method').val();

  if(!shipping_address){
    showMsg('#checkoutMsg', false, 'Please enter a shipping address.');
    return;
  }

  $('#btnPlaceOrder').prop('disabled', true).text('Placing...');

  $.ajax({
    url:'api/orders.php?action=checkout',
    method:'POST',
    data:{ shipping_address, payment_method },
    dataType:'json'
  }).done(function(res){
    if(res.ok){
      showMsg('#checkoutMsg', true, 'Order placed successfully! Order No: ' + res.order_no);
      setTimeout(()=>{ window.location.href='profile.php'; }, 900);
    }else{
      showMsg('#checkoutMsg', false, res.message || 'Checkout failed.');
    }
  }).fail(function(){
    showMsg('#checkoutMsg', false, 'Server error. Please try again.');
  }).always(function(){
    $('#btnPlaceOrder').prop('disabled', false).text('Place Order');
  });
});

$(loadCart);
</script>
<?php include __DIR__ . "/includes/footer.php"; ?>
</body>
</html>

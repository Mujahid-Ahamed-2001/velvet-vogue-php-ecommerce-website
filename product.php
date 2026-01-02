<?php
require_once __DIR__ . "/config/db.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
  header("Location: shop.php");
  exit;
}

$user = $_SESSION["user"] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Product | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .wrap{max-width:1100px;margin:18px auto;padding:0 14px}
    .pd-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:16px}
    .gallery{display:grid;grid-template-columns:1fr;gap:12px}
    .main-img{width:100%;height:420px;object-fit:cover;border-radius:16px;border:1px solid #eee}
    .thumbs{display:grid;grid-template-columns:repeat(5,1fr);gap:10px}
    .thumbs img{width:100%;height:70px;object-fit:cover;border-radius:12px;border:1px solid #eee;cursor:pointer;opacity:.9}
    .thumbs img.active{outline:2px solid rgba(124,58,237,.6);opacity:1}
    .meta{display:flex;gap:10px;flex-wrap:wrap;margin:10px 0}
    .chip{display:inline-block;padding:6px 10px;border-radius:999px;border:1px solid #ddd;background:#fff;font-size:12px}
    .price-lg{font-size:26px;font-weight:900;margin:8px 0}
    .row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .qtybox{display:flex;gap:10px;align-items:center}
    .qtybox input{width:90px}
    .msg{margin-top:10px;padding:10px 12px;border-radius:12px;border:1px solid #eee;background:#fff}
    .msg.ok{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08)}
    .msg.err{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)}
    .divider{border:none;border-top:1px solid #eee;margin:14px 0}
    @media (max-width:900px){
      .pd-grid{grid-template-columns:1fr}
      .thumbs{grid-template-columns:repeat(4,1fr)}
      .main-img{height:360px}
    }
    @media (max-width:520px){
      .thumbs{grid-template-columns:repeat(3,1fr)}
      .main-img{height:300px}
    }
  </style>
</head>

<body>
<?php 
include "./includes/header.php";
?>

<main class="wrap">
  <a class="muted" href="shop.php">← Back to Shop</a>

  <section class="pd-grid" style="margin-top:10px">
    <!-- LEFT: Gallery -->
    <div class="card">
      <div class="gallery">
        <img id="mainImg" class="main-img" src="assets/images/placeholder.jpg" alt="Product image">
        <div id="thumbs" class="thumbs"></div>
      </div>
    </div>

    <!-- RIGHT: Details -->
    <div class="card">
      <div id="loading" class="muted">Loading product...</div>

      <div id="details" style="display:none">
        <h2 id="title" style="margin-top:0"></h2>

        <div class="meta">
          <span class="chip" id="categoryChip"></span>
          <span class="chip" id="genderChip"></span>
          <span class="chip" id="typeChip"></span>
          <span class="chip" id="newChip" style="display:none">New Arrival</span>
          <span class="chip" id="promoChip" style="display:none"></span>
        </div>

        <div class="price-lg" id="price"></div>
        <div class="muted" id="desc"></div>

        <hr class="divider">

        <div class="row2">
          <label>Size
            <select id="sizeSelect">
              <option value="">Select size</option>
            </select>
          </label>

          <label>Color
            <select id="colorSelect">
              <option value="">Select color</option>
            </select>
          </label>
        </div>

        <div class="muted" id="stockInfo" style="margin-top:10px"></div>

        <div class="qtybox" style="margin-top:10px">
          <label style="margin:0;flex:1">Quantity
            <input type="number" id="qty" min="1" value="1">
          </label>
          <button class="btn" id="btnAdd" style="margin-top:22px">Add to Cart</button>
        </div>

        <div id="msg"></div>

        <div class="muted" style="margin-top:14px">
          Tip: Choose a size & color for accurate stock and variant selection.
        </div>
      </div>
    </div>
  </section>

  
</main>
<?php include __DIR__ . "/includes/footer.php"; ?>
<script>
const PRODUCT_ID = <?php echo (int)$id; ?>;

let VARIANTS = []; // {id,size,color,stock}
let SELECTED_VARIANT_ID = 0;

function escapeHtml(str){
  return String(str).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[s]));
}

function showMsg(ok, text){
  const cls = ok ? 'msg ok' : 'msg err';
  $('#msg').html(`<div class="${cls}">${escapeHtml(text)}</div>`);
}

function money(n){ return 'LKR ' + Number(n).toFixed(2); }

function setMainImage(src){
  $('#mainImg').attr('src', src || 'assets/images/placeholder.jpg');
}

function buildThumbs(main, images){
  const thumbs = $('#thumbs').empty();
  const list = [];

  if(main) list.push(main);
  if(images && images.length){
    images.forEach(x => {
      if(x.image_path && x.image_path !== main) list.push(x.image_path);
    });
  }

  // fallback
  if(list.length === 0) list.push('assets/images/placeholder.jpg');

  setMainImage(list[0]);

  list.slice(0, 10).forEach((src, idx) => {
    const active = idx === 0 ? 'active' : '';
    thumbs.append(`<img class="${active}" src="${src}" alt="thumb">`);
  });

  // click behavior
  $('#thumbs img').on('click', function(){
    $('#thumbs img').removeClass('active');
    $(this).addClass('active');
    setMainImage($(this).attr('src'));
  });
}

function unique(arr){
  return [...new Set(arr.filter(x => x !== null && x !== undefined && String(x).trim() !== ""))];
}

function populateSelectors(variants){
  const sizes = unique(variants.map(v => v.size));
  const colors = unique(variants.map(v => v.color));

  const sizeSel = $('#sizeSelect').empty().append('<option value="">Select size</option>');
  sizes.forEach(s => sizeSel.append(`<option value="${escapeHtml(s)}">${escapeHtml(s)}</option>`));

  const colorSel = $('#colorSelect').empty().append('<option value="">Select color</option>');
  colors.forEach(c => colorSel.append(`<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`));
}

function findVariant(){
  const size = $('#sizeSelect').val();
  const color = $('#colorSelect').val();

  // If no variants exist, treat as no-variant product
  if(!VARIANTS || VARIANTS.length === 0){
    SELECTED_VARIANT_ID = 0;
    $('#stockInfo').text('');
    return;
  }

  if(!size || !color){
    SELECTED_VARIANT_ID = 0;
    $('#stockInfo').text('Select size and color to view stock.');
    return;
  }

  const v = VARIANTS.find(x => x.size === size && x.color === color);
  if(!v){
    SELECTED_VARIANT_ID = 0;
    $('#stockInfo').text('This size/color combination is unavailable.');
    return;
  }

  SELECTED_VARIANT_ID = Number(v.id);
  const stock = Number(v.stock);

  if(stock <= 0){
    $('#stockInfo').html('<span class="muted">Stock:</span> <strong>Out of stock</strong>');
  } else {
    $('#stockInfo').html('<span class="muted">Stock:</span> <strong>' + stock + '</strong>');
  }
}

function loadProduct(){
  $.getJSON('api/products.php', {action:'detail', id: PRODUCT_ID}, function(res){
    if(!res.ok){
      alert(res.message || 'Product not found');
      window.location.href='shop.php';
      return;
    }

    const p = res.product;

    $('#loading').hide();
    $('#details').show();

    document.title = p.title + ' | Velvet Vogue';

    $('#title').text(p.title);
    $('#price').text(money(p.price));
    $('#desc').text(p.description || 'No description available.');

    $('#categoryChip').text('Category: ' + (p.category_name || 'N/A'));
    $('#genderChip').text('Gender: ' + (p.gender || 'unisex'));
    $('#typeChip').text('Type: ' + (p.clothing_type || 'N/A'));

    if(String(p.is_new_arrival) === "1") $('#newChip').show();
    if(p.promo_label && p.promo_label.trim() !== ""){
      $('#promoChip').text(p.promo_label).show();
    }

    buildThumbs(p.main_image, res.images);

    VARIANTS = res.variants || [];
    populateSelectors(VARIANTS);
    findVariant();
  }).fail(function(){
    alert('Server error while loading product.');
    window.location.href='shop.php';
  });
}

// When selecting size/color, update variant selection
$('#sizeSelect').on('change', findVariant);
$('#colorSelect').on('change', findVariant);

// Add to cart
$('#btnAdd').on('click', function(){
  const qty = Math.max(1, Number($('#qty').val() || 1));

  // If product has variants, require selection
  if(VARIANTS.length > 0 && SELECTED_VARIANT_ID <= 0){
    showMsg(false, 'Please select a size and color.');
    return;
  }

  // Check stock
  if(VARIANTS.length > 0){
    const v = VARIANTS.find(x => Number(x.id) === SELECTED_VARIANT_ID);
    if(v && Number(v.stock) <= 0){
      showMsg(false, 'This variant is out of stock.');
      return;
    }
    if(v && qty > Number(v.stock)){
      showMsg(false, 'Only ' + v.stock + ' in stock for this variant.');
      return;
    }
  }

  $('#btnAdd').prop('disabled', true).text('Adding...');

  $.ajax({
    url: 'api/cart.php?action=add',
    method: 'POST',
    dataType: 'json',
    data: {
      product_id: PRODUCT_ID,
      variant_id: SELECTED_VARIANT_ID,
      qty: qty
    }
  }).done(function(res){
    if(res.ok){
      showMsg(true, 'Added to cart! Redirecting...');
      setTimeout(()=> window.location.href='cart.php', 700);
    } else {
      showMsg(false, res.message || 'Failed to add to cart.');
    }
  }).fail(function(){
    showMsg(false, 'Server error. Please try again.');
  }).always(function(){
    $('#btnAdd').prop('disabled', false).text('Add to Cart');
  });
});

$(loadProduct);
</script>

</body>
</html>

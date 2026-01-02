<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/admin_guard.php";
// require_once __DIR__ . "/../includes/functions.php";

// Load categories (server-side)
$stmt = $conn->prepare("SELECT id, name FROM categories ORDER BY name ASC");
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Add Product | Admin | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .wrap{max-width:1100px;margin:18px auto;padding:0 14px}
    .grid{display:grid;grid-template-columns:1fr 380px;gap:16px}
    .row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .muted{opacity:.75}
    .btn.outline{background:transparent;color:#111;border:1px solid #ddd}
    .mini{font-size:12px;opacity:.75}
    .list{margin-top:10px}
    .list-item{padding:10px;border:1px solid #eee;border-radius:12px;margin-top:10px;background:#fff}
    .list-item .top{display:flex;justify-content:space-between;gap:10px;align-items:center}
    .danger{background:#111;color:#fff;border:none;border-radius:10px;padding:10px 12px;cursor:pointer}
    @media (max-width:900px){ .grid{grid-template-columns:1fr} }
  </style>
</head>

<body>
<?php include __DIR__ . "/../includes/header.php"; ?>

<main class="wrap">
  <div class="section-title" style="margin-top:0">
    <h2>Add Product</h2>
    <span class="muted">Create products, variants (size/color/stock) and image paths</span>
  </div>

  <section class="grid">
    <!-- LEFT: MAIN FORM -->
    <div class="card">
      <h3 style="margin-top:0">Product Details</h3>

      <form id="productForm">
        <label>Category
          <select id="category_id" name="category_id" required>
            <option value="">Select category</option>
            <?php foreach($categories as $c): ?>
              <option value="<?php echo (int)$c["id"]; ?>"><?php echo h($c["name"]); ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Title
          <input type="text" id="title" name="title" required placeholder="e.g., Satin Evening Dress">
        </label>

        <div class="row2">
          <label>Gender
            <select id="gender" name="gender">
              <option value="unisex">Unisex</option>
              <option value="women">Women</option>
              <option value="men">Men</option>
            </select>
          </label>

          <label>Clothing Type
            <input type="text" id="clothing_type" name="clothing_type" required placeholder="e.g., Dress, T-Shirt, Blazer">
          </label>
        </div>

        <div class="row2">
          <label>Price (LKR)
            <input type="number" step="0.01" id="price" name="price" required placeholder="e.g., 16500">
          </label>

          <label>Main Image Path
            <input type="text" id="main_image" name="main_image" placeholder="assets/images/p1.jpg">
          </label>
        </div>

        <label>Description
          <textarea id="description" name="description" rows="4" placeholder="Write a realistic product description..."></textarea>
        </label>

        <div class="row2">
          <label>New Arrival?
            <select id="is_new_arrival" name="is_new_arrival">
              <option value="0">No</option>
              <option value="1">Yes</option>
            </select>
          </label>

          <label>Promo Label (optional)
            <input type="text" id="promo_label" name="promo_label" placeholder="e.g., 10% OFF">
          </label>
        </div>

        <hr style="border:none;border-top:1px solid #eee;margin:14px 0">

        <button class="btn" type="submit" id="btnSave">Save Product</button>
        <a class="btn outline" href="dashboard.php">Back to Dashboard</a>

        <div id="msg" style="margin-top:10px"></div>
      </form>
    </div>

    <!-- RIGHT: VARIANTS + IMAGES -->
    <aside class="card">
      <h3 style="margin-top:0">Variants & Images</h3>
      <div class="muted">Add multiple size/color options with stock. Add extra image paths.</div>

      <hr style="border:none;border-top:1px solid #eee;margin:14px 0">

      <!-- Variants -->
      <h4 style="margin:0 0 8px">Variants</h4>
      <div class="row2">
        <label>Size
          <input type="text" id="v_size" placeholder="S / M / L / XL">
        </label>
        <label>Color
          <input type="text" id="v_color" placeholder="Black / Red">
        </label>
      </div>

      <label>Stock
        <input type="number" id="v_stock" value="10" min="0">
      </label>

      <button class="btn outline" type="button" id="btnAddVariant">+ Add Variant</button>

      <div id="variantList" class="list"></div>

      <hr style="border:none;border-top:1px solid #eee;margin:14px 0">

      <!-- Images -->
      <h4 style="margin:0 0 8px">Extra Images</h4>
      <label>Image Path
        <input type="text" id="img_path" placeholder="assets/images/p1-2.jpg">
      </label>
      <button class="btn outline" type="button" id="btnAddImage">+ Add Image</button>

      <div id="imageList" class="list"></div>

      <div class="mini" style="margin-top:12px">
      </div>
    </aside>
  </section>
</main>

<?php include __DIR__ . "/../includes/footer.php"; ?>

<script>
let VARIANTS = []; // {size,color,stock}
let IMAGES = [];   // ["path1","path2"]

function escapeHtml(str){
  return String(str).replace(/[&<>"']/g, s => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[s]));
}

function showMsg(ok, text){
  const cls = ok ? 'msg ok' : 'msg err';
  $('#msg').html(`<div class="${cls}">${escapeHtml(text)}</div>`);
}

function renderVariants(){
  const box = $('#variantList').empty();
  if(VARIANTS.length === 0){
    box.append(`<div class="muted">No variants added yet.</div>`);
    return;
  }
  VARIANTS.forEach((v, idx) => {
    box.append(`
      <div class="list-item">
        <div class="top">
          <strong>${escapeHtml(v.size)} / ${escapeHtml(v.color)}</strong>
          <button type="button" class="danger btnDelVar" data-idx="${idx}">Remove</button>
        </div>
        <div class="mini muted">Stock: ${Number(v.stock)}</div>
      </div>
    `);
  });
}

function renderImages(){
  const box = $('#imageList').empty();
  if(IMAGES.length === 0){
    box.append(`<div class="muted">No extra images added yet.</div>`);
    return;
  }
  IMAGES.forEach((p, idx) => {
    box.append(`
      <div class="list-item">
        <div class="top">
          <span class="mini">${escapeHtml(p)}</span>
          <button type="button" class="danger btnDelImg" data-idx="${idx}">Remove</button>
        </div>
      </div>
    `);
  });
}

// Add variant
$('#btnAddVariant').on('click', function(){
  const size = $('#v_size').val().trim();
  const color = $('#v_color').val().trim();
  const stock = Number($('#v_stock').val() || 0);

  if(!size || !color){
    alert('Please enter size and color.');
    return;
  }

  // Prevent duplicates
  const exists = VARIANTS.some(x => x.size.toLowerCase() === size.toLowerCase() && x.color.toLowerCase() === color.toLowerCase());
  if(exists){
    alert('This size/color variant already exists.');
    return;
  }

  VARIANTS.push({size, color, stock});
  $('#v_size').val('');
  $('#v_color').val('');
  $('#v_stock').val('10');
  renderVariants();
});

// Remove variant
$(document).on('click', '.btnDelVar', function(){
  const idx = Number($(this).data('idx'));
  VARIANTS.splice(idx, 1);
  renderVariants();
});

// Add image
$('#btnAddImage').on('click', function(){
  const p = $('#img_path').val().trim();
  if(!p){
    alert('Enter an image path.');
    return;
  }
  if(IMAGES.includes(p)){
    alert('This image path is already added.');
    return;
  }
  IMAGES.push(p);
  $('#img_path').val('');
  renderImages();
});

// Remove image
$(document).on('click', '.btnDelImg', function(){
  const idx = Number($(this).data('idx'));
  IMAGES.splice(idx, 1);
  renderImages();
});

// Save product
$('#productForm').on('submit', function(e){
  e.preventDefault();

  const data = {
    category_id: $('#category_id').val(),
    title: $('#title').val().trim(),
    gender: $('#gender').val(),
    clothing_type: $('#clothing_type').val().trim(),
    description: $('#description').val().trim(),
    price: $('#price').val(),
    is_new_arrival: $('#is_new_arrival').val(),
    promo_label: $('#promo_label').val().trim(),
    main_image: $('#main_image').val().trim(),
    variants_json: JSON.stringify(VARIANTS),
    images_json: JSON.stringify(IMAGES)
  };

  if(!data.category_id || !data.title || !data.clothing_type || !data.price){
    showMsg(false, 'Please fill required fields (category, title, type, price).');
    return;
  }

  $('#btnSave').prop('disabled', true).text('Saving...');
  $('#msg').empty();

  $.ajax({
    url: '../api/admin_product.php?action=add',
    method: 'POST',
    dataType: 'json',
    data: data
  }).done(function(res){
    if(res.ok){
      showMsg(true, 'Product saved successfully! ID: ' + res.product_id);
      // Reset form and lists
      $('#productForm')[0].reset();
      VARIANTS = [];
      IMAGES = [];
      renderVariants();
      renderImages();
      // Optionally go back to dashboard
      setTimeout(()=> window.location.href='dashboard.php', 900);
    } else {
      showMsg(false, res.message || 'Failed to save product.');
    }
  }).fail(function(){
    showMsg(false, 'Server error. Please try again.');
  }).always(function(){
    $('#btnSave').prop('disabled', false).text('Save Product');
  });
});

renderVariants();
renderImages();
</script>

</body>
</html>

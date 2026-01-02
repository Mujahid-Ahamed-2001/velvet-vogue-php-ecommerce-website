<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Shop | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
<?php 
include "./includes/header.php";
?>
<style>
  #f_min,
  #f_max
  {
    width: 65% !important;
  }
  .display-flex
  {
    display: flex;
  }
  .justify-content-center 
  {
    justify-content: center;
  }
  .w-50{
    width: 50% !important;
  }
</style>
<main class="container grid2">
  <aside class="card">
    <h3>Filters</h3>
    <label>Gender
      <select id="f_gender">
        <option value="">Any</option>
        <option value="women">Women</option>
        <option value="men">Men</option>
        <option value="unisex">Unisex</option>
      </select>
    </label>

    <label>Type
      <input id="f_type" placeholder="e.g. Dress, T-Shirt">
    </label>

    <label>Size <input id="f_size" placeholder="S/M/L"></label>
    <label>Color <input id="f_color" placeholder="Black"></label>

    <div class="display-flex justify-content-center">
      <label class="w-50">Min <input id="f_min" type="number" step="0.01"></label>
      <label class="w-50">Max <input id="f_max" type="number" step="0.01"></label>
    </div>

    <button id="btnApply" class="btn">Apply</button>
  </aside>

  <section>
    <h2>Products</h2>
    <div id="productGrid" class="grid3"></div>
  </section>
</main>

<script>
function loadProducts(){
  const params = {
    action: 'list',
    gender: $('#f_gender').val(),
    type: $('#f_type').val(),
    size: $('#f_size').val(),
    color: $('#f_color').val(),
    min_price: $('#f_min').val(),
    max_price: $('#f_max').val()
  };

  $.getJSON('api/products.php', params, function(res){
    if(!res.ok) return alert('Failed to load products');
    const grid = $('#productGrid').empty();
    res.data.forEach(p => {
      grid.append(`
        <div class="card product">
          <img src="${p.main_image || 'assets/images/placeholder.jpg'}" alt="${p.title}">
          <div class="p-2">
            <div class="row-between">
              <strong>${p.title}</strong>
              <span class="price">LKR ${p.price}</span>
            </div>
            ${p.promo_label ? `<span class="badge">${p.promo_label}</span>` : ''}
            <a class="btn small" href="product.php?id=${p.id}">View</a>
          </div>
        </div>
      `);
    });
  });
}

$('#btnApply').on('click', loadProducts);
$(loadProducts);
</script>
<?php include __DIR__ . "/includes/footer.php"; ?>
</body>
</html>

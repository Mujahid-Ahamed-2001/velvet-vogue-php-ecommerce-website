<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/admin_guard.php";
// require_once __DIR__ . "/../includes/functions.php";
include __DIR__ . "/../includes/header.php";
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard | Velvet Vogue</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="../assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <style>
    .wrap{max-width:1100px;margin:18px auto;padding:0 14px}
    .admin-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
    .admin-top h2{margin:0}
    .actions{display:flex;gap:10px;flex-wrap:wrap}
    .btn.outline{background:transparent;color:#111;border:1px solid #ddd}
    .toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:12px}
    .toolbar input{max-width:320px}
    table{width:100%;border-collapse:collapse}
    th,td{padding:10px 8px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
    th{font-size:13px;opacity:.75}
    .tag{display:inline-block;padding:6px 10px;border-radius:999px;border:1px solid #ddd;background:#fff;font-size:12px}
    .tag.active{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08)}
    .tag.inactive{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08)}
    .tag.new{border-color:rgba(124,58,237,.35);background:rgba(124,58,237,.08)}
    .tag.promo{border-color:rgba(17,17,17,.35);background:rgba(17,17,17,.08)}
    .mini{font-size:12px;opacity:.8}
    .right{text-align:right}
    .muted{opacity:.75}
    @media (max-width:900px){
      .hide-sm{display:none}
      .right{text-align:left}
    }
  </style>
</head>

<body>
<main class="wrap">

  <section class="admin-top">
    <div>
      <h2>Admin Dashboard</h2>
      <div class="muted">Manage Velvet Vogue products (add, view, enable/disable).</div>
    </div>

    <div class="actions">
      <a class="btn" href="add-product.php">+ Add Product</a>
      <a class="btn outline" href="../shop.php">View Shop</a>
      <a class="btn outline" href="../profile.php">Back to Profile</a>
    </div>
  </section>

  <section class="card" style="margin-top:14px">
    <div class="toolbar">
      <label style="margin:0;flex:1">
        <input type="text" id="search" placeholder="Search by title / category / type...">
      </label>

      <label style="margin:0">
        <select id="statusFilter">
          <option value="">All statuses</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>

      <button class="ghost" id="btnReload" type="button">Reload</button>
    </div>

    <div id="msg" style="margin-top:10px"></div>

    <div style="overflow:auto;margin-top:12px">
      <table>
        <thead>
          <tr>
            <th style="min-width:220px">Product</th>
            <th class="hide-sm" style="min-width:140px">Category</th>
            <th class="hide-sm" style="min-width:130px">Gender</th>
            <th style="min-width:140px">Type</th>
            <th class="right" style="min-width:110px">Price</th>
            <th style="min-width:170px">Flags</th>
            <th style="min-width:160px">Status</th>
            <th style="min-width:140px">Action</th>
          </tr>
        </thead>
        <tbody id="rows">
          <tr><td colspan="8" class="muted">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </section>

</main>

<?php include __DIR__ . "/../includes/footer.php"; ?>

<script>
let PRODUCTS = [];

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

function render(){
  const q = $('#search').val().trim().toLowerCase();
  const status = $('#statusFilter').val();

  const filtered = PRODUCTS.filter(p => {
    const hay = (p.title + ' ' + p.category_name + ' ' + p.clothing_type).toLowerCase();
    const matchQ = !q || hay.includes(q);
    const matchS = !status || String(p.status) === status;
    return matchQ && matchS;
  });

  const tbody = $('#rows').empty();

  if(filtered.length === 0){
    tbody.append(`<tr><td colspan="8" class="muted">No products found.</td></tr>`);
    return;
  }

  filtered.forEach(p => {
    const flags = [];
    if(String(p.is_new_arrival) === "1") flags.push(`<span class="tag new">New</span>`);
    if(p.promo_label && p.promo_label.trim() !== "") flags.push(`<span class="tag promo">${escapeHtml(p.promo_label)}</span>`);

    const stTag = p.status === "active"
      ? `<span class="tag active">ACTIVE</span>`
      : `<span class="tag inactive">INACTIVE</span>`;

    const toggleText = p.status === "active" ? "Disable" : "Enable";

    tbody.append(`
      <tr data-id="${p.id}">
        <td>
          <strong>${escapeHtml(p.title)}</strong>
          <div class="mini muted">Created: ${escapeHtml(p.created_at)}</div>
        </td>
        <td class="hide-sm">${escapeHtml(p.category_name)}</td>
        <td class="hide-sm">${escapeHtml(p.gender)}</td>
        <td>${escapeHtml(p.clothing_type)}</td>
        <td class="right"><strong>${money(p.price)}</strong></td>
        <td>${flags.length ? flags.join(' ') : '<span class="muted">—</span>'}</td>
        <td>${stTag}</td>
        <td>
          <button class="btn outline btnToggle" data-id="${p.id}">${toggleText}</button>
        </td>
      </tr>
    `);
  });
}

function loadProducts(){
  $('#rows').html(`<tr><td colspan="8" class="muted">Loading...</td></tr>`);
  $('#msg').empty();

  $.getJSON('../api/admin_product.php', {action:'list'}, function(res){
    if(!res.ok){
      showMsg(false, res.message || 'Failed to load products.');
      $('#rows').html(`<tr><td colspan="8" class="muted">Failed to load.</td></tr>`);
      return;
    }
    PRODUCTS = res.data || [];
    render();
  }).fail(function(){
    showMsg(false, 'Server error. Please try again.');
    $('#rows').html(`<tr><td colspan="8" class="muted">Server error.</td></tr>`);
  });
}

$(document).on('click', '.btnToggle', function(){
  const id = $(this).data('id');

  $.ajax({
    url: '../api/admin_product.php?action=toggle_status',
    method: 'POST',
    dataType: 'json',
    data: {product_id: id}
  }).done(function(res){
    if(res.ok){
      showMsg(true, 'Status updated to: ' + res.status);
      // update local list
      PRODUCTS = PRODUCTS.map(p => {
        if(Number(p.id) === Number(id)) p.status = res.status;
        return p;
      });
      render();
    } else {
      showMsg(false, res.message || 'Failed to update status.');
    }
  }).fail(function(){
    showMsg(false, 'Server error while updating status.');
  });
});

$('#search').on('input', render);
$('#statusFilter').on('change', render);
$('#btnReload').on('click', loadProducts);

$(loadProducts);
</script>

</body>
</html>

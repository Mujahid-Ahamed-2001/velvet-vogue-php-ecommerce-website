<?php
// footer.php
$year = date("Y");
?>
<footer class="site-footer">
  <div class="footer-wrap">
    
    <!-- BRAND -->
    <div class="footer-col">
      <h4>Velvet Vogue</h4>
      <p class="muted">
        Trendy casual and formal wear designed for young adults who express
        their identity through fashion.
      </p>
    </div>

    <!-- NAVIGATION -->
    <div class="footer-col">
      <h4>Explore</h4>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="shop.php">Shop</a></li>
        <li><a href="cart.php">Cart</a></li>
        <li><a href="profile.php">My Account</a></li>
      </ul>
    </div>

    <!-- SUPPORT -->
    <div class="footer-col">
      <h4>Support</h4>
      <ul>
        <li><a href="contact.php">Contact Us</a></li>
        <li><a href="#">Delivery Information</a></li>
        <li><a href="#">Returns & Exchanges</a></li>
        <li><a href="#">FAQs</a></li>
      </ul>
    </div>

    <!-- LEGAL -->
    <div class="footer-col">
      <h4>Legal</h4>
      <ul>
        <li><a href="#">Privacy Policy</a></li>
        <li><a href="#">Terms & Conditions</a></li>
      </ul>
    </div>

  </div>

  <div class="footer-bottom">
    © <?php echo $year; ?> Velvet Vogue. All rights reserved.
    <span class="muted"> | e-commerce website</span>
  </div>
</footer>

<style>
/* Footer styles (kept here for easy inclusion) */
.site-footer{
  margin-top:32px;
  background:#111;
  color:#fff;
  width: 100%;
}
.footer-wrap{
  max-width:1100px;
  margin:0 auto;
  padding:26px 14px;
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:20px;
}
.footer-col h4{
  margin:0 0 10px;
  font-size:16px;
}
.footer-col p{
  margin:0;
  line-height:1.5;
}
.footer-col ul{
  list-style:none;
  padding:0;
  margin:0;
}
.footer-col li{
  margin:6px 0;
}
.footer-col a{
  color:#ddd;
  text-decoration:none;
  font-size:14px;
}
.footer-col a:hover{
  color:#fff;
  text-decoration:underline;
}
.footer-bottom{
  border-top:1px solid #222;
  padding:12px 14px;
  text-align:center;
  font-size:13px;
  color:#bbb;
}

/* Responsive */
@media (max-width:900px){
  .footer-wrap{
    grid-template-columns:repeat(2,1fr);
  }
}
@media (max-width:520px){
  .footer-wrap{
    grid-template-columns:1fr;
  }
}
</style>

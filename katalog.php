<?php
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'db_lapina';
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $user, $pass, $db);

$produk_arr = [];
if (!$conn->connect_error) {
    $res = $conn->query("SELECT * FROM produk");
    while($res && $row = $res->fetch_assoc()) { $produk_arr[] = $row; }
}

// Cek apakah ada request untuk menampilkan detail produk tertentu
$detail_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$detail_prod = null;
if ($detail_id) {
    foreach($produk_arr as $p) {
        if($p['id_produk'] == $detail_id) { $detail_prod = $p; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Katalog La-Pina</title>
  <link rel="icon" href="img/logo.jpeg" type="image/jpeg">
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <!-- UI SAMA PERSIS KAYA INDEX.PHP BEB -->
  <style>
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --text-mid: #8A6D5E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px; display: flex; flex-direction: column; min-height: 100vh;}
    h1, h2, h3, h4, .nav-logo { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); }
    nav { position: fixed; top: 0; left: 0; right: 0; z-index: 100; display: flex; justify-content: space-between; padding: 1rem 5%; background: var(--cream); border-bottom: 3px solid var(--brown-outline); }
    .nav-logo { font-size: 2.2rem; font-weight: 700; color: var(--white); text-decoration: none; text-shadow: -2px -2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline); }
    .nav-logo span { color: var(--yellow); }
    .nav-links { display: flex; gap: 2rem; align-items: center; }
    .nav-links a { text-decoration: none; font-weight: 700; color: var(--brown-outline); text-transform: uppercase; font-family: 'Fredoka'; }
    .nav-cta { background: var(--yellow); padding: 0.6rem 1.5rem; border-radius: 50px; border: 3px solid var(--brown-outline); box-shadow: 3px 3px 0 var(--brown-outline); }
    .nav-cart-wrapper { position: relative; font-size: 1.8rem; text-decoration: none; display: flex;}
    .cart-badge { position: absolute; top: -5px; right: -8px; background: var(--danger); color: white; font-size: 0.7rem; font-family: 'Fredoka'; width: 22px; height: 22px; border-radius: 50%; border: 2px solid var(--brown-outline); display: none; align-items: center; justify-content: center; }
    
    .btn-primary { background: var(--green); color: var(--white); padding: 0.8rem 2rem; border-radius: 50px; font-size: 1.1rem; font-weight: 700; border: 3px solid var(--brown-outline); cursor: pointer; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline); border:none; display:inline-block; text-decoration:none;}
    .btn-outline { background: var(--white); color: var(--brown-outline); padding: 0.5rem 1rem; border-radius: 12px; font-weight: bold; border: 3px solid var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block; box-shadow: 2px 2px 0 var(--brown-outline); font-family: 'Fredoka', sans-serif;}

    .section-pad { padding: 8rem 5% 5rem; flex: 1; }
    .section-label { font-size: 1rem; font-weight: 700; text-transform: uppercase; color: var(--pink-accent); margin-bottom: 0.5rem; font-family: 'Fredoka'; letter-spacing: 2px; text-shadow: 1px 1px 0 var(--brown-outline);}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 2rem; text-align: center;}
    .section-title-dark em { font-style: normal; color: var(--yellow); text-shadow: 2px 2px 0 var(--brown-outline); }

    .produk-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 2rem; padding: 1rem; }
    .produk-card { background: var(--white); border-radius: 30px; overflow: hidden; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); cursor: pointer; display: flex; flex-direction: column; text-decoration: none; color: var(--text-dark);}
    .produk-card:hover { transform: translate(-4px, -4px); box-shadow: 12px 12px 0 var(--pink-accent); }
    .produk-img { height: 200px; display: flex; align-items: center; justify-content: center; font-size: 6rem; position: relative; border-bottom: 4px solid var(--brown-outline); overflow: hidden;}
    .produk-img-actual { width: 100%; height: 100%; object-fit: cover; }
    .produk-tag { position: absolute; top: 12px; left: 12px; background: var(--yellow); color: var(--brown-outline); font-size: 0.8rem; padding: 0.4rem 0.8rem; border-radius: 50px; font-weight: 700; border: 2px solid var(--brown-outline); font-family: 'Fredoka'; box-shadow: 2px 2px 0 var(--brown-outline); transform: rotate(-5deg); z-index: 2; }
    .produk-tag.new { background: var(--pink-accent); color: white; text-shadow: 1px 1px 0 var(--brown-outline);}
    .produk-info { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; }
    .produk-footer { display: flex; justify-content: space-between; align-items: center; margin-top: auto;}
    .produk-price { font-weight: 800; color: var(--green); font-size: 1.4rem; text-shadow: 1px 1px 0 var(--brown-outline); }
    .btn-cart-add { background: var(--yellow); color: var(--brown-outline); border: 3px solid var(--brown-outline); width: 45px; height: 45px; border-radius: 50%; font-size: 1.2rem; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 2px 2px 0 var(--brown-outline); transition: all 0.2s; }
    .btn-cart-add:hover:not(:disabled) { background: var(--green); color: white; transform: scale(1.1) rotate(10deg); }

    .detail-container-wrapper { display: flex; gap: 3rem; background: var(--white); padding: 3rem; border-radius: 40px; border: 4px solid var(--brown-outline); box-shadow: 12px 12px 0 var(--pink-accent); flex-wrap: wrap; margin-top:1rem;}
    .detail-img { flex: 1; min-width: 300px; height: 400px; border-radius: 30px; border: 4px solid var(--brown-outline); display: flex; align-items: center; justify-content: center; font-size: 10rem; overflow: hidden; background: var(--cream);}
    .detail-img-actual { width: 100%; height: 100%; object-fit: cover; }
    .detail-info { flex: 1; min-width: 300px; }
    .detail-info .price { font-size: 2.5rem; font-weight: 700; color: var(--white); text-shadow: 2px 2px 0 var(--brown-outline); background: var(--green); display: inline-block; padding: 0.2rem 1.2rem; border-radius: 20px; border: 3px solid var(--brown-outline); margin-bottom: 1.5rem; transform: rotate(-2deg); }

    /* ── FOOTER CSS ASLI (PERSIS KAYAK INDEX.PHP) ── */
    footer { background: var(--brown-outline); color: var(--cream); padding: 4rem 5% 2rem; margin-top: auto; border-top: 6px solid var(--yellow); }
    .footer-top { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 3rem; margin-bottom: 3rem; padding-bottom: 2rem; border-bottom: 2px dashed rgba(255,255,255,0.2); }
    .footer-brand .nav-logo { font-size: 2rem; display: block; margin-bottom: 1rem; color: var(--white); text-shadow: none; text-decoration: none;}
    .footer-brand p { font-size: 1rem; line-height: 1.6; max-width: 250px; font-weight: 600;}
    .footer-col h5 { font-size: 1.1rem; text-transform: uppercase; color: var(--yellow); margin-bottom: 1.2rem; font-family: 'Fredoka', sans-serif;}
    .footer-col ul { list-style: none; }
    .footer-col ul li { margin-bottom: 0.8rem; }
    .footer-col ul li a { color: var(--cream); text-decoration: none; font-size: 1rem; transition: color 0.2s; cursor: pointer; font-weight: 600;}
    .footer-col ul li a:hover { color: var(--pink-accent); padding-left: 5px; }
    .footer-bottom { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; font-weight: 600; font-size: 0.9rem;}
  </style>
</head>
<body>

  <nav>
    <a href="index.php" class="nav-logo" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
      <img src="img/logo.jpeg" alt="Logo La-Pina" style="width: 45px; height: 45px; border-radius: 50%; border: 3px solid var(--brown-outline); object-fit: cover; background: var(--white);">
      La<span>-Pina</span>
    </a>
    <div class="nav-links">
      <a href="index.php#inovasi">Inovasi Nanas</a>
      <a href="index.php#tim">Tim Kami</a>
      <a href="keranjang.php" class="nav-cart-wrapper">
        <span class="nav-cart-icon">🛒</span><span id="cart-badge" class="cart-badge">0</span>
      </a>
      <a href="katalog.php" class="nav-cta">Belanja</a>
    </div>
  </nav>

  <main class="section-pad">
    <?php if ($detail_prod): $is_sold = $detail_prod['stok'] <= 0; ?>
      <!-- TAMPILAN DETAIL PRODUK (MUNCUL KALAU DI-KLIK) -->
      <a href="katalog.php" class="btn-outline">⬅ Balik Milih Menu</a>
      <div class="detail-container-wrapper" style="<?= $is_sold ? 'filter: grayscale(0.2);' : '' ?>">
        <div class="detail-img" style="<?= $detail_prod['foto_produk'] ? '' : $detail_prod['bg_style'] ?>">
          <?= $detail_prod['foto_produk'] ? '<img src="'.htmlspecialchars($detail_prod['foto_produk']).'" class="detail-img-actual">' : htmlspecialchars($detail_prod['emoji']) ?>
        </div>
        <div class="detail-info">
          <h2 style="font-size: 3rem; margin-bottom: 0.5rem; font-family:'Fredoka', sans-serif; color:var(--brown-outline);"><?= htmlspecialchars($detail_prod['nama_produk']) ?></h2>
          <div class="price">Rp <?= number_format($detail_prod['harga'], 0, ',', '.') ?></div>
          <p style="font-weight: 600; font-size: 1.1rem; margin-bottom: 2rem; line-height: 1.8; color:var(--text-dark);"><?= htmlspecialchars($detail_prod['deskripsi']) ?></p>
          
          <button onclick="addToCart(<?= htmlspecialchars(json_encode($detail_prod)) ?>, this)" class="btn-primary" style="width: 100%; font-size: 1.2rem; padding: 1.2rem;" <?= $is_sold ? 'disabled style="background:var(--danger);"' : '' ?>>
            <?= $is_sold ? '❌ Yah, Lagi Habis! 😭' : '🛒 Sikat Masukin Keranjang!' ?>
          </button>
        </div>
      </div>

    <?php else: ?>
      <!-- TAMPILAN SEMUA KATALOG (DEFAULT) -->
      <p class="section-label" style="text-align: center;">Waktunya Jajan</p>
      <h2 class="section-title-dark">Semua Varian <em>La-Pina</em></h2>
      <div class="produk-grid">
        <?php if(empty($produk_arr)): ?>
          <div style="width: 100%; grid-column: 1/-1; text-align:center; padding: 3rem; background: var(--white); border: 3px dashed var(--brown-outline); border-radius: 30px;"><p style="font-weight:700; color:var(--text-mid); font-size: 1.2rem;">Belum ada menu yang dirilis nih beb. Tunggu admin ya! 🛒</p></div>
        <?php else: ?>
          <?php foreach($produk_arr as $p): $is_sold = $p['stok'] <= 0; ?>
          <a href="?id=<?= $p['id_produk'] ?>" class="produk-card" style="<?= $is_sold ? 'opacity:0.8; filter:grayscale(0.5);' : '' ?>">
            <div class="produk-img" style="<?= $p['foto_produk'] ? '' : $p['bg_style'] ?>">
              <?= $p['foto_produk'] ? '<img src="'.htmlspecialchars($p['foto_produk']).'" class="produk-img-actual">' : $p['emoji'] ?>
              <?php if($is_sold): ?><span class="produk-tag" style="background:var(--danger); color:white;">Habis 😭</span>
              <?php elseif($p['tag']): ?><span class="produk-tag <?= $p['tag_class']=='new'?'new':'' ?>"><?= $p['tag'] ?></span><?php endif; ?>
            </div>
            <div class="produk-info">
              <h4 style="font-size:1.4rem; color:var(--brown-outline); margin-bottom:0.5rem; line-height:1.2; font-family:'Fredoka', sans-serif;"><?= $p['nama_produk'] ?></h4>
              <p style="font-size:0.95rem; color:var(--text-mid); font-weight:600; flex-grow:1;"><?= $p['deskripsi'] ?></p>
              <div class="produk-footer">
                <span class="produk-price">Rp <?= number_format($p['harga'],0,',','.') ?></span>
                <button class="btn-cart-add" onclick="event.preventDefault(); addToCart(<?= htmlspecialchars(json_encode($p)) ?>, this)" <?= $is_sold ? 'disabled style="background:#ccc;"' : '' ?>><?= $is_sold ? '❌' : '➕' ?></button>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>

  <footer id="store-footer">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="index.php" class="nav-logo" style="text-decoration:none; display: flex; align-items: center; gap: 10px;">
          <img src="img/logo.jpeg" alt="Logo La-Pina" style="width: 50px; height: 50px; border-radius: 50%; border: 3px solid var(--brown-outline); object-fit: cover; background: var(--white);">
          La<span>-Pina</span> ✨
        </a>
        <p>Proyek Inovasi Olahan Kulit Nanas menjadi Nata de Pina sebagai upaya menuju lingkungan Zero Waste yang dikemas dengan ceria!</p>
      </div>
      <div class="footer-col">
        <h5>Etalase Gemes</h5>
        <ul>
          <?php if(empty($produk_arr)): ?>
            <li><a href="katalog.php">Menu Segera Hadir ⏳</a></li>
          <?php else: ?>
            <?php foreach(array_slice($produk_arr, 0, 4) as $p): ?>
            <li><a href="katalog.php?id=<?= $p['id_produk'] ?>"><?= htmlspecialchars($p['emoji']) ?> <?= htmlspecialchars($p['nama_produk']) ?></a></li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Pusat Bantuan</h5>
        <ul>
          <li><a href="index.php#inovasi">Misi Zero Waste</a></li>
          <li><a href="index.php#tim">Tim Inovator</a></li>
          <li><a href="admin/login_admin.php">Masuk Dapur (Admin)</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Main Bareng Yuk!</h5>
        <ul>
          <li><a href="https://wa.me/628979162404?text=Halo%20Admin%20La-Pina!%20Aku%20mau%20jajan%20dong~" target="_blank">📱 Chat via WA</a></li>
          <li><a href="https://www.instagram.com/nata_de_pina?igsh=MWhodXNwdmtpcWFhcA==" target="_blank">📸 Kepoin Instagram</a></li>
          <li><a href="https://maps.app.goo.gl/8xysC4G6w3hSpkPo6" target="_blank">📍 Institut Bisnis dan Teknologi Pelita Indonesia, Pekanbaru</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© 2026 La-Pina Nata De Pina. All rights reserved.</p>
      <p>Made with 🍍 + ♻️ + 💛 by Tim Inovator La-Pina</p>
    </div>
  </footer>

  <script>
    // Navbar scroll effect
    window.addEventListener('scroll', () => {
      const nav = document.getElementById('store-navbar');
      if(nav) nav.classList.toggle('scrolled', window.scrollY > 30);
    });

    // Memori Keranjang (Biar keranjang nggak hilang pas ganti halaman)
    let cart = JSON.parse(localStorage.getItem('lapina_cart')) || [];
    
    function updateCartBadge() {
      const badge = document.getElementById('cart-badge');
      const total = cart.reduce((sum, item) => sum + item.qty, 0);
      if (total > 0) { badge.innerText = total; badge.style.display = 'flex'; } 
      else { badge.style.display = 'none'; }
    }
    window.onload = updateCartBadge;

    function addToCart(product, btn) {
      if (product.stok <= 0) { alert("Yah beb, lagi habis!"); return; }
      // Samakan property sesuai tabel db biar keranjang bisa di proses
      const pId = product.id_produk;
      const existing = cart.find(c => c.id_produk === pId);
      if(existing) { existing.qty += 1; } else { cart.push({ ...product, qty: 1 }); }
      
      localStorage.setItem('lapina_cart', JSON.stringify(cart));
      updateCartBadge();
      
      const oldTxt = btn.innerText; btn.innerText = '✔'; btn.style.background = 'var(--green)'; btn.style.color = 'white';
      setTimeout(() => { btn.innerText = oldTxt; btn.style.background = ''; btn.style.color = ''; }, 800);
    }
  </script>
</body>
</html>
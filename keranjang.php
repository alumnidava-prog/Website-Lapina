<?php
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'db_lapina';
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $user, $pass, $db);
$db_connected = !$conn->connect_error;

// PROSES CHECKOUT DARI JS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    header('Content-Type: application/json');
    if (!$db_connected) { echo json_encode(['status' => 'error', 'message' => 'Database error']); exit; }

    $nama = $conn->real_escape_string($_POST['name']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $alamat = $conn->real_escape_string($_POST['address']);
    $metode = $conn->real_escape_string($_POST['payment']);
    $total = (int)$_POST['total'];
    $cart = json_decode($_POST['cart'], true);
    
    $id_pesanan = 'ORD-' . rand(1000, 9999);
    
    $bukti_tf = '';
    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['proof']['name']);
        $bukti_tf = 'uploads/' . $fileName;
        move_uploaded_file($_FILES['proof']['tmp_name'], $bukti_tf);
    }

    $sql = "INSERT INTO pesanan (id_pesanan, nama_pembeli, no_wa, alamat_kirim, metode_bayar, total_bayar, bukti_transfer, status_pesanan) VALUES ('$id_pesanan', '$nama', '$phone', '$alamat', '$metode', $total, '$bukti_tf', 'Menunggu')";
    if ($conn->query($sql)) {
        foreach ($cart as $item) {
            $id_prod = (int)$item['id_produk']; $qty = (int)$item['qty']; $sub = $item['harga'] * $qty;
            $conn->query("INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah_beli, subtotal) VALUES ('$id_pesanan', $id_prod, $qty, $sub)");
            // Kurangi stok produk
            $conn->query("UPDATE produk SET stok = GREATEST(stok - $qty, 0) WHERE id_produk = $id_prod");
        }
        echo json_encode(['status' => 'success', 'message' => "Pesanan masuk! stand by untuk konfir Melalui Wa ya Kaka $nama! 🛵💨"]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal input pesanan.']);
    }
    exit;
}

$bank_arr = [];
$produk_arr = [];
if ($db_connected) {
    // Tarik data Bank
    $res_bank = $conn->query("SELECT * FROM rekening_bank WHERE status_aktif = 1");
    while($res_bank && $row = $res_bank->fetch_assoc()) { $bank_arr[] = $row; }
    
    // Tarik data Menu untuk Footer Dinamis
    $res_produk = $conn->query("SELECT * FROM produk LIMIT 4");
    while($res_produk && $row = $res_produk->fetch_assoc()) { 
        $produk_arr[] = $row; 
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Keranjang Jajan - La-Pina</title>
  <!-- Menambahkan Logo di Tab Browser Beb! -->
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
    
    .section-pad { padding: 8rem 5% 5rem; flex: 1; }
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); text-align: center; margin-bottom: 2rem;}
    .section-title-dark em { font-style: normal; color: var(--yellow); text-shadow: 2px 2px 0 var(--brown-outline); }
    
    .card-ui { background: var(--white); border-radius: 30px; padding: 2.5rem; border: 4px solid var(--brown-outline); box-shadow: 10px 10px 0 var(--green-light); max-width: 900px; margin: 0 auto; }
    .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 1.5rem 0; border-bottom: 3px dashed var(--yellow); flex-wrap: wrap; gap: 1rem;}
    .cart-item-info { display: flex; gap: 1.5rem; align-items: center; }
    .cart-item-emoji { width: 80px; height: 80px; border-radius: 20px; border: 3px solid var(--brown-outline); display: flex; align-items: center; justify-content: center; font-size: 3rem; background: var(--cream); box-shadow: 4px 4px 0 var(--brown-outline); overflow: hidden;}
    .cart-item-text h4 { font-size: 1.3rem; margin-bottom: 0.2rem; font-family: 'Fredoka', sans-serif; color: var(--brown-outline);}
    .cart-item-text p { color: var(--text-mid); font-weight: 700;}
    .cart-item-action { text-align: right; }
    .cart-item-action h5 { color: var(--green); font-size: 1.4rem; margin-bottom: 0.5rem; text-shadow: 1px 1px 0 var(--brown-outline);}
    
    /* Tombol Plus Minus QTY */
    .btn-qty { background: var(--yellow-light); color: var(--brown-outline); border: 2px solid var(--brown-outline); border-radius: 8px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; font-weight: bold; cursor: pointer; transition: 0.2s; font-family: 'Fredoka', sans-serif; font-size: 1.2rem;}
    .btn-qty:hover { background: var(--yellow); transform: scale(1.1); box-shadow: 2px 2px 0 var(--brown-outline);}
    .btn-qty:active { transform: scale(0.95); }

    .btn-primary { background: var(--green); color: var(--white); padding: 1rem 2rem; border-radius: 50px; font-size: 1.2rem; font-weight: 700; border: 3px solid var(--brown-outline); cursor: pointer; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline); font-family: 'Fredoka', sans-serif; display:inline-block; text-decoration:none;}
    .btn-remove { background: var(--danger); color: white; padding: 0.3rem 0.8rem; border-radius: 12px; font-weight: bold; border: 2px solid var(--brown-outline); cursor: pointer; font-family: 'Fredoka'; box-shadow: 2px 2px 0 var(--brown-outline);}
    
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-weight: 700; font-family: 'Fredoka'; color: var(--brown-outline); margin-bottom: 0.5rem; }
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand'; font-weight: 600; font-size: 1rem; }
    .file-upload-wrapper { position: relative; overflow: hidden; display: inline-block; width: 100%; }
    .file-upload-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; }
    .btn-upload { background: var(--yellow-light); border: 3px dashed var(--brown-outline); padding: 1.2rem; border-radius: 15px; text-align: center; font-weight: 600; cursor: pointer; display: block; }
    .payment-info-box { background: var(--cream); border: 3px dashed var(--green); border-radius: 20px; padding: 1.5rem; margin-top: 1rem; text-align: center; display: none; }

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

  <nav id="store-navbar">
    <a href="index.php" class="nav-logo">La<span>-Pina</span></a>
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
    <!-- VIEW KERANJANG -->
    <div id="view-cart">
      <h2 class="section-title-dark">Keranjang <em>Jajan</em> Kamu 🛍️</h2>
      <div class="card-ui">
        <div id="cart-container"></div>
        <div id="cart-summary" style="display:none; background:var(--yellow-light); padding:1.5rem 2rem; border-radius:20px; margin-top:1.5rem; border:3px solid var(--brown-outline); box-shadow:4px 4px 0 var(--brown-outline); justify-content:space-between; align-items:center; flex-wrap: wrap; gap: 1rem;">
          <div><p style="font-weight:700; font-family:'Fredoka'; color:var(--brown-outline);">Total Tagihan:</p><h3 id="cart-total" style="font-size:1.8rem; color:var(--green); text-shadow:1px 1px 0 var(--brown-outline);">Rp 0</h3></div>
          <button onclick="lanjutCheckout()" class="btn-primary">Bayar Sekarang! 💸</button>
        </div>
      </div>
    </div>

    <!-- VIEW CHECKOUT (Disembunyikan dlu pakai JS) -->
    <div id="view-checkout" style="display:none;">
      <h2 class="section-title-dark">Isi Alamat & <em>Bayar!</em> 📝</h2>
      <div class="card-ui" style="max-width:700px; margin:0 auto;">
        <button type="button" onclick="batalCheckout()" style="background:var(--white); border:3px solid var(--brown-outline); color:var(--brown-outline); cursor:pointer; margin-bottom: 1.5rem; font-family:'Fredoka', sans-serif; font-size:1rem; padding: 0.5rem 1rem; border-radius: 12px; font-weight: bold; box-shadow: 2px 2px 0 var(--brown-outline);">
          ⬅ Balik ke Keranjang
        </button>
        <form onsubmit="prosesCheckout(event)">
          <div class="form-group"><label>Nama Kamu Siapa?</label><input type="text" id="chk-name" class="form-control" required placeholder="Cth: Caca Anak Senja"></div>
          <div class="form-group"><label>Nomor WhatsApp</label><input type="tel" id="chk-phone" class="form-control" required placeholder="08xx-xxxx-xxxx"></div>
          <div class="form-group"><label>Alamat Pengiriman</label><textarea id="chk-address" class="form-control" rows="3" required placeholder="Jalan Manggis No. 123..."></textarea></div>
          
          <div class="form-group"><label>Pilih Metode Pembayaran</label>
            <select id="chk-payment" class="form-control" onchange="ubahPembayaran()" required>
              <option value="" disabled selected>-- Pilih Cara Bayar --</option>
              <?php foreach($bank_arr as $b): ?>
              <option value="<?= htmlspecialchars($b['nama_bank']) ?>"><?= htmlspecialchars($b['nama_bank']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div id="info-bank" class="payment-info-box"></div>
          
          <div id="upload-box" class="form-group" style="display: none; margin-top: 1.5rem;">
            <label>Upload Struk / Screenshot 🧾</label>
            <div class="file-upload-wrapper">
              <div class="btn-upload" id="upload-text" style="background:var(--pink-accent); color:white;">📁 Pilih Foto Struk</div>
              <input type="file" id="chk-proof" accept="image/*" onchange="document.getElementById('upload-text').innerText='✅ Siap Dikirim: '+this.files[0].name">
            </div>
          </div>

          <button type="submit" id="btn-submit" class="btn-primary" style="width:100%; margin-top:2rem; font-size: 1.3rem; padding: 1.2rem;">Kirim Pesanan! 🚀</button>
        </form>
      </div>
    </div>
  </main>

  <footer id="store-footer">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="index.php" class="nav-logo" style="text-decoration:none;">La<span>-Pina</span> ✨</a>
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

    let cart = JSON.parse(localStorage.getItem('lapina_cart')) || [];
    const banks = <?= json_encode($bank_arr) ?>;

    function renderCart() {
      const container = document.getElementById('cart-container');
      if (cart.length === 0) {
        container.innerHTML = `<div style="text-align:center; padding: 4rem 0;"><span style="font-size:5rem; filter:grayscale(1); opacity:0.5;">🛒</span><p style="font-weight:700; margin-bottom:2rem; font-size:1.2rem; color:var(--text-mid);">Keranjang kosong krik-krik...</p><a href="katalog.php" class="btn-primary">Jajan Dulu Yuk!</a></div>`;
        document.getElementById('cart-summary').style.display = 'none';
        return;
      }
      let total = 0;
      container.innerHTML = cart.map((item, i) => {
        const sub = item.harga * item.qty; total += sub;
        const img = item.foto_produk ? `<img src="${item.foto_produk}" style="width:100%; height:100%; object-fit:cover;">` : item.emoji;
        return `
          <div class="cart-item">
            <div class="cart-item-info">
              <div class="cart-item-emoji" style="${item.foto_produk ? '' : item.bg_style}">${img}</div>
              <div class="cart-item-text">
                <h4>${item.nama_produk}</h4>
                <p style="color:var(--green); font-weight:bold; margin-bottom: 0.5rem;">Rp ${item.harga.toLocaleString('id-ID')}</p>
                <div style="display:flex; align-items:center; gap: 10px;">
                  <button type="button" class="btn-qty" onclick="kurangQty(${i})">-</button>
                  <span style="font-weight:700; font-size:1.1rem; color:var(--brown-outline);">${item.qty}</span>
                  <button type="button" class="btn-qty" onclick="tambahQty(${i})">+</button>
                </div>
              </div>
            </div>
            <div class="cart-item-action">
              <h5>Rp ${sub.toLocaleString('id-ID')}</h5>
              <button onclick="hapus(${i})" class="btn-remove">✖ Hapus</button>
            </div>
          </div>`;
      }).join('');
      document.getElementById('cart-total').innerText = 'Rp ' + total.toLocaleString('id-ID');
      document.getElementById('cart-summary').style.display = 'flex';
    }

    function tambahQty(i) {
      // Cek apakah kuantitas di keranjang masih lebih kecil dari stok yang ada di database
      if (cart[i].qty < cart[i].stok) {
        cart[i].qty += 1;
        localStorage.setItem('lapina_cart', JSON.stringify(cart));
        updateCartBadge();
        renderCart();
      } else {
        alert('Maaf beb, stok ' + cart[i].nama_produk + ' sisa ' + cart[i].stok + ' aja nih 🥺');
      }
    }

    function kurangQty(i) {
      if (cart[i].qty > 1) {
        cart[i].qty -= 1;
        localStorage.setItem('lapina_cart', JSON.stringify(cart));
        updateCartBadge();
        renderCart();
      } else {
        // Kalau QTY = 1 dan dikurangin lagi, konfirmasi untuk dihapus
        if(confirm('Yakin mau hapus produk ini dari keranjang?')) {
          hapus(i);
        }
      }
    }

    function hapus(i) { 
      cart.splice(i, 1); 
      localStorage.setItem('lapina_cart', JSON.stringify(cart)); 
      updateCartBadge(); 
      renderCart(); 
    }
    
    function updateCartBadge() {
      const badge = document.getElementById('cart-badge');
      const total = cart.reduce((sum, item) => sum + item.qty, 0);
      if (total > 0) { badge.innerText = total; badge.style.display = 'flex'; } else { badge.style.display = 'none'; }
    }
    
    function lanjutCheckout() {
      document.getElementById('view-cart').style.display = 'none';
      document.getElementById('view-checkout').style.display = 'block';
    }
    
    function batalCheckout() {
      document.getElementById('view-checkout').style.display = 'none';
      document.getElementById('view-cart').style.display = 'block';
    }

    function ubahPembayaran() {
      const val = document.getElementById('chk-payment').value;
      const bank = banks.find(b => b.nama_bank === val);
      const info = document.getElementById('info-bank');
      const box = document.getElementById('upload-box');
      
      if(!bank || val.includes('COD') || val.includes('Tempat')) {
        info.style.display = 'none'; box.style.display = 'none';
      } else {
        info.style.display = 'block'; box.style.display = 'block';
        if(bank.gambar_qris) { info.innerHTML = `<h4 style="color:var(--brown-outline); font-size:1.2rem; margin-bottom:0.5rem;">Scan QRIS 📱</h4><img src="${bank.gambar_qris}" style="max-width:200px; border-radius:15px; border:3px solid var(--brown-outline); margin-top:1rem;">`; } 
        else { info.innerHTML = `<h4 style="color:var(--brown-outline); font-size:1.2rem; margin-bottom:0.5rem;">Transfer ke:</h4><h2 style="color:var(--green); font-size:1.5rem;">${bank.nomor_rekening}</h2><p style="font-weight:bold;">a.n ${bank.atas_nama}</p>`; }
      }
    }

    function prosesCheckout(e) {
      e.preventDefault();
      const btn = document.getElementById('btn-submit'); btn.disabled = true; btn.innerText = "Memproses... ⏳";
      const total = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
      
      const fd = new FormData();
      fd.append('action', 'checkout');
      fd.append('name', document.getElementById('chk-name').value);
      fd.append('phone', document.getElementById('chk-phone').value);
      fd.append('address', document.getElementById('chk-address').value);
      fd.append('payment', document.getElementById('chk-payment').value);
      fd.append('total', total);
      fd.append('cart', JSON.stringify(cart));
      if(document.getElementById('chk-proof').files[0]) fd.append('proof', document.getElementById('chk-proof').files[0]);

      fetch('keranjang.php', { method: 'POST', body: fd })
      .then(res => res.json()).then(res => {
        if(res.status === 'success') { alert(res.message); localStorage.removeItem('lapina_cart'); window.location.href = 'index.php'; } 
        else { alert("Gagal beb, coba lagi ya!"); btn.disabled = false; }
      }).catch(err => { alert("Error koneksi!"); btn.disabled = false; });
    }

    window.onload = () => { updateCartBadge(); renderCart(); };
  </script>
</body>
</html>
<?php
session_start();
// Keamanan: Cek apakah admin sudah login, kalau belum lempar ke halaman login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Konek ke database untuk hitung cuan
$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'db_lapina';
$conn = new mysqli($host, $user, $pass, $db);

$pesan_kasir = '';
$pesan_error = '';

// --- PROSES KASIR (PENJUALAN OFFLINE BANYAK ITEM) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kasir'])) {
    $nama_pembeli = $conn->real_escape_string(empty($_POST['nama_pembeli']) ? 'Pelanggan Offline' : $_POST['nama_pembeli']);
    
    // Ambil array qty dari form POS kasir (Format: qty[id_produk] = jumlah)
    $qtys = $_POST['qty'] ?? [];
    $total_bayar = 0;
    $items_to_process = [];
    $stok_aman = true;

    // 1. Validasi stok dan hitung total harga
    foreach ($qtys as $id_produk => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $res_p = $conn->query("SELECT harga, stok, nama_produk FROM produk WHERE id_produk = " . (int)$id_produk);
            if ($res_p && $res_p->num_rows > 0) {
                $prod = $res_p->fetch_assoc();
                if ($prod['stok'] >= $qty) {
                    $subtotal = $prod['harga'] * $qty;
                    $total_bayar += $subtotal;
                    $items_to_process[] = [
                        'id_produk' => (int)$id_produk,
                        'qty'       => $qty,
                        'subtotal'  => $subtotal,
                        'nama'      => $prod['nama_produk']
                    ];
                } else {
                    $stok_aman = false;
                    $pesan_error = "Yah, stok {$prod['nama_produk']} nggak cukup beb! Sisanya tinggal " . $prod['stok'] . " cup.";
                    break;
                }
            }
        }
    }

    // 2. Eksekusi penyimpanan jika data valid
    if (empty($items_to_process) && empty($pesan_error)) {
        $pesan_error = "Belum ada produk yang ditambahin nih beb! Klik tombol (+) dulu ya.";
    } elseif ($stok_aman && !empty($items_to_process)) {
        $id_pesanan = 'OFF-' . rand(1000, 9999); // Kode unik untuk pembelian offline
        
        $sql_order = "INSERT INTO pesanan (id_pesanan, nama_pembeli, no_wa, alamat_kirim, metode_bayar, total_bayar, status_pesanan) 
                      VALUES ('$id_pesanan', '$nama_pembeli', '-', 'Beli Langsung (Offline)', 'Cash (Kasir)', $total_bayar, 'Selesai')";
        
        if ($conn->query($sql_order)) {
            $nama_dibeli = [];
            foreach ($items_to_process as $item) {
                // Masukkan ke detail pesanan
                $conn->query("INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah_beli, subtotal) VALUES ('$id_pesanan', {$item['id_produk']}, {$item['qty']}, {$item['subtotal']})");
                // Kurangi stok
                $conn->query("UPDATE produk SET stok = stok - {$item['qty']} WHERE id_produk = {$item['id_produk']}");
                
                $nama_dibeli[] = "{$item['qty']}x {$item['nama']}";
            }
            $list_dibeli = implode(', ', $nama_dibeli);
            $pesan_kasir = "Yeay! Penjualan sukses ($list_dibeli). Rp " . number_format($total_bayar, 0, ',', '.') . " masuk laci! 💰";
        } else {
            $pesan_error = "Gagal nyatet ke database beb: " . $conn->error;
        }
    }
}

// Siapkan wadah untuk ngitung laporan
$total_uang = 0;
$total_order = 0;
$total_cup = 0;

if (!$conn->connect_error) {
    // Cari semua pesanan yang udah selesai
    $res = $conn->query("SELECT * FROM pesanan WHERE status_pesanan = 'Selesai'");
    if ($res) {
        $total_order = $res->num_rows; // Hitung jumlah baris orderan
        while ($row = $res->fetch_assoc()) {
            $total_uang += $row['total_bayar']; // Tambahin total bayar
            
            // Hitung cup laku dari rincian belanja per order
            $id_pesanan = $row['id_pesanan'];
            $res_detail = $conn->query("SELECT SUM(jumlah_beli) as qty FROM detail_pesanan WHERE id_pesanan = '$id_pesanan'");
            if ($res_detail && $row_detail = $res_detail->fetch_assoc()) {
                $total_cup += (int)$row_detail['qty']; // Tambahin total cup
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - La-Pina</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    /* CSS Khusus Tema Admin */
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); }
    h2, h3, em { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); }
    em { font-style: normal; color: var(--yellow); text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline); }
    a { text-decoration: none; }
    
    /* Animasi Logo Goyang */
    @keyframes bounce { 0%, 100% {transform: translateY(0);} 50% {transform: translateY(-8px);} }
    .logo-bounce { animation: bounce 3s ease-in-out infinite; }

    /* Layout Admin */
    .admin-layout { display: flex; min-height: 100vh; }
    
    /* Styling Sidebar */
    .admin-sidebar { width: 280px; background: var(--green); color: white; padding: 2rem; display: flex; flex-direction: column; gap: 1rem; border-right: 4px solid var(--brown-outline); z-index: 10; position: sticky; top: 0; height: 100vh;}
    .admin-nav-btn { background: var(--white); border: 3px solid var(--brown-outline); color: var(--brown-outline); padding: 1rem 1.2rem; font-size: 1.1rem; cursor: pointer; border-radius: 16px; transition: all 0.2s; font-family: 'Fredoka', sans-serif; font-weight: 600; box-shadow: 3px 3px 0 var(--brown-outline); display: block;}
    .admin-nav-btn:hover, .admin-nav-btn.active { background: var(--yellow); transform: translate(-2px, -2px); box-shadow: 5px 5px 0 var(--brown-outline); }
    .admin-nav-btn.logout { background: var(--danger); color: white; margin-top: auto; text-align: center; }
    
    /* Konten Kanan */
    .admin-content { flex: 1; padding: 3rem; overflow-y: auto; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px;}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 2rem;}
    
    /* Kotak Cuan */
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem; }
    .stat-box { background: white; padding: 1.8rem; border-radius: 20px; border: 3px solid var(--brown-outline); box-shadow: 6px 6px 0 var(--pink-accent); text-align: center;}
    .stat-box p { color: var(--brown-outline); font-size: 1rem; margin-bottom: 0.5rem; font-family: 'Fredoka', sans-serif; font-weight: 600;}
    .stat-box h3 { color: var(--green); font-size: 2.5rem; text-shadow: 1px 1px 0 var(--brown-outline);}

    /* POS Kasir Cepat */
    .card-form { background: var(--white); border-radius: 30px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--yellow); margin-bottom: 3rem; }
    
    /* CSS Grid Untuk Menu Kasir Visual (DIBIKIN LEBIH GEDE) */
    .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
    .pos-card { background: white; border: 3px solid var(--brown-outline); border-radius: 20px; padding: 1.5rem; text-align: center; box-shadow: 4px 4px 0 var(--brown-outline); transition: 0.2s; }
    .pos-card:hover { transform: translateY(-5px); box-shadow: 6px 6px 0 var(--pink-accent); }
    .pos-card.empty { opacity: 0.6; filter: grayscale(0.8); pointer-events: none; box-shadow: none; border-style: dashed; }
    /* Gambar lebih besar */
    .pos-img { height: 160px; border-radius: 15px; border: 3px solid var(--brown-outline); margin-bottom: 1.2rem; display: flex; align-items: center; justify-content: center; font-size: 6rem; overflow: hidden; background: var(--cream);}
    .pos-img img { width: 100%; height: 100%; object-fit: cover; }
    .pos-card h4 { font-size: 1.3rem; color: var(--brown-outline); margin-bottom: 0.3rem; line-height: 1.2; }
    .pos-price { font-weight: 800; color: var(--green); font-size: 1.2rem; margin-bottom: 0.3rem;}
    .pos-stok { font-size: 0.9rem; color: var(--text-mid); font-weight: 700; margin-bottom: 1.2rem;}
    
    /* Tombol Plus Minus QTY */
    .pos-qty-control { display: flex; align-items: center; justify-content: center; gap: 0.8rem; }
    .btn-qty { background: var(--yellow-light); border: 2px solid var(--brown-outline); border-radius: 10px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-weight: bold; cursor: pointer; transition: 0.2s; font-family: 'Fredoka', sans-serif; font-size: 1.5rem; color: var(--brown-outline);}
    .btn-qty:hover { background: var(--yellow); transform: scale(1.1); box-shadow: 2px 2px 0 var(--brown-outline);}
    .btn-qty:active { transform: scale(0.9); }
    .input-qty { width: 60px; text-align: center; font-size: 1.3rem; font-weight: bold; border: 2px solid var(--brown-outline); border-radius: 10px; padding: 5px; color: var(--text-dark); background: var(--cream);}

    /* Kalkulator UI */
    .calc-box { background: var(--cream); padding: 1.5rem; border-radius: 20px; border: 3px dashed var(--brown-outline); margin-bottom: 1.5rem; display: flex; flex-wrap: wrap; gap: 2rem; align-items: center; justify-content: space-between; }
    .calc-item { text-align: left; }
    .calc-item span { font-weight: 700; color: var(--text-mid); font-family: 'Fredoka', sans-serif; font-size: 1.1rem; }
    .calc-item h2 { font-size: 2.2rem; margin-top: 0.5rem; text-shadow: 1px 1px 0 var(--brown-outline); }

    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-size: 1.1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1rem; background: white;}
    .form-control:focus { outline: none; box-shadow: 4px 4px 0 var(--brown-outline); }
    
    .btn-submit { background: var(--green); color: var(--white); padding: 1rem 2rem; border-radius: 15px; font-size: 1.3rem; font-weight: 700; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); width: 100%;}
    .btn-submit:hover { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); }
    
    .alert { background: var(--green); color: white; padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline);}
    .alert-danger { background: var(--danger); }

    @media (max-width: 768px) {
      .admin-layout { flex-direction: column; }
      .admin-sidebar { width: 100%; height: auto; position: static; flex-direction: row; flex-wrap: wrap; justify-content: center; padding: 1rem;}
      .admin-nav-btn { font-size: 0.9rem; padding: 0.6rem 1rem;}
    }
  </style>
</head>
<body>

  <div class="admin-layout">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      
      <!-- BANNER SELAMAT DATANG -->
      <div style="background: var(--white); border: 4px solid var(--brown-outline); border-radius: 24px; padding: 2rem; margin-bottom: 3rem; display: flex; align-items: center; gap: 2rem; box-shadow: 8px 8px 0 var(--pink-accent); flex-wrap: wrap;">
        <img src="../img/logo.jpeg" alt="" class="logo-bounce" style="width: 120px; height: 120px;">
        <div>
          <h2 style="margin-bottom: 0.5rem; font-size: 2rem;">Halo,sobat <em>La-Pina!</em> 👋</h2>
          <p style="font-size: 1.1rem; font-weight: 600; color: var(--text-mid);">Semangat pantau orderan dan cuan hari ini ya. Jangan lupa senyum! ✨</p>
        </div>
      </div>

      <?php if ($pesan_kasir): ?>
        <div class="alert"><?= $pesan_kasir ?></div>
      <?php endif; ?>
      <?php if ($pesan_error): ?>
        <div class="alert alert-danger"><?= $pesan_error ?></div>
      <?php endif; ?>

      <h2 class="section-title-dark">Laporan <em>Cuan Hari Ini</em> 💰</h2>
      
      <div class="stats-grid">
        <div class="stat-box">
            <p>Total Uang Masuk 💸</p>
            <h3>Rp <?= number_format($total_uang, 0, ',', '.') ?></h3>
        </div>
        <div class="stat-box">
            <p>Total Order Sukses 📦</p>
            <h3 style="color:var(--yellow);"><?= $total_order ?></h3>
        </div>
        <div class="stat-box">
            <p>Jumlah Cup Terjual 🍍</p>
            <h3 style="color:var(--pink-accent);"><?= $total_cup ?></h3>
        </div>
      </div>

      <!-- FITUR KASIR CEPAT (VISUAL POS) -->
      <div class="card-form">
        <h3 style="margin-bottom: 0.5rem; font-size: 1.8rem;">🛒 Mesin Kasir La-Pina</h3>
        <p style="margin-bottom: 2rem; font-weight: 600; color: var(--text-mid);">Pilih jajanan yang mau dibeli dengan klik tombol ( + ) dan ( - ) di bawah ini.</p>
        
        <form method="POST" action="">
          <div class="pos-grid">
            <?php
            $res_prod = $conn->query("SELECT * FROM produk");
            if ($res_prod && $res_prod->num_rows > 0) {
                while ($p = $res_prod->fetch_assoc()) {
                    $is_empty = $p['stok'] <= 0;
                    
                    // Cek apakah ada foto_produk
                    $tampil_foto = '';
                    if (!empty($p['foto_produk'])) {
                        if (strpos($p['foto_produk'], 'http') === 0) {
                            $tampil_foto = "<img src='{$p['foto_produk']}' alt='Menu'>";
                        } else {
                            $tampil_foto = "<img src='../{$p['foto_produk']}' alt='Menu'>";
                        }
                    } else {
                        $tampil_foto = "<span>{$p['emoji']}</span>";
                    }
            ?>
            <div class="pos-card <?= $is_empty ? 'empty' : '' ?>">
              <div class="pos-img" style="<?= $p['foto_produk'] ? '' : $p['bg_style'] ?>">
                 <?= $tampil_foto ?>
              </div>
              <h4><?= htmlspecialchars($p['nama_produk']) ?></h4>
              <p class="pos-price">Rp <?= number_format($p['harga'],0,',','.') ?></p>
              <p class="pos-stok">Sisa Stok: <?= $p['stok'] ?> Cup</p>
              
              <?php if(!$is_empty): ?>
              <div class="pos-qty-control">
                 <button type="button" class="btn-qty" onclick="changeQty(<?= $p['id_produk'] ?>, -1, <?= $p['stok'] ?>)">-</button>
                 <!-- Data-price dipakai untuk kalkulator JS -->
                 <input type="number" name="qty[<?= $p['id_produk'] ?>]" id="qty_<?= $p['id_produk'] ?>" data-price="<?= $p['harga'] ?>" value="0" min="0" max="<?= $p['stok'] ?>" class="input-qty" readonly>
                 <button type="button" class="btn-qty" onclick="changeQty(<?= $p['id_produk'] ?>, 1, <?= $p['stok'] ?>)">+</button>
              </div>
              <?php else: ?>
                 <div style="color:var(--danger); font-weight:bold; margin-top:10px; font-size:1.2rem;">Yah, Habis 😭</div>
              <?php endif; ?>
            </div>
            <?php 
                } 
            } else {
                echo "<p style='grid-column: 1/-1; text-align:center;'>Belum ada produk di etalase nih beb.</p>";
            }
            ?>
          </div>

          <!-- KALKULATOR KEMBALIAN (Full JS, tidak dikirim ke database) -->
          <div class="calc-box">
             <div class="calc-item">
                 <span>Total Belanja:</span>
                 <h2 id="calc-total" data-total="0" style="color: var(--green);">Rp 0</h2>
             </div>
             
             <!-- Input Uang Dibayar (Tidak dipake name="..." biar gak ke-post) -->
             <div class="calc-item" style="flex: 1; min-width: 200px;">
                 <span>Uang Dibayar (Rp):</span>
                 <input type="number" id="calc-cash" class="form-control" placeholder="Cth: 50000" oninput="calculateChange()" style="font-size: 1.5rem; font-weight: bold; margin-top: 0.5rem; text-align: right;">
             </div>

             <div class="calc-item" style="text-align: right;">
                 <span>Kembalian:</span>
                 <h2 id="calc-change" style="color: var(--brown-outline);">Rp 0</h2>
             </div>
          </div>

          <div class="form-group" style="max-width: 500px; margin-top: 2rem;">
            <label>Nama Pembeli (Opsional)</label>
            <input type="text" name="nama_pembeli" class="form-control" placeholder="Cth: Dosen Pembimbing / Teman Kelas">
          </div>
          
          <button type="submit" name="kasir" class="btn-submit">💸 Catat Transaksi Masuk Laci!</button>
        </form>
      </div>
      
    </div>
  </div>

  <script>
    // JS buat tombol (+) dan (-) kasir
    function changeQty(id, delta, maxStok) {
        let input = document.getElementById('qty_' + id);
        let current = parseInt(input.value) || 0;
        let next = current + delta;
        
        if (next < 0) next = 0; // Gak boleh minus
        if (next > maxStok) {
            alert('Stok varian ini cuma sisa ' + maxStok + ' aja beb! 🥺');
            next = maxStok; // Set ke batas max stok
        }
        
        input.value = next;
        
        // Panggil fungsi hitung total stelah qty berubah
        calculateTotal();
    }

    // Fungsi Kalkulator Uang & Kembalian
    function calculateTotal() {
        let total = 0;
        let inputs = document.querySelectorAll('.input-qty');
        
        inputs.forEach(input => {
            let qty = parseInt(input.value) || 0;
            let price = parseInt(input.getAttribute('data-price')) || 0;
            total += qty * price;
        });
        
        // Update teks Total Belanja
        let totalDisplay = document.getElementById('calc-total');
        totalDisplay.innerText = 'Rp ' + total.toLocaleString('id-ID');
        totalDisplay.setAttribute('data-total', total);
        
        // Update juga kembalian kalau-kalau udah ada uang yang diketik
        calculateChange();
    }

    function calculateChange() {
        let total = parseInt(document.getElementById('calc-total').getAttribute('data-total')) || 0;
        let cash = parseInt(document.getElementById('calc-cash').value) || 0;
        let changeEl = document.getElementById('calc-change');
        
        if (cash === 0 && total === 0) {
             changeEl.innerText = 'Rp 0';
             changeEl.style.color = 'var(--brown-outline)';
        } else if (cash < total && cash !== 0) {
             changeEl.innerText = 'Uang Kurang! 😱';
             changeEl.style.color = 'var(--danger)';
             changeEl.style.fontSize = '1.8rem';
        } else {
             let change = cash - total;
             changeEl.innerText = 'Rp ' + change.toLocaleString('id-ID');
             changeEl.style.color = 'var(--pink-accent)';
             changeEl.style.fontSize = '2.2rem';
        }
    }
  </script>
</body>
</html>
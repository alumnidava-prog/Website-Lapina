<?php
session_start();
// Cek akses admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login_admin.php");
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'db_lapina';
$conn = new mysqli($host, $user, $pass, $db);

$pesan = '';

// 1. PROSES HAPUS PRODUK
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    // Opsional: Hapus file foto dari folder juga kalau mau lebih bersih
    $conn->query("DELETE FROM produk WHERE id_produk = $id_hapus");
    $pesan = "Yeay! Produk berhasil dihapus dari etalase! 🗑️";
}

// 2. PROSES TAMBAH PRODUK BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama = $conn->real_escape_string($_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    
    // Proses Upload Foto Produk
    $foto_produk = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        // Bikin nama file unik biar ga tabrakan
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['foto']['name']);
        
        // Simpan foto di folder 'uploads' yang ada di luar folder admin
        $target_path = '../uploads/' . $fileName; 
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
            $foto_produk = 'uploads/' . $fileName; // Path untuk dipanggil di index.php pembeli
        }
    }

    // Default styling biar web depan tetep cute kalau fotonya kosong
    $emoji = '🍍'; 
    $bg_style = 'background: var(--yellow-light);';

    $sql = "INSERT INTO produk (nama_produk, harga, stok, deskripsi, foto_produk, emoji, bg_style) 
            VALUES ('$nama', $harga, $stok, '$deskripsi', '$foto_produk', '$emoji', '$bg_style')";
    
    if ($conn->query($sql)) {
        $pesan = "Asyik! Jajanan baru berhasil ditambah ke etalase! 🎉";
    } else {
        $pesan = "Duh gagal nambahin produk nih beb: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Stok Jajanan - Admin La-Pina</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    /* CSS Tema Admin (Sama dengan Dashboard) */
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --brown-outline: #6B4226; --text-dark: #5C3D2E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); }
    h2, h3, em { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); }
    em { font-style: normal; color: var(--yellow); text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline); }
    a { text-decoration: none; }
    
    .admin-layout { display: flex; min-height: 100vh; }
    .admin-sidebar { width: 280px; background: var(--green); color: white; padding: 2rem; display: flex; flex-direction: column; gap: 1rem; border-right: 4px solid var(--brown-outline); z-index: 10; position: sticky; top: 0; height: 100vh;}
    .admin-sidebar h3 { color: var(--white); margin-bottom: 2rem; font-size: 1.8rem; text-shadow: 2px 2px 0 var(--brown-outline); text-align: center;}
    .admin-nav-btn { background: var(--white); border: 3px solid var(--brown-outline); color: var(--brown-outline); padding: 1rem 1.2rem; font-size: 1.1rem; cursor: pointer; border-radius: 16px; transition: all 0.2s; font-family: 'Fredoka', sans-serif; font-weight: 600; box-shadow: 3px 3px 0 var(--brown-outline); display: block;}
    .admin-nav-btn:hover, .admin-nav-btn.active { background: var(--yellow); transform: translate(-2px, -2px); box-shadow: 5px 5px 0 var(--brown-outline); }
    .admin-nav-btn.logout { background: var(--danger); color: white; margin-top: auto; text-align: center; }
    
    .admin-content { flex: 1; padding: 3rem; overflow-y: auto; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px;}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 1rem;}
    
    /* CSS Khusus Form & Tabel Jajanan */
    .card-form { background: var(--white); border-radius: 30px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--yellow); margin-bottom: 3rem; }
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-size: 1.1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1rem; }
    .form-control:focus { outline: none; background: var(--cream); box-shadow: 4px 4px 0 var(--brown-outline); }
    .btn-submit { background: var(--green); color: var(--white); padding: 1rem 2rem; border-radius: 15px; font-size: 1.2rem; font-weight: 700; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); }
    .btn-submit:hover { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); }
    
    .table-lapina { width: 100%; border-collapse: collapse; background: white; border-radius: 20px; overflow: hidden; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--pink-accent); }
    .table-lapina th { background: var(--yellow); color: var(--brown-outline); padding: 1.2rem; font-family: 'Fredoka', sans-serif; font-size: 1.2rem; border-bottom: 4px solid var(--brown-outline); }
    .table-lapina td { padding: 1rem; border-bottom: 2px dashed var(--yellow-light); color: var(--text-dark); font-weight: 600; text-align: center; vertical-align: middle; }
    .table-lapina img { width: 60px; height: 60px; border-radius: 15px; object-fit: cover; border: 3px solid var(--brown-outline); background: var(--cream); }
    .btn-delete { background: var(--danger); color: white; padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block;}
    .btn-delete:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); }
    
    .alert { background: var(--pink-accent); color: var(--brown-outline); padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline);}
  </style>
</head>
<body>

  <div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      <h2 class="section-title-dark">Stok <em>Jajanan</em> 📦</h2>
      
      <?php if ($pesan): ?>
        <div class="alert"><?= $pesan ?></div>
      <?php endif; ?>

      <div class="card-form">
        <h3 style="margin-bottom: 1.5rem; font-size: 1.5rem;">✨ Tambah Varian Baru</h3>
        <form method="POST" action="" enctype="multipart/form-data">
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Nama Jajanan</label>
              <input type="text" name="nama" class="form-control" placeholder="Cth: Nata De Pina Original" required>
            </div>
            <div class="form-group">
              <label>Harga (Rp)</label>
              <input type="number" name="harga" class="form-control" placeholder="Cth: 15000" required>
            </div>
          </div>
          
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Jumlah Stok Awal</label>
              <input type="number" name="stok" class="form-control" placeholder="Cth: 20" required>
            </div>
            <div class="form-group">
              <label>Upload Foto Produk 📸</label>
              <input type="file" name="foto" accept="image/*" class="form-control" style="background: var(--cream);">
            </div>
          </div>

          <div class="form-group">
            <label>Deskripsi Menggoda</label>
            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsikan rasanya biar pada ngiler..." required></textarea>
          </div>
          
          <button type="submit" name="tambah" class="btn-submit">➕ Simpan ke Etalase!</button>
        </form>
      </div>

      <h3 style="margin-bottom: 1rem; font-size: 1.5rem;">🍍 Etalase Toko Saat Ini</h3>
      <table class="table-lapina">
        <thead>
          <tr>
            <th>Foto</th>
            <th>Nama Menu</th>
            <th>Harga</th>
            <th>Sisa Stok</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $res_produk = $conn->query("SELECT * FROM produk ORDER BY id_produk DESC");
          if ($res_produk && $res_produk->num_rows > 0) {
              while ($row = $res_produk->fetch_assoc()) {
                  // Cek apakah ada foto, kalau tidak pakai emoji default
                  $tampil_foto = $row['foto_produk'] ? "../" . $row['foto_produk'] : "https://via.placeholder.com/60/FFE6A7/6B4226?text=🍍";
                  
                  echo "<tr>";
                  echo "<td><img src='{$tampil_foto}' alt='Produk'></td>";
                  echo "<td>{$row['nama_produk']}</td>";
                  echo "<td>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
                  echo "<td><span style='background: var(--yellow); padding: 0.3rem 1rem; border-radius: 10px; border: 2px solid var(--brown-outline);'>{$row['stok']} Pcs</span></td>";
                  echo "<td><a href='?hapus={$row['id_produk']}' class='btn-delete' onclick='return confirm(\"Beneran mau hapus produk ini beb?\")'>✖ Hapus</a></td>";
                  echo "</tr>";
              }
          } else {
              echo "<tr><td colspan='5' style='padding: 2rem;'>Yah, etalase masih kosong nih beb. Yuk tambahin produk di atas! 🥺</td></tr>";
          }
          ?>
        </tbody>
      </table>
      
    </div>
  </div>

</body>
</html>
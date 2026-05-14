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

// 1. PROSES HAPUS TIM
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $conn->query("DELETE FROM tim WHERE id_tim = $id_hapus");
    $pesan = "Oke sip! Anggota tim udah dihapus dari daftar. 👋";
}

// 2. PROSES TAMBAH TIM BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama_tim = $conn->real_escape_string($_POST['nama_tim']);
    $kategori = $conn->real_escape_string($_POST['kategori']);
    $jabatan  = $conn->real_escape_string($_POST['jabatan']);
    
    // Proses Upload Foto Profil
    $foto_tim = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['foto']['name']);
        $target_path = '../uploads/' . $fileName; 
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_path)) {
            $foto_tim = 'uploads/' . $fileName; 
        }
    }

    $sql = "INSERT INTO tim (nama_tim, kategori, jabatan, foto_tim) 
            VALUES ('$nama_tim', '$kategori', '$jabatan', '$foto_tim')";
    
    if ($conn->query($sql)) {
        $pesan = "Asyik! Anggota tim baru berhasil ditambah! 🎉";
    } else {
        $pesan = "Duh gagal nambahin profil nih beb: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Profil Tim - Admin La-Pina</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    /* CSS Tema Admin */
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; --blue-accent: #7DD3FC;}
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); }
    h2, h3, em { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); }
    em { font-style: normal; color: var(--yellow); text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline); }
    a { text-decoration: none; }
    
    .admin-layout { display: flex; min-height: 100vh; }
    .admin-sidebar { width: 280px; background: var(--green); color: white; padding: 2rem; display: flex; flex-direction: column; gap: 1rem; border-right: 4px solid var(--brown-outline); z-index: 10; position: sticky; top: 0; height: 100vh;}
    .admin-nav-btn { background: var(--white); border: 3px solid var(--brown-outline); color: var(--brown-outline); padding: 1rem 1.2rem; font-size: 1.1rem; cursor: pointer; border-radius: 16px; transition: all 0.2s; font-family: 'Fredoka', sans-serif; font-weight: 600; box-shadow: 3px 3px 0 var(--brown-outline); display: block;}
    .admin-nav-btn:hover, .admin-nav-btn.active { background: var(--yellow); transform: translate(-2px, -2px); box-shadow: 5px 5px 0 var(--brown-outline); }
    .admin-nav-btn.logout { background: var(--danger); color: white; margin-top: auto; text-align: center; }
    
    .admin-content { flex: 1; padding: 3rem; overflow-y: auto; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px;}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 1rem;}
    
    .alert { background: var(--pink-accent); color: var(--brown-outline); padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline);}
    
    /* Custom Form & Table */
    .card-form { background: var(--white); border-radius: 30px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--yellow); margin-bottom: 3rem; }
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-size: 1.1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1rem; background: var(--cream);}
    .form-control:focus { outline: none; background: white; box-shadow: 4px 4px 0 var(--brown-outline); }
    
    .btn-submit { background: var(--green); color: var(--white); padding: 1rem 2rem; border-radius: 15px; font-size: 1.2rem; font-weight: 700; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); }
    .btn-submit:hover { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); }
    
    .admin-card { background: white; border-radius: 24px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); overflow-x: auto;}
    .table-lapina { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-top: 1rem; }
    .table-lapina th, .table-lapina td { padding: 1rem; text-align: left; }
    .table-lapina th { color: var(--brown-outline); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px; font-family: 'Fredoka', sans-serif; border-bottom: 3px solid var(--brown-outline);}
    .table-lapina td { background: var(--cream); border-top: 2px solid var(--brown-outline); border-bottom: 2px solid var(--brown-outline); font-weight: 600;}
    .table-lapina td:first-child { border-left: 2px solid var(--brown-outline); border-radius: 12px 0 0 12px; }
    .table-lapina td:last-child { border-right: 2px solid var(--brown-outline); border-radius: 0 12px 12px 0; }
    
    .btn-delete { background: var(--danger); color: white; padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block;}
    .btn-delete:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); }

    .foto-tim-preview { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 3px solid var(--brown-outline); background: var(--yellow-light); }
  </style>
</head>
<body>

  <div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      <h2 class="section-title-dark">Kelola <em>Tim Inovator</em> 🧑‍💻</h2>
      
      <?php if ($pesan): ?>
        <div class="alert"><?= $pesan ?></div>
      <?php endif; ?>

      <!-- Form Tambah Tim -->
      <div class="card-form">
        <h3 style="margin-bottom: 1.5rem; font-size: 1.5rem;">✨ Tambah Anggota Tim</h3>
        <form method="POST" action="" enctype="multipart/form-data">
          
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Nama Lengkap</label>
              <input type="text" name="nama_tim" class="form-control" placeholder="Cth: Dr. Budi Santoso / Anya" required>
            </div>
            <div class="form-group">
              <label>Kategori Anggota</label>
              <select name="kategori" class="form-control" required>
                <option value="Dosen">Dosen Pembimbing 🎓</option>
                <option value="Mahasiswa">Mahasiswa / Tim Inti 🧑‍💻</option>
              </select>
            </div>
          </div>
          
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Jabatan / Peran</label>
              <input type="text" name="jabatan" class="form-control" placeholder="Cth: Ketua Proyek / Tim Produksi" required>
            </div>
            <div class="form-group">
              <label>Upload Foto 📸</label>
              <input type="file" name="foto" accept="image/*" class="form-control">
            </div>
          </div>
          
          <button type="submit" name="tambah" class="btn-submit">➕ Simpan Profil!</button>
        </form>
      </div>

      <!-- Tabel Daftar Tim -->
      <div class="admin-card">
        <h3 style="margin-bottom: 1rem; font-size: 1.5rem;">Daftar Tim La-Pina Saat Ini</h3>
        <table class="table-lapina">
          <thead>
            <tr>
              <th>Foto</th>
              <th>Nama Lengkap</th>
              <th>Kategori</th>
              <th>Jabatan / Peran</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $sql = "SELECT * FROM tim ORDER BY kategori ASC, id_tim ASC";
            $res = $conn->query($sql);
            
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    
                    // Foto
                    $foto_html = "<img src='https://via.placeholder.com/60/FFE6A7/6B4226?text=Foto' class='foto-tim-preview'>";
                    if (!empty($row['foto_tim'])) {
                        $path_foto = "../" . $row['foto_tim'];
                        $foto_html = "<img src='$path_foto' class='foto-tim-preview'>";
                    }

                    $icon = ($row['kategori'] == 'Dosen') ? '🎓' : '🧑‍💻';

                    echo "<tr>";
                    echo "<td>$foto_html</td>";
                    echo "<td><strong style='color:var(--brown-outline); font-size:1.1rem;'>{$row['nama_tim']}</strong></td>";
                    echo "<td>$icon {$row['kategori']}</td>";
                    echo "<td>{$row['jabatan']}</td>";
                    
                    echo "<td style='text-align:right;'>";
                    echo "<a href='?hapus={$row['id_tim']}' class='btn-delete' onclick='return confirm(\"Yakin mau hapus data tim ini?\")'>✖ Hapus</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center; padding:3rem;'>Belum ada data tim nih beb.. Yuk isi di atas!</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
      
    </div>
  </div>

</body>
</html>
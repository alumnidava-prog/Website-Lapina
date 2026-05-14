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

// 1. PROSES HAPUS REVIEW
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $conn->query("DELETE FROM review WHERE id_review = $id_hapus");
    $pesan = "Sip! Review bodong udah berhasil dibersihin dari sistem. 🧹";
}

// 2. PROSES TOGGLE STATUS TAMPIL (Sembunyi/Tampil)
if (isset($_GET['toggle'])) {
    $id_toggle = (int)$_GET['toggle'];
    $res_cek = $conn->query("SELECT status_tampil FROM review WHERE id_review = $id_toggle");
    if ($res_cek && $res_cek->num_rows > 0) {
        $row = $res_cek->fetch_assoc();
        $status_baru = $row['status_tampil'] == 1 ? 0 : 1;
        $conn->query("UPDATE review SET status_tampil = $status_baru WHERE id_review = $id_toggle");
        $pesan = "Oke beb! Status tayang review berhasil diubah. ✨";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Kelola Testimoni - Admin La-Pina</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    /* CSS Tema Admin */
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --text-mid: #8A6D5E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; --blue-accent: #7DD3FC;}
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
    
    .alert { background: var(--pink-accent); color: var(--brown-outline); padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline);}
    
    /* Custom Table */
    .admin-card { background: white; border-radius: 24px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); overflow-x: auto;}
    .table-lapina { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-top: 1rem; }
    .table-lapina th, .table-lapina td { padding: 1rem; text-align: left; }
    .table-lapina th { color: var(--brown-outline); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px; font-family: 'Fredoka', sans-serif; border-bottom: 3px solid var(--brown-outline);}
    .table-lapina td { background: var(--cream); border-top: 2px solid var(--brown-outline); border-bottom: 2px solid var(--brown-outline); font-weight: 600; vertical-align: top;}
    .table-lapina td:first-child { border-left: 2px solid var(--brown-outline); border-radius: 12px 0 0 12px; }
    .table-lapina td:last-child { border-right: 2px solid var(--brown-outline); border-radius: 0 12px 12px 0; }
    
    .status-badge { padding: 0.4rem 1rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; display: inline-block; text-align: center;}
    .status-pending { background: var(--danger); color: white; }
    .status-done { background: var(--green); color: white; text-shadow: 1px 1px 0 var(--brown-outline);}

    .btn-action { background: var(--blue-accent); color: var(--brown-outline); padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block; transition: 0.2s;}
    .btn-action:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); background: white;}
    .btn-delete { background: var(--danger); color: white; padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block; margin-top: 0.5rem;}
    .btn-delete:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); }

    .review-foto { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; border: 3px solid var(--brown-outline); background: var(--yellow-light); }
  </style>
</head>
<body>

  <div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      <h2 class="section-title-dark">Kelola <em>Testimoni</em> 🌟</h2>
      
      <?php if ($pesan): ?>
        <div class="alert"><?= $pesan ?></div>
      <?php endif; ?>

      <div class="admin-card">
        <h3 style="margin-bottom: 1rem; font-size: 1.5rem;">Daftar Curhatan Pembeli</h3>
        <table class="table-lapina">
          <thead>
            <tr>
              <th>Info Reviewer</th>
              <th>Rating & Komentar</th>
              <th>Foto Jajanan</th>
              <th>Status di Web</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $sql = "SELECT * FROM review ORDER BY tanggal_review DESC";
            $res = $conn->query($sql);
            
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    $is_tampil = ($row['status_tampil'] == 1);
                    $badge_class = $is_tampil ? 'status-done' : 'status-pending';
                    $teks_status = $is_tampil ? 'Tampil ✨' : 'Sembunyi 🙈';
                    $teks_toggle = $is_tampil ? 'Sembunyikan' : 'Tampilkan';
                    
                    // Generate Bintang
                    $bintang = str_repeat('⭐', $row['rating']) . str_repeat('☆', 5 - $row['rating']);
                    
                    // Foto Upload
                    $foto_html = "<span style='font-size:0.85rem; color:var(--text-mid);'>Nggak ada foto</span>";
                    if (!empty($row['foto_upload'])) {
                        $path_foto = "../" . $row['foto_upload'];
                        $foto_html = "<a href='$path_foto' target='_blank'><img src='$path_foto' class='review-foto' alt='Foto Review'></a>";
                    }

                    $tanggal = date('d M Y, H:i', strtotime($row['tanggal_review']));

                    echo "<tr>";
                    echo "<td><strong style='color:var(--brown-outline); font-size:1.1rem;'>{$row['nama_reviewer']}</strong><br><span style='font-size:0.9rem; color:var(--text-mid);'>{$row['status_asal']}</span><br><span style='font-size:0.8rem; color:var(--text-mid);'>$tanggal</span></td>";
                    echo "<td><div style='color:var(--yellow); text-shadow:1px 1px 0 var(--brown-outline); margin-bottom:0.5rem;'>$bintang</div><p style='font-size:0.95rem; line-height:1.5; max-width:300px;'>\"{$row['komentar']}\"</p></td>";
                    echo "<td>$foto_html</td>";
                    echo "<td><span class='status-badge $badge_class'>$teks_status</span></td>";
                    
                    echo "<td style='text-align:right;'>";
                    echo "<a href='?toggle={$row['id_review']}' class='btn-action' style='display:block; text-align:center;'>$teks_toggle</a>";
                    echo "<a href='?hapus={$row['id_review']}' class='btn-delete' style='display:block; text-align:center;' onclick='return confirm(\"Yakin mau hapus review ini selamanya?\")'>✖ Hapus</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center; padding:3rem;'>Belum ada yang kasih testimoni nih beb.. 🥺</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
      
    </div>
  </div>

</body>
</html>
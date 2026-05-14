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

// PROSES UBAH STATUS JADI SELESAI
if (isset($_GET['selesai'])) {
    $id_order = $conn->real_escape_string($_GET['selesai']);
    $sql_update = "UPDATE pesanan SET status_pesanan = 'Selesai' WHERE id_pesanan = '$id_order'";
    if ($conn->query($sql_update)) {
        $pesan = "Yeay! Orderan $id_order udah beres dan cuan masuk kandang! 💰";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Daftar Orderan - Admin La-Pina</title>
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
    .admin-sidebar h3 { color: var(--white); margin-bottom: 2rem; font-size: 1.8rem; text-shadow: 2px 2px 0 var(--brown-outline); text-align: center;}
    .admin-nav-btn { background: var(--white); border: 3px solid var(--brown-outline); color: var(--brown-outline); padding: 1rem 1.2rem; font-size: 1.1rem; cursor: pointer; border-radius: 16px; transition: all 0.2s; font-family: 'Fredoka', sans-serif; font-weight: 600; box-shadow: 3px 3px 0 var(--brown-outline); display: block;}
    .admin-nav-btn:hover, .admin-nav-btn.active { background: var(--yellow); transform: translate(-2px, -2px); box-shadow: 5px 5px 0 var(--brown-outline); }
    .admin-nav-btn.logout { background: var(--danger); color: white; margin-top: auto; text-align: center; }
    
    .admin-content { flex: 1; padding: 3rem; overflow-y: auto; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px;}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 1rem;}
    
    .alert { background: var(--green); color: white; padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline);}
    
    .admin-card { background: white; border-radius: 24px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); overflow-x: auto;}
    .table-lapina { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-top: 1rem; }
    .table-lapina th, .table-lapina td { padding: 1rem; text-align: left; }
    .table-lapina th { color: var(--brown-outline); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px; font-family: 'Fredoka', sans-serif; border-bottom: 3px solid var(--brown-outline);}
    .table-lapina td { background: var(--cream); border-top: 2px solid var(--brown-outline); border-bottom: 2px solid var(--brown-outline); font-weight: 600;}
    .table-lapina td:first-child { border-left: 2px solid var(--brown-outline); border-radius: 12px 0 0 12px; }
    .table-lapina td:last-child { border-right: 2px solid var(--brown-outline); border-radius: 0 12px 12px 0; }
    
    .status-badge { padding: 0.4rem 1rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; display: inline-block; text-align: center;}
    .status-pending { background: var(--yellow); color: var(--brown-outline); }
    .status-done { background: var(--green); color: white; text-shadow: 1px 1px 0 var(--brown-outline);}

    .btn-action { background: var(--green); color: white; padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block; transition: 0.2s;}
    .btn-action:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); background: var(--green-light); color: var(--brown-outline);}
    
    .btn-struk { background: var(--blue-accent); color: var(--brown-outline); padding: 0.4rem 0.8rem; border-radius: 8px; font-size: 0.85rem; border: 2px solid var(--brown-outline); text-decoration: none; font-weight: 700; box-shadow: 2px 2px 0 var(--brown-outline); transition: 0.2s; display: inline-block;}
    .btn-struk:hover { background: var(--white); transform: translate(-2px, -2px); box-shadow: 4px 4px 0 var(--brown-outline); }
  </style>
</head>
<body>

  <div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      <h2 class="section-title-dark">Ada <em>Orderan Baru!</em> 🎉</h2>
      
      <?php if ($pesan): ?>
        <div class="alert"><?= $pesan ?></div>
      <?php endif; ?>

      <div class="admin-card">
        <table class="table-lapina">
          <thead>
            <tr>
              <th>Order ID & Waktu</th>
              <th>Info Pembeli</th>
              <th>Tagihan & Metode</th>
              <th>Bukti Struk</th>
              <th>Status</th>
              <th style="text-align:center;">Aksi Cepat</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $sql = "SELECT * FROM pesanan ORDER BY tanggal_pesan DESC";
            $res = $conn->query($sql);
            
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    // Cek status
                    $is_done = ($row['status_pesanan'] == 'Selesai');
                    $badge_class = $is_done ? 'status-done' : 'status-pending';
                    
                    // Cek bukti transfer
                    $struk_html = "<span style='color:var(--text-mid); font-size:0.85rem;'>Tanpa Struk (COD)</span>";
                    if (!empty($row['bukti_transfer'])) {
                        // Rute file naik 1 folder dari admin ke htdocs/lapina/
                        $path_struk = "../" . $row['bukti_transfer'];
                        $struk_html = "<a href='$path_struk' target='_blank' class='btn-struk'>Lihat Struk 🧾</a>";
                    }

                    // Format Tanggal
                    $tanggal = date('d M Y, H:i', strtotime($row['tanggal_pesan']));

                    echo "<tr>";
                    echo "<td><strong style='color:var(--brown-outline); font-size:1.1rem;'>{$row['id_pesanan']}</strong><br><span style='font-size:0.85rem; color:var(--text-mid);'>$tanggal</span></td>";
                    echo "<td><strong>{$row['nama_pembeli']}</strong><br><span style='font-size:0.85rem;'>WA: {$row['no_wa']}</span><br><span style='font-size:0.8rem; color:var(--text-mid);'>{$row['alamat_kirim']}</span></td>";
                    echo "<td><strong style='color:var(--green); font-size:1.1rem; text-shadow:1px 1px 0 var(--brown-outline);'>Rp " . number_format($row['total_bayar'], 0, ',', '.') . "</strong><br><span style='font-size:0.85rem;'>{$row['metode_bayar']}</span></td>";
                    echo "<td>$struk_html</td>";
                    echo "<td><span class='status-badge $badge_class'>{$row['status_pesanan']}</span></td>";
                    
                    echo "<td style='text-align:center;'>";
                    if (!$is_done) {
                        echo "<a href='?selesai={$row['id_pesanan']}' class='btn-action' onclick='return confirm(\"Udah dicek struknya beb? Beneran mau diselesaikan?\")'>Beresin ✔</a>";
                    } else {
                        echo "<span style='color:var(--text-mid); font-weight:700;'>Selesai 🛵</span>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align:center; padding:3rem;'>Belum ada yang jajan nih beb, sabar yaa.. 🥺</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
      
    </div>
  </div>

</body>
</html>
<?php
session_start();
// Cek akses admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'db_lapina';
$conn = new mysqli($host, $user, $pass, $db);

$pesan = '';

// 1. PROSES HAPUS METODE PEMBAYARAN
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $conn->query("DELETE FROM rekening_bank WHERE id_rekening = $id_hapus");
    $pesan = "Oke sip! Metode pembayaran udah dihapus dari sistem. 🗑️";
}

// 2. PROSES TOGGLE STATUS (Aktif/Mati)
if (isset($_GET['toggle'])) {
    $id_toggle = (int)$_GET['toggle'];
    $res_cek = $conn->query("SELECT status_aktif FROM rekening_bank WHERE id_rekening = $id_toggle");
    if ($res_cek && $res_cek->num_rows > 0) {
        $row = $res_cek->fetch_assoc();
        $status_baru = $row['status_aktif'] == 1 ? 0 : 1;
        $conn->query("UPDATE rekening_bank SET status_aktif = $status_baru WHERE id_rekening = $id_toggle");
        $pesan = "Status metode pembayaran berhasil diubah! ✨";
    }
}

// 3. PROSES TAMBAH METODE BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $tipe_bayar = $conn->real_escape_string($_POST['tipe_bayar']);
    
    // Logika Pintar: Atur data otomatis berdasarkan tipe yang dipilih
    if ($tipe_bayar === 'COD') {
        $nama_bank = "Bayar di Tempat (COD)";
        $atas_nama = "-";
        $nomor_rekening = "-";
        $gambar_qris = "";
    } elseif ($tipe_bayar === 'Cash') {
        $nama_bank = "Bayar Tunai (Cash)";
        $atas_nama = "-";
        $nomor_rekening = "-";
        $gambar_qris = "";
    } else {
        // Kalau Transfer atau QRIS
        $input_nama = $conn->real_escape_string($_POST['nama_bank']);
        $nama_bank = $tipe_bayar . " " . $input_nama; // Jadinya "Transfer BCA" atau "QRIS Gopay"
        $atas_nama = $conn->real_escape_string($_POST['atas_nama']);
        $nomor_rekening = $conn->real_escape_string($_POST['nomor_rekening']);
        
        // Proses Upload Barcode QRIS
        $gambar_qris = '';
        if (isset($_FILES['qris']) && $_FILES['qris']['error'] === UPLOAD_ERR_OK) {
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['qris']['name']);
            $target_path = '../uploads/' . $fileName; 
            if (move_uploaded_file($_FILES['qris']['tmp_name'], $target_path)) {
                $gambar_qris = 'uploads/' . $fileName; 
            }
        }
    }

    $sql = "INSERT INTO rekening_bank (nama_bank, atas_nama, nomor_rekening, gambar_qris, status_aktif) 
            VALUES ('$nama_bank', '$atas_nama', '$nomor_rekening', '$gambar_qris', 1)";
    
    if ($conn->query($sql)) {
        $pesan = "Asyik! Metode pembayaran baru berhasil ditambah! 🎉";
    } else {
        $pesan = "Duh gagal nambahin rekening nih beb: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pembayaran & QRIS - Admin La-Pina</title>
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
    
    .alert { background: var(--pink-accent); color: var(--brown-outline); padding: 1rem; border-radius: 15px; margin-bottom: 2rem; border: 3px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; box-shadow: 4px 4px 0 var(--brown-outline);}
    
    /* Custom Form & Table */
    .card-form { background: var(--white); border-radius: 30px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--yellow); margin-bottom: 3rem; }
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; font-size: 1.1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1rem; background: var(--cream);}
    .form-control:focus { outline: none; background: white; box-shadow: 4px 4px 0 var(--brown-outline); }
    .form-control:disabled { opacity: 0.6; cursor: not-allowed; background: #e9ecef; }
    
    .btn-submit { background: var(--green); color: var(--white); padding: 1rem 2rem; border-radius: 15px; font-size: 1.2rem; font-weight: 700; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); }
    .btn-submit:hover { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); }
    
    .admin-card { background: white; border-radius: 24px; padding: 2rem; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); overflow-x: auto;}
    .table-lapina { width: 100%; border-collapse: separate; border-spacing: 0 10px; margin-top: 1rem; }
    .table-lapina th, .table-lapina td { padding: 1rem; text-align: left; }
    .table-lapina th { color: var(--brown-outline); font-weight: 700; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 1px; font-family: 'Fredoka', sans-serif; border-bottom: 3px solid var(--brown-outline);}
    .table-lapina td { background: var(--cream); border-top: 2px solid var(--brown-outline); border-bottom: 2px solid var(--brown-outline); font-weight: 600;}
    .table-lapina td:first-child { border-left: 2px solid var(--brown-outline); border-radius: 12px 0 0 12px; }
    .table-lapina td:last-child { border-right: 2px solid var(--brown-outline); border-radius: 0 12px 12px 0; }
    
    .status-badge { padding: 0.4rem 1rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; display: inline-block; text-align: center;}
    .status-pending { background: var(--danger); color: white; }
    .status-done { background: var(--green); color: white; text-shadow: 1px 1px 0 var(--brown-outline);}

    .btn-action { background: var(--blue-accent); color: var(--brown-outline); padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block; transition: 0.2s;}
    .btn-action:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); background: white;}
    .btn-delete { background: var(--danger); color: white; padding: 0.5rem 1rem; border-radius: 10px; font-weight: bold; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); cursor: pointer; text-decoration: none; display: inline-block;}
    .btn-delete:hover { transform: translateY(-2px); box-shadow: 4px 4px 0 var(--brown-outline); }
  </style>
</head>
<body>

  <div class="admin-layout">
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-content">
      <h2 class="section-title-dark">Pengaturan <em>Rekening & QRIS</em> 💳</h2>
      
      <?php if ($pesan): ?>
        <div class="alert"><?= $pesan ?></div>
      <?php endif; ?>

      <!-- Form Tambah Pembayaran -->
      <div class="card-form">
        <h3 style="margin-bottom: 1.5rem; font-size: 1.5rem;">✨ Tambah Metode Pembayaran</h3>
        <form method="POST" action="" enctype="multipart/form-data">
          
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Pilih Tipe Pembayaran</label>
              <select name="tipe_bayar" id="tipe_bayar" class="form-control" onchange="toggleForm()" required>
                <option value="Transfer">Transfer Bank</option>
                <option value="QRIS">Scan QRIS (E-Wallet)</option>
                <option value="COD">Bayar di Tempat (COD)</option>
                <option value="Cash">Bayar Tunai (Cash)</option>
              </select>
            </div>
            <div class="form-group">
              <label id="label_nama_bank">Nama Bank / Platform</label>
              <input type="text" name="nama_bank" id="input_nama_bank" class="form-control" placeholder="Cth: BCA / Gopay" required>
            </div>
          </div>
          
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
              <label>Atas Nama (Pemilik)</label>
              <input type="text" name="atas_nama" id="input_atas_nama" class="form-control" placeholder="Cth: PT La-Pina Gemes" required>
            </div>
            <div class="form-group">
              <label>Nomor Rekening</label>
              <input type="text" name="nomor_rekening" id="input_no_rek" class="form-control" placeholder="Cth: 827361283" required>
            </div>
          </div>
          
          <div class="form-group" id="group_qris">
            <label>Upload Barcode QRIS 📸 (Opsional)</label>
            <input type="file" name="qris" accept="image/*" class="form-control">
          </div>
          
          <button type="submit" name="tambah" class="btn-submit">➕ Simpan Metode Bayar!</button>
        </form>
      </div>

      <!-- Tabel Daftar Pembayaran -->
      <div class="admin-card">
        <h3 style="margin-bottom: 1rem; font-size: 1.5rem;">Daftar Metode Saat Ini</h3>
        <table class="table-lapina">
          <thead>
            <tr>
              <th>Metode Bayar</th>
              <th>Detail Info</th>
              <th>Status</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $sql = "SELECT * FROM rekening_bank ORDER BY id_rekening ASC";
            $res = $conn->query($sql);
            
            if ($res && $res->num_rows > 0) {
                while ($row = $res->fetch_assoc()) {
                    $is_aktif = ($row['status_aktif'] == 1);
                    $badge_class = $is_aktif ? 'status-done' : 'status-pending';
                    $teks_status = $is_aktif ? 'Aktif' : 'Mati';
                    $teks_toggle = $is_aktif ? 'Matiin' : 'Nyalain';
                    
                    // Cek QRIS
                    $info_tambahan = "No: " . $row['nomor_rekening'];
                    if (!empty($row['gambar_qris'])) {
                        $info_tambahan = "<a href='../{$row['gambar_qris']}' target='_blank' style='color:var(--blue-accent); font-weight:700;'>[Lihat QRIS]</a>";
                    }

                    echo "<tr>";
                    echo "<td><strong style='color:var(--brown-outline); font-size:1.1rem;'>{$row['nama_bank']}</strong></td>";
                    echo "<td>a.n {$row['atas_nama']}<br><span style='font-size:0.9rem; color:var(--text-mid);'>$info_tambahan</span></td>";
                    echo "<td><span class='status-badge $badge_class'>$teks_status</span></td>";
                    
                    echo "<td style='text-align:right;'>";
                    echo "<a href='?toggle={$row['id_rekening']}' class='btn-action' style='margin-right:0.5rem;'>$teks_toggle</a>";
                    echo "<a href='?hapus={$row['id_rekening']}' class='btn-delete' onclick='return confirm(\"Yakin mau hapus rekening ini?\")'>✖ Hapus</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4' style='text-align:center; padding:3rem;'>Belum ada rekening/QRIS nih beb.. Yuk tambah di atas!</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
      
    </div>
  </div>

  <script>
    // JS buat ngebekuin (disable) kolom kalau admin milih COD atau Cash
    function toggleForm() {
        const tipe = document.getElementById('tipe_bayar').value;
        const inputNama = document.getElementById('input_nama_bank');
        const inputAtas = document.getElementById('input_atas_nama');
        const inputRek = document.getElementById('input_no_rek');
        const groupQris = document.getElementById('group_qris');

        if (tipe === 'COD' || tipe === 'Cash') {
            inputNama.disabled = true; inputNama.value = ''; inputNama.required = false;
            inputAtas.disabled = true; inputAtas.value = ''; inputAtas.required = false;
            inputRek.disabled = true; inputRek.value = ''; inputRek.required = false;
            groupQris.style.display = 'none';
        } else {
            inputNama.disabled = false; inputNama.required = true;
            inputAtas.disabled = false; inputAtas.required = true;
            inputRek.disabled = false; inputRek.required = true;
            groupQris.style.display = 'block';
            
            if (tipe === 'QRIS') {
                inputRek.placeholder = 'Opsional, isi - jika tidak ada';
            } else {
                inputRek.placeholder = 'Cth: 827361283';
            }
        }
    }
  </script>
</body>
</html>
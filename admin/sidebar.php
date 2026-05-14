<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login_admin.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

// --- FITUR NOTIFIKASI ORDERAN BARU ---
$host_sb = 'localhost';
$user_sb = 'root';
$pass_sb = ''; 
$db_sb   = 'db_lapina';
$conn_sb = new mysqli($host_sb, $user_sb, $pass_sb, $db_sb);

$badge_html = '';
if (!$conn_sb->connect_error) {
    // Hitung ada berapa pesanan yang statusnya masih 'Menunggu'
    $res_badge = $conn_sb->query("SELECT COUNT(*) AS total_pending FROM pesanan WHERE status_pesanan = 'Menunggu'");
    if ($res_badge && $row_badge = $res_badge->fetch_assoc()) {
        if ($row_badge['total_pending'] > 0) {
            // Kalau ada, bikin badge merah lucu
            $badge_html = '<span style="background: var(--danger, #FF6B6B); color: white; border-radius: 50%; padding: 2px 8px; font-size: 0.9rem; margin-left: 5px; box-shadow: 2px 2px 0 var(--brown-outline, #6B4226); font-family: \'Fredoka\', sans-serif;">' . $row_badge['total_pending'] . '</span>';
        }
    }
}
?>

<div class="admin-sidebar">
  <!-- LOGO SECTION -->
  <div style="text-align: center; margin-bottom: 2rem;">
    <img src="../img/logo.jpeg" alt="Logo La-Pina" style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid #ffffff; box-shadow: 4px 4px 0 #6B4226; margin-bottom: 1rem; object-fit: cover; background: #FFF9EB;">
    <h3 style="color: #ffffff; font-size: 1.5rem; text-shadow: 2px 2px 0 #6B4226; margin: 0; font-family: 'Fredoka', sans-serif;">La-Pina Hub</h3>
  </div>

  <!-- MENU NAVIGASI -->
  <a href="dashboard.php" class="admin-nav-btn <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">📈 Cek Cuan Hari Ini</a>
  <a href="produk.php" class="admin-nav-btn <?= ($current_page == 'produk.php') ? 'active' : '' ?>">📦 Stok Jajanan</a>
  
  <!-- Menu Orderan pakai Display Flex biar tulisan & badge sejajar -->
  <a href="pesanan.php" class="admin-nav-btn <?= ($current_page == 'pesanan.php') ? 'active' : '' ?>" style="display: flex; align-items: center; justify-content: space-between;">
    <span>🛍️ Daftar Orderan</span>
    <?= $badge_html ?>
  </a>
  
  <a href="pembayaran.php" class="admin-nav-btn <?= ($current_page == 'pembayaran.php') ? 'active' : '' ?>">💳 Pembayaran (QRIS)</a>
  <a href="review.php" class="admin-nav-btn <?= ($current_page == 'review.php') ? 'active' : '' ?>">🌟 Testimoni Pembeli</a>
  <a href="tim.php" class="admin-nav-btn <?= ($current_page == 'tim.php') ? 'active' : '' ?>">🧑‍💻 Profil Tim Kami</a>
  
  <a href="logout.php" class="admin-nav-btn logout" style="margin-top: auto;">🚪 Kunci Toko (Logout)</a>
</div>
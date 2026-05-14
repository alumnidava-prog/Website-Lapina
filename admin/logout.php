<?php
// Hapus semua ingatan sesi admin
session_start();
session_unset();
session_destroy();

// Lempar balik ke halaman login admin
header("Location: login_admin.php");
exit;
?>

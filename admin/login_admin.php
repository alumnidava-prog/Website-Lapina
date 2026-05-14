<?php
session_start();

// Kalau admin udah login sebelumnya, langsung lempar aja ke dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = ''; // Sesuai XAMPP
$db   = 'db_lapina';
$conn = new mysqli($host, $user, $pass, $db);

$error = '';

// Kalau tombol login ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);
    
    // Cek ke tabel admin di database
    $sql = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
    $res = $conn->query($sql);
    
    if ($res && $res->num_rows > 0) {
        // Asik, login sukses! Catat di session
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        header("Location: dashboard.php");
        exit;
    } else {
        // Gagal login
        $error = "Oops! Username atau Password salah 🫣 Coba lagi ya!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Login Dapur La-Pina</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); display: flex; justify-content: center; align-items: center; min-height: 100vh; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px; }
    h2 { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); font-size: 2rem; margin-bottom: 2rem; }
    em { font-style: normal; color: var(--green); text-shadow: 2px 2px 0 var(--white), 4px 4px 0 var(--brown-outline); display: inline-block; transform: rotate(-2deg); }
    .card-ui { background: var(--white); border-radius: 30px; padding: 2.5rem; border: 4px solid var(--brown-outline); box-shadow: 10px 10px 0 var(--pink-accent); text-align: center; width: 90%; max-width: 400px; }
    .form-group { margin-bottom: 1.5rem; text-align: left; }
    .form-group label { display: block; font-size: 1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem 1.2rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1.1rem; box-shadow: inset 2px 2px 0 rgba(0,0,0,0.05);}
    .form-control:focus { outline: none; border-color: var(--green); background: var(--cream); box-shadow: 4px 4px 0 var(--brown-outline); transform: translateY(-2px);}
    .btn-primary { background: var(--green); color: var(--white); padding: 1rem; border-radius: 15px; font-size: 1.2rem; font-weight: 700; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline); width: 100%; margin-top: 1rem; }
    .btn-primary:hover { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); text-shadow: none;}
    .alert { background: var(--danger); color: white; padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; border: 2px solid var(--brown-outline); font-weight: 700; font-family: 'Fredoka', sans-serif; }
    .back-link { display: block; margin-top: 1.5rem; color: var(--text-dark); text-decoration: none; font-weight: 700; }
  </style>
</head>
<body>

  <div class="card-ui">
    <span style="font-size: 4rem; display: block; margin-bottom: 1rem;">🔐</span>
    <h2>Area <em>Tim Inti</em></h2>
    
    <?php if ($error): ?>
      <div class="alert"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>Username (ada dehhh)</label>
        <input type="text" name="username" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Password Rahasia (adalah pokoknya)</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn-primary">Buka Pintu Rahasia 🗝️</button>
      <a href="../index.php" class="back-link">⬅ Kembali ke Halaman Utama</a>
    </form>
  </div>

</body>
</html>
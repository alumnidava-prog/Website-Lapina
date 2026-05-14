<?php
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'db_lapina';
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($host, $user, $pass, $db);
$db_connected = !$conn->connect_error;

if (!is_dir('uploads')) { mkdir('uploads', 0777, true); }

// TANGKAP DATA REVIEW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    header('Content-Type: application/json');
    if (!$db_connected) { echo json_encode(['status' => 'error']); exit; }
    
    $nama = $conn->real_escape_string($_POST['name']);
    $role = $conn->real_escape_string($_POST['role']);
    $rating = (int)$_POST['rating'];
    $komentar = $conn->real_escape_string($_POST['text']);
    
    $foto_upload = '';
    if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', $_FILES['img']['name']);
        $foto_upload = 'uploads/' . $fileName;
        move_uploaded_file($_FILES['img']['tmp_name'], $foto_upload);
    }
    $sql = "INSERT INTO review (nama_reviewer, status_asal, rating, komentar, foto_upload, status_tampil) VALUES ('$nama', '$role', $rating, '$komentar', '$foto_upload', 1)";
    echo json_encode(['status' => $conn->query($sql) ? 'success' : 'error']);
    exit;
}

// AMBIL DATA
$produk_arr = []; $review_arr = []; $tim_arr = [];
if ($db_connected) {
    $res_produk = $conn->query("SELECT * FROM produk LIMIT 4");
    while($res_produk && $row = $res_produk->fetch_assoc()) { $produk_arr[] = $row; }
    
    $res_review = $conn->query("SELECT * FROM review WHERE status_tampil = 1 ORDER BY tanggal_review DESC");
    while($res_review && $row = $res_review->fetch_assoc()) { $review_arr[] = $row; }
    
    $res_tim = $conn->query("SELECT * FROM tim ORDER BY id_tim ASC");
    while($res_tim && $row = $res_tim->fetch_assoc()) { $tim_arr[] = $row; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>La-Pina – Inovasi Zero Waste Gemes</title>
  <!-- Favicon (Ikon di Tab Browser) -->
  <link rel="icon" href="img/logo.jpeg" type="image/jpeg">
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet"/>
  <style>
    :root { --cream: #FFF9EB; --yellow: #FFD166; --yellow-light: #FFE6A7; --green: #4ADE80; --green-light: #86EFAC; --brown-outline: #6B4226; --text-dark: #5C3D2E; --text-mid: #8A6D5E; --white: #ffffff; --danger: #FF6B6B; --pink-accent: #FF9FCE; --blue-accent: #7DD3FC;}
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { background: var(--cream); font-family: 'Quicksand', sans-serif; color: var(--text-dark); overflow-x: hidden; display: flex; flex-direction: column; min-height: 100vh; background-image: radial-gradient(var(--yellow-light) 1.5px, transparent 1.5px); background-size: 30px 30px; }
    h1, h2, h3, h4, h5, h6, .nav-logo { font-family: 'Fredoka', sans-serif; color: var(--brown-outline); }
    
    /* Navbar */
    nav { position: fixed; top: 0; left: 0; right: 0; z-index: 100; display: flex; align-items: center; justify-content: space-between; padding: 1rem 5%; background: var(--cream); border-bottom: 3px solid var(--brown-outline); transition: all 0.3s; }
    nav.scrolled { box-shadow: 0 8px 0 rgba(107, 66, 38, 0.1); }
    .nav-logo { font-size: 2.2rem; font-weight: 700; color: var(--white); text-decoration: none; text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline), 3px 4px 0 var(--brown-outline); transition: transform 0.2s; }
    .nav-logo:hover { transform: scale(1.05) rotate(-2deg); }
    .nav-logo span { color: var(--yellow); }
    .nav-links { display: flex; gap: 2rem; list-style: none; align-items: center; }
    .nav-links a { text-decoration: none; font-size: 1rem; font-weight: 700; color: var(--brown-outline); text-transform: uppercase; transition: all 0.2s; font-family: 'Fredoka', sans-serif; }
    .nav-links a:hover:not(.nav-cta):not(.nav-cart-wrapper) { color: var(--green); transform: translateY(-2px); }
    .nav-cart-wrapper { position: relative; cursor: pointer; display: flex; align-items: center; transition: transform 0.2s; text-decoration: none;}
    .nav-cart-wrapper:hover { transform: scale(1.1) rotate(5deg); }
    .nav-cart-icon { font-size: 1.8rem; filter: drop-shadow(2px 2px 0 var(--brown-outline)); }
    .cart-badge { position: absolute; top: -5px; right: -8px; background: var(--danger); color: white; font-size: 0.7rem; font-weight: bold; font-family: 'Fredoka', sans-serif; width: 22px; height: 22px; border-radius: 50%; border: 2px solid var(--brown-outline); display: flex; align-items: center; justify-content: center; display: none; box-shadow: 2px 2px 0 var(--brown-outline); }
    .nav-cta { background: var(--yellow); color: var(--brown-outline) !important; padding: 0.6rem 1.5rem; border-radius: 50px; border: 3px solid var(--brown-outline); box-shadow: 3px 3px 0 var(--brown-outline); }
    .nav-cta:hover { background: var(--yellow-light) !important; transform: translate(-2px, -2px); box-shadow: 5px 5px 0 var(--brown-outline); }

    /* UI Components */
    .btn-primary { background: var(--green); color: var(--white); padding: 0.8rem 2rem; border-radius: 50px; font-size: 1.1rem; font-weight: 700; text-decoration: none; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); text-shadow: 1px 1px 0 var(--brown-outline); border: none; display: inline-block;}
    .btn-primary:hover:not(:disabled) { background: var(--green-light); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); color: var(--brown-outline); text-shadow: none;}
    .btn-outline { background: var(--white); color: var(--brown-outline); padding: 0.8rem 2rem; border-radius: 50px; font-size: 1.1rem; font-weight: 700; text-decoration: none; font-family: 'Fredoka', sans-serif; border: 3px solid var(--brown-outline); cursor: pointer; transition: all 0.2s; box-shadow: 4px 4px 0 var(--brown-outline); display: inline-block;}
    .btn-outline:hover { background: var(--cream); transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--brown-outline); }
    
    /* Sections */
    .section-pad { padding: 5rem 5%; }
    .section-label { font-size: 1rem; font-weight: 700; text-transform: uppercase; color: var(--pink-accent); margin-bottom: 0.5rem; font-family: 'Fredoka', sans-serif; text-shadow: 1px 1px 0 var(--brown-outline); letter-spacing: 2px;}
    .section-title-dark { font-size: clamp(2.2rem, 4vw, 3.2rem); color: var(--brown-outline); margin-bottom: 1rem; line-height: 1.2;}
    .section-title-dark em { font-style: normal; color: var(--yellow); text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline);}

    /* Hero */
    .hero { min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; align-items: center; padding: 8rem 5% 4rem; gap: 3rem; position: relative; overflow: hidden; }
    .hero-deco { position: absolute; font-size: 5rem; animation: floatDeco 4s ease-in-out infinite; user-select: none; pointer-events: none; filter: drop-shadow(3px 3px 0 var(--brown-outline)); }
    .hero-deco.d1 { top: 15%; left: 5%; animation-delay: 0s; font-size: 4rem; }
    .hero-deco.d2 { bottom: 15%; right: 45%; animation-delay: 2s; font-size: 6rem; }
    .hero-deco.d3 { top: 20%; right: 5%; animation-delay: 1s; font-size: 3rem; }
    @keyframes floatDeco { 0%,100% { transform: translateY(0) rotate(-10deg); } 50% { transform: translateY(-20px) rotate(10deg); } }
    .hero-text { position: relative; z-index: 1; }
    .hero-badge { display: inline-block; background: var(--pink-accent); color: var(--brown-outline); font-size: 0.9rem; font-weight: 700; text-transform: uppercase; font-family: 'Fredoka', sans-serif; padding: 0.5rem 1.2rem; border-radius: 50px; border: 3px solid var(--brown-outline); margin-bottom: 1.5rem; box-shadow: 3px 3px 0 var(--brown-outline); }
    .hero-title { font-size: clamp(2.8rem, 4.5vw, 4rem); line-height: 1.1; color: var(--brown-outline); margin-bottom: 1.2rem; }
    .hero-title em { font-style: normal; color: var(--green); text-shadow: 2px 2px 0 var(--white), 4px 4px 0 var(--brown-outline); display: inline-block; transform: rotate(-2deg);}
    .hero-desc { font-size: 1.1rem; line-height: 1.6; color: var(--text-dark); font-weight: 600; max-width: 450px; margin-bottom: 2.2rem; background: rgba(255,255,255,0.7); padding: 1rem; border-radius: 20px; border: 2px dashed var(--yellow); }
    .hero-actions { display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap; }
    .hero-visual { position: relative; z-index: 1; display: flex; justify-content: center; align-items: center; }
    .product-card-hero { background: var(--white); border-radius: 40px; padding: 2.5rem 2rem; text-align: center; border: 4px solid var(--brown-outline); box-shadow: 12px 12px 0 var(--yellow); max-width: 340px; width: 100%; position: relative; animation: cardBounce 4s ease-in-out infinite; }
    @keyframes cardBounce { 0%,100% { transform: translateY(0) rotate(2deg); } 50% { transform: translateY(-15px) rotate(-1deg); } }
    .product-card-hero .product-emoji { font-size: 7rem; line-height: 1; margin-bottom: 1rem; display: block; filter: drop-shadow(4px 4px 0 var(--brown-outline)); overflow: hidden; display: flex; justify-content: center; align-items: center;}
    .product-card-hero h3 { font-size: 1.6rem; margin-bottom: 0.5rem; }
    .product-card-hero p { font-size: 1rem; color: var(--text-mid); margin-bottom: 1.2rem; font-weight: 600; }
    .product-card-hero .price { font-size: 1.8rem; font-weight: 700; color: var(--white); text-shadow: -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline), 2px 2px 0 var(--brown-outline); background: var(--pink-accent); padding: 0.2rem 1rem; border-radius: 20px; border: 3px solid var(--brown-outline); display: inline-block; transform: rotate(-3deg);}
    .badge-fresh { position: absolute; top: -15px; right: -10px; background: var(--green); color: white; font-size: 0.9rem; font-weight: 700; padding: 0.5rem 1rem; border-radius: 50px; border: 3px solid var(--brown-outline); box-shadow: 3px 3px 0 var(--brown-outline); transform: rotate(10deg); font-family: 'Fredoka', sans-serif; z-index: 5;}

    /* Tim */
    .team-dosen { background: var(--white); border: 4px solid var(--brown-outline); border-radius: 30px; padding: 2rem; max-width: 320px; margin: 0 auto 3rem; box-shadow: 8px 8px 0 var(--yellow); text-align: center; position: relative;}
    .team-dosen img { width: 130px; height: 130px; border-radius: 50%; border: 4px solid var(--brown-outline); margin-bottom: 1rem; object-fit: cover; background: var(--cream); filter: drop-shadow(4px 4px 0 var(--brown-outline)); }
    .team-grid { display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap; }
    .team-card { background: var(--white); border: 3px solid var(--brown-outline); border-radius: 25px; padding: 1.5rem; width: 200px; box-shadow: 6px 6px 0 var(--pink-accent); transition: transform 0.2s; text-align: center; }
    .team-card:hover { transform: translateY(-5px) rotate(2deg); box-shadow: 8px 8px 0 var(--green); }
    .team-card img { width: 90px; height: 90px; border-radius: 50%; border: 3px solid var(--brown-outline); margin-bottom: 1rem; object-fit: cover; background: var(--green-light); filter: drop-shadow(3px 3px 0 var(--brown-outline)); }

    /* Features */
    .features { padding: 5rem 5%; background: var(--yellow); border-top: 4px solid var(--brown-outline); border-bottom: 4px solid var(--brown-outline); position: relative;}
    .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-top: 2rem;}
    .feature-card { background: var(--white); border: 3px solid var(--brown-outline); border-radius: 25px; padding: 2rem 1.5rem; transition: all 0.3s; box-shadow: 6px 6px 0 var(--brown-outline); text-align: center;}
    .feature-card:hover { transform: translateY(-5px); box-shadow: 6px 10px 0 var(--brown-outline); }
    .feature-icon { font-size: 3rem; margin-bottom: 1rem; display: inline-block; filter: drop-shadow(2px 2px 0 var(--brown-outline)); animation: bounce 10s infinite;}
    @keyframes bounce { 0%, 100% {transform: translateY(0);} 50% {transform: translateY(-8px);} }

    /* Produk Grid Mini */
    .produk-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 2rem; padding: 1rem; }
    .produk-card { width: 100%; max-width: 280px; background: var(--white); border-radius: 30px; overflow: hidden; border: 4px solid var(--brown-outline); box-shadow: 8px 8px 0 var(--brown-outline); transition: all 0.2s; cursor: pointer; display: flex; flex-direction: column; text-decoration: none; color: var(--text-dark);}
    .produk-card:hover { transform: translate(-4px, -4px); box-shadow: 12px 12px 0 var(--pink-accent); }
    .produk-img { height: 200px; display: flex; align-items: center; justify-content: center; font-size: 6rem; position: relative; border-bottom: 4px solid var(--brown-outline); overflow: hidden;}
    .produk-img-actual { width: 100%; height: 100%; object-fit: cover; }
    .produk-tag { position: absolute; top: 12px; left: 12px; background: var(--yellow); color: var(--brown-outline); font-size: 0.8rem; padding: 0.4rem 0.8rem; border-radius: 50px; font-weight: 700; border: 2px solid var(--brown-outline); font-family: 'Fredoka', sans-serif; box-shadow: 2px 2px 0 var(--brown-outline); transform: rotate(-5deg); z-index: 2; }
    .produk-tag.new { background: var(--pink-accent); color: white; text-shadow: 1px 1px 0 var(--brown-outline);}
    .produk-info { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; }
    .produk-info h4 { font-size: 1.4rem; margin-bottom: 0.5rem; color: var(--brown-outline); }
    .produk-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;}
    .produk-price { font-weight: 800; color: var(--green); font-size: 1.4rem; text-shadow: 1px 1px 0 var(--brown-outline); }
    .btn-cart-add { background: var(--yellow); color: var(--brown-outline); border: 3px solid var(--brown-outline); width: 45px; height: 45px; border-radius: 50%; font-size: 1.2rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; box-shadow: 2px 2px 0 var(--brown-outline); }
    .btn-cart-add:hover:not(:disabled) { background: var(--green); color: white; transform: scale(1.1) rotate(10deg); }

    /* Testimoni */
    .testi { background: var(--pink-accent); border-top: 4px solid var(--brown-outline); border-bottom: 4px solid var(--brown-outline); }
    .testi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; margin-top: 2rem; }
    .testi-card { background: var(--white); border-radius: 25px; padding: 1.5rem; box-shadow: 6px 6px 0 var(--brown-outline); border: 3px solid var(--brown-outline); transition: transform 0.3s; display: flex; flex-direction: column;}
    .testi-card:hover { transform: translateY(-5px) rotate(1deg); box-shadow: 10px 10px 0 var(--brown-outline); }
    .testi-img { width: 100%; height: 200px; object-fit: cover; border-radius: 15px; border: 3px solid var(--brown-outline); margin-bottom: 1rem; background: var(--yellow-light); }
    .testi-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
    .testi-avatar { width: 50px; height: 50px; border-radius: 50%; border: 3px solid var(--brown-outline); background: var(--green-light); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-family: 'Fredoka', sans-serif; color: var(--brown-outline); font-weight: bold;}
    .stars { color: var(--yellow); font-size: 1.2rem; margin-bottom: 0.5rem; text-shadow: 1px 1px 0 var(--brown-outline); }
    
    /* Forms */
    .card-ui { background: var(--white); border-radius: 30px; padding: 2.5rem; border: 4px solid var(--brown-outline); box-shadow: 10px 10px 0 var(--green-light); margin-top: 2rem; }
    .form-group { margin-bottom: 1.5rem; text-align: left; }
    .form-group label { display: block; font-size: 1rem; color: var(--brown-outline); margin-bottom: 0.5rem; font-weight: 700; font-family: 'Fredoka', sans-serif;}
    .form-control { width: 100%; padding: 1rem; border: 3px solid var(--brown-outline); border-radius: 15px; font-family: 'Quicksand', sans-serif; font-weight: 600; font-size: 1rem; transition: all 0.2s; }
    .file-upload-wrapper { position: relative; overflow: hidden; display: inline-block; width: 100%; margin-bottom: 1rem; }
    .file-upload-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; height: 100%; }
    .btn-upload { background: var(--yellow-light); border: 3px dashed var(--brown-outline); padding: 1.2rem; border-radius: 15px; text-align: center; font-weight: 600; cursor: pointer; display: block; }

    /* Footer CSS Asli */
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
    
    /* Tombol Floating WhatsApp */
    .floating-wa {
      position: fixed;
      bottom: 30px;
      right: 30px;
      background: #25D366; /* Warna Hijau Khas WhatsApp */
      color: white;
      width: 65px;
      height: 65px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.2rem;
      box-shadow: 4px 4px 0 var(--brown-outline);
      border: 3px solid var(--brown-outline);
      z-index: 1000;
      transition: all 0.3s;
      text-decoration: none;
    }
    .floating-wa:hover {
      transform: scale(1.1) rotate(-10deg);
      box-shadow: 6px 6px 0 var(--brown-outline);
      background: #128C7E;
    }
    .floating-wa::before {
      content: "Chat Admin!";
      position: absolute;
      right: 80px;
      background: var(--white);
      color: var(--brown-outline);
      padding: 0.6rem 1.2rem;
      border-radius: 20px;
      font-size: 1rem;
      font-weight: 700;
      border: 3px solid var(--brown-outline);
      box-shadow: 3px 3px 0 var(--brown-outline);
      opacity: 0;
      pointer-events: none;
      transition: all 0.3s;
      white-space: nowrap;
      font-family: 'Fredoka', sans-serif;
    }
    .floating-wa:hover::before {
      opacity: 1;
      right: 85px;
    }

    @media (max-width: 768px) {
      .hero { grid-template-columns: 1fr; padding-top: 9rem; text-align: center; }
      .hero-visual, .hero-deco { display: none; }
      .hero-actions { justify-content: center; }
      .nav-links { display: none; }
      .floating-wa { bottom: 20px; right: 20px; width: 55px; height: 55px; font-size: 1.8rem; }
    }
  </style>
</head>
<body>

  <!-- NAVBAR TOKO -->
  <nav id="store-navbar">
    <a href="index.php" class="nav-logo" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
      <img src="img/logo.jpeg" alt="Logo La-Pina" style="width: 45px; height: 45px; border-radius: 50%; border: 3px solid var(--brown-outline); object-fit: cover; background: var(--white);">
      La<span>-Pina</span>
    </a>
    <div class="nav-links">
      <a href="index.php#inovasi">Inovasi Nanas</a>
      <a href="index.php#tim">Tim Kami</a>
      <a href="keranjang.php" class="nav-cart-wrapper">
        <span class="nav-cart-icon">🛒</span>
        <span id="cart-badge" class="cart-badge">0</span>
      </a>
      <a href="katalog.php" class="nav-cta">Belanja</a>
    </div>
  </nav>

  <main style="padding-top: 80px;">
    <!-- HERO -->
    <section class="hero">
      <div class="hero-deco d1">🍍</div><div class="hero-deco d2">✨</div><div class="hero-deco d3">♻️</div>
      <div class="hero-text">
        <span class="hero-badge">✨ Pemanfaatan Limbah Kulit Nanas ✨</span>
        <h1 class="hero-title">Inovasi Nata De Pina Menuju <em>Zero Waste!</em></h1>
        <p class="hero-desc">Ngemil enak, kenyal, dan sehat sambil nyelamatin bumi! La-Pina adalah inovasi ceria mengolah limbah kulit nanas jadi camilan gemes yang bernilai jual tinggi.</p>
        <div class="hero-actions">
          <a href="katalog.php" class="btn-primary">🛒 Borong Sekarang!</a>
          <a href="#inovasi" class="btn-outline">Kepoin Idenya 👀</a>
        </div>
      </div>
      <div class="hero-visual">
        <?php if(!empty($produk_arr)): $p = $produk_arr[0]; ?>
        <div class="product-card-hero">
          <span class="badge-fresh">Inovasi Kami! 🔥</span>
          <span class="product-emoji" style="<?= $p['foto_produk'] ? '' : 'font-size:7rem;' ?>">
              <?= $p['foto_produk'] ? '<img src="'.htmlspecialchars($p['foto_produk']).'" style="width:100%; border-radius:20px; object-fit:cover; aspect-ratio:1/1;">' : htmlspecialchars($p['emoji']) ?>
          </span>
          <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>
          <p><?= htmlspecialchars($p['tag'] ? $p['tag'] : 'Enak dan Kenyal!') ?></p>
          <span class="price">Rp <?= number_format($p['harga'], 0, ',', '.') ?></span>
        </div>
        <?php else: ?>
          <div class="product-card-hero" style="border-style: dashed; background: var(--cream); box-shadow: none;">
            <span class="product-emoji" style="filter: grayscale(1);">🍍</span>
            <h3 style="color: var(--text-mid);">Menu Belum Dirilis</h3>
            <p>Admin La-Pina lagi masak di dapur nih!</p>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- TIM -->
    <section class="section-pad" id="tim" style="background: var(--yellow-light); border-top: 4px solid var(--brown-outline); border-bottom: 4px solid var(--brown-outline);">
      <div style="text-align: center; margin-bottom: 3rem;">
        <p class="section-label" style="color: var(--brown-outline);">Di Balik Proyek Ini</p>
        <h2 class="section-title-dark">Kenalan Sama <em>Tim Inovator</em> Kami 👋</h2>
      </div>
      <?php if(empty($tim_arr)): ?>
        <div style="text-align:center; padding: 3rem; background: var(--white); border: 3px dashed var(--brown-outline); border-radius: 30px; max-width: 600px; margin: 0 auto;">
          <span style="font-size: 3rem; display: block; margin-bottom: 1rem;">🧑‍💻👩‍💻</span>
          <p style="color: var(--text-mid); font-weight: 700; font-size: 1.1rem;">Data tim belum diisi di Admin.</p>
        </div>
      <?php else: ?>
        <?php foreach(array_filter($tim_arr, fn($t) => strtolower($t['kategori']) == 'dosen') as $d): ?>
        <div class="team-dosen">
          <span style="position:absolute; top:-15px; right:-15px; font-size:3rem; filter:drop-shadow(2px 2px 0 var(--brown-outline)); transform:rotate(15deg);">🎓</span>
          <img src="<?= htmlspecialchars($d['foto_tim'] ? $d['foto_tim'] : 'https://via.placeholder.com/150/FFF9EB/6B4226?text=Foto') ?>">
          <h3 style="margin-bottom:0.3rem;"><?= htmlspecialchars($d['nama_tim']) ?></h3>
          <p style="color:var(--text-mid); font-weight:700;"><?= htmlspecialchars($d['jabatan']) ?></p>
        </div>
        <?php endforeach; ?>
        <div class="team-grid">
          <?php foreach(array_filter($tim_arr, fn($t) => strtolower($t['kategori']) != 'dosen') as $m): ?>
          <div class="team-card">
            <img src="<?= htmlspecialchars($m['foto_tim'] ? $m['foto_tim'] : 'https://via.placeholder.com/150/FFF9EB/6B4226?text=Foto') ?>">
            <h4 style="margin-bottom:0.2rem; color:var(--brown-outline); font-size:1.2rem;"><?= htmlspecialchars($m['nama_tim']) ?></h4>
            <p style="font-size:0.85rem; color:var(--text-mid); font-weight:700;"><?= htmlspecialchars($m['jabatan']) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- FITUR -->
    <section class="features" id="inovasi">
      <div style="text-align: center;"><p class="section-label" style="color: var(--brown-outline);">Misi Zero Waste</p><h2 class="section-title-dark">Kenapa <em>La-Pina</em> Beda?</h2></div>
      <div class="features-grid">
        <div class="feature-card"><span class="feature-icon">♻️</span><h4 style="color:var(--brown-outline); font-size:1.3rem;">Pemanfaatan Limbah</h4><p style="font-weight:600;">Kulit nanas yang tadinya dibuang, kami sulap jadi Nata De Pina bernilai ekonomis tinggi!</p></div>
        <div class="feature-card"><span class="feature-icon">🤸‍♀️</span><h4 style="color:var(--brown-outline); font-size:1.3rem;">Sehat & Kaya Serat</h4><p style="font-weight:600;">Bebas *guilty feeling*! Tekstur kenyalnya kaya serat, cocok nemenin gaya hidup sehatmu.</p></div>
        <div class="feature-card"><span class="feature-icon">🛁</span><h4 style="color:var(--brown-outline); font-size:1.3rem;">Proses Higienis</h4><p style="font-weight:600;">Proses fermentasi super bersih, aman banget buat dikonsumsi setiap hari.</p></div>
        <div class="feature-card"><span class="feature-icon">🛵</span><h4 style="color:var(--brown-outline); font-size:1.3rem;">Dukung Petani Lokal</h4><p style="font-weight:600;">Bahan baku langsung dari petani lokal, berkontribusi ningkatin ekonomi sekitar.</p></div>
      </div>
    </section>

    <!-- KATALOG MINI -->
    <section class="section-pad">
      <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap:wrap; gap:1rem;">
        <div><p class="section-label">Pilih Varian Favoritmu</p><h2 class="section-title-dark">Katalog <em>Lucuk</em> Kami</h2></div>
        <a href="katalog.php" class="btn-outline">Lihat Semua Varian ➔</a>
      </div>
      <div class="produk-grid">
        <?php if(empty($produk_arr)): ?>
          <div style="width: 100%; text-align:center; padding: 3rem; background: var(--white); border: 3px dashed var(--brown-outline); border-radius: 30px;"><p style="font-weight:700; color:var(--text-mid); font-size: 1.2rem;">Belum ada menu yang dirilis nih beb. Tunggu admin ya! 🛒</p></div>
        <?php else: ?>
          <?php foreach($produk_arr as $p): $is_sold = $p['stok'] <= 0; ?>
          <a href="katalog.php?id=<?= $p['id_produk'] ?>" class="produk-card" style="<?= $is_sold ? 'opacity:0.8; filter:grayscale(0.5);' : '' ?>">
            <div class="produk-img" style="<?= $p['foto_produk'] ? '' : $p['bg_style'] ?>">
              <?= $p['foto_produk'] ? '<img src="'.htmlspecialchars($p['foto_produk']).'" class="produk-img-actual">' : $p['emoji'] ?>
              <?php if($is_sold): ?><span class="produk-tag" style="background:var(--danger); color:white;">Habis 😭</span>
              <?php elseif($p['tag']): ?><span class="produk-tag <?= $p['tag_class']=='new'?'new':'' ?>"><?= $p['tag'] ?></span><?php endif; ?>
            </div>
            <div class="produk-info">
              <h4><?= $p['nama_produk'] ?></h4>
              <p style="font-size:0.95rem; color:var(--text-mid); font-weight:600; margin-bottom:1.5rem; flex-grow:1;"><?= $p['deskripsi'] ?></p>
              <div class="produk-footer">
                <span class="produk-price">Rp <?= number_format($p['harga'],0,',','.') ?></span>
                <button class="btn-cart-add" onclick="event.preventDefault(); addToCart(<?= htmlspecialchars(json_encode($p)) ?>, this)" <?= $is_sold ? 'disabled style="background:#ccc;"' : '' ?>><?= $is_sold ? '❌' : '➕' ?></button>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- TESTIMONI -->
    <section class="section-pad testi">
      <div style="text-align: center; margin-bottom: 2rem;">
        <p class="section-label" style="color: white; text-shadow: 1px 1px 0 var(--brown-outline);">Kata Bestie La-Pina</p>
        <h2 class="section-title-dark" style="color: white; text-shadow: 2px 2px 0 var(--brown-outline), -2px -2px 0 var(--brown-outline), 2px -2px 0 var(--brown-outline), -2px 2px 0 var(--brown-outline);">Momen <em>Manis</em> Kalian 📸</h2>
        <p style="color: var(--brown-outline); font-weight: 700; margin-bottom: 1.5rem;">Udah cobain La-Pina? Pamerin foto jajan kamu di sini yuk!</p>
        <button onclick="document.getElementById('form-rev').style.display='block'" class="btn-primary" style="background: var(--yellow); color: var(--brown-outline);">✍️ Tulis Curhatan Kamu!</button>
      </div>

      <div id="form-rev" class="card-ui" style="display:none; max-width:600px; margin:0 auto 3rem; background:var(--cream);">
        <h3 style="text-align:center; margin-bottom:1.5rem;">Kasih Tau Dunia Gimana Rasanya! 🌟</h3>
        <form onsubmit="kirimReview(event)">
          <div class="form-group"><label>Nama Kamu Siapa?</label><input type="text" id="rev-name" class="form-control" required></div>
          <div class="form-group"><label>Status / Asal Mana?</label><input type="text" id="rev-role" class="form-control"></div>
          <div class="form-group"><label>Rating ⭐</label>
            <select id="rev-rating" class="form-control"><option value="5">⭐⭐⭐⭐⭐</option><option value="4">⭐⭐⭐⭐</option><option value="3">⭐⭐⭐</option></select>
          </div>
          <div class="form-group">
            <label>Upload Foto Jajanan Kamu! 📸</label>
            <div class="file-upload-wrapper">
              <div class="btn-upload" id="upload-text">📁 Klik pilih foto!</div>
              <input type="file" id="rev-img" accept="image/*" onchange="document.getElementById('upload-text').innerText='✅ '+this.files[0].name">
            </div>
          </div>
          <div class="form-group"><label>Kesan Pesan</label><textarea id="rev-text" class="form-control" rows="3" required></textarea></div>
          <button type="submit" class="btn-primary" style="width: 100%;">Kirim Review! 🚀</button>
        </form>
      </div>

      <div class="testi-grid">
        <?php if(empty($review_arr)): ?>
          <div style="grid-column: 1 / -1; text-align:center; padding: 3rem; background: var(--white); border: 3px dashed var(--brown-outline); border-radius: 30px;"><p style="font-weight:700; color:var(--text-mid); font-size: 1.2rem;">Belum ada review nih. Jadi yang pertama ngereview yuk! 🌟</p></div>
        <?php else: ?>
          <?php foreach($review_arr as $t): ?>
          <div class="testi-card">
            <div class="testi-header">
              <div class="testi-avatar"><?= strtoupper(substr($t['nama_reviewer'],0,1)) ?></div>
              <div><div style="font-weight:700; color:var(--brown-outline); font-family:'Fredoka', sans-serif; font-size:1.1rem;"><?= htmlspecialchars($t['nama_reviewer']) ?></div><div style="font-size:0.85rem; font-weight:700; color:var(--text-mid);"><?= htmlspecialchars($t['status_asal']) ?></div></div>
            </div>
            <?php if($t['foto_upload']): ?><img src="<?= htmlspecialchars($t['foto_upload']) ?>" class="testi-img"><?php endif; ?>
            <div class="stars"><?= str_repeat('⭐', $t['rating']) ?><?= str_repeat('☆', 5 - $t['rating']) ?></div>
            <p style="font-weight:600; font-size:0.95rem; line-height:1.5;">"<?= htmlspecialchars($t['komentar']) ?>"</p>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer id="store-footer">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="index.php" class="nav-logo" style="text-decoration:none; display: flex; align-items: center; gap: 10px;">
          <img src="img/logo.jpeg" alt="Logo La-Pina" style="width: 50px; height: 50px; border-radius: 50%; border: 3px solid var(--brown-outline); object-fit: cover; background: var(--white);">
          La<span>-Pina</span> ✨
        </a>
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

  <!-- FLOATING WHATSAPP BUTTON -->
  <a href="https://wa.me/628979162404?text=Halo%20Admin%20La-Pina!%20Aku%20mau%20tanya-tanya%20dong~" target="_blank" class="floating-wa">
    <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WA" style="width: 35px; height: 35px; filter: drop-shadow(1px 1px 0 rgba(0,0,0,0.2));">
  </a>

  <script>
    // Navbar scroll effect
    window.addEventListener('scroll', () => {
      const nav = document.getElementById('store-navbar');
      if(nav) nav.classList.toggle('scrolled', window.scrollY > 30);
    });

    // Memori Keranjang (Biar keranjang nggak hilang pas ganti halaman)
    let cart = JSON.parse(localStorage.getItem('lapina_cart')) || [];
    
    function updateCartBadge() {
      const badge = document.getElementById('cart-badge');
      const total = cart.reduce((sum, item) => sum + item.qty, 0);
      if (total > 0) { badge.innerText = total; badge.style.display = 'flex'; } 
      else { badge.style.display = 'none'; }
    }
    window.onload = updateCartBadge;

    function addToCart(product, btn) {
      if (product.stok <= 0) { alert("Yah beb, lagi habis!"); return; }
      // Samakan property sesuai tabel db biar keranjang bisa di proses
      const pId = product.id_produk;
      const existing = cart.find(c => c.id_produk === pId);
      if(existing) { existing.qty += 1; } else { cart.push({ ...product, qty: 1 }); }
      
      localStorage.setItem('lapina_cart', JSON.stringify(cart));
      updateCartBadge();
      
      const oldTxt = btn.innerText; btn.innerText = '✔'; btn.style.background = 'var(--green)'; btn.style.color = 'white';
      setTimeout(() => { btn.innerText = oldTxt; btn.style.background = ''; btn.style.color = ''; }, 800);
    }

    function kirimReview(e) {
      e.preventDefault();
      const btn = e.target.querySelector('button'); btn.disabled = true; btn.innerText = "Kirim...⏳";
      const fd = new FormData();
      fd.append('action', 'add_review');
      fd.append('name', document.getElementById('rev-name').value);
      fd.append('role', document.getElementById('rev-role').value || "Bestie La-Pina");
      fd.append('rating', document.getElementById('rev-rating').value);
      fd.append('text', document.getElementById('rev-text').value);
      if(document.getElementById('rev-img').files[0]) fd.append('img', document.getElementById('rev-img').files[0]);

      fetch('index.php', { method: 'POST', body: fd })
      .then(res => res.json()).then(res => {
        if(res.status==='success') { alert("YAY! Makasih banyak ya reviewnya bestie! 🥰✨"); location.reload(); }
        else { alert("Yah gagal kirim, coba lagi beb!"); }
      }).finally(() => { btn.disabled = false; btn.innerText = "Kirim Review! 🚀"; });
    }
  </script>
</body>
</html>
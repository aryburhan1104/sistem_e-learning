<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_dosen = $_SESSION['id'];
$message = "";

// Tambah Kelas Baru (Menggunakan kode_kelas sesuai database asli)
if (isset($_POST['tambah_kelas'])) {
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $kode_kelas = strtoupper(substr(md5(time()), 0, 5)); 

    $query = "INSERT INTO kelas (nama_kelas, kode_kelas, id_dosen) VALUES ('$nama_kelas', '$kode_kelas', $id_dosen)";
    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Kelas berhasil dibuat! Kode: <b>$kode_kelas</b></div>";
    }
}

// Ambil daftar kelas dengan nama kolom yang benar: kode_kelas
$query_kelas = "SELECT id, nama_kelas, kode_kelas, 
                (SELECT COUNT(*) FROM enrollment WHERE id_kelas = kelas.id) as total_mhs 
                FROM kelas 
                WHERE id_dosen = $id_dosen 
                ORDER BY id DESC";
$result_kelas = mysqli_query($conn, $query_kelas);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kelas - E-Learning Mandala</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%); --primary: #764ba2; --bg: #f9fafb; --text-light: #6b7280; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--bg); display: flex; min-height: 100vh; }

        .sidebar { width: 260px; background: var(--primary-gradient); display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { color: white; font-size: 20px; font-weight: 700; letter-spacing: 0.5px; }
        .sidebar-user { padding: 20px 30px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .user-avatar { width: 60px; height: 60px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .sidebar-menu { padding: 20px; flex-grow: 1; }
        .menu-item { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; font-weight: 500; }
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; font-size: 17px; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; font-weight: 600; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .card-form { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-top: 20px; }
        input { width: 100%; padding: 15px; border: 1px solid #e5e7eb; border-radius: 12px; margin-top: 15px; font-family: inherit; }
        .btn-create { background: var(--primary-gradient); color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-weight: 700; margin-top: 15px; }

        .class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; margin-top: 40px; }
        .class-card { background: white; border-radius: 24px; padding: 30px; border: 1px solid #e5e7eb; transition: 0.3s; position: relative; }
        .class-card:hover { transform: translateY(-5px); border-color: var(--primary); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        
        .info-row { display: flex; align-items: center; gap: 10px; margin: 15px 0 25px; }
        .token-badge { background: #f3f4f6; color: #4b5563; padding: 8px 15px; border-radius: 10px; font-family: monospace; font-weight: 700; font-size: 16px; min-width: 80px; text-align: center; }
        .mhs-badge { background: #ecfdf5; color: #10b981; padding: 8px 15px; border-radius: 10px; font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 6px; }

        .btn-manage { display: block; background: var(--primary-gradient); color: white; text-decoration: none; padding: 12px; border-radius: 12px; text-align: center; font-weight: 600; }
        .alert { padding: 12px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header"><h2>E-Learning Mandala</h2></div>
        <div class="sidebar-user">
            <div class="user-avatar"><i class="fas fa-user-tie"></i></div>
            <h4><?= $_SESSION['nama'] ?></h4>
            <span style="font-size: 11px; opacity: 0.8; text-transform: uppercase;">Lecturer</span>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="materi.php" class="menu-item active"><i class="fas fa-book"></i> Materi Saya</a>
            <a href="penugasan.php" class="menu-item"><i class="fas fa-clipboard-list"></i> Penugasan</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer"><a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
    </aside>

    <main class="main-content">
        <h1 style="font-weight: 700;">Manajemen Kelas</h1>
        
        <div class="card-form">
            <h3 style="border-left: 4px solid var(--primary); padding-left: 15px;">Buat Kelas Baru</h3>
            <form method="POST">
                <input type="text" name="nama_kelas" placeholder="Masukkan Nama Mata Kuliah" required>
                <button type="submit" name="tambah_kelas" class="btn-create">Submit Kelas</button>
            </form>
        </div>

        <?= $message ?>

        <div class="class-grid">
            <?php while($row = mysqli_fetch_assoc($result_kelas)): ?>
            <div class="class-card">
                <h3 style="text-transform: uppercase; font-size: 18px; color: #1f2937; margin-bottom: 5px;"><?= $row['nama_kelas'] ?></h3>
                <div class="info-row">
                    <span class="token-badge" title="Kode Kelas"><?= $row['kode_kelas'] ?></span>
                    <span class="mhs-badge" title="Total Mahasiswa">
                        <i class="fas fa-users"></i> <?= $row['total_mhs'] ?> Mahasiswa
                    </span>
                </div>
                <a href="detail_kelas.php?id=<?= $row['id'] ?>" class="btn-manage">Kelola Materi</a>
            </div>
            <?php endwhile; ?>
        </div>
    </main>
</body>
</html>

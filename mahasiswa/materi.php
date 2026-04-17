<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_mhs = $_SESSION['id'];
$message = "";

if (isset($_POST['join_kelas'])) {
    $kode_kelas = mysqli_real_escape_string($conn, $_POST['kode_kelas']);
    $cek_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE kode_kelas = '$kode_kelas'");
    if (mysqli_num_rows($cek_kelas) > 0) {
        $kelas = mysqli_fetch_assoc($cek_kelas);
        $id_kelas = $kelas['id'];
        $cek_enroll = mysqli_query($conn, "SELECT * FROM enrollment WHERE id_mahasiswa = $id_mhs AND id_kelas = $id_kelas");
        if (mysqli_num_rows($cek_enroll) > 0) {
            $message = "<div class='alert error'>Anda sudah terdaftar di kelas ini!</div>";
        } else {
            mysqli_query($conn, "INSERT INTO enrollment (id_mahasiswa, id_kelas) VALUES ($id_mhs, $id_kelas)");
            $message = "<div class='alert success'>Berhasil bergabung ke kelas: <b>".$kelas['nama_kelas']."</b></div>";
        }
    } else {
        $message = "<div class='alert error'>Kode Kelas tidak ditemukan!</div>";
    }
}

$query_joined = "SELECT k.*, u.nama_lengkap as nama_dosen FROM enrollment e JOIN kelas k ON e.id_kelas = k.id JOIN users u ON k.id_dosen = u.id WHERE e.id_mahasiswa = $id_mhs";
$result_joined = mysqli_query($conn, $query_joined);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Kuliah - E-Learning Mandala</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%); --primary: #764ba2; --bg: #f9fafb; --text-light: #6b7280; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--bg); display: flex; min-height: 100vh; }

        .sidebar { width: 260px; background: var(--primary-gradient); display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { color: white; font-size: 20px; font-weight: 700; }
        .sidebar-user { padding: 20px 30px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .user-avatar { width: 60px; height: 60px; background: rgba(255,255,255,0.2); border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .sidebar-menu { padding: 20px; flex-grow: 1; }
        .menu-item { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; }
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; font-size: 17px; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; font-weight: 600; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .form-join { display: flex; gap: 10px; }
        input { flex-grow: 1; padding: 12px; border: 1px solid #e5e7eb; border-radius: 12px; outline: none; }
        .btn-join { background: var(--primary-gradient); color: white; border: none; padding: 0 25px; border-radius: 12px; cursor: pointer; font-weight: 600; }
        .class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .class-card { background: white; border-radius: 20px; padding: 25px; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .btn-enter { display: block; width: 100%; text-align: center; background: #f5f3ff; color: var(--primary); padding: 12px; border-radius: 12px; text-decoration: none; font-weight: 700; margin-top: 20px; transition: 0.3s; }
        .alert { padding: 12px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }
        .error { background: #fef2f2; color: #ef4444; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header"><h2>E-Learning Mandala</h2></div>
        <div class="sidebar-user">
            <div class="user-avatar"><i class="fas fa-user-graduate"></i></div>
            <h4><?= $_SESSION['nama'] ?></h4>
            <span style="font-size: 11px; opacity: 0.8; text-transform: uppercase;">Student</span>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="materi.php" class="menu-item active"><i class="fas fa-book-open"></i> Materi Kuliah</a>
            <a href="tugas.php" class="menu-item"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
            <a href="nilai.php" class="menu-item"><i class="fas fa-star"></i> Nilai & Kuis</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>
    <main class="main-content">
        <h1 style="margin-bottom: 30px;">Materi Kuliah</h1>
        <?= $message ?>
        <div class="card">
            <h3 style="margin-bottom: 15px;">Gabung Kelas Baru</h3>
            <form method="POST" class="form-join">
                <input type="text" name="kode_kelas" placeholder="Masukkan Kode Kelas" required>
                <button type="submit" name="join_kelas" class="btn-join">Gabung Sekarang</button>
            </form>
        </div>
        <div class="class-grid">
            <?php while($row = mysqli_fetch_assoc($result_joined)): ?>
            <div class="class-card">
                <h4 style="margin-bottom: 5px;"><?= $row['nama_kelas'] ?></h4>
                <p style="color: var(--text-light); font-size: 14px;"><i class="fas fa-user-tie"></i> <?= $row['nama_dosen'] ?></p>
                <a href="lihat_materi.php?id=<?= $row['id'] ?>" class="btn-enter">Buka Materi</a>
            </div>
            <?php endwhile; ?>
        </div>
    </main>
</body>
</html>

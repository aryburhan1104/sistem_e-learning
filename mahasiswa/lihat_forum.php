<?php
require '../config.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit();
}

$id_kelas = $_GET['id'];
$id_user = $_SESSION['id'];
$role = $_SESSION['role'];

// Cek akses (Dosen harus pemilik kelas, Mahasiswa harus terdaftar)
if ($role === 'dosen') {
    $cek_akses = mysqli_query($conn, "SELECT * FROM kelas WHERE id = $id_kelas AND id_dosen = $id_user");
} else {
    $cek_akses = mysqli_query($conn, "SELECT * FROM enrollment WHERE id_kelas = $id_kelas AND id_mahasiswa = $id_user");
}

if (mysqli_num_rows($cek_akses) == 0) {
    die("Anda tidak memiliki akses ke forum ini.");
}

$kelas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kelas WHERE id = $id_kelas"));

// Proses Tambah Topik
$message = "";
if (isset($_POST['tambah_topik'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    
    $query = "INSERT INTO forum_topik (id_kelas, id_user, judul, isi) VALUES ($id_kelas, $id_user, '$judul', '$isi')";
    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Topik diskusi berhasil diterbitkan!</div>";
    }
}

// Ambil Daftar Topik
$query_topik = "SELECT t.*, u.nama_lengkap, u.role,
                (SELECT COUNT(*) FROM forum_komentar WHERE id_topik = t.id) as jumlah_balasan
                FROM forum_topik t 
                JOIN users u ON t.id_user = u.id 
                WHERE t.id_kelas = $id_kelas 
                ORDER BY t.created_at DESC";
$result_topik = mysqli_query($conn, $query_topik);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - <?= $kelas['nama_kelas'] ?></title>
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
        .menu-item { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; font-weight: 500; }
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; font-size: 17px; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; border-radius: 12px; transition: 0.3s; font-weight: 600; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; border: 1px solid #f1f5f9; }
        .btn-back { text-decoration: none; color: var(--primary); font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; }
        
        .topic-item { background: white; border: 1px solid #f1f5f9; border-radius: 18px; padding: 20px; margin-bottom: 15px; transition: 0.3s; display: flex; align-items: center; justify-content: space-between; text-decoration: none; color: inherit; }
        .topic-item:hover { transform: translateX(10px); border-color: var(--primary); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        
        .badge-role { font-size: 10px; padding: 4px 8px; border-radius: 6px; font-weight: 700; margin-left: 10px; }
        .badge-dosen { background: #fee2e2; color: #ef4444; }
        .badge-mhs { background: #e0e7ff; color: #4f46e5; }
        
        .input-text { width: 100%; padding: 12px 15px; border: 1px solid #e5e7eb; border-radius: 12px; outline: none; margin-bottom: 15px; font-family: inherit; }
        .btn-submit { background: var(--primary-gradient); color: white; border: none; padding: 12px 25px; border-radius: 12px; cursor: pointer; font-weight: 600; }
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header"><h2>E-Learning Mandala</h2></div>
        <div class="sidebar-user">
            <div class="user-avatar"><i class="fas <?= $role === 'dosen' ? 'fa-user-tie' : 'fa-user-graduate' ?>"></i></div>
            <h4><?= $_SESSION['nama'] ?></h4>
            <span style="font-size: 11px; opacity: 0.8; text-transform: uppercase;"><?= $role === 'dosen' ? 'Lecturer' : 'Student' ?></span>
        </div>
        <nav class="sidebar-menu">
            <?php if($role === 'dosen'): ?>
                <a href="dashboard.php" class="menu-item"><i class="fas fa-th-large"></i> Dashboard</a>
                <a href="materi.php" class="menu-item"><i class="fas fa-book"></i> Materi Saya</a>
                <a href="penugasan.php" class="menu-item"><i class="fas fa-clipboard-list"></i> Penugasan</a>
                <a href="forum.php" class="menu-item active"><i class="fas fa-comments"></i> Forum Diskusi</a>
            <?php else: ?>
                <a href="dashboard.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="materi.php" class="menu-item"><i class="fas fa-book-open"></i> Materi Kuliah</a>
                <a href="tugas.php" class="menu-item"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
                <a href="nilai.php" class="menu-item"><i class="fas fa-star"></i> Nilai & Kuis</a>
                <a href="forum.php" class="menu-item active"><i class="fas fa-comments"></i> Forum Diskusi</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="forum.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Forum</a>
        <h1 style="font-size: 28px; margin-bottom: 5px;">Forum: <?= $kelas['nama_kelas'] ?></h1>
        <p style="color: var(--text-light); margin-bottom: 30px;">Ruang diskusi khusus mata kuliah ini.</p>

        <?= $message ?>

        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-plus-circle"></i> Mulai Diskusi Baru</h3>
            <form method="POST">
                <input type="text" name="judul" placeholder="Subjek / Judul Diskusi" class="input-text" required>
                <textarea name="isi" placeholder="Tuliskan pesan atau pertanyaan Anda di sini..." class="input-text" style="min-height: 100px;" required></textarea>
                <button type="submit" name="tambah_topik" class="btn-submit">Terbitkan Topik</button>
            </form>
        </div>

        <div>
            <h3 style="margin-bottom: 20px;">Topik Terkini</h3>
            <?php while($t = mysqli_fetch_assoc($result_topik)): ?>
            <a href="diskusi.php?id=<?= $t['id'] ?>" class="topic-item">
                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="width: 45px; height: 45px; background: #f3f4f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--primary);">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 17px; margin-bottom: 2px; color: #1f2937;"><?= $t['judul'] ?></h4>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 13px; font-weight: 600; color: #4b5563;"><?= $t['nama_lengkap'] ?></span>
                            <span class="badge-role <?= $t['role'] === 'dosen' ? 'badge-dosen' : 'badge-mhs' ?>"><?= strtoupper($t['role']) ?></span>
                            <span style="font-size: 12px; color: var(--text-light);">• <?= date('d M, H:i', strtotime($t['created_at'])) ?></span>
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 18px; font-weight: 700; color: var(--primary);"><?= $t['jumlah_balasan'] ?></div>
                    <div style="font-size: 11px; text-transform: uppercase; color: var(--text-light); font-weight: 600;">Balasan</div>
                </div>
            </a>
            <?php endwhile; if(mysqli_num_rows($result_topik) == 0): ?>
                <div style="text-align: center; padding: 40px; color: #9ca3af; background: white; border-radius: 18px;">
                    Belum ada topik diskusi di kelas ini. Jadilah yang pertama memulai!
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

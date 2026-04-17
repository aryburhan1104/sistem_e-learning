<?php
require '../config.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit();
}

$id_user = $_SESSION['id'];
$role = $_SESSION['role'];

// Ambil daftar kelas berdasarkan role
if ($role === 'dosen') {
    $query = "SELECT * FROM kelas WHERE id_dosen = $id_user ORDER BY nama_kelas ASC";
} else {
    $query = "SELECT k.*, u.nama_lengkap as nama_dosen 
              FROM enrollment e 
              JOIN kelas k ON e.id_kelas = k.id 
              JOIN users u ON k.id_dosen = u.id
              WHERE e.id_mahasiswa = $id_user 
              ORDER BY k.nama_kelas ASC";
}
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Diskusi - E-Learning Mandala</title>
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

        .header-section { margin-bottom: 40px; }
        .forum-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; }
        .class-card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); transition: 0.3s; border: 1px solid #f1f5f9; position: relative; overflow: hidden; }
        .class-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .class-icon { width: 60px; height: 60px; background: #f5f3ff; color: var(--primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px; }
        .btn-enter { display: inline-flex; align-items: center; gap: 10px; background: var(--primary-gradient); color: white; text-decoration: none; padding: 12px 25px; border-radius: 12px; font-weight: 600; margin-top: 20px; transition: 0.3s; }
        .btn-enter:hover { opacity: 0.9; gap: 15px; }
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
        <div class="header-section">
            <h1 style="font-size: 32px; font-weight: 700; color: #1f2937;">Forum Diskusi</h1>
            <p style="color: var(--text-light);">Pilih kelas untuk mulai berdiskusi dengan teman dan dosen.</p>
        </div>

        <div class="forum-grid">
            <?php while($row = mysqli_fetch_assoc($result)): ?>
            <div class="class-card">
                <div class="class-icon"><i class="fas fa-comments"></i></div>
                <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 5px;"><?= $row['nama_kelas'] ?></h3>
                <?php if($role === 'mahasiswa'): ?>
                    <p style="color: var(--text-light); font-size: 14px;"><i class="fas fa-user-tie"></i> <?= $row['nama_dosen'] ?></p>
                <?php else: ?>
                    <p style="color: var(--text-light); font-size: 14px;"><i class="fas fa-key"></i> Mode Pengelola Forum</p>
                <?php endif; ?>
                
                <a href="lihat_forum.php?id=<?= $row['id'] ?>" class="btn-enter">Buka Forum <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php endwhile; if(mysqli_num_rows($result) == 0): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px; background: white; border-radius: 24px; border: 1px dashed #e2e8f0;">
                    <i class="fas fa-folder-open" style="font-size: 48px; color: #e5e7eb; margin-bottom: 20px;"></i>
                    <p style="color: #9ca3af;">Belum ada kelas yang tersedia untuk Anda.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_mhs = $_SESSION['id'];

// Ambil daftar kelas yang diikuti mahasiswa dan memiliki minimal 1 tugas
$query_kelas = mysqli_query($conn, "SELECT DISTINCT k.id, k.nama_kelas, (SELECT COUNT(*) FROM tugas t WHERE t.id_kelas = k.id) as jumlah_tugas 
                                   FROM enrollment e 
                                   JOIN kelas k ON e.id_kelas = k.id 
                                   JOIN tugas t ON k.id = t.id_kelas 
                                   WHERE e.id_mahasiswa = $id_mhs");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya - E-Learning Mandala</title>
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
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; font-weight: 600; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; margin-top: 30px; }
        .class-card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); transition: 0.3s; border: 1px solid #f1f5f9; display: flex; flex-direction: column; justify-content: space-between; }
        .class-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .class-icon { width: 50px; height: 50px; background: #f5f3ff; color: var(--primary); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 20px; }
        .btn-view { background: var(--primary-gradient); color: white; text-decoration: none; padding: 12px; border-radius: 12px; text-align: center; font-weight: 600; font-size: 14px; margin-top: 20px; }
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
            <a href="materi.php" class="menu-item"><i class="fas fa-book-open"></i> Materi Kuliah</a>
            <a href="tugas.php" class="menu-item active"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
            <a href="nilai.php" class="menu-item"><i class="fas fa-star"></i> Nilai & Kuis</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer"><a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
    </aside>

    <main class="main-content">
        <h1>Tugas Kuliah</h1>
        <p style="color: var(--text-light);">Pilih mata kuliah untuk melihat daftar penugasan.</p>

        <div class="class-grid">
            <?php while($row = mysqli_fetch_assoc($query_kelas)): ?>
            <div class="class-card">
                <div>
                    <div class="class-icon"><i class="fas fa-graduation-cap"></i></div>
                    <h3 style="font-size: 18px; margin-bottom: 5px;"><?= $row['nama_kelas'] ?></h3>
                    <p style="color: var(--text-light); font-size: 14px;"><?= $row['jumlah_tugas'] ?> Penugasan Ditemukan</p>
                </div>
                <a href="detail_tugas.php?id=<?= $row['id'] ?>" class="btn-view">Lihat Tugas</a>
            </div>
            <?php endwhile; if(mysqli_num_rows($query_kelas) == 0): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                    <i class="fas fa-tasks" style="font-size: 48px; color: #e5e7eb; margin-bottom: 15px; display: block;"></i>
                    <p style="color: #9ca3af;">Belum ada tugas yang diterbitkan untuk kelas Anda.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

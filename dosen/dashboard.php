<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_dosen = $_SESSION['id'];

// Hitung Total Materi asli dari DB
$query_materi = mysqli_query($conn, "SELECT COUNT(*) as total FROM materi WHERE id_dosen = $id_dosen");
$total_materi = mysqli_fetch_assoc($query_materi)['total'];

// Hitung Total Mahasiswa unik yang bergabung di kelas dosen ini
$query_mhs = mysqli_query($conn, "SELECT COUNT(DISTINCT e.id_mahasiswa) as total 
                                  FROM enrollment e 
                                  JOIN kelas k ON e.id_kelas = k.id 
                                  WHERE k.id_dosen = $id_dosen");
$total_mhs = mysqli_fetch_assoc($query_mhs)['total'];

// Ambil materi terbaru
$materi_terbaru = mysqli_query($conn, "SELECT m.*, k.nama_kelas 
                                       FROM materi m 
                                       JOIN kelas k ON m.id_kelas = k.id 
                                       WHERE m.id_dosen = $id_dosen 
                                       ORDER BY m.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - E-Learning Mandala</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%); --primary: #764ba2; --bg: #f9fafb; --text-light: #6b7280; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--bg); display: flex; min-height: 100vh; }

        /* Sidebar MASTER Style */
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
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; border-radius: 12px; transition: 0.3s; font-weight: 600; }

        /* Main Content */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .header-flex { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
        .date-display { background: white; padding: 12px 25px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); color: var(--primary); font-weight: 700; display: flex; align-items: center; gap: 10px; border: 1px solid #eee; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 60px; height: 60px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .icon-materi { background: #f5f3ff; color: #7c3aed; }
        .icon-mhs { background: #ecfdf5; color: #10b981; }

        .recent-card { background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .recent-card h3 { margin-bottom: 25px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }
        .list-item { display: flex; align-items: center; padding: 15px 0; border-bottom: 1px solid #f1f5f9; }
        .list-item:last-child { border: none; }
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
            <a href="dashboard.php" class="menu-item active"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="materi.php" class="menu-item"><i class="fas fa-book"></i> Materi Saya</a>
            <a href="penugasan.php" class="menu-item"><i class="fas fa-clipboard-list"></i> Penugasan</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header-flex">
            <div>
                <h1 style="font-size: 32px; font-weight: 700; color: #1f2937;">Panel Dosen</h1>
                <p style="color: var(--text-light);">Selamat datang kembali di E-Learning Mandala.</p>
            </div>
            <div class="date-display">
                <i class="far fa-calendar-alt"></i>
                <?= tanggal_indo(); ?>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-materi"><i class="fas fa-file-alt"></i></div>
                <div>
                    <h2 style="font-size: 28px;"><?= $total_materi ?></h2>
                    <p style="color: var(--text-light); font-size: 14px;">Total Materi</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-mhs"><i class="fas fa-users"></i></div>
                <div>
                    <h2 style="font-size: 28px;"><?= $total_mhs ?></h2>
                    <p style="color: var(--text-light); font-size: 14px;">Mahasiswa Aktif</p>
                </div>
            </div>
        </div>

        <div class="recent-card">
            <h3>Materi Terbaru</h3>
            <?php while($row = mysqli_fetch_assoc($materi_terbaru)): ?>
            <div class="list-item">
                <div style="width: 40px; height: 40px; background: #f3f4f6; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-right: 15px; color: var(--primary);">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div style="flex-grow: 1;">
                    <h4 style="font-size: 16px;"><?= $row['judul'] ?></h4>
                    <p style="font-size: 13px; color: var(--text-light);">Kelas: <?= $row['nama_kelas'] ?></p>
                </div>
                <div style="text-align: right; color: var(--text-light); font-size: 12px;">
                    <?= date('d M Y', strtotime($row['created_at'])) ?>
                </div>
            </div>
            <?php endwhile; if(mysqli_num_rows($materi_terbaru) == 0): ?>
            <p style="padding: 20px; color: #9ca3af; text-align: center;">Belum ada materi yang diunggah.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

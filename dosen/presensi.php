<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_materi = $_GET['id_materi'];
$id_kelas = $_GET['id_kelas'];
$id_dosen = $_SESSION['id'];

// Keamanan: Cek apakah kelas ini milik dosen ybs
$cek_kelas = mysqli_query($conn, "SELECT id FROM kelas WHERE id = $id_kelas AND id_dosen = $id_dosen");
if (mysqli_num_rows($cek_kelas) == 0) { die("Akses ditolak."); }

// Info Materi & Kelas
$materi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT judul FROM materi WHERE id = $id_materi"));
$kelas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id = $id_kelas"));

// Ambil Daftar Mahasiswa di Kelas (Urut Abjad)
$query_mhs = mysqli_query($conn, "SELECT u.id, u.nama_lengkap, p.status 
                                  FROM enrollment e 
                                  JOIN users u ON e.id_mahasiswa = u.id 
                                  LEFT JOIN presensi p ON u.id = p.id_mahasiswa AND p.id_materi = $id_materi
                                  WHERE e.id_kelas = $id_kelas 
                                  ORDER BY u.nama_lengkap ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kehadiran - E-Learning Mandala</title>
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
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { text-align: left; padding: 15px; border-bottom: 2px solid #f1f5f9; color: var(--text-light); text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .badge { padding: 8px 15px; border-radius: 10px; font-size: 11px; font-weight: 700; display: inline-block; }
        .status-H { background: #ecfdf5; color: #10b981; }
        .status-S { background: #fefce8; color: #eab308; }
        .status-A { background: #fef2f2; color: #ef4444; }
        .status-none { background: #f3f4f6; color: #9ca3af; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; font-weight: 600; }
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
            <a href="#" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="detail_kelas.php?id=<?= $id_kelas ?>" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali ke Materi</a>
        <h1 style="margin: 20px 0 10px;">Presensi Mahasiswa</h1>
        <p style="color: var(--text-light); margin-bottom: 30px;">Materi: <b><?= $materi['judul'] ?></b> | Kelas: <?= $kelas['nama_kelas'] ?></p>

        <div class="card">
            <h3>Daftar Kehadiran</h3>
            <table>
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Nama Lengkap</th>
                        <th width="150">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = mysqli_fetch_assoc($query_mhs)): 
                        $status = $row['status'] ? $row['status'] : '-';
                        $status_label = "Belum Absen";
                        $badge_class = "status-none";
                        if($status == 'H') { $status_label = "HADIR"; $badge_class = "status-H"; }
                        elseif($status == 'S') { $status_label = "SAKIT / IZIN"; $badge_class = "status-S"; }
                        elseif($status == 'A') { $status_label = "ALFA"; $badge_class = "status-A"; }
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td style="font-weight: 600;"><?= $row['nama_lengkap'] ?></td>
                        <td><span class="badge <?= $badge_class ?>"><?= $status_label ?></span></td>
                    </tr>
                    <?php endwhile; if(mysqli_num_rows($query_mhs) == 0): ?>
                        <tr><td colspan="3" align="center" style="padding: 40px; color: #9ca3af;">Belum ada mahasiswa yang bergabung.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>

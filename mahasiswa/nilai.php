<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_mhs = $_SESSION['id'];

// Ambil kuis dari kelas yang diikuti - Termasuk Nilai
$query_kuis = "SELECT k.*, kl.nama_kelas, u.nama_lengkap as nama_dosen,
               (SELECT id FROM jawaban_kuis WHERE id_kuis = k.id AND id_mahasiswa = $id_mhs) as sudah_kerjakan,
               (SELECT nilai FROM jawaban_kuis WHERE id_kuis = k.id AND id_mahasiswa = $id_mhs) as nilai_kuis
               FROM kuis k 
               JOIN kelas kl ON k.id_kelas = kl.id 
               JOIN enrollment e ON kl.id = e.id_kelas 
               JOIN users u ON k.id_dosen = u.id
               WHERE e.id_mahasiswa = $id_mhs 
               ORDER BY k.created_at DESC";
$result_kuis = mysqli_query($conn, $query_kuis);

// Ambil nilai tugas
$query_tugas = "SELECT t.judul, k.nama_kelas, pt.nilai, pt.file_path 
                FROM pengumpulan_tugas pt 
                JOIN tugas t ON pt.id_tugas = t.id 
                JOIN kelas k ON t.id_kelas = k.id 
                WHERE pt.id_mahasiswa = $id_mhs";
$result_tugas = mysqli_query($conn, $query_tugas);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nilai & Kuis - E-Learning Mandala</title>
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
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .card h3 { margin-bottom: 20px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; border-bottom: 1px solid #f1f5f9; color: var(--text-light); font-size: 13px; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .badge { padding: 6px 12px; border-radius: 10px; font-size: 11px; font-weight: 700; }
        .badge-success { background: #ecfdf5; color: #10b981; }
        .badge-warning { background: #fffbeb; color: #f59e0b; }
        .btn-start { background: var(--primary-gradient); color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 600; }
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
            <a href="tugas.php" class="menu-item"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
            <a href="nilai.php" class="menu-item active"><i class="fas fa-star"></i> Nilai & Kuis</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <h1 style="margin-bottom: 30px;">Nilai & Kuis</h1>

        <div class="card">
            <h3>Daftar Kuis Aktif</h3>
            <table>
                <thead><tr><th>Judul Kuis</th><th>Kelas / Dosen</th><th>Status</th><th>Nilai</th><th width="150">Aksi</th></tr></thead>
                <tbody>
                    <?php while($k = mysqli_fetch_assoc($result_kuis)): ?>
                    <tr>
                        <td><b><?= $k['judul'] ?></b></td>
                        <td>
                            <span style="font-size: 13px;"><?= $k['nama_kelas'] ?></span><br>
                            <span style="font-size: 11px; color: var(--text-light);"><?= $k['nama_dosen'] ?></span>
                        </td>
                        <td>
                            <?php if($k['sudah_kerjakan']): ?>
                                <span class="badge badge-success">SUDAH DIKERJAKAN</span>
                            <?php else: ?>
                                <span class="badge badge-warning">BELUM DIKERJAKAN</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if($k['sudah_kerjakan']): ?>
                                <span style="font-size: 18px; font-weight: 700; color: var(--primary);"><?= $k['nilai_kuis'] !== null ? $k['nilai_kuis'] : '--' ?></span>
                            <?php else: ?>
                                <span style="color: #9ca3af;">--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if(!$k['sudah_kerjakan']): ?>
                                <a href="kerjakan_kuis.php?id=<?= $k['id'] ?>" class="btn-start"><i class="fas fa-edit"></i> Kerjakan Sekarang</a>
                            <?php else: ?>
                                <span style="font-size: 12px; color: #10b981; font-weight: 600;"><i class="fas fa-check-circle"></i> Selesai</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; if(mysqli_num_rows($result_kuis) == 0): ?>
                        <tr><td colspan="4" align="center" style="padding: 30px; color: #9ca3af;">Belum ada kuis yang tersedia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Rekapitulasi Nilai Tugas</h3>
            <table>
                <thead><tr><th>Nama Tugas</th><th>Kelas</th><th>Nilai</th></tr></thead>
                <tbody>
                    <?php while($t = mysqli_fetch_assoc($result_tugas)): ?>
                    <tr>
                        <td><b><?= $t['judul'] ?></b></td>
                        <td><?= $t['nama_kelas'] ?></td>
                        <td>
                            <span style="font-size: 18px; font-weight: 700; color: var(--primary);"><?= $t['nilai'] ? $t['nilai'] : '--' ?></span>
                        </td>
                    </tr>
                    <?php endwhile; if(mysqli_num_rows($result_tugas) == 0): ?>
                        <tr><td colspan="3" align="center" style="padding: 30px; color: #9ca3af;">Belum ada nilai tugas yang keluar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>

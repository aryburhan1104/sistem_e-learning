<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_mhs = $_SESSION['id'];
$id_kelas = $_GET['id'];
$message = "";

$query_info = mysqli_query($conn, "SELECT * FROM kelas WHERE id = $id_kelas");
$kelas = mysqli_fetch_assoc($query_info);

if (isset($_POST['upload_tugas'])) {
    $id_tugas = $_POST['id_tugas'];
    $cek_tugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT deadline FROM tugas WHERE id = $id_tugas"));
    if (strtotime(date('Y-m-d H:i:s')) > strtotime($cek_tugas['deadline'])) {
        $message = "<div class='alert error'>Maaf, deadline sudah lewat!</div>";
    } else {
        $filename = "TUGAS_" . time() . "_" . $_FILES['jawaban']['name'];
        if (move_uploaded_file($_FILES['jawaban']['tmp_name'], "../uploads/" . $filename)) {
            mysqli_query($conn, "DELETE FROM pengumpulan_tugas WHERE id_tugas = $id_tugas AND id_mahasiswa = $id_mhs");
            mysqli_query($conn, "INSERT INTO pengumpulan_tugas (id_tugas, id_mahasiswa, file_path) VALUES ($id_tugas, $id_mhs, '$filename')");
            $message = "<div class='alert success'>Tugas berhasil dikirim!</div>";
        }
    }
}

$query_tugas = mysqli_query($conn, "SELECT t.*, p.file_path, p.nilai 
                                    FROM tugas t 
                                    LEFT JOIN pengumpulan_tugas p ON t.id = p.id_tugas AND p.id_mahasiswa = $id_mhs 
                                    WHERE t.id_kelas = $id_kelas 
                                    ORDER BY t.deadline ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas - <?= $kelas['nama_kelas'] ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%); --primary: #764ba2; --bg: #f9fafb; --text-light: #6b7280; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--bg); display: flex; min-height: 100vh; }

        /* Sidebar MASTER Style - RE-FIXED */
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

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border-left: 5px solid #f97316; margin-bottom: 25px; }
        .badge { padding: 5px 12px; border-radius: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .btn-upload { background: var(--primary-gradient); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; font-weight: 600; }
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
            <a href="materi.php" class="menu-item"><i class="fas fa-book-open"></i> Materi Kuliah</a>
            <a href="tugas.php" class="menu-item active"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
            <a href="nilai.php" class="menu-item"><i class="fas fa-star"></i> Nilai & Kuis</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="tugas.php" style="text-decoration: none; color: var(--primary); font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Kelas
        </a>
        <h1 style="margin-top: 25px; font-size: 28px; font-weight: 700;"><?= $kelas['nama_kelas'] ?></h1>
        <p style="color: var(--text-light); margin-bottom: 35px;">Berikut adalah daftar penugasan untuk mata kuliah ini.</p>
        
        <?= $message ?>

        <?php while($row = mysqli_fetch_assoc($query_tugas)): 
            $is_done = !empty($row['file_path']);
            $is_late = strtotime(date('Y-m-d H:i:s')) > strtotime($row['deadline']);
        ?>
        <div class="card" style="border-left-color: <?= $is_done ? '#10b981' : '#f97316' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="flex: 1;">
                    <h3 style="margin-bottom: 5px; color: #1f2937;"><?= $row['judul'] ?></h3>
                    <p style="color: var(--text-light); font-size: 14px; margin: 10px 0; line-height: 1.6;"><?= $row['instruksi'] ?></p>
                    <div style="display: flex; gap: 20px; margin-top: 15px;">
                        <span style="color: #ef4444; font-size: 13px; font-weight: 600;"><i class="fas fa-clock"></i> Deadline: <?= date('d M Y, H:i', strtotime($row['deadline'])) ?></span>
                        <?php if($row['nilai']): ?>
                            <span style="color: #10b981; font-size: 13px; font-weight: 700;"><i class="fas fa-check-circle"></i> Nilai: <?= $row['nilai'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="text-align: right;">
                    <?php if($is_done): ?>
                        <span class="badge" style="background: #ecfdf5; color: #10b981;">Sudah Terkirim</span>
                    <?php else: ?>
                        <span class="badge" style="background: #fff7ed; color: #f97316;">Belum Dikerjakan</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if(!$is_late || $is_done): ?>
            <form method="POST" enctype="multipart/form-data" style="margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 20px; display: flex; gap: 15px; align-items: center;">
                <input type="hidden" name="id_tugas" value="<?= $row['id'] ?>">
                <input type="file" name="jawaban" style="font-size: 13px; color: var(--text-light);" required>
                <button type="submit" name="upload_tugas" class="btn-upload"><?= $is_done ? 'Update Jawaban' : 'Kirim Tugas Sekarang' ?></button>
            </form>
            <?php endif; ?>
        </div>
        <?php endwhile; if(mysqli_num_rows($query_tugas) == 0): ?>
            <p style="text-align: center; color: #9ca3af; padding: 40px;">Belum ada tugas untuk mata kuliah ini.</p>
        <?php endif; ?>
    </main>
</body>
</html>

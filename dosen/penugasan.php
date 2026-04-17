<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_dosen = $_SESSION['id'];
$message = "";

// Proses Tambah Tugas Baru
if (isset($_POST['tambah_tugas'])) {
    $id_kelas = $_POST['id_kelas'];
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $instruksi = mysqli_real_escape_string($conn, $_POST['instruksi']);
    $deadline = $_POST['deadline'];

    $query = "INSERT INTO tugas (id_kelas, judul, instruksi, deadline, id_dosen) VALUES ($id_kelas, '$judul', '$instruksi', '$deadline', $id_dosen)";
    if (mysqli_query($conn, $query)) {
        $message = "<div class='alert success'>Tugas baru berhasil diterbitkan!</div>";
    }
}

// Proses Tambah Kuis Baru
if (isset($_POST['tambah_kuis'])) {
    $id_kelas = $_POST['id_kelas'];
    $judul = mysqli_real_escape_string($conn, $_POST['judul_kuis']);
    $isi_kuis = mysqli_real_escape_string($conn, $_POST['isi_kuis']);
    
    $query_kuis = "INSERT INTO kuis (id_kelas, id_dosen, judul, isi_kuis) VALUES ($id_kelas, $id_dosen, '$judul', '$isi_kuis')";
    if (mysqli_query($conn, $query_kuis)) {
        $message = "<div class='alert success'>Kuis baru berhasil diterbitkan!</div>";
    }
}

$query_kelas_opt = mysqli_query($conn, "SELECT * FROM kelas WHERE id_dosen = $id_dosen");
$query_tugas = mysqli_query($conn, "SELECT t.*, k.nama_kelas 
                                    FROM tugas t 
                                    JOIN kelas k ON t.id_kelas = k.id 
                                    WHERE t.id_dosen = $id_dosen 
                                    ORDER BY t.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penugasan - E-Learning Mandala</title>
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
        select, input, textarea { width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 15px; outline: none; font-family: 'Outfit', sans-serif; }
        .btn-submit { background: var(--primary-gradient); color: white; border: none; padding: 12px; border-radius: 12px; cursor: pointer; font-weight: 600; width: 100%; transition: 0.3s; }
        .btn-submit:hover { opacity: 0.9; transform: translateY(-2px); }
        
        .scrollable-area { max-height: 380px; overflow-y: auto; padding-right: 10px; }
        .scrollable-area::-webkit-scrollbar { width: 5px; }
        .scrollable-area::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-light); border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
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
            <a href="materi.php" class="menu-item"><i class="fas fa-book"></i> Materi Saya</a>
            <a href="penugasan.php" class="menu-item active"><i class="fas fa-clipboard-list"></i> Penugasan</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <h1 style="margin-bottom: 30px;">Kelola Penugasan & Kuis</h1>
        <?= $message ?>
        
        <div style="display: grid; grid-template-columns: 1fr 2.5fr; gap: 30px;">
            <div class="card">
                <h3>Buat Tugas Baru</h3>
                <form method="POST">
                    <?php mysqli_data_seek($query_kelas_opt, 0); ?>
                    <select name="id_kelas" required>
                        <option value="">Pilih Kelas...</option>
                        <?php while($c = mysqli_fetch_assoc($query_kelas_opt)): ?>
                            <option value="<?= $c['id'] ?>"><?= $c['nama_kelas'] ?></option>
                        <?php endwhile; ?>
                    </select>
                    <input type="text" name="judul" placeholder="Judul Tugas" required>
                    <textarea name="instruksi" placeholder="Instruksi Tugas..." rows="4"></textarea>
                    <input type="datetime-local" name="deadline" required>
                    <button type="submit" name="tambah_tugas" class="btn-submit">Terbitkan Tugas</button>
                </form>
            </div>
            
            <div class="card">
                <h3>Riwayat Tugas</h3>
                <div class="scrollable-area">
                    <table>
                        <thead><tr><th>Judul / Kelas</th><th>Deadline</th><th width="80">Aksi</th></tr></thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($query_tugas)): ?>
                            <tr>
                                <td>
                                    <b><?= $row['judul'] ?></b><br>
                                    <span style="font-size: 12px; color: var(--text-light);"><?= $row['nama_kelas'] ?></span>
                                </td>
                                <td><span style="color: #ef4444; font-size: 13px; font-weight: 600;"><?= date('d M Y, H:i', strtotime($row['deadline'])) ?></span></td>
                                <td>
                                    <a href="lihat_jawaban.php?id=<?= $row['id'] ?>" style="color: var(--primary); font-size: 18px;" title="Lihat Jawaban & Beri Nilai"><i class="fas fa-users-viewfinder"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; if(mysqli_num_rows($query_tugas) == 0): ?>
                                <tr><td colspan="3" align="center" style="padding: 20px; color: #9ca3af;">Belum ada tugas yang dibuat.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BLOK PEMBUATAN KUIS -->
        <div class="card">
            <h3>Buat Kuis Baru (Note-Based)</h3>
            <p style="color: var(--text-light); font-size: 13px; margin-bottom: 20px;">Berikan catatan berisi pertanyaan esai untuk dijawab oleh mahasiswa.</p>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
                    <div>
                        <?php mysqli_data_seek($query_kelas_opt, 0); ?>
                        <select name="id_kelas" required>
                            <option value="">Pilih Kelas untuk Kuis...</option>
                            <?php while($c = mysqli_fetch_assoc($query_kelas_opt)): ?>
                                <option value="<?= $c['id'] ?>"><?= $c['nama_kelas'] ?></option>
                            <?php endwhile; ?>
                        </select>
                        <input type="text" name="judul_kuis" placeholder="Judul Kuis (Contoh: Kuis Pertemuan 1)" required>
                        <button type="submit" name="tambah_kuis" class="btn-submit" style="background: #10b981;">Terbitkan Kuis</button>
                    </div>
                    <div>
                        <textarea name="isi_kuis" placeholder="Tulis catatan kuis/pertanyaan di sini..." rows="6" required></textarea>
                    </div>
                </div>
            <hr style="margin: 25px 0; border: 0; border-top: 1px solid #f1f5f9;">
            
            <h3>Riwayat Kuis Note</h3>
            <div class="scrollable-area">
                <table>
                    <thead><tr><th>Judul Kuis / Kelas</th><th>Tanggal Dibuat</th><th width="80">Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $query_history_kuis = mysqli_query($conn, "SELECT k.*, kl.nama_kelas FROM kuis k 
                                                                    JOIN kelas kl ON k.id_kelas = kl.id 
                                                                    WHERE k.id_dosen = $id_dosen 
                                                                    ORDER BY k.created_at DESC");
                        while($h = mysqli_fetch_assoc($query_history_kuis)): ?>
                        <tr>
                            <td>
                                <b><?= $h['judul'] ?></b><br>
                                <span style="font-size: 11px; color: var(--text-light);"><?= $h['nama_kelas'] ?></span>
                            </td>
                            <td style="font-size: 13px;"><?= date('d M Y', strtotime($h['created_at'])) ?></td>
                            <td>
                                <a href="lihat_jawaban_kuis.php?id=<?= $h['id'] ?>" style="color: #10b981; font-size: 18px;" title="Lihat Jawaban Mahasiswa"><i class="fas fa-file-signature"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; if(mysqli_num_rows($query_history_kuis) == 0): ?>
                            <tr><td colspan="3" align="center" style="padding: 20px; color: #9ca3af;">Belum ada kuis yang dibuat.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>


<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_kuis = $_GET['id'];
$id_dosen = $_SESSION['id'];

// Ambil data kuis
$query_kuis = "SELECT k.*, kl.nama_kelas FROM kuis k 
               JOIN kelas kl ON k.id_kelas = kl.id 
               WHERE k.id = $id_kuis AND k.id_dosen = $id_dosen";
$kuis = mysqli_fetch_assoc(mysqli_query($conn, $query_kuis));

if (!$kuis) { die("Kuis tidak ditemukan."); }

// Ambil jawaban mahasiswa - Terurut Alfabetis
$query_jawaban = "SELECT jk.*, u.nama_lengkap as nama_mahasiswa 
                  FROM jawaban_kuis jk 
                  JOIN users u ON jk.id_mahasiswa = u.id 
                  WHERE jk.id_kuis = $id_kuis 
                  ORDER BY u.nama_lengkap ASC";
$result_jawaban = mysqli_query($conn, $query_jawaban);

// Proses Penilaian
if (isset($_POST['beri_nilai'])) {
    $id_jawaban = $_POST['id_jawaban'];
    $nilai = $_POST['nilai'];
    mysqli_query($conn, "UPDATE jawaban_kuis SET nilai = $nilai WHERE id = $id_jawaban");
    header("Location: lihat_jawaban_kuis.php?id=$id_kuis&status=saved");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Jawaban Kuis - E-Learning Mandala</title>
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
        .card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .card h3 { margin-bottom: 25px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }
        
        /* ACCORDION STYLES */
        .jawaban-item { background: white; border: 1px solid #f1f5f9; border-radius: 15px; margin-bottom: 10px; overflow: hidden; transition: 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.01); }
        .jawaban-item:hover { border-color: #e2e8f0; transform: translateX(5px); }
        .jawaban-header { padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; user-select: none; }
        .jawaban-header h4 { font-size: 15px; color: #374151; font-weight: 700; }
        .jawaban-content { display: none; padding: 0 20px 20px; border-top: 1px solid #f8fafc; background: #fafafa; }
        .jawaban-content.active { display: block; animation: slideDown 0.3s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        .graded-badge { font-size: 10px; font-weight: 700; padding: 3px 8px; border-radius: 6px; margin-left: 10px; }
        .bg-graded { background: #ecfdf5; color: #10b981; }
        .bg-pending { background: #fffbeb; color: #f59e0b; }

        .nilai-input { width: 70px; padding: 8px; border: 1px solid #e2e8f0; border-radius: 8px; font-weight: 700; text-align: center; }
        .btn-save { background: var(--primary-gradient); color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600; transition: 0.2s; }
        .btn-save:hover { transform: scale(1.05); }
        .toggle-icon { transition: 0.3s; color: var(--text-light); }
        .active .toggle-icon { transform: rotate(180deg); color: var(--primary); }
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
            <a href="#" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="penugasan.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali ke Penugasan</a>
        <h1 style="margin-top: 20px;">Review Jawaban Kuis</h1>
        <p style="color: var(--text-light); margin-bottom: 30px;">Kuis: <b><?= $kuis['judul'] ?></b> | Kelas: <?= $kuis['nama_kelas'] ?></p>

        <div class="card">
            <h3 style="display: flex; justify-content: space-between; align-items: center;">
                Daftar Jawaban Mahasiswa
                <span style="font-size: 12px; font-weight: 400; color: var(--text-light); font-family: sans-serif;">(Terurut Alfabetis A-Z)</span>
            </h3>
            
            <div style="margin-top: 20px;">
                <?php while($j = mysqli_fetch_assoc($result_jawaban)): ?>
                <div class="jawaban-item" id="item-<?= $j['id'] ?>">
                    <div class="jawaban-header" onclick="toggleAnswer(<?= $j['id'] ?>)">
                        <div style="display: flex; align-items: center;">
                            <i class="fas fa-chevron-down toggle-icon" style="margin-right: 15px;"></i>
                            <h4 style="margin-bottom: 0;"><?= $j['nama_mahasiswa'] ?></h4>
                            <?php if($j['nilai'] !== null): ?>
                                <span class="graded-badge bg-graded"><i class="fas fa-check"></i> DINILAI: <?= $j['nilai'] ?></span>
                            <?php else: ?>
                                <span class="graded-badge bg-pending"><i class="fas fa-clock"></i> BELUM DINILAI</span>
                            <?php endif; ?>
                        </div>
                        <span style="font-size: 11px; color: var(--text-light);"><?= date('H:i', strtotime($j['submitted_at'])) ?> WIB</span>
                    </div>
                    
                    <div class="jawaban-content" id="content-<?= $j['id'] ?>">
                        <div style="margin: 20px 0; font-size: 14px; line-height: 1.6; color: #4b5563; padding: 20px; background: white; border-radius: 12px; border: 1px solid #f1f5f9; white-space: pre-wrap;"><?= $j['jawaban_teks'] ?></div>
                        
                        <form method="POST" style="display: flex; gap: 15px; align-items: center; justify-content: flex-end; padding: 15px; background: #fff; border-radius: 12px; border: 1px dashed #e2e8f0;">
                            <input type="hidden" name="id_jawaban" value="<?= $j['id'] ?>">
                            <label style="font-size: 12px; font-weight: 700; color: var(--primary);">BERI NILAI (0-100):</label>
                            <input type="number" name="nilai" value="<?= $j['nilai'] ?>" class="nilai-input" min="0" max="100" required>
                            <button type="submit" name="beri_nilai" class="btn-save">Simpan Nilai</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; if(mysqli_num_rows($result_jawaban) == 0): ?>
                    <p style="text-align: center; color: #9ca3af; padding: 40px;">Belum ada mahasiswa yang menjawab kuis ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function toggleAnswer(id) {
            const content = document.getElementById('content-' + id);
            const header = document.querySelector('#item-' + id);
            
            // Toggle active class for icon rotation
            header.classList.toggle('active');
            
            // Toggle display
            if (content.classList.contains('active')) {
                content.classList.remove('active');
            } else {
                content.classList.add('active');
            }
        }
    </script>
</body>
</html>


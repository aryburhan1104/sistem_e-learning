<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_mhs = $_SESSION['id'];
$id_kuis = $_GET['id'];

// Ambil data kuis
$query_kuis = "SELECT k.*, kl.nama_kelas, u.nama_lengkap as nama_dosen 
               FROM kuis k 
               JOIN kelas kl ON k.id_kelas = kl.id 
               JOIN users u ON k.id_dosen = u.id
               WHERE k.id = $id_kuis";
$kuis = mysqli_fetch_assoc(mysqli_query($conn, $query_kuis));

// Cek apakah sudah pernah mengerjakan
$cek_jawaban = mysqli_query($conn, "SELECT id FROM jawaban_kuis WHERE id_kuis = $id_kuis AND id_mahasiswa = $id_mhs");
if (mysqli_num_rows($cek_jawaban) > 0) {
    header("Location: nilai.php");
    exit();
}

// Proses Simpan Jawaban
if (isset($_POST['submit_jawaban'])) {
    $jawaban = mysqli_real_escape_string($conn, $_POST['jawaban_teks']);
    $query_simpan = "INSERT INTO jawaban_kuis (id_kuis, id_mahasiswa, jawaban_teks) VALUES ($id_kuis, $id_mhs, '$jawaban')";
    if (mysqli_query($conn, $query_simpan)) {
        header("Location: nilai.php?status=success");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kerjakan Kuis - E-Learning Mandala</title>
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
        .quiz-note { background: #f8fafc; padding: 25px; border-radius: 15px; border-left: 5px solid #f59e0b; margin-bottom: 30px; line-height: 1.6; white-space: pre-wrap; }
        textarea { width: 100%; padding: 20px; border: 1px solid #e2e8f0; border-radius: 15px; font-family: 'Outfit', sans-serif; font-size: 15px; outline: none; transition: 0.3s; margin-bottom: 20px; }
        textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(118, 75, 162, 0.1); }
        .btn-submit { background: var(--primary-gradient); color: white; border: none; padding: 15px 30px; border-radius: 12px; cursor: pointer; font-weight: 700; width: 100%; font-size: 16px; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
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
        <a href="nilai.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Kuis</a>
        <h1 style="margin-top: 20px;"><?= $kuis['judul'] ?></h1>
        <p style="color: var(--text-light); margin-bottom: 30px;"><i class="fas fa-graduation-cap"></i> Kelas: <?= $kuis['nama_kelas'] ?> | <i class="fas fa-user-tie"></i> Dosen: <?= $kuis['nama_dosen'] ?></p>

        <div class="card">
            <h3>Catatan Pertanyaan (Pahami & Jawab)</h3>
            <div class="quiz-note"><?= $kuis['isi_kuis'] ?></div>
            
            <hr style="margin-bottom: 30px; border: 0; border-top: 1px solid #f1f5f9;">
            
            <h3>Jawaban Anda</h3>
            <form method="POST">
                <textarea name="jawaban_teks" placeholder="Tuliskan jawaban lengkap Anda di sini..." rows="10" required></textarea>
                <button type="submit" name="submit_jawaban" class="btn-submit" onclick="return confirm('Sudah yakin dengan jawaban Anda? Setelah dikirim tidak dapat diubah.')">KIRIM JAWABAN KUIS</button>
            </form>
        </div>
    </main>
</body>
</html>

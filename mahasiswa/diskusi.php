<?php
require '../config.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../index.php");
    exit();
}

$id_topik = $_GET['id'];
$id_user = $_SESSION['id'];
$role = $_SESSION['role'];

// Ambil data topik
$query_topik = "SELECT t.*, u.nama_lengkap, u.role, k.nama_kelas 
                FROM forum_topik t 
                JOIN users u ON t.id_user = u.id 
                JOIN kelas k ON t.id_kelas = k.id
                WHERE t.id = $id_topik";
$topik = mysqli_fetch_assoc(mysqli_query($conn, $query_topik));

if (!$topik) { die("Topik tidak ditemukan."); }

// Proses Tambah Komentar
if (isset($_POST['kirim_komentar'])) {
    $komentar = mysqli_real_escape_string($conn, $_POST['komentar']);
    mysqli_query($conn, "INSERT INTO forum_komentar (id_topik, id_user, komentar) VALUES ($id_topik, $id_user, '$komentar')");
}

// Ambil Daftar Komentar
$query_komentar = "SELECT c.*, u.nama_lengkap, u.role 
                   FROM forum_komentar c 
                   JOIN users u ON c.id_user = u.id 
                   WHERE c.id_topik = $id_topik 
                   ORDER BY c.created_at ASC";
$result_komentar = mysqli_query($conn, $query_komentar);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $topik['judul'] ?> - Forum Mandala</title>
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

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .btn-back { text-decoration: none; color: var(--primary); font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 25px; }
        
        .topic-hero { background: white; border-radius: 24px; padding: 35px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; border-left: 6px solid var(--primary); }
        .topic-meta { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .role-badge { font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 6px; }
        .role-dosen { background: #fee2e2; color: #ef4444; }
        .role-student { background: #e0e7ff; color: #4f46e5; }

        .comments-section { margin-top: 40px; margin-bottom: 100px; }
        .comment-item { background: white; border-radius: 20px; padding: 25px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.01); border: 1px solid #f1f5f9; display: flex; gap: 20px; position: relative; }
        .comment-dosen { background: #fdfdfd; border-color: #fee2e2; }
        .comment-dosen::after { content: "DOSEN"; position: absolute; top: 10px; right: 20px; font-size: 9px; font-weight: 800; color: #ef4444; background: #fee2e2; padding: 2px 6px; border-radius: 4px; }
        
        .user-mini-avatar { width: 45px; height: 45px; background: #f3f4f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: var(--text-light); }
        
        .reply-box { position: fixed; bottom: 30px; left: 300px; right: 40px; background: white; padding: 15px 25px; border-radius: 20px; box-shadow: 0 -5px 25px rgba(0,0,0,0.05); display: flex; gap: 15px; align-items: center; z-index: 50; }
        .reply-input { flex-grow: 1; border: none; outline: none; padding: 10px; font-family: inherit; font-size: 15px; }
        .btn-send { background: var(--primary-gradient); color: white; border: none; width: 45px; height: 45px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.3s; }
        .btn-send:hover { transform: scale(1.1); }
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
    </aside>

    <main class="main-content">
        <a href="lihat_forum.php?id=<?= $topik['id_kelas'] ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Topik</a>
        
        <div class="topic-hero">
            <div class="topic-meta">
                <div class="user-mini-avatar"><i class="fas fa-user"></i></div>
                <div>
                    <h4 style="font-size: 15px; color: #1f2937;"><?= $topik['nama_lengkap'] ?> <span class="role-badge <?= $topik['role'] === 'dosen' ? 'role-dosen' : 'role-student' ?>"><?= strtoupper($topik['role']) ?></span></h4>
                    <p style="font-size: 12px; color: var(--text-light);"><?= date('d F Y, H:i', strtotime($topik['created_at'])) ?> • ID Topik: #<?= $topik['id'] ?></p>
                </div>
            </div>
            <h1 style="font-size: 26px; margin-bottom: 20px; color: #111827;"><?= $topik['judul'] ?></h1>
            <div style="font-size: 16px; line-height: 1.7; color: #374151; white-space: pre-wrap;"><?= $topik['isi'] ?></div>
        </div>

        <div class="comments-section">
            <h3 style="margin-bottom: 25px; color: #4b5563;"><i class="fas fa-reply-all"></i> Balasan (<?= mysqli_num_rows($result_komentar) ?>)</h3>
            
            <?php while($c = mysqli_fetch_assoc($result_komentar)): ?>
            <div class="comment-item <?= $c['role'] === 'dosen' ? 'comment-dosen' : '' ?>">
                <div class="user-mini-avatar" style="<?= $c['role'] === 'dosen' ? 'background: #fee2e2; color: #ef4444;' : '' ?>">
                    <i class="fas <?= $c['role'] === 'dosen' ? 'fa-user-tie' : 'fa-user' ?>"></i>
                </div>
                <div>
                    <h5 style="font-size: 14px; margin-bottom: 8px; color: #1f2937;"><?= $c['nama_lengkap'] ?> <span style="font-size: 11px; font-weight: 400; color: #9ca3af; margin-left: 10px;"><?= date('H:i', strtotime($c['created_at'])) ?></span></h5>
                    <div style="font-size: 15px; color: #4b5563; line-height: 1.5; white-space: pre-wrap;"><?= $c['komentar'] ?></div>
                </div>
            </div>
            <?php endwhile; if(mysqli_num_rows($result_komentar) == 0): ?>
                <div style="text-align: center; padding: 40px; color: #9ca3af;">Belum ada balasan. Jadilah yang pertama menanggapi!</div>
            <?php endif; ?>
        </div>

        <form method="POST" class="reply-box">
            <input type="text" name="komentar" placeholder="Tulis balasan Anda..." class="reply-input" required autocomplete="off">
            <button type="submit" name="kirim_komentar" class="btn-send"><i class="fas fa-paper-plane"></i></button>
        </form>
    </main>
</body>
</html>

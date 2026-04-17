<?php
require '../config.php';

if ($_SESSION['role'] !== 'mahasiswa') {
    header("Location: ../index.php");
    exit();
}

$id_kelas = $_GET['id'];
$id_mhs = $_SESSION['id'];

$cek_enroll = mysqli_query($conn, "SELECT * FROM enrollment WHERE id_mahasiswa = $id_mhs AND id_kelas = $id_kelas");
if (mysqli_num_rows($cek_enroll) == 0) { 
    // Jika sudah keluar atau tidak terdaftar, lempar ke daftar materi
    header("Location: materi.php");
    exit(); 
}

$query_kelas_data = "SELECT k.*, u.nama_lengkap as nama_dosen FROM kelas k JOIN users u ON k.id_dosen = u.id WHERE k.id = $id_kelas";
$kelas = mysqli_fetch_assoc(mysqli_query($conn, $query_kelas_data));

// Proses Keluar Kelas (Unenroll)
if (isset($_GET['action']) && $_GET['action'] == 'unenroll') {
    $query_unenroll = "DELETE FROM enrollment WHERE id_mahasiswa = $id_mhs AND id_kelas = $id_kelas";
    if (mysqli_query($conn, $query_unenroll)) {
        header("Location: materi.php?status=left");
        exit();
    }
}

// Proses Simpan Presensi
if (isset($_POST['kirim_presensi'])) {
    $id_mat = $_POST['id_materi'];
    $status = $_POST['status'];
    
    $cek_presensi = mysqli_query($conn, "SELECT id FROM presensi WHERE id_mahasiswa = $id_mhs AND id_materi = $id_mat");
    if (mysqli_num_rows($cek_presensi) == 0) {
        mysqli_query($conn, "INSERT INTO presensi (id_kelas, id_mahasiswa, id_materi, status) VALUES ($id_kelas, $id_mhs, $id_mat, '$status')");
        $message_absensi = "<div class='alert success'>Presensi berhasil dikirim!</div>";
    }
}

$query_materi = "SELECT m.*, (SELECT status FROM presensi WHERE id_mahasiswa = $id_mhs AND id_materi = m.id) as status_absensi 
                 FROM materi m WHERE m.id_kelas = $id_kelas ORDER BY m.created_at DESC";
$result_materi = mysqli_query($conn, $query_materi);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Kelas - E-Learning Mandala</title>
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
        
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .btn-leave { background: white; color: #ef4444; border: 1px solid #ef4444; padding: 10px 20px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 13px; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .btn-leave:hover { background: #fee2e2; transform: translateY(-2px); }

        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .card h3 { margin-bottom: 20px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; border-bottom: 1px solid #f1f5f9; color: var(--text-light); }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .btn-action { font-size: 18px; margin-right: 15px; transition: 0.2s; }
        .btn-action:hover { transform: scale(1.2); }
        
        .absensi-group { display: flex; gap: 8px; align-items: center; }
        .absensi-btn { width: 30px; height: 30px; border-radius: 8px; border: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; cursor: pointer; transition: 0.2s; }
        .radio-absensi { display: none; }
        .radio-absensi:checked + .absensi-btn { background: var(--primary-gradient); color: white; border-color: transparent; }
        .btn-kirim-absen { background: var(--primary-gradient); color: white; border: none; padding: 6px 12px; border-radius: 8px; font-size: 11px; font-weight: 600; cursor: pointer; margin-left: 10px; }
        .badge-status { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .bg-h { background: #ecfdf5; color: #10b981; }
        .bg-s { background: #fefce8; color: #eab308; }
        .bg-a { background: #fef2f2; color: #ef4444; }

        .alert { padding: 12px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }

        /* MODAL PREVIEW */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); }
        .modal-content { background: white; margin: 2% auto; padding: 20px; width: 80%; height: 92%; border-radius: 20px; position: relative; }
        .close-modal { position: absolute; right: 20px; top: 10px; font-size: 30px; cursor: pointer; color: #f44336; }
        iframe { width: 100%; height: 95%; border: none; border-radius: 10px; }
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
            <a href="materi.php" class="menu-item active"><i class="fas fa-book-open"></i> Materi Kuliah</a>
            <a href="tugas.php" class="menu-item"><i class="fas fa-pencil-alt"></i> Tugas Saya</a>
            <a href="nilai.php" class="menu-item"><i class="fas fa-star"></i> Nilai & Kuis</a>
            <a href="forum.php" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="materi.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Kelas</a>
        
        <div class="header-section">
            <div>
                <h1 style="margin-top: 10px; text-transform: uppercase;"><?= $kelas['nama_kelas'] ?></h1>
                <p style="color: var(--text-light);"><i class="fas fa-user-tie"></i> Dosen: <?= $kelas['nama_dosen'] ?></p>
            </div>
            <a href="?id=<?= $id_kelas ?>&action=unenroll" class="btn-leave" onclick="return confirm('Apakah Anda yakin ingin keluar dari kelas ini? Semua progres akses akan hilang dari daftar Anda.')">
                <i class="fas fa-sign-out-alt"></i> KELUAR KELAS
            </a>
        </div>
        
        <?php if(isset($message_absensi)) echo $message_absensi; ?>

        <div class="card">
            <h3>Daftar Materi & Presensi</h3>
            <table>
                <thead><tr><th>Judul Materi</th><th>Keterangan</th><th width="120">Aksi</th><th width="180">Presensi</th></tr></thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result_materi)): ?>
                    <tr>
                        <td style="font-weight: 600;"><?= $row['judul'] ?></td>
                        <td style="color: var(--text-light); font-size: 13px;"><?= $row['deskripsi'] ?></td>
                        <td>
                            <a href="javascript:void(0)" onclick="previewPDF('../uploads/<?= $row['file_path'] ?>')" class="btn-action" style="color: #10b981;" title="Baca Sekarang"><i class="fas fa-eye"></i></a>
                            <a href="../uploads/<?= $row['file_path'] ?>" class="btn-action" style="color: var(--primary);" title="Download" download><i class="fas fa-file-download"></i></a>
                        </td>
                        <td>
                            <?php if($row['status_absensi']): 
                                $s = $row['status_absensi'];
                                $lbl = ($s == 'H') ? 'HADIR' : (($s == 'S') ? 'SAKIT' : 'ALFA');
                                $cls = strtolower($s);
                            ?>
                                <span class="badge-status bg-<?= $cls ?>"><?= $lbl ?></span>
                            <?php else: ?>
                                <form method="POST" class="absensi-group">
                                    <input type="hidden" name="id_materi" value="<?= $row['id'] ?>">
                                    <label>
                                        <input type="radio" name="status" value="H" class="radio-absensi" required>
                                        <span class="absensi-btn" title="Hadir">H</span>
                                    </label>
                                    <label>
                                        <input type="radio" name="status" value="S" class="radio-absensi">
                                        <span class="absensi-btn" title="Sakit">S</span>
                                    </label>
                                    <label>
                                        <input type="radio" name="status" value="A" class="radio-absensi">
                                        <span class="absensi-btn" title="Alfa">A</span>
                                    </label>
                                    <button type="submit" name="kirim_presensi" class="btn-kirim-absen">Kirim</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; if(mysqli_num_rows($result_materi) == 0): ?>
                        <tr><td colspan="4" align="center" style="padding: 40px; color: #9ca3af;">Belum ada materi pertemuan di kelas ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal Preview -->
    <div id="previewModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3 style="margin-bottom: 15px;">Materi: <?= $kelas['nama_kelas'] ?></h3>
            <iframe id="pdfFrame" src=""></iframe>
        </div>
    </div>

    <script>
        function previewPDF(file) {
            document.getElementById('pdfFrame').src = file;
            document.getElementById('previewModal').style.display = "block";
        }
        function closeModal() {
            document.getElementById('previewModal').style.display = "none";
            document.getElementById('pdfFrame').src = "";
        }
        window.onclick = function(event) {
            if (event.target == document.getElementById('previewModal')) { closeModal(); }
        }
    </script>
</body>
</html>

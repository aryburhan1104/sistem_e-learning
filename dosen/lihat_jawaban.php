<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_tugas = $_GET['id'];
$id_dosen = $_SESSION['id'];

// Ambil info tugas
$query_tugas = mysqli_query($conn, "SELECT t.*, k.nama_kelas 
                                    FROM tugas t 
                                    JOIN kelas k ON t.id_kelas = k.id 
                                    WHERE t.id = $id_tugas AND t.id_dosen = $id_dosen");
$tugas = mysqli_fetch_assoc($query_tugas);

if (!$tugas) { die("Tugas tidak ditemukan atau bukan milik Anda."); }

// Proses Input Nilai
if (isset($_POST['simpan_nilai'])) {
    $id_p = $_POST['id_pengumpulan'];
    $nilai = $_POST['nilai'];
    
    $query_update = "UPDATE pengumpulan_tugas SET nilai = $nilai WHERE id = $id_p";
    mysqli_query($conn, $query_update);
}

// Ambil daftar mahasiswa yang sudah mengumpulkan
$query_pengumpulan = mysqli_query($conn, "SELECT p.*, u.nama_lengkap 
                                         FROM pengumpulan_tugas p 
                                         JOIN users u ON p.id_mahasiswa = u.id 
                                         WHERE p.id_tugas = $id_tugas 
                                         ORDER BY p.submitted_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian - E-Learning Mandala</title>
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
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; font-weight: 600; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        .card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; border-bottom: 2px solid #f1f5f9; color: var(--text-light); }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .btn-action { font-size: 18px; margin-right: 15px; transition: 0.2s; cursor: pointer; }
        .btn-action:hover { transform: scale(1.2); }
        .input-nilai { width: 65px; padding: 10px; border: 1px solid #e5e7eb; border-radius: 10px; text-align: center; }
        .btn-nilai { background: var(--primary-gradient); color: white; border: none; padding: 10px 15px; border-radius: 10px; cursor: pointer; font-weight: 600; }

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
        <a href="penugasan.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali</a>
        <h1 style="margin: 20px 0 10px;"><?= $tugas['judul'] ?></h1>
        
        <div class="card">
            <h3>Daftar Pengumpulan</h3>
            <table>
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Waktu</th>
                        <th width="120">Jawaban</th>
                        <th width="200">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($query_pengumpulan)): ?>
                    <tr>
                        <td><b><?= $row['nama_lengkap'] ?></b></td>
                        <td style="font-size: 13px; color: var(--text-light);"><?= date('d/m/y H:i', strtotime($row['submitted_at'])) ?></td>
                        <td>
                            <a href="javascript:void(0)" onclick="previewPDF('../uploads/<?= $row['file_path'] ?>')" class="btn-action" style="color: #10b981;" title="Pratinjau Jawaban"><i class="fas fa-eye"></i></a>
                            <a href="../uploads/<?= $row['file_path'] ?>" class="btn-action" style="color: var(--primary);" title="Unduh" download><i class="fas fa-file-download"></i></a>
                        </td>
                        <td>
                            <form method="POST" style="display: flex; gap: 10px;">
                                <input type="hidden" name="id_pengumpulan" value="<?= $row['id'] ?>">
                                <input type="number" name="nilai" class="input-nilai" value="<?= $row['nilai'] ?>" required>
                                <button type="submit" name="simpan_nilai" class="btn-nilai">Simpan</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal Preview -->
    <div id="previewModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3 style="margin-bottom: 15px;">Koreksi Jawaban</h3>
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
    </script>
</body>
</html>

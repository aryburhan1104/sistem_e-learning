<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$id_kelas = $_GET['id'];
$id_dosen = $_SESSION['id'];

// Ambil info kelas
$query_kelas = mysqli_query($conn, "SELECT * FROM kelas WHERE id = $id_kelas AND id_dosen = $id_dosen");
$kelas = mysqli_fetch_assoc($query_kelas);

if (!$kelas) { die("Akses ditolak atau kelas tidak ditemukan."); }

$message = "";
$edit_data = null;

// PROSES 1: TAMBAH MATERI
if (isset($_POST['upload'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $filename = time() . "_" . $_FILES['materi']['name'];
    
    if (move_uploaded_file($_FILES['materi']['tmp_name'], "../uploads/" . $filename)) {
        mysqli_query($conn, "INSERT INTO materi (judul, deskripsi, file_path, id_dosen, id_kelas) VALUES ('$judul', '$deskripsi', '$filename', $id_dosen, $id_kelas)");
        $message = "<div class='alert success'>Materi berhasil diunggah!</div>";
    }
}

// PROSES 2: EDIT / UPDATE MATERI
if (isset($_POST['update_materi'])) {
    $id_m = $_POST['id_materi'];
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    if ($_FILES['materi']['name'] != "") {
        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT file_path FROM materi WHERE id = $id_m"));
        unlink("../uploads/" . $old['file_path']);
        $filename = time() . "_" . $_FILES['materi']['name'];
        move_uploaded_file($_FILES['materi']['tmp_name'], "../uploads/" . $filename);
        mysqli_query($conn, "UPDATE materi SET judul='$judul', deskripsi='$deskripsi', file_path='$filename' WHERE id=$id_m");
    } else {
        mysqli_query($conn, "UPDATE materi SET judul='$judul', deskripsi='$deskripsi' WHERE id=$id_m");
    }
    header("Location: detail_kelas.php?id=$id_kelas&status=updated");
    exit();
}

// PROSES 3: HAPUS MATERI
if (isset($_GET['hapus_materi'])) {
    $id_m = $_GET['hapus_materi'];
    $res = mysqli_query($conn, "SELECT file_path FROM materi WHERE id = $id_m");
    if ($f = mysqli_fetch_assoc($res)) {
        if (file_exists("../uploads/" . $f['file_path'])) { unlink("../uploads/" . $f['file_path']); }
        mysqli_query($conn, "DELETE FROM materi WHERE id = $id_m");
    }
    header("Location: detail_kelas.php?id=$id_kelas&status=deleted");
    exit();
}

if (isset($_GET['edit_materi'])) {
    $id_edit = $_GET['edit_materi'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM materi WHERE id = $id_edit"));
}

$query_materi = mysqli_query($conn, "SELECT * FROM materi WHERE id_kelas = $id_kelas ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Materi - E-Learning Mandala</title>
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
        .menu-item { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; }
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; font-size: 17px; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; border-radius: 12px; transition: 0.3s; font-weight: 600; }
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .card h3 { margin-bottom: 20px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }
        input, textarea { width: 100%; padding: 12px; border: 1px solid #e5e7eb; border-radius: 12px; outline: none; margin-bottom: 15px; }
        .btn-upload { background: var(--primary-gradient); color: white; border: none; padding: 12px; border-radius: 12px; cursor: pointer; font-weight: 600; width: 100%; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; border-bottom: 1px solid #f1f5f9; color: var(--text-light); }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .alert { padding: 12px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }

        /* MODAL PREVIEW */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); }
        .modal-content { background: white; margin: 2% auto; padding: 20px; width: 80%; height: 90%; border-radius: 20px; position: relative; }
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
            <a href="materi.php" class="menu-item active"><i class="fas fa-book"></i> Materi Saya</a>
            <a href="penugasan.php" class="menu-item"><i class="fas fa-clipboard-list"></i> Penugasan</a>
            <a href="#" class="menu-item"><i class="fas fa-comments"></i> Forum Diskusi</a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <a href="materi.php" style="text-decoration: none; color: var(--primary); font-weight: 600;"><i class="fas fa-arrow-left"></i> Kembali</a>
        <h1 style="margin: 20px 0 30px;">Materi Kelas: <?= $kelas['nama_kelas'] ?></h1>
        
        <?php if(isset($_GET['status']) && $_GET['status'] == 'updated') echo "<div class='alert success'>Materi berhasil diperbarui!</div>"; ?>
        <?php if(isset($_GET['status']) && $_GET['status'] == 'deleted') echo "<div class='alert success'>Materi berhasil dihapus!</div>"; ?>
        <?= $message ?>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
            <div class="card">
                <h3><?= $edit_data ? "Edit Materi" : "Upload Materi" ?></h3>
                <form method="POST" enctype="multipart/form-data">
                    <?php if($edit_data): ?> <input type="hidden" name="id_materi" value="<?= $edit_data['id'] ?>"> <?php endif; ?>
                    <input type="text" name="judul" placeholder="Judul Materi" value="<?= $edit_data ? $edit_data['judul'] : '' ?>" required>
                    <textarea name="deskripsi" placeholder="Deskripsi..." rows="3"><?= $edit_data ? $edit_data['deskripsi'] : '' ?></textarea>
                    <?php if($edit_data): ?> <p style="font-size: 12px; color: var(--text-light); margin-bottom: 10px;">File: <?= $edit_data['file_path'] ?></p> <?php endif; ?>
                    <input type="file" name="materi" <?= $edit_data ? '' : 'required' ?>>
                    <?php if($edit_data): ?>
                        <button type="submit" name="update_materi" class="btn-upload">Simpan Perubahan</button>
                        <a href="detail_kelas.php?id=<?= $id_kelas ?>" style="display:block; text-align:center; margin-top:10px; font-size:13px; color: var(--text-light);">Batal</a>
                    <?php else: ?>
                        <button type="submit" name="upload" class="btn-upload">Unggah Materi</button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <h3>Daftar Materi</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Judul Materi</th>
                            <th width="150">Kehadiran</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($query_materi)): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= $row['judul'] ?></td>
                            <td>
                                <a href="presensi.php?id_materi=<?= $row['id'] ?>&id_kelas=<?= $id_kelas ?>" 
                                   style="text-decoration: none; background: #fffbeb; color: #f59e0b; padding: 8px 12px; border-radius: 10px; font-size: 11px; font-weight: 700; border: 1px solid #fef3c7; display: inline-flex; align-items: center; gap: 6px;">
                                   <i class="fas fa-user-check"></i> PRESENSI
                                </a>
                            </td>
                            <td>
                                <a href="javascript:void(0)" onclick="previewPDF('../uploads/<?= $row['file_path'] ?>')" style="color: #10b981; margin-right: 15px;" title="Preview"><i class="fas fa-eye"></i></a>
                                <a href="../uploads/<?= $row['file_path'] ?>" style="color: var(--primary); margin-right: 15px;" title="Download" download><i class="fas fa-download"></i></a>
                                <a href="?id=<?= $id_kelas ?>&edit_materi=<?= $row['id'] ?>" style="color: #3b82f6; margin-right: 15px;" title="Edit"><i class="fas fa-edit"></i></a>
                                <a href="?id=<?= $id_kelas ?>&hapus_materi=<?= $row['id'] ?>" style="color: #ef4444;" onclick="return confirm('Hapus materi ini?')" title="Hapus"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Preview -->
    <div id="previewModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3 id="previewTitle" style="margin-bottom: 15px;">Preview Materi</h3>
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

<?php
require '../config.php';

if ($_SESSION['role'] !== 'dosen') {
    header("Location: ../index.php");
    exit();
}

$message = "";

if (isset($_POST['upload'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $id_dosen = $_SESSION['id'];

    $filename = $_FILES['materi']['name'];
    $filetmp  = $_FILES['materi']['tmp_name'];
    $filesize = $_FILES['materi']['size'];
    $fileext  = pathinfo($filename, PATHINFO_EXTENSION);
    
    $newname  = time() . "_" . $filename;
    $target   = "../uploads/" . $newname;

    if (move_uploaded_file($filetmp, $target)) {
        $query = "INSERT INTO materi (judul, deskripsi, file_path, id_dosen) VALUES ('$judul', '$deskripsi', '$newname', $id_dosen)";
        if (mysqli_query($conn, $query)) {
            $message = "<div style='color: green;'>Materi berhasil diupload!</div>";
        } else {
            $message = "<div style='color: red;'>Gagal simpan ke database.</div>";
        }
    } else {
        $message = "<div style='color: red;'>Gagal upload file.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Materi - E-Learning</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fc; padding: 40px; }
        .card { background: white; padding: 30px; border-radius: 15px; max-width: 600px; margin: auto; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        .btn { background: #4e73df; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Upload Materi Pembelajaran</h2>
        <?= $message ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Judul Materi</label>
                <input type="text" name="judul" required>
            </div>
            <div class="form-group">
                <label>Deskripsi (Opsional)</label>
                <textarea name="deskripsi" rows="4"></textarea>
            </div>
            <div class="form-group">
                <label>Pilih File (PDF, DOCX, ZIP)</label>
                <input type="file" name="materi" required>
            </div>
            <button type="submit" name="upload" class="btn">UPLOAD SEKARANG</button>
            <a href="dashboard.php" style="margin-left: 10px; color: #666; text-decoration: none;">Kembali</a>
        </form>
    </div>
</body>
</html>

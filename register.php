<?php
require 'config.php';

$message = "";

if (isset($_POST['register'])) {
    $nomor_induk = mysqli_real_escape_string($conn, $_POST['nomor_induk']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    // Cek apakah nomor induk sudah ada
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE nomor_induk = '$nomor_induk'");
    if (mysqli_num_rows($cek) > 0) {
        $message = "<div class='error-msg'>Nomor Induk / NIM ini sudah terdaftar!</div>";
    } else {
        $query = "INSERT INTO users (nomor_induk, username, password, nama_lengkap, role) 
                  VALUES ('$nomor_induk', '$nomor_induk', '$password', '$nama_lengkap', '$role')";
        if (mysqli_query($conn, $query)) {
            $message = "<div class='success-msg'>Pendaftaran berhasil! Silakan <a href='index.php'>Login</a></div>";
        } else {
            $message = "<div class='error-msg'>Gagal melakukan pendaftaran.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - E-Learning Mandala</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0;
        }
        .container {
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2); padding: 40px; border-radius: 20px;
            width: 100%; max-width: 400px; color: white; text-align: center;
        }
        .form-group { text-align: left; margin-bottom: 15px; }
        .form-group label { display: block; font-size: 14px; margin-bottom: 5px; }
        input, select {
            width: 100%; padding: 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1); color: white; box-sizing: border-box; outline: none;
        }
        option { color: black; }
        .btn-reg {
            width: 100%; padding: 12px; border-radius: 10px; border: none;
            background: #fff; color: #764ba2; font-weight: 600; cursor: pointer; margin-top: 10px;
        }
        .success-msg { background: rgba(0, 255, 0, 0.2); padding: 10px; border-radius: 10px; font-size: 13px; margin-bottom: 15px; }
        .error-msg { background: rgba(255, 0, 0, 0.2); padding: 10px; border-radius: 10px; font-size: 13px; margin-bottom: 15px; }
        a { color: white; text-decoration: underline; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Daftar Akun Mandala</h2>
        <?= $message ?>
        <form method="POST">
            <div class="form-group">
                <label>Nomor Induk (NIM / NIDN)</label>
                <input type="text" name="nomor_induk" placeholder="Masukkan Nomor Induk" required>
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" placeholder="Masukkan Nama Lengkap" required>
            </div>
            <div class="form-group">
                <label>Saya Adalah</label>
                <select name="role">
                    <option value="mahasiswa">Mahasiswa</option>
                    <option value="dosen">Dosen</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Buat Password" required>
            </div>
            <button type="submit" name="register" class="btn-reg">DAFTAR SEKARANG</button>
        </form>
        <p style="margin-top:20px; font-size:13px;">Sudah punya akun? <a href="index.php">Login di sini</a></p>
    </div>
</body>
</html>

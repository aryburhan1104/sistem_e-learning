<?php
require '../config.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";

// Proses Tambah User
if (isset($_POST['tambah_user'])) {
    $nomor_induk = mysqli_real_escape_string($conn, $_POST['nomor_induk']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE nomor_induk = '$nomor_induk'");
    if (mysqli_num_rows($cek) > 0) {
        $message = "<div class='alert error'>Nomor Induk sudah terdaftar!</div>";
    } else {
        $query = "INSERT INTO users (nomor_induk, username, password, nama_lengkap, role, status) 
                  VALUES ('$nomor_induk', '$nomor_induk', '$password', '$nama_lengkap', '$role', 'active')";
        if (mysqli_query($conn, $query)) {
            $message = "<div class='alert success'>User berhasil ditambahkan!</div>";
        }
    }
}

// Proses Aktivasi Akun (Approve)
if (isset($_GET['approve'])) {
    $id_approve = $_GET['approve'];
    mysqli_query($conn, "UPDATE users SET status = 'active' WHERE id = $id_approve");
    header("Location: dashboard.php");
}

// Proses Hapus User
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM users WHERE id = $id_hapus");
    header("Location: dashboard.php");
}

$query_users = "SELECT * FROM users ORDER BY status ASC, role DESC";
$result_users = mysqli_query($conn, $query_users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - E-Learning Mandala</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --primary: #764ba2;
            --bg: #f8fafc;
            --sidebar-text: #ffffff;
            --text-dark: #1e293b;
            --text-light: #64748b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: var(--bg); color: var(--text-dark); display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 260px; background: var(--primary-gradient); display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { color: white; font-size: 20px; font-weight: 700; letter-spacing: 0.5px; }

        .sidebar-menu { padding: 20px; flex-grow: 1; }
        .menu-item { display: flex; align-items: center; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; font-weight: 500; }
        .menu-item i { margin-right: 15px; width: 20px; text-align: center; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.2); color: white; }

        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { display: flex; align-items: center; padding: 12px 15px; color: #ff8a8a; text-decoration: none; border-radius: 12px; transition: 0.3s; font-weight: 600; }
        .logout-btn:hover { background: rgba(255,0,0,0.1); transform: translateX(5px); }

        /* Main Content */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .card h3 { margin-bottom: 25px; font-size: 18px; font-weight: 700; border-left: 4px solid var(--primary); padding-left: 15px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-light); border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        input, select { padding: 10px; border: 1px solid #e2e8f0; border-radius: 10px; outline: none; }
        .btn-submit { background: var(--primary-gradient); color: white; border: none; padding: 10px; border-radius: 10px; cursor: pointer; font-weight: 600; transition: 0.3s; }

        .alert { padding: 10px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600; }
        .success { background: #ecfdf5; color: #10b981; }
        .error { background: #fef2f2; color: #ef4444; }

        .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .status-active { background: #ecfdf5; color: #10b981; }
        .status-pending { background: #fff7ed; color: #f59e0b; }

        .btn-approve { background: #10b981; color: white; padding: 5px 12px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>Admin E-LM</h2>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
                <i class="fas fa-users"></i> Manajemen User
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-university"></i> Program Studi
            </a>
            <a href="#" class="menu-item">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>

    <main class="main-content">
        <h1 style="margin-bottom: 30px;">Manajemen User</h1>
        
        <?= $message ?>

        <div class="card">
            <h3>Daftar Pengguna Sistem</h3>
            <table>
                <thead>
                    <tr>
                        <th>NIM/NIDN</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result_users)): ?>
                    <tr>
                        <td style="font-weight: 600; color: var(--primary);"><?= $row['nomor_induk'] ?></td>
                        <td><?= $row['nama_lengkap'] ?></td>
                        <td><span style="color: var(--text-light); text-transform: capitalize;"><?= $row['role'] ?></span></td>
                        <td>
                            <span class="status-badge status-<?= $row['status'] ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if($row['status'] == 'pending'): ?>
                                <a href="?approve=<?= $row['id'] ?>" class="btn-approve"><i class="fas fa-check"></i> Approve</a>
                            <?php endif; ?>
                            <a href="?hapus=<?= $row['id'] ?>" onclick="return confirm('Hapus user ini?')" style="color: #ef4444; margin-left: 10px;"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Tambah User Baru</h3>
            <form method="POST">
                <div class="form-grid">
                    <input type="text" name="nomor_induk" placeholder="NIM / NIDN" required>
                    <input type="text" name="nama_lengkap" placeholder="Nama Lengkap" required>
                    <select name="role">
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="dosen">Dosen</option>
                        <option value="admin">Admin</option>
                    </select>
                    <input type="password" name="password" value="123" required>
                    <button type="submit" name="tambah_user" class="btn-submit">Simpan User</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>

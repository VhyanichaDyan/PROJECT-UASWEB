<?php
/**
 * Halaman login untuk semua role 
 */

// Prevent browser caching login page
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();


if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] == 'admin') {
        header('Location: ../dashboard/index.php');
    } elseif ($_SESSION['user_role'] == 'reviewer') {
        header('Location: ../reviewer/dashboard.php');
    } else {
        header('Location: ../penulis/dashboard.php');
    }
    exit;
}

require_once __DIR__ . '/../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id, nama, email, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Set session
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['nama'];
        $_SESSION['user_role'] = $user['role'];
        
        // Khusus admin
        if ($user['role'] == 'admin') {
            $_SESSION['admin_id'] = $user['id'];
        }

        //  Redirect dengan JavaScript replaceState buat mencegah back ke login)
        $redirect_url = '';
        if ($user['role'] == 'admin') {
            $redirect_url = '../dashboard/index.php';
        } elseif ($user['role'] == 'reviewer') {
            $redirect_url = '../reviewer/dashboard.php';
        } else {
            $redirect_url = '../penulis/dashboard.php';
        }
        ?>
        <script>
            // Ganti history state agar back button tidak kembali ke login
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
            window.location.href = '<?= $redirect_url ?>';
        </script>
        <?php
        exit;
    } else {
        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal Jurnal Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body {
        background: linear-gradient(135deg, #5bb5f1 0%, #58d3e6 100%);
    }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card shadow-lg p-4" style="max-width: 450px; width: 100%;">
        <h3 class="text-center mb-4 fw-bold"> Login Portal Jurnal</h3>

        <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Masuk</button>
        </form>

        <!--  Link Lupa Password -->
        <div class="mt-3 text-center">
            <a href="forgot_password.php" class="text-decoration-none small text-muted">
                🔑 Lupa Password?
            </a>
        </div>

        <!-- <div class="mt-4 p-3 bg-light rounded">
            <small class="text-muted fw-bold">📋 Akun Demo:</small>
            <table class="table table-sm mt-2 mb-0 small">
                <tr><td><strong>Admin</strong></td><td>admin@jurnal.com</td><td>Admin@2024</td></tr>
                <tr><td><strong>Reviewer</strong></td><td>reviewer@jurnal.com</td><td>Reviewer@2024</td></tr>
                <tr><td><strong>Penulis</strong></td><td>penulis@jurnal.com</td><td>Penulis@2024</td></tr>
            </table>
        </div> -->

        <div class="mt-3 text-center">
            <a href="../reviewer/register_reviewer.php" class="text-decoration-none small">
                Daftar sebagai Reviewer Baru
            </a>
        </div>

        <div class="mt-3 text-center small text-muted">
            Belum punya akun? <a href="register_penulis.php" class="text-decoration-none">Daftar sebagai Penulis</a>
        </div>
    </div>
</body>

</html>
<?php
/**
 * Template Header untuk semua halaman
 * Menu navigasi disesuaikan dengan role user
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = $page_title ?? 'Dashboard';
$active     = $active ?? 'dashboard';
$role       = $_SESSION['user_role'] ?? 'penulis';
$base_path  = '../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Portal Jurnal</title>
    
    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-bg: #1e2130;
            --sidebar-text: #b0b5c5;
            --sidebar-active: #4f6ef7;
            --main-bg: #f4f6f9;
        }
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: var(--main-bg);
            margin: 0; 
            }
        .sidebar { 
            width: 260px; height: 100vh;
            position: fixed; left: 0; top: 0;
            background: var(--sidebar-bg); z-index: 100;
            display: flex; 
            flex-direction: column; 
            padding: 20px 0; 
        }
        .sidebar .brand { 
            padding: 0 25px 30px; 
            font-weight: 700; 
            font-size: 1.5rem; 
            color: #fff; 
            display: flex; 
            align-items: center; gap: 10px; 
        }
        .sidebar .nav-link { 
            color: var(--sidebar-text); 
            padding: 12px 25px; 
            display: flex; align-items: center; 
            gap: 15px; 
            font-weight: 500; 
            font-size: 0.95rem; 
            margin: 5px 15px; 
            border-radius: 12px; 
            text-decoration: none; 
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--sidebar-active); 
            color: #fff; 
        }
        .main { 
            margin-left: 260px; 
            padding: 30px 40px; 
            min-height: 100vh; 
        }
        .topbar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px; 
        }
        .card { 
            transition: none !important; 
        }
        .fw-bold { 
            font-weight: 500 !important; 
        }
        h2.fw-bold { 
            font-weight: 600 !important; 
        }
        @media (max-width: 768px) { .sidebar { width: 0; overflow: hidden; } .main { margin-left: 0; padding: 20px; } }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="brand"><i class="bi bi-journal-richtext"></i> Jurnal</div>
        
        <nav class="mt-2 flex-grow-1">
            <?php if ($role == 'admin'): ?>
                <a href="<?= $base_path ?>dashboard/index.php" class="nav-link <?= $active == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-grid-fill"></i> Dashboard</a>
                <a href="<?= $base_path ?>naskah/index.php" class="nav-link <?= $active == 'naskah' ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i> Naskah</a>
                <a href="<?= $base_path ?>edisi/index.php" class="nav-link <?= $active == 'edisi' ? 'active' : '' ?>"><i class="bi bi-calendar-event"></i> Edisi</a>
                <a href="<?= $base_path ?>reviewer/index.php" class="nav-link <?= $active == 'reviewer' ? 'active' : '' ?>"><i class="bi bi-person-badge"></i> Reviewer</a>

            <?php elseif ($role == 'reviewer'): ?>
                <a href="<?= $base_path ?>reviewer/dashboard.php" class="nav-link <?= $active == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-grid-fill"></i> Dashboard</a>
                <a href="<?= $base_path ?>reviewer/form_review.php" class="nav-link <?= $active == 'review' ? 'active' : '' ?>"><i class="bi bi-pencil-square"></i> Form Review</a>
            <?php else: ?>
                <a href="<?= $base_path ?>penulis/dashboard.php" class="nav-link <?= $active == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-grid-fill"></i> Dashboard</a>
                <a href="<?= $base_path ?>penulis/submit_naskah.php" class="nav-link <?= $active == 'submit' ? 'active' : '' ?>"><i class="bi bi-upload"></i> Submit Naskah</a>
            <?php endif; ?>
        </nav>
        
        <div class="px-4 mt-auto">
            <a href="<?= $base_path ?>auth/logout.php" class="nav-link text-danger p-0"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main">
        <div class="topbar">
            <h4 class="mb-0"><?= htmlspecialchars($page_title) ?></h4>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small"><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></span>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name'] ?? 'User') ?>&background=4f6ef7&color=fff" class="rounded-circle" width="40">
            </div>
        </div>
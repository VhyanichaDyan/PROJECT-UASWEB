<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Statistik Utama
$total_naskah = $pdo->query("SELECT COUNT(*) FROM naskah")->fetchColumn();
$total_reviewer = $pdo->query("SELECT COUNT(*) FROM reviewer WHERE status='active'")->fetchColumn();
$total_edisi = $pdo->query("SELECT COUNT(*) FROM edisi")->fetchColumn();

// Data Chart - Status Naskah
$status_data = $pdo->query("SELECT status, COUNT(*) as count FROM naskah GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Data Chart - Trend 7 Hari Terakhir
$weekly_data = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM naskah 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY date 
    ORDER BY date ASC
")->fetchAll();

$weekly_labels = array_map(function($date) {
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return $days[date('w', strtotime($date))] . ' (' . date('d M', strtotime($date)) . ')';
}, array_column($weekly_data, 'date'));

$weekly_counts = array_column($weekly_data, 'count');

$recent_naskah = $pdo->query("SELECT * FROM naskah ORDER BY created_at DESC LIMIT 5")->fetchAll();

$page_title = 'Dashboard';
$active = 'dashboard';
require_once __DIR__ . '/../templates/header.php';
?>

<!-- Banner -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 20px;">
    <div class="card-body p-4">
        <h3 class="fw-bold mb-2">Welcome Back, <?= htmlspecialchars($_SESSION['user_name']) ?></h3>
        <p class="text-muted mb-0">Kelola jurnal kampus dengan mudah dan cepat hari ini.</p>
    </div>
</div>

<!-- Card Statistik -->
<h5 class="fw-bold mb-3">Kategori Jurnal</h5>
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #FF6B6B, #FF8E53); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Total Naskah</h6>
                    <h2 class="mb-0"><?= $total_naskah ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-file-earmark-text fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #4facfe, #00f2fe); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Total Reviewer</h6>
                    <h2 class="mb-0"><?= $total_reviewer ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-person-badge fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #f093fb, #f5576c); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Total Edisi</h6>
                    <h2 class="mb-0"><?= $total_edisi ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-calendar-event fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<h5 class="fw-bold mb-3">📊 Statistik</h5>
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-3">📈 Statistik Naskah Masuk</h6>
                <div style="position: relative; height: 220px;">
                    <canvas id="weeklyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius: 15px;">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-3">📊 Status Naskah</h6>
                <div style="position: relative; height: 220px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Naskah Terbaru -->
<h5 class="fw-bold mb-3">Naskah Terbaru</h5>
<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">
    <div class="card-body p-0">
        <?php if (!empty($recent_naskah)): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Naskah</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_naskah as $n): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold"><?= htmlspecialchars($n['judul']) ?></div>
                            <small class="text-muted">Penulis: <?= htmlspecialchars($n['penulis']) ?></small>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= 
                                $n['status']=='accepted' ? 'success' : 
                                ($n['status']=='rejected' ? 'danger' : 
                                ($n['status']=='submitted' ? 'primary' : 'warning')) 
                            ?> px-3 py-2"><?= ucfirst($n['status']) ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($n['created_at'])) ?></td>
                        <td class="text-end pe-4">
                            <button class="btn btn-sm btn-light rounded-circle"><i
                                    class="bi bi-three-dots"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5 text-muted">Belum ada naskah</div>
        <?php endif; ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
const colors = {
    primary: '#4facfe',
    success: '#198754',
    warning: '#ffc107',
    danger: '#dc3545'
};

// Line Chart - 7 Hari Terakhir
new Chart(document.getElementById('weeklyChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($weekly_labels) ?>,
        datasets: [{
            label: 'Naskah Masuk',
            data: <?= json_encode($weekly_counts) ?>,
            borderColor: colors.primary,
            backgroundColor: 'rgba(79, 172, 254, 0.1)',
            tension: 0.4,
            fill: true,
            pointRadius: 3,
            pointHoverRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    padding: 8,
                    font: {
                        size: 10
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1,
                    font: {
                        size: 9
                    }
                },
                grid: {
                    color: 'rgba(0,0,0,0.05)'
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    font: {
                        size: 9
                    }
                }
            }
        }
    }
});

// Doughnut Chart - Status
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Submitted', 'Reviewing', 'Accepted', 'Rejected'],
        datasets: [{
            data: [
                <?= $status_data['submitted'] ?? 0 ?>,
                <?= $status_data['reviewing'] ?? 0 ?>,
                <?= $status_data['accepted'] ?? 0 ?>,
                <?= $status_data['rejected'] ?? 0 ?>
            ],
            backgroundColor: [colors.primary, colors.warning, colors.success, colors.danger],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 8,
                    font: {
                        size: 9
                    },
                    boxWidth: 10
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
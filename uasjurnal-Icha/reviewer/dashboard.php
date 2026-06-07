<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek apakah user adalah reviewer
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'reviewer') {
    header('Location: ../auth/login.php');
    exit;
}

// Ambil data reviewer
$stmt = $pdo->prepare("SELECT id FROM reviewer WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$reviewer = $stmt->fetch();

if (!$reviewer) {
    die("Akun Anda belum terdaftar sebagai reviewer.");
}
$reviewer_id = $reviewer['id'];

//  HITUNG STATISTIK REVIEWER
$total_tugas = $pdo->prepare("SELECT COUNT(*) FROM naskah WHERE reviewer_id = ?");
$total_tugas->execute([$reviewer_id]);
$count_tugas = $total_tugas->fetchColumn();

// [TETAP] Hitung yang sudah selesai
$review_selesai = $pdo->prepare("SELECT COUNT(*) FROM naskah WHERE reviewer_id = ? AND status IN ('accepted', 'rejected')");
$review_selesai->execute([$reviewer_id]);
$count_selesai = $review_selesai->fetchColumn();

// [TETAP] Hitung yang masih menunggu
$menunggu_review = $pdo->prepare("SELECT COUNT(*) FROM naskah WHERE reviewer_id = ? AND status = 'submitted'");
$menunggu_review->execute([$reviewer_id]);
$count_menunggu = $menunggu_review->fetchColumn();

// Ambil daftar naskah terbaru

$stmt_naskah = $pdo->prepare("
    SELECT 
        n.*, 
        e.nama_edisi,
        r.id as review_id
    FROM naskah n
    LEFT JOIN edisi e ON n.edisi_id = e.id
    LEFT JOIN review r ON r.naskah_id = n.id AND r.reviewer_id = ?
    WHERE n.reviewer_id = ?
    ORDER BY n.created_at DESC
");
$stmt_naskah->execute([$reviewer_id, $reviewer_id]);
$naskah_list = $stmt_naskah->fetchAll();

$page_title = 'Dashboard Reviewer';
$active = 'dashboard';
require_once __DIR__ . '/../templates/header.php';
?>

<!-- Banner -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 20px;">
    <div class="card-body p-4">
        <h3 class="fw-bold mb-2">Selamat Datang, <?= htmlspecialchars($_SESSION['user_name']) ?></h3>
        <p class="text-muted mb-0">Pantau tugas review dan kelola penilaian naskah Anda di sini.</p>
    </div>
</div>

<!--  ALERT NOTIFIKASI NASKAH BARU -->
<?php if ($count_menunggu > 0): ?>
<div class="alert alert-info alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 12px;">
    <div class="d-flex align-items-center">
        <i class="bi bi-bell-fill fs-4 me-3 text-primary"></i>
        <div>
            <strong class="fw-bold"> <?= $count_menunggu ?> Naskah Baru Menunggu Review</strong>
            <p class="mb-0 small text-muted">Admin telah menugaskan naskah baru kepada Anda. Silakan segera lakukan
                penilaian.</p>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistik Cards -->
<h5 class="fw-bold mb-3">Statistik Tugas</h5>
<div class="row g-4 mb-4">
    <!-- Total Tugas -->
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Total Ditugaskan</h6>
                    <h2 class="mb-0"><?= $count_tugas ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-clipboard-check fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Menunggu Review -->
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #f093fb, #f5576c); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Menunggu Review</h6>
                    <h2 class="mb-0"><?= $count_menunggu ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-hourglass-split fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Selesai -->
    <div class="col-md-4">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #4facfe, #00f2fe); border-radius: 20px; height: 140px; border:none;">
            <div class="d-flex justify-content-between">
                <div>
                    <h6 class="opacity-75 mb-2">Selesai Direview</h6>
                    <h2 class="mb-0"><?= $count_selesai ?></h2>
                </div>
                <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 50px; height: 50px;">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Naskah -->
<h5 class="fw-bold mb-3">Daftar Naskah Ditugaskan</h5>
<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">
    <div class="card-body p-0">
        <?php if (!empty($naskah_list)): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Naskah</th>
                        <th>Status</th>
                        <th>Tanggal Submit</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($naskah_list as $n): ?>
                    <!-- Baris yang sudah selesai dikasih background abu -->
                    <tr class="<?= ($n['status'] == 'accepted' || $n['status'] == 'rejected') ? 'table-light' : '' ?>">
                        <td class="ps-4">
                            <div class="fw-bold"><?= htmlspecialchars($n['judul']) ?></div>
                            <small class="text-muted">Penulis: <?= htmlspecialchars($n['penulis'] ?? '-') ?></small>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= match($n['status']) {
                                'accepted' => 'success',
                                'rejected' => 'danger',
                                'submitted' => 'primary',
                                default => 'warning'
                            } ?> px-3 py-2"><?= ucfirst($n['status']) ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($n['created_at'])) ?></td>
                        <td class="text-end pe-4">
                            <!-- [PERUBAHAN 3] Cek pakai review_id, bukan status -->
                            <?php if ($n['review_id']): ?>
                                <!-- SUDAH DIREVIEW -->
                                <a href="form_review.php?naskah_id=<?= $n['id'] ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Lihat Hasil
                                </a>
                            <?php else: ?>
                                <!-- BELUM DIREVIEW -->
                                <a href="form_review.php?naskah_id=<?= $n['id'] ?>" 
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-square"></i> Review
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            Belum ada naskah yang ditugaskan kepada Anda.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
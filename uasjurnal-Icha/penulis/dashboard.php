<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek apakah user sudah login sebagai penulis
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'penulis') {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil naskah + data review yang sudah masuk
$naskah_list = $pdo->prepare("
    SELECT n.*, e.nama_edisi, 
           u.nama as reviewer_nama,
           rev.skor, rev.komentar, rev.rekomendasi, rev.reviewed_at
    FROM naskah n
    LEFT JOIN edisi e ON n.edisi_id = e.id
    LEFT JOIN reviewer rv ON n.reviewer_id = rv.id
    LEFT JOIN users u ON rv.user_id = u.id
    LEFT JOIN review rev ON n.id = rev.naskah_id AND rev.reviewer_id = rv.id
    WHERE n.penulis_id = ?
    ORDER BY n.created_at DESC
");
$naskah_list->execute([$user_id]);
$naskah = $naskah_list->fetchAll();

// Hitung statistik
$total = count($naskah);
$submitted = $reviewing = $accepted = $rejected = 0;
foreach ($naskah as $n) {
    if ($n['status'] == 'submitted') $submitted++;
    if ($n['status'] == 'reviewing') $reviewing++;
    if ($n['status'] == 'accepted') $accepted++;
    if ($n['status'] == 'rejected') $rejected++;
}

$page_title = 'Dashboard Penulis';
$active = 'dashboard';
require_once __DIR__ . '/../templates/header.php';
?>

<style>
.card {
    transition: none !important;
}

.fw-bold {
    font-weight: 500 !important;
}

h2.fw-bold {
    font-weight: 600 !important;
}
</style>

<!-- Welcome Banner -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 20px;">
    <div class="card-body d-flex justify-content-between align-items-center p-4">
        <div>
            <h3 class="mb-2">Selamat Datang, <?= htmlspecialchars($_SESSION['user_name']) ?></h3>
            <p class="text-muted mb-3">Pantau status & hasil review naskah Anda di sini.</p>
            <!-- <a href="submit_naskah.php" class="btn btn-primary btn-sm">
                <i class="bi bi-upload"></i> Submit Naskah Baru
            </a> -->
        </div>
        <!-- <div class="d-none d-md-block">
            <img src="https://illustrations.popsy.co/violet/folder-sync.svg" alt="Illustration" style="height: 160px;">
        </div> -->
    </div>
</div>

<!-- Statistik -->
<h5 class="mb-3">Status Naskah Anda</h5>
<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; height: 140px; border:none;">
            <h6 class="opacity-75 mb-2">Total Naskah</h6>
            <h2 class="mb-0"><?= $total ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #f093fb, #f5576c); border-radius: 20px; height: 140px; border:none;">
            <h6 class="opacity-75 mb-2">Submitted</h6>
            <h2 class="mb-0"><?= $submitted ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #4facfe, #00f2fe); border-radius: 20px; height: 140px; border:none;">
            <h6 class="opacity-75 mb-2">Dalam Review</h6>
            <h2 class="mb-0"><?= $reviewing ?></h2>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white p-4"
            style="background: linear-gradient(135deg, #43e97b, #38f9d7); border-radius: 20px; height: 140px; border:none;">
            <h6 class="opacity-75 mb-2">Accepted</h6>
            <h2 class="mb-0"><?= $accepted ?></h2>
        </div>
    </div>
</div>

<!-- Daftar Naskah -->
<h5 class="mb-3">Daftar Naskah & Hasil Review</h5>
<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">
    <div class="card-body p-0">
        <?php if (!empty($naskah)): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Judul Naskah</th>
                        <th>Status</th>
                        <th>Reviewer</th>
                        <th>Hasil Review</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($naskah as $n): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold"><?= htmlspecialchars($n['judul']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($n['topik'] ?? 'Tanpa Topik') ?></small>
                        </td>
                        <td>
                            <span class="badge rounded-pill bg-<?= match($n['status']){
                                'accepted'=>'success', 'rejected'=>'danger', 'reviewing'=>'warning', 'submitted'=>'info', default=>'secondary'
                            } ?> px-3 py-2"><?= ucfirst($n['status']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($n['reviewer_nama'] ?? 'Belum ditugaskan') ?></td>
                        <td>
                            <?php if ($n['skor']): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#reviewModal"
                                data-reviewer="<?= htmlspecialchars($n['reviewer_nama'] ?? 'Admin') ?>"
                                data-skor="<?= $n['skor'] ?>/10" data-rekomendasi="<?= ucfirst($n['rekomendasi']) ?>"
                                data-komentar="<?= htmlspecialchars($n['komentar']) ?>"
                                data-tanggal="<?= date('d M Y H:i', strtotime($n['reviewed_at'])) ?>">
                                <i class="bi bi-chat-square-text"></i> Lihat Detail
                            </button>
                            <?php else: ?>
                            <span class="text-muted small">Menunggu review...</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <?php if ($n['file_path']): ?>
                            <a href="../<?= htmlspecialchars($n['file_path']) ?>" target="_blank"
                                class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-file-pdf"></i> PDF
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
            <i class="bi bi-inbox display-4"></i>
            <p class="mt-3">Belum ada naskah yang Anda submit.</p>
            <a href="submit_naskah.php" class="btn btn-primary mt-2">
                <i class="bi bi-upload"></i> Submit Naskah Pertama
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- hasil review-->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-chat-square-text"></i> Detail Hasil Review</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="text-muted small">Reviewer</label>
                            <div class="fw-bold fs-5" id="modalReviewer">-</div>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small">Skor Penilaian</label>
                            <div class="fw-bold fs-4 text-primary" id="modalSkor">-</div>
                        </div>
                    </div>
                    <div class="col-md-6 text-end">
                        <label class="text-muted small">Rekomendasi</label>
                        <div class="mt-1">
                            <span class="badge bg-success px-3 py-2 fs-6" id="modalRekomendasi">-</span>
                        </div>
                        <div class="mt-3 text-muted small">
                            <i class="bi bi-clock"></i> Direview pada: <span id="modalTanggal">-</span>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="mb-0">
                    <label class="text-muted small mb-2">Komentar & Masukan Reviewer:</label>
                    <div class="bg-light p-4 rounded" style="min-height: 100px; line-height: 1.7;">
                        <p class="mb-0" id="modalKomentar">-</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Sscript untuk modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reviewModal = document.getElementById('reviewModal');
    reviewModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;

        document.getElementById('modalReviewer').textContent = button.getAttribute('data-reviewer');
        document.getElementById('modalSkor').textContent = button.getAttribute('data-skor');
        document.getElementById('modalRekomendasi').textContent = button.getAttribute(
            'data-rekomendasi');
        document.getElementById('modalKomentar').textContent = button.getAttribute('data-komentar');
        document.getElementById('modalTanggal').textContent = button.getAttribute('data-tanggal');

        // Ubah warna badge rekomendasi otomatis
        const rekBadge = document.getElementById('modalRekomendasi');
        const rekVal = button.getAttribute('data-rekomendasi').toLowerCase();
        rekBadge.className = 'badge px-3 py-2 fs-6 ' + (
            rekVal.includes('accept') ? 'bg-success' :
            rekVal.includes('reject') ? 'bg-danger' : 'bg-warning text-dark'
        );
    });
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
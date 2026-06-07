<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Cek admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$action = $_GET['action'] ?? 'list';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid    = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;
    $bidang = trim($_POST['bidang_keahlian']);
    $status = $_POST['status'];

    if ($action === 'create') {
        $pdo->prepare("INSERT INTO reviewer (user_id, bidang_keahlian, status) VALUES (?, ?, ?)")
            ->execute([$uid, $bidang, $status]);
        header("Location: index.php");
        exit;
    }
    
    if ($action === 'edit' && isset($_POST['id'])) {
        $pdo->prepare("UPDATE reviewer SET user_id=?, bidang_keahlian=?, status=? WHERE id=?")
            ->execute([$uid, $bidang, $status, $_POST['id']]);
        header("Location: index.php");
        exit;
    }
}

// Handle Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $pdo->prepare("DELETE FROM reviewer WHERE id=?")->execute([$_GET['id']]);
    header("Location: index.php");
    exit;
}

// Load Data
$users_list = $pdo->query("SELECT id, nama, email FROM users WHERE role='reviewer' ORDER BY nama")->fetchAll();
$reviewers  = [];
$edit       = null;

if ($action === 'list') {
    $reviewers = $pdo->query("SELECT r.*, u.nama, u.email FROM reviewer r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC")->fetchAll();
} elseif ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM reviewer WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit = $stmt->fetch();
}

$page_title = ' Reviewer';
$active = 'reviewer';
require_once __DIR__ . '/../templates/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"> Daftar Reviewer</h5>
            <a href="?action=create" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Tambah Reviewer
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Bidang Keahlian</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewers as $r): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($r['nama']) ?></td>
                        <td><?= htmlspecialchars($r['email']) ?></td>
                        <td><?= htmlspecialchars($r['bidang_keahlian'] ?: '-') ?></td>
                        <td>
                            <span
                                class="badge rounded-pill bg-<?= $r['status']=='active'?'success':'secondary' ?> px-3 py-2">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i
                                    class="bi bi-pencil"></i></a>
                            <a href="?action=delete&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Hapus reviewer?')"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0"><?= $action === 'create' ? 'Tambah' : ' Edit' ?> Reviewer</h5>
            <a href="index.php" class="btn btn-secondary btn-sm">Batal</a>
        </div>

        <form method="POST" class="row g-3">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id']) ?>">
            <?php endif; ?>

            <div class="col-md-6">
                <label class="form-label fw-bold">Akun User</label>
                <select name="user_id" class="form-select" required>
                    <option value="">Pilih User</option>
                    <?php foreach($users_list as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= ($edit['user_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['nama']) ?> (<?= htmlspecialchars($u['email']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">User harus sudah terdaftar dengan role reviewer</small>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Bidang Keahlian</label>
                <input type="text" name="bidang_keahlian" class="form-control"
                    value="<?= htmlspecialchars($edit['bidang_keahlian'] ?? '') ?>" required>
                <small class="text-muted">Contoh: Informatika, Teknik Komputer</small>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?= ($edit['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>Active
                    </option>
                    <option value="inactive" <?= ($edit['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Inactive
                    </option>
                </select>
            </div>
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save"></i> Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
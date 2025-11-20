<?php
// 1. Panggil config & cek session
require_once $_SERVER['DOCUMENT_ROOT'] . '/tabungan-bootstrap/src/config/database.php';

// 2. Proteksi Halaman: Cek jika user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/views/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$goal_id = $_GET['id'] ?? null;
$errors = [];

if (!$goal_id) {
    die("Error: ID tujuan tidak ditemukan.");
}

// 3. Ambil data Goal yang ada
try {
    $stmt = $pdo->prepare("SELECT * FROM saving_goals WHERE id = ? AND creator_id = ?");
    $stmt->execute([$goal_id, $user_id]);
    $goal = $stmt->fetch();

    if (!$goal) {
        die("Akses ditolak. Anda bukan pembuat tujuan ini atau tujuan tidak ditemukan.");
    }
} catch (PDOException $e) {
    die("Error mengambil data goal: " . $e->getMessage());
}


// 4. Logika Proses Form (saat tombol 'Update' ditekan)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    // Gunakan preg_replace yang sama dari fitur UX kita
    $target_amount_raw = preg_replace('/[Rp\. ]/', '', $_POST['target_amount']);
    $target_amount = !empty($target_amount_raw) ? (float)$target_amount_raw : null;

    if (empty($title)) {
        $errors[] = "Judul tujuan wajib diisi.";
    }

    if (empty($errors)) {
        try {
            $sql = "UPDATE saving_goals SET 
                        title = ?, 
                        description = ?, 
                        target_amount = ? 
                    WHERE id = ? AND creator_id = ?";
                    
            $stmt_update = $pdo->prepare($sql);
            $stmt_update->execute([
                $title,
                $description,
                $target_amount, // Disimpan sebagai NULL jika kosong, aman
                $goal_id,
                $user_id
            ]);

            header("Location: " . BASE_URL . "/views/goals/detail.php?id=$goal_id&status=goal_updated");
            exit;

        } catch (PDOException $e) {
            $errors[] = "Error database: Gagal mengupdate tujuan. " . $e->getMessage();
        }
    }
}


// ----- Mulai Tampilan HTML -----
require_once '../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white pb-0 border-0">
                <h2 class="fw-bold mb-0">Edit Tujuan Tabungan</h2>
            </div>
            <div class="card-body p-4">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="edit.php?id=<?php echo $goal_id; ?>" method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Tujuan</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($goal['title'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($goal['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_amount" class="form-label">Target Nominal (Opsional)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control format-rupiah" id="target_amount" name="target_amount" value="<?php echo htmlspecialchars($goal['target_amount'] ?? ''); ?>">
                        </div>
                        <div class="form-text">Kosongkan jika 'unlimited'.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Jenis Tabungan</label>
                        <input type="text" class="form-control" value="<?php echo ($goal['type'] == 'shared') ? 'Bersama' : 'Pribadi'; ?>" disabled readonly>
                        <div class="form-text">Jenis tabungan tidak dapat diubah setelah dibuat.</div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?php echo BASE_URL; ?>/views/goals/detail.php?id=<?php echo $goal_id; ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Tujuan
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<?php
// ----- Mulai Tampilan HTML -----
require_once '../layouts/footer.php';
?>
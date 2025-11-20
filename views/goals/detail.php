<?php
// 1. Panggil config, helper, dan cek session
require_once $_SERVER['DOCUMENT_ROOT'] . '/tabungan-bootstrap/src/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/tabungan-bootstrap/src/core/functions.php';

// Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/views/auth/login.php");
    exit;
}

// 2. KEAMANAN: Verifikasi Kepemilikan Goal
$user_id = $_SESSION['user_id'];
$goal_id = $_GET['id'] ?? null;

if (!$goal_id) {
    die("Error: ID tujuan tidak ditemukan.");
}

$is_member = false;
$goal = null; 
try {
    $stmt_check = $pdo->prepare("SELECT g.* FROM goal_members m JOIN saving_goals g ON m.goal_id = g.id WHERE m.goal_id = ? AND m.user_id = ? AND m.status = 'accepted'");
    $stmt_check->execute([$goal_id, $user_id]);
    $goal = $stmt_check->fetch(); 

    if ($goal) {
        $is_member = true;
    }
} catch (PDOException $e) {
    die("Error verifikasi: " . $e->getMessage());
}

if (!$is_member) {
    die("Akses ditolak. Anda bukan anggota dari tujuan tabungan ini.");
}

// ------------------------------------------------------------------
// 3. [UPDATE] LOGIKA: Pemasukan, Pengambilan, dan HAPUS
// ------------------------------------------------------------------
$errors = [];
$success_message = '';

if (isset($_GET['status']) && $_GET['status'] == 'trx_success') {
    $success_message = "Transaksi berhasil dicatat!";
}
if (isset($_GET['status']) && $_GET['status'] == 'goal_updated') {
    $success_message = "Detail tujuan berhasil diperbarui!";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $action_type = $_POST['action_type'] ?? null; // 'deposit', 'withdraw', atau 'delete_goal'

    try {
        // Mulai Transaksi Database (kecuali untuk delete)
        if ($action_type != 'delete_goal') {
            $pdo->beginTransaction();
        }

        if ($action_type == 'deposit' || $action_type == 'withdraw') {
            // Ambil data form
            $amount_raw = preg_replace('/[Rp\. ]/', '', $_POST['amount']);
            $amount = (float)$amount_raw;
            $note = trim($_POST['note']);

            // Validasi umum
            if ($amount <= 0) {
                $errors[] = "Jumlah harus lebih besar dari 0.";
            }

            if ($action_type == 'deposit' && empty($errors)) {
                // --- LOGIKA DEPOSIT ---
                $stmt_trans = $pdo->prepare("INSERT INTO transactions (goal_id, user_id, amount, note) VALUES (?, ?, ?, ?)");
                $stmt_trans->execute([$goal_id, $user_id, $amount, $note]);
                $stmt_goal_update = $pdo->prepare("UPDATE saving_goals SET current_amount = current_amount + ? WHERE id = ?");
                $stmt_goal_update->execute([$amount, $goal_id]);
                $success_message = "Pemasukan berhasil ditambahkan!";
            
            } elseif ($action_type == 'withdraw' && empty($errors)) {
                // --- LOGIKA WITHDRAW ---
                if ($amount > $goal['current_amount']) {
                    $errors[] = "Pengambilan gagal. Dana Anda (" . formatRupiah($goal['current_amount']) . ") tidak mencukupi.";
                } else {
                    $stmt_trans = $pdo->prepare("INSERT INTO transactions (goal_id, user_id, amount, note) VALUES (?, ?, ?, ?)");
                    $stmt_trans->execute([$goal_id, $user_id, -$amount, $note]);
                    $stmt_goal_update = $pdo->prepare("UPDATE saving_goals SET current_amount = current_amount + ? WHERE id = ?");
                    $stmt_goal_update->execute([-$amount, $goal_id]);
                    $success_message = "Pengambilan dana berhasil dicatat!";
                }
            }
        
        // --- [BARU] LOGIKA DELETE GOAL ---
        } elseif ($action_type == 'delete_goal') {
            
            // Keamanan: Cek sekali lagi apakah user ini adalah CREATOR
            if ($goal['creator_id'] == $user_id) {
                // Database kita sudah diset 'ON DELETE CASCADE'
                // Jadi, menghapus goal akan otomatis menghapus members dan transactions
                $stmt_delete = $pdo->prepare("DELETE FROM saving_goals WHERE id = ?");
                $stmt_delete->execute([$goal_id]);
                
                // Redirect ke dashboard dengan pesan sukses
                header("Location: " . BASE_URL . "/views/dashboard/index.php?status=goal_deleted");
                exit;
            } else {
                $errors[] = "Akses ditolak. Anda bukan pembuat tujuan ini.";
            }
        }

        // Commit transaksi jika tidak ada error
        if (empty($errors)) {
            $pdo->commit();
            header("Location: " . BASE_URL . "/views/goals/detail.php?id=$goal_id&status=trx_success");
            exit;
        } else {
            $pdo->rollBack(); // Batalkan jika ada error (spt. saldo tdk cukup)
        }

    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Error database: Gagal memproses. " . $e->getMessage();
    }
}


// 4. LOGIKA: Ambil Data untuk Tampilan (Refresh data setelah update)
try {
    // Ambil detail goal (data terbaru)
    $stmt_goal = $pdo->prepare("SELECT * FROM saving_goals WHERE id = ?");
    $stmt_goal->execute([$goal_id]);
    $goal = $stmt_goal->fetch(); 

    if (!$goal) {
        die("Tujuan tabungan tidak ditemukan.");
    }
    // (Lanjutan data fetch dari 'is_member' check)
    $stmt_history = $pdo->prepare("SELECT t.*, u.name AS user_name FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.goal_id = ? ORDER BY t.transaction_date DESC");
    $stmt_history->execute([$goal_id]);
    $transactions = $stmt_history->fetchAll();

    $stmt_members = $pdo->prepare("SELECT u.name, u.email, m.status FROM goal_members m JOIN users u ON m.user_id = u.id WHERE m.goal_id = ?");
    $stmt_members->execute([$goal_id]);
    $members = $stmt_members->fetchAll();

} catch (PDOException $e) {
    die("Error mengambil data: " . $e->getMessage());
}

// ----- Mulai Tampilan HTML -----
require_once '../layouts/header.php';
?>

<div class="mb-3">
    <a href="<?php echo BASE_URL; ?>/views/dashboard/index.php" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
    </a>
</div>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?><p class="mb-0"><?php echo $error; ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>


<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm border h-100">
            <div class="card-body p-4">
                
                <?php if ($goal['type'] == 'shared'): ?>
                    <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill mb-2">
                        <i class="bi bi-people-fill"></i> Tabungan Bersama
                    </span>
                <?php endif; ?>

                <h1 class="fw-bold mb-1"><?php echo htmlspecialchars($goal['title']); ?></h1>
                <p class="text-muted"><?php echo htmlspecialchars($goal['description']); ?></p>
                
                <hr>
                
                <?php
                // (Logika Progress Bar)
                $is_unlimited = (empty($goal['target_amount']) || $goal['target_amount'] == 0);
                $percentage = 0;
                if (!$is_unlimited) {
                    if ($goal['current_amount'] > 0) $percentage = ($goal['current_amount'] / $goal['target_amount']) * 100;
                    if ($percentage < 0) $percentage = 0; 
                    if ($percentage > 100) $percentage = 100;
                }
                ?>
                
                <?php if ($is_unlimited): ?>
                    <p class="small text-muted mb-1">Terkumpul (Target Unlimited)</p>
                    <h2 class="fw-bold text-success mb-3"><?php echo formatRupiah($goal['current_amount']); ?></h2>
                <?php else: ?>
                    <p class="small text-muted mb-1">Terkumpul dari <?php echo formatRupiah($goal['target_amount']); ?></p>
                    <h2 class="fw-bold text-success mb-2"><?php echo formatRupiah($goal['current_amount']); ?></h2>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?php echo $percentage; ?>%;" aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                            <strong><?php echo round($percentage, 1); ?>%</strong>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($goal['type'] == 'shared'): ?>
                    <hr>
                    <h6 class="fw-bold">Anggota Tabungan</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($members as $member): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center ps-0">
                                <div><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($member['name']); ?></div>
                                <?php if ($member['status'] == 'accepted'): ?><span class="badge bg-success-subtle text-success-emphasis rounded-pill">Bergabung</span><?php elseif ($member['status'] == 'pending'): ?><span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">Tertunda</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($goal['creator_id'] == $user_id): ?>
                    <hr>
                    <h6 class="fw-bold">Pengaturan Tujuan</h6>
                    <div class="d-flex gap-2">
                        <a href="<?php echo BASE_URL; ?>/views/goals/edit.php?id=<?php echo $goal['id']; ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-pencil-square"></i> Edit Detail
                        </a>
                        
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteGoalModal">
                            <i class="bi bi-trash"></i> Hapus Tujuan
                        </button>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm border mb-4">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="actionTab" role="tablist">
                    <li class="nav-item" role="presentation"><button class="nav-link active fw-bold" id="deposit-tab" data-bs-toggle="tab" data-bs-target="#deposit-pane" type="button" role="tab" aria-controls="deposit-pane" aria-selected="true"><i class="bi bi-plus-circle-fill text-success"></i> Pemasukan</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link fw-bold" id="withdraw-tab" data-bs-toggle="tab" data-bs-target="#withdraw-pane" type="button" role="tab" aria-controls="withdraw-pane" aria-selected="false"><i class="bi bi-dash-circle-fill text-danger"></i> Pengambilan</button></li>
                </ul>
            </div>
            <div class="card-body"><div class="tab-content" id="actionTabContent">
                <div class="tab-pane fade show active" id="deposit-pane" role="tabpanel" aria-labelledby="deposit-tab">
                    <form action="detail.php?id=<?php echo $goal_id; ?>" method="POST">
                        <div class="mb-3"><label for="amount_deposit" class="form-label">Jumlah Pemasukan</label><div class="input-group"><span class="input-group-text">Rp</span><input type="text" class="form-control format-rupiah" id="amount_deposit" name="amount" placeholder="50.000" required></div></div>
                        <div class="mb-3"><label for="note_deposit" class="form-label">Catatan (Opsional)</label><input type="text" class="form-control" id="note_deposit" name="note" placeholder="Dari gaji bulan ini"></div>
                        <div class="d-grid"><button type="submit" name="action_type" value="deposit" class="btn btn-primary">Simpan Pemasukan</button></div>
                    </form>
                </div>
                <div class="tab-pane fade" id="withdraw-pane" role="tabpanel" aria-labelledby="withdraw-tab">
                    <form action="detail.php?id=<?php echo $goal_id; ?>" method="POST">
                        <div class="mb-3"><label for="amount_withdraw" class="form-label">Jumlah Pengambilan</label><div class="input-group"><span class="input-group-text">Rp</span><input type="text" class="form-control format-rupiah" id="amount_withdraw" name="amount" placeholder="20.000" required></div></div>
                        <div class="mb-3"><label for="note_withdraw" class="form-label">Catatan (Wajib)</label><input type="text" class="form-control" id="note_withdraw" name="note" placeholder="Untuk 'main'" required></div>
                        <div class="d-grid"><button type="submit" name="action_type" value="withdraw" class="btn btn-danger">Ambil Dana</button></div>
                    </form>
                </div>
            </div></div>
        </div>

        <div class="card shadow-sm border">
            <div class="card-header bg-white"><h5 class="mb-0 fw-bold"><i class="bi bi-list-ul"></i> Riwayat Transaksi</h5></div>
            <div class="card-body p-0"><ul class="list-group list-group-flush">
                <?php if (empty($transactions)): ?>
                    <li class="list-group-item text-center text-muted">Belum ada riwayat transaksi.</li>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <?php
                            $isDeposit = $tx['amount'] > 0;
                            $tx_amount_display = formatRupiah(abs($tx['amount']));
                        ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <?php if ($isDeposit): ?><strong class="text-success">+<?php echo $tx_amount_display; ?></strong>
                                <?php else: ?><strong class="text-danger">-<?php echo $tx_amount_display; ?></strong><?php endif; ?>
                                <br><small class="text-muted">Oleh: <?php echo htmlspecialchars($tx['user_name']); ?> (<?php echo date('d M Y, H:i', strtotime($tx['transaction_date'])); ?>)</small>
                                <?php if (!empty($tx['note'])): ?><br><small><em>"<?php echo htmlspecialchars($tx['note']); ?>"</em></small><?php endif; ?>
                            </div>
                            <?php if ($isDeposit): ?><span class="badge bg-success-subtle text-success-emphasis rounded-pill">Masuk</span>
                            <?php else: ?><span class="badge bg-danger-subtle text-danger-emphasis rounded-pill">Keluar</span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul></div>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteGoalModal" tabindex="-1" aria-labelledby="deleteGoalModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h1 class="modal-title fs-5" id="deleteGoalModalLabel"><i class="bi bi-exclamation-triangle-fill"></i> Konfirmasi Hapus</h1>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Apakah Anda benar-benar yakin ingin menghapus tujuan ini?</p>
        <p><strong><?php echo htmlspecialchars($goal['title']); ?></strong></p>
        <p class="text-danger">
            Tindakan ini tidak dapat dibatalkan. Semua data transaksi dan anggota terkait akan <strong>dihapus permanen</strong>.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        
        <form action="detail.php?id=<?php echo $goal['id']; ?>" method="POST">
            <input type="hidden" name="action_type" value="delete_goal">
            <button type="submit" class="btn btn-danger">Ya, Hapus Tujuan Ini</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
// ----- Akhir Tampilan HTML -----
require_once '../layouts/footer.php';
?>
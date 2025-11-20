<?php
// 1. Sertakan header
require_once '../layouts/header.php';
// Panggil helper kita
require_once $_SERVER['DOCUMENT_ROOT'] . '/tabungan-bootstrap/src/core/functions.php';

// (Logika Aksi Terima/Tolak)
$action_errors = [];
$action_success = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $action_goal_id = $_POST['goal_id'] ?? null;
    $current_user_id = $_SESSION['user_id'] ?? null; 
    if ($_POST['action'] == 'accept') {
        try {
            $stmt = $pdo->prepare("UPDATE goal_members SET status = 'accepted' WHERE goal_id = ? AND user_id = ? AND status = 'pending'");
            $stmt->execute([$action_goal_id, $current_user_id]);
            $action_success = "Undangan berhasil diterima!";
        } catch (PDOException $e) { $action_errors[] = "Gagal menerima undangan: " . $e->getMessage(); }
    } elseif ($_POST['action'] == 'reject') {
        try {
            $stmt = $pdo->prepare("DELETE FROM goal_members WHERE goal_id = ? AND user_id = ? AND status = 'pending'");
            $stmt->execute([$action_goal_id, $current_user_id]);
            $action_success = "Undangan telah ditolak.";
        } catch (PDOException $e) { $action_errors[] = "Gagal menolak undangan: " . $e->getMessage(); }
    }
    if (empty($action_errors)) {
        $redirect_status = !empty($action_success) ? urlencode($action_success) : '';
        header("Location: " . BASE_URL . "/views/dashboard/index.php?status=" . $redirect_status);
        exit;
    }
}

// 2. Proteksi Halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/views/auth/login.php");
    exit;
}

// 3. Ambil data user
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Pengguna';


// 4. [UPDATE] Ambil pesan status
$status_message = '';
$alert_type = 'success'; // Tipe alert default

if (isset($_GET['status'])) {
    $status_code = htmlspecialchars($_GET['status']);
    
    switch ($status_code) {
        case 'goal_created':
            $status_message = "Tujuan tabungan baru berhasil dibuat!";
            break;
        case 'goal_updated': // [BARU]
            $status_message = "Detail tujuan berhasil diperbarui!";
            break;
        case 'goal_deleted': // [BARU]
            $status_message = "Tujuan tabungan telah berhasil dihapus.";
            $alert_type = 'info'; // Ganti warna
            break;
        case 'Undangan berhasil diterima!':
            $status_message = "Undangan berhasil diterima! Tabungan bersama kini aktif.";
            break;
        case 'Undangan telah ditolak.':
            $status_message = "Undangan telah ditolak.";
            $alert_type = 'info';
            break;
        case 'trx_success':
            $status_message = "Transaksi berhasil dicatat!";
            break;
        default:
            $status_message = $status_code;
    }
}


// 5. Logika ambil data tabungan
$accepted_goals = [];
$pending_invitations = [];
try {
    $sql_accepted = "SELECT g.* FROM saving_goals g JOIN goal_members m ON g.id = m.goal_id WHERE m.user_id = ? AND m.status = 'accepted' ORDER BY g.created_at DESC";
    $stmt_accepted = $pdo->prepare($sql_accepted);
    $stmt_accepted->execute([$user_id]);
    $accepted_goals = $stmt_accepted->fetchAll();

    $sql_pending = "SELECT g.*, u.name AS inviter_name FROM saving_goals g JOIN goal_members m ON g.id = m.goal_id JOIN users u ON g.creator_id = u.id WHERE m.user_id = ? AND m.status = 'pending' ORDER BY g.created_at DESC";
    $stmt_pending = $pdo->prepare($sql_pending);
    $stmt_pending->execute([$user_id]);
    $pending_invitations = $stmt_pending->fetchAll();
} catch (PDOException $e) { echo "Error: " . $e->getMessage(); }

?>

<div class="container">

    <?php if (!empty($status_message)): ?>
        <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill"></i> <?php echo $status_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($action_errors)): ?>
         <div class="alert alert-danger">
            <?php foreach ($action_errors as $error): ?><p class="mb-0"><?php echo $error; ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row"><div class="col-12">
        <div class="p-5 mb-4 bg-white rounded-3 shadow-sm border">
            <h1 class="display-5 fw-bold">Halo, <?php echo htmlspecialchars($user_name); ?>!</h1>
            <p class="fs-4">Selamat datang di dashboard Anda. Kelola semua tujuan tabungan Anda di sini.</p>
            <hr class="my-4"><a href="<?php echo BASE_URL; ?>/views/goals/create.php" class="btn btn-primary btn-lg"><i class="bi bi-plus-circle"></i> Buat Tujuan Baru</a>
        </div>
    </div></div>
    <hr class="my-4">

    <?php if (!empty($pending_invitations)): ?>
        <div class="row mb-3"><div class="col"><h2 class="fw-bold text-primary">Undangan Tabungan Bersama</h2></div></div>
        <div class="row g-4 mb-4">
            <?php foreach ($pending_invitations as $invite): ?>
                <div class="col-md-6">
                    <div class="card shadow-sm border-primary border-2"><div class="card-body">
                        <h5 class="card-title fw-bold"><?php echo htmlspecialchars($invite['title']); ?></h5>
                        <p class="card-text text-muted">Anda diundang oleh <strong><?php echo htmlspecialchars($invite['inviter_name']); ?></strong> untuk menabung bersama.</p>
                        <form action="index.php" method="POST" class="d-flex gap-2">
                            <input type="hidden" name="goal_id" value="<?php echo $invite['id']; ?>">
                            <button type="submit" name="action" value="accept" class="btn btn-success flex-grow-1"><i class="bi bi-check-lg"></i> Terima</button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger flex-grow-1"><i class="bi bi-x-lg"></i> Tolak</button>
                        </form>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>
        <hr class="my-4">
    <?php endif; ?>

    <div class="row mb-3"><div class="col"><h2 class="fw-bold">Tujuan Tabungan Anda</h2></div></div>
    <div class="row g-4">
        <?php if (empty($accepted_goals)): ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle-fill h4"></i>
                    <p class="mb-0">Anda belum memiliki tujuan tabungan. <br><a href="<?php echo BASE_URL; ?>/views/goals/create.php" class="alert-link">Mulai buat satu sekarang!</a></p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($accepted_goals as $goal): ?>
                <?php
                    $is_unlimited = (empty($goal['target_amount']) || $goal['target_amount'] == 0);
                    $percentage = 0;
                    if (!$is_unlimited) {
                        if ($goal['current_amount'] > 0) $percentage = ($goal['current_amount'] / $goal['target_amount']) * 100;
                    }
                    if ($percentage < 0) $percentage = 0;
                    if ($percentage > 100) $percentage = 100;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm border"> 
                        <div class="card-body d-flex flex-column">
                            <?php if ($goal['type'] == 'shared'): ?><span class="badge bg-primary-subtle text-primary-emphasis rounded-pill mb-2 align-self-start"><i class="bi bi-people-fill"></i> Bersama</span><?php endif; ?>
                            <h5 class="card-title fw-bold"><?php echo htmlspecialchars($goal['title']); ?></h5>
                            <?php if (!empty($goal['description'])): ?><p class="card-text text-muted small"><?php echo htmlspecialchars($goal['description']); ?></p><?php endif; ?>
                            <div class="mt-auto">
                                <hr>
                                <?php if ($is_unlimited): ?>
                                    <p class="small text-muted mb-1">Terkumpul (Target Unlimited)</p>
                                    <h4 class="fw-bold text-success mb-0"><?php echo formatRupiah($goal['current_amount']); ?></h4>
                                <?php else: ?>
                                    <p class="small text-muted mb-1">Terkumpul dari <?php echo formatRupiah($goal['target_amount']); ?></p>
                                    <h4 class="fw-bold text-success mb-2"><?php echo formatRupiah($goal['current_amount']); ?></h4>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-success progress-bar-striped" role="progressbar" style="width: <?php echo $percentage; ?>%;" aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                            <strong><?php echo round($percentage, 1); ?>%</strong>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="d-grid mt-3">
                                    <a href="<?php echo BASE_URL; ?>/views/goals/detail.php?id=<?php echo $goal['id']; ?>" class="btn btn-outline-primary">
                                        Lihat Detail & Transaksi <i class="bi bi-arrow-right-short"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div> </div>

<?php
require_once '../layouts/footer.php';
?>
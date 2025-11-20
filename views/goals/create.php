<?php
// 1. Panggil config & cek session
require_once $_SERVER['DOCUMENT_ROOT'] . '/tabungan-bootstrap/src/config/database.php';

// 2. Proteksi Halaman: Cek jika user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/views/auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = '';

// 3. Logika Proses Form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data dari form
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $goal_type = $_POST['goal_type']; // 'private' or 'shared'
    $partner_email = trim($_POST['partner_email']);
    
    $target_amount_raw = preg_replace('/[Rp\. ]/', '', $_POST['target_amount']);
    $target_amount = !empty($target_amount_raw) ? (float)$target_amount_raw : null;

    $partner_id = null;

    // Validasi
    if (empty($title)) {
        $errors[] = "Judul tujuan wajib diisi.";
    }

    // --- Validasi KHUSUS "Shared Goal" ---
    if ($goal_type == 'shared') {
        if (empty($partner_email)) {
            $errors[] = "Email pasangan wajib diisi untuk tabungan bersama.";
        }
        
        // Cek apakah email partner adalah email sendiri
        $stmt_check_self = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmt_check_self->execute([$user_id]);
        $my_email = $stmt_check_self->fetchColumn();

        if ($partner_email == $my_email) {
             $errors[] = "Anda tidak bisa mengundang diri Anda sendiri.";
        }

        // Cari ID user berdasarkan email partner
        if (empty($errors)) {
            $stmt_find_partner = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt_find_partner->execute([$partner_email]);
            $partner = $stmt_find_partner->fetch();
            
            if ($partner) {
                $partner_id = $partner['id']; // Partner ditemukan!
            } else {
                $errors[] = "Pengguna dengan email '{$partner_email}' tidak ditemukan. Pastikan pasangan Anda sudah mendaftar.";
            }
        }
    }
    // --- Akhir Validasi "Shared Goal" ---

    if (empty($errors)) {
        try {
            // Mulai Transaksi Database
            $pdo->beginTransaction();

            // 1. Simpan ke tabel 'saving_goals'
            $stmt = $pdo->prepare("INSERT INTO saving_goals (creator_id, title, description, target_amount, type) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $title,
                $description,
                $target_amount,
                $goal_type
            ]);

            $new_goal_id = $pdo->lastInsertId();

            // 2. Simpan ke tabel 'goal_members'
            // 2a. Daftarkan DIRI SENDIRI sebagai 'accepted'
            $stmt_member_self = $pdo->prepare("INSERT INTO goal_members (goal_id, user_id, status) VALUES (?, ?, 'accepted')");
            $stmt_member_self->execute([$new_goal_id, $user_id]);

            // 2b. Jika "shared", daftarkan PARTNER sebagai 'pending'
            if ($goal_type == 'shared' && $partner_id) {
                $stmt_member_partner = $pdo->prepare("INSERT INTO goal_members (goal_id, user_id, status) VALUES (?, ?, 'pending')");
                $stmt_member_partner->execute([$new_goal_id, $partner_id]);
            }
            
            $pdo->commit();

            // Redirect ke dashboard dengan pesan sukses
            header("Location: ". BASE_URL ."/views/dashboard/index.php?status=goal_created");
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == 23000) {
                 $errors[] = "Error: Pengguna tersebut sudah menjadi bagian dari tujuan ini.";
            } else {
                 $errors[] = "Error database: Gagal menyimpan tujuan. " . $e->getMessage();
            }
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
                <h2 class="fw-bold mb-0">Buat Tujuan Tabungan Baru</h2>
            </div>
            <div class="card-body p-4">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="create.php" method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Tujuan</label>
                        <input type="text" class="form-control" id="title" name="title" placeholder="Contoh: Beli Laptop Baru" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Contoh: Untuk kerja dan kuliah"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_amount" class="form-label">Target Nominal (Opsional)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control format-rupiah" id="target_amount" name="target_amount" placeholder="10.000.000">
                        </div>
                        <div class="form-text">Kosongkan jika 'unlimited'. Masukkan angka saja, misal 5000000.</div>
                    </div>
                    
                    <hr class="my-4">

                    <div class="mb-3">
                        <label class="form-label">Jenis Tabungan</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="goal_type" id="type_private" value="private" checked>
                            <label class="form-check-label" for="type_private">
                                <i class="bi bi-person-fill"></i> Pribadi
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="goal_type" id="type_shared" value="shared">
                            <label class="form-check-label" for="type_shared">
                                <i class="bi bi-people-fill"></i> Bersama
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="partnerEmailGroup" style="display: none;">
                        <label for="partner_email" class="form-label">Email Pasangan</label>
                        <input type="email" class="form-control" id="partner_email" name="partner_email" placeholder="Masukkan email pasangan Anda">
                        <div class="form-text">Pasangan Anda harus terdaftar dengan email ini untuk menerima undangan.</div>
                    </div>

                    <hr class="my-4">
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?php echo BASE_URL; ?>/views/dashboard/index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Simpan Tujuan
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const goalTypeRadios = document.querySelectorAll('input[name="goal_type"]');
    const partnerEmailGroup = document.getElementById('partnerEmailGroup');
    const partnerEmailInput = document.getElementById('partner_email');

    function togglePartnerEmailField() {
        const selectedType = document.querySelector('input[name="goal_type"]:checked').value;
        
        if (selectedType === 'shared') {
            partnerEmailGroup.style.display = 'block';
            partnerEmailInput.required = true; // Wajib diisi jika 'bersama'
        } else {
            partnerEmailGroup.style.display = 'none';
            partnerEmailInput.required = false; // Tidak wajib jika 'pribadi'
        }
    }
    togglePartnerEmailField();
    goalTypeRadios.forEach(radio => {
        radio.addEventListener('change', togglePartnerEmailField);
    });
});
</script>
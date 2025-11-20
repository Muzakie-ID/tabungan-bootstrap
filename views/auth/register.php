<?php
// Ambil $pdo dan BASE_URL dari config
// Path ini relatif dari 'views/auth/register.php' ke 'src/config/database.php'
require_once '../../src/config/database.php';

// Inisialisasi variabel untuk pesan
$errors = [];
$success_message = '';

// Cek jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil dan bersihkan data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password']; // Password akan di-hash

    // 2. Validasi Sederhana
    if (empty($name)) {
        $errors[] = "Nama wajib diisi.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    }

    // 3. Cek jika email sudah ada
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email ini sudah terdaftar. Silakan gunakan email lain atau login.";
            }
        } catch (PDOException $e) {
            $errors[] = "Error database: " . $e->getMessage();
        }
    }

    // 4. Jika semua validasi lolos, masukkan ke database
    if (empty($errors)) {
        // HASH PASSWORD! Ini wajib untuk keamanan.
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $password_hash]);

            // Berhasil! Redirect ke halaman login dengan pesan sukses
            // Kita pakai 'status=registered' sebagai penanda
            header("Location: login.php?status=registered");
            exit; // Pastikan skrip berhenti setelah redirect

        } catch (PDOException $e) {
            $errors[] = "Registrasi gagal. Silakan coba lagi. Error: " . $e->getMessage();
        }
    }
}

// ----- Mulai Tampilan HTML -----
// Path ini relatif dari 'views/auth/register.php' ke 'views/layouts/header.php'
require_once '../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="text-center fw-bold mb-4">Buat Akun Baru</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Minimal 8 karakter.</div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-person-plus-fill"></i> Daftar
                        </button>
                    </div>
                </form>
                
                <hr>
                
                <p class="text-center mb-0">
                    Sudah punya akun? 
                    <a href="login.php">Login di sini</a>
                </p>

            </div>
        </div>
    </div>
</div>

<?php
// ----- Mulai Tampilan HTML -----
require_once '../layouts/footer.php';
?>
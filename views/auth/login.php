<?php
// Ambil $pdo dan BASE_URL dari config
require_once '../../src/config/database.php';

// Inisialisasi variabel
$errors = [];
$success_message = ''; // Untuk pesan dari register

// Cek jika user sudah login, lempar ke dashboard
// Ini mencegah user yang sudah login mengakses halaman login lagi
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/index.php");
    exit;
}

// Cek jika ada pesan sukses dari register
if (isset($_GET['status']) && $_GET['status'] == 'registered') {
    $success_message = "Registrasi berhasil! Silakan login.";
}

// Cek jika ada pesan dari logout
if (isset($_GET['status']) && $_GET['status'] == 'logout') {
    $success_message = "Anda berhasil logout.";
}

// Cek jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Ambil data
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // 2. Validasi Sederhana
    if (empty($email) || empty($password)) {
        $errors[] = "Email dan password wajib diisi.";
    }

    // 3. Jika validasi lolos, cek ke database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // 4. Verifikasi user dan password
            // password_verify() akan membandingkan password input dengan hash di DB
            if ($user && password_verify($password, $user['password_hash'])) {
                // SUKSES! Password cocok.
                
                // 5. Buat Session
                session_regenerate_id(true); // Keamanan tambahan
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                
                // 6. Redirect ke Dashboard
                header("Location: ../dashboard/index.php");
                exit;

            } else {
                // Gagal login
                $errors[] = "Email atau password yang Anda masukkan salah.";
            }

        } catch (PDOException $e) {
            $errors[] = "Login gagal. Silakan coba lagi. Error: " . $e->getMessage();
        }
    }
}

// ----- Mulai Tampilan HTML -----
require_once '../layouts/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="text-center fw-bold mb-4">Login</h2>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </div>
                </form>
                
                <hr>
                
                <p class="text-center mb-0">
                    Belum punya akun? 
                    <a href="register.php">Daftar di sini</a>
                </p>

            </div>
        </div>
    </div>
</div>

<?php
require_once '../layouts/footer.php';
?>
<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

if (isAdminLoggedIn()) {
    header('Location: admin.php');
    exit;
}

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? 'admin.php');
$allowedNext = ['admin.php', 'whatsapp.php', 'display.php', 'index.php'];
if (!in_array($next, $allowedNext, true)) {
    $next = 'admin.php';
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
                $stmt->execute([$username]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, $admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    header('Location: ' . $next);
                    exit;
                }
                $error = 'Invalid username or password.';
            } catch (Throwable $e) {
                $error = 'Database error. Please ensure MySQL is running in XAMPP.';
            }
        }
    }
}

$pageTitle = 'Admin Login | Royal Palace';
$activePage = 'login';
$csrfToken = getCsrfToken();
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in">
    <div class="card login-card">
        <div class="login-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        </div>
        <h1>Admin Sign In</h1>
        <p class="welcome-subtitle">Sign in to manage the Royal Palace queue dashboard</p>

        <?php if (!empty($_SESSION['flash_message'])): ?>
            <div class="alert alert-success"><?= h($_SESSION['flash_message']) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="queue-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="next" value="<?= h($next) ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= h($username) ?>" placeholder="Enter admin username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-blue btn-block btn-lg">SIGN IN</button>
        </form>

        <div class="demo-creds">
            <strong>Demo Credentials (XAMPP):</strong> Username: <code>admin</code> &bull; Password: <code>royal123</code>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

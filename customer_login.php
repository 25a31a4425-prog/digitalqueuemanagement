<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isCustomerLoggedIn()) {
    header('Location: index.php');
    exit;
}

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? 'index.php');
$allowedNext = ['index.php', 'admin.php', 'display.php', 'whatsapp.php'];
if (!in_array($next, $allowedNext, true)) {
    $next = 'index.php';
}

$error = '';
$customerName = '';
$customerMobile = '+91';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $customerName = trim((string) ($_POST['customer_name'] ?? ''));
        $customerMobile = normalizePhone((string) ($_POST['customer_mobile'] ?? ''));

        if ($customerName === '' || mb_strlen($customerName) < 2) {
            $error = 'Please enter your name (at least 2 characters).';
        } elseif (!isValidPhone($customerMobile)) {
            $error = 'Please enter a valid mobile number with country code (e.g., +919876543210).';
        } else {
            session_regenerate_id(true);
            $_SESSION['customer_logged_in'] = true;
            $_SESSION['customer_name'] = $customerName;
            $_SESSION['customer_mobile'] = $customerMobile;
            $_SESSION['flash_message'] = "Welcome, {$customerName}!";
            header('Location: ' . $next);
            exit;
        }
    }
}

$pageTitle = 'Customer Login | Royal Palace';
$activePage = 'customer_login';
$csrfToken = getCsrfToken();
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in">
    <div class="page-top-heading">
        <span class="pill-badge">Welcome</span>
        <h1>ROYAL PALACE</h1>
    </div>

    <div class="card login-card">
        <div class="login-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <h1>Customer Login</h1>
        <p class="welcome-subtitle">Sign in to access your token &amp; Royal Palace dashboards</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="customer_login.php" class="queue-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="next" value="<?= h($next) ?>">

            <div class="form-group">
                <label for="customer_name">Please Enter Your Name</label>
                <input type="text" id="customer_name" name="customer_name" value="<?= h($customerName) ?>" placeholder="Enter your full name" maxlength="100" required autocomplete="name">
            </div>

            <div class="form-group">
                <label for="customer_mobile">Mobile Number (with country code)</label>
                <input type="tel" id="customer_mobile" name="customer_mobile" value="<?= h($customerMobile) ?>" placeholder="+919876543210" required autocomplete="tel">
                <small class="field-hint">Example: +919876543210</small>
            </div>

            <button type="submit" class="btn btn-green btn-block btn-lg">
                LOGIN &amp; CONTINUE
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
            </button>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

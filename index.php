<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireCustomer('index.php');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$error = '';
$dbError = '';
$nextToken = 'A012';
$services = getAvailableServices();
$customerName = (string) ($_SESSION['customer_name'] ?? '');
$customerMobile = (string) ($_SESSION['customer_mobile'] ?? '');
$selectedService = $services[0];

try {
    $pdo = getDB();
    $nextTokenNum = getNextTokenNumber($pdo);
    $nextToken = formatToken($nextTokenNum);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $error = 'Invalid session token. Please refresh and try again.';
        } else {
            $customerName = trim((string) ($_POST['customer_name'] ?? ''));
            $selectedService = trim((string) ($_POST['service_type'] ?? ''));

            if ($customerName === '') {
                $error = 'Please enter your name.';
            } elseif (mb_strlen($customerName) < 2 || mb_strlen($customerName) > 100) {
                $error = 'Name must be between 2 and 100 characters.';
            } elseif (!in_array($selectedService, $services, true)) {
                $error = 'Please select a valid service.';
            } else {
                $pdo->beginTransaction();
                $tokenNum = getNextTokenNumber($pdo);
                $tokenCode = formatToken($tokenNum);
                $timing = date('h:i A');

                $hasServing = (int) $pdo->query("SELECT COUNT(*) FROM queue_tokens WHERE status = 'Serving'")->fetchColumn() > 0;
                $status = $hasServing ? 'Waiting' : 'Serving';

                $stmt = $pdo->prepare(
                    'INSERT INTO queue_tokens (token_number, customer_name, mobile_number, service_type, timing, status) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$tokenCode, $customerName, $customerMobile, $selectedService, $timing, $status]);
                $pdo->commit();

                $_SESSION['last_token'] = $tokenCode;
                $_SESSION['last_customer_name'] = $customerName;
                $_SESSION['last_timing'] = $timing;
                $_SESSION['flash_message'] = "Token {$tokenCode} generated for {$customerName} ({$selectedService}).";

                header('Location: admin.php');
                exit;
            }
        }
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $dbError = 'Database connection unavailable. Please start MySQL in XAMPP and reload.';
}

$pageTitle = 'Customer – Get Token | Royal Palace';
$activePage = 'home';
$csrfToken = getCsrfToken();
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in">
    <div class="page-top-heading">
        <span class="pill-badge">Page 1 of 4</span>
        <h1>Customer – Get Token</h1>
    </div>

    <div class="card token-card">
        <h2 class="welcome-title">WELCOME TO ROYAL PALACE</h2>
        <p class="welcome-subtitle">Fast, contactless hospitality queue service</p>

        <?php if ($dbError !== ''): ?>
            <div class="alert alert-error"><?= h($dbError) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php" class="queue-form" id="tokenForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

            <div class="form-group">
                <label for="customer_name">Please Enter Your Name</label>
                <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    value="<?= h($customerName) ?>"
                    placeholder="Enter your full name"
                    maxlength="100"
                    required
                    autocomplete="name"
                >
                <small class="field-error" id="nameError"></small>
            </div>

            <div class="form-group">
                <label for="service_type">Select Service</label>
                <select id="service_type" name="service_type" required>
                    <?php foreach ($services as $svc): ?>
                        <option value="<?= h($svc) ?>" <?= $selectedService === $svc ? 'selected' : '' ?>>
                            <?= h($svc) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="token-preview-box">
                <p class="token-label">Your Token: <strong class="token-code-inline" id="previewToken"><?= h($nextToken) ?></strong></p>
                <div class="token-big-number" id="bigToken"><?= h($nextToken) ?></div>
                <p class="token-thanks">Thank You!</p>
                <p class="token-wait">Please wait. We will serve you shortly.</p>
            </div>

            <button type="submit" class="btn btn-green btn-block btn-lg">
                PROCEED
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
            </button>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

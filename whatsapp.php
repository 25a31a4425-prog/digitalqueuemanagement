<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireCustomer('whatsapp.php');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$waConfig = require __DIR__ . '/config/whatsapp_config.php';
$cloudEnabled = !empty($waConfig['enabled']) && !empty($waConfig['phone_number_id']) && !empty($waConfig['access_token']);

try {
    $pdo = getDB();
    $current = getCurrentServing($pdo);
    $queue = getQueueOverview($pdo);
} catch (Throwable $e) {
    $current = null;
    $queue = [];
}

$tokenNumber = $current['token_number'] ?? ($_SESSION['last_token'] ?? 'A012');
$customerName = $current['customer_name'] ?? ($_SESSION['last_customer_name'] ?? 'Likitha');
$timing = $current['timing'] ?? ($_SESSION['last_timing'] ?? '11:30 AM');
$mobile = $current['mobile_number'] ?? '+91';
$previewMessage = buildWhatsAppMessage($tokenNumber, $timing);

$pageTitle = 'Customer Notification | Royal Palace';
$activePage = 'whatsapp';
$csrfToken = getCsrfToken();
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in" data-page="whatsapp" data-csrf="<?= h($csrfToken) ?>">
    <div class="page-top-heading">
        <span class="pill-badge">Page 4 of 4</span>
        <h1>CUSTOMER NOTIFICATION</h1>
    </div>

    <div class="whatsapp-grid">
        <div class="card">
            <h2 class="card-title">Send WhatsApp Alert</h2>

            <form id="whatsappForm" class="queue-form" novalidate>
                <div class="form-group">
                    <label for="wa_customer_select">Select Token (Optional)</label>
                    <select id="wa_customer_select">
                        <?php foreach ($queue as $row): ?>
                            <option
                                value="<?= h($row['token_number']) ?>"
                                data-name="<?= h($row['customer_name']) ?>"
                                data-mobile="<?= h($row['mobile_number'] ?: '+91') ?>"
                                data-timing="<?= h($row['timing']) ?>"
                                <?= $row['token_number'] === $tokenNumber ? 'selected' : '' ?>
                            >
                                <?= h($row['token_number']) ?> – <?= h($row['customer_name']) ?> (<?= h($row['status']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="wa_name">Customer Name</label>
                    <input type="text" id="wa_name" value="<?= h($customerName) ?>" placeholder="Enter customer name" required>
                </div>

                <div class="form-group">
                    <label for="wa_mobile">Mobile Number (with country code)</label>
                    <input type="tel" id="wa_mobile" value="<?= h($mobile) ?>" placeholder="+919876543210" required>
                    <small class="field-hint">Example: +919876543210</small>
                    <small class="field-error" id="mobileError"></small>
                </div>

                <div class="form-group">
                    <label>Customer Token Number</label>
                    <div class="token-display-pill" id="wa_token"><?= h($tokenNumber) ?></div>
                    <input type="hidden" id="wa_timing" value="<?= h($timing) ?>">
                </div>

                <button type="submit" class="btn btn-green btn-block btn-lg" id="sendWaBtn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                    SEND WHATSAPP MESSAGE
                </button>

                <?php if ($cloudEnabled): ?>
                    <button type="button" class="btn btn-blue btn-block" id="sendCloudApiBtn">
                        SEND VIA CLOUD API
                    </button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card preview-card">
            <div class="wa-header">
                <span class="wa-avatar">RP</span>
                <div>
                    <strong>Royal Palace Concierge</strong>
                    <small>WhatsApp Message Preview</small>
                </div>
            </div>
            <div class="wa-chat-bg">
                <div class="wa-bubble">
                    <pre id="waPreviewText"><?= h($previewMessage) ?></pre>
                    <span class="wa-meta"><?= h($timing) ?> &#10003;&#10003;</span>
                </div>
            </div>
            <p class="integration-note">
                Uses <strong>WhatsApp Click-to-Chat</strong> by default. Optional <strong>WhatsApp Business Cloud API</strong> backend is available in <code>api/send_whatsapp.php</code>
                (status: <strong><?= $cloudEnabled ? 'Configured' : 'Standby' ?></strong>).
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

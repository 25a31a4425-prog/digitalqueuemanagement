<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireAdmin('admin.php');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
$error = '';

try {
    $pdo = getDB();
    $current = getCurrentServing($pdo);
    $stats = getQueueStats($pdo);
    $queue = getQueueOverview($pdo);
} catch (Throwable $e) {
    $current = null;
    $stats = ['waiting' => 0, 'served' => 0, 'serving' => 0, 'total' => 0];
    $queue = [];
    $error = 'Database error. Please ensure MySQL is running in XAMPP.';
}

$pageTitle = 'Admin Dashboard | Royal Palace';
$activePage = 'admin';
$csrfToken = getCsrfToken();
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in" data-page="admin" data-csrf="<?= h($csrfToken) ?>">
    <div class="page-top-heading">
        <span class="pill-badge">Page 2 of 4</span>
        <h1>ADMIN DASHBOARD</h1>
    </div>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-success"><?= h($flash) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <div class="stat-card stat-blue">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <h3>Customer Service</h3>
            <p class="stat-value" id="adminCurrentToken"><?= h($current['token_number'] ?? '—') ?></p>
            <p class="stat-sub">Current Token: <strong id="adminCurrentTokenLabel"><?= h($current['token_number'] ?? 'None') ?></strong></p>
            <p class="stat-sub">Customer Name: <strong id="adminCurrentName"><?= h($current['customer_name'] ?? 'No Customer') ?></strong></p>
        </div>

        <div class="stat-card stat-sky">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
            <h3>Waiting Customers</h3>
            <p class="stat-value"><span id="waitingCount"><?= (int) $stats['waiting'] ?></span></p>
            <p class="stat-sub">Customers</p>
        </div>

        <div class="stat-card stat-teal">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <h3>Total Served</h3>
            <p class="stat-value"><span id="servedCount"><?= (int) $stats['served'] ?></span></p>
            <p class="stat-sub">Customers</p>
        </div>

        <div class="stat-card stat-green">
            <div class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
            </div>
            <h3>Call to Next</h3>
            <p class="stat-sub">Advance queue to the next waiting customer</p>
            <button type="button" class="btn btn-blue btn-call-next" id="callNextBtn">
                Call Next Customer
            </button>
        </div>
    </div>

    <div class="card table-card">
        <div class="section-bar">
            <h2>QUEUE OVERVIEW</h2>
            <span class="live-dot"><i></i> Live Sync</span>
        </div>

        <div class="table-responsive">
            <table class="queue-table">
                <thead>
                    <tr>
                        <th>Token Number</th>
                        <th>Customer Name</th>
                        <th>Timing</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="queueTableBody">
                    <?php if (empty($queue)): ?>
                        <tr>
                            <td colspan="4" class="empty-cell">No customers in queue yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($queue as $row): ?>
                            <?php $badgeClass = strtolower($row['status']); ?>
                            <tr>
                                <td class="token-cell"><?= h($row['token_number']) ?></td>
                                <td><?= h($row['customer_name']) ?></td>
                                <td><?= h($row['timing']) ?></td>
                                <td><span class="status-badge status-<?= h($badgeClass) ?>"><?= h($row['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-actions">
        <a href="display.php" class="btn btn-green btn-lg">
            PROCEED
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
        </a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

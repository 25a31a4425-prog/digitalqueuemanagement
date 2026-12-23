<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireCustomer('display.php');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

try {
    $pdo = getDB();
    $current = getCurrentServing($pdo);
    $upNext = getUpNextList($pdo, 4);
} catch (Throwable $e) {
    $current = null;
    $upNext = [];
}

$pageTitle = 'Token Display Board | Royal Palace';
$activePage = 'display';
require __DIR__ . '/includes/header.php';
?>

<section class="page-section fade-in" data-page="display">
    <div class="page-top-heading">
        <span class="pill-badge">Page 3 of 4</span>
        <h1>ROYAL PALACE</h1>
    </div>

    <div class="display-board">
        <div class="now-serving-panel">
            <span class="now-serving-label">NOW SERVING</span>
            <div class="now-token" id="displayToken"><?= h($current['token_number'] ?? '—') ?></div>
            <div class="now-customer" id="displayName"><?= h(strtoupper($current['customer_name'] ?? 'PLEASE WAIT')) ?></div>
            <div class="now-meta" id="displayService">
                <?= !empty($current['service_type']) ? h($current['service_type']) . ' &bull; ' . h($current['timing']) : 'Queue ready' ?>
            </div>
        </div>

        <aside class="up-next-panel">
            <h2>UP NEXT</h2>
            <ol class="up-next-list" id="upNextList">
                <?php if (empty($upNext)): ?>
                    <li class="up-next-empty">No upcoming customers</li>
                <?php else: ?>
                    <?php foreach ($upNext as $idx => $item): ?>
                        <li class="up-next-item <?= $idx === 0 ? 'is-current' : '' ?>">
                            <span class="up-rank"><?= $idx + 1 ?>.</span>
                            <span class="up-info"><strong><?= h($item['token_number']) ?></strong> – <?= h($item['customer_name']) ?></span>
                            <span class="status-badge status-<?= h(strtolower($item['status'])) ?>"><?= h($item['status']) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ol>
        </aside>
    </div>

    <div class="page-actions">
        <a href="whatsapp.php" class="btn btn-green btn-lg">
            NEXT
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
        </a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

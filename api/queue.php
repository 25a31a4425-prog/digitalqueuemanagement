<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

try {
    $pdo = getDB();
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'state');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'call_next') {
        if (!isAdminLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Admin login required.']);
            exit;
        }
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
        $csrf = $input['csrf_token'] ?? $_POST['csrf_token'] ?? null;
        if (!verifyCsrfToken(is_string($csrf) ? $csrf : null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
            exit;
        }

        $pdo->beginTransaction();

        // Mark currently serving token(s) as Completed
        $pdo->exec("UPDATE queue_tokens SET status = 'Completed', served_at = NOW() WHERE status = 'Serving'");

        // Promote next waiting customer to Serving
        $nextStmt = $pdo->query("SELECT * FROM queue_tokens WHERE status = 'Waiting' ORDER BY id ASC LIMIT 1");
        $nextRow = $nextStmt->fetch();
        if ($nextRow) {
            $upd = $pdo->prepare("UPDATE queue_tokens SET status = 'Serving' WHERE id = ?");
            $upd->execute([$nextRow['id']]);
        }

        $pdo->commit();

        echo json_encode([
            'ok' => true,
            'message' => $nextRow
                ? "Now serving {$nextRow['token_number']} – {$nextRow['customer_name']}."
                : 'No waiting customers left in queue.',
            'current' => getCurrentServing($pdo),
            'stats' => getQueueStats($pdo),
            'queue' => getQueueOverview($pdo),
            'up_next' => getUpNextList($pdo, 4),
        ]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'next_token' => formatToken(getNextTokenNumber($pdo)),
        'current' => getCurrentServing($pdo),
        'stats' => getQueueStats($pdo),
        'queue' => getQueueOverview($pdo),
        'up_next' => getUpNextList($pdo, 4),
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error occurred.']);
}

<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatToken(int $num): string
{
    return 'A' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
}

function getAvailableServices(): array
{
    return [
        'Restaurant',
        'Room Service',
        'Banquet Hall',
        'Reception Check-In',
        'Spa & Wellness',
        'Valet & Concierge',
    ];
}

function getNextTokenNumber(PDO $pdo): int
{
    $stmt = $pdo->query("SELECT token_number FROM queue_tokens ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $maxFromTable = 0;
    if (is_string($last) && preg_match('/^A(\d+)$/i', $last, $m)) {
        $maxFromTable = (int) $m[1];
    }

    $maxAll = $pdo->query("SELECT MAX(CAST(SUBSTRING(token_number, 2) AS UNSIGNED)) FROM queue_tokens")->fetchColumn();
    $next = max($maxFromTable, (int) $maxAll) + 1;
    return max(1, $next);
}

function getCurrentServing(PDO $pdo): ?array
{
    $stmt = $pdo->query("SELECT * FROM queue_tokens WHERE status = 'Serving' ORDER BY id ASC LIMIT 1");
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }
    $fallback = $pdo->query("SELECT * FROM queue_tokens ORDER BY id DESC LIMIT 1")->fetch();
    return $fallback ?: null;
}

function getQueueStats(PDO $pdo): array
{
    $waiting = (int) $pdo->query("SELECT COUNT(*) FROM queue_tokens WHERE status = 'Waiting'")->fetchColumn();
    $served = (int) $pdo->query("SELECT COUNT(*) FROM queue_tokens WHERE status = 'Completed'")->fetchColumn();
    $serving = (int) $pdo->query("SELECT COUNT(*) FROM queue_tokens WHERE status = 'Serving'")->fetchColumn();
    return [
        'waiting' => $waiting,
        'served' => $served,
        'serving' => $serving,
        'total' => $waiting + $served + $serving,
    ];
}

function getQueueOverview(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT * FROM queue_tokens
        ORDER BY
            CASE status
                WHEN 'Serving' THEN 1
                WHEN 'Waiting' THEN 2
                WHEN 'Completed' THEN 3
                ELSE 4
            END,
            id ASC
    ");
    return $stmt->fetchAll();
}

function getUpNextList(PDO $pdo, int $limit = 4): array
{
    $stmt = $pdo->prepare("
        SELECT * FROM queue_tokens
        WHERE status IN ('Serving', 'Waiting')
        ORDER BY
            CASE status WHEN 'Serving' THEN 1 ELSE 2 END,
            id ASC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function normalizePhone(string $raw): string
{
    $cleaned = preg_replace('/[^\d+]/', '', trim($raw));
    if ($cleaned === '') {
        return '';
    }
    if ($cleaned[0] !== '+') {
        if (strlen($cleaned) === 10) {
            $cleaned = '+91' . $cleaned;
        } else {
            $cleaned = '+' . $cleaned;
        }
    }
    return $cleaned;
}

function isValidPhone(string $phone): bool
{
    $digits = preg_replace('/\D/', '', $phone);
    return strlen($digits) >= 10 && strlen($digits) <= 15;
}

function buildWhatsAppMessage(string $tokenNumber, string $timing): string
{
    return "Dear Customer,\n\n"
        . "Your token number is {$tokenNumber}.\n\n"
        . "Please wait. We will notify you when your turn arrives.\n\n"
        . "Thank you for choosing Royal Palace!\n\n"
        . "Time: {$timing}";
}

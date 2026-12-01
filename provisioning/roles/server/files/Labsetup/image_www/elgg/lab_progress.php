<?php
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST required']);
    exit;
}

try {
    $pdo = lab_db();
    if (lab_session_username($pdo) !== 'alice') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Alice session required']);
        exit;
    }

    $alice = lab_user_guid($pdo, 'alice');
    if (!$alice) { throw new RuntimeException('Alice account not found'); }
    $stage = lab_progress_stage($pdo, $alice);
    $flags = lab_flags();
    $submitted = isset($_POST['previous_flag']) ? trim((string)$_POST['previous_flag']) : '';

    // This endpoint advances only Task 1 -> Task 2 and Task 3 -> Task 4.
    // Task 2 -> Task 3 is deliberately handled by lab_listener.php.
    if ($stage === 1 && hash_equals((string)$flags['task1'], $submitted)) {
        lab_set_progress_stage($pdo, $alice, 2);
        lab_issue_cookie(2, $flags['task2']);
        echo json_encode(['ok' => true, 'stage' => 2, 'unlocked_task' => 2]);
        exit;
    }

    if ($stage === 3 && hash_equals((string)$flags['task3'], $submitted)) {
        lab_set_progress_stage($pdo, $alice, 4);
        echo json_encode(['ok' => true, 'stage' => 4, 'unlocked_task' => 4]);
        exit;
    }

    http_response_code(409);
    echo json_encode([
        'ok' => false,
        'stage' => $stage,
        'error' => 'Incorrect flag or task must be completed through its verification endpoint'
    ]);
} catch (Throwable $e) {
    error_log('XSS lab_progress error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Progression service unavailable']);
}

<?php
/* Controlled same-origin receiver used to verify Task 3's browser request. */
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
    $stage = lab_progress_stage($pdo, $alice);
    $flags = lab_flags();
    $proof = isset($_POST['proof']) ? trim((string)$_POST['proof']) : '';

    if ($stage !== 2 || !hash_equals((string)$flags['task2'], $proof)) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'stage' => $stage, 'error' => 'Task 2 proof invalid or out of sequence']);
        exit;
    }

    lab_set_progress_stage($pdo, $alice, 3);
    lab_issue_cookie(3, $flags['task3']);
    echo json_encode(['ok' => true, 'stage' => 3, 'message' => 'Task 3 unlocked']);
} catch (Throwable $e) {
    error_log('XSS lab_listener error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Task 3 verification unavailable']);
}

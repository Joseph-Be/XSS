<?php
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$out = ['user' => null, 'stage' => 0, 'flags' => []];
try {
    $flags = lab_flags();
    $pdo = lab_db();
    $user = lab_session_username($pdo);
    $out['user'] = $user;

    if ($user === 'alice') {
        $alice = lab_user_guid($pdo, 'alice');
        $samy = lab_user_guid($pdo, 'samy');
        if (!$alice || !$samy) {
            throw new RuntimeException('Lab users not found');
        }

        $stage = lab_progress_stage($pdo, $alice);

        // Task 1: only the Task 1 cookie is issued after the stored marker is present.
        if ($stage === 0 && lab_profile_contains($pdo, $samy, ['LAB1_XSS_EXECUTED'])) {
            lab_set_progress_stage($pdo, $alice, 1);
            $stage = 1;
        }
        if ($stage === 0) {
            lab_clear_cookie(1); lab_clear_cookie(2); lab_clear_cookie(3);
        } elseif ($stage === 1) {
            lab_issue_cookie(1, $flags['task1']);
            lab_clear_cookie(2); lab_clear_cookie(3);
        } elseif ($stage === 2) {
            lab_clear_cookie(1);
            lab_issue_cookie(2, $flags['task2']);
            lab_clear_cookie(3);
        } elseif ($stage === 3) {
            lab_clear_cookie(1); lab_clear_cookie(2);
            lab_issue_cookie(3, $flags['task3']);
        } else {
            lab_clear_cookie(1); lab_clear_cookie(2); lab_clear_cookie(3);
        }

        // Tasks 4-6: persisted Elgg state is checked in order.
        if ($stage === 4 && lab_is_friend($pdo, $alice, $samy)) {
            lab_set_progress_stage($pdo, $alice, 5);
            $stage = 5;
        }
        if ($stage === 5 && lab_profile_contains($pdo, $alice, ['LAB5_PROFILE_UPDATED'])) {
            lab_set_progress_stage($pdo, $alice, 6);
            $stage = 6;
        }
        if ($stage === 6 && lab_profile_contains($pdo, $alice, ['<script', 'LAB6_XSS_WORM'])) {
            lab_set_progress_stage($pdo, $alice, 7);
            $stage = 7;
        }

        // Only flags for already verified tasks 4-6 are returned.
        if ($stage >= 5) { $out['flags']['task4'] = $flags['task4']; }
        if ($stage >= 6) { $out['flags']['task5'] = $flags['task5']; }
        if ($stage >= 7) { $out['flags']['task6'] = $flags['task6']; }
        $out['stage'] = $stage;
    }
} catch (Throwable $e) {
    error_log('XSS lab_check error: ' . $e->getMessage());
    $out['error'] = 'lab check unavailable';
}

echo json_encode($out);

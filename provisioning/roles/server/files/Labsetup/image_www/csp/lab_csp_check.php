<?php
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$out = ['ok' => false];
try {
    $pdo = lab_db();
    $alice = lab_user_guid($pdo, 'alice');
    $stage = $alice ? lab_progress_stage($pdo, $alice) : 0;
    $host = 'www.example32c.com';
    if ($stage >= 7 && lab_csp_passes(lab_csp_fetch_policies($host), $host)) {
        $flags = lab_flags(); $out = ['ok' => true, 'flag' => $flags['task7']];
    } else {
        $out['message'] = 'Complete Tasks 1-6 before Task 7.';
    }
} catch (Throwable $e) {
    error_log('XSS CSP check error: ' . $e->getMessage());
    $out['error'] = 'lab check unavailable';
}
echo json_encode($out);

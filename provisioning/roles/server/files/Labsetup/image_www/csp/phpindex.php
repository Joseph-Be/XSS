<?php
/*
 * Intentionally weak CSP for the controlled Task 7 challenge.
 * The policy trusts scripts from example70.com. Students do NOT edit this
 * file; they investigate the policy and demonstrate the trusted-origin
 * behavior from the attacker VM.
 */
$cspheader = "Content-Security-Policy: " .
             "default-src 'self'; " .
             "script-src 'self' 'nonce-111-111-111' *.example70.com";
header($cspheader);
?>
<?php include 'index.html'; ?>

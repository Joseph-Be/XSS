# Strict task progression deployment

This patch changes the flag release flow to Task 1 → Task 2 → Task 3 → Task 4 → Task 5 → Task 6 → Task 7.

## What changed

- Removed unconditional issuance of Task 1–3 cookies.
- Added `/lab_progress.php`, which accepts POST only, requires Alice's Elgg session, and checks the previous task flag using `hash_equals`.
- Task 1 is issued only after Samy's stored profile contains `LAB1_XSS_EXECUTED`.
- Task 2 and Task 3 cookies are issued one at a time after submission of the preceding flag.
- Tasks 4–6 remain database-verified and are gated by the progression stage.
- Task 7's CSP verifier checks that the Alice progression stage has reached 7.
- Added `xss_lab_progress` table; it is created automatically on first use.

## Deploy on the web-server

1. Back up the current lab directory and database.
2. Replace the repository files with this archive's contents, preserving your generated per-sandbox `flags.php` values. The `flags.php` template is retained; do not replace the rendered runtime file with the placeholder.
3. Rebuild and restart the web image from `/opt/xss-lab/Labsetup`:

```bash
sudo docker-compose build --no-cache elgg
sudo docker-compose up -d --force-recreate elgg
```

4. Confirm deployment:

```bash
sudo docker exec elgg php -l /var/www/elgg/lab_check.php
sudo docker exec elgg php -l /var/www/elgg/lab_progress.php
sudo docker exec elgg php -l /var/www/lab_private/lib.php
```

5. Confirm `/lab_progress.php` rejects GET with HTTP 405.

## Important notes

- The progression state is per Alice account in each sandbox. Reset it for a fresh run by deleting that sandbox's row from `xss_lab_progress` (or recreating the sandbox database).
- Task 1 requires the exact marker `LAB1_XSS_EXECUTED` to be present in Samy's stored profile. Update the Task 1 student payload to include this marker in the script body.
- Task 2 and Task 3 are released by submitting the previous flag from Alice's authenticated browser session as a POST form field named `previous_flag`.
- This enforces sequential flag release, not proof that a student genuinely inspected a cookie or listener output. The student could automate the progression call from the lab browser. Task 3's listener observation remains an instructor-assessed learning outcome.
- The CSP checker uses the sandbox's Alice progression row and can therefore gate Task 7 even though the CSP experiment uses a separate virtual host.

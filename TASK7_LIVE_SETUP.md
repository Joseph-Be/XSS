# Task 7 — Live setup in an existing CyberRangeCZ sandbox

This update changes only the CSP challenge files and the Task 7 policy verifier. It does not require resetting Elgg, MySQL, student accounts, flags, or progression data.

## Intended student experience

Students use Firefox on the **attacker VM** and visit `http://www.example32c.com`. They do not need SSH or filesystem access to the web-server.

The intentionally weak policy on that virtual host is:

```text
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-111-111-111' *.example70.com
```

Expected page observations:

- Area 1 (nonce 111): allowed
- Area 2 (nonce 222): blocked
- Area 3 (no nonce): blocked
- Area 4 (same origin): allowed
- Area 5 (example60.com): blocked
- Area 6 (trusted example70.com): allowed

The trusted-origin script is deliberately harmless: it changes visible text only. The exercise teaches the security implication of trusting an external script origin; it does not access cookies, credentials, or external systems.

## Apply the update to the running scenario without resetting it

Run these commands on the **web-server VM**. They assume your deployment directory is `/opt/xss-lab/Labsetup` and the running web container is named `elgg`.

1. Extract the updated repository ZIP on the web-server (or transfer the updated files there). The repository root contains `TASK7_LIVE_SETUP.md` and `provisioning/`.
2. Back up the currently deployed CSP files and verifier:

```bash
sudo mkdir -p /opt/xss-lab/task7-backup
sudo docker cp elgg:/var/www/csp/. /opt/xss-lab/task7-backup/
sudo docker cp elgg:/var/www/lab_private/lib.php /opt/xss-lab/task7-backup/lib.php
```

3. Copy the updated challenge files from the extracted repository into the running container. Adjust `REPO` if you extracted the ZIP elsewhere:

```bash
REPO=/path/to/XSS-elgg-TP-main
SRC="$REPO/provisioning/roles/server/files/Labsetup/image_www"

sudo docker cp "$SRC/csp/phpindex.php" elgg:/var/www/csp/phpindex.php
sudo docker cp "$SRC/csp/index.html" elgg:/var/www/csp/index.html
sudo docker cp "$SRC/csp/script_area4.js" elgg:/var/www/csp/script_area4.js
sudo docker cp "$SRC/csp/script_area5.js" elgg:/var/www/csp/script_area5.js
sudo docker cp "$SRC/csp/script_area6.js" elgg:/var/www/csp/script_area6.js
sudo docker cp "$SRC/csp/lab_csp.js" elgg:/var/www/csp/lab_csp.js
sudo docker cp "$SRC/csp/lab_csp_check.php" elgg:/var/www/csp/lab_csp_check.php
sudo docker cp "$SRC/lab_private/lib.php" elgg:/var/www/lab_private/lib.php
```

4. Check PHP syntax inside the running container:

```bash
sudo docker exec elgg php -l /var/www/csp/phpindex.php
sudo docker exec elgg php -l /var/www/csp/lab_csp_check.php
sudo docker exec elgg php -l /var/www/lab_private/lib.php
```

5. Test the CSP response header from the web-server:

```bash
curl -sSI -H 'Host: www.example32c.com' http://127.0.0.1/ | grep -i content-security-policy
```

It should show `nonce-111-111-111` and `*.example70.com`, but not `nonce-222-222-222` or `example60.com`.

6. Test the page and flag endpoint:

```bash
curl -sS -H 'Host: www.example32c.com' http://127.0.0.1/
curl -sS -H 'Host: www.example32c.com' http://127.0.0.1/lab_csp_check.php
```

The second request may report that Tasks 1–6 are incomplete when tested without Alice's progression state. That is expected. In the student's browser, after Tasks 1–6 are complete, the endpoint should return the Task 7 flag only when the configured CSP matches the challenge policy.

7. On the attacker VM, open `http://www.example32c.com`, hard-refresh (Ctrl+Shift+R), and inspect the six results plus the response header in Firefox Developer Tools → Network.

## Important notes

- Do **not** run `docker-compose down -v`, delete `mysql_data`, reset the database, or reset the student's progression. Those actions are unnecessary and can destroy the current scenario state.
- These `docker cp` changes apply to the current running container. They are ideal for finishing a live recording. They will be lost if the container is later recreated. The updated source files in the repository are the persistent version; use them for the next image build/provisioning run.
- This challenge checks that the server is configured with the intended lab policy and that the student has reached Task 7. A browser screenshot is still needed to assess that the student actually inspected the policy and observed the behavior. Browser-side evidence alone cannot prove that a human performed the exercise, because students control their own browser.
- The challenge is intentionally limited to a harmless status marker. It does not provide a general-purpose script loader or a real-world CSP exploitation payload.

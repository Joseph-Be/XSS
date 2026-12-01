# Instructor notes

## Intended student flow

1. Access the SEED attacker machine.
2. Browse to the Elgg application.
3. Log in as Samy and identify a stored-XSS input.
4. Use Alice as the victim for browser-side execution.
5. Read browser-readable cookies.
6. Demonstrate an HTTP request carrying cookie data.
7. Observe and reproduce Elgg's friend-add request.
8. Observe and reproduce the profile-update POST.
9. Turn the attack into a DOM-based self-propagating worm.
10. Complete the CSP experiment by editing the server configuration.

## Why APG is used

The important anti-cheating property is not that the task itself is
different for every student. The workflow stays identical, while the
submitted secret values differ per sandbox. A copied answer from another
student therefore fails.

With seven generated values per sandbox and 30 sandboxes, the training
has 210 sandbox-specific answer slots.

## Hints

The hint penalties are deliberately small compared with the 20-point
total, but enough to distinguish independent solutions from heavily guided
solutions:

- Task 1: -0.5, -1
- Task 2: -0.5, -1
- Task 3: -1, -1.5
- Task 4: -0.5, -1
- Task 5: -0.5, -1
- Task 6: -1, -1.5
- Task 7: -0.5, -1

## Verification

Before using this with students, allocate one test sandbox and verify:

- `attacker` opens through GUI.
- `www.seed-server.com` resolves from attacker.
- Elgg login works.
- Alice's browser receives the lab cookies.
- The supplied Elgg XSS modifications are active.
- The CSP experiment pages load.
- APG variables are rendered into the provisioning files.
- The training's generated answer names exactly match the variables in
  `variables.yml`.

The exact Elgg action URLs/parameters can vary with the Elgg build. The
student task intentionally asks them to discover those values with the
Network panel, which is also the method prescribed by the supplied TP.


## Server-side sequential flag release (updated)

The web application keeps all generated flag values in `/var/www/lab_private/flags.php`.
The browser helper (`/lab_flags.js`) contains no flag values. Task 1-3 cookies are
issued one at a time by `lab_check.php`, based on the per-Alice progression stage:

- Stage 0: Task 1 not yet verified; the `LAB1_XSS_EXECUTED` marker in Samy's stored
  profile advances the user to stage 1 and only `xss_task1` is issued.
- Stage 1: submitting the correct Task 1 value to `/lab_progress.php` advances to
  stage 2 and issues only `xss_task2`.
- Stage 2: a same-origin authenticated POST to `/lab_listener.php` containing the
  correct Task 2 value advances to stage 3 and issues only `xss_task3`.
- Stage 3: submitting the correct Task 3 value to `/lab_progress.php` advances to
  stage 4. Task 4's Elgg friendship check then gates its flag.
- Stages 5, 6 and 7 gate Tasks 5, 6 and 7 using the existing Elgg/CSP checks.

`/lab_listener.php` is the controlled listener for Task 3. It verifies Alice's
Elgg session, current stage, and Task 2 proof before releasing Task 3. The CSP
verification endpoint checks the sandbox's Alice progression and actual policy
headers; it does not require the Elgg session cookie because the CSP experiment
uses a different hostname.

### Deployment after updating the repository

Copy the updated repository to the web-server, then rebuild the web image:

```bash
cd /opt/xss-lab/Labsetup
sudo docker-compose build --no-cache elgg
sudo docker-compose up -d --force-recreate elgg
```

Confirm the new endpoint is deployed:

```bash
sudo docker exec elgg php -l /var/www/elgg/lab_listener.php
curl -i -H 'Host: www.seed-server.com' http://127.0.0.1/lab_listener.php
```

The GET request should return HTTP 405 because the listener accepts POST only.

### Security/assessment limitation

A browser-based lab cannot prove that a human read a cookie or personally inspected
Developer Tools. A student controlling their own browser can replay a valid value
or manually invoke a same-origin endpoint. This design prevents future flags from
being preloaded or obtained simply by inspecting the static JavaScript/helper
response; it enforces server-side order and task-specific evidence. The instructor
should still assess the demonstrated XSS action and captured request where relevant.

## Task 7 — CSP trusted-origin challenge

Task 7 is now preconfigured by the instructor and performed entirely from Firefox on the attacker VM. Students must not edit the web-server's `phpindex.php` or Apache configuration. The intended weak policy trusts `*.example70.com`; the trusted-origin script only changes visible status text. The verifier checks the active policy and the existing progression state. See `TASK7_LIVE_SETUP.md` for applying the update to an already-running scenario without resetting MySQL or progression.

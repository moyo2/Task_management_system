# TaskVibe Leave Desk

A working portfolio version of TaskVibe's existing leave request and review workflow. It lives alongside the legacy app and does not import its data or change its URLs.

## Run on your computer

Use PHP 8.2+ with PDO SQLite enabled. From this directory:

    php -S 127.0.0.1:8080 -t public

Open http://127.0.0.1:8080. Start as Mika and make a sample request. Switch to Tari to check that a second employee can’t see it. Switch to Nora to approve it, then return to Mika to see the result.

Run the workflow tests:

    php tests/workflow.php

## What it demonstrates

- Server-validated inclusive date ranges and clear validation feedback.
- Employee and reviewer capabilities enforced by the workflow service.
- A conditional database update and transaction for the decision and history. Exact repeats do not add an event; conflicting second decisions are rejected.
- Prepared statements, escaped output, per-session CSRF protection, and per-session data outside the web root.
- Responsive dashboard, keyboard focus, and visible role and status labels.

## Demo boundaries

This local demo has fictional roles, not real authentication. Each browser session can switch among the roles in its own workspace. Do not enter real data or expose the legacy app as the demo. Local databases are untracked; clean old files in var/ only while the server is stopped. The legacy PHP screens, original database migration, payroll and task management are outside this milestone. For internet hosting, put an access gate and resource limits in front of the app, expire old workspaces, and expose only the public directory.

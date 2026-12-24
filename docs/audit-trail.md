# Audit trail and login emails

This page is for administrators and maintainers who need to find out who logged in and who changed what. It covers the login email and the 2 reports.

## Login email

Every login sends an email to the site address, in every environment. The email holds the username, the IP address and a link to the account. `LoginEmailHook` in `do_base` sends it.

To change the recipient, edit **Email address** at **Configuration > System > Basic site settings**, then export the configuration.

## Reports

Only the Administrator role can open these reports, because both hold IP addresses:

| Report | Module | Records | Keeps |
|---|---|---|---|
| **Reports > Login history** | `login_history` | Time, IP address, browser and one-time link use of each login | The last 50 logins of each user |
| **Reports > Admin Audit Trail** | `admin_audit_trail` | Who changed what | The last 100,000 records |

The audit trail records these areas:

- Users: logins, logouts, failed logins, password reset requests, account changes and role changes
- Content: nodes, media, files, content blocks, menus, taxonomy, redirects and moderation changes
- Configuration: every change made in the browser

Command-line changes, such as deployments, stay out of the audit trail.

Each audit record also goes to the Drupal log under the `audit_trail` type. `lagoon_logs` forwards that log to Lagoon. Site Administrators can read these copies at **Reports > Recent log messages**.

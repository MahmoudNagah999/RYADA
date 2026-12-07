# Security Policy

## Supported versions

RYADA is pre-release until v1.0.0. After the release, only the latest minor version of the current major line receives security fixes.

| Version        | Supported |
| -------------- | --------- |
| `main`         | Yes       |
| 1.0.x (future) | Yes       |
| < 1.0          | No        |

## Reporting a vulnerability

**Please do not open a public issue for security problems.**

Use GitHub's private reporting instead:

1. Go to the repository's **Security** tab.
2. Click **Report a vulnerability**.
3. Describe the problem, the affected endpoint or file, and the steps to reproduce it.

What helps most in a report:

- The request (method, URL, headers without real tokens, body) and the response.
- Which role or guard was used (club user token, super-admin session, anonymous).
- Whether data of another club was read or changed.

## What to expect

| Step                                   | Target       |
| -------------------------------------- | ------------ |
| Acknowledgement of your report         | 3 days       |
| First assessment (accepted / declined) | 7 days       |
| Fix or mitigation plan for valid issues | 30 days      |

You will be kept updated in the private advisory. After a fix is released, the advisory is published and you are credited, unless you prefer to stay anonymous.

## Scope

In scope:

- **Tenant isolation:** any way for a user of one club to read or change data of another club.
- **Authentication and authorization:** token abilities, roles and permissions, policies, the separate `admin` guard.
- **Admin panel (`/admin`) and Horizon (`/horizon`):** access by anyone who is not a signed-in super-admin.
- **Subscription enforcement:** bypassing suspension, expiry, or plan limits.
- **Injection, file upload, and rate-limit bypass** on the API.

Out of scope:

- Findings that need a compromised server, a leaked `.env`, or physical access.
- Denial of service through high-volume traffic.
- Missing security headers or best-practice advice without a demonstrated impact.
- Vulnerabilities in third-party packages with no exploitable path in RYADA (report those upstream; Dependabot tracks them here).

## Safe harbor

Good-faith research that follows this policy is welcome. Please use your own test club and accounts, do not access data that is not yours, and do not run automated scans against any shared deployment.

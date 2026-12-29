> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# Coding Rules & Conventions
## Introduction
This document outlines the coding rules and conventions for the School project. These rules are designed to ensure consistency, readability, and maintainability of the codebase.

## Naming Conventions
* File names: lowercase with underscores to separate words (e.g., `user_controller.php`)
* Variable names: camelCase (e.g., `userName`)
* Components: PascalCase (e.g., `UserController`)
* Database tables and columns: lowercase with underscores to separate words (e.g., `users`, `user_name`)

## Code Style Rules
* Indentation: 4 spaces
* Line length: 120 characters
* Coding style: PSR-12 (PHP Standard Recommendation)
* Comments: use PHPDoc style for documentation, and // for inline comments

## File Organization Rules
* Controllers: `app/Http/Controllers`
* Models: `app/Models`
* Views: `resources/views`
* Routes: `routes`
* Config: `config`
* Database migrations: `database/migrations`

## Git Commit Conventions
* Commit messages: use imperative mood (e.g., "Fix bug" instead of "Fixed bug")
* Commit messages: include a brief description of the changes made
* Branch names: use descriptive names (e.g., `feature/user-management`)

## Testing Expectations
* Unit tests: write tests for all controllers, models, and services
* Integration tests: write tests for API endpoints and user interactions
* Test coverage: aim for at least 80% coverage

## Things to Never Do
* Never hardcode sensitive data (e.g., API keys, database credentials)
* Never commit secrets to the repository
* Never use deprecated functions or libraries
* Never ignore errors or warnings

## MANDATORY Security Checklist
1. **Hide API keys**: all secrets are stored in environment variables only, never in source code, client bundles, or logs. Separate public vs secret keys.
2. **Purge Git secrets**: no secrets are ever committed; `.gitignore` and `.env.example` patterns are used to prevent secrets from being committed. Rotate any exposed credential immediately, and scrub history if leaked.
3. **Use public DB key**: client apps use only the public/anon key; service_role/admin keys stay server-side only.
4. **Enable row-level security**: RLS is enabled on every table with explicit policies; deny-by-default.
5. **Encrypt sensitive data**: encryption is used at rest for PII/secrets; TLS is used in transit; never store sensitive data in plaintext.
6. **Enforce server-side auth**: authentication and authorization are verified on every server endpoint; never trust client claims.
7. **Lock record access**: users can only read/write their own records (ownership checks on every query).
8. **Block field tampering**: whitelist updatable fields per endpoint; reject mass-assignment of protected fields (role, ownerId, etc.).
9. **Secure session cookies**: httpOnly, Secure, SameSite=Lax/Strict; short expiry; rotate on privilege change.
10. **Hash passwords**: bcrypt/argon2 with proper work factor; never plaintext, never reversible encryption.
11. **Rate limit login**: throttle auth endpoints (e.g., 5 attempts per 15 min per IP); exponential backoff; alert on spikes.
12. **Add bot protection**: CAPTCHA/Turnstile on login, register, and public forms.
13. **Parameterize queries**: ORM or parameterized statements only; zero string-interpolated SQL.
14. **Validate all input**: server-side schema validation (e.g., zod) on every endpoint; reject unknown fields.
15. **Escape user content**: escape/sanitize all user content at render; CSP as backstop against XSS.
16. **Restrict file uploads and storage**: allowlist file types, size caps, scan content, store outside web root, never execute uploads; storage buckets private by default, user files served only via short-lived signed URLs after an ownership check, never public-by-link.
17. **Trim API responses**: return only fields the client needs; strip password hashes, tokens, internal IDs.
18. **Add security headers**: Content-Security-Policy, Strict-Transport-Security, X-Frame-Options, X-Content-Type-Options, Referrer-Policy.
19. **Force HTTPS**: redirect all HTTP to HTTPS; HSTS with preload; no mixed content.
20. **Scan dependencies**: lockfiles committed; automated vulnerability scanning (e.g., npm audit/Dependabot); patch critical CVEs promptly; before installing any package, verify it actually exists on the official registry with the exact name and prefer well-maintained packages.
21. **Server sets the price**: prices, totals, discounts, and entitlements are computed server-side from trusted data only; never accept an amount, price, or plan sent by the browser.
22. **Lock admin surfaces**: admin pages and endpoints are authorized server-side on every request (role check), never merely hidden from navigation; an unauthenticated or non-admin request to any admin route must fail.
23. **Cap AI and paid-API usage**: per-user and global rate limits plus a hard daily/monthly spend cap with alerts on every AI or paid third-party endpoint, so abuse or a bug cannot drain the balance overnight.
24. **Verify payment webhooks**: confirm payment state only from the gateway server-side: verify webhook signatures, re-check the transaction with the provider API, and make fulfillment idempotent; never trust a browser redirect or client claim that payment succeeded.
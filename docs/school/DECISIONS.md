> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# Technical Decisions Log

Project: School — Idea: School

Decisions in this file are the single source of truth. Every document in this pack must match them. When a decision changes, regenerate the affected documents so the pack never contradicts itself.

## Locked decisions

| Decision | Value | Status |
| --- | --- | --- |
| Database | MySQL (production); SQLite `:memory:` for automated tests only | Locked 2026-12-30 (owner) |
| Frontend | Blade + HTML | Locked (canonical stack) |
| Backend | Laravel (PHP) | Locked |
| App direction | Extend the existing InfixEdu-based app; do NOT build a parallel schema | Locked 2026-12-30 (owner) |
| App auth | Existing Laravel session auth + roles (InfixEdu) | Locked (existing app) |
| Speech mode | — | Undecided |
| Sync model | — | Undecided |
| Hosting / deploy | — | Undecided |

## Canonical tech stack

```
PHP · Blade · HTML · Laravel
```
## Open questions

Decide these before building. Undecided items are the ones most likely to produce contradictions across documents.

- [ ] Database: The one database every doc must use.
- [ ] Frontend: The one client framework every doc must use.
- [ ] App auth: How users sign up and log in to the app itself (not calendar OAuth).
- [ ] Speech mode: Cloud vs on-device speech. Cloud cannot work offline.
- [ ] Sync model: How offline work reaches the server, and who wins a conflict.
- [ ] Hosting / deploy: Where the backend and the app ship.

## How decisions change

1. Change the value in the project's Locked Decisions panel.
2. Regenerate the affected documents (or run Align).
3. This file re-renders automatically from the locked record — never edit it by hand.

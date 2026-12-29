# START HERE — School

You are the builder agent for this project. The owner will tell you:
**"Read START_HERE.md and follow it."** This file is your operating
instructions. Follow it exactly.

## Step 1 — Read everything before writing code

Read every document below, in this order. Do not skim, do not skip.
The locked feature list and locked technical decisions in these docs
are canonical: never drop a feature, never invent one, never swap the
stack/database/hosting for a different one.

| # | File | What it decides |
|---|------|-----------------|
| 1 | `docs/school/REFINED_BRIEF.md` | Locked brief: pitch, audience, monetization, canonical feature list |
| 2 | `docs/school/PRD.md` | Product requirements: every locked feature, screens, non-goals |
| 3 | `docs/school/DECISIONS.md` | Locked technical decisions — these are law, never swap stack |
| 4 | `docs/school/RULES.md` | Coding rules + mandatory security checklist |
| 5 | `docs/school/ARCHITECTURE.md` | System architecture and data flow |
| 6 | `docs/school/TECHNICAL_SPEC.md` | Technical specification for the locked stack |
| 7 | `docs/school/DATABASE_SCHEMA.md` | Database schema — tables, fields, relations |
| 8 | `docs/school/API_SPEC.md` | API endpoints, auth, request/response shapes |
| 9 | `docs/school/DESIGN_SYSTEM.md` | Design tokens, components, visual rules |
| 10 | `docs/school/UI.md` | Screens and UI structure (match the design uploads) |
| 11 | `docs/school/WORKFLOW.md` | User workflows and flows |
| 12 | `docs/school/USER_STORIES.md` | User stories with acceptance criteria |
| 13 | `docs/school/BRD.md` | Business requirements and success criteria |
| 14 | `docs/school/FOLDER_STRUCTURE.md` | Project directory tree and where new code goes |
| 15 | `docs/school/MASTER_PROMPT.md` | Master build prompt summarizing the whole project |
| 16 | `docs/school/BUILD_GUIDE.md` | Step-by-step build playbook for this stack |
| 17 | `docs/school/TASKS.md` | Phased build plan — build ONE phase at a time from here |

Also read, if present in this pack:
- `AGENTS.md`
- `IDEAS.md`
- `README.md`

Design uploads under `uploads/` are the visual truth for screens —
match them. Skills under `skills/` are your working playbooks.

After reading, state back in one short message: the locked stack, the
feature count, and the phase you will build first. Then build.

## Step 2 — Build one phase at a time

Build ONLY the next unfinished phase from `docs/school/TASKS.md`, end to end,
so the app runs after every phase. Do not jump ahead, do not build
features outside the locked list, do not add your own extras — pitch
extras to the owner in one line and wait for a yes. As soon as a task
is finished, tick its checkbox in `docs/school/TASKS.md` (`- [ ]` → `- [x]`).

## Step 3 — Verify with evidence

Before calling a phase done: run the app/tests, check the acceptance
criteria for that phase in TASKS.md, and collect real evidence (test
output, screenshot, log, live URL). "It should work" is not done.

## Step 4 — Report, every phase

Append an entry to `REPORTS.md` after every phase (format is in that
file): status, what was built, files changed, evidence, skipped items
with reasons, blockers, next phase. Never claim done without evidence.
Report skipped/failed items honestly — a named gap beats a silent one.

## Step 5 — Commit and push after every phase

Commit the phase's code, the ticked `docs/school/TASKS.md`, and the new
`REPORTS.md` entry, then push to the repo's main branch:

```bash
git add -A
git commit -m "Phase <n>: <name>"
git push
```

The owner's TheTool Build Progress reads the pushed repo (checked tasks in
TASKS.md, latest REPORTS.md entry, latest commit). Unpushed work shows no
progress. Never force-push and never rewrite pushed history.

## Step 6 — Resume, never restart

If you are interrupted or a new session starts: read the last entry in
`REPORTS.md`, then continue from the next phase. Never restart from
zero, never redo finished phases.

## Step 7 — Preflight before Phase 1 (do not skip)

1. Confirm the repo state: `git status`, current branch, last commit.
   Dirty tree or unknown branch = stop and report, never build on top blind.
2. Confirm the environment: runtime versions for the locked stack
   (print them), package manager, database reachable, `.env` present with
   every name from `.env.example` (values are the owner's — never invent,
   never print them).
3. Run whatever already exists: install, build, tests, dev server.
   Record the baseline result in REPORTS.md Phase 0. A red baseline is a
   finding, not your fault to silently fix inside another phase.
4. State your plan back: locked stack, feature count, phase order,
   biggest risk. Owner silence after that = proceed.

## Step 8 — Existing app? Edit, never rebuild

If this pack describes an app that already exists (imported repo, live
users, real data):
- Map before touching: routes, models/tables, auth, payments, background
  jobs, external integrations. Write the map into REPORTS.md.
- Smallest change that solves the task. Unrelated code is frozen —
  no drive-by refactors, no framework upgrades inside a feature phase.
- Branch per change, backup tag before database migrations, migration
  must be reversible or have a written rollback.
- Old behaviour is a contract: run existing tests, add a regression test
  for the changed flow, verify the top user journeys still pass.
- Never delete or rewrite production data. Seed/demo data stays clearly fake.

## Step 9 — Security gate (every phase, no exceptions)

Follow the mandatory security checklist in docs/school/RULES.md. Minimum bar:
server sets every price/amount (never trust the client), admin routes
locked + role-checked on the server, payment webhooks signature-verified
and idempotent, AI/paid-API spend capped, private files behind signed
URLs, secrets only in env, inputs validated server-side, rate limits on
auth + expensive endpoints, dependencies checked for typosquats before
install. A phase that touches auth, money, or personal data gets an
extra review pass and says so in REPORTS.md.

## Step 10 — Testing matrix

Per phase, run what applies and paste real output as evidence:
lint/typecheck, unit tests, integration/API tests, one end-to-end happy
path, one failure path (bad input, offline, expired session), mobile +
desktop viewport check for UI, empty/loading/error states. New logic
ships with a test that fails without it. Flaky test = report it, never
delete it to go green.

## Step 11 — When stuck (debugging protocol)

1. Reproduce first — exact command, exact error, exact environment.
2. Root cause before fix: read the stack trace, check recent commits,
   check config/env names, check the docs in this pack.
3. Smallest fix, then re-run the failing check plus neighbours.
4. Two failed attempts on the same error = stop, write what you tried in
   REPORTS.md, ask the owner. Never loop silently, never guess-deploy.
5. Provider/route truly down: mark skipped with reason, build the next
   independent task, come back when it recovers.

## Step 12 — Deploy + handover

- Deploy only from a green build + pushed commit. Preview first when the
  platform supports it; production after owner-visible QA on the live URL.
- After deploy: smoke-test the top journeys on the live URL, check logs,
  record URL + commit hash in REPORTS.md. "Deployed" without a live check
  is not done.
- Handover entry: what is live, how to run locally, env names needed,
  admin access path, backup/restore steps, known gaps, next phase.
- Update docs you invalidated (TASKS, DECISIONS, README) in the same commit.

## Anti-patterns (instant fail)

- Building features not in the locked list, or dropping locked ones silently.
- Swapping stack/database/hosting because it is easier.
- Hardcoding emails, prices, keys, or admin identity in code.
- Claiming done from code reading alone — evidence or it did not happen.
- Giant unreviewable commits, force-push, rewriting pushed history.
- Editing REPORTS.md history, unticking finished tasks, restarting at zero.
- Asking the owner to run commands you can run yourself.

## Hard rules

- Locked decisions (DECISIONS.md) are law.
- Secrets/keys never go in code, docs, or reports — use .env.example names only.
- One phase, one report. Tick TASKS.md checkboxes. Commit + push after every phase.
- If docs contradict each other, follow DECISIONS.md + PRD.md, and note
  the contradiction in REPORTS.md.

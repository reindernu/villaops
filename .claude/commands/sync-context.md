# /sync-context

Scan the repo to see what is actually built, then propose doc updates so the docs describe reality. Edit nothing until I approve.

## Steps

1. Preflight: run git status -sb. If the working tree is not clean, stop and report. Run git log dev..HEAD --oneline. Read CLAUDE.md, api/CLAUDE.md and pwa/CLAUDE.md.

2. Scan these locations. If one does not exist, report "not present" and continue:
   - api/app/ per domain folder (Core, Booking, Operations, Costs, Ledger, Statements): Models, Actions, DTOs, Queries, Policies, Resources/V1, Events, Listeners
   - api/routes/
   - api/database/migrations/
   - api/openapi.json
   - api/tests/
   - pwa/src/ (pages, components, stores, router, generated API client) and pwa/src-pwa/
   - .ddev/config.yaml, api/composer.json and pwa/package.json (installed packages and scripts)

3. Read every file in docs/.

4. Build a proposal. Edit nothing yet.
   May propose edits to (to describe what exists):
   - CLAUDE.md (current step), api/CLAUDE.md and pwa/CLAUDE.md (structure, commands that exist)
   - the roadmap doc: update each step's Status line (what is done, what is not; mark anything unverified as "unknown")
   - the technical plan: the folder tree only
   - the database schema doc: to match the migrations
   - the UX plan and the manager and owner flow docs: to match built screens and routes
   Report only, never propose edits to:
   - the numbered decisions (D1, D2 and so on) and the money rules in the technical plan
   - the business plan and the extractor doc
   Every difference between a doc and the code is a mismatch item in this form: "Doc says X. Code says Y. Proposed fix: update the doc." Show both versions. Do not decide which is right.
   If nothing changed in a file, say so explicitly.

5. Show the proposal and WAIT. I answer per mismatch item "doc" (update the doc) or "code" (the code is wrong). Only after I say "approved", edit the docs. For every item I answer "code", change nothing and list it in the report. Never change code. After the edits, create ONE commit with the message "docs: sync with <current branch>". Stage only the changed doc paths with explicit `git add <path>` (never -A). No Co-Authored-By, no amend, no push. If no doc changes were approved, make no commit and say so.

6. Report: every file changed and exactly what changed, the commit hash, every item left for the code, and every item marked unknown.

Rules: describe only what exists. Mark anything you cannot verify as "unknown". Do not change anything else.

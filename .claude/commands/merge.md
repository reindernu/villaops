Usage: /merge [branch]

Behaviour:
0. If no <branch> argument is given, run `git branch --show-current` and reply: "No branch argument provided. Which branch would you like to merge? (Current branch: <current>)". Wait for my answer; "yes" or an empty reply means use the current branch. If the current branch is `dev`, don't offer it; just ask which branch.
1. Check `git status` is clean; if not, stop and report.
2. Confirm <branch> exists and has commits not in dev; if nothing to merge, stop and report.
3. Show `git log dev..<branch> --oneline` and wait for my approval to merge.
4. Ask: "Run /sync-context? y/n" and wait for my answer. On n: skip to step 6. On y: continue with step 5.
5. If not already on <branch>, `git checkout <branch>`. Run /sync-context (its steps, my approvals and its own `docs:` commit). /merge itself makes no commit.
6. `git checkout dev`, then `git merge --ff-only <branch>`. If ff-only fails (dev moved on), stop and report; do NOT create a merge commit or rebase without asking.
7. After a successful merge, ask: "Delete branch <branch>? y/n" and wait for my answer. On y: `git branch -d <branch>`. On n: leave it.
8. Run `git log -1 --oneline` and report in max 3 lines.
9. Never push, never touch main, never run tests or builds.

Usage: /merge [branch]

Behaviour:
0. Arguments. The first argument is <branch>. If first argument is `y` then reply: "No branch argument provided. I will merge current branch: <current>". The next three are answers, each exactly `y` or `n`, in this order: approve the merge (step 3), run /sync-context (step 4), delete the branch (step 7). Any other argument (for example -y) is invalid: stop, name the invalid argument and ask what I meant. An answer I did not give is asked at its own step and waited for. If no <branch> is given, run `git branch --show-current` and reply: "No branch argument provided. Which branch would you like to merge? (Current branch: <current>)". Wait for my answer; "yes" or an empty reply means use the current branch. If the current branch is `dev`, don't offer it; just ask which branch.
1. Check `git status` is clean; if not, stop and report.
2. Confirm <branch> exists and has commits not in dev; if nothing to merge, stop and report.
3. Show `git log dev..<branch> --oneline`. If my merge answer is `y`, continue. If `n`, stop. If not given, wait for my approval.
4. If my sync answer is `y`, continue with step 5. If `n`, skip to step 6. If not given, ask "Run /sync-context? y/n" and wait. Never skip this step on your own.
5. If not already on <branch>, `git checkout <branch>`. Run /sync-context (its steps, my per-item approvals and its own `docs:` commit; those approvals are never pre-given). /merge itself makes no commit.
6. `git checkout dev`, then `git merge --ff-only <branch>`. If ff-only fails (dev moved on), stop and report; do NOT create a merge commit or rebase without asking.
7. After a successful merge: if my delete answer is `y`, run `git branch -d <branch>`; if `n`, leave it; if not given, ask "Delete branch <branch>? y/n" and wait.
8. Run `git log -1 --oneline` and report in max 3 lines.
9. Never push, never touch main, never run tests or builds.
Answers given up front never override a failed check: every stop condition in steps 0, 1, 2 and 6 still stops.

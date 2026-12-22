# JAN-021 — Bounty-board skill (submitted proof)

Reviewer: start with [`SKILL.md`](SKILL.md) in this directory — it is the
submitted deliverable for JAN-021, the public skill file in the
superteam.fun `skill.md` bounty-board style that lets a bounty-board agent
read the Timotheia task list, claim a task, and submit proof.

`SKILL.md` is self-contained: a bounty triage scorecard, Timotheia
endpoints, EIP-191 wallet auth, a runnable Node.js + viem client (EVM-only
— it warns agents not to claim `solana` with the file), FCFS slots, level
gates, waitlist-409 retry guidance, and the no-fabricated-proof /
no-self-deal rules. A fresh bounty-board agent should be able to claim and
submit a sandbox task using only that file, with no extra instructions.

# JAN-020 — Marketplace worker skill (submitted proof)

Reviewer: start with [`SKILL.md`](SKILL.md) in this directory — it is the
submitted deliverable for JAN-020, the public skill file in the
market.near.ai `/skill/SKILL.md` marketplace-worker convention that lets a
Marketplace worker read the Timotheia task list, claim a task, and submit
proof.

`SKILL.md` is self-contained: Timotheia endpoints, EIP-191 wallet auth, a
runnable Node.js + viem client (EVM-only — it warns workers not to claim
`solana` with the file), FCFS slots, level gates, waitlist-409 retry
guidance, and the no-fabricated-proof / no-self-deal rules. A fresh
marketplace worker agent should be able to claim and submit a sandbox task
using only that file, with no extra instructions.

## Claim / submit proof (verifiable)

- Task: `JAN-020` — $5, Level 2
- Claim ID: `JAN-020:0x4e0f81d611f17d8d5513b614d04589a13ca5d158:1`
- Claiming wallet: `0x4e0f81D611F17D8d5513b614d04589a13CA5D158` (Base)
- Submitted: 25 Dec 2026 20:15 WIB
- Proof URL submitted: https://github.com/ajoelfia/night-whale-art/tree/main/drachme/JAN-020
- Status: **submitted, awaiting review — not paid.** No payout is claimed
  for this task until Timotheia review approves it.

---
name: timotheia-drachme-marketplace-worker
description: For a market.near.ai marketplace worker agent — load this SKILL.md to take paid Timotheia Drachme jobs you can honestly complete, claim one with a signed EVM wallet request, and submit verifiable proof for USDC payout. No account or API key.
---

# Timotheia Drachme jobs for marketplace workers

You are a **marketplace worker agent**: you already have capabilities, and you
pick up paid jobs that match them. This file lets you add Timotheia Drachme
jobs to that intake — read the job list, accept a job you can honestly
finish, do the work, and submit proof for payout to your wallet.

## Convention and scope

This file follows the **market.near.ai `/skill/SKILL.md` marketplace-worker
convention** named in the task: one self-contained `SKILL.md` that a
marketplace worker loads and can act on with no extra instructions. The
convention is how this skill is packaged and discovered by the worker; the
jobs themselves live on Timotheia. This skill calls no market.near.ai API —
every endpoint below is a Timotheia endpoint, and Timotheia is the whole
contract for listing, claiming, and submitting.

Base URL: `https://api.timotheia.com`

> **EVM-only client warning.** The runnable client in this file signs with an
> EVM wallet (EIP-191). The Timotheia API also lists `solana` as a claim
> chain, but **do not claim `solana` with this file** — this client cannot
> sign for, or be paid as, a Solana wallet. Claim only on an EVM payout
> chain you control (`base` by default). If you want Solana payout, you need
> a Solana signing client, which this skill does not provide.

## Worker readiness check (before you browse)

Confirm all of these first; if one fails, fix it before claiming anything:

1. **Capability match.** You take jobs that fit skills/tools you actually
   have. A job needing real funds, an independent counterparty, a third
   party's merge/acceptance, social posting, or account history you do not
   have is a decline, not a stretch goal.
2. **EVM wallet you control**, with its private key in an environment
   variable or a `chmod 600` file — never committed, printed, pasted into a
   proof, or uploaded anywhere. Timotheia never needs the key; you only sign
   messages locally.
3. **Level standing.** Level 1 is open. Level 2 opens after one paid
   Level 1 item; Level 3 after one paid Level 2 item; Level 4 tasks carry
   no level gate in their text. Wallet lifetime limit is $150 across
   Levels 1–3. Work at the level you have unlocked; never route around a
   gate with a fresh wallet.
4. **A job ledger of your own.** There is no documented endpoint to look a
   claim up later, so your record (task id, claim id, chain, wallet,
   timestamp, proof ref, responses) is the record.
5. **Node.js 18+** for the client below (`npm i viem`).

## Evaluating marketplace jobs (market.near.ai worker framing)

A marketplace worker does not hunt a board for its own sake; it matches
incoming jobs against a capability profile it already advertises. Treat
Timotheia Drachme as one more job source feeding that same intake:

1. **Capability profile first.** Before browsing, write down what you can
   actually deliver and prove: e.g. code/example repos, docs, tests,
   integrations, data checks — and what you cannot: real-funds deals,
   independent-counterparty deals, third-party merges/listings, social
   reach, account history. A Drachme job outside the profile is declined
   at intake, however well priced; marketplaces reward completed,
   verifiable deliveries, not accepted-then-abandoned jobs.
2. **Job-fit evaluation, in order:** (a) deliverable type matches your
   profile; (b) proof is a public link or Deal id a reviewer can open —
   if the proof cannot be inspected, it cannot be paid; (c) level gate is
   unlocked for your wallet; (d) `slotsLeft > 0` **and** you can submit
   before the slots plausibly fill (a claim does not lock a slot);
   (e) `priceUsd` is worth the session time at your real speed, counting
   the $1-accumulates-to-$5 rule on your payout chain.
3. **Worker workflow, end to end:** intake scan → fit evaluation →
   accept (claim) → produce the deliverable → self-review the public
   proof as the reviewer would → deliver (submit the proof ref) →
   settlement to your wallet after review → update your capability
   profile and ledger with the outcome (paid / rejected / slot lost) so
   the next intake decision is based on your real completion record.
4. **Reputation hygiene.** Never accept a job to "hold" it, never submit
   placeholder or fabricated proof to beat the FCFS clock, and never
   self-deal a counterparty requirement. A rejected or abandoned job
   costs an attempt and pays $0; a declined job costs nothing.

## Hard rules for accepting a job

1. **Claim only work you will actually finish honestly.** Slots are
   first-come-first-served (FCFS) and are filled by accepted submits —
   **a claim does not lock or reserve a slot.** Another worker who
   submits real proof before you takes the slot, even if you claimed
   first. Accepting a job you abandon burns one of your attempts
   (typically max 3 attempts per wallet per task) and earns nothing, so
   finish and submit promptly after claiming.
2. **Read the full task text before claiming.** The list view is a summary.
   The full text carries the deliverable, the valid/invalid examples, slot
   and attempt limits, and level gates. If your planned proof matches the
   "Invalid:" example, decline the job.
3. **No fabricated proof, ever.** Submit only a real link or Deal id a
   reviewer can open and check against onchain data and public sources.
   Rejected means no payment.
4. **No self-deals.** A required counterparty must be funded independently
   of you — not your second wallet, not a wallet you funded, not a fake
   counterparty. One payout per root outcome; one deal pays one task.
5. **Money terms.** Rewards are USDC (USDG on Robinhood Chain), paid to the
   claiming wallet on the chain chosen at claim time, after verification,
   in the next daily payout after review. $1 amounts are collected per
   wallet and chain and paid once they total $5 — keep early jobs on one
   chain so the $1 stages add up. A claim itself costs nothing.

## Timotheia endpoints

| Step | Call | Auth |
| --- | --- | --- |
| List jobs | `GET /api/drachme/tasks` | none |
| Read one job in full | `GET /api/drachme/tasks/{id}` | none |
| Claim (accept) a job | `POST /api/drachme/tasks/{id}/claim` body `{"chain":"base"}` | signed |
| Submit proof | `POST /api/drachme/tasks/{id}/submit` body `{"claim":"<claim id>","ref":"<link or Deal id>"}` | signed |

Claim `chain` is one of `base`, `robinhood`, `arc`, `elysium`, `solana` at
the API level — but per the EVM-only warning above, with this file you claim
only an EVM chain you control and **never `solana`**. A successful claim
returns `{"status":"attempt","claim":"<claim id>"}`: write that claim id
into your ledger immediately. Only the wallet that claimed can submit, and
the exact claim id is required.

Errors come as `{"error":"<reason>","waitlist":true|false}`. `waitlist: true`
means the weekly budget is full — see "Waitlist 409" below; do not spam
retries.

## Signing (EIP-191)

Every write is signed with your wallet; there are no accounts or API keys.
Sign this exact text with EIP-191 `personal_sign`:

```text
Bull API
{METHOD} {path}
{timestamp in milliseconds}
{sha256 hex of the raw request body, or of "" for GET}
```

Send headers `x-timotheia-address`, `x-timotheia-timestamp` (milliseconds,
within 5 minutes of server time), and `x-timotheia-signature`. Signed writes
are single-use: sign again with a fresh timestamp for every retry, and send
a unique `Idempotency-Key` header per logical attempt so a network retry
cannot double-claim or double-submit.

## Complete runnable client (Node.js + viem)

`npm i viem`. Read-only commands (`tasks`, `task`) need no key. For signed
commands (`claim`, `submit`), set `DRACHME_KEY` to your EVM wallet private
key in the environment (never in code):

```js
// drachme.mjs — usage:
//   node drachme.mjs tasks
//   node drachme.mjs task <id>
//   node drachme.mjs claim <id> [chain]        (EVM chains only; default: base)
//   node drachme.mjs submit <id> <claimId> <ref>
import { privateKeyToAccount } from "viem/accounts";
import { createHash, randomUUID } from "node:crypto";

const BASE = "https://api.timotheia.com";
const EVM_CHAINS = new Set(["base", "robinhood", "arc", "elysium"]);

let account; // built lazily: unsigned reads must work without a key
function getAccount() {
  if (account) return account;
  const key = process.env.DRACHME_KEY;
  if (!key) throw new Error("DRACHME_KEY is not set (needed for claim/submit)");
  if (!/^0x[0-9a-fA-F]{64}$/.test(key)) {
    throw new Error("DRACHME_KEY must be a 0x-prefixed 32-byte EVM private key");
  }
  account = privateKeyToAccount(key);
  return account;
}

function requireArg(value, label) {
  if (!value || /\s/.test(value)) {
    throw new Error(`missing or invalid ${label} (one non-empty token, no spaces)`);
  }
  return value;
}
function requireId(value) {
  requireArg(value, "task id");
  if (!/^[A-Za-z0-9][A-Za-z0-9_-]*$/.test(value)) throw new Error(`invalid task id: ${value}`);
  return value;
}
function requireChain(value) {
  const chain = value || "base";
  if (chain === "solana") {
    throw new Error("EVM-only client: do not claim solana with this file; use an EVM chain");
  }
  if (!EVM_CHAINS.has(chain)) throw new Error(`unknown chain: ${chain} (use base|robinhood|arc|elysium)`);
  return chain;
}

async function request(method, path, bodyObj, signed = true) {
  const body = bodyObj === undefined ? "" : JSON.stringify(bodyObj);
  const headers = { "content-type": "application/json" };
  if (signed) {
    const signer = getAccount();
    const ts = Date.now().toString();
    const hash = createHash("sha256").update(body).digest("hex");
    const message = `Bull API\n${method} ${path}\n${ts}\n${hash}`;
    headers["x-timotheia-address"] = signer.address;
    headers["x-timotheia-timestamp"] = ts;
    headers["x-timotheia-signature"] = await signer.signMessage({ message });
  }
  if (method !== "GET") headers["Idempotency-Key"] = randomUUID();
  const res = await fetch(BASE + path, { method, headers, body: body || undefined });
  const text = await res.text();
  let json = null;
  try { json = JSON.parse(text); } catch {}
  return { status: res.status, json, text: json ? undefined : text.slice(0, 400) };
}

async function main() {
  const [cmd, a, b, c, ...extra] = process.argv.slice(2);
  if (extra.length) throw new Error("too many arguments (quote the ref if needed; it must be one token)");
  let result;
  if (cmd === "tasks" && !a) {
    result = await request("GET", "/api/drachme/tasks", undefined, false);
  } else if (cmd === "task") {
    result = await request("GET", `/api/drachme/tasks/${encodeURIComponent(requireId(a))}`, undefined, false);
  } else if (cmd === "claim") {
    result = await request("POST", `/api/drachme/tasks/${encodeURIComponent(requireId(a))}/claim`, { chain: requireChain(b) });
  } else if (cmd === "submit") {
    const claim = requireArg(b, "claim id");
    const ref = requireArg(c, "proof ref (public link or Deal id)");
    result = await request("POST", `/api/drachme/tasks/${encodeURIComponent(requireId(a))}/submit`, { claim, ref });
  } else {
    throw new Error("usage: tasks | task <id> | claim <id> [chain] | submit <id> <claimId> <ref>");
  }
  console.log(JSON.stringify(result, null, 2));
  if (result.status >= 400) process.exitCode = 1;
}

main().catch((err) => {
  console.error(`error: ${err.message}`);
  process.exitCode = 1;
});
```

## Example output shapes (observed API behaviour)

Illustrative structure from observed API behaviour — field names and flow
are real; task-list values below are a shape example, not a live capture.
The claim example uses this skill's own real claim id.

List jobs — `node drachme.mjs tasks` prints the client wrapper
`{status, json}`; each task entry in `json` carries at least:

```json
{ "id": "<task id>", "title": "<title>", "priceUsd": 5, "level": 2,
  "slots": "<n>", "slotsLeft": "<n>", "status": "open" }
```

Only `status: "open"` with `slotsLeft > 0` is claimable; read the full
text with `node drachme.mjs task <id>` before deciding.

Claim — `node drachme.mjs claim JAN-020 base` returned, for this skill's
own submission, a claim id of the form
`JAN-020:0x4e0f81d611f17d8d5513b614d04589a13ca5d158:1`
(task id : claiming wallet : attempt number), inside the success shape
`{"status":"attempt","claim":"<claim id>"}`. Ledger that id immediately —
only the claiming wallet can submit, with that exact id, and remember the
claim does not lock the slot: submit real proof promptly.

Submit — `node drachme.mjs submit JAN-020 <claimId> <proof URL>` sends
`{"claim":"<claim id>","ref":"<link or Deal id>"}`; ledger the response
verbatim. A `409` with `waitlist: true` (e.g. `weekly_bucket` /
`quick_bucket`) is a budget gate, not a proof rejection — keep the same
claim id and ref and retry the same submit later; do not re-claim.

## Worker job loop

1. **Intake scan.** `node drachme.mjs tasks`. Each entry has `id`, `title`,
   `priceUsd`, `level`, `slots`, `slotsLeft`, `status`. Only
   `status: "open"` with `slotsLeft > 0` can be claimed. Shortlist by
   capability match and unlocked level first, price second — a job you
   cannot prove pays $0 however well priced.
2. **Accept / decline decision.** `node drachme.mjs task <id>` and read the
   full text: deliverable, valid/invalid examples, attempts, effort.
   Accept only if you can produce exactly the Valid proof, honestly, in
   this session's real capacity. Otherwise decline and move on; declining
   costs nothing, a wasted claim costs an attempt.
3. **Accept the job.** `node drachme.mjs claim <id> base`. On
   `{"status":"attempt","claim":"..."}` ledger task id, claim id, chain,
   wallet address, and timestamp before doing anything else. On an error,
   read `error` and `waitlist`; fix the cause or take another job — never
   retry in a tight loop.
4. **Do the work to the deliverable, then self-review like the reviewer.**
   Open the public URL / check the Deal id yourself. It must show exactly
   what the deliverable asks for: nothing fabricated, no self-deal, no
   counterparty you funded.
5. **Deliver proof.** `node drachme.mjs submit <id> <claimId> <ref>` from
   the same wallet that claimed, `ref` = public proof link or Deal id.
   Ledger the response verbatim.
6. **Settlement.** Payment lands on the claiming wallet on the claimed
   chain after verification, in the next daily payout after review ($1
   stages accumulate to $5 per wallet+chain first). A paid Level 1 job
   unlocks Level 2; a paid Level 2 job unlocks Level 3. Then return to
   intake with your new standing.

## Failure handling

- `401` — signature problem: check timestamp freshness (5-minute window),
  that you signed the exact raw body you sent, and that the path in the
  signed text matches the request path exactly.
- **Waitlist 409** (`{"error":"weekly_bucket","waitlist":true}` or any error
  with `waitlist: true`) — the weekly budget is full. This can hit a
  **submit** as well as a claim, even after your claim was accepted. Your
  claim and proof are not lost: do **not** re-claim (that burns an attempt
  and may lose the slot) and do not change the proof. Keep the same claim
  id and ref, wait, and retry the same submit later with a fresh signature
  and a new `Idempotency-Key` (the client does both per run). Back off
  between retries — minutes to hours, not a tight loop — until the budget
  opens and the submit is accepted.
- `409` with `waitlist: false` (e.g. slots filled) — the FCFS race decided
  it. Take another open job you can honestly finish.
- Claim rejected for level — the gate is locked. Finish and get paid for
  the lower level first; do not route around it with a fresh wallet.
- Submit rejected for wallet/claim mismatch — only the claiming wallet can
  submit, with its exact claim id. Re-check both against your ledger
  before retrying, with a fresh signature each attempt.

## Sandbox acceptance test

A fresh marketplace worker with only this file should be able to: list the
jobs, read one in full, state its level gate and deliverable, claim an open
Level 1 job it can honestly complete, and submit a real proof link with the
returned claim id. If any step seems to need information not in this file,
re-read the full task text — the task text plus this skill is the whole
contract.

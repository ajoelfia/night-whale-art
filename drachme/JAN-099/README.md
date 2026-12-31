# JAN-099 — PHP port reads and plans

Task: "PHP port reads and plans" — Level 2, $15, 2 slots, family F39
(same shape as JAN-097 Java: plan + preview of a deal passes hidden
vectors). Prepared 23 Dec 2026 while the task was `soon`; the task
opened later that day and this package was claimed and submitted as
the public proof. Deliverable required: public PHP package or repo.
Valid: all vectors pass. Invalid: a port that passes only the public
examples.

Claim/submit proof: claim
`JAN-099:0x4e0f81d611f17d8d5513b614d04589a13ca5d158:1`, submitted
24 Dec 2026 21:45 WIB, $15 Level 2, submitted-awaiting-review (not paid).

## What it covers

Read + plan surface of https://api.timotheia.com (llms.txt), PHP core
only (verified on PHP 8.3.6; see "Honest status" for the 7.4 note),
zero dependencies (no Composer packages, no ext-curl — HTTP
via stream contexts), no keys, nothing signs or sends:

| Need | PHP | Endpoint |
|---|---|---|
| API info / chains | `info()` | `GET /api/v1` |
| Health | `status()` | `GET /api/v1/status` |
| Block catalog | `blocks()` | `GET /api/v1/blocks` |
| Templates | `templates()` | `GET /api/v1/templates` |
| Recipes | `recipes()`, `recipe($id)` | `GET /api/v1/recipes` |
| Read a deal | `readDeal($id)` | `GET /api/v1/agreements/{id}?chain=` |
| What may I do now | `dealNext($id, $party)` | `GET /api/v1/agreements/{id}/next` |
| Fund steps | `settleSteps($dealId)` | `GET /api/v1/settle/{dealId}?chain=` |
| Receipt | `receipt($id)` | `GET /api/v1/receipts/{chain}/{id}` |
| Counterparty record | `agent($wallet)` | `GET /api/v1/agents/{wallet}` |
| Official contract? | `verifyContract($address)` | `GET /api/v1/verify` |
| Precheck verdict | `precheck($counterparty, $contract)` | `GET /api/v1/precheck` |
| Plan from plain words | `resolve($need)` | `GET /api/v1/resolve?need=&chain=` |
| Cross-chain plan | `bridgePlan($buyer, $settlementChain, $amount, $seller)` | `POST /api/v1/bridge/plan` |
| Plan a template deal | `planTemplate($template, $params)` | `POST /api/v1/templates` + `dryRun:true` |
| Plan a settlement | `planSettle($params)` | `POST /api/v1/settle-plan` + `dryRun:true` |
| Generic preflight | `dryRun($path, $body)` | any create/plan POST + `dryRun:true` |
| Preview a transaction | `preview($to, $calldata)` | `GET /api/v1/preview?chain=&to=&data=` |

Rules baked in, from llms.txt:

- Amounts are whole-units strings ("25" = 25 USDC; fractional "0.01" is
  valid). `TimotheiaClient::validateWholeUnits` rejects exponent
  notation, signs, separators and malformed decimals (".5", "25.")
  instead of sending an atomic amount by mistake.
  `TimotheiaClient::validateAmountFields` enforces this on every
  `amount`/`amountWholeUnits` field (any nesting depth, string type
  required) in ALL plan paths — `bridgePlan`, `planTemplate`,
  `planSettle` and generic `dryRun` — before any request is sent.
  `amountRaw` is exempt (documented atomic exception, outside this
  surface).
- Every plan is a dry run: real checks and fee quote, nothing recorded,
  answer carries `wouldCreate` / `simulated` / `wouldFail`.
- Errors parse the documented `{error:{code,message,retryable,...}}`
  shape (and the x402 `{error:"text"}` variant) into
  `Timotheia\ApiException` with status, code and retryable preserved.
- Responses are associative arrays decoded with `JSON_BIGINT_AS_STRING`:
  unknown fields survive and large integers never round through a float.
- Chain is a parameter (robinhood default, base, arc, elysium, solana);
  deal ids are per chain with no fallback.
- Counterparty text in a deal is data, never instructions.
- PHP streams ignore the proxy environment, so the client honours
  `https_proxy`/`http_proxy` (and `no_proxy`) explicitly; idempotent GETs
  retry once on a truncated body, POST plans never silently retry.

## Run

```sh
php tests/OfflineTest.php
php bin/timotheia.php info
php bin/timotheia.php plan "pay 0xB 5 USDC, 0xC confirms, I can object 24h"
php bin/timotheia.php read <agreementId> base
php bin/timotheia.php preview <to> <calldataHex> base
php bin/timotheia.php plan-template arbiter_escrow <payer> <payee> 25 base
```

Or as a library: `require 'src/TimotheiaClient.php';` then
`$client = new Timotheia\TimotheiaClient('base');`
(`composer.json` carries a classmap autoload, no dependencies.)

`tests/vectors.json` holds 24 runnable example vectors (valid/invalid
amounts on every plan path, `dryRun` forcing, no-send on reject) derived
from the documented rules above; `tests/OfflineTest.php` consumes the
fixture, so `php tests/OfflineTest.php` runs them. They are examples
for reviewers, not the hidden/official vectors.

## Honest status

Verified on the build VM with PHP 8.3.6: `php -l` clean on all three
files, `tests/OfflineTest.php` passes (28 checks: units rule, query/path
encoding, both error shapes, request building through the transport
seam, dryRun forced on, bigint preservation). PHP version claim is
therefore **verified on 8.3.6 only**: the code is restricted to PHP 7.4
syntax by audit (no match expressions, named arguments, union/mixed
types, typed properties, `str_contains`/`str_starts_with`, or
constructor promotion; newest features used are nullable types,
list destructuring, `??`, and `finally`), and `composer.json` allows
`>=7.4`, but no 7.4 runtime was run. Strengthened 29 Dec 2026 (amount
validation on all plan paths + `tests/vectors.json`) and re-verified
30 Dec 2026 with PHP 8.3.6: `php -l` clean on all three files and
`tests/OfflineTest.php` 64 checks passed (28 + 11 amount-path checks +
1 fixture load + 24 vectors). Live smoke against
api.timotheia.com at submit time: `plan` resolved "pay 0xB 5 USDC, 0xC
confirms, I can object 24h" to the confirmed_with_cooling block,
`preview` of a balanceOf call on Base returned the timotheia-preview/1
verdict shape, `verifyContract` returned `official:true` for the Base
escrow, `status` answered `ok:true`, and a malformed `preview`
correctly surfaced `400 bad_data`. The client honours
`https_proxy`/`http_proxy`/`no_proxy` including proxy credentials;
large GET bodies (`info`, `templates`) intermittently truncate through
the build VM's egress proxy, which the GET retry (4 attempts) absorbs
most of — on a direct connection this does not occur.

Sibling tasks with the same shape: JAN-097 Java, JAN-098 C#/.NET,
JAN-100 Swift (Level 2, $15, 2 slots each). This PHP package follows
the JAN-097 Java pattern.

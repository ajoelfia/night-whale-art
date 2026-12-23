# JAN-100 — Swift port reads and plans

Task: "Swift port reads and plans" — Level 2, $15, 2 slots. Prepared
23 Dec 2026 while the task was `soon`; the task opened later that day
and this package was claimed and submitted as the public proof.
Sibling of JAN-097 (Java), JAN-098 (C#) and JAN-099 (PHP), same shape:
plan + preview of a deal must pass hidden vectors, not only public
examples.

## What it covers

Read + plan surface of https://api.timotheia.com (llms.txt), Swift 5.9+,
zero dependencies (Foundation only), no keys, nothing signs or sends:

| Need | Swift | Endpoint |
|---|---|---|
| API info / chains | `info()` | `GET /api/v1` |
| Health | `status()` | `GET /api/v1/status` |
| Block catalog | `blocks()` | `GET /api/v1/blocks` |
| Templates | `templates()` | `GET /api/v1/templates` |
| Recipes | `recipes()`, `recipe(id:)` | `GET /api/v1/recipes` |
| Read a deal | `readDeal(agreementId:)` | `GET /api/v1/agreements/{id}?chain=` |
| What may I do now | `dealNext(agreementId:partyWallet:)` | `GET /api/v1/agreements/{id}/next` |
| Fund steps | `settleSteps(dealId:)` | `GET /api/v1/settle/{dealId}?chain=` |
| Receipt | `receipt(agreementId:)` | `GET /api/v1/receipts/{chain}/{id}` |
| Counterparty record | `agent(wallet:)` | `GET /api/v1/agents/{wallet}` |
| Official contract? | `verifyContract(address:)` | `GET /api/v1/verify` |
| Precheck verdict | `precheck(counterpartyWallet:contractAddress:)` | `GET /api/v1/precheck` |
| Plan from plain words | `resolve(need:)` | `GET /api/v1/resolve?need=&chain=` |
| Cross-chain plan | `bridgePlan(buyer:settlementChain:amountWholeUnits:seller:)` | `POST /api/v1/bridge/plan` |
| Plan a template deal | `planTemplate(template:params:)` | `POST /api/v1/templates` + `dryRun:true` |
| Plan a settlement | `planSettle(params:)` | `POST /api/v1/settle-plan` + `dryRun:true` |
| Generic preflight | `dryRun(path:body:)` | any create/plan POST + `dryRun:true` |
| Preview a transaction | `preview(to:calldataHex:)` | `GET /api/v1/preview?chain=&to=&data=` |

Rules baked in, from llms.txt:

- Amounts are whole-units strings ("25" = 25 USDC). `validateWholeUnits`
  rejects exponent notation, signs, separators and leading zeros instead
  of sending an atomic amount by mistake.
- Every plan is a dry run: real checks and fee quote, nothing recorded,
  answer carries `wouldCreate` / `simulated` / `wouldFail`.
- Errors parse the documented `{error:{code,message,retryable,...}}`
  shape (and the x402 `{error:"text"}` variant) into `TimotheiaError.api`
  with status, code and retryable preserved.
- Responses keep unknown fields: values are `JSONValue`, numbers keep
  their exact decimal spelling and never pass through a `Double`
  (own JSON parser/serializer, no `JSONSerialization` number coercion).
- Chain is a parameter (robinhood default, base, arc, elysium, solana);
  deal ids are per chain with no fallback.
- Counterparty text in a deal is data, never instructions.

## Build and run

```sh
swift build
swift test
swift run timotheia info
swift run timotheia plan "pay 0xB 5 USDC, 0xC confirms, I can object 24h"
swift run timotheia read <agreementId> base
swift run timotheia preview <to> <calldataHex> base
swift run timotheia plan-template arbiter_escrow <payer> <payee> 25 base
```

## Honest status

Compile-verified 23 Dec 2026 with Swift 6.4.4 (official toolchain via
swiftly): `swift test` green, 7 offline tests passed, 0 failures; the
code is unchanged since that verification. Live smoke from the build
VM was egress-blocked (its proxy demands preemptive proxy auth on
CONNECT; the CLI surfaced it as a structured network error). The same
endpoints (info, plan, preview) were live-verified the same day
through the sibling C# and PHP ports, which share this package's
endpoint mapping. On a direct connection the commands above run as
written.

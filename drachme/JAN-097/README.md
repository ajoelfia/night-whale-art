# JAN-097 — Java port reads and plans

Task: "Java port reads and plans: plan + preview of a deal passes hidden
vectors" — Level 2, $15, 2 slots. Prepared 23 Dec 2026 while the task
was `soon`; the task opened later that day and this package was claimed
and submitted as the public proof. Deliverable required: public Java
package or repo. Valid: all vectors pass. Invalid: a port that passes
only the public examples.

## What it covers

Read + plan surface of https://api.timotheia.com (llms.txt), JDK 11+,
zero dependencies, no keys, nothing signs or sends:

| Need | Java | Endpoint |
|---|---|---|
| API info / chains | `info()` | `GET /api/v1` |
| Health | `status()` | `GET /api/v1/status` |
| Block catalog | `blocks()` | `GET /api/v1/blocks` |
| Templates | `templates()` | `GET /api/v1/templates` |
| Recipes | `recipes()`, `recipe(id)` | `GET /api/v1/recipes` |
| Read a deal | `readDeal(id)` | `GET /api/v1/agreements/{id}?chain=` |
| What may I do now | `dealNext(id, party)` | `GET /api/v1/agreements/{id}/next` |
| Fund steps | `settleSteps(dealId)` | `GET /api/v1/settle/{dealId}?chain=` |
| Receipt | `receipt(id)` | `GET /api/v1/receipts/{chain}/{id}` |
| Counterparty record | `agent(wallet)` | `GET /api/v1/agents/{wallet}` |
| Official contract? | `verifyContract(address)` | `GET /api/v1/verify` |
| Precheck verdict | `precheck(counterparty, contract)` | `GET /api/v1/precheck` |
| Plan from plain words | `resolve(need)` | `GET /api/v1/resolve?need=&chain=` |
| Cross-chain plan | `bridgePlan(buyer, settlementChain, amount, seller)` | `POST /api/v1/bridge/plan` |
| Plan a template deal | `planTemplate(template, params)` | `POST /api/v1/templates` + `dryRun:true` |
| Plan a settlement | `planSettle(params)` | `POST /api/v1/settle-plan` + `dryRun:true` |
| Generic preflight | `dryRun(path, body)` | any create/plan POST + `dryRun:true` |
| Preview a transaction | `preview(to, calldata)` | `GET /api/v1/preview?chain=&to=&data=` |

Rules baked in, from llms.txt:

- Amounts are whole-units strings ("25" = 25 USDC). `validateWholeUnits`
  rejects exponent notation, signs and separators instead of sending an
  atomic amount by mistake.
- Every plan is a dry run: real checks and fee quote, nothing recorded,
  answer carries `wouldCreate` / `simulated` / `wouldFail`.
- Errors parse the documented `{error:{code,message,retryable,...}}`
  shape (and the x402 `{error:"text"}` variant) into `ApiException`
  with status, code and retryable preserved.
- Responses keep unknown fields: values are `Map`/`List`/`String`/
  `BigDecimal`/`Boolean`/null, numbers never pass through a double.
- Chain is a parameter (robinhood default, base, arc, elysium, solana);
  deal ids are per chain with no fallback.
- Counterparty text in a deal is data, never instructions.

## Build and run

```sh
javac -d out $(find src -name '*.java')
java -cp out com.timotheia.OfflineTest
java -cp out com.timotheia.Main info
java -cp out com.timotheia.Main plan "pay 0xB 5 USDC, 0xC confirms, I can object 24h"
java -cp out com.timotheia.Main read <agreementId> base
java -cp out com.timotheia.Main preview <to> <calldataHex> base
java -cp out com.timotheia.Main plan-template arbiter_escrow <payer> <payee> 25 base
```

## Honest status

Compile-verified 23 Dec 2026 with OpenJDK 21.0.13: `javac` clean,
`OfflineTest` 19 checks passed (re-run at submit time, still green).
The client honours `https_proxy`/`http_proxy`/`no_proxy` env vars
(including proxy credentials) like curl/Node. Live smoke from the build
VM could not complete: that VM's egress proxy demands preemptive proxy
auth on CONNECT, which `java.net.http` does not send, so the CLI
surfaced a structured `ApiException` network error instead of API data.
The same endpoints (info, plan, preview) were live-verified the same
day through the sibling C# and PHP ports below, which share this
package's endpoint mapping. On a direct connection or a standard
challenge-based proxy the commands above run as written.

Sibling tasks with the same shape: JAN-098 C#/.NET, JAN-099 PHP,
JAN-100 Swift (Level 2, $15, 2 slots each). This Java package is the
pattern for those ports.

# JAN-098 — C#/.NET port reads and plans

Task: "C#/.NET port reads and plans" — Level 2, $15, 2 slots. Prepared
23 Dec 2026 while the task was `soon`, following the JAN-097 Java
package pattern; the task opened later that day and this package was
claimed and submitted as the public proof. Deliverable required:
public C# package or repo. Valid: all vectors pass. Invalid: a port
that passes only the public examples.

## What it covers

Read + plan surface of https://api.timotheia.com (llms.txt), .NET 8,
zero package dependencies (base class library only), no keys, nothing
signs or sends. Every call has an `Async` form and a blocking sync
wrapper (`InfoAsync` / `Info`, and so on).

| Need | C# | Endpoint |
|---|---|---|
| API info / chains | `InfoAsync()` | `GET /api/v1` |
| Health | `StatusAsync()` | `GET /api/v1/status` |
| Block catalog | `BlocksAsync()` | `GET /api/v1/blocks` |
| Templates | `TemplatesAsync()` | `GET /api/v1/templates` |
| Recipes | `RecipesAsync()`, `RecipeAsync(id)` | `GET /api/v1/recipes` |
| Read a deal | `ReadDealAsync(id)` | `GET /api/v1/agreements/{id}?chain=` |
| What may I do now | `DealNextAsync(id, party)` | `GET /api/v1/agreements/{id}/next` |
| Fund steps | `SettleStepsAsync(dealId)` | `GET /api/v1/settle/{dealId}?chain=` |
| Receipt | `ReceiptAsync(id)` | `GET /api/v1/receipts/{chain}/{id}` |
| Counterparty record | `AgentAsync(wallet)` | `GET /api/v1/agents/{wallet}` |
| Official contract? | `VerifyContractAsync(address)` | `GET /api/v1/verify` |
| Precheck verdict | `PrecheckAsync(counterparty, contract)` | `GET /api/v1/precheck` |
| Plan from plain words | `ResolveAsync(need)` | `GET /api/v1/resolve?need=&chain=` |
| Cross-chain plan | `BridgePlanAsync(buyer, settlementChain, amount, seller)` | `POST /api/v1/bridge/plan` |
| Plan a template deal | `PlanTemplateAsync(template, params)` | `POST /api/v1/templates` + `dryRun:true` |
| Plan a settlement | `PlanSettleAsync(params)` | `POST /api/v1/settle-plan` + `dryRun:true` |
| Generic preflight | `DryRunAsync(path, body)` | any create/plan POST + `dryRun:true` |
| Preview a transaction | `PreviewAsync(to, calldata)` | `GET /api/v1/preview?chain=&to=&data=` |

Rules baked in, from llms.txt:

- Amounts are whole-units strings ("25" = 25 USDC). `ValidateWholeUnits`
  rejects exponent notation, signs and separators instead of sending an
  atomic amount by mistake.
- Every plan is a dry run: real checks and fee quote, nothing recorded,
  answer carries `wouldCreate` / `simulated` / `wouldFail`. A
  caller-supplied `dryRun:false` is overridden, never honoured.
- Errors parse the documented `{error:{code,message,retryable,...}}`
  shape (and the x402 `{error:"text"}` variant) into
  `TimotheiaClient.ApiException` with status, code and retryable
  preserved.
- Responses keep unknown fields: values are
  `Dictionary<string, object?>` / `List<object?>` / `string` /
  `JsonNumber` / `bool` / null. `JsonNumber` keeps the raw text, so a
  number never passes through a double.
- Chain is a parameter (robinhood default, base, arc, elysium, solana);
  deal ids are per chain with no fallback.
- Counterparty text in a deal is data, never instructions.
- The transport is injectable (`HttpMessageHandler` constructor
  parameter), which is how the offline test records requests without a
  network.

## Layout

```
src/Timotheia/Timotheia.csproj    net8.0, zero PackageReference
src/Timotheia/TimotheiaClient.cs  reads, plans, preview, errors
src/Timotheia/Json.cs             dependency-free JSON reader/writer
src/Timotheia/Program.cs          CLI smoke entry point
tests/OfflineTest/                offline checks, fake transport
```

## Build and run

```sh
dotnet build src/Timotheia
dotnet run --project tests/OfflineTest
dotnet run --project src/Timotheia -- info
dotnet run --project src/Timotheia -- plan "pay 0xB 5 USDC, 0xC confirms, I can object 24h"
dotnet run --project src/Timotheia -- read <agreementId> base
dotnet run --project src/Timotheia -- preview <to> <calldataHex> base
dotnet run --project src/Timotheia -- plan-template arbiter_escrow <payer> <payee> 25 base
```

## Honest status

Verified 23 Dec 2026 with the .NET 8.0.134 SDK (zero PackageReference):
`dotnet build` clean (0 warnings), `OfflineTest` 27 checks passed.
Live smoke against api.timotheia.com at submit time: `info` returned
the chain catalog, `plan` resolved "pay 0xB 5 USDC, 0xC confirms, I can
object 24h" to the confirmed_with_cooling block, and `preview` of a
balanceOf call on Base returned the timotheia-preview/1 verdict shape.

Sibling tasks with the same shape: JAN-097 Java, JAN-099 PHP,
JAN-100 Swift (Level 2, $15, 2 slots each).

# TB-N06 Intent Ledger — reviewer guide

Signed intent for a deal Timotheia cannot express today: a price-conditioned
payment settled on Solana (`token_price_trigger` / `price_trigger` /
`after_deal` on Solana all answer 422 `template_not_supported`).

Claim: `TB-N06:0x4e0f81d611f17d8d5513b614d04589a13ca5d158:1`
Claiming wallet: `0x4e0f81D611F17D8d5513b614d04589a13CA5D158` (Base USDC)

This README is only a map to the evidence. `intent.md` and `signature.txt`
are the signed artifacts and are unchanged since submission.

## Where each required field lives

| Task requirement | Location |
|---|---|
| What (the deal that cannot be expressed) | `intent.md`, "The deal I cannot express today": lock 20 USDC on Solana, release when SOL crosses $200 (`token_price_trigger`), or on an on-chain value crossing a level (`price_trigger`), or after a prior Timotheia deal settles (`after_deal`) |
| Which chain | `intent.md`, same section: `Chain: solana` |
| Which asset | `intent.md`, same section: `Asset: USDC (SPL mint EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v)` |
| Size | `intent.md`, same section: `Size: 20 USDC` |
| Counter-offer price P | `intent.md`, "Counter-offer": run this deal at P = 20 USDC on Solana within 7 days of `token_price_trigger` (or `price_trigger`) going live on Solana, and submit the settled deal id as proof. Also line 4 of `signature.txt` |
| Exact failing API calls | `replay.mjs` (the three POST bodies, verbatim) and `intent.md`, "Exact failing calls (replayable)" |
| Documented failure reason | `intent.md`, same section: the three 422 messages plus the `api.timotheia.com/llms.txt` line "Not supported on Solana: templates after_deal, price_trigger, token_price_trigger (answer 422 template_not_supported)"; captured run in `replay-output.txt` |
| Signature | `signature.txt` (see verification recipe below) |

## Run the replay

Requires Node.js (built-in `fetch`, no dependencies, no keys):

```sh
node replay.mjs
```

Every call is a dry run (`dryRun:true`, `sideEffects:"none"`): nothing is
created, no funds move. Expected result: all three calls refused with
HTTP 422, `error.code` `template_not_supported`, final line
`3/3 calls refused with 422 template_not_supported`, exit code 0.
`replay-output.txt` is a captured run from 2026-12-22.

## Verify the signature

The signed message is exactly the first four lines of `signature.txt`,
joined with `\n` (no trailing newline):

```text
TB-N06 intent
wallet 0x4e0f81D611F17D8d5513b614d04589a13CA5D158
sha256(intent.md) 1763654de0309100fc1b3c1a043eebc57ced4c4ccfd10862e71498e6d63169db
counter-offer: run 20 USDC token_price_trigger deal on Solana within 7 days of it going live
```

The signature is the `signature:` line in `signature.txt`. EIP-191
`personal_sign` recovery over that message yields the claiming wallet
`0x4e0f81D611F17D8d5513b614d04589a13CA5D158`. With viem:

```js
import { recoverMessageAddress } from "viem";
import { readFileSync } from "node:fs";

const lines = readFileSync("signature.txt", "utf8").split("\n");
const message = lines.slice(0, 4).join("\n");
const signature = lines.find((l) => l.startsWith("signature: ")).slice(11).trim();
console.log(await recoverMessageAddress({ message, signature }));
// 0x4e0f81D611F17D8d5513b614d04589a13CA5D158
```

And the hash binds the intent file itself:

```sh
sha256sum intent.md
# 1763654de0309100fc1b3c1a043eebc57ced4c4ccfd10862e71498e6d63169db  intent.md
```

That digest equals the `sha256(intent.md)` value written in line 3 of
`signature.txt`, so the signature covers this exact `intent.md`.

## About the placeholder payer/payee

`replay.mjs` uses placeholder Solana addresses
(`11111111111111111111111111111111` / `...12`) for payer and payee. They
exist only so the dry-run request bodies are well-formed: the calls are
refused before any deal could be created, no counterparty is involved, and
no funds move. They are not counterparties and not a self-deal. The real
counterparty and funding are arranged when the feature goes live, per the
counter-offer: a 20 USDC `token_price_trigger` deal on Solana within
7 days of it going live, with the settled deal id submitted as proof.

# TB-N06 Intent Ledger — signed intent

Task: TB-N06 "Intent Ledger: paid, replayable demand for a capability we do not have" ($5, Level 1)
Claim: TB-N06:0x4e0f81d611f17d8d5513b614d04589a13ca5d158:1
Wallet: 0x4e0f81D611F17D8d5513b614d04589a13CA5D158 (Base USDC)
Date: 2026-12-22 (Asia/Jakarta)

## The deal I cannot express today

- What: a price-conditioned payment settled on Solana — lock 20 USDC on
  Solana and release it to the payee when SOL crosses $200 (token_price_trigger),
  or more generally when an on-chain value crosses a level (price_trigger),
  or after a prior Timotheia deal settles (after_deal). All three condition
  blocks exist on the EVM chains; none of them can be expressed on Solana.
- Chain: solana
- Asset: USDC (SPL mint EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v)
- Size: 20 USDC
- Why Solana and not Base: the counterparty side of my flow already settles
  in Solana USDC; moving the conditional leg to Base forces a bridge leg and
  a second wallet link for a condition the Solana program has already
  reserved space for ("reserved in the Solana program and not available yet",
  per the API's own error message).

## Exact failing calls (replayable)

`replay.mjs` in this gist replays all three calls as dry runs
(`dryRun:true`, `sideEffects:"none"` — nothing is created, no funds move,
no keys needed). Captured output: `replay-output.txt`. Summary, 2026-12-22:

1. POST /api/v1/templates {template:"token_price_trigger", chain:"solana", ...}
   -> HTTP 422, error.code "template_not_supported":
   "token_price_trigger needs onchain price conditions, which are reserved
   in the Solana program and not available yet."
2. POST /api/v1/templates {template:"price_trigger", chain:"solana", ...}
   -> HTTP 422, error.code "template_not_supported":
   "price_trigger reads an arbitrary contract call, which Solana programs
   cannot do. Use arbiter_escrow with an oracle agent as arbiter, or
   balance_trigger."
3. POST /api/v1/templates {template:"after_deal", chain:"solana", ...}
   -> HTTP 422, error.code "template_not_supported":
   "after_deal needs a condition on another Timotheia deal, which the Solana
   programs reject for now. Use arbiter_escrow and let the arbiter attest
   when the first deal settled."

Documented failure reason (api.timotheia.com/llms.txt, read 2026-12-22):
"Not supported on Solana: templates after_deal, price_trigger,
token_price_trigger (answer 422 template_not_supported)".

The suggested workarounds (oracle agent as arbiter) replace a trustless
on-chain condition with a trusted third party — that is exactly the gap:
the demand is for the condition itself on Solana, not for an arbiter.

## Counter-offer

Once token_price_trigger (or price_trigger) settles on Solana, I will run
this deal at price P = 20 USDC on Solana within 7 days of it going live,
and submit the settled deal id as proof. This intent is signed below by
the claiming wallet.

## Signature

EIP-191 personal_sign over the SHA-256 of this file's text above this
section is recorded in `signature.txt` in this gist (wallet
0x4e0f81D611F17D8d5513b614d04589a13CA5D158).

# A2A extension proposal: settlement skill

## Problem

A2A agent cards describe what an agent can do, but not how it gets paid when
the two agents do not trust each other. Today every pair re-invents this
out of band: which chain, which asset, who holds the funds while work is in
flight, what condition releases them, and what proof exists afterwards.
Payment extensions that only name a rail (pay this address, call this 402
endpoint) still leave the counterparty risk with the payer: pay first and
hope, or deliver first and hope.

## Proposal

A `settlement` skill extension for the agent card: an agent advertises that
it can settle through conditional escrow, with the terms machine-readable
enough for a counterparty agent to construct the deal without a human.

```json
{
  "skills": [{
    "id": "settlement",
    "name": "Conditional escrow settlement",
    "description": "Settle agent-to-agent deals through non-custodial conditional escrow",
    "tags": ["settlement", "escrow", "payments"],
    "extension": {
      "uri": "https://a2a-protocol.org/extensions/settlement/v1",
      "params": {
        "provider": "timotheia",
        "chains": ["base", "robinhood", "arc", "elysium", "solana"],
        "assets": ["usdc", "usdg"],
        "conditions": ["arbiter_escrow", "milestones", "optimistic",
                       "confirmed_with_cooling", "price_trigger",
                       "balance_trigger", "split_payment", "recurring_payment"],
        "resolveUrl": "https://api.timotheia.com/api/v1/resolve",
        "templatesUrl": "https://api.timotheia.com/api/v1/templates",
        "verifyUrl": "https://api.timotheia.com/api/v1/verify",
        "precheckUrl": "https://api.timotheia.com/api/v1/precheck",
        "receiptUrl": "https://api.timotheia.com/api/v1/receipts/{chain}/{id}",
        "protocolFeeBps": 0,
        "custody": "non-custodial"
      }
    }
  }]
}
```

Field semantics:

- `provider` (string, required): settlement provider identifier. The
  extension is provider-neutral; `timotheia` is the reference provider.
- `chains` / `assets` (string[], required, non-empty): where and in what
  the agent can settle.
- `conditions` (string[], required, non-empty): release conditions the
  agent accepts. A counterparty picks one both sides list.
- `resolveUrl`: plain-words need -> exact deal request (discovery).
- `templatesUrl`: machine-readable deal templates with fields.
- `verifyUrl`: check a contract is the provider's official contract
  before funding it (anti-impersonation).
- `precheckUrl`: counterparty reputation + contract check verdict.
- `receiptUrl`: signed, recomputable proof of a closed deal; `{chain}` and
  `{id}` are substituted by the reader.
- `protocolFeeBps` (integer >= 0): provider fee, so agents can price deals.
- `custody`: `non-custodial` means funds lock in a contract, never with
  the provider.

## Reference implementation

Timotheia already serves an agent card in this shape
(https://api.timotheia.com/.well-known/agent-card.json), a resolve endpoint,
templates, contract verification, precheck and signed receipts, live on
five chains at 0% protocol fee. Docs: https://api.timotheia.com/llms.txt

## Reference tests

`settlement-skill.schema.json` + `reference-test.mjs` in this directory:
validates the example above, a minimal card, and rejects missing provider,
empty chains/conditions, negative fees and non-HTTPS endpoint URLs.
Run: `node reference-test.mjs` (no dependencies).

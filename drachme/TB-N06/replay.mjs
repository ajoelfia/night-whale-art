// TB-N06 Intent Ledger replay — Timotheia Drachme task TB-N06.
// Shows a deal Timotheia cannot express today: a price-conditioned payment
// settled on Solana. Every call is a dry run (dryRun:true, sideEffects:"none"):
// nothing is created, no funds move, no keys are needed.
// Run: node replay.mjs
const API = "https://api.timotheia.com";

// Placeholder Solana addresses for the dry run only — no deal is created and
// these are not counterparties. USDC mint on Solana is a real public address.
const PAYER = "11111111111111111111111111111111";
const PAYEE = "11111111111111111111111111111112";
const USDC_SOLANA = "EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v";

const calls = [
  {
    name: "token_price_trigger on Solana (pay 20 USDC when SOL crosses $200)",
    body: {
      template: "token_price_trigger", chain: "solana", dryRun: true,
      payer: PAYER, payee: PAYEE, asset: "usdc", amount: "20",
      token: USDC_SOLANA, op: "above", price: "200", priceIn: "usd",
      terms: "TB-N06 intent replay: pay 20 USDC on Solana when SOL crosses 200 USD",
    },
  },
  {
    name: "price_trigger on Solana (pay 20 USDC when an on-chain value crosses a level)",
    body: {
      template: "price_trigger", chain: "solana", dryRun: true,
      payer: PAYER, payee: PAYEE, asset: "usdc", amount: "20",
      target: USDC_SOLANA, data: "0x", op: "gte", value: "200",
      terms: "TB-N06 intent replay: pay 20 USDC on Solana on a price condition",
    },
  },
  {
    name: "after_deal on Solana (pay 20 USDC after another deal settles)",
    body: {
      template: "after_deal", chain: "solana", dryRun: true,
      payer: PAYER, payee: PAYEE, asset: "usdc", amount: "20",
      dealId: "0",
      terms: "TB-N06 intent replay: pay 20 USDC on Solana after a prior deal settles",
    },
  },
];

let failures = 0;
for (const c of calls) {
  const r = await fetch(`${API}/api/v1/templates`, {
    method: "POST",
    headers: { "content-type": "application/json" },
    body: JSON.stringify(c.body),
  });
  const j = await r.json().catch(() => null);
  const code = j?.error?.code ?? "(none)";
  console.log(`\n=== ${c.name}`);
  console.log(`POST /api/v1/templates -> HTTP ${r.status}, error.code=${code}, dryRun=${j?.dryRun}, sideEffects=${j?.sideEffects}`);
  console.log(`message: ${j?.error?.message ?? JSON.stringify(j).slice(0, 300)}`);
  if (r.status === 422 && code === "template_not_supported") failures++;
}
console.log(`\n${failures}/${calls.length} calls refused with 422 template_not_supported — the capability does not exist on Solana today.`);
process.exit(failures === calls.length ? 0 : 1);

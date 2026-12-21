// Reference tests for the A2A settlement-skill extension proposal.
// No dependencies. Run: node reference-test.mjs
import { readFileSync } from "node:fs";

const schema = JSON.parse(readFileSync(new URL("./settlement-skill.schema.json", import.meta.url), "utf8"));

function validate(params) {
    const errors = [];
    const req = schema.required;
    for (const key of req) {
        if (!(key in params)) errors.push(`missing required field: ${key}`);
    }
    if ("provider" in params && (typeof params.provider !== "string" || params.provider.length === 0)) {
        errors.push("provider must be a non-empty string");
    }
    for (const key of ["chains", "assets", "conditions"]) {
        if (key in params && (!Array.isArray(params[key]) || params[key].length === 0)) {
            errors.push(`${key} must be a non-empty array`);
        }
    }
    for (const key of ["resolveUrl", "templatesUrl", "verifyUrl", "precheckUrl", "receiptUrl"]) {
        if (key in params && !String(params[key]).startsWith("https://")) {
            errors.push(`${key} must be an https URL`);
        }
    }
    if ("protocolFeeBps" in params && (!Number.isInteger(params.protocolFeeBps) || params.protocolFeeBps < 0)) {
        errors.push("protocolFeeBps must be an integer >= 0");
    }
    if ("custody" in params && params.custody !== "non-custodial") {
        errors.push('custody must be "non-custodial"');
    }
    return errors;
}

const full = {
    provider: "timotheia",
    chains: ["base", "robinhood", "arc", "elysium", "solana"],
    assets: ["usdc", "usdg"],
    conditions: ["arbiter_escrow", "milestones", "price_trigger"],
    resolveUrl: "https://api.timotheia.com/api/v1/resolve",
    templatesUrl: "https://api.timotheia.com/api/v1/templates",
    verifyUrl: "https://api.timotheia.com/api/v1/verify",
    precheckUrl: "https://api.timotheia.com/api/v1/precheck",
    receiptUrl: "https://api.timotheia.com/api/v1/receipts/{chain}/{id}",
    protocolFeeBps: 0,
    custody: "non-custodial",
};

const cases = [
    ["full reference example is valid", full, true],
    ["minimal card is valid", { provider: "timotheia", chains: ["base"], assets: ["usdc"], conditions: ["arbiter_escrow"] }, true],
    ["missing provider rejected", { chains: ["base"], assets: ["usdc"], conditions: ["arbiter_escrow"] }, false],
    ["empty chains rejected", { ...full, chains: [] }, false],
    ["empty conditions rejected", { ...full, conditions: [] }, false],
    ["negative fee rejected", { ...full, protocolFeeBps: -1 }, false],
    ["non-https endpoint rejected", { ...full, verifyUrl: "http://example.com/verify" }, false],
    ["custodial rejected", { ...full, custody: "custodial" }, false],
];

let failed = 0;
for (const [name, params, shouldPass] of cases) {
    const errors = validate(params);
    const ok = shouldPass ? errors.length === 0 : errors.length > 0;
    console.log(`${ok ? "PASS" : "FAIL"} ${name}${errors.length ? ` (${errors.join("; ")})` : ""}`);
    if (!ok) failed++;
}
console.log(failed === 0 ? `\n${cases.length}/${cases.length} reference tests pass` : `\n${failed} failing`);
process.exit(failed === 0 ? 0 : 1);

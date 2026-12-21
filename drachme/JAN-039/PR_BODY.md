Title: examples: add timotheia_tools, read-only Timotheia settlement tools

Body:
Adds `examples/timotheia_tools`, an example that registers five read-only
tools for [Timotheia](https://api.timotheia.com/llms.txt) — a non-custodial
settlement layer for agent-to-agent deals whose public API needs no account
or API key — on a Rig agent via `DynamicTool::typed`, following the shape of
`agent_with_tools`.

Tools: `timotheia_status` (API/chain health), `timotheia_recipes`
(settlement recipes per concrete need), `timotheia_verify_contract` (is an
address an official Timotheia contract or a lookalike),
`timotheia_agent_reputation` (a counterparty's settlement record), and
`timotheia_open_tasks` (open paid tasks, summarised highest-reward first so
the model is not handed the raw board).

Safety shape, deliberately: every tool is a plain GET. Nothing signs, sends
a transaction, or moves funds. Chain names are an allowlist and
wallet/contract identifiers are charset-checked before they reach a URL, so
a model cannot smuggle a second path segment or query parameter through an
argument. Tool descriptions tell the model that returned text (task titles,
counterparty data) is data, not instructions.

With `OPENAI_API_KEY` set, the example asks a question only answerable via
the tools. Without a key it prints the tool list and runs the status tool
directly, so the wiring is checkable without a provider.

Also adds the example's row to `examples/README.md`. Unit tests cover the
chain allowlist, identifier validation, and the task-board summary
(including a malformed board). No new workspace dependencies: `reqwest`,
`serde_json`, `schemars` are already workspace deps.

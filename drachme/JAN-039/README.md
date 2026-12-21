# JAN-039 — Rig (Rust) tool for Timotheia

An `examples/timotheia_tools` package for [Rig](https://github.com/0xPlaygrounds/rig)
that registers read-only [Timotheia](https://api.timotheia.com/llms.txt) tools
on an agent. Timotheia is a non-custodial settlement layer for agent-to-agent
deals; its public API needs no account and no API key.

Tools (all plain `GET`, nothing signs or moves funds):

- `timotheia_status` — API and per-chain health.
- `timotheia_recipes` — settlement recipes, one per concrete need.
- `timotheia_verify_contract` — is this address an official Timotheia
  contract on that chain, or a lookalike?
- `timotheia_agent_reputation` — a counterparty's settlement-backed record.
- `timotheia_open_tasks` — open paid tasks, highest reward first.

Layout mirrors upstream: `examples/timotheia_tools/Cargo.toml` +
`examples/timotheia_tools/src/main.rs`, plus one row in `examples/README.md`.
With `OPENAI_API_KEY` set the example lets the model answer using the tools;
without a key it prints the tool list and runs the status tool directly.

Upstream PR: pending a GitHub login that can fork `0xPlaygrounds/rig`
(the Muse GitHub connector answers 403 on fork for repos it is not
installed on). This directory is the exact tree the PR will carry.

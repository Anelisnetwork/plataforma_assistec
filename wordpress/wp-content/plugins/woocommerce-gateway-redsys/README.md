# WooCommerce Redsys Gateway

WooCommerce payment gateway plugin for **Redsys**, the Spanish bank
acquiring network. Ships with support for the standard checkout, Bizum,
direct debit, Apple Pay and Google Pay, plus three agent-facing
protocols on a single tab:

- **ACP** — Agentic Commerce Protocol (OpenAI / Stripe).
- **UCP** — Universal Commerce Protocol (NRF 2026).
- **A2A** — Agent2Agent Protocol.

The WordPress-flavoured user-facing readme lives in
[`readme.txt`](readme.txt). This file is the developer entry point.

## A2A (Agent2Agent)

A2A lets an authenticated AI agent or backend client drive payments on
the store through a JSON-RPC surface, using the same Redsys gateway
underneath as a normal checkout. It is **opt-in** — disabled by default
on every install — and lives entirely behind the `Redsys Advanced →
Agentic Commerce → A2A` admin tab.

Documentation:

| Topic | File |
| --- | --- |
| Overview, enabling, discovery | [docs/A2A.md](docs/A2A.md) |
| Skills, schemas, scopes | [docs/A2A-skills.md](docs/A2A-skills.md) |
| OAuth + sandbox bearer + rate limits | [docs/A2A-auth.md](docs/A2A-auth.md) |
| SSE stream + push notifications | [docs/A2A-webhooks.md](docs/A2A-webhooks.md) |
| Errors + diagnosis | [docs/A2A-troubleshooting.md](docs/A2A-troubleshooting.md) |
| Reference client | [examples/python-client/](examples/python-client/) |

Code layout under `classes/a2a/`:

- `class-redsys-a2a-bootstrap.php` — initialises every subsystem.
- `class-redsys-a2a-agent-card.php` — Agent Card builder.
- `class-redsys-a2a-rest-controller.php` — REST routes.
- `class-redsys-a2a-auth.php` — four-gate chain (authn → scope → IP →
  hours → rate).
- `class-redsys-a2a-jsonrpc-handler.php` — dispatcher.
- `class-redsys-a2a-task-store.php`, `class-redsys-a2a-task-state-machine.php` —
  task persistence + transitions.
- `class-redsys-a2a-sse-stream.php` — Server-Sent Events.
- `class-redsys-a2a-push-dispatcher.php` — signed outbound push +
  retries.
- `class-redsys-a2a-redsys-bridge.php` — bridges A2A onto the
  gateway's real provisioning / capture / refund / token-charge
  paths.
- `skills/` — one class per skill.
- `admin/` — admin tab + sensitive-op confirmer.

JSON Schemas the dispatcher enforces are under
[`includes/a2a/schemas/`](includes/a2a/schemas/).

## Testing

PHPUnit, **local only — no CI** (the project's documented stance).

```bash
composer install
vendor/bin/phpunit --no-coverage tests/a2a/ tests/ucp/
```

Expect 17 pre-existing errors caused by an undefined
`WCRed_Mock::get_redsys_transient()` in cross-protocol tests; those
are documented and not regressions. The full suite has 400 pre-existing
errors + 18 pre-existing failures — same caveat.

## License

GPL-2.0-or-later, same as WordPress.

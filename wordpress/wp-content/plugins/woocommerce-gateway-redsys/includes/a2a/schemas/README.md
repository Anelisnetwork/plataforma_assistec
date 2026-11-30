# A2A JSON Schemas (vendored)

This directory contains the JSON Schema definitions used to validate the Agent Card and JSON-RPC payloads exposed by the A2A subsystem.

## Files

- **`a2a-v1.schema.json`** — Upstream A2A v1 schema bundle. Canonical source of truth for all A2A protocol types (AgentCard, AgentSkill, AgentCapabilities, JSON-RPC envelopes, etc.). Pulled verbatim from the official A2A docs site.
- **`agent-card.v1.schema.json`** — Convenience wrapper that `$ref`s the `Agent Card` definition inside the bundle. Use this when you only need to validate an Agent Card document and do not want to know the bundle's internal pointer.
- **Skill schemas** (`skill-*.schema.json`) — Local strict schemas for the input/output of each individual A2A skill exposed by this plugin. Authored here.

## Upstream source

- Repository: https://github.com/a2aproject/A2A
- Bundle URL (regenerated on each docs build): https://a2a-protocol.org/latest/spec/a2a.json
- Upstream notes the bundle as "Non-normative JSON Schema bundle extracted from proto definitions". The proto file (`specification/a2a.proto` in the upstream repo) is the actual source of truth.

## Refresh procedure

When the A2A spec evolves, refresh the bundle with:

```bash
curl -fsSL "https://a2a-protocol.org/latest/spec/a2a.json" \
  -o includes/a2a/schemas/a2a-v1.schema.json
```

Then re-run the A2A test suite (`tests/a2a/`) — `AgentCardSchemaTest` and friends will surface any breaking change.

## License

The schema is published by the A2A Project under the same license as the upstream repository (Apache-2.0). See https://github.com/a2aproject/A2A/blob/main/LICENSE.

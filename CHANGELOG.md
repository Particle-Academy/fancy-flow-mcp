# Changelog

Notable changes to `particle-academy/fancy-flow-mcp`.

**BREAKING** marks anything that can stop working on upgrade. This package is
pre-1.0, so breaking changes land in MINOR releases — read those entries before
upgrading.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

---

## [Unreleased]

## [0.7.0] - 2026-12-26

### Changed

- **BREAKING:** Laravel 13 is the minimum; an app on Laravel 12 or older can no longer install this; upgrade Laravel. On Laravel 13, do nothing.
- Declares `illuminate/contracts` ^13.0 and `illuminate/support` ^13.0, which `src/` already used (they previously arrived only through `laravel/mcp`). README and `AGENTS.md` now say Laravel 13+.
- Rebranded the display name to Fancy Dev Kit (README and package description). Package names, the npm scope, URLs and the `fancy-ui` MCP id are unchanged.
- **Docs:** `AGENTS.md` added: the guide to using this package (install, its entries on the Fancy MCP catalog server, API essentials, traps). `CONTRIBUTING.md` added for the contributor notes, with `CLAUDE.md` as a symlink to it. The README points to the MCP server and to `AGENTS.md`. No code changed; nothing to do.
- CI: re-pin org third-party allowlist to 2614224
- Tests moved to Pest 5; `orchestra/testbench` and `phpunit/phpunit` removed from `require-dev`. The Feature suite boots a hand-built Laravel app (`tests/TestCase.php`). `laravel/framework` is now a direct dev dependency, under the integration-framework carve-out (it used to arrive through testbench). No runtime change; nothing to do.

### Fixed

- **`run_workflow` no longer teaches agents a path that only works in its own test
  run.** It described `initial_inputs` as "node id then port", so an agent could seed
  `{"webhook-1": {"out": {...}}}`, see `{{ in.out.id }}` work, and ship a workflow
  that reads nothing from a real request. The description now asks for the fields a
  real start sends, and the reply carries a `warnings` entry when a seed is wrapped in
  `out`. The run and its outputs are unchanged. Nothing to do; an agent that already
  built a workflow with `{{ in.out.<field> }}` after a trigger should use
  `{{ in.<field> }}`.

### Security

- **BREAKING:** `laravel/mcp` 1.2.1 is the minimum (was 0.9). Every older version has a
  published advisory in its MCP client: GHSA-xm6v-m5jf-fqcc, GHSA-m25c-38v7-94p8 or
  GHSA-mx2h-h55v-pm44. This package runs a server and does not use that client.
  **What to do:** if your app is on `laravel/mcp` 0.9, or 1.x before 1.2.1, run
  `composer update particle-academy/fancy-flow-mcp laravel/mcp`. Otherwise, nothing.

## [0.6.0] - 2026-11-04

### Changed

- **The authoring core moved to `fancy-flow-php`**, as `FancyFlow\Authoring\*`
  (`FlowAuthoring`, `DraftWorkflow`, `PortResolver`, `FlowAuthoringException`), so there
  is one copy of validation for every surface. This package stays the MCP server on top
  of it. Requires `fancy-flow-php` `>=0.66`.

  **What a consumer must DO:** nothing. Every tool keeps its name, schema and replies,
  and the old `FancyFlow\Mcp\Support\*` names are aliases of the same classes, including
  the container binding. `validate_workflow` now also lists a template naming a field its
  upstream step does not declare, under `warnings`, because the importer reports it. `ok`
  does not change.

## 0.5.0 — 2026-10-19

### Added

- **`laravel/mcp` 1.0 is supported.** The requirement is now
  `laravel/mcp: ^0.9|^1.0` (was `^0.9`), so a host can take laravel/mcp 1.x
  alongside this package. Fixes #1.

  **What you must do:** nothing to keep working — 0.9 is still in the range and
  this is a widen, so the version you already have still resolves. To move to
  laravel/mcp 1.x, require `laravel/mcp: ^1.0` in your app and run
  `composer update laravel/mcp -W`. This package needed no code changes for 1.0:
  it only defines `Server`, `Tool` and `Resource` classes, which laravel/mcp's
  upgrade guide lists as unaffected. What 1.0 changes is on YOUR side of the
  wire: `Mcp::web(...)` routes now require the `MCP-Protocol-Version` /
  `Mcp-Method` / `Mcp-Name` headers from 2026-07-28 clients (legacy `initialize`
  clients are exempt), and `Request::sessionId()` is gone. Read laravel/mcp's
  `UPGRADE.md` if your app tests its MCP endpoint over HTTP.

### Changed

- **CI tests both `laravel/mcp` lines.** The test matrix gained a
  `laravel/mcp` axis (`0.9.*` and `1.*`), because a plain `composer update`
  only resolves the newest and would leave the 0.9 half of the range untested.
  Verified locally before release: 48 passed on 1.0.2 and on 0.9.6.

- **The tag workflow is now `.github/workflows/publish.yml`, named `Publish`**
  (it was `release-gate.yml`, "Release gate"). Every Particle-Academy package
  publishes from that file under that name. What it does is unchanged: on a
  `v*` tag it checks that `CHANGELOG.md` has an entry for the version and that
  the entry is the newest one. Packagist syncs from the tag and never reads the
  workflow file, so nothing about how a release reaches Composer changes.

  **What you must do:** nothing. Only a script that looks runs up by the old
  file (`gh run list --workflow=release-gate.yml`) needs `publish.yml` instead.

### Fixed

- **The MCP server advertised 0.1.0 while the package shipped as 0.4.0.** `#[Version]` goes out in the `serverInfo` of every `initialize` response, so every agent that completed a handshake was told a version three minor releases stale. A PHP attribute argument must be a constant expression, so it now names a class constant that `VersionIsSingleSourcedTest` pins to the newest changelog entry — and a second assertion checks the attribute actually uses it, since a correct constant with a stale attribute would still lie.

## 0.4.0 — 2026-08-26

### Changed

- **Floor raised to `fancy-flow-php` >=0.48**, which refuses a graph containing
  a node that cannot take part in it. Two shapes an agent authoring iteratively
  produces, both of which used to validate clean and then run doing nothing:

  - a **floating node** — no inbound and no outbound edge. It is not skipped; a
    node with no incoming edge is a root, so the engine runs it, disconnected.
  - an **edge whose source is a terminal node** (`output`, `log`). The
    downstream node still runs, with its input resolving to `""`.

  `note` may float, so an agent can annotate what it built.

  **The likeliest way to hit this is `remove_node`**, which cascades a node's
  edges — deleting one from the middle of a chain strands both its neighbours.
  That case now fails `validate_workflow` instead of passing it.

### Added

- Tests asserting the refusal REACHES AN AGENT, through `validate_workflow` and
  `run_workflow` rather than only through the engine's own importer. A separate
  claim from "the engine produces the error", and the one worth pinning here.

  These also record where the terminator edge is actually caught: **`connect_nodes`
  already refuses to create it** (a terminal kind publishes no source port), so
  validation is the second line, for a graph that arrived as JSON rather than
  through the tools.

### What a consumer must do

Nothing, unless a graph you author already contains a stray node — in which case
`validate_workflow` now tells you which one, by id, and `run_workflow` declines
until it is wired or deleted. Mid-build drafts are unaffected: `validate` runs
only when you call it, never after each `add_node`.

---

## 0.3.1 — 2026-08-26

### Fixed

- **`describe_node_kind` and the ENGINE disagreed about a config-derived node's
  ports**, and the engine was the one that got it wrong — so an agent that
  followed this server's advice had its graph flagged.

  This package derived a `switch_case`'s ports from its `cases` map (correctly
  offering a third case once three were configured), while the engine's
  undelivered-edge warning read only the kind's static declaration and reported
  that port as impossible. **The authoring API invited the edge and the runtime
  called it a mistake.**

  The derivation now lives once, in `fancy-flow-php`'s
  `Registry\PortResolution`, and this package calls it. Requires
  `fancy-flow-php >= 0.46`.

  What deliberately did NOT move: a TERMINAL kind declares an empty port list
  and nothing may connect from it — an authoring rule, kept here, because the
  engine legitimately answers differently (`activatedPorts` publishes `out` for
  such a node, a historical fallback so a chain through one is not silently
  cut). Two different questions; only the duplicated one was unified.

  Found by **flabs**, where an agent configured a third case through this server
  and the engine then failed the graph.

## 0.3.0 — 2026-08-26

### Added

- **The authoring catalogue now includes the HOST application's own node
  kinds.** `list_node_kinds`, `describe_node_kind` and — the one that matters —
  `connect_nodes` all see them.

  This is the difference between an MCP that can author your real workflows and
  one that can only author ours. A host whose graphs are built from `deal_list`,
  `document`, `response` or any org-scoped kind previously got a server that
  could not name them, let alone connect them.

  **Why `connect_nodes` is the point.** An edge naming a source port nothing
  publishes does not fail and does not warn — `collectInputs` binds a payload
  only when `"<sourceId>:<handle>"` exists, so the edge silently delivers
  NOTHING and the downstream template renders empty while being completely
  correct. Authoring through an API that knows the ports removes the string
  there is to get wrong — but only for kinds the API can see. The consumer who
  asked for this had misdiagnosed two filed issues off the back of that exact
  failure.

  **How to use it:** in a Laravel app, nothing. The service provider resolves
  the container's `NodeKindRegistry` — the same one `FlowRunner` uses — so kinds
  you register are picked up automatically. It is resolved lazily inside the
  binding, because a host registers its kinds in its own provider's `boot()`,
  which may run after ours. Outside Laravel, call
  `FlowAuthoring::withHostKinds($yourRegistry)`.

  Host kinds are **copied in**, not read by reference, so concurrent servers
  cannot clobber each other's catalogue. They are registered LAST and therefore
  win over a builtin of the same name: a host overriding a builtin means it, and
  showing the builtin instead would describe ports the run does not have.

  Requested by MOIC.

### Changed

- **`describe_node_kind` now RESOLVES what a kind emits instead of returning the
  serialisation marker.** `toArray()` writes `"dynamic"` for a config-dependent
  shape, because a Closure cannot cross a JSON manifest — and handing that to an
  authoring agent is useless in the place it matters most, since `llm_call` is
  the most-referenced kind there is and "dynamic" says nothing about whether
  `{{ in.text }}` will resolve.

  Here there is a live registry and a config, so the question can be answered.
  The reply carries `emits.fields`, `emits.relation`, `emits.expressionConfigKey`
  and `emits.configDependent` — the last so an agent knows the answer MOVES when
  it configures the node (an `llm_call` gains `data` the moment a
  `response_schema` is set, and an author who cached the first answer would be
  wrong about the second).

  `emits.note` spells out the difference between `fields: null` and `fields: []`,
  because a reply full of nulls invites exactly the reassuring misreading:
  **not-declared is UNKNOWN, not "emits nothing"**, and an agent must not refuse
  a reference on that basis.

  `describeKind()` takes an optional `$config`, so an existing node is described
  with its OWN configuration rather than the kind's defaults.

- Requires `particle-academy/fancy-flow-php >= 0.43`, and is tested against it.
  That release fixes the engine half of the same bug: host-registered kinds'
  output ports were invisible to `FlowRunner` too, so authoring a correct edge
  was necessary but not sufficient. **Take both or neither** — this package
  alone will happily author an edge the engine then refuses to route.

## [0.2.0] — 2026-08-07

### Changed

- **BREAKING — PHP 8.3 is no longer supported.** `require.php` moves from `^8.3` to `^8.4`.

  **What you must do:** on PHP 8.4 or newer, nothing. On 8.3, either upgrade PHP first or stay on the previous release — it keeps working and is unaffected by this.

- CI now tests PHP 8.4 only, instead of a matrix spanning versions this package no longer claims to support. A matrix that tests what the manifest forbids is worse than none — it reports green for a combination nobody can install.

### Why

These are the kit 0.5 platform floors. The suite was split across PHP 8.2 and 8.3 with the framework spanning 11–13, so no package could rely on anything newer than its weakest sibling. Every PHP package in the kit takes the same floors at once, so a consumer never has to resolve a mix.

Pre-1.0, so this lands in a MINOR. **No API changed, nothing was removed, nothing was renamed** — only what the package requires.


## [0.1.1] — 2026-07-28

### Changed

- Widened the `particle-academy/fancy-flow-php` requirement from `^0.8` to `>=0.8 <2.0`, so a sibling
  minor release is an upgrade and not a resolver conflict. **No action needed** —
  widening a range only adds candidates; the version you have today still resolves.

  A caret on a `0.x` range locks the MINOR, so every one of these pinned a
  sibling at whatever it happened to be on the day it was written, and each
  sibling release then read as a conflict to Composer/npm rather than an
  upgrade. Nothing in this package was using an API the newer minors removed
  — the range was the whole problem.

  This one was **already blocking**: the sibling had shipped past the cap,
  so installing the two together resolved to an old copy or refused
  outright. Nothing reported it, because a resolver quietly picking an older
  version looks exactly like success.

### Added

- Initial cut: a [`laravel/mcp`](https://github.com/laravel/mcp) server that lets
  an AI agent build [fancy-flow](https://github.com/Particle-Academy/fancy-flow)
  workflows headlessly, as a thin, deterministic wrapper over
  `particle-academy/fancy-flow-php` (no LLM calls — the connecting agent is the
  only intelligence).
- `FlowBuilderServer` — the MCP server, registered as a local (stdio) server out
  of the box and optionally as a web server, exposing:
  - **Discover** — `list_node_kinds`, `describe_node_kind`, and a
    `flow://node-kinds` resource carrying the full kind catalogue.
  - **Lifecycle** — `create_workflow`, `import_workflow`, `get_workflow`,
    `list_workflows`, `delete_workflow`.
  - **Author** — `add_node`, `configure_node` (schema-checked),
    `connect_nodes` (port-validated), `remove_node` (cascades edges),
    `remove_edge`.
  - **Finish** — `validate_workflow` (the authoritative `Workflow::import`
    check + host capability status), `export_workflow` (canonical WorkflowSchema
    v1 JSON), `run_workflow` (deterministic run with fancy-flow-php's default
    fake executors).
- `FlowAuthoring` — the framework-free authoring core. Reuses fancy-flow-php's
  `NodeKindRegistry` (kinds, config schema, defaults, config validation),
  `Workflow::import()`/`::export()` (whole-graph validation + canonical export),
  and `FlowRunner` (execution). Kinds are stored under their canonical
  namespaced ids, so an exported document matches what `<FlowEditor>` saves.
- `PortResolver` — connect-time port validation, the one piece of logic not in
  fancy-flow-php (import validates that edge endpoints exist, not that handles
  are real ports). Resolves dynamic ports from config for `llm_router` (routes +
  fallback), `switch_case` (cases + default), and `subflow` (stream mode).
- `DraftStore` with two implementations: `ArrayDraftStore` (in-process — a
  long-lived local server, and tests) and `CacheDraftStore` (a web server, where
  each request is cold). Selectable via `config/fancy-flow-mcp.php`.
- Pest suite (unit + feature) covering authoring, port resolution, and the full
  build-validate-export-run cycle through the real MCP tools.

### Notes

- Depends on `particle-academy/fancy-flow-php`, which is **not yet on Packagist**.
  Until it is, `composer.json` carries a local `path` repository pointing at
  `../fancy-flow-php`; on publish, drop that block and pin `^0.x` from Packagist.

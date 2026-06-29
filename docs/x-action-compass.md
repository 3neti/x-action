# X-ACTION COMPASS

## Mission

`3neti/x-action` is the workflow continuation / CTA infrastructure package for the x-change Settlement Operating System.

It answers:

```text
What can this actor do next?
```

It does not execute the business workflow itself.

## Current Slice

Wave 2B — x-action  
Phase 1 — Core Grammar plus authorized Phase 2 registry/resolver foundation  
Status: Complete  
Last updated: 2026-06-29

## Completed Work

- Created independent package scaffold at `/Users/rli/PhpstormProjects/packages/x-action`.
- Added Composer metadata for `3neti/x-action`.
- Added Laravel package auto-discovery for `LBHurtado\XAction\XActionServiceProvider`.
- Added `spatie/laravel-data` as the DTO foundation.
- Added package config at `config/x-action.php`.
- Added service provider bindings for:
  - `ActionRegistryContract`
  - `ActionResolverContract`
  - `ActionRecorderContract`
- Added DTOs:
  - `ActionData`
  - `ActionTargetData`
  - `ActionSubjectData`
  - `ActionContextData`
- Added contracts:
  - `WorkflowActionContract`
  - `ActionRegistryContract`
  - `ActionResolverContract`
  - `ActionRecorderContract`
- Added runtime services:
  - `ActionRegistry`
  - `ActionResolver`
  - `NullActionRecorder`
- Added traits:
  - `HasWorkflowActionDefaults`
  - `AsWorkflowAction`
  - `ResolvesActionTargets`
- Added tests for package bootstrap, DTO behavior, registry/resolution behavior, strict invalid-provider failure, and architecture safety.

## Discoveries

- `/Users/rli/PhpstormProjects/packages/x-action` did not exist before this workstream.
- The first authorized slice allows a small part of Phase 2, specifically the in-memory/config registry and resolver.
- No database, routes, controllers, connectors, UI, claim compiler integration, or x-change integration is authorized in the first scaffold.

## Risks

- Future host integrations must avoid turning x-action into workflow authority.
- Future connector work must not directly mutate voucher state, approve claims, or move money.
- Future claim compiler integration must remain append-only and non-invasive.

## Architectural Decisions

- Use `spatie/laravel-data` for DTOs to stay consistent with x-journal.
- Keep registry in-memory/config-backed for the initial scaffold.
- Keep recorder null/no-op until analytics or journal integration is explicitly authorized.
- Keep invalid action providers non-fatal by default, with strict mode available for fail-closed environments.
- Do not scaffold persistence, routes, controllers, connectors, models, or UI in the core grammar slice.

## Test Coverage Status

Current coverage targets:

- DTO serialization and hydration
- target type normalization
- subject dot-notation access
- context capability checks
- registry order preservation
- config-backed action registration
- resolver class-string materialization
- unsupported action filtering
- invalid provider strict/non-strict behavior
- package binding and config publishing
- architecture safety boundaries

## Next Recommended Slice

Phase 2B — Resolution Rules and Capability Filtering.

Recommended next coverage:

- permission/capability-aware filtering
- feature profile filtering
- subject state predicates
- deterministic ordering guarantees across mixed config/runtime registration
- richer strict-mode failure coverage

## Open Questions

- Should capability filtering live in `ActionResolver`, action provider classes, or dedicated rule objects?
- Should action keys be globally namespaced by package/domain convention?
- Should future action runs be persisted in x-action or journaled externally through x-journal?
- What is the first authorized host integration: x-change claim compiler, x-feedback rendering, or Cockpit?

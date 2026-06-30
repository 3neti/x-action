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
Phase 7 — Host Integration Seams  
Status: Complete  
Last updated: 2026-06-30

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
- Completed Phase 2B Resolution Rules and Capability Filtering:
  - added `ActionEligibilityFilter`
  - added `InvalidActionResolutionRuleException`
  - resolver now filters returned `ActionData` by declared permissions, feature profile conditions, and subject predicates
  - permission checks compare action-required labels against `ActionContextData::$capabilities` only
  - malformed or unsupported rules fail closed in non-strict mode
  - malformed or unsupported rules throw in strict mode
  - deterministic ordering is preserved after config/runtime registration and filtering
- Completed Phase 2C Resolution Diagnostics and Explainability:
  - added `ActionResolutionDiagnosticData`
  - added `ActionResolutionReportData`
  - added `ActionResolver::explain()`
  - diagnostics explain included, invalid provider, unsupported, missing capability, feature profile mismatch, subject predicate mismatch, and invalid rule outcomes
  - `resolve()` remains the stable production API returning `ActionData[]`
  - diagnostics are read-only and non-authoritative
- Completed Phase 3 Action Recording and Analytics Baseline:
  - added `ActionLifecycleEventData`
  - added `InMemoryActionRecorder`
  - bound `ActionRecorderContract` to the in-memory recorder by default
  - records rendered/clicked/completed/failed lifecycle facts
  - supports event filtering by action key
  - supports reset for package tests and analytics baselines
  - recording does not change action availability
  - recording remains independent from persistence, routes, connectors, and x-journal
- Completed Phase 4 Action Routing and Redirect Baseline:
  - added `ActionTargetResolverContract`
  - added `ActionTargetResolutionData`
  - added `ActionTargetResolver`
  - added `InvalidActionTargetException`
  - added `UnsupportedActionTargetException`
  - resolves named route targets
  - resolves signed route targets
  - resolves external URL, mobile deep link, and API targets
  - creates redirect responses for redirectable targets
  - interprets action-router and connector targets without executing them
  - fails closed for missing route/url data and unsupported target types
  - does not add package routes, controllers, persistence, connectors, or UI
  - green x-action package suite: `40 passed, 121 assertions`
- Completed Phase 5 Action Run Identity and Correlation Baseline:
  - added `ActionRunData`
  - added `ActionRunFactory`
  - bound `ActionRunFactory` for package consumers
  - generated UUID-based action run identities
  - defaulted correlation ID to run ID when no correlation ID is supplied
  - preserved caller-supplied correlation and causation IDs
  - added run-aware rendered/clicked/completed/failed lifecycle recording
  - added recorder filtering by run ID
  - added recorder filtering by correlation ID
  - preserved legacy recorder calls as uncorrelated unless a run is supplied
  - kept action runs independent from persistence, routes, connectors, execution, and x-journal
  - green x-action package suite: `47 passed, 161 assertions`
- Completed Phase 6 Action Run Lifecycle and Journal Handoff Boundary:
  - added `ActionRunLifecycle`
  - added `InvalidActionRunTransitionException`
  - added immutable action run lifecycle transitions
  - fail-closed terminal-state transition protection
  - lifecycle transitions remain separate from recorder side effects
  - added `ActionRunJournalHandoffData`
  - added `ActionRunJournalHandoffMapper`
  - mapped action lifecycle events to plain journal-ready handoff payloads
  - preserved uncorrelated legacy lifecycle events in handoff payloads
  - bound lifecycle and handoff services for package consumers
  - kept journal handoff independent from persistence, routes, models, execution, and x-journal
  - green x-action package suite: `62 passed, 211 assertions`
- Completed Phase 7 Host Integration Seams:
  - added `ActionHostComposerContract`
  - added `ActionHostComposer`
  - added `ActionHostActionData`
  - added `ActionHostResultData`
  - composed host-facing payloads with resolved actions, target interpretations, action runs, rendered handoff payloads, and optional diagnostics
  - kept host composition aligned with resolver filtering
  - kept host composition separate from lifecycle recording side effects
  - bound `ActionHostComposerContract` for package consumers
  - kept host integration seams independent from x-change, x-feedback, x-journal, persistence, routes, controllers, and connectors
  - green x-action package suite: `68 passed, 240 assertions`

## Discoveries

- `/Users/rli/PhpstormProjects/packages/x-action` did not exist before this workstream.
- The first authorized slice allows a small part of Phase 2, specifically the in-memory/config registry and resolver.
- No database, routes, controllers, connectors, UI, claim compiler integration, or x-change integration is authorized in the first scaffold.
- Capability filtering should not be treated as authorization. It is metadata filtering based on context supplied by the host workflow.
- Subject predicates can safely use the existing `ActionSubjectData::get()` dot-notation accessor without adding persistence or domain dependencies.
- Diagnostics can reuse the same resolver pipeline without changing normal action resolution output.
- Explanation output is useful for tests, future Cockpit surfaces, and future Copilot reasoning, but must remain separate from execution authority.
- A non-persistent in-memory recorder gives the package a useful analytics seam without forcing database tables, routes, click tracking, or x-journal dependencies.
- Recording lifecycle facts is safe as long as the package keeps recording separate from action resolution and workflow execution.
- Target routing can be implemented as pure target interpretation using host-defined routes and Laravel URL generation.
- Connector and action-router targets can be represented without becoming executable package behavior.
- Action run identity is useful as a correlation seam before durable recording exists.
- Correlation and causation IDs can be carried by lifecycle events without changing the existing recorder contract.
- Legacy recorder calls can remain uncorrelated for backward compatibility while newer integrations opt into action runs.
- Action run status transitions can be hardened without making lifecycle transitions record events or execute workflow behavior.
- Journal handoff can be represented as plain DTO payloads without adding an x-journal dependency.
- Host-facing action bundles can be composed from existing resolver, target, run, and handoff services without introducing host package dependencies.
- Host composition is useful for x-change, x-feedback, and Cockpit preparation, but it must remain read-side and side-effect free.

## Risks

- Future host integrations must avoid turning x-action into workflow authority.
- Future connector work must not directly mutate voucher state, approve claims, or move money.
- Future claim compiler integration must remain append-only and non-invasive.
- Host applications must not treat resolved actions as proof of domain authorization; they must still enforce policy at execution endpoints.
- Malformed rules are hidden in non-strict mode, which is safe for rendering but may mask configuration mistakes unless hosts run strict validation in tests or CI.
- Host applications must not expose raw diagnostics broadly without considering whether action keys, provider classes, or rule details reveal internal workflow structure.
- Future UI/Copilot consumers may over-trust diagnostics unless the package keeps repeating that diagnostics are explanatory, not authoritative.
- In-memory recording is process-local and not durable. It is a baseline seam for tests and early integrations, not production analytics storage.
- Future durable recording must avoid duplicating or competing with x-journal truth.
- Redirectable target resolution can expose host route URLs; host applications must continue enforcing authorization and middleware at the destination.
- Mobile deep links and external URLs are transport targets only; host applications must validate whether they are appropriate for a given surface/channel.
- Action run IDs are not persistence identifiers yet; they are non-durable process/runtime correlation handles.
- Host applications must not treat an action run as proof that an action was authorized, executed, completed, or journaled.
- Future durable action runs must define idempotency and x-journal boundaries before production use.
- Journal handoff payloads are not durable journal entries; host integration must explicitly decide when and how to write to x-journal.
- Handoff payloads may contain action, actor, subject, result, and error details that future host APIs must scope/redact before operator exposure.
- Host-facing action bundles may expose URLs, diagnostics, actor context, and action metadata; host packages must apply authorization, redaction, and surface-specific presentation rules.
- Host composition can generate action run IDs repeatedly if called repeatedly; callers must not treat composition as durable run persistence.

## Architectural Decisions

- Use `spatie/laravel-data` for DTOs to stay consistent with x-journal.
- Keep registry in-memory/config-backed for the initial scaffold.
- Keep recorder null/no-op until analytics or journal integration is explicitly authorized.
- Keep invalid action providers non-fatal by default, with strict mode available for fail-closed environments.
- Do not scaffold persistence, routes, controllers, connectors, models, or UI in the core grammar slice.
- Keep resolution rules inside a dedicated `ActionEligibilityFilter` instead of embedding policy decisions in action providers or the resolver loop.
- Permissions are capability labels, not Laravel policy checks.
- Supported Phase 2B condition keys are `feature_profile`, `feature_profiles`, and `subject`.
- Unsupported or malformed conditions fail closed; strict mode throws `InvalidActionResolutionRuleException`.
- Keep diagnostics on the concrete `ActionResolver::explain()` method for now instead of changing `ActionResolverContract`.
- Keep `resolve()` unchanged as the production API.
- Diagnostics include optional `ActionData` payloads for included and filtered workflow actions, but diagnostics do not mutate or execute actions.
- Bind `ActionRecorderContract` to `InMemoryActionRecorder` by default for the Phase 3 baseline.
- Keep `NullActionRecorder` available for hosts that want explicit no-op behavior.
- Keep action recording non-persistent until a later explicit action-runs or x-journal integration slice.
- Bind `ActionTargetResolverContract` to `ActionTargetResolver`.
- Keep target routing controller-free and route-file-free inside the package.
- Treat `action_router` and `connector` targets as non-redirectable descriptors until explicit routing/connector slices.
- Fail closed for invalid or unsupported target shapes.
- Add action run identity as a concrete DTO/factory instead of changing `ActionRecorderContract`.
- Default a run's `correlation_id` to the generated `run_id` when callers do not provide an upstream correlation ID.
- Preserve supplied `correlation_id` and `causation_id` verbatim for host, execution, journal, or Cockpit consumers.
- Keep run-aware recorder helpers on `InMemoryActionRecorder` for the baseline; do not introduce persistence or x-journal integration in Phase 5.
- Keep action run lifecycle transitions immutable and side-effect free.
- Terminal action run states are `completed` and `failed`; transitions out of terminal states fail closed.
- Represent future journal integration through plain handoff DTOs, not an x-journal dependency.
- Bind `ActionHostComposerContract` as the package-consumer seam for read-side host action bundles.
- Keep host composition aligned with resolver output; filtered diagnostics do not become host actions.
- Keep host composition side-effect free; it does not record lifecycle events.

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
- permission/capability-aware filtering
- feature profile filtering
- subject predicate filtering
- deterministic ordering after mixed config/runtime registration and filtering
- malformed-rule fail-closed behavior
- malformed-rule strict exception behavior
- included and filtered action diagnostics
- invalid provider diagnostics
- unsupported action diagnostics
- feature profile mismatch diagnostics
- subject predicate mismatch diagnostics
- malformed rule diagnostics
- proof that diagnostics do not change `resolve()` output
- rendered/clicked/completed/failed lifecycle recording
- event filtering by action key
- recorder reset support
- default recorder binding
- proof that recording does not change action availability
- recorder independence from persistence, routes, connectors, and x-journal
- named route target resolution
- signed route target resolution
- external URL target resolution
- mobile deep link target resolution
- API URL target resolution
- redirect response generation
- non-redirectable action-router and connector targets
- invalid and unsupported target failures
- target routing independence from package routes, controllers, persistence, connectors, and UI
- action run UUID generation
- default run correlation behavior
- supplied correlation and causation preservation
- action run factory package-consumer binding
- run-aware rendered/clicked/completed/failed lifecycle recording
- event filtering by run ID
- event filtering by correlation ID
- legacy recorder calls remaining uncorrelated unless supplied a run
- action run independence from persistence, routes, connectors, execution, and x-journal
- immutable action run lifecycle transitions
- terminal-state transition failure coverage
- lifecycle transitions remaining separate from recorder side effects
- plain journal handoff payload mapping
- legacy uncorrelated event handoff preservation
- lifecycle and handoff service-provider bindings
- journal handoff boundary independence from persistence, routes, models, and x-journal
- host-facing action composition
- host composition aligned with resolver filtering
- optional diagnostics exposure for host surfaces
- proof that host composition does not record lifecycle events
- host composer service-provider binding
- host integration seam independence from host packages, persistence, routes, controllers, and connectors
- package binding and config publishing
- architecture safety boundaries

## Next Recommended Slice

Request approval for the next x-action slice.

Recommended next coverage:

- choose the first host integration target: x-change claim surfaces, x-feedback rendering, or Cockpit read models
- continue avoiding persistence and package coupling until an explicit integration target is authorized
- define redaction and authorization expectations before exposing host bundles broadly
- keep x-action read-side and side-effect free unless a later slice explicitly authorizes recording/persistence

## Open Questions

- Should capability labels follow a formal namespace convention such as `claim.confirm` and `disbursement.retry`?
- Should action keys be globally namespaced by package/domain convention?
- Should future action runs be persisted in x-action or journaled externally through x-journal?
- What is the first authorized host integration: x-change claim compiler, x-feedback rendering, or Cockpit?
- Should `InMemoryActionRecorder` remain the default binding once durable action runs exist, or become a testing-only implementation?
- Should redirectable target allow-lists or URL validation live in x-action, host policy, or surface-specific renderers?
- What is the next authorized x-action slice after Phase 5?

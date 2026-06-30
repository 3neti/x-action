# 3neti/x-action — Evolution Plan

## Phase 1 — Core Grammar

Status: Complete in this scaffold.

Deliverables:

- `ActionData`
- `ActionTargetData`
- `ActionSubjectData`
- `ActionContextData`
- `WorkflowActionContract`
- `ActionRegistryContract`
- `ActionResolverContract`
- `ActionRecorderContract`
- `HasWorkflowActionDefaults`
- `AsWorkflowAction`
- `ResolvesActionTargets`
- package config
- package service provider
- tests

## Phase 2 — Registry & Resolution Engine

Status: Complete through Phase 2C baseline.

Implemented:

- in-memory/config `ActionRegistry`
- Laravel-container-backed `ActionResolver`
- strict and non-strict invalid-provider behavior
- `NullActionRecorder`
- permission/capability-aware filtering
- feature-profile filtering
- subject predicate filtering
- fail-closed malformed-rule behavior
- strict malformed-rule exception behavior
- read-only resolution diagnostics
- inclusion/filtering explainability
- diagnostics DTOs for tests, Cockpit, and future Copilot consumers

Deferred:

- dedicated rule object DSL
- permissions backed by host policy/gate adapters
- provider discovery conventions
- structured remediation metadata

## Phase 3 — Action Recording and Analytics Baseline

Status: Complete as a non-persistent baseline.

Implemented:

- `ActionLifecycleEventData`
- `InMemoryActionRecorder`
- default `ActionRecorderContract` binding to the in-memory recorder
- rendered/clicked/completed/failed lifecycle recording
- event filtering by action key
- reset support for package tests

Deferred:

- durable persistence
- database-backed action runs
- x-journal integration
- analytics aggregation
- routing/click tracking endpoints

Phase 3 keeps recording observational. Recording does not change action availability, execution authority, workflow state, voucher state, or journal truth.

## Phase 4 — Action Routing and Redirect Baseline

Status: Complete as a target interpretation baseline.

Implemented:

- `ActionTargetResolverContract`
- `ActionTargetResolutionData`
- `ActionTargetResolver`
- named route target resolution
- signed route target resolution
- external URL target resolution
- mobile deep link target resolution
- API URL/route target resolution
- redirect response creation for redirectable targets
- non-redirectable interpretation for action-router and connector targets
- fail-closed invalid/unsupported target handling

Deferred:

- package routes
- controllers
- click-tracking redirects
- durable action runs
- connector invocation
- authorization middleware

Phase 4 treats routing as target interpretation. It does not execute workflow behavior or replace host-owned authorization and endpoint logic.

## Phase 5 — Action Run Identity and Correlation Baseline

Status: Complete as a non-persistent identity/correlation baseline.

Implemented:

- `ActionRunData`
- `ActionRunFactory`
- action run UUID generation
- default correlation ID fallback to the generated run ID
- caller-supplied correlation and causation identifier preservation
- run-aware rendered/clicked/completed/failed lifecycle recording
- event filtering by run ID
- event filtering by correlation ID
- legacy recorder calls remain uncorrelated unless a run is supplied
- package-consumer container binding for `ActionRunFactory`

Deferred:

- durable action run persistence
- database-backed click/run tracking
- x-journal integration
- action run status transitions as workflow authority
- host route/controller wiring
- connector execution

Phase 5 gives action render/click/complete/fail facts a correlation seam. It does not make action runs executable workflow authority, journal truth, or durable analytics storage.

## Phase 6 — Action Run Lifecycle and Journal Handoff Boundary

Status: Complete as a non-persistent lifecycle and handoff boundary baseline.

Implemented:

- `ActionRunLifecycle`
- `InvalidActionRunTransitionException`
- immutable action run status transitions
- fail-closed terminal-state transition protection
- lifecycle transitions that do not record events or create side effects
- `ActionRunJournalHandoffData`
- `ActionRunJournalHandoffMapper`
- plain handoff payloads for future x-journal consumption
- support for correlated action-run events and uncorrelated legacy lifecycle events
- package-consumer container bindings for lifecycle and handoff services

Deferred:

- durable action run persistence
- x-journal package dependency
- x-journal writer/recorder integration
- idempotency keys for durable handoff
- host API/controller wiring
- action execution or connector invocation

Phase 6 makes action runs journal-ready without making x-action journal-dependent. Handoff data is descriptive payload only; it does not persist, publish, execute, authorize, or mutate workflow state.

## Phase 7 — Host Integration Seams

Status: Complete as a non-persistent host consumption boundary.

Implemented:

- `ActionHostComposerContract`
- `ActionHostComposer`
- `ActionHostActionData`
- `ActionHostResultData`
- host-facing composition of:
  - resolved actions
  - target interpretations
  - action run identities
  - rendered-action handoff payloads
  - optional diagnostics
- package-consumer container binding for `ActionHostComposerContract`
- composition aligned with resolver filtering
- composition that does not record lifecycle events or create side effects

Deferred:

- x-change adapter implementation
- x-feedback adapter implementation
- Cockpit adapter implementation
- host routes/controllers
- durable action run persistence
- x-journal writing
- connector invocation

Phase 7 gives host packages a stable read-side bundle without coupling x-action to any host package. Host composition is presentation/integration preparation only; it does not execute actions, mutate workflows, persist runs, or write journal entries.

## Later Phases

Future phases may add:

- durable action run storage
- analytics storage
- connectors
- playbooks
- UI components
- claim compiler decoration
- x-feedback integration
- x-campaign integration
- Cockpit integration
- x-journal audit integration

Each later phase must keep this invariant:

```text
x-action describes and routes workflow continuation.
It does not become workflow authority.
```

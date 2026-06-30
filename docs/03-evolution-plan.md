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

## Later Phases

Future phases may add:

- trackable action runs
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

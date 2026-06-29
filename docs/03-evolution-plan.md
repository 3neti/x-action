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

## Later Phases

Future phases may add:

- action routing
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

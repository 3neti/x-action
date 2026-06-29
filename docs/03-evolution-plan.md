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

Status: Partially complete as authorized by the initial instruction.

Implemented:

- in-memory/config `ActionRegistry`
- Laravel-container-backed `ActionResolver`
- strict and non-strict invalid-provider behavior
- `NullActionRecorder`

Deferred:

- permissions filtering beyond `supports()`
- feature-profile-specific rules
- state rule objects
- provider discovery conventions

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

# 3neti/x-action — Test Strategy

## Core Strategy

Tests must protect deterministic action resolution and package boundaries.

The most important behavior is:

```text
Given workflow state, subject, and context,
which actions become available?
```

## Current Coverage

The initial scaffold covers:

- DTO construction and serialization
- array hydration
- nested target hydration
- subject dot-notation access
- context capability checks
- registry registration order
- config-backed provider registration
- container-based provider materialization
- unsupported action filtering
- invalid provider non-strict behavior
- invalid provider strict failure
- permission/capability-aware filtering
- feature-profile filtering
- subject state predicate filtering
- deterministic ordering across mixed config/runtime registration after filtering
- fail-closed malformed-rule filtering
- strict malformed-rule exceptions
- read-only resolution diagnostics
- included-action diagnostics
- invalid-provider diagnostics
- unsupported-action diagnostics
- missing-capability diagnostics
- feature-profile mismatch diagnostics
- subject-predicate mismatch diagnostics
- malformed-rule diagnostics
- action lifecycle recording for rendered/clicked/completed/failed events
- event filtering by action key
- recorder reset support
- recorder service-provider binding
- proof that recording does not change action availability
- recorder independence from persistence, routes, connectors, and x-journal
- named route target resolution
- signed route target resolution
- external URL target resolution
- mobile deep link target resolution
- API URL/route target resolution
- redirect response generation for redirectable targets
- non-redirectable action-router and connector target interpretation
- fail-closed invalid and unsupported target behavior
- target routing independence from package routes, controllers, persistence, connectors, and UI
- non-persistent action run identity generation
- default run correlation ID behavior
- caller-supplied correlation and causation preservation
- package-consumer action run factory binding
- run-aware lifecycle recording for rendered/clicked/completed/failed events
- event filtering by run ID and correlation ID
- proof that legacy recorder calls remain uncorrelated unless supplied a run
- action run independence from persistence, routes, connectors, execution, and x-journal
- immutable action run lifecycle transitions
- fail-closed terminal-state transition protection
- proof that lifecycle transitions do not record events or create side effects
- plain journal handoff payload mapping for action lifecycle events
- legacy uncorrelated event handoff preservation
- lifecycle and handoff service-provider bindings
- journal handoff boundary independence from persistence, routes, models, and x-journal
- host-facing action composition
- host composition alignment with resolver filtering
- optional diagnostics exposure for host surfaces
- proof that host composition does not record lifecycle events
- host composer service-provider binding
- host integration seam independence from host packages, persistence, routes, controllers, and connectors
- service provider bindings
- config publishing
- architecture safety boundaries

## Required Test Categories for Future Slices

- characterization tests
- contract tests
- feature tests
- architecture invariant tests
- integration tests with host packages
- regression tests for claim compiler safety

## Safety Rule

Analytics, recording, connector failures, and rendering concerns must never change which actions resolve.

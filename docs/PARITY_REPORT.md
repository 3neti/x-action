# 3neti/x-action — Parity Report

## 1. Executive Summary

Overall parity status: **mostly aligned**

Implementation maturity: **expanded foundation**

Risk level: **moderate**

The as-built package is still aligned with the intended `3neti/x-action` architecture in direction and boundaries. It has moved beyond the minimum first-slice scaffold and already includes phases 2C through 7 behavior (diagnostics, recording, routing, action runs, lifecycle boundaries, host composition), but these additions are implemented as non-authoritative seams and do not cross the ownership boundary into workflow execution, settlement logic, or claim/disbursement authority.

## 2. Intended Architecture Summary

The target design, captured in the provided architecture docs, is:

- Workflow actions are not URLs.
- Notifications do not own actions.
- Campaigns own attribution, not semantics.
- `x-action` owns grammar and infrastructure.
- Host apps own workflow execution.
- Claim compiler integration must be surgical and append-only.
- Connectors and AI are future extension seams.

## 3. As-Built Architecture Summary

### DTOs implemented

- `ActionData`, `ActionTargetData`, `ActionSubjectData`, `ActionContextData`
- `ActionRunData`
- `ActionLifecycleEventData`
- `ActionResolutionDiagnosticData`, `ActionResolutionReportData`
- `ActionHostActionData`, `ActionHostResultData`
- `ActionRunJournalHandoffData`
- `ActionTargetResolutionData`

### Contracts implemented

- `WorkflowActionContract`
- `ActionRegistryContract`
- `ActionResolverContract`
- `ActionRecorderContract`
- `ActionTargetResolverContract`
- `ActionHostComposerContract`

### Registry behavior

`ActionRegistry` stores event/state->providers as ordered arrays and preserves registration order for:

- runtime registration
- config-derived registration
- mixed registration sequences

### Resolver behavior

`ActionResolver`:

- materializes provider classes through Laravel container
- checks provider-level `supports(subject, context)`
- converts providers to `ActionData`
- applies eligibility filtering through `ActionEligibilityFilter`
- returns only included actions from `resolve()` and keeps diagnostics separate via `explain()`

### Diagnostics behavior

- Implemented through `ActionResolutionDiagnosticData` + `ActionResolutionReportData`.
- Includes reasons for included/filtered actions, malformed rules, unsupported providers, missing capability, feature profile mismatch, subject predicate mismatch.
- `resolve()` remains stable and returns only `ActionData[]`.

### Target resolution behavior

- Implemented with `ActionTargetResolver` for route, signed route, external URL, API, mobile deep link, action_router, and connector targets.
- `redirect()` returns redirect response only for redirectable targets.
- Unsupported target types and malformed target payloads are fail-closed.

### Action run / lifecycle behavior

- `ActionRunData` with immutable state model and statuses `started/rendered/clicked/completed/failed`.
- `ActionRunFactory` generates UUID run IDs and default correlation behavior.
- `ActionRunLifecycle` enforces immutable transitions with terminal-state guards.

### Host composition behavior

- `ActionHostComposer` resolves filtered actions, resolves targets, starts runs, and builds host-facing handoff payloads (`ActionHostActionData`) without recording events.

### Journal handoff behavior

- `ActionRunJournalHandoffMapper` maps lifecycle events to plain `ActionRunJournalHandoffData`.
- Legacy non-run events remain representable with null run/correlation fields.

### Recorder behavior

- `NullActionRecorder` no-op default option.
- `InMemoryActionRecorder` stores lifecycle events in memory, supports `events()`, `eventsFor(action_key)`, `eventsForRun`, `eventsForCorrelation`, and `reset()`.

### Tests present

- 10 test files in `tests/Feature` and `tests/Unit`:
  - `PackageBootstrapTest`
  - `RegistryResolutionTest`
  - `ResolutionRulesTest`
  - `ResolutionDiagnosticsTest`
  - `ActionTargetRoutingTest`
  - `ActionRecordingTest`
  - `ActionRunLifecycleHandoffTest`
  - `ActionRunCorrelationTest`
  - `ArchitectureSafetyTest`
  - `HostIntegrationSeamsTest`
  - `ActionDataTest`

### Docs present

- Core docs are present and aligned to a phase-oriented plan:
  - `docs/01-current-state.md`
  - `docs/02-target-state.md`
  - `docs/03-evolution-plan.md`
  - `docs/04-test-strategy.md`
  - `docs/05-architecture-invariants.md`
  - `docs/x-action-compass.md`

## 4. Functional Specs vs As-Built Classes Table

| Functional Spec Area | Expected Capability | As-Built Class(es) | Status | Notes / Gap |
| --- | --- | --- | --- | --- |
| ActionData | Action payload grammar container | `ActionData` | Implemented | Includes target, identity, semantics fields, permissions, conditions, analytics, meta. |
| ActionTargetData | Target descriptor grammar | `ActionTargetData` | Implemented | Includes route, signed route, external URL, API, deep link, action router, connector descriptor forms. |
| ActionSubjectData | Subject identity and context fields | `ActionSubjectData` | Implemented | Dot-notation access via `get()` across attributes/state/meta. |
| ActionContextData | Actor/surface context + capability checks | `ActionContextData` | Implemented | Contains capabilities with `hasCapability()` helper. |
| WorkflowActionContract | Action provider interface | `WorkflowActionContract` | Implemented | Simple provider contract; implementations must decide key/support and data mapping. |
| ActionRegistryContract | Registry abstraction | `ActionRegistryContract` / `ActionRegistry` | Implemented | In-memory/config-backed registry only. |
| ActionResolverContract | Resolve actions for event/state | `ActionResolverContract` / `ActionResolver` | Implemented | Filtered result remains stable and deterministic by registration/eligibility ordering. |
| ActionRecorderContract | Lifecycle recording seam | `ActionRecorderContract` / `ActionRecorder` implementors | Implemented | Implemented by `NullActionRecorder` and `InMemoryActionRecorder`; no persistence contract in package. |
| NullActionRecorder | Explicit opt-out for recording | `NullActionRecorder` | Implemented | No-op for all lifecycle methods. |
| Registry | Config + runtime action registration | `ActionRegistry` | Implemented | Config-backed providers are materialized through container. |
| Resolver | Provider materialization and eligibility filtering | `ActionResolver`, `ActionEligibilityFilter`, `ActionResolver::explain()` | Implemented | Filtering supports permissions, feature profile, subject predicates; strict/non-strict invalid rule handling. |
| Eligibility filtering | Capability/condition checks | `ActionEligibilityFilter` | Implemented | Supports `feature_profile`, `feature_profiles`, `subject`; strict mode throws. |
| Resolution diagnostics | Explain why included/filtered | `ActionResolutionDiagnosticData`, `ActionResolutionReportData`, `ActionResolver::explain()` | Implemented | Read-only and non-authoritative by design. |
| Target resolution | Translate target descriptors to URL/redirect metadata | `ActionTargetResolverContract`, `ActionTargetResolver`, `ActionTargetResolutionData` | Implemented | Non-redirectable action_router/connector targets intentionally interpreted only. |
| Action runs | Non-persistent correlation identity | `ActionRunData`, `ActionRunFactory` | Implemented | Run IDs are in-memory identity, not workflow authority. |
| Action run lifecycle | Status transition guardrails | `ActionRunLifecycle`, `InvalidActionRunTransitionException` | Implemented | Pure state machine; no side effects. |
| Journal handoff | Convert lifecycle events to handoff payloads | `ActionRunJournalHandoffMapper`, `ActionRunJournalHandoffData` | Implemented | Plain payload mapping only; no dependency on x-journal package. |
| Host composer | Host-facing bundle composition | `ActionHostComposer`, `ActionHostComposerContract`, `ActionHostActionData`, `ActionHostResultData` | Implemented | Side-effect free and alignment with resolver filtering. |
| Config | Strict mode + registry wiring | `config/x-action.php`, service provider merge/publish | Implemented | Current config only includes strict flag and config actions map. |
| Service provider bindings | Package DI registrations | `XActionServiceProvider` | Implemented | Binds registry, resolver, recorder, target resolver, factory, lifecycle, handoff, host composer.
 | |
| Tests | Validate architecture boundaries and behavior | `tests/**/*` | Implemented | Strong coverage of core and safety behaviors, mostly backend focused.
 | |
| Migrations | Persistent storage not required in this phase | *(none)* | Deferred | Deliberately absent by design. |
| Routes/controllers | No package-owned action execution routes | *(none)* | Deferred | No `routes` or `src/Http` scaffolding present; behavior is interpretation-only. |
| Connectors | Connector execution seams only, no execution engine | `ActionTargetData` type/fields; no execution runtime | Partially Implemented | Connector metadata exists; actual invocation is deferred. |
| Vue components | Host UI ownership | *(none)* | Deferred | No frontend dependency in package. |
| Playbooks | Campaign playbook abstraction | *(none)* | Deferred | No playbook or campaign orchestration constructs. |
| Claim compiler integration | Surgical/append-only claim compiler hooks | *(none in package)* | Deferred | No integration code added, preserving host authority. |
| Lifecycle scenario runner integration | Orchestrator for workflow engine | *(none in package)* | Deferred | No integration with host workflow engine or scenario runner implemented. |

## 5. As-Built Feature and Benefits Table

| As-Built Feature | Classes Involved | Benefit | Architectural Value | Risk / Caveat |
| --- | --- | --- | --- | --- |
| Core DTO grammar | `ActionData`, `ActionTargetData`, `ActionSubjectData`, `ActionContextData` | Stable action payload contract | Enables host packages to exchange continuation intents | No strict domain semantics in DTO alone. |
| Config-backed registry | `ActionRegistry`, `config/x-action.php`, `XActionServiceProvider` | Fast local composition and registration | Keeps host packages in control of action registration | Wrong provider lists only fail later unless strict mode catches. |
| Container-based provider materialization | `ActionResolver`, Laravel container | Enables DI for host action providers | Clean seam to host DI and policy-aware providers | Could construct non-deterministic providers if host provider factories are non-deterministic. |
| Supports filtering | `ActionEligibilityFilter`, `ActionResolver` | Context-driven action availability | Keeps action filtering as declarative rule layer | Not full authorization authority; host must enforce policy separately. |
| Eligibility filtering via permissions / conditions | `ActionEligibilityFilter` | Declarative gating of actions | Explicitly separated from policy authority and workflow truth | Misconfigured conditions are fail-closed (safe but can hide issues in production). |
| Resolution diagnostics | `ActionResolutionDiagnosticData`, `ActionResolutionReportData`, `ActionResolver::explain` | Explainability and debugability | Supports transparent decision visibility without changing availability | Diagnosed internal details may leak strategy/rule internals if broadly exposed. |
| In-memory recorder | `InMemoryActionRecorder`, `ActionLifecycleEventData` | Observational facts without infra deps | Good baseline for tests and analytics seam | Non-persistent; cannot be relied on for truth. |
| Null recorder | `NullActionRecorder` | Optional no-op semantics | Safe default for services where recording must be disabled | Default binding currently points to in-memory, not null. |
| Target resolver | `ActionTargetResolver` + exceptions | Pure interpretation and redirectability | Keeps transport resolution and route creation in package core | External URL handling still requires host security/authorization at destination. |
| Action run data | `ActionRunData`, `ActionRunFactory` | Correlation identity and causation tracing | Enables cross-service traces before persistence exists | Run IDs can create a false sense of durability if treated as authoritative. |
| Action run lifecycle | `ActionRunLifecycle` | Validates status transitions | Prevents invalid transitions before host integration | No enforcement at host execution boundaries yet. |
| Journal handoff data | `ActionRunJournalHandoffMapper`, `ActionRunJournalHandoffData` | Stable payload format for future x-journal adapters | Keeps package independent of x-journal transport | Payload currently not emitted/persisted automatically. |
| Host composer | `ActionHostComposer`, `ActionHostResultData`, `ActionHostActionData` | One-step host payload assembly | Reduces host assembly boilerplate and keeps behavior consistent | Host must manage exposure/redaction and route-level authorization. |
| Safety tests | `ArchitectureSafetyTest`, `ActionTargetRoutingTest`, `HostIntegrationSeamsTest` | Package boundary checks by structure | Helps prevent premature coupling | Tests assert directory absence, not runtime external coupling semantics. |
| Routing tests | `ActionTargetRoutingTest` | Target interpretation correctness | Proves transport abstraction behavior | Redirect semantics around security headers etc. not covered. |
| Resolution diagnostics tests | `ResolutionDiagnosticsTest` | Validate inclusion and filtering reasons | Supports parity with invariants and debugging | Consumers can over-trust diagnostics as authority. |
| Host integration seam tests | `HostIntegrationSeamsTest`, `ActionRunLifecycleHandoffTest` | Confirms composition and no side effects | Demonstrates read-side host seam is clean | Does not validate connector or execution integration. |

## 6. Parity Findings

### Aligned

- Core mission is still action grammar/infrastructure, not execution.
- DTO layer, registry, resolver, and filtering match intended design language.
- Notification/claim semantics remain outside package; only generic continuation artifacts are modeled.
- Determinism and read-only resolve behavior are preserved through stable output ordering and separate diagnostics.
- Package independence goals are honored (no database, no routes/controllers, no connectors execution layer).

### Beneficial Additions

- `ActionRunData` and action run correlation helpers are a strong safe foundation for future analytics/journal wiring.
- Immutable lifecycle transitions (`ActionRunLifecycle`) add integrity without authority.
- `ActionRunJournalHandoffData/Mapper` is a useful boundary payload for future x-journal adapters.
- `ActionHostComposer` removes host-specific duplication and keeps host payload composition deterministic.
- Diagnostics API (`explain`) adds observability and testability for governance.

### Premature Additions

- Target routing + action-target interpretation, phase 4:
  - **classification: premature but safe** if hosted execution remains in host packages.
- Action runs + lifecycle + journal handoff payloads, phase 5 and 6:
  - **classification: beneficial foundation** for next slice and integration.
- Host integration seam composer (phase 7):
  - **classification: beneficial foundation** for Cockpit/x-feedback/x-change surfaces.

### Missing / Deferred

- Database-backed recorder / persistence.
- Package-owned migrations, models, and route/controller endpoints.
- Connectors and automation execution.
- Claim compiler adapter and campaign/settlement workflow orchestration.
- Lifecycle scenario runner and durable action-run persistence.

### Potential Risks

- Multiple `compose()` calls generate fresh run IDs each time and can confuse consumers if treated as durable executions.
- Non-strict mode hides malformed providers/rules from runtime output.
- Diagnostics can include action keys/provider names and internal mismatch reasons; over-exposure can be an information leak.
- API target handling (`TypeApi`) is permissive as descriptor-only interpretation; host must own transport auth and execution.

## 7. Architecture Invariant Compliance

| Invariant | Status | Evidence | Concern |
| --- | --- | --- | --- |
| Workflow actions are not URLs | Met | `ActionData` is an action object with target metadata. Target URL produced by resolver only. | No route/URL execution is attempted by resolver. |
| Notifications do not own actions | Met | No notification contracts/classes in package; package only resolves actions and targets. | Host integrations may still couple naming. |
| Campaigns own attribution, not semantics | Mostly Met | Core DTOs are generic; no campaign decision logic. | `campaign_id` and `campaign_run_id` appear in context metadata only. |
| Claim compiler remains untouched | Met | No claim compiler classes or compile-time hooks found. | Requires future integration to remain append-only. |
| x-action works without database | Met | No models/migrations and all storage is in-memory for defaults. | In-memory recorder is non-durable and should not be used for truth. |
| x-action works without Vue | Met | No frontend packages or resource references in implementation. | None. |
| x-action works without connectors | Met | No connector invocation code. Target metadata only. | Connector target type exists as descriptor, not invoker. |
| Host apps remain workflow authority | Mostly Met | Resolver only inspects context and returns filtered actions. | Host may still overuse diagnostics as authority if not governed. |
| Resolver is deterministic | Met | Deterministic registration order and eligibility path; tests assert mixed config/runtime ordering. | Container materialization side effects in providers could affect determinism if hosts are non-deterministic. |
| Analytics is optional / non-blocking | Met | In-memory recorder optional/no persistence and does not affect resolve outcome. | Non-durable recorder limits production utility unless replaced/integrated. |
| External connectors do not own money/compliance state | Met | No money/compliance/state mutation classes or logic. | None. |
| Package remains reusable outside x-change | Mostly Met | Namespaces and contracts are generic; no x-change dependencies in code paths. | Some test/class examples mention claims, but this is usage-level, not core dependency. |

## 8. Test Coverage Review

### Well covered areas

- DTO behavior and hydration (`ActionDataTest`).
- Registry/resolution lifecycle (`RegistryResolutionTest`, `ResolutionRulesTest`, `ResolutionDiagnosticsTest`).
- Target interpretation and redirectability (`ActionTargetRoutingTest`).
- In-memory recording and filtering (`ActionRecordingTest`, `ActionRunCorrelationTest`).
- Action run lifecycle, transitions, correlation, and handoff mapping (`ActionRunLifecycleHandoffTest`).
- Host composition seams (`HostIntegrationSeamsTest`).
- Architecture boundary checks for absence of routes/controllers/connectors/db/frontend (`ArchitectureSafetyTest`, routing/recording/lifecycle seam tests).

### Lightly covered areas

- Non-strict vs strict mode impact on operational observability.
- Host-specific authorization/redaction around composed payloads.
- Security implications of external URL generation and signed route parameter tampering.
- Large-scale behavior with real provider count and failure modes beyond custom fixtures.

### Not yet covered areas

- Claim compiler integration seam tests (none implemented).
- Durable persistence integrations.
- Controller/action endpoint and auth flows in host packages.
- Connector invocation orchestration and AI/copilot consumers.
- Lifecycle scenario runner integration.

### Do tests protect invariants?

Mostly yes:
- Determinism, independence from DB/routes/connectors/ui, and non-effectful composition are directly asserted.
- Recording is proven non-authoritative for resolve.
- Invalid target and provider handling is fail-closed.

### Tests missing for explicit claims

- Explicit claim compiler non-touch verification beyond absence checks:
  - proposed filename: `tests/Feature/ClaimCompilerSafetyTest.php`
  - proposed names:
    - `it_does_not_reference_claim_compiler_classes()`
    - `it_provides_append_only_decoration_contract_for_claim_payloads()`

### Routing/target resolution test sufficiency

Current tests are appropriate for interpretation layer now. They are not over-scope because execution remains deferred to hosts.

### Action run tests premature but useful?

They are useful and mostly useful-basis:
- `ActionRunCorrelationTest`, `ActionRunLifecycleHandoffTest`, and host compose tests provide a safe correlation and handoff seam without durability.

## 9. Package Boundary Review

- Infrastructure-level? **Yes.** Package centers on grammar, registry, resolution, target interpretation, and composition.
- Avoids x-change-specific vocabulary? **Mostly.** Core types are generic; examples/tests use domain terms but not code dependencies.
- Avoids claim/disbursement execution logic? **Yes.** No approvals, disbursement, settlement decisions, or mutation functions.
- Avoids database dependency? **Yes.** No migrations/models/db config.
- Avoids frontend dependency? **Yes.** No JS resources, Vue, or component registry.
- Avoids external connector dependency? **Yes.** Connector data fields only; no client calls.

Potential boundary drifts to monitor:
- `ActionTargetData` includes external/deeplink/connector surfaces, so host contracts must keep execution, auth, and money/compliance decisions outside the package.
- Diagnostics payload might include operationally sensitive internal keys if surfaced broadly.

## 10. Recommendations

### Immediate fixes

1. Tighten diagnostic redaction policy where host-facing diagnostics are exposed (`includeDiagnostics` output may carry provider/subject details).
2. Add explicit doc note that generated run IDs are correlation-only and not persistence identifiers.
3. Add a small invariant test that `ActionRunData` defaults are immutable to accidental mutation via helper methods (e.g., static analysis or focused tests).

### Recommended cleanup

1. Add explicit docs for host responsibility boundaries around authorization and redaction before enabling diagnostics in operator surfaces.
2. Standardize status strings as constants in one place to reduce drift (`included`, `filtered`, status transitions).
3. Add explicit fixture/provider contract examples for host-auth gating to reduce misuse of `capabilities` as authority.

### Recommended next slice

1. Add durable run/event persistence seam contract only (optional adapter abstraction), without giving x-action workflow authority.
2. Add host-facing adapters (e.g., x-change/x-feedback/Cockpit) behind contracts, keeping package independence.
3. Add claim compiler append-only decorator seam and integration smoke tests that assert non-intrusive behavior.

### Deferred work

- Package routes/controllers.
- Database-backed recorder.
- Connector execution engine.
- Vue components/playbook authoring.
- Full x-journal or external event bus binding.

### Do-not-touch areas

- Never place claim approval, settlement authority, payout, voucher mutation, OTP/KYC, or compliance decision logic in this package.
- Never persistently define workflow truth (final state machine) in recorder/lifecycle transitions.
- Never infer host policy decisions from diagnostics alone.

## 11. Cockpit Readiness Stabilization Slice

Status: **Completed on 2026-07-04**

This stabilization slice hardens host-facing read models for read-only Cockpit consumption without adding persistence, routes, controllers, connector execution, or host-package dependencies.

### Presentation-run semantics

- `ActionHostComposer::compose()` still returns `ActionRunData` with UUID run IDs for each composed action.
- Repeated `compose()` calls may generate different run IDs.
- Host result metadata now marks composition as presentation-only, non-durable, non-recording, non-executing, and non-authorizing.
- Host action metadata now marks generated runs as presentation runs and explicitly non-durable.
- Composition still does not record rendered/clicked/completed/failed lifecycle facts.

### Safe diagnostics behavior

- `ActionResolver::explain()` remains unchanged for developer/debug diagnostics.
- `includeDiagnostics: true` remains backward compatible and returns raw diagnostics.
- Host composition now also places sanitized diagnostics in `ActionHostResultData::$meta['safe_diagnostics']`.
- Safe diagnostics expose stable fields only: `action_key`, `status`, `reason`, and `public_reason`.
- Safe diagnostics omit provider class names, raw details, malformed rule payloads, subject predicate internals, and raw subject values.

### Target safety metadata

- `ActionTargetResolver` now adds `meta['target_semantics']` to resolved targets.
- Route and signed-route targets are marked as requiring host authorization and not executing workflow behavior.
- External URL, API URL, and mobile deep-link targets are marked as transport-only descriptors.
- Connector and action-router targets remain non-redirectable descriptors and explicitly do not invoke connectors or workflow execution.

### Recorder durability posture

- `InMemoryActionRecorder::durabilitySemantics()` now declares the default recorder as process-local, non-durable, non-journal-truth, non-authorizing, and non-executing.
- Default recorder binding remains `InMemoryActionRecorder`.
- No database recorder, persistence, journal writer, or route/controller was added.

### Architecture boundary hardening

Additional tests now assert:

- no `3neti/x-change`, `3neti/x-journal`, `3neti/x-feedback`, or `3neti/x-campaign` Composer dependency
- no host service provider class availability through this package
- no routes/controllers/models/migrations
- no connector execution clients
- no workflow mutation services
- no money movement classes
- no voucher or claim compiler hook paths

### Tests added or strengthened

- `tests/Feature/HostIntegrationSeamsTest.php`
  - presentation-run metadata and repeated compose run IDs
  - no connector/workflow/API execution during composition
  - safe diagnostics while retaining raw resolver diagnostics for developers
- `tests/Feature/ActionTargetRoutingTest.php`
  - target semantics metadata for route, signed route, external URL, API, mobile deep link, connector, and action-router targets
- `tests/Feature/ActionRecordingTest.php`
  - default recorder durability semantics and non-authoritative facts
- `tests/Feature/ArchitectureSafetyTest.php`
  - host-package dependency absence and no workflow/money/compiler/client paths

### Commands run

- `vendor/bin/pest tests/Feature/HostIntegrationSeamsTest.php tests/Feature/ActionTargetRoutingTest.php tests/Feature/ActionRecordingTest.php tests/Feature/ArchitectureSafetyTest.php`
  - Result: **30 passed, 163 assertions**
- `vendor/bin/pest`
  - Result: **74 passed, 312 assertions**
- `vendor/bin/pint --dirty --format agent`
  - Result: **not installed** (`vendor/bin/pint` missing)

### Remaining risks

- Cockpit can safely consume x-action read models and safe diagnostics for display/read-side decisions.
- Cockpit must still not treat composed run IDs as durable execution identity.
- Cockpit-triggered action execution remains out of scope and still requires a later authorized host execution slice.
- Hosts must continue enforcing policy, authorization, redaction, and endpoint behavior outside x-action.

## Final verdict

Verdict:
The current implementation is **mostly aligned** with intended `3neti/x-action` architecture. It remains a grammar/infrastructure package with clear boundaries and has implemented useful non-authoritative foundations ahead of the minimum slice.

Recommended next action:
Proceed to read-only Cockpit integration using `ActionHostComposer`, safe diagnostics, and target safety metadata. Do not add Cockpit-triggered execution until a later host execution slice is explicitly authorized.

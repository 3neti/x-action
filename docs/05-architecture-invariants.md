# 3neti/x-action — Architecture Invariants

## Notifications Inform. Workflows Continue.

Notifications may render actions.

They must not decide which actions exist.

## Workflow Ownership

x-action owns grammar and infrastructure.

Host applications own business workflow decisions.

## Action Is Not a URL

A URL is one possible target.

An action includes identity, subject, actor context, target, eligibility, analytics, and metadata.

## Claim Compiler Safety

Future claim compiler integration must be:

- read-only
- append-only
- decorative at first
- failure-safe
- non-invasive

## Execution Authority

x-action must not:

- approve claims
- move money
- mutate voucher state
- bypass OTP
- bypass KYC
- decide settlement readiness

## Determinism

Given the same event/state, subject, context, registry, and strictness setting, action resolution must return the same result in the same order.

## Capability Filtering Is Not Policy Authority

Action permissions are required capability labels supplied by the workflow domain.

x-action may compare those labels against `ActionContextData::$capabilities`.

x-action must not decide whether a claimant, operator, campaign, or settlement actor is actually authorized in the domain system.

Host applications remain responsible for policy, compliance, money movement, and workflow authority.

## Malformed Rules Fail Closed

Malformed or unsupported resolution rules must not make an action visible by accident.

Non-strict mode filters malformed actions out.

Strict mode throws before returning the malformed action.

## Diagnostics Are Not Authority

Resolution diagnostics explain why an action was included or filtered.

Diagnostics must remain read-only.

Diagnostics must not:

- authorize an action
- execute an action
- mutate workflow state
- mutate voucher state
- mutate money movement
- replace host policy checks

The stable production resolution API remains `resolve()`, which returns `ActionData[]`.

## Recording Is Observational

Action recording captures lifecycle facts.

Recording must not:

- change action availability
- authorize an action
- execute an action
- mutate workflow state
- mutate voucher state
- mutate money movement
- become journal truth

Until an explicit integration slice, x-action recording remains independent from x-journal.

## Action Runs Are Correlation, Not Authority

Action runs identify and correlate action lifecycle observations.

Action runs must not:

- authorize an action
- execute an action
- mutate workflow state
- mutate voucher state
- move money
- become durable analytics storage by default
- become journal truth

Legacy lifecycle events may remain uncorrelated. A run identity is only present when the caller explicitly starts and supplies an action run.

## Journal Handoff Is Not Journal Ownership

x-action may produce plain journal handoff payloads.

x-action must not:

- depend on x-journal
- persist journal entries
- publish journal events by default
- decide audit visibility
- decide journal idempotency
- treat handoff payloads as durable truth

Future x-journal integration must consume x-action facts through an explicit integration seam.

## Host Integration Is Read-Side Composition

x-action may compose host-facing action payloads.

Host composition must not:

- depend on x-change
- depend on x-feedback
- depend on Cockpit
- depend on x-journal
- create host routes or controllers
- record lifecycle events by default
- execute connectors
- mutate workflow state
- treat diagnostics as authorization

Host packages remain responsible for presentation, authorization, redaction, command endpoints, and side effects.

## Routing Is Target Interpretation

Action routing resolves where an action points.

Routing must not:

- authorize an action
- execute an action
- invoke a connector
- mutate workflow state
- mutate voucher state
- move money
- create package-owned hidden routes

Host applications own endpoint behavior, middleware, authorization, and execution.

## Package Independence

The core package must work without:

- database tables
- routes
- controllers
- Vue
- connectors
- x-change
- x-feedback
- x-campaign
- x-journal

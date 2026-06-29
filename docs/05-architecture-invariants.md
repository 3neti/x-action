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

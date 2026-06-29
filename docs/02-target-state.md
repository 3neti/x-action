# 3neti/x-action — Target State

## Mission

`3neti/x-action` becomes the workflow continuation / CTA infrastructure package for the x-change Settlement Operating System.

It answers:

```text
What can this actor do next?
```

## Target Role

x-action owns:

- workflow action grammar
- action DTOs
- action registry
- action resolution
- routing abstractions
- analytics hooks
- connector abstractions
- generic rendering payloads

Host applications own:

- claim semantics
- disbursement semantics
- settlement semantics
- campaign semantics
- compliance decisions
- money movement
- voucher mutation

## Target Flow

```text
Workflow State
    ↓
Action Registry
    ↓
Action Resolver
    ↓
ActionData[]
    ↓
Surface Rendering / Feedback / Cockpit / Campaign / Copilot
```

## Long-Term Consumers

- x-change claim and operator experiences
- x-feedback message rendering
- x-campaign campaign continuation
- x-journal audit and analytics consumers
- Cockpit operator shell
- future AI Copilot and external automation connectors

## Non-Goals

x-action must not:

- approve claims
- execute money movement
- bypass OTP or KYC
- mutate voucher state directly
- decide settlement authority
- replace x-feedback
- replace x-journal
- replace the claim compiler

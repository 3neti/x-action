# 3neti/x-action — Current State

## Status

`3neti/x-action` did not exist as a package before Wave 2B.

CTA-like behavior currently exists across host applications and future packages as buttons, links, notification links, rider URLs, operator controls, and campaign continuation points. These are real workflow continuation points, but they are not yet represented by a shared package grammar.

## Current Ecosystem Boundary

x-action is being introduced after:

- x-change Execution Engine scaffold completion
- x-journal Wave 2A completion through Phase 15

x-action must consume workflow state and system truth later. It must not become the execution engine, journal, notification package, claim compiler, campaign package, or financial authority.

## Initial Package State

This first scaffold establishes only:

- package metadata
- service provider
- config
- core workflow action DTOs
- contracts
- in-memory/config registry
- basic resolver
- null recorder
- tests
- compass

No migrations, routes, controllers, connectors, UI, playbooks, or x-change integrations are present.

## Current Risks

- CTA concepts are currently scattered across product surfaces.
- Future integration with claim compiler must remain append-only and non-invasive.
- Future connectors must not become money movement or compliance authority.
- Host packages must define domain vocabulary; x-action only provides grammar and infrastructure.

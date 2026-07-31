# 3neti/x-action

Workflow action and CTA infrastructure package for the x-change Settlement Operating System.

This package answers:

```text
What can this actor do next?
```

The current scaffold provides only the backend core grammar:

- DTOs
- contracts
- config
- service provider
- in-memory/config registry
- resolver
- null recorder
- tests

It intentionally does not include migrations, routes, controllers, connectors, Vue components, or x-change claim compiler integration.

## Installation

```bash
composer require 3neti/x-action
```

## Compatibility

- PHP 8.2 or newer
- Laravel 12 or 13
- Pest 3 or 4 for package development

## Verification

```bash
composer test
composer pint -- --test
composer validate --strict
composer audit
```

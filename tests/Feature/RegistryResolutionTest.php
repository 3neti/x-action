<?php

use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Exceptions\InvalidActionProviderException;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;

it('preserves registry registration order for workflow states', function () {
    $first = new SupportedWorkflowAction('claim.open_rider');
    $second = new SupportedWorkflowAction('claim.confirm');

    $registry = new ActionRegistry([
        'claim.succeeded' => [$first],
    ]);

    $registry->register('claim.succeeded', $second);

    expect($registry->actionsFor('claim.succeeded'))->toBe([$first, $second])
        ->and($registry->actionsFor('claim.unknown'))->toBe([]);
});

it('resolves configured action class strings through the container', function () {
    config()->set('x-action.registry.actions', [
        'claim.succeeded' => [ConfiguredSupportedWorkflowAction::class],
    ]);

    app()->forgetInstance(ActionRegistryContract::class);
    app()->forgetInstance(ActionResolverContract::class);

    $actions = app(ActionResolverContract::class)->resolve(
        'claim.succeeded',
        new ActionSubjectData(type: 'claim', id: 'claim-1'),
        new ActionContextData(actor_type: 'claimant', actor_id: 'user-1'),
    );

    expect($actions)->toHaveCount(1)
        ->and($actions[0])->toBeInstanceOf(ActionData::class)
        ->and($actions[0]->key)->toBe('claim.configured');
});

it('filters unsupported actions without affecting supported actions', function () {
    $registry = new ActionRegistry([
        'claim.review' => [
            new UnsupportedWorkflowAction,
            new SupportedWorkflowAction('claim.confirm'),
        ],
    ]);

    $resolver = new ActionResolver($registry, app(), strict: false);

    $actions = $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );

    expect($actions)->toHaveCount(1)
        ->and($actions[0]->key)->toBe('claim.confirm');
});

it('ignores invalid providers when strict mode is disabled', function () {
    $registry = new ActionRegistry([
        'claim.review' => [
            stdClass::class,
            new SupportedWorkflowAction('claim.confirm'),
        ],
    ]);

    $resolver = new ActionResolver($registry, app(), strict: false);

    $actions = $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );

    expect($actions)->toHaveCount(1)
        ->and($actions[0]->key)->toBe('claim.confirm');
});

it('fails closed for invalid providers when strict mode is enabled', function () {
    $registry = new ActionRegistry([
        'claim.review' => [stdClass::class],
    ]);

    $resolver = new ActionResolver($registry, app(), strict: true);

    $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );
})->throws(InvalidActionProviderException::class);

class SupportedWorkflowAction implements WorkflowActionContract
{
    public function __construct(private readonly string $key) {}

    public function key(): string
    {
        return $this->key;
    }

    public function supports(ActionSubjectData $subject, ActionContextData $context): bool
    {
        return true;
    }

    public function toActionData(ActionSubjectData $subject, ActionContextData $context): ActionData
    {
        return new ActionData(
            key: $this->key,
            label: 'Continue',
            target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.show'),
        );
    }
}

final class UnsupportedWorkflowAction implements WorkflowActionContract
{
    public function key(): string
    {
        return 'claim.unsupported';
    }

    public function supports(ActionSubjectData $subject, ActionContextData $context): bool
    {
        return false;
    }

    public function toActionData(ActionSubjectData $subject, ActionContextData $context): ActionData
    {
        return new ActionData(
            key: 'claim.unsupported',
            label: 'Unsupported',
            target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.unsupported'),
        );
    }
}

final class ConfiguredSupportedWorkflowAction extends SupportedWorkflowAction
{
    public function __construct()
    {
        parent::__construct('claim.configured');
    }
}

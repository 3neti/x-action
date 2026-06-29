<?php

use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Exceptions\InvalidActionResolutionRuleException;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;

it('filters actions by required context capabilities without becoming a policy authority', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new RuleBackedWorkflowAction('claim.confirm', permissions: ['claim.confirm']),
            new RuleBackedWorkflowAction('claim.upload_document', permissions: ['claim.upload_document']),
        ],
    ]), app(), strict: false);

    $actions = $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData(capabilities: ['claim.confirm']),
    );

    expect(array_map(fn (ActionData $action): string => $action->key, $actions))
        ->toBe(['claim.confirm']);
});

it('filters actions by feature profile conditions', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.succeeded' => [
            new RuleBackedWorkflowAction('claim.open_rider', conditions: ['feature_profiles' => ['default', 'claimant']]),
            new RuleBackedWorkflowAction('cockpit.review_claim', conditions: ['feature_profile' => 'operator']),
        ],
    ]), app(), strict: false);

    $actions = $resolver->resolve(
        'claim.succeeded',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData(feature_profile: 'claimant'),
    );

    expect(array_map(fn (ActionData $action): string => $action->key, $actions))
        ->toBe(['claim.open_rider']);
});

it('filters actions by subject state predicates', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.updated' => [
            new RuleBackedWorkflowAction('claim.upload_document', conditions: [
                'subject' => [
                    'state.status' => 'awaiting_documents',
                    'attributes.beneficiary.country' => 'PH',
                ],
            ]),
            new RuleBackedWorkflowAction('claim.confirm', conditions: [
                'subject' => [
                    'state.status' => 'ready',
                ],
            ]),
        ],
    ]), app(), strict: false);

    $actions = $resolver->resolve(
        'claim.updated',
        new ActionSubjectData(
            type: 'claim',
            attributes: ['beneficiary' => ['country' => 'PH']],
            state: ['status' => 'awaiting_documents'],
        ),
        new ActionContextData,
    );

    expect(array_map(fn (ActionData $action): string => $action->key, $actions))
        ->toBe(['claim.upload_document']);
});

it('preserves deterministic ordering after mixed config runtime and rule filtering', function () {
    config()->set('x-action.registry.actions', [
        'claim.review' => [
            RuntimeConfiguredRuleBackedWorkflowAction::class,
        ],
    ]);

    $registry = new ActionRegistry((array) config('x-action.registry.actions', []));
    $registry->register('claim.review', new RuleBackedWorkflowAction('claim.second', permissions: ['claim.second']));
    $registry->register('claim.review', new RuleBackedWorkflowAction('claim.third', permissions: ['claim.third']));

    $resolver = new ActionResolver($registry, app(), strict: false);

    $actions = $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData(capabilities: ['claim.configured', 'claim.third']),
    );

    expect(array_map(fn (ActionData $action): string => $action->key, $actions))
        ->toBe(['claim.configured', 'claim.third']);
});

it('fails closed for malformed conditions when strict mode is disabled', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new RuleBackedWorkflowAction('claim.malformed', conditions: ['subject' => 'not-a-map']),
            new RuleBackedWorkflowAction('claim.valid'),
        ],
    ]), app(), strict: false);

    $actions = $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );

    expect(array_map(fn (ActionData $action): string => $action->key, $actions))
        ->toBe(['claim.valid']);
});

it('throws for malformed conditions when strict mode is enabled', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new RuleBackedWorkflowAction('claim.malformed', conditions: ['subject' => 'not-a-map']),
        ],
    ]), app(), strict: true);

    $resolver->resolve(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );
})->throws(InvalidActionResolutionRuleException::class);

class RuleBackedWorkflowAction implements WorkflowActionContract
{
    public function __construct(
        private readonly string $key,
        private readonly array $permissions = [],
        private readonly array $conditions = [],
    ) {}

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
            permissions: $this->permissions,
            conditions: $this->conditions,
        );
    }
}

final class RuntimeConfiguredRuleBackedWorkflowAction extends RuleBackedWorkflowAction
{
    public function __construct()
    {
        parent::__construct('claim.configured', permissions: ['claim.configured']);
    }
}

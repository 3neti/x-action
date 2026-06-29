<?php

use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;

it('explains included and filtered actions without changing normal resolution output', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new DiagnosticWorkflowAction('claim.confirm', permissions: ['claim.confirm']),
            new DiagnosticWorkflowAction('claim.upload_document', permissions: ['claim.upload_document']),
            new UnsupportedDiagnosticWorkflowAction,
        ],
    ]), app(), strict: false);

    $subject = new ActionSubjectData(type: 'claim');
    $context = new ActionContextData(capabilities: ['claim.confirm']);

    $resolved = $resolver->resolve('claim.review', $subject, $context);
    $diagnostics = $resolver->explain('claim.review', $subject, $context);

    expect(array_map(fn (ActionData $action): string => $action->key, $resolved))
        ->toBe(['claim.confirm'])
        ->and($diagnostics->includedActions())->toBe(['claim.confirm'])
        ->and($diagnostics->filteredActions())->toBe(['claim.upload_document', 'claim.unsupported'])
        ->and($diagnostics->diagnostics[0]->status)->toBe('included')
        ->and($diagnostics->diagnostics[0]->reason)->toBe('included')
        ->and($diagnostics->diagnostics[1]->status)->toBe('filtered')
        ->and($diagnostics->diagnostics[1]->reason)->toBe('missing_capability')
        ->and($diagnostics->diagnostics[1]->details)->toBe(['capability' => 'claim.upload_document'])
        ->and($diagnostics->diagnostics[2]->status)->toBe('filtered')
        ->and($diagnostics->diagnostics[2]->reason)->toBe('unsupported');
});

it('explains invalid providers in non-strict mode', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            stdClass::class,
            new DiagnosticWorkflowAction('claim.valid'),
        ],
    ]), app(), strict: false);

    $diagnostics = $resolver->explain(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );

    expect($diagnostics->includedActions())->toBe(['claim.valid'])
        ->and($diagnostics->diagnostics[0]->status)->toBe('filtered')
        ->and($diagnostics->diagnostics[0]->reason)->toBe('invalid_provider')
        ->and($diagnostics->diagnostics[0]->provider)->toBe(stdClass::class);
});

it('explains feature profile and subject predicate mismatches', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new DiagnosticWorkflowAction('claim.operator_only', conditions: ['feature_profile' => 'operator']),
            new DiagnosticWorkflowAction('claim.ready_only', conditions: [
                'subject' => [
                    'state.status' => 'ready',
                ],
            ]),
        ],
    ]), app(), strict: false);

    $diagnostics = $resolver->explain(
        'claim.review',
        new ActionSubjectData(type: 'claim', state: ['status' => 'awaiting_documents']),
        new ActionContextData(feature_profile: 'claimant'),
    );

    expect($diagnostics->includedActions())->toBe([])
        ->and($diagnostics->diagnostics[0]->reason)->toBe('feature_profile_mismatch')
        ->and($diagnostics->diagnostics[0]->details)->toBe([
            'expected' => ['operator'],
            'actual' => 'claimant',
        ])
        ->and($diagnostics->diagnostics[1]->reason)->toBe('subject_predicate_mismatch')
        ->and($diagnostics->diagnostics[1]->details)->toBe([
            'path' => 'state.status',
            'expected' => 'ready',
            'actual' => 'awaiting_documents',
        ]);
});

it('explains malformed rules as filtered diagnostics in non-strict mode', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new DiagnosticWorkflowAction('claim.malformed', conditions: ['subject' => 'not-a-map']),
        ],
    ]), app(), strict: false);

    $diagnostics = $resolver->explain(
        'claim.review',
        new ActionSubjectData(type: 'claim'),
        new ActionContextData,
    );

    expect($diagnostics->includedActions())->toBe([])
        ->and($diagnostics->diagnostics[0]->status)->toBe('filtered')
        ->and($diagnostics->diagnostics[0]->reason)->toBe('invalid_rule')
        ->and($diagnostics->diagnostics[0]->details)->toBe([
            'message' => 'subject condition must be an associative array',
        ]);
});

class DiagnosticWorkflowAction implements WorkflowActionContract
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

final class UnsupportedDiagnosticWorkflowAction extends DiagnosticWorkflowAction
{
    public function __construct()
    {
        parent::__construct('claim.unsupported');
    }

    public function supports(ActionSubjectData $subject, ActionContextData $context): bool
    {
        return false;
    }
}

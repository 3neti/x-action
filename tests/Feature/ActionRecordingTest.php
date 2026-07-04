<?php

use LBHurtado\XAction\Contracts\ActionRecorderContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;

it('records rendered clicked completed and failed lifecycle facts in memory', function () {
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1', state: ['status' => 'review']);
    $context = new ActionContextData(actor_type: 'claimant', actor_id: 'user-1', surface: 'claim_review');
    $action = new ActionData(
        key: 'claim.confirm',
        label: 'Confirm',
        target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.confirm'),
    );

    $recorder->rendered($action, $subject, $context);
    $recorder->clicked('claim.confirm', $subject, $context);
    $recorder->completed('claim.confirm', $subject, $context, ['status' => 'completed']);
    $recorder->failed('claim.retry', $subject, $context, ['message' => 'Provider unavailable']);

    expect($recorder->events())->toHaveCount(4)
        ->and($recorder->events()[0]->event)->toBe('rendered')
        ->and($recorder->events()[0]->action_key)->toBe('claim.confirm')
        ->and($recorder->events()[0]->action)->toBe($action)
        ->and($recorder->events()[1]->event)->toBe('clicked')
        ->and($recorder->events()[2]->result)->toBe(['status' => 'completed'])
        ->and($recorder->events()[3]->error)->toBe(['message' => 'Provider unavailable']);
});

it('exposes event filters and reset for package tests and analytics baselines', function () {
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');

    $recorder->clicked('claim.confirm', $subject, $context);
    $recorder->completed('claim.confirm', $subject, $context);
    $recorder->clicked('claim.open_rider', $subject, $context);

    expect($recorder->eventsFor('claim.confirm'))->toHaveCount(2)
        ->and($recorder->eventsFor('claim.open_rider'))->toHaveCount(1);

    $recorder->reset();

    expect($recorder->events())->toBe([]);
});

it('binds the in-memory recorder as the default recorder baseline', function () {
    $recorder = app(ActionRecorderContract::class);

    expect($recorder)->toBeInstanceOf(InMemoryActionRecorder::class)
        ->and($recorder->durabilitySemantics())->toBe([
            'process_local' => true,
            'durable' => false,
            'journal_truth' => false,
            'authorizes_action' => false,
            'executes_action' => false,
        ]);
});

it('does not let recording change action availability', function () {
    $registry = new ActionRegistry([
        'claim.review' => [
            new RecordableWorkflowAction('claim.confirm', permissions: ['claim.confirm']),
            new RecordableWorkflowAction('claim.upload_document', permissions: ['claim.upload_document']),
        ],
    ]);

    $resolver = new ActionResolver($registry, app(), strict: false);
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(capabilities: ['claim.confirm']);

    $before = array_map(
        fn (ActionData $action): string => $action->key,
        $resolver->resolve('claim.review', $subject, $context),
    );

    $recorder->clicked('claim.upload_document', $subject, $context);
    $recorder->completed('claim.confirm', $subject, $context);

    $after = array_map(
        fn (ActionData $action): string => $action->key,
        $resolver->resolve('claim.review', $subject, $context),
    );

    expect($before)->toBe(['claim.confirm'])
        ->and($after)->toBe($before);
});

it('keeps action recording independent from routes persistence connectors and journal dependencies', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Connectors'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XJournal\\XJournalServiceProvider'))->toBeFalse();
});

it('keeps recorder facts local non authoritative and separate from execution', function () {
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');
    $action = new ActionData(
        key: 'claim.connector',
        label: 'Notify',
        target: new ActionTargetData(
            type: ActionTargetData::TypeConnector,
            connector: 'webhook',
            operation: 'notify',
        ),
    );

    $recorder->rendered($action, $subject, $context);
    $event = $recorder->events()[0];

    expect($recorder->durabilitySemantics()['durable'])->toBeFalse()
        ->and($recorder->durabilitySemantics()['journal_truth'])->toBeFalse()
        ->and($recorder->durabilitySemantics()['authorizes_action'])->toBeFalse()
        ->and($recorder->durabilitySemantics()['executes_action'])->toBeFalse()
        ->and($event->event)->toBe('rendered')
        ->and($event->action->target->type)->toBe(ActionTargetData::TypeConnector);
});

final class RecordableWorkflowAction implements WorkflowActionContract
{
    public function __construct(
        private readonly string $key,
        private readonly array $permissions = [],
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
        );
    }
}

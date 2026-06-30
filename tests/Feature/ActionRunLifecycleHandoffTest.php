<?php

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionRunData;
use LBHurtado\XAction\Data\ActionRunJournalHandoffData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Exceptions\InvalidActionRunTransitionException;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Support\ActionRunFactory;
use LBHurtado\XAction\Support\ActionRunJournalHandoffMapper;
use LBHurtado\XAction\Support\ActionRunLifecycle;

it('transitions action runs immutably through the observational lifecycle', function () {
    $lifecycle = new ActionRunLifecycle;
    $started = phase6ActionRun();

    $rendered = $lifecycle->rendered($started);
    $clicked = $lifecycle->clicked($rendered);
    $completed = $lifecycle->completed($clicked);

    expect($started->status)->toBe(ActionRunData::StatusStarted)
        ->and($rendered)->not->toBe($started)
        ->and($rendered->status)->toBe(ActionRunData::StatusRendered)
        ->and($clicked->status)->toBe(ActionRunData::StatusClicked)
        ->and($completed->status)->toBe(ActionRunData::StatusCompleted)
        ->and($completed->run_id)->toBe($started->run_id)
        ->and($completed->correlation_id)->toBe($started->correlation_id)
        ->and($completed->causation_id)->toBe($started->causation_id);
});

it('allows terminal failure from started rendered or clicked runs', function (string $status) {
    $lifecycle = new ActionRunLifecycle;
    $run = phase6ActionRun(status: $status);

    $failed = $lifecycle->failed($run);

    expect($failed->status)->toBe(ActionRunData::StatusFailed)
        ->and($failed->run_id)->toBe($run->run_id)
        ->and($failed->correlation_id)->toBe($run->correlation_id);
})->with([
    ActionRunData::StatusStarted,
    ActionRunData::StatusRendered,
    ActionRunData::StatusClicked,
]);

it('fails closed when transitioning from terminal action run states', function (string $terminalStatus, string $method) {
    $lifecycle = new ActionRunLifecycle;
    $run = phase6ActionRun(status: $terminalStatus);

    $lifecycle->{$method}($run);
})->with([
    'completed to rendered' => [ActionRunData::StatusCompleted, 'rendered'],
    'completed to clicked' => [ActionRunData::StatusCompleted, 'clicked'],
    'completed to failed' => [ActionRunData::StatusCompleted, 'failed'],
    'failed to rendered' => [ActionRunData::StatusFailed, 'rendered'],
    'failed to clicked' => [ActionRunData::StatusFailed, 'clicked'],
    'failed to completed' => [ActionRunData::StatusFailed, 'completed'],
])->throws(InvalidActionRunTransitionException::class);

it('keeps lifecycle transitions observational and separate from recorder side effects', function () {
    $lifecycle = new ActionRunLifecycle;
    $recorder = new InMemoryActionRecorder;
    $run = phase6ActionRun();

    $completed = $lifecycle->completed($lifecycle->clicked($lifecycle->rendered($run)));

    expect($completed->status)->toBe(ActionRunData::StatusCompleted)
        ->and($recorder->events())->toBe([]);
});

it('maps action lifecycle events to plain journal handoff data without depending on x-journal', function () {
    $mapper = new ActionRunJournalHandoffMapper;
    $recorder = new InMemoryActionRecorder;
    $run = phase6ActionRun(correlationId: 'execution-123', causationId: 'claim-submit-456');

    $recorder->completedRun($run, ['status' => 'completed']);

    $handoff = $mapper->fromLifecycleEvent($recorder->events()[0]);

    expect($handoff)->toBeInstanceOf(ActionRunJournalHandoffData::class)
        ->and($handoff->event_type)->toBe('action.run.completed')
        ->and($handoff->action_run_id)->toBe($run->run_id)
        ->and($handoff->action_key)->toBe('claim.confirm')
        ->and($handoff->correlation_id)->toBe('execution-123')
        ->and($handoff->causation_id)->toBe('claim-submit-456')
        ->and($handoff->subject)->toBe([
            'type' => 'claim',
            'id' => 'claim-1',
        ])
        ->and($handoff->actor)->toBe([
            'type' => 'claimant',
            'id' => 'user-1',
        ])
        ->and($handoff->payload['result'])->toBe(['status' => 'completed'])
        ->and($handoff->payload['action']['key'])->toBe('claim.confirm')
        ->and($handoff->payload['target']['type'])->toBe(ActionTargetData::TypeRoute);
});

it('preserves uncorrelated legacy lifecycle events as plain handoff payloads', function () {
    $mapper = new ActionRunJournalHandoffMapper;
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-legacy');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');

    $recorder->clicked('claim.confirm', $subject, $context);

    $handoff = $mapper->fromLifecycleEvent($recorder->events()[0]);

    expect($handoff->event_type)->toBe('action.run.clicked')
        ->and($handoff->action_run_id)->toBeNull()
        ->and($handoff->correlation_id)->toBeNull()
        ->and($handoff->causation_id)->toBeNull()
        ->and($handoff->actor)->toBe([
            'type' => 'operator',
            'id' => 'operator-1',
        ]);
});

it('binds lifecycle and journal handoff services for package consumers', function () {
    expect(app(ActionRunLifecycle::class))->toBeInstanceOf(ActionRunLifecycle::class)
        ->and(app(ActionRunLifecycle::class))->toBe(app(ActionRunLifecycle::class))
        ->and(app(ActionRunJournalHandoffMapper::class))->toBeInstanceOf(ActionRunJournalHandoffMapper::class)
        ->and(app(ActionRunJournalHandoffMapper::class))->toBe(app(ActionRunJournalHandoffMapper::class));
});

it('keeps journal handoff as a boundary payload without persistence routes models or x-journal dependency', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Journal'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XJournal\\XJournalServiceProvider'))->toBeFalse();
});

function phase6ActionRun(
    ?string $correlationId = null,
    ?string $causationId = 'claim-submit-456',
    string $status = ActionRunData::StatusStarted,
): ActionRunData {
    $factory = new ActionRunFactory;
    $run = $factory->start(
        action: new ActionData(
            key: 'claim.confirm',
            label: 'Confirm',
            target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.confirm'),
        ),
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(actor_type: 'claimant', actor_id: 'user-1'),
        correlationId: $correlationId,
        causationId: $causationId,
    );

    return new ActionRunData(
        run_id: $run->run_id,
        action_key: $run->action_key,
        action: $run->action,
        subject: $run->subject,
        context: $run->context,
        status: $status,
        correlation_id: $run->correlation_id,
        causation_id: $run->causation_id,
        meta: $run->meta,
    );
}

<?php

use Illuminate\Support\Str;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionRunData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Support\ActionRunFactory;

it('creates non-persistent action runs with identity and default correlation', function () {
    $factory = new ActionRunFactory;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'claimant', actor_id: 'user-1', surface: 'claim_review');
    $action = new ActionData(
        key: 'claim.confirm',
        label: 'Confirm',
        target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.confirm'),
    );

    $run = $factory->start($action, $subject, $context);
    $nextRun = $factory->start($action, $subject, $context);

    expect($run)->toBeInstanceOf(ActionRunData::class)
        ->and($run->run_id)->toBeUuid()
        ->and($run->correlation_id)->toBe($run->run_id)
        ->and($run->causation_id)->toBeNull()
        ->and($run->action)->toBe($action)
        ->and($run->action_key)->toBe('claim.confirm')
        ->and($run->subject)->toBe($subject)
        ->and($run->context)->toBe($context)
        ->and($run->status)->toBe(ActionRunData::StatusStarted)
        ->and($nextRun->run_id)->not->toBe($run->run_id);
});

it('preserves caller supplied run correlation and causation identifiers', function () {
    $factory = new ActionRunFactory;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');
    $action = new ActionData(
        key: 'claim.request_review',
        label: 'Request Review',
        target: new ActionTargetData(type: ActionTargetData::TypeActionRouter, surface: 'operator'),
    );

    $run = $factory->start(
        action: $action,
        subject: $subject,
        context: $context,
        correlationId: 'execution-123',
        causationId: 'journal-entry-456',
        meta: ['source' => 'cockpit'],
    );

    expect($run->run_id)->toBeUuid()
        ->and($run->correlation_id)->toBe('execution-123')
        ->and($run->causation_id)->toBe('journal-entry-456')
        ->and($run->meta)->toBe(['source' => 'cockpit']);
});

it('binds the action run factory for package consumers', function () {
    expect(app(ActionRunFactory::class))->toBeInstanceOf(ActionRunFactory::class)
        ->and(app(ActionRunFactory::class))->toBe(app(ActionRunFactory::class));
});

it('records correlated lifecycle events for an action run', function () {
    $recorder = new InMemoryActionRecorder;
    $run = actionRun();

    $recorder->renderedRun($run);
    $recorder->clickedRun($run);
    $recorder->completedRun($run, ['status' => 'done']);
    $recorder->failedRun($run, ['message' => 'retryable']);

    expect($recorder->events())->toHaveCount(4)
        ->and(array_map(fn ($event) => $event->event, $recorder->events()))
        ->toBe(['rendered', 'clicked', 'completed', 'failed'])
        ->and(array_map(fn ($event) => $event->run_id, $recorder->events()))
        ->toBe([$run->run_id, $run->run_id, $run->run_id, $run->run_id])
        ->and(array_map(fn ($event) => $event->correlation_id, $recorder->events()))
        ->toBe([$run->correlation_id, $run->correlation_id, $run->correlation_id, $run->correlation_id])
        ->and(array_map(fn ($event) => $event->causation_id, $recorder->events()))
        ->toBe([$run->causation_id, $run->causation_id, $run->causation_id, $run->causation_id])
        ->and($recorder->events()[0]->action)->toBe($run->action)
        ->and($recorder->events()[2]->result)->toBe(['status' => 'done'])
        ->and($recorder->events()[3]->error)->toBe(['message' => 'retryable']);
});

it('filters recorded lifecycle events by run and correlation identity', function () {
    $recorder = new InMemoryActionRecorder;
    $firstRun = actionRun(correlationId: 'execution-1');
    $secondRun = actionRun(correlationId: 'execution-1');
    $thirdRun = actionRun(correlationId: 'execution-2');

    $recorder->renderedRun($firstRun);
    $recorder->clickedRun($firstRun);
    $recorder->completedRun($secondRun);
    $recorder->failedRun($thirdRun);

    expect($recorder->eventsForRun($firstRun->run_id))->toHaveCount(2)
        ->and($recorder->eventsForRun($secondRun->run_id))->toHaveCount(1)
        ->and($recorder->eventsForCorrelation('execution-1'))->toHaveCount(3)
        ->and($recorder->eventsForCorrelation('execution-2'))->toHaveCount(1);
});

it('keeps legacy recorder calls uncorrelated unless a run is supplied', function () {
    $recorder = new InMemoryActionRecorder;
    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');
    $action = new ActionData(
        key: 'claim.confirm',
        label: 'Confirm',
        target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.confirm'),
    );

    $recorder->rendered($action, $subject, $context);
    $recorder->clicked('claim.confirm', $subject, $context);

    expect($recorder->events())->toHaveCount(2)
        ->and($recorder->events()[0]->run_id)->toBeNull()
        ->and($recorder->events()[0]->correlation_id)->toBeNull()
        ->and($recorder->events()[1]->run_id)->toBeNull()
        ->and($recorder->eventsForRun((string) Str::uuid()))->toBe([])
        ->and($recorder->eventsForCorrelation('missing'))->toBe([]);
});

it('keeps action runs independent from persistence routes connectors execution and journal dependencies', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Execution'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Connectors'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XJournal\\XJournalServiceProvider'))->toBeFalse();
});

function actionRun(?string $correlationId = null): ActionRunData
{
    $factory = new ActionRunFactory;

    return $factory->start(
        action: new ActionData(
            key: 'claim.confirm',
            label: 'Confirm',
            target: new ActionTargetData(type: ActionTargetData::TypeRoute, route: 'claims.confirm'),
        ),
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(actor_type: 'claimant', actor_id: 'user-1'),
        correlationId: $correlationId,
        causationId: 'claim-submit-1',
    );
}

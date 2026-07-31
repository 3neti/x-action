<?php

use Illuminate\Support\Facades\Route;
use LBHurtado\XAction\Contracts\ActionHostComposerContract;
use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionHostResultData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;
use LBHurtado\XAction\Support\ActionHostComposer;
use LBHurtado\XAction\Support\ActionRunFactory;
use LBHurtado\XAction\Support\ActionRunJournalHandoffMapper;

it('composes host-facing action payloads without requiring host package coupling', function () {
    Route::get('/claims/{claim}/confirm', fn () => 'ok')->name('claims.confirm');

    app(ActionRegistryContract::class)->register(
        'claim.review',
        new HostSeamWorkflowAction(
            key: 'claim.confirm',
            target: new ActionTargetData(
                type: ActionTargetData::TypeRoute,
                route: 'claims.confirm',
                parameters: ['claim' => 'claim-1'],
            ),
            permissions: ['claim.confirm'],
        ),
    );

    $result = app(ActionHostComposerContract::class)->compose(
        eventOrState: 'claim.review',
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(
            actor_type: 'operator',
            actor_id: 'operator-1',
            surface: 'cockpit',
            capabilities: ['claim.confirm'],
        ),
        correlationId: 'execution-123',
        causationId: 'journal-456',
    );

    expect($result)->toBeInstanceOf(ActionHostResultData::class)
        ->and($result->event_or_state)->toBe('claim.review')
        ->and($result->actions)->toHaveCount(1)
        ->and($result->actions[0]->action->key)->toBe('claim.confirm')
        ->and($result->actions[0]->target_resolution->url)->toContain('/claims/claim-1/confirm')
        ->and($result->actions[0]->target_resolution->redirectable)->toBeTrue()
        ->and($result->actions[0]->run->run_id)->toBeUuid()
        ->and($result->actions[0]->run->correlation_id)->toBe('execution-123')
        ->and($result->actions[0]->run->causation_id)->toBe('journal-456')
        ->and($result->actions[0]->handoff->event_type)->toBe('action.run.rendered')
        ->and($result->actions[0]->handoff->action_run_id)->toBe($result->actions[0]->run->run_id)
        ->and($result->actions[0]->handoff->correlation_id)->toBe('execution-123')
        ->and($result->actions[0]->handoff->actor)->toBe([
            'type' => 'operator',
            'id' => 'operator-1',
        ])
        ->and($result->meta['composition'])->toBe([
            'presentation_only' => true,
            'durable_run' => false,
            'records_lifecycle' => false,
            'executes_action' => false,
            'authorizes_action' => false,
        ])
        ->and($result->actions[0]->meta['run_semantics'])->toBe([
            'presentation_run' => true,
            'durable' => false,
            'records_lifecycle' => false,
            'executes_action' => false,
            'authorizes_action' => false,
        ]);
});

it('marks repeated composition runs as non durable presentation identity', function () {
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(key: 'claim.confirm'));

    $subject = new ActionSubjectData(type: 'claim', id: 'claim-1');
    $context = new ActionContextData(actor_type: 'operator', actor_id: 'operator-1');

    $first = app(ActionHostComposerContract::class)->compose('claim.review', $subject, $context);
    $second = app(ActionHostComposerContract::class)->compose('claim.review', $subject, $context);

    expect($first->actions[0]->run->run_id)->toBeUuid()
        ->and($second->actions[0]->run->run_id)->toBeUuid()
        ->and($first->actions[0]->run->run_id)->not->toBe($second->actions[0]->run->run_id)
        ->and($first->meta['composition']['durable_run'])->toBeFalse()
        ->and($first->actions[0]->meta['run_semantics']['presentation_run'])->toBeTrue()
        ->and($first->actions[0]->meta['run_semantics']['durable'])->toBeFalse();
});

it('keeps host composition aligned with resolver filtering', function () {
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(
        key: 'claim.visible',
        permissions: ['claim.visible'],
    ));
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(
        key: 'claim.hidden',
        permissions: ['claim.hidden'],
    ));

    $result = app(ActionHostComposerContract::class)->compose(
        eventOrState: 'claim.review',
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(capabilities: ['claim.visible']),
    );

    expect($result->actions)->toHaveCount(1)
        ->and($result->actions[0]->action->key)->toBe('claim.visible');
});

it('exposes diagnostics for host surfaces without changing resolved actions', function () {
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(
        key: 'claim.visible',
        permissions: ['claim.visible'],
    ));
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(
        key: 'claim.filtered',
        permissions: ['claim.filtered'],
    ));

    $result = app(ActionHostComposerContract::class)->compose(
        eventOrState: 'claim.review',
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(capabilities: ['claim.visible']),
        includeDiagnostics: true,
    );

    expect($result->actions)->toHaveCount(1)
        ->and($result->diagnostics)->toHaveCount(2)
        ->and(array_map(fn ($diagnostic) => $diagnostic->reason, $result->diagnostics))
        ->toBe(['included', 'missing_capability']);
});

it('does not record lifecycle facts while composing host payloads', function () {
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(key: 'claim.confirm'));

    $recorder = app(InMemoryActionRecorder::class);

    app(ActionHostComposerContract::class)->compose(
        eventOrState: 'claim.review',
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(actor_type: 'operator', actor_id: 'operator-1'),
    );

    expect($recorder->events())->toBe([]);
});

it('does not execute workflow connector or API behavior while composing host payloads', function () {
    app(ActionRegistryContract::class)->register('claim.review', new HostSeamWorkflowAction(
        key: 'claim.connector',
        target: new ActionTargetData(
            type: ActionTargetData::TypeConnector,
            connector: 'webhook',
            operation: 'notify',
            payload: ['claim' => 'claim-1'],
        ),
    ));

    $result = app(ActionHostComposerContract::class)->compose(
        eventOrState: 'claim.review',
        subject: new ActionSubjectData(type: 'claim', id: 'claim-1'),
        context: new ActionContextData(actor_type: 'operator', actor_id: 'operator-1'),
    );

    expect($result->actions)->toHaveCount(1)
        ->and($result->actions[0]->target_resolution->redirectable)->toBeFalse()
        ->and($result->actions[0]->target_resolution->meta['target_semantics']['invokes_connector'])->toBeFalse()
        ->and($result->actions[0]->target_resolution->meta['target_semantics']['executes_workflow'])->toBeFalse()
        ->and($result->meta['composition']['executes_action'])->toBeFalse()
        ->and($result->meta['composition']['authorizes_action'])->toBeFalse();
});

it('keeps raw resolver diagnostics for developers while exposing sanitized host diagnostics', function () {
    $resolver = new ActionResolver(new ActionRegistry([
        'claim.review' => [
            new HostSeamWorkflowAction(
                key: 'claim.ready_only',
                permissions: ['claim.ready'],
                conditions: [
                    'subject' => [
                        'state.status' => 'ready',
                    ],
                ],
            ),
            new HostSeamWorkflowAction(
                key: 'claim.subject_ready',
                conditions: [
                    'subject' => [
                        'state.status' => 'ready',
                    ],
                ],
            ),
            new HostSeamWorkflowAction(
                key: 'claim.malformed',
                conditions: [
                    'subject' => 'not-a-map',
                ],
            ),
        ],
    ]), app(), strict: false);

    $subject = new ActionSubjectData(type: 'claim', state: ['status' => 'awaiting_documents']);
    $context = new ActionContextData;
    $raw = $resolver->explain('claim.review', $subject, $context);
    $composer = new ActionHostComposer(
        resolver: $resolver,
        targetResolver: app(ActionTargetResolverContract::class),
        runFactory: app(ActionRunFactory::class),
        handoffMapper: app(ActionRunJournalHandoffMapper::class),
    );

    $result = $composer->compose('claim.review', $subject, $context, includeDiagnostics: true);
    $safeDiagnostics = $result->meta['safe_diagnostics'];

    expect($raw->diagnostics[0]->details)->toBe([
        'capability' => 'claim.ready',
    ])
        ->and($raw->diagnostics[1]->details)->toBe([
            'path' => 'state.status',
            'expected' => 'ready',
            'actual' => 'awaiting_documents',
        ])
        ->and($raw->diagnostics[2]->details)->toBe([
            'message' => 'subject condition must be an associative array',
        ])
        ->and($result->diagnostics)->toHaveCount(3)
        ->and($safeDiagnostics)->toHaveCount(3)
        ->and($safeDiagnostics[0])->toHaveKeys(['action_key', 'status', 'reason', 'public_reason'])
        ->and($safeDiagnostics[0])->not->toHaveKeys(['provider', 'details', 'action'])
        ->and($safeDiagnostics[0]['reason'])->toBe('missing_capability')
        ->and($safeDiagnostics[0]['public_reason'])->toBe('Action is not available for this actor.')
        ->and($safeDiagnostics[1]['reason'])->toBe('subject_predicate_mismatch')
        ->and($safeDiagnostics[1]['public_reason'])->toBe('Action is not available for this subject state.')
        ->and($safeDiagnostics[2]['reason'])->toBe('invalid_rule')
        ->and($safeDiagnostics[2]['public_reason'])->toBe('Action is not available due to configuration.')
        ->and(json_encode($safeDiagnostics))->not->toContain('not-a-map')
        ->and(json_encode($safeDiagnostics))->not->toContain('awaiting_documents')
        ->and(json_encode($safeDiagnostics))->not->toContain('state.status');
});

it('binds the host composer contract for package consumers', function () {
    expect(app(ActionHostComposerContract::class))->toBeInstanceOf(ActionHostComposer::class)
        ->and(app(ActionHostComposerContract::class))->toBe(app(ActionHostComposerContract::class));
});

it('keeps host integration seams independent from host packages persistence routes controllers and connectors', function () {
    $packageRoot = dirname(__DIR__, 2);

    expect(is_dir($packageRoot.'/database'))->toBeFalse()
        ->and(is_dir($packageRoot.'/routes'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Http'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Models'))->toBeFalse()
        ->and(is_dir($packageRoot.'/src/Connectors'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XChange\\XChangeServiceProvider'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XFeedback\\XFeedbackServiceProvider'))->toBeFalse()
        ->and(class_exists('LBHurtado\\XJournal\\XJournalServiceProvider'))->toBeFalse();
});

final class HostSeamWorkflowAction implements WorkflowActionContract
{
    public function __construct(
        private readonly string $key,
        private readonly ?ActionTargetData $target = null,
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
            target: $this->target ?? new ActionTargetData(type: ActionTargetData::TypeActionRouter, surface: 'host'),
            permissions: $this->permissions,
            conditions: $this->conditions,
        );
    }
}

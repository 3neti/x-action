<?php

namespace LBHurtado\XAction\Support;

use LBHurtado\XAction\Contracts\ActionHostComposerContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionHostActionData;
use LBHurtado\XAction\Data\ActionHostResultData;
use LBHurtado\XAction\Data\ActionLifecycleEventData;
use LBHurtado\XAction\Data\ActionResolutionDiagnosticData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Resolvers\ActionResolver;

final class ActionHostComposer implements ActionHostComposerContract
{
    public function __construct(
        private readonly ActionResolverContract $resolver,
        private readonly ActionTargetResolverContract $targetResolver,
        private readonly ActionRunFactory $runFactory,
        private readonly ActionRunJournalHandoffMapper $handoffMapper,
    ) {}

    public function compose(
        string $eventOrState,
        ActionSubjectData $subject,
        ActionContextData $context,
        ?string $correlationId = null,
        ?string $causationId = null,
        bool $includeDiagnostics = false,
    ): ActionHostResultData {
        $diagnostics = $this->diagnostics($eventOrState, $subject, $context);
        $actions = array_values(array_filter(array_map(
            fn (ActionResolutionDiagnosticData $diagnostic): ?ActionHostActionData => $diagnostic->status !== 'included' || $diagnostic->action === null
                ? null
                : $this->composeAction($diagnostic, $subject, $context, $correlationId, $causationId),
            $diagnostics,
        )));

        return new ActionHostResultData(
            event_or_state: $eventOrState,
            subject: $subject,
            context: $context,
            actions: $actions,
            diagnostics: $includeDiagnostics ? $diagnostics : [],
            meta: [
                'composition' => $this->compositionSemantics(),
                'diagnostics' => [
                    'raw_included' => $includeDiagnostics,
                    'raw_diagnostics_are_internal' => true,
                    'safe_diagnostics_available' => true,
                ],
                'safe_diagnostics' => array_map(
                    fn (ActionResolutionDiagnosticData $diagnostic): array => $this->safeDiagnostic($diagnostic),
                    $diagnostics,
                ),
            ],
        );
    }

    /**
     * @return array<int, ActionResolutionDiagnosticData>
     */
    private function diagnostics(string $eventOrState, ActionSubjectData $subject, ActionContextData $context): array
    {
        if ($this->resolver instanceof ActionResolver) {
            return $this->resolver->explain($eventOrState, $subject, $context)->diagnostics;
        }

        return array_map(
            fn ($action): ActionResolutionDiagnosticData => new ActionResolutionDiagnosticData(
                action_key: $action->key,
                status: 'included',
                reason: 'included',
                action: $action,
            ),
            $this->resolver->resolve($eventOrState, $subject, $context),
        );
    }

    private function composeAction(
        ActionResolutionDiagnosticData $diagnostic,
        ActionSubjectData $subject,
        ActionContextData $context,
        ?string $correlationId,
        ?string $causationId,
    ): ActionHostActionData {
        $action = $diagnostic->action;
        $run = $this->runFactory->start($action, $subject, $context, $correlationId, $causationId);
        $targetResolution = $this->targetResolver->resolve($action);

        $handoff = $this->handoffMapper->fromLifecycleEvent(new ActionLifecycleEventData(
            event: 'rendered',
            action_key: $action->key,
            subject: $subject,
            context: $context,
            action: $action,
            run_id: $run->run_id,
            correlation_id: $run->correlation_id,
            causation_id: $run->causation_id,
        ));

        return new ActionHostActionData(
            action: $action,
            target_resolution: $targetResolution,
            run: $run,
            handoff: $handoff,
            meta: [
                'run_semantics' => [
                    'presentation_run' => true,
                    'durable' => false,
                    'records_lifecycle' => false,
                    'executes_action' => false,
                    'authorizes_action' => false,
                ],
            ],
        );
    }

    /**
     * @return array<string, bool>
     */
    private function compositionSemantics(): array
    {
        return [
            'presentation_only' => true,
            'durable_run' => false,
            'records_lifecycle' => false,
            'executes_action' => false,
            'authorizes_action' => false,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function safeDiagnostic(ActionResolutionDiagnosticData $diagnostic): array
    {
        return [
            'action_key' => $diagnostic->action_key,
            'status' => $diagnostic->status,
            'reason' => $diagnostic->reason,
            'public_reason' => $this->publicReason($diagnostic->reason),
        ];
    }

    private function publicReason(string $reason): string
    {
        return match ($reason) {
            'included' => 'Action is available.',
            'missing_capability' => 'Action is not available for this actor.',
            'feature_profile_mismatch' => 'Action is not available for this surface.',
            'subject_predicate_mismatch' => 'Action is not available for this subject state.',
            'invalid_rule', 'invalid_provider' => 'Action is not available due to configuration.',
            'unsupported' => 'Action is not supported for this context.',
            default => 'Action is not available.',
        };
    }
}

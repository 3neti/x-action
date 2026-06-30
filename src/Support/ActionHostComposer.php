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
        );
    }
}

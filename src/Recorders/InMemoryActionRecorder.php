<?php

namespace LBHurtado\XAction\Recorders;

use LBHurtado\XAction\Contracts\ActionRecorderContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionLifecycleEventData;
use LBHurtado\XAction\Data\ActionRunData;
use LBHurtado\XAction\Data\ActionSubjectData;

final class InMemoryActionRecorder implements ActionRecorderContract
{
    /**
     * @var array<int, ActionLifecycleEventData>
     */
    private array $events = [];

    public function rendered(ActionData $action, ActionSubjectData $subject, ActionContextData $context): void
    {
        $this->record(new ActionLifecycleEventData(
            event: 'rendered',
            action_key: $action->key,
            subject: $subject,
            context: $context,
            action: $action,
        ));
    }

    public function clicked(string $actionKey, ActionSubjectData $subject, ActionContextData $context): void
    {
        $this->record(new ActionLifecycleEventData(
            event: 'clicked',
            action_key: $actionKey,
            subject: $subject,
            context: $context,
        ));
    }

    public function completed(string $actionKey, ActionSubjectData $subject, ActionContextData $context, array $result = []): void
    {
        $this->record(new ActionLifecycleEventData(
            event: 'completed',
            action_key: $actionKey,
            subject: $subject,
            context: $context,
            result: $result,
        ));
    }

    public function failed(string $actionKey, ActionSubjectData $subject, ActionContextData $context, array $error = []): void
    {
        $this->record(new ActionLifecycleEventData(
            event: 'failed',
            action_key: $actionKey,
            subject: $subject,
            context: $context,
            error: $error,
        ));
    }

    public function renderedRun(ActionRunData $run): void
    {
        $this->recordRun($run, ActionRunData::StatusRendered);
    }

    public function clickedRun(ActionRunData $run): void
    {
        $this->recordRun($run, ActionRunData::StatusClicked);
    }

    public function completedRun(ActionRunData $run, array $result = []): void
    {
        $this->recordRun($run, ActionRunData::StatusCompleted, result: $result);
    }

    public function failedRun(ActionRunData $run, array $error = []): void
    {
        $this->recordRun($run, ActionRunData::StatusFailed, error: $error);
    }

    /**
     * @return array<int, ActionLifecycleEventData>
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * @return array<int, ActionLifecycleEventData>
     */
    public function eventsFor(string $actionKey): array
    {
        return array_values(array_filter(
            $this->events,
            fn (ActionLifecycleEventData $event): bool => $event->action_key === $actionKey,
        ));
    }

    /**
     * @return array<int, ActionLifecycleEventData>
     */
    public function eventsForRun(string $runId): array
    {
        return array_values(array_filter(
            $this->events,
            fn (ActionLifecycleEventData $event): bool => $event->run_id === $runId,
        ));
    }

    /**
     * @return array<int, ActionLifecycleEventData>
     */
    public function eventsForCorrelation(string $correlationId): array
    {
        return array_values(array_filter(
            $this->events,
            fn (ActionLifecycleEventData $event): bool => $event->correlation_id === $correlationId,
        ));
    }

    public function reset(): void
    {
        $this->events = [];
    }

    /**
     * @return array<string, bool>
     */
    public function durabilitySemantics(): array
    {
        return [
            'process_local' => true,
            'durable' => false,
            'journal_truth' => false,
            'authorizes_action' => false,
            'executes_action' => false,
        ];
    }

    private function record(ActionLifecycleEventData $event): void
    {
        $this->events[] = $event;
    }

    private function recordRun(ActionRunData $run, string $event, array $result = [], array $error = []): void
    {
        $this->record(new ActionLifecycleEventData(
            event: $event,
            action_key: $run->action_key,
            subject: $run->subject,
            context: $run->context,
            action: $run->action,
            result: $result,
            error: $error,
            run_id: $run->run_id,
            correlation_id: $run->correlation_id,
            causation_id: $run->causation_id,
        ));
    }
}

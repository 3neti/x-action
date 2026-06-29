<?php

namespace LBHurtado\XAction\Recorders;

use LBHurtado\XAction\Contracts\ActionRecorderContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionLifecycleEventData;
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

    public function reset(): void
    {
        $this->events = [];
    }

    private function record(ActionLifecycleEventData $event): void
    {
        $this->events[] = $event;
    }
}

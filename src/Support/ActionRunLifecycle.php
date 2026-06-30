<?php

namespace LBHurtado\XAction\Support;

use LBHurtado\XAction\Data\ActionRunData;
use LBHurtado\XAction\Exceptions\InvalidActionRunTransitionException;

final class ActionRunLifecycle
{
    public function rendered(ActionRunData $run): ActionRunData
    {
        return $this->transition($run, ActionRunData::StatusRendered);
    }

    public function clicked(ActionRunData $run): ActionRunData
    {
        return $this->transition($run, ActionRunData::StatusClicked);
    }

    public function completed(ActionRunData $run): ActionRunData
    {
        return $this->transition($run, ActionRunData::StatusCompleted);
    }

    public function failed(ActionRunData $run): ActionRunData
    {
        return $this->transition($run, ActionRunData::StatusFailed);
    }

    private function transition(ActionRunData $run, string $status): ActionRunData
    {
        if (! $this->canTransition($run->status, $status)) {
            throw InvalidActionRunTransitionException::fromStatus($run->status, $status);
        }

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

    private function canTransition(string $from, string $to): bool
    {
        if (in_array($from, [ActionRunData::StatusCompleted, ActionRunData::StatusFailed], true)) {
            return false;
        }

        return match ($to) {
            ActionRunData::StatusRendered => $from === ActionRunData::StatusStarted,
            ActionRunData::StatusClicked => in_array($from, [ActionRunData::StatusStarted, ActionRunData::StatusRendered], true),
            ActionRunData::StatusCompleted, ActionRunData::StatusFailed => in_array($from, [
                ActionRunData::StatusStarted,
                ActionRunData::StatusRendered,
                ActionRunData::StatusClicked,
            ], true),
            default => false,
        };
    }
}

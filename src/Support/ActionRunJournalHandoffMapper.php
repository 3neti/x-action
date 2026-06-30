<?php

namespace LBHurtado\XAction\Support;

use LBHurtado\XAction\Data\ActionLifecycleEventData;
use LBHurtado\XAction\Data\ActionRunJournalHandoffData;

final class ActionRunJournalHandoffMapper
{
    public function fromLifecycleEvent(ActionLifecycleEventData $event): ActionRunJournalHandoffData
    {
        return new ActionRunJournalHandoffData(
            event_type: 'action.run.'.$event->event,
            action_key: $event->action_key,
            action_run_id: $event->run_id,
            correlation_id: $event->correlation_id,
            causation_id: $event->causation_id,
            actor: [
                'type' => $event->context->actor_type,
                'id' => $event->context->actor_id,
            ],
            subject: [
                'type' => $event->subject->type,
                'id' => $event->subject->id,
            ],
            payload: [
                'event' => $event->event,
                'action' => $this->actionPayload($event),
                'target' => $this->targetPayload($event),
                'context' => $this->contextPayload($event),
                'result' => $event->result,
                'error' => $event->error,
            ],
            meta: $event->meta,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function actionPayload(ActionLifecycleEventData $event): array
    {
        if ($event->action === null) {
            return [
                'key' => $event->action_key,
            ];
        }

        return [
            'key' => $event->action->key,
            'label' => $event->action->label,
            'intent' => $event->action->intent,
            'audience' => $event->action->audience,
            'surface' => $event->action->surface,
            'channel' => $event->action->channel,
            'permissions' => $event->action->permissions,
            'conditions' => $event->action->conditions,
            'analytics' => $event->action->analytics,
            'meta' => $event->action->meta,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function targetPayload(ActionLifecycleEventData $event): array
    {
        if ($event->action === null) {
            return [];
        }

        return [
            'type' => $event->action->target->type,
            'route' => $event->action->target->route,
            'parameters' => $event->action->target->parameters,
            'url' => $event->action->target->url,
            'method' => $event->action->target->method,
            'surface' => $event->action->target->surface,
            'connector' => $event->action->target->connector,
            'operation' => $event->action->target->operation,
            'payload' => $event->action->target->payload,
            'meta' => $event->action->target->meta,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contextPayload(ActionLifecycleEventData $event): array
    {
        return [
            'actor_type' => $event->context->actor_type,
            'actor_id' => $event->context->actor_id,
            'feature_profile' => $event->context->feature_profile,
            'surface' => $event->context->surface,
            'channel' => $event->context->channel,
            'campaign_id' => $event->context->campaign_id,
            'campaign_run_id' => $event->context->campaign_run_id,
            'capabilities' => $event->context->capabilities,
            'meta' => $event->context->meta,
        ];
    }
}

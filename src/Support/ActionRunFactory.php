<?php

namespace LBHurtado\XAction\Support;

use Illuminate\Support\Str;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionRunData;
use LBHurtado\XAction\Data\ActionSubjectData;

final class ActionRunFactory
{
    public function start(
        ActionData $action,
        ActionSubjectData $subject,
        ActionContextData $context,
        ?string $correlationId = null,
        ?string $causationId = null,
        array $meta = [],
    ): ActionRunData {
        $runId = (string) Str::uuid();

        return new ActionRunData(
            run_id: $runId,
            action_key: $action->key,
            action: $action,
            subject: $subject,
            context: $context,
            correlation_id: $correlationId ?: $runId,
            causation_id: $causationId,
            meta: $meta,
        );
    }
}

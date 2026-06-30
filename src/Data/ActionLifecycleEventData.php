<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionLifecycleEventData extends Data
{
    public function __construct(
        public string $event,
        public string $action_key,
        public ActionSubjectData $subject,
        public ActionContextData $context,
        public ?ActionData $action = null,
        public array $result = [],
        public array $error = [],
        public array $meta = [],
        public ?string $run_id = null,
        public ?string $correlation_id = null,
        public ?string $causation_id = null,
    ) {}
}

<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionRunJournalHandoffData extends Data
{
    public function __construct(
        public string $event_type,
        public string $action_key,
        public ?string $action_run_id = null,
        public ?string $correlation_id = null,
        public ?string $causation_id = null,
        public array $actor = [],
        public array $subject = [],
        public array $payload = [],
        public array $meta = [],
    ) {}
}

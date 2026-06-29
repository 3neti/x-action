<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionResolutionDiagnosticData extends Data
{
    public function __construct(
        public ?string $action_key,
        public string $status,
        public string $reason,
        public ?string $provider = null,
        public array $details = [],
        public ?ActionData $action = null,
    ) {}
}

<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionHostResultData extends Data
{
    /**
     * @param  array<int, ActionHostActionData>  $actions
     * @param  array<int, ActionResolutionDiagnosticData>  $diagnostics
     */
    public function __construct(
        public string $event_or_state,
        public ActionSubjectData $subject,
        public ActionContextData $context,
        public array $actions = [],
        public array $diagnostics = [],
        public array $meta = [],
    ) {}
}

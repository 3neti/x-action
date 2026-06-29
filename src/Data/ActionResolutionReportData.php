<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionResolutionReportData extends Data
{
    /**
     * @param  array<int, ActionResolutionDiagnosticData>  $diagnostics
     */
    public function __construct(
        public string $event_or_state,
        public ActionSubjectData $subject,
        public ActionContextData $context,
        public array $diagnostics = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function includedActions(): array
    {
        return array_values(array_map(
            fn (ActionResolutionDiagnosticData $diagnostic): string => (string) $diagnostic->action_key,
            array_filter(
                $this->diagnostics,
                fn (ActionResolutionDiagnosticData $diagnostic): bool => $diagnostic->status === 'included' && $diagnostic->action_key !== null,
            ),
        ));
    }

    /**
     * @return array<int, string>
     */
    public function filteredActions(): array
    {
        return array_values(array_map(
            fn (ActionResolutionDiagnosticData $diagnostic): string => (string) $diagnostic->action_key,
            array_filter(
                $this->diagnostics,
                fn (ActionResolutionDiagnosticData $diagnostic): bool => $diagnostic->status === 'filtered' && $diagnostic->action_key !== null,
            ),
        ));
    }
}

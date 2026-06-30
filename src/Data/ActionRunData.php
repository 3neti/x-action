<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionRunData extends Data
{
    public const StatusStarted = 'started';

    public const StatusRendered = 'rendered';

    public const StatusClicked = 'clicked';

    public const StatusCompleted = 'completed';

    public const StatusFailed = 'failed';

    public function __construct(
        public string $run_id,
        public string $action_key,
        public ActionData $action,
        public ActionSubjectData $subject,
        public ActionContextData $context,
        public string $status = self::StatusStarted,
        public ?string $correlation_id = null,
        public ?string $causation_id = null,
        public array $meta = [],
    ) {}
}

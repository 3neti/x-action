<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionHostActionData extends Data
{
    public function __construct(
        public ActionData $action,
        public ActionTargetResolutionData $target_resolution,
        public ActionRunData $run,
        public ActionRunJournalHandoffData $handoff,
        public array $meta = [],
    ) {}
}

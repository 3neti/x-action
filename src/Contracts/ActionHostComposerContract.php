<?php

namespace LBHurtado\XAction\Contracts;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionHostResultData;
use LBHurtado\XAction\Data\ActionSubjectData;

interface ActionHostComposerContract
{
    public function compose(
        string $eventOrState,
        ActionSubjectData $subject,
        ActionContextData $context,
        ?string $correlationId = null,
        ?string $causationId = null,
        bool $includeDiagnostics = false,
    ): ActionHostResultData;
}

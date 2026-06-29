<?php

namespace LBHurtado\XAction\Contracts;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;

interface ActionResolverContract
{
    /**
     * @return array<int, ActionData>
     */
    public function resolve(
        string $eventOrState,
        ActionSubjectData $subject,
        ActionContextData $context
    ): array;
}

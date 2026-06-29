<?php

namespace LBHurtado\XAction\Contracts;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;

interface WorkflowActionContract
{
    public function key(): string;

    public function supports(ActionSubjectData $subject, ActionContextData $context): bool;

    public function toActionData(ActionSubjectData $subject, ActionContextData $context): ActionData;
}

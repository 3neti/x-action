<?php

namespace LBHurtado\XAction\Traits;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionSubjectData;

trait AsWorkflowAction
{
    use HasWorkflowActionDefaults;
    use ResolvesActionTargets;

    public function supports(ActionSubjectData $subject, ActionContextData $context): bool
    {
        return true;
    }
}

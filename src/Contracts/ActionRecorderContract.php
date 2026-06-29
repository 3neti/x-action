<?php

namespace LBHurtado\XAction\Contracts;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;

interface ActionRecorderContract
{
    public function rendered(ActionData $action, ActionSubjectData $subject, ActionContextData $context): void;

    public function clicked(string $actionKey, ActionSubjectData $subject, ActionContextData $context): void;

    public function completed(string $actionKey, ActionSubjectData $subject, ActionContextData $context, array $result = []): void;

    public function failed(string $actionKey, ActionSubjectData $subject, ActionContextData $context, array $error = []): void;
}

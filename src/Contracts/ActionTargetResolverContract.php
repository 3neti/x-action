<?php

namespace LBHurtado\XAction\Contracts;

use Illuminate\Http\RedirectResponse;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionTargetResolutionData;

interface ActionTargetResolverContract
{
    public function resolve(ActionData $action): ActionTargetResolutionData;

    public function redirect(ActionData $action): RedirectResponse;
}

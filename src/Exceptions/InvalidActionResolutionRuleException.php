<?php

namespace LBHurtado\XAction\Exceptions;

use InvalidArgumentException;

final class InvalidActionResolutionRuleException extends InvalidArgumentException
{
    public static function forAction(string $actionKey, string $message): self
    {
        return new self("Action [{$actionKey}] has invalid resolution rules: {$message}");
    }
}

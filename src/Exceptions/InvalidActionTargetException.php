<?php

namespace LBHurtado\XAction\Exceptions;

use InvalidArgumentException;

final class InvalidActionTargetException extends InvalidArgumentException
{
    public static function forAction(string $actionKey, string $message): self
    {
        return new self("Action [{$actionKey}] has an invalid target: {$message}");
    }
}

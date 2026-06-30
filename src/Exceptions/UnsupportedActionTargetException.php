<?php

namespace LBHurtado\XAction\Exceptions;

use InvalidArgumentException;

final class UnsupportedActionTargetException extends InvalidArgumentException
{
    public static function forAction(string $actionKey, string $type): self
    {
        return new self("Action [{$actionKey}] has unsupported target type [{$type}].");
    }
}

<?php

namespace LBHurtado\XAction\Exceptions;

use InvalidArgumentException;

final class InvalidActionProviderException extends InvalidArgumentException
{
    public static function forProvider(mixed $provider): self
    {
        $description = is_object($provider)
            ? $provider::class
            : get_debug_type($provider);

        return new self("Action provider [{$description}] must implement WorkflowActionContract.");
    }
}

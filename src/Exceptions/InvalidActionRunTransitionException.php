<?php

namespace LBHurtado\XAction\Exceptions;

use InvalidArgumentException;

final class InvalidActionRunTransitionException extends InvalidArgumentException
{
    public static function fromStatus(string $from, string $to): self
    {
        return new self("Action run cannot transition from [{$from}] to [{$to}].");
    }
}

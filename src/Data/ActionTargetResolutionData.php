<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionTargetResolutionData extends Data
{
    public function __construct(
        public string $action_key,
        public string $type,
        public ?string $url = null,
        public ?string $method = 'GET',
        public ?string $route = null,
        public array $parameters = [],
        public bool $redirectable = false,
        public bool $external = false,
        public array $meta = [],
        public ?ActionTargetData $target = null,
    ) {}
}

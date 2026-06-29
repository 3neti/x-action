<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionContextData extends Data
{
    public function __construct(
        public ?string $actor_type = null,
        public string|int|null $actor_id = null,
        public string $feature_profile = 'default',
        public ?string $surface = null,
        public ?string $channel = null,
        public ?string $campaign_id = null,
        public ?string $campaign_run_id = null,
        public array $capabilities = [],
        public array $meta = [],
    ) {}

    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }
}

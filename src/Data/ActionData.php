<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public ActionTargetData $target,
        public ?string $intent = null,
        public ?string $description = null,
        public ?string $icon = null,
        public ?string $style = null,
        public ?string $audience = null,
        public ?string $surface = null,
        public ?string $channel = null,
        public ?string $expires_at = null,
        public array $permissions = [],
        public array $conditions = [],
        public array $analytics = [],
        public array $meta = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $target = $data['target'] ?? [];

        return new self(
            key: (string) ($data['key'] ?? ''),
            label: (string) ($data['label'] ?? ''),
            target: $target instanceof ActionTargetData ? $target : ActionTargetData::fromArray(is_array($target) ? $target : []),
            intent: isset($data['intent']) ? (string) $data['intent'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            icon: isset($data['icon']) ? (string) $data['icon'] : null,
            style: isset($data['style']) ? (string) $data['style'] : null,
            audience: isset($data['audience']) ? (string) $data['audience'] : null,
            surface: isset($data['surface']) ? (string) $data['surface'] : null,
            channel: isset($data['channel']) ? (string) $data['channel'] : null,
            expires_at: isset($data['expires_at']) ? (string) $data['expires_at'] : null,
            permissions: is_array($data['permissions'] ?? null) ? $data['permissions'] : [],
            conditions: is_array($data['conditions'] ?? null) ? $data['conditions'] : [],
            analytics: is_array($data['analytics'] ?? null) ? $data['analytics'] : [],
            meta: is_array($data['meta'] ?? null) ? $data['meta'] : [],
        );
    }
}

<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionTargetData extends Data
{
    public const TypeRoute = 'route';

    public const TypeSignedRoute = 'signed_route';

    public const TypeExternalUrl = 'external_url';

    public const TypeApi = 'api';

    public const TypeMobileDeepLink = 'mobile_deep_link';

    public const TypeActionRouter = 'action_router';

    public const TypeConnector = 'connector';

    public function __construct(
        public string $type,
        public ?string $route = null,
        public array $parameters = [],
        public ?string $url = null,
        public ?string $method = 'GET',
        public ?string $surface = null,
        public ?string $connector = null,
        public ?string $operation = null,
        public array $payload = [],
        public array $meta = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? self::TypeRoute),
            route: isset($data['route']) ? (string) $data['route'] : null,
            parameters: is_array($data['parameters'] ?? null) ? $data['parameters'] : [],
            url: isset($data['url']) ? (string) $data['url'] : null,
            method: isset($data['method']) ? strtoupper((string) $data['method']) : 'GET',
            surface: isset($data['surface']) ? (string) $data['surface'] : null,
            connector: isset($data['connector']) ? (string) $data['connector'] : null,
            operation: isset($data['operation']) ? (string) $data['operation'] : null,
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            meta: is_array($data['meta'] ?? null) ? $data['meta'] : [],
        );
    }
}

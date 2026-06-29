<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionTargetData extends Data
{
    public const string TypeRoute = 'route';

    public const string TypeSignedRoute = 'signed_route';

    public const string TypeExternalUrl = 'external_url';

    public const string TypeApi = 'api';

    public const string TypeMobileDeepLink = 'mobile_deep_link';

    public const string TypeActionRouter = 'action_router';

    public const string TypeConnector = 'connector';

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

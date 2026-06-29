<?php

namespace LBHurtado\XAction\Data;

use Spatie\LaravelData\Data;

final class ActionSubjectData extends Data
{
    public function __construct(
        public string $type,
        public string|int|null $id = null,
        public array $attributes = [],
        public array $state = [],
        public array $meta = [],
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get([
            'attributes' => $this->attributes,
            'state' => $this->state,
            'meta' => $this->meta,
        ], $key, $default);
    }
}

<?php

namespace LBHurtado\XAction\Contracts;

interface ActionRegistryContract
{
    public function register(string $eventOrState, string|WorkflowActionContract $action): void;

    /**
     * @return array<int, string|WorkflowActionContract>
     */
    public function actionsFor(string $eventOrState): array;
}

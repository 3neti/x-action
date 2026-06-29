<?php

namespace LBHurtado\XAction\Registries;

use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;

final class ActionRegistry implements ActionRegistryContract
{
    /**
     * @var array<string, array<int, string|WorkflowActionContract>>
     */
    private array $actions = [];

    /**
     * @param  array<string, array<int, string|WorkflowActionContract>|string|WorkflowActionContract>  $configuredActions
     */
    public function __construct(array $configuredActions = [])
    {
        foreach ($configuredActions as $eventOrState => $actions) {
            foreach (is_array($actions) ? $actions : [$actions] as $action) {
                if (is_string($eventOrState)) {
                    $this->register($eventOrState, $action);
                }
            }
        }
    }

    public function register(string $eventOrState, string|WorkflowActionContract $action): void
    {
        $this->actions[$eventOrState] ??= [];
        $this->actions[$eventOrState][] = $action;
    }

    /**
     * @return array<int, string|WorkflowActionContract>
     */
    public function actionsFor(string $eventOrState): array
    {
        return $this->actions[$eventOrState] ?? [];
    }
}

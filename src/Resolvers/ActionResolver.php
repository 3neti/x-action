<?php

namespace LBHurtado\XAction\Resolvers;

use Illuminate\Contracts\Container\Container;
use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Exceptions\InvalidActionProviderException;

final class ActionResolver implements ActionResolverContract
{
    public function __construct(
        private readonly ActionRegistryContract $registry,
        private readonly Container $container,
        private readonly bool $strict = false,
        private readonly ?ActionEligibilityFilter $eligibilityFilter = null,
    ) {}

    /**
     * @return array<int, ActionData>
     */
    public function resolve(
        string $eventOrState,
        ActionSubjectData $subject,
        ActionContextData $context
    ): array {
        $resolved = [];

        foreach ($this->registry->actionsFor($eventOrState) as $provider) {
            $action = $this->materialize($provider);

            if (! $action instanceof WorkflowActionContract) {
                if ($this->strict) {
                    throw InvalidActionProviderException::forProvider($provider);
                }

                continue;
            }

            if (! $action->supports($subject, $context)) {
                continue;
            }

            $actionData = $action->toActionData($subject, $context);

            if (! $this->eligibilityFilter()->allows($actionData, $subject, $context)) {
                continue;
            }

            $resolved[] = $actionData;
        }

        return $resolved;
    }

    private function materialize(mixed $provider): mixed
    {
        if (is_string($provider) && class_exists($provider)) {
            return $this->container->make($provider);
        }

        return $provider;
    }

    private function eligibilityFilter(): ActionEligibilityFilter
    {
        return $this->eligibilityFilter ?? new ActionEligibilityFilter($this->strict);
    }
}

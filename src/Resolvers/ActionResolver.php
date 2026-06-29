<?php

namespace LBHurtado\XAction\Resolvers;

use Illuminate\Contracts\Container\Container;
use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\WorkflowActionContract;
use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionResolutionDiagnosticData;
use LBHurtado\XAction\Data\ActionResolutionReportData;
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
        return array_values(array_filter(
            array_map(
                fn (ActionResolutionDiagnosticData $diagnostic): ?ActionData => $diagnostic->status === 'included' ? $diagnostic->action : null,
                $this->explain($eventOrState, $subject, $context)->diagnostics,
            ),
        ));
    }

    public function explain(
        string $eventOrState,
        ActionSubjectData $subject,
        ActionContextData $context
    ): ActionResolutionReportData {
        $diagnostics = [];

        foreach ($this->registry->actionsFor($eventOrState) as $provider) {
            $action = $this->materialize($provider);

            if (! $action instanceof WorkflowActionContract) {
                if ($this->strict) {
                    throw InvalidActionProviderException::forProvider($provider);
                }

                $diagnostics[] = new ActionResolutionDiagnosticData(
                    action_key: null,
                    status: 'filtered',
                    reason: 'invalid_provider',
                    provider: $this->describeProvider($provider),
                );

                continue;
            }

            if (! $action->supports($subject, $context)) {
                $diagnostics[] = new ActionResolutionDiagnosticData(
                    action_key: $action->key(),
                    status: 'filtered',
                    reason: 'unsupported',
                    provider: $this->describeProvider($provider),
                );

                continue;
            }

            $actionData = $action->toActionData($subject, $context);
            $diagnostics[] = $this->eligibilityFilter()->diagnose($actionData, $subject, $context);
        }

        return new ActionResolutionReportData(
            event_or_state: $eventOrState,
            subject: $subject,
            context: $context,
            diagnostics: $diagnostics,
        );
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

    private function describeProvider(mixed $provider): ?string
    {
        if (is_string($provider)) {
            return $provider;
        }

        if (is_object($provider)) {
            return $provider::class;
        }

        return get_debug_type($provider);
    }
}

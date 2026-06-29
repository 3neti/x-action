<?php

namespace LBHurtado\XAction\Resolvers;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionSubjectData;
use LBHurtado\XAction\Exceptions\InvalidActionResolutionRuleException;

final class ActionEligibilityFilter
{
    /**
     * @var array<int, string>
     */
    private const SupportedConditionKeys = [
        'feature_profile',
        'feature_profiles',
        'subject',
    ];

    public function __construct(private readonly bool $strict = false) {}

    public function allows(ActionData $action, ActionSubjectData $subject, ActionContextData $context): bool
    {
        return $this->allowsPermissions($action, $context)
            && $this->allowsConditions($action, $subject, $context);
    }

    private function allowsPermissions(ActionData $action, ActionContextData $context): bool
    {
        foreach ($action->permissions as $permission) {
            if (! is_string($permission) || $permission === '') {
                return $this->invalid($action, 'permissions must be non-empty strings');
            }

            if (! $context->hasCapability($permission)) {
                return false;
            }
        }

        return true;
    }

    private function allowsConditions(ActionData $action, ActionSubjectData $subject, ActionContextData $context): bool
    {
        foreach ($action->conditions as $key => $condition) {
            if (! in_array($key, self::SupportedConditionKeys, true)) {
                return $this->invalid($action, "unsupported condition [{$key}]");
            }

            $allowed = match ($key) {
                'feature_profile' => $this->matchesFeatureProfiles($action, [$condition], $context),
                'feature_profiles' => $this->matchesFeatureProfiles(
                    $action,
                    is_array($condition) ? $condition : [$condition],
                    $context,
                ),
                'subject' => $this->matchesSubjectPredicates($action, $condition, $subject),
            };

            if (! $allowed) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $featureProfiles
     */
    private function matchesFeatureProfiles(ActionData $action, array $featureProfiles, ActionContextData $context): bool
    {
        $normalized = [];

        foreach ($featureProfiles as $featureProfile) {
            if (! is_string($featureProfile) || $featureProfile === '') {
                return $this->invalid($action, 'feature profiles must be non-empty strings');
            }

            $normalized[] = $featureProfile;
        }

        return in_array($context->feature_profile, $normalized, true);
    }

    private function matchesSubjectPredicates(ActionData $action, mixed $predicates, ActionSubjectData $subject): bool
    {
        if (! is_array($predicates)) {
            return $this->invalid($action, 'subject condition must be an associative array');
        }

        foreach ($predicates as $path => $expected) {
            if (! is_string($path) || $path === '') {
                return $this->invalid($action, 'subject predicate paths must be non-empty strings');
            }

            if ($subject->get($path) !== $expected) {
                return false;
            }
        }

        return true;
    }

    private function invalid(ActionData $action, string $message): bool
    {
        if ($this->strict) {
            throw InvalidActionResolutionRuleException::forAction($action->key, $message);
        }

        return false;
    }
}

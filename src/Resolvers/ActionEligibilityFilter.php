<?php

namespace LBHurtado\XAction\Resolvers;

use LBHurtado\XAction\Data\ActionContextData;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionResolutionDiagnosticData;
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
        return $this->diagnose($action, $subject, $context)->status === 'included';
    }

    public function diagnose(ActionData $action, ActionSubjectData $subject, ActionContextData $context): ActionResolutionDiagnosticData
    {
        foreach ($action->permissions as $permission) {
            if (! is_string($permission) || $permission === '') {
                return $this->invalid($action, 'permissions must be non-empty strings');
            }

            if (! $context->hasCapability($permission)) {
                return $this->filtered($action, 'missing_capability', [
                    'capability' => $permission,
                ]);
            }
        }

        $conditionDiagnostic = $this->diagnoseConditions($action, $subject, $context);

        if ($conditionDiagnostic !== null) {
            return $conditionDiagnostic;
        }

        return new ActionResolutionDiagnosticData(
            action_key: $action->key,
            status: 'included',
            reason: 'included',
            action: $action,
        );
    }

    private function diagnoseConditions(ActionData $action, ActionSubjectData $subject, ActionContextData $context): ?ActionResolutionDiagnosticData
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

            if ($allowed instanceof ActionResolutionDiagnosticData) {
                return $allowed;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $featureProfiles
     */
    private function matchesFeatureProfiles(ActionData $action, array $featureProfiles, ActionContextData $context): bool|ActionResolutionDiagnosticData
    {
        $normalized = [];

        foreach ($featureProfiles as $featureProfile) {
            if (! is_string($featureProfile) || $featureProfile === '') {
                return $this->invalid($action, 'feature profiles must be non-empty strings');
            }

            $normalized[] = $featureProfile;
        }

        if (! in_array($context->feature_profile, $normalized, true)) {
            return $this->filtered($action, 'feature_profile_mismatch', [
                'expected' => $normalized,
                'actual' => $context->feature_profile,
            ]);
        }

        return true;
    }

    private function matchesSubjectPredicates(ActionData $action, mixed $predicates, ActionSubjectData $subject): bool|ActionResolutionDiagnosticData
    {
        if (! is_array($predicates)) {
            return $this->invalid($action, 'subject condition must be an associative array');
        }

        foreach ($predicates as $path => $expected) {
            if (! is_string($path) || $path === '') {
                return $this->invalid($action, 'subject predicate paths must be non-empty strings');
            }

            $actual = $subject->get($path);

            if ($actual !== $expected) {
                return $this->filtered($action, 'subject_predicate_mismatch', [
                    'path' => $path,
                    'expected' => $expected,
                    'actual' => $actual,
                ]);
            }
        }

        return true;
    }

    private function invalid(ActionData $action, string $message): ActionResolutionDiagnosticData
    {
        if ($this->strict) {
            throw InvalidActionResolutionRuleException::forAction($action->key, $message);
        }

        return $this->filtered($action, 'invalid_rule', [
            'message' => $message,
        ]);
    }

    private function filtered(ActionData $action, string $reason, array $details = []): ActionResolutionDiagnosticData
    {
        return new ActionResolutionDiagnosticData(
            action_key: $action->key,
            status: 'filtered',
            reason: $reason,
            details: $details,
            action: $action,
        );
    }
}

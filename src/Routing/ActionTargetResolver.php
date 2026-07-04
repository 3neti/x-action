<?php

namespace LBHurtado\XAction\Routing;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Data\ActionData;
use LBHurtado\XAction\Data\ActionTargetData;
use LBHurtado\XAction\Data\ActionTargetResolutionData;
use LBHurtado\XAction\Exceptions\InvalidActionTargetException;
use LBHurtado\XAction\Exceptions\UnsupportedActionTargetException;

final class ActionTargetResolver implements ActionTargetResolverContract
{
    public function __construct(
        private readonly UrlGenerator $url,
        private readonly Redirector $redirector,
    ) {}

    public function resolve(ActionData $action): ActionTargetResolutionData
    {
        return match ($action->target->type) {
            ActionTargetData::TypeRoute => $this->resolveRoute($action, signed: false),
            ActionTargetData::TypeSignedRoute => $this->resolveRoute($action, signed: true),
            ActionTargetData::TypeExternalUrl => $this->resolveUrl($action, external: true),
            ActionTargetData::TypeMobileDeepLink => $this->resolveUrl($action, external: true),
            ActionTargetData::TypeApi => $this->resolveApi($action),
            ActionTargetData::TypeActionRouter,
            ActionTargetData::TypeConnector => $this->resolveNonRedirectable($action),
            default => throw UnsupportedActionTargetException::forAction($action->key, $action->target->type),
        };
    }

    public function redirect(ActionData $action): RedirectResponse
    {
        $resolved = $this->resolve($action);

        if (! $resolved->redirectable || $resolved->url === null) {
            throw InvalidActionTargetException::forAction($action->key, 'target is not redirectable');
        }

        if ($resolved->external) {
            return $this->redirector->away($resolved->url);
        }

        return $this->redirector->to($resolved->url);
    }

    private function resolveRoute(ActionData $action, bool $signed): ActionTargetResolutionData
    {
        if ($action->target->route === null || $action->target->route === '') {
            throw InvalidActionTargetException::forAction($action->key, 'route target requires a route name');
        }

        $url = $signed
            ? $this->url->signedRoute($action->target->route, $action->target->parameters)
            : $this->url->route($action->target->route, $action->target->parameters);

        return new ActionTargetResolutionData(
            action_key: $action->key,
            type: $action->target->type,
            url: $url,
            method: $this->method($action->target),
            route: $action->target->route,
            parameters: $action->target->parameters,
            redirectable: true,
            external: false,
            meta: $this->meta($action, redirectable: true, external: false, transportOnly: false),
            target: $action->target,
        );
    }

    private function resolveUrl(ActionData $action, bool $external): ActionTargetResolutionData
    {
        if ($action->target->url === null || $action->target->url === '') {
            throw InvalidActionTargetException::forAction($action->key, 'url target requires a url');
        }

        return new ActionTargetResolutionData(
            action_key: $action->key,
            type: $action->target->type,
            url: $action->target->url,
            method: $this->method($action->target),
            redirectable: true,
            external: $external,
            meta: $this->meta($action, redirectable: true, external: $external, transportOnly: true),
            target: $action->target,
        );
    }

    private function resolveApi(ActionData $action): ActionTargetResolutionData
    {
        if ($action->target->url !== null && $action->target->url !== '') {
            return $this->resolveUrl($action, external: $this->isExternalUrl($action->target->url));
        }

        if ($action->target->route !== null && $action->target->route !== '') {
            return $this->resolveRoute($action, signed: false);
        }

        throw InvalidActionTargetException::forAction($action->key, 'api target requires a url or route');
    }

    private function resolveNonRedirectable(ActionData $action): ActionTargetResolutionData
    {
        return new ActionTargetResolutionData(
            action_key: $action->key,
            type: $action->target->type,
            method: $this->method($action->target),
            redirectable: false,
            external: false,
            meta: $this->meta($action, redirectable: false, external: false, transportOnly: false, extra: array_filter([
                'connector' => $action->target->connector,
                'operation' => $action->target->operation,
                'payload' => $action->target->payload,
            ], fn (mixed $value): bool => $value !== null && $value !== [])),
            target: $action->target,
        );
    }

    private function meta(ActionData $action, bool $redirectable, bool $external, bool $transportOnly, array $extra = []): array
    {
        return array_merge($action->target->meta, $extra, [
            'target_semantics' => [
                'descriptor_only' => true,
                'transport_only' => $transportOnly,
                'executes_workflow' => false,
                'requires_host_authorization' => true,
                'external_target' => $external,
                'redirectable' => $redirectable,
                'invokes_connector' => false,
            ],
        ]);
    }

    private function method(ActionTargetData $target): string
    {
        return strtoupper($target->method ?? 'GET');
    }

    private function isExternalUrl(string $url): bool
    {
        return str_starts_with($url, 'http://')
            || str_starts_with($url, 'https://')
            || str_contains($url, '://');
    }
}

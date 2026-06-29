<?php

namespace LBHurtado\XAction\Traits;

use LBHurtado\XAction\Data\ActionTargetData;

trait ResolvesActionTargets
{
    public function routeTarget(string $route, array $parameters = [], string $method = 'GET', array $meta = []): ActionTargetData
    {
        return new ActionTargetData(
            type: ActionTargetData::TypeRoute,
            route: $route,
            parameters: $parameters,
            method: $method,
            meta: $meta,
        );
    }

    public function signedRouteTarget(string $route, array $parameters = [], string $method = 'GET', array $meta = []): ActionTargetData
    {
        return new ActionTargetData(
            type: ActionTargetData::TypeSignedRoute,
            route: $route,
            parameters: $parameters,
            method: $method,
            meta: $meta,
        );
    }

    public function externalUrlTarget(string $url, string $method = 'GET', array $meta = []): ActionTargetData
    {
        return new ActionTargetData(
            type: ActionTargetData::TypeExternalUrl,
            url: $url,
            method: $method,
            meta: $meta,
        );
    }

    public function connectorTarget(string $connector, string $operation, array $payload = [], array $meta = []): ActionTargetData
    {
        return new ActionTargetData(
            type: ActionTargetData::TypeConnector,
            connector: $connector,
            operation: $operation,
            payload: $payload,
            meta: $meta,
        );
    }

    public function actionRouterTarget(string $operation, array $payload = [], array $meta = []): ActionTargetData
    {
        return new ActionTargetData(
            type: ActionTargetData::TypeActionRouter,
            operation: $operation,
            payload: $payload,
            meta: $meta,
        );
    }
}

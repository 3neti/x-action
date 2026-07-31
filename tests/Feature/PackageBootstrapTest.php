<?php

use LBHurtado\XAction\Contracts\ActionRecorderContract;
use LBHurtado\XAction\Contracts\ActionRegistryContract;
use LBHurtado\XAction\Contracts\ActionResolverContract;
use LBHurtado\XAction\Contracts\ActionTargetResolverContract;
use LBHurtado\XAction\Recorders\InMemoryActionRecorder;
use LBHurtado\XAction\Registries\ActionRegistry;
use LBHurtado\XAction\Resolvers\ActionResolver;
use LBHurtado\XAction\Routing\ActionTargetResolver;
use LBHurtado\XAction\XActionServiceProvider;

it('binds the core registry resolver and recorder contracts', function () {
    expect(app(ActionRegistryContract::class))->toBeInstanceOf(ActionRegistry::class)
        ->and(app(ActionResolverContract::class))->toBeInstanceOf(ActionResolver::class)
        ->and(app(ActionRecorderContract::class))->toBeInstanceOf(InMemoryActionRecorder::class)
        ->and(app(ActionTargetResolverContract::class))->toBeInstanceOf(ActionTargetResolver::class);
});

it('merges package configuration defaults', function () {
    expect(config('x-action.strict'))->toBeFalse()
        ->and(config('x-action.registry.actions'))->toBe([]);
});

it('publishes the package configuration', function () {
    $publishes = XActionServiceProvider::pathsToPublish(
        XActionServiceProvider::class,
        'x-action-config',
    );

    expect($publishes)
        ->toHaveKey(dirname(__DIR__, 2).'/config/x-action.php')
        ->and(array_values($publishes)[0])->toEndWith('config/x-action.php');
});
